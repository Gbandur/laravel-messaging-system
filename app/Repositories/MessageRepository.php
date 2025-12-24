<?php

namespace App\Repositories;

use App\Contracts\MessageRepositoryInterface;
use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MessageRepository implements MessageRepositoryInterface
{
    public function __construct(
        private readonly Message $model
    ) {}

    public function findById(int $id): ?Message
    {
        return $this->model->find($id);
    }

    public function getPendingMessages(int $limit = 100): Collection
    {
        return $this->model
            ->pending()
            ->orderBy('created_at')
            ->limit($limit)
            ->get();
    }

    public function getSentMessages(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->sent()
            ->orderByDesc('sent_at')
            ->paginate($perPage);
    }

    public function create(array $data): Message
    {
        return $this->model->create($data);
    }

    public function update(Message $message, array $data): bool
    {
        return $message->update($data);
    }

    public function markAsSent(Message $message, string $messageId): bool
    {
        $message->markAsSent($messageId);
        return true;
    }

    public function markAsFailed(Message $message, string $error): bool
    {
        $message->markAsFailed($error);
        return true;
    }

    public function getPendingCount(): int
    {
        return $this->model->pending()->count();
    }
}
