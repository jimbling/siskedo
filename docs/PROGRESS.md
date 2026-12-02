# Fase 1b: Sistem Desain + Pustaka Komponen Internal ✅

**Tanggal:** 2026-12-02  
**Target:** Fondasi visual + pustaka komponen `x-ui.*` + layout + auth + installer

---

## ✅ 1. Design Token & Visual (Opsi B – Modern Minimal)

- `resources/css/app.css` berisi desain token SISKEDO:
  - **Palet:** hijau muda + gris soft (terang), charcoal + hijau (gelap)
  - **Font:** Poppins sebagai font khas
  - **Radius & Shadow:** `var(--radius-siskedo-sm/-md/-lg/-xl)` dan `var(--shadow-siskedo-soft/float)`
- Layout utama `resources/views/layouts/app.blade.php` dengan desain konsisten

## ✅ 2. Pustaka Komponen `x-ui.*` (Blade Components)

| Komponen | File | Deskripsi |
|----------|------|-----------|
| `x-ui.stat-card` | `resources/views/components/ui/stat-card.blade.php` | Card statistik dengan label, value, icon, tone |
| `x-ui.badge` | `resources/views/components/ui/badge.blade.php` | Badge status warna (brand/amber/red/info) |
| `x-ui.empty-state` | `resources/views/components/ui/empty-state.blade.php` | State kosong dengan ikon, title, description |
| `x-ui.page-header` | `resources/views/components/ui/page-header.blade.php` | Header halaman title/description/aksi |
| `x-ui.timeline` | `resources/views/components/ui/timeline.blade.php` | Timeline riwayat items |
| `x-ui.alert` | `resources/views/components/ui/alert.blade.php` | Notifikasi sukses/error/warning |
| `x-ui.nav-link` | `resources/views/components/ui/nav-link.blade.php` | Link navigasi sidebar (aktif/soon/collapse) |
| `x-ui.theme-toggle` | `resources/views/components/ui/theme-toggle.blade.php` | Tombol ganti tema (terang/gelap/sistem) |

## ✅ 3. Tata Letak & Navigasi

- Layout `resources/views/layouts/app.blade.php`:
  - **Header guest:** Hero branding "SISKEDO", subtitle, tombol theme-toggle, link login
  - **Header auth:** Judul halaman, nama user + badge peran, tombol logout (form POST), theme-toggle, navigasi toggle sidebar
  - **Sidebar:** Dinamis via AlpineJS (`x-data`, `x-on`):
    - Width: `lg:w-64` (default) ↔ `lg:w-20` (collapse)
    - Tombol toggle di header kiri (ikona panah)
    - Menyembunyikan label teks saat collapse; icon tetap terlihat
    - Footer logout menyembunyikan teks "Keluar" saat collapsed
    - Persist status ke `localStorage.getItem('siskedo.sidebar')`
  - **Footer:** © date + brand

## ✅ 4. Komponen Livewire

- `App\Livewire\Auth\Login.php` — Login dengan rate limiter (5 percobaan/IP, 60 detik kunci)
- `App\Livewire\Dashboard.php` — Dashboard dengan 4 `x-ui.stat-card`, timeline aktivitas, checklist kesiapan sistem
- `resources/views/livewire/auth/login.blade.php` — Form login desain SISKEDO
- `resources/views/livewire/dashboard.blade.php` — Halaman dashboard dengan grid kartu, timeline, checklist

## ✅ 5. Auth & RBAC

- Model `User` dilengkapi trait `HasRoles` Spatie
- 14 permission inti + role **Super Admin** sudah di-seed
- Middleware `EnsureInstalled` (terdaftar di `bootstrap/app.php`):
  - Jika `storage/app/installed.lock` tidak ada → redirect ke `/install`
  - Jika sudah terinstal → izinkan akses route terproteksi
- Rute: `/install` → `/login` → `/dashboard` → `/logout`
- `/dashboard` hanya bisa diakses setelah login + sistem terinstall

## ✅ 6. Installer Flow

- `app/Http/Controllers/Install/InstallerController.php`:
  - **Index:** Cek persyaratan server (PHP version, ekstensi, writable path, APP_KEY)
  - **Store:** Buat user Super Admin, assign role, buat file `storage/app/installed.lock`, redirect ke login dengan pesan sukses
- `resources/views/install/index.blade.php` — Form input nama, email, password (+ konfirmasi) jika persyaratan terpenuhi; menampilkan daftar gagal jika belum

## ✅ 7. Build Asset

- `npm run build` menghasilkan `public/build/manifest.json`, `public/build/assets/app-*.css`, `app-*.js`
- Layout menggunakan `@vite(['resources/css/app.css', 'resources/js/app.js'])` untuk memuat asset

## ✅ 8. Struktur File Penting (Fase 1b)

