<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\JamKerja;
use App\Models\Karyawan;
use App\Models\LogAktivitas;
use App\Models\RotasiSabtu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RotasiSabtuController extends Controller
{
    public function edit(): View
    {
        $berikutnya = now()->next(Carbon::SATURDAY);
        $terbaru = RotasiSabtu::query()->orderByDesc('mulai')->first();
        $mulai = $terbaru && $terbaru->mulai->gt($berikutnya) ? $terbaru->mulai : $berikutnya;
        $karyawan = Karyawan::query()->aktif()->with('cabang')->orderBy('nama_lengkap')->get();

        return view('admin.rotasi-sabtu.edit', [
            'karyawan' => $karyawan,
            'jamKerja' => JamKerja::query()->orderBy('nama_jam_kerja')->get(),
            'terbaru' => $terbaru,
            'minimum' => $mulai->toDateString(),
            'mulai' => $mulai->toDateString(),
            'kelompokAwal' => $terbaru?->kelompokPada($mulai) ?? 'A',
            'anggota' => $terbaru?->anggota ?? [],
            'libur' => HariLibur::query()->where('tanggal', '>=', $mulai->toDateString())->get()
                ->mapWithKeys(fn (HariLibur $hari) => [$hari->tanggal->toDateString() => $hari->keterangan]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'form_lengkap' => ['required', 'in:1'],
            'mulai' => ['bail', 'required', 'date_format:Y-m-d', function (string $atribut, string $nilai, \Closure $gagal) {
                if ($nilai <= now()->toDateString()) {
                    $gagal('Pilih Sabtu setelah hari ini.');
                } elseif (! Carbon::parse($nilai)->isSaturday()) {
                    $gagal('Tanggal mulai harus jatuh pada hari Sabtu.');
                }
            }],
            'kelompok_awal' => ['required', 'in:A,B'],
            'kode_jam_kerja' => ['required', 'string', 'exists:jam_kerja,kode_jam_kerja'],
            'anggota' => ['sometimes', 'array'],
            'anggota.*' => ['array:nik,kelompok'],
            'anggota.*.nik' => ['required', 'string', 'max:20', 'distinct:strict'],
            'anggota.*.kelompok' => ['present', 'nullable', 'in:A,B'],
        ], ['form_lengkap.required' => 'Formulir diterima tidak lengkap. Muat ulang halaman sebelum menyimpan.'], ['mulai' => 'Sabtu mulai berlaku', 'kode_jam_kerja' => 'jam kerja Sabtu']);

        $anggota = collect($data['anggota'] ?? [])->whereNotNull('kelompok')->pluck('kelompok', 'nik');
        $nikAktif = Karyawan::query()->aktif()->whereIn('nik', $anggota->keys())->pluck('nik');
        if ($anggota->keys()->diff($nikAktif)->isNotEmpty()) {
            throw ValidationException::withMessages(['anggota' => 'Daftar karyawan aktif berubah. Muat ulang halaman lalu periksa kelompok.']);
        }

        DB::transaction(function () use ($data, $anggota) {
            // Kunci baris master agar perubahan rotasi oleh dua admin diproses berurutan.
            JamKerja::query()->orderBy('kode_jam_kerja')->lockForUpdate()->get(['kode_jam_kerja']);
            if ($data['mulai'] <= now()->toDateString()) {
                throw ValidationException::withMessages(['mulai' => 'Pilih Sabtu setelah hari ini.']);
            }
            $terakhir = RotasiSabtu::query()->max('mulai');
            if ($terakhir !== null && $data['mulai'] < $terakhir) {
                throw ValidationException::withMessages(['mulai' => 'Pilih tanggal yang sama dengan atau setelah rotasi terakhir.']);
            }

            DB::table('rotasi_sabtu')->upsert([[
                'mulai' => $data['mulai'],
                'kelompok_awal' => $data['kelompok_awal'],
                'kode_jam_kerja' => $data['kode_jam_kerja'],
                'anggota' => json_encode((object) $anggota->all(), JSON_THROW_ON_ERROR),
            ]], ['mulai'], ['kelompok_awal', 'kode_jam_kerja', 'anggota']);

            LogAktivitas::catat('rotasi-sabtu.ubah', "Mulai {$data['mulai']}, kelompok awal {$data['kelompok_awal']}, jam kerja {$data['kode_jam_kerja']}, {$anggota->count()} anggota.");
        }, 3);

        return to_route('panel.rotasi-sabtu.edit')->with('sukses', 'Rotasi Sabtu disimpan. Berlaku mulai '.$data['mulai'].'.');
    }
}
