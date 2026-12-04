<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class AccountSettings extends Component
{
    use WithFileUploads;

    public User $user;

    // Profil
    public string $name = '';
    public string $email = '';
    public string $nomor_telepon = '';
    public string $jabatan = '';
    public string $alamat = '';

    // Avatar
    public $avatar = null;

    // Password
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $confirmPassword = '';

    public function mount(): void
    {
        $this->user = Auth::user()->load('roles', 'permissions');
        $this->fillProfile();
    }

    protected function fillProfile(): void
    {
        $this->avatar = null;
        $this->name = (string) $this->user->name;
        $this->email = (string) $this->user->email;
        $this->nomor_telepon = (string) ($this->user->nomor_telepon ?? '');
        $this->jabatan = (string) ($this->user->jabatan ?? '');
        $this->alamat = (string) ($this->user->alamat ?? '');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function updateProfile(): void
    {
        $validated = $this->validate();

        $old = $this->user->only(['name', 'email', 'nomor_telepon', 'jabatan', 'alamat']);
        $this->user->fill($validated);
        $changed = $this->user->getDirty();
        $this->user->save();

        if (! empty($changed)) {
            AuditLogger::record('profile_updated', $this->user, $old, $this->user->only(array_keys($changed)));
        }

        Flux::toast(text: 'Profil akun berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        $this->user->refresh();
        $this->fillProfile();
    }

    public function updateAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $user = Auth::user();
        $oldPath = $user->avatar_path;

        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $path = $this->avatar->store('siskedo/avatars', 'local');
        $user->forceFill(['avatar_path' => $path])->save();

        AuditLogger::record('avatar_updated', $user, ['avatar_path' => $oldPath], ['avatar_path' => $path]);

        $this->avatar = null;
        $this->user = $user->fresh(['roles', 'permissions']);

        Flux::toast(text: 'Foto profil berhasil diperbarui.', variant: 'success', position: 'bottom-end');
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        $oldPath = $user->avatar_path;

        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $user->forceFill(['avatar_path' => null])->save();
        AuditLogger::record('avatar_removed', $user, ['avatar_path' => $oldPath], ['avatar_path' => null]);

        $this->user = $user->fresh(['roles', 'permissions']);
        Flux::toast(text: 'Foto profil dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function updatePassword(): void
    {
        // Rate limiting cegah brute force kata sandi saat ini.
        $rateKey = 'account.password:'.Auth::id();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('currentPassword', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");
            return;
        }

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8'],
            'confirmPassword' => ['required', 'string'],
        ], [
            'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
            'newPassword.required' => 'Kata sandi baru wajib diisi.',
            'newPassword.min' => 'Kata sandi baru minimal 8 karakter.',
            'confirmPassword.required' => 'Konfirmasi kata sandi wajib diisi.',
        ]);

        if ($this->newPassword !== $this->confirmPassword) {
            $this->addError('confirmPassword', 'Konfirmasi kata sandi tidak cocok.');
            return;
        }

        $user = Auth::user();
        if (! Hash::check($this->currentPassword, $user->password)) {
            RateLimiter::hit($rateKey, 60);
            $this->addError('currentPassword', 'Kata sandi saat ini tidak sesuai.');
            return;
        }

        RateLimiter::clear($rateKey);

        $user->forceFill(['password' => Hash::make($this->newPassword)])->save();
        AuditLogger::record('password_updated', $user);

        $this->reset(['currentPassword', 'newPassword', 'confirmPassword']);
        Flux::toast(text: 'Kata sandi berhasil diubah.', variant: 'success', position: 'bottom-end');
    }

    public function render()
    {
        $user = $this->user->fresh(['roles', 'permissions']);
        $this->user = $user;

        $roleNames = $user->getRoleNames();
        $permissions = $user->getAllPermissions()->pluck('name')->sort()->values();

        return view('livewire.auth.account-settings', [
            'roleNames' => $roleNames,
            'permissions' => $permissions,
        ])->layout('layouts.app', ['title' => 'Akun Saya']);
    }
}