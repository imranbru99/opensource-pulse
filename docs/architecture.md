# OpenSource Pulse — System Architecture

> **Phase 0 Specification** · Status: Pending Approval · Target Stack: PHP 8.4 (8.3+), Laravel 13, Filament 5, Livewire 4, Tailwind CSS 4, MySQL 8, Redis 7+

---

## 1. Verified Package Compatibility Matrix

Checked live against Packagist and npm on **2026-12-17**. Local toolchain confirmed: PHP `8.4.27`, Composer `2.11.2`, Node `24.19.0`, Docker `29.9.2`.

| Layer | Package | Latest Stable | PHP Constraint | Laravel / Livewire Constraint | Notes |
|---|---|---|---|---|---|
| Core Framework | `laravel/framework` | `v13.48.0` | `^8.3` | — | Minimum PHP 8.3; supports 8.3–8.6 |
| Admin & User Panels | `filament/filament` | `v5.12.6` | `^8.2` | `livewire/livewire: ^4.4.9` | Native Laravel 13 + Livewire 4 |
| Reactive UI | `livewire/livewire` | `v4.4.13` | `^8.1` | `^10–^13` | Required by Filament 5 |
| Queue Dashboard | `laravel/horizon` | `v5.52.0` | `^8.2` | `^12.0 \| ^13.0` | Requires Redis |
| GitHub OAuth | `laravel/socialite` | `v5.33.0` | `^8.2` | `^12.0 \| ^13.0` | GitHub provider built-in |
| API Tokens | `laravel/sanctum` | `v4.5.0` | `^8.2` | `^12.0 \| ^13.0` | Personal access tokens for `/api/v1` |
| Testing | `pestphp/pest` + `pestphp/pest-plugin-laravel` | `v5.4.0` / `v5.0.1` | **`^8.4`** | `^13.23.0` | **Conflict note below** |
| Static Analysis | `larastan/larastan` | `v3.16.0` | `^8.2` | `^11.44 \| ^12.4 \| ^13` | PHPStan level 6+ |
| Code Formatting | `laravel/pint` | `v1.33.0` | `^8.3.0` | — | PSR-12 / Laravel preset |
| Markdown + Sanitizer | `league/commonmark` + `symfony/html-sanitizer` | `2.10.13` / `v8.2.2` | `^8.0` / **`>=8.4.1`** | — | **Conflict note below** |
| SVG Sanitizer | `enshrined/svg-sanitize` | `1.1.1` | `^8.0` | — | Sanitizes custom SVG badges/embeds |
| PDF Generation | `dompdf/dompdf` (or `spatie/laravel-pdf` w/ DomPDF) | `v3.1.6` / `2.14.0` | `^8.0` / `^8.2` | `^11–^13` | Zero Chromium overhead on VPS |
| OpenAPI | `dedoc/scramble` (or checked-in OpenAPI 3.1 YAML + contract tests) | `v0.13.55` | `^8.1` | `^10–^13` | Auto-generated + verified in tests |
| Frontend CSS | `tailwindcss` + `@tailwindcss/vite` | `4.3.5` | — | Vite `8.4.4` / `laravel-vite-plugin: 3.2.1` | Tailwind CSS 4 native Vite plugin |
| Frontend JS | `alpinejs` + `apexcharts` | `3.17.6` / `8.10.1` | — | — | Loaded on public pages via Vite |

> [!IMPORTANT]
> **PHP 8.3 vs 8.4 Compatibility Finding (No Silent Downgrade):**
> `pestphp/pest` v5 (`^5.0`), `symfony/html-sanitizer` v8 (`^8.2`), and `lcobucci/jwt` v5.7 require **PHP 8.4+**. Because our local environment already runs **PHP 8.4.27** and PHP 8.4 satisfies the spec's `PHP 8.3+` requirement, we recommend standardizing Docker, CI, and `composer.json` on **PHP `^8.4`** (avoiding downgrading Pest to v4 and Symfony to v7.4). For GitHub App RS256 JWT signing, we can also use PHP's native `openssl_sign()` with zero extra JWT dependency.

---

## 2. High-Level System Architecture

