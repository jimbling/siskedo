<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Pelengkap tampilan audit log untuk mutasi masuk.
 *
 * Dipakai oleh model AuditLog agar halaman detail dapat menampilkan
 * jejak audit dalam bahasa Indonesia yang mudah dipahami.
 */
trait AuditLogMutasiMasuk
{
    /** Label Indonesia untuk field mutasi masuk. */
    private const LABEL_FIELD = [
        'nisn' => 'NISN',
        'nama_lengkap' => 'Nama lengkap',
        'jenis_kelamin' => 'Jenis kelamin',
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'nama_ayah' => 'Nama ayah',
        'nama_ibu' => 'Nama ibu',
        'sekolah_asal' => 'Sekolah asal',
        'npsn_sekolah_asal' => 'NPSN sekolah asal',
        'alamat_sekolah_asal' => 'Alamat sekolah asal',
        'nomor_surat' => 'Nomor surat',
        'tanggal_surat' => 'Tanggal surat',
        'tahun_ajaran_id' => 'Tahun ajaran',
        'keterangan' => 'Keterangan',
        'status' => 'Status',
        'surat_pindah_path' => 'Berkas surat pindah',
        'alasan_pembatalan' => 'Alasan pembatalan',
    ];

    /** Judul ramah untuk setiap event audit. */
    public function judulAudit(): string
    {
        return match ($this->event) {
            'mutasi_masuk.dicatat' => 'Data mutasi masuk dicatat',
            'mutasi_masuk.diubah' => 'Data mutasi masuk diperbarui',
            'mutasi_masuk.dicocokkan' => 'Data dicocokkan dengan siswa',
            'mutasi_masuk.dibatalkan' => 'Mutasi masuk dibatalkan',
            'mutasi_masuk.surat_pindah.diunggah' => 'Surat pindah diunggah',
            'mutasi_masuk.surat_pindah.dihapus' => 'Surat pindah dihapus',
            'mutasi_masuk.surat_dicetak' => 'Surat rekomendasi dicetak',
            default => 'Aktivitas mutasi masuk',
        };
    }

    /** Warna badge (mengikuti komponen x-ui.badge). */
    public function warnaAudit(): string
    {
        return match (true) {
            str_contains((string) $this->event, 'dibatalkan') => 'red',
            str_contains((string) $this->event, 'dicocokkan') => 'green',
            $this->event === 'mutasi_masuk.diubah' => 'blue',
            in_array($this->event, ['mutasi_masuk.surat_dicetak', 'mutasi_masuk.surat_pindah.diunggah'], true) => 'blue',
            default => 'amber',
        };
    }

    /** Ringkasan perubahan dalam bahasa Indonesia. */
    public function ringkasanAudit(): string
    {
        $baru = is_array($this->new_values) ? $this->new_values : [];
        $lama = is_array($this->old_values) ? $this->old_values : [];

        return match ($this->event) {
            'mutasi_masuk.dicatat' => sprintf(
                'Data mutasi masuk dicatat untuk %s (NISN %s)%s.',
                $baru['nama_lengkap'] ?? '-',
                $baru['nisn'] ?? '-',
                ! empty($baru['sekolah_asal']) ? ' dari '.$baru['sekolah_asal'] : '',
            ),
            'mutasi_masuk.diubah' => $this->ringkasanPerubahan($lama, $baru),
            'mutasi_masuk.dicocokkan' => sprintf(
                'Status berubah dari %s menjadi %s dan dicocokkan dengan siswa (NISN %s).',
                $this->labelStatus($lama['status'] ?? null),
                $this->labelStatus($baru['status'] ?? null),
                $baru['nisn'] ?? '-',
            ),
            'mutasi_masuk.dibatalkan' => sprintf(
                'Status berubah dari %s menjadi %s.%s',
                $this->labelStatus($lama['status'] ?? null),
                $this->labelStatus($baru['status'] ?? null),
                ! empty($baru['alasan_pembatalan']) ? ' Alasan: '.$baru['alasan_pembatalan'].'.' : '',
            ),
            'mutasi_masuk.surat_pindah.diunggah' => sprintf(
                'Berkas surat pindah diunggah ke arsip privat%s.',
                isset($baru['ukuran']) ? ' ('.$this->formatUkuran((int) $baru['ukuran']).')' : '',
            ),
            'mutasi_masuk.surat_pindah.dihapus' => 'Berkas surat pindah dihapus dari arsip privat.',
            'mutasi_masuk.surat_dicetak' => sprintf(
                'Surat rekomendasi dicetak (Nomor: %s, Tanggal: %s).',
                $baru['nomor_surat'] ?? '-',
                $this->formatNilai('tanggal_surat', $baru['tanggal_surat'] ?? null),
            ),
            default => 'Aktivitas tercatat pada sistem.',
        };
    }

    /** Nomor rujukan singkat untuk ditampilkan pada kartu audit. */
    public function nomorAudit(): string
    {
        $baru = is_array($this->new_values) ? $this->new_values : [];

        if (! empty($baru['nomor_surat'])) {
            return (string) $baru['nomor_surat'];
        }

        return '#'.$this->getKey();
    }

    /** @param array<string, mixed> $lama @param array<string, mixed> $baru */
    private function ringkasanPerubahan(array $lama, array $baru): string
    {
        $bagian = [];

        foreach ($baru as $field => $nilai) {
            $sebelum = $lama[$field] ?? null;

            if ($this->nilaiSama($sebelum, $nilai)) {
                continue;
            }

            $bagian[] = sprintf(
                '%s: %s → %s',
                self::LABEL_FIELD[$field] ?? ucfirst(str_replace('_', ' ', (string) $field)),
                $this->formatNilai($field, $sebelum),
                $this->formatNilai($field, $nilai),
            );
        }

        if ($bagian === []) {
            return 'Data diperbarui tanpa perubahan nilai.';
        }

        return 'Mengubah '.implode('; ', $bagian).'.';
    }

    private function nilaiSama(mixed $a, mixed $b): bool
    {
        return (string) ($a ?? '') === (string) ($b ?? '');
    }

    private function formatNilai(string $field, mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return 'kosong';
        }

        if ($field === 'status') {
            return $this->labelStatus($nilai);
        }

        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }

        if (in_array($field, ['tanggal_lahir', 'tanggal_surat'], true) && is_string($nilai)) {
            try {
                return \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('d F Y');
            } catch (\Throwable) {
                return $nilai;
            }
        }

        return (string) $nilai;
    }

    private function labelStatus(mixed $status): string
    {
        return match ($status) {
            'menunggu' => 'Menunggu',
            'cocok' => 'Cocok',
            'dibatalkan' => 'Dibatalkan',
            default => is_string($status) && $status !== '' ? ucfirst($status) : '-',
        };
    }

    private function formatUkuran(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' byte';
    }
}
