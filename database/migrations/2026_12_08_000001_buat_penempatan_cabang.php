<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatan_cabang', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->date('awal_minggu');
            $table->string('kode_cabang', 10);
            $table->unique(['nik', 'awal_minggu']);
            $table->foreign('nik')->references('nik')->on('karyawan')->cascadeOnDelete();
            $table->foreign('kode_cabang')->references('kode_cabang')->on('cabang')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_cabang');
    }
};
