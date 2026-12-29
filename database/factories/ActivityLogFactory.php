<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subjectName = fake()->company();

        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['created', 'updated', 'status_changed', 'deleted', 'restored']),
            'subject_type' => fake()->randomElement(['Client', 'Project']),
            'subject_name' => $subjectName,
            'description' => "Updated {$subjectName}.",
            'created_at' => now(),
        ];
    }
}
