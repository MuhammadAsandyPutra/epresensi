<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skema_tunjangan', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->char('berlaku_mulai', 7); // Y-m
            $table->string('jenis', 20);
            $table->unsignedInteger('nominal')->default(0); // tambahan atau tetap per bulan
            $table->timestamps();
            $table->unique(['nik', 'berlaku_mulai']);
        });
        Schema::table('karyawan', function (Blueprint $table) {
            // Bulan terakhir akun aktif (Y-m). Nominal bulanan berhenti setelah bulan ini.
            $table->char('nonaktif_bulan', 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->dropColumn('nonaktif_bulan');
        });
        Schema::dropIfExists('skema_tunjangan');
    }
};
