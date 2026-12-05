<?php

namespace App\Models;

use App\Enums\OrderStage;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'client_id', 'product_line_id', 'sales_manager_id', 'designer_id', 'craftsman_id',
        'title', 'specifications', 'quantity', 'estimated_hours', 'contract_value',
        'requested_delivery_date', 'stage', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => OrderStage::class,
            'requested_delivery_date' => 'date',
            'delivered_at' => 'datetime',
            'contract_value' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= static::nextReference();
        });
    }

    /** APX-YYYY-NNN, sequential within the year. */
    public static function nextReference(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "APX-{$year}-";
        $last = static::where('reference', 'like', $prefix.'%')->orderByDesc('reference')->value('reference');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function productLine(): BelongsTo
    {
        return $this->belongsTo(ProductLine::class);
    }

    public function salesManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_manager_id');
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function craftsman(): BelongsTo
    {
        return $this->belongsTo(User::class, 'craftsman_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(OrderMaterial::class);
    }

    public function schedule(): HasOne
    {
        return $this->hasOne(ProductionSchedule::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(DesignRevision::class)->orderByDesc('revision');
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(DesignRevision::class)->latestOfMany('revision');
    }

    public function stageUpdates(): HasMany
    {
        return $this->hasMany(StageUpdate::class)->latest()->orderByDesc('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('stage', OrderStage::activeValues());
    }

    /** Restrict a query to the orders a user is allowed to see. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match ($user->role) {
            Role::Designer => $query->where('designer_id', $user->id),
            Role::Craftsman => $query->where('craftsman_id', $user->id),
            Role::Client => $query->where('client_id', $user->client_id ?? 0),
            default => null,
        };
    }

    public function invoicedTotal(): float
    {
        return (float) $this->invoices()->sum('amount');
    }

    public function paidTotal(): float
    {
        return (float) Payment::whereIn('invoice_id', $this->invoices()->select('id'))->sum('amount');
    }

    public function uninvoiced(): float
    {
        return round($this->contract_value - $this->invoicedTotal(), 2);
    }

    public function isOverdue(): bool
    {
        return $this->stage !== OrderStage::Delivered
            && $this->stage !== OrderStage::ReadyForDelivery
            && $this->requested_delivery_date->isPast();
    }
}
