<?php

namespace App\DTOs;

final readonly class SendMessageResponseDTO
{
    public function __construct(
        public string $message,
        public string $messageId,
        public int $statusCode = 202,
    ) {}

    public static function fromWebhookResponse(array $response, int $statusCode): self
    {
        return new self(
            message: $response['message'] ?? 'Accepted',
            messageId: $response['messageId'] ?? '',
            statusCode: $statusCode,
        );
    }

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
