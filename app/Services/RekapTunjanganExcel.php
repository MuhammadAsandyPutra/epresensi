<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use PharData;

/** Data cetak dan Excel berasal dari kolom, urutan dan agregat yang sama. */
final class RekapTunjanganExcel
{
    public function tabel(array $data): array
    {
        $grup = $data['grup'];
        $angka = static fn ($r) => [$r['jumlah'], $r['telat'], $r['penuh'], $r['makan'], $r['transport'], $r['tetap'], $r['total']];
        $kolom = ['Hari hadir', 'Terlambat', 'Hari makan', 'Makan (Rp)', 'Transport (Rp)', 'Bulanan (Rp)', 'Total (Rp)'];
        $total = $data['total'];
        $lembar = [];
        if ($grup !== 'karyawan') {
            $lembar[ucfirst($grup)] = [
                'judul' => ['Kode', ucfirst($grup), 'Karyawan', ...$kolom],
                'lebar' => [14, 34, 14, 14, 15, 15, 20, 20, 20, 21],
                'isi' => $data['baris']->map(fn ($r) => [$r['kode'] ?? '—', $r['nama'], $r['pegawai'], ...$angka($r)])->all(),
                'jumlah' => ['', 'Total', $total['pegawai'], ...$angka($total)],
            ];
        }
        $lembar['Karyawan'] = [
            'judul' => ['NIK', 'Nama karyawan', 'Cabang', 'Departemen', 'Skema', ...$kolom],
            'lebar' => [18, 32, 22, 24, 25, 14, 15, 15, 19, 19, 19, 20],
            'isi' => $data['orang']->map(fn ($r) => [$r['nik'], $r['nama'].($r['aktif'] ? '' : ' (nonaktif)'), $r['cabang'], $r['departemen'], $r['skema']->jenis->label(), ...$angka($r)])->all(),
            'jumlah' => ['', 'Total · '.$total['pegawai'].' orang', '', '', '', ...$angka($total)],
        ];

        // Akuntansi hanya memerlukan jenis perhitungan, tanpa keterangan sakit/izin.
        if (isset($data['filter']['nik'])) {
            $orang = $data['orang']->first();
            $hari = array_reverse($orang['harian']);
            $transport = $orang['skema']->harian();
            $jenis = [
                'penuh' => $transport ? 'Penuh' : 'Uang makan', 'telat' => $transport ? 'Terlambat · hanya transport' : 'Terlambat · tanpa uang makan',
                'libur' => 'Libur / tanpa jadwal', 'kosong' => 'Tidak dihitung',
            ];
            $lembar['Harian'] = [
                'judul' => ['Tanggal', 'Hari', 'Perhitungan', 'Makan (Rp)', 'Transport (Rp)', 'Total (Rp)'],
                'lebar' => [20, 18, 36, 20, 20, 22],
                'isi' => [
                    ...array_map(fn ($r) => [
                        $r['tanggal']->format('d/m/Y'), $r['tanggal']->translatedFormat('l'), $jenis[$r['jenis']],
                        $r['makan'], $r['transport'], $r['total'],
                    ], $hari),
                    ...($orang['tetap'] ? [['Bulanan', '', $orang['skema']->harian() ? 'Tambahan tetap per bulan' : 'Tetap bulanan', 0, 0, $orang['tetap']]] : []),
                ],
                'jumlah' => ['Total', '', '', $total['makan'], $total['transport'], $total['total']],
            ];
        }

        return $lembar;
    }

