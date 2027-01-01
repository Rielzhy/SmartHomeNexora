<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reading extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['device_id', 'suhu', 'lembap', 'jarak'];

    protected function casts(): array
    {
        return ['suhu' => 'float', 'lembap' => 'integer', 'jarak' => 'float'];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
