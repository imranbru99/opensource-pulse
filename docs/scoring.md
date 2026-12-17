# OpenSource Pulse — Health Score & Metrics Specification (`v1.0`)

> **Governance Rule:** This document is the single source of truth for all metric calculators and health scoring. Any modification to category weights or normalization anchors creates a new immutable `formula_version` in `scoring_formulas` and is rendered transparently on `/how-scoring-works`.
>
> **Ethical Principle:** OpenSource Pulse scores **repositories only**. It never ranks, grades, or scores individual contributors by "quality" or "productivity".

---

## 1. Global Calculation Rules

1. **Windows:** `30`, `90` (default for Health Score), `180`, and `365` days, anchored at the repository's `last_synced_at` timestamp (not `now()`, ensuring deterministic reproducibility between syncs).
2. **Central Tendency:** All duration metrics use **median (`p50`)** and **75th percentile (`p75`)** computed via linear interpolation (R-7 method) — **never** arithmetic means, which are distorted by outlier issues/PRs.
3. **Bot Exclusion:** Enabled by default (`exclude_bots = true`), with a UI/API toggle (`exclude_bots = false`). A contributor is marked `is_bot = true` if:
   - GitHub GraphQL `__typename === 'Bot'`, OR
   - Login ends with `[bot]` (e.g. `dependabot[bot]`, `renovate[bot]`, `github-actions[bot]`), OR
   - Login matches the configurable known-bot allowlist (`dependabot`, `renovate-bot`, `snyk-bot`, `codecov-io`, `greenkeeperio-bot`, `mergify`, `pre-commit-ci`, `allcontributors`).
4. **Missing Data Rule:** If a metric's sample size is below its `min_sample_size` (or source data is unavailable, e.g., >10k commits without additions/deletions), its stored value is `NULL` and displayed as **"Not enough data"** — **never `0`**.
5. **Archived Repositories:** Repositories with `is_archived = true` receive `status = 'archived'`, `overall_score = NULL`, and are displayed with an **Archived** badge instead of a numerical score.

---

## 2. Piecewise Linear Normalization Function

Every numeric sub-metric is mapped to a `[0, 100]` score via piecewise linear interpolation over sorted anchor points `[(x_0, y_0), (x_1, y_1), ..., (x_k, y_k)]`:

$$
f(x) = \begin{cases}
y_0 & \text{if } x \le x_0 \\
y_k & \text{if } x \ge x_k \\
y_i + \dfrac{x - x_i}{x_{i+1} - x_i} \cdot (y_{i+1} - y_i) & \text{if } x_i \le x \le x_{i+1}
\end{cases}
$$

- For **"higher is better"** metrics (e.g. active weeks %, bus factor, merge rate), $y_i$ increases monotonically with $x_i$.
- For **"lower is better"** metrics (e.g. time to first human response, days since last commit, top-1 contributor share), $y_i$ decreases monotonically with $x_i$.
- All intermediate sub-metric scores and category scores are rounded to 2 decimal places (`round($val, 2)`).

---

## 3. Category Weights & Sub-Metric Definitions (`v1.0`)

Default category weights sum to **100**:

| # | Category | Default Weight | Maintenance-Mode Weight Adjustment |
|---|---|---:|---|
| 1 | **Activity** | **25** | Reweighted to **10** (see Section 5) |
| 2 | **Responsiveness** | **25** | Reweighted to **35** |
| 3 | **Contributor resilience** | **25** | Unchanged (**25**) |
| 4 | **Release reliability** | **15** | Unchanged (**15**) |
| 5 | **Hygiene** | **10** | Reweighted to **15** |

Within each category, sub-metrics carry internal weights summing to **100% of that category**.

---

### 3.1 Category 1: Activity (Default Weight: `25`)

Evaluated on the selected window $W$ (default **90 days** for Health Score; 13 weeks).

| Sub-Metric Key | Internal Weight | Definition | Min Sample / Eligibility | Anchors `(raw_value -> score)` |
|---|---:|---|---|---|
| `active_weeks_ratio` | `35%` | `%` of ISO weeks in window $W$ with $\ge 1$ non-merge human commit | Repo age $\ge 28$ days | `(0% -> 0), (15% -> 35), (40% -> 65), (70% -> 85), (90% -> 100)` |
| `days_since_last_commit` | `35%` | Calendar days from latest non-merge commit to `last_synced_at` | $\ge 1$ commit in history | `(0d -> 100), (7d -> 95), (30d -> 80), (90d -> 50), (180d -> 20), (365d -> 0)` |
| `unique_active_authors` | `15%` | Distinct human authors with $\ge 1$ non-merge commit in window $W$ | Repo age $\ge 28$ days | `(0 -> 0), (1 -> 35), (2 -> 55), (5 -> 75), (10 -> 90), (20 -> 100)` |
| `merged_prs_per_month` | `15%` | Human PRs merged in window $W$ normalized per 30 days (`merged / (W / 30)`) | Repo has $\ge 1$ PR ever (if repo does not use PRs at all, omitted & reweighted) | `(0 -> 0), (1 -> 45), (4 -> 70), (12 -> 88), (30 -> 100)` |

