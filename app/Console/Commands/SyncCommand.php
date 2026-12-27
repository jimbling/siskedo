<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Access\RolePresets;
use App\Support\Modules\MenuSynchronizer;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Console\Command;

class SyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'siskedo:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan permission dan menu default dari module registry ke database';

    /**
     * Execute the console command.
     */
    public function handle(ModuleRegistry $modules, MenuSynchronizer $menuSync): int
    {
        $this->info('Sinkronisasi modul SISKEDO...');

        // 1. Sync permissions from all modules
        $perms = $modules->permissions();
        $permCount = 0;
        foreach ($perms as $name) {
            \Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
            $permCount++;
        }
        $this->line("  - {$permCount} permission disinkronkan.");

        // 2. Sync menus from all modules
        $menuDefs = $modules->menus();
        $stats = $menuSync->sync($menuDefs);
        $this->line("  - Menu: {$stats['created']} dibuat, {$stats['updated']} diperbarui.");

        // 3. Pastikan Super Admin mendapat semua permission modul.
        $superAdmin = \Spatie\Permission\Models\Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->syncPermissions($perms);
            $this->line('  - Permission Super Admin disinkronkan.');
        }

        // 4. Pastikan peran bawaan (Operator, Kepala Sekolah, Guru, Viewer) tersedia.
        $createdRoles = RolePresets::ensure();
        if ($createdRoles !== []) {
            $this->line('  - Peran dibuat: '.implode(', ', $createdRoles).'.');
        }

        $this->info('Sinkronisasi selesai.');

        return self::SUCCESS;
    }
}