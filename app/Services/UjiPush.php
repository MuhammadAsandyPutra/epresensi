<?php

namespace App\Services;

use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class UjiPush
{
    public const PESAN = '[Uji coba] Notifikasi E-Presensi berfungsi. Pesan ini hanya untuk pengujian.';

    public function kirim($perangkat): array
    {
        $hasil = [];
        try {
            $push = new WebPush(['VAPID' => config('pengingat')], client: new Client([
                'timeout' => 8, 'allow_redirects' => false,
            ]));
            foreach ($perangkat as $row) {
                try {
                    $sub = Subscription::create(decrypt($row->langganan) + ['contentEncoding' => 'aes128gcm']);
                    $report = $push->sendOneNotification($sub, self::PESAN, ['TTL' => 60]);
                    $hasil[$row->perangkat] = $report->isSuccess()
                        ? 'diterima' : ($report->isSubscriptionExpired() ? 'kedaluwarsa' : 'gagal');
                } catch (Throwable $e) {
                    $hasil[$row->perangkat] = 'gagal';
                }
            }
        } catch (Throwable $e) {
            logger()->warning('Uji push gagal', ['jenis' => $e::class]);
        }

        return $hasil;
    }
}
