<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->index();
            $table->decimal('suhu', 5, 1)->nullable();
            $table->unsignedSmallInteger('lembap')->nullable();
            $table->decimal('jarak', 6, 1)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Supabase membuka schema "public" lewat Data API. Dengan RLS aktif tanpa policy,
        // tabel tidak bisa dibaca/ditulis lewat API itu. Laravel tetap bisa karena
        // terhubung sebagai pemilik tabel.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE events ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE migrations ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
