<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\MembuatData;
use Tests\TestCase;

class KontenDashboardTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_konten_hanya_untuk_karyawan_dan_parameter_dibatasi(): void
    {
        Http::preventStrayRequests();
        $this->getJson(route('dashboard', ['konten' => 'berita']))->assertUnauthorized();

        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan')
            ->getJson(route('dashboard', ['konten' => 'berita', 'kategori' => 'tidak-valid']))
            ->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_berita_ekonomi_diambil_dari_api_dan_cache_dipakai_saat_api_gagal(): void
    {
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $url = route('dashboard', ['konten' => 'berita', 'kategori' => 'ekonomi']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api-berita-indonesia.vercel.app/antara/ekonomi' => Http::sequence()
                ->push(['data' => ['posts' => [
                    ['title' => 'Judul uji', 'link' => 'https://www.antaranews.com/berita/123/uji', 'pubDate' => '2026-12-10T04:00:00Z'],
                    ['title' => 'Tautan tidak aman', 'link' => 'https://invalid.example/'],
                ]]])
                ->pushStatus(503),
        ]);

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Judul uji')
            ->assertJsonPath('data.0.sumber', 'ANTARA')->assertJsonPath('stale', false);
        $this->getJson($url)->assertOk()->assertJsonPath('stale', false);
        Http::assertSentCount(1);

        $this->travel(16)->minutes();
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.judul', 'Judul uji')
            ->assertJsonPath('stale', true);
        Http::assertSentCount(2);
    }

    public function test_ayat_harian_memadankan_edisi_arab_dan_terjemahan(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 1)->startOfDay());
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        $metadata = ['surah' => ['number' => 2, 'englishName' => 'Al-Baqara'], 'numberInSurah' => 152];
        Http::preventStrayRequests();
        Http::fake([
            'https://api.alquran.cloud/v1/ayah/2:152/editions/quran-uthmani,id.indonesian' => Http::response(['data' => [
                [...$metadata, 'edition' => ['identifier' => 'id.indonesian'], 'text' => 'Terjemahan uji'],
                [...$metadata, 'edition' => ['identifier' => 'quran-uthmani'], 'text' => 'Teks Arab uji'],
            ]]),
        ]);

        $this->getJson(route('dashboard', ['konten' => 'ayat']))
            ->assertOk()->assertJsonPath('data.nomor', 2)->assertJsonPath('data.ayat', 152)
            ->assertJsonPath('data.arab', 'Teks Arab uji')
            ->assertJsonPath('data.terjemahan', 'Terjemahan uji');
    }

    public function test_api_gagal_tanpa_cache_mengembalikan_status_503(): void
    {
        $this->siapkanMaster();
        $this->actingAs($this->buatKaryawan(), 'karyawan');

        Http::preventStrayRequests();
        Http::fake(['https://api-berita-indonesia.vercel.app/cnbc/syariah' => Http::response([], 503)]);

        $this->getJson(route('dashboard', ['konten' => 'berita', 'kategori' => 'syariah']))
            ->assertServiceUnavailable()->assertJsonPath('data', null);
    }
}
