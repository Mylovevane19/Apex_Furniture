<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductLine extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon', 'description', 'active_skus', 'avg_workshop_days', 'base_price', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'base_price' => 'decimal:2'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
