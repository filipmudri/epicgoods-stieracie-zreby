<?php

namespace Database\Factories;

use App\Enums\PrizeType;
use App\Models\ScratchPrize;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScratchPrize>
 */
class ScratchPrizeFactory extends Factory
{
    protected $model = ScratchPrize::class;

    public function definition(): array
    {
        $value = $this->faker->numberBetween(1, 7);

        return [
            'emoji' => $this->faker->unique()->randomElement(['🍋', '🍓', '🍉', '🍇', '🍍', '🥝', '🍑', '🍭']),
            'name' => "Zľava {$value} €",
            'type' => PrizeType::Discount,
            'value' => $value,
            'probability' => 25,
            'position' => 0,
        ];
    }

    public function gift(): static
    {
        return $this->state(['type' => PrizeType::Gift, 'name' => 'Darček', 'value' => null, 'emoji' => '🎁']);
    }

    public function none(): static
    {
        return $this->state(['type' => PrizeType::None, 'name' => 'Bez výhry', 'value' => null, 'emoji' => '🛸']);
    }
}
