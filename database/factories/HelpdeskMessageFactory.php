<?php

namespace Database\Factories;

use App\Models\HelpdeskConversation;
use App\Models\HelpdeskMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HelpdeskMessage>
 */
class HelpdeskMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'helpdesk_conversation_id' => HelpdeskConversation::factory(),
            'role' => 'user',
            'content' => fake()->sentence(),
        ];
    }
}
