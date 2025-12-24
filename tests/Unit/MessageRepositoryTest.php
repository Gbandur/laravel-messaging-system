<?php

namespace Tests\Unit;

use App\Enums\MessageStatus;
use App\Models\Message;
use App\Repositories\MessageRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private MessageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new MessageRepository(new Message());
    }

    public function test_can_create_message(): void
    {
        $data = [
            'phone_number' => '+905551234567',
            'content' => 'Test message',
            'status' => MessageStatus::PENDING,
        ];

        $message = $this->repository->create($data);

        $this->assertInstanceOf(Message::class, $message);
        $this->assertEquals($data['phone_number'], $message->phone_number);
        $this->assertEquals($data['content'], $message->content);
    }

    public function test_can_get_pending_messages(): void
    {
        Message::factory()->count(5)->create(['status' => MessageStatus::PENDING]);
        Message::factory()->count(3)->create(['status' => MessageStatus::SENT]);

        $pending = $this->repository->getPendingMessages();

        $this->assertCount(5, $pending);
    }

    public function test_can_mark_message_as_sent(): void
    {
        $message = Message::factory()->create(['status' => MessageStatus::PENDING]);
        $messageId = 'test-message-id-123';

        $this->repository->markAsSent($message, $messageId);

        $message->refresh();
        $this->assertEquals(MessageStatus::SENT, $message->status);
        $this->assertEquals($messageId, $message->message_id);
        $this->assertNotNull($message->sent_at);
    }

    public function test_can_mark_message_as_failed(): void
    {
        $message = Message::factory()->create(['status' => MessageStatus::PENDING]);
        $error = 'Connection timeout';

        $this->repository->markAsFailed($message, $error);

        $message->refresh();
        $this->assertEquals(MessageStatus::FAILED, $message->status);
        $this->assertArrayHasKey('error', $message->error_details);
        $this->assertEquals($error, $message->error_details['error']);
    }
}
