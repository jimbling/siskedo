<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiswaExportController extends Controller
{
    public function export(Request $request)
    {
        abort_unless($request->user()?->can('siswa.view'), 403);
        abort_unless($request->user()?->can('exporter.run'), 403);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'aktif');
        $kelasId = $request->integer('kelas_id') ?: null;
        $lihatNiik = (bool) $request->user()->can('siswa.view.niik');

        $query = Siswa::query()
            ->with(['orangTuaWali', 'rombelAktif.kelas', 'agama'])
            ->orderBy('nama_lengkap');

        if ($status !== 'semua' && $status !== '') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->cari($q);
        }
        if ($kelasId) {
            $query->whereHas('rombelAktif', fn ($r) => $r->where('kelas_id', $kelasId));
        }

        $siswas = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $headers = [
            'No', 'NISN', 'NIPD', 'NIS', 'Nama Lengkap', 'Jenis Kelamin',
            'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'RT', 'RW',
            'Dusun', 'Kelurahan', 'Kecamatan', 'Kode Pos',
            'Nama Ayah', 'Nama Ibu', 'Nama Wali',
            'No. HP', 'Email', 'Status', 'Kelas/Rombel', 'Tahun Masuk',
            'Penerima KIP', 'Layak PIP',
        ];

        if ($lihatNiik) {
            $headers[] = 'NIK';
            $headers[] = 'No. KK';
        }

        foreach ($headers as $i => $label) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit($col.'1', $label, DataType::TYPE_STRING);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setName('Poppins');
        $sheet->getStyle('A1:'.$lastCol.'1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFE8D5');
        $sheet->freezePane('A2');

        foreach ($siswas as $index => $siswa) {
            $row = $index + 2;
            $ortu = $siswa->orangTuaWali->keyBy('hubungan');

            $alamatParts = array_filter([
                $siswa->alamat_jalan,
                $siswa->rt ? 'RT '.$siswa->rt : null,
                $siswa->rw ? 'RW '.$siswa->rw : null,
                $siswa->nama_dusun,
                $siswa->kelurahan,
                $siswa->kecamatan,
            ], fn ($v) => filled($v));

            $values = [
                (string) ($index + 1),
                (string) ($siswa->nisn ?? ''),
                (string) ($siswa->nipd ?? ''),
                (string) ($siswa->nis ?? ''),
                (string) $siswa->nama_lengkap,
                $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin === 'P' ? 'Perempuan' : ''),
                (string) ($siswa->tempat_lahir ?? ''),
                $siswa->tanggal_lahir?->format('Y-m-d') ?? '',
                (string) ($siswa->agama?->label ?? ''),
                implode(', ', $alamatParts),
                (string) ($siswa->rt ?? ''),
                (string) ($siswa->rw ?? ''),
                (string) ($siswa->nama_dusun ?? ''),
                (string) ($siswa->kelurahan ?? ''),
                (string) ($siswa->kecamatan ?? ''),
                (string) ($siswa->kode_pos ?? ''),
                (string) ($ortu->get('ayah')?->nama ?? ''),
                (string) ($ortu->get('ibu')?->nama ?? ''),
                (string) ($ortu->get('wali')?->nama ?? ''),
                (string) ($siswa->no_hp ?? ''),
                (string) ($siswa->email ?? ''),
                (string) ($siswa->status ?? ''),
                (string) ($siswa->rombelAktif?->kelas?->labelLengkap() ?? ''),
                (string) ($siswa->tahunAngkatan() ?? ''),
                $siswa->penerima_kip ? 'Ya' : 'Tidak',
                $siswa->layak_pip ? 'Ya' : 'Tidak',
            ];

            if ($lihatNiik) {
                $values[] = (string) ($siswa->nik ?? '');
                $values[] = (string) ($siswa->no_kk ?? '');
            }

            foreach ($values as $colIndex => $value) {
                $col = Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValueExplicit($col.$row, (string) $value, DataType::TYPE_STRING);
            }
        }

        foreach (range(1, count($headers)) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        $meta = $spreadsheet->createSheet();
        $meta->setTitle('Info');
        $meta->setCellValue('A1', 'Sumber');
        $meta->setCellValue('B1', 'SISKEDO - Data Siswa SD Negeri Kedungrejo');
        $meta->setCellValue('A2', 'Filter Pencarian');
        $meta->setCellValue('B2', $q !== '' ? $q : 'Semua');
        $meta->setCellValue('A3', 'Filter Status');
        $meta->setCellValue('B3', $status !== '' ? $status : 'aktif');
        $meta->setCellValue('A4', 'Filter Kelas ID');
        $meta->setCellValue('B4', $kelasId ? (string) $kelasId : 'Semua');
        $meta->setCellValue('A5', 'Jumlah Siswa');
        $meta->setCellValue('B5', (string) $siswas->count());
        $meta->setCellValue('A6', 'Dicetak');
        $meta->setCellValue('B6', now()->format('Y-m-d H:i:s'));
        $meta->setCellValue('A7', 'Dicetak Oleh');
        $meta->setCellValue('B7', (string) ($request->user()->name ?? '-'));
        $spreadsheet->setActiveSheetIndex(0);

        AuditLogger::record('siswa.export', null, [], [
            'q' => $q,
            'status' => $status,
            'kelas_id' => $kelasId,
            'jumlah' => $siswas->count(),
            'termasuk_nik_kk' => $lihatNiik,
        ]);

        $filename = 'data-siswa-siskedo-'.now()->format('Ymd-His').'.xlsx';
        $tmp = tempnam(sys_get_temp_dir(), 'siskedo-xlsx-');
        (new Xlsx($spreadsheet))->save($tmp);

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
