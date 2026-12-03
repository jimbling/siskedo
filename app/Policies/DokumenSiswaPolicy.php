<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DokumenSiswa;
use App\Models\User;

class DokumenSiswaPolicy
{
    public function view(User $user, DokumenSiswa $dokumen): bool
    {
        return $user->hasPermissionTo('dokumen.view');
    }

    public function verify(User $user, DokumenSiswa $dokumen): bool
    {
        return $user->hasPermissionTo('dokumen.verify')
            && $user->canVerifyDokumen($dokumen->siswa);
    }

    public function download(User $user, DokumenSiswa $dokumen): bool
    {
        return $user->hasPermissionTo('dokumen.download');
    }
}
