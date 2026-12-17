<div align="center">

<img src="docs/images/banner.jpg" alt="OpenSource Pulse — Transparent GitHub Repository Health Analytics" width="100%" />

<br />

# OpenSource Pulse

**Stop guessing if an open-source dependency is alive, responsive, or one maintainer away from collapse.**
*A self-hostable, MIT-licensed GitHub repository health, release reliability, and contributor resilience platform.*

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-4F46E5.svg?style=for-the-badge" alt="MIT License" /></a>
  <img src="https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4+" />
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/Filament-5-F59E0B?style=for-the-badge" alt="Filament 5" />
  <img src="https://img.shields.io/badge/Livewire-4-FB70A9?style=for-the-badge" alt="Livewire 4" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
  <img src="https://img.shields.io/badge/GitHub_API-2026--03--10-181717?style=for-the-badge&logo=github" alt="GitHub API 2026-03-10" />
</p>

<p align="center">
  <a href="#-why-opensource-pulse--business-roi">Business ROI & Time Saved</a> ·
  <a href="#-visual-tour">Visual Tour</a> ·
  <a href="#-complete-feature-suite-13-modules">All Features</a> ·
  <a href="#-opportunities-for-every-team">Opportunities</a> ·
  <a href="#-transparent-health-scoring-v10">Health Score</a> ·
  <a href="#-quick-start-60-seconds-with-docker">Quick Start</a> ·
  <a href="#-rest-api-v1--embeds">API & Badges</a>
</p>

</div>

---

## 🎯 Why OpenSource Pulse?

**GitHub star counts lie.** A repository with 40,000 stars can have zero active maintainers, a 6-month PR review queue, a bus factor of 1, and unreleased security patches sitting on `main`. Conversely, a quiet, rock-solid library with 800 stars might respond to issues in 6 hours and ship spotless SemVer releases for 5 years.

**OpenSource Pulse** answers the **5 critical questions** every engineering team, CTO, security reviewer, and maintainer needs before betting production infrastructure on an open-source project:

1. **Is this project actually alive?** *(active commit weeks, days since last commit, merged PR velocity)*
2. **How often and how reliably does it release?** *(SemVer discipline, cadence dispersion, unreleased commit backlog, asset download trends, git-tag fallback)*
3. **How fast do maintainers really respond?** *(median `p50` & `p75` first human response, PR review turnaround, time-to-merge, stale open backlog > 90 days)*
4. **How fragile is its contributor base?** *(bus factor covering 50% of non-merge commits, elephant factor by org, top-1 / top-5 concentration, 3m & 6m retention cohorts)*
5. **Is it getting healthier or silently fading?** *(daily snapshot history, weekly trending movers, and fair **Maintenance Mode** detection for mature, finished libraries)*

---

## ⏱️ Business ROI & Time Saver

Manual dependency due diligence is painfully slow, subjective, and forgotten the week after a library is installed. OpenSource Pulse turns hours of manual GitHub tab-hopping into **instant, auditable, automated intelligence**:

| Engineering & Business Workflow | Manual Process (Before) | With OpenSource Pulse (After) | Time Saved |
|---|---|---|---|
| **Vetting a new library / framework** (comparing 3–4 candidates across commits, PRs, releases & maintainers) | `2–4 hours` digging through GitHub graphs, PR threads, tags & contributor logs | **`30 seconds`** via `/compare` side-by-side matrix with identical time windows | **~95% faster** (`2.5–3.5 hrs` saved per decision) |
| **Quarterly dependency & supply-chain audit** (50–200 core packages) | `2–3 full engineering days` maintaining brittle spreadsheets | **`5 minutes`** via Collections + CSV/PDF export + `/api/v1` automation | **`16–24 hours` saved per quarter** |
| **Detecting silent abandonment or maintainer burnout** | Discovered **months too late** during a production outage or CVE | **Real-time alerts** (Slack, Discord, Email, signed Webhooks) on score drops, bus factor drops, or commit droughts | **Prevents costly emergency migrations** (worth weeks of engineering time) |
| **Executive / Client / Compliance Reporting** | Manually capturing charts & writing risk summaries | **1-click branded PDF report** & **CSV export** with reproducible `formula_version` | **`1–2 hours` saved per report** |
| **Maintainer community & release health tracking** | Checking GitHub's 14-day expiring traffic graphs manually every two weeks | **Automated permanent daily traffic snapshots**, inactive key-contributor alerts & live README badges | **Zero lost historical data** + instant sponsor credibility |
| **Tech due diligence (M&A, VC, Enterprise Procurement)** | Hiring consultants or spending days inspecting repos | **Self-hosted private + public repo reports** with shareable URLs & audit trails | **`10–40 hours` saved per diligence cycle** |

