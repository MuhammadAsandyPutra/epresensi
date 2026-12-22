<?php

/*
|--------------------------------------------------------------------------
| Pengaturan Aplikasi Presensi
|--------------------------------------------------------------------------
| Nilai di sini adalah DEFAULT. Sebagian nilai (bobot KPI, jatah cuti, dsb.)
| dapat diubah HR dari menu "Pengaturan" dan disimpan di tabel `pengaturan`;
| nilai di tabel akan menimpa nilai default ini. Akses lewat
| App\Models\Pengaturan::ambil('kpi.bobot_kehadiran').
*/

return [
    // Nama hari (ISO: 1 = Senin ... 7 = Minggu). Dipakai pada tabel konfigurasi_jamkerja.
    'hari' => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'],

    // Hari kerja bawaan bagi karyawan yang belum diatur jadwalnya (Senin-Jumat).
    'hari_kerja_default' => [1, 2, 3, 4, 5],

    'gps' => [
        'akurasi_maks'   => 100, // meter; presensi ditolak bila akurasi GPS lebih buruk dari ini
        'review_akurasi' => 50,  // meter; di atas ini presensi diberi tanda "perlu review" HR
    ],

    'foto' => [
        'disk'          => 'private', // disk PRIVAT (storage/app/private); jangan pakai disk 'public'
        'maks_kb'       => 1500,
        'retensi_bulan' => 12,      // foto presensi lebih tua dari ini dihapus oleh presensi:bersihkan-foto
    ],

    'izin' => [
        'menikah_maks_hari' => 3, // hari kerja per pengajuan
        'sakit_mundur_hari'  => 7, // sakit boleh diajukan mundur maksimal sekian hari
        'lampiran_maks_kb'   => 2048,
        'maks_rentang_hari'  => 366, // rentang satu pengajuan; mencegah loop hari yang sangat panjang (mis. salah ketik tahun)
    ],

    'qr' => [
        // Presensi tanpa foto dengan memindai QR di layar kantor (GPS tetap divalidasi). Nonaktif sampai Admin menyalakannya.
        'aktif' => false,
        // 'tetap'    : QR dicetak/ditempel dan hanya berubah saat Admin menekan "Ganti QR" (tidak butuh perangkat yang selalu menyala).
        // 'berganti' : QR berganti otomatis di layar kantor (lebih aman, butuh tablet/monitor yang selalu menyala).
        'mode' => 'tetap',
        'berlaku_detik' => 60, // hanya mode 'berganti': QR berganti tiap sekian detik; token berlaku 1x-2x nilai ini
    ],

    'pulang' => [
        // Pulang paling lama sekian menit SEBELUM jam pulang dianggap normal: tanpa kotak alasan, tanpa antrean Direksi, tanpa
        // penalti KPI. Menutup selisih jam ponsel/jalan keluar kantor. 0 = tanpa toleransi.
        'toleransi_menit' => 5,
    ],

    'lembur' => [
        // Pulang setelah jam pulang + sekian menit dianggap lembur dan wajib diberi keterangan.
        'minimal_menit' => 30,
    ],

    'koreksi' => [
        // Koreksi presensi oleh HR hanya untuk tanggal sekian hari ke belakang.
        'maks_hari_mundur' => 31,
    ],

    'cuti' => [
        'jatah_tahunan' => 12,
    ],

    'kpi' => [
        'bobot_kehadiran'      => 40,
        'bobot_ketepatan'      => 40,
        'bobot_disiplin'       => 20,
        'penalti_per_menit'    => 0.2, // poin disiplin berkurang per menit terlambat
        'penalti_alpa'         => 10,  // poin disiplin berkurang per hari tanpa keterangan
        'penalti_pulang_cepat' => 2,   // poin disiplin berkurang per kejadian pulang cepat
        'batas_sangat_baik'    => 90,
        'batas_baik'           => 80,
        'batas_cukup'          => 70,
    ],

    'keamanan' => [
        // true  : karyawan yang belum mengganti sandi bawaan hanya bisa membuka halaman Profil (presensi diblokir sampai diganti).
        // false : hanya diingatkan dengan popup (bisa ditunda sampai keluar akun).
        'paksa_ganti_sandi' => (bool) env('PAKSA_GANTI_SANDI', true),

        // Biometrik (WebAuthn/passkey). rp_id = domain aplikasi tanpa skema/port; kosong = diambil dari APP_URL.
        // Passkey terikat ke domain ini: mengganti domain membuat semua biometrik terdaftar tidak berlaku.
        'webauthn' => [
            'rp_id' => env('WEBAUTHN_RP_ID'),
            'maks_perangkat' => 5,
            'challenge_detik' => 300,
        ],
    ],
];
