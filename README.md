<div align="center">

# Smart Home Alert

**Pantau rumah, di mana saja.**<br>
Dashboard Laravel untuk memantau suhu dan gerakan dari ESP32/ESP8266.

 **[Smart Home Alert](https://smarthomelaert.netlify.app/)**

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Supabase](https://img.shields.io/badge/Supabase-3FCF8E?style=flat-square&logo=supabase&logoColor=white)
![Telegram](https://img.shields.io/badge/Telegram_Bot-26A5E4?style=flat-square&logo=telegram&logoColor=white)

</div>

## Anggota Kelompok

1. Cintya Siti Febriani
2. Firas Melani
3. Muhamad Turmuzi
4. Muhammad Najriel Ramdhani
5. Muhammad Zaky Rizqiansyah
6. Nida Nuraziza

---

Dashboard web untuk memantau suhu dan gerakan dari alat ESP lewat IP, dengan:

- **Database**: riwayat kejadian disimpan di PostgreSQL (Supabase)
- **Bot Telegram**: alarm dikirim ke Telegram dari server
- **Chat WhatsApp**: tombol chat di tab Bantuan (nomor dari `.env`)
- **Kata sandi dashboard**: satu kata sandi dari `.env`

## Cara kerja

```
ESP32 --(Wi-Fi lokal, IP)--> browser (dashboard) --(POST /api/events)--> Laravel --> Supabase
                                                                           |
                                                                           +--> Telegram (alarm)
```

Browser yang membaca ESP (`http://IP-ESP/data`) lalu meneruskan **perubahan status** ke Laravel.
Artinya data hanya tersimpan dan Telegram hanya terkirim **selama dashboard terbuka dan terhubung ke alat**.
Alarm tetap berbunyi di buzzer alat walau dashboard tertutup.

## Menjalankan di laptop

Butuh PHP 8.4.1 atau lebih baru (mengikuti `composer.lock`) dengan ekstensi `pdo_pgsql`, plus Composer.

```
composer install
cp .env.example .env
php artisan key:generate
```

Isi `.env` (lihat tabel di bawah), lalu:

```
php artisan migrate
php artisan serve
```

Buka http://127.0.0.1:8000, klik **Daftar** untuk membuat akun pertama (email + kata sandi), lalu tambahkan alat di **Pengaturan > Perangkat** atau isi IP ESP langsung di Beranda dan klik **Hubungkan**.
Tombol **Demo** mencoba dashboard tanpa alat (data contoh, tidak disimpan).

## Isi `.env`

| Variabel | Fungsi |
|---|---|
| `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` | Supabase: tombol **Connect** > **Session pooler**. `DB_DATABASE=postgres`, `DB_SSLMODE=require` |
| `DB_SCHEMA` | Schema Laravel (bawaan `public`). Jika schema `public` sudah berisi tabel dari aplikasi lain, buat schema `laravel` di SQL Editor, lalu set `DB_SCHEMA=laravel` agar tabel lama tidak tertimpa. |
| `REGISTRATION_OPEN` | `false` (bawaan): hanya akun pertama yang bisa mendaftar. `true` membuka pendaftaran untuk semua orang. Akun lain bisa dibuat lewat `php artisan pengguna:buat email@contoh.com "Nama"` |
| `WA_NUMBER` | Nomor WhatsApp tim, `628xxxxxxxxxx` (atau `08xxxxxxxxxx`) |
| `TELEGRAM_BOT_TOKEN` | Token dari @BotFather. **Rahasia** |
| `TELEGRAM_CHAT_ID` | Chat ID penerima. Beberapa penerima dipisah koma: `123456789,987654321` |
| `TELEGRAM_COOLDOWN` | Jeda minimal antar pesan alarm sejenis, detik (bawaan 120) |
| `EVENTS_RETENTION_DAYS` | Riwayat kejadian lebih tua dari ini dihapus otomatis (bawaan 30) |
| `READINGS_RETENTION_DAYS` | Data pembacaan sensor untuk grafik riwayat suhu, dihapus otomatis (bawaan 7) |

### Membuat bot Telegram
1. Di Telegram, chat **@BotFather**, kirim `/newbot`, ikuti langkahnya, salin token.
2. Buka bot barumu, tekan **Start**, kirim pesan apa saja.
3. Buka `https://api.telegram.org/bot<TOKEN>/getUpdates` di browser, cari `"chat":{"id":123456789`. Angka itu Chat ID.
4. Isi keduanya di `.env`, lalu di dashboard buka **Pengaturan** > **Kirim pesan tes**.

Setiap anggota yang ingin menerima alarm harus menekan **Start** di bot. Chat ID-nya bisa ditambahkan ke `TELEGRAM_CHAT_ID` atau, lebih mudah, lewat **Pengaturan > Kontak** (kontak aktif ikut menerima alarm).

## Firmware alat

Folder `firmware/SmartHomeAlert/`. Isi Wi-Fi di `config.h`, upload `SmartHomeAlert.ino`, catat IP di Serial Monitor.
**Biarkan Telegram di `config.h` kosong** karena server Laravel sudah mengirim notifikasi (kalau tidak, pesan masuk dobel).

| Komponen | ESP32 | ESP8266 |
|---|---|---|
| DHT22 data | GPIO4 | D2 |
| HC-SR04 TRIG | GPIO5 | D5 |
| HC-SR04 ECHO (lewat pembagi tegangan 1k+2k) | GPIO18 | D6 |
| Buzzer aktif | GPIO19 | D7 |

## Deploy ke Render (Docker)

1. Push proyek ini ke GitHub (`.env` dan `config.h` sudah ada di `.gitignore`).
2. Render > New > Blueprint, pilih repo. `render.yaml` sudah menyiapkan variabelnya.
3. Isi variabel yang bertanda "sync: false": `APP_KEY` (jalankan `php artisan key:generate --show`), `APP_URL`, `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `WA_NUMBER`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`.
4. Saat start, container menjalankan `php artisan migrate --force` ke Supabase.

Jika proyek Supabase sudah punya tabel dari aplikasi lain, buat schema terpisah sekali lewat SQL Editor sebelum deploy:

```sql
create schema if not exists laravel authorization postgres;
```

Blueprint mengatur `DB_SCHEMA=laravel`, jadi migrasi Laravel berjalan di schema tersebut dan tidak mengubah tabel lama di `public`.

Halaman dari Render berupa https, sedangkan ESP berupa http. Chrome/Edge terbaru akan meminta izin "jaringan lokal" saat pertama kali **Hubungkan**, klik Izinkan.
Laravel tidak bisa dijalankan di Netlify (hanya untuk situs statis).

## Keamanan

- Jangan pernah commit `.env` atau `config.h`. Kalau token bot pernah terlanjur bocor, buka @BotFather, kirim `/revoke`, lalu pakai token baru.
- Semua tabel memakai Row Level Security di Supabase, jadi tidak bisa dibaca lewat Data API publik. Laravel tetap bisa karena terhubung sebagai pemilik tabel.
- Login dan pendaftaran dibatasi 5 percobaan per menit. Pendaftaran otomatis tertutup setelah akun pertama dibuat.
- Proyek belajar, bukan pengganti detektor asap atau alarm kebakaran bersertifikat.

## Test

`tests/Feature/DashboardTest.php` berisi skenario test (login, API, Telegram dengan `Http::fake`, WhatsApp). Jalankan dengan `php artisan test`.

## Tampilan

Desain mengikuti file Figma "Smart Home Alert" (sidebar di desktop, menu bawah di HP): Beranda, Pemantauan, Peringatan, Pengaturan, plus halaman Statistik dan Bantuan. Foto rumah dan logo ada di `public/img/` (ganti `rumah.jpg` untuk foto lain). Mode gelap bisa dipilih di Pengaturan > Tema.

## Database

`php artisan migrate` membuat tabel berikut (di Supabase juga mengaktifkan RLS):

| Tabel | Isi |
|---|---|
| `users` | Akun login (email + kata sandi ter-hash) |
| `devices` | Perangkat ESP: nama, ruangan, IP, batas alarm, terakhir terlihat |
| `contacts` | Penerima peringatan: Chat ID Telegram, nomor WhatsApp, aktif atau tidak |
| `readings` | Pembacaan sensor tiap 30 detik (grafik riwayat suhu), dibersihkan otomatis |
| `events` | Riwayat kejadian (AMAN, WASPADA, SUHU TINGGI, GERAKAN), terkait ke perangkat |

Perangkat dan kontak dikelola dari **Pengaturan > Perangkat** dan **Pengaturan > Kontak**.
