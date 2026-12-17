# OpenSource Pulse — Build Progress Log

> Master tracker for cross-session continuity. All Phases 0–12 completed and verified.

## Current Status
- **Status:** **COMPLETE (Phases 0–12)**
- **Runtime Stack:** PHP `8.4.27` (`^8.4`), Laravel `13.48.0`, Filament `5.12.6`, Livewire `4.4.13`, Horizon `5.52.0`, Socialite `5.33.0`, Sanctum `4.5.0`, Tailwind CSS `4.3.5`, Alpine.js `3.17.6`, ApexCharts `8.10.1`, Pest `5.4.0`, Larastan `3.16.0` (Level 6), Pint `1.33.0`.
- **GitHub API Version:** `2026-03-10` (GraphQL + REST).

## Phase Checklist

| Phase | Deliverable | Status | Notes |
|---:|---|---|---|
| **0** | Plan: architecture, ERD, route list, scoring spec, risks | **Done** | `docs/architecture.md`, `docs/erd.md`, `docs/routes.md`, `docs/scoring.md`, `docs/risks.md` |
| **1** | Setup, Docker, CI, auth, roles, layouts | **Done** | Laravel 13, Filament 5 `/app` & `/admin`, Horizon gate, Socialite GitHub OAuth, encrypted tokens, Docker Compose, GitHub Actions CI, Tailwind 4 dark/light layout |
| **2** | Migrations, models, factories, seeders with demo data | **Done** | 30+ normalized tables, `PublicRepositoryScope` global isolation, Policies on all models, idempotent demo seeder |
| **3** | GitHub client and rate limiter | **Done** | Single `GitHubClient`, `TokenPoolManager` (strict cross-user isolation), `RateLimitBudgeter`, ETag `304`, `202`, `403`, `404`, `422`, `429`, GraphQL cost tracking |
| **4** | Import and sync engine | **Done** | Resumable cursor-based sync actions & `OrchestrateRepositorySyncJob`, rename/transfer tracking, private revocation purge, tiered sync scheduler |
| **5** | Metrics and health score | **Done** | R-7 `PercentileMath`, `ComputeContributorWeeklyStatsAction`, `RepositoryMetricsCalculator`, `HealthScoreCalculator` matching all hand-checked fixtures (`docs/scoring.md`) |
| **6** | Dashboard, releases, contributors | **Done** | 6-tab repository dashboard, ApexCharts + text summaries, CSV export, sanitized Markdown changelogs, RSS feed, Maintainer-only private insights |
| **7** | All public pages, SEO, badges | **Done** | All 33 Section 10 public URLs, auto-noindex thin taxonomy pages, SVG badges, iframe embed cards, GD PNG OG images, `sitemap.xml`, `robots.txt`, custom error pages |
| **8** | Compare, watchlists, alerts, reports | **Done** | Side-by-side compare, PDF report (DomPDF), SSRF-safe signed webhook/Slack/Discord/email/in-app alerts with deduplication & unsubscribe, weekly digest, Filament `/app` CRUD + API tokens |
| **9** | Admin panel completion | **Done** | Users, Repositories, Server Tokens, Versioned Scoring Formulas, Sync Monitor, CMS Pages/Posts, Removal Requests execution, Audit Logs, API Usage Logs, Platform Settings, Stats Widget |
| **10** | API, webhooks, GitHub App | **Done** | `/api/v1` + OpenAPI 3.1 schema, Sanctum token abilities, HMAC-SHA256 webhook verification, delivery ID deduplication, installation uninstall private purge |
| **11** | AI insights (optional) | **Done** | Off by default (`NullProvider`), `OpenAiProvider` & `GeminiProvider`, metrics-only prompt, `input_hash` cache, monthly USD budget cap |
| **12** | Hardening, load test, deployment, docs | **Done** | Architecture & privacy regression tests, 100k-commit scale benchmark (`pulse:benchmark-scale`) & `<500ms` cached report test, `docs/deployment.md`, `README.md`, `LICENSE`, `CONTRIBUTING.md` |
