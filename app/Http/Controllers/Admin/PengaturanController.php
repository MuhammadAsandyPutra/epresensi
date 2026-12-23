<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengaturanRequest;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Rules\HariBulan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Pengaturan yang boleh diubah HR tanpa menyentuh kode: bobot KPI, jatah cuti, GPS. */
class PengaturanController extends Controller
{
    /** nama field form => kunci pengaturan */
    private const FIELD = [
        'kpi_bobot_kehadiran', 'kpi_bobot_ketepatan', 'kpi_bobot_disiplin',
        'kpi_penalti_per_menit', 'kpi_penalti_alpa', 'kpi_penalti_pulang_cepat',
        'kpi_batas_sangat_baik', 'kpi_batas_baik', 'kpi_batas_cukup',
        'izin_sakit_mundur_hari', 'cuti_jatah_tahunan',
        'gps_akurasi_maks', 'gps_review_akurasi',
        'lembur_minimal_menit', 'pulang_toleransi_menit',
        'qr_aktif', 'qr_mode', 'qr_berlaku_detik',
    ];

    public function edit(): View
    {
        $nilai = [];
        foreach (self::FIELD as $field) {
            $nilai[$field] = Pengaturan::ambil($this->kunci($field));
        }

        foreach (['milad', 'ramadan', 'idulfitri'] as $key) {
            $nilai[$key] = Pengaturan::ambil('tema.'.$key);
        }

        return view('admin.kpi.pengaturan', ['nilai' => $nilai]);
    }

    public function tema(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'milad' => ['present', 'nullable', new HariBulan()],
            'ramadan' => ['present', 'nullable', 'required_with:idulfitri', 'date_format:Y-m-d'],
            'idulfitri' => ['present', 'nullable', 'required_with:ramadan', 'date_format:Y-m-d'],
        ], [
            'ramadan.required_with' => 'Isi juga tanggal awal Ramadan.',
            'idulfitri.required_with' => 'Isi juga tanggal Idulfitri.',
        ]);

        if ($data['ramadan']) {
            $awal = \Illuminate\Support\Carbon::parse($data['ramadan']);
            if (! in_array($data['idulfitri'], [$awal->copy()->addDays(29)->toDateString(), $awal->copy()->addDays(30)->toDateString()], true)) {
                return back()->withInput()->withErrors(['idulfitri' => 'Idulfitri harus 29 atau 30 hari setelah awal Ramadan.']);
            }
        }

        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                Pengaturan::simpan('tema.'.$key, $value);
            }
            LogAktivitas::catat('tema.ubah', 'Kalender tema beranda karyawan diperbarui');
        });

        return back()->with('sukses', 'Kalender tema tersimpan. Perubahan tampil saat beranda dibuka kembali.');
    }

    public function update(PengaturanRequest $request): RedirectResponse
    {
        foreach (self::FIELD as $field) {
            Pengaturan::simpan($this->kunci($field), $request->input($field));
        }
        LogAktivitas::catat('pengaturan.ubah', 'Pengaturan KPI/kebijakan diperbarui');

        return back()->with('sukses', 'Pengaturan disimpan. KPI dihitung ulang otomatis memakai nilai baru.');
    }

    /** 'kpi_bobot_kehadiran' => 'kpi.bobot_kehadiran' (underscore pertama menjadi titik) */
    private function kunci(string $field): string
    {
        return preg_replace('/_/', '.', $field, 1);
    }
}
