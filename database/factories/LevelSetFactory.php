<?php

declare(strict_types=1);

namespace Database\Factories;

use App\LevelSet;
use App\Services\LevelSetParser\GameVersion;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

#[UseModel(LevelSet::class)]
class LevelSetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $legacyId = -1;
        $legacyId += 1;

        return [
            'legacy_id' => $legacyId,
            'name' => $this->faker->sentence(),
            'rounds' => 10,
            'author' => $this->faker->name(),
            'game_version' => GameVersion::INFINITY->value,
            'image_url' => '',
            'description' => $this->faker->sentence(),
        ];
    }
}
