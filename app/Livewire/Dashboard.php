<?php

namespace App\Livewire;

use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public int $totalUsers = 0;
    public int $totalRoles = 0;
    public bool $isInstalled = false;

    public function mount(): void
    {
        $this->totalUsers = User::count();
        $this->totalRoles = \Spatie\Permission\Models\Role::count();
        $this->isInstalled = file_exists(storage_path('app/installed.lock'));
    }

    public function render()
    {
        return view('livewire.dashboard')
            ->layout('layouts.app', [
                'title' => 'Dashboard',
            ]);
    }
}
