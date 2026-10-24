<?php

namespace Database\Factories;

use App\Models\Resource;
use App\Models\StudySession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<resource>
 */
class ResourceFactory extends Factory
{
    /**
     * Define the model's default state (Text note).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_session_id' => StudySession::factory(),
            'title' => fake()->sentence(3),
            'type' => 'text',
            'content' => fake()->paragraphs(2, true),
            'file_path' => null,
            'original_filename' => null,
            'mime_type' => null,
            'file_size' => null,
        ];
    }

    /**
     * Indicate that the resource is a PDF file.
     */
    public function pdf(?string $filePath = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'pdf',
            'content' => null,
            'file_path' => $filePath ?? 'study-sessions/1/document.pdf',
            'original_filename' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
        ]);
    }

    /**
     * Indicate that the resource is a plain text file.
     */
    public function txt(?string $filePath = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'txt',
            'content' => fake()->paragraphs(2, true),
            'file_path' => $filePath ?? 'study-sessions/1/notes.txt',
            'original_filename' => 'notes.txt',
            'mime_type' => 'text/plain',
            'file_size' => 2048,
        ]);
    }
}
