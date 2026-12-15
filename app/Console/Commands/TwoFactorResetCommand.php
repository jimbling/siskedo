<?php

namespace App\Console\Commands;

use App\Models\Settings;
use App\Models\User;
use Illuminate\Console\Command;

class TwoFactorResetCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'siskedo:2fa-reset
                            {email? : Email user yang ingin direset 2FA-nya}
                            {--all : Reset 2FA untuk semua user}
                            {--disable-global : Nonaktifkan fitur 2FA secara global}';

    /**
     * The console command description.
     */
    protected $description = 'Reset 2FA user atau matikan 2FA secara global untuk pemulihan darurat ketika admin kehilangan akses.';

    public function handle(): int
    {
        if ($this->option('disable-global')) {
            Settings::put('security.two_factor_enabled', '0');
            $this->info('Fitur 2FA dinonaktifkan secara global (security.two_factor_enabled = 0).');

            if (! $this->argument('email') && ! $this->option('all')) {
                return self::SUCCESS;
            }
        }

        if ($this->option('all')) {
            $count = User::query()
                ->where('two_factor_enabled', true)
                ->update([
                    'two_factor_secret' => null,
                    'two_factor_enabled' => false,
                    'two_factor_confirmed_at' => null,
                    'two_factor_recovery_codes' => null,
                ]);

            $this->info("2FA berhasil direset untuk {$count} akun.");

            return self::SUCCESS;
        }

        $email = $this->argument('email');
        if (! $email) {
            $email = $this->ask('Masukkan email akun yang ingin direset 2FA-nya');
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("Akun dengan email '{$email}' tidak ditemukan.");

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $this->info("2FA untuk {$user->email} ({$user->name}) berhasil direset.");

        return self::SUCCESS;
    }
}
