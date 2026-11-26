<?php

namespace App\Services\ScratchCard;

use App\Models\ScratchPrize;
use Random\Randomizer;
use RuntimeException;

/**
 * Vyberie výhru podľa nastavených pravdepodobností (vážený náhodný výber).
 *
 * Pravdepodobnosti sa prevedú na celočíselné váhy v stotinách percenta
 * (napr. 32 % => 3200), vygeneruje sa číslo 1 … súčet váh a vyberie sa
 * výhra, do ktorej intervalu číslo padne:
 *
 *   Zľava 2 €  |███████████            | 1    – 3200
 *   Zľava 5 €  |           █████       | 3201 – 4800
 *   Darček     |                ██     | 4801 – 5500
 *   Bez výhry  |                  ████ | 5501 – 10000
 */
class PrizeDrawer
{
    public function __construct(
        private readonly Randomizer $randomizer = new Randomizer,
    ) {}

    /**
     * @param  iterable<ScratchPrize>  $prizes
     */
    public function draw(iterable $prizes): ScratchPrize
    {
        $pool = [];
        $total = 0;

        foreach ($prizes as $prize) {
            $weight = $prize->weight();
            if ($weight <= 0) {
                continue; // výhra so šancou 0 % nemôže padnúť
            }
            $total += $weight;
            $pool[] = [$total, $prize];
        }

        if ($total === 0) {
            throw new RuntimeException('Žreb nie je možné vygenerovať – žiadna výhra nemá nenulovú šancu.');
        }

        $roll = $this->randomizer->getInt(1, $total);

        foreach ($pool as [$upperBound, $prize]) {
            if ($roll <= $upperBound) {
                return $prize;
            }
        }

        // Sem sa kód nikdy nedostane – posledná hranica je vždy == $total.
        return $pool[array_key_last($pool)][1];
    }
}
