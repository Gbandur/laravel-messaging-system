# Laravel Messaging System

Bulk messaging system with distributed rate limiting and queue-based processing.

## Features

- Bulk message processing with queue system
- Distributed rate limiting (2 messages per 5 seconds)
- Redis-backed queue and cache
- RESTful API with pagination
- Comprehensive test coverage
- Docker containerized environment


### Installation
```bash
# Clone repository
git clone https://github.com/Gbandur/laravel-messaging-system.git
cd laravel-messaging-system

# Copy environment file
cp .env.example .env

# Start containers (without queue worker first)
docker compose up -d app mysql redis nginx

# Wait for MySQL to be healthy (30 seconds)
sleep 30

# Install dependencies
docker compose exec app composer install

# Generate application key
docker compose exec app php artisan key:generate

# Run migrations
docker compose exec app php artisan migrate

# Now start queue worker
docker compose up -d queue-worker

# Verify all containers are running
docker compose ps
```

### Configuration

Update `.env` with your webhook URL:
```env
WEBHOOK_URL=https://webhook.site/your-unique-id
```

**Configure webhook.site response:**
1. Visit your webhook URL
2. Click "Edit"
3. Set response:
    - Status: `202`
    - Content-Type: `application/json`
    - Body:
```json
     {
       "message": "Accepted",
       "messageId": "67f2f8a8-ea58-4ed0-a6f9-ff217df4d849"
     }
```

## Usage

### Process Messages
```bash
# Dispatch pending messages to queue
docker compose exec app php artisan messages:process

# Queue worker processes automatically in background
# View progress:
docker compose logs -f queue-worker
```

### API

**Get sent messages:**
```bash
curl http://localhost:8080/api/v1/messages/sent | jq
```

**With pagination:**
```bash
curl http://localhost:8080/api/v1/messages/sent?per_page=10&page=2
```

### Testing
```bash
# Run all tests
docker compose exec app php artisan test

# Run specific suite
docker compose exec app php artisan test --testsuite=Unit
```

## Architecture

### Design Patterns

- **Repository Pattern**: Data access abstraction
- **Service Layer**: Business logic encapsulation
- **DTO Pattern**: Type-safe data transfer
- **Queue/Job Pattern**: Asynchronous processing
- **Dependency Injection**: Loose coupling

### Redis Usage

1. **Queue System**: Job storage and processing
2. **Rate Limiter**: Distributed throttling using sorted sets
3. **Cache**: Message response storage (24h TTL)

### Rate Limiting

Custom Redis-based rate limiter using sorted sets (ZSET) to enforce 2 messages per 5 seconds system-wide.
While Laravel's `RateLimiter` can achieve distributed limiting with Redis,
I built a custom solution for explicit control over the sliding window algorithm and to demonstrate distributed systems knowledge.
This gives fine-grained control over job waiting/sleeping behavior within the queue worker.

Implements sliding window algorithm with Redis sorted sets:
- Enforces exactly 2 messages per 5 seconds
- Works across multiple queue workers
- Handles distributed scenarios

## Project Structure
```
app/
├── Console/Commands/       # Artisan commands
├── Contracts/              # Interfaces
├── DTOs/                   # Data transfer objects
├── Enums/                  # Enumerations
├── Exceptions/             # Custom exceptions
├── Http/
│   ├── Controllers/        # API controllers
│   └── Resources/          # API resources
├── Jobs/                   # Queue jobs
├── Models/                 # Eloquent models
├── Repositories/           # Data access layer
└── Services/               # Business logic
    └── RateLimiter/        # Rate limiting logic
```

## Environment Variables
```env
# Database
DB_HOST=mysql
DB_DATABASE=insider_messaging
DB_PASSWORD=secret

# Redis
REDIS_HOST=redis
QUEUE_CONNECTION=redis
CACHE_DRIVER=redis

# Webhook
# I used beeceptor.com to create a mock endpoint for testing webhooks.

WEBHOOK_URL=https://webhook.site/your-id
WEBHOOK_AUTH_KEY=your-key

# Rate Limiting
MESSAGE_RATE_LIMIT=2
MESSAGE_RATE_INTERVAL=5
MESSAGE_MAX_LENGTH=160
```

## Troubleshooting

**Containers not starting:**
```bash
docker compose down -v
docker compose up -d
```

**Queue not processing:**
```bash
docker compose restart queue-worker
docker compose logs queue-worker
```

**Check system status:**
```bash
docker compose ps
```

## API Documentation

OpenAPI specification: `storage/api-docs/api-docs.json`

Import into:
- Swagger Editor: https://editor.swagger.io/
- Postman: Import → Upload file
- Insomnia: Import → From file

## Tech Stack

- Laravel 10.x
- PHP 8.2
- MariaDB 11.2
- Redis (Alpine)
- Docker Compose

## License

MIT
