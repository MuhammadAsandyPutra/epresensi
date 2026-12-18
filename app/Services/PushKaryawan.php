<?php

namespace App\Services;

use App\Models\Karyawan;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class PushKaryawan
{
    private ?WebPush $push = null;

    public function disetujui(string $nik, string $jenis): void
    {
        $jenis = trim($jenis.' Anda');
        DB::afterCommit(function () use ($nik, $jenis) {
            try {
                if (count(array_filter(config('pengingat'))) !== 3 || ! Karyawan::aktif()->whereKey($nik)->exists()) {
                    return;
                }
                foreach (DB::table('pengingat_pulang')->where('nik', $nik)->get() as $row) {
                    if (! $this->kirim($row, "Pengajuan $jenis telah disetujui Direksi. Buka E-Presensi untuk melihat detailnya.", 3600)) {
                        logger()->warning('Push persetujuan gagal', ['perangkat_id' => $row->id]);
                    }
                }
            } catch (Throwable $e) {
                logger()->warning('Push persetujuan tidak tersedia', ['jenis' => $e::class]);
            }
        });
    }

    public function mengaji(bool $dry): array
    {
        $now = now('Asia/Makassar');
        $jumlah = $gagal = 0;
        if ($now->hour !== 16 || $now->minute >= 10) {
            return [0, 0];
        }
        $rows = DB::table('pengingat_pulang')->whereIn('nik', Karyawan::aktif()->select('nik'));
        foreach ($rows->lazyById(100) as $row) {
            $key = 'mengaji:'.$now->toDateString().':'.$row->perangkat;
            if ($dry) {
                $jumlah += (int) ! Cache::has($key);

                continue;
            }
            if (! Cache::add($key, true, $now->copy()->endOfDay())) {
                continue;
            }
            if ($this->kirim($row, 'Waktunya mengaji. Mari luangkan waktu sejenak setelah salat Asar untuk membaca Al-Qur’an.', 300)) {
                $jumlah++;
            } else {
                Cache::forget($key);
                $gagal++;
            }
        }

        return [$jumlah, $gagal];
    }

    public function kirim(object $row, string $pesan, int $ttl): bool
    {
        try {
            $target = DB::table('pengingat_pulang')->where('id', $row->id)->where('nik', $row->nik);
            if (! (clone $target)->exists()) {
                return false;
            }
            $this->push ??= new WebPush(['VAPID' => config('pengingat')], client: new Client([
                'timeout' => 8, 'allow_redirects' => false,
            ]));
            $sub = Subscription::create(decrypt($row->langganan) + ['contentEncoding' => 'aes128gcm']);
            $report = $this->push->sendOneNotification($sub, $pesan, ['TTL' => $ttl]);
            if ($report->isSubscriptionExpired()) {
                $target->delete();
            }

            return $report->isSuccess();
        } catch (Throwable $e) {
            logger()->warning('Perangkat push gagal diproses', ['id' => $row->id, 'jenis' => $e::class]);

            return false;
        }
    }
}
