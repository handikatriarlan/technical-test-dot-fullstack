<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(12),
            'status' => ProjectStatus::Pending,
            'progress' => 0,
            'deadline' => now()->addDays(fake()->numberBetween(7, 45))->toDateString(),
            'budget' => fake()->randomFloat(2, 15000000, 250000000),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Pending,
            'progress' => fake()->numberBetween(0, 15),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::InProgress,
            'progress' => fake()->numberBetween(15, 90),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Completed,
            'progress' => 100,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::InProgress,
            'progress' => fake()->numberBetween(20, 85),
            'deadline' => now()->subDays(fake()->numberBetween(4, 18))->toDateString(),
        ]);
    }
}