*Additional displayed Activity metrics (not directly scored to avoid double-counting):* total commits, PRs opened/closed, issues opened/closed.

---

### 3.2 Category 2: Responsiveness (Default Weight: `25`)

Evaluated over items opened in window $W$ (default **90 days**; falls back to **180 days** if 90-day sample is below minimum, clearly annotated in `explanation`). First human response = earliest comment or review by a non-bot user other than the item's author.

| Sub-Metric Key | Internal Weight | Definition | Min Sample Size | Anchors `(raw_value -> score)` |
|---|---:|---|---|---|
| `issue_first_response_median_hours` | `30%` | Median hours from issue open to first human response | $\ge 3$ human issues | `(4h -> 100), (24h -> 88), (72h -> 68), (168h -> 45), (336h -> 20), (720h -> 0)` |
| `pr_first_review_median_hours` | `25%` | Median hours from PR open (or ready-for-review) to first human review/response | $\ge 3$ human PRs | `(4h -> 100), (24h -> 88), (72h -> 65), (168h -> 40), (336h -> 15), (720h -> 0)` |
| `pr_time_to_merge_median_hours` | `20%` | Median hours from PR open to merge | $\ge 3$ merged human PRs | `(12h -> 100), (48h -> 85), (168h -> 65), (336h -> 40), (720h -> 15), (1440h -> 0)` |
| `pr_merge_rate_pct` | `15%` | `merged / (merged + closed_unmerged)` for PRs closed in window | $\ge 5$ closed/merged human PRs | `(20% -> 10), (45% -> 45), (65% -> 75), (80% -> 95), (95% -> 100)` |
| `stale_open_ratio_pct` | `10%` | `%` of currently open issues & PRs older than 90 days with no activity in 90 days | $\ge 5$ total open items | `(0% -> 100), (15% -> 85), (35% -> 65), (60% -> 35), (85% -> 10), (100% -> 0)` |

*Additional displayed Responsiveness metrics:* `p75` values for every duration metric, issue close time (`p50`/`p75`), absolute count of open items > 90 days.

---

### 3.3 Category 3: Contributor Resilience (Default Weight: `25`)

Evaluated over a **365-day** lookback (minimum **180 days** for newer repos) so seasonal fluctuations don't cause false alarms. Uses non-merge human commits.

| Sub-Metric Key | Internal Weight | Definition | Min Sample Size | Anchors `(raw_value -> score)` |
|---|---:|---|---|---|
| `bus_factor` | `40%` | Smallest integer $k$ such that top $k$ human authors account for $\ge 50\%$ of non-merge commits in last 365 days | $\ge 10$ non-merge human commits | `(1 -> 20), (2 -> 50), (3 -> 72), (5 -> 88), (8 -> 100)` |
| `top1_author_share_pct` | `25%` | `%` of non-merge human commits authored by the #1 contributor in last 365 days | $\ge 10$ non-merge human commits | `(100% -> 15), (80% -> 35), (60% -> 60), (40% -> 82), (25% -> 95), (15% -> 100)` |
| `contributor_retention_6m_pct` | `20%` | `%` of human contributors active in months `[-12, -6)` who also contributed in months `[-6, 0]` | $\ge 3$ contributors in cohort | `(0% -> 10), (15% -> 40), (35% -> 70), (55% -> 90), (75% -> 100)` |
| `new_contributors_share_or_count` | `15%` | Count of first-time human contributors in last 180 days | Repo age $\ge 90$ days & $\ge 10$ commits | `(0 -> 15), (1 -> 45), (3 -> 70), (8 -> 88), (20 -> 100)` |

*Additional displayed Contributor metrics:* active / new / returning counts, 3-month retention, top-5 share, **Elephant Factor** (smallest number of distinct organizations covering $\ge 50\%$ of commits — shown only when $\ge 50\%$ of top contributors have non-empty normalized `company` metadata; otherwise labelled "Not enough data").

---

### 3.4 Category 4: Release Reliability (Default Weight: `15`)

Evaluated over **365 days** (falls back to **730 days** for slow-cadence stable libraries). Supports both GitHub Releases and git-tag fallback (`source_type = 'tag'`) when a repo tags releases without creating GitHub Release objects. Non-draft, non-prerelease entries are used for cadence unless a project publishes exclusively prereleases.

