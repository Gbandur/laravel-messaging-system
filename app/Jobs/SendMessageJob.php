<?php

namespace App\Jobs;

use App\Contracts\MessageServiceInterface;
use App\Exceptions\InvalidMessageContentException;
use App\Exceptions\MessageSendingException;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public Message $message
    ) {
        $this->onQueue('messages');
    }

    /**
     * @throws MessageSendingException
     */
    public function handle(MessageServiceInterface $messageService): void
    {
        // Double-check message hasn't been sent
        if ($this->message->isSent()) {
            Log::warning('Attempted to send already sent message', [
                'message_id' => $this->message->id,
            ]);
            return;
        }

        try {
            $messageService->sendMessage($this->message);

            Log::info('Message sent successfully via job', [
                'message_id' => $this->message->id,
                'phone_number' => $this->message->phone_number,
            ]);

        } catch (InvalidMessageContentException $e) {
            Log::error('Invalid message content', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);
            $this->fail($e);

        } catch (MessageSendingException $e) {
            Log::error('Message sending failed', [
                'message_id' => $this->message->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
            ]);

            if ($this->attempts() >= $this->tries) {
                Log::critical('Message sending failed after max retries', [
                    'message_id' => $this->message->id,
                ]);
            }

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::critical('SendMessageJob failed permanently', [
            'message_id' => $this->message->id,
            'phone_number' => $this->message->phone_number,
            'error' => $exception->getMessage(),
        ]);
    }
}
