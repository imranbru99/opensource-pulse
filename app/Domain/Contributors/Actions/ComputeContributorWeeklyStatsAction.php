<?php

declare(strict_types=1);

namespace App\Domain\Contributors\Actions;

use App\Models\Commit;
use App\Models\Contributor;
use App\Models\ContributorWeeklyStat;
use App\Models\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rolls up raw commits into contributor_weekly_stats and repository_contributors
 * using chunked streaming so 100,000+ commit repositories never exhaust memory.
 */
final class ComputeContributorWeeklyStatsAction
{
    public function execute(Repository $repository): void
    {
        /** @var array<int, bool> $botMap */
        $botMap = Contributor::query()
            ->whereIn('id', Commit::query()->where('repository_id', $repository->id)->whereNotNull('contributor_id')->distinct()->select('contributor_id'))
            ->pluck('is_bot', 'id')
            ->map(static fn (mixed $v): bool => (bool) $v)
            ->all();

        /** @var array<string, array{repository_id: int, contributor_id: int, week_start_date: string, commits_count: int, non_merge_commits_count: int, additions: int, deletions: int, prs_merged_count: int, reviews_count: int, is_bot: bool, created_at: string, updated_at: string}> $weekly */
        $weekly = [];
        /** @var array<int, array{first: string, last: string, commits: int, non_merge: int}> $summary */
        $summary = [];
        $nowStr = now()->toDateTimeString();

        Commit::query()
            ->where('repository_id', $repository->id)
            ->whereNotNull('contributor_id')
            ->select(['id', 'contributor_id', 'committed_at', 'additions', 'deletions', 'is_merge'])
            ->lazyById(1000)
            ->each(function (Commit $commit) use ($repository, $botMap, &$weekly, &$summary, $nowStr): void {
                $cid = (int) $commit->contributor_id;
                $committedAt = $commit->committed_at;
                $weekStart = $committedAt->copy()->startOfWeek()->startOfDay()->toDateTimeString();
                $key = "{$cid}:{$weekStart}";

                if (! isset($weekly[$key])) {
                    $weekly[$key] = [
                        'repository_id' => $repository->id,
                        'contributor_id' => $cid,
                        'week_start_date' => $weekStart,
                        'commits_count' => 0,
                        'non_merge_commits_count' => 0,
                        'additions' => 0,
                        'deletions' => 0,
                        'prs_merged_count' => 0,
                        'reviews_count' => 0,
                        'is_bot' => $botMap[$cid] ?? false,
                        'created_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ];
                }

                $weekly[$key]['commits_count']++;
                if (! $commit->is_merge) {
                    $weekly[$key]['non_merge_commits_count']++;
                }
                $weekly[$key]['additions'] += (int) ($commit->additions ?? 0);
                $weekly[$key]['deletions'] += (int) ($commit->deletions ?? 0);

                $ts = $committedAt->toDateTimeString();
                if (! isset($summary[$cid])) {
                    $summary[$cid] = ['first' => $ts, 'last' => $ts, 'commits' => 0, 'non_merge' => 0];
                }
                if ($ts < $summary[$cid]['first']) {
                    $summary[$cid]['first'] = $ts;
                }
                if ($ts > $summary[$cid]['last']) {
                    $summary[$cid]['last'] = $ts;
                }
                $summary[$cid]['commits']++;
                if (! $commit->is_merge) {
                    $summary[$cid]['non_merge']++;
                }
            });

        ContributorWeeklyStat::query()->where('repository_id', $repository->id)->delete();

        foreach (array_chunk(array_values($weekly), 500) as $chunk) {
            ContributorWeeklyStat::query()->upsert(
                $chunk,
                ['repository_id', 'contributor_id', 'week_start_date'],
                ['commits_count', 'non_merge_commits_count', 'additions', 'deletions', 'is_bot', 'updated_at']
            );
        }

        $pivotRows = [];
        foreach ($summary as $cid => $s) {
            $pivotRows[] = [
                'repository_id' => $repository->id,
                'contributor_id' => $cid,
                'first_commit_at' => Carbon::parse($s['first'])->toDateTimeString(),
                'last_commit_at' => Carbon::parse($s['last'])->toDateTimeString(),
                'commits_count' => $s['commits'],
                'non_merge_commits_count' => $s['non_merge'],
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];
        }

        foreach (array_chunk($pivotRows, 500) as $chunk) {
            DB::table('repository_contributors')->upsert(
                $chunk,
                ['repository_id', 'contributor_id'],
                ['first_commit_at', 'last_commit_at', 'commits_count', 'non_merge_commits_count', 'updated_at']
            );
        }
    }
}
