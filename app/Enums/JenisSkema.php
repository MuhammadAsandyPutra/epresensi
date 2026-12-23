<?php

namespace App\Enums;

/** Cara uang harian seorang karyawan dihitung. */
enum JenisSkema: string
{
    case Harian = 'harian';
    case MobilKantor = 'mobil_kantor';
    case Bulanan = 'bulanan';

    public function label(): string
    {
        return match ($this) {
            self::Harian => 'Uang harian',
            self::MobilKantor => 'Fasilitas mobil kantor',
            self::Bulanan => 'Tetap bulanan',
        };
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Harian => 'Makan dan transport per hari hadir. Dapat diberi tambahan tetap per bulan, misalnya untuk keliling pasar.',
            self::MobilKantor => 'Tidak mendapat uang harian karena memakai mobil kantor.',
            self::Bulanan => 'Nominal tetap per bulan sebagai pengganti uang harian, misalnya Direktur Utama dengan mobil pribadi.',
        };
    }
}
