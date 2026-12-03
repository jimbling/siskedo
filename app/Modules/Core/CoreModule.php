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
                        'key' => 'siswa.create',
                        'label' => 'Tambah Siswa',
                        'icon' => 'users',
                        'permission' => 'siswa.create',
                        'sort' => 20,
                        'route' => 'siswa.create',
                    ],
                    [
                        'key' => 'siswa.import',
                        'label' => 'Impor Dapodik',
                        'icon' => 'download',
                        'permission' => 'importer.run',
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

            // Referensi - root
            [
                'key' => 'referensi',
                'label' => 'Referensi',
                'icon' => 'book',
                'permission' => 'referensi.manage',
                'sort' => 40,
                'children' => [
                    [
                        'key' => 'referensi.agama',
                        'label' => 'Agama',
                        'sort' => 10,
                        // Sub-sub menu omitted for 2-level limit; can add if needed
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

            // Arsip Dokumen permission
            'dokumen.view',
            'dokumen.verify',
            'dokumen.upload',
            'dokumen.download',
            'dokumen.delete',
        ];
    }
}