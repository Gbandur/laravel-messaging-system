<?php

namespace App\Services;

use App\Contracts\MessageRepositoryInterface;
use App\Contracts\MessageServiceInterface;
use App\DTOs\MessageDTO;
use App\DTOs\SendMessageResponseDTO;
use App\Exceptions\InvalidMessageContentException;
use App\Exceptions\MessageSendingException;
use App\Jobs\SendMessageJob;
use App\Models\Message;
use App\Services\RateLimiter\MessageRateLimiter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MessageService implements MessageServiceInterface
{
    public function __construct(
        private readonly MessageRepositoryInterface $repository,
        private readonly WebhookService $webhookService,
        private readonly MessageRateLimiter $rateLimiter,
        private readonly int $maxMessageLength,
        private readonly int $cacheTtl,
        private readonly int $chunkSize,
    ) {}

    public function dispatchPendingMessages(): int
    {
        $pendingMessages = $this->repository->getPendingMessages();

        if ($pendingMessages->isEmpty()) {
            Log::info('No pending messages to process');
            return 0;
        }

        Log::info('Dispatching pending messages', ['count' => $pendingMessages->count()]);

        // Chunk messages and dispatch to queue
        $pendingMessages->chunk($this->chunkSize)->each(function ($chunk) {
            foreach ($chunk as $message) {
                SendMessageJob::dispatch($message);
            }
        });

        return $pendingMessages->count();
    }

    /**
     * @throws MessageSendingException
     * @throws InvalidMessageContentException
     */
    public function sendMessage(Message $message): SendMessageResponseDTO
    {
        // Validate message content
        if (!$this->validateMessageContent($message->content)) {
            throw new InvalidMessageContentException(
                "Message content exceeds maximum length of {$this->maxMessageLength} characters"
            );
        }

        // Check rate limiting
        $waitTime = $this->rateLimiter->waitTime();
        if ($waitTime > 0) {
            Log::info('Rate limit reached, waiting', ['wait_seconds' => $waitTime]);
            sleep($waitTime);
        }

        try {
            // Send message via webhook
            $response = $this->webhookService->sendMessage(
                $message->phone_number,
                $message->content
            );

            // Record this message in rate limiter
            $this->rateLimiter->recordMessage();

            // Update message status
            $this->repository->markAsSent($message, $response->messageId);

            // Cache the response
            $this->cacheMessageResponse($response->messageId, $response);

            return $response;

        } catch (MessageSendingException $e) {
            $this->repository->markAsFailed($message, $e->getMessage());
            throw $e;
        }
    }

    public function getSentMessages(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getSentMessages($perPage);
    }

    public function validateMessageContent(string $content): bool
    {
        return mb_strlen($content) <= $this->maxMessageLength;
    }

    public function cacheMessageResponse(string $messageId, SendMessageResponseDTO $response): void
    {
        $cacheKey = "message:response:{$messageId}";
        $cacheData = [
            'message_id' => $response->messageId,
            'message' => $response->message,
            'sent_at' => now()->toIso8601String(),
            'status_code' => $response->statusCode,
        ];

        Cache::put($cacheKey, $cacheData, $this->cacheTtl);

        Log::debug('Message response cached', [
            'message_id' => $messageId,
            'cache_key' => $cacheKey,
        ]);
    }

    public function getMessageFromCache(string $messageId): ?array
    {
        $cacheKey = "message:response:{$messageId}";
        return Cache::get($cacheKey);
    }
}
