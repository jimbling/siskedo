<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\Menu;
use Illuminate\View\View;

class NavigationComposer
{
    public function compose(View $view): void
    {
        // Pass the navigation tree only for authenticated users; for guests it stays null.
        $user = auth()->user();
        $view->with('navigation', $user ? Menu::treeFor($user) : null);
    }
}
