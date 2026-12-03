<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Contracts\Container\Container;

class ModuleRegistry
{
    /** @var array<string, Module> */
    protected array $modules = [];

    /**
     * @param  array<int, class-string<Module>>  $classes
     */
    public function __construct(Container $container, array $classes = [])
    {
        foreach ($classes as $class) {
            $module = $container->make($class);
            if ($module instanceof Module) {
                $this->modules[$module->key()] = $module;
            }
        }
    }

    /**
     * @return array<string, Module>
     */
    public function all(): array
    {
        return $this->modules;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function menus(): array
    {
        $menus = [];
        foreach ($this->modules as $module) {
            foreach ($module->menus() as $definition) {
                $menus[] = $definition;
            }
        }

        return $menus;
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        $permissions = [];
        foreach ($this->modules as $module) {
            foreach ($module->permissions() as $permission) {
                if (! in_array($permission, $permissions, true)) {
                    $permissions[] = $permission;
                }
            }
        }

        return $permissions;
    }
}