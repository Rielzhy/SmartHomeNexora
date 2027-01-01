<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('ruangan', 80)->nullable();
            $table->string('ip', 100)->nullable();
            $table->decimal('batas_suhu', 4, 1)->default(45);
            $table->unsignedSmallInteger('batas_jarak')->default(30);
            $table->boolean('siaga')->default(true);
            $table->timestamp('terakhir_terlihat')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE devices ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
