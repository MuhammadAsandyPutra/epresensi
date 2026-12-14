<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 120);
            $table->text('pesan');
            $table->dateTime('mulai_pada');
            $table->dateTime('selesai_pada')->nullable();
            $table->dateTime('ditarik_pada')->nullable();
            $table->unsignedBigInteger('dibuat_oleh');
            $table->timestamps();
            $table->index(['ditarik_pada', 'mulai_pada', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
