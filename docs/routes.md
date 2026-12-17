# OpenSource Pulse — Complete Route & Endpoint Map

Every public route is server-rendered (Blade + Tailwind CSS 4 + Alpine.js) for SEO with unique `<title>`, `<meta name="description">`, `<link rel="canonical">`, Open Graph metadata, and OG image.

---

## 1. Public Web Routes (`web` middleware + Security Headers)

| Method | Path | Controller / Action | SEO / Indexing | Caching & Rate Limits |
|---|---|---|---|---|
| `GET` | `/` | `HomeController@index` | `index, follow` | Cached 5m (featured, trending, example report) |
| `POST` | `/search/import` | `RepositoryImportController@queue` | — | Rate-limited (`10/min` guest, `30/min` auth) + abuse check; redirects to progress page |
| `GET` | `/r/{owner}/{repo}/importing` | `RepositoryImportController@progress` | `noindex, nofollow` | Livewire/Alpine poll of `sync_runs` (DB only, 0 GitHub calls) |
| `GET` | `/explore` | `ExploreController@index` | `index, follow` (canonical strips empty filters) | Cached per filter signature (5m) |
| `GET` | `/r/{owner}/{repo}` | `RepositoryReportController@show` | `index, follow` (public only; 404/403 private; 301 on rename) | Redis cached until next sync (`< 500ms`) |
| `GET` | `/r/{owner}/{repo}/releases` | `RepositoryReportController@releases` | `index, follow` | Redis cached until next sync |
| `GET` | `/r/{owner}/{repo}/releases.rss` | `RepositoryReportController@releasesRss` | `application/rss+xml` | Cached 30m |
| `GET` | `/r/{owner}/{repo}/export.csv` | `RepositoryReportController@exportCsv` | `noindex` | Rate-limited (`15/min`), streamed |
| `GET` | `/r/{owner}/{repo}/report.pdf` | `RepositoryReportController@exportPdf` | `noindex` | Rate-limited (`5/min`), cached per sync |
| `GET` | `/compare` | `CompareController@index` | `index` (base) / `noindex` (arbitrary `?repos=` combos) | Query param `?repos=a/b,c/d&window=90&bots=0` (2–4 repos) |
| `GET` | `/trending` | `TrendingController@index` | `index, follow` | Precomputed weekly snapshot movers, cached 15m |
| `GET` | `/languages/{slug}` | `TaxonomyController@language` | `index` if `>= 5` repos, else **`noindex, follow`** | Cached 15m |
| `GET` | `/topics/{slug}` | `TaxonomyController@topic` | `index` if `>= 5` repos, else **`noindex, follow`** | Cached 15m |
| `GET` | `/c/{slug}` | `PublicCollectionController@show` | `index, follow` (public collections only) | Cached 10m |
| `GET` | `/how-scoring-works` | `StaticPageController@scoring` | `index, follow` | Cached 1h; renders live active `formula_version` weights |
| `GET` | `/features` | `StaticPageController@page('features')` | `index, follow` | Cached 1h |
| `GET` | `/pricing` | `StaticPageController@page('pricing')` | `index, follow` | Cached 1h |
| `GET` | `/docs` | `DocsController@index` | `index, follow` | Cached 1h |
| `GET` | `/docs/api` | `DocsController@api` | `index, follow` | Renders OpenAPI 3.1 reference |
| `GET` | `/self-hosting` | `DocsController@selfHosting` | `index, follow` | Cached 1h |
| `GET` | `/blog` | `BlogController@index` | `index, follow` | Cached 10m |
| `GET` | `/blog/{slug}` | `BlogController@show` | `index, follow` | Cached 10m |
| `GET` | `/changelog` | `BlogController@changelog` | `index, follow` | Cached 10m |
| `GET` | `/about` | `StaticPageController@page('about')` | `index, follow` | Cached 1h |
| `GET` | `/contact` | `ContactController@show` | `index, follow` | Static + rate-limited form |
| `POST` | `/contact` | `ContactController@store` | — | Rate-limited (`3/hour`) + honeypot |
| `GET` | `/privacy` | `StaticPageController@page('privacy')` | `index, follow` | Cached 1h |
| `GET` | `/terms` | `StaticPageController@page('terms')` | `index, follow` | Cached 1h |
| `GET` | `/data-removal` | `DataRemovalController@create` | `index, follow` | Public opt-out form |
| `POST` | `/data-removal` | `DataRemovalController@store` | — | Rate-limited (`5/hour`) |
| `GET` | `/alerts/unsubscribe/{token}` | `AlertUnsubscribeController@handle` | `noindex, nofollow` | Signed/token-verified one-click unsubscribe |

---

## 2. Badges, Embeds, OG Images & System Routes

| Method | Path | Purpose | Headers / Notes |
|---|---|---|---|
| `GET` | `/badges/{owner}/{repo}/score.svg` | Health score SVG badge (public repos only) | `image/svg+xml`, ETag, `max-age=1800`, sanitized |
| `GET` | `/badges/{owner}/{repo}/release.svg` | Latest release age SVG badge | `image/svg+xml`, ETag, `max-age=1800` |
| `GET` | `/embed/{owner}/{repo}` | Embeddable health card (iframe-safe) | `CSP: frame-ancestors *`, public repos only |
| `GET` | `/og/{owner}/{repo}.svg` (or `.png`) | Dynamic Open Graph preview card | Cached per sync, public repos only |
| `GET` | `/sitemap.xml` | Sitemap index (static, public repos, collections, taxonomy, blog) | Excludes private, opted-out, and thin noindex pages |
| `GET` | `/sitemap-{section}-{page}.xml` | Chunked sitemaps (max 10,000 URLs/file) | Cached 1h |
| `GET` | `/robots.txt` | Crawler rules referencing `/sitemap.xml`, disallowing `/admin`, `/app`, `/api` | Dynamic `APP_URL` |
| — | `403`, `404`, `429`, `500` | Custom branded accessible error Blade views | `resources/views/errors/*.blade.php` |

