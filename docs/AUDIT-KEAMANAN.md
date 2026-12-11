# Audit Keamanan SISKEDO (Ringkas)

Tanggal audit: 2026-12-12  
Lingkup: audit kode/konfigurasi lokal pada repo `siskedo` (bukan penetration test jaringan/hosting).  
Metode: inspeksi kode, route, config, model, service, dan kebijakan akses.

Legenda status:
- **OK** = sudah ada / aman secara dasar.
- **Perlu perhatian** = ada, tapi perlu penguatan.
- **Belum ada** = belum diimplementasikan.
- **Saran** = rekomendasi operasional.

---

## 1. Validasi Input
**Status: Perlu perhatian (dasar sudah ada, belum merata).**

Bukti/temuan:
- Login/Forgot/Reset password memakai validasi Livewire (`$this->validate(...)`) dan throttle (`app/Livewire/Auth/Login.php`, `app/Livewire/Auth/ForgotPassword.php`).
- Import siswa memvalidasi field wajib, duplikat NISN/NIK, normalisasi tanggal/angka, dan membatasi import ke baris valid (`app/Services/Import/SiswaImportService.php`).
- Import PIP memvalidasi format/field penting, cek NISN terdaftar, dan membatasi status (`app/Services/Import/PipImportService.php`).
- Upload import PIP dibatasi `mimes:xlsx,xls,csv|max:10240` (`app/Livewire/Bantuan/BantuanProgramIndex.php`).

Rekomendasi:
- Standarkan validasi sensitif lewat Form Request / rule object terpusat (terutama CRUD siswa, dokumen, pengaturan).
- Tambahkan batas ukuran/MIME yang konsisten untuk semua upload (foto, dokumen arsip, logo/kop, backup restore).
- Untuk import, pertahankan log error per baris (sudah ada) dan tampilkan ringkasan alasan penolakan yang jelas.

## 2. Rate Limit 2FA
**Status: Belum ada 2FA; rate limit login sudah ada.**

Bukti/temuan:
- Login punya rate limiting per email+IP (`RateLimiter`, max 5 percobaan, lockout 60 detik) di `app/Livewire/Auth/Login.php`.
- Lupa password juga dibatasi (`RateLimiter` hit/tooManyAttempts) di `app/Livewire/Auth/ForgotPassword.php`.
- Tidak ditemukan implementasi 2FA/TOTP/OTP (`two_factor`/`2fa`) di kode aplikasi.

Rekomendasi:
- Jika 2FA diaktifkan nanti, wajib rate limit endpoint verifikasi OTP/TOTP (per user + per IP), lockout bertahap, dan audit log event 2FA.
- Prioritas saat ini: pertahankan throttle login/reset dan pertimbangkan throttle untuk aksi sensitif lain (import massal, download dokumen massal, backup/restore).

## 3. Penyimpanan Aman
**Status: OK (fondasi baik), ada beberapa penguatan.**

Bukti/temuan:
- NIK/No KK siswa dienkripsi (`encrypted` cast) + hash SHA-256 untuk pencarian/dedupe (`app/Models/Siswa.php`).
- NIK orang tua/wali juga dienkripsi + hash (`app/Models/OrangTuaWali.php`).
- File sensitif disimpan di storage lokal privat (`storage/app/private/...`) untuk import log/debug/backup temp (`SiswaImportService`, `BackupService`).
- Surat PIP disimpan ke disk R2 privat/terkontrol melalui service; download lewat controller dengan otorisasi (`BantuanSuratService`, `BantuanSuratController`).
- Route download dokumen dibatasi permission (`can:dokumen.download` di `routes/web.php`).

Rekomendasi:
- Pastikan semua dokumen arsip siswa (selain surat) juga lewat controller berotorisasi/signed URL; jangan expose path privat langsung.
- Pastikan disk R2/object default private (bukan public) kecuali memang perlu publik.
- Pertimbangkan enkripsi tambahan untuk field sensitif lain bila kebijakan sekolah mengharuskan (mis. rekening), dengan trade-off pencarian.
- Terapkan retensi/pembersihan file temp import/debug secara berkala.

## 4. Debug Mode Mati
**Status: Saran operasional (dev aktif, produksi harus mati).**

