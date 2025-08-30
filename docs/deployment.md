# SAS Code Review System - Deployment Guide

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [Production Deployment](#production-deployment)
3. [Development Setup](#development-setup)
4. [Environment Configuration](#environment-configuration)
5. [SSL Configuration](#ssl-configuration)
6. [Monitoring and Maintenance](#monitoring-and-maintenance)

## Prerequisites

### System Requirements
- Docker 20.10+
- Docker Compose 1.29+
- 4GB+ RAM recommended
- 10GB+ disk space

### Git Providers Configuration
Before deployment, you'll need to create OAuth applications with your Git providers:

#### GitHub
1. Go to GitHub Settings > Developer settings > OAuth Apps
2. Create a new OAuth App with:
   - Homepage URL: `https://your-domain.com`
   - Authorization callback URL: `https://your-domain.com/oauth/github/callback`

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
Run the deployment script:

```bash
./deploy.sh
```

Or manually deploy:

```bash
# Build and start services
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate --force

# Seed default rules
docker-compose exec app php artisan db:seed --force

# Optimize application
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
```

### 3. SSL Configuration
For automatic SSL with Let's Encrypt, ensure your domain points to the server and run:

```bash
docker-compose --profile production up -d
```

## Development Setup

### Quick Start
```bash
./dev-setup.sh
```

### Manual Setup
1. Start development services:
   ```bash
   docker-compose -f docker-compose.dev.yml up -d
   ```

2. Install dependencies:
   ```bash
   docker-compose -f docker-compose.dev.yml exec app composer install
   docker-compose -f docker-compose.dev.yml exec node npm install
   ```

3. Run migrations:
   ```bash
   docker-compose -f docker-compose.dev.yml exec app php artisan migrate
   ```

4. Access the application at `http://localhost:8080`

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

### Automatic SSL with Let's Encrypt
1. Set `LETSENCRYPT_EMAIL` and `APP_DOMAIN` in your `.env`
2. Run with production profile:
   ```bash
   docker-compose --profile production up -d
   ```

### Manual SSL
1. Place your SSL certificate and key in `docker/nginx/ssl/`
2. Update `docker/nginx/default.conf` to use SSL
3. Set `APP_URL` to `https://your-domain.com`

## Monitoring and Maintenance

### View Logs
```bash
# Application logs
docker-compose logs -f app

# Database logs
docker-compose logs -f postgres

# Redis logs
docker-compose logs -f redis

# Queue worker logs
docker-compose exec app tail -f storage/logs/worker.log
```

### Maintenance Commands
```bash
# Run database migrations
docker-compose exec app php artisan migrate

# Clear cache
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear

# Restart queue workers
docker-compose restart app

# Backup database
docker-compose exec postgres pg_dump -U postgres sas_code_review > backup.sql
```

### Scaling
To scale queue workers:
```bash
docker-compose up -d --scale app=3
```

### Updates
To update the application:
```bash
git pull origin main
docker-compose build --no-cache
docker-compose up -d
docker-compose exec app php artisan migrate --force
```