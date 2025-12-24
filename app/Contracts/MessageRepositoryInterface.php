<?php

namespace App\Contracts;

use App\Models\Message;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MessageRepositoryInterface
{
    public function findById(int $id): ?Message;

    public function getPendingMessages(int $limit = 100): Collection;

    public function getSentMessages(int $perPage = 15): LengthAwarePaginator;

    public function create(array $data): Message;

    public function update(Message $message, array $data): bool;

    public function markAsSent(Message $message, string $messageId): bool;

    public function markAsFailed(Message $message, string $error): bool;

    public function getPendingCount(): int;
}
