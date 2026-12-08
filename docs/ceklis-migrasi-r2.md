# Ceklis Migrasi Penyimpanan ke Cloudflare R2 (SISKEDO)

**Tujuan:** Memindahkan file-file sensitif (PDF rekap, surat, dokumen siswa, foto, buku induk, backup, dll.) dari disk lokal `storage/app/private/` ke bucket Cloudflare R2 `siskedo-r2` sehingga beban penyimpanan dan pengiriman file tidak melalui shared hosting secara langsung.

**Status keseluruhan:** 5/8 folder selesai (rekap/bantuan, bantuan/surat, dokumen/siswa, buku-induk, siswa/foto). Sisa: arsip, referensi.

---

## 📋 Daftar Isi
- [Struktur folder di R2 & status](#struktur-folder-di-r2--status)
- [Pola standar migrasi (aturan wajib)](#pola-standar-migrasi)
- [Persiapan environment (`.env` & `config/filesystems.php`)](#persiapan-environment-env--configfilesystemsphp)
- [Paket Composer yang wajib ada](#paket-composer-yang-wajib-ada)
- [Verifikasi rutin (setiap deployment / sebelum rilis)](#verifikasi-rutin)
- [Catatan & anti-error (penting)](#catatan-dan-anti-error)
- [Contoh implementasi lengkap (`rekap/bantuan`)](#contoh-implementasi-lengkap-rekapbantuan)
- [Sisa / daftar tugas selanjutnya](#sisa--daftar-tugas-selanjutnya)

---

## 🗂️ Struktur Folder di R2 & Status

Bucket: `siskedo-r2` (R2, S3-compatible, private)

| Folder R2 | Tujuan | Status | Keterangan |
|---|---|---:|---|
| `rekap/bantuan/` | PDF rekap bantuan per tahun (`rekap-2026.pdf`) | ✅ **Selesai** | `RekapBantuanService::generatePDF()` → upload ke R2 → signed URL redirect download langsung. |
| `bantuan/surat/` | PDF surat keterangan per siswa | ✅ **Selesai** | Generate PDF → signed URL → download dari R2 (menggantikan `response()->download` lokal). |
| `dokumen/siswa/` | Dokumen arsip siswa (Akta, KK, dll.) | ✅ **Selesai** | upload via R2 + signed URL download, fallback lokal untuk file lama |
| `buku-induk/` | PDF cetak buku induk | ✅ **Selesai** | Generate PDF → signed URL → download dari R2; fallback lokal untuk data lama. |
| `arsip/` | Arsip dokumen umum sekolah | ⬜ Belum | Target: arsip umum via R2 (privat), sesuai izin RBAC. |
| `siswa/foto/` | Foto profil siswa | ✅ **Selesai** | Upload foto → R2 (`siswa/foto/uuid.png`); tampil via `route('siswa.foto')` (signed URL R2 + fallback lokal). |
| `referensi/` | File referensi (Excel, template) | ⬜ Belum | Opsional: pindahkan template/referensi statis bila perlu, atau tetap di repo/storage lokal. |
| `backup/` | Backup database & file | ⬜ Belum | Target: simpan file backup ke R2 (private). Perlu penyesuaian retention/prune & restore. |

**Progress:** 1 folder / 8 folder selesai.

---

## ⚙️ Pola Standar Migrasi (Aturan Wajib)

Setiap modul yang dipindah ke R2 harus mengikuti pola berikut agar konsisten dan aman:

1. **Generate file ke string** (jangan langsung ke file lokal): `$content = ...`
2. **Simpan ke R2**: `Storage::disk('r2')->put($path, $content, 'public')`
3. **Verifikasi ada**: `Storage::disk('r2')->exists($path)` → kalau tidak ada, lempar `RuntimeException` (jangan diam-diam).
4. **Download**: **Jangan** `response()->download()` dari file lokal. Gunakan **signed URL** R2:
   - Buat presigned URL via AWS SDK (`GetObject`, expired 15 menit)
   - `return redirect()->away($signedUrl)`
   - Browser langsung mengunduh dari `r2.cloudflarestorage.com`, beban hosting tidak ada.
5. **Tidak ada fallback ke disk lokal** (kecuali diputuskan lain). Jika file hilang di R2 → `abort(404)`.
6. **Setiap unduh = regenerate & overwrite** file di R2 dengan data terbaru dari database.

---

## 🔧 Persiapan Environment (`.env` & `config/filesystems.php`)

### `.env` (home server, WAJIB diisi — **JANGAN di-commit**)

Tambahkan ke `.env.example` dan `.env`:

```env
# Cloudflare R2 (S3-compatible) — wajib untuk modul yang sudah dimigrasi
R2_ACCESS_KEY_ID=access_key_id_r2
R2_SECRET_ACCESS_KEY=secret_access_key_r2
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_BUCKET=siskedo-r2
R2_REGION=auto
R2_USE_PATH_STYLE_ENDPOINT=true
R2_PUBLIC_URL=
```

> `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` dipakai oleh beberapa service lama; isi sama dengan kredensial R2 jika ada duplikasi.

### `config/filesystems.php` (sudah terkonfigurasi)

Pastikan blok `r2` ada seperti berikut:

```php
'r2' => [
    'driver' => 's3',
    'key' => env('R2_ACCESS_KEY_ID'),
    'secret' => env('R2_SECRET_ACCESS_KEY'),
    'region' => env('R2_REGION', 'auto'),
    'bucket' => env('R2_BUCKET'),
    'endpoint' => env('R2_ENDPOINT'),
    'url' => env('R2_PUBLIC_URL'),
    'use_path_style_endpoint' => env('R2_USE_PATH_STYLE_ENDPOINT', false),
    'throw' => false,
    'report' => false,
],
```

### Setelah edit `.env`
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear   # jika ada caching Blade
```

---

## 📦 Paket Composer yang Wajib Ada

Sudah terpasang di `composer.json`:

```json
"aws/aws-sdk-php": "^3.412",
"league/flysystem-aws-s3-v3": "^3.35",
```

Jika `vendor` belum ada di home server (belum dibundle):
```bash
composer install --no-dev
```

> Kalau deploy pakai zip yang sudah menyertakan `vendor/`, tidak perlu `composer install` di shared hosting.

---

## ✅ Verifikasi Rutin (Sebelum Rilis / Setelah Deployment)

- [ ] `php -l app/Http/Controllers/RekapBantuanController.php` → `No syntax errors detected`
- [ ] `php -l app/Services/RekapBantuanService.php` → `No syntax errors detected`
- [ ] `php artisan config:cache` sukses (tidak error karena variabel env kosong)
- [ ] Buka `https://server/rekap-bantuan/2026/download`
- [ ] Redirect `302` ke URL `https://<bucket>.r2.cloudflarestorage.com/...`
- [ ] URL mengandung `X-Amz-Signature` dan `X-Amz-Expires=900`
- [ ] Signed URL bisa diunduh → `HTTP 200`, `Content-Type: application/pdf`, file valid PDF (`%PDF-`)
- [ ] Cek folder di dashboard Cloudflare R2 muncul sebagai `Folder` (bukan `application/octet-stream`)
- [ ] `.env` home server sudah mengisi `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_ENDPOINT`, `R2_BUCKET`, `R2_REGION`, `R2_USE_PATH_STYLE_ENDPOINT`
- [ ] Kredensial R2 di Cloudflare memiliki izin **Read & Write** (bukan cuma Read)

---

## ⚠️ Catatan & Anti-Error (Penting)

| Masalah | Penyebab | Solusi |
|---|---|---|
| `AccessDenied` / `403` saat upload | Kredensial R2 hanya punya izin **Read**, tidak ada **Write** | Beri izin `Object Write` di Cloudflare R2 bucket (API Token atau S3 credentials) |
| Folder di R2 muncul sebagai file `application/octet-stream` | Key disimpan tanpa trailing slash (contoh `arsip` bukan `arsip/`) | Buat marker folder via AWS SDK langsung dengan key berakhiran `/` (contoh `rekap/bantuan/`) |
| Signed URL expired / `403` saat dibuka setelah 15 menit | Signed URL berlaku 900 detik | Klik unduh ulang (akan generate PDF baru + URL baru) |
| File lama tetap muncul (tidak berubah) | Key sama, tapi tidak dioverwrite | `Storage::disk('r2')->put()` akan overwrite otomatis jika key sama — pastikan generate dijalankan ulang |
| URL masih localhost (tidak ke R2) | Masih pakai stream via lokal (`response()->download`) | Ubah controller menjadi redirect ke signed URL R2 |
| `APP_URL` bentrok dengan layanan lain (contoh Vaultwarden) | SISKEDO menumpuk di path `/` yang sama | Gunakan port/host berbeda atau sub-path; jangan overwrite root milik aplikasi lain |
| `.env` kosong di home server | `.env` tidak di-commit ke repo | Saat `git pull` di home server, salin `.env.example` → `.env` lalu isi kredensial R2 |
| Data asli di repo | File data nyata ikut commit | Pastikan `.gitignore` mencakup `.env`, `storage/app/private/**`, `docs/*.xlsx`, `docs/*.pdf` (seluruh dokumen asli tidak ikut repo) |

---

## 🧪 Contoh Implementasi Lengkap (`rekap/bantuan`)

### Controller (`app/Http/Controllers/RekapBantuanController.php`)

```php
public function download(int $tahun)
{
    $sekolah = SchoolIdentity::instance();
    $relativePath = RekapBantuanService::generatePDF($tahun, $sekolah, null);

    $disk = Storage::disk('r2');
    if (! $disk->exists($relativePath)) {
        abort(404, 'File rekap tidak ditemukan di R2.');
    }

    // Buat signed URL (temporary, 15 menit)
    $s3 = new S3Client([
        'endpoint' => env('R2_ENDPOINT'),
        'region' => env('R2_REGION', 'auto'),
        'version' => 'latest',
        'use_path_style_endpoint' => true,
        'credentials' => [
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
        ],
    ]);

    $command = $s3->getCommand('GetObject', [
        'Bucket' => env('R2_BUCKET'),
        'Key' => $relativePath,
        'ResponseContentDisposition' => 'attachment; filename="rekap-bantuan-' . $tahun . '.pdf"',
    ]);
    $request = $s3->createPresignedRequest($command, '+15 minutes');
    $signedUrl = (string) $request->getUri();

    return redirect()->away($signedUrl);
}
```

### Service (`app/Services/RekapBantuanService.php`)

```php
$pdfContent = $mpdf->Output('S', 'S');
$relativePath = 'rekap/bantuan/rekap-' . $tahun . '.pdf';
$disk = Storage::disk('r2');

try {
    $uploaded = $disk->put($relativePath, $pdfContent, 'public');
} catch (\Throwable $e) {
    Log::error('Gagal upload rekap bantuan ke R2', [
        'tahun' => $tahun,
        'path' => $relativePath,
        'error' => $e->getMessage(),
    ]);
    throw new \RuntimeException('Gagal menyimpan rekap bantuan ke penyimpanan awan (R2).', 0, $e);
}

if (! $uploaded || ! $disk->exists($relativePath)) {
    throw new \RuntimeException('Rekap bantuan gagal diverifikasi di penyimpanan awan (R2).');
}

return $relativePath;
```

---

## 🚩 Sisa / Daftar Tugas Selanjutnya

- [ ] Modul surat keterangan bantuan (`bantuan/surat/`) — terapkan pola yang sama
- [ ] Modul buku induk PDF (`buku-induk/`)
- [ ] Modul dokumen siswa (`dokumen/siswa/`)
- [ ] Modul foto siswa (`siswa/foto/`)
- [ ] Modul backup (`backup/`) — penyesuaian retention/prune & restore
- [ ] Modul arsip umum (`arsip/`)
- [ ] Modul referensi (`referensi/`) — evaluasi apakah perlu dipindah atau tetap lokal
- [ ] Tambahkan `R2_PUBLIC_URL` dan CORS policy di bucket jika ingin URL publik statis (belum wajib karena signed URL sudah cukup)
- [ ] Uji fitur di browser (Tailscale / home server) setelah deployment

---

**Kontrol versi:** Setiap akhir fase migrasi, tulis ringkasan ke `docs/PROGRESS.md` dan catat ke commit Git. Jangan meng-commit `.env` atau kredensial R2.
