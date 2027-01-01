<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim pesan lewat bot Telegram. Token dan Chat ID hanya dibaca dari .env.
 */
class TelegramNotifier
{
    public const TERKIRIM = 'terkirim';
    public const DITAHAN = 'ditahan';
    public const NONAKTIF = 'nonaktif';
    public const GAGAL = 'gagal';
    public const TIDAK_PERLU = 'tidak-perlu';

    public function configured(): bool
    {
        return (string) config('services.telegram.bot_token') !== '' && $this->chatIds() !== [];
    }

    /** Dipanggil untuk setiap kejadian alarm. Pesan sejenis ditahan selama masa jeda. */
    public function alarm(Event $event): string
    {
        if (! $this->configured()) {
            return self::NONAKTIF;
        }

        $kunci = 'telegram:alarm:'.$event->status;
        $jeda = max(0, (int) config('services.telegram.cooldown'));

        // Cache::add atomik: hanya satu permintaan yang lolos per masa jeda.
        if ($jeda > 0 && ! Cache::add($kunci, true, now()->addSeconds($jeda))) {
            return self::DITAHAN;
        }

        if ($this->kirim($this->teksAlarm($event))) {
            return self::TERKIRIM;
        }

        Cache::forget($kunci); // gagal: biarkan kejadian berikutnya mencoba lagi
        return self::GAGAL;
    }

    public function test(): string
    {
        if (! $this->configured()) {
            return self::NONAKTIF;
        }

        return $this->kirim("✅ Tes Smart Home Alert\nBot Telegram terhubung dengan benar.")
            ? self::TERKIRIM
            : self::GAGAL;
    }

    private function teksAlarm(Event $event): string
    {
        $suhu = $event->suhu === null ? '-' : number_format($event->suhu, 1).' °C';
        $jarak = $event->jarak === null ? '-' : round($event->jarak).' cm';
        $lokasi = $event->device ? "\nPerangkat: ".trim($event->device->nama.($event->device->ruangan ? ' ('.$event->device->ruangan.')' : '')) : '';

        return match ($event->status) {
            'SUHU TINGGI' => "🚨 SUHU TINGGI\nSuhu {$suhu}. Periksa kondisi rumah sekarang.\nJarak sensor: {$jarak}{$lokasi}",
            'GERAKAN' => "🚨 GERAKAN TERDETEKSI\nJarak objek {$jarak} dari sensor.\nSuhu: {$suhu}{$lokasi}",
            default => "Smart Home Alert: {$event->status}",
        };
    }

    /** @return string[] */
    private function chatIds(): array
    {
        $daftar = array_map('trim', explode(',', (string) config('services.telegram.chat_id')));
        // Penerima tambahan: kontak aktif yang punya Chat ID Telegram.
        $daftar = array_merge($daftar, Contact::query()->where('aktif', true)
            ->whereNotNull('telegram_chat_id')->pluck('telegram_chat_id')->all());

        return array_values(array_unique(array_filter($daftar, fn ($id) => preg_match('/^-?\d{1,20}$/', (string) $id) === 1)));
    }

    private function kirim(string $teks): bool
    {
        $token = (string) config('services.telegram.bot_token');
        $berhasil = false;

        foreach ($this->chatIds() as $chatId) {
            try {
                Http::timeout(5)->asJson()
                    ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => $teks,
                    ])->throw();
                $berhasil = true;
            } catch (Throwable $e) {
                // Jangan log pesan exception: URL-nya memuat token bot.
                Log::warning('Notifikasi Telegram gagal', ['error' => $e::class]);
            }
        }

        return $berhasil;
    }
}
