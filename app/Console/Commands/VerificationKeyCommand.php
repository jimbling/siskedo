<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DocumentVerificationService;
use Illuminate\Console\Command;

class VerificationKeyCommand extends Command
{
    protected $signature = 'siskedo:verification:key {--force : Timpa kunci yang sudah ada}';

    protected $description = 'Buat pasangan kunci RSA untuk tanda tangan digital dokumen (Buku Induk)';

    public function handle(DocumentVerificationService $service): int
    {
        $privatePath = (string) config('verification.private_key_path');
        $publicPath = (string) config('verification.public_key_path');

        if (is_file($privatePath) && ! $this->option('force')) {
            $this->info('Kunci verifikasi sudah ada:');
            $this->line('  Privat : '.$privatePath);
            $this->line('  Publik : '.$publicPath);
            $this->line('  Sidik  : '.$service->publicKeyFingerprint());
            $this->newLine();
            $this->warn('Gunakan --force untuk membuat ulang. Dokumen lama tidak akan valid dengan kunci baru.');

            return self::SUCCESS;
        }

        if ($this->option('force')) {
            $this->warn('Membuat ulang kunci akan membuat tanda tangan dokumen lama tidak dapat diverifikasi.');
        }

        $service->generateKeyPair($privatePath, $publicPath);

        $this->info('Kunci verifikasi dokumen berhasil dibuat.');
        $this->line('  Privat : '.$privatePath);
        $this->line('  Publik : '.$publicPath);
        $this->line('  Sidik  : '.$service->publicKeyFingerprint());
        $this->newLine();
        $this->warn('Simpan kunci privat di luar webroot dan cadangkan. Jangan commit ke repo.');

        return self::SUCCESS;
    }
}
