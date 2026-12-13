<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Traits\HasRoles;

class Menu extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'key',
        'label',
        'icon',
        'route',
        'permission',
        'sort',
        'is_active',
        'badge',
        'target',
    ];

    /**
     * @var list<string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /**
     * The relations to always eager-load.
     */
    protected function relations(): array
    {
        return ['parent', 'children'];
    }

    /**
     * Build the navigation tree filtered by the authenticated user's permissions.
     *
     * @return \Illuminate\Support\Collection  Menu items ready for rendering.
     */
    public static function treeFor(?\Illuminate\Contracts\Auth\Authenticatable $user = null): Collection
    {
        $version = (int) Cache::get('siskedo.menus.version', 1);
        $userKey = $user?->getAuthIdentifier() ?? 'guest';
        $cacheKey = 'siskedo.menus.'.$version.'.'.$userKey;

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($user) {
            return static::buildTreeFor($user);
        });
    }

    /**
     * Build the navigation tree without caching (for tests / admin sync).
     */
    protected static function buildTreeFor(?\Illuminate\Contracts\Auth\Authenticatable $user = null): Collection
    {
        // 1. Get all active menus ordered by sort and label.
        $menus = static::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('label')
            ->get();

        // 2. Filter by permission: visible if no permission set OR user can the permission.
        $visible = $menus->filter(function (self $menu) use ($user) {
            return blank($menu->permission) || ($user && $user->can($menu->permission));
        })->values();

        // 3. Root items: without a parent, or whose parent is not visible (orphan promotion
        //    when an admin hides a parent but keeps its children).
        $visibleIds = $visible->pluck('id')->toArray();
        $roots = $visible->filter(function (self $menu) use ($visibleIds): bool {
            return blank($menu->parent_id) || ! in_array($menu->parent_id, $visibleIds, true);
        })->values();

        // 4. Group children by parent_id for recursive building.
        $childrenByParent = $visible->groupBy(fn (self $menu) => $menu->parent_id ?? 0);

        // 5. Recursive builder that attaches children to each node.
        $build = function (?int $parentId) use (&$build, $childrenByParent): Collection {
            return $childrenByParent->get($parentId ?? 0, collect())->map(function (self $menu) use (&$build) {
                $menu->setRelation('children', $build($menu->id));
                return $menu;
            })->values();
        };

        // 6. Assemble the final tree from root items, each with its descendants attached.
        $tree = $roots->map(function (self $menu) use (&$build) {
            $menu->setRelation('children', $build($menu->id));
            return $menu;
        })->values();

        return $tree;
    }

    /**
     * Check if this menu item's route is the currently requested route.
     */
    public function isActive(): bool
    {
        if (! $this->route) {
            return false;
        }

        try {
            if (! Route::has($this->route)) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }

        if (request()->routeIs($this->route) || request()->routeIs($this->route.'.*')) {
            return true;
        }

        // Menu *.index juga aktif di halaman turunan resource yang sama
        // (show/edit/create/detail), mis. buku-induk.index aktif saat buku-induk.show.
        // Kecualikan suffix yang punya menu saudara sendiri (mis. siswa.import).
        if (str_ends_with($this->route, '.index')) {
            $base = substr($this->route, 0, -6);
            $current = (string) (request()->route()?->getName() ?? '');
            if (str_starts_with($current, $base . '.')) {
                $suffix = substr($current, strlen($base) + 1);
                $siblingOwnedSuffixes = ['import'];
                if (! in_array($suffix, $siblingOwnedSuffixes, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if any descendant (including self) is the active route.
     */
    public function hasActiveChild(): bool
    {
        if ($this->isActive()) {
            return true;
        }

        foreach ($this->children ?? collect() as $child) {
            if ($child->hasActiveChild()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if this menu is available (has a working route or has available children).
     */
    public function isAvailable(): bool
    {
        if ($this->route && Route::has($this->route)) {
            return true;
        }

        return $this->children->contains(fn (self $c) => $c->isAvailable());
    }

    /**
     * Flatten the entire menu tree into a single list with depth for admin UI.
     *
     * @return \Illuminate\Support\Collection<array{menu: Menu, int $depth}>
     */
    public static function allFlat(): Collection
    {
        $menus = static::orderBy('sort')->orderBy('label')->get();
        $children = $menus->groupBy(fn ($m) => $m->parent_id ?? 0);
        $flat = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $children, &$flat) {
            foreach ($children->get($parentId, collect()) as $menu) {
                $menu->setAttribute('depth', $depth);
                $flat->push($menu);
                $walk($menu->id ?? 0, $depth + 1);
            }
        };

        $walk(0, 0);
        return $flat;
    }

    /**
     * Increment the cache version key so that the next cache::remember call gets a new key.
     */
    public static function bumpCacheVersion(): void
    {
        Cache::forever('siskedo.menus.version', ((int) Cache::get('siskedo.menus.version', 1)) + 1);
    }

    /**
     * Hook: bump cache version on save or delete.
     */
    protected static function booted(): void
    {
        static::saved(fn () => static::bumpCacheVersion());
        static::deleted(fn () => static::bumpCacheVersion());
    }

    /**
     * Relation: belongs to parent menu (nullable).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Relation: has many child menus, ordered by sort.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }
}