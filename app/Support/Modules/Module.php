<?php

declare(strict_types=1);

namespace App\Support\Modules;

interface Module
{
    /**
     * Unique key of the module (kebab-case).
     */
    public function key(): string;

    /**
     * Default menu definitions registered by this module.
     *
     * @return array<int, array{key: string, label?: string, icon?: string, route?: string|null, permission?: string|null, sort?: int, children?: array}>
     */
    public function menus(): array;

    /**
     * @return list<string> Permission names used by this module.
     */
    public function permissions(): array;
}