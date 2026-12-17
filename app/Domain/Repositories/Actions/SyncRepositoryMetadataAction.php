<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\Exceptions\GitHubApiException;
use App\Domain\GitHub\Exceptions\RepoNotFoundException;
use App\Domain\Repositories\Enums\Visibility;
use App\Models\Repository;
use App\Models\SyncCursor;
use Illuminate\Support\Carbon;

final class SyncRepositoryMetadataAction
{
    private const string QUERY = <<<'GRAPHQL'
query RepoMetadata($owner: String!, $name: String!) {
  repository(owner: $owner, name: $name) {
    databaseId
    name
    nameWithOwner
    owner { login }
    description
    homepageUrl
    primaryLanguage { name }
    licenseInfo { spdxId name }
    repositoryTopics(first: 20) { nodes { topic { name } } }
    stargazerCount
    forkCount
    watchers { totalCount }
    issues(states: OPEN) { totalCount }
    pullRequests(states: OPEN) { totalCount }
    defaultBranchRef { name }
    isArchived
    isFork
    isPrivate
    createdAt
    pushedAt
    readmeRoot: object(expression: "HEAD:README.md") { oid }
    securityRoot: object(expression: "HEAD:SECURITY.md") { oid }
    securityDotGh: object(expression: "HEAD:.github/SECURITY.md") { oid }
  }
  rateLimit { limit cost remaining resetAt }
}
GRAPHQL;

    public function __construct(
        private readonly GitHubClient $client,
    ) {}

    public function execute(Repository $repository, GitHubToken $token): Repository
    {
        try {
            $res = $this->client->graphql(
                query: self::QUERY,
                variables: ['owner' => $repository->owner, 'name' => $repository->name],
                token: $token,
                operationName: 'RepoMetadata',
                repositoryId: $repository->id,
            );
        } catch (RepoNotFoundException $e) {
            // Attempt rename/transfer resolution via immutable numeric github_id
            if ($repository->github_id > 0) {
                $rest = $this->client->restGet("repositories/{$repository->github_id}", $token, repositoryId: $repository->id);
                if (is_array($rest->data) && isset($rest->data['owner']['login'], $rest->data['name'])) {
                    $this->applyRename($repository, (string) $rest->data['owner']['login'], (string) $rest->data['name']);
                    $res = $this->client->graphql(
                        query: self::QUERY,
                        variables: ['owner' => $repository->owner, 'name' => $repository->name],
                        token: $token,
                        operationName: 'RepoMetadata',
                        repositoryId: $repository->id,
                    );
                } else {
                    throw $e;
                }
            } else {
                throw $e;
            }
        }

        /** @var array<string, mixed>|null $node */
        $node = isset($res->data['repository']) && is_array($res->data['repository']) ? $res->data['repository'] : null;
        if ($node === null) {
            throw new RepoNotFoundException("graphql:RepoMetadata({$repository->full_name})");
        }

        $newOwner = (string) ($node['owner']['login'] ?? $repository->owner);
        $newName = (string) ($node['name'] ?? $repository->name);
        if (strcasecmp("{$newOwner}/{$newName}", $repository->full_name) !== 0) {
            $this->applyRename($repository, $newOwner, $newName);
        }

        $topics = [];
        foreach ((array) ($node['repositoryTopics']['nodes'] ?? []) as $tNode) {
            if (is_array($tNode) && isset($tNode['topic']['name'])) {
                $topics[] = (string) $tNode['topic']['name'];
            }
        }

        $licenseSpdx = isset($node['licenseInfo']['spdxId']) ? (string) $node['licenseInfo']['spdxId'] : null;
        $hygiene = $this->fetchHygieneFlags($repository, $token, $node, $licenseSpdx);

        $repository->forceFill([
            'github_id' => (int) ($node['databaseId'] ?? $repository->github_id),
            'owner' => $newOwner,
            'name' => $newName,
            'full_name' => "{$newOwner}/{$newName}",
            'description' => isset($node['description']) ? (string) $node['description'] : null,
            'homepage_url' => isset($node['homepageUrl']) && $node['homepageUrl'] !== '' ? (string) $node['homepageUrl'] : null,
            'language' => isset($node['primaryLanguage']['name']) ? (string) $node['primaryLanguage']['name'] : null,
            'license_spdx' => $licenseSpdx !== 'NOASSERTION' ? $licenseSpdx : null,
            'license_name' => isset($node['licenseInfo']['name']) ? (string) $node['licenseInfo']['name'] : null,
            'topics' => $topics,
            'stars_count' => (int) ($node['stargazerCount'] ?? 0),
            'forks_count' => (int) ($node['forkCount'] ?? 0),
            'watchers_count' => (int) ($node['watchers']['totalCount'] ?? 0),
            'open_issues_count' => (int) ($node['issues']['totalCount'] ?? 0),
            'open_prs_count' => (int) ($node['pullRequests']['totalCount'] ?? 0),
            'default_branch' => (string) ($node['defaultBranchRef']['name'] ?? 'main'),
            'is_archived' => (bool) ($node['isArchived'] ?? false),
            'is_fork' => (bool) ($node['isFork'] ?? false),
            'visibility' => (bool) ($node['isPrivate'] ?? false) ? Visibility::Private : Visibility::Public,
            'hygiene_flags' => $hygiene,
            'github_created_at' => isset($node['createdAt']) ? Carbon::parse((string) $node['createdAt']) : $repository->github_created_at,
            'github_pushed_at' => isset($node['pushedAt']) ? Carbon::parse((string) $node['pushedAt']) : $repository->github_pushed_at,
            'tracking_started_at' => $repository->tracking_started_at ?? now(),
        ])->save();

        return $repository;
    }

