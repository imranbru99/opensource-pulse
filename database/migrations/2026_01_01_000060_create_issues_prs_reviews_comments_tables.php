<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id');
            $table->unsignedInteger('number');
            $table->foreignId('author_contributor_id')->nullable()->constrained('contributors')->nullOnDelete();
            $table->string('state', 16)->default('open');
            $table->string('state_reason', 32)->nullable();
            $table->boolean('is_author_bot')->default(false);
            $table->json('labels')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('first_human_response_at')->nullable();
            $table->timestamp('github_updated_at');
            $table->timestamps();

            $table->unique(['repository_id', 'number']);
            $table->unique(['repository_id', 'github_id']);
            $table->index(['repository_id', 'state', 'opened_at']);
            $table->index(['repository_id', 'closed_at']);
        });

        Schema::create('pull_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id');
            $table->unsignedInteger('number');
            $table->foreignId('author_contributor_id')->nullable()->constrained('contributors')->nullOnDelete();
            $table->string('state', 16)->default('open');
            $table->boolean('is_draft')->default(false);
            $table->boolean('is_author_bot')->default(false);
            $table->unsignedInteger('additions')->default(0);
            $table->unsignedInteger('deletions')->default(0);
            $table->unsignedInteger('changed_files')->default(0);
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('merged_at')->nullable();
            $table->timestamp('first_human_response_at')->nullable();
            $table->timestamp('first_review_at')->nullable();
            $table->timestamp('github_updated_at');
            $table->timestamps();

            $table->unique(['repository_id', 'number']);
            $table->unique(['repository_id', 'github_id']);
            $table->index(['repository_id', 'state', 'opened_at']);
            $table->index(['repository_id', 'merged_at']);
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pull_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id');
            $table->foreignId('author_contributor_id')->nullable()->constrained('contributors')->nullOnDelete();
            $table->string('state', 32);
            $table->boolean('is_author_bot')->default(false);
            $table->timestamp('submitted_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['repository_id', 'github_id']);
            $table->index(['pull_request_id', 'submitted_at']);
        });

        Schema::create('comments_meta', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('commentable_type', 16);
            $table->unsignedBigInteger('commentable_id');
            $table->unsignedBigInteger('github_id');
            $table->foreignId('author_contributor_id')->nullable()->constrained('contributors')->nullOnDelete();
            $table->boolean('is_author_bot')->default(false);
            $table->timestamp('commented_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['repository_id', 'github_id']);
            $table->index(['commentable_type', 'commentable_id', 'commented_at'], 'comments_meta_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments_meta');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('pull_requests');
        Schema::dropIfExists('issues');
    }
};
