<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KoreksiPresensiRequest;
use App\Models\Karyawan;
use App\Models\LiburSabtu;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Services\KoreksiPresensiService;
use App\Services\LiburSabtuService;
use App\Support\Waktu;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Koreksi presensi oleh HR/Admin (karyawan tidak bisa presensi sama sekali, atau lupa presensi pulang). */
class KoreksiPresensiController extends Controller
{
    public function __construct(private KoreksiPresensiService $service) {}

    public function index(Request $request, LiburSabtuService $libur): View
    {
        $data = $request->validate([
            'nik' => ['nullable', 'string', 'max:20'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $nik = $data['nik'] ?? null;
        $tanggal = $data['tanggal'] ?? now()->toDateString();

        $karyawan = $nik ? Karyawan::query()->with('departemen')->find($nik) : null;
        $presensi = $karyawan ? Presensi::query()->where('nik', $karyawan->nik)->where('tanggal_presensi', $tanggal)->first() : null;

        $sabtu = $karyawan && Carbon::parse($tanggal)->isSaturday();
        $pengecualian = $sabtu ? LiburSabtu::query()->aktif()->with('pembuat')
            ->where('nik', $karyawan->nik)->where('tanggal', $tanggal)->first() : null;

        return view('admin.koreksi.index', [
            'sabtu' => $sabtu,
            'pengecualian' => $pengecualian,
            ...($sabtu ? $libur->periksa($karyawan, $tanggal, $pengecualian !== null)
                : ['kendala' => null, 'tampilkanJam' => $karyawan !== null]),
            'riwayatLibur' => LiburSabtu::query()->with(['karyawan', 'pembuat', 'pembatal'])
                ->latest('updated_at')->orderByDesc('id')->limit(30)->get(),
            'karyawanList' => Karyawan::query()->aktif()->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap']),
            'karyawan' => $karyawan,
            'tanggal' => $tanggal,
            'presensi' => $presensi,
            'maksMundur' => (int) Pengaturan::ambil('koreksi.maks_hari_mundur'),
            'riwayat' => Presensi::query()->with(['karyawan', 'pengoreksi'])->whereNotNull('koreksi_pada')
                ->orderByDesc('koreksi_pada')->limit(30)->get(),
        ]);
    }

    public function liburSabtu(Request $request, LiburSabtuService $libur): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'exists:karyawan,nik'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'aksi' => ['required', 'in:tetapkan,batal'],
            'id_batal' => ['required_if:aksi,batal', 'prohibited_unless:aksi,batal', 'integer', 'min:1'],
            'alasan_libur' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $idBatal = $data['aksi'] === 'batal' ? (int) $data['id_batal'] : null;
        $kembali = redirect()->route('panel.koreksi.index', [
            'nik' => $data['nik'], 'tanggal' => $data['tanggal'],
        ]);
        try {
            $libur->ubah($request->user('user'), $data['nik'], $data['tanggal'], $data['alasan_libur'], $idBatal);
        } catch (AturanBisnisException $e) {
            return $kembali->with('galat', $e->getMessage());
        }

        return $kembali->with('sukses', $idBatal
            ? 'Koreksi libur dibatalkan. Rekap kembali mengikuti jadwal karyawan.'
            : 'Libur Sabtu tersimpan untuk satu karyawan dan satu tanggal. Rotasi tetap sama.');
    }

    public function store(KoreksiPresensiRequest $request): RedirectResponse
    {
        $d = $request->validated();
        try {
            $presensi = DB::transaction(function () use ($d) {
                $karyawan = Karyawan::query()->lockForUpdate()->findOrFail($d['nik']);

                return $this->service->koreksi(
                    $karyawan, $d['tanggal'], $d['jam_masuk'] ?? null, $d['jam_pulang'] ?? null, $d['alasan'], Auth::guard('user')->user(),
                );
            });
        } catch (AturanBisnisException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        LogAktivitas::catat('presensi.koreksi', "{$presensi->nik} {$d['tanggal']}: masuk ".Waktu::hm($presensi->jam_in).', pulang '.Waktu::hm($presensi->jam_out).". Alasan: {$d['alasan']}");

        return redirect()->route('panel.koreksi.index')->with('sukses', 'Presensi dikoreksi. Perubahan tercatat di Log Aktivitas dan ditandai "Dikoreksi HR".');
    }
}