> **Bottom Line:** For a 10-engineer product team evaluating 2–3 libraries a month and monitoring 40 core dependencies, OpenSource Pulse easily saves **120+ senior engineering hours per year** while catching single-maintainer and abandonment risks *before* they become production incidents.

---

## 🚀 Opportunities for Every Team

Because OpenSource Pulse is **100% MIT-licensed and self-hostable**, you aren't locked into a closed SaaS or per-seat pricing:

- **🏢 Engineering Teams & CTOs:** Self-host an internal **Dependency Health Portal** tracking both public OSS dependencies and **strictly isolated private internal repositories** (via GitHub App), wired directly into Slack/Discord alerts and CI checks via `/api/v1`.
- **🛡️ OSPO & Security / Compliance Teams:** Enforce minimum health score, bus factor, and hygiene checklists (SECURITY.md, CI workflows, OSI license) across approved corporate libraries; export auditable PDF/CSV compliance artifacts.
- **👩‍💻 Open-Source Maintainers & Foundations:** Claim your repositories (verified via GitHub `admin`/`maintain` permission), preserve GitHub's 14-day traffic data forever via daily snapshots, spot key contributors going inactive, and embed live **Pulse Score** & **Release Age** SVG badges on your README and docs to win enterprise trust and sponsorships.
- **🌐 Founders, Communities & DevRel:** Launch a public, SEO-optimized **Ecosystem Health Directory** for your language, framework, or vertical (e.g., *Rust Crate Pulse*, *AI Agent OSS Pulse*, *Kubernetes Ecosystem Index*) using built-in `/explore`, `/trending`, `/languages/{slug}`, `/topics/{slug}`, `/c/{slug}` collections, blog, changelog, and dynamic OG preview cards.
- **📊 Consultants & Agencies:** Run automated open-source risk audits for clients in minutes and deliver polished PDF reports backed by transparent, verifiable math.

---

## 📸 Visual Tour

### 1. Public Repository Health Report (Dark Mode)
Every repository report (`/r/{owner}/{repo}`) renders in **< 500 ms** from precomputed tables, featuring a **0–100 Health Score**, 5 category breakdowns, **"Why this score"** (strongest factors & areas to watch), interactive **ApexCharts** with accessible text summaries, **6 deep-dive tabs**, CSV/PDF export, README badge snippets, and explicit data freshness timestamps.

<p align="center">
  <img src="docs/images/dashboard-overview.jpg" alt="OpenSource Pulse Repository Health Report Dashboard" width="100%" />
</p>

### 2. Side-by-Side Comparison Matrix & SVG Badges (Light Mode)
Compare **2 to 4 repositories** side by side (`/compare`) on identical `30 / 90 / 180 / 365`-day windows with bot exclusion toggle, Maintenance Mode recognition, shareable URLs, and cached SVG shields badges.

<p align="center">
  <img src="docs/images/compare-view.jpg" alt="OpenSource Pulse Side-by-Side Repository Comparison" width="100%" />
</p>

### 3. Filament 5 Admin Control Center & Operations Monitor
Manage the entire platform from `/admin` — live token pool remaining quota, immutable versioned scoring formulas, sync queue progress, CMS pages & blog/changelog, privacy/opt-out removal requests, API usage telemetry, and audit logs.

<p align="center">
  <img src="docs/images/admin-panel.jpg" alt="OpenSource Pulse Filament 5 Admin Panel" width="100%" />
</p>

---

## ✨ Complete Feature Suite (13 Modules)

<details open>
<summary><strong>Click to expand all 13 production modules & capabilities</strong></summary>

