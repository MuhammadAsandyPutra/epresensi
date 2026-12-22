<?php

namespace App\Http\Controllers\Karyawan;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Karyawan\PresensiRequest;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\Pengaturan;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\JadwalService;
use App\Services\PresensiService;
use App\Support\AktivitasKantor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PresensiController extends Controller
{
    /** Halaman kamera + peta. Semua keputusan tetap divalidasi ulang di server saat store(). */
    public function create(JadwalService $jadwal, PresensiService $service): View
    {
        $karyawan = Auth::guard('karyawan')->user();
        $sekarang = now();
        $tanggal = $sekarang->toDateString();
        $sesi = $service->sesiHariIni($karyawan, $tanggal);

        return view('karyawan.presensi.create', [
            'karyawan' => $karyawan,
            'tombol' => $service->tombolPresensi($karyawan),
            'daftarCabang' => $service->cabangUntuk($karyawan),
            'jamKerja' => $jadwal->untukTanggal($karyawan, $sekarang),
            'presensi' => $sesi['presensi'],
            'sesi' => $sesi, // termasuk presensi luar kantor yang sedang ditahan
            'akurasiMaks' => (int) Pengaturan::ambil('gps.akurasi_maks'),
            // Tugas luar yang sudah disetujui hari ini: radius kantor tidak dipakai.
            'tugasLuar' => PengajuanIzin::query()->where('nik', $karyawan->nik)
                ->where('status_approved', StatusPengajuan::Disetujui->value)
                ->where('status', JenisPengajuan::TugasLuar->value)
                ->berimpitDengan($tanggal, $tanggal)->first(),
        ]);
    }

    public function gps(Request $request, PresensiService $service): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:masuk,pulang'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'lokasi' => ['required', 'string', 'max:60'],
            'akurasi' => ['required', 'numeric', 'gt:0'],
            'keterangan_lembur' => ['nullable', 'string', 'max:500'],
            'alasan_pulang_cepat' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $hasil = DB::transaction(function () use ($data, $request, $service) {
                $karyawan = Auth::guard('karyawan')->user()->newQuery()
                    ->whereKey(Auth::guard('karyawan')->id())->lockForUpdate()->firstOrFail();
                $hari = now()->toDateString();
                $sesi = $service->sesiHariIni($karyawan, $hari);
                if ($hari !== $data['tanggal'] || $sesi['selesai']
                    || $data['jenis'] !== ($sesi['sudahMasuk'] ? 'pulang' : 'masuk')) {
                    throw new AturanBisnisException('Status presensi berubah. Muat ulang dashboard.', 'sesi');
                }

                return $service->catat(
                    $karyawan, $data['lokasi'], (float) $data['akurasi'], null, $request->ip(),
                    $data['keterangan_lembur'] ?? null, $data['alasan_pulang_cepat'] ?? null,
                    metode: 'gps',
                );
            });
        } catch (AturanBisnisException $e) {
            return response()->json(['ok' => false, 'pesan' => $e->getMessage(), 'kode' => $e->kode], 422);
        }

        AktivitasKantor::tandai($request, $hasil);

        return response()->json(['ok' => true, ...$hasil]);
    }

    public function store(PresensiRequest $request, PresensiService $service): JsonResponse
    {
        try {
            $hasil = $service->catat(
                Auth::guard('karyawan')->user(),
                $request->string('lokasi')->toString(),
                $request->filled('akurasi') ? (float) $request->input('akurasi') : null,
                $request->string('foto')->toString(),
                $request->ip(),
                $request->filled('keterangan_lembur') ? $request->string('keterangan_lembur')->toString() : null,
                $request->filled('alasan_pulang_cepat') ? $request->string('alasan_pulang_cepat')->toString() : null,
                $request->filled('alasan_luar_kantor') ? $request->string('alasan_luar_kantor')->toString() : null,
            );
        } catch (AturanBisnisException $e) {
            return response()->json(['ok' => false, 'pesan' => $e->getMessage(), 'kode' => $e->kode], 422);
        }

        AktivitasKantor::tandai($request, $hasil);

        return response()->json(['ok' => true, ...$hasil]);
    }
}
