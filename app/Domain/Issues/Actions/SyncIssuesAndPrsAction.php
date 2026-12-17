<?php

declare(strict_types=1);

namespace App\Domain\Issues\Actions;

use App\Domain\Contributors\Services\ContributorUpserter;
use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Models\CommentMeta;
use App\Models\Issue;
use App\Models\PullRequest;
use App\Models\Repository;
use App\Models\Review;
use App\Models\SyncCursor;
use Illuminate\Support\Carbon;

final class SyncIssuesAndPrsAction
{
    /**
     * Fetches timestamps and author metadata ONLY for comments (never comment bodies).
     */
    private const string ISSUES_QUERY = <<<'GRAPHQL'
query RepoIssues($owner: String!, $name: String!, $after: String) {
  repository(owner: $owner, name: $name) {
    issues(first: 50, orderBy: {field: UPDATED_AT, direction: DESC}, after: $after) {
      pageInfo { hasNextPage endCursor }
      nodes {
        databaseId
        number
        state
        stateReason
        createdAt
        closedAt
        updatedAt
        author { __typename login ... on User { databaseId name avatarUrl } }
        labels(first: 10) { nodes { name } }
        comments(first: 15) {
          nodes {
            databaseId
            createdAt
            author { __typename login ... on User { databaseId name avatarUrl } }
          }
        }
      }
    }
  }
  rateLimit { limit cost remaining resetAt }
}
GRAPHQL;

    private const string PRS_QUERY = <<<'GRAPHQL'
query RepoPullRequests($owner: String!, $name: String!, $after: String) {
  repository(owner: $owner, name: $name) {
    pullRequests(first: 50, orderBy: {field: UPDATED_AT, direction: DESC}, after: $after) {
      pageInfo { hasNextPage endCursor }
      nodes {
        databaseId
        number
        state
        isDraft
        additions
        deletions
        changedFiles
        createdAt
        closedAt
        mergedAt
        updatedAt
        author { __typename login ... on User { databaseId name avatarUrl } }
        reviews(first: 20) {
          nodes {
            databaseId
            state
            submittedAt
            author { __typename login ... on User { databaseId name avatarUrl } }
          }
        }
        comments(first: 15) {
          nodes {
            databaseId
            createdAt
            author { __typename login ... on User { databaseId name avatarUrl } }
          }
        }
      }
    }
  }
  rateLimit { limit cost remaining resetAt }
}
GRAPHQL;

    public function __construct(
        private readonly GitHubClient $client,
        private readonly ContributorUpserter $contributorUpserter,
    ) {}

    /** @return array{issues: int, prs: int} */
    public function execute(Repository $repository, GitHubToken $token, int $maxPages = 5): array
    {
        return [
            'issues' => $this->syncIssues($repository, $token, $maxPages),
            'prs' => $this->syncPullRequests($repository, $token, $maxPages),
        ];
    }

