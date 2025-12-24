<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendMessageCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_dispatches_pending_messages(): void
    {
        Queue::fake();

        Message::factory()->count(10)->create();

        $this->artisan('messages:process')
            ->expectsOutput('Processing pending messages...')
            ->assertExitCode(0);
    }

    public function test_command_handles_no_pending_messages(): void
    {
        $this->artisan('messages:process')
            ->expectsOutput('No pending messages found.')
            ->assertExitCode(0);
    }
}