| # | Module | What's Included |
|---|---|---|
| **M1** | **Auth, Roles & Account Lifecycle** | GitHub OAuth via Socialite (minimal `read:user`, `user:email` scopes; private `repo` strictly opt-in), Roles (`Guest`, `User`, `Maintainer`, `Admin`), encrypted tokens at rest, token revocation, 1-click JSON data export, and full account deletion. |
| **M2** | **Repository Import & Lifecycle** | Add by `owner/repo` or full GitHub URL, strict validation, automatic **301 redirect** & history tracking across renames/transfers via immutable `github_id`, live background import progress UI (`/r/{owner}/{repo}/importing`), rate-limited against abuse. |
| **M3** | **Resumable GitHub Sync Engine** | Single `GitHubClient` (GraphQL + REST `2026-03-10`), ETag `304` conditional requests, per-token Redis rate-limit budgeter with proactive safety floor, `202` retry & `422`/>10k-commit fallback, persisted `sync_cursors` for exact crash/rate-limit resumption, Hot (6h) / Warm (24h) / Cold (7d) tiers, manual resync with role-based cooldowns. |
| **M4** | **6-Tab Repository Dashboard** | **Overview**, **Activity**, **Releases**, **Contributors**, **Issues & PRs**, **Hygiene** — `30/90/180/365d` window filters, exclude/include bots toggle, metric definitions & sample sizes on every card, `"Not enough data"` (never fake zeros), ApexCharts + accessible text summaries, CSV export. |
| **M5** | **Release Analytics & RSS** | Release timeline, cadence consistency (`IQR / median`), SemVer major/minor/patch mix, pre-release ratio, commits since last release, asset download snapshots, **git-tag fallback** for repos without GitHub Releases, sanitized Markdown changelogs, and per-repo **RSS 2.0 feed** (`/releases.rss`). |
| **M6** | **Contributor Resilience** | **Bus factor** (min authors covering 50% of non-merge commits), **Elephant factor** (distinct orgs when available), top-1 & top-5 concentration, 3-month & 6-month retention cohorts, newcomer counts, plus **Maintainer-only** inactive key-contributor alerts & daily traffic snapshots. *(Never scores or ranks individual people.)* |
| **M7** | **Side-by-Side Comparison** | Compare 2–4 public repositories simultaneously (`/compare?repos=...&window=90`) on identical windows and bot settings with shareable URLs. |
| **M8** | **Watchlists & Collections** | Personal Watchlists and Private/Public Collections (`/c/{slug}`) with tags, descriptions, and portfolio health overview in Filament `/app`. |
| **M9** | **Multi-Channel SSRF-Safe Alerts** | Rules for **New release**, **Score drop**, **No commits for N days**, **Response time above N hours**, and **Bus factor drop**. Dispatches to **In-App**, **Email**, **HMAC-signed Webhooks** (`X-Pulse-Signature-256`), **Slack**, and **Discord**. Strict DNS/CIDR SSRF blocking, event deduplication, cooldowns, weekly email digests, and 1-click unsubscribe. |
| **M10** | **Reports, Badges & Embeds** | Branded **PDF reports** (DomPDF, zero Chromium overhead), **CSV exports**, cached **SVG badges** (`score.svg`, `release.svg`), iframe-safe **Embeddable Cards** (`/embed/{owner}/{repo}`), and dynamic **PNG Open Graph cards** (`/og/{owner}/{repo}.png`). |
| **M11** | **Public REST API (`/api/v1`)** | Paginated repositories, metrics, releases, score history, and `POST /sync` trigger with Sanctum personal access tokens & scoped abilities (`read`, `sync:trigger`), rate limits, `X-Pulse-Formula-Version` header, and live **OpenAPI 3.1** spec (`/api/v1/openapi.json`). |
| **M12** | **Optional AI Insights (Off by Default)** | Pluggable `AiInsightsProviderInterface` (`NullProvider`, `OpenAiProvider`, `GeminiProvider`). Queued on `ai` queue, fed **computed numeric metrics only** (prompt-injection safe), cached by `input_hash`, sanitized HTML, labelled AI-generated, and strictly monthly USD cost-capped. **App works 100% with zero AI keys.** |
| **M13** | **Complete Admin Panel (`/admin`)** | Users, Repositories (including private/tombstoned), Server Token Pool health, immutable Versioned Scoring Formulas, Sync Monitor, CMS Pages & Blog/Changelog, Data Removal / Opt-Out execution, API Usage Telemetry, immutable Audit Logs, Platform Settings, and admin-gated **Laravel Horizon** (`/horizon`). |

</details>

### 🌐 Built-In SEO Server-Rendered Public Pages
Every public page is server-rendered with unique `<title>`, `<meta name="description">`, canonical URL, Open Graph metadata, responsive `360px+` layout, WCAG 2.2 AA contrast, and dark/light theme toggle:

- `/` · `/explore` · `/trending` · `/compare` · `/r/{owner}/{repo}` · `/r/{owner}/{repo}/releases` · `/r/{owner}/{repo}/releases.rss`
- `/languages/{slug}` & `/topics/{slug}` *(automatic `noindex, follow` on thin pages < 5 repos)* · `/c/{slug}`
- `/how-scoring-works` · `/features` · `/pricing` · `/docs` · `/docs/api` · `/self-hosting`
- `/blog` · `/blog/{slug}` · `/changelog` · `/about` · `/contact` · `/privacy` · `/terms` · `/data-removal`
- `/sitemap.xml` · `/robots.txt` · Custom `403`, `404`, `429`, `500`

