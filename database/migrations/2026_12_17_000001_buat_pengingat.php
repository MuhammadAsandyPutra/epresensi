<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingat_pulang', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->foreign('nik')->references('nik')->on('karyawan')->cascadeOnDelete();
            $table->char('perangkat', 64)->unique();
            $table->text('langganan');
            $table->string('terakhir')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_pulang');
    }
};
