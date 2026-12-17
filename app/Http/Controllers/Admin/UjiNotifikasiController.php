<?php

namespace App\Http\Controllers\Admin;

use App\Models\Karyawan;
use App\Services\UjiPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UjiNotifikasiController
{
    private function siap(): bool
    {
        return filled(config('pengingat.publicKey')) && filled(config('pengingat.privateKey'))
            && filled(config('pengingat.subject'));
    }

    public function index()
    {
        return view('admin.uji', [
            'daftar' => Karyawan::aktif()->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap', 'kode_cabang']),
            'jumlah' => DB::table('pengingat_pulang')->groupBy('nik')->selectRaw('nik, count(*) as total')->pluck('total', 'nik'),
            'siap' => $this->siap(),
        ]);
    }

    public function kirim(Request $request, UjiPush $push)
    {
        $nik = $request->validate([
            'nik' => ['required', 'array', 'list', 'max:20'],
            'nik.*' => ['required', 'string', 'distinct:strict', 'max:20'],
        ])['nik'];
        $orang = Karyawan::aktif()->whereIn('nik', $nik)->get(['nik', 'nama_lengkap']);
        if (! $this->siap() || $orang->count() !== count($nik)) {
            return back()->withErrors(['nik' => 'Periksa konfigurasi VAPID dan status aktif semua penerima.']);
        }
        $rows = DB::table('pengingat_pulang')->whereIn('nik', $nik)->get();
        $status = $rows->isEmpty() ? [] : $push->kirim($rows);
        $hasil = [];
        foreach ($orang as $k) {
            $detail = $rows->whereStrict('nik', $k->nik)->map(fn ($row) => $status[$row->perangkat] ?? 'gagal')
                ->countBy()->map(fn ($n, $s) => "$n $s")->implode(', ');
            $hasil[] = "$k->nama_lengkap ($k->nik) — ".($detail ?: 'Belum ada perangkat');
        }

        return to_route('panel.uji.index')->with('hasil_uji', $hasil);
    }
}