---

## 🧮 Transparent Health Scoring (`v1.0`)

Every formula, anchor point, and minimum sample size is published openly in [docs/scoring.md](docs/scoring.md) and rendered live on `/how-scoring-works`.

| Category | Standard Weight | Maintenance-Mode Weight | Key Signals |
|---|---:|---:|---|
| **Activity** | **25%** | **10%** | Active weeks %, days since last commit, unique authors, merged PRs/mo |
| **Responsiveness** | **25%** | **35%** | Median (`p50`) & `p75` first human response, PR review, time-to-merge, merge rate, stale >90d |
| **Contributor Resilience** | **25%** | **25%** | Bus factor (50% non-merge commits), top-1 share, 6m retention, new contributors |
| **Release Reliability** | **15%** | **15%** | Days since last release, cadence variance (`IQR/median`), SemVer compliance, unreleased backlog |
| **Project Hygiene** | **10%** | **15%** | README, License, CI workflows, Contributing, Security Policy, Issue/PR templates, CoC |

- **Maintenance Mode Fairness:** Mature, finished libraries with low commit churn, fast maintainer responses, and `>= 70%` hygiene are **never punished like abandoned repos** — they automatically receive Maintenance Mode weights.
- **60% Coverage Safeguard:** Sub-metrics below minimum sample size are omitted and reweighted. If overall data coverage is `< 60%`, OpenSource Pulse displays **"Insufficient data"** with no numeric score.
- **Archived Repos:** Labelled **Archived** and never scored.
- **Ethical Guarantee:** We score **projects only** — never individual contributors.

---

## 🏗️ Production Architecture & Security

```mermaid
flowchart LR
    Web["Public SSR / Filament / API v1"] --> DB[("MySQL 8 Precomputed Tables")]
    Web --> Redis[("Redis Cache & Locks")]
    GHW["GitHub App Webhooks (HMAC-SHA256)"] --> Q["Horizon Queues: webhooks | sync | backfill | metrics | notifications | ai"]
    Q --> Sync["Single GitHubClient (GraphQL + REST 2026-03-10)"]
    Sync --> Pool["Token Precedence: App Installation -> Owner OAuth -> Server Pool"]
    Q --> Calc["Metrics & Health Score v1.0"] --> DB & Redis
    Q --> Alerts["SSRF-Safe Alerts: Email | In-App | Webhook | Slack | Discord"]
```

- **Zero GitHub Calls During Public Web Requests:** Cached reports serve in **< 500 ms** (verified at **100,000-commit scale** with zero raw `commits` table scans).
- **Hard Private-Repo Isolation:** Enforced simultaneously by Eloquent Global Scope (`PublicRepositoryScope`), Policies on every model, non-shared cache keys, and immediate data purge (`RevokePrivateAccessAction`) on revocation or GitHub App uninstall.
- **Privacy by Design:** Git commit email addresses are **never requested, stored, or displayed**. Full opt-out workflow via `/data-removal`.
- **Hardened Security:** Encrypted tokens (`AES-256`), strict CSP & security headers, CommonMark + Symfony HTML Sanitizer allowlist, SVG sanitizer, DNS/CIDR SSRF blocker on outbound webhooks, and automated `composer audit` + `npm audit` + Semgrep in CI.

---

## 🔌 REST API v1 & Embeds

### Query Health Metrics via `/api/v1`
```bash
# Public repository summary & current health score
curl -s https://your-pulse-domain.com/api/v1/repositories/pulse-org/beacon-framework | jq

# Precomputed 90-day metrics (bots excluded) with definitions & sample sizes
curl -s "https://your-pulse-domain.com/api/v1/repositories/pulse-org/beacon-framework/metrics?window=90&exclude_bots=1" | jq

# Trigger a manual sync with a Sanctum personal access token (ability: sync:trigger)
curl -X POST https://your-pulse-domain.com/api/v1/repositories/pulse-org/beacon-framework/sync \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN"

# Full OpenAPI 3.1 specification
curl -s https://your-pulse-domain.com/api/v1/openapi.json | jq
```

### Embed Live Badges & Cards in Any GitHub README
```markdown
[![OpenSource Pulse Score](https://your-pulse-domain.com/badges/OWNER/REPO/score.svg)](https://your-pulse-domain.com/r/OWNER/REPO)
[![Last Release](https://your-pulse-domain.com/badges/OWNER/REPO/release.svg)](https://your-pulse-domain.com/r/OWNER/REPO/releases)
```

