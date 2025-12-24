<?php

namespace App\Providers;

use App\Contracts\MessageRepositoryInterface;
use App\Contracts\MessageServiceInterface;
use App\Repositories\MessageRepository;
use App\Services\MessageService;
use App\Services\RateLimiter\MessageRateLimiter;
use App\Services\WebhookService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        MessageRepositoryInterface::class => MessageRepository::class,
    ];

    public function register(): void
    {
        $this->app->singleton(WebhookService::class, function ($app) {
            return new WebhookService(
                webhookUrl: config('messaging.webhook.url'),
                authKey: config('messaging.webhook.auth_key'),
                timeout: config('messaging.webhook.timeout'),
                retryTimes: config('messaging.webhook.retry_times'),
                retrySleep: config('messaging.webhook.retry_sleep'),
            );
        });

        $this->app->singleton(MessageRateLimiter::class, function ($app) {
            return new MessageRateLimiter(
                messagesPerInterval: config('messaging.rate_limit.messages_per_interval'),
                intervalSeconds: config('messaging.rate_limit.interval_seconds'),
            );
        });

        $this->app->singleton(MessageServiceInterface::class, function ($app) {
            return new MessageService(
                repository: $app->make(MessageRepositoryInterface::class),
                webhookService: $app->make(WebhookService::class),
                rateLimiter: $app->make(MessageRateLimiter::class),
                maxMessageLength: config('messaging.message.max_length'),
                cacheTtl: config('messaging.message.cache_ttl'),
                chunkSize: config('messaging.processing.chunk_size'),
            );
        });
    }
}
