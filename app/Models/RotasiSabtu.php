<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class RotasiSabtu extends Model
{
    protected $table = 'rotasi_sabtu';

    protected $primaryKey = 'mulai';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['mulai' => 'date', 'anggota' => 'array'];
    }

    /** Versi yang bertumpang tindih dengan rentang, terbaru di urutan pertama. */
    public static function untukRentang(CarbonInterface $awal, CarbonInterface $akhir): Collection
    {
        $sabtuPertama = $awal->copy()->startOfDay()->addDays((6 - $awal->dayOfWeekIso + 7) % 7);
        if ($sabtuPertama->gt($akhir)) {
            return collect();
        }

        $mulai = $awal->toDateString();
        $sebelumnya = static::query()->selectRaw('MAX(mulai)')->where('mulai', '<=', $mulai);

        return static::query()
            ->where('mulai', '<=', $akhir->toDateString())
            ->where(fn ($query) => $query->where('mulai', '>=', $mulai)->orWhere('mulai', '=', $sebelumnya))
            ->orderByDesc('mulai')
            ->get();
    }

    public function kelompokPada(CarbonInterface $tanggal): string
    {
        $pekan = intdiv((int) $this->mulai->diffInDays($tanggal->copy()->startOfDay()), 7);

        return $pekan % 2 === 0 ? $this->kelompok_awal : ($this->kelompok_awal === 'A' ? 'B' : 'A');
    }
}