| Sub-Metric Key | Internal Weight | Definition | Min Sample Size | Anchors `(raw_value -> score)` |
|---|---:|---|---|---|
| `days_since_last_release` | `35%` | Calendar days since latest stable release/tag | $\ge 1$ release or tag ever | `(0d -> 100), (30d -> 95), (90d -> 80), (180d -> 55), (365d -> 25), (730d -> 0)` |
| `release_cadence_cv` | `25%` | Coefficient of variation (`IQR / median` robust dispersion of inter-release intervals in last 24m) — lower is more predictable | $\ge 3$ stable releases in 24m | `(0.2 -> 100), (0.5 -> 85), (1.0 -> 60), (1.5 -> 35), (2.5 -> 10)` |
| `semver_compliance_pct` | `20%` | `%` of releases in last 24m matching valid SemVer (`v?MAJOR.MINOR.PATCH(-pre)?`) | $\ge 2$ releases in 24m | `(0% -> 20), (50% -> 60), (85% -> 90), (100% -> 100)` |
| `unreleased_commits_ratio` | `20%` | Non-merge commits since latest release divided by median commits per release (detects "Unreleased backlog rot") | $\ge 2$ releases & $\ge 1$ commit since release | `(0.0 -> 100), (1.0 -> 90), (2.0 -> 65), (4.0 -> 30), (8.0 -> 0)` |

*Additional displayed Release metrics:* release count, median days between releases, pre-release ratio, major/minor/patch mix, commits since last release, asset download trends over time.

---

### 3.5 Category 5: Project Hygiene (Default Weight: `10`)

Point-in-time checklist evaluated from GitHub Community Profile, repository tree (`SECURITY.md` / `.github/SECURITY.md`), and Actions workflows. Always available once metadata + hygiene sync completes (no minimum sample size needed).

| Sub-Metric Key | Points (out of 100) | Verification Source |
|---|---:|---|
| `has_readme` | `20` | Community profile `files.readme` or `HEAD:README.md` |
| `has_license` | `20` | `license_spdx` present and not `NOASSERTION` |
| `has_ci_workflows` | `15` | $\ge 1$ active workflow in `/actions/workflows` (or `.github/workflows/*.yml`) |
| `has_contributing` | `10` | Community profile `files.contributing` |
| `has_security_policy` | `10` | `SECURITY.md` or `.github/SECURITY.md` |
| `has_issue_template` | `10` | Community profile `files.issue_template` or `.github/ISSUE_TEMPLATE` |
| `has_pr_template` | `10` | Community profile `files.pull_request_template` |
| `has_code_of_conduct` | `5` | Community profile `files.code_of_conduct` |

---

## 4. Missing Sub-Metrics, Reweighting & 60% Coverage Rule

1. **Sub-metric omission inside a category:**
   If a sub-metric does not meet its `min_sample_size`, it is marked `omitted = true` with `reason = 'insufficient_sample'`. The remaining available sub-metrics in that category are proportionally reweighted so they still sum to 100% of the category — provided at least **40%** of the category's internal weight is present; otherwise the entire category is `NULL` (omitted).
2. **Global Data Coverage %:**
   $$\text{data\_coverage\_pct} = \sum_{c \in \text{Categories}} W_c \times \left(\frac{\sum_{m \in \text{Present}(c)} w_{c,m}}{100}\right)$$
   where $W_c$ is the category weight (summing to 100) and $w_{c,m}$ is the sub-metric's internal weight within category $c$.
3. **Minimum Coverage Threshold (`60%`):**
   - If `data_coverage_pct < 60.0`: `status = 'insufficient_data'`, `overall_score = NULL`, and UI shows **"Insufficient data"** with the exact coverage percentage and which signals are missing.
   - If `data_coverage_pct >= 60.0`: Available categories are reweighted proportionally:
     $$\text{overall\_score} = \frac{\sum_{c \in \text{Present}} W_c^{\text{eff}} \cdot S_c}{\sum_{c \in \text{Present}} W_c^{\text{eff}}}$$

---

## 5. Maintenance Mode Classification

A mature, feature-complete library (e.g. a small cryptographic utility or stable protocol parser) with few commits should **not** be penalized like an abandoned project.