    private function applyRename(Repository $repository, string $newOwner, string $newName): void
    {
        $previous = $repository->previous_full_names ?? [];
        if ($repository->full_name !== '' && ! in_array($repository->full_name, $previous, true)) {
            $previous[] = $repository->full_name;
        }
        $repository->previous_full_names = $previous;
        $repository->owner = $newOwner;
        $repository->name = $newName;
        $repository->full_name = "{$newOwner}/{$newName}";
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, bool>
     */
    private function fetchHygieneFlags(Repository $repository, GitHubToken $token, array $node, ?string $licenseSpdx): array
    {
        $flags = $repository->hygiene_flags ?? [
            'readme' => false,
            'license' => false,
            'contributing' => false,
            'code_of_conduct' => false,
            'security_policy' => false,
            'issue_template' => false,
            'pr_template' => false,
            'ci_workflows' => false,
        ];

        $flags['readme'] = isset($node['readmeRoot']['oid']) || ($flags['readme'] ?? false);
        $flags['license'] = $licenseSpdx !== null && $licenseSpdx !== '' && $licenseSpdx !== 'NOASSERTION';
        $flags['security_policy'] = isset($node['securityRoot']['oid']) || isset($node['securityDotGh']['oid']);

        // Community profile (public non-fork repos; conditional ETag)
        if (! (bool) ($node['isPrivate'] ?? false) && ! (bool) ($node['isFork'] ?? false)) {
            $cursor = SyncCursor::query()->firstOrNew([
                'repository_id' => $repository->id,
                'resource_type' => 'community_profile',
            ]);

            try {
                $profile = $this->client->restGet(
                    "repos/{$repository->owner}/{$repository->name}/community/profile",
                    $token,
                    etag: $cursor->etag,
                    repositoryId: $repository->id,
                );

                if (! $profile->notModified && is_array($profile->data)) {
                    $files = is_array($profile->data['files'] ?? null) ? $profile->data['files'] : [];
                    $flags['readme'] = ! empty($files['readme']) || $flags['readme'];
                    $flags['contributing'] = ! empty($files['contributing']);
                    $flags['code_of_conduct'] = ! empty($files['code_of_conduct']);
                    $flags['issue_template'] = ! empty($files['issue_template']);
                    $flags['pr_template'] = ! empty($files['pull_request_template']);
                    $cursor->etag = $profile->etag;
                    $cursor->save();
                }
            } catch (GitHubApiException) {
                // Non-fatal: keep GraphQL-derived flags
            }
        }

        // Actions workflows (conditional ETag)
        $wfCursor = SyncCursor::query()->firstOrNew([
            'repository_id' => $repository->id,
            'resource_type' => 'workflows',
        ]);

        try {
            $wf = $this->client->restGet(
                "repos/{$repository->owner}/{$repository->name}/actions/workflows",
                $token,
                etag: $wfCursor->etag,
                repositoryId: $repository->id,
            );
            if (! $wf->notModified && is_array($wf->data)) {
                $flags['ci_workflows'] = ((int) ($wf->data['total_count'] ?? 0)) > 0;
                $wfCursor->etag = $wf->etag;
                $wfCursor->save();
            }
        } catch (GitHubApiException) {
            // Non-fatal
        }

        return $flags;
    }
}
