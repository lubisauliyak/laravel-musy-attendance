<?php

namespace Database\Factories;

use App\Enums\MeetingStatus;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meeting>
 */
class MeetingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'meeting_type_id' => MeetingType::factory(),
            'title' => 'Musyawarah '.fake()->words(3, true),
            'location' => 'Aula '.fake()->city(),
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'status' => MeetingStatus::Draft,
            'minutes' => null,
            'published_at' => null,
            'closed_at' => null,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MeetingStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MeetingStatus::Closed,
            'published_at' => now()->subHours(3),
            'closed_at' => now(),
        ]);
    }
}
