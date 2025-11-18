#!/bin/bash

# Docker setup script for Laravel-Vue application (Linux/Mac)
echo "========================================="
echo "Laravel Docker Setup"
echo "========================================="

# Check if .env file exists
if [ ! -f .env ]; then
    echo "Creating .env file from .env.example..."
    cp .env.example .env
else
    echo ".env file already exists, skipping..."
fi

# Build and start Docker containers
echo "Building and starting Docker containers..."
docker-compose up -d --build

# Wait for database to be ready
echo "Waiting for database to be ready..."
sleep 15

# Install PHP dependencies
echo "Installing PHP dependencies..."
docker-compose exec -T app composer install

# Generate application key
echo "Generating application key..."
docker-compose exec -T app php artisan key:generate

# Run migrations
echo "Running database migrations..."
docker-compose exec -T app php artisan migrate --force

# Seed database
echo "Seeding database..."
docker-compose exec -T app php artisan db:seed --force

# Install npm dependencies and build assets
echo "Installing npm dependencies and building assets..."
docker-compose exec -T app npm install
docker-compose exec -T app npm run build

echo "========================================="
echo "Setup complete!"
echo "========================================="
echo "Application is available at: http://localhost"
echo "Adminer (DB admin): http://localhost:8080"
echo "Default credentials:"
echo "  Email: test@example.com"
echo "  Password: password"
echo "========================================="
echo ""
echo "Useful commands:"
echo "  Start containers:  docker-compose up -d"
echo "  Stop containers:   docker-compose down"
echo "  View logs:         docker-compose logs -f app"
echo "  Run artisan:       docker-compose exec app php artisan [command]"
echo "  Run npm:           docker-compose exec app npm [command]"
echo "  Access shell:      docker-compose exec app bash"
echo "========================================="
