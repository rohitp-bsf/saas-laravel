#!/bin/bash

# IntelliReview - Development Setup Script

set -e

echo "🛠️  Setting up IntelliReview for development..."

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "❌ Docker is not running. Please start Docker and try again."
    exit 1
fi

# Copy environment file if it doesn't exist
if [ ! -f .env ]; then
    echo "📄 Creating .env file from .env.example..."
    cp .env.example .env
    
    # Generate application key
    echo "🔑 Generating application key..."
    if command -v php > /dev/null 2>&1; then
        php artisan key:generate
    else
        echo "⚠️  PHP not found locally. Application key will be generated in container."
    fi
fi

# Create necessary directories
mkdir -p storage/logs
mkdir -p storage/app/public
mkdir -p bootstrap/cache

# Build and start development services
echo "🏗️  Building Docker images for development..."
docker-compose -f docker-compose.dev.yml build

echo "🚀 Starting development services..."
docker-compose -f docker-compose.dev.yml up -d

# Wait for database to be ready
echo "⏳ Waiting for database to be ready..."
sleep 30

# Install composer dependencies
echo "📦 Installing PHP dependencies..."
docker-compose -f docker-compose.dev.yml exec -T app composer install

# Generate application key if not done locally
docker-compose -f docker-compose.dev.yml exec -T app php artisan key:generate --force

# Run database migrations
echo "🗄️  Running database migrations..."
docker-compose -f docker-compose.dev.yml exec -T app php artisan migrate

# Seed the database with test data
echo "🌱 Seeding database with test data..."
docker-compose -f docker-compose.dev.yml exec -T app php artisan db:seed

# Create storage link
docker-compose -f docker-compose.dev.yml exec -T app php artisan storage:link

# Install Node.js dependencies and build assets
echo "📦 Installing Node.js dependencies..."
docker-compose -f docker-compose.dev.yml exec -T node npm install

echo "✅ Development setup completed successfully!"
echo ""
echo "🌐 Application: http://localhost:8080"
echo "📧 MailHog: http://localhost:8025"
echo "🗄️  Database: PostgreSQL on localhost:5433"
echo "🔄 Redis: Available on localhost:6380"
echo "⚡ Vite Dev Server: http://localhost:5173"
echo ""
echo "📋 Development commands:"
echo "  Start services: docker-compose -f docker-compose.dev.yml up -d"
echo "  Stop services: docker-compose -f docker-compose.dev.yml down"
echo "  View logs: docker-compose -f docker-compose.dev.yml logs -f"
echo "  Run tests: docker-compose -f docker-compose.dev.yml exec app php artisan test"
echo "  Access shell: docker-compose -f docker-compose.dev.yml exec app bash"
echo ""
echo "🎯 Ready for development!"