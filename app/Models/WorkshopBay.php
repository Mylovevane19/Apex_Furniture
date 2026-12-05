<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkshopBay extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'lead_craftsman_id', 'daily_capacity_hours'];

    public function leadCraftsman(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_craftsman_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ProductionSchedule::class);
    }

    public function label(): string
    {
        return "Bay {$this->code} • {$this->name}";
    }
}