---

## ⚡ Quick Start (60 Seconds with Docker)

### Option 1: Docker Compose (Recommended)
```bash
git clone https://github.com/imranbru99/opensource-pulse.git
cd opensource-pulse
cp .env.example .env

docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Open **`http://localhost:8080`** (and Mailpit at `http://localhost:8025`).

### Option 2: Local Development (PHP 8.4 + Node 24)
```bash
cp .env.example .env
composer install
# On Windows CLI (where Linux ext-pcntl/ext-posix are unavailable):
# composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix

npm install && npm run build
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

### Seeded Local Demo Accounts
| Role | Email | Password | Access |
|---|---|---|---|
| **Admin** | `admin@opensourcepulse.local` | `password` | `/admin`, `/app`, `/horizon` |
| **Maintainer** | `maintainer@opensourcepulse.local` | `password` | `/app` + private insights on `pulse-org/beacon-framework` |
| **User** | `demo@opensourcepulse.local` | `password` | `/app` (watchlists, collections, alerts, API tokens) |

> **Connecting Live GitHub Data:** Set `GITHUB_CLIENT_ID` & `GITHUB_CLIENT_SECRET` in `.env` for GitHub OAuth, and add one or more GitHub tokens in `/admin/server-tokens` (or configure `GITHUB_APP_ID`, `GITHUB_APP_PRIVATE_KEY`, and `GITHUB_WEBHOOK_SECRET` for full GitHub App installation + webhook sync).

---

## 🧪 Testing, Quality Gates & Scale Benchmark

```bash
vendor/bin/pint --test                              # Code style (PSR-12 / strict_types)
vendor/bin/phpstan analyse --memory-limit=1G        # Larastan Level 6 static analysis
php artisan test                                    # Pest 5 suite (42 tests, 293 assertions, all faked GitHub)
composer audit --locked && npm audit --audit-level=high
php artisan pulse:benchmark-scale --commits=100000  # 100k-commit scale benchmark
```

---

## 📚 Documentation & Guides

- [System Architecture & Package Matrix](docs/architecture.md)
- [Database ERD & Schema Specification](docs/erd.md)
- [Complete Route & Endpoint Map](docs/routes.md)
- [Health Score Mathematical Specification (`v1.0`)](docs/scoring.md)
- [Risk Register & Security Controls](docs/risks.md)
- [Production Nginx + PHP 8.4 VPS Deployment Guide](docs/deployment.md)
- [Contributing Guide](CONTRIBUTING.md)

---

## 🤝 Contributing & License

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request.

Released under the **MIT License** — see [LICENSE](LICENSE) for details.

<div align="center">
  <br />
  <sub>Built with transparency, medians over averages, and respect for open-source maintainers.</sub>
  <br />
  <strong>⭐ If OpenSource Pulse saves your team time, consider giving this repository a star!</strong>
</div>

---

## 🤝 Let's Connect & Collaborate

I am open to **Senior Remote Full-Stack Roles**, **AI Platform Architecture Contracts**, and **Enterprise Technical Advisory**.

- **Timezone:** `UTC+6` (Dhaka / Rangpur, Bangladesh) — Flexible overlap with US, UK, and European business hours.
- **Delivery Mode:** Async-ready, Slack, Discord, Jira, GitHub, and production-first accountability.

| Channel | Address / Handle | Quick Action |
|---|---|---|
| 🌐 **Primary Portfolio** | `imrandev.bd` | [Visit Site ↗](https://imrandev.bd) |
| 📦 **Packagist Packages** | `packagist.org/packages/imrandevbd/` | [View Packages ↗](https://packagist.org/packages/imrandevbd/) |
| 💼 **LinkedIn Profile** | `linkedin.com/in/imranbru99` | [Connect ↗](https://linkedin.com/in/imranbru99) |
| 🐙 **GitHub Profile** | `github.com/imranbru99` | [Follow ↗](https://github.com/imranbru99) |
| 💬 **WhatsApp Direct** | `+880 1576-918420` | [Chat Now ↗](https://wa.me/8801576918420) |
| 📧 **Direct Email** | `me@imrandev.bd` | [Send Email ↗](mailto:me@imrandev.bd) |
| 🐦 **X (Twitter)** | `@imrandev_bd` | [Follow ↗](https://x.com/imrandev_bd) |
| 📺 **YouTube Tech** | `@ImranDevBD` | [Subscribe ↗](https://youtube.com/@ImranDevBD) |
