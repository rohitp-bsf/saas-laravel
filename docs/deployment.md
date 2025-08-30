# SAS Code Review System - Deployment Guide

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [Production Deployment](#production-deployment)
3. [Development Setup](#development-setup)
4. [Environment Configuration](#environment-configuration)
5. [SSL Configuration](#ssl-configuration)
6. [Monitoring and Maintenance](#monitoring-and-maintenance)

## Prerequisites

### System Requirements (non-Docker)
- PHP 8.3 with extensions: OpenSSL, PDO, Mbstring, Tokenizer, XML, Ctype, JSON, BCMath, Fileinfo, Redis extension
- Composer
- Node.js 18+ and npm
- PostgreSQL 16
- Redis 7

### Git Providers Configuration
Before deployment, you'll need to create OAuth applications with your Git providers:

#### GitHub
1. Go to GitHub Settings > Developer settings > OAuth Apps
2. Create a new OAuth App with:
   - Homepage URL: `https://your-domain.com`
   - Authorization callback URL: `https://your-domain.com/oauth/github/callback`
3. Scopes: `repo`, `read:org`, `user:email`
   - `read:org` is required to list private organization repositories and enumerate org memberships.
   - Ensure your organization has approved your OAuth app under “Third-party application access policy”.

#### GitLab
1. Go to GitLab User Settings > Applications
2. Create a new application with:
   - Redirect URI: `https://your-domain.com/oauth/gitlab/callback`
   - Scopes: `api`, `read_user`, `read_repository`

#### Bitbucket
1. Go to Bitbucket Settings > OAuth consumers
2. Create a new consumer with:
   - Callback URL: `https://your-domain.com/oauth/bitbucket/callback`
   - Permissions: Account (Email, Read), Repositories (Read)

## Production Deployment

### 1. Environment Setup
Create a `.env` file based on `.env.production`:

```bash
cp .env.production .env
```

Edit the `.env` file and set your configuration values:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY= # Generate with php artisan key:generate
APP_URL=https://your-domain.com

# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=sas_code_review
DB_USERNAME=postgres
DB_PASSWORD= # Set a secure password

# Redis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD= # Set a secure password

# OAuth Credentials
GITHUB_CLIENT_ID=your_github_client_id
GITHUB_CLIENT_SECRET=your_github_client_secret
GITLAB_CLIENT_ID=your_gitlab_client_id
GITLAB_CLIENT_SECRET=your_gitlab_client_secret
BITBUCKET_CLIENT_ID=your_bitbucket_client_id
BITBUCKET_CLIENT_SECRET=your_bitbucket_client_secret

# Email (optional)
MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-domain.com
MAIL_FROM_NAME="SAS Code Review"

# SSL Configuration (for Let's Encrypt)
LETSENCRYPT_EMAIL=your-email@domain.com
APP_DOMAIN=your-domain.com
```

### 2. Deploy the Application

```bash
# Install dependencies
composer install --no-dev --optimize-autoloader

# Generate app key
php artisan key:generate --force

# Run migrations and seed
php artisan migrate --force
php artisan db:seed --force

# Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Build frontend assets
npm ci
npm run build
```

### 3. SSL Configuration
Use your web server's Let's Encrypt integration (e.g., Certbot) and set `APP_URL` to `https://...`.

## Development Setup

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
npm run dev
php artisan serve
```

## Environment Configuration

### Key Environment Variables

| Variable | Description | Required |
|----------|-------------|----------|
| `APP_ENV` | Environment (local, production) | Yes |
| `APP_KEY` | Application encryption key | Yes |
| `APP_URL` | Application URL | Yes |
| `DB_PASSWORD` | PostgreSQL password | Yes |
| `REDIS_PASSWORD` | Redis password | Yes |
| `GITHUB_CLIENT_ID` | GitHub OAuth client ID | Yes |
| `GITHUB_CLIENT_SECRET` | GitHub OAuth client secret | Yes |

## SSL Configuration

Configure SSL in your web server (Nginx/Apache) and set `APP_URL` accordingly.

## Monitoring and Maintenance

### View Logs
Check your web server logs and Laravel logs at `storage/logs/`.

### Maintenance Commands
```bash
php artisan migrate
php artisan cache:clear
php artisan config:clear
```

### Scaling
Scale via your process manager (e.g., Supervisor) and load balancer.

### Updates
```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
```
