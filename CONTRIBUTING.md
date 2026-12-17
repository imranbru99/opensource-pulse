# Contributing to OpenSource Pulse

Thank you for contributing to **OpenSource Pulse**!

## Core Principles

1. **Score repositories, never people.** Never add features that rank, grade, or judge individual contributors.
2. **Medians over averages.** Use `p50` and `p75` for durations; show `"Not enough data"` when below minimum sample sizes rather than zero.
3. **Single GitHub client.** All GitHub API requests MUST pass through `App\Domain\GitHub\Client\GitHubClient`. Never invoke GitHub synchronously inside normal public web requests.
4. **Strict privacy & isolation.** Never fetch or store git commit email addresses. Private repositories must remain strictly isolated behind `PublicRepositoryScope` and `RepositoryPolicy`.

## Local Setup

```bash
cp .env.example .env
composer install
npm install && npm run build
php artisan key:generate
php artisan migrate --seed
```

## Quality Gates (Required Before PR)

```bash
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test
composer audit --locked
npm audit --audit-level=high
```

All PRs must include Pest tests covering new behavior (with faked GitHub HTTP responses — never live network calls in tests).
