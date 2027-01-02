<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    public const MAKS = 30;

    protected $fillable = ['nama', 'hubungan', 'telegram_chat_id', 'whatsapp', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** Nomor WA dinormalkan ke format 628xxx (hanya angka). */
    public static function normalWa(?string $nomor): ?string
    {
        $n = preg_replace('/\D/', '', (string) $nomor);

        if ($n === '') {
            return null;
        }

        return str_starts_with($n, '0') ? '62'.substr($n, 1) : $n;
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'hubungan' => $this->hubungan,
            'telegram_chat_id' => $this->telegram_chat_id,
            'whatsapp' => $this->whatsapp,
            'wa_url' => $this->whatsapp ? 'https://wa.me/'.$this->whatsapp : null,
            'aktif' => $this->aktif,
        ];
    }
}
