<?php

namespace App\Services\ScratchCard;

use App\Enums\PrizeType;
use Random\Randomizer;

/**
 * Generuje čitateľné kódy kupónov, napr. EPIC-2EUR-7KQ9MX alebo EPIC-GIFT-H3TZ8R.
 *
 * Abeceda neobsahuje ľahko zameniteľné znaky (0/O, 1/I/L), aby sa kód
 * dal bez problémov prepísať aj z mobilu.
 */
class CouponGenerator
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 6;

    public function __construct(
        private readonly Randomizer $randomizer = new Randomizer,
    ) {}

    public function generate(PrizeType $type, ?float $value = null): ?string
    {
        $segment = match ($type) {
            PrizeType::Discount => $this->formatValue($value).'EUR',
            PrizeType::Gift => 'GIFT',
            PrizeType::None => null,
        };

        if ($segment === null) {
            return null; // bez výhry => bez kupónu
        }

        return sprintf('EPIC-%s-%s', $segment, $this->randomizer->getBytesFromString(self::ALPHABET, self::LENGTH));
    }

    private function formatValue(?float $value): string
    {
        $value ??= 0;

        // 2.00 => „2“, 2.50 => „2_50“ (bodka/čiarka by v kóde mýlila)
        return fmod($value, 1.0) === 0.0
            ? (string) (int) $value
            : str_replace('.', '_', number_format($value, 2, '.', ''));
    }
}
