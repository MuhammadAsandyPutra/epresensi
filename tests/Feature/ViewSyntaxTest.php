<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Pengaman: setiap view Blade harus dapat dikompilasi menjadi PHP yang valid.
 *
 * Kesalahan Blade (mis. @if yang tidak tertutup, atau direktif yang menempel pada huruf seperti "Anda@if", yang
 * tidak diproses Blade sehingga @endif sesudahnya menjadi yatim) baru ketahuan saat halaman dibuka, lalu menjadi
 * error 500 bagi SEMUA pengguna halaman itu. Test ini menangkapnya tanpa harus membuka halaman satu per satu.
 */
class ViewSyntaxTest extends TestCase
{
    public function test_semua_view_blade_dapat_dikompilasi_menjadi_php_yang_valid(): void
    {
        $akar = resource_path('views');
        $gagal = [];
        $jumlah = 0;

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($akar, \FilesystemIterator::SKIP_DOTS)) as $berkas) {
            if (! str_ends_with($berkas->getFilename(), '.blade.php')) {
                continue;
            }

            $jumlah++;
            try {
                // TOKEN_PARSE melempar ParseError bila hasil kompilasi bukan PHP yang valid (mis. "endif" tanpa "if").
                token_get_all(Blade::compileString(file_get_contents($berkas->getPathname())), TOKEN_PARSE);
            } catch (\Throwable $e) {
                $gagal[] = str_replace($akar . DIRECTORY_SEPARATOR, '', $berkas->getPathname()) . ': ' . $e->getMessage();
            }
        }

        $this->assertGreaterThan(20, $jumlah, 'Folder view tidak terbaca.');
        $this->assertSame([], $gagal, "View dengan sintaks Blade/PHP rusak:\n" . implode("\n", $gagal));
    }

    public function test_tidak_ada_direktif_blade_yang_menempel_pada_kata(): void
    {
        $salah = [];
        $akar = resource_path('views');

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($akar, \FilesystemIterator::SKIP_DOTS)) as $berkas) {
            if (! str_ends_with($berkas->getFilename(), '.blade.php')) {
                continue;
            }
            foreach (file($berkas->getPathname()) as $no => $baris) {
                // "kata@if" / "kata@endif": Blade mengabaikan @ yang menempel pada huruf/angka/tanda kurung penutup.
                if (preg_match('/[A-Za-z0-9_)]@(if|elseif|else|endif|foreach|endforeach|forelse|endforelse|unless|endunless|isset|endisset|php|endphp|auth|endauth|can|endcan)\b/', $baris)) {
                    $salah[] = str_replace($akar . DIRECTORY_SEPARATOR, '', $berkas->getPathname()) . ':' . ($no + 1);
                }
            }
        }

        $this->assertSame([], $salah, "Direktif menempel pada kata (tidak diproses Blade):\n" . implode("\n", $salah));
    }
}
