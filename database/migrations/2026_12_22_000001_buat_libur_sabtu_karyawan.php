<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libur_sabtu_karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->date('tanggal');
            $table->string('alasan', 500);
            $table->unsignedBigInteger('dibuat_oleh');
            // Satu baris aktif per karyawan dan tanggal. NULL menyimpan riwayat yang dibatalkan.
            $table->boolean('aktif')->nullable()->default(true);
            $table->unsignedBigInteger('dibatalkan_oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 500)->nullable();
            $table->timestamps();
            $table->unique(['nik', 'tanggal', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libur_sabtu_karyawan');
    }
};
