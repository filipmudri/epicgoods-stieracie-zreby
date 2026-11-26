<?php

namespace App\Services\Shop;

use App\Enums\PrizeType;
use App\Models\Order;
use App\Models\ScratchTicket;
use App\Services\ScratchCard\ScratchCardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Simulácia pokladne: výpočet košíka, uplatnenie kupónu zo žrebu
 * a vytvorenie objednávky (vrátane žrebu, ak má na neho nárok).
 *
 * Všetky sumy sú v centoch.
 */
class CheckoutService
{
    public function __construct(
        private readonly ScratchCardService $scratchCards,
    ) {}

    /** @return array<string, array{name: string, variant: string, emoji: string, price: int, default_qty: int}> */
    public function products(): array
    {
        return config('shop.products', []);
    }

    /** Hranica pre žreb v centoch (objednávka musí byť NAD touto sumou). */
    public function scratchThreshold(): int
    {
        return (int) round(((float) config('scratch.min_order_total', 50)) * 100);
    }

    public function isEligibleForScratch(int $total): bool
    {
        return $total > $this->scratchThreshold();
    }

    /**
     * Overí kupón zo žrebu. Vyhodí CouponException so správou pre zákazníka.
     */
    public function findCoupon(string $code): ScratchTicket
    {
        $code = strtoupper(trim($code));

        $ticket = $code === '' ? null : ScratchTicket::with('usedOnOrder')->where('coupon_code', $code)->first();

        return match (true) {
            $ticket === null, ! $ticket->isRevealed() => throw new CouponException('Kupón s týmto kódom neexistuje.'),
            $ticket->is_preview => throw new CouponException('Kupón z testovacieho žrebu (náhľad v administrácii) sa nedá uplatniť.'),
            $ticket->isCouponUsed() => throw new CouponException(
                'Kupón už bol použitý'.($ticket->usedOnOrder ? " v objednávke {$ticket->usedOnOrder->number}." : '.')
            ),
            $ticket->isExpired() => throw new CouponException('Platnosť kupónu vypršala '.$ticket->expires_at->format('j. n. Y').'.'),
            default => $ticket,
        };
    }

    /** Popis kupónu pre košík. */
    public function describeCoupon(ScratchTicket $ticket): array
    {
        return [
            'code' => $ticket->coupon_code,
            'type' => $ticket->prize_type->value,
            'label' => $ticket->prize_name,
            'emoji' => $ticket->prize_emoji,
            'value' => $ticket->prize_type === PrizeType::Discount ? (int) round(((float) $ticket->prize_value) * 100) : 0,
            'expires_at_human' => $ticket->expires_at?->format('j. n. Y'),
        ];
    }

    /**
     * Vypočíta košík.
     *
     * @param  array<string, int>  $quantities  sku => počet kusov
     * @return array{items: array<int, array<string, mixed>>, subtotal: int, discount: int, total: int, coupon: array|null, eligible: bool, threshold: int}
     */
    public function quote(array $quantities, ?ScratchTicket $coupon = null): array
    {
        $items = [];
        foreach ($this->products() as $sku => $product) {
            $qty = max(0, min((int) config('shop.max_qty', 20), (int) ($quantities[$sku] ?? 0)));
            if ($qty === 0) {
                continue;
            }
            $items[] = [
                'sku' => $sku,
                'name' => $product['name'],
                'variant' => $product['variant'],
                'emoji' => $product['emoji'],
                'price' => (int) $product['price'],
                'qty' => $qty,
                'total' => (int) $product['price'] * $qty,
            ];
        }

        $subtotal = array_sum(array_column($items, 'total'));
        $couponData = $coupon ? $this->describeCoupon($coupon) : null;
        // zľava nesmie byť vyššia ako hodnota tovaru
        $discount = $couponData ? min($couponData['value'], $subtotal) : 0;
        $total = $subtotal - $discount;

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'coupon' => $couponData,
            'eligible' => $this->isEligibleForScratch($total),
            'threshold' => $this->scratchThreshold(),
        ];
    }

    /**
     * Vytvorí objednávku. Ak je suma nad hranicou, vygeneruje k nej žreb
     * a ak bol použitý kupón, označí ho ako uplatnený.
     *
     * @param  array<string, int>  $quantities
     */
    public function placeOrder(array $quantities, ?string $couponCode = null): Order
    {
        return DB::transaction(function () use ($quantities, $couponCode) {
            $coupon = filled($couponCode) ? $this->findCoupon($couponCode) : null;
            $quote = $this->quote($quantities, $coupon);

            if ($quote['items'] === []) {
                throw ValidationException::withMessages(['qty' => 'Košík je prázdny – pridaj aspoň jeden produkt.']);
            }

            $order = Order::create([
                'items' => $quote['items'],
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                'coupon_code' => $coupon?->coupon_code,
                'coupon_type' => $coupon?->prize_type->value,
                'coupon_label' => $coupon?->prize_name,
            ]);

            $coupon?->forceFill([
                'coupon_used_at' => now(),
                'used_on_order_id' => $order->id,
            ])->save();

            if ($quote['eligible']) {
                $this->scratchCards->createTicket(order: $order);
            }

            return $order->load('scratchTicket');
        });
    }
}
