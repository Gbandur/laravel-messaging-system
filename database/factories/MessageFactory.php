<?php

namespace Database\Factories;

use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'phone_number' => '+' . fake()->numberBetween(1, 999) . fake()->numerify('##########'),
            'content' => fake()->realText(100),
            'status' => MessageStatus::PENDING,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MessageStatus::SENT,
            'message_id' => fake()->uuid(),
            'sent_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MessageStatus::FAILED,
            'error_details' => ['error' => 'Test failure'],
        ]);
    }
}
