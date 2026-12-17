<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Domain\Contributors\Services\ContributorUpserter;
use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Models\Commit;
use App\Models\Repository;
use App\Models\SyncCursor;
use Illuminate\Support\Carbon;

final class SyncCommitsChunkAction
{
    /**
     * Never requests commit email addresses (privacy invariant).
     */
    private const string QUERY = <<<'GRAPHQL'
query RepoCommits($owner: String!, $name: String!, $since: GitTimestamp!, $after: String) {
  repository(owner: $owner, name: $name) {
    defaultBranchRef {
      target {
        ... on Commit {
          history(first: 100, since: $since, after: $after) {
            pageInfo { hasNextPage endCursor }
            nodes {
              oid
              committedDate
              additions
              deletions
              parents(first: 2) { totalCount }
              author {
                user {
                  __typename
                  databaseId
                  login
                  name
                  avatarUrl
                  company
                }
              }
            }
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

    /**
     * Syncs commits in resumable cursor chunks. Persists cursor after every page.
     *
     * @return array{synced: int, completed: bool}
     */
    public function execute(Repository $repository, GitHubToken $token, int $maxPages = 10): array
    {
        $cursor = SyncCursor::query()->firstOrNew([
            'repository_id' => $repository->id,
            'resource_type' => 'commits',
        ]);

        $backfillMonths = (int) config('pulse.sync.backfill_months', 24);
        $since = $cursor->window_since ?? now()->subMonths($backfillMonths);
        $after = $cursor->cursor;
        $synced = 0;
        $hasNext = false;

        for ($page = 0; $page < $maxPages; $page++) {
            $res = $this->client->graphql(
                query: self::QUERY,
                variables: [
                    'owner' => $repository->owner,
                    'name' => $repository->name,
                    'since' => $since->toIso8601String(),
                    'after' => $after,
                ],
                token: $token,
                operationName: 'RepoCommits',
                repositoryId: $repository->id,
            );

            $history = $res->data['repository']['defaultBranchRef']['target']['history'] ?? null;
            if (! is_array($history)) {
                $cursor->cursor = null;
                $cursor->window_since = now()->subDays(2);
                $cursor->save();

                return ['synced' => $synced, 'completed' => true];
            }

            $nodes = is_array($history['nodes'] ?? null) ? $history['nodes'] : [];
            $rows = [];
            $now = now();

            foreach ($nodes as $node) {
                if (! is_array($node) || empty($node['oid']) || empty($node['committedDate'])) {
                    continue;
                }

                $authorUser = is_array($node['author']['user'] ?? null) ? $node['author']['user'] : null;
                $contributor = $this->contributorUpserter->upsertFromGraphQlActor($authorUser);
                $parentsCount = (int) ($node['parents']['totalCount'] ?? 1);

                $rows[] = [
                    'repository_id' => $repository->id,
                    'contributor_id' => $contributor?->id,
                    'sha' => (string) $node['oid'],
                    'committed_at' => Carbon::parse((string) $node['committedDate'])->toDateTimeString(),
                    'additions' => isset($node['additions']) ? (int) $node['additions'] : null,
                    'deletions' => isset($node['deletions']) ? (int) $node['deletions'] : null,
                    'is_merge' => $parentsCount > 1,
                    'created_at' => $now->toDateTimeString(),
                ];
            }

            if ($rows !== []) {
                Commit::query()->upsert(
                    $rows,
                    ['repository_id', 'sha'],
                    ['contributor_id', 'committed_at', 'additions', 'deletions', 'is_merge']
                );
                $synced += count($rows);
            }

            $pageInfo = is_array($history['pageInfo'] ?? null) ? $history['pageInfo'] : [];
            $hasNext = (bool) ($pageInfo['hasNextPage'] ?? false);
            $after = isset($pageInfo['endCursor']) ? (string) $pageInfo['endCursor'] : null;

            // Checkpoint immediately after every page so interruptions resume cleanly
            $cursor->cursor = $hasNext ? $after : null;
            $cursor->window_since = $hasNext ? $since : now()->subDays(2);
            $cursor->last_item_timestamp = now();
            $cursor->save();

            if (! $hasNext || $after === null) {
                break;
            }
        }

        return ['synced' => $synced, 'completed' => ! $hasNext];
    }
}
