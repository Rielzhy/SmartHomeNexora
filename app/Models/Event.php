<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    public const STATUSES = ['AMAN', 'WASPADA', 'SUHU TINGGI', 'GERAKAN'];
    public const ALARMS = ['SUHU TINGGI', 'GERAKAN'];

    public const UPDATED_AT = null;

    protected $fillable = ['status', 'suhu', 'lembap', 'jarak', 'device_id'];

    protected function casts(): array
    {
        return [
            'suhu' => 'float',
            'lembap' => 'integer',
            'jarak' => 'float',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function isAlarm(): bool
    {
        return in_array($this->status, self::ALARMS, true);
    }

    /** Bentuk yang dibaca dashboard. */
    public function toApi(): array
    {
        return [
            'waktu' => $this->created_at?->toIso8601String(),
            'status' => $this->status,
            'suhu' => $this->suhu,
            'lembap' => $this->lembap,
            'jarak' => $this->jarak,
            'device_id' => $this->device_id,
        ];
    }
}
