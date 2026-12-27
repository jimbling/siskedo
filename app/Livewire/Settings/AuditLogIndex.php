<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\AuditLog;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Jejak Audit')]
class AuditLogIndex extends Component
{
    use WithPagination;

    public string $q = '';
    public string $kategori = '';
    public ?int $userId = null;
    public string $dari = '';
    public string $sampai = '';

    public ?int $selectedId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('audit.view'), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'kategori', 'userId', 'dari', 'sampai'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilter(): void
    {
        $this->reset(['q', 'kategori', 'userId', 'dari', 'sampai']);
        $this->resetPage();
    }

    public function bukaDetail(int $id): void
    {
        abort_unless(auth()->user()?->can('audit.view'), 403);
        abort_unless(AuditLog::query()->whereKey($id)->exists(), 404);
        $this->selectedId = $id;
        $this->modal('detail-audit')->show();
    }

    public function tutupDetail(): void
    {
        $this->modal('detail-audit')->close();
        $this->selectedId = null;
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('audit.view'), 403);

        $query = AuditLog::query()->with('user');

        if (trim($this->q) !== '') {
            $term = '%'.trim($this->q).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('event', 'like', $term)
                    ->orWhere('auditable_type', 'like', $term)
                    ->orWhere('ip_address', 'like', $term)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        if ($this->kategori !== '') {
            $query->where('event', 'like', $this->kategori.'.%');
        }
        if ($this->userId) {
            $query->where('user_id', $this->userId);
        }
        if ($this->dari !== '') {
            $query->whereDate('created_at', '>=', $this->dari);
        }
        if ($this->sampai !== '') {
            $query->whereDate('created_at', '<=', $this->sampai);
        }

        $logs = (clone $query)->latest('id')->paginate(20);

        $prefixes = AuditLog::query()
            ->select('event')
            ->distinct()
            ->pluck('event')
            ->map(fn (string $event) => explode('.', $event)[0])
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $selected = null;
        if ($this->selectedId) {
            $selected = AuditLog::query()->with('user')->find($this->selectedId);
        }

        return view('livewire.settings.audit-log-index', [
            'logs' => $logs,
            'prefixes' => $prefixes,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'selected' => $selected,
            'selectedLama' => $selected ? self::redact($selected->old_values ?? []) : [],
            'selectedBaru' => $selected ? self::redact($selected->new_values ?? []) : [],
            'totalLogs' => AuditLog::query()->count(),
        ])->layout('layouts.app');
    }

    /**
     * Samarkan nilai sensitif sebelum ditampilkan di UI.
     */
    public static function redact(array $data): array
    {
        $sensitive = ['password', 'secret', 'token', 'nik', 'no_kk', 'no_rekening', 'two_factor', 'recovery', 'kata_sandi'];

        $walk = function (array $items) use (&$walk, $sensitive): array {
            $out = [];
            foreach ($items as $key => $value) {
                $lowerKey = strtolower((string) $key);
                $isSensitive = false;
                foreach ($sensitive as $needle) {
                    if (str_contains($lowerKey, $needle)) {
                        $isSensitive = true;
                        break;
                    }
                }
                if ($isSensitive && $value !== null && $value !== '') {
                    $out[$key] = '•••• (disamarkan)';
                    continue;
                }
                $out[$key] = is_array($value) ? $walk($value) : $value;
            }
            return $out;
        };

        return $walk($data);
    }

    public static function eventLabel(string $event): string
    {
        $labels = [
            'siswa.create' => 'Tambah data siswa',
            'siswa.update' => 'Ubah data siswa',
            'siswa.delete' => 'Hapus data siswa',
            'siswa.export' => 'Ekspor data siswa',
            'siswa.prestasi.create' => 'Tambah prestasi siswa',
            'siswa.prestasi.update' => 'Ubah prestasi siswa',
            'siswa.prestasi.delete' => 'Hapus prestasi siswa',
            'siswa.beasiswa.create' => 'Tambah beasiswa siswa',
            'siswa.beasiswa.update' => 'Ubah beasiswa siswa',
            'siswa.beasiswa.delete' => 'Hapus beasiswa siswa',
            'siswa.kesejahteraan.create' => 'Tambah data kesejahteraan',
            'siswa.kesejahteraan.update' => 'Ubah data kesejahteraan',
            'siswa.kesejahteraan.delete' => 'Hapus data kesejahteraan',
            'siswa.rekening.create' => 'Tambah rekening bank',
            'siswa.rekening.update' => 'Ubah rekening bank',
            'siswa.rekening.delete' => 'Hapus rekening bank',
            'riwayat_kesehatan.tambah' => 'Tambah riwayat kesehatan',
            'riwayat_kesehatan.update' => 'Ubah riwayat kesehatan',
            'riwayat_kesehatan.hapus' => 'Hapus riwayat kesehatan',
            'user.create' => 'Tambah pengguna',
            'user.update' => 'Ubah pengguna',
            'user.delete' => 'Hapus pengguna',
            'user.toggle_active' => 'Ubah status aktif pengguna',
            'user.reset_password' => 'Reset kata sandi pengguna',
            'role.create' => 'Tambah peran',
            'role.update' => 'Ubah peran',
            'role.delete' => 'Hapus peran',
            'role.sync_super_admin' => 'Sinkronkan izin Super Admin',
            'referensi.create' => 'Tambah referensi',
            'referensi.update' => 'Ubah referensi',
            'backup.completed' => 'Backup selesai',
            'backup.failed' => 'Backup gagal',
            'account.profile_updated' => 'Perbarui profil akun',
            'account.password_changed' => 'Ubah kata sandi akun',
        ];

        return $labels[$event] ?? ucfirst(str_replace(['.', '_'], [' · ', ' '], $event));
    }

    public static function subjectLabel(?string $type): string
    {
        if (! $type) {
            return '-';
        }

        return class_basename($type);
    }

    public static function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return (string) $value;
    }
}
