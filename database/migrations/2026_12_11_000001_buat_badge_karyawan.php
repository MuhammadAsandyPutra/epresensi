<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badge_karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->string('kode', 40);
            $table->date('tanggal_diraih');
            $table->timestamp('dicabut_pada')->nullable();
            $table->timestamps();
            $table->unique(['nik', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_karyawan');
    }
};
