<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger_type', 24)->default('scheduled');
            $table->string('status', 24)->default('queued')->index();
            $table->string('current_stage', 32)->nullable();
            $table->unsignedTinyInteger('progress_pct')->default(0);
            $table->json('stats')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['repository_id', 'created_at']);
        });

        Schema::create('sync_cursors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('resource_type', 48);
            $table->string('cursor', 255)->nullable();
            $table->string('etag', 128)->nullable();
            $table->string('last_modified', 64)->nullable();
            $table->timestamp('window_since')->nullable();
            $table->timestamp('window_until')->nullable();
            $table->timestamp('last_item_timestamp')->nullable();
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['repository_id', 'resource_type']);
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->string('delivery_id', 128)->unique();
            $table->string('event', 64)->index();
            $table->string('action', 64)->nullable();
            $table->unsignedBigInteger('installation_id')->nullable()->index();
            $table->unsignedBigInteger('repository_github_id')->nullable()->index();
            $table->string('status', 24)->default('received');
            $table->text('error_message')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
        });

        Schema::create('api_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('token_source', 24);
            $table->string('token_identifier', 64);
            $table->string('api_type', 16);
            $table->string('endpoint', 150);
            $table->unsignedSmallInteger('http_status');
            $table->unsignedSmallInteger('cost')->default(1);
            $table->unsignedInteger('remaining')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->foreignId('repository_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 64);
            $table->string('key', 100);
            $table->json('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['group', 'key']);
        });

        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 200);
            $table->string('meta_description', 320)->nullable();
            $table->mediumText('body_markdown');
            $table->mediumText('body_html_sanitized')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 24)->default('blog')->index();
            $table->string('slug', 160)->unique();
            $table->string('title', 200);
            $table->text('excerpt')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->mediumText('body_markdown');
            $table->mediumText('body_html_sanitized')->nullable();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('removal_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_type', 32);
            $table->string('target_identifier', 255);
            $table->string('requester_name', 150);
            $table->string('requester_email', 255);
            $table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_method', 32)->default('manual_review');
            $table->text('reason')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_insights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('window_days')->default(90);
            $table->string('provider', 32);
            $table->string('model', 64);
            $table->char('input_hash', 64);
            $table->text('summary_markdown');
            $table->text('summary_html_sanitized');
            $table->unsignedInteger('tokens_used')->default(0);
            $table->decimal('estimated_cost_usd', 8, 6)->default(0);
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['repository_id', 'window_days', 'input_hash'], 'ai_insights_cache_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_insights');
        Schema::dropIfExists('removal_requests');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('api_usage_logs');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('sync_cursors');
        Schema::dropIfExists('sync_runs');
    }
};
