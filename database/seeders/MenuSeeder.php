<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Modules\MenuSynchronizer;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        app(MenuSynchronizer::class)->sync(
            app(ModuleRegistry::class)->menus(),
        );
    }
}
