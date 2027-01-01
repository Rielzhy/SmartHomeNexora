<?php

return [
    // Akun pertama bisa mendaftar lewat /daftar. Setelah itu pendaftaran ditutup,
    // kecuali REGISTRATION_OPEN=true. Akun lain bisa dibuat dengan: php artisan pengguna:buat
    'registration_open' => (bool) env('REGISTRATION_OPEN', false),

    // Riwayat kejadian lebih tua dari ini dihapus otomatis (hari).
    'retention_days' => (int) env('EVENTS_RETENTION_DAYS', 30),

    // Data pembacaan sensor lebih tua dari ini dihapus otomatis (hari).
    'readings_retention_days' => (int) env('READINGS_RETENTION_DAYS', 7),
];