    private function syncIssues(Repository $repository, GitHubToken $token, int $maxPages): int
    {
        $cursor = SyncCursor::query()->firstOrNew([
            'repository_id' => $repository->id,
            'resource_type' => 'issues',
        ]);
        $after = $cursor->cursor;
        $synced = 0;

        for ($page = 0; $page < $maxPages; $page++) {
            $res = $this->client->graphql(
                query: self::ISSUES_QUERY,
                variables: ['owner' => $repository->owner, 'name' => $repository->name, 'after' => $after],
                token: $token,
                operationName: 'RepoIssues',
                repositoryId: $repository->id,
            );

            $conn = $res->data['repository']['issues'] ?? null;
            if (! is_array($conn)) {
                break;
            }

            foreach ((array) ($conn['nodes'] ?? []) as $node) {
                if (! is_array($node) || ! isset($node['databaseId'], $node['number'], $node['createdAt'])) {
                    continue;
                }

                $author = is_array($node['author'] ?? null)
                    ? $this->contributorUpserter->upsertFromGraphQlActor($node['author'])
                    : null;

                $labels = [];
                foreach ((array) ($node['labels']['nodes'] ?? []) as $lbl) {
                    if (is_array($lbl) && isset($lbl['name'])) {
                        $labels[] = (string) $lbl['name'];
                    }
                }

                $firstHumanResponse = null;
                $commentsNodes = is_array($node['comments']['nodes'] ?? null) ? $node['comments']['nodes'] : [];

                $issue = Issue::query()->updateOrCreate(
                    ['repository_id' => $repository->id, 'github_id' => (int) $node['databaseId']],
                    [
                        'number' => (int) $node['number'],
                        'author_contributor_id' => $author?->id,
                        'state' => strtolower((string) ($node['state'] ?? 'open')),
                        'state_reason' => isset($node['stateReason']) ? strtolower((string) $node['stateReason']) : null,
                        'is_author_bot' => $author !== null && $author->is_bot,
                        'labels' => $labels,
                        'opened_at' => Carbon::parse((string) $node['createdAt']),
                        'closed_at' => isset($node['closedAt']) ? Carbon::parse((string) $node['closedAt']) : null,
                        'github_updated_at' => Carbon::parse((string) ($node['updatedAt'] ?? $node['createdAt'])),
                    ]
                );

                foreach ($commentsNodes as $cNode) {
                    if (! is_array($cNode) || ! isset($cNode['databaseId'], $cNode['createdAt'])) {
                        continue;
                    }
                    $cAuthor = is_array($cNode['author'] ?? null)
                        ? $this->contributorUpserter->upsertFromGraphQlActor($cNode['author'])
                        : null;
                    $commentedAt = Carbon::parse((string) $cNode['createdAt']);

                    CommentMeta::query()->updateOrCreate(
                        ['repository_id' => $repository->id, 'github_id' => (int) $cNode['databaseId']],
                        [
                            'commentable_type' => 'issue',
                            'commentable_id' => $issue->id,
                            'author_contributor_id' => $cAuthor?->id,
                            'is_author_bot' => $cAuthor !== null && $cAuthor->is_bot,
                            'commented_at' => $commentedAt,
                        ]
                    );

                    $isDifferentHuman = ($cAuthor === null || ! $cAuthor->is_bot)
                        && ($author === null || $cAuthor === null || $cAuthor->id !== $author->id);
                    if ($isDifferentHuman && ($firstHumanResponse === null || $commentedAt->lt($firstHumanResponse))) {
                        $firstHumanResponse = $commentedAt;
                    }
                }

                if ($firstHumanResponse !== null) {
                    $issue->forceFill(['first_human_response_at' => $firstHumanResponse])->save();
                }

                $synced++;
            }

            $pageInfo = is_array($conn['pageInfo'] ?? null) ? $conn['pageInfo'] : [];
            $hasNext = (bool) ($pageInfo['hasNextPage'] ?? false);
            $after = isset($pageInfo['endCursor']) ? (string) $pageInfo['endCursor'] : null;

            $cursor->cursor = $hasNext ? $after : null;
            $cursor->last_item_timestamp = now();
            $cursor->save();

            if (! $hasNext || $after === null) {
                break;
            }
        }

        return $synced;
    }