```mermaid
flowchart TB
    subgraph Clients["Clients & Consumers"]
        Browser["Public Browser (SEO SSR Blade + Alpine + ApexCharts)"]
        PanelUI["App / Admin Browser (Filament 5 + Livewire 4)"]
        ApiClient["REST API Consumers (/api/v1 + Sanctum)"]
        GHWebhook["GitHub App Webhooks (HMAC-SHA256)"]
    end

    subgraph WebLayer["Web & Edge Layer (Nginx + PHP-FPM)"]
        PublicCtrl["Thin Public Controllers (DB + Redis Cache ONLY)"]
        AuthCtrl["OAuth & Permission Controllers (Socialite)"]
        ApiCtrl["API v1 Controllers (Sanctum + Rate Limiters)"]
        WebhookCtrl["Webhook Ingress Controller (Verify & Enqueue)"]
        FilamentApp["Filament /app Panel (User + Maintainer)"]
        FilamentAdmin["Filament /admin Panel (Admin)"]
    end

    subgraph Domain["Domain Layer (app/Domain/*)"]
        GHClient["Single GitHub Client Service (GraphQL + REST 2026-03-10)"]
        TokenPool["Token Resolver & Rate-Limit Budgeter"]
        SyncEngine["Sync Orchestrator & Cursors"]
        Metrics["Metric Calculators & Health Score Engine"]
        Alerts["Alert Evaluator & Multi-Channel Dispatcher"]
        Reports["PDF / Badge SVG / Digest / Embed Generators"]
        AI["Optional AI Insights (Off by default)"]
    end

    subgraph Workers["Horizon Queues (Redis)"]
        QWebhooks["webhooks"]
        QSync["sync"]
        QBackfill["backfill"]
        QMetrics["metrics"]
        QNotify["notifications"]
        QAI["ai"]
    end

    subgraph Storage["Persistence"]
        MySQL["MySQL 8 (Normalized Core + Precomputed Metric Tables)"]
        Redis["Redis (Cache, Locks, Rate Budgets, Horizon, Sessions)"]
    end

    Browser --> PublicCtrl
    PanelUI --> FilamentApp & FilamentAdmin
    ApiClient --> ApiCtrl
    GHWebhook --> WebhookCtrl

    PublicCtrl --> MySQL & Redis
    ApiCtrl --> MySQL & Redis
    FilamentApp & FilamentAdmin --> MySQL & Redis
    AuthCtrl --> GHClient
    WebhookCtrl --> QWebhooks

    QWebhooks & QSync & QBackfill --> SyncEngine --> GHClient --> TokenPool
    SyncEngine --> MySQL
    QMetrics --> Metrics --> MySQL & Redis
    QNotify --> Alerts --> MySQL
    QAI --> AI --> MySQL
    PublicCtrl --> Reports
```

### Core Architectural Invariants
1. **Zero GitHub calls in normal web requests:** Only OAuth login/callback and explicit maintainer permission checks (on claim) hit GitHub synchronously. All public pages, dashboards, explore/trending pages, badges, and API reads query precomputed MySQL tables + Redis cache.
2. **Single GitHub egress point:** Every GitHub GraphQL and REST call routes exclusively through `App\Domain\GitHub\Services\GitHubClient`. Static analysis / Pest architecture tests will enforce that `Http::` is never called directly outside `App\Domain\GitHub` (and `App\Domain\Alerts` / `App\Domain\AI` for webhooks/AI providers).
3. **Precomputed analytics:** Public reports and dashboards read `repository_metrics`, `health_scores`, `repository_snapshots`, and `contributor_weekly_stats` — never running live `GROUP BY` aggregations over raw `commits` rows during HTTP requests.
4. **Thin controllers, Actions/Services, typed DTOs & Enums:** Controllers validate input (via FormRequests), check Policies, invoke an Action/Query class, and return a View/JSON/Resource. Domain logic uses `readonly` DTO classes and PHP 8.4 backed Enums.

---

## 3. Directory Structure

