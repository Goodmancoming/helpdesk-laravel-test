<?php

namespace Database\Factories;

use App\Models\ProcessedDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcessedDocument>
 */
class ProcessedDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'original_name' => 'document.txt',
            'path' => 'documents/document.txt',
            'mime_type' => 'text/plain',
            'status' => 'processed',
            'analysis' => fake()->paragraph(),
            'review_status' => 'pending',
        ];
    }
}
