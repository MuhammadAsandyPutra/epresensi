# Skema uang harian dan kehadiran rekan

## Pemasangan

Cadangkan kode, .env dan database dahulu. Coba di staging sebelum produksi. Jalankan dari folder yang memuat artisan. Tidak ada paket Composer atau pengaturan .env baru.

```sh
unzip -o ~/Downloads/epresensi-patch-skema-tunjangan-v2.zip
php artisan migrate --force
php artisan optimize:clear
```

Jalankan migrasi segera setelah berkas disalin. Rekap tunjangan memerlukan tabel baru `skema_tunjangan`, dan penonaktifan karyawan memerlukan kolom baru `karyawan.nonaktif_bulan`.

## Pengaturan awal oleh HR

1. Masuk sebagai HR, lalu buka Rekap Tunjangan → Skema uang harian.
2. Pilih Atur pada karyawan yang memakai mobil kantor, lalu pilih Fasilitas mobil kantor. Uang makan tetap dihitung per hari hadir.
3. Untuk Direktur Utama pilih Tetap bulanan dengan nominal 3.750.000. Uang makan per hari hadir ditambahkan otomatis. Direktur Utama harus terdaftar di menu Karyawan.
4. Untuk karyawan keliling pasar pilih Uang harian dan isi tambahan per bulan, misalnya 100.000.
5. Tentukan bulan mulai berlaku. Bulan sebelumnya tidak berubah.

---

# Koreksi cuti dan pengingat pulang

## Pemasangan

Gunakan salinan pengujian versi epresensi-main (4). Cadangkan kode, .env dan database dahulu. Buka Terminal di folder yang memuat artisan. ZIP ini menimpa berkas dengan nama sama. Bandingkan perubahan lokal terlebih dahulu.

```sh
git switch -c fitur/koreksi-cuti-pengingat
unzip -o ~/Downloads/epresensi-koreksi-pengingat.zip
composer install
php artisan optimize:clear
php artisan migrate
php artisan test
composer audit
```

Jalankan pengujian dengan database SQLite khusus tes. Audit pada saat pembuatan patch melaporkan 55 advisori pada 11 paket yang juga terdapat di lock awal. Tinjau dan tangani temuan sebelum produksi. Di produksi gunakan composer install --no-dev --optimize-autoloader dan php artisan migrate --force setelah pemeriksaan staging. Pastikan URL web mengarah ke public dan PHP CLI sesuai composer.lock. Ekstensi cURL, OpenSSL dan mbstring dibutuhkan untuk push. GMP atau BCMath disarankan.

## Pengaturan Web Push

Buat pasangan kunci sekali per lingkungan dari root proyek.

```sh
php -r 'require "vendor/autoload.php"; $k=Minishlink\WebPush\VAPID::createVapidKeys(); echo "VAPID_PUBLIC_KEY=".$k["publicKey"].PHP_EOL."VAPID_PRIVATE_KEY=".$k["privateKey"].PHP_EOL;'
```

Salin dua baris hasil ke .env. Tambahkan VAPID_SUBJECT dengan alamat kontak TI yang valid. Contoh berikut perlu disesuaikan.

```dotenv
VAPID_SUBJECT=mailto:it@example.com
```

Jaga kerahasiaan private key. Simpan APP_KEY yang lama. Pastikan APP_URL sesuai domain HTTPS dan pengingat-sw.js dapat dibuka di root domain. Jalankan php artisan optimize:clear lalu php artisan schedule:list. Menu pengingat muncul jika tiga nilai VAPID terisi.

Di Hostinger gunakan Cron Jobs setiap menit (* * * * *). Sesuaikan lokasi PHP dan folder Laravel dengan hasil which php dan pwd di SSH. Jika schedule:run sudah berjalan, gunakan jadwal tersebut. Contoh perintah untuk Hostinger dengan folder proyek di home akun

```sh
cd "$HOME/presensibprs" && php artisan schedule:run
```

Scheduler juga menjalankan tugas lama termasuk retensi foto bulanan. Periksa kebijakan retensi sebelum mengaktifkan scheduler pertama kali. Alternatif khusus pengingat saja adalah menjalankan php artisan presensi:ingatkan-pulang setiap menit tanpa schedule:run. Pilih satu cara.

## Uji penerimaan

1. Di Panel → Pengajuan, buka Koreksi tanggal di kolom tanggal cuti. Isi rentang dan alasan minimal lima karakter. Hanya Admin bisa mengubah cuti Menunggu atau Disetujui. Tanggal lampau diperbolehkan untuk pembetulan. Periksa ulang rekap periode terdampak. Riwayat perubahan ada di log aktivitas. HR perlu menandai ulang dan Direksi perlu memutuskan kembali.
2. Gunakan perangkat pribadi. Di iPhone tambahkan situs ke Layar Utama dan buka dari ikon tersebut. Login karyawan → Pengingat absen pulang → Aktifkan pengingat → Izinkan. Langganan tetap aktif sesudah logout. Matikan dari menu yang sama sebelum berganti pengguna.
3. Gunakan akun uji aktif yang sudah absen masuk pada hari kerja dengan jam pulang 10 menit lagi. Jalankan php artisan presensi:ingatkan-pulang --dry-run untuk melihat jumlah kandidat tanpa mengirim. Tutup tab dan periksa notifikasi dari cron. Ketuk untuk membuka dashboard.
4. Jika belum pulang, pengingat kedua dimulai 5 menit setelah jadwal. Coba juga dengan akun yang sudah absen pulang. Seharusnya tidak menerima pengingat kedua. Pengiriman yang terlambat dibatasi hingga sebelum jam pulang untuk pesan awal dan sebelum menit ke-30 untuk pesan susulan. Perangkat, koneksi dan izin dapat memengaruhi penerimaan.
5. Jam mengikuti Asia/Makassar dan jadwal hari yang sama termasuk rotasi Sabtu. Presensi luar yang masih menunggu ikut diperhitungkan. Tidak ada pelacakan keluar radius atau absen otomatis. Hubungi HR untuk koreksi jika sudah di luar kantor.

Untuk menonaktifkan pengiriman, kosongkan VAPID_SUBJECT lalu jalankan php artisan optimize:clear. Untuk membatalkan patch, pulihkan kode dan composer.lock sebelumnya lalu jalankan composer install dan php artisan optimize:clear. Tabel pengingat dapat dibiarkan agar data langganan tetap ada. Pengembalian kode tidak mengubah kembali tanggal cuti yang telah dikoreksi.
