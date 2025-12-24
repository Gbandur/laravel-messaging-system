#!/bin/bash

echo "Creating project files..."

# Create .env from example
cp .env.example .env

echo "✓ Environment file created"
echo "Please update your .env file with webhook credentials"
echo ""
echo "Next steps:"
echo "1. Update .env with your webhook URL and auth key"
echo "2. Run: docker-compose up -d"
echo "3. Run: docker-compose exec app composer install"
echo "4. Run: docker-compose exec app php artisan key:generate"
echo "5. Run: docker-compose exec app php artisan migrate"
