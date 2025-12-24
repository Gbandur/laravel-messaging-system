<?php

namespace Database\Seeders;

use App\Models\Message;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        // Create 50 pending messages
        Message::factory()->count(50)->create();

        // Create 20 sent messages
        Message::factory()->sent()->count(20)->create();

        // Create 5 failed messages
        Message::factory()->failed()->count(5)->create();
    }
}
