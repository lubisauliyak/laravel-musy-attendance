<?php

namespace Database\Factories;

use App\Enums\GroupLevel;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'level' => GroupLevel::Daerah,
            'name' => strtoupper(fake()->city()),
            'is_active' => true,
        ];
    }

    public function daerah(): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => null,
            'level' => GroupLevel::Daerah,
        ]);
    }

    public function desa(Group $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->getKey(),
            'level' => GroupLevel::Desa,
        ]);
    }

    public function kelompok(Group $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->getKey(),
            'level' => GroupLevel::Kelompok,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
