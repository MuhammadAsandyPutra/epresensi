<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabang_tambahan_karyawan', function (Blueprint $table) {
            $table->string('nik', 20);
            $table->string('kode_cabang', 10);
            $table->primary(['nik', 'kode_cabang']);
            $table->foreign('nik')->references('nik')->on('karyawan')->cascadeOnDelete();
            $table->foreign('kode_cabang')->references('kode_cabang')->on('cabang')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cabang_tambahan_karyawan');
    }
};
