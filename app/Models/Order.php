<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $number
 * @property array<int, array{sku: string, name: string, variant: string, emoji: string, price: int, qty: int, total: int}> $items
 * @property int $subtotal
 * @property int $discount
 * @property int $total
 * @property string|null $coupon_code
 * @property string|null $coupon_type
 * @property string|null $coupon_label
 * @property-read ScratchTicket|null $scratchTicket
 */
class Order extends Model
{
    protected $fillable = [
        'number', 'items', 'subtotal', 'discount', 'total',
        'coupon_code', 'coupon_type', 'coupon_label',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Číslo objednávky podľa ID, napr. EG-2026-00012
        static::created(function (self $order) {
            if ($order->number === null) {
                $order->number = sprintf('EG-%s-%05d', $order->created_at->format('Y'), $order->id);
                $order->saveQuietly();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function scratchTicket(): HasOne
    {
        return $this->hasOne(ScratchTicket::class);
    }

    public static function eur(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ').' €';
    }
}
