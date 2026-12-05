<?php

namespace App\Models;

use App\Enums\OrderStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageUpdate extends Model
{
    protected $fillable = ['order_id', 'user_id', 'from_stage', 'to_stage', 'note'];

    protected function casts(): array
    {
        return ['from_stage' => OrderStage::class, 'to_stage' => OrderStage::class];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
