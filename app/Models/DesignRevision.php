<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignRevision extends Model
{
    protected $fillable = [
        'order_id', 'revision', 'summary', 'dimensions', 'joinery_finish', 'hardware',
        'file_path', 'file_name', 'file_mime', 'uploaded_by', 'approved_by_name', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPreviewable(): bool
    {
        return $this->file_path && str_starts_with((string) $this->file_mime, 'image/');
    }
}
