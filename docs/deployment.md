# Production Deployment Guide (Nginx + PHP 8.4 VPS)

This guide covers deploying **OpenSource Pulse** on an Ubuntu 24.04 LTS VPS with Nginx, PHP 8.4-FPM, MySQL 8.0, Redis 7, Laravel Horizon, and Certbot TLS.

## 1. Server Prerequisites

```bash
sudo apt update && sudo apt install -y \
  nginx mysql-server redis-server supervisor certbot python3-certbot-nginx \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-redis php8.4-gd php8.4-intl \
  php8.4-mbstring php8.4-xml php8.4-zip php8.4-bcmath php8.4-curl unzip git
```

Install Composer 2 and Node.js 24 LTS.

## 2. Application Setup

```bash
sudo mkdir -p /var/www/opensource-pulse
sudo chown -R deploy:www-data /var/www/opensource-pulse
cd /var/www/opensource-pulse

git clone https://github.com/imranbru99/opensource-pulse.git .
cp .env.example .env
# Edit .env: set APP_ENV=production, APP_DEBUG=false, APP_URL=https://pulse.example.com,
# DB_*, REDIS_CLIENT=phpredis, GITHUB_CLIENT_ID/SECRET, GITHUB_APP_ID/PRIVATE_KEY/WEBHOOK_SECRET

composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force # Optional: seeds default formula v1.0 & initial CMS pages
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Nginx Site Configuration (`/etc/nginx/sites-available/opensource-pulse`)

```nginx
server {
    listen 80;
    server_name pulse.example.com;
    root /var/www/opensource-pulse/public;
    index index.php;

    add_header X-Content-Type-Options "nosniff" always;
    client_max_body_size 24M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable TLS with Certbot:
```bash
sudo ln -s /etc/nginx/sites-available/opensource-pulse /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d pulse.example.com
```

## 4. Supervisor for Horizon & Scheduler

Create `/etc/supervisor/conf.d/ospulse-horizon.conf`:

```ini
[program:ospulse-horizon]
process_name=%(program_name)s
command=php /var/www/opensource-pulse/artisan horizon
autostart=true
autorestart=true
user=deploy
redirect_stderr=true
stdout_logfile=/var/www/opensource-pulse/storage/logs/horizon.log
stopwaitsecs=3600
```

Add the Laravel Scheduler cron entry (`crontab -e -u deploy`):
```cron
* * * * * cd /var/www/opensource-pulse && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Pre-Launch Security & GitHub API ToS Checklist

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, HTTPS enforced (`HSTS` active).
- [ ] Add at least one server token in `/admin/server-tokens` or configure GitHub App credentials.
- [ ] Configure GitHub App Webhook URL to `https://pulse.example.com/webhooks/github` with matching `GITHUB_WEBHOOK_SECRET`.
- [ ] Verify `/horizon` returns `403` for non-admin accounts.
- [ ] Review GitHub's current API Terms of Service regarding caching, attribution, rate limits, and privacy.
- [ ] Verify automated daily MySQL backups and Redis persistence (`appendonly yes`).