Bukti/temuan:
- `.env.example` default lokal: `APP_ENV=local`, `APP_DEBUG=true` (`.env.example`).
- Config membaca env: `app.debug` dari `APP_DEBUG` (default false di `config/app.php`).

Saran:
- **Lokal/development:** `APP_DEBUG=true` boleh untuk troubleshooting.
- **Produksi/homelab publik/internal:** set `APP_DEBUG=false`, `APP_ENV=production`.
- Lokasi pengaturan: file `.env` (bukan di-commit). Setelah ubah: jalankan `php artisan config:clear` (dan `cache:clear` bila perlu).
- Jangan tampilkan stack trace ke user produksi; pantau error lewat log.

## 5. Backup & Restore
**Status: OK (ada), perlu prosedur operasional.**

Bukti/temuan:
- Ada modul backup/restore (`app/Services/BackupService.php`, `app/Livewire/Settings/Backup.php`, route `can:backup.manage`).
- Backup mencatat log/status, menyimpan lokal, dan mendukung upload salinan ke R2.
- Ada tindakan audit log untuk backup/restore/delete/prune (`AuditLogger` dipakai di modul backup).

Rekomendasi:
- Uji restore berkala di environment uji (bukan hanya backup sukses).
- Simpan backup terenkripsi/terproteksi (minimal akses R2 ketat + bucket private + credential khusus).
- Terapkan retensi jelas (sudah ada konsep retention) dan uji cleanup otomatis/manual.
- Dokumentasikan SOP: backup sebelum update, verifikasi file, uji restore, dan rollback.

## 6. HTTPS & Hashing
**Status: Perlu perhatian (tergantung deployment).**

Bukti/temuan:
- URL default lokal: `APP_URL=http://localhost` (`.env.example`).
- Session config: `http_only=true`, `same_site=lax`, `secure` mengikuti `SESSION_SECURE_COOKIE` (belum dipaksa true) (`config/session.php`).
- Tidak ada pemaksaan HTTPS di kode (`URL::forceScheme`/middleware force HTTPS tidak ditemukan).
- Password disimpan via hashing Laravel (`Hash::make`, `Hash::check`, `hashed` cast di model User); driver hashing pakai default Laravel (config hashing tidak dipublish).

Rekomendasi:
- Produksi wajib HTTPS (reverse proxy/Nginx/Caddy/Cloudflare Tunnel). Set `APP_URL=https://...`.
- Saat HTTPS aktif, set `SESSION_SECURE_COOKIE=true` (dan pertimbangkan `SESSION_ENCRYPT=true` sesuai kebutuhan).
- Pastikan proxy tepercaya dikonfigurasi benar bila di balik reverse proxy agar URL/secure cookie terdeteksi.
- Jangan turunkan standar hash; bcrypt default saat ini cukup, argon2id bisa dipertimbangkan bila resource server memadai.

## 7. Rahasia Aman
**Status: OK.**

Bukti/temuan:
- `.env`, `.env.backup`, `.env.production` masuk `.gitignore`; `.env` tidak ter-track git.
- Konfigurasi rahasia dibaca dari env (`config/services.php`, `config/filesystems.php`, `config/database.php`, dll.).
- Tidak ditemukan indikasi secret/token hardcoded pada scan cepat (pola kunci privat/AWS key langsung di kode).

Rekomendasi:
- Rotasi credential R2/DB jika pernah sempat terekspos.
- Gunakan credential terpisah per environment (lokal/homelab/produksi).
- Batasi permission key R2 seminimal mungkin (least privilege).

## 8. Hak Akses
**Status: OK (RBAC/permission dasar ada), perlu konsistensi audit.**

Bukti/temuan:
- Route penting diproteksi middleware `auth`, `EnsureInstalled`, dan `can:*` (`routes/web.php`).
- Ada policy untuk `Siswa` dan `DokumenSiswa` (`app/Policies/*`).
- Ada role/permission (spatie) dan User punya helper role/permission.
- Aksi sensitif tertentu mengecek permission di Livewire (contoh: import/hapus/toggle bantuan cek `bantuan.verify`).