    /** Buat paket OOXML tanpa dependensi Composer tambahan. Semua identitas ditulis sebagai teks. */
    public function buat(array $dokumen, array $data): string
    {
        abort_unless(class_exists(PharData::class), 503, 'Ekspor Excel memerlukan ekstensi PHP Phar. Gunakan cetak untuk menyimpan PDF.');
        $dir = sys_get_temp_dir().'/rekap-'.bin2hex(random_bytes(16));
        if (! mkdir($dir, 0700)) {
            throw new \RuntimeException('Direktori sementara tidak tersedia.');
        }
        $path = $dir.'/rekap.zip';
        try {
            $zip = new PharData($path);
            $ns = 'http://schemas.openxmlformats.org/';
            $rel = $ns.'officeDocument/2006/relationships';
            $pkg = $ns.'package/2006/relationships';
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
            $zip['_rels/.rels'] = '<Relationships xmlns="'.$pkg.'"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>';
            $types = '<Types xmlns="'.$ns.'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$mime.'sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="'.$mime.'styles+xml"/>';
            $refs = '<Relationships xmlns="'.$pkg.'"><Relationship Id="styles" Type="'.$rel.'/styles" Target="styles.xml"/>';
            $book = '<workbook xmlns="'.$ns.'spreadsheetml/2006/main" xmlns:r="'.$rel.'"><sheets>';
            $n = 0;
            foreach ($dokumen as $nom => $table) {
                $n++;
                $part = 'worksheets/sheet'.$n.'.xml';
                $types .= '<Override PartName="/xl/'.$part.'" ContentType="'.$mime.'worksheet+xml"/>';
                $refs .= '<Relationship Id="rId'.$n.'" Type="'.$rel.'/worksheet" Target="'.$part.'"/>';
                $book .= '<sheet name="'.$nom.'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
                $zip['xl/'.$part] = $this->lembar($table, $nom, $data);
            }
            $zip['[Content_Types].xml'] = $types.'</Types>';
            $zip['xl/workbook.xml'] = $book.'</sheets></workbook>';
            $zip['xl/_rels/workbook.xml.rels'] = $refs.'</Relationships>';
            $zip['xl/styles.xml'] = $this->gaya();
            unset($zip);

            return File::get($path);
        } finally {
            unset($zip);
            File::deleteDirectory($dir);
        }
    }

    private function lembar(array $t, string $nom, array $data): string
    {
        $last = chr(64 + count($t['judul']));
        $end = 5 + count($t['isi']);
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach ($t['lebar'] as $i => $w) {
            $idx = $i + 1;
            $xml .= '<col min="'.$idx.'" max="'.$idx.'" width="'.$w.'" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        $xml .= $this->baris(1, ['BPRS Barkah Gemadana   /   Rekap tunjangan per '.strtolower($nom).'   /   '.$data['awal']->translatedFormat('F Y')], 1);
        $xml .= $this->baris(2, [$data['cakupan'].'   ·   HR '.$data['petugas'].'   ·   '.$data['waktu']], 0);
        $xml .= $this->baris(3, ['Hadir tepat waktu atau tugas luar mendapat makan Rp30.000 + transport Rp20.000. Terlambat di kantor hanya mendapat transport. Bulanan berisi tambahan atau nominal tetap.'], 0);
        $xml .= $this->baris(4, ['Beta   ·   Tanpa presensi masuk, izin, sakit, cuti, alpa dan libur tidak mendapat uang harian. Skema mobil kantor dan tetap bulanan mendapat uang makan tanpa transport. Periksa koreksi sebelum pembayaran.'], 0);
        $xml .= $this->baris(5, $t['judul'], 1);
        $i = 5;
        foreach ($t['isi'] as $line) {
            $xml .= $this->baris(++$i, $line, 0);
        }
        $xml .= $this->baris(++$i, $t['jumlah'], 3);
        $xml .= '</sheetData><autoFilter ref="A5:'.$last.$end.'"/><mergeCells count="4">';
        foreach (range(1, 4) as $i) {
            $xml .= '<mergeCell ref="A'.$i.':'.$last.$i.'"/>';
        }

        return $xml.'</mergeCells><pageSetup paperSize="9" orientation="landscape" fitToWidth="1"/></worksheet>';
    }

    private function baris(int $n, array $cells, int $style): string
    {
        $xml = '<row r="'.$n.'" ht="'.($style === 1 ? 26 : 21).'" customHeight="1">';
        foreach ($cells as $i => $val) {
            $addr = chr(65 + $i).$n;
            if (is_int($val)) {
                $s = $i >= count($cells) - 4 ? ($style === 3 ? 4 : 2) : $style;
                $xml .= '<c r="'.$addr.'" s="'.$s.'"><v>'.$val.'</v></c>';
            } else {
                $txt = htmlspecialchars((string) $val, ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
                $xml .= '<c r="'.$addr.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$txt.'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private function gaya(): string
    {
        return <<<'XML'
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3">
<font><sz val="11"/><color rgb="FF193D35"/><name val="Calibri"/></font>
<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
<font><b/><sz val="11"/><color rgb="FF074D3B"/><name val="Calibri"/></font>
</fonts>
<fills count="4">
<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FF085848"/></patternFill></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FFDDF2E9"/></patternFill></fill>
</fills>
<borders count="1"><border/></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="5">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>
<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>
<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0"/>
<xf numFmtId="3" fontId="2" fillId="3" borderId="0" xfId="0" applyNumberFormat="1"/>
</cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;
    }
}
