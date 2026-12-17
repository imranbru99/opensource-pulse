<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('github_installations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('installation_id')->unique();
            $table->unsignedBigInteger('account_github_id')->index();
            $table->string('account_login', 100);
            $table->string('account_type', 32)->default('User');
            $table->foreignId('installed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('permissions')->nullable();
            $table->json('events')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('uninstalled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('server_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 100);
            $table->text('token');
            $table->char('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('rest_limit')->nullable();
            $table->unsignedInteger('rest_remaining')->nullable();
            $table->timestamp('rest_reset_at')->nullable();
            $table->unsignedInteger('graphql_limit')->nullable();
            $table->unsignedInteger('graphql_remaining')->nullable();
            $table->timestamp('graphql_reset_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_error', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_tokens');
        Schema::dropIfExists('github_installations');
    }
};
