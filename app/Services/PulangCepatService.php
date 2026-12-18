<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Keputusan pulang lebih awal. Tercatat otomatis di baris presensi (lihat PresensiService::catat) dengan
 * status "Menunggu"; Direksi memutuskan SESUDAH karyawan pulang, HR/Admin hanya menandai "diketahui".
 * Yang disetujui tidak dihitung sebagai pulang cepat di KPI (lihat RekapService).
 */
class PulangCepatService
{
    /**
     * Direksi menyetujui/menolak pulang cepat yang menunggu.
     *
     * $bukaKembali (hanya untuk penolakan, hanya presensi HARI INI): kasus karyawan batal pulang (mis. rencana berubah setelah presensi dikirim). Jam pulang yang sudah tercatat dikosongkan
     * dan pengajuannya dihapus, sehingga karyawan dapat presensi pulang lagi pada waktu sebenarnya (GPS/foto/QR tetap berlaku).
     * Dibatasi hari yang sama karena presensi selalu memakai jam saat itu: hari lampau tidak bisa diulang.
     */
    public function putuskan(Presensi $presensi, StatusPengajuan $keputusan, User $user, ?string $catatan = null, bool $bukaKembali = false): void
    {
        if (! $user->bolehMemutuskan()) {
            throw new AturanBisnisException('Hanya Direksi yang dapat menyetujui atau menolak pulang cepat.');
        }
        if (! $presensi->adaPulangCepat()) {
            throw new AturanBisnisException('Presensi ini tidak memiliki pengajuan pulang cepat.');
        }
        if (! in_array($keputusan, [StatusPengajuan::Disetujui, StatusPengajuan::Ditolak], true)) {
            throw new AturanBisnisException('Keputusan tidak valid.');
        }
        if ($presensi->pulang_cepat_status !== StatusPengajuan::Menunggu) {
            throw new AturanBisnisException('Pulang cepat ini sudah diputuskan. Kembalikan ke "Menunggu" bila ingin mengubahnya.');
        }

        if ($bukaKembali) {
            if ($keputusan !== StatusPengajuan::Ditolak) {
                throw new AturanBisnisException('Opsi "buka kembali presensi pulang" hanya untuk penolakan.');
            }
            if ($presensi->tanggal_presensi->toDateString() !== now()->toDateString()) {
                throw new AturanBisnisException('Presensi pulang hanya dapat dibuka kembali pada hari yang sama. Untuk hari sebelumnya, minta HR memakai Koreksi Presensi.');
            }

            $this->bukaKembaliPulang($presensi, $user, $catatan);

            return;
        }

        $presensi->update([
            'pulang_cepat_status' => $keputusan->value,
            'pulang_cepat_catatan' => $catatan,
            'pulang_cepat_diputuskan_oleh' => $user->getKey(),
            'pulang_cepat_diputuskan_pada' => now(),
        ]);
        if ($keputusan === StatusPengajuan::Disetujui) {
            app(PushKaryawan::class)->disetujui($presensi->nik, 'pulang cepat');
        }
    }

    /** Kosongkan presensi pulang (jam, foto, lokasi) dan pengajuannya; jam masuk tidak tersentuh. */
    private function bukaKembaliPulang(Presensi $presensi, User $user, ?string $catatan): void
    {
        $fotoPulang = $presensi->foto_out;

        // Metode "campuran" muncul karena pulang memakai metode berbeda dari masuk; tanpa pulang, kembali ke metode masuk.
        $metode = $presensi->metode === 'campuran' ? ($presensi->foto_in ? 'foto' : 'qr') : explode('-', $presensi->metode)[0];

        DB::transaction(fn () => $presensi->update([
            'jam_out' => null, 'foto_out' => null, 'lokasi_out' => null, 'jarak_out' => null, 'metode' => $metode,
            'pulang_cepat_menit' => null, 'alasan_pulang_cepat' => null, 'pulang_cepat_status' => null, 'pulang_cepat_catatan' => null,
            'pulang_cepat_diputuskan_oleh' => null, 'pulang_cepat_diputuskan_pada' => null,
            'pulang_cepat_diketahui_oleh' => null, 'pulang_cepat_diketahui_pada' => null,
            'pulang_dibuka_oleh' => $user->getKey(), 'pulang_dibuka_pada' => now(), 'pulang_dibuka_catatan' => $catatan,
        ]));

        // Foto pulang yang salah tidak lagi terhubung ke presensi mana pun: hapus agar tidak menjadi berkas yatim di luar retensi.
        if ($fotoPulang) {
            Storage::disk(config('presensi.foto.disk'))->delete($fotoPulang);
        }
    }

    /** Direksi membatalkan keputusan sebelumnya (kembali ke Menunggu). */
    public function kembalikanKeMenunggu(Presensi $presensi): void
    {
        if (! in_array($presensi->pulang_cepat_status, [StatusPengajuan::Disetujui, StatusPengajuan::Ditolak], true)) {
            throw new AturanBisnisException('Hanya pulang cepat yang sudah diputuskan yang dapat dikembalikan.');
        }

        $presensi->update([
            'pulang_cepat_status' => StatusPengajuan::Menunggu->value,
            'pulang_cepat_catatan' => null,
            'pulang_cepat_diputuskan_oleh' => null,
            'pulang_cepat_diputuskan_pada' => null,
        ]);
    }

    /** HR/Admin menandai pulang cepat sudah diketahui (pemberitahuan, bukan persetujuan). */
    public function tandaiDiketahui(Presensi $presensi, User $user): void
    {
        if (! $user->penerimaInfo()) {
            throw new AturanBisnisException('Hanya HR atau Admin yang dapat menandai pulang cepat sebagai diketahui.');
        }
        if (! $presensi->adaPulangCepat()) {
            throw new AturanBisnisException('Presensi ini tidak memiliki pengajuan pulang cepat.');
        }
        if ($presensi->pulang_cepat_diketahui_pada !== null) {
            return;
        }

        $presensi->update(['pulang_cepat_diketahui_oleh' => $user->getKey(), 'pulang_cepat_diketahui_pada' => now()]);
    }
}
