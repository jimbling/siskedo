<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class SimpleMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'home',
                'route' => 'dashboard',
                'permission' => null,
                'sort' => 10,
                'is_active' => true,
            ],
            [
                'key' => 'siswa',
                'label' => 'Data Siswa',
                'icon' => 'users',
                'permission' => 'siswa.view',
                'sort' => 20,
                'is_active' => true,
            ],
            [
                'key' => 'bantuan',
                'label' => 'Bantuan',
                'icon' => 'wallet',
                'permission' => 'bantuan.view',
                'sort' => 30,
                'is_active' => true,
            ],
            [
                'key' => 'referensi',
                'label' => 'Referensi',
                'icon' => 'book',
                'permission' => 'referensi.manage',
                'sort' => 40,
                'is_active' => true,
            ],
            [
                'key' => 'pengaturan',
                'label' => 'Pengaturan',
                'icon' => 'settings',
                'permission' => 'settings.manage',
                'sort' => 50,
                'is_active' => true,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(['key' => $menu['key']], [
                'label' => $menu['label'],
                'icon' => $menu['icon'],
                'route' => $menu['route'] ?? null,
                'permission' => $menu['permission'],
                'sort' => $menu['sort'],
                'is_active' => $menu['is_active'],
            ]);
        }

        // Add children to siswa menu
        $siswa = Menu::where('key', 'siswa')->first();
        if ($siswa) {
            $children = [
                [
                    'key' => 'siswa.index',
                    'label' => 'Daftar Siswa',
                    'icon' => 'users',
                    'permission' => 'siswa.view',
                    'sort' => 10,
                ],
                [
                    'key' => 'siswa.create',
                    'label' => 'Tambah Siswa',
                    'icon' => 'users',
                    'permission' => 'siswa.create',
                    'sort' => 20,
                ],
            ];
            foreach ($children as $childData) {
                Menu::firstOrCreate(['key' => $childData['key']], [
                    'label' => $childData['label'],
                    'icon' => $childData['icon'],
                    'permission' => $childData['permission'],
                    'sort' => $childData['sort'],
                    'parent_id' => $siswa->id,
                ]);
            }
        }

        // Add children to bantuan menu
        $bantuan = Menu::where('key', 'bantuan')->first();
        if ($bantuan) {
            $children = [
                [
                    'key' => 'bantuan.program',
                    'label' => 'Bantuan PIP',
                    'icon' => 'wallet',
                    'permission' => 'bantuan.view',
                    'sort' => 10,
                    'route' => 'bantuan.program',
                ],
                [
                    'key' => 'bantuan.lainnya',
                    'label' => 'Bantuan Lainnya',
                    'icon' => 'heart',
                    'permission' => 'bantuan.view',
                    'sort' => 15,
                    'route' => 'bantuan.lainnya',
                ],
                [
                    'key' => 'bantuan.verifikasi',
                    'label' => 'Verifikasi',
                    'icon' => 'check',
                    'permission' => 'bantuan.verify',
                    'sort' => 20,
                    'route' => null, // halaman belum diimplementasikan
                ],
            ];
            foreach ($children as $childData) {
                Menu::firstOrCreate(['key' => $childData['key']], [
                    'label' => $childData['label'],
                    'icon' => $childData['icon'],
                    'permission' => $childData['permission'],
                    'sort' => $childData['sort'],
                    'parent_id' => $bantuan->id,
                ]);
            }
        }

        // Add children to referensi menu
        $referensi = Menu::where('key', 'referensi')->first();
        if ($referensi) {
            $refChildren = [
                ['key' => 'referensi.kelas', 'label' => 'Kelas', 'icon' => 'graduation-cap', 'route' => 'referensi.kelas', 'permission' => 'referensi.manage', 'sort' => 10],
                ['key' => 'referensi.agama', 'label' => 'Agama', 'icon' => 'pray', 'route' => 'referensi.agama', 'permission' => 'referensi.manage', 'sort' => 20],
            ];
            foreach ($refChildren as $childData) {
                Menu::firstOrCreate(['key' => $childData['key']], [
                    'label' => $childData['label'],
                    'icon' => $childData['icon'],
                    'route' => $childData['route'] ?? null,
                    'permission' => $childData['permission'] ?? null,
                    'sort' => $childData['sort'],
                    'parent_id' => $referensi->id,
                ]);
            }
        }

        // Add children to pengaturan menu
        $pengaturan = Menu::where('key', 'pengaturan')->first();
        if ($pengaturan) {
            Menu::firstOrCreate([
                'key' => 'pengaturan.sekolah-identity',
                'label' => 'Identitas Sekolah',
                'icon' => 'building-office',
                'route' => 'settings.sekolah-identity',
                'permission' => 'settings.manage',
                'sort' => 40,
                'parent_id' => $pengaturan->id,
            ]);
        }
    }
}