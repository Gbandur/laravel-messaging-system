<?php

namespace App\Services\RateLimiter;

use Illuminate\Support\Facades\Redis;

/**
 * @method static int zremrangebyscore(string $key, string $min, string $max)
 * @method static int zcard(string $key)
 * @method static int zadd(string $key, mixed $score, mixed $value)
 * @method static array zrangebyscore(string $key, string $min, string $max, array $options = [])
 * @method static int del(string|array $keys)
 * @method static bool expire(string $key, int $seconds)
 */

class MessageRateLimiter
{
    private const RATE_LIMITER_KEY = 'message:rate_limiter';

    public function __construct(
        private readonly int $messagesPerInterval,
        private readonly int $intervalSeconds,
    ) {}

    public function canSendMessage(): bool
    {
        $now = now()->timestamp;
        $windowStart = $now - $this->intervalSeconds;

        // Remove old entries
        Redis::zremrangebyscore(self::RATE_LIMITER_KEY, '-inf', $windowStart);

        // Count messages in current window
        $messageCount = Redis::zcard(self::RATE_LIMITER_KEY);

        return $messageCount < $this->messagesPerInterval;
    }

    public function recordMessage(): void
    {
        $now = now()->timestamp;
        Redis::zadd(self::RATE_LIMITER_KEY, $now, uniqid('msg_', true));
        Redis::expire(self::RATE_LIMITER_KEY, $this->intervalSeconds * 2);
    }

    public function waitTime(): int
    {
        if ($this->canSendMessage()) {
            return 0;
        }

        $now = now()->timestamp;
        $windowStart = $now - $this->intervalSeconds;

        // Get the oldest message in current window
        $oldest = Redis::zrangebyscore(
            self::RATE_LIMITER_KEY,
            $windowStart,
            '+inf',
            ['limit' => [0, 1], 'withscores' => true]
        );

        if (empty($oldest)) {
            return 0;
        }

        $oldestTimestamp = (int) array_values($oldest)[0];
        $waitTime = $this->intervalSeconds - ($now - $oldestTimestamp);

        return max(0, $waitTime);
    }

    public function reset(): void
    {
        Redis::del(self::RATE_LIMITER_KEY);
    }
}