```text
app/
├── Domain/
│   ├── GitHub/
│   │   ├── Client/              # GitHubClient, GraphQLQueryBuilder, RestEndpoint
│   │   ├── DTOs/                # RepoData, CommitData, ReleaseData, IssueData, PrData, RateLimitState
│   │   ├── Enums/               # TokenSource, SyncStatus, WebhookEvent
│   │   ├── Exceptions/          # RateLimitExceededException, StatsComputingException (202), RepoTooLargeException (422), RepoNotFoundException
│   │   ├── Services/            # TokenPoolManager, RateLimitBudgeter, GitHubAppJwtService, ETagStore, WebhookSignatureVerifier
│   │   └── Queries/             # GraphQL query documents (.graphql or typed builders)
│   ├── Repositories/
│   │   ├── Actions/             # ImportRepositoryAction, BulkImportRepositoriesAction, ClaimRepositoryAction, RevokePrivateAccessAction, SyncRepositoryMetadataAction
│   │   ├── Enums/               # SyncTier (Hot/Warm/Cold), Visibility (Public/Private), MaintenanceMode
│   │   ├── Scopes/              # PublicRepositoryScope (strict private-repo isolation)
│   │   └── Services/            # RepositoryIdentifierParser, RenameTransferResolver
│   ├── Releases/
│   │   ├── Actions/             # SyncReleasesAction, SyncTagFallbackAction, SnapshotAssetDownloadsAction
│   │   ├── DTOs/                # SemverParts
│   │   └── Services/            # SemverParser, ChangelogSanitizer, ReleaseRssBuilder
│   ├── Contributors/
│   │   ├── Actions/             # SyncContributorsAction, ComputeContributorWeeklyStatsAction
│   │   └── Services/            # BotDetector, BusFactorCalculator, RetentionCohortCalculator, ElephantFactorCalculator
│   ├── Issues/
│   │   └── Actions/             # SyncIssuesAction, SyncPullRequestsAction, SyncReviewsAndCommentsMetaAction
│   ├── Metrics/
│   │   ├── Calculators/         # ActivityCalculator, ReleaseCalculator, ResponsivenessCalculator, ContributorCalculator, HygieneCalculator
│   │   ├── DTOs/                # MetricResult, HealthScoreResult, ScoreFactor
│   │   ├── Enums/               # MetricWindow (30/90/180/365), HealthCategory, HealthStatus
│   │   └── Services/            # HealthScoreCalculator, FormulaRegistry, MaintenanceModeClassifier, PercentileMath (median/p75)
│   ├── Alerts/
│   │   ├── Actions/             # EvaluateAlertsForRepositoryAction, DispatchAlertAction
│   │   ├── Channels/            # EmailChannel, InAppChannel, SignedWebhookChannel, SlackChannel, DiscordChannel
│   │   ├── Enums/               # AlertRuleType, AlertChannel
│   │   └── Services/            # SsrfSafeUrlValidator, AlertDeduplicator, DigestCompiler
│   ├── Reports/
│   │   └── Services/            # PdfReportGenerator, SvgBadgeGenerator, EmbedCardRenderer, OgImageGenerator, CsvExporter
│   └── AI/
│       ├── Contracts/           # AiInsightsProviderInterface
│       ├── Providers/           # OpenAiProvider, GeminiProvider, NullProvider
│       └── Services/            # MetricSummaryPromptBuilder, AiBudgetGuard
├── Filament/
│   ├── Admin/                   # /admin panel (Admin role only): Resources, Pages, Widgets
│   └── App/                     # /app panel (User + Maintainer): Watchlists, Collections, Alerts, Claims, API Tokens, Profile
├── Http/
│   ├── Controllers/
│   │   ├── Public/              # HomeController, ExploreController, RepositoryReportController, CompareController, TrendingController, ContentController, SitemapController
│   │   ├── Api/V1/              # RepositoryApiController, MetricsApiController, ReleasesApiController, ScoreHistoryApiController
│   │   ├── Auth/                # GitHubAuthController, AccountExportController, AccountDeletionController
│   │   └── Webhooks/            # GitHubWebhookController
│   ├── Middleware/              # SecurityHeadersMiddleware, EnforceLocale, TrackRepoViewTier
│   ├── Requests/
│   └── Resources/               # API v1 JSON Resources
├── Jobs/
│   ├── Sync/                    # OrchestrateRepositorySyncJob, SyncMetadataJob, SyncCommitsChunkJob, SyncReleasesJob, SyncIssuesChunkJob, SyncPrsChunkJob, SyncHygieneJob, SyncTrafficSnapshotJob, TakeDailySnapshotJob
│   ├── Metrics/                 # RecomputeRepositoryMetricsJob, RecomputeTrendingJob
│   ├── Alerts/                  # EvaluateRepositoryAlertsJob, SendAlertNotificationJob, SendWeeklyDigestJob
│   ├── Webhooks/                # ProcessGitHubWebhookJob
│   └── AI/                      # GenerateRepositoryAiSummaryJob
├── Models/                      # Eloquent models with strict casts, relations, and scopes
└── Policies/                    # One policy per model (strict authorization & private-repo isolation)
```

