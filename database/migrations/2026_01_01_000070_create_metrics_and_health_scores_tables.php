<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scoring_formulas', function (Blueprint $table): void {
            $table->id();
            $table->string('version', 32)->unique();
            $table->json('weights');
            $table->json('thresholds');
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('repository_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('metric_key', 64);
            $table->unsignedSmallInteger('window_days')->default(90);
            $table->boolean('exclude_bots')->default(true);
            $table->decimal('value', 16, 4)->nullable();
            $table->decimal('value_p75', 16, 4)->nullable();
            $table->unsignedInteger('sample_size')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('computed_at');

            $table->unique(['repository_id', 'metric_key', 'window_days', 'exclude_bots'], 'repo_metrics_uq');
            $table->index(['metric_key', 'window_days', 'exclude_bots', 'value'], 'repo_metrics_rank_idx');
        });

        Schema::create('health_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('formula_version', 32);
            $table->unsignedSmallInteger('window_days')->default(90);
            $table->boolean('exclude_bots')->default(true);
            $table->string('status', 32)->default('scored');
            $table->boolean('maintenance_mode')->default(false);
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->decimal('data_coverage_pct', 5, 2)->default(0);
            $table->decimal('activity_score', 5, 2)->nullable();
            $table->decimal('responsiveness_score', 5, 2)->nullable();
            $table->decimal('contributor_resilience_score', 5, 2)->nullable();
            $table->decimal('release_reliability_score', 5, 2)->nullable();
            $table->decimal('hygiene_score', 5, 2)->nullable();
            $table->json('explanation');
            $table->boolean('is_current')->default(true)->index();
            $table->timestamp('computed_at');

            $table->index(['repository_id', 'is_current', 'window_days', 'exclude_bots'], 'hs_current_lookup_idx');
            $table->index(['repository_id', 'computed_at'], 'hs_history_idx');
            $table->index(['is_current', 'status', 'overall_score'], 'hs_explore_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_scores');
        Schema::dropIfExists('repository_metrics');
        Schema::dropIfExists('scoring_formulas');
    }
};
