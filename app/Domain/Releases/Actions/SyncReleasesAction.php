<?php

declare(strict_types=1);

namespace App\Domain\Releases\Actions;

use App\Domain\Contributors\Services\ContributorUpserter;
use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Domain\Releases\Services\SemverParser;
use App\Models\AssetDownloadSnapshot;
use App\Models\Release;
use App\Models\ReleaseAsset;
use App\Models\Repository;
use Illuminate\Support\Carbon;

final class SyncReleasesAction
{
    private const string RELEASES_QUERY = <<<'GRAPHQL'
query RepoReleases($owner: String!, $name: String!, $after: String) {
  repository(owner: $owner, name: $name) {
    releases(first: 50, orderBy: {field: CREATED_AT, direction: DESC}, after: $after) {
      pageInfo { hasNextPage endCursor }
      nodes {
        databaseId
        tagName
        name
        isPrerelease
        isDraft
        publishedAt
        createdAt
        description
        author { __typename databaseId login name avatarUrl }
        releaseAssets(first: 50) {
          nodes { id name contentType size downloadCount }
        }
      }
    }
  }
  rateLimit { limit cost remaining resetAt }
}
GRAPHQL;

    private const string TAGS_FALLBACK_QUERY = <<<'GRAPHQL'
query RepoTags($owner: String!, $name: String!) {
  repository(owner: $owner, name: $name) {
    refs(refPrefix: "refs/tags/", first: 100, orderBy: {field: TAG_COMMIT_DATE, direction: DESC}) {
      nodes {
        name
        target {
          ... on Commit { committedDate }
          ... on Tag { tagger { date } target { ... on Commit { committedDate } } }
        }
      }
    }
  }
  rateLimit { limit cost remaining resetAt }
}
GRAPHQL;

    public function __construct(
        private readonly GitHubClient $client,
        private readonly SemverParser $semverParser,
        private readonly MarkdownSanitizer $sanitizer,
        private readonly ContributorUpserter $contributorUpserter,
    ) {}

    public function execute(Repository $repository, GitHubToken $token): int
    {
        $res = $this->client->graphql(
            query: self::RELEASES_QUERY,
            variables: ['owner' => $repository->owner, 'name' => $repository->name, 'after' => null],
            token: $token,
            operationName: 'RepoReleases',
            repositoryId: $repository->id,
        );

        $nodes = $res->data['repository']['releases']['nodes'] ?? [];
        if (! is_array($nodes) || $nodes === []) {
            return $this->syncTagsFallback($repository, $token);
        }

        $count = 0;
        $today = now()->startOfDay();

        foreach ($nodes as $node) {
            if (! is_array($node) || empty($node['tagName'])) {
                continue;
            }

            $tag = (string) $node['tagName'];
            $semver = $this->semverParser->parse($tag);
            $author = is_array($node['author'] ?? null)
                ? $this->contributorUpserter->upsertFromGraphQlActor($node['author'])
                : null;
            $body = isset($node['description']) ? (string) $node['description'] : null;

            $assetsNodes = is_array($node['releaseAssets']['nodes'] ?? null) ? $node['releaseAssets']['nodes'] : [];
            $totalDownloads = 0;
            foreach ($assetsNodes as $assetNode) {
                if (is_array($assetNode)) {
                    $totalDownloads += (int) ($assetNode['downloadCount'] ?? 0);
                }
            }

            $publishedRaw = $node['publishedAt'] ?? $node['createdAt'] ?? null;

            $release = Release::query()->updateOrCreate(
                ['repository_id' => $repository->id, 'tag_name' => $tag],
                [
                    'github_id' => isset($node['databaseId']) ? (int) $node['databaseId'] : null,
                    'name' => isset($node['name']) && $node['name'] !== '' ? (string) $node['name'] : $tag,
                    'source_type' => 'release',
                    'is_semver' => $semver->isSemver,
                    'semver_major' => $semver->major,
                    'semver_minor' => $semver->minor,
                    'semver_patch' => $semver->patch,
                    'semver_prerelease' => $semver->prerelease,
                    'is_prerelease' => (bool) ($node['isPrerelease'] ?? false) || $semver->prerelease !== null,
                    'is_draft' => (bool) ($node['isDraft'] ?? false),
                    'published_at' => is_string($publishedRaw) ? Carbon::parse($publishedRaw) : null,
                    'body_markdown' => $body,
                    'body_html_sanitized' => $this->sanitizer->toSafeHtml($body),
                    'author_contributor_id' => $author?->id,
                    'total_downloads' => $totalDownloads,
                ]
            );

            foreach ($assetsNodes as $aIdx => $assetNode) {
                if (! is_array($assetNode) || empty($assetNode['name'])) {
                    continue;
                }
                $assetGithubId = isset($assetNode['databaseId'])
                    ? (int) $assetNode['databaseId']
                    : abs(crc32("{$repository->id}:{$tag}:{$assetNode['name']}:{$aIdx}"));

                $dlCount = (int) ($assetNode['downloadCount'] ?? 0);

                $asset = ReleaseAsset::query()->updateOrCreate(
                    ['github_id' => $assetGithubId],
                    [
                        'release_id' => $release->id,
                        'name' => (string) $assetNode['name'],
                        'content_type' => isset($assetNode['contentType']) ? (string) $assetNode['contentType'] : null,
                        'size_bytes' => (int) ($assetNode['size'] ?? 0),
                        'download_count' => $dlCount,
                    ]
                );

                $prevSnap = AssetDownloadSnapshot::query()
                    ->where('release_asset_id', $asset->id)
                    ->where('snapshot_date', '<', $today)
                    ->latest('snapshot_date')
                    ->first();

                $delta = $prevSnap !== null ? max(0, $dlCount - $prevSnap->download_count) : 0;

                AssetDownloadSnapshot::query()->updateOrCreate(
                    ['release_asset_id' => $asset->id, 'snapshot_date' => $today],
                    ['download_count' => $dlCount, 'daily_delta' => $delta]
                );
            }

            $count++;
        }

        return $count;
    }

    private function syncTagsFallback(Repository $repository, GitHubToken $token): int
    {
        $res = $this->client->graphql(
            query: self::TAGS_FALLBACK_QUERY,
            variables: ['owner' => $repository->owner, 'name' => $repository->name],
            token: $token,
            operationName: 'RepoTags',
            repositoryId: $repository->id,
        );

        $nodes = $res->data['repository']['refs']['nodes'] ?? [];
        if (! is_array($nodes)) {
            return 0;
        }

        $count = 0;
        foreach ($nodes as $node) {
            if (! is_array($node) || empty($node['name'])) {
                continue;
            }
            $tag = (string) $node['name'];
            $semver = $this->semverParser->parse($tag);
            $dateRaw = $node['target']['committedDate']
                ?? $node['target']['tagger']['date']
                ?? $node['target']['target']['committedDate']
                ?? null;

            Release::query()->updateOrCreate(
                ['repository_id' => $repository->id, 'tag_name' => $tag],
                [
                    'name' => $tag,
                    'source_type' => 'tag',
                    'is_semver' => $semver->isSemver,
                    'semver_major' => $semver->major,
                    'semver_minor' => $semver->minor,
                    'semver_patch' => $semver->patch,
                    'semver_prerelease' => $semver->prerelease,
                    'is_prerelease' => $semver->prerelease !== null,
                    'is_draft' => false,
                    'published_at' => is_string($dateRaw) ? Carbon::parse($dateRaw) : null,
                ]
            );
            $count++;
        }

        return $count;
    }
}
