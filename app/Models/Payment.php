<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['receipt_number', 'invoice_id', 'amount', 'method', 'reference', 'paid_on', 'recorded_by'];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'amount' => 'float', 'paid_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            $payment->receipt_number ??= static::nextReceiptNumber();
        });
    }

    public static function nextReceiptNumber(): string
    {
        $prefix = 'RCPT-'.now()->format('Y').'-';
        $last = static::where('receipt_number', 'like', $prefix.'%')->orderByDesc('receipt_number')->value('receipt_number');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
