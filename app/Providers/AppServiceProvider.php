<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Dashboard mengirim kejadian paling cepat tiap beberapa detik; 120/menit sudah longgar.
        RateLimiter::for('events', fn (Request $request) => Limit::perMinute(120)
            ->by($request->hasSession() ? $request->session()->getId() : (string) $request->ip()));
    }
}
