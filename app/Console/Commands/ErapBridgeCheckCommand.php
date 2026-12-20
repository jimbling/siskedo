<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Rapor\ErapBridgeClient;
use App\Services\Rapor\ErapBridgeException;
use App\Services\Rapor\ErapIntegrationSettings;
use Illuminate\Console\Command;

class ErapBridgeCheckCommand extends Command
{
    protected $signature = 'erapor:cek';

    protected $description = 'Cek koneksi ke Bridge e-Rapor lokal dan tampilkan daftar semester';

    public function handle(ErapBridgeClient $client, ErapIntegrationSettings $settings): int
    {
        $status = $settings->statusPull();
        $this->line('Bridge URL : '.(string) ($status['url'] ?? '-'));
        $this->line('Client ID  : '.(string) ($status['client_id'] ?? '-'));

        try {
            $health = $client->health();
            $meta = $client->meta();
            $semesters = $client->semesters();
        } catch (ErapBridgeException $e) {
            $this->error('GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Terhubung ke Bridge e-Rapor.');
        $this->line('Status     : '.($health['status'] ?? '-'));
        $this->line('Adapter    : '.($meta['adapter'] ?? ($health['adapter'] ?? '-')));

        if ($semesters === []) {
            $this->warn('Tidak ada semester dari Bridge.');

            return self::SUCCESS;
        }

        $this->table(
            ['Semester ID', 'Nama Semester', 'Tahun Ajaran', 'Semester', 'Aktif'],
            array_map(static fn (array $s): array => [
                $s['semester_id'] ?? '-',
                $s['nama_semester'] ?? '-',
                $s['tahun_ajaran'] ?? '-',
                $s['semester_label'] ?? '-',
                (string) (($s['periode_aktif'] ?? '') === '1' ? 'ya' : 'tidak'),
            ], $semesters)
        );

        return self::SUCCESS;
    }
}
