<?php

namespace App\Models;

use App\Enums\JenisSkema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Skema uang harian per karyawan, berlaku mulai bulan tertentu sampai ada skema berikutnya.
 * Skema baru tidak mengubah rekap bulan sebelumnya. Karyawan tanpa baris memakai uang harian biasa.
 */
class SkemaTunjangan extends Model
{
    /** Isian awal di formulir. HR dapat menggantinya per karyawan. */
    public const USULAN_BULANAN = 3750000;

    public const USULAN_TAMBAHAN = 100000;

    public const MAKS_NOMINAL = 100000000;

    protected $table = 'skema_tunjangan';

    protected $fillable = ['nik', 'berlaku_mulai', 'jenis', 'nominal'];

    protected $attributes = ['jenis' => 'harian', 'nominal' => 0];

    protected function casts(): array
    {
        return ['jenis' => JenisSkema::class, 'nominal' => 'integer'];
    }

    /**
     * Skema yang berlaku pada satu bulan (format Y-m).
     *
     * @param  array<int, string>  $niks
     * @return Collection<string, self> nik => skema; karyawan tanpa skema tidak ada di hasil
     */
    public static function berlakuPada(string $bulan, array $niks): Collection
    {
        return static::query()->whereIn('nik', $niks)->where('berlaku_mulai', '<=', $bulan)
            ->orderBy('berlaku_mulai')->get()->keyBy('nik');
    }

    public function harian(): bool
    {
        return $this->jenis === JenisSkema::Harian;
    }

    /** Contoh: "Uang harian + Rp100.000/bulan". Skema selain uang harian hanya mendapat uang makan, tanpa transport. */
    public function ringkas(): string
    {
        $rp = 'Rp'.number_format($this->nominal, 0, ',', '.').'/bulan';

        return match (true) {
            $this->jenis === JenisSkema::Bulanan => $this->jenis->label().' '.$rp.' + uang makan',
            $this->harian() && $this->nominal > 0 => $this->jenis->label().' + '.$rp,
            $this->jenis === JenisSkema::MobilKantor => $this->jenis->label().' + uang makan',
            default => $this->jenis->label(),
        };
    }
}
