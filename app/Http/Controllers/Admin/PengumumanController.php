<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengumumanRequest;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(): View
    {
        return view('admin.pengumuman.index', [
            'daftar' => Pengumuman::query()->with('pembuat:id,name')
                ->latest('created_at')->latest('id')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.pengumuman.form', ['pengumuman' => new Pengumuman]);
    }

    public function store(PengumumanRequest $request): RedirectResponse
    {
        $pengumuman = DB::transaction(function () use ($request) {
            $baru = new Pengumuman($request->dataPengumuman());
            $baru->pembuat()->associate($request->user('user'));
            $baru->save();
            LogAktivitas::catat('pengumuman.tambah', "#{$baru->id} - {$baru->judul}");

            return $baru;
        });

        $pesan = $pengumuman->statusTayang() === 'Terjadwal'
            ? 'Pengumuman dijadwalkan untuk '.$pengumuman->mulai_pada->translatedFormat('d M Y, H:i').' WITA.'
            : 'Pengumuman telah tayang di dashboard karyawan.';

        return to_route('panel.pengumuman.index')->with('sukses', $pesan);
    }

    public function edit(Pengumuman $pengumuman): View|RedirectResponse
    {
        if (! $pengumuman->dapatDiubah()) {
            return $this->sudahSelesai();
        }

        return view('admin.pengumuman.form', compact('pengumuman'));
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        return DB::transaction(function () use ($request, $pengumuman) {
            // Periksa ulang agar formulir lama tidak mengaktifkan kembali pesan yang sudah ditarik.
            $item = Pengumuman::query()->lockForUpdate()->findOrFail($pengumuman->id);
            if (! $item->dapatDiubah()) {
                return $this->sudahSelesai();
            }

            $item->update($request->dataPengumuman());
            LogAktivitas::catat('pengumuman.ubah', "#{$item->id} - {$item->judul}");

            return to_route('panel.pengumuman.index')->with('sukses', 'Pengumuman diperbarui.');
        });
    }

    public function tarik(Pengumuman $pengumuman): RedirectResponse
    {
        return DB::transaction(function () use ($pengumuman) {
            $item = Pengumuman::query()->lockForUpdate()->findOrFail($pengumuman->id);
            if (! $item->dapatDiubah()) {
                return $this->sudahSelesai();
            }

            $item->ditarik_pada = now();
            $item->save();
            LogAktivitas::catat('pengumuman.tarik', "#{$item->id} - {$item->judul}");

            return to_route('panel.pengumuman.index')->with('sukses', 'Pengumuman telah ditarik dari dashboard karyawan.');
        });
    }

    private function sudahSelesai(): RedirectResponse
    {
        return to_route('panel.pengumuman.index')->with('galat', 'Pengumuman sudah berakhir atau ditarik.');
    }
}
