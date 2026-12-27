<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'uuid',
        'avatar_path',
        'nomor_telepon',
        'jabatan',
        'alamat',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * URL avatar (disajikan lewat controller berotorisasi).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        $version = $this->updated_at?->timestamp ?? time();

        return route('user.avatar.show', $this).'?v='.$version;
    }

    /**
     * Get the encrypted two-factor secret.
     */
    public function getTwoFactorSecretAttribute($value)
    {
        return $value ? decrypt($value) : null;
    }

    /**
     * Set the encrypted two-factor secret.
     */
    public function setTwoFactorSecretAttribute($value)
    {
        $this->attributes['two_factor_secret'] = $value ? encrypt($value) : null;
    }

    /**
     * Recovery codes disimpan terenkripsi (JSON array of hashed codes).
     */
    public function getTwoFactorRecoveryCodesAttribute($value): array
    {
        if (! $value) {
            return [];
        }

        try {
            $decoded = json_decode(decrypt($value), true);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    public function setTwoFactorRecoveryCodesAttribute($value): void
    {
        if (is_array($value)) {
            $value = empty($value) ? null : encrypt(json_encode(array_values($value)));
        }

        $this->attributes['two_factor_recovery_codes'] = $value;
    }

    /**
     * Generate recovery codes (plain) and return them; caller must persist hashed form.
     *
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public static function generateTwoFactorRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        for ($i = 0; $i < $count; $i++) {
            $plain[] = strtoupper(Str::random(10));
        }

        $hashed = array_map(fn (string $code) => Hash::make($code), $plain);

        return ['plain' => $plain, 'hashed' => $hashed];
    }

    /**
     * Consume a recovery code if valid. Returns true when consumed.
     */
    public function consumeTwoFactorRecoveryCode(string $code): bool
    {
        $code = strtoupper(trim($code));
        $codes = $this->two_factor_recovery_codes;

        foreach ($codes as $index => $hashed) {
            if (Hash::check($code, $hashed)) {
                unset($codes[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                return true;
            }
        }

        return false;
    }

    /**
     * Inisialisasi UUID otomatis saat creating
     */
    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the route key name for model binding
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Kirim notifikasi reset kata sandi dengan template branded SISKEDO.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token, $this->email));
    }
}
