<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KeputusanRequest;
use App\Models\LogAktivitas;
use App\Models\PengajuanIzin;
use App\Services\PengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function __construct(private PengajuanService $service) {}

    public function index(Request $request): View
    {
        $f = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'integer', Rule::in(array_column(JenisPengajuan::cases(), 'value'))],
            'status' => ['nullable', 'integer', 'in:0,1,2,3'],
            'diketahui' => ['nullable', 'in:0,1'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $daftar = PengajuanIzin::query()->with(['karyawan.departemen', 'pemutus'])
            ->when($f['cari'] ?? null, fn ($q, $c) => $q->whereHas('karyawan', fn ($k) => $k->where('nama_lengkap', 'like', "%{$c}%")->orWhere('nik', 'like', "%{$c}%")))
            ->when(isset($f['jenis']), fn ($q) => $q->where('status', $f['jenis']))
            ->when(isset($f['status']), fn ($q) => $q->where('status_approved', $f['status']))
            ->when(isset($f['diketahui']), fn ($q) => $f['diketahui'] === '1'
                ? $q->whereNotNull('diketahui_hr_pada')
                : $q->whereNull('diketahui_hr_pada')->where('status_approved', '!=', StatusPengajuan::Dibatalkan->value))
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->where('tgl_izin', '>=', $d))
            ->when($f['sampai'] ?? null, fn ($q, $s) => $q->where('tgl_izin', '<=', $s))
            // Yang menunggu tampil paling atas.
            ->orderByRaw('CASE WHEN status_approved = 0 THEN 0 ELSE 1 END')
            ->latest('tgl_izin')->latest('id')
            ->paginate(15)->withQueryString();

        return view('admin.pengajuan.index', [
            'daftar' => $daftar,
            'filter' => $f,
            'jenisList' => JenisPengajuan::cases(),
            'statusList' => StatusPengajuan::cases(),
        ]);
    }

    public function tanggal(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'tgl_izin' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'tgl_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl_izin'],
            'alasan' => ['required', 'string', 'min:5', 'max:150'],
            'asal' => ['required', 'string'],
        ]);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($pengajuan, $data) {
                $k = $pengajuan->karyawan()->lockForUpdate()->firstOrFail();
                $p = PengajuanIzin::query()->berlaku()->where('status', JenisPengajuan::Cuti->value)
                    ->lockForUpdate()->findOrFail($pengajuan->id);
                $lama = $p->tgl_izin->toDateString().' / '.($p->tgl_selesai ?? $p->tgl_izin)->toDateString();
                $baru = $data['tgl_izin'].' / '.$data['tgl_selesai'];
                if ($data['asal'] !== $lama.' / '.$p->status_approved->value || $lama === $baru) {
                    throw new AturanBisnisException('Tanggal sama atau data berubah. Periksa kembali rentang cuti.');
                }
                $r = $this->service->pratinjau($k, ['jenis' => JenisPengajuan::Cuti->value] + $data, null, $p->id);
                $rentang = [$r['mulai'], $r['selesai']];
                if (\App\Models\Presensi::where('nik', $k->nik)->whereBetween('tanggal_presensi', $rentang)->exists()
                    || \App\Models\PresensiTahan::menunggu()->where('nik', $k->nik)->whereBetween('tanggal_presensi', $rentang)->exists()) {
                    throw new AturanBisnisException('Tanggal cuti bertabrakan dengan presensi karyawan.');
                }
                $status = $p->status_approved->label();
                if ($p->status_approved === StatusPengajuan::Disetujui) {
                    $this->service->kembalikanKeMenunggu($p);
                }
                $p->update([
                    'tgl_izin' => $r['mulai'], 'tgl_selesai' => $r['selesai'],
                    'jumlah_hari' => $r['hari'], 'hari_pinjam' => $r['pinjam'], 'potong_cuti' => true,
                    'diketahui_hr_oleh' => null, 'diketahui_hr_pada' => null,
                ]);
                LogAktivitas::catat('cuti.koreksi', "#{$p->id} {$p->nik} ($status) $lama → $baru. ".$data['alasan']);
            });
        } catch (AturanBisnisException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Tanggal cuti diperbarui dan menunggu keputusan Direksi.');
    }

    public function putuskan(KeputusanRequest $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $setuju = $request->input('keputusan') === 'setuju';

        try {
            $this->service->putuskan(
                $pengajuan,
                $setuju ? StatusPengajuan::Disetujui : StatusPengajuan::Ditolak,
                Auth::guard('user')->user(),
                $request->input('catatan'),
            );
        } catch (AturanBisnisException $e) {
            return back()->with('galat', $e->getMessage());
        }

        LogAktivitas::catat($setuju ? 'pengajuan.setuju' : 'pengajuan.tolak', "{$pengajuan->jenis()->label()} {$pengajuan->nik} #{$pengajuan->id}");

        return back()->with('sukses', 'Pengajuan '.($setuju ? 'disetujui.' : 'ditolak.'));
    }

    /** HR/Admin menandai pengajuan sudah diketahui (pemberitahuan). */
    public function ketahui(PengajuanIzin $pengajuan): RedirectResponse
    {
        try {
            $this->service->tandaiDiketahuiHr($pengajuan, Auth::guard('user')->user());
        } catch (AturanBisnisException $e) {
            return back()->with('galat', $e->getMessage());
        }

        LogAktivitas::catat('pengajuan.diketahui', "{$pengajuan->jenis()->label()} {$pengajuan->nik} #{$pengajuan->id} diketahui HR");

        return back()->with('sukses', 'Ditandai sudah diketahui.');
    }

    public function kembalikan(PengajuanIzin $pengajuan): RedirectResponse
    {
        try {
            $this->service->kembalikanKeMenunggu($pengajuan);
        } catch (AturanBisnisException $e) {
            return back()->with('galat', $e->getMessage());
        }

        LogAktivitas::catat('pengajuan.kembalikan', "Keputusan #{$pengajuan->id} ({$pengajuan->nik}) dikembalikan ke Menunggu");

        return back()->with('sukses', 'Keputusan dibatalkan; pengajuan kembali menunggu.');
    }
}
