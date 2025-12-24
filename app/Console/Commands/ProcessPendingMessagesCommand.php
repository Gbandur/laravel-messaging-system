<?php

namespace App\Console\Commands;

use App\Contracts\MessageServiceInterface;
use Exception;
use Illuminate\Console\Command;

class ProcessPendingMessagesCommand extends Command
{
    protected $signature = 'messages:process
                          {--limit=100 : Maximum number of messages to process}';

    protected $description = 'Process and dispatch pending messages to queue';

    public function handle(MessageServiceInterface $messageService): int
    {
        $this->info('Processing pending messages...');

        $startTime = microtime(true);

        try {
            $dispatchedCount = $messageService->dispatchPendingMessages();

            $duration = round(microtime(true) - $startTime, 2);

            if ($dispatchedCount === 0) {
                $this->info('No pending messages found.');
                return self::SUCCESS;
            }

            $this->info("Successfully dispatched {$dispatchedCount} messages to queue.");
            $this->line("Duration: {$duration}s");

            $this->newLine();
            $this->comment('Messages have been queued. Run queue:work to process them:');
            $this->line('  php artisan queue:work redis --queue=messages');

            return self::SUCCESS;

        } catch (Exception $e) {
            $this->error('Failed to process pending messages: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
