<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\PengukuranPeriodik;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use App\Services\Health\KesehatanAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KesehatanController extends Controller
{
    public function template()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Kesehatan');
        $headers = ['NISN', 'NIPD', 'Nama Siswa', 'Semester', 'Tahun Ajaran', 'Tanggal Pemeriksaan', 'Tinggi Badan (cm)', 'Berat Badan (kg)', 'Lingkar Kepala (cm)', 'Catatan'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', $h);
        }
        // contoh baris
        $example = ['0123456789', '1234', 'Nama Siswa Contoh', 'Ganjil', '2026/2027', '2026-07-15', '130.5', '28.0', '51.0', 'Contoh catatan'];
        foreach ($example as $i => $v) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '2', $v);
        }
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'siskedo-tpl-');
        (new Xlsx($spreadsheet))->save($tmp);
        return response()->download($tmp, 'template-import-riwayat-kesehatan-siskedo.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportSiswa(Request $request, Siswa $siswa, KesehatanAnalyticsService $analytics)
    {
        abort_unless($request->user()?->can('kesehatan.manage'), 403);

        $tahunAjaranId = $request->integer('tahun_ajaran_id') ?: null;
        $format = strtolower((string) $request->query('format', 'pdf'));

        $q = PengukuranPeriodik::query()
            ->with(['tahunAjaran'])
            ->where('siswa_id', $siswa->id)
            ->when($tahunAjaranId, fn ($qq) => $qq->where('tahun_ajaran_id', $tahunAjaranId))
            ->orderBy('tanggal_periode')
            ->orderBy('id');

        $rows = $q->get()->map(function ($row) use ($analytics) {
            $a = $analytics->analisisPengukuran($row);
            $row->bmi_nilai = $a['bmi'];
            $row->bmi_kategori = $a['kategori']['label'] ?? '-';
            return $row;
        });

        $tahunAjaranLabel = 'Semua Tahun Pelajaran';
        if ($tahunAjaranId) {
            $ta = TahunAjaran::find($tahunAjaranId);
            if ($ta) $tahunAjaranLabel = $ta->tahun_ajaran;
        }

        $filenameBase = 'riwayat-kesehatan-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', strtolower($siswa->nama_lengkap));

        if ($format === 'xlsx') {
            return $this->exportSiswaXlsx($siswa, $rows, $tahunAjaranLabel, $filenameBase);
        }

        $html = view('exports.kesehatan-siswa-pdf', [
            'siswa' => $siswa,
            'rows' => $rows,
            'tahunAjaranLabel' => $tahunAjaranLabel,
            'printedAt' => now(),
        ])->render();

        return $this->streamPdf($html, $filenameBase . '.pdf', 'A4', 'portrait');
    }

    public function exportKelas(Request $request, KesehatanAnalyticsService $analytics)
    {
        abort_unless($request->user()?->can('kesehatan.manage'), 403);

        $tahunAjaranId = $request->integer('tahun_ajaran_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $semester = trim((string) $request->query('semester', ''));
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $ta = $tahunAjaranId ? TahunAjaran::find($tahunAjaranId) : null;
        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        $rows = PengukuranPeriodik::query()
            ->select([
                'pengukuran_periodik.*',
                'siswa.nama_lengkap as siswa_nama',
                'siswa.nisn as siswa_nisn',
                'siswa.nipd as siswa_nipd',
                'kelas.nama as kelas_nama',
                'kelas.kode as rombel',
            ])
            ->join('siswa', 'siswa.id', '=', 'pengukuran_periodik.siswa_id')
            ->leftJoin('siswa_rombel', function ($join) {
                $join->on('siswa_rombel.siswa_id', '=', 'siswa.id')
                    ->on('siswa_rombel.tahun_ajaran_id', '=', 'pengukuran_periodik.tahun_ajaran_id');
            })
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa_rombel.kelas_id')
            ->with(['tahunAjaran'])
            ->when($tahunAjaranId, fn ($q) => $q->where('pengukuran_periodik.tahun_ajaran_id', $tahunAjaranId))
            ->when($kelasId, fn ($q) => $q->where('siswa_rombel.kelas_id', $kelasId))
            ->when($semester !== '', fn ($q) => $q->where('pengukuran_periodik.semester', $semester))
            ->orderBy('kelas.urutan')
            ->orderBy('siswa.nama_lengkap')
            ->orderBy('pengukuran_periodik.tanggal_periode')
            ->get()
            ->map(function ($row) use ($analytics) {
                $a = $analytics->analisisPengukuran($row);
                $row->bmi_nilai = $a['bmi'];
                $row->bmi_kategori = $a['kategori']['label'] ?? '-';
                return $row;
            });

        $taLabel = $ta?->tahun_ajaran ?? 'Semua-TA';
        $kelasLabel = $kelas ? ($kelas->nama . ($kelas->rombel ? '-' . $kelas->rombel : '')) : 'Semua-Kelas';
        $base = 'riwayat-kesehatan-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', $kelasLabel . '-' . $taLabel);

        if ($format === 'pdf') {
            $html = view('exports.kesehatan-kelas-pdf', [
                'rows' => $rows,
                'tahunAjaranLabel' => $ta?->tahun_ajaran ?? 'Semua Tahun Pelajaran',
                'kelasLabel' => $kelas?->labelLengkap() ?? 'Semua Kelas (1-6)',
                'semester' => $semester,
                'printedAt' => now(),
            ])->render();
            return $this->streamPdf($html, $base . '.pdf', 'A4', 'landscape');
        }

        return $this->exportKelasXlsx($rows, $ta?->tahun_ajaran ?? 'Semua Tahun Pelajaran', $kelas?->labelLengkap() ?? 'Semua Kelas (1-6)', $semester, $base);
    }

    private function exportSiswaXlsx(Siswa $siswa, $rows, string $tahunAjaranLabel, string $filenameBase)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Kesehatan');

        $headers = ['No', 'Tanggal', 'Tahun Ajaran', 'Semester', 'Tinggi (cm)', 'Berat (kg)', 'Lingkar Kepala (cm)', 'BMI', 'Kategori BMI', 'Catatan'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', $h);
        }
        $r = 2;
        foreach ($rows as $idx => $row) {
            $vals = [
                $idx + 1,
                $row->tanggal_periode?->format('Y-m-d'),
                $row->tahunAjaran?->tahun_ajaran ?? $row->tahun_ajaran,
                $row->semester,
                $row->tinggi_badan,
                $row->berat_badan,
                $row->lingkar_kepala,
                $row->bmi_nilai,
                $row->bmi_kategori,
                $row->catatan,
            ];
            foreach ($vals as $i => $v) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $r, $v);
            }
            $r++;
        }

        // meta sheet
        $meta = $spreadsheet->createSheet();
        $meta->setTitle('Info');
        $meta->setCellValue('A1', 'Nama Siswa'); $meta->setCellValue('B1', $siswa->nama_lengkap);
        $meta->setCellValue('A2', 'NISN'); $meta->setCellValue('B2', $siswa->nisn);
        $meta->setCellValue('A3', 'NIPD'); $meta->setCellValue('B3', $siswa->nipd);
        $meta->setCellValue('A4', 'Tahun Ajaran'); $meta->setCellValue('B4', $tahunAjaranLabel);
        $meta->setCellValue('A5', 'Dicetak'); $meta->setCellValue('B5', now()->format('Y-m-d H:i'));
        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamXlsx($spreadsheet, $filenameBase . '.xlsx');
    }

    private function exportKelasXlsx($rows, string $tahunAjaranLabel, string $kelasLabel, string $semester, string $filenameBase)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Kesehatan');

        $headers = ['No', 'Nama Siswa', 'NISN', 'NIPD', 'Kelas/Rombel', 'Tahun Ajaran', 'Semester', 'Tanggal', 'Tinggi (cm)', 'Berat (kg)', 'Lingkar Kepala (cm)', 'BMI', 'Kategori BMI', 'Catatan'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', $h);
        }
        $r = 2;
        foreach ($rows as $idx => $row) {
            $kelasNama = trim(($row->kelas_nama ?? '') . (($row->rombel ?? '') ? ' ' . $row->rombel : ''));
            $vals = [
                $idx + 1,
                $row->siswa_nama ?? '',
                $row->siswa_nisn ?? '',
                $row->siswa_nipd ?? '',
                $kelasNama !== '' ? $kelasNama : '-',
                $row->tahunAjaran?->tahun_ajaran ?? $row->tahun_ajaran ?? '',
                $row->semester ?? '',
                $row->tanggal_periode?->format('Y-m-d'),
                $row->tinggi_badan,
                $row->berat_badan,
                $row->lingkar_kepala,
                $row->bmi_nilai,
                $row->bmi_kategori,
                $row->catatan,
            ];
            foreach ($vals as $i => $v) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $r, $v);
            }
            $r++;
        }

        $meta = $spreadsheet->createSheet();
        $meta->setTitle('Info');
        $meta->setCellValue('A1', 'Kelas/Rombel'); $meta->setCellValue('B1', $kelasLabel);
        $meta->setCellValue('A2', 'Tahun Ajaran'); $meta->setCellValue('B2', $tahunAjaranLabel);
        $meta->setCellValue('A3', 'Semester'); $meta->setCellValue('B3', $semester !== '' ? $semester : 'Semua');
        $meta->setCellValue('A4', 'Dicetak'); $meta->setCellValue('B4', now()->format('Y-m-d H:i'));
        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamXlsx($spreadsheet, $filenameBase . '.xlsx');
    }

    private function streamXlsx(Spreadsheet $spreadsheet, string $filename)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'siskedo-xlsx-');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmp);
        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function streamPdf(string $html, string $filename, string $format = 'A4', string $orientation = 'portrait')
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $orientation === 'landscape' ? 'L' : 'P',
            'default_font' => 'dejavusans',
            'margin_top' => 12,
            'margin_bottom' => 12,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);
        $mpdf->WriteHTML($html);
        $output = $mpdf->Output('', 'S');

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
