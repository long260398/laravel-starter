<?php

namespace App\Modules\Team\Database\Factories;

use App\Enums\PublishStatus;
use App\Modules\Team\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    protected $model = TeamMember::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'name' => $name,
            'slug' => str($name)->slug(),
            'title' => $this->faker->jobTitle(),
            'department' => null,
            'short_bio' => $this->faker->sentence(),
            'content' => $this->faker->paragraphs(3, true),
            'years_experience' => null,
            'specialties' => [],
            'is_featured' => false,
            'status' => PublishStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PublishStatus::Published,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }
}
