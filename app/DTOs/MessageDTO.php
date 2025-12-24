<?php

namespace App\DTOs;

use App\Models\Message;

final readonly class MessageDTO
{
    public function __construct(
        public int $id,
        public string $phoneNumber,
        public string $content,
        public string $status,
        public ?string $messageId = null,
        public ?string $sentAt = null,
    ) {}

    public static function fromModel(Message $message): self
    {
        return new self(
            id: $message->id,
            phoneNumber: $message->phone_number,
            content: $message->content,
            status: $message->status->value,
            messageId: $message->message_id,
            sentAt: $message->sent_at?->toIso8601String(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'phone_number' => $this->phoneNumber,
            'content' => $this->content,
            'status' => $this->status,
            'message_id' => $this->messageId,
            'sent_at' => $this->sentAt,
        ];
    }
}
