<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DokumenVerifikasi;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentVerificationService
{
    public const JENIS_BUKU_INDUK = 'buku_induk';

    public const ALGORITMA = 'RSA-SHA256';

    /**
     * Buat record verifikasi berstatus pending sebelum PDF dirender.
     * QR hanya memuat token acak; data pribadi tidak masuk ke QR.
     */
    public function issuePending(Siswa $siswa, ?SchoolIdentity $sekolah, ?string $tanggalDokumen, ?int $userId): DokumenVerifikasi
    {
        $sekolah ??= SchoolIdentity::query()->first();
        $tanggalDokumen ??= now()->toDateString();

        $snapshot = $this->buildSnapshot($siswa, $sekolah, $tanggalDokumen);

        $verification = DokumenVerifikasi::create([
            'token' => Str::random((int) config('verification.token_length', 22)),
            'jenis' => self::JENIS_BUKU_INDUK,
            'verifiable_type' => $siswa->getMorphClass(),
            'verifiable_id' => $siswa->getKey(),
            'status' => DokumenVerifikasi::STATUS_PENDING,
            'tanggal_dokumen' => $tanggalDokumen,
            'snapshot' => $snapshot,
            'content_sha256' => hash('sha256', $this->canonicalJson($snapshot)),
            'issued_by' => $userId,
        ]);

        $verification->serial = sprintf('BI/%s/%06d', now()->format('Y'), $verification->id);
        $verification->saveQuietly();

        return $verification->fresh();
    }

    /**
     * Finalisasi setelah PDF selesai dibuat: hitung hash berkas, tanda tangani,
     * aktifkan record, dan tandai record lama (cetak sebelumnya) sebagai digantikan.
     */
    public function finalize(DokumenVerifikasi $verification, string $pdfBytes): DokumenVerifikasi
    {
        $verification->refresh();

        if ($verification->status !== DokumenVerifikasi::STATUS_PENDING) {
            throw new \RuntimeException('Verifikasi dokumen bukan berstatus pending.');
        }

        $pdfHash = hash('sha256', $pdfBytes);
        $now = now();

        $verification->diterbitkan_pada = $now;
        $verification->pdf_sha256 = $pdfHash;

        $payload = $this->canonicalPayload($verification);
        $signature = $this->sign($this->canonicalJson($payload));

        $verification->signature = $signature;
        $verification->signature_algorithm = self::ALGORITMA;
        $verification->signature_key_id = hash('sha256', $this->publicKeyPem());

        DB::transaction(function () use ($verification, $now): void {
            $previous = DokumenVerifikasi::query()
                ->where('jenis', $verification->jenis)
                ->where('verifiable_type', $verification->verifiable_type)
                ->where('verifiable_id', $verification->verifiable_id)
                ->where('status', DokumenVerifikasi::STATUS_VALID)
                ->whereKeyNot($verification->getKey())
                ->get();

            foreach ($previous as $old) {
                $old->status = DokumenVerifikasi::STATUS_SUPERSEDED;
                $old->superseded_by_id = $verification->getKey();
                $old->save();
            }

            $verification->status = DokumenVerifikasi::STATUS_VALID;
            $verification->save();
        });

        AuditLogger::record('dokumen_verifikasi.terbit', $verification, [], [
            'jenis' => $verification->jenis,
            'serial' => $verification->serial,
            'token' => $verification->token,
            'digantikan_sebelumnya' => true,
        ]);

        return $verification->fresh();
    }

    public function revoke(DokumenVerifikasi $verification, string $reason, ?int $userId = null): DokumenVerifikasi
    {
        $verification->status = DokumenVerifikasi::STATUS_REVOKED;
        $verification->revoked_at = now();
        $verification->revoked_by = $userId;
        $verification->revocation_reason = $reason;
        $verification->save();

        AuditLogger::record('dokumen_verifikasi.dicabut', $verification, [], [
            'serial' => $verification->serial,
            'alasan' => $reason,
        ]);

        return $verification->fresh();
    }

    /**
     * Cari dokumen yang boleh tampil di halaman/API publik (bukan pending).
     */
    public function findPublicByToken(string $token): ?DokumenVerifikasi
    {
        return DokumenVerifikasi::query()
            ->where('token', $token)
            ->where('status', '!=', DokumenVerifikasi::STATUS_PENDING)
            ->first();
    }

    public function verifySignature(DokumenVerifikasi $verification): bool
    {
        if (empty($verification->signature)) {
            return false;
        }

        $signature = base64_decode((string) $verification->signature, true);
        if ($signature === false) {
            return false;
        }

        $payload = $this->canonicalJson($this->canonicalPayload($verification));

        return openssl_verify($payload, $signature, $this->publicKeyPem(), OPENSSL_ALGO_SHA256) === 1;
    }

    public function verificationUrl(DokumenVerifikasi $verification): string
    {
        $base = trim((string) config('verification.public_url'));

        if ($base !== '') {
            return rtrim($base, '/').'/v/'.$verification->token;
        }

        return route('verifikasi.public', ['token' => $verification->token]);
    }

    public function touchVerified(DokumenVerifikasi $verification): void
    {
        DokumenVerifikasi::query()
            ->whereKey($verification->getKey())
            ->update(['last_verified_at' => now()]);
    }

    /**
     * Data minimum yang boleh tampil di halaman publik dan API.
     *
     * @return array<string, mixed>
     */
    public function publicData(DokumenVerifikasi $verification): array
    {
        $verification->loadMissing('supersededBy');

        $snapshot = $verification->snapshot ?? [];
        $dokumen = $snapshot['dokumen'] ?? [];
        $penerbit = $snapshot['penerbit'] ?? [];
        $penandatangan = $snapshot['penandatangan'] ?? [];

        $signatureValid = $this->verifySignature($verification);
        $status = $verification->status;
        $valid = $status === DokumenVerifikasi::STATUS_VALID && $signatureValid;
        $namaSekolah = (string) ($penerbit['nama_sekolah'] ?? 'Sekolah');

        $message = match (true) {
            ! $signatureValid => 'Tanda tangan digital dokumen tidak valid.',
            $status === DokumenVerifikasi::STATUS_VALID => "Dokumen sah diterbitkan oleh {$namaSekolah}.",
            $status === DokumenVerifikasi::STATUS_SUPERSEDED => 'Dokumen ini pernah diterbitkan, namun sudah digantikan oleh versi terbaru.',
            $status === DokumenVerifikasi::STATUS_REVOKED => 'Dokumen ini telah dicabut.',
            default => 'Status dokumen tidak diketahui.',
        };

        $digantikanOleh = null;
        if ($verification->supersededBy) {
            $digantikanOleh = [
                'serial' => $verification->supersededBy->serial,
                'diterbitkan_wib' => $this->formatWib($verification->supersededBy->diterbitkan_pada),
                'url' => $this->verificationUrl($verification->supersededBy),
            ];
        }

        return [
            'valid' => $valid,
            'status' => $status,
            'status_label' => $verification->statusLabel(),
            'message' => $message,
            'url' => $this->verificationUrl($verification),
            'dokumen' => [
                'jenis' => $verification->jenis,
                'jenis_label' => $verification->jenis === self::JENIS_BUKU_INDUK
                    ? 'Buku Induk Peserta Didik'
                    : Str::headline($verification->jenis),
                'serial' => $verification->serial,
                'diterbitkan_pada' => $verification->diterbitkan_pada?->copy()->utc()->toIso8601String(),
                'diterbitkan_wib' => $this->formatWib($verification->diterbitkan_pada),
                'tanggal_dokumen' => $verification->tanggal_dokumen?->toDateString(),
                'content_sha256' => $verification->content_sha256,
                'pdf_sha256' => $verification->pdf_sha256,
            ],
            'penerbit' => [
                'nama_sekolah' => $namaSekolah,
                'npsn' => $penerbit['npsn'] ?? null,
            ],
            'penandatangan' => [
                'nama' => $penandatangan['nama'] ?? null,
                'nip' => $penandatangan['nip'] ?? null,
                'jabatan' => $penandatangan['jabatan'] ?? 'Kepala Sekolah',
            ],
            'siswa' => [
                'nama' => $dokumen['nama'] ?? null,
                'nisn_masked' => $dokumen['nisn_masked'] ?? null,
                'nipd' => $dokumen['nipd'] ?? null,
                'rombel' => $dokumen['rombel'] ?? null,
                'tahun_ajaran' => $dokumen['tahun_ajaran'] ?? null,
            ],
            'tanda_tangan' => [
                'algoritma' => $verification->signature_algorithm,
                'key_id' => $verification->signature_key_id,
                'valid' => $signatureValid,
            ],
            'digantikan_oleh' => $digantikanOleh,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(Siswa $siswa, ?SchoolIdentity $sekolah, string $tanggalDokumen): array
    {
        $rombel = null;
        try {
            $rombel = $siswa->rombelAktif()->with(['kelas', 'tahunAjaran'])->first();
        } catch (\Throwable) {
            $rombel = null;
        }

        return [
            'dokumen' => [
                'nama' => $siswa->nama_lengkap,
                'nisn_masked' => $this->maskNisn($siswa->nisn),
                'nisn_hash' => $siswa->nisn ? hash('sha256', trim((string) $siswa->nisn)) : null,
                'nipd' => $siswa->nipd,
                'rombel' => $rombel?->kelas?->labelLengkap(),
                'tahun_ajaran' => $rombel?->tahunAjaran?->tahun_ajaran,
            ],
            'penerbit' => [
                'nama_sekolah' => $sekolah?->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo',
                'npsn' => $sekolah?->npsn,
            ],
            'penandatangan' => [
                'nama' => $sekolah?->nama_kepala_sekolah,
                'nip' => $sekolah?->nip_kepala_sekolah,
                'jabatan' => 'Kepala Sekolah',
            ],
            'tanggal_dokumen' => $tanggalDokumen,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function canonicalPayload(DokumenVerifikasi $verification): array
    {
        return [
            'versi' => 1,
            'token' => $verification->token,
            'serial' => $verification->serial,
            'jenis' => $verification->jenis,
            'diterbitkan_pada' => $verification->diterbitkan_pada?->copy()->utc()->toIso8601String(),
            'tanggal_dokumen' => $verification->tanggal_dokumen?->toDateString(),
            'snapshot' => $verification->snapshot,
            'content_sha256' => $verification->content_sha256,
            'pdf_sha256' => $verification->pdf_sha256,
        ];
    }

    private function sign(string $payload): string
    {
        $privateKey = $this->privateKeyPem();

        if (! openssl_sign($payload, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Gagal menandatangani dokumen verifikasi.');
        }

        return base64_encode($signature);
    }

    private function privateKeyPem(): string
    {
        $configured = config('verification.private_key');
        if (is_string($configured) && trim($configured) !== '') {
            $pem = $this->normalizePem($configured);
            if (openssl_pkey_get_private($pem) === false) {
                throw new \RuntimeException('Kunci privat verifikasi tidak valid.');
            }

            return $pem;
        }

        $path = (string) config('verification.private_key_path');
        if (! is_file($path)) {
            $this->generateKeyPair($path, (string) config('verification.public_key_path'));
        }

        $pem = (string) file_get_contents($path);
        if (openssl_pkey_get_private($pem) === false) {
            throw new \RuntimeException('Kunci privat verifikasi tidak dapat dibaca: '.$path);
        }

        return $pem;
    }

    private function publicKeyPem(): string
    {
        $configured = config('verification.public_key');
        if (is_string($configured) && trim($configured) !== '') {
            return $this->normalizePem($configured);
        }

        $path = (string) config('verification.public_key_path');
        if (! is_file($path)) {
            $this->generateKeyPair((string) config('verification.private_key_path'), $path);
        }

        return (string) file_get_contents($path);
    }

    /**
     * Buat pasangan kunci RSA 2048 untuk tanda tangan dokumen.
     *
     * @return array{private: string, public: string}
     */
    public function generateKeyPair(?string $privatePath = null, ?string $publicPath = null): array
    {
        $privatePath ??= (string) config('verification.private_key_path');
        $publicPath ??= (string) config('verification.public_key_path');

        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        $tmpCnf = null;
        $exportOptions = null;

        if ($resource === false) {
            // Sebagian instalasi Windows tidak punya openssl.cnf default.
            // Coba lagi dengan konfigurasi minimal sementara.
            $tmpCnf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siskedo-openssl-'.bin2hex(random_bytes(4)).'.cnf';
            @file_put_contents($tmpCnf, "[req]\ndistinguished_name = dn\n[dn]\n");
            $resource = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
                'config' => $tmpCnf,
            ]);

            if ($resource !== false) {
                $exportOptions = ['config' => $tmpCnf];
            }
        }

        if ($resource === false) {
            if ($tmpCnf !== null) {
                @unlink($tmpCnf);
            }
            throw new \RuntimeException('Gagal membuat kunci RSA verifikasi: '.openssl_error_string());
        }

        try {
            if (! openssl_pkey_export($resource, $privatePem, null, $exportOptions)) {
                throw new \RuntimeException('Gagal mengekspor kunci privat verifikasi: '.openssl_error_string());
            }

            $details = openssl_pkey_get_details($resource);
            $publicPem = $details['key'] ?? null;
            if (! is_string($publicPem) || $publicPem === '') {
                throw new \RuntimeException('Gagal mengekspor kunci publik verifikasi.');
            }
        } finally {
            if ($tmpCnf !== null) {
                @unlink($tmpCnf);
            }
        }

        $dir = dirname($privatePath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $dirPublic = dirname($publicPath);
        if (! is_dir($dirPublic)) {
            @mkdir($dirPublic, 0755, true);
        }

        file_put_contents($privatePath, $privatePem);
        @chmod($privatePath, 0600);
        file_put_contents($publicPath, $publicPem);
        @chmod($publicPath, 0644);

        return ['private' => $privatePem, 'public' => $publicPem];
    }

    public function publicKeyFingerprint(): string
    {
        return hash('sha256', $this->publicKeyPem());
    }

    public function maskNisn(?string $nisn): string
    {
        $nisn = trim((string) $nisn);
        if ($nisn === '') {
            return '-';
        }

        $len = strlen($nisn);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return substr($nisn, 0, 2).str_repeat('•', $len - 4).substr($nisn, -2);
    }

    private function normalizePem(string $value): string
    {
        $value = trim($value);

        if (str_contains($value, '-----BEGIN')) {
            return $value;
        }

        $decoded = base64_decode($value, true);
        if ($decoded !== false && str_contains($decoded, '-----BEGIN')) {
            return $decoded;
        }

        return $value;
    }

    /**
     * JSON kanonik (key terurut rekursif) agar hash & tanda tangan deterministik.
     *
     * @param  array<string, mixed>  $data
     */
    private function canonicalJson(array $data): string
    {
        $sort = function ($value) use (&$sort) {
            if (is_array($value)) {
                $isList = array_is_list($value);
                foreach ($value as $k => $v) {
                    $value[$k] = $sort($v);
                }
                if (! $isList) {
                    ksort($value);
                }
            }

            return $value;
        };

        return json_encode(
            $sort($data),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    private function formatWib(?CarbonInterface $value): ?string
    {
        if (! $value) {
            return null;
        }

        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $date = $value->copy()->timezone('Asia/Jakarta');

        return $date->day.' '.$bulan[$date->month - 1].' '.$date->year.', '.$date->format('H:i').' WIB';
    }
}
