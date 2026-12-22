<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Karyawan;
use App\Models\LiburSabtu;
use App\Models\LogAktivitas;
use App\Models\PengajuanIzin;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\PresensiTahan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LiburSabtuService
{
    public function __construct(private JadwalService $jadwal) {}

    /**
     * Dipakai untuk pratinjau dan diperiksa ulang saat transaksi.
     * @return array{kendala: ?string, tampilkanJam: bool}
     */
    public function periksa(Karyawan $karyawan, string $tanggal, bool $batal): array
    {
        $hari = Carbon::parse($tanggal)->startOfDay();
        $kini = now()->startOfDay();
        $maks = (int) Pengaturan::ambil('koreksi.maks_hari_mundur');
        if (! $hari->isSaturday()) {
            return ['kendala' => 'Koreksi ini hanya untuk hari Sabtu.', 'tampilkanJam' => false];
        }
        if ($hari->gt($kini) || $hari->lt($kini->copy()->subDays($maks))) {
            return ['kendala' => "Pilih Sabtu yang sudah berlangsung, maksimal {$maks} hari ke belakang.", 'tampilkanJam' => false];
        }
        if (! $batal && ! $this->jadwal->untukTanggal($karyawan, $hari)) {
            return ['kendala' => 'Tidak ada jadwal kerja pada Sabtu ini. Tanggal ini sudah bebas dari perhitungan alpa.', 'tampilkanJam' => false];
        }

        $filter = ['nik' => $karyawan->nik, 'tanggal_presensi' => $tanggal];
        if (Presensi::query()->where($filter)->exists()) {
            return ['kendala' => 'Sudah ada presensi pada tanggal ini. Data kehadiran tetap dipertahankan.', 'tampilkanJam' => ! $batal];
        }
        if (PresensiTahan::query()->menunggu()->where($filter)->exists()) {
            return ['kendala' => 'Presensi luar kantor masih menunggu keputusan Direksi.', 'tampilkanJam' => false];
        }
        if (PengajuanIzin::query()->where('nik', $karyawan->nik)->berlaku()
            ->berimpitDengan($tanggal, $tanggal)->exists()) {
            return ['kendala' => 'Ada pengajuan yang masih menunggu atau sudah disetujui pada tanggal ini. Periksa pengajuan tersebut sebelum mengubah jadwal.', 'tampilkanJam' => ! $batal];
        }

        return ['kendala' => null, 'tampilkanJam' => ! $batal];
    }

    public function ubah(User $pelaku, string $nik, string $tanggal, string $alasan, ?int $idBatal = null): void
    {
        if (! $pelaku->penerimaInfo()) {
            throw new AturanBisnisException('Hanya Admin atau HR yang dapat mengoreksi libur Sabtu.');
        }
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 10 || mb_strlen($alasan) > 500) {
            throw new AturanBisnisException('Alasan wajib diisi sepanjang 10 sampai 500 karakter.');
        }

        DB::transaction(function () use ($pelaku, $nik, $tanggal, $alasan, $idBatal) {
            $karyawan = Karyawan::query()->lockForUpdate()->findOrFail($nik);
            $aktif = LiburSabtu::query()->aktif()->where('nik', $karyawan->nik)
                ->where('tanggal', $tanggal)->first();
            if ($aktif?->id !== $idBatal) {
                throw new AturanBisnisException('Status libur sudah berubah. Tampilkan ulang data karyawan.');
            }
            if ($kendala = $this->periksa($karyawan, $tanggal, $aktif !== null)['kendala']) {
                throw new AturanBisnisException($kendala);
            }

            if ($aktif) {
                $aktif->update([
                    'aktif' => null, 'dibatalkan_oleh' => $pelaku->getKey(),
                    'dibatalkan_pada' => now(), 'alasan_batal' => $alasan,
                ]);
                $aksi = 'presensi.libur_sabtu.batal';
            } else {
                LiburSabtu::query()->create([
                    'nik' => $karyawan->nik, 'tanggal' => $tanggal, 'alasan' => $alasan,
                    'dibuat_oleh' => $pelaku->getKey(),
                ]);
                $aksi = 'presensi.libur_sabtu';
            }

            LogAktivitas::catat($aksi, "{$karyawan->nik} · {$tanggal} · {$alasan}");
        });
    }
}
