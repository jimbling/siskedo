<?php

declare(strict_types=1);

namespace App\Modules\Core;

use App\Support\Modules\Module;

class CoreModule implements Module
{
    public function key(): string
    {
        return 'core';
    }

    /**
     * Default menu definitions for the SISKEDO dashboard.
     *
     * Menu hierarchy (2-3 levels max):
     * - Root level: Dashboard, Data Siswa, Bantuan, Referensi, Pengaturan
     * - Sub-levels: items under each root that have children
     */
    public function menus(): array
    {
        return [
            // Dashboard - root
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'home',
                'route' => 'dashboard',
                'permission' => null, // visible to all authenticated
                'sort' => 10,
                'children' => [],
            ],

            // Data Siswa - root
            [
                'key' => 'siswa',
                'label' => 'Data Siswa',
                'icon' => 'users',
                'permission' => 'siswa.view',
                'sort' => 20,
                'route' => 'siswa.index',
                'children' => [
                    [
                        'key' => 'siswa.index',
                        'label' => 'Daftar Siswa',
                        'icon' => 'users',
                        'permission' => 'siswa.view',
                        'sort' => 10,
                        'route' => 'siswa.index',
                    ],
                    [
                        'key' => 'siswa.import',
                        'label' => 'Impor Dapodik',
                        'icon' => 'download',
                        'permission' => 'importer.run',
                        'route' => 'siswa.import',
                        'sort' => 30,
                    ],
                ],
            ],

            // Buku Induk - root
            [
                'key' => 'buku-induk',
                'label' => 'Buku Induk',
                'icon' => 'book',
                'permission' => 'siswa.view',
                'sort' => 25,
                'route' => 'buku-induk.index',
                'children' => [
                    [
                        'key' => 'buku-induk.index',
                        'label' => 'Daftar Buku Induk',
                        'icon' => 'book',
                        'permission' => 'siswa.view',
                        'sort' => 10,
                        'route' => 'buku-induk.index',
                    ],
                ],
            ],

            // Bantuan - root
            [
                'key' => 'bantuan',
                'label' => 'Bantuan',
                'icon' => 'wallet',
                'permission' => 'bantuan.view',
                'sort' => 30,
                'children' => [
                    [
                        'key' => 'bantuan.program',
                        'label' => 'Program Bantuan',
                        'icon' => 'wallet',
                        'permission' => 'bantuan.view',
                        'sort' => 10,
                        'route' => 'bantuan.program',
                    ],
                    [
                        'key' => 'bantuan.rekap',
                        'label' => 'Rekap Bantuan',
                        'icon' => 'chart-bar',
                        'permission' => 'bantuan.view',
                        'sort' => 15,
                        'route' => 'bantuan.rekap',
                    ],
                    [
                        'key' => 'bantuan.lainnya',
                        'label' => 'Bantuan Lainnya',
                        'icon' => 'plus-circle',
                        'permission' => 'bantuan.view',
                        'sort' => 25,
                        'route' => 'bantuan.lainnya',
                    ],
                    [
                        'key' => 'bantuan.verifikasi',
                        'label' => 'Verifikasi',
                        'icon' => 'check',
                        'permission' => 'bantuan.verify',
                        'sort' => 20,
                    ],
                ],
            ],

            // Arsip Dokumen - root
            [
                'key' => 'arsip-dokumen',
                'label' => 'Arsip Dokumen',
                'icon' => 'folder',
                'permission' => 'dokumen.view',
                'sort' => 35,
                'children' => [
                    [
                        'key' => 'arsip-dokumen.index',
                        'label' => 'Daftar Arsip',
                        'icon' => 'folder',
                        'permission' => 'dokumen.view',
                        'sort' => 10,
                        'route' => 'arsip-dokumen.index',
                    ],
                ],
            ],

            // Akademik - root
            [
                'key' => 'akademik',
                'label' => 'Akademik',
                'icon' => 'graduation-cap',
                'permission' => 'tahun_ajaran.manage',
                'sort' => 38,
                'children' => [
                    [
                        'key' => 'akademik.tahun-ajaran',
                        'label' => 'Tahun Pelajaran',
                        'icon' => 'calendar',
                        'route' => 'referensi.akademik',
                        'permission' => 'tahun_ajaran.manage',
                        'sort' => 10,
                    ],
                    [
                        'key' => 'akademik.rombel',
                        'label' => 'Rombel',
                        'icon' => 'users',
                        'route' => 'akademik.rombel',
                        'permission' => 'rombel.manage',
                        'sort' => 20,
                    ],
                    [
                        'key' => 'akademik.kesehatan',
                        'label' => 'Riwayat Kesehatan',
                        'icon' => 'heart-pulse',
                        'route' => 'akademik.kesehatan',
                        'permission' => 'kesehatan.manage',
                        'sort' => 30,
                    ],
                    [
                        'key' => 'akademik.non-aktif',
                        'label' => 'PD Non Aktif',
                        'icon' => 'users',
                        'route' => 'akademik.non-aktif',
                        'permission' => 'nonaktif.view',
                        'sort' => 40,
                    ],
                    [
                        'key' => 'akademik.mutasi-masuk',
                        'label' => 'Mutasi Masuk',
                        'icon' => 'user-plus',
                        'route' => 'akademik.mutasi-masuk',
                        'permission' => 'mutasi_masuk.view',
                        'sort' => 50,
                    ],
                    [
                        'key' => 'akademik.rapor',
                        'label' => 'Rapor PD',
                        'icon' => 'chart-bar',
                        'route' => 'akademik.rapor',
                        'permission' => 'rapor.view',
                        'sort' => 55,
                    ],
                ],
            ],

            // Referensi - root
            [
                'key' => 'referensi',
                'label' => 'Referensi',
                'icon' => 'book',
                'permission' => 'referensi.manage',
                'sort' => 40,
                'children' => [
                    [
                        'key' => 'referensi.kelas',
                        'label' => 'Kelas',
                        'icon' => 'graduation-cap',
                        'route' => 'referensi.kelas',
                        'permission' => 'referensi.manage',
                        'sort' => 10,
                    ],
                    [
                        'key' => 'referensi.agama',
                        'label' => 'Agama',
                        'icon' => 'pray',
                        'route' => 'referensi.agama',
                        'permission' => 'referensi.manage',
                        'sort' => 20,
                    ],
                    [
                        'key' => 'referensi.pendidikan',
                        'label' => 'Pendidikan',
                        'icon' => 'graduation-cap',
                        'route' => 'referensi.pendidikan',
                        'permission' => 'referensi.manage',
                        'sort' => 30,
                    ],
                    [
                        'key' => 'referensi.pekerjaan',
                        'label' => 'Pekerjaan',
                        'icon' => 'briefcase',
                        'route' => 'referensi.pekerjaan',
                        'permission' => 'referensi.manage',
                        'sort' => 40,
                    ],
                    [
                        'key' => 'referensi.penghasilan',
                        'label' => 'Penghasilan',
                        'icon' => 'wallet',
                        'route' => 'referensi.penghasilan',
                        'permission' => 'referensi.manage',
                        'sort' => 50,
                    ],
                    [
                        'key' => 'referensi.kebutuhan_khusus',
                        'label' => 'Kebutuhan Khusus',
                        'icon' => 'heart',
                        'route' => 'referensi.kebutuhan_khusus',
                        'permission' => 'referensi.manage',
                        'sort' => 60,
                    ],
                    [
                        'key' => 'referensi.tempat_tinggal',
                        'label' => 'Tempat Tinggal',
                        'icon' => 'home',
                        'route' => 'referensi.tempat_tinggal',
                        'permission' => 'referensi.manage',
                        'sort' => 70,
                    ],
                    [
                        'key' => 'referensi.moda_transportasi',
                        'label' => 'Moda Transportasi',
                        'icon' => 'car',
                        'route' => 'referensi.moda_transportasi',
                        'permission' => 'referensi.manage',
                        'sort' => 80,
                    ],
                    [
                        'key' => 'referensi.alasan_layak_pip',
                        'label' => 'Alasan Layak PIP',
                        'icon' => 'clipboard-document',
                        'route' => 'referensi.alasan_layak_pip',
                        'permission' => 'referensi.manage',
                        'sort' => 90,
                    ],
                    [
                        'key' => 'referensi.program_bantuan',
                        'label' => 'Program Bantuan',
                        'icon' => 'gift',
                        'route' => 'referensi.program_bantuan',
                        'permission' => 'referensi.manage',
                        'sort' => 100,
                    ],
                    [
                        'key' => 'referensi.alasan_mutasi',
                        'label' => 'Alasan Mutasi',
                        'icon' => 'clipboard-document',
                        'route' => 'referensi.alasan_mutasi',
                        'permission' => 'referensi.manage',
                        'sort' => 110,
                    ],
                ],
            ],

            // Pengaturan - root
            [
                'key' => 'pengaturan',
                'label' => 'Pengaturan',
                'icon' => 'settings',
                'permission' => 'settings.manage',
                'sort' => 50,
                'children' => [
                    [
                        'key' => 'pengaturan.navigasi',
                        'label' => 'Navigasi',
                        'icon' => 'grid',
                        'route' => 'settings.navigation',
                        'permission' => 'menu.manage',
                        'sort' => 10,
                    ],
                    [
                        'key' => 'pengaturan.akun',
                        'label' => 'Akun Saya',
                        'icon' => 'user',
                        'route' => 'settings.account',
                        'permission' => 'users.manage',
                        'sort' => 20,
                    ],
                    [
                        'key' => 'pengaturan.pengguna',
                        'label' => 'Pengguna & Peran',
                        'icon' => 'users',
                        'route' => 'settings.users',
                        'permission' => 'users.manage',
                        'sort' => 22,
                    ],
                    [
                        'key' => 'pengaturan.audit',
                        'label' => 'Jejak Audit',
                        'icon' => 'list',
                        'route' => 'settings.audit',
                        'permission' => 'audit.view',
                        'sort' => 25,
                    ],
                    [
                        'key' => 'pengaturan.backup',
                        'label' => 'Backup & Restore',
                        'icon' => 'download',
                        'route' => 'settings.backup',
                        'permission' => 'backup.manage',
                        'sort' => 30,
                    ],
                    [
                        'key' => 'pengaturan.pembaruan',
                        'label' => 'Cek Update',
                        'icon' => 'arrows-path',
                        'route' => 'settings.update',
                        'permission' => 'update.run',
                        'sort' => 35,
                    ],
                    [
                        'key' => 'pengaturan.sekolah-identity',
                        'label' => 'Identitas Sekolah',
                        'icon' => 'building-office',
                        'route' => 'settings.sekolah-identity',
                        'permission' => 'settings.manage',
                        'sort' => 40,
                    ],
                ],
            ],
        ];
    }

    /**
     * All permission names used by this module.
     *
     * Includes the base 14 permissions plus 'menu.manage'.
     */
    public function permissions(): array
    {
        return [
            // Base permissions
            'siswa.view',
            'siswa.create',
            'siswa.edit',
            'siswa.delete',
            'siswa.uploadFoto',
            'siswa.view.niik',
            'bantuan.view',
            'bantuan.verify',
            'referensi.manage',
            'custom-field.manage',
            'importer.run',
            'exporter.run',
            'settings.manage',
            'update.run',
            'backup.manage',
            'audit.view',
            // New permission for menu management
            'menu.manage',

            // Manajemen akun
            'users.manage',

            // Arsip Dokumen permission
            'dokumen.view',
            'dokumen.verify',
            'dokumen.upload',
            'dokumen.download',
            'dokumen.delete',

            // Riwayat Kesehatan siswa
            'kesehatan.manage',

            // Manajemen Tahun Ajaran
            'tahun_ajaran.manage',

            // Manajemen Rombel
            'rombel.manage',

            // Manajemen Referensi umum
            'referensi.manage',

            // Manajemen Referensi Agama
            'agama.manage',

            // Manajemen Referensi Pendidikan
            'pendidikan.manage',

            // Manajemen Referensi Pekerjaan
            'pekerjaan.manage',

            // Manajemen Referensi Penghasilan
            'penghasilan.manage',

            // Manajemen Referensi Kebutuhan Khusus
            'kebutuhan_khusus.manage',

            // Manajemen Referensi Tempat Tinggal
            'tempat_tinggal.manage',

            // Manajemen Referensi Moda Transportasi
            'moda_transportasi.manage',

            // Manajemen Referensi Alasan Layak PIP
            'alasan_layak_pip.manage',

            // Manajemen Referensi Program Bantuan
            'program_bantuan.manage',

            // Manajemen Peserta Didik Non-Aktif (Alumni & Mutasi Keluar)
            'nonaktif.view',
            'nonaktif.manage',
            'nonaktif.batalkan',

            // Mutasi Masuk (pencatatan terpisah + rekonsiliasi NISN)
            'mutasi_masuk.view',
            'mutasi_masuk.manage',

            // Analisa Hasil Belajar (Rapor Peserta Didik)
            'rapor.view',
            'rapor.import',
            'rapor.manage',
        ];
    }
}