```
app/Http/Middleware/EnsureInstalled.php
app/Http/Controllers/Install/InstallerController.php
app/Http/Controllers/Auth/LogoutController.php
app/Livewire/Dashboard.php
app/Livewire/Auth/Login.php
resources/views/layouts/app.blade.php
resources/views/components/ui/*.blade.php (8 komponen)
resources/views/livewire/dashboard.blade.php
resources/views/livewire/auth/login.blade.php
resources/views/install/index.blade.php
routes/web.php
bootstrap/app.php (registrasi middleware alias)
```

## ✅ 9. Dependensi Sudah Terinstal

- `laravel/framework` v12.75.0
- `livewire/livewire` v4.4.10
- `livewire/flux` v2.22.0 (free: Button, Dropdown, Icon, Separator, Tooltip)
- `spatie/laravel-permission` v8.5.2

## 📋 10. Checklist Validasi Fase 1b

- [x] Design token CSS (palette, font, radius, shadow)
- [x] 8 komponen `x-ui.*` siap pakai (termasih theme-toggle baru)
- [x] Layout utama dengan header/sidebar/main footer
- [x] Livewire Login + rate limiter
- [x] Livewire Dashboard + 4 stat cards + timeline
- [x] Middleware EnsureInstalled
- [x] Rute `/install`, `/login`, `/dashboard`, `/logout`
- [x] InstallerController + form admin creation
- [x] Registrasi middleware di `bootstrap/app.php`
- [x] Sidebar collapse (expand/collapse) + persist lokalStorage
- [x] Dark/light mode toggle via `x-ui.theme-toggle`

---

## ✅ 11. Git & Dokumentasi Desain (Baru)

- **Repo Git diinisialisasi** dengan commit awal: `Fase 1b: fondasi SISKEDO (layout, komponen x-ui, auth, installer, design system)`.
- **File `docs/DESIGN-SYSTEM.md` dibuat** sebagai Master Design SISKEDO. Referensi ini **WAJIB** dibaca sebelum menambah halaman baru.
- **Aturan privasi (.gitignore):**
  - File data nyata (`docs/*.xlsx`, `docs/*.pdf`, `docs/*.xls`) tidak di-commit.
  - `database/*.sqlite*` tidak di-commit.
  - `.env` dan `storage/app/installed.lock` tidak di-commit.
- **Validasi build & test:**
  - `npm run build` sukses → `public/build/assets/app-*.css` & `app-*.js`.
  - `php artisan view:clear` sukses.
  - Livewire test `Login` & `Dashboard` OK (cek status 200).
- **Catatan kompatibilitas:** Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut ≥8.4.1.

## 🔄 Langkah Selanjutnya (Fase 2)

Setelah Fase 1b divalidasi dan UI/UX diuji sebagai user, kita melangkah ke **Fase 2: Master Data, Tabel Referensi, Siswa Inti**:

1. **Seed data tabel referensi** dari file `F-PESERTA_DIDIK.pdf` + `daftar_pd-SD NEGERI KEDUNGREJO-2026-11-27.xlsx`:
   - agama, pendidikan, pekerjaan, penghasilan, kebutuhan_khusus, program_bantuan, wilayah
2. **Migrasi & Model Siswa**:
   - Tabel `siswa`, `orang_tua_wali`, `pengukuran_periodik`, `prestasi`, `beasiswa`, `kartu_kesejahteraan`
   - Hubungan 1-N ayah/ibu/wali, N-N kebutuhan_khusus
3. **CRUD Siswa**:
   - Form dinamis via `FormRenderer` (membaca `form_fields`)
   - Validasi NIK/NISN/KK
   - Search global (Cmd/Ctrl+K)
4. **Impor Dapodik (dry-run)**:
   - Parsing header dua baris, normalisasi encoding "â€“", awalan "Kec."
   - Pemetaan kolom ke tabel referensi
5. **Modul Bantuan**:
   - Program PIP/KIP/PKH/Beasiswa
   - Alur layak PIP + verifikasi
   - Data rekening (masking), bukti, riwayat
6. **Fase 3-9**: Arsip, Riwayat Kelas/Mutasi, Updater/Backup, Hardening & Uji Hosting.

---

## 📦 Status Kode yang Dihasilkan (Ringkas)

- `docs/PROGRESS.md` — Ringkasan Fase 1b (file ini)
- `docs/PLAN.md` — Rencana lengkap FASE 0 (sudah dibuat sebelumnya)
- Komponen UI dan layout Sudah siap digunakan di browser

---

**Catatan Penting:**

- Pastikan `storage/app/installed.lock` ada sebelum mencoba login/dashboard
- Login menggunakan akun Super Admin yang dibuat saat menjalankan `/install` atau yang sudah ada dari seeding
- Komponen `x-ui.theme-toggle` menggunakan Alpine.js dan `localStorage` untuk menyimpan preferensi tema
- Sidebar collapse mengubah lebar dari `lg:w-64` ke `lg:w-20` dan menyimpannya di localStorage
- Semua perubahan desain (warna, radius, shadow) didefinisikan sebagai CSS variables di `resources/css/app.css`

---

*Selesai Fase 1b. Silakan coba instalasi dan login, beri masukan jika ada kesalahan UI/UX, lalu kita melangkah ke Fase 2.*