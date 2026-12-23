<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pencairan_tunjangan', function (Blueprint $t) {
            $t->id();
            $t->string('nik', 20);
            $t->char('bulan', 7);
            $t->index(['nik', 'bulan']);
            $t->json('identitas');
            $t->date('mulai');
            $t->date('sampai');
            $t->unsignedInteger('makan');
            $t->unsignedInteger('transport');
            $t->string('status', 16);
            $t->unsignedBigInteger('dibuat_oleh');
            $t->string('petugas');
            $t->unsignedBigInteger('diproses_oleh')->nullable();
            $t->timestamp('diproses_pada')->nullable();
            $t->string('referensi', 100)->nullable();
            $t->string('alasan_batal', 300)->nullable();
            $t->timestamps();
        });
        Schema::create('hari_pencairan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pencairan_id')->constrained('pencairan_tunjangan');
            $t->string('nik', 20);
            $t->date('tanggal');
            // NULL saat dibatalkan. Formulir yang dibayar tetap mengunci tanggalnya.
            $t->boolean('aktif')->nullable()->default(true);
            $t->unique(['nik', 'tanggal', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_pencairan');
        Schema::dropIfExists('pencairan_tunjangan');
    }
};
