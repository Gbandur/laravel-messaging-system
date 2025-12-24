<?php

namespace App\Contracts;

use App\DTOs\MessageDTO;
use App\DTOs\SendMessageResponseDTO;
use App\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MessageServiceInterface
{
    public function dispatchPendingMessages(): int;

    public function sendMessage(Message $message): SendMessageResponseDTO;

    public function getSentMessages(int $perPage = 15): LengthAwarePaginator;

    public function validateMessageContent(string $content): bool;

    public function cacheMessageResponse(string $messageId, SendMessageResponseDTO $response): void;
}
