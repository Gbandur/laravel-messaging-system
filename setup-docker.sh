#!/bin/bash

set -e

echo "🚀 Setting up Insider Messaging System..."

# Check prerequisites
[ ! -f "artisan" ] && echo "❌ Run from Laravel root" && exit 1
command -v docker >/dev/null || { echo "❌ Docker not found"; exit 1; }

# Create directories
mkdir -p docker/nginx/conf.d docker/php

# Create Dockerfile
cat > Dockerfile <<'EOF'
FROM php:8.2-fpm
WORKDIR /var/www
RUN apt-get update && apt-get install -y git curl libpng-dev libonig-dev libxml2-dev zip unzip libzip-dev && \
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip && \
    pecl install redis && docker-php-ext-enable redis && \
    apt-get clean && rm -rf /var/lib/apt/lists/*
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY . /var/www
RUN chown -R www-data:www-data /var/www
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
EOF

# Create docker-compose.yml
cat > docker-compose.yml <<'EOF'
services:
  app:
    build: .
    container_name: insider-messaging-app
    working_dir: /var/www
    volumes:
      - ./:/var/www
    networks:
      - insider-network
    depends_on:
      mysql:
        condition: service_healthy

  nginx:
    image: nginx:alpine
    container_name: insider-messaging-nginx
    ports:
      - "8080:80"
    volumes:
      - ./:/var/www
      - ./docker/nginx/conf.d:/etc/nginx/conf.d
    networks:
      - insider-network

  mysql:
    image: mariadb:11.2
    container_name: insider-messaging-mysql
    environment:
      MYSQL_DATABASE: insider_messaging
      MYSQL_ROOT_PASSWORD: secret
    volumes:
      - mysql-data:/var/lib/mysql
    networks:
      - insider-network
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect"]
      interval: 5s
      retries: 20

  redis:
    image: redis:alpine
    container_name: insider-messaging-redis
    networks:
      - insider-network

  queue-worker:
    build: .
    container_name: insider-messaging-queue
    working_dir: /var/www
    command: php artisan queue:work redis --sleep=2.5 --tries=3
    volumes:
      - ./:/var/www
    networks:
      - insider-network
    depends_on:
      mysql:
        condition: service_healthy

networks:
  insider-network:

volumes:
  mysql-data:
EOF

# Create nginx config
cat > docker/nginx/conf.d/app.conf <<'EOF'
server {
    listen 80;
    root /var/www/public;
    index index.php;

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
}
EOF

# Update .env
cp .env.example .env 2>/dev/null || true
cat >> .env <<'EOF'

# Insider Messaging Config
DB_HOST=mysql
DB_DATABASE=insider_messaging
DB_PASSWORD=secret
REDIS_HOST=redis
QUEUE_CONNECTION=redis
WEBHOOK_URL=https://webhook.site/c3f13233-1ed4-429e-9649-8133b3b9c9cd
WEBHOOK_AUTH_KEY=INS.me1x9uMcyYGlhKKQVPoc.bO3j9aZwRTOcA2Ywo
MESSAGE_RATE_LIMIT=2
MESSAGE_RATE_INTERVAL=5
MESSAGE_MAX_LENGTH=160
MESSAGE_CACHE_TTL=86400
EOF

# Build and start
echo "📦 Building containers..."
docker compose down -v 2>/dev/null
docker compose build
docker compose up -d

# Wait for MySQL
echo "⏳ Waiting for MySQL..."
sleep 20

# Install and setup
echo "📚 Installing dependencies..."
rm -f composer.lock
docker compose exec -T app composer install
docker compose exec -T app php artisan key:generate
docker compose exec -T app chmod -R 777 storage bootstrap/cache
docker compose exec -T app php artisan migrate --force

echo ""
echo "✅ Done! Access: http://localhost:8080"
echo "📝 Process messages: docker compose exec app php artisan messages:process"
