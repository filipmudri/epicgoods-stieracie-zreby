<?php

namespace App\Services\ScratchCard;

use App\Enums\PrizeType;
use App\Models\Order;
use App\Models\ScratchPrize;
use App\Models\ScratchTicket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ScratchCardService
{
    public function __construct(
        private readonly PrizeDrawer $drawer,
        private readonly SymbolGenerator $symbols,
        private readonly CouponGenerator $coupons,
    ) {}

    /** @return Collection<int, ScratchPrize> */
    public function prizes(): Collection
    {
        return ScratchPrize::query()->ordered()->get();
    }

    /**
     * Nahradí nastavenia výhier novými (celý zoznam naraz, v jednej transakcii).
     *
     * @param  array<int, array{emoji: string, name: string, type: string, value?: float|null, probability: float}>  $rows
     * @return Collection<int, ScratchPrize>
     */
    public function savePrizes(array $rows): Collection
    {
        DB::transaction(function () use ($rows) {
            ScratchPrize::query()->delete();
            $this->makePrizes($rows)->each->save();
        });

        return $this->prizes();
    }

    /**
     * Vytvorí (neuložené) modely výhier z dát formulára – používa sa pri
     * ukladaní aj pri náhľade žrebu bez uloženia.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<int, ScratchPrize>
     */
    public function makePrizes(array $rows): Collection
    {
        return collect(array_values($rows))->map(function (array $row, int $position) {
            $type = PrizeType::from($row['type']);

            return new ScratchPrize([
                'emoji' => trim($row['emoji']),
                'name' => trim($row['name']),
                'type' => $type,
                'value' => $type->requiresValue() ? ($row['value'] ?? null) : null,
                'probability' => $row['probability'],
                'position' => $position,
            ]);
        });
    }

    /**
     * Vylosuje výhru, poskladá symboly a uloží žreb. Kupón sa vygeneruje hneď,
     * ale zákazníkovi sa vydá až po zotretí (pozri reveal()).
     *
     * @param  Collection<int, ScratchPrize>|null  $prizes  null = uložené nastavenia
     */
    public function createTicket(?Collection $prizes = null, ?Order $order = null, bool $preview = false): ScratchTicket
    {
        $prizes ??= $this->prizes();

        if ($prizes->isEmpty()) {
            throw new RuntimeException('Najprv nastav aspoň jednu výhru.');
        }

        $drawn = $this->drawer->draw($prizes);
        $value = $drawn->value !== null ? (float) $drawn->value : null;

        return ScratchTicket::create([
            'order_id' => $order?->id,
            'is_preview' => $preview,
            'prize_type' => $drawn->type,
            'prize_name' => $drawn->name,
            'prize_emoji' => $drawn->emoji,
            'prize_value' => $value,
            'symbols' => $this->symbols->generate($drawn, $prizes),
            'revealed_cells' => [],
            'coupon_code' => $this->uniqueCouponCode($drawn->type, $value),
            'expires_at' => now()->addDays((int) config('scratch.coupon_valid_days', 30))->endOfDay(),
        ]);
    }

    /**
     * Zapamätá si zotreté políčka, aby zákazník po zatvorení a opätovnom
     * otvorení pokračoval tam, kde skončil.
     *
     * @param  array<int, int>  $cells
     */
    public function markCells(ScratchTicket $ticket, array $cells): ScratchTicket
    {
        if ($ticket->isRevealed()) {
            return $ticket;
        }

        $merged = collect($ticket->revealed_cells ?? [])
            ->merge($cells)
            ->map(fn ($cell) => (int) $cell)
            ->filter(fn (int $cell) => $cell >= 0 && $cell < ScratchTicket::CELLS)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $ticket->forceFill(['revealed_cells' => $merged])->save();

        return $ticket;
    }

    /** Označí žreb ako zotretý. Opakované volanie vráti rovnaký výsledok. */
    public function reveal(ScratchTicket $ticket): ScratchTicket
    {
        if (! $ticket->isRevealed()) {
            $ticket->forceFill([
                'revealed_at' => now(),
                'revealed_cells' => range(0, ScratchTicket::CELLS - 1),
            ])->save();
        }

        return $ticket->loadMissing('order');
    }

    /** @return Collection<int, ScratchTicket> */
    public function recentTickets(int $limit = 6): Collection
    {
        return ScratchTicket::query()
            ->with('order')
            ->whereNotNull('revealed_at')
            ->latest('revealed_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    private function uniqueCouponCode(PrizeType $type, ?float $value): ?string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = $this->coupons->generate($type, $value);

            if ($code === null || ! ScratchTicket::where('coupon_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Nepodarilo sa vygenerovať unikátny kód kupónu.');
    }
}
