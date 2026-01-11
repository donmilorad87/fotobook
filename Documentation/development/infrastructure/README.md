# Fotobook Infrastructure Documentation

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Docker Services](#docker-services)
3. [Network Configuration](#network-configuration)
4. [Volume Management](#volume-management)
5. [Nginx Configuration](#nginx-configuration)
6. [PHP Configuration](#php-configuration)
7. [RabbitMQ Configuration](#rabbitmq-configuration)
8. [SSL/TLS Setup](#ssltls-setup)
9. [Environment Configuration](#environment-configuration)
10. [Development vs Production](#development-vs-production)
11. [Commands Reference](#commands-reference)

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                            FOTOBOOK INFRASTRUCTURE                          │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│    ┌──────────────────────────────────────────────────────────────────┐    │
│    │                         NGINX (Port 80, 443)                      │    │
│    │                    Reverse Proxy + SSL Termination                │    │
│    └───────────────────────────────┬──────────────────────────────────┘    │
│                                    │                                        │
│         ┌──────────────────────────┼──────────────────────────┐            │
│         │                          │                          │            │
│         ▼                          ▼                          ▼            │
│    ┌─────────┐              ┌─────────────┐            ┌───────────┐       │
│    │   APP   │              │  RABBITMQ   │            │   NODE    │       │
│    │ PHP-FPM │              │  Management │            │   VITE    │       │
│    │  :9000  │              │   :15672    │            │  :5173    │       │
│    └────┬────┘              └──────┬──────┘            └───────────┘       │
│         │                          │                     (dev only)        │
│         │                          │                                        │
│    ┌────┴────────────────────┬─────┴───────────────────────────┐           │
│    │                         │                                  │           │
│    ▼                         ▼                                  ▼           │
│  ┌──────────┐          ┌──────────┐                      ┌──────────┐      │
│  │ POSTGRES │          │ RABBITMQ │                      │  REDIS   │      │
│  │  :5432   │          │  :5672   │                      │  :6379   │      │
│  │          │          │  (AMQP)  │                      │          │      │
│  └──────────┘          └────┬─────┘                      └──────────┘      │
│                             │                                               │
│              ┌──────────────┼──────────────┐                               │
│              │              │              │                               │
│              ▼              ▼              ▼                               │
│        ┌─────────┐   ┌───────────┐   ┌────────────────┐                   │
│        │  QUEUE  │   │ RABBITMQ  │   │   RABBITMQ     │                   │
│        │ WORKER  │   │  WORKER   │   │ UPLOAD WORKER  │                   │
│        │(Laravel)│   │ (Fetch)   │   │   (Upload)     │                   │
│        └─────────┘   └───────────┘   └────────────────┘                   │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

                    ┌─────────────────────────────────────┐
                    │           EXTERNAL SERVICES         │
                    ├─────────────────────────────────────┤
                    │                                     │
                    │    ┌─────────────────────────┐     │
                    │    │     GOOGLE DRIVE API    │     │
                    │    │    (Photo Storage)      │     │
                    │    └─────────────────────────┘     │
                    │                                     │
                    │    ┌─────────────────────────┐     │
                    │    │     GOOGLE OAUTH 2.0    │     │
                    │    │    (Authentication)     │     │
                    │    └─────────────────────────┘     │
                    │                                     │
                    └─────────────────────────────────────┘
```

---

## Docker Services

### Service Overview

| Service | Image | Container | Ports | Purpose |
|---------|-------|-----------|-------|---------|
| `postgres` | postgres:16-alpine | fotobook_postgres | 5432 | Database |
| `redis` | redis:7-alpine | fotobook_redis | 6379 | Cache/Sessions |
| `rabbitmq` | rabbitmq:3.13-management-alpine | fotobook_rabbitmq | 5672, 15672 | Message Queue |
| `app` | Custom PHP 8.4-FPM | fotobook_app | 9000 | Laravel App |
| `queue` | Custom PHP 8.4-FPM | fotobook_queue | - | Queue Worker |
| `rabbitmq-worker` | Custom PHP 8.4-FPM | fotobook_rabbitmq_worker | - | Image Fetch |
| `rabbitmq-upload-worker` | Custom PHP 8.4-FPM | fotobook_rabbitmq_upload_worker | - | Image Upload |
| `nginx` | nginx:alpine | fotobook_nginx | 80, 443 | Web Server |
| `node` | node:20-alpine | fotobook_node | 5173 | Vite (dev) |

### Service Details

#### PostgreSQL
```yaml
postgres:
  image: postgres:16-alpine
  container_name: fotobook_postgres
  environment:
    POSTGRES_DB: ${DB_DATABASE:-fotobook}
    POSTGRES_USER: ${DB_USERNAME:-fotobook}
    POSTGRES_PASSWORD: ${DB_PASSWORD:-secret}
  volumes:
    - postgres_data:/var/lib/postgresql/data
  ports:
    - "127.0.0.1:5432:5432"
  healthcheck:
    test: ["CMD-SHELL", "pg_isready -U ${DB_USERNAME:-fotobook}"]
    interval: 10s
    timeout: 5s
    retries: 5
```

#### Redis
```yaml
redis:
  image: redis:7-alpine
  container_name: fotobook_redis
  command: redis-server --appendonly yes
  volumes:
    - redis_data:/data
  ports:
    - "127.0.0.1:6379:6379"
  healthcheck:
    test: ["CMD", "redis-cli", "ping"]
    interval: 10s
    timeout: 5s
    retries: 5
```

#### RabbitMQ
```yaml
rabbitmq:
  image: rabbitmq:3.13-management-alpine
  container_name: fotobook_rabbitmq
  environment:
    RABBITMQ_DEFAULT_USER: ${RABBITMQ_USER:-fotobook}
    RABBITMQ_DEFAULT_PASS: ${RABBITMQ_PASSWORD:-secret}
    RABBITMQ_DEFAULT_VHOST: ${RABBITMQ_VHOST:-fotobook}
  volumes:
    - rabbitmq_data:/var/lib/rabbitmq
    - ./docker/rabbitmq/rabbitmq.conf:/etc/rabbitmq/conf.d/99-custom.conf:ro
  ports:
    - "127.0.0.1:5672:5672"
    - "127.0.0.1:15672:15672"
  healthcheck:
    test: ["CMD", "rabbitmq-diagnostics", "-q", "ping"]
    interval: 30s
    timeout: 10s
    retries: 5
```

#### PHP Application
```yaml
app:
  build:
    context: ./web
    target: app
  container_name: fotobook_app
  volumes:
    - ./web:/var/www/html
    - ./web/storage/app/public:/var/www/html/storage/app/public
  depends_on:
    postgres:
      condition: service_healthy
    redis:
      condition: service_healthy
    rabbitmq:
      condition: service_healthy
  environment:
    - APP_ENV=${APP_ENV:-production}
    - APP_DEBUG=${APP_DEBUG:-false}
```

---

## Network Configuration

### Bridge Network

All services communicate through a Docker bridge network:

```yaml
networks:
  fotobook_network:
    driver: bridge
```

### Internal Communication

| From | To | Method | Port |
|------|-----|--------|------|
| nginx | app | FastCGI | 9000 |
| app | postgres | TCP | 5432 |
| app | redis | TCP | 6379 |
| app | rabbitmq | AMQP | 5672 |
| workers | postgres | TCP | 5432 |
| workers | rabbitmq | AMQP | 5672 |

### Host Port Bindings

| Service | Host Binding | Container Port | Access |
|---------|--------------|----------------|--------|
| nginx | 0.0.0.0:80 | 80 | Public HTTP |
| nginx | 0.0.0.0:443 | 443 | Public HTTPS |
| postgres | 127.0.0.1:5432 | 5432 | Localhost only |
| redis | 127.0.0.1:6379 | 6379 | Localhost only |
| rabbitmq | 127.0.0.1:5672 | 5672 | Localhost only |
| rabbitmq | 127.0.0.1:15672 | 15672 | Localhost only |
| node | 127.0.0.1:5173 | 5173 | Localhost only |

---

## Volume Management

### Named Volumes

```yaml
volumes:
  postgres_data:    # PostgreSQL data persistence
  redis_data:       # Redis AOF persistence
  rabbitmq_data:    # RabbitMQ message persistence
```

### Bind Mounts

| Host Path | Container Path | Purpose |
|-----------|----------------|---------|
| `./web` | `/var/www/html` | Application code |
| `./web/storage/app/public` | `/var/www/html/storage/app/public` | Public storage |
| `./docker/nginx/nginx.conf` | `/etc/nginx/nginx.conf` | Nginx main config |
| `./docker/nginx/conf.d` | `/etc/nginx/conf.d` | Nginx site config |
| `./docker/nginx/ssl` | `/etc/nginx/ssl` | SSL certificates |

### Volume Backup

```bash
# Backup PostgreSQL
docker exec fotobook_postgres pg_dump -U fotobook fotobook > backup.sql

# Backup Redis
docker exec fotobook_redis redis-cli BGSAVE

# Backup all volumes
docker run --rm -v fotobook_postgres_data:/data -v $(pwd):/backup alpine \
  tar czf /backup/postgres_backup.tar.gz /data
```

---

## Nginx Configuration

### Main Configuration (`docker/nginx/nginx.conf`)

```nginx
worker_processes auto;
error_log /var/log/nginx/error.log warn;
pid /var/run/nginx.pid;

events {
    worker_connections 1024;
}

http {
    include /etc/nginx/mime.types;
    default_type application/octet-stream;

    # Logging
    access_log /var/log/nginx/access.log;

    # Performance
    sendfile on;
    tcp_nopush on;
    tcp_nodelay on;
    keepalive_timeout 65;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_types text/plain text/css text/xml application/json
               application/javascript application/xml;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Hide version
    server_tokens off;

    # Upload size
    client_max_body_size 100M;

    include /etc/nginx/conf.d/*.conf;
}
```

### Site Configuration (`docker/nginx/conf.d/default.conf`)

```nginx
# HTTP to HTTPS redirect
server {
    listen 80;
    server_name localhost local.fotobook.com;
    return 301 https://$server_name$request_uri;
}

# HTTPS Server
server {
    listen 443 ssl http2;
    server_name localhost local.fotobook.com;

    # SSL Configuration
    ssl_certificate /etc/nginx/ssl/server.crt;
    ssl_certificate_key /etc/nginx/ssl/server.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    root /var/www/html/public;
    index index.php;

    # Static Assets (30 days cache)
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2|ttf|svg|webp)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    # Vite Build Assets (1 year cache)
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Health Check
    location /health {
        access_log off;
        return 200 "OK";
        add_header Content-Type text/plain;
    }

    # RabbitMQ Proxy
    location /rabbitmq/ {
        proxy_pass http://rabbitmq:15672/rabbitmq/;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }

    # PHP-FPM
    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;

        # Buffers
        fastcgi_buffer_size 256k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;

        # Timeouts
        fastcgi_read_timeout 300;
    }

    # Laravel routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}
```

---

## PHP Configuration

### Production (`docker/php/php.ini`)

```ini
[PHP]
memory_limit = 256M
max_execution_time = 120
max_input_time = 60
upload_max_filesize = 50M
post_max_size = 55M
max_file_uploads = 50
max_input_vars = 3000

display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
log_errors = On
error_log = /var/log/php/error.log

expose_php = Off

[Session]
session.gc_maxlifetime = 7200
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = Strict

[opcache]
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
opcache.revalidate_freq = 0

[Date]
date.timezone = UTC
```

### PHP-FPM (`docker/php/php-fpm.conf`)

```ini
[www]
user = www-data
group = www-data

listen = 9000
listen.owner = www-data
listen.group = www-data

pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500

request_terminate_timeout = 120
slowlog = /var/log/php/slow.log
request_slowlog_timeout = 5s

catch_workers_output = yes
decorate_workers_output = no
```

---

## RabbitMQ Configuration

### Configuration (`docker/rabbitmq/rabbitmq.conf`)

```ini
management.path_prefix = /rabbitmq
management.tcp.port = 15672
management.cors.allow_origins.1 = *
management.cors.max_age = 3600
```

### Queues

| Queue | Worker | Purpose |
|-------|--------|---------|
| `image_fetch_queue` | rabbitmq-worker | Fetch images from Google Drive |
| `image_upload_queue` | rabbitmq-upload-worker | Upload images to Google Drive |

### Laravel RabbitMQ Config (`config/rabbitmq.php`)

```php
return [
    'host' => env('RABBITMQ_HOST', 'localhost'),
    'port' => env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'fotobook'),
    'password' => env('RABBITMQ_PASSWORD', 'secret'),
    'vhost' => env('RABBITMQ_VHOST', 'fotobook'),

    'queues' => [
        'image_fetch' => 'image_fetch_queue',
        'image_upload' => 'image_upload_queue',
    ],

    'rpc' => [
        'timeout' => 30,
        'retry_attempts' => 3,
    ],
];
```

---

## SSL/TLS Setup

### Development (Self-Signed)

Generate self-signed certificate:

```bash
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/nginx/ssl/server.key \
  -out docker/nginx/ssl/server.crt \
  -subj "/C=US/ST=State/L=City/O=Organization/CN=localhost"
```

### Production (Let's Encrypt)

```bash
# Install certbot
apt-get install certbot python3-certbot-nginx

# Generate certificate
certbot certonly --webroot -w /var/www/html/public -d yourdomain.com

# Update nginx config
ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;

# Auto-renewal (crontab)
0 0 * * * certbot renew --quiet
```

---

## Environment Configuration

### Root `.env`

```env
# Application
APP_ENV=production
APP_DEBUG=false

# Database
DB_DATABASE=fotobook
DB_USERNAME=fotobook
DB_PASSWORD=secure_password_here

# RabbitMQ
RABBITMQ_USER=fotobook
RABBITMQ_PASSWORD=secure_password_here
RABBITMQ_VHOST=fotobook

# Redis
REDIS_PASSWORD=

# Ports
WEB_PORT=80
WEB_SSL_PORT=443
```

### Web Application `.env`

```env
APP_NAME=Fotobook
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=fotobook
DB_USERNAME=fotobook
DB_PASSWORD=secure_password_here

REDIS_HOST=redis
REDIS_PORT=6379

RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=fotobook
RABBITMQ_PASSWORD=secure_password_here
RABBITMQ_VHOST=fotobook

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

GOOGLE_CLIENT_ID=your_client_id
GOOGLE_CLIENT_SECRET=your_client_secret
GOOGLE_REDIRECT_URI=https://yourdomain.com/google/callback
```

---

## Development vs Production

### Development Mode

```bash
# Start with Vite dev server
docker compose --profile dev up -d

# Features enabled:
# - Vite HMR on port 5173
# - Xdebug enabled (port 9003)
# - Display errors on
# - OPcache validates timestamps
```

### Production Mode

```bash
# Start production
docker compose up -d

# Features:
# - No dev server
# - No Xdebug
# - Errors logged only
# - OPcache optimized
```

### Build Targets

```dockerfile
# Dockerfile targets
FROM php:8.4-fpm-alpine AS app      # Production
FROM app AS dev                      # Development (adds Xdebug)
```

---

## Commands Reference

### Docker Compose

```bash
# Start all services
docker compose up -d

# Start with dev profile
docker compose --profile dev up -d

# Stop all services
docker compose down

# View logs
docker compose logs -f [service]

# Rebuild containers
docker compose build --no-cache

# Execute command in container
docker compose exec app [command]
```

### Laravel Artisan

```bash
# Run migrations
docker compose exec app php artisan migrate

# Clear caches
docker compose exec app php artisan cache:clear
docker compose exec app php artisan config:clear
docker compose exec app php artisan route:clear
docker compose exec app php artisan view:clear

# Generate key
docker compose exec app php artisan key:generate

# Queue worker (manual)
docker compose exec app php artisan queue:work

# RabbitMQ workers
docker compose exec app php artisan rabbitmq:image-worker
docker compose exec app php artisan rabbitmq:upload-worker
```

### Database

```bash
# PostgreSQL CLI
docker compose exec postgres psql -U fotobook -d fotobook

# Backup database
docker compose exec postgres pg_dump -U fotobook fotobook > backup.sql

# Restore database
docker compose exec -T postgres psql -U fotobook fotobook < backup.sql
```

### Redis

```bash
# Redis CLI
docker compose exec redis redis-cli

# Monitor commands
docker compose exec redis redis-cli MONITOR

# Flush cache
docker compose exec redis redis-cli FLUSHALL
```

### RabbitMQ

```bash
# List queues
docker compose exec rabbitmq rabbitmqctl list_queues

# Purge queue
docker compose exec rabbitmq rabbitmqctl purge_queue image_fetch_queue

# Management UI
open http://localhost:15672
# Login: fotobook / secret
```

---

## Health Checks

### Service Dependencies

```
┌─────────────────────────────────────────┐
│           STARTUP ORDER                 │
├─────────────────────────────────────────┤
│                                         │
│  1. postgres (healthcheck: pg_isready)  │
│         ↓                               │
│  2. redis (healthcheck: redis-cli ping) │
│         ↓                               │
│  3. rabbitmq (healthcheck: diagnostics) │
│         ↓                               │
│  4. app (depends on 1,2,3)             │
│         ↓                               │
│  5. nginx (depends on 4)               │
│                                         │
│  Workers start after their deps        │
│                                         │
└─────────────────────────────────────────┘
```

### Monitoring Endpoints

| Endpoint | Purpose | Expected |
|----------|---------|----------|
| `GET /health` | Nginx + PHP | 200 OK |
| `GET /rabbitmq/` | RabbitMQ UI | 200 + HTML |
| `redis-cli PING` | Redis | PONG |
| `pg_isready` | PostgreSQL | Ready |

---

## Troubleshooting

### Container Won't Start

```bash
# Check logs
docker compose logs [service]

# Check health
docker compose ps

# Inspect container
docker inspect fotobook_[service]
```

### Permission Issues

```bash
# Fix storage permissions
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
docker compose exec app chmod -R 775 storage bootstrap/cache
```

### Database Connection Failed

```bash
# Verify PostgreSQL is running
docker compose exec postgres pg_isready

# Check connection from app
docker compose exec app php artisan tinker
>>> DB::connection()->getPdo()
```

### RabbitMQ Queue Issues

```bash
# Check queues
docker compose exec rabbitmq rabbitmqctl list_queues

# Check consumers
docker compose exec rabbitmq rabbitmqctl list_consumers

# Restart workers
docker compose restart rabbitmq-worker rabbitmq-upload-worker
```

---

*Last updated: December 2024*
