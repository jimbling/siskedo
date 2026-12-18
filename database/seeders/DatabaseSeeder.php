<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Catatan: tidak ada data siswa nyata yang di-seed.
     * Data dummy siswa hanya dibuat lewat factory saat testing lokal.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SimpleMenuSeeder::class,
            ReferenceSeeder::class,
            AkademikSeeder::class,
            KelasSeeder::class,
            MataPelajaranSeeder::class,
        ]);
    }
}