---

## 4. GitHub Integration Architecture

### 4.1 Protocol & API Versioning
- **API Version Header:** Every REST request sends `X-GitHub-Api-Version: 2026-03-10` and `Accept: application/vnd.github+json` plus a descriptive `User-Agent: OpenSourcePulse/1.0 (+<APP_URL>)`.
- **Breaking changes honored for `2026-03-10`:** Rate-limit polling reads `resources.core` (not deprecated `rate`); repository settings do not rely on removed `use_squash_pr_title_as_default`.
- **GraphQL vs REST Split:**
  - **GraphQL (`POST https://api.github.com/graphql`)** for bulk paginated data:
    - Repository core metadata (`databaseId`, `nameWithOwner`, `description`, `primaryLanguage`, `licenseInfo`, `repositoryTopics`, `stargazerCount`, `forkCount`, `watchers`, `defaultBranchRef`, `isArchived`, `isFork`, `visibility`, `pushedAt`, `createdAt`, `updatedAt`)
    - Commit history on default branch (`defaultBranchRef.target.history(first: 100, since: ..., until: ..., after: $cursor)` — `oid`, `committedDate`, `additions`, `deletions`, `parents(first: 2) { totalCount }`, `author { user { databaseId login avatarUrl } }`). **Commit email addresses are never requested or stored.**
    - Releases (`releases(first: 50, orderBy: {field: CREATED_AT, direction: DESC})`) including `releaseAssets { name, downloadCount, size, contentType }`
    - Tags fallback (`refs(refPrefix: "refs/tags/", first: 100)`) when repository has no GitHub Releases
    - Issues (`issues(first: 50, orderBy: {field: UPDATED_AT, direction: DESC})`) + first comments metadata (`comments(first: 10) { nodes { createdAt author { __typename login ... on User { databaseId } } } }`) — **bodies are never fetched or stored for `comments_meta`**
    - Pull Requests (`pullRequests(first: 50, orderBy: {field: UPDATED_AT, direction: DESC})`) + `reviews(first: 20)` + `comments(first: 10)` metadata
    - Security policy & root/dot-github file presence (`object(expression: "HEAD:SECURITY.md")`, `HEAD:.github/SECURITY.md`, etc.)
    - Always request `rateLimit { limit cost remaining resetAt nodeCount }` inside every GraphQL query.
  - **REST (`https://api.github.com`)** where GraphQL has no equivalent:
    - `GET /repos/{owner}/{repo}/community/profile` (public non-fork repos; hygiene files: README, LICENSE, CONTRIBUTING, CODE_OF_CONDUCT, ISSUE_TEMPLATE, PULL_REQUEST_TEMPLATE)
    - `GET /repos/{owner}/{repo}/actions/workflows` (CI workflows presence & active count)
    - `GET /repos/{owner}/{repo}/traffic/views` and `GET /repos/{owner}/{repo}/traffic/clones` (14-day window; **only** executed for claimed repos with verified installation/maintainer token with `administration: read` or push access; stored as daily snapshots, visible to verified maintainers only)
    - `GET /repos/{owner}/{repo}/stats/contributors` (optional enrichment; handles `202` requeue with max attempts and `422` / 10,000+ commit fallback to local `commits` table)
    - `GET /repositories/{github_id}` (for resolving renames & transfers by immutable numeric `github_id`)
    - `GET /repos/{owner}/{repo}/collaborators/{username}/permission` or GitHub App installation check (used on explicit Maintainer claim)
    - `POST /app/installations/{installation_id}/access_tokens` (mints 1-hour installation tokens from RS256 App JWT)

