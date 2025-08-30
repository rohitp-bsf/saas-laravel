#!/bin/bash

# IntelliReview - Production Deployment Script

set -e

echo "🚀 Starting IntelliReview deployment..."

# Check if required environment variables are set
if [ -z "$APP_KEY" ]; then
    echo "❌ APP_KEY environment variable is required"
    exit 1
fi

if [ -z "$DB_PASSWORD" ]; then
    echo "❌ DB_PASSWORD environment variable is required"
    exit 1
fi

# Create necessary directories
mkdir -p storage/logs
mkdir -p storage/app/public
mkdir -p bootstrap/cache

# Copy environment file if it doesn't exist
if [ ! -f .env ]; then
    echo "📄 Creating .env file from .env.production..."
    cp .env.production .env
fi

# Build and start services
echo "🏗️  Building Docker images..."
docker-compose build --no-cache

echo "🚀 Starting services..."
docker-compose up -d

# Wait for database to be ready
echo "⏳ Waiting for database to be ready..."
sleep 30

# Run database migrations
echo "🗄️  Running database migrations..."
docker-compose exec -T app php artisan migrate --force

# Seed the database with default rules
echo "🌱 Seeding database with default rules..."
docker-compose exec -T app php artisan db:seed --force

# Clear and cache configs
echo "🧹 Optimizing application..."
docker-compose exec -T app php artisan config:cache
docker-compose exec -T app php artisan route:cache
docker-compose exec -T app php artisan view:cache

# Create storage link
docker-compose exec -T app php artisan storage:link

echo "✅ Deployment completed successfully!"
echo ""
echo "🌐 Application is running at: ${APP_URL:-http://localhost:8080}"
echo "📊 Database: PostgreSQL on port 5432"
echo "🔄 Redis: Available on port 6379"
echo ""
echo "📋 Next steps:"
echo "1. Configure OAuth applications in your Git providers"
echo "2. Update OAuth credentials in your .env file"
echo "3. Test the application by accessing ${APP_URL:-http://localhost:8080}"
echo ""
echo "📖 For more information, check the documentation in docs/deployment.md"