<?php

namespace Tests\Unit;

use App\Contracts\MessageRepositoryInterface;
use App\DTOs\SendMessageResponseDTO;
use App\Enums\MessageStatus;
use App\Exceptions\InvalidMessageContentException;
use App\Models\Message;
use App\Services\MessageService;
use App\Services\RateLimiter\MessageRateLimiter;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class MessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private MessageService $service;
    private $repositoryMock;
    private $webhookMock;
    private $rateLimiterMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repositoryMock = Mockery::mock(MessageRepositoryInterface::class);
        $this->webhookMock = Mockery::mock(WebhookService::class);
        $this->rateLimiterMock = Mockery::mock(MessageRateLimiter::class);

        $this->service = new MessageService(
            $this->repositoryMock,
            $this->webhookMock,
            $this->rateLimiterMock,
            maxMessageLength: 160,
            cacheTtl: 3600,
            chunkSize: 10
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_validate_message_content_returns_true_for_valid_content(): void
    {
        $validContent = str_repeat('a', 160);
        $this->assertTrue($this->service->validateMessageContent($validContent));
    }

    public function test_validate_message_content_returns_false_for_invalid_content(): void
    {
        $invalidContent = str_repeat('a', 161);
        $this->assertFalse($this->service->validateMessageContent($invalidContent));
    }

    public function test_send_message_throws_exception_for_invalid_content(): void
    {
        $message = Message::factory()->make(['content' => str_repeat('a', 200)]);

        $this->expectException(InvalidMessageContentException::class);
        $this->service->sendMessage($message);
    }

    public function test_cache_message_response_stores_in_cache(): void
    {
        $messageId = 'test-id-123';
        $response = new SendMessageResponseDTO('Accepted', $messageId, 202);

        $this->service->cacheMessageResponse($messageId, $response);

        $cachedData = Cache::get("message:response:{$messageId}");
        $this->assertNotNull($cachedData);
        $this->assertEquals($messageId, $cachedData['message_id']);
    }
}