    private function syncPullRequests(Repository $repository, GitHubToken $token, int $maxPages): int
    {
        $cursor = SyncCursor::query()->firstOrNew([
            'repository_id' => $repository->id,
            'resource_type' => 'pull_requests',
        ]);
        $after = $cursor->cursor;
        $synced = 0;

        for ($page = 0; $page < $maxPages; $page++) {
            $res = $this->client->graphql(
                query: self::PRS_QUERY,
                variables: ['owner' => $repository->owner, 'name' => $repository->name, 'after' => $after],
                token: $token,
                operationName: 'RepoPullRequests',
                repositoryId: $repository->id,
            );

            $conn = $res->data['repository']['pullRequests'] ?? null;
            if (! is_array($conn)) {
                break;
            }

            foreach ((array) ($conn['nodes'] ?? []) as $node) {
                if (! is_array($node) || ! isset($node['databaseId'], $node['number'], $node['createdAt'])) {
                    continue;
                }

                $author = is_array($node['author'] ?? null)
                    ? $this->contributorUpserter->upsertFromGraphQlActor($node['author'])
                    : null;

                $pr = PullRequest::query()->updateOrCreate(
                    ['repository_id' => $repository->id, 'github_id' => (int) $node['databaseId']],
                    [
                        'number' => (int) $node['number'],
                        'author_contributor_id' => $author?->id,
                        'state' => strtolower((string) ($node['state'] ?? 'open')),
                        'is_draft' => (bool) ($node['isDraft'] ?? false),
                        'is_author_bot' => $author !== null && $author->is_bot,
                        'additions' => (int) ($node['additions'] ?? 0),
                        'deletions' => (int) ($node['deletions'] ?? 0),
                        'changed_files' => (int) ($node['changedFiles'] ?? 0),
                        'opened_at' => Carbon::parse((string) $node['createdAt']),
                        'closed_at' => isset($node['closedAt']) ? Carbon::parse((string) $node['closedAt']) : null,
                        'merged_at' => isset($node['mergedAt']) ? Carbon::parse((string) $node['mergedAt']) : null,
                        'github_updated_at' => Carbon::parse((string) ($node['updatedAt'] ?? $node['createdAt'])),
                    ]
                );

                $firstReview = null;
                $firstResponse = null;

                foreach ((array) ($node['reviews']['nodes'] ?? []) as $rNode) {
                    if (! is_array($rNode) || ! isset($rNode['databaseId'], $rNode['submittedAt'])) {
                        continue;
                    }
                    $rAuthor = is_array($rNode['author'] ?? null)
                        ? $this->contributorUpserter->upsertFromGraphQlActor($rNode['author'])
                        : null;
                    $submittedAt = Carbon::parse((string) $rNode['submittedAt']);

                    Review::query()->updateOrCreate(
                        ['repository_id' => $repository->id, 'github_id' => (int) $rNode['databaseId']],
                        [
                            'pull_request_id' => $pr->id,
                            'author_contributor_id' => $rAuthor?->id,
                            'state' => (string) ($rNode['state'] ?? 'COMMENTED'),
                            'is_author_bot' => $rAuthor !== null && $rAuthor->is_bot,
                            'submitted_at' => $submittedAt,
                        ]
                    );

                    $isDifferentHuman = ($rAuthor === null || ! $rAuthor->is_bot)
                        && ($author === null || $rAuthor === null || $rAuthor->id !== $author->id);
                    if ($isDifferentHuman) {
                        if ($firstReview === null || $submittedAt->lt($firstReview)) {
                            $firstReview = $submittedAt;
                        }
                        if ($firstResponse === null || $submittedAt->lt($firstResponse)) {
                            $firstResponse = $submittedAt;
                        }
                    }
                }

                foreach ((array) ($node['comments']['nodes'] ?? []) as $cNode) {
                    if (! is_array($cNode) || ! isset($cNode['databaseId'], $cNode['createdAt'])) {
                        continue;
                    }
                    $cAuthor = is_array($cNode['author'] ?? null)
                        ? $this->contributorUpserter->upsertFromGraphQlActor($cNode['author'])
                        : null;
                    $commentedAt = Carbon::parse((string) $cNode['createdAt']);

                    CommentMeta::query()->updateOrCreate(
                        ['repository_id' => $repository->id, 'github_id' => (int) $cNode['databaseId']],
                        [
                            'commentable_type' => 'pull_request',
                            'commentable_id' => $pr->id,
                            'author_contributor_id' => $cAuthor?->id,
                            'is_author_bot' => $cAuthor !== null && $cAuthor->is_bot,
                            'commented_at' => $commentedAt,
                        ]
                    );

                    $isDifferentHuman = ($cAuthor === null || ! $cAuthor->is_bot)
                        && ($author === null || $cAuthor === null || $cAuthor->id !== $author->id);
                    if ($isDifferentHuman && ($firstResponse === null || $commentedAt->lt($firstResponse))) {
                        $firstResponse = $commentedAt;
                    }
                }

                if ($firstReview !== null || $firstResponse !== null) {
                    $pr->forceFill([
                        'first_review_at' => $firstReview,
                        'first_human_response_at' => $firstResponse,
                    ])->save();
                }

                $synced++;
            }

            $pageInfo = is_array($conn['pageInfo'] ?? null) ? $conn['pageInfo'] : [];
            $hasNext = (bool) ($pageInfo['hasNextPage'] ?? false);
            $after = isset($pageInfo['endCursor']) ? (string) $pageInfo['endCursor'] : null;

            $cursor->cursor = $hasNext ? $after : null;
            $cursor->last_item_timestamp = now();
            $cursor->save();

            if (! $hasNext || $after === null) {
                break;
            }
        }

        return $synced;
    }
}
