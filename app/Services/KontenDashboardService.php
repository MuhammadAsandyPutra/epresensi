<?php

namespace App\Services;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class KontenDashboardService
{
    private const BERITA = [
        'ekonomi' => ['antara/ekonomi', 'ANTARA', 'antaranews.com'],
        'syariah' => ['cnbc/syariah', 'CNBC Indonesia', 'cnbcindonesia.com'],
    ];

    // Referensi ayat pilihan. Teks Arab dan terjemahan diambil dari API.
    private const AYAT = ['2:152', '2:153', '13:28', '94:5', '94:6', '49:10', '16:90', '39:53'];

    public function berita(string $kategori): array
    {
        [$endpoint, $sumber, $domain] = self::BERITA[$kategori];

        return $this->muat("berita:{$kategori}", 900, 86400, function () use ($endpoint, $sumber, $domain) {
            $posts = $this->ambilJson("https://api-berita-indonesia.vercel.app/{$endpoint}")['data']['posts'] ?? null;
            if (! is_array($posts)) {
                throw new RuntimeException('Format berita tidak sesuai.');
            }

            $berita = [];
            foreach ($posts as $post) {
                if (! is_array($post) || ! is_string($post['title'] ?? null) || ! is_string($post['link'] ?? null)) {
                    continue;
                }

                $judul = trim(html_entity_decode(strip_tags($post['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $url = $post['link'];
                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                if ($judul === '' || ! filter_var($url, FILTER_VALIDATE_URL)
                    || parse_url($url, PHP_URL_SCHEME) !== 'https'
                    || ($host !== $domain && ! str_ends_with($host, '.'.$domain))
                    || parse_url($url, PHP_URL_USER) !== null || isset($berita[$url])) {
                    continue;
                }

                $tanggal = null;
                if (is_string($post['pubDate'] ?? null) && trim($post['pubDate']) !== '') {
                    try {
                        $tanggal = Carbon::parse($post['pubDate'])->toIso8601String();
                    } catch (Throwable) {
                        // Berita tetap dapat ditampilkan jika tanggal tidak valid.
                    }
                }

                $berita[$url] = [
                    'judul' => $judul,
                    'url' => $url,
                    'tanggal' => $tanggal,
                    'sumber' => $sumber,
                ];
            }

            if ($berita === []) {
                throw new RuntimeException('Tidak ada berita yang dapat ditampilkan.');
            }

            usort($berita, fn ($a, $b) => ($b['tanggal'] ? strtotime($b['tanggal']) : 0) <=> ($a['tanggal'] ? strtotime($a['tanggal']) : 0));

            return array_slice($berita, 0, 5);
        });
    }

    public function ayat(): array
    {
        $referensi = self::AYAT[(now()->dayOfYear - 1) % count(self::AYAT)];
        [$nomor, $ayat] = array_map('intval', explode(':', $referensi));

        return $this->muat("ayat:{$referensi}", 2592000, 31536000, function () use ($referensi, $nomor, $ayat) {
            $edisi = $this->ambilJson("https://api.alquran.cloud/v1/ayah/{$referensi}/editions/quran-uthmani,id.indonesian")['data'] ?? null;
            if (! is_array($edisi)) {
                throw new RuntimeException('Format ayat tidak sesuai.');
            }

            $arab = $terjemahan = $surah = null;
            foreach ($edisi as $bagian) {
                if (! is_array($bagian) || ($bagian['surah']['number'] ?? null) !== $nomor
                    || ($bagian['numberInSurah'] ?? null) !== $ayat
                    || ! is_string($bagian['text'] ?? null) || trim($bagian['text']) === '') {
                    continue;
                }
                if (($bagian['edition']['identifier'] ?? null) === 'quran-uthmani') {
                    $arab = $bagian['text'];
                    $surah = $bagian['surah']['englishName'] ?? null;
                } elseif (($bagian['edition']['identifier'] ?? null) === 'id.indonesian') {
                    $terjemahan = $bagian['text'];
                }
            }

            if (! $arab || ! $terjemahan || ! is_string($surah) || trim($surah) === '') {
                throw new RuntimeException('Ayat atau terjemahan tidak tersedia.');
            }

            return compact('arab', 'terjemahan', 'surah', 'nomor', 'ayat');
        });
    }

    private function ambilJson(string $url): array
    {
        $data = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(12)
            ->withoutRedirecting()
            ->get($url)
            ->throw()
            ->json();

        if (! is_array($data)) {
            throw new RuntimeException('Respons API tidak valid.');
        }

        return $data;
    }

    /**
     * Cache bersama untuk seluruh karyawan. Lock mencegah banyak permintaan
     * keluar saat cache habis; kegagalan API tidak menimpa data terakhir.
     */
    private function muat(string $jenis, int $ttl, int $retensi, Closure $ambil): array
    {
        $key = "dashboard:konten:v1:{$jenis}";
        $lama = Cache::get("{$key}:terakhir");
        $cadangan = ['data' => $lama, 'stale' => $lama !== null];

        $aktif = Cache::get($key);
        if (is_array($aktif)) {
            return $aktif;
        }

        try {
            return Cache::lock("{$key}:lock", 18)->block(13, function () use ($key, $ttl, $retensi, $ambil, $cadangan) {
                $aktif = Cache::get($key);
                if (is_array($aktif)) {
                    return $aktif;
                }

                try {
                    $data = $ambil();
                } catch (Throwable) {
                    Cache::put($key, $cadangan, 60);

                    return $cadangan;
                }

                $hasil = ['data' => $data, 'stale' => false];
                Cache::put("{$key}:terakhir", $data, $retensi);
                Cache::put($key, $hasil, $ttl);

                return $hasil;
            });
        } catch (LockTimeoutException) {
            return Cache::get($key, $cadangan);
        }
    }
}
