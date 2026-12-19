<?php

namespace App\Livewire\Auth;

use App\Models\Settings;
use App\Models\User;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use PragmaRX\Google2FAQRCode\Google2FAQRCode;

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

    // Two-Factor Authentication (2FA)
    public bool $twoFactorEnabled = false;

    public bool $showTwoFactorSetup = false;

    public string $twoFactorQrCodeSvg = '';

    public string $twoFactorSecret = '';

    public string $twoFactorConfirmCode = '';

    public string $passwordForDisable2fa = '';

    /** @var list<string> */
    public array $twoFactorRecoveryCodesPlain = [];

    public bool $showRecoveryCodes = false;

    // Pengaturan global (admin)
    public bool $globalTwoFactorEnabled = true;

    public function mount(): void
    {
        $this->user = Auth::user()->load('roles', 'permissions');
        $this->fillProfile();
        $this->syncTwoFactorState();
        $this->globalTwoFactorEnabled = $this->isTwoFactorFeatureAvailable();
    }

    public function saveGlobalTwoFactorSetting(): void
    {
        abort_unless(Auth::user()?->can('settings.manage'), 403);

        Settings::put('security.two_factor_enabled', $this->globalTwoFactorEnabled ? '1' : '0');

        AuditLogger::record('settings.two_factor_toggled', $this->user, [], [
            'enabled' => $this->globalTwoFactorEnabled,
        ]);

        Flux::toast(
            text: $this->globalTwoFactorEnabled
                ? 'Fitur 2FA tersedia (opsional) bagi pengguna.'
                : 'Fitur 2FA dinonaktifkan secara global.',
            variant: 'success',
        );
    }

    protected function syncTwoFactorState(): void
    {
        $this->user->refresh();
        $this->twoFactorEnabled = (bool) $this->user->two_factor_enabled && ! empty($this->user->two_factor_secret);
    }

    public function isTwoFactorFeatureAvailable(): bool
    {
        return (bool) Settings::get('security.two_factor_enabled', '1');
    }

    protected function fillProfile(): void
    {
        $this->name = (string) $this->user->name;
        $this->email = (string) $this->user->email;
        $this->nomor_telepon = (string) ($this->user->nomor_telepon ?? '');
        $this->jabatan = (string) ($this->user->jabatan ?? '');
        $this->alamat = (string) ($this->user->alamat ?? '');
    }

    protected function rules(): array
    {
        $userId = $this->user->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function saveProfile(): void
    {
        try {
            $validated = $this->validate();
        } catch (ValidationException $e) {
            $this->toastGalatValidasi($e, 'Profil gagal disimpan');

            return;
        }

        $this->user->update($validated);

        AuditLogger::record('account.profile_updated', $this->user, [], $validated);

        Flux::toast(
            heading: 'Profil tersimpan',
            text: 'Profil berhasil diperbarui.',
            variant: 'success',
        );
    }

    public function updateAvatar(): void
    {
        try {
            $this->validate([
                'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ], [
                'avatar.required' => 'Pilih berkas foto terlebih dahulu.',
                'avatar.image' => 'Berkas harus berupa gambar.',
                'avatar.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
                'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            ]);
        } catch (ValidationException $e) {
            $this->toastGalatValidasi($e, 'Foto profil gagal diunggah');

            return;
        }

        try {
            $oldPath = $this->user->avatar_path;
            $path = $this->avatar->store('avatars', 'local');

            $this->user->update(['avatar_path' => $path]);

            // Hapus file lama setelah update sukses
            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            $this->avatar = null;
            $this->user->refresh();

            AuditLogger::record('account.avatar_updated', $this->user, ['old_path' => $oldPath], ['new_path' => $path]);
        } catch (\Throwable $e) {
            report($e);

            Flux::toast(
                heading: 'Foto profil gagal diunggah',
                text: 'Terjadi kesalahan saat menyimpan foto. Silakan coba lagi.',
                variant: 'danger',
            );

            return;
        }

        Flux::toast(
            heading: 'Foto profil diperbarui',
            text: 'Foto profil berhasil diperbarui.',
            variant: 'success',
        );
    }

    public function removeAvatar(): void
    {
        $oldPath = $this->user->avatar_path;
        if (! $oldPath) {
            return;
        }

        $this->user->update(['avatar_path' => null]);

        if (Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->user->refresh();

        AuditLogger::record('account.avatar_removed', $this->user, ['old_path' => $oldPath], []);

        Flux::toast(
            text: 'Foto profil dihapus.',
            variant: 'success',
        );
    }

    public function updatePassword(): void
    {
        try {
            $this->validate([
                'currentPassword' => ['required', 'current_password'],
                'newPassword' => ['required', 'string', 'min:8', 'different:currentPassword'],
                'confirmPassword' => ['required', 'same:newPassword'],
            ], [
                'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
                'currentPassword.current_password' => 'Kata sandi saat ini salah.',
                'newPassword.required' => 'Kata sandi baru wajib diisi.',
                'newPassword.min' => 'Kata sandi baru minimal 8 karakter.',
                'newPassword.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
                'confirmPassword.required' => 'Konfirmasi kata sandi wajib diisi.',
                'confirmPassword.same' => 'Konfirmasi kata sandi tidak cocok.',
            ]);
        } catch (ValidationException $e) {
            $this->toastGalatValidasi($e, 'Kata sandi tidak diubah', 'Periksa kembali isian kata sandi Anda.');

            return;
        }

        try {
            $this->user->update([
                'password' => Hash::make($this->newPassword),
            ]);

            AuditLogger::record('account.password_changed', $this->user);
        } catch (\Throwable $e) {
            report($e);

            Flux::toast(
                heading: 'Kata sandi tidak diubah',
                text: 'Terjadi kesalahan saat menyimpan kata sandi. Silakan coba lagi beberapa saat.',
                variant: 'danger',
            );

            return;
        }

        $this->reset('currentPassword', 'newPassword', 'confirmPassword');

        Flux::toast(
            heading: 'Kata sandi diperbarui',
            text: 'Kata sandi berhasil diubah. Gunakan kata sandi baru pada login berikutnya.',
            variant: 'success',
        );
    }

    /**
     * Tampilkan galat validasi pertama sebagai toast Flux agar langsung terlihat pengguna.
     */
    private function toastGalatValidasi(ValidationException $e, string $judul, string $fallback = 'Periksa kembali isian formulir Anda.'): void
    {
        // Karena exception ditangkap sendiri, error bag harus diisi manual agar galat inline tetap tampil.
        $this->setErrorBag($e->validator->errors());

        $pesan = collect($e->errors())->flatten()->first();

        Flux::toast(
            heading: $judul,
            text: is_string($pesan) && $pesan !== '' ? $pesan : $fallback,
            variant: 'danger',
            position: 'top-end',
        );
    }

    // -----------------------------------------------------------------
    // Two-Factor Authentication (2FA) - Google Authenticator (TOTP)
    // -----------------------------------------------------------------

    public function beginTwoFactorSetup(): void
    {
        if (! $this->isTwoFactorFeatureAvailable()) {
            Flux::toast(text: 'Fitur 2FA sedang dinonaktifkan oleh administrator.', variant: 'danger');

            return;
        }

        $google2fa = new \PragmaRX\Google2FAQRCode\Google2FAQRCode;
        $secret = $google2fa->generateSecretKey(32);

        $this->twoFactorSecret = $secret;

        $appName = (string) config('app.name', 'SISKEDO');
        $email = (string) $this->user->email;

        $this->twoFactorQrCodeSvg = $google2fa->getQRCodeInline($appName, $email, $secret, 200);
        $this->twoFactorConfirmCode = '';
        $this->showTwoFactorSetup = true;
        $this->resetErrorBag('twoFactorConfirmCode');
    }

    public function confirmTwoFactor(): void
    {
        try {
            $this->validate([
                'twoFactorConfirmCode' => ['required', 'digits:6'],
            ], [
                'twoFactorConfirmCode.required' => 'Kode autentikasi wajib diisi.',
                'twoFactorConfirmCode.digits' => 'Kode autentikasi harus 6 digit angka.',
            ]);
        } catch (ValidationException $e) {
            $this->toastGalatValidasi($e, 'Aktivasi 2FA gagal');

            return;
        }

        if (! $this->twoFactorSecret) {
            $this->addError('twoFactorConfirmCode', 'Sesi pengaturan 2FA tidak valid. Silakan mulai ulang.');
            Flux::toast(heading: 'Aktivasi 2FA gagal', text: 'Sesi pengaturan 2FA tidak valid. Silakan mulai ulang.', variant: 'danger', position: 'top-end');

            return;
        }

        $google2fa = new \PragmaRX\Google2FAQRCode\Google2FAQRCode;
        $valid = $google2fa->verifyKey($this->twoFactorSecret, $this->twoFactorConfirmCode, 1);

        if (! $valid) {
            $this->addError('twoFactorConfirmCode', 'Kode tidak valid. Pastikan waktu di HP Anda sudah sesuai, lalu coba lagi.');
            Flux::toast(heading: 'Kode autentikasi salah', text: 'Kode tidak valid. Pastikan waktu di HP Anda sudah sesuai, lalu coba lagi.', variant: 'danger', position: 'top-end');

            return;
        }

        $recovery = User::generateTwoFactorRecoveryCodes();

        $this->user->forceFill([
            'two_factor_secret' => $this->twoFactorSecret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recovery['hashed'],
        ])->save();

        AuditLogger::record('account.two_factor_enabled', $this->user);

        $this->showTwoFactorSetup = false;
        $this->twoFactorQrCodeSvg = '';
        $this->twoFactorSecret = '';
        $this->twoFactorConfirmCode = '';
        $this->twoFactorRecoveryCodesPlain = $recovery['plain'];
        $this->showRecoveryCodes = true;
        $this->syncTwoFactorState();

        Flux::toast(text: 'Autentikasi dua faktor (2FA) berhasil diaktifkan. Simpan recovery code Anda.', variant: 'success');
    }

    public function cancelTwoFactorSetup(): void
    {
        $this->showTwoFactorSetup = false;
        $this->twoFactorQrCodeSvg = '';
        $this->twoFactorSecret = '';
        $this->twoFactorConfirmCode = '';
        $this->resetErrorBag('twoFactorConfirmCode');
    }

    public function disableTwoFactor(): void
    {
        try {
            $this->validate([
                'passwordForDisable2fa' => ['required', 'current_password'],
            ], [
                'passwordForDisable2fa.required' => 'Masukkan kata sandi Anda untuk menonaktifkan 2FA.',
                'passwordForDisable2fa.current_password' => 'Kata sandi salah.',
            ]);
        } catch (ValidationException $e) {
            $this->toastGalatValidasi($e, 'Gagal menonaktifkan 2FA');

            return;
        }

        $this->user->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        AuditLogger::record('account.two_factor_disabled', $this->user);

        $this->passwordForDisable2fa = '';
        $this->showTwoFactorSetup = false;
        $this->twoFactorQrCodeSvg = '';
        $this->twoFactorSecret = '';
        $this->twoFactorRecoveryCodesPlain = [];
        $this->showRecoveryCodes = false;
        $this->syncTwoFactorState();

        Flux::modal('disable-2fa')->close();

        Flux::toast(text: 'Autentikasi dua faktor (2FA) dinonaktifkan.', variant: 'success');
    }

    public function regenerateRecoveryCodes(): void
    {
        if (! $this->twoFactorEnabled) {
            return;
        }

        $recovery = User::generateTwoFactorRecoveryCodes();

        $this->user->forceFill([
            'two_factor_recovery_codes' => $recovery['hashed'],
        ])->save();

        AuditLogger::record('account.two_factor_recovery_regenerated', $this->user);

        $this->twoFactorRecoveryCodesPlain = $recovery['plain'];
        $this->showRecoveryCodes = true;
        $this->syncTwoFactorState();

        Flux::toast(text: 'Recovery code baru dibuat. Kode lama tidak berlaku lagi.', variant: 'success');
    }

    public function dismissRecoveryCodes(): void
    {
        $this->showRecoveryCodes = false;
        $this->twoFactorRecoveryCodesPlain = [];
    }

    public function downloadRecoveryCodes()
    {
        if (empty($this->twoFactorRecoveryCodesPlain)) {
            return null;
        }

        $lines = [
            'SISKEDO - RECOVERY CODES 2FA',
            'Akun: '.$this->user->email,
            'Dibuat: '.now('Asia/Jakarta')->format('d M Y H:i').' WIB',
            '----------------------------------------',
            'Simpan kode ini di tempat aman. Setiap kode hanya bisa dipakai SATU KALI.',
            '',
            ...$this->twoFactorRecoveryCodesPlain,
        ];

        $content = implode("\r\n", $lines)."\r\n";
        $filename = 'siskedo-2fa-recovery-codes.txt';

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function render()
    {
        $permissions = $this->user->getAllPermissions()->pluck('name');

        return view('livewire.auth.account-settings', [
            'twoFactorFeatureAvailable' => $this->isTwoFactorFeatureAvailable(),
            'remainingRecoveryCodes' => count($this->user->two_factor_recovery_codes),
            'roleNames' => $this->user->getRoleNames(),
            'permissions' => $permissions,
            'groupedPermissions' => $this->groupedPermissions($permissions),
        ])->layout('layouts.app', ['title' => 'Akun Saya']);
    }

    /**
     * Kelompokkan izin user beserta label & penjelasan singkat berbahasa Indonesia.
     *
     * @param  iterable<int, string>  $permissions
     * @return array<string, list<array{name: string, label: string, description: string}>>
     */
    private function groupedPermissions(iterable $permissions): array
    {
        $dimiliki = collect($permissions)->all();
        $katalog = $this->permissionCatalog();
        $grouped = [];

        foreach ($katalog as $name => [$group, $label, $description]) {
            if (in_array($name, $dimiliki, true)) {
                $grouped[$group][] = [
                    'name' => $name,
                    'label' => $label,
                    'description' => $description,
                ];
            }
        }

        foreach ($dimiliki as $name) {
            if (! isset($katalog[$name])) {
                $grouped['Lainnya'][] = [
                    'name' => $name,
                    'label' => $this->permissionLabelFallback($name),
                    'description' => 'Izin akses '.$name,
                ];
            }
        }

        return $grouped;
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    private function permissionCatalog(): array
    {
        return [
            // Siswa
            'siswa.view' => ['Siswa', 'Lihat data siswa', 'Daftar, detail & Buku Induk siswa'],
            'siswa.create' => ['Siswa', 'Tambah siswa', 'Buat data siswa baru'],
            'siswa.edit' => ['Siswa', 'Ubah data siswa', 'Koreksi dan perbarui profil siswa'],
            'siswa.delete' => ['Siswa', 'Hapus data siswa', 'Hapus / nonaktifkan data siswa'],
            'siswa.uploadFoto' => ['Siswa', 'Kelola foto siswa', 'Unggah atau ganti foto profil siswa'],
            'siswa.view.niik' => ['Siswa', 'Lihat NIK & No. KK', 'Data kependudukan sensitif siswa'],
            'siswa.view.nik' => ['Siswa', 'Lihat NIK & No. KK', 'Data kependudukan sensitif siswa'],

            // Akademik
            'mutasi_masuk.view' => ['Akademik', 'Lihat mutasi masuk', 'Daftar & detail siswa pindahan masuk'],
            'mutasi_masuk.manage' => ['Akademik', 'Kelola mutasi masuk', 'Catat, cocokkan & batalkan mutasi masuk'],
            'nonaktif.view' => ['Akademik', 'Lihat siswa non-aktif', 'Daftar lulusan & mutasi keluar'],
            'nonaktif.manage' => ['Akademik', 'Proses siswa non-aktif', 'Luluskan / mutasikan keluar siswa'],
            'nonaktif.batalkan' => ['Akademik', 'Batalkan non-aktif', 'Kembalikan status siswa non-aktif'],
            'tahun_ajaran.manage' => ['Akademik', 'Kelola tahun ajaran', 'Tahun ajaran & semester aktif'],
            'rombel.manage' => ['Akademik', 'Kelola rombel', 'Rombongan belajar per kelas/tahun'],
            'rapor.view' => ['Akademik', 'Lihat analisa hasil belajar', 'Rekap, detail & riwayat rapor siswa'],
            'rapor.import' => ['Akademik', 'Impor rapor', 'Impor leger Excel & PDF rapor dengan pratinjau'],
            'rapor.manage' => ['Akademik', 'Kelola analisa rapor', 'Edit manual, mapel & ambang perlu perhatian'],

            // Bantuan
            'bantuan.view' => ['Bantuan', 'Lihat bantuan', 'Program, rekap & surat bantuan'],
            'bantuan.verify' => ['Bantuan', 'Verifikasi bantuan', 'Setujui & kelola penerima bantuan'],
            'program_bantuan.manage' => ['Bantuan', 'Kelola program bantuan', 'Referensi jenis program bantuan'],

            // Dokumen & Kesehatan
            'dokumen.view' => ['Dokumen & Kesehatan', 'Lihat arsip dokumen', 'Daftar & pratinjau dokumen siswa'],
            'dokumen.upload' => ['Dokumen & Kesehatan', 'Unggah dokumen', 'Tambahkan dokumen siswa'],
            'dokumen.verify' => ['Dokumen & Kesehatan', 'Verifikasi dokumen', 'Periksa kelengkapan dokumen siswa'],
            'dokumen.download' => ['Dokumen & Kesehatan', 'Unduh dokumen', 'Unduh berkas arsip siswa'],
            'dokumen.delete' => ['Dokumen & Kesehatan', 'Hapus dokumen', 'Hapus berkas arsip siswa'],
            'kesehatan.manage' => ['Dokumen & Kesehatan', 'Kelola kesehatan siswa', 'Riwayat kesehatan & pengukuran siswa'],

            // Referensi
            'referensi.manage' => ['Referensi', 'Kelola referensi umum', 'Kelas, agama, pekerjaan, dan lainnya'],
            'agama.manage' => ['Referensi', 'Kelola referensi agama', 'Pilihan agama'],
            'pendidikan.manage' => ['Referensi', 'Kelola referensi pendidikan', 'Jenjang pendidikan orang tua'],
            'pekerjaan.manage' => ['Referensi', 'Kelola referensi pekerjaan', 'Pilihan pekerjaan orang tua'],
            'penghasilan.manage' => ['Referensi', 'Kelola referensi penghasilan', 'Rentang penghasilan orang tua'],
            'kebutuhan_khusus.manage' => ['Referensi', 'Kelola kebutuhan khusus', 'Pilihan kebutuhan khusus'],
            'tempat_tinggal.manage' => ['Referensi', 'Kelola tempat tinggal', 'Pilihan tempat tinggal siswa'],
            'moda_transportasi.manage' => ['Referensi', 'Kelola moda transportasi', 'Pilihan moda transportasi siswa'],
            'alasan_layak_pip.manage' => ['Referensi', 'Kelola alasan layak PIP', 'Pilihan alasan layak PIP'],
            'custom-field.manage' => ['Referensi', 'Kelola field tambahan', 'Field kustom pada form siswa'],

            // Sistem
            'importer.run' => ['Sistem', 'Impor data', 'Impor siswa dari Excel / Dapodik'],
            'exporter.run' => ['Sistem', 'Ekspor data', 'Ekspor data siswa'],
            'audit.view' => ['Sistem', 'Lihat jejak audit', 'Riwayat perubahan data'],
            'users.manage' => ['Sistem', 'Kelola pengguna', 'Akun, peran & hak akses pengguna'],
            'settings.manage' => ['Sistem', 'Kelola pengaturan', 'Identitas sekolah & pengaturan sistem'],
            'menu.manage' => ['Sistem', 'Kelola menu', 'Susunan menu navigasi'],
            'backup.manage' => ['Sistem', 'Kelola backup', 'Buat & unduh cadangan data'],
            'update.run' => ['Sistem', 'Pembaruan aplikasi', 'Jalankan updater sistem'],
        ];
    }

    private function permissionLabelFallback(string $permission): string
    {
        $parts = explode('.', $permission);
        $action = $parts[count($parts) - 1] ?? $permission;

        return ucfirst(str_replace(['_', '-'], ' ', $action));
    }
}

