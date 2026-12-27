<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Menu;
use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';

    public function clear(): void
    {
        $this->q = '';
    }

    public function render(): View
    {
        $user = auth()->user();
        $term = trim($this->q);

        $siswaResults = [];
        if ($user && $user->can('siswa.view') && mb_strlen($term) >= 2) {
            $siswaResults = Siswa::query()
                ->cari($term)
                ->with('rombelAktif.kelas')
                ->orderBy('nama_lengkap')
                ->limit(6)
                ->get()
                ->map(function (Siswa $siswa) {
                    $nisn = $siswa->nisn ? 'NISN ' . $siswa->nisn : '';
                    $kelas = $siswa->rombelAktif?->kelas ? ' · ' . $siswa->rombelAktif->kelas->labelLengkap() : '';
                    $status = ucfirst((string) $siswa->status);
                    $sub = trim($nisn . $kelas . ' · ' . $status);
                    return [
                        'type' => 'siswa',
                        'label' => $siswa->nama_lengkap,
                        'sub' => $sub,
                        'url' => route('buku-induk.show', $siswa),
                    ];
                })
                ->all();
        }

        $menuResults = Menu::query()
            ->where('is_active', true)
            ->whereNotNull('route')
            ->orderBy('sort')
            ->orderBy('label')
            ->get()
            ->filter(function (Menu $menu) use ($user, $term): bool {
                if (! Route::has($menu->route)) {
                    return false;
                }
                if (! blank($menu->permission) && (! $user || ! $user->can($menu->permission))) {
                    return false;
                }
                if ($term !== '' && mb_strlen($term) >= 2) {
                    return str_contains(mb_strtolower($menu->label), mb_strtolower($term))
                        || str_contains(mb_strtolower($menu->key), mb_strtolower($term));
                }
                // Tampilkan tautan cepat saat kolom pencarian masih kosong.
                return in_array($menu->key, [
                    'siswa.index', 'buku-induk.index', 'bantuan.program', 'ardip-dokumen.index',
                    'akademik.rombel', 'akademik.rapor', 'pengaturan.pengguna', 'pengaturan.audit',
                ], true);
            })
            ->take(8)
            ->map(fn (Menu $menu) => [
                'type' => 'menu',
                'label' => $menu->label,
                'sub' => 'Halaman',
                'url' => route($menu->route),
            ])
            ->values()
            ->all();

        return view('livewire.global-search', [
            'term' => $term,
            'siswaResults' => $siswaResults,
            'menuResults' => $menuResults,
            'hasQuery' => mb_strlen($term) >= 2,
        ]);
    }
}