Rekomendasi:
- Pastikan semua aksi Livewire yang mutasi data juga punya `authorize`/cek permission server-side (jangan hanya sembunyi tombol di UI).
- Tambahkan policy untuk resource yang belum punya policy (mis. bantuan/backup/settings) agar konsisten.
- Review pemisahan peran (operator/guru/kepsek/viewer) terhadap aksi export/download/cetak data sensitif.

## 9. Update Library
**Status: Perlu perhatian (belum diaudit versi terbaru saat ini).**

Bukti/temuan:
- Dependensi utama: PHP `^8.2`, Laravel `^12`, PhpSpreadsheet `^5.12`, AWS SDK `^3.412` (`composer.json`).
- Dev tools: Pest/PHPUnit.

Rekomendasi:
- Jalankan audit dependency berkala:
  - `composer outdated --direct`
  - `composer audit` (jika tersedia di environment Composer)
  - `npm outdated` (untuk aset frontend)
- Update bertahap (patch/minor dulu), lalu jalankan test.
- Prioritaskan update security patch untuk Laravel/framework, AWS SDK, PhpSpreadsheet, dan dependency auth/session terkait.

## 10. Log & Notifikasi
**Status: Perlu perhatian (log ada, notifikasi insiden belum ada).**

Bukti/temuan:
- Logging Laravel aktif (default stack/single, level via env) (`config/logging.php`).
- Ada tabel/model/service audit log (`AuditLog`, `AuditLogger`) dan dipakai untuk beberapa aksi penting (akun, backup, sebagian buku induk, identitas sekolah).
- Error penting beberapa alur dicatat (`Log::error`/`report()`), mis. upload R2 surat/backup.

Rekomendasi:
- Perluas audit log ke aksi sensitif yang belum tercakup: CRUD siswa, import/export, unduh/cetak dokumen, perubahan hak akses, perubahan data bantuan.
- Hindari log data sensitif (NIK/KK/alamat lengkap/token); log ID/metadata saja.
- Tambahkan notifikasi operasional (minimal email/Telegram) untuk event kritis: backup gagal, restore gagal, login gagal beruntun mencurigakan, error upload R2.
- Pastikan rotasi log aktif di produksi (`LOG_CHANNEL=daily` direkomendasikan).

---

## Prioritas Perbaikan (Kritis → Biasa)

Gunakan daftar ini sebagai acuan berurutan. Tanda status: `[ ]` belum, `[~]` sebagian, `[x]` selesai.

### P0 — Kritis (sebelum produksi/publish)
1. **[ ] Matikan debug & paksa mode produksi saat deploy**
   - Set `.env` produksi/homelab: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`.
   - Setelah ubah: `php artisan config:clear` (dan `cache:clear` bila perlu).
   - Risiko jika tidak: stack trace/config bocor ke user.

2. **[ ] HTTPS + cookie aman**
   - Aktifkan HTTPS di reverse proxy/tunnel.
   - Set `SESSION_SECURE_COOKIE=true` saat HTTPS aktif; pertimbangkan `SESSION_ENCRYPT=true`.
   - Pastikan `APP_URL` memakai `https://`.

3. **[ ] Kunci rahasia & akses deployment**
   - Pastikan `.env` produksi tidak terbagikan; credential DB/R2 berbeda dari lokal.
   - Gunakan least-privilege untuk key R2 (hanya bucket/path yang dibutuhkan).
   - Rotasi credential jika pernah terekspos.

4. **[ ] Backup + restore benar-benar teruji**
   - Jalankan backup, lalu **uji restore** di environment uji.
   - Simpan SOP: backup sebelum update, verifikasi hasil backup, langkah restore/rollback.
   - Pastikan backup R2 private dan bisa dipulihkan.

### P1 — Tinggi (keamanan data & kontrol akses)
5. **[~] Otorisasi server-side konsisten di semua aksi mutasi**
   - Sudah ada: middleware `auth`/`can:*` di route utama; policy `Siswa`/`DokumenSiswa`.
   - Yang perlu diperkuat: semua aksi Livewire (simpan/hapus/import/export/cetak/download/toggle) wajib `authorize()`/cek permission server-side.
   - Tambah policy untuk resource yang belum punya (bantuan, backup/settings, dokumen massal, dsb).

