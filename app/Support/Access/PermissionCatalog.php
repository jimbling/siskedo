<?php

declare(strict_types=1);

namespace App\Support\Access;

/**
 * Katalog label & kelompok izin berbahasa Indonesia untuk UI pengguna/peran.
 */
final class PermissionCatalog
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function map(): array
    {
        return [
            // Siswa
            'siswa.view' => ['Siswa', 'Lihat data siswa', 'Daftar, detail & Buku Induk siswa'],
            'siswa.create' => ['Siswa', 'Tambah siswa', 'Buat data siswa baru'],
            'siswa.edit' => ['Siswa', 'Ubah data siswa', 'Koreksi profil, prestasi, beasiswa & data pendukung'],
            'siswa.delete' => ['Siswa', 'Hapus data siswa', 'Hapus / nonaktifkan data siswa'],
            'siswa.uploadFoto' => ['Siswa', 'Kelola foto siswa', 'Unggah atau ganti foto profil siswa'],
            'siswa.view.niik' => ['Siswa', 'Lihat NIK & No. KK', 'Data kependudukan sensitif siswa'],
            'siswa.view.nik' => ['Siswa', 'Lihat NIK & No. KK', 'Data kependudukan sensitif siswa'],

            // Akademik
            'mutasi_masuk.view' => ['Akademik', 'Lihat mutasi masuk', 'Daftar & detail siswa pindahan masuk'],
            'mutasi_masuk.manage' => ['Akademik', 'Kelola mutasi masuk', 'Catat, cocokkan & batalkan mutasi masuk'],
            'nonaktif.view' => ['Akademik', 'Lihat siswa non-aktif', 'Daftar lulusan & mutasi keluar'],
            'nonaktif.manage' => ['Akademik', 'Proses siswa non-aktif', 'Luluskan / mutasikan keluar siswa'],
            'nonaktif.batalkan' => ['Akademik', 'Batalkan non-aktif', 'Kembalikan status siswa non-aktif'],
            'tahun_ajaran.manage' => ['Akademik', 'Kelola tahun ajaran', 'Tahun ajaran & semester aktif'],
            'rombel.manage' => ['Akademik', 'Kelola rombel', 'Rombongan belajar per kelas/tahun'],
            'rapor.view' => ['Akademik', 'Lihat analisa hasil belajar', 'Rekap, detail & riwayat rapor siswa'],
            'rapor.import' => ['Akademik', 'Impor rapor', 'Impor leger Excel & PDF rapor dengan pratinjau'],
            'rapor.manage' => ['Akademik', 'Kelola analisa rapor', 'Edit manual, mapel & ambang perlu perhatian'],

            // Bantuan
            'bantuan.view' => ['Bantuan', 'Lihat bantuan', 'Program, rekap & surat bantuan'],
            'bantuan.verify' => ['Bantuan', 'Verifikasi bantuan', 'Setujui & kelola penerima bantuan'],
            'program_bantuan.manage' => ['Bantuan', 'Kelola program bantuan', 'Referensi jenis program bantuan'],

            // Dokumen & Kesehatan
            'dokumen.view' => ['Dokumen & Kesehatan', 'Lihat arsip dokumen', 'Daftar & pratinjau dokumen siswa'],
            'dokumen.upload' => ['Dokumen & Kesehatan', 'Unggah dokumen', 'Tambahkan dokumen siswa'],
            'dokumen.verify' => ['Dokumen & Kesehatan', 'Verifikasi dokumen', 'Periksa kelengkapan dokumen siswa'],
            'dokumen.download' => ['Dokumen & Kesehatan', 'Unduh dokumen', 'Unduh berkas arsip siswa'],
            'dokumen.delete' => ['Dokumen & Kesehatan', 'Hapus dokumen', 'Hapus berkas arsip siswa'],
            'kesehatan.manage' => ['Dokumen & Kesehatan', 'Kelola kesehatan siswa', 'Riwayat kesehatan & pengukuran siswa'],

            // Referensi
            'referensi.manage' => ['Referensi', 'Kelola referensi umum', 'Kelas, agama, pekerjaan, dan lainnya'],
            'agama.manage' => ['Referensi', 'Kelola referensi agama', 'Pilihan agama'],
            'pendidikan.manage' => ['Referensi', 'Kelola referensi pendidikan', 'Jenjang pendidikan orang tua'],
            'pekerjaan.manage' => ['Referensi', 'Kelola referensi pekerjaan', 'Pilihan pekerjaan orang tua'],
            'penghasilan.manage' => ['Referensi', 'Kelola referensi penghasilan', 'Rentang penghasilan orang tua'],
            'kebutuhan_khusus.manage' => ['Referensi', 'Kelola kebutuhan khusus', 'Pilihan kebutuhan khusus'],
            'tempat_tinggal.manage' => ['Referensi', 'Kelola tempat tinggal', 'Pilihan tempat tinggal siswa'],
            'moda_transportasi.manage' => ['Referensi', 'Kelola moda transportasi', 'Pilihan moda transportasi siswa'],
            'alasan_layak_pip.manage' => ['Referensi', 'Kelola alasan layak PIP', 'Pilihan alasan layak PIP'],
            'alasan_mutasi.manage' => ['Referensi', 'Kelola alasan mutasi', 'Pilihan alasan mutasi siswa'],
            'custom-field.manage' => ['Referensi', 'Kelola field tambahan', 'Field kustom pada form siswa'],

            // Sistem
            'importer.run' => ['Sistem', 'Impor data', 'Impor siswa dari Excel / Dapodik'],
            'exporter.run' => ['Sistem', 'Ekspor data', 'Ekspor data siswa ke Excel'],
            'audit.view' => ['Sistem', 'Lihat jejak audit', 'Riwayat perubahan data'],
            'users.manage' => ['Sistem', 'Kelola pengguna', 'Akun, peran & hak akses pengguna'],
            'settings.manage' => ['Sistem', 'Kelola pengaturan', 'Identitas sekolah & pengaturan sistem'],
            'menu.manage' => ['Sistem', 'Kelola menu', 'Susunan menu navigasi'],
            'backup.manage' => ['Sistem', 'Kelola backup', 'Buat & unduh cadangan data'],
            'update.run' => ['Sistem', 'Pembaruan aplikasi', 'Jalankan updater sistem'],
        ];
    }

    /**
     * Kelompokkan izin yang dimiliki/dipilih.
     *
     * @param  iterable<int, string>  $permissions
     * @return array<string, list<array{name: string, label: string, description: string}>>
     */
    public static function grouped(iterable $permissions): array
    {
        $dimiliki = collect($permissions)->all();
        $katalog = self::map();
        $grouped = [];

        foreach ($katalog as $name => [$group, $label, $description]) {
            if (in_array($name, $dimiliki, true)) {
                $grouped[$group][] = [
                    'name' => $name,
                    'label' => $label,
                    'description' => $description,
                ];
            }
        }

        foreach ($dimiliki as $name) {
            if (! isset($katalog[$name])) {
                $grouped['Lainnya'][] = [
                    'name' => $name,
                    'label' => ucfirst(str_replace(['_', '-', '.'], ' ', $name)),
                    'description' => 'Izin akses '.$name,
                ];
            }
        }

        return $grouped;
    }
}
