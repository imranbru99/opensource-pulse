<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('github_id')->nullable()->unique();
            $table->string('login', 100)->nullable()->index();
            $table->string('display_name', 150)->nullable();
            $table->string('avatar_url', 512)->nullable();
            $table->string('company', 150)->nullable();
            $table->boolean('is_bot')->default(false)->index();
            $table->boolean('is_anonymized')->default(false);
            $table->timestamps();
        });

        Schema::create('repository_contributors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contributor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('first_commit_at')->nullable();
            $table->timestamp('last_commit_at')->nullable();
            $table->unsignedInteger('commits_count')->default(0);
            $table->unsignedInteger('non_merge_commits_count')->default(0);
            $table->unsignedInteger('prs_authored_count')->default(0);
            $table->unsignedInteger('reviews_given_count')->default(0);
            $table->unsignedInteger('issues_opened_count')->default(0);
            $table->boolean('is_maintainer')->default(false);
            $table->timestamps();

            $table->unique(['repository_id', 'contributor_id']);
            $table->index(['repository_id', 'non_merge_commits_count']);
            $table->index(['repository_id', 'last_commit_at']);
        });

        Schema::create('commits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contributor_id')->nullable()->constrained()->nullOnDelete();
            $table->char('sha', 40);
            $table->timestamp('committed_at');
            $table->unsignedInteger('additions')->nullable();
            $table->unsignedInteger('deletions')->nullable();
            $table->boolean('is_merge')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->unique(['repository_id', 'sha']);
            $table->index(['repository_id', 'committed_at']);
            $table->index(['repository_id', 'is_merge', 'committed_at', 'contributor_id'], 'commits_analytics_idx');
        });

        Schema::create('contributor_weekly_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contributor_id')->constrained()->cascadeOnDelete();
            $table->date('week_start_date');
            $table->unsignedInteger('commits_count')->default(0);
            $table->unsignedInteger('non_merge_commits_count')->default(0);
            $table->unsignedInteger('additions')->default(0);
            $table->unsignedInteger('deletions')->default(0);
            $table->unsignedInteger('prs_merged_count')->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->boolean('is_bot')->default(false);
            $table->timestamps();

            $table->unique(['repository_id', 'contributor_id', 'week_start_date'], 'cws_repo_contrib_week_uq');
            $table->index(['repository_id', 'is_bot', 'week_start_date'], 'cws_repo_bot_week_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributor_weekly_stats');
        Schema::dropIfExists('commits');
        Schema::dropIfExists('repository_contributors');
        Schema::dropIfExists('contributors');
    }
};
