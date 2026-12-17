<?php

namespace Tests\Feature;

use App\Services\UjiPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\MembuatData;
use Tests\TestCase;

class UjiNotifikasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_uji_terbatas_pada_penerima_pilihan(): void
    {
        $this->siapkanMaster();
        config(['pengingat' => ['subject' => 'test', 'publicKey' => 'test', 'privateKey' => 'test']]);
        foreach (['1001', '1002', '1003', '1004'] as $nik) {
            $this->buatKaryawan($nik, ['aktif' => $nik !== '1004']);
            DB::table('pengingat_pulang')->insert(['nik' => $nik, 'perangkat' => hash('sha256', $nik), 'langganan' => 'dummy']);
        }
        $url = route('panel.uji.index');
        $this->actingAs($this->buatAdmin('hr'), 'user')->post($url)->assertForbidden();
        $this->actingAs($this->buatAdmin(), 'user')->get($url)->assertOk()->assertSee('1001');
        foreach ([[], ['1004'], ['1001', '1001'], ['1001', '9999']] as $list) {
            $this->post($url, ['nik' => $list])->assertSessionHasErrors();
        }
        $this->travel(2)->minutes();
        $mock = $this->mock(UjiPush::class);
        foreach ([['1001'], ['1001', '1002']] as $list) {
            $mock->shouldReceive('kirim')->once()->withArgs(fn ($rows) => $rows->pluck('nik')->sort()->values()->all() === $list)
                ->andReturn([hash('sha256', '1001') => 'diterima']);
            $this->post($url, ['nik' => $list])->assertSessionHas('hasil_uji', fn ($hasil) => count($hasil) === count($list) && str_contains(implode(' ', $hasil), 'diterima'));
        }
        $this->assertSame(4, DB::table('pengingat_pulang')->whereNull('terakhir')->count());
    }
}