6. **[~] Validasi input terpusat & ketat**
   - Standarkan Form Request/rule object untuk CRUD sensitif (siswa, dokumen, bantuan, pengaturan).
   - Semua upload wajib batas MIME + ukuran + storage disk privat + nama file aman.
   - Import: pertahankan validasi baris, dedupe, dan log error per baris.

7. **[~] Audit log untuk aksi sensitif**
   - Perluas `AuditLogger` ke: CRUD siswa, import/export, unduh/cetak surat/dokumen, perubahan bantuan, perubahan hak akses/user/role.
   - Log hanya metadata (ID, user, waktu, aksi, ringkasan); **jangan** log NIK/KK/alamat/token/isi dokumen.

8. **[ ] Proteksi brute-force lanjutan**
   - Login/reset sudah ada rate limit (OK).
   - Tambah throttle untuk aksi sensitif lain (import, backup/restore, download massal, endpoint publik tertentu).
   - Jika nanti ada 2FA: wajib rate limit verifikasi OTP/TOTP + lockout + audit event.

### P2 — Sedang (ketahanan operasional)
9. **[ ] Notifikasi insiden**
   - Notifikasi minimal untuk: backup gagal, restore gagal, upload R2 gagal, error kritis, lonjakan login gagal.
   - Bisa via email/Telegram/webhook sesuai infrastruktur homelab.

10. **[ ] Hardening penyimpanan & file**
    - Pastikan semua file privat tidak bisa diakses langsung via URL publik.
    - Signed URL/temporary URL untuk unduh sensitif (sudah ada pola di surat PIP) diterapkan konsisten.
    - Retensi/cleanup file temp import/debug/backup lama.

11. **[ ] Monitoring & kualitas log**
    - Set produksi ke `LOG_CHANNEL=daily` + retensi wajar.
    - Pastikan log tidak berisi data sensitif/PII.
    - Sediakan prosedur cek log saat insiden.

### P3 — Biasa (pemeliharaan rutin)
12. **[ ] Update dependency rutin**
    - Jadwal bulanan / saat ada advisory: `composer outdated --direct`, `composer audit` (jika tersedia), `npm outdated`.
    - Update patch/minor dulu, jalankan test, lalu deploy.

13. **[ ] Pengujian keamanan otomatis**
    - Tambah test Pest untuk: otorisasi (403), validasi input, rate limit, akses file privat, import data invalid/duplikat.
    - Jalankan test sebelum merge/deploy.

14. **[ ] Review berkala**
    - Audit ulang checklist ini tiap ada modul baru (siswa, dokumen, bantuan, laporan, export, integrasi).
    - Catat hasil audit per modul (tanggal, temuan, status).

## Standar Wajib untuk Modul/Fitur Baru (Checklist)
Gunakan checklist ini sebelum fitur dianggap selesai:

- [ ] **Akses**: route & aksi Livewire/controller punya middleware permission + policy/authorize server-side.
- [ ] **Input**: semua input divalidasi (Form Request/rule), termasuk query param, upload, dan import.
- [ ] **Upload/file**: batasi MIME/ukuran, simpan privat, nama file aman, unduh via controller/signed URL.
- [ ] **Data sensitif**: NIK/KK/dokumen anak tidak bocor ke log, error page, atau URL publik; enkripsi/masking sesuai kebutuhan.
- [ ] **Rate limit**: endpoint sensitif (login, verifikasi, import, download massal) punya throttle yang sesuai.
- [ ] **Audit log**: aksi penting tercatat (siapa, kapan, aksi, objek, metadata non-sensitif).
- [ ] **Error handling**: pesan user aman; detail teknis masuk log.
- [ ] **Test**: ada test minimal untuk happy path + akses terlarang + input invalid.
- [ ] **Config/deploy**: tidak ada secret hardcoded; setting via `.env`; siap untuk `APP_DEBUG=false` + HTTPS.

## Catatan Batasan
- Audit ini berbasis review kode statis dan konfigurasi yang terlihat di repo lokal.
- Tidak ada pengujian eksploitasi aktif, tidak ada scan dependency runtime penuh, dan tidak memverifikasi konfigurasi `.env` produksi/homelab yang sebenarnya.
