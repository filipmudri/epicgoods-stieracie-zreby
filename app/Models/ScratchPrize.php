<?php

namespace App\Models;

use App\Enums\PrizeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $emoji
 * @property string $name
 * @property PrizeType $type
 * @property string|null $value
 * @property string $probability
 * @property int $position
 */
class ScratchPrize extends Model
{
    use HasFactory;

    protected $fillable = ['emoji', 'name', 'type', 'value', 'probability', 'position'];

    protected function casts(): array
    {
        return [
            'type' => PrizeType::class,
            'value' => 'decimal:2',
            'probability' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * Pravdepodobnosť v stotinách percenta (32.5 % => 3250), aby sa
     * losovanie dalo robiť celočíselne a bez zaokrúhľovacích chýb.
     */
    public function weight(): int
    {
        return (int) round(((float) $this->probability) * 100);
    }

    public function toEditorArray(): array
    {
        return [
            'id' => $this->id,
            'emoji' => $this->emoji,
            'name' => $this->name,
            'type' => $this->type->value,
            'value' => $this->value !== null ? (float) $this->value : null,
            'probability' => (float) $this->probability,
        ];
    }
}
