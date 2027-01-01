<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('pengguna:buat {email} {nama?} {--password=}', function (string $email, ?string $nama = null) {
    $password = $this->option('password') ?: $this->secret('Kata sandi (minimal 8 karakter)');

    if (strlen((string) $password) < 8) {
        $this->error('Kata sandi minimal 8 karakter.');

        return 1;
    }

    if (User::where('email', $email)->exists()) {
        $this->error('Email sudah terdaftar.');

        return 1;
    }

    User::create(['name' => $nama ?: strstr($email, '@', true), 'email' => $email, 'password' => $password]);
    $this->info("Pengguna {$email} dibuat.");

    return 0;
})->purpose('Buat akun pengguna dashboard');
