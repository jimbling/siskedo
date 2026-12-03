<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Siswa;
use App\Models\User;

class SiswaPolicy
{
    public function view(User $user, Siswa $siswa): bool
    {
        return $user->hasPermissionTo('siswa.view');
    }

    public function delete(User $user, Siswa $siswa): bool
    {
        return $user->hasPermissionTo('siswa.delete');
    }

    public function viewNik(User $user, Siswa $siswa): bool
    {
        return $user->hasPermissionTo('siswa.view.niik');
    }
}
