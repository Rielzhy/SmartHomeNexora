<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    public const MAKS = 20;

    protected $fillable = ['nama', 'ruangan', 'ip', 'batas_suhu', 'batas_jarak', 'siaga'];

    protected function casts(): array
    {
        return [
            'batas_suhu' => 'float',
            'batas_jarak' => 'integer',
            'siaga' => 'boolean',
            'terakhir_terlihat' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    /** Tandai alat baru saja mengirim data (paling sering sekali per menit). */
    public function tandaiTerlihat(): void
    {
        if ($this->terakhir_terlihat === null || $this->terakhir_terlihat->lt(now()->subMinute())) {
            $this->forceFill(['terakhir_terlihat' => now()])->saveQuietly();
        }
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'ruangan' => $this->ruangan,
            'ip' => $this->ip,
            'batas_suhu' => $this->batas_suhu,
            'batas_jarak' => $this->batas_jarak,
            'siaga' => $this->siaga,
            'terakhir_terlihat' => $this->terakhir_terlihat?->toIso8601String(),
        ];
    }
}