---

## 3. Authentication & Account Lifecycle Routes

| Method | Path | Purpose | Notes |
|---|---|---|---|
| `GET` | `/login` | Sign-in page (GitHub OAuth primary) | Redirects authenticated users to `/app` |
| `GET` | `/auth/github/redirect` | GitHub OAuth redirect | Minimum scopes (`read:user`, `user:email`; optional incremental `repo` only when explicitly requesting private repos) |
| `GET` | `/auth/github/callback` | GitHub OAuth callback | Upserts `users` + encrypted `github_accounts` |
| `POST` | `/logout` | Session logout | CSRF protected |
| `POST` | `/app/account/revoke-token` | Revoke stored GitHub token | Clears token & revokes private repo access |
| `POST` | `/app/account/export` | Export user's personal data (JSON) | GDPR / privacy compliance |
| `DELETE` | `/app/account` | Account deletion | Cascades user data, revokes tokens, anonymizes audit actor |

---

## 4. Authenticated Panels (Filament 5 + Livewire 4)

### 4.1 User & Maintainer Panel (`/app`) — Roles: `user`, `maintainer`, `admin`
- `/app` — Personal Overview Dashboard (watched repos health changes, recent alert events, active syncs)
- `/app/repositories` — Import repository (single `owner/repo` or URL, bulk import from user/org), trigger manual resync (cooldown enforced), view claimed & accessible private repos
- `/app/repositories/{repository}` — Full interactive dashboard (Overview, Activity, Releases, Contributors, Issues & PRs, Hygiene + **Maintainer-only** Traffic Snapshots & Inactive Key Contributors)
- `/app/claims` — Claim repository (live GitHub permission check `admin`/`maintain`) & configure claimed repository page
- `/app/watchlists` — Manage watchlists
- `/app/collections` — Manage private/public collections & tags
- `/app/alerts` — Configure alert rules, test webhook (SSRF-checked), view alert history & digest settings
- `/app/api-tokens` — Create/revoke Sanctum API tokens with scopes
- `/app/profile` — Profile, theme, locale, token revocation, data export, account deletion

### 4.2 Admin Panel (`/admin`) — Role: `admin` only
- `/admin` — Operations Overview (sync throughput, queue lag, rate-limit budget gauges, failed jobs)
- `/admin/users` — User management, roles, impersonation audit
- `/admin/repositories` — Repository management, sync tier overrides, featured flag, force resync, opt-out tombstone
- `/admin/sync-runs` — Sync monitor, live progress, error inspection, retry
- `/admin/failed-jobs` — Failed queue jobs viewer & retry/flush
- `/admin/server-tokens` — Encrypted token pool management & live rate-limit health
- `/admin/api-usage` — GitHub API usage logs & GraphQL cost analytics
- `/admin/scoring-formulas` — Edit scoring weights & thresholds (each save creates a new immutable `formula_version` and queues recomputation)
- `/admin/pages` & `/admin/posts` — Manage static pages, blog posts, and changelog entries
- `/admin/removal-requests` — Review & execute contributor anonymization / repository opt-out requests
- `/admin/audit-logs` — Read-only immutable audit trail
- `/admin/settings` — Sync frequencies, backfill window, cooldowns, AI provider toggles & cost caps
- `/horizon` — Laravel Horizon dashboard (gated by `viewHorizon` Gate -> `admin` role only)

---

## 5. Webhooks & Public REST API (`/api/v1`)

### 5.1 GitHub App Webhook Ingress
- `POST /webhooks/github` — Exempt from CSRF; verifies `X-Hub-Signature-256` with `hash_equals()`, checks `X-GitHub-Delivery` uniqueness in `webhook_deliveries`, enqueues `ProcessGitHubWebhookJob` on `webhooks` queue, returns `202 Accepted` in < 50ms.

### 5.2 Public REST API (`/api/v1`, Sanctum auth + per-token & IP rate limiting)
Headers on every response: `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-Pulse-Formula-Version`.

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/api/v1/openapi.json` | Public | OpenAPI 3.1 schema document |
| `GET` | `/api/v1/repositories` | Public / Sanctum | Paginated list of public repositories (filters: `language`, `topic`, `license`, `min_score`, `sort`) |
| `GET` | `/api/v1/repositories/{owner}/{repo}` | Public / Sanctum | Repository metadata, freshness (`last_synced_at`), current health score & status (private requires authorized Sanctum token) |
| `GET` | `/api/v1/repositories/{owner}/{repo}/metrics` | Public / Sanctum | Precomputed metrics (`?window=90&exclude_bots=true`) with definitions & sample sizes |
| `GET` | `/api/v1/repositories/{owner}/{repo}/releases` | Public / Sanctum | Paginated releases, semver metadata, asset download counts |
| `GET` | `/api/v1/repositories/{owner}/{repo}/scores` | Public / Sanctum | Paginated historical `health_scores` with `formula_version` and category breakdowns |
| `POST` | `/api/v1/repositories/{owner}/{repo}/sync` | Sanctum (`sync:trigger`) | Queue a manual resync (subject to cooldown & rate limits) |
