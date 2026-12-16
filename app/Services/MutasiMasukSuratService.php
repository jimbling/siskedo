<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MutasiMasuk;
use App\Models\SchoolIdentity;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mpdf\Mpdf;

/**
 * Generate PDF Surat Rekomendasi Telah Menerima Murid Pindahan.
 * Seluruh data diambil dari database (mutasi_masuk + school_identity + tahun_ajaran).
 */
class MutasiMasukSuratService
{
    /**
     * @return list<string>
     */
    public function identitasKurang(?SchoolIdentity $sekolah = null): array
    {
        $sekolah ??= SchoolIdentity::instance();

        return $sekolah->kurangUntukSuratRekomendasi();
    }

    public function generate(MutasiMasuk $mutasi, ?SchoolIdentity $sekolah = null): string
    {
        $sekolah ??= SchoolIdentity::instance();
        $kurang = $this->identitasKurang($sekolah);

        if ($kurang !== []) {
            throw ValidationException::withMessages([
                'identitas_sekolah' => 'Lengkapi identitas sekolah terlebih dahulu: '.implode(', ', $kurang).'.',
            ]);
        }

        $mutasi->loadMissing('tahunAjaran');

        $kopAbs = ($sekolah->kop_path && Storage::disk('local')->exists($sekolah->kop_path))
            ? Storage::disk('local')->path($sekolah->kop_path)
            : null;

        $logoAbs = ($sekolah->logo_path && Storage::disk('local')->exists($sekolah->logo_path))
            ? Storage::disk('local')->path($sekolah->logo_path)
            : null;

        $namaSekolah = trim((string) $sekolah->nama_satuan_pendidikan);
        $kepala = trim((string) $sekolah->nama_kepala_sekolah);
        $nip = trim((string) $sekolah->nip_kepala_sekolah);
        $pangkat = trim((string) $sekolah->pangkat_golongan_kepala_sekolah);

        // KOP dari database; fallback teks bila gambar KOP belum diunggah.
        if ($kopAbs && is_file($kopAbs)) {
            $kopHtml = '<div style="text-align:center;margin-bottom:8px;">'
                . '<img src="'.$kopAbs.'" style="width:100%;max-height:38mm;object-fit:contain;" />'
                . '</div>';
        } else {
            $kopHtml = '<div style="text-align:center;border-bottom:3px double #111;padding-bottom:6px;margin-bottom:12px;">'
                . '<div style="font-size:16pt;font-weight:bold;">'.e($namaSekolah).'</div>'
                . '<div style="font-size:9.5pt;">NPSN: '.e($sekolah->npsn ?? '-').'</div>'
                . '<div style="font-size:9pt;">'.e($sekolah->alamatLengkap() ?: '-').'</div>'
                . '<div style="font-size:9pt;">Email: '.e($sekolah->email ?? '-').' &nbsp;|&nbsp; Telp: '.e($sekolah->no_telp ?? '-').'</div>'
                . '</div>';
        }

        $row = function (string $label, string $value): string {
            return '<tr>'
                . '<td style="width:52mm;padding:1.5px 0;vertical-align:top;">'.e($label).'</td>'
                . '<td style="width:5mm;padding:1.5px 0;vertical-align:top;text-align:center;">:</td>'
                . '<td style="padding:1.5px 0;vertical-align:top;">'.e($value).'</td>'
                . '</tr>';
        };

        $tanggalLahir = $mutasi->tempat_lahir.', '
            .($mutasi->tanggal_lahir ? $mutasi->tanggal_lahir->locale('id')->translatedFormat('d F Y') : '-');
        $tanggalSurat = $mutasi->tanggal_surat
            ? $mutasi->tanggal_surat->locale('id')->translatedFormat('d F Y')
            : '-';
        $tahunPelajaran = $mutasi->tahunAjaran?->tahun_ajaran ?? '-';

        $html = '<style>
            body { font-family: "Times New Roman", Times, serif; font-size: 11.5pt; color: #111; line-height: 1.45; }
            .title { text-align:center; margin: 8px 0 2px 0; font-size: 13pt; font-weight: bold; line-height: 1.25; }
            .nomor { text-align:center; margin-bottom: 18px; font-size: 11pt; }
            .content { margin: 0 4mm; }
            .intro { margin: 8px 0; text-align: justify; }
            .data-table { width:100%; border-collapse: collapse; margin-left: 8mm; }
            .closing { margin-top: 14px; text-align: justify; }
            .ttd { margin-top: 26px; width: 100%; }
            .ttd-right { width: 72mm; float: right; text-align: left; }
            .ttd-name { margin-top: 22mm; font-weight: bold; text-decoration: underline; }
            .clear { clear: both; }
        </style>';

        $html .= $kopHtml;
        $html .= '<div class="title">SURAT REKOMENDASI<br>TELAH MENERIMA MURID PINDAHAN</div>';
        $html .= '<div class="nomor">Nomor : '.e($mutasi->nomor_surat).'</div>';

        $html .= '<div class="content">';
        $html .= '<div class="intro">Yang bertanda tangan dibawah ini :</div>';
        $html .= '<table class="data-table" cellpadding="0" cellspacing="0">';
        $html .= $row('Nama', $kepala);
        $html .= $row('NIP', $nip);
        $html .= $row('Pangkat/Gol. Ru', $pangkat);
        $html .= $row('Jabatan', 'Kepala Sekolah');
        $html .= $row('Unit Kerja', $sekolah->unitKerja());
        $html .= $row('Alamat', $sekolah->alamatWilayah());
        $html .= '</table>';

        $html .= '<div class="intro" style="margin-top:10px;">Memberikan rekomendasi/persetujuan menerima pindah sekolah kepada :</div>';
        $html .= '<table class="data-table" cellpadding="0" cellspacing="0">';
        $html .= $row('Nama', $mutasi->nama_lengkap);
        $html .= $row('NISN', $mutasi->nisn);
        $html .= $row('Tempat, tanggal lahir', $tanggalLahir);
        $html .= $row('Jenis Kelamin', $mutasi->jenisKelaminLabel());
        $html .= $row('Nama Ayah', $mutasi->nama_ayah);
        $html .= $row('Nama Ibu', $mutasi->nama_ibu);
        $html .= $row('Sekolah Asal', $mutasi->sekolah_asal);
        $html .= $row('NPSN', $mutasi->npsn_sekolah_asal);
        $html .= $row('Alamat Sekolah', $mutasi->alamat_sekolah_asal);
        $html .= '</table>';

        $html .= '<div class="closing">Sesuai dengan permohonan dari orangtua anak tersebut, akan kami terima sebagai '
            .'peserta didik pada tahun pelajaran '.e($tahunPelajaran).'.</div>';
        $html .= '<div class="closing">Demikian surat rekomendasi ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</div>';

        $html .= '<div class="ttd"><div class="ttd-right">';
        $html .= '<div>'.e($sekolah->tempatTtd()).', '.e($tanggalSurat).'</div>';
        $html .= '<div>Kepala Sekolah</div>';
        $html .= '<div class="ttd-name">'.e($kepala).'</div>';
        $html .= '<div>NIP '.e($nip).'</div>';
        $html .= '</div><div class="clear"></div></div>';
        $html .= '</div>';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 18,
            'margin_top' => 14,
            'margin_bottom' => 18,
            'tempDir' => sys_get_temp_dir(),
        ]);

        // Watermark logo sekolah di tengah halaman, diambil dari school_identity.logo_path.
        if ($logoAbs && is_file($logoAbs)) {
            $mpdf->SetWatermarkImage($logoAbs, 0.08, [84, 84], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->SetTitle('Surat Rekomendasi Menerima Murid Pindahan - '.$mutasi->nama_lengkap);
        $mpdf->SetAuthor($namaSekolah);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('S', 'S');
    }
}
