<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\NotificationSummaryService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pusat Notifikasi')]
class NotificationCenter extends Component
{
    /** @var array<string, array{items: list<array{label: string, sub: string, url: ?string}>, total: int}> */
    public array $details = [];

    public function toggleDetail(string $key): void
    {
        if (array_key_exists($key, $this->details)) {
            unset($this->details[$key]);

            return;
        }

        $service = app(NotificationSummaryService::class);
        $detail = $service->detail(auth()->user(), $key);

        $this->details[$key] = $detail;
    }

    public function refreshNotifications(): void
    {
        $this->details = [];
    }

    public function render(): View
    {
        $service = app(NotificationSummaryService::class);
        $items = $service->forUser(auth()->user(), true);

        $groupsOrder = ['Peserta Didik', 'Dokumen', 'Akademik', 'Kesehatan', 'Bantuan', 'Sistem'];
        $grouped = $items->groupBy('group')->sortBy(
            fn ($group, string $name) => array_search($name, $groupsOrder, true) === false
                ? 99
                : array_search($name, $groupsOrder, true)
        );

        $activeItems = $items->where('count', '>', 0);
        $totalTemuan = (int) $activeItems->sum('count');
        $zeroCount = $items->where('count', '<=', 0)->count();

        return view('livewire.notification-center', [
            'grouped' => $grouped,
            'activeCount' => $activeItems->count(),
            'totalTemuan' => $totalTemuan,
            'zeroCount' => $zeroCount,
            'totalCategories' => $items->count(),
        ])->layout('layouts.app');
    }
}
