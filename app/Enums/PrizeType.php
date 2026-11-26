<?php

namespace App\Enums;

enum PrizeType: string
{
    /** Zľava v € na ďalšiu objednávku (1 – 7 €). */
    case Discount = 'discount';

    /** Darček zadarmo k ďalšej objednávke. */
    case Gift = 'gift';

    /** Bez výhry. */
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Discount => 'Zľava',
            self::Gift => 'Darček',
            self::None => 'Bez výhry',
        };
    }

    public function isWinning(): bool
    {
        return $this !== self::None;
    }

    public function requiresValue(): bool
    {
        return $this === self::Discount;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
