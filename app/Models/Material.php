<?php

namespace App\Models;

use App\Enums\OrderStage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    use HasFactory;

    public const CATEGORIES = ['Hardwood', 'Sheet Goods', 'Hardware', 'Finishing', 'Upholstery'];

    protected $fillable = ['sku', 'name', 'category', 'unit', 'on_hand', 'reorder_level', 'unit_cost'];

    protected function casts(): array
    {
        return ['on_hand' => 'float', 'reorder_level' => 'float', 'unit_cost' => 'float'];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(OrderMaterial::class);
    }

    /**
     * Adds a `reserved_qty` column: quantity held (not yet consumed) by active orders.
     */
    public function scopeWithReserved(Builder $query): void
    {
        $query->withSum(['allocations as reserved_qty' => function (Builder $q) {
            $q->whereNull('consumed_at')
                ->whereHas('order', fn (Builder $o) => $o->whereIn('stage', OrderStage::activeValues()));
        }], 'quantity');
    }

    public function reserved(): float
    {
        return (float) ($this->reserved_qty ?? $this->allocations()
            ->whereNull('consumed_at')
            ->whereHas('order', fn (Builder $o) => $o->whereIn('stage', OrderStage::activeValues()))
            ->sum('quantity'));
    }

    public function available(): float
    {
        return $this->on_hand - $this->reserved();
    }

    /** in_stock | low | stockout */
    public function status(): string
    {
        $free = $this->available();

        return match (true) {
            $free < 0 || $this->on_hand <= 0 => 'stockout',
            $this->on_hand <= $this->reorder_level => 'low',
            default => 'in_stock',
        };
    }

    public function statusLabel(): string
    {
        return ['stockout' => 'Stockout Alert', 'low' => 'Low Stock', 'in_stock' => 'In Stock'][$this->status()];
    }

    public function statusClasses(): string
    {
        return [
            'stockout' => 'bg-error-container text-on-error-container',
            'low' => 'bg-warning-container text-on-warning-container',
            'in_stock' => 'bg-secondary-container text-on-secondary-container',
        ][$this->status()];
    }

    public function formatQty(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 2), '0'), '.').' '.$this->unit;
    }
}
