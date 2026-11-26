<?php

namespace Database\Seeders;

use App\Services\ScratchCard\ScratchCardService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ScratchCardService $scratchCards): void
    {
        // Predvolené nastavenie žrebu (rovnaké ako vo Figma návrhu).
        $scratchCards->savePrizes([
            ['emoji' => '🍋', 'name' => 'Zľava 2 €', 'type' => 'discount', 'value' => 2, 'probability' => 32],
            ['emoji' => '🍭', 'name' => 'Zľava 5 €', 'type' => 'discount', 'value' => 5, 'probability' => 16],
            ['emoji' => '🎁', 'name' => 'Darček k objednávke', 'type' => 'gift', 'value' => null, 'probability' => 7],
            ['emoji' => '🛸', 'name' => 'Bez výhry', 'type' => 'none', 'value' => null, 'probability' => 45],
        ]);
    }
}
