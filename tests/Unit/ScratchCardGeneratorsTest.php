<?php

namespace Tests\Unit;

use App\Enums\PrizeType;
use App\Models\ScratchPrize;
use App\Services\ScratchCard\CouponGenerator;
use App\Services\ScratchCard\PrizeDrawer;
use App\Services\ScratchCard\SymbolGenerator;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;
use Tests\TestCase;

class ScratchCardGeneratorsTest extends TestCase
{
    private function prize(string $emoji, PrizeType $type, float $probability, ?float $value = null): ScratchPrize
    {
        return new ScratchPrize([
            'emoji' => $emoji,
            'name' => $type->label(),
            'type' => $type,
            'value' => $value,
            'probability' => $probability,
        ]);
    }

    /** @return array<int, ScratchPrize> */
    private function defaultPrizes(): array
    {
        return [
            $this->prize('🍋', PrizeType::Discount, 32, 2),
            $this->prize('🍭', PrizeType::Discount, 16, 5),
            $this->prize('🎁', PrizeType::Gift, 7),
            $this->prize('🛸', PrizeType::None, 45),
        ];
    }

    public function test_drawer_respects_probabilities(): void
    {
        $drawer = new PrizeDrawer(new Randomizer(new Mt19937(42)));
        $prizes = $this->defaultPrizes();
        $runs = 50_000;
        $counts = [];

        for ($i = 0; $i < $runs; $i++) {
            $emoji = $drawer->draw($prizes)->emoji;
            $counts[$emoji] = ($counts[$emoji] ?? 0) + 1;
        }

        foreach ($prizes as $prize) {
            $share = ($counts[$prize->emoji] ?? 0) / $runs * 100;
            $this->assertEqualsWithDelta((float) $prize->probability, $share, 1.0, "Výhra {$prize->emoji}");
        }
    }

    public function test_drawer_never_picks_zero_probability_prize(): void
    {
        $drawer = new PrizeDrawer;
        $prizes = [$this->prize('🍋', PrizeType::Discount, 0, 2), $this->prize('🛸', PrizeType::None, 100)];

        for ($i = 0; $i < 500; $i++) {
            $this->assertSame('🛸', $drawer->draw($prizes)->emoji);
        }
    }

    public function test_drawer_fails_without_any_chance(): void
    {
        $this->expectException(RuntimeException::class);

        (new PrizeDrawer)->draw([$this->prize('🍋', PrizeType::Discount, 0, 2)]);
    }

    public function test_winning_ticket_shows_three_identical_symbols(): void
    {
        $prizes = $this->defaultPrizes();

        $this->assertSame(['🍋', '🍋', '🍋'], (new SymbolGenerator)->generate($prizes[0], $prizes));
        $this->assertSame(['🎁', '🎁', '🎁'], (new SymbolGenerator)->generate($prizes[2], $prizes));
    }

    public function test_losing_ticket_never_shows_three_identical_symbols(): void
    {
        $generator = new SymbolGenerator(['🍒', '⭐'], new Randomizer(new Mt19937(7)));
        $prizes = $this->defaultPrizes();

        for ($i = 0; $i < 2_000; $i++) {
            $symbols = $generator->generate($prizes[3], $prizes);

            $this->assertCount(3, $symbols);
            $this->assertGreaterThan(1, count(array_unique($symbols)), implode(' ', $symbols));
        }
    }

    public function test_losing_ticket_works_with_a_single_configured_prize(): void
    {
        $only = $this->prize('🛸', PrizeType::None, 100);
        $symbols = (new SymbolGenerator)->generate($only, [$only]);

        $this->assertCount(3, $symbols);
        $this->assertGreaterThan(1, count(array_unique($symbols)));
    }

    public function test_coupon_codes(): void
    {
        $coupons = new CouponGenerator;

        $this->assertMatchesRegularExpression('/^EPIC-2EUR-[A-HJKMNP-Z2-9]{6}$/', $coupons->generate(PrizeType::Discount, 2));
        $this->assertMatchesRegularExpression('/^EPIC-2_50EUR-[A-Z0-9]{6}$/', $coupons->generate(PrizeType::Discount, 2.5));
        $this->assertMatchesRegularExpression('/^EPIC-GIFT-[A-Z0-9]{6}$/', $coupons->generate(PrizeType::Gift));
        $this->assertNull($coupons->generate(PrizeType::None));
    }
}
