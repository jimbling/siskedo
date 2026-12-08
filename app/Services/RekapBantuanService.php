<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProgramBantuan;
use App\Models\SchoolIdentity;
use App\Models\SiswaProgramBantuan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/**
 * Generate PDF Rekap Bantuan Tahunan.
 * Format diadaptasi dari lampiran rekap_bantuan.php (Bootstrap legacy),
 * namun di-render via Mpdf landscape A4 dengan KOP dari database.
 *
 * Struktur halaman:
 *   Halaman 1  : KOP, identitas sekolah, tabel rekapitulasi per jenis bantuan,
 *              dan tanda tangan kepala sekolah.
 *   Halaman 2+ : Lampiran data penerima bantuan per jenis (PIP, BSM, SIABAZKu, Lainnya)
 *                beserta tabel detail lengkap beserta nama ibu.
 *   Halaman terakhir: TOTAL DANA BANTUAN TAHUN {tahun} beserta total keseluruhan.
 *
 * Semua data diambil dari database (siswa_program_bantuan) per tahun terpilih;
 * tidak ada input tahun manual.
 */
class RekapBantuanService
{
    public static function generatePDF(int $tahun, ?SchoolIdentity $sekolah = null, ?string $baseUrl = null): string
    {
        $sekolah ??= SchoolIdentity::instance();

        // Format tanggal dengan nama bulan Indonesia
        $bulanIndo = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                      7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $tglIndo = function ($tanggal) use ($bulanIndo) {
            $d = (int) $tanggal->format('d');
            $m = $bulanIndo[(int) $tanggal->format('n')];
            $y = $tanggal->format('Y');
            return "$d $m $y";
        };
        $tanggalCetak = $tglIndo(now());
        $tanggalTtd = $tglIndo(now());

        // Ambil semua record bantuan tahun ini
        $records = SiswaProgramBantuan::where('tahun_terima', (string) $tahun)
            ->with(['siswa', 'programBantuan'])
            ->get();

        // Daftar semua program bantuan aktif (diurutkan agar konsisten)
        $programs = ProgramBantuan::where('is_active', true)
            ->orderBy('sort')
            ->get()
            ->keyBy('id');

        // Kelompokkan record per program
        $perProgram = [];
        $lainnya = [];
        foreach ($records as $rec) {
            $pid = $rec->program_bantuan_id;
            if ($pid !== null && isset($programs[$pid])) {
                $perProgram[$pid][] = $rec;
            } else {
                $lainnya[] = $rec;
            }
        }

        $labelFor = function ($prog) {
            return $prog?->label ?? $prog?->kode ?? 'Lainnya';
        };

        $fmtDana = function (float $val): string {
            return 'Rp. ' . number_format($val, 0, ',', '.');
        };

        // --- Ambil data pendukung dari DB ---
        $npsn = $sekolah->npsn ?: '20403001';
        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';
        $alamat = $sekolah->alamat ?: 'Kedungtangkil 63/28, Karangsari Pengasih Kulon progo';
        $kecamatan = $sekolah->kecamatan ?: 'Pengasih';
        $kabupaten = $sekolah->kabupaten ?: 'Kulon Progo';
        $kepalaSekolah = $sekolah->nama_kepala_sekolah ?: 'Aris Wibowo,S.Pd.';
        $nipKepala = $sekolah->nip_kepala_sekolah ?: '198212222006041005';
        $emailSekolah = $sekolah->email ?: 'sdnkedungrejo.201@gmail.com';
        $teleponSekolah = $sekolah->no_telp ?: '083130500748';

        // --- Daftar program bantuan aktif dari DB (PIP, BSM, SIABAZKu, dll) ---
        $programs = ProgramBantuan::where('is_active', true)->orderBy('sort')->get();

        // Pastikan 3 kategori wajib selalu tampil meski belum ada di DB
        $mandatoryKodes = ['PIP', 'BSM', 'SIABAZKu'];
        foreach ($mandatoryKodes as $kode) {
            if (!$programs->contains(fn($p) => strtoupper(trim((string) ($p->kode ?? ''))) === strtoupper($kode))) {
                $sortVal = match (strtoupper($kode)) {
                    'PIP' => 10, 'BSM' => 20, default => 30,
                };
                $programs->push(new ProgramBantuan([
                    'kode' => $kode,
                    'label' => $kode,
                    'sort' => $sortVal,
                    'is_active' => true,
                ]));
            }
        }
        $programs = $programs->sortBy('sort')->values();

        // Kelompokkan record per program (termasuk yang kosong)
        $perProgram = [];
        foreach ($programs as $prog) {
            $recs = $records->where('program_bantuan_id', $prog->id)->values();
            $perProgram[$prog->id] = [
                'program' => $prog,
                'label' => $prog->label ?? $prog->kode ?? 'Tanpa Nama',
                'kode' => $prog->kode ?? '-',
                'recs' => $recs,
            ];
        }

        // Record dengan program_bantuan_id null atau tidak ditemukan di DB
        $unknownRecs = $records->filter(function ($r) use ($programs) {
            return $r->program_bantuan_id === null
                || !in_array($r->program_bantuan_id, $programs->pluck('id')->toArray());
        })->values();

        if ($unknownRecs->count() > 0) {
            $perProgram['unknown'] = [
                'program' => null,
                'label' => 'Lainnya',
                'kode' => '-',
                'recs' => $unknownRecs,
            ];
        }

        $labelFor = function ($prog) {
            return $prog?->label ?? $prog?->kode ?? 'Lainnya';
        };

        // --- Summary per program (dari DB, wajib ada meski 0) ---
        $summaryData = [];
        $totalJumlah = 0;
        $totalDana = 0.0;
        foreach ($perProgram as $key => $item) {
            $recs = collect($item['recs']);
            $jml = $recs->count();
            $dana = (float) $recs->sum(fn($r) => (float) ($r->besaran_dana ?? 0));
            $totalJumlah += $jml;
            $totalDana += $dana;
            $summaryData[$key] = [
                'label' => $item['label'],
                'jml' => $jml,
                'dana' => $dana,
            ];
        }

        // Persiapkan detail per-program untuk lampiran (semua program dari DB)
        $appendixDetails = [];
        $letters = range('A', 'Z');

        $buildRows = function ($recs, string $label, int $tahun) use ($fmtDana): string {
            $rows = '';
            $totalProg = 0.0;
            $no = 1;
            $recs = collect($recs);
            if ($recs->isEmpty()) {
                return '<tr><td colspan="9" style="text-align:center; font-style:italic; color:#666;">'
                    . 'Tidak ada siswa penerima ' . e($label) . ' Tahun ' . e((string) $tahun) . '.'
                    . '</td></tr>';
            }
            foreach ($recs as $rec) {
                $nominal = (float) ($rec->besaran_dana ?? 0);
                $totalProg += $nominal;
                $namaIbu = $rec->nama_rekening ?: '-';
                $rows .= '<tr>'
                    . '<td style="text-align:center;">' . $no++ . '</td>'
                    . '<td>' . e($rec->siswa?->nama_lengkap ?? '-') . '</td>'
                    . '<td style="text-align:center;">' . e($rec->nisn ?? $rec->siswa?->nisn ?? '-') . '</td>'
                    . '<td style="text-align:center;">' . e($rec->kelas ?? '-') . '</td>'
                    . '<td style="text-align:center;">' . e($rec->tanggal_sk?->format('Y-m-d') ?? '-') . '</td>'
                    . '<td style="text-align:center;">' . e($rec->tahap ?? '-') . '</td>'
                    . '<td>' . e($rec->no_rekening ?? '-') . '</td>'
                    . '<td style="text-align:right;">' . $fmtDana($nominal) . '</td>'
                    . '<td>' . e($namaIbu) . '</td>'
                    . '</tr>';
            }
            $rows .= '<tr>'
                . '<td colspan="8" style="text-align:right; font-weight:bold;">Total Nominal</td>'
                . '<td style="text-align:right; font-weight:bold;">' . $fmtDana($totalProg) . '</td>'
                . '</tr>';
            return $rows;
        };

        $i = 0;
        foreach ($perProgram as $item) {
            $appendixDetails[] = [
                'letter' => $letters[$i] ?? (string) ($i + 1),
                'label' => $item['label'],
                'rows' => $buildRows($item['recs'], $item['label'], $tahun),
            ];
            $i++;
        }

        // --- Siapkan HTML PDF ---

        // Header KOP
        $logoAbs = ($sekolah->logo_path && Storage::disk('local')->exists($sekolah->logo_path))
            ? Storage::disk('local')->path($sekolah->logo_path)
            : null;

        $kopHtml = '';
        if ($logoAbs && is_file($logoAbs)) {
            $kopHtml = '<div class="kop-header">'
                . '<img src="' . $logoAbs . '" style="width:100%; max-height:35mm; object-fit:contain;" />'
                . '</div>';
        } else {
            $kopHtml = '<div class="kop-header">'
                . '<div style="font-size:13pt;font-weight:bold;border-bottom:2px double #333;padding-bottom:4px;margin-bottom:6px;">' . e($namaSekolah) . '</div>'
                . '<div style="font-size:9pt;">NPSN: ' . e($npsn) . '</div>'
                . '<div style="font-size:9pt;">Kec. ' . e($kecamatan) . ', Kab. ' . e($kabupaten) . '</div>'
                . '</div>';
        }

        $html = '<style>
            @page { size: A4 landscape; margin: 12mm 12mm 20mm 12mm; }
            body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #111; line-height: 1.3; }
            .kop-header { text-align:center; margin-bottom:6px; }
            .school-info { font-size:9pt; margin-bottom:4px; line-height:1.4; }
            .school-info div { margin-top:2px; }
            .title { text-align:center; font-size:14pt; font-weight:bold; margin-bottom:4px; text-decoration:underline; }
            .subtitle { text-align:center; font-size:11pt; font-weight:bold; margin-bottom:8px; }
            table.summary { width:100%; border-collapse: collapse; margin-top:6px; }
            table.summary th, table.summary td { border:1px solid #333; padding:4px 6px; font-size:9pt; }
            table.summary th { background:#f2f2f2; text-align:center; }
            table.summary td.jml { text-align:center; }
            table.summary td.dana { text-align:right; }
            table.summary tr.total { font-weight:bold; background:#eef; }
            .ttd { margin-top:14px; text-align:right; font-size:10pt; line-height:1.5; }
            .ttd .kota { text-align:right; font-style:italic; }
            .pagebreak { page-break-after: always; }
            h2.appx { font-size:11pt; margin-bottom:6px; border-bottom:1px solid #333; padding-bottom:2px; margin-top:8px;}
            .prog-heading { font-size:10.5pt; font-weight:bold; margin-top:4px; margin-bottom:2px; }
            table.detail { width:100%; border-collapse: collapse; margin-top:2px; }
            table.detail th, table.detail td { border:1px solid #333; padding:3px 4px; font-size:8.5pt; vertical-align:top; }
            table.detail th { background:#f2f2f2; text-align:center; }
            table.detail td.center { text-align:center; }
            table.detail td.right { text-align:right; }
            table.detail tr.total td { font-weight:bold; background:#f9f9f9; }
            h2.total { font-size:12pt; font-weight:bold; margin-top:8px; border-bottom:1px solid #333; padding-bottom:4px; }
            table.total { width:100%; border-collapse: collapse; margin-top:4px; }
            table.total th, table.total td { border:1px solid #333; padding:4px 6px; font-size:10pt; }
            table.total td.dana { text-align:right; }
            table.total tr.grand { font-weight:bold; background:#eef; }
            h3 { font-size:10pt; margin-bottom:4px; }
        </style>';

        $html .= $kopHtml;
        $html .= '<div class="school-info" style="font-size:9pt; margin-bottom:4px; line-height:1.3;">'
            . '<table style="border-collapse:collapse;">'
            . '<tr style="vertical-align:top;"><td style="width:32mm; font-weight:bold;">NPSN</td><td style="width:4mm;">:</td><td>20403001</td></tr>'
            . '<tr style="vertical-align:top;"><td style="width:32mm; font-weight:bold;">Nama Sekolah</td><td style="width:4mm;">:</td><td>SD Negeri Kedungrejo</td></tr>'
            . '<tr style="vertical-align:top;"><td style="width:32mm; font-weight:bold;">Alamat</td><td style="width:4mm;">:</td><td>Kedungtangkil 63/28, Karangsari Pengasih Kulon progo</td></tr>'
            . '<tr style="vertical-align:top;"><td style="width:32mm; font-weight:bold;">Kecamatan</td><td style="width:4mm;">:</td><td>Pengasih</td></tr>'
            . '<tr style="vertical-align:top;"><td style="width:32mm; font-weight:bold;">Kabupaten</td><td style="width:4mm;">:</td><td>Kulon Progo</td></tr>'
            . '</table>'
            . '</div>';
        $html .= '<div class="title">REKAPITULASI PENERIMA BANTUAN PENDIDIKAN TAHUN ' . e($tahun) . '</div>'
            . '<div class="subtitle">Rekap Penerima Bantuan Dana Pendidikan</div>';

        // Tabel rekapitulasi per jenis bantuan (mirip baris atas di old format)
        $html .= '<table class="summary">'
            . '<thead>'
            . '<tr>'
            . '<th style="width:5mm;">No</th>'
            . '<th>Jenis Bantuan</th>'
            . '<th class="jml">Jumlah Penerima</th>'
            . '<th class="dana">Jumlah Dana</th>'
            . '<th style="width:30mm;">Tahun Penerimaan</th>'
            . '</tr>'
            . '</thead><tbody>';

        $no = 1;
        foreach ($summaryData as $sd) {
            $html .= '<tr>'
                . '<td style="text-align:center;">' . $no++ . '</td>'
                . '<td style="text-align:center;"><strong>' . e($sd['label']) . '</strong></td>'
                . '<td class="jml" style="text-align:center;">' . $sd['jml'] . '</td>'
                . '<td class="dana" style="text-align:right;">' . $fmtDana($sd['dana']) . '</td>'
                . '<td style="text-align:center;">' . e($tahun) . '</td>'
                . '</tr>';
        }

        $html .= '<tr class="total">'
            . '<td colspan="2" style="text-align:center;"><strong>J U M L A H</strong></td>'
            . '<td class="jml" style="text-align:center;">' . $totalJumlah . '</td>'
            . '<td class="dana">' . $fmtDana($totalDana) . '</td>'
            . '<td style="text-align:center;">' . e($tahun) . '</td>'
            . '</tr>'
            . '</tbody></table>';

        // Tanda tangan (kanan bawah, sejajar vertikal)
        $html .= '<div class="ttd" style="width:100%; font-size:10pt; line-height:1.6; margin-top:18px;">'
            . '<div style="width:45%; float:right; text-align:center;">'
            . '<div>' . e($kecamatan) . ', ' . e($tanggalTtd) . '</div>'
            . '<div class="jabatan" style="margin-top:2px;">Kepala Sekolah</div>'
            . '<div style="margin-top:55px; font-weight:bold; text-decoration:underline;">' . e($kepalaSekolah) . '</div>'
            . '<div style="margin-top:2px;">NIP. ' . e($nipKepala) . '</div>'
            . '</div>'
            . '<div style="clear:both;"></div>'
            . '</div>';

        // --- Halaman 2+: Lampiran Data Peserta Didik Penerima Bantuan ---

        $html .= '<div class="pagebreak"></div>';
        $html .= '<h2 class="appx">Lampiran Data Peserta Didik Penerima Bantuan Tahun ' . e($tahun) . '</h2>';

        foreach ($appendixDetails as $det) {
            $html .= '<div class="prog-heading">'
                . $det['letter'] . '. Penerima Bantuan ' . e($det['label']) . ' Tahun ' . e($tahun)
                . '</div>';

            $html .= '<table class="detail">'
                . '<thead>'
                . '<tr>'
                . '<th style="width:5mm;text-align:center;">No</th>'
                . '<th>Nama Siswa</th>'
                . '<th style="width:22mm;">NISN</th>'
                . '<th style="width:8mm;text-align:center;">Kelas</th>'
                . '<th style="width:26mm;">Tanggal SK</th>'
                . '<th style="width:10mm;text-align:center;">Tahap</th>'
                . '<th style="width:28mm;">No Rek</th>'
                . '<th style="width:20mm;text-align:right;">Nominal</th>'
                . '<th>Nama Ibu</th>'
                . '</tr>'
                . '</thead><tbody>'
                . $det['rows']
                . '</tbody></table>';

            $html .= '<div style="height:6px;"></div>';
        }

        // --- Halaman terakhir: TOTAL DANA BANTUAN TAHUN {tahun} ---

        $html .= '<div class="pagebreak"></div>';
        $html .= '<h2 class="total">E. TOTAL DANA BANTUAN TAHUN ' . e($tahun) . '</h2>';

        // Urutan: PIP pertama, lalu sisanya sesuai urutan, lalu Total Keseluruhan
        $html .= '<table class="total">'
            . '<thead>'
            . '<tr>'
            . '<th style="width:5mm;">No</th>'
            . '<th>Jenis Bantuan</th>'
            . '<th class="dana">Nominal</th>'
            . '</tr>'
            . '</thead><tbody>';

        $no2 = 1;
        $grandTotal = 0.0;

        // Urutan mengikuti program dari DB
        foreach ($summaryData as $sd) {
            $grandTotal += $sd['dana'];
            $html .= '<tr>'
                . '<td style="text-align:center;">' . $no2++ . '</td>'
                . '<td>' . e($sd['label']) . '</td>'
                . '<td class="dana" style="text-align:right;">' . $fmtDana($sd['dana']) . '</td>'
                . '</tr>';
        }

        // Total Keseluruhan
        $html .= '<tr class="grand">'
            . '<td colspan="2" style="text-align:right;"><strong>Total Keseluruhan</strong></td>'
            . '<td class="dana"><strong>' . $fmtDana($grandTotal) . '</strong></td>'
            . '</tr>';

        $html .= '</tbody></table>';

        // --- Render PDF via Mpdf ---

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 20,
            'tempDir' => sys_get_temp_dir(),
        ]);

        if ($logoAbs && is_file($logoAbs)) {
            $mpdf->SetWatermarkImage($logoAbs, 0.10, [60, 60], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->SetTitle('Rekap Penerima Bantuan - ' . $tahun);
        $mpdf->SetAuthor($namaSekolah);

        // Footer: nomor halaman di kiri bawah, URL di kanan bawah (mPDF SetHTMLFooter)
        // {PAGENO} = nomor halaman saat ini, {nbpg} = total halaman
        $footerHtml = '<div style="font-family:Times New Roman, Times, serif; font-size:7pt; color:#666; margin-top:2px; padding:2px 4px;">'
            . '<span style="float:left;">Halaman {PAGENO} dari {nbpg}</span>'
            . '<span style="float:right;">URL: ' . ($baseUrl ? substr($baseUrl, -60) : '') . '</span>'
            . '</div>';
        $mpdf->SetHTMLFooter($footerHtml);

        $mpdf->WriteHTML($html);

        // Generate PDF ke string terlebih dahulu
        $pdfContent = $mpdf->Output('S', 'S');

        // Simpan ke R2 (bucket siskedo-r2, sumber utama — Full R2)
        $relativePath = 'rekap/bantuan/rekap-' . $tahun . '.pdf';
        $disk = Storage::disk('r2');

        try {
            $uploaded = $disk->put($relativePath, $pdfContent, 'public');
        } catch (\Throwable $e) {
            Log::error('Gagal upload rekap bantuan ke R2', [
                'tahun' => $tahun,
                'path' => $relativePath,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Gagal menyimpan rekap bantuan ke penyimpanan awan (R2).', 0, $e);
        }

        if (! $uploaded || ! $disk->exists($relativePath)) {
            Log::error('Rekap bantuan tidak terverifikasi di R2', [
                'tahun' => $tahun,
                'path' => $relativePath,
            ]);
            throw new \RuntimeException('Rekap bantuan gagal diverifikasi di penyimpanan awan (R2).');
        }

        return $relativePath;
    }
}