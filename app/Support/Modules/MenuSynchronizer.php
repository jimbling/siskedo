<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Models\Menu;
use Illuminate\Support\Collection;

class MenuSynchronizer
{
    /**
     * Sync menu definitions from module registry into the database.
     *
     * @param array<array{key: string, label?: string, icon?: string, route?: string|null, permission?: string|null, sort?: int, children?: array}> $definitions
     *
     * @return array{created: int, updated: int}
     */
    public function sync(array $definitions): array
    {
        $stats = ['created' => 0, 'updated' => 0];

        foreach ($definitions as $index => $def) {
            $this->syncNode($def, null, $index, $stats);
        }

        // Increment cache version so Livewire treeFor picks up changes
        Menu::bumpCacheVersion();

        return $stats;
    }

    /**
     * Recursively sync a single menu node and its children.
     */
    private function syncNode(array $def, ?int $parentId, int $index, array &$stats): void
    {
        $menu = Menu::firstOrNew(['key' => $def['key']]);

        $isNew = ! $menu->exists;

        // Set code-owned fields only (icon, route, permission). Parent is set
        // on first sync only; on subsequent runs we preserve admin changes to parent_id.
        $menu->parent_id = $isNew ? $parentId : $menu->parent_id;
        $menu->route = $def['route'] ?? null;
        $menu->icon = $def['icon'] ?? null;
        $menu->permission = $def['permission'] ?? null;

        // Set admin-editable fields only on creation.
        if ($isNew) {
            $menu->label = $def['label'] ?? $def['key'];
            $menu->sort = $def['sort'] ?? (($index + 1) * 10);
            $menu->is_active = true;
        }

        $menu->save();

        $stats[$isNew ? 'created' : 'updated']++;

        // Sync children recursively.
        foreach ($def['children'] ?? [] as $childIndex => $child) {
            $child['sort'] ??= ($childIndex + 1) * 10;
            $this->syncNode($child, $menu->id, $childIndex, $stats);
        }
    }
}