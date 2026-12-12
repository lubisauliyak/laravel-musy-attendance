<?php

namespace Database\Factories;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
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
            'name' => fake()->jobTitle(),
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ];
    }

    public function level(GroupLevel $level): static
    {
        return $this->state(fn (array $attributes): array => [
            'level' => $level,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
