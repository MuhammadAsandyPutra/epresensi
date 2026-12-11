<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengajuan_izin', function (Blueprint $table) {
            $table->timestamp('notifikasi_dibaca_pada')->nullable();
        });
        // Jangan membanjiri karyawan dengan keputusan lama saat fitur pertama dipasang.
        DB::table('pengajuan_izin')->whereIn('status_approved', [1, 2])->whereNotNull('diputuskan_pada')
            ->update(['notifikasi_dibaca_pada' => DB::raw('diputuskan_pada')]);
    }
    public function down(): void
    {
        Schema::table('pengajuan_izin', fn (Blueprint $table) => $table->dropColumn('notifikasi_dibaca_pada'));
    }
};
