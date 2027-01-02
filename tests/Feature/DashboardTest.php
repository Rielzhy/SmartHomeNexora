<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Device;
use App\Models\Event;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'dashboard.registration_open' => false,
            'services.telegram.bot_token' => 'TOKEN123',
            'services.telegram.chat_id' => '111,222',
            'services.telegram.cooldown' => 120,
            'services.whatsapp.number' => '0812-3456-789',
        ]);
    }

    private function masuk(): static
    {
        $user = User::firstOrCreate(['email' => 'a@contoh.com'], ['name' => 'Andi', 'password' => 'rahasia-panjang']);

        return $this->actingAs($user);
    }

    // ---------- gerbang kata sandi ----------

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_api_menjawab_401_json_untuk_tamu(): void
    {
        $this->getJson('/api/events')->assertStatus(401);
        $this->getJson('/api/devices')->assertStatus(401);
        $this->getJson('/api/contacts')->assertStatus(401);
        $this->postJson('/api/readings', ['suhu' => 20])->assertStatus(401);
        $this->postJson('/api/events', ['status' => 'AMAN'])->assertStatus(401);
        $this->postJson('/api/telegram/test')->assertStatus(401);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_login_salah_ditolak_dan_benar_diterima(): void
    {
        User::create(['name' => 'Andi', 'email' => 'a@contoh.com', 'password' => 'rahasia-panjang']);

        $this->from('/login')->post('/login', ['email' => 'a@contoh.com', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@contoh.com', 'password' => 'rahasia-panjang'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->get('/')->assertOk();
    }

    public function test_akun_pertama_bisa_daftar_lalu_pendaftaran_ditutup(): void
    {
        $this->get('/daftar')->assertOk();
        $this->post('/daftar', ['name' => 'Andi', 'email' => 'a@contoh.com', 'password' => 'sandi-panjang', 'password_confirmation' => 'sandi-panjang'])
            ->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertNotSame('sandi-panjang', User::first()->password);

        $this->post('/logout');
        $this->get('/daftar')->assertRedirect('/login');
        $this->post('/daftar', ['name' => 'Budi', 'email' => 'b@contoh.com', 'password' => 'sandi-panjang', 'password_confirmation' => 'sandi-panjang'])
            ->assertRedirect('/login');
        $this->assertDatabaseCount('users', 1);

        config(['dashboard.registration_open' => true]);
        $this->get('/daftar')->assertOk();
    }

    public function test_pendaftaran_memvalidasi_data(): void
    {
        $this->from('/daftar')->post('/daftar', ['name' => 'A', 'email' => 'bukan-email', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_logout_menghapus_sesi(): void
    {
        $this->masuk()->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    // ---------- riwayat ----------

    public function test_kejadian_aman_disimpan_tanpa_telegram(): void
    {
        Http::fake();

        $this->masuk()->postJson('/api/events', ['status' => 'AMAN', 'suhu' => 29.5, 'lembap' => 60.4, 'jarak' => 150])
            ->assertCreated()->assertJson(['telegram' => 'tidak-perlu']);

        $this->assertDatabaseHas('events', ['status' => 'AMAN', 'lembap' => 60]);
        Http::assertNothingSent();
    }

    public function test_data_tidak_valid_ditolak(): void
    {
        $this->masuk();
        $this->postJson('/api/events', ['status' => 'KEBAKARAN'])->assertStatus(422);
        $this->postJson('/api/events', ['status' => 'AMAN', 'suhu' => 900])->assertStatus(422);
        $this->postJson('/api/events', ['status' => 'AMAN', 'lembap' => 'abc'])->assertStatus(422);
        $this->postJson('/api/events', [])->assertStatus(422);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_riwayat_terbaru_di_atas_dan_bisa_disaring(): void
    {
        Event::create(['status' => 'AMAN', 'suhu' => 28]);
        Event::create(['status' => 'GERAKAN', 'jarak' => 12]);
        Event::create(['status' => 'AMAN', 'suhu' => 30]);

        $semua = $this->masuk()->getJson('/api/events')->assertOk()->json();
        $this->assertCount(3, $semua);
        $this->assertEquals(30, $semua[0]['suhu']);

        $gerak = $this->masuk()->getJson('/api/events?status=GERAKAN')->json();
        $this->assertCount(1, $gerak);
        $this->assertEquals(12, $gerak[0]['jarak']);

        $this->masuk()->getJson('/api/events?status=ngawur')->assertStatus(422);
        $this->masuk()->getJson('/api/events?limit=2')->assertJsonCount(2);
    }

    public function test_hapus_riwayat(): void
    {
        Event::create(['status' => 'AMAN']);
        Event::create(['status' => 'AMAN']);

        $this->masuk()->deleteJson('/api/events')->assertOk()->assertJson(['dihapus' => 2]);
        $this->assertDatabaseCount('events', 0);
    }

    // ---------- Telegram ----------

    public function test_alarm_mengirim_telegram_ke_semua_chat_lalu_ditahan(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 52.3, 'jarak' => 150])
            ->assertCreated()->assertJson(['telegram' => 'terkirim']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/botTOKEN123/sendMessage')
            && $r['chat_id'] === '111' && str_contains($r['text'], '52.3'));
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '222');

        // alarm sejenis dalam masa jeda ditahan, tapi tetap tersimpan di riwayat
        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 53])
            ->assertCreated()->assertJson(['telegram' => 'ditahan']);
        Http::assertSentCount(2);
        $this->assertDatabaseCount('events', 2);

        // alarm jenis lain punya masa jeda sendiri
        $this->masuk()->postJson('/api/events', ['status' => 'GERAKAN', 'jarak' => 12])
            ->assertJson(['telegram' => 'terkirim']);
        Http::assertSentCount(4);
    }

    public function test_tanpa_konfigurasi_telegram_alarm_tetap_tersimpan(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => '']);

        $this->masuk()->postJson('/api/events', ['status' => 'GERAKAN', 'jarak' => 10])
            ->assertCreated()->assertJson(['telegram' => 'nonaktif']);
        Http::assertNothingSent();
        $this->assertDatabaseCount('events', 1);
    }

    public function test_telegram_gagal_tidak_mengunci_masa_jeda(): void
    {
        $responses = Http::sequence()
            ->push(['ok' => false], 500)
            ->push(['ok' => false], 500)
            ->push(['ok' => true])
            ->push(['ok' => true]);
        Http::fake(['api.telegram.org/*' => $responses]);

        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 60])
            ->assertCreated()->assertJson(['telegram' => 'gagal']);

        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 60])
            ->assertJson(['telegram' => 'terkirim']);
    }

    public function test_log_kegagalan_tidak_memuat_token(): void
    {
        Log::spy();
        Http::fake(fn () => throw new ConnectionException('gagal di https://api.telegram.org/botTOKEN123/sendMessage'));

        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 60])
            ->assertCreated()->assertJson(['telegram' => 'gagal']);

        Log::shouldHaveReceived('warning')->withArgs(fn ($pesan, $konteks = []) => ! str_contains($pesan.json_encode($konteks), 'TOKEN123'));
    }

    public function test_chat_id_tidak_valid_diabaikan(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.chat_id' => '111, ../etc/passwd ,abc']);

        $this->masuk()->postJson('/api/telegram/test')->assertJson(['hasil' => 'terkirim']);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '111');
    }

    public function test_tombol_tes_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $this->masuk()->postJson('/api/telegram/test')->assertOk()->assertJson(['hasil' => 'terkirim']);

        config(['services.telegram.chat_id' => '']);
        $this->masuk()->postJson('/api/telegram/test')->assertJson(['hasil' => 'nonaktif']);
    }

    // ---------- perangkat ----------

    public function test_crud_perangkat_dan_validasi(): void
    {
        $this->masuk();
        $id = $this->postJson('/api/devices', ['nama' => 'ESP Dapur', 'ruangan' => 'Dapur', 'ip' => '192.168.1.25'])
            ->assertCreated()->assertJson(['nama' => 'ESP Dapur', 'batas_suhu' => 45, 'siaga' => true])->json('id');

        $this->postJson('/api/devices', ['nama' => 'X', 'ip' => 'http://jahat/<script>'])->assertStatus(422);
        $this->postJson('/api/devices', ['ruangan' => 'tanpa nama'])->assertStatus(422);

        $this->putJson("/api/devices/$id", ['nama' => 'ESP Dapur', 'ip' => '', 'batas_suhu' => 50, 'batas_jarak' => 20, 'siaga' => false])
            ->assertOk()->assertJson(['ip' => null, 'batas_suhu' => 50, 'siaga' => false]);

        $this->getJson('/api/devices')->assertJsonCount(1);
        $this->deleteJson("/api/devices/$id")->assertOk();
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_kejadian_dan_pembacaan_terkait_perangkat(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $d = Device::create(['nama' => 'ESP Dapur', 'ruangan' => 'Dapur']);

        $this->masuk()->postJson('/api/events', ['status' => 'SUHU TINGGI', 'suhu' => 55, 'device_id' => $d->id])->assertCreated();
        $this->assertDatabaseHas('events', ['device_id' => $d->id]);
        Http::assertSent(fn (Request $r) => str_contains($r['text'], 'ESP Dapur (Dapur)'));
        $this->assertNotNull($d->refresh()->terakhir_terlihat);

        $this->postJson('/api/events', ['status' => 'AMAN', 'device_id' => 9999])->assertStatus(422);

        $this->deleteJson("/api/devices/{$d->id}");
        $this->assertDatabaseHas('events', ['device_id' => null]); // riwayat tetap ada
    }

    // ---------- kontak ----------

    public function test_crud_kontak_dan_normalisasi_wa(): void
    {
        $this->masuk();
        $r = $this->postJson('/api/contacts', ['nama' => 'Siti Santoso', 'hubungan' => 'Ibu', 'whatsapp' => '0812-3456-789', 'telegram_chat_id' => '555'])
            ->assertCreated()->assertJson(['hubungan' => 'Ibu', 'whatsapp' => '628123456789', 'wa_url' => 'https://wa.me/628123456789', 'aktif' => true]);

        $this->postJson('/api/contacts', ['nama' => 'Kosong'])->assertStatus(422);
        $this->postJson('/api/contacts', ['nama' => 'Salah', 'telegram_chat_id' => 'abc'])->assertStatus(422);
        $this->postJson('/api/contacts', ['nama' => 'Salah', 'whatsapp' => '12'])->assertStatus(422);

        $id = $r->json('id');
        $this->putJson("/api/contacts/$id", ['nama' => 'Ibu', 'hubungan' => 'Keluarga', 'whatsapp' => '628123456789', 'aktif' => false])
            ->assertJson(['hubungan' => 'Keluarga', 'aktif' => false]);
        $this->deleteJson("/api/contacts/$id")->assertOk();
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_dashboard_menampilkan_kontak_darurat_dan_tombol_panggilan(): void
    {
        $this->masuk()->get('/')
            ->assertOk()
            ->assertSee('Kontak Darurat')
            ->assertSee('Pemadam Kebakaran')
            ->assertSee('tel:113')
            ->assertSee('Kontak pribadi')
            ->assertSee('Hubungan');
    }

    public function test_kontak_aktif_ikut_menerima_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        Contact::create(['nama' => 'Ibu', 'telegram_chat_id' => '333']);
        Contact::create(['nama' => 'Ayah', 'telegram_chat_id' => '444', 'aktif' => false]);
        Contact::create(['nama' => 'Hanya WA', 'whatsapp' => '628111']);
        Contact::create(['nama' => 'Ganda', 'telegram_chat_id' => '111']); // sama dengan .env, tidak dobel

        $this->masuk()->postJson('/api/telegram/test')->assertJson(['hasil' => 'terkirim']);
        Http::assertSentCount(3); // 111, 222 dari .env + 333
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '333');
        Http::assertNotSent(fn (Request $r) => $r['chat_id'] === '444');
    }

    // ---------- pembacaan sensor ----------

    public function test_pembacaan_disimpan_dan_dirata_ratakan(): void
    {
        $this->masuk();
        $this->postJson('/api/readings', ['suhu' => 28.0, 'lembap' => 60, 'jarak' => 100])->assertCreated();
        $this->postJson('/api/readings', ['suhu' => 30.0, 'lembap' => 62, 'jarak' => 120])->assertCreated();
        $this->postJson('/api/readings', ['suhu' => 900])->assertStatus(422);
        $this->assertDatabaseCount('readings', 2);

        $lama = Reading::create(['suhu' => 99]);
        $lama->forceFill(['created_at' => now()->subDays(3)])->save();

        $l = $this->getJson('/api/readings?jam=24')->assertOk()->json();
        $this->assertCount(1, $l);
        $this->assertEquals(29, $l[0]['suhu']);
        $this->assertEquals(30, $l[0]['suhu_maks']);

        $this->getJson('/api/readings?jam=9999')->assertStatus(422);
    }

    // ---------- halaman dashboard ----------

    public function test_dashboard_memuat_tautan_whatsapp_tanpa_membocorkan_token(): void
    {
        $this->masuk()->get('/')->assertOk()
            ->assertSee('wa.me\/628123456789?text=', false) // @json meng-escape slash
            ->assertDontSee('TOKEN123')
            ->assertSee('Smart Home Alert');
    }

    public function test_dashboard_tanpa_nomor_whatsapp(): void
    {
        config(['services.whatsapp.number' => '']);

        $this->masuk()->get('/')->assertOk()
            ->assertSee('"wa":null', false)
            ->assertSee('Nomor WhatsApp belum diisi');
    }

    public function test_dashboard_tidak_memuat_script_intro_lama(): void
    {
        $this->masuk()->get('/')->assertOk()->assertDontSee('design.js');
    }
}
