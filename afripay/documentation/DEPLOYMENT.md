# AfriPay Production Deployment Guide

## Table of Contents
1. [Production Deployment Checklist](#1-production-deployment-checklist)
2. [Server Requirements](#2-server-requirements)
3. [Nginx Configuration](#3-nginx-configuration)
4. [SSL/HTTPS with Let's Encrypt](#4-ssl-https-with-lets-encrypt)
5. [MySQL 8+ Setup](#5-mysql-8-setup)
6. [Redis Setup](#6-redis-setup)
7. [Laravel Queue Workers with Supervisor](#7-laravel-queue-workers-with-supervisor)
8. [Laravel Scheduler Cron](#8-laravel-scheduler-cron)
9. [Environment Variable Configuration](#9-environment-variable-configuration)
10. [Zero-Downtime Deployment](#10-zero-downtime-deployment)
11. [Backup Strategy](#11-backup-strategy)
12. [Monitoring Setup](#12-monitoring-setup)
13. [Security Hardening Checklist](#13-security-hardening-checklist)

---

## 1. Production Deployment Checklist

### Pre-Deployment
- [ ] All environment variables are set in `.env` (no empty required values)
- [ ] `APP_DEBUG=false` and `APP_ENV=production`
- [ ] `APP_KEY` is generated (`php artisan key:generate`)
- [ ] Database migrations tested on staging
- [ ] All tests passing (`php artisan test`)
- [ ] SSL certificate installed and validated
- [ ] Payment provider keys are production (not sandbox) keys
- [ ] Webhook URLs registered with Paystack/Flutterwave
- [ ] KYC provider is set to live mode
- [ ] SMS provider is live
- [ ] File storage (S3) configured and accessible
- [ ] Error tracking (Sentry) DSN configured
- [ ] Uptime monitoring configured
- [ ] Backup strategy in place and tested

### Post-Deployment
- [ ] `php artisan migrate --force` executed
- [ ] `php artisan config:cache` executed
- [ ] `php artisan route:cache` executed
- [ ] `php artisan view:cache` executed
- [ ] `php artisan storage:link` executed
- [ ] Supervisor queue workers restarted
- [ ] Scheduler cron verified running
- [ ] Health check endpoint returning 200: `GET /api/v1/health`
- [ ] Smoke test: Register, login, check wallet balance
- [ ] Payment flow smoke test with small amount
- [ ] Admin panel accessible
- [ ] Error logs monitored for 30 minutes post-deploy

---

## 2. Server Requirements

### Minimum (up to ~5,000 active users)
| Resource | Requirement |
|---|---|
| OS | Ubuntu 22.04 LTS |
| CPU | 4 vCPUs |
| RAM | 8 GB |
| Storage | 100 GB SSD (NVMe preferred) |
| Network | 1 Gbps |
| Bandwidth | 1 TB/month |

### Recommended (up to ~50,000 active users)
| Service | Specification |
|---|---|
| **Web/App Server** | 8 vCPU, 16 GB RAM, 100 GB SSD |
| **Database Server** | 8 vCPU, 32 GB RAM, 500 GB SSD (separate server) |
| **Redis Server** | 4 vCPU, 8 GB RAM, 50 GB SSD (separate server) |
| **File Storage** | AWS S3 or compatible |
| **CDN** | Cloudflare (free tier sufficient to start) |

### Software Requirements
| Software | Version |
|---|---|
| Ubuntu | 22.04 LTS |
| Nginx | 1.24+ |
| PHP | 8.2+ |
| PHP-FPM | 8.2+ |
| Composer | 2.6+ |
| MySQL | 8.0+ |
| Redis | 7.0+ |
| Node.js | 20 LTS (build only) |
| Supervisor | 4.2+ |
| Certbot | Latest |

### PHP Extensions Required
```
pdo_mysql, redis, gd, zip, bcmath, intl, xml, curl, mbstring,
opcache, pcntl, posix, tokenizer, ctype, json, openssl
```

---

## 3. Nginx Configuration

### Install Nginx
```bash
sudo apt update
sudo apt install -y nginx
sudo systemctl enable nginx
sudo systemctl start nginx
```

### Main Nginx Config (`/etc/nginx/nginx.conf`)
```nginx
user www-data;
worker_processes auto;
pid /run/nginx.pid;
include /etc/nginx/modules-enabled/*.conf;

events {
    worker_connections 2048;
    multi_accept on;
    use epoll;
}

http {
    # Basic Settings
    sendfile on;
    tcp_nopush on;
    tcp_nodelay on;
    keepalive_timeout 65;
    types_hash_max_size 2048;
    server_tokens off;
    client_max_body_size 20M;

    include /etc/nginx/mime.types;
    default_type application/octet-stream;

    # Logging
    log_format main '$remote_addr - $remote_user [$time_local] "$request" '
                    '$status $body_bytes_sent "$http_referer" '
                    '"$http_user_agent" "$http_x_forwarded_for" '
                    'rt=$request_time uct="$upstream_connect_time" '
                    'uht="$upstream_header_time" urt="$upstream_response_time"';

    access_log /var/log/nginx/access.log main;
    error_log /var/log/nginx/error.log warn;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_min_length 256;
    gzip_types
        text/plain text/css text/xml application/json application/javascript
        application/xml+rss application/atom+xml image/svg+xml
        application/x-javascript text/javascript;

    # Rate Limiting Zones
    limit_req_zone $binary_remote_addr zone=api:10m rate=60r/m;
    limit_req_zone $binary_remote_addr zone=auth:10m rate=10r/m;
    limit_req_zone $binary_remote_addr zone=payment:10m rate=20r/m;
    limit_conn_zone $binary_remote_addr zone=conn_limit_per_ip:10m;

    # Upstream PHP-FPM
    upstream php-fpm {
        server 127.0.0.1:9000;
        keepalive 16;
    }

    include /etc/nginx/conf.d/*.conf;
    include /etc/nginx/sites-enabled/*;
}
```

### Virtual Host (`/etc/nginx/sites-available/afripay`)
```nginx
# Redirect HTTP to HTTPS
server {
    listen 80;
    listen [::]:80;
    server_name afripay.com www.afripay.com api.afripay.com;
    return 301 https://$host$request_uri;
}

# Frontend (React SPA)
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name afripay.com www.afripay.com;

    root /var/www/afripay/frontend/dist;
    index index.html;

    # SSL
    ssl_certificate /etc/letsencrypt/live/afripay.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/afripay.com/privkey.pem;
    ssl_trusted_certificate /etc/letsencrypt/live/afripay.com/chain.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;

    # Security Headers
    add_header Strict-Transport-Security "max-age=63072000; includeSubDomains; preload" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://js.paystack.co https://checkout.flutterwave.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://cdn.afripay.com; connect-src 'self' https://api.afripay.com https://api.paystack.co https://api.flutterwave.com; frame-src https://checkout.paystack.com https://checkout.flutterwave.com;" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=(self), payment=(self)" always;

    # SPA Routing (React Router)
    location / {
        try_files $uri $uri/ /index.html;
    }

    # Static assets with long cache
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Security
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }
}

# Backend API
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name api.afripay.com;

    root /var/www/afripay/backend/public;
    index index.php;

    # SSL
    ssl_certificate /etc/letsencrypt/live/api.afripay.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.afripay.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;

    # Security Headers
    add_header Strict-Transport-Security "max-age=63072000; includeSubDomains; preload" always;
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Rate limiting on auth endpoints
    location ~ ^/api/v[0-9]+/auth/ {
        limit_req zone=auth burst=5 nodelay;
        limit_conn conn_limit_per_ip 5;
        try_files $uri $uri/ /index.php?$query_string;
        fastcgi_pass php-fpm;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60;
    }

    # Rate limiting on payment endpoints
    location ~ ^/api/v[0-9]+/(wallets|crypto|flights|airtime|data|bills)/ {
        limit_req zone=payment burst=10 nodelay;
        try_files $uri $uri/ /index.php?$query_string;
        fastcgi_pass php-fpm;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }

    # General API
    location ~ ^/api/ {
        limit_req zone=api burst=20 nodelay;
        try_files $uri $uri/ /index.php?$query_string;
        fastcgi_pass php-fpm;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60;
    }

    # PHP handler
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass php-fpm;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_param PHP_VALUE "upload_max_filesize=20M \n post_max_size=20M";
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }

    # Deny direct .php access except index
    location ~ ^/(?!index\.php$).*\.php$ {
        deny all;
    }

    # Deny access to storage except public
    location ~ ^/(storage|app|bootstrap|config|database|routes|tests)/ {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/afripay /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 4. SSL/HTTPS with Let's Encrypt

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain certificates (stop nginx first if port 80 is in use)
sudo certbot --nginx -d afripay.com -d www.afripay.com -d api.afripay.com \
    --agree-tos --email ssl@afripay.com --redirect --non-interactive

# Or use standalone (if nginx not running)
sudo certbot certonly --standalone \
    -d afripay.com -d www.afripay.com -d api.afripay.com \
    --agree-tos --email ssl@afripay.com --non-interactive

# Verify auto-renewal timer
sudo systemctl status certbot.timer

# Test renewal
sudo certbot renew --dry-run
```

**Configure strong SSL parameters** (`/etc/letsencrypt/options-ssl-nginx.conf`):
```nginx
ssl_session_cache shared:le_nginx_SSL:10m;
ssl_session_timeout 1440m;
ssl_session_tickets off;
ssl_protocols TLSv1.2 TLSv1.3;
ssl_prefer_server_ciphers off;
ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305:DHE-RSA-AES128-GCM-SHA256;
```

---

## 5. MySQL 8+ Setup

### Installation
```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
# Answer: Y, Strong password, Y, Y, Y, Y
```

### Database and User Creation
```sql
-- Connect as root
sudo mysql

CREATE DATABASE afripay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'afripay'@'localhost' IDENTIFIED BY 'YourStrongPassword@2024!';
GRANT ALL PRIVILEGES ON afripay.* TO 'afripay'@'localhost';
FLUSH PRIVILEGES;

-- Verify
SHOW GRANTS FOR 'afripay'@'localhost';
EXIT;
```

### MySQL Production Configuration (`/etc/mysql/mysql.conf.d/mysqld.cnf`)
```ini
[mysqld]
# Basic Settings
user                    = mysql
pid-file                = /var/run/mysqld/mysqld.pid
socket                  = /var/run/mysqld/mysqld.sock
datadir                 = /var/lib/mysql
log-error               = /var/log/mysql/error.log
bind-address            = 127.0.0.1

# Character Set
character-set-server    = utf8mb4
collation-server        = utf8mb4_unicode_ci

# InnoDB Settings
innodb_buffer_pool_size         = 4G          # 50% of RAM on dedicated DB server
innodb_buffer_pool_instances    = 4
innodb_log_file_size            = 512M
innodb_log_buffer_size          = 64M
innodb_flush_log_at_trx_commit  = 1           # Full ACID compliance
innodb_flush_method             = O_DIRECT
innodb_file_per_table           = ON
innodb_io_capacity              = 2000
innodb_io_capacity_max          = 4000

# Connection Settings
max_connections                 = 500
max_connect_errors              = 10000
connect_timeout                 = 10
wait_timeout                    = 600
interactive_timeout             = 600

# Query Cache (disabled in MySQL 8)
query_cache_type                = 0
query_cache_size                = 0

# Slow Query Log
slow_query_log                  = ON
slow_query_log_file             = /var/log/mysql/slow.log
long_query_time                 = 2
log_queries_not_using_indexes   = ON

# Binary Log (for replication & point-in-time recovery)
log_bin                         = /var/log/mysql/mysql-bin.log
expire_logs_days                = 7
max_binlog_size                 = 100M
binlog_format                   = ROW

# General Settings
default_storage_engine          = InnoDB
sql_mode                        = STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION
explicit_defaults_for_timestamp = ON
skip-name-resolve               = ON

# Security
local_infile                    = OFF
secure_file_priv                = /var/lib/mysql-files
```

```bash
sudo systemctl restart mysql
sudo systemctl enable mysql
```

---

## 6. Redis Setup

### Installation
```bash
sudo apt install -y redis-server
```

### Redis Configuration (`/etc/redis/redis.conf`)
```conf
bind 127.0.0.1 ::1
protected-mode yes
port 6379
tcp-backlog 511
timeout 300
tcp-keepalive 300
daemonize yes
supervised systemd
loglevel notice
logfile /var/log/redis/redis-server.log
databases 16

# Persistence (AOF + RDB)
save 900 1
save 300 10
save 60 10000
stop-writes-on-bgsave-error yes
rdbcompression yes
dbfilename dump.rdb
dir /var/lib/redis

appendonly yes
appendfilename "appendonly.aof"
appendfsync everysec
no-appendfsync-on-rewrite no
auto-aof-rewrite-percentage 100
auto-aof-rewrite-min-size 64mb

# Memory management
maxmemory 2gb
maxmemory-policy allkeys-lru
maxmemory-samples 10

# Security - set a strong password
requirepass YourRedisStrongPassword@2024!

# Rename dangerous commands
rename-command FLUSHALL ""
rename-command FLUSHDB ""
rename-command CONFIG "CONFIG_afripay_secret"
rename-command DEBUG ""
rename-command SHUTDOWN ""
```

```bash
sudo systemctl restart redis-server
sudo systemctl enable redis-server
# Test
redis-cli -a YourRedisStrongPassword@2024! ping  # Should output: PONG
```

---

## 7. Laravel Queue Workers with Supervisor

### Install Supervisor
```bash
sudo apt install -y supervisor
sudo systemctl enable supervisor
sudo systemctl start supervisor
```

### Supervisor Configuration (`/etc/supervisor/conf.d/afripay.conf`)
```ini
[group:afripay-workers]
programs=afripay-high-queue,afripay-default-queue,afripay-low-queue

[program:afripay-high-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/afripay/backend/artisan queue:work redis \
    --queue=transactions,notifications \
    --sleep=3 \
    --tries=3 \
    --timeout=120 \
    --max-time=3600 \
    --max-jobs=1000
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/afripay/queue-high.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=5
stopwaitsecs=130
startretries=3

[program:afripay-default-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/afripay/backend/artisan queue:work redis \
    --queue=default,webhooks,settlements \
    --sleep=5 \
    --tries=3 \
    --timeout=180 \
    --max-time=3600 \
    --max-jobs=1000
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/afripay/queue-default.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=5
stopwaitsecs=190
startretries=3

[program:afripay-low-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/afripay/backend/artisan queue:work redis \
    --queue=emails,reports,cleanup \
    --sleep=10 \
    --tries=3 \
    --timeout=300 \
    --max-time=3600 \
    --max-jobs=500
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/afripay/queue-low.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=5
stopwaitsecs=310
startretries=3
```

```bash
sudo mkdir -p /var/log/afripay
sudo chown www-data:www-data /var/log/afripay
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start afripay-workers:*
sudo supervisorctl status
```

### Restarting Workers After Deployment
```bash
sudo supervisorctl restart afripay-workers:*
# Or graceful restart (waits for current jobs to finish)
php /var/www/afripay/backend/artisan queue:restart
```

---

## 8. Laravel Scheduler Cron

```bash
# Edit crontab for www-data user
sudo crontab -u www-data -e

# Add this single line:
* * * * * cd /var/www/afripay/backend && php artisan schedule:run >> /var/log/afripay/scheduler.log 2>&1
```

### Scheduled Tasks
| Task | Frequency | Description |
|---|---|---|
| `SyncCryptoRates` | Every 5 minutes | Fetch live crypto prices |
| `ProcessPendingWithdrawals` | Every 15 minutes | Retry stuck withdrawals |
| `ReconcileTransactions` | Hourly | Match transactions with provider records |
| `SendWeeklyReport` | Weekly (Monday 8 AM) | Admin summary email |
| `CleanupExpiredSessions` | Daily | Remove old sessions from Redis |
| `PruneAuditLogs` | Monthly | Archive logs >90 days old |
| `CalculateReferralRewards` | Daily | Process eligible referral bonuses |
| `BackupDatabase` | Daily 2 AM | Trigger database backup |

---

## 9. Environment Variable Configuration

See `/deployment/.env.example` for the complete template. Key configuration sections:

### Application
```env
APP_NAME=AfriPay
APP_ENV=production
APP_KEY=base64:...             # Generated with: php artisan key:generate
APP_DEBUG=false                # MUST be false in production
APP_URL=https://afripay.com
```

### Database
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1              # Use 127.0.0.1 not localhost (Unix socket vs TCP)
DB_PORT=3306
DB_DATABASE=afripay
DB_USERNAME=afripay
DB_PASSWORD=YourStrongPassword@2024!
```

### Redis
```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=YourRedisStrongPassword@2024!
REDIS_PORT=6379
```

### Queue, Cache, Session
```env
QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120
BROADCAST_DRIVER=redis
```

### Payment Providers (Production Keys)
```env
PAYSTACK_SECRET_KEY=<your_paystack_secret_key>
PAYSTACK_PUBLIC_KEY=<your_paystack_public_key>
PAYSTACK_SANDBOX=false
PAYSTACK_WEBHOOK_SECRET=<your_paystack_webhook_secret>

FLUTTERWAVE_SECRET_KEY=<your_flutterwave_secret_key>
FLUTTERWAVE_PUBLIC_KEY=<your_flutterwave_public_key>
FLUTTERWAVE_ENCRYPTION_KEY=<your_flutterwave_encryption_key>
FLUTTERWAVE_SANDBOX=false
```

### File Storage
```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=<your_aws_access_key_id>
AWS_SECRET_ACCESS_KEY=<your_aws_secret_access_key>
AWS_DEFAULT_REGION=af-south-1
AWS_BUCKET=afripay-production
AWS_URL=https://cdn.afripay.com
```

---

## 10. Zero-Downtime Deployment

### Deployer Script (`deploy.sh`)

```bash
#!/usr/bin/env bash
set -e

DEPLOY_PATH="/var/www/afripay"
RELEASES_PATH="$DEPLOY_PATH/releases"
SHARED_PATH="$DEPLOY_PATH/shared"
CURRENT_LINK="$DEPLOY_PATH/current"
BACKEND_PATH="backend"
FRONTEND_PATH="frontend"
KEEP_RELEASES=5
REPO="git@github.com:your-org/afripay.git"
BRANCH="${1:-main}"

echo "🚀 Starting AfriPay deployment (branch: $BRANCH)..."

# 1. Create release directory
RELEASE_DIR="$RELEASES_PATH/$(date +%Y%m%d%H%M%S)"
mkdir -p "$RELEASE_DIR"

# 2. Clone repository
git clone --depth 1 --branch "$BRANCH" "$REPO" "$RELEASE_DIR"

# 3. Link shared files (env, storage)
ln -sfn "$SHARED_PATH/backend/.env" "$RELEASE_DIR/$BACKEND_PATH/.env"
ln -sfn "$SHARED_PATH/backend/storage" "$RELEASE_DIR/$BACKEND_PATH/storage"

# 4. Backend: install dependencies
echo "📦 Installing backend dependencies..."
cd "$RELEASE_DIR/$BACKEND_PATH"
composer install --no-dev --optimize-autoloader --no-interaction

# 5. Frontend: build
echo "🎨 Building frontend..."
cd "$RELEASE_DIR/$FRONTEND_PATH"
npm ci --production=false
npm run build

# 6. Run migrations (online migration, backward-compatible)
echo "🗄️  Running database migrations..."
php "$RELEASE_DIR/$BACKEND_PATH/artisan" migrate --force

# 7. Optimize Laravel
echo "⚡ Optimizing Laravel..."
php "$RELEASE_DIR/$BACKEND_PATH/artisan" config:cache
php "$RELEASE_DIR/$BACKEND_PATH/artisan" route:cache
php "$RELEASE_DIR/$BACKEND_PATH/artisan" view:cache
php "$RELEASE_DIR/$BACKEND_PATH/artisan" event:cache

# 8. Set permissions
chown -R www-data:www-data "$RELEASE_DIR"
find "$RELEASE_DIR/$BACKEND_PATH" -type f -exec chmod 644 {} \;
find "$RELEASE_DIR/$BACKEND_PATH" -type d -exec chmod 755 {} \;

# 9. Atomic symlink swap (zero-downtime)
echo "🔗 Swapping symlink..."
ln -sfn "$RELEASE_DIR" "$CURRENT_LINK"

# 10. Reload PHP-FPM gracefully (no downtime)
sudo /bin/systemctl reload php8.2-fpm

# 11. Restart queue workers gracefully
php "$CURRENT_LINK/$BACKEND_PATH/artisan" queue:restart
sleep 5
sudo supervisorctl restart afripay-workers:*

# 12. Reload Nginx (no downtime)
sudo /bin/systemctl reload nginx

# 13. Clean old releases
echo "🧹 Cleaning old releases..."
ls -dt "$RELEASES_PATH"/* | tail -n +$((KEEP_RELEASES + 1)) | xargs rm -rf

echo "✅ Deployment complete: $RELEASE_DIR"
echo "🔗 Current: $(readlink $CURRENT_LINK)"
```

### Nginx Shared Config Structure
```
/var/www/afripay/
├── current -> releases/20240115110000/   # Symlink to active release
├── releases/
│   ├── 20240115110000/                   # Active release
│   ├── 20240114150000/                   # Previous release (rollback target)
│   └── 20240113090000/                   # Older release
└── shared/
    └── backend/
        ├── .env                          # Shared environment file
        └── storage/                      # Shared storage (uploads, logs)
```

### Rollback
```bash
# List available releases
ls -lt /var/www/afripay/releases/

# Rollback to previous release
PREVIOUS_RELEASE=$(ls -dt /var/www/afripay/releases/* | sed -n '2p')
ln -sfn "$PREVIOUS_RELEASE" /var/www/afripay/current
sudo systemctl reload php8.2-fpm
sudo supervisorctl restart afripay-workers:*
echo "Rolled back to: $PREVIOUS_RELEASE"
```

---

## 11. Backup Strategy

### Database Backup

```bash
# Install mysqldump (included with mysql-client)
sudo apt install -y mysql-client

# Create backup script: /opt/afripay-backup/backup-db.sh
#!/usr/bin/env bash
set -e

BACKUP_DIR="/backups/afripay/database"
DATE=$(date +%Y%m%d-%H%M%S)
FILENAME="afripay-db-$DATE.sql.gz"
S3_BUCKET="s3://afripay-backups/database/"
RETENTION_DAYS=30

mkdir -p "$BACKUP_DIR"

# Dump and compress
mysqldump \
    --user=afripay \
    --password="YourStrongPassword@2024!" \
    --host=127.0.0.1 \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    afripay | gzip > "$BACKUP_DIR/$FILENAME"

echo "Database backup created: $BACKUP_DIR/$FILENAME ($(du -h $BACKUP_DIR/$FILENAME | cut -f1))"

# Upload to S3
aws s3 cp "$BACKUP_DIR/$FILENAME" "$S3_BUCKET$FILENAME" \
    --storage-class STANDARD_IA

echo "Uploaded to S3: $S3_BUCKET$FILENAME"

# Remove local backups older than 7 days
find "$BACKUP_DIR" -name "*.sql.gz" -mtime +7 -delete

echo "Local cleanup complete"
```

```bash
# Schedule backup (2 AM daily)
sudo crontab -e
0 2 * * * /opt/afripay-backup/backup-db.sh >> /var/log/afripay/backup-db.log 2>&1
```

### Storage Backup (User Uploads)

```bash
# Sync S3 production bucket to backup bucket daily
# /opt/afripay-backup/backup-storage.sh
aws s3 sync s3://afripay-production s3://afripay-backups/storage/$(date +%Y%m%d)/ \
    --storage-class STANDARD_IA
```

### Backup Verification

```bash
# Monthly: test restore to staging DB
mysqladmin -u root drop afripay_restore
mysqladmin -u root create afripay_restore
zcat /backups/afripay/database/afripay-db-latest.sql.gz | mysql -u root afripay_restore
echo "Restored rows: $(mysql -u root afripay_restore -e 'SELECT COUNT(*) FROM users' -s)"
```

---

## 12. Monitoring Setup

### Laravel Telescope (Staging Only)
```bash
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate
# Access at: https://staging-api.afripay.com/telescope
```

### Sentry Error Tracking
```bash
composer require sentry/sentry-laravel
# .env
SENTRY_LARAVEL_DSN=https://your-sentry-dsn@sentry.io/project-id
SENTRY_TRACES_SAMPLE_RATE=0.1
```

### Uptime Monitoring

Use [Better Uptime](https://betteruptime.com) or [UptimeRobot](https://uptimerobot.com):

**Endpoints to monitor**:
- `https://afripay.com` → expects 200
- `https://api.afripay.com/api/v1/health` → expects `{"status":"ok"}`
- `https://api.afripay.com/api/v1/health/db` → expects `{"status":"ok","db":"connected"}`
- `https://api.afripay.com/api/v1/health/redis` → expects `{"status":"ok","redis":"connected"}`

**Health check endpoint** (`routes/api.php`):
```php
Route::get('/health', fn() => response()->json(['status' => 'ok', 'timestamp' => now()]));
Route::get('/health/db', function () {
    DB::connection()->getPdo();
    return response()->json(['status' => 'ok', 'db' => 'connected']);
});
Route::get('/health/redis', function () {
    Redis::ping();
    return response()->json(['status' => 'ok', 'redis' => 'connected']);
});
```

### Log Monitoring
```bash
# Install Filebeat + ELK Stack, or use Papertrail/Logtail
# Configure Laravel to log to daily files
# .env
LOG_CHANNEL=daily
LOG_LEVEL=error
LOG_DAILY_DAYS=14
```

### Alerting Rules
| Alert | Threshold | Channel |
|---|---|---|
| API error rate >1% | 5 minutes | Slack + PagerDuty |
| Response time >2s p99 | 10 minutes | Slack |
| Queue size >1000 | 5 minutes | Slack |
| Failed jobs >10 | 15 minutes | Slack + Email |
| Disk usage >80% | 1 hour | Email |
| SSL expiry <14 days | Daily | Email |

---

## 13. Security Hardening Checklist

### Ubuntu Server
- [ ] Non-root user for all services (`www-data`, `mysql`, `redis`)
- [ ] SSH key authentication only (disable password auth)
- [ ] UFW firewall configured: allow 22 (SSH), 80, 443; block everything else
- [ ] `fail2ban` installed and configured for SSH + Nginx
- [ ] Automatic security updates enabled (`unattended-upgrades`)
- [ ] No root MySQL login from remote
- [ ] Swap file configured (2× RAM)
- [ ] /tmp mounted as `noexec,nosuid`

```bash
# UFW
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable

# fail2ban
sudo apt install -y fail2ban
sudo systemctl enable fail2ban
```

### Laravel Application
- [ ] `APP_DEBUG=false` in production
- [ ] `APP_ENV=production`
- [ ] All validation on user inputs (request classes)
- [ ] CSRF protection enabled (Sanctum stateful)
- [ ] SQL injection: Eloquent ORM throughout (no raw queries with user input)
- [ ] Rate limiting on all auth and payment endpoints
- [ ] Idempotency keys on all financial mutations
- [ ] All file uploads validated (type, size, virus-scanned)
- [ ] Sensitive fields encrypted in database (`EncryptedCast`)
- [ ] Audit logging on all financial and admin actions
- [ ] `storage/` and `bootstrap/cache/` not web-accessible
- [ ] Secrets managed via environment variables (not committed to git)

### API Security
- [ ] HTTPS only (HSTS enabled)
- [ ] CORS configured to allow only trusted origins
- [ ] Sanctum token expiry configured (e.g., 24 hours for mobile)
- [ ] Token scopes implemented (read-only tokens available)
- [ ] Webhook signatures verified before processing
- [ ] Admin endpoints protected by IP allowlist (optional, via Nginx)

### Payment Security
- [ ] Paystack/Flutterwave webhook IP whitelisting
- [ ] Webhook signature verification for all payment events
- [ ] Duplicate transaction detection (idempotency keys + reference checks)
- [ ] Transaction limits enforced per KYC level
- [ ] Suspicious activity alerts for large or unusual transactions

### Database
- [ ] MySQL `bind-address=127.0.0.1` (no external access)
- [ ] Dedicated DB user with minimal privileges (`GRANT ALL ON afripay.* ONLY`)
- [ ] `local_infile=OFF`
- [ ] Regular security patch updates
- [ ] Encrypted backups (GPG-encrypted before S3 upload)
