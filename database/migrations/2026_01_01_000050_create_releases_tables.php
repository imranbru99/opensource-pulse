<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id')->nullable();
            $table->string('tag_name', 150);
            $table->string('name', 255)->nullable();
            $table->string('source_type', 16)->default('release');
            $table->boolean('is_semver')->default(false);
            $table->unsignedInteger('semver_major')->nullable();
            $table->unsignedInteger('semver_minor')->nullable();
            $table->unsignedInteger('semver_patch')->nullable();
            $table->string('semver_prerelease', 100)->nullable();
            $table->boolean('is_prerelease')->default(false)->index();
            $table->boolean('is_draft')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->mediumText('body_markdown')->nullable();
            $table->mediumText('body_html_sanitized')->nullable();
            $table->foreignId('author_contributor_id')->nullable()->constrained('contributors')->nullOnDelete();
            $table->unsignedBigInteger('total_downloads')->default(0);
            $table->timestamps();

            $table->unique(['repository_id', 'tag_name']);
            $table->index(['repository_id', 'is_draft', 'is_prerelease', 'published_at'], 'releases_timeline_idx');
        });

        Schema::create('release_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('release_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id')->unique();
            $table->string('name', 255);
            $table->string('content_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamps();

            $table->index('release_id');
        });

        Schema::create('asset_download_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('release_asset_id')->constrained()->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->unsignedBigInteger('download_count')->default(0);
            $table->unsignedInteger('daily_delta')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['release_asset_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_download_snapshots');
        Schema::dropIfExists('release_assets');
        Schema::dropIfExists('releases');
    }
};
