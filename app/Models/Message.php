<?php

namespace App\Models;

use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'phone_number',
        'content',
        'status',
        'message_id',
        'sent_at',
        'error_details',
        'retry_count',
    ];

    protected $casts = [
        'status' => MessageStatus::class,
        'sent_at' => 'datetime',
        'error_details' => 'array',
        'retry_count' => 'integer',
    ];

    protected $attributes = [
        'status' => MessageStatus::PENDING,
        'retry_count' => 0,
    ];

    public function isPending(): bool
    {
        return $this->status === MessageStatus::PENDING;
    }

    public function isSent(): bool
    {
        return $this->status === MessageStatus::SENT;
    }

    public function isFailed(): bool
    {
        return $this->status === MessageStatus::FAILED;
    }

    public function markAsSent(string $messageId): void
    {
        $this->update([
            'status' => MessageStatus::SENT,
            'message_id' => $messageId,
            'sent_at' => now(),
            'error_details' => null,
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => MessageStatus::FAILED,
            'error_details' => ['error' => $error, 'failed_at' => now()],
            'retry_count' => $this->retry_count + 1,
        ]);
    }

    public function scopePending($query)
    {
        return $query->where('status', MessageStatus::PENDING);
    }

    public function scopeSent($query)
    {
        return $query->where('status', MessageStatus::SENT);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', MessageStatus::FAILED);
    }
}
