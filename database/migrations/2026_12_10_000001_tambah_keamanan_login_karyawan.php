<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * - karyawan.password_diganti_pada: NULL = kata sandi masih bawaan dari HR/Admin (belum diganti sendiri oleh karyawan).
 *   Karyawan yang sudah ada otomatis NULL, jadi semuanya akan diminta mengganti sandi.
 * - passkey_karyawan: kredensial biometrik (Face ID / sidik jari / Windows Hello) per perangkat.
 *   Yang disimpan hanya kunci PUBLIK; data biometrik tidak pernah keluar dari perangkat karyawan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('karyawan', 'password_diganti_pada')) {
            Schema::table('karyawan', function (Blueprint $table) {
                $table->timestamp('password_diganti_pada')->nullable();
            });
        }

        if (! Schema::hasTable('passkey_karyawan')) {
            Schema::create('passkey_karyawan', function (Blueprint $table) {
                $table->id();
                $table->string('nik', 20)->index();
                $table->string('credential_id', 400)->unique(); // base64url
                $table->text('public_key'); // PEM
                $table->smallInteger('alg'); // -7 (ES256) atau -257 (RS256)
                $table->unsignedBigInteger('sign_count')->default(0);
                $table->string('nama', 60)->nullable();
                $table->json('transports')->nullable();
                $table->timestamp('terakhir_dipakai')->nullable();
                $table->timestamp('created_at')->nullable();
                // Tanpa foreign key sengaja: tabel karyawan lama bisa berbeda collation. Karyawan tidak pernah dihapus (hanya dinonaktifkan).
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback dihentikan agar data biometrik dan status kata sandi karyawan tetap tersimpan.');
    }
};
