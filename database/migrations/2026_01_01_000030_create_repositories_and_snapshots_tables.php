<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repositories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('github_id')->unique();
            $table->foreignId('github_installation_id')->nullable()->constrained('github_installations')->nullOnDelete();
            $table->string('owner', 100);
            $table->string('name', 150);
            $table->string('full_name', 255)->unique();
            $table->json('previous_full_names')->nullable();
            $table->text('description')->nullable();
            $table->string('homepage_url', 512)->nullable();
            $table->string('language', 64)->nullable()->index();
            $table->string('license_spdx', 64)->nullable()->index();
            $table->string('license_name', 150)->nullable();
            $table->json('topics')->nullable();
            $table->unsignedInteger('stars_count')->default(0)->index();
            $table->unsignedInteger('forks_count')->default(0);
            $table->unsignedInteger('watchers_count')->default(0);
            $table->unsignedInteger('open_issues_count')->default(0);
            $table->unsignedInteger('open_prs_count')->default(0);
            $table->string('default_branch', 150)->default('main');
            $table->boolean('is_archived')->default(false)->index();
            $table->boolean('is_fork')->default(false)->index();
            $table->string('visibility', 16)->default('public')->index();
            $table->string('sync_tier', 16)->default('warm')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_opted_out')->default(false)->index();
            $table->boolean('stats_fallback')->default(false);
            $table->json('hygiene_flags')->nullable();
            $table->timestamp('github_created_at')->nullable();
            $table->timestamp('github_pushed_at')->nullable();
            $table->timestamp('tracking_started_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable()->index();
            $table->timestamp('last_synced_at')->nullable()->index();
            $table->timestamp('next_sync_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['owner', 'name']);
            $table->index(['visibility', 'is_opted_out', 'sync_tier', 'next_sync_at'], 'repos_sync_schedule_idx');
            $table->index(['visibility', 'is_opted_out', 'language', 'stars_count'], 'repos_explore_idx');

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['full_name', 'description'], 'repos_fulltext_idx');
            }
        });

        Schema::create('repository_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission_level', 32)->default('maintain');
            $table->timestamp('verified_at');
            $table->timestamp('last_verified_at');
            $table->timestamp('revoked_at')->nullable();
            $table->json('custom_settings')->nullable();
            $table->timestamps();

            $table->unique(['repository_id', 'user_id']);
            $table->index(['repository_id', 'revoked_at']);
        });

        Schema::create('repository_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->unsignedInteger('stars_count')->default(0);
            $table->unsignedInteger('forks_count')->default(0);
            $table->unsignedInteger('watchers_count')->default(0);
            $table->unsignedInteger('open_issues_count')->default(0);
            $table->unsignedInteger('open_prs_count')->default(0);
            $table->decimal('health_score', 5, 2)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['repository_id', 'snapshot_date']);
            $table->index(['snapshot_date', 'stars_count']);
        });

        Schema::create('repository_traffic_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('views_uniques')->default(0);
            $table->unsignedInteger('clones_count')->default(0);
            $table->unsignedInteger('clones_uniques')->default(0);
            $table->timestamps();

            $table->unique(['repository_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repository_traffic_snapshots');
        Schema::dropIfExists('repository_snapshots');
        Schema::dropIfExists('repository_claims');
        Schema::dropIfExists('repositories');
    }
};
