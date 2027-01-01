<?php

namespace App\Http\Controllers;

use App\Services\TelegramNotifier;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TelegramNotifier $telegram): View
    {
        return view('dashboard', [
            'config' => [
                'wa' => $this->waUrl(),
                'tg' => $telegram->configured(),
                'user' => ['nama' => Auth::user()->name, 'email' => Auth::user()->email],
            ],
        ]);
    }

    /** Tautan chat WhatsApp dari WA_NUMBER (mis. 08123... atau 628123...). Null jika kosong. */
    private function waUrl(): ?string
    {
        $nomor = preg_replace('/\D/', '', (string) config('services.whatsapp.number'));

        if ($nomor === '') {
            return null;
        }

        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode('Halo, saya mau bertanya tentang Smart Home Alert. Kendala saya: ');
    }
}