### 4.2 Token Precedence & Isolation
Resolved per-job by `TokenPoolManager`:
1. **GitHub App Installation Token** — if the repository is covered by an active `github_installations` record (highest rate limit, supports webhooks, safe for private repos authorized on that installation).
2. **User OAuth Token** — **strictly** when the sync was triggered for a repository owned/accessible by that specific user (e.g., their own private repo or claimed repo). **Invariant:** A hard guard in `TokenPoolManager` asserts `$jobContext->ownerUserId === $token->user_id`; one user's token is **never** lent to another user's job or public pool.
3. **Server Token Pool** — encrypted PATs / fine-grained tokens managed in `server_tokens` by Admin, selected by highest remaining rate-limit budget for public repositories only.

### 4.3 Rate Limiting, ETags, 202, 422, and Backoff
- **Conditional Requests (REST):** Every REST GET stores `etag` and `last_modified` in `sync_cursors` (keyed by repo + endpoint). Sends `If-None-Match`. A `304 Not Modified` does **not** consume GitHub REST rate-limit quota and short-circuits processing.
- **Rate-Limit Budgeter (Redis):** Tracks `remaining`, `limit`, `reset_at`, and GraphQL `cost` per token hash in Redis and persists summaries to `api_usage_logs`.
  - **Safety floor:** When `remaining < max(100, 5% of limit)`, the token is marked cooling down until `reset_at + jitter(5..20s)`, and jobs reschedule via `$job->release($delay)` before hitting `403/429`.
  - **Secondary limits & `403`/`429`:** Inspects `Retry-After` header first; otherwise exponential backoff (`60s * 2^attempt` capped at `3600s`) + full jitter.
- **`202 Accepted` on Stats Endpoints:** Throws `StatsComputingException` -> job releases with delay `[15s, 30s, 60s, 120s, 240s]` (max 5 attempts), then falls back to commit-table aggregation and logs warning.
- **`422 Unprocessable Entity` / 10,000+ Commits:** Detects `422` or zero additions/deletions anomaly on stats endpoints -> sets `repositories.stats_fallback = true`, computes weekly contributor stats directly from persisted `commits` rows (or marks additions/deletions as "Not enough data / unavailable for >10k commits" if truncated).

### 4.4 Sync Engine, Tiers, Idempotency & Resumability
- **Sync Tiers** (configurable in `settings`):
  - **Hot:** Claimed or watched by >= 1 user -> every **6 hours** + near-real-time via GitHub App webhooks.
  - **Warm:** Publicly viewed in last **30 days** -> **daily**.
  - **Cold:** All other tracked repositories -> **weekly**.
- **Initial Backfill:** Backfills **24 months** (configurable) in cursor-tracked chunks (`sync_cursors`), creating a `sync_runs` record with live step/progress counters (`queued -> metadata -> commits -> releases -> issues -> prs -> hygiene -> metrics -> completed`).
- **Idempotency & Locks:**
  - Every sync job implements `ShouldBeUnique` keyed by `sync:{repo_id}:{job_type}` plus a Redis atomic lock (`Cache::lock("repo-sync:{$repo->id}", 300)`).
  - All child records upsert on natural GitHub keys (`(repository_id, sha)`, `(repository_id, github_id)`, `(repository_id, number)`).
  - On interruption/rate-limit pause, the last committed GraphQL `endCursor` + `since`/`until` window is persisted in `sync_cursors` so the next run resumes seamlessly without duplicating work.
- **Manual Resync Cooldown:** Configurable cooldown (default 15 minutes per repo for regular users, 5 minutes for verified maintainers, unlimited for admins).

### 4.5 Horizon Queue Topology

| Queue | Purpose | Concurrency / Priority | Timeout |
|---|---|---|---|
| `webhooks` | Fast verification & routing of GitHub webhook deliveries | High priority, fast workers | 60s |
| `sync` | Incremental scheduled syncs (Hot/Warm/Cold) & manual resyncs | Medium concurrency, rate-budgeted | 300s |
| `backfill` | Heavy 24-month initial imports (chunked) | Controlled concurrency so backfills never starve `sync` | 600s |
| `metrics` | Pure DB/PHP metric calculation & Health Score recomputation | CPU/DB bound, zero GitHub calls | 300s |
| `notifications` | Alert emails, webhooks, Slack/Discord, weekly digests | Isolated from sync retries | 120s |
| `ai` | Optional OpenAI/Gemini summaries (disabled by default) | Low priority, cost-capped | 120s |