A non-archived repository is classified as **`maintenance_mode = true`** when **ALL** of the following hold:
1. Repository age $\ge 365$ days and $\ge 1$ release/tag exists.
2. Low recent commit churn: non-merge commits in last 90 days $\le 10$ (or `active_weeks_ratio <= 20%`).
3. **Maintainers are still responsive:** Either `issue_first_response_median_hours <= 168` (7 days) OR `pr_first_review_median_hours <= 168` (or zero unresponded open issues/PRs older than 30 days).
4. **Solid hygiene:** `hygiene_score >= 70`.
5. **Not abandoned:** Latest commit OR latest human maintainer response/release occurred within the last `180` days.

**Effect when `maintenance_mode = true`:**
- UI displays a clear **"Maintenance Mode (Stable)"** badge with explanation.
- Effective category weights shift from `[25, 25, 25, 15, 10]` to **`[10, 35, 25, 15, 15]`** (reducing Activity penalty and rewarding fast maintainer responsiveness and strong hygiene).
- `days_since_last_release` anchors shift to gentler stable-library expectations: `(0d -> 100), (90d -> 95), (180d -> 85), (365d -> 70), (730d -> 40), (1095d -> 10)`.

---

## 6. "Why This Score" Explainability

Every `health_scores.explanation` JSON stores all sub-metrics with their `raw_value`, `normalized_score`, `effective_weight`, `sample_size`, and `impact_delta = (normalized_score - 50) * effective_weight`:
- **Three Strongest Factors:** Top 3 present sub-metrics sorted by `normalized_score DESC` (tie-break by `effective_weight DESC`), requiring `normalized_score >= 60`.
- **Three Weakest Factors:** Bottom 3 present sub-metrics sorted by `normalized_score ASC` (tie-break by `effective_weight DESC`), requiring `normalized_score < 75`.

---

## 7. Hand-Checked Reference Fixtures (for Phase 5 Unit Tests)

### Fixture A — Active Healthy Project
- **Activity:** `active_weeks=85%` (96.25), `days_since_commit=2d` (98.57), `unique_authors=12` (92.00), `merged_prs/mo=15` (90.00) -> **95.49**
- **Responsiveness:** `issue_resp=12h` (95.20), `pr_rev=18h` (91.60), `pr_merge=36h` (90.00), `merge_rate=82%` (95.67), `stale=10%` (90.00) -> **92.81**
- **Resilience:** `bus_factor=4` (80.00), `top1=30%` (90.67), `retention_6m=50%` (85.00), `new_contribs=10` (90.00) -> **85.17**
- **Releases:** `days_since=20d` (96.67), `cv=0.35` (92.50), `semver=100%` (100.00), `unreleased_ratio=0.5` (95.00) -> **95.96**
- **Hygiene:** all 8 present -> **100.00**
- **Coverage:** `100.00%` -> **Overall:** `0.25*95.49 + 0.25*92.81 + 0.25*85.17 + 0.15*95.96 + 0.10*100.00` = **`92.76`** (`scored`, `maintenance_mode = false`).

### Fixture B — Stable Mature Library (Maintenance Mode)
- Repo age 4 years, 4 commits in 90d (`active_weeks=15%` -> 35.0, `days_since=45d` -> 72.5, `authors=2` -> 55.0, `merged_prs/mo=1` -> 45.0 -> Activity = **52.63**).
- `issue_resp=20h` (90.40), `pr_rev=24h` (88.00), `pr_merge=48h` (85.00), `merge_rate=80%` (95.00), `stale=5%` (95.00) -> Responsiveness = **89.87**.
- `bus_factor=2` (50.00), `top1=55%` (65.50), `retention_6m=60%` (92.50), `new_contribs=1` (45.00) -> Resilience = **61.63**.
- Releases (maintenance anchors): `days_since=180d` (85.00), `cv=0.5` (85.00), `semver=100%` (100.00), `unreleased_ratio=0.4` (96.00) -> Releases = **90.20**.
- Hygiene = **85.00** (all except Code of Conduct & PR template).
- Triggers **`maintenance_mode = true`** -> Weights `[10, 35, 25, 15, 15]` -> Overall = `0.10*52.63 + 0.35*89.87 + 0.25*61.63 + 0.15*90.20 + 0.15*85.00` = **`78.41`** (instead of unfairly dropping to `~73` under active-churn weights).

### Fixture C — Insufficient Data Brand-New Repo
- Repo age 10 days, 4 commits, 0 releases, 1 issue, 0 PRs, README + License present (`Hygiene = 40`).
- Only `days_since_last_commit` (Activity weight `35%` -> `< 40%` category threshold, so Activity omitted) and `Hygiene` (`10%`) qualify.
- `data_coverage_pct = 10.0% < 60.0%` -> `status = 'insufficient_data'`, `overall_score = NULL`.

### Fixture D — Archived Repository
- `is_archived = true` -> `status = 'archived'`, `overall_score = NULL`.
