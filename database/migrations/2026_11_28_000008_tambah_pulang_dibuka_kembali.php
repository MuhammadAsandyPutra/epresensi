<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jejak "presensi pulang dibuka kembali" oleh Direksi (salah tekan): siapa, kapan, dan catatannya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $t) {
            if (! Schema::hasColumn('presensi', 'pulang_dibuka_oleh')) {
                $t->unsignedBigInteger('pulang_dibuka_oleh')->nullable();
            }
            if (! Schema::hasColumn('presensi', 'pulang_dibuka_pada')) {
                $t->timestamp('pulang_dibuka_pada')->nullable();
            }
            if (! Schema::hasColumn('presensi', 'pulang_dibuka_catatan')) {
                $t->string('pulang_dibuka_catatan', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Sengaja kosong (lihat catatan pada migrasi tabel master).
    }
};