---

## 5. Private Repository Isolation Strategy

Private repositories are a **hard security boundary**:
1. **Global Scope:** `PublicRepositoryScope` is applied on public queries (or explicit `->publiclyVisible()` scope enforced in every public repository query, sitemap, explore, trending, compare, public collection, and unauthenticated API endpoint).
2. **Policy Enforcement:** `RepositoryPolicy::view(?User $user, Repository $repo)` grants access to private repositories **only** to users with a verified active `repository_claims` or explicit `repository_user_access` record validated against GitHub.
3. **Cache Partitioning:** Public cache keys include a visibility guard and **never** cache private repository HTML, badges, OG images, or API responses in shared public cache pools.
4. **Access Revocation Cleanup:** If a GitHub App installation is removed, a repo becomes private without authorized claim, or a user's access check returns `403`/`404`, `RevokePrivateAccessAction` immediately purges all child records (commits, releases, issues, PRs, metrics, snapshots, caches) and logs an audit entry.

---

## 6. Caching & Performance Targets

- **Target:** Cached public report `/r/{owner}/{repo}` **< 500 ms** server time (aiming for < 80 ms on cache hit); stress-tested with a **100,000-commit** fixture repository.
- **Strategy:**
  - Full-fragment / View-Model caching in Redis keyed by `repo:report:{id}:{window}:{bots}:{last_synced_ts}` (TTL 24h, explicitly invalidated at the end of `RecomputeRepositoryMetricsJob`).
  - SVG badges cached in Redis (`Cache-Control: public, max-age=1800, stale-while-revalidate=3600`, ETag support).
  - Precomputed `repository_metrics`, `health_scores`, and `contributor_weekly_stats` mean page renders issue ~5–8 indexed primary/composite-key queries on cache miss, zero scans of `commits`/`issues`/`pull_requests`.
  - Chunked bulk upserts (`DB::table(...)->upsert(..., chunk: 500)`) and cursor-based streaming (`lazyById`) in metric calculators to keep worker memory flat on 100k+ commit repos.

---

## 7. Security, Privacy & Accessibility Controls

- **Encryption:** `github_accounts.access_token`, `github_accounts.refresh_token`, `server_tokens.token`, and `alert_rules.target_secret` use Laravel's `encrypted` cast (`AES-256-CBC` / `APP_KEY`) and are listed in `$hidden` and redacted from logs/Sentry/Horizon payloads.
- **No PII Commit Emails:** Never fetch, store, or display git commit author/committer email addresses.
- **Sanitization:** All release bodies, README excerpts, and blog/page Markdown pass through `league/commonmark` (with `html_input: strip`, `allow_unsafe_links: false`) followed by `symfony/html-sanitizer` allowlist. All generated SVGs escape text strictly via `e()` and allow no script/foreignObject tags.
- **SSRF Protection:** User-supplied alert webhook URLs (generic webhook, Slack, Discord) are validated by `SsrfSafeUrlValidator` before save **and** at dispatch time (DNS resolution check blocking loopback `127.0.0.0/8`, `::1`, RFC1918 private ranges, link-local `169.254.0.0/16`, ULA `fc00::/7`, non-HTTPS schemes, and disabling HTTP redirects to internal IPs).
- **Security Headers & CSP:** Strict `Content-Security-Policy` (nonce-based for inline Alpine/ApexCharts bootstrap), `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` (relaxed only on `/embed/*` with `frame-ancestors *`), `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`.
- **Opt-Out / Data Removal:** `/data-removal` lets contributors or repository owners submit verified opt-out requests; approved removals anonymize contributor references or tombstone & block re-import of the repository.
- **i18n, Theme & Accessibility:** All strings use `__()` with `lang/en/*.php`; dark/light mode via Tailwind CSS 4 `dark` class + `prefers-color-scheme`; semantic color tokens + icons/labels (never color alone); text summaries and accessible data tables paired with every ApexCharts chart; responsive from `360px`; WCAG 2.2 AA contrast and keyboard navigation.
