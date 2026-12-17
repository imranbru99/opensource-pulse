# OpenSource Pulse — Entity Relationship Diagram & Database Schema

> **Engine:** MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`) · All tables enforce foreign keys, unique constraints, and targeted composite indexes for precomputed reads and 100,000+ commit scale.

---

## 1. High-Level ERD

```mermaid
erDiagram
    users ||--o{ github_accounts : has
    users ||--o{ github_installations : installs
    users ||--o{ repository_claims : claims
    users ||--o{ watchlists : owns
    users ||--o{ collections : owns
    users ||--o{ alert_rules : configures
    users ||--o{ audit_logs : performs

    github_installations ||--o{ repositories : covers

    repositories ||--o{ repository_snapshots : "daily snapshots"
    repositories ||--o{ repository_traffic_snapshots : "maintainer traffic"
    repositories ||--o{ repository_contributors : has
    contributors ||--o{ repository_contributors : contributes

    repositories ||--o{ commits : contains
    contributors ||--o{ commits : authors

    repositories ||--o{ releases : publishes
    releases ||--o{ release_assets : includes
    release_assets ||--o{ asset_download_snapshots : tracks

    repositories ||--o{ issues : tracks
    repositories ||--o{ pull_requests : tracks
    pull_requests ||--o{ reviews : receives
    repositories ||--o{ comments_meta : logs

    repositories ||--o{ contributor_weekly_stats : aggregates
    repositories ||--o{ repository_metrics : precomputes
    repositories ||--o{ health_scores : scores
    repositories ||--o{ sync_runs : executes
    repositories ||--o{ sync_cursors : checkpoints
    repositories ||--o{ alert_rules : monitors
    alert_rules ||--o{ alert_events : triggers
    collections ||--o{ collection_repositories : groups
    repositories ||--o{ collection_repositories : belongs
    watchlists ||--o{ watchlist_repositories : tracks
    repositories ||--o{ watchlist_repositories : watched
```

---

## 2. Detailed Table Specifications

### 2.1 Identity, Auth & GitHub Connections

#### `users`
- `id` BIGINT PK
- `name` VARCHAR(255)
- `email` VARCHAR(255) NULL UNIQUE (GitHub accounts may have private email)
- `avatar_url` VARCHAR(512) NULL
- `role` VARCHAR(32) DEFAULT `'user'` (`user`, `maintainer`, `admin`) — indexed
- `locale` VARCHAR(10) DEFAULT `'en'`
- `theme` VARCHAR(16) DEFAULT `'system'` (`light`, `dark`, `system`)
- `digest_frequency` VARCHAR(16) DEFAULT `'weekly'` (`none`, `weekly`)
- `email_verified_at` TIMESTAMP NULL
- `password` VARCHAR(255) NULL (nullable for pure OAuth users; usable by seeded/local admin)
- `remember_token`, `created_at`, `updated_at`, `deleted_at` (soft delete for grace/audit)

#### `github_accounts`
- `id` BIGINT PK
- `user_id` BIGINT FK -> `users.id` CASCADE
- `github_user_id` BIGINT UNSIGNED UNIQUE
- `login` VARCHAR(100) INDEX
- `avatar_url` VARCHAR(512) NULL
- `access_token` TEXT (encrypted cast; never logged)
- `refresh_token` TEXT NULL (encrypted cast)
- `token_expires_at` TIMESTAMP NULL
- `scopes` JSON (array of granted OAuth scopes)
- `revoked_at` TIMESTAMP NULL
- `created_at`, `updated_at`

#### `github_installations`
- `id` BIGINT PK
- `installation_id` BIGINT UNSIGNED UNIQUE
- `account_github_id` BIGINT UNSIGNED INDEX
- `account_login` VARCHAR(100)
- `account_type` VARCHAR(32) (`User`, `Organization`)
- `installed_by_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `permissions` JSON
- `events` JSON
- `suspended_at` TIMESTAMP NULL
- `uninstalled_at` TIMESTAMP NULL
- `created_at`, `updated_at`

#### `server_tokens` *(Admin-managed pool for public repo syncing)*
- `id` BIGINT PK
- `label` VARCHAR(100)
- `token` TEXT (encrypted cast)
- `token_hash` CHAR(64) UNIQUE (SHA-256 for Redis rate-limit key without exposing token)
- `is_active` BOOLEAN DEFAULT `true` INDEX
- `rest_limit` INT UNSIGNED NULL
- `rest_remaining` INT UNSIGNED NULL
- `rest_reset_at` TIMESTAMP NULL
- `graphql_limit` INT UNSIGNED NULL
- `graphql_remaining` INT UNSIGNED NULL
- `graphql_reset_at` TIMESTAMP NULL
- `last_used_at` TIMESTAMP NULL
- `last_error` VARCHAR(255) NULL
- `created_at`, `updated_at`

#### `personal_access_tokens` *(Laravel Sanctum standard table)*

---

### 2.2 Repositories, Claims & Snapshots

#### `repositories`
- `id` BIGINT PK
- `github_id` BIGINT UNSIGNED UNIQUE *(immutable anchor for renames/transfers)*
- `github_installation_id` BIGINT NULL FK -> `github_installations.id` SET NULL
- `owner` VARCHAR(100) NOT NULL
- `name` VARCHAR(150) NOT NULL
- `full_name` VARCHAR(255) NOT NULL UNIQUE (`owner/name`)
- `previous_full_names` JSON NULL *(for 301 redirects after rename/transfer)*
- `description` TEXT NULL
- `homepage_url` VARCHAR(512) NULL
- `language` VARCHAR(64) NULL INDEX
- `license_spdx` VARCHAR(64) NULL INDEX
- `license_name` VARCHAR(150) NULL
- `topics` JSON NULL
- `stars_count` INT UNSIGNED DEFAULT 0 INDEX
- `forks_count` INT UNSIGNED DEFAULT 0
- `watchers_count` INT UNSIGNED DEFAULT 0
- `open_issues_count` INT UNSIGNED DEFAULT 0
- `open_prs_count` INT UNSIGNED DEFAULT 0
- `default_branch` VARCHAR(150) DEFAULT `'main'`
- `is_archived` BOOLEAN DEFAULT `false` INDEX
- `is_fork` BOOLEAN DEFAULT `false` INDEX
- `visibility` VARCHAR(16) DEFAULT `'public'` INDEX (`public`, `private`)
- `sync_tier` VARCHAR(16) DEFAULT `'warm'` INDEX (`hot`, `warm`, `cold`)
- `is_featured` BOOLEAN DEFAULT `false` INDEX
- `is_opted_out` BOOLEAN DEFAULT `false` INDEX *(data removal tombstone)*
- `stats_fallback` BOOLEAN DEFAULT `false` *(true when >10k commits / 422 detected)*
- `hygiene_flags` JSON NULL *(`readme`, `license`, `contributing`, `code_of_conduct`, `security_policy`, `issue_template`, `pr_template`, `ci_workflows`)*
- `github_created_at` TIMESTAMP NULL
- `github_pushed_at` TIMESTAMP NULL
- `tracking_started_at` TIMESTAMP NULL *(displayed on star/fork/watcher trend charts)*
- `last_viewed_at` TIMESTAMP NULL INDEX
- `last_synced_at` TIMESTAMP NULL INDEX
- `next_sync_at` TIMESTAMP NULL INDEX
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(owner, name)`, `INDEX(visibility, is_opted_out, sync_tier, next_sync_at)`, `INDEX(visibility, is_opted_out, language, stars_count)`, `FULLTEXT(full_name, description)`

#### `repository_claims` *(Maintainer verification & custom page config)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `user_id` BIGINT FK -> `users.id` CASCADE
- `permission_level` VARCHAR(32) (`admin`, `maintain`)
- `verified_at` TIMESTAMP NOT NULL
- `last_verified_at` TIMESTAMP NOT NULL
- `revoked_at` TIMESTAMP NULL
- `custom_settings` JSON NULL *(pinned note, docs link, banner toggle, private insights visibility)*
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, user_id)`, `INDEX(repository_id, revoked_at)`

#### `repository_snapshots` *(Daily historical time-series)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `snapshot_date` DATE NOT NULL
- `stars_count` INT UNSIGNED NOT NULL
- `forks_count` INT UNSIGNED NOT NULL
- `watchers_count` INT UNSIGNED NOT NULL
- `open_issues_count` INT UNSIGNED NOT NULL
- `open_prs_count` INT UNSIGNED NOT NULL
- `health_score` DECIMAL(5,2) NULL
- `created_at` TIMESTAMP
- **Indexes:** `UNIQUE(repository_id, snapshot_date)`, `INDEX(snapshot_date, stars_count)`

#### `repository_traffic_snapshots` *(Verified maintainers only; 14-day GitHub window preserved daily)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `snapshot_date` DATE NOT NULL
- `views_count` INT UNSIGNED NOT NULL DEFAULT 0
- `views_uniques` INT UNSIGNED NOT NULL DEFAULT 0
- `clones_count` INT UNSIGNED NOT NULL DEFAULT 0
- `clones_uniques` INT UNSIGNED NOT NULL DEFAULT 0
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, snapshot_date)`

---

### 2.3 Contributors & Commits

#### `contributors` *(No email addresses stored)*
- `id` BIGINT PK
- `github_id` BIGINT UNSIGNED NULL UNIQUE *(nullable for unlinked git authors)*
- `login` VARCHAR(100) NULL INDEX
- `display_name` VARCHAR(150) NULL
- `avatar_url` VARCHAR(512) NULL
- `company` VARCHAR(150) NULL *(normalized org for elephant factor when available)*
- `is_bot` BOOLEAN DEFAULT `false` INDEX
- `is_anonymized` BOOLEAN DEFAULT `false` *(for opt-out removal requests)*
- `created_at`, `updated_at`

#### `repository_contributors`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `contributor_id` BIGINT FK -> `contributors.id` CASCADE
- `first_commit_at` TIMESTAMP NULL
- `last_commit_at` TIMESTAMP NULL
- `commits_count` INT UNSIGNED DEFAULT 0
- `non_merge_commits_count` INT UNSIGNED DEFAULT 0
- `prs_authored_count` INT UNSIGNED DEFAULT 0
- `reviews_given_count` INT UNSIGNED DEFAULT 0
- `issues_opened_count` INT UNSIGNED DEFAULT 0
- `is_maintainer` BOOLEAN DEFAULT `false`
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, contributor_id)`, `INDEX(repository_id, non_merge_commits_count DESC)`, `INDEX(repository_id, last_commit_at)`

#### `commits` *(Never stores commit email)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `sha` CHAR(40) NOT NULL
- `committed_at` TIMESTAMP NOT NULL
- `additions` INT UNSIGNED NULL *(nullable when >10k fallback unavailable)*
- `deletions` INT UNSIGNED NULL
- `is_merge` BOOLEAN DEFAULT `false`
- `created_at` TIMESTAMP
- **Indexes:** `UNIQUE(repository_id, sha)`, `INDEX(repository_id, committed_at)`, `INDEX(repository_id, is_merge, committed_at, contributor_id)`

#### `contributor_weekly_stats` *(Precomputed weekly rollups for charts, bus factor & retention)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `contributor_id` BIGINT FK -> `contributors.id` CASCADE
- `week_start_date` DATE NOT NULL *(ISO Monday)*
- `commits_count` INT UNSIGNED DEFAULT 0
- `non_merge_commits_count` INT UNSIGNED DEFAULT 0
- `additions` INT UNSIGNED DEFAULT 0
- `deletions` INT UNSIGNED DEFAULT 0
- `prs_merged_count` INT UNSIGNED DEFAULT 0
- `reviews_count` INT UNSIGNED DEFAULT 0
- `is_bot` BOOLEAN DEFAULT `false`
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, contributor_id, week_start_date)`, `INDEX(repository_id, is_bot, week_start_date)`

---

### 2.4 Releases & Downloads

#### `releases`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `github_id` BIGINT UNSIGNED NULL *(NULL when synthesized from git tag fallback)*
- `tag_name` VARCHAR(150) NOT NULL
- `name` VARCHAR(255) NULL
- `source_type` VARCHAR(16) DEFAULT `'release'` (`release`, `tag`)
- `is_semver` BOOLEAN DEFAULT `false`
- `semver_major` INT UNSIGNED NULL
- `semver_minor` INT UNSIGNED NULL
- `semver_patch` INT UNSIGNED NULL
- `semver_prerelease` VARCHAR(100) NULL
- `is_prerelease` BOOLEAN DEFAULT `false` INDEX
- `is_draft` BOOLEAN DEFAULT `false` INDEX
- `published_at` TIMESTAMP NULL INDEX
- `body_markdown` MEDIUMTEXT NULL
- `body_html_sanitized` MEDIUMTEXT NULL *(pre-sanitized via CommonMark + Symfony HtmlSanitizer)*
- `author_contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `total_downloads` BIGINT UNSIGNED DEFAULT 0
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, tag_name)`, `INDEX(repository_id, is_draft, is_prerelease, published_at DESC)`

#### `release_assets`
- `id` BIGINT PK
- `release_id` BIGINT FK -> `releases.id` CASCADE
- `github_id` BIGINT UNSIGNED UNIQUE
- `name` VARCHAR(255) NOT NULL
- `content_type` VARCHAR(150) NULL
- `size_bytes` BIGINT UNSIGNED DEFAULT 0
- `download_count` BIGINT UNSIGNED DEFAULT 0
- `created_at`, `updated_at`
- **Indexes:** `INDEX(release_id)`

#### `asset_download_snapshots`
- `id` BIGINT PK
- `release_asset_id` BIGINT FK -> `release_assets.id` CASCADE
- `snapshot_date` DATE NOT NULL
- `download_count` BIGINT UNSIGNED NOT NULL
- `daily_delta` INT UNSIGNED DEFAULT 0
- `created_at` TIMESTAMP
- **Indexes:** `UNIQUE(release_asset_id, snapshot_date)`

---

### 2.5 Issues, Pull Requests, Reviews & Comments Metadata

#### `issues`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `github_id` BIGINT UNSIGNED NOT NULL
- `number` INT UNSIGNED NOT NULL
- `author_contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `state` VARCHAR(16) NOT NULL (`open`, `closed`)
- `state_reason` VARCHAR(32) NULL (`completed`, `not_planned`, `reopened`)
- `is_author_bot` BOOLEAN DEFAULT `false`
- `labels` JSON NULL
- `opened_at` TIMESTAMP NOT NULL
- `closed_at` TIMESTAMP NULL
- `first_human_response_at` TIMESTAMP NULL *(precomputed from `comments_meta` excluding author & bots)*
- `github_updated_at` TIMESTAMP NOT NULL
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, number)`, `UNIQUE(repository_id, github_id)`, `INDEX(repository_id, state, opened_at)`, `INDEX(repository_id, closed_at)`

#### `pull_requests`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `github_id` BIGINT UNSIGNED NOT NULL
- `number` INT UNSIGNED NOT NULL
- `author_contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `state` VARCHAR(16) NOT NULL (`open`, `closed`, `merged`)
- `is_draft` BOOLEAN DEFAULT `false`
- `is_author_bot` BOOLEAN DEFAULT `false`
- `additions` INT UNSIGNED DEFAULT 0
- `deletions` INT UNSIGNED DEFAULT 0
- `changed_files` INT UNSIGNED DEFAULT 0
- `opened_at` TIMESTAMP NOT NULL
- `closed_at` TIMESTAMP NULL
- `merged_at` TIMESTAMP NULL
- `first_human_response_at` TIMESTAMP NULL
- `first_review_at` TIMESTAMP NULL
- `github_updated_at` TIMESTAMP NOT NULL
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, number)`, `UNIQUE(repository_id, github_id)`, `INDEX(repository_id, state, opened_at)`, `INDEX(repository_id, merged_at)`

#### `reviews`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `pull_request_id` BIGINT FK -> `pull_requests.id` CASCADE
- `github_id` BIGINT UNSIGNED NOT NULL
- `author_contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `state` VARCHAR(32) NOT NULL (`APPROVED`, `CHANGES_REQUESTED`, `COMMENTED`, `DISMISSED`)
- `is_author_bot` BOOLEAN DEFAULT `false`
- `submitted_at` TIMESTAMP NOT NULL
- `created_at` TIMESTAMP
- **Indexes:** `UNIQUE(repository_id, github_id)`, `INDEX(pull_request_id, submitted_at)`

#### `comments_meta` *(Timestamps & author only — NEVER comment bodies)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `commentable_type` VARCHAR(16) NOT NULL (`issue`, `pull_request`)
- `commentable_id` BIGINT NOT NULL
- `github_id` BIGINT UNSIGNED NOT NULL
- `author_contributor_id` BIGINT NULL FK -> `contributors.id` SET NULL
- `is_author_bot` BOOLEAN DEFAULT `false`
- `commented_at` TIMESTAMP NOT NULL
- `created_at` TIMESTAMP
- **Indexes:** `UNIQUE(repository_id, github_id)`, `INDEX(commentable_type, commentable_id, commented_at)`

---

### 2.6 Precomputed Metrics & Health Scores

#### `repository_metrics`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `metric_key` VARCHAR(64) NOT NULL *(e.g. `commits_count`, `issue_first_response_median_hours`, `bus_factor`)*
- `window_days` SMALLINT UNSIGNED NOT NULL (`0` for point-in-time/all-time, `30`, `90`, `180`, `365`)
- `exclude_bots` BOOLEAN NOT NULL DEFAULT `true`
- `value` DECIMAL(16,4) NULL *(NULL = Not enough data; never stored as 0 when missing)*
- `value_p75` DECIMAL(16,4) NULL *(optional companion p75 for duration metrics)*
- `sample_size` INT UNSIGNED NOT NULL DEFAULT 0
- `metadata` JSON NULL *(extra breakdown e.g. semver mix, retention cohorts)*
- `computed_at` TIMESTAMP NOT NULL
- **Indexes:** `UNIQUE(repository_id, metric_key, window_days, exclude_bots)`, `INDEX(metric_key, window_days, exclude_bots, value)`

#### `health_scores`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `formula_version` VARCHAR(32) NOT NULL
- `window_days` SMALLINT UNSIGNED NOT NULL DEFAULT 90
- `exclude_bots` BOOLEAN NOT NULL DEFAULT `true`
- `status` VARCHAR(32) NOT NULL (`scored`, `insufficient_data`, `archived`)
- `maintenance_mode` BOOLEAN NOT NULL DEFAULT `false`
- `overall_score` DECIMAL(5,2) NULL *(NULL when archived or coverage < 60%)*
- `data_coverage_pct` DECIMAL(5,2) NOT NULL
- `activity_score` DECIMAL(5,2) NULL
- `responsiveness_score` DECIMAL(5,2) NULL
- `contributor_resilience_score` DECIMAL(5,2) NULL
- `release_reliability_score` DECIMAL(5,2) NULL
- `hygiene_score` DECIMAL(5,2) NULL
- `explanation` JSON NOT NULL *(weights used, sub-metric breakdown, `strongest_factors[3]`, `weakest_factors[3]`, maintenance-mode rationale)*
- `is_current` BOOLEAN NOT NULL DEFAULT `true` INDEX
- `computed_at` TIMESTAMP NOT NULL
- **Indexes:** `INDEX(repository_id, is_current, window_days, exclude_bots)`, `INDEX(repository_id, computed_at DESC)`, `INDEX(is_current, status, overall_score DESC)`

#### `scoring_formulas` *(Versioned admin weight configurations)*
- `id` BIGINT PK
- `version` VARCHAR(32) UNIQUE *(e.g. `v1.0`, `v1.1`)*
- `weights` JSON NOT NULL *(`activity`, `responsiveness`, `contributor_resilience`, `release_reliability`, `hygiene` summing to 100)*
- `thresholds` JSON NOT NULL *(sub-metric normalization curves & min sample sizes)*
- `is_active` BOOLEAN DEFAULT `false` INDEX
- `created_by_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `notes` TEXT NULL
- `created_at`, `updated_at`

---

### 2.7 Watchlists, Collections & Alerts

#### `watchlists` & `watchlist_repositories`
- `watchlists`: `id`, `user_id` FK, `name`, `created_at`, `updated_at`
- `watchlist_repositories`: `id`, `watchlist_id` FK, `repository_id` FK, `notes` TEXT NULL, `created_at` — `UNIQUE(watchlist_id, repository_id)`

#### `collections` & `collection_repositories`
- `collections`: `id`, `user_id` FK, `name`, `slug` UNIQUE, `description` TEXT NULL, `tags` JSON NULL, `is_public` BOOLEAN DEFAULT `false` INDEX, `created_at`, `updated_at`
- `collection_repositories`: `id`, `collection_id` FK, `repository_id` FK, `sort_order` INT DEFAULT 0, `notes` TEXT NULL, `created_at` — `UNIQUE(collection_id, repository_id)`

#### `alert_rules`
- `id` BIGINT PK
- `user_id` BIGINT FK -> `users.id` CASCADE
- `repository_id` BIGINT NULL FK -> `repositories.id` CASCADE *(NULL if targeting a collection)*
- `collection_id` BIGINT NULL FK -> `collections.id` CASCADE
- `rule_type` VARCHAR(48) NOT NULL (`new_release`, `score_drop`, `no_commits_days`, `response_time_above`, `bus_factor_drop`)
- `threshold` JSON NOT NULL *(e.g. `{"points": 10}`, `{"days": 30}`, `{"hours": 72}`, `{"min_bus_factor": 2}`)*
- `channels` JSON NOT NULL *(`["email", "in_app", "webhook", "slack", "discord"]`)*
- `webhook_url` VARCHAR(512) NULL
- `webhook_secret` TEXT NULL (encrypted cast; signs `X-Pulse-Signature-256`)
- `is_digest` BOOLEAN DEFAULT `false`
- `cooldown_hours` SMALLINT UNSIGNED DEFAULT 24
- `is_active` BOOLEAN DEFAULT `true` INDEX
- `unsubscribe_token` CHAR(64) UNIQUE
- `last_triggered_at` TIMESTAMP NULL
- `created_at`, `updated_at`

#### `alert_events`
- `id` BIGINT PK
- `alert_rule_id` BIGINT FK -> `alert_rules.id` CASCADE
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `dedup_key` VARCHAR(128) NOT NULL UNIQUE *(prevents duplicate alerts for the same release/threshold breach)*
- `payload` JSON NOT NULL
- `dispatched_channels` JSON NULL
- `status` VARCHAR(24) DEFAULT `'pending'` (`pending`, `sent`, `failed`, `suppressed`)
- `triggered_at` TIMESTAMP NOT NULL
- `sent_at` TIMESTAMP NULL
- `created_at`, `updated_at`

#### `notifications` *(Standard Laravel database notifications table)*

---

### 2.8 Sync Ops, Webhooks, Telemetry, Content & Governance

#### `sync_runs`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `triggered_by_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `trigger_type` VARCHAR(24) NOT NULL (`initial_backfill`, `scheduled`, `manual`, `webhook`)
- `status` VARCHAR(24) NOT NULL (`queued`, `running`, `paused_rate_limit`, `completed`, `failed`, `cancelled`)
- `current_stage` VARCHAR(32) NULL
- `progress_pct` TINYINT UNSIGNED DEFAULT 0
- `stats` JSON NULL *(records synced per entity, API calls, GraphQL cost)*
- `error_message` TEXT NULL
- `started_at` TIMESTAMP NULL
- `finished_at` TIMESTAMP NULL
- `created_at`, `updated_at`
- **Indexes:** `INDEX(repository_id, created_at DESC)`, `INDEX(status, created_at)`

#### `sync_cursors`
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `resource_type` VARCHAR(48) NOT NULL (`metadata`, `commits`, `releases`, `tags`, `issues`, `pull_requests`, `community_profile`, `workflows`, `traffic_views`, `traffic_clones`, `stats_contributors`)
- `cursor` VARCHAR(255) NULL *(GraphQL `endCursor`)*
- `etag` VARCHAR(128) NULL
- `last_modified` VARCHAR(64) NULL
- `window_since` TIMESTAMP NULL
- `window_until` TIMESTAMP NULL
- `last_item_timestamp` TIMESTAMP NULL
- `attempt_count` TINYINT UNSIGNED DEFAULT 0
- `updated_at` TIMESTAMP
- **Indexes:** `UNIQUE(repository_id, resource_type)`

#### `webhook_deliveries`
- `id` BIGINT PK
- `delivery_id` VARCHAR(128) UNIQUE *(GitHub `X-GitHub-Delivery`; deduplicates replays)*
- `event` VARCHAR(64) NOT NULL INDEX
- `action` VARCHAR(64) NULL
- `installation_id` BIGINT UNSIGNED NULL INDEX
- `repository_github_id` BIGINT UNSIGNED NULL INDEX
- `status` VARCHAR(24) DEFAULT `'received'` (`received`, `processed`, `ignored`, `failed`)
- `error_message` TEXT NULL
- `received_at` TIMESTAMP NOT NULL
- `processed_at` TIMESTAMP NULL

#### `api_usage_logs`
- `id` BIGINT PK
- `token_source` VARCHAR(24) NOT NULL (`installation`, `user_oauth`, `server_pool`)
- `token_identifier` VARCHAR(64) NOT NULL *(hashed ID, never raw token)*
- `api_type` VARCHAR(16) NOT NULL (`graphql`, `rest`)
- `endpoint` VARCHAR(150) NOT NULL
- `http_status` SMALLINT UNSIGNED NOT NULL
- `cost` SMALLINT UNSIGNED DEFAULT 1
- `remaining` INT UNSIGNED NULL
- `duration_ms` INT UNSIGNED NOT NULL
- `repository_id` BIGINT NULL FK -> `repositories.id` SET NULL
- `created_at` TIMESTAMP INDEX

#### `audit_logs`
- `id` BIGINT PK
- `actor_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `action` VARCHAR(100) NOT NULL INDEX
- `auditable_type` VARCHAR(120) NULL
- `auditable_id` BIGINT NULL
- `old_values` JSON NULL
- `new_values` JSON NULL
- `ip_address` VARCHAR(45) NULL
- `user_agent` VARCHAR(255) NULL
- `created_at` TIMESTAMP INDEX

#### `settings`
- `id` BIGINT PK
- `group` VARCHAR(64) NOT NULL
- `key` VARCHAR(100) NOT NULL
- `value` JSON NULL
- `is_encrypted` BOOLEAN DEFAULT `false`
- `updated_by_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(group, key)`

#### `pages` & `posts` *(Admin-managed CMS & Changelog/Blog)*
- `pages`: `id`, `slug` UNIQUE, `title`, `meta_description`, `body_markdown`, `body_html_sanitized`, `is_published`, `published_at`, `updated_by_user_id`, `created_at`, `updated_at`
- `posts`: `id`, `type` (`blog`, `changelog`), `slug` UNIQUE, `title`, `excerpt`, `meta_description`, `body_markdown`, `body_html_sanitized`, `author_user_id` FK, `is_published`, `published_at`, `created_at`, `updated_at`

#### `removal_requests` *(Opt-out & privacy governance)*
- `id` BIGINT PK
- `request_type` VARCHAR(32) NOT NULL (`contributor_anonymize`, `repository_remove`)
- `target_identifier` VARCHAR(255) NOT NULL *(GitHub login or `owner/repo`)*
- `requester_name` VARCHAR(150) NOT NULL
- `requester_email` VARCHAR(255) NOT NULL
- `requester_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `verification_method` VARCHAR(32) NOT NULL (`github_oauth`, `manual_review`)
- `reason` TEXT NULL
- `status` VARCHAR(24) DEFAULT `'pending'` (`pending`, `approved`, `rejected`, `completed`) INDEX
- `reviewed_by_user_id` BIGINT NULL FK -> `users.id` SET NULL
- `reviewed_at` TIMESTAMP NULL
- `resolution_notes` TEXT NULL
- `created_at`, `updated_at`

#### `ai_insights` *(Optional Module M12; empty when AI disabled)*
- `id` BIGINT PK
- `repository_id` BIGINT FK -> `repositories.id` CASCADE
- `window_days` SMALLINT UNSIGNED DEFAULT 90
- `provider` VARCHAR(32) NOT NULL (`openai`, `gemini`)
- `model` VARCHAR(64) NOT NULL
- `input_hash` CHAR(64) NOT NULL *(hash of precomputed metrics payload for cache hit)*
- `summary_markdown` TEXT NOT NULL
- `summary_html_sanitized` TEXT NOT NULL
- `tokens_used` INT UNSIGNED DEFAULT 0
- `estimated_cost_usd` DECIMAL(8,6) DEFAULT 0
- `generated_at` TIMESTAMP NOT NULL
- `created_at`, `updated_at`
- **Indexes:** `UNIQUE(repository_id, window_days, input_hash)`
