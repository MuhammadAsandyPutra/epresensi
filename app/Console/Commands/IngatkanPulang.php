<?php

namespace App\Console\Commands;

use App\Models\Karyawan;
use App\Services\JadwalService;
use App\Services\PresensiService;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class IngatkanPulang extends Command
{
    protected $signature = 'presensi:ingatkan-pulang {--dry-run}';

    protected $description = 'Kirim pengingat pulang dan mengaji';

    public function handle(JadwalService $jadwal, PresensiService $presensi): int
    {
        $dry = $this->option('dry-run');
        if (! $dry && count(array_filter(config('pengingat'))) !== 3) {
            return self::SUCCESS;
        }
        $push = null;
        [$jumlah, $gagal] = app(\App\Services\PushKaryawan::class)->mengaji($dry);
        $karyawan = Karyawan::aktif()->whereIn('nik', DB::table('pengingat_pulang')->select('nik'));
        foreach ($karyawan->lazyById(100, 'nik') as $k) {
            $now = now();
            $shift = $jadwal->untukTanggal($k, $now);
            if (! $shift) {
                continue;
            }
            $jam = substr($shift->jam_pulang, 0, 5);
            $delta = (int) $now->copy()->setTimeFromTimeString($jam)->diffInMinutes($now->copy()->startOfMinute(), false);
            if ($delta >= -10 && $delta < 0) {
                $fase = 'sebelum';
                $pesan = "Jam pulang pukul $jam WITA. Ingat absen sebelum meninggalkan kantor.";
            } elseif ($delta >= 5 && $delta < 30) {
                $fase = 'sesudah';
                $pesan = 'Absen pulang belum tercatat. Jika sudah di luar kantor, hubungi HR untuk koreksi.';
            } else {
                continue;
            }
            $tanggal = $now->toDateString();
            $sesi = $presensi->sesiHariIni($k, $tanggal);
            if (! $sesi['sudahMasuk'] || $sesi['selesai']) {
                continue;
            }
            $kode = "$tanggal-$fase";
            foreach (DB::table('pengingat_pulang')->where('nik', $k->nik)->get() as $row) {
                if ($row->terakhir === $kode) {
                    continue;
                }
                if ($dry) {
                    $jumlah++;

                    continue;
                }
                $target = DB::table('pengingat_pulang')->where('id', $row->id)->where('nik', $k->nik);
                if (! (clone $target)->where('terakhir', $row->terakhir)->update(['terakhir' => $kode])) {
                    continue;
                }
                try {
                    $push ??= new WebPush(['VAPID' => config('pengingat')], client: new Client([
                        'timeout' => 8, 'allow_redirects' => false,
                    ]));
                    $sub = Subscription::create(decrypt($row->langganan) + ['contentEncoding' => 'aes128gcm']);
                    $report = $push->sendOneNotification($sub, $pesan, ['TTL' => 60]);
                    if ($report->isSuccess()) {
                        $jumlah++;

                        continue;
                    }
                    if ($report->isSubscriptionExpired()) {
                        $target->delete();

                        continue;
                    }
                } catch (Throwable $e) {
                    $this->warn('Gagal memproses perangkat #'.$row->id.' ('.$e::class.')');
                }
                $target->where('terakhir', $kode)->update(['terakhir' => $row->terakhir]);
                $gagal++;
            }
        }
        $this->info(($dry ? 'Kandidat' : 'Terkirim')." $jumlah, gagal $gagal");

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
