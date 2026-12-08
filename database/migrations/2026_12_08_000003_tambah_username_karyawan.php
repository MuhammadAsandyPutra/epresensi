<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('karyawan', 'username')) {
            Schema::table('karyawan', function (Blueprint $table) {
                $table->string('username', 40)->nullable();
            });
        }

        if (! Schema::hasIndex('karyawan', ['username'], 'unique')) {
            Schema::table('karyawan', function (Blueprint $table) {
                $table->unique('username');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback dihentikan agar kolom username yang sudah ada dan data karyawan tetap tersimpan.');
    }
};
