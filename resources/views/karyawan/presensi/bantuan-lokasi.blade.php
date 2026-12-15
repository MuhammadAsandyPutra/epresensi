<details id="bantuan-lokasi" style="font-size:13px;text-align:left;margin:10px 0;color:#254c43;line-height:1.55">
    <summary style="cursor:pointer;font-weight:600">Cara mengizinkan lokasi</summary>
    <div style="background:#f1f7f5;padding:12px;border-radius:12px;margin-top:8px">
        Aktifkan lokasi perangkat dan pilih <b>Izinkan</b> saat diminta. Jika pernah diblokir, ubah izin untuk situs ini.
        <div class="mt-2"><b>Android / Chrome</b> · Ketuk ikon di kiri alamat situs → Izin → Lokasi → Izinkan. Periksa juga izin lokasi Chrome di pengaturan aplikasi.</div>
        <div class="mt-2"><b>iPhone / Safari</b> · Buka menu halaman di bilah alamat → Pengaturan Situs Web → Lokasi → Izinkan. Periksa Layanan Lokasi untuk Safari di Pengaturan → Privasi &amp; Keamanan.</div>
        <div class="mt-2">Aktifkan lokasi akurat jika tersedia. Jika membuka tautan dari aplikasi chat, coba buka langsung di Chrome atau Safari.</div>
        <button type="button" class="btn btn-sm btn-outline-success mt-2" id="ulang-lokasi">Muat ulang setelah mengubah izin</button>
    </div>
</details>
<script>
document.getElementById('ulang-lokasi').onclick = () => location.reload();
window.pesanLokasi = function (e) {
    document.getElementById('bantuan-lokasi').open = true;
    if (e.code === 1) return 'Akses lokasi diblokir. Ikuti panduan izin lokasi di bawah.';
    if (e.code === 3) return 'Pencarian lokasi terlalu lama. Pindah ke dekat jendela lalu coba lagi.';
    return 'Lokasi belum terbaca. Aktifkan GPS dan coba lagi di area terbuka.';
};
</script>
