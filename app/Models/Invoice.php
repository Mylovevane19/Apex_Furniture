<?php

namespace App\Models;

use App\Enums\InvoiceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = ['number', 'order_id', 'type', 'description', 'amount', 'issued_on', 'due_on', 'issued_by'];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'amount' => 'float',
            'issued_on' => 'date',
            'due_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            $invoice->number ??= static::nextNumber();
        });
    }

    public static function nextNumber(): string
    {
        $prefix = 'INV-'.now()->format('Y').'-';
        $last = static::where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_on');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function paid(): float
    {
        return (float) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    public function balance(): float
    {
        return round($this->amount - $this->paid(), 2);
    }

    /** paid | partial | overdue | open */
    public function status(): string
    {
        $balance = $this->balance();

        return match (true) {
            $balance <= 0 => 'paid',
            $this->due_on->isPast() && ! $this->due_on->isToday() => 'overdue',
            $this->paid() > 0 => 'partial',
            default => 'open',
        };
    }

    public function statusLabel(): string
    {
        return [
            'paid' => 'Paid in Full',
            'partial' => 'Balance Due',
            'overdue' => 'Overdue',
            'open' => 'Awaiting Payment',
        ][$this->status()];
    }

    public function statusClasses(): string
    {
        return [
            'paid' => 'bg-success-container text-on-success-container',
            'partial' => 'bg-warning-container text-on-warning-container',
            'overdue' => 'bg-error-container text-on-error-container',
            'open' => 'bg-tertiary-container text-on-tertiary-container',
        ][$this->status()];
    }
}
