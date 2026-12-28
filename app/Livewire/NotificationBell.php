<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\NotificationSummaryService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class NotificationBell extends Component
{
    public function render(): View
    {
        $service = app(NotificationSummaryService::class);
        $items = $service->activeForUser(auth()->user());

        return view('livewire.notification-bell', [
            'items' => $items,
            'badgeCount' => $items->count(),
        ]);
    }
}
