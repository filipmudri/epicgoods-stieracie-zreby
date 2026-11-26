<?php

namespace App\Services\ScratchCard;

use App\Models\ScratchPrize;
use Random\Randomizer;

/**
 * Poskladá tri emoji, ktoré budú na žrebe.
 *
 *  - Výhra  => tri rovnaké emoji priradené k výhre (🍋 🍋 🍋).
 *  - Prehra => tri emoji, ktoré NIKDY nie sú všetky rovnaké. Často sú dve
 *              rovnaké („takmer výhra“), aby bol žreb napínavý.
 */
class SymbolGenerator
{
    /** Pravdepodobnosť „takmer výhry“ (dve rovnaké emoji) pri prehre. */
    private const NEAR_MISS_CHANCE = 0.6;

    /**
     * @param  array<int, string>  $decoys
     */
    public function __construct(
        private readonly array $decoys = [],
        private readonly Randomizer $randomizer = new Randomizer,
    ) {}

    /**
     * @param  iterable<ScratchPrize>  $allPrizes
     * @return array{0: string, 1: string, 2: string}
     */
    public function generate(ScratchPrize $drawn, iterable $allPrizes): array
    {
        if ($drawn->type->isWinning()) {
            return [$drawn->emoji, $drawn->emoji, $drawn->emoji];
        }

        return $this->losingSymbols($allPrizes);
    }

    /**
     * @param  iterable<ScratchPrize>  $allPrizes
     * @return array{0: string, 1: string, 2: string}
     */
    private function losingSymbols(iterable $allPrizes): array
    {
        // Prednostne emoji výhier, aby zákazník videl, o čo hrá.
        $winning = [];
        $other = [];
        foreach ($allPrizes as $prize) {
            $prize->type->isWinning() ? $winning[] = $prize->emoji : $other[] = $prize->emoji;
        }

        $pool = array_values(array_unique([...$winning, ...$other, ...$this->decoys]));

        // Poistka – na prehru potrebujeme aspoň dva rôzne symboly.
        foreach (['🍒', '⭐', '🍬'] as $fallback) {
            if (count($pool) >= 3) {
                break;
            }
            if (! in_array($fallback, $pool, true)) {
                $pool[] = $fallback;
            }
        }

        $pool = $this->randomizer->shuffleArray($pool);
        $winningPool = $winning !== [] ? $this->randomizer->shuffleArray(array_values(array_unique($winning))) : $pool;

        if ($this->randomizer->nextFloat() < self::NEAR_MISS_CHANCE) {
            // Dve rovnaké emoji výhry + jedno iné.
            $teaser = $winningPool[0];
            $odd = $this->firstDifferent($pool, $teaser);
            $symbols = [$teaser, $teaser, $odd];
        } else {
            // Tri rôzne emoji.
            $symbols = array_slice($pool, 0, 3);
        }

        /** @var array{0: string, 1: string, 2: string} */
        return $this->randomizer->shuffleArray($symbols);
    }

    /**
     * @param  array<int, string>  $pool
     */
    private function firstDifferent(array $pool, string $symbol): string
    {
        foreach ($pool as $candidate) {
            if ($candidate !== $symbol) {
                return $candidate;
            }
        }

        return '🍒';
    }
}
