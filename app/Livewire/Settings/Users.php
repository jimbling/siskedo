<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Access\PermissionCatalog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Title('Pengguna & Peran')]
class Users extends Component
{
    use WithPagination;

    public string $tab = 'users';

    public string $q = '';

    // Form pengguna
    public bool $showUserForm = false;
    public ?int $editingUserId = null;

    public array $userForm = [
        'name' => '',
        'email' => '',
        'nomor_telepon' => '',
        'jabatan' => '',
        'alamat' => '',
        'password' => '',
        'password_confirmation' => '',
        'roles' => [],
        'is_active' => true,
    ];

    // Reset kata sandi
    public ?int $resetUserId = null;
    public string $resetPassword = '';
    public string $resetPasswordConfirmation = '';

    // Hapus pengguna
    public ?int $hapusUserId = null;

    // Form peran
    public bool $showRoleForm = false;
    public ?int $editingRoleId = null;
    public string $roleName = '';
    /** @var list<string> */
    public array $rolePermissions = [];

    // Hapus peran
    public ?int $hapusRoleId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['users', 'roles'], true) ? $tab : 'users';
        $this->resetValidation();
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        $usersQuery = User::query()->with('roles')->orderBy('name');

        if (trim($this->q) !== '') {
            $term = '%'.trim($this->q).'%';
            $usersQuery->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('jabatan', 'like', $term);
            });
        }

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->orderByRaw("CASE WHEN name = 'Super Admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return view('livewire.settings.users', [
            'users' => $usersQuery->paginate(10),
            'roles' => $roles,
            'allRoles' => $roles,
            'permissionGroups' => PermissionCatalog::grouped($permissions),
            'stats' => [
                'total' => User::count(),
                'aktif' => User::where('is_active', true)->count(),
                'nonaktif' => User::where('is_active', false)->count(),
                'peran' => Role::where('guard_name', 'web')->count(),
            ],
        ])->layout('layouts.app');
    }

    // ------------------------------------------------------------------
    // Pengguna
    // ------------------------------------------------------------------

    public function bukaFormUser(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $this->resetValidation();
        $this->editingUserId = null;
        $this->userForm = [
            'name' => '',
            'email' => '',
            'nomor_telepon' => '',
            'jabatan' => '',
            'alamat' => '',
            'password' => '',
            'password_confirmation' => '',
            'roles' => [],
            'is_active' => true,
        ];
        $this->showUserForm = true;
    }

    public function editUser(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $user = User::query()->with('roles')->findOrFail($id);
        $this->resetValidation();
        $this->editingUserId = $user->id;
        $this->userForm = [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'nomor_telepon' => (string) ($user->nomor_telepon ?? ''),
            'jabatan' => (string) ($user->jabatan ?? ''),
            'alamat' => (string) ($user->alamat ?? ''),
            'password' => '',
            'password_confirmation' => '',
            'roles' => $user->roles->pluck('name')->all(),
            'is_active' => (bool) $user->is_active,
        ];
        $this->showUserForm = true;
    }

    public function tutupFormUser(): void
    {
        $this->showUserForm = false;
        $this->resetValidation();
        $this->editingUserId = null;
    }

    public function simpanUser(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        $userId = $this->editingUserId;
        $isSelf = $userId && auth()->id() === $userId;

        $rules = [
            'userForm.name' => ['required', 'string', 'max:100'],
            'userForm.email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'userForm.nomor_telepon' => ['nullable', 'string', 'max:20'],
            'userForm.jabatan' => ['nullable', 'string', 'max:100'],
            'userForm.alamat' => ['nullable', 'string', 'max:500'],
            'userForm.is_active' => ['boolean'],
            'userForm.roles' => ['array'],
            'userForm.roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];

        if ($userId) {
            $rules['userForm.password'] = ['nullable', 'string', 'min:8', 'confirmed'];
        } else {
            $rules['userForm.password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $this->validate($rules, [
            'userForm.name.required' => 'Nama wajib diisi.',
            'userForm.email.required' => 'Email wajib diisi.',
            'userForm.email.email' => 'Format email tidak valid.',
            'userForm.email.unique' => 'Email sudah digunakan pengguna lain.',
            'userForm.password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'userForm.password.min' => 'Kata sandi minimal 8 karakter.',
            'userForm.password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'userForm.roles.*.exists' => 'Peran yang dipilih tidak dikenal.',
        ]);

        $data = [
            'name' => trim($this->userForm['name']),
            'email' => strtolower(trim($this->userForm['email'])),
            'nomor_telepon' => $this->userForm['nomor_telepon'] ?: null,
            'jabatan' => $this->userForm['jabatan'] ?: null,
            'alamat' => $this->userForm['alamat'] ?: null,
        ];

        if (! $isSelf) {
            $data['is_active'] = (bool) $this->userForm['is_active'];
        }

        if (filled($this->userForm['password'])) {
            $data['password'] = Hash::make($this->userForm['password']);
        }

        if ($userId) {
            $user = User::query()->findOrFail($userId);
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'roles' => $user->getRoleNames()->all(),
            ];
            $user->update($data);

            if (! $isSelf) {
                $roles = array_values(array_unique($this->userForm['roles'] ?? []));
                if ($this->wouldRemoveLastSuperAdmin($user, $roles)) {
                    $this->addError('userForm.roles', 'Harus ada minimal satu pengguna aktif dengan peran Super Admin.');
                    return;
                }
                $user->syncRoles($roles);
            }

            AuditLogger::record('user.update', $user, $old, [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'roles' => $user->fresh()->getRoleNames()->all(),
                'password_changed' => filled($this->userForm['password']),
            ]);
            Flux::toast(text: 'Pengguna berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $user = User::create($data);
            $roles = array_values(array_unique($this->userForm['roles'] ?? []));
            if ($roles !== []) {
                $user->syncRoles($roles);
            }
            AuditLogger::record('user.create', $user, [], [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'roles' => $roles,
            ]);
            Flux::toast(text: 'Pengguna berhasil ditambahkan.', variant: 'success', position: 'bottom-end');
        }

        $this->tutupFormUser();
    }

    public function toggleActiveUser(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $user = User::query()->with('roles')->findOrFail($id);

        if ($user->id === auth()->id()) {
            Flux::toast(text: 'Anda tidak dapat menonaktifkan akun sendiri.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $newState = ! $user->is_active;
        if (! $newState && $user->hasRole('Super Admin') && $this->isLastSuperAdmin($user)) {
            Flux::toast(text: 'Tidak dapat menonaktifkan Super Admin terakhir.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $user->update(['is_active' => $newState]);
        AuditLogger::record('user.toggle_active', $user, ['is_active' => ! $newState], ['is_active' => $newState]);
        Flux::toast(
            text: $newState ? 'Pengguna diaktifkan.' : 'Pengguna dinonaktifkan dan tidak dapat login.',
            variant: 'success',
            position: 'bottom-end'
        );
    }

    public function bukaResetPassword(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        User::query()->findOrFail($id);
        $this->resetValidation();
        $this->resetUserId = $id;
        $this->resetPassword = '';
        $this->resetPasswordConfirmation = '';
        $this->modal('reset-password')->show();
    }

    public function tutupResetPassword(): void
    {
        $this->modal('reset-password')->close();
        $this->resetUserId = null;
        $this->resetPassword = '';
        $this->resetPasswordConfirmation = '';
        $this->resetValidation();
    }

    public function simpanResetPassword(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        $this->validate([
            'resetPassword' => ['required', 'string', 'min:8', 'same:resetPasswordConfirmation'],
        ], [
            'resetPassword.required' => 'Kata sandi baru wajib diisi.',
            'resetPassword.min' => 'Kata sandi minimal 8 karakter.',
            'resetPassword.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::query()->findOrFail($this->resetUserId);
        $user->update(['password' => Hash::make($this->resetPassword)]);
        AuditLogger::record('user.reset_password', $user, [], ['email' => $user->email]);

        $this->tutupResetPassword();
        Flux::toast(text: 'Kata sandi pengguna berhasil direset.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusUser(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        User::query()->findOrFail($id);
        $this->hapusUserId = $id;
        $this->modal('hapus-pengguna')->show();
    }

    public function tutupHapusUser(): void
    {
        $this->modal('hapus-pengguna')->close();
        $this->hapusUserId = null;
    }

    public function hapusUser(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $user = User::query()->with('roles')->find($this->hapusUserId);

        if (! $user) {
            $this->tutupHapusUser();
            return;
        }

        if ($user->id === auth()->id()) {
            $this->tutupHapusUser();
            Flux::toast(text: 'Anda tidak dapat menghapus akun sendiri.', variant: 'danger', position: 'bottom-end');
            return;
        }

        if ($user->hasRole('Super Admin') && $this->isLastSuperAdmin($user)) {
            $this->tutupHapusUser();
            Flux::toast(text: 'Tidak dapat menghapus Super Admin terakhir.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->all(),
        ];

        $user->delete();
        AuditLogger::record('user.delete', null, $old, []);

        $this->tutupHapusUser();
        Flux::toast(text: 'Pengguna dihapus.', variant: 'success', position: 'bottom-end');
    }

    // ------------------------------------------------------------------
    // Peran & izin
    // ------------------------------------------------------------------

    public function bukaFormRole(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $this->resetValidation();
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->rolePermissions = [];
        $this->showRoleForm = true;
    }

    public function editRole(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $role = Role::query()->with('permissions')->findOrFail($id);
        $this->resetValidation();
        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->rolePermissions = $role->permissions->pluck('name')->all();
        $this->showRoleForm = true;
    }

    public function tutupFormRole(): void
    {
        $this->showRoleForm = false;
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->rolePermissions = [];
        $this->resetValidation();
    }

    public function simpanRole(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        $role = $this->editingRoleId ? Role::query()->findOrFail($this->editingRoleId) : null;
        $isSuperAdmin = $role && $role->name === 'Super Admin';

        if ($isSuperAdmin) {
            $role->syncPermissions(Permission::query()->where('guard_name', 'web')->pluck('name')->all());
            AuditLogger::record('role.sync_super_admin', $role, [], ['permissions' => 'semua izin']);
            $this->tutupFormRole();
            Flux::toast(text: 'Peran Super Admin selalu memiliki semua izin.', variant: 'success', position: 'bottom-end');
            return;
        }

        $this->validate([
            'roleName' => [
                'required', 'string', 'max:80',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->editingRoleId),
            ],
            'rolePermissions' => ['array'],
            'rolePermissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ], [
            'roleName.required' => 'Nama peran wajib diisi.',
            'roleName.unique' => 'Nama peran sudah digunakan.',
            'rolePermissions.*.exists' => 'Izin yang dipilih tidak dikenal.',
        ]);

        $permissions = array_values(array_unique($this->rolePermissions ?? []));

        if ($role) {
            $old = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
            $role->update(['name' => trim($this->roleName)]);
            $role->syncPermissions($permissions);
            AuditLogger::record('role.update', $role, $old, ['name' => $role->name, 'permissions' => $permissions]);
            Flux::toast(text: 'Peran berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $role = Role::create(['name' => trim($this->roleName), 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
            AuditLogger::record('role.create', $role, [], ['name' => $role->name, 'permissions' => $permissions]);
            Flux::toast(text: 'Peran berhasil dibuat.', variant: 'success', position: 'bottom-end');
        }

        $this->tutupFormRole();
    }

    public function konfirmasiHapusRole(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        Role::query()->findOrFail($id);
        $this->hapusRoleId = $id;
        $this->modal('hapus-peran')->show();
    }

    public function tutupHapusRole(): void
    {
        $this->modal('hapus-peran')->close();
        $this->hapusRoleId = null;
    }

    public function hapusRole(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
        $role = Role::query()->withCount('users')->find($this->hapusRoleId);

        if (! $role) {
            $this->tutupHapusRole();
            return;
        }

        if ($role->name === 'Super Admin') {
            $this->tutupHapusRole();
            Flux::toast(text: 'Peran Super Admin tidak dapat dihapus.', variant: 'danger', position: 'bottom-end');
            return;
        }

        if ($role->users_count > 0) {
            $this->tutupHapusRole();
            Flux::toast(
                text: "Peran masih dipakai oleh {$role->users_count} pengguna. Pindahkan pengguna terlebih dahulu.",
                variant: 'danger',
                position: 'bottom-end'
            );
            return;
        }

        $old = ['name' => $role->name];
        $role->delete();
        AuditLogger::record('role.delete', null, $old, []);

        $this->tutupHapusRole();
        Flux::toast(text: 'Peran dihapus.', variant: 'success', position: 'bottom-end');
    }

    private function isLastSuperAdmin(User $user): bool
    {
        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->count() === 0;
    }

    /**
     * @param  list<string>  $newRoles
     */
    private function wouldRemoveLastSuperAdmin(User $user, array $newRoles): bool
    {
        if (! $user->hasRole('Super Admin') || in_array('Super Admin', $newRoles, true)) {
            return false;
        }

        return $this->isLastSuperAdmin($user);
    }
}
