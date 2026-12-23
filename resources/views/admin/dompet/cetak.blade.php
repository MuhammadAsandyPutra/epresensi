<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap tunjangan {{ $filter['bulan'] }} · {{ $grup }}</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        *{box-sizing:border-box}body{font:14px/1.45 Arial,sans-serif;background:#edf3f0;color:#19362d;margin:0}
        main,nav{max-width:1120px;margin:20px auto}main{background:#fff;padding:38px}nav,header,footer{display:flex;align-items:center;justify-content:space-between;gap:14px}
        button{cursor:pointer;color:white;background:#095c49;border:0;border-radius:9px;font:inherit;padding:12px 18px}
        a{color:#095c49}header{justify-content:flex-start;border-bottom:2px solid #14674f;padding-bottom:12px}header div{margin-right:auto}header b{font-size:18px}
        h1{font-size:23px;margin:18px 0 2px}p{margin:4px 0 14px}table{border-collapse:collapse;width:100%;font-variant-numeric:tabular-nums;font-size:12px}
        td,th{padding:9px 6px;text-align:left;border-bottom:1px solid #ccdad4;overflow-wrap:anywhere}
        th{background:#e1eee9;border-top:1px solid #538573}td.num,th.num{text-align:right;white-space:nowrap}
        tr{break-inside:avoid}tr:last-child td{font-weight:bold;border-top:2px solid #1c6851;background:#ecf7f2}
        aside{font-size:12px;padding:13px 0}section{display:grid;grid-template-columns:repeat(2,1fr);gap:100px;text-align:center;break-inside:avoid;margin:20px 10%}
        section strong{display:block;border-top:1px solid #5f736a;padding-top:5px;margin-top:56px}footer{border-top:1px solid #ccd8d2;padding-top:10px;font-size:11px}
        @page{size:A4 landscape;margin:12mm}
        @media screen and (max-width:1000px){.scroll{overflow:auto}main,nav{padding:14px}section{gap:20px;margin:15px 0}}
        @media print{body{background:white;font-size:9pt}nav{display:none}main{padding:0;margin:0;max-width:none}h1{font-size:15pt}table{font-size:8pt}td,th{padding:6px 4px}aside,footer{font-size:8pt}thead{display:table-header-group}}
        @if ($harian)
        .harian{margin-top:16px}
        @media print{
            @page{size:A4 portrait;margin:10mm}
            td,th{font-size:7pt;padding:3px 2px}
            .harian td,.harian th{font-size:8pt;line-height:1.25;padding:1.5px 5px}
            h1{font-size:13pt;margin:10px 0 3px}
            p{margin-bottom:7px}aside{padding:9px 0}section{margin:8px 8%}section strong{margin-top:33px}
        }
        @endif
    </style>
</head>
<body>
<nav><a href="{{ route('panel.dompet.index',collect($filter)->except('nik')->all()) }}">← Kembali ke rekap</a><button onclick="window.print()">Cetak / Simpan PDF</button></nav>
<main>
    <header><img src="{{ asset('assets/img/logo_bprs.jpeg') }}" width="62" alt="">
        <div><b>BPRS Barkah Gemadana</b><br>Banjarmasin · Sumber Daya Manusia</div>
        <span>Dokumen internal · Akuntansi</span>
    </header>
    <h1>Rekap tunjangan per {{ $grup }} · {{ $awal->translatedFormat('F Y') }}</h1>
    <p>{{ $cakupan }} · {{ $total['pegawai'] }} karyawan</p>
    <div class="scroll"><table>
        <thead><tr>
            @foreach ($halaman['judul'] as $kolom)
                <th @class(['num'=>$loop->index >= ($grup==='karyawan'?5:2)])>{{ $kolom }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @foreach ([...$halaman['isi'],$halaman['jumlah']] as $row)
                <tr>@foreach ($row as $v)
                    <td @class(['num'=>is_int($v)])>{{ is_int($v) ? number_format($v,0,',','.') : $v }}</td>
                @endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
    @if ($harian)
        <div class="scroll"><table class="harian">
            <thead><tr>
                @foreach ($harian['judul'] as $kolom)
                    <th @class(['num'=>$loop->index>=3])>{{ $kolom }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ([...$harian['isi'],$harian['jumlah']] as $row)
                    <tr>@foreach ($row as $v)
                        <td @class(['num'=>is_int($v)])>{{ is_int($v) ? number_format($v,0,',','.') : $v }}</td>
                    @endforeach</tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
    <aside>
        <strong>Dasar perhitungan</strong> · Hadir tepat waktu dan tugas luar mendapat uang makan Rp30.000 dan transport Rp20.000. Terlambat di kantor hanya mendapat transport.
        Bulanan berisi tambahan tetap per bulan atau nominal tetap pengganti uang harian. Karyawan dengan fasilitas mobil kantor tidak mendapat uang harian.
        Tanpa presensi masuk, izin, sakit, cuti, alpa, dan libur tidak mendapat uang harian.
        <br><strong>Verifikasi HR</strong> · {{ $total['tanpa'] }} hari kerja tanpa presensi masuk tidak dihitung. Periksa jadwal dan koreksi.
        <br>@include('partials.dompet-beta')
    </aside>
    <section>
        <div>Disusun oleh HR<strong>{{ $petugas }}</strong></div>
        <div>Diterima oleh Akuntansi<strong>Nama dan tanggal penerimaan</strong></div>
    </section>
    <footer><span>Rekap internal · Bukan bukti pembayaran</span><span>Dibuat {{ $waktu }}</span></footer>
</main>
</body>
</html>
