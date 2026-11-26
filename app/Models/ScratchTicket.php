<?php

namespace App\Models;

use App\Enums\PrizeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $uuid
 * @property int|null $order_id
 * @property bool $is_preview
 * @property PrizeType $prize_type
 * @property string $prize_name
 * @property string $prize_emoji
 * @property string|null $prize_value
 * @property array<int, string> $symbols
 * @property array<int, int>|null $revealed_cells
 * @property string|null $coupon_code
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $revealed_at
 * @property \Illuminate\Support\Carbon|null $coupon_used_at
 * @property int|null $used_on_order_id
 * @property-read Order|null $order
 * @property-read Order|null $usedOnOrder
 */
class ScratchTicket extends Model
{
    public const CELLS = 3;

    protected $fillable = [
        'uuid', 'order_id', 'is_preview', 'prize_type', 'prize_name', 'prize_emoji', 'prize_value',
        'symbols', 'revealed_cells', 'coupon_code', 'expires_at', 'revealed_at',
        'coupon_used_at', 'used_on_order_id',
    ];

    protected $attributes = [
        'is_preview' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_preview' => 'boolean',
            'prize_type' => PrizeType::class,
            'prize_value' => 'decimal:2',
            'symbols' => 'array',
            'revealed_cells' => 'array',
            'expires_at' => 'datetime',
            'revealed_at' => 'datetime',
            'coupon_used_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $ticket) {
            $ticket->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function usedOnOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'used_on_order_id');
    }

    public function isWinning(): bool
    {
        return $this->prize_type->isWinning();
    }

    public function isRevealed(): bool
    {
        return $this->revealed_at !== null;
    }

    public function isCouponUsed(): bool
    {
        return $this->coupon_used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** @return array<int, int> */
    public function revealedCells(): array
    {
        return $this->isRevealed()
            ? range(0, self::CELLS - 1)
            : array_values(array_unique(array_map('intval', $this->revealed_cells ?? [])));
    }

    /** Ľudsky čitateľné číslo žrebu, napr. „0042“. */
    public function number(): string
    {
        return str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Údaje pre stierací pop-up. Výhra a kupón sú súčasťou iba vtedy,
     * keď je žreb už celý zotretý.
     */
    public function toCardArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'number' => $this->number(),
            'symbols' => $this->symbols,
            'is_preview' => $this->is_preview,
            'revealed_cells' => $this->revealedCells(),
            'progress_url' => route('scratch.tickets.progress', $this),
            'reveal_url' => route('scratch.tickets.reveal', $this),
            'result' => $this->isRevealed() ? $this->toResultArray() : null,
        ];
    }

    /** Výsledok, ktorý sa vydá až po zotretí žrebu. */
    public function toResultArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'number' => $this->number(),
            'won' => $this->isWinning(),
            'type' => $this->prize_type->value,
            'name' => $this->prize_name,
            'emoji' => $this->prize_emoji,
            'value' => $this->prize_value !== null ? (float) $this->prize_value : null,
            'coupon_code' => $this->coupon_code,
            'coupon_used' => $this->isCouponUsed(),
            'is_preview' => $this->is_preview,
            'order_number' => $this->order?->number,
            'apply_url' => $this->coupon_code && ! $this->is_preview && ! $this->isCouponUsed()
                ? route('checkout.create', ['kupon' => $this->coupon_code])
                : null,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'expires_at_human' => $this->expires_at?->format('j. n. Y'),
            'revealed_at' => $this->revealed_at?->toIso8601String(),
        ];
    }
}
