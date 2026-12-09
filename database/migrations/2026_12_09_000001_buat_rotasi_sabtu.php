<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rotasi_sabtu', function (Blueprint $t) {
            $t->date('mulai')->primary();
            $t->char('kelompok_awal', 1);
            $t->char('kode_jam_kerja', 4);
            $t->foreign('kode_jam_kerja')->references('kode_jam_kerja')->on('jam_kerja')->restrictOnDelete();
            $t->json('anggota');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rotasi_sabtu');
    }
};
