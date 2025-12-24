<?php

namespace Tests\Unit;

use App\DTOs\SendMessageResponseDTO;
use App\Exceptions\MessageSendingException;
use App\Services\WebhookService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookServiceTest extends TestCase
{
    public function test_sends_message_successfully(): void
    {
        // Mock HTTP response
        Http::fake([
            '*' => Http::response([
                'message' => 'Accepted',
                'messageId' => 'test-uuid-123'
            ], 202)
        ]);

        $service = new WebhookService(
            webhookUrl: 'https://test.com',
            authKey: 'test-key',
            timeout: 30,
            retryTimes: 3,
            retrySleep: 1000
        );

        $result = $service->sendMessage('+123456789', 'Test message');

        $this->assertInstanceOf(SendMessageResponseDTO::class, $result);
        $this->assertEquals('test-uuid-123', $result->messageId);
        $this->assertEquals(202, $result->statusCode);
    }

    public function test_throws_exception_on_invalid_json(): void
    {
        Http::fake([
            '*' => Http::response('invalid json', 200)
        ]);

        $service = new WebhookService(
            webhookUrl: 'https://test.com',
            authKey: 'test-key',
            timeout: 30,
            retryTimes: 3,
            retrySleep: 1000
        );

        $this->expectException(MessageSendingException::class);
        $this->expectExceptionMessage('Webhook returned invalid JSON');

        $service->sendMessage('+123456789', 'Test');
    }

    public function test_throws_exception_on_missing_message_id(): void
    {
        Http::fake([
            '*' => Http::response([
                'message' => 'Accepted'
                // messageId missing
            ], 202)
        ]);

        $service = new WebhookService(
            webhookUrl: 'https://test.com',
            authKey: 'test-key',
            timeout: 30,
            retryTimes: 3,
            retrySleep: 1000
        );

        $this->expectException(MessageSendingException::class);
        $this->expectExceptionMessage('missing messageId');

        $service->sendMessage('+123456789', 'Test');
    }
}
