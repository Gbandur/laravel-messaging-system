<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_sent_messages_list(): void
    {
        Message::factory()->sent()->count(5)->create();
        Message::factory()->count(3)->create(); // Pending

        $response = $this->getJson('/api/v1/messages/sent');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'phone_number',
                        'content',
                        'status',
                        'message_id',
                        'sent_at',
                        'created_at',
                    ]
                ],
                'meta',
                'links',
            ]);

        $this->assertCount(5, $response->json('data'));
    }

    public function test_sent_messages_are_paginated(): void
    {
        Message::factory()->sent()->count(20)->create();

        $response = $this->getJson('/api/v1/messages/sent?per_page=10');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
        $this->assertEquals(20, $response->json('meta.total'));
    }

    public function test_only_sent_messages_are_returned(): void
    {
        Message::factory()->sent()->count(5)->create();
        Message::factory()->count(3)->create(['status' => 'pending']);
        Message::factory()->count(2)->create(['status' => 'failed']);

        $response = $this->getJson('/api/v1/messages/sent');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));

        foreach ($response->json('data') as $message) {
            $this->assertEquals('sent', $message['status']);
        }
    }
}
