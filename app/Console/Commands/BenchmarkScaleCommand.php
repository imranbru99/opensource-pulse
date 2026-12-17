<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Contributors\Actions\ComputeContributorWeeklyStatsAction;
use App\Domain\Metrics\Calculators\RepositoryMetricsCalculator;
use App\Models\Contributor;
use App\Models\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Benchmarks precomputed metrics and cached report latency on a synthetic 100,000-commit repository.
 */
final class BenchmarkScaleCommand extends Command
{
    protected $signature = 'pulse:benchmark-scale {--commits=100000 : Number of synthetic commits to insert}';

    protected $description = 'Stress-test contributor rollup, metrics calculation, and report rendering on a large repository.';

    public function handle(
        ComputeContributorWeeklyStatsAction $weeklyStats,
        RepositoryMetricsCalculator $calculator,
    ): int {
        $total = max(1000, (int) $this->option('commits'));
        $this->info("Seeding synthetic repository with {$total} commits...");

        $repo = Repository::factory()->create([
            'owner' => 'bench',
            'name' => 'scale-'.time(),
            'full_name' => 'bench/scale-'.time(),
            'last_synced_at' => now(),
        ]);

        $contributors = Contributor::factory()->count(20)->create();
        $contributorIds = $contributors->pluck('id')->all();

        $insertStart = hrtime(true);
        $nowStr = now()->toDateTimeString();
        $batch = [];
        for ($i = 0; $i < $total; $i++) {
            $batch[] = [
                'repository_id' => $repo->id,
                'contributor_id' => $contributorIds[$i % 20],
                'sha' => sprintf('%040x', $i + 1),
                'committed_at' => now()->subHours($i % 8000)->toDateTimeString(),
                'additions' => 15,
                'deletions' => 5,
                'is_merge' => ($i % 10) === 0,
                'created_at' => $nowStr,
            ];

            if (count($batch) === 2000) {
                DB::table('commits')->insert($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            DB::table('commits')->insert($batch);
        }
        $insertMs = round((hrtime(true) - $insertStart) / 1_000_000, 1);

        $rollupStart = hrtime(true);
        $weeklyStats->execute($repo);
        $score = $calculator->computeAll($repo);
        $rollupMs = round((hrtime(true) - $rollupStart) / 1_000_000, 1);

        $this->info("Inserted {$total} commits in {$insertMs}ms; precomputed metrics & score ({$score->overall_score}) in {$rollupMs}ms.");

        return self::SUCCESS;
    }
}
