# E-Presensi BPRS

**PT BPRS Barkah Gemadana** · Dokumentasi aplikasi web

Karyawan mencatat jam masuk dan pulang, mengajukan izin, serta memantau sisa cuti. Direksi memutuskan pengajuan. HR dan Admin mengelola jadwal, memeriksa catatan kehadiran, dan menyiapkan laporan bulanan.

[Hak akses](#hak-akses) · [Presensi](#presensi) · [Pengajuan](#pengajuan-dan-cuti) · [KPI](#kpi-disiplin) · [Instalasi](#instalasi-lokal) · [Produksi](#produksi-di-hostinger) · [Konfigurasi](#konfigurasi-dan-pemeliharaan) · [Bantuan](#pemecahan-masalah)

## Hak akses

| Portal | Cara masuk | Fungsi utama |
| --- | --- | --- |
| **Karyawan** `/` | NIK atau nama pengguna beserta kata sandi. Bisa juga dengan passkey terdaftar. | Presensi, riwayat, kehadiran rekan secabang, uang harian, pengajuan, pengumuman, dan profil |
| **Panel** `/panel` | Email dan kata sandi | Pemantauan, persetujuan, laporan, dan pengaturan sesuai peran |

Ketiga peran panel dapat melihat daftar pengajuan, memantau presensi, serta mengunduh laporan dan KPI dalam format CSV.

| Peran | Kewenangan |
| --- | --- |
| **Direksi** | Menyetujui atau menolak pengajuan, lembur, pulang lebih awal, dan presensi luar kantor. |
| **HR** | Mengelola karyawan, departemen, jadwal, rotasi Sabtu, hari libur, pengumuman, QR, dan pengaturan. Mengoreksi presensi dan menandai pengajuan sebagai diketahui. |
| **Admin** | Menjalankan fungsi HR, mengatur lokasi kantor dan jam kerja, mengelola akun panel, serta memeriksa log aktivitas. |

**Hanya Direksi yang dapat mengambil keputusan.** Tombol **Tandai diketahui** mencatat bahwa HR atau Admin telah membaca pengajuan. Status persetujuan tetap sama.

## Presensi

Buka **Presensi hari ini** di dasbor karyawan dan izinkan akses lokasi. Pilih metode yang tersedia, lalu periksa jam yang muncul setelah presensi berhasil. Aplikasi mengikuti waktu server **WITA** (`Asia/Makassar`).

| Metode | Cara menggunakan | Batas lokasi |
| --- | --- | --- |
| **Absen langsung** | Tekan **Absen Masuk** atau **Absen Pulang** tanpa foto atau QR. | Di dalam radius cabang yang diizinkan, dengan akurasi GPS yang valid. |
| **QR kantor** | Pindai kode cabang dengan kamera. Aplikasi tetap memeriksa GPS. | Di dalam radius cabang yang sesuai dengan QR. |
| **Swafoto** | Ambil foto dan kirim lokasi. | Di kantor atau di luar kantor sesuai penugasan dan izin karyawan. |

### Presensi di luar kantor

| Kondisi | Hasil |
| --- | --- |
| Tugas luar sudah disetujui untuk hari tersebut | Karyawan tetap presensi dengan swafoto dan GPS. Sistem melewati pemeriksaan radius kantor. |
| HR mengizinkan presensi luar kantor, tetapi belum ada tugas luar yang disetujui | Karyawan mengisi tujuan. Sistem menahan catatan sampai Direksi memutuskan. |
| Kedua kondisi di atas tidak terpenuhi | Sistem menolak presensi di luar radius. |

Catatan **ditahan** belum menjadi bukti hadir dalam rekap. Jika Direksi menyetujui, sistem memakai jam asli saat karyawan melakukan presensi. Jika jam masuk masih ditahan, jam pulang ikut menunggu keputusan. Gunakan **Koreksi Presensi** untuk memperbaiki catatan yang sudah disetujui.

<details>
<summary><strong>Jadwal, rotasi Sabtu, dan pemeriksaan lokasi</strong></summary>

- Sistem memeriksa cabang utama dan cabang tambahan yang diberikan kepada karyawan. Radius mengikuti pengaturan setiap cabang.
- Hari libur mengesampingkan jadwal. Pada hari Sabtu, anggota rotasi mengikuti kelompok yang bertugas pada tanggal tersebut. Karyawan lain mengikuti jadwal masing-masing.
- Jika belum ada jadwal pribadi, sistem menggunakan jam kerja pertama berdasarkan kode untuk Senin–Jumat. Pastikan jam kerja tersebut sudah sesuai.
- Presensi masuk harus berada dalam rentang waktu yang diizinkan. Sistem mencegah pencatatan ganda serta presensi saat izin, sakit, atau cuti telah disetujui.
- Secara bawaan, sistem menolak presensi jika ketidakpastian lokasi melebihi 100 m. Jika nilainya di atas 50 m hingga 100 m, sistem dapat menandai presensi untuk ditinjau. Lokasi masuk yang sama persis dengan tiga catatan sebelumnya juga dapat ditandai.

</details>

<details>
<summary><strong>Pengaturan QR kantor</strong></summary>

HR atau Admin mengaktifkan QR di **Pengaturan**, lalu membuka **QR Kantor** untuk cabang yang dipilih.

| Mode | Penempatan | Masa berlaku |
| --- | --- | --- |
| Tetap | Cetak dan pasang di dalam kantor. | Berlaku sampai petugas memilih **Ganti QR**. Ganti juga cetakan lama. |
| Berganti | Tampilkan pada layar yang terhubung ke internet. | Kode berubah setiap 60 detik secara bawaan. Server menerima interval saat ini dan satu interval sebelumnya. |

Saat QR aktif, opsi pendamping absen langsung mengikuti penugasan. Karyawan kantor melihat pemindai QR. Karyawan lapangan atau yang sedang bertugas di luar melihat opsi swafoto. Izin luar kantor tidak melonggarkan radius untuk QR maupun absen langsung.

QR dan absen langsung tidak menyimpan foto wajah. Pemeriksaan lokasi di peramban memiliki keterbatasan dalam mendeteksi manipulasi GPS. Tinjau pola yang tidak wajar melalui **Monitoring**.

</details>

<details>
<summary><strong>Pulang lebih awal, lembur, dan koreksi jam</strong></summary>

Misalnya, jadwal pulang pukul **17.00 WITA** dengan toleransi 5 menit dan batas lembur 30 menit.

| Waktu pulang | Tindakan |
| --- | --- |
| Sebelum 16.55 | Isi alasan. Pulang lebih awal memengaruhi KPI sampai Direksi menyetujuinya. |
| 16.55 hingga sebelum 17.30 | Catat kepulangan seperti biasa. |
| Mulai 17.30 | Isi keterangan pekerjaan untuk pengajuan lembur kepada Direksi. |

Jika karyawan batal pulang pada hari yang sama, Direksi dapat membuka kembali presensi pulang saat menolak pengajuan pulang lebih awal. Karyawan kemudian melakukan presensi lagi saat benar-benar pulang. Lembur lintas tengah malam belum didukung.

HR atau Admin dapat mengoreksi jam pada hari kerja hingga 31 hari ke belakang dengan alasan minimal 10 karakter. Sistem menyimpan jam awal, petugas, dan waktu perubahan. Koreksi jam pulang terblokir selama pengajuan lembur atau pulang lebih awal masih menunggu atau sudah disetujui. Jika pengajuan ditolak, koreksi menghapus data pengajuan terkait dan menyimpan jejaknya di log.

</details>

## Pengajuan dan cuti

Karyawan memilih jenis pengajuan dan tanggal, memeriksa estimasi hari kerja serta dampaknya pada saldo, lalu mengirim pengajuan. Direksi meninjau permohonan. Karyawan dapat melihat keputusan di riwayat pengajuan.

| Jenis pengajuan | Dampak pada saldo cuti tahunan |
| --- | --- |
| Izin atau sakit dengan surat dan keterangan minimal 5 karakter | Saldo tetap. |
| Izin atau sakit tanpa salah satu syarat tersebut | Saldo berkurang sesuai jumlah hari kerja. |
| Cuti tahunan | Saldo berkurang sesuai jumlah hari kerja. |
| Tugas luar | Saldo tetap. Karyawan wajib mencantumkan tujuan dan tetap presensi. |

**Contoh saldo.** Karyawan mengajukan cuti 4 hari kerja dengan sisa 2 hari. Sistem memakai 2 hari dari tahun berjalan dan meminjam 2 hari dari tahun berikutnya. Jika saldo tahun berikutnya kurang dari 2 hari, pengajuan tidak dapat dikirim.

- Hari libur dan hari tanpa jadwal tidak mengurangi saldo. Pengajuan aktif tidak boleh bertumpang tindih.
- Pengajuan berstatus **Menunggu** atau **Disetujui** ikut memakai saldo bila jenisnya memotong cuti. Penolakan atau pembatalan mengembalikan saldo tersebut.
- Pisahkan pengajuan yang memotong saldo per tahun kalender. Pengajuan sakit dapat diajukan hingga 7 hari ke belakang secara bawaan.

<details>
<summary><strong>Fitur tambahan · Cuti melahirkan dan koreksi tanggal cuti</strong></summary>

Bagian ini berlaku jika pembaruan terkait sudah terpasang. Periksa daftar jenis pengajuan dan opsi **Koreksi tanggal** pada versi yang digunakan.

**Cuti melahirkan** berlangsung tiga bulan kalender tanpa memotong saldo tahunan. Sistem menghitung tanggal akhir secara otomatis. Misalnya, cuti yang dimulai 15 Januari berakhir 14 April. Jika tanggal yang sama tidak tersedia pada bulan tujuan, sistem memakai hari terakhir bulan tersebut.

**Perpanjangan** memerlukan surat dokter dan tanggal akhir. Tanggal mulai harus tepat sehari setelah periode yang disetujui berakhir. Aplikasi membatasi keseluruhan periode hingga enam bulan sejak awal cuti. Rekap mengelompokkan hari kerja yang disetujui sebagai cuti.

**Koreksi tanggal cuti tahunan** hanya tersedia bagi Admin untuk pengajuan yang menunggu atau telah disetujui. Masukkan rentang baru dan alasan minimal 5 karakter. Setelah koreksi, Direksi perlu memutuskan kembali dan HR perlu menandai ulang. Periksa rekap periode yang terdampak.

</details>

## Uang harian

HR mengatur skema per karyawan di **Rekap Tunjangan → Skema uang harian**. Admin dapat melihatnya. Karyawan yang belum diatur memakai uang harian biasa.

| Skema | Perhitungan |
| --- | --- |
| **Uang harian** | Makan Rp30.000 dan transport Rp20.000 per hari hadir. Terlambat di kantor hanya mendapat transport. Dapat diberi tambahan tetap per bulan, misalnya Rp100.000 untuk keliling pasar. |
| **Fasilitas mobil kantor** | Uang makan Rp30.000 per hari hadir, tanpa transport. |
| **Tetap bulanan** | Nominal tetap, misalnya Rp3.750.000 untuk Direktur Utama, ditambah uang makan Rp30.000 per hari hadir. Tanpa transport harian. |

- Pada semua skema, uang makan tidak dihitung saat terlambat di kantor.
- Skema berlaku mulai bulan yang dipilih dan tidak mengubah rekap bulan sebelumnya.
- Nominal bulanan dihitung penuh sejak awal bulan, tanpa melihat jumlah kehadiran. Periksa karyawan yang masuk atau berhenti di tengah bulan.
- Nominal bulanan berhenti setelah bulan akun dinonaktifkan.
- Penerima harus terdaftar di menu **Karyawan**. Akun panel Direksi saja tidak masuk rekap.

## Kehadiran rekan

Kartu **Kehadiran hari ini** di dasbor karyawan menampilkan rekan satu cabang utama yang sudah atau belum hadir. Jam masuk, keterlambatan, foto, dan lokasi tidak ditampilkan. Izin, sakit, cuti, dan libur perorangan digabung sebagai **Tidak bertugas**.

## KPI disiplin

KPI mengukur kedisiplinan kehadiran per bulan. Perhitungan mengabaikan tanggal mendatang dan hari ini jika karyawan belum presensi. Hari efektif adalah hari kerja setelah dikurangi izin, sakit, dan cuti yang disetujui.

| Komponen | Bobot awal | Perhitungan |
| --- | ---: | --- |
| Kehadiran | 40% | Hari hadir ÷ hari efektif × 100 |
| Ketepatan waktu | 40% | Hari hadir tepat waktu ÷ hari hadir × 100 |
| Disiplin | 20% | 100 dikurangi penalti, dengan nilai minimum 0 |

**Penalti bawaan** adalah 0,2 poin per menit keterlambatan, 10 poin per hari alpa, dan 2 poin per kejadian pulang lebih awal yang belum disetujui. HR atau Admin dapat menyesuaikan bobot, penalti, dan batas kategori di **Pengaturan**.

<details>
<summary><strong>Contoh perhitungan dan kategori nilai</strong></summary>

Seorang karyawan hadir selama 20 dari 20 hari efektif. Ia terlambat dua kali dengan total 30 menit, tanpa alpa atau pulang lebih awal.

| Komponen | Nilai | Kontribusi |
| --- | ---: | ---: |
| Kehadiran | 20 ÷ 20 × 100 = 100 | 40,0 |
| Ketepatan waktu | 18 ÷ 20 × 100 = 90 | 36,0 |
| Disiplin | 100 − (30 × 0,2) = 94 | 18,8 |
| **Skor akhir** | **Sangat Baik** | **94,8** |

Batas kategori bawaan adalah **Sangat Baik** mulai 90, **Baik** mulai 80, **Cukup** mulai 70, dan **Perlu Pembinaan** di bawah 70. Jika bobot berubah, sistem membagi jumlah nilai tertimbang dengan total bobot.

Jika tidak ada hari efektif, nilai kehadiran dan ketepatan masing-masing 100. Jika ada hari efektif tetapi karyawan tidak pernah hadir, keduanya bernilai 0.

</details>

---

## Instalasi lokal

Proyek menggunakan **Laravel 13**, **PHP 8.4.1 atau lebih baru dalam seri 8.x**, dan **Composer 2**. Siapkan ekstensi `gd`, `mbstring`, `fileinfo`, serta `pdo_sqlite` untuk SQLite atau `pdo_mysql` untuk MySQL.

> `composer.json` mengizinkan PHP mulai 8.3, tetapi beberapa paket Symfony di `composer.lock` memerlukan setidaknya 8.4.1. Periksa versi PHP yang digunakan terminal dengan `php -v`.

### Menjalankan aplikasi

Jalankan dari direktori yang berisi `artisan` pada **salinan baru** proyek. Contoh ini menggunakan SQLite dan terminal macOS atau Linux. Jika proyek sudah memiliki kunci aplikasi, lewati langkah pembuatan kunci.

```bash
composer install
composer check-platform-reqs
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan serve
```

Buka [portal karyawan](http://localhost:8000/) atau [panel pengelola](http://localhost:8000/panel). Seeder membuat data awal dan akun Admin sesuai `ADMIN_EMAIL`. Jika `ADMIN_PASSWORD` kosong, catat sandi acak yang tampil saat akun dibuat, lalu segera ganti.

<details>
<summary><strong>Data contoh dan akun panel untuk pengujian</strong></summary>

Jalankan perintah berikut di terminal kedua dengan basis data lokal khusus pengujian. `DemoSeeder` dapat memperbarui akun dengan NIK yang sama.

```bash
php artisan db:seed --class=DemoSeeder
php artisan presensi:buat-pengguna direksi@example.test "Direksi Uji" --role=direksi
php artisan presensi:buat-pengguna hr@example.test "HR Uji" --role=hr
```

Gunakan salah satu NIK `1001` hingga `1006` dengan kata sandi awal `karyawan123`. Ikuti arahan untuk mengganti kata sandi di **Profil**. Untuk menguji presensi, sesuaikan koordinat cabang dan jadwal akun uji terlebih dahulu.

</details>

### Pengujian sebelum rilis

```bash
composer test
composer audit
```

Pastikan pengujian menggunakan basis data terpisah. Konfigurasi `phpunit.xml` menggunakan SQLite di memori. Tinjau hasil pengujian dan audit dependensi sebelum melanjutkan.

- [ ] Uji akses Karyawan, HR, Direksi, dan Admin dengan akun berbeda.
- [ ] Coba presensi di dalam dan di luar radius, termasuk saat izin lokasi ditolak.
- [ ] Uji giliran Sabtu, hari libur, dan pengajuan yang meminjam saldo tahun berikutnya.
- [ ] Cocokkan jam asli, hasil persetujuan, dan koreksi dengan rekap, KPI, serta ekspor CSV.
- [ ] Periksa kamera, passkey, dan fitur tambahan yang aktif pada ponsel yang digunakan karyawan.

## Produksi di Hostinger

Arahkan direktori web ke `public/` dan simpan `.env` serta berkas privat di luar direktori publik. Pastikan PHP di terminal dan server web memenuhi persyaratan Composer. Gunakan HTTPS untuk mengakses aplikasi dari ponsel.

<details>
<summary><strong>1. Pemasangan pertama dan konfigurasi lingkungan</strong></summary>

Siapkan basis data MySQL, unggah kode proyek, lalu buka direktori yang memuat `artisan` melalui SSH. Pastikan proses PHP dapat menulis ke `storage/` dan `bootstrap/cache/`.

```bash
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
cp -n .env.example .env
```

Sesuaikan nilai contoh berikut di `.env`. Gunakan alamat Admin dan kredensial basis data milik lingkungan tersebut.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://presensi.example.com
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_pengguna
DB_PASSWORD="ganti_dengan_sandi_database"
SESSION_SECURE_COOKIE=true
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=
PAKSA_GANTI_SANDI=true
WEBAUTHN_RP_ID=presensi.example.com
```

**Buat kunci hanya untuk instalasi baru dengan `APP_KEY` kosong.** Untuk pemindahan atau pembaruan, pertahankan kunci lama agar QR tetap dan data terenkripsi tetap dapat digunakan.

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Simpan sandi awal Admin, masuk ke panel, lalu ganti sandi. Atur **Lokasi Kantor**, radius, **Jam Kerja**, dan **Hari Libur** sebelum menambahkan karyawan. Buat akun HR dan Direksi di **Akun Panel**. Gunakan data operasional yang telah diperiksa, tanpa menjalankan `DemoSeeder`.

</details>

<details>
<summary><strong>2. Penjadwalan dan retensi foto</strong></summary>

Periksa `php artisan schedule:list` sebelum mengaktifkan cron. Tugas `presensi:bersihkan-foto` menghapus foto presensi yang melewati masa retensi pada tanggal 1 setiap bulan pukul 02.00 WITA. Pastikan masa retensi dan cadangan telah ditinjau.

Di hPanel, atur satu pekerjaan cron setiap menit. Sesuaikan direktori proyek dan lokasi PHP berdasarkan hasil `pwd` serta `command -v php` di server.

```bash
cd "$HOME/presensibprs" && php artisan schedule:run
```

Jika penjadwal sudah berjalan, gunakan pekerjaan cron yang sama untuk tugas tambahan.

</details>

<details>
<summary><strong>3. Pembaruan aplikasi yang sudah berjalan</strong></summary>

Cadangkan basis data, `.env`, dan berkas privat. Uji pemulihan di lingkungan terpisah. Periksa `git status`, selesaikan perubahan lokal, lalu pasang versi yang sudah diuji. Jika menggunakan Git, jalankan `git pull --ff-only` pada cabang rilis yang benar.

```bash
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan config:clear
php artisan migrate:status
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan schedule:list
```

Periksa kembali kedua portal, satu catatan presensi, akses berkas privat, dan rekap. Saat berpindah dari penyimpanan lama, cocokkan lokasi foto di `storage/app/public/uploads/absensi` dengan penyimpanan privat sebelum menghapus salinan lama.

</details>

<details>
<summary><strong>Fitur tambahan · Pengingat dan notifikasi Web Push</strong></summary>

Gunakan panduan ini jika proyek sudah menyertakan `config/pengingat.php`, migrasi langganan, dan paket `minishlink/web-push`.

1. Siapkan `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, dan `VAPID_SUBJECT` di `.env`. Gunakan alamat kontak TI yang valid untuk subjek, misalnya `mailto:it@example.com`. Simpan kunci privat hanya di server.
2. Periksa `APP_URL`, akses HTTPS ke `/pengingat-sw.js`, dan jadwal setiap menit. Setelah mengubah konfigurasi, jalankan `php artisan config:cache`.
3. Aktifkan pengingat dari dasbor karyawan pada perangkat pribadi. Di iPhone, tambahkan aplikasi ke Layar Utama dan buka dari ikon tersebut.
4. Jalankan `php artisan presensi:ingatkan-pulang --dry-run` untuk memeriksa kandidat tanpa mengirim pesan. Jika tersedia, gunakan menu **Uji Notifikasi** dengan akun uji.

Karyawan yang sudah masuk dan belum pulang mendapat pengingat mulai 10 menit sebelum jadwal pulang dan pengingat susulan mulai 5 menit setelahnya. Versi dengan modul notifikasi lanjutan juga mengirim kabar persetujuan Direksi dan pengingat mengaji mulai pukul 16.00 WITA. Pengingat tidak mencatat presensi otomatis.

</details>

## Konfigurasi dan pemeliharaan

Nilai awal berada di [config/presensi.php](config/presensi.php). Untuk parameter yang dapat diedit melalui **Pengaturan**, nilai di tabel `pengaturan` menggantikan nilai awal.

<details>
<summary><strong>Parameter dan nilai bawaan</strong></summary>

| Parameter | Nilai awal |
| --- | --- |
| `gps.akurasi_maks` / `gps.review_akurasi` | 100 m / 50 m |
| `foto.maks_kb` / `foto.retensi_bulan` | 1.500 KB / 12 bulan |
| `izin.lampiran_maks_kb` | 2.048 KB |
| `izin.sakit_mundur_hari` / `izin.maks_rentang_hari` | 7 hari / 366 hari |
| `cuti.jatah_tahunan` | 12 hari |
| `pulang.toleransi_menit` / `lembur.minimal_menit` | 5 menit / 30 menit |
| `koreksi.maks_hari_mundur` | 31 hari |
| `qr.aktif` / `qr.mode` | Nonaktif / tetap |
| `qr.berlaku_detik` | 60 detik, rentang 15–600 detik |
| `kpi.bobot_kehadiran` / `kpi.bobot_ketepatan` / `kpi.bobot_disiplin` | 40 / 40 / 20 |

</details>

<details>
<summary><strong>Akun, passkey, dan penyimpanan berkas</strong></summary>

- Portal menggunakan guard `karyawan` dan `user`. Aplikasi membatasi percobaan masuk, memperbarui sesi setelah autentikasi, dan memeriksa hak akses pada rute panel.
- Jika `PAKSA_GANTI_SANDI=true`, pemegang sandi sementara hanya dapat membuka **Profil** atau keluar sampai sandi diganti. Reset sandi oleh HR atau Admin mencabut passkey lama.
- Karyawan dapat mendaftarkan hingga 5 perangkat dengan konfirmasi sandi, lalu masuk dengan Face ID, sidik jari, atau Windows Hello sesuai dukungan perangkat. WebAuthn menggunakan verifikasi perangkat dan tantangan sekali pakai yang berlaku 5 menit. Server menyimpan kunci publik untuk verifikasi.
- `WEBAUTHN_RP_ID` berisi nama domain tanpa protokol atau port. Jika kosong, aplikasi memakai host dari `APP_URL`. Perubahan ID ini dapat mengharuskan pendaftaran ulang.
- Foto dan lampiran disimpan di `storage/app/private`. Akses berkas melalui [BerkasController](app/Http/Controllers/BerkasController.php). Hindari membuka direktori tersebut untuk akses publik.
- Nonaktifkan akun karyawan yang sudah tidak digunakan agar riwayatnya tetap tersedia. Admin dapat meninjau perubahan melalui **Log Aktivitas**.

</details>

<details>
<summary><strong>Peta kode dan basis data</strong></summary>

| Lokasi | Isi |
| --- | --- |
| [routes/web.php](routes/web.php) | Rute karyawan, panel, otorisasi, dan akses berkas |
| [app/Http](app/Http) | Controller, validasi permintaan, dan middleware |
| [app/Services](app/Services) | Aturan presensi, jadwal, pengajuan, koreksi, dan perhitungan KPI |
| [app/Enums](app/Enums) | Jenis pengajuan, status harian, keputusan, dan kategori KPI |
| [resources/views](resources/views) | Tampilan Blade untuk kedua portal |
| [database/migrations](database/migrations) | Perubahan skema dan penyesuaian data lama |
| [routes/console.php](routes/console.php) | Penjadwalan tugas Artisan |
| [tests](tests) | Pengujian unit dan fitur |

Saat mengubah aturan, periksa layanan terkait dan tambahkan pengujian. `RekapService` menyusun status harian yang digunakan `KpiService`. Untuk membandingkan data, bedakan `presensi_tahan` dari `presensi`.

Kolom `pengajuan_izin.status` menyimpan **jenis pengajuan**. Kolom `status_approved` menyimpan **keputusan** dengan kode 0 untuk menunggu, 1 untuk disetujui, 2 untuk ditolak, dan 3 untuk dibatalkan. Cocokkan jenis yang tersedia dengan `JenisPengajuan` pada versi terpasang.

</details>

## Pemecahan masalah

| Gejala | Pemeriksaan pertama |
| --- | --- |
| Lokasi atau kamera tidak terbaca | Buka aplikasi melalui HTTPS atau `localhost`. Periksa izin perangkat dan izin situs di peramban. |
| Absen langsung ditolak di kantor | Periksa akurasi GPS, cabang yang diizinkan, koordinat, dan radius. Coba lagi di area terbuka. |
| QR tidak berlaku | Pastikan QR sesuai cabang. Perbarui cetakan atau muat ulang layar QR dan periksa waktu server. |
| Karyawan hanya bisa membuka Profil | Ganti sandi sementara. Jika passkey dicabut setelah reset, daftarkan kembali perangkat. |
| Jam belum masuk rekap | Cek status **Ditahan**, keputusan Direksi, jadwal, dan hari libur sebelum membuat koreksi. |
| Foto atau lampiran tidak tampil | Jalankan `php artisan presensi:cek-berkas --nik=1001` dengan NIK yang sesuai. Periksa izin disk privat. |
| Perubahan konfigurasi belum terbaca | Periksa `.env` dan nilai di **Pengaturan**, lalu bangun ulang cache dengan `php artisan config:cache`. |
| Halaman selain beranda mengembalikan 404 | Periksa direktori `public/`, berkas `.htaccess`, dan aturan penulisan ulang URL di server. |
| Server mengembalikan 500 | Periksa `storage/logs/laravel.log`, versi PHP, migrasi, dan izin tulis. Pertahankan `APP_DEBUG=false` di produksi. |

[Kembali ke awal](#e-presensi-bprs)
