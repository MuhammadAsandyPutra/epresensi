<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DompetRequest;
use App\Models\Cabang;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\LogAktivitas;
use App\Services\DompetService;
use App\Services\RekapTunjanganExcel;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

class DompetController extends Controller
{
    public function __construct(private DompetService $dompet) {}

    private function konteks(DompetRequest $request): array
    {
        [$awal,$akhir] = $request->periode();
        $filter = $request->validated() + ['grup' => 'karyawan', 'status' => 'aktif', 'bulan' => $awal->format('Y-m')];
        $tutup = $awal->copy()->endOfMonth()->startOfDay();
        $siap = $akhir->gte($tutup);
        $grup = $filter['grup'];
        $hr = $request->user('user')->isHr();
        $rp = static fn (int $n) => 'Rp'.number_format($n, 0, ',', '.');

        return compact('filter', 'awal', 'akhir', 'tutup', 'siap', 'grup', 'hr', 'rp');
    }

    public function index(DompetRequest $request): Response
    {
        $data = $this->konteks($request);
        $filter = $data['filter'];
        $hasil = $this->dompet->laporan($filter, $data['awal'], $data['akhir']);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $baris = $hasil['baris'];
        $daftar = new LengthAwarePaginator($baris->forPage($page, 25), $baris->count(), 25, $page, [
            'path' => route('panel.dompet.index'), 'query' => $filter,
        ]);

        return $this->halaman('index', $data + compact('daftar') + [
            'total' => $hasil['total'], 'ekspor' => $filter,
            'cabang' => Cabang::orderBy('nama_cabang')->get(),
            'departemen' => Departemen::orderBy('nama_dept')->get(),
        ]);
    }

    public function show(DompetRequest $request, Karyawan $karyawan): Response
    {
        $data = $this->konteks($request);
        $saldo = $this->dompet->satu($karyawan, $data['awal'], $data['akhir']);

        return $this->halaman('show', $data + compact('karyawan', 'saldo') + [
            'total' => $saldo + ['pegawai' => 1, 'orang_tetap' => (int) ($saldo['tetap'] > 0)],
            'ekspor' => ['nik' => $karyawan->nik, 'bulan' => $data['filter']['bulan']],
        ]);
    }

    public function ekspor(DompetRequest $request, string $format, RekapTunjanganExcel $excel): Response
    {
        $data = $this->konteks($request);
        abort_unless($data['hr'] && $data['siap'], 403, 'Dokumen akuntansi hanya tersedia untuk HR mulai akhir bulan.');
        $filter = $data['filter'];
        $grup = $data['grup'];
        $hasil = $this->dompet->laporan($filter, $data['awal'], $data['akhir']);
        abort_if($hasil['orang']->isEmpty(), 404, 'Tidak ada data untuk periode dan filter ini.');
        $cakupan = isset($filter['nik']) ? 'NIK '.$filter['nik'] : implode(' · ', array_filter([
            'Karyawan '.$filter['status'],
            isset($filter['cabang']) ? 'Cabang '.$filter['cabang'] : null,
            isset($filter['departemen']) ? 'Departemen '.$filter['departemen'] : null,
            isset($filter['cari']) ? 'Pencarian “'.$filter['cari'].'”' : null,
        ]));
        $waktu = now()->format('d/m/Y H:i').' WITA';
        $petugas = $request->user('user')->name;
        $laporan = $data + $hasil + compact('cakupan', 'waktu', 'petugas');
        $dokumen = $excel->tabel($laporan);
        $nama = 'rekap-tunjangan-'.$filter['bulan'].'-'.$grup;
        if ($format === 'excel') {
            $bytes = $excel->buat($dokumen, $laporan);
            $res = response($bytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'.xlsx"',
                'Cache-Control' => 'private, no-store',
            ]);
        } else {
            $res = $this->halaman('cetak', $laporan + ['halaman' => reset($dokumen), 'harian' => $dokumen['Harian'] ?? null]);
        }
        LogAktivitas::catat('dompet.'.$format, $nama.' · '.$cakupan.' · '.$hasil['total']['pegawai'].' orang');

        return $res;
    }

    private function halaman(string $nama, array $data): Response
    {
        return response()->view('admin.dompet.'.$nama, $data)->header('Cache-Control', 'private, no-store');
    }
}
