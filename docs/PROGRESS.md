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

## ✅ Fase 2 (Fondasi): Menu Dinamis & Registry Modul

**Tanggal:** 2026-12-02 (lanjutan sesi)

### Selesai
- **Hybrid menu**: modul mendaftarkan menu/permission default; admin dapat ubah label, urutan, visibilitas, route, permission lewat `/pengaturan/navigasi` (menu.manage).
- **Struktur data**: tabel `menus` (parent_id adjacency, key unik, label, icon, route, permission, sort, is_active, badge, target).
- **Registry**: `App\Support\Modules\Module` (interface), `ModuleRegistry` (singleton dari `config/modules.php`), `MenuSynchronizer` (sync idempotent, admin fields hanya diisi saat create), `CoreModule` (5 root menu + children, 15 permission).
- **Perintah**: `php artisan siskedo:sync` sync permission + menu dari kode.
- **Model Menu**: `treeFor($user)` dengan cache versi, filter permission, orphan promotion, `isActive/hasActiveChild/isAvailable/allFlat`, cache bump on saved/deleted.
- **UI**: `resources/views/components/ui/nav-item.blade.php` rekursif (2 level+), x-show/x-cloak untuk collapse, badge "Segera" untuk route belum tersedia; sidebar layout dirender dari `$navigation` via `NavigationComposer`.
- **Admin navigasi**: Livewire `App\Livewire\Settings\Navigation` + view tabel inline edit, tambah, hapus, naik/turun, toggle aktif, sinkronisasi dari kode. Route `settings.navigation` dengan middleware `can:menu.manage`.

### Keputusan
- parent_id dipilih (bukan nested set/package) untuk shared-hosting friendly & sederhana.
- `MenuSynchronizer` tidak menimpa label/sort/is_active/parent_id admin pada sync ulang; hanya icon/route/permission dari kode.
- Cache menu per user+version (`siskedo.menus.version`) untuk hindari query berat tiap render.

### Fix: ParseError pada `/dashboard` (Livewire + Blade @switch)

**Masalah:** `GET /dashboard` 500 dengan `ParseError: syntax error, unexpected end of file` di `resources/views/components/ui/nav-item.blade.php:161`.

**Penyebab:** Komponen `nav-item.blade.php` memakai Blade `@switch`/`@case`/`@break`/`@endswitch` **di dalam** blok `@if`/`@else`/`@endif`. Compiler `ExtendBlade` milik Livewire membungkus tiap kontrol-arus Blade dengan `isRenderingLivewireComponent()` + `<?php endif; ?>`, sehingga struktur bersarang menghasilkan **duplikasi `endif`** yang memicu error sintaks.

**Perbaikan:**
1. Seluruh kondisi dikalkulasi di blok `@php` memakai `match()` (PHP 8) — tanpa `@switch`.
2. HTML anak (`$childrenHtml`) dirender sebagai string PHP sekali, output via `{!! $childrenHtml !!}` — tanpa `@foreach` di dalam komponen.
3. Body view murni `{{ }}` + Alpine `x-show`; hanya **dua** `@if...@endif` terpisah di bagian akhir (tanpa `@else`) untuk dua cabang render, sehingga `endif` seimbang saat dibungkus Livewire.
4. Ikon SVG disimpan sebagai string `$iconSvg` yang sudah dikalkulasi, output `{!! $iconSvg !!}`.

**Validasi:** `php artisan view:clear` + `view:cache` sukses; `GET /dashboard` → **HTTP 200**.

### Verifikasi Fase 2
- `php artisan siskedo:sync` → 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard`.
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan).

### Fix: ParseError pada `/dashboard` (Livewire + Blade @switch)

**Masalah:** `GET /dashboard` 500 dengan `ParseError: syntax error, unexpected end of file` di `resources/views/components/ui/nav-item.blade.php:161`.

**Penyebab:** Komponen `nav-item.blade.php` memakai Blade `@switch`/`@case`/`@break`/`@endswitch` **di dalam** blok `@if`/`@else`/`@endif`. Compiler `ExtendBlade` milik Livewire membungkus tiap kontrol-arus Blade dengan cek `isRenderingLivewireComponent()` + `<?php endif; ?>`, sehingga struktur bersarang menghasilkan **duplikasi `endif`** yang memicu error sintaks.

**Perbaikan:**
1. Seluruh kondisi dikalkulasi di blok `@php` memakai `match()` (PHP 8) — tanpa `@switch`.
2. HTML anak (`$childrenHtml`) dirender sebagai string PHP sekali, output via `{!! $childrenHtml !!}` — tanpa `@foreach` di dalam komponen.
3. Body view murni `{{ }}` + Alpine `x-show`; hanya **dua** `@if...@endif` terpisah di bagian akhir (tanpa `@else`) untuk dua cabang render, sehingga `endif` seimbang saat dibungkus Livewire.
4. Ikon SVG disimpan sebagai string `$iconSvg` yang sudah dikalkulasi, output `{!! $iconSvg !!}`.

**Validasi:** `php artisan view:clear` + `view:cache` sukses; `GET /dashboard` → **HTTP 200**.

### Verifikasi Fase 2
- `php artisan siskedo:sync` → 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard`.
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan).

### Sisa / Lanjutan (Fase 3)

**Sudah Dikerjakan (Fase 3 — Fondasi Data):**

1. **Migrasi Database** — 3 file migrasi baru:
   - `2026_12_02_140000_create_reference_tables.php` — 9 tabel referensi (agama, pendidikan, pekerjaan, penghasilan_rangkaian, kebutuhan_khusus, tempat_tinggal, moda_transportasi, alasan_layak_pip, program_bantuan) dengan struktur seragam `kode`, `label`, `alias`, `sort`, `is_active`.
   - `2026_12_02_140100_create_siswa_table.php` — tabel `siswa` lengkap field inti (NIK, No. KK, nisn, nis, nama, jeniskelamin, agama, alamat, kontak, pendaftaran, status, soft delete, hash NIK/No KK untuk pencarian/cek duplikat).
   - `2026_12_02_140200_create_siswa_detail_tables.php` — 5 tabel relasi/histori: `orang_tua_wali`, `pengukuran_periodik`, `prestasi`, `beasiswa`, `kesejahteraan`, `rekening_bank`.

2. **Model Eloquent** (15 file baru):
   - `Agama`, `Pendidikan`, `Pekerjaan`, `PenghasilanRangkaian`, `KebutuhanKhusus`, `ProgramBantuan`, `TempatTinggal`, `ModaTransportasi`, `AlasanLayakPip` — tabel referensi sederhana.
   - `Siswa` — model inti dengan cast `encrypted` untuk `nik`/`no_kk`, hash SHA-256 columns `nik_hash`/`no_kk_hash`, scope `aktif` & `cari`, mutator `nikMasked()`/`noKkMasked()`, relasi ke agama, orangTuaWali, pengukuranPeriodik, prestasi, beasiswa, kesejahteraan, rekeningBank, kebutuhanKhusus (BelongsToMany).
   - `OrangTuaWali` — ayah/ibu/wali satu tabel dengan kolom `hubungan`.
   - `PengukuranPeriodik`, `Prestasi`, `Beasiswa`, `Kesejahteraan`, `RekeningBank` — tabel histori per siswa.

3. **Livewire Components** (2 component + 2 view):
   - `SiswaIndex` — halaman daftar siswa dengan search, filter status/agama, pagination 15 per halaman.
   - `SiswaForm` — form create/edit dengan validasi NIK (16 digit), No KK (16 digit), NISN (10 digit), semua field dari SPESIFIKASI-FIELD.md.
   - Views: `resources/views/livewire/siswa/siswa-index.blade.php`, `siswa-form.blade.php`.

4. **Routes** (routes/web.php):
   - `GET /siswa` → daftar siswa.
   - `GET /siswa/create` → form create.
   - `GET /siswa/{siswa}/edit` → form edit.
   - `POST /siswa/{siswa}` → update.
   - `DELETE /siswa/{siswa}` → soft delete.

5. **Verifikasi**: `GET /dashboard` → HTTP 200; `GET /siswa` → HTTP 200; `php artisan siskedo:sync` → 15 permission + 12 menu tersinkron.

6. **Fix Layout Sidebar Gap**: Added `sticky top-0 overflow-y-auto` ke class sidebar di `resources/views/layouts/app.blade.php` — sidebar tetap menempel di atas saat discroll, overflow otomatis jika konten di luar viewport.

7. **Fix Menu Siswa di Sidebar**: Menambahkan `'route' => 'siswa.index'` ke definisi `siswa` di `CoreModule.php` lalu `php artisan siskedo:sync` — menu "Data Siswa" kini muncul di sidebar navigasi.

8. **Fix Tombol Batal di Form Siswa**: Menambahkan metode `cancel()` ke `SiswaForm` yang mereset form dan redirect ke `siswa.index`, serta mengganti `wire:click="$reset()"` menjadi `wire:click="cancel"` di view.

9. **Hapus Badge siswa.view dari Halaman**: Menghapus `<x-ui.badge color="brand">siswa.view</x-ui.badge>` dari halaman daftar siswa dan form siswa (`resources/views/livewire/siswa/*.blade.php`).

10. **Klarifikasi Menu `/siswa`**: Router `/siswa` terdaftar di menu **Daftar Siswa** (`siswa.index`, child dari root `Data Siswa`). Root `Data Siswa` juga memiliki `route=siswa.index` sebagai toggle/link utama. Struktur menu saat ini:
    - **Data Siswa** (root, `route=siswa.index`)
      - **Daftar Siswa** (`route=siswa.index`) ← `/siswa`
      - **Tambah Siswa** (`route=siswa.create`) ← `/siswa/create`
      - **Impor Dapodik** (tanpa route, aksi placeholder)
    - Diverifikasi via `php artisan siskedo:sync` + inspeksi DB `menus`.

### Belum Selesai (Fase 3 Lanjutan)

1. **Master data referensi** — tabel referensi sudah dibuat migrasinya, belum di-seed data awal (agama 01-07, dll.). Bisa dilakukan melalui `php artisan tinker` atau seeder nanti.

2. **Tombol delete di daftar siswa** — sudah ada di view but dengan konfirmasi hapus; bisa aktifkan jika dibutuhkan.

3. **Halaman detail/semua field** — tombol "Detail" di daftar sekarang mengarah ke form edit (sudah cukup untuk edit data).

4. **Integrasi menu ke buku induk/print** — belum dibuat template cetak khusus untuk siswa.

### Verifikasi Fase 2 & 3 Gabungan

- `php artisan siskedo:sync` → 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard` (HTTP 200).
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan) serta siswa.index kini terdaftar di sidebar.
- Layout sidebar telah diperbaiki agar tidak ada gap saat halaman discroll.
- Tombol Batal di form siswa berfungsi dengan benar (redirect ke daftar siswa).
- Badge `siswa.view` telah dihapus dari halaman utama/form siswa.
- **Transisi halaman livewire smooth**: Implementasi `wire:navigate` pada link sidebar (`nav-item.blade.php` dan `nav-link.blade.php`) dan progres bar NProgress di layout `app.blade.php` dengan warna brand SISKEDO hijau. Klik menu sidebar sekarang menampilkan bar hijau tipis di atas dan animasi fade 250ms saat berpindah halaman.
  - Link menu sidebar kini memakai `wire:navigate` (leaf + children) → Livewire client-side navigation + NProgress progress bar muncul → transisi halaman terasa smooth, bukan full reload.
  - Progress bar NProgress: warna di-set via CSS variable `--livewire-progress-bar-color: var(--color-brand-500, #22c55e)` di `:root` di layout.
  - **Fix dark mode hilang saat navigate**: Karena `wire:navigate` menukar DOM dan `<html>` baru tidak membawa class `dark`, listener bawaan Flux `livewire:navigated` akan memakai nilai `e.appearance` — yang **stale** (`'system'`) jika toggle hanya menulis ke `localStorage`. **Cara bener**: toggle must mengupdate `window.Flux.dark` agar listener Flux kembali menerapkan mode yang benar (`'dark'`/`'light'`, bukan `'system'`). Lihat `resources/views/components/ui/theme-toggle.blade.php` untuk implementasi lengkap.

### Sisa / Lanjutan (Fase 3 Lanjutan)

1. **Seeder data referensi** — isi tabel agama, pendidikan, pekerjaan, dll. dari acuan F-PD/Dapodik.

2. **CRUD lengkap Siswa** — form create/edit sudah berfungsi dengan validasi NIK (16 digit), No KK (16 digit), NISN (10 digit), semua field dari SPESIFIKASI-FIELD.md. 
   - **Tampilan komponen**: 
     - Field tanggal gunakan `type="date"` (Flux UI date picker native fallback).
     - Dropdown referensi (agama, pendidikan, pekerjaan, dll.) diisi dari seeder dan bisa diedit dari halaman admin.
   - **Indikator sukses/gagal**: Setiap akhir simpan, sistem menampilkan toast notification melalui session flash (`session()->flash('status', '...')`) yang terbaca di halaman dashboard/index oleh `x-ui.alert`. Untuk operasi di dalam form, dapat pakai `x-ui.alert` dengan type success/error.

3. **Impor Dapodik** dry-run & commit, normalisasi encoding/header.

4. **Modul Bantuan** (program, verifikasi, rekening masking) — sudah ada migrasi & model, perlu Livewire component & form.

5. **Modul Prestasi & Beasiswa** — sudah ada migrasi & model, perlu Livewire component & form.

6. **Implementasi alur "Layak PIP"** — service logic penghitung kelayakan berdasarkan penghasilan, kebutuhan khusus, dan status KIP.

7. **Laporan & Cetak** — laporan per-program, per-periode, cetak surat bantuan PDF via mPDF.

8. **Uji coba di shared hosting** — test fitur di Lingkungan target (shared hosting, path relatif aman, fallback bila symlink storage tidak bisa).

9. **Riwayat Kesehatan Siswa** — table `pengukuran_periodik` diperluas kolom semester, tahun_ajaran, created_by; Livewire component `BukuIndukShow` menambah tab Riwayat Kesehatan dengan: ringkasan total pemeriksaan, grafik tren tinggi/berat/lingkar kepala (via SVG inline), tabel riwayat per semester, form tambah/edit/hapus untuk operator/guru Super Admin (`kesehatan.manage`). Grafik menunjukkan status naik/turun/stagnan per metrik dari data terlama ke terbaru.

### 🔐 Audit Keamanan — Pengaturan Akun (Selesai)

**Tanggal:** 2026-12-04 (lokal, PHP 8.4.24 / Laragon)

**Ruang lingkup:** Halaman `Pengaturan > Akun Saya` (`/pengaturan/akun`), komponen `App\Livewire\Auth\AccountSettings`, controller `App\Http\Controllers\UserAvatarController`, model `User` (kolom baru), rute avatar, dan migrasi `audit_logs`.

#### Temuan & Perbaikan

| # | Temuan | Tingkat | Perbaikan / Status |
|---|--------|---------|-----------|
| 1 | Email bisa diubah tanpa konfirmasi kata sandi | Rendah | **Diterima sebagai risiko rendah** untuk konteks single-tenant + halaman hanya Super Admin (`users.manage`). Dicatat sebagai tindak lanjut jika ingin hardening: tambah field konfirmasi khusus saat email berubah. |
| 2 | Avatar bisa diakses user login lain (IDOR lemah pada show) | Sedang | `UserAvatarController@show` dibatasi: hanya pemilik (`$request->user()->id === $user->id`) atau `users.manage` |
| 3 | Tidak ada rate limit pada ubah kata sandi (brute force `currentPassword`) | Sedang | `updatePassword()` memakai `RateLimiter` key `account.password:{userId}`, 5 percobaan / 60 detik; `RateLimiter::clear` saat sukses |
| 4 | Migrasi user profile/audit_logs belum dijalankan di DB lokal | Blokir | Dijalankan via `php artisan migrate --force` (PHP 8.4.24). Dua file migrasi diperbaiki (tambah `use Migration/Blueprint/Schema`, hapus duplikat kolom `auditable_type` dan indeks ganda di `audit_logs`) |

#### Postur Keamanan yang Sudah Ada (diverifikasi)

- **RBAC**: Route `/pengaturan/akun` dibungkus `middleware('can:users.manage')` (Super Admin saja). Menu "Akun Saya" di sidebar terikat permission `users.manage`.
- **UUID route key**: `User::getRouteKeyName()` mengembalikan `uuid`; kolom `uuid` unique + backfill di migrasi. URL avatar memakai `{user:uuid}`.
- **Akses avatar privat**: Avatar disimpan di `storage/app/private/siskedo/avatars/` (disk `local`), disajikan lewat controller berotorisasi, bukan link publik langsung.
- **Validasi upload**: `image|max:2048|mimes:jpeg,png,jpg,webp`; file lama dihapus sebelum simpan baru.
- **Mass assignment**: `User::$fillable` hanya field yang memang boleh diubah; update sensitif (`password`, `avatar_path`) pakai `forceFill`.
- **Password**: diverifikasi dengan `Hash::check`, disimpan `Hash::make`; tidak ada plaintext di log; kolom `password` di `$hidden`.
- **Audit log**: `profile_updated`, `email_updated`, `avatar_updated`, `avatar_removed`, `password_updated` dicatat via `AuditLogger` (user_id, IP, user agent, old/new values). Tabel `audit_logs` dibuat.
- **CSRF/Session**: Livewire memakai proteksi CSRF bawaan; route di dalam grup `web`, `auth`, `EnsureInstalled`.
- **XSS**: Blade escaping default (`{{ }}`) untuk semua data user (nama, email, telepon, jabatan, alamat, role, permission).

#### Catatan / Tindak Lanjut (bukan blocker)

- **Konfirmasi password untuk ubah email**: saat ini field `currentPassword` dipakai ulang dari form keamanan; idealnya ada field konfirmasi khusus di form profil saat email diubah (UX). Fungsional sudah aman.
- **Invalidasi sesi lain setelah ganti password**: opsional untuk single-admin; pertimbangkan `Auth::logoutOtherDevices($currentPassword)` jika nanti multi-sesi.
- **Kebijakan password lebih kuat**: saat ini min 8 char; bisa ditambah `Password::defaults()`/kompleksitas di fase hardening.
- **Audit log PII**: `old_values/new_values` bisa berisi email/telepon; pastikan tabel audit hanya bisa dibaca role berwenang (`audit.view`) dan tidak diekspor sembarangan.
- **File avatar content-type**: `Storage::response` mengirim MIME dari file; sudah dibatasi upload mimes. Aman untuk konteks saat ini.

**Status:** ✅ Aman untuk dipakai (Super Admin). Lanjut ke pengujian fungsional di browser & deploy ke hosting.

### 📐 Aturan Desain: Flux UI Toast & Modal

- **Toast (indikator sukses/gagal)**: 
  - **Solusi Utama**: Gunakan komponen Flux `<flux:toast position="bottom-end" />` di layout `resources/views/layouts/app.blade.php` yang sudah dipersist dengan `@persist('toast')`.
  - **Cara Pemicu dari Livewire Component**: Gunakan `Flux::toast(text: 'pesan', variant: 'success', duration: 4000, position: 'bottom-end')` di method `mount()` atau `save()` di SiswaIndex.php atau SiswaForm.php.
  - **Alur Kerja**: Ketika form disimpan, `session()->flash('status', 'Data berhasil disimpan.')` disimpan, lalu `SiswaIndex::mount()` memicu `Flux::toast()` yang menampilkan toast di pojok **bawah kanan** (`bottom-end`).
  - **Variasi**: `variant: 'success'` (ijo), `variant: 'warning'` (kuning), `variant: 'danger'` (merah), `duration: 0` untuk toast permanen.
  - **Posisi**: `position: 'bottom-end'` (default, pojok kanan bawah), `position: 'top-end'` (pojok kiri atas), dll.
  - *Catatan*: Penempatan `flux:toast` hanya perlu sekali di layout, tidak perlu di setiap view Livewire.

- **Konfirmasi (hapus/aksi berisiko)**: 
  - **Wajib pakai Flux modal** (`flux:modal`) untuk semua konfirmasi aksi berisiko/destruktif (hapus, nonaktifkan permanen, dll.) — jangan gunakan `wire:confirm` browser native.
  - **Pola standar**:
    - Trigger: tombol aksi memanggil method Livewire (mis. `wire:click="delete({{ $id }})"`) yang set ID + buka modal via `$this->modal('nama-modal')->show()`.
    - Modal: `<flux:modal name="nama-modal">` dengan `<flux:heading>`, `<flux:text>`, `<flux:modal.close>` untuk Batal, dan `<flux:button variant="danger">` untuk aksi destruktif.
    - Konfirmasi: method `deleteConfirmed()` menutup modal `$this->modal('...')->close()`, validasi, eksekusi, audit log, lalu `Flux::toast(...)`.
  - **Tombol destruktif wajib `variant="danger"`** agar pengguna waspada.
  - Untuk modal dinamis dalam loop, gunakan nama unik: `:name="'delete-item-'.$item->id"`.
  - Flux modal adalah komponen **gratis** (tersedia di Flux free edition) — aman dipakai tanpa lisensi Pro.

---

**Catatan Penting:**
- Setiap akhir fase, ringkasan disimpan ke `docs/PROGRESS.md` (bisa otomatis kita tulis setelah fase selesai, tapi bisa juga manual).
- Pastikan `storage/app/installed.lock` ada sebelum mencoba login/dashboard.
- Login menggunakan akun Super Admin yang dibuat saat menjalankan `/install` atau yang sudah ada dari seeding.
- Komponen `x-ui.theme-toggle` menggunakan Alpine.js dan `localStorage` untuk menyimpan preferensi tema.
- Sidebar collapse mengubah lebar dari `lg:w-64` ke `lg:w-20` dan menyimpannya di localStorage.
- Semua perubahan desain (warna, radius, shadow) didefinisikan sebagai CSS variables di `resources/css/app.css`.
- Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut ≥8.4.1.

---

**Catatan Penting:**

- Pastikan `storage/app/installed.lock` ada sebelum mencoba login/dashboard
- Login menggunakan akun Super Admin yang dibuat saat menjalankan `/install` atau yang sudah ada dari seeding
- Komponen `x-ui.theme-toggle` menggunakan Alpine.js dan `localStorage` untuk menyimpan preferensi tema
- Sidebar collapse mengubah lebar dari `lg:w-64` ke `lg:w-20` dan menyimpannya di localStorage
- Semua perubahan desain (warna, radius, shadow) didefinisikan sebagai CSS variables di `resources/css/app.css`
- Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut ≥8.4.1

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

---

## Fase: Relayout Form Siswa + Data Orang Tua/Wali + UUID Route Key

**Status: Selesai**

### Selesai
- Form tambah/ubah siswa di-relayout menjadi **6 seksi** memakai `<x-ui.card>`: Data Pribadi, Alamat & Kontak, Tempat Tinggal & Transportasi, Riwayat & Kesejahteraan, Data Ayah/Ibu/Wali, Pendaftaran & Bantuan.
- Field baru ditambahkan: `no_registrasi_akta_lahir`, `nama_negara`, `lintang`, `bujur` (migrasi `2026_12_03_002316`).
- Section **Data Ayah/Ibu/Wali**: 3 slot (ayah/ibu/wali), masing-masing nama, NIK, tahun lahir, pendidikan, pekerjaan, penghasilan, masih hidup, keterangan. Model `OrangTuaWali` memakai cast `nik => encrypted` + hash SHA-256 di `booted()`.
- Validasi lengkap + ringkasan error di atas tombol aksi; tombol simpan punya spinner "Menyimpan..." dan `wire:loading` disable.
- Toast Flux (`Flux::toast(text, heading, duration, variant)`) untuk sukses simpan/batal.
- **UUID route key** untuk `siswa`: migrasi `2026_12_03_025815` (kolom `uuid` unique + backfill), `getRouteKeyName()` → `uuid`, generate di event `creating`. URL edit kini `/siswa/{uuid}/edit` (anti-enumerasi).
- Tombol debug "Test Toast" dihapus dari index (penyebab `MethodNotFoundException`).

### Keputusan
- UUID sebagai route key (bukan slug) karena data siswa sensitif; integer `id` tetap PK/FK internal.
- Pola UUID dicatat sebagai standar di `AGENTS.md` (bagian Privasi & keamanan) untuk modul berikutnya.
- Grouping form memakai `x-ui.card` (Flux free tidak punya `flux:tabs`/accordion).

### Sisa / Catatan
- Terapkan pola UUID yang sama ke modul sensitif lain saat dibangun (dokumen arsip, rekening, mutasi, bantuan).
- Integrasi field baru ke ekspor Excel/PDF Dapodik (`lintang`, `bujur`, `no_registrasi_akta_lahir`, data orang tua/wali) belum diverifikasi.
- Belum ada test Pest khusus form/route-binding UUID; disarankan ditambah saat fase test.
- Berkas debug ad-hoc di root (`check_*.php`, `test_*.py`) belum dibersihkan dari working tree (untracked, tidak ikut commit).
---

## Fase A: Fondasi Modul Buku Induk (Menu Terpisah)

**Status: Selesai**

### Selesai
- **Menu Buku Induk** ditambahkan di `CoreModule::menus()` (root menu sort 25, setelah Data Siswa) dan tersinkronkan ke database melalui `MenuSeeder`.
- **Route baru**: `buku-induk.index` (`/buku-induk`) dan `buku-induk.show` (`/buku-induk/{siswa:uuid}`).
- **Livewire Komponen**:
  - `BukuIndukIndex` - daftar siswa dengan filter status/agama + pencarian Nama/NISN/NIPD, kolom: Nama, NISN/NIPD, Agama, Status, aksi "Lihat Buku Induk".
  - `BukuIndukShow` - halaman detail profil satu siswa dengan seksi: Identitas Pribadi, Alamat & Kontak, Data Ayah/Ibu/Wali, Riwayat Rombel (placeholder), Riwayat Keaktifan, Kesehatan/Periodik, Prestasi, Beasiswa.
- **Foto profil**: kolom `foto_path` ditambahkan ke tabel `siswa` (migrasi `2026_12_03_032404`).
- **OrangTuaWali**: method `nikMasked()` untuk menampilkan NIK termasker (*****1234).
- **SiswaIndex**: tombol "Detail" dihapus; hanya tombol "Ubah" (edit identitas) yang tetap.
- **Trait `HasUuidRouteKey`** (`app/Models/Concerns/HasUuidRouteKey.php`) dibuat sebagai standar reusable; `Siswa` di-refactor memakainya.

---

## Fase B: Modul Data Akademik & Referensi

**Tanggal:** 2026-12-06

### Selesai

1. **Migrasi Database**
   - `2026_12_06_000001_create_tahun_ajaran_table.php` — tabel `tahun_ajaran` (id, `tahun_ajaran` unique string 10 format `2024/2025`, `keterangan` nullable text, `aktif` boolean default false, `tanggal_mulai`/`tanggal_selesai` nullable dates, timestamps).
   - `2026_12_06_000002_add_tahun_ajaran_to_pengukuran_periodik.php` — menambah `tahun_ajaran_id` FK ke tabel `pengukuran_periodik` (constrained ke `tahun_ajaran`, nullOnDelete).

2. **Model Eloquent**
   - `app/Models/TahunAjaran.php` — model baru dengan field `tahun_ajaran`, `semester_aktif`, `aktif`, `tanggal_mulai`, `tanggal_selesai`, `keterangan`. Relasi `HasMany` ke `PengukuranPeriodik` (via `tahun_ajaran_id`).
   - `app/Models/PengukuranPeriodik.php` — ditambahkan `tahun_ajaran_id` ke fillable, relasi `belongsTo` ke `TahunAjaran` (method `tahunAjaran()`).

3. **Seeder & Data Awal**
   - `database/seeders/AkademikSeeder.php` — seed data awal: `2023/2024`, `2024/2025`, `2025/2026` (aktif), `2026/2027`.
   - Terintegrasi ke `database/seeders/DatabaseSeeder::run()`.

4. **Livewire Components**
   - `app/Livewire/Referensi/Akademik.php` — CRUD lengkap: simpan, edit, activate/deactivate, delete. Validasi `regex:/^\d{4}\/\d{4}$/` untuk `tahun_ajaran`, unique per session (ignore editing id).
   - `resources/views/livewire/referensi/akademik.blade.php` — view komponen satu root `<div>` (gagal MultipleRootElementsDetectedException), Tailwind/Flux desain SISKEDO, ringkasan statistik, form tambah/edit, tabel daftar dengan aksi (aktifkan/tidak aktifkan/edit/hapus).
   - `app/Livewire/Referensi/ReferensiTable.php` — komponen generic untuk mengelola tabel referensi (agama, pendidikan, pekerjaan, dll.) dengan operasi CRUD, toggle aktif, validasi kode/label unik.
   - `resources/views/livewire/referensi/referensi-table.blade.php` — view generic menggunakan komponen `x-ui.*`.

5. **Core Module**
   - `app/Modules/Core/CoreModule.php` — menambah permission `tahun_ajaran.manage`, `referensi.manage`, `agama.manage`, `pendidikan.manage`, `pekerjaan.manage`, `penghasilan.manage`, `kebutuhan_khusus.manage`, `tempat_tinggal.manage`, `moda_transportasi.manage`, `alasan_layak_pip.manage`, `program_bantuan.manage`. Menambah submenu referensi: Akademik, Agama, Pendidikan, Pekerjaan, Penghasilan, Kebutuhan Khusus, Tempat Tinggal, Moda Transportasi, Alasan Layak PIP, Program Bantuan.

6. **Routes**
   - `routes/web.php` — grup `Route::middleware('can:referensi.manage')->group(...)` menambah 11 route: `referensi.akademik`, `referensi.agama`, `referensi.pendidikan`, `referensi.pekerjaan`, `referensi.penghasilan`, `referensi.kebutuhan_khusus`, `referensi.tempat_tinggal`, `referensi.moda_transportasi`, `referensi.alasan_layak_pip`, `referensi.program_bantuan`, dan `referensi.akademik` (CRUD tahun ajaran).

7. **Menu Status**
   - Setelah `php artisan siskedo:sync` dieksekusi, semua 11 submenu referensi menampilkan status "Tersedia" (active=1, route tersedia) di sidebar, bukan "Segera".

### Selesai (Integrasi Health Form ke FK)

1. **Integrasi health form ke FK `tahun_ajaran_id`** — `BukuIndukShow` sekarang memakai `$kesehatanTahunAjaranId` (int) dengan `<select wire:model="kesehatanTahunAjaranId">` yang diisi dari `TahunAjaran::orderBy('tahun_ajaran')->get()`. Validasi memakai `exists:tahun_ajaran,id`. Simpan mengisi `tahun_ajaran_id` dan menyinkronkan kolom string `tahun_ajaran`; form edit memetakan data legacy (string) ke FK yang cocok; form default memilih tahun ajaran aktif. Tabel riwayat menampilkan `$row->tahunAjaran?->tahun_ajaran` dengan fallback string. Konfirmasi hapus kesehatan kini memakai `<flux:modal name="hapus-kesehatan">` + `Flux::toast`. `php artisan view:clear` sukses.

### Selesai (Seeder Data Referensi & Menu Sidebar)

1. **Seeder data referensi** — `ReferenceSeeder` (agama 7, pendidikan 10, pekerjaan 14, penghasilan 7, kebutuhan khusus 18, tempat tinggal 6, moda transportasi 9, alasan layak PIP 9, program bantuan 5) dan `AkademikSeeder` (tahun ajaran 4) dieksekusi via `php artisan db:seed --class=DatabaseSeeder`. `tahun_ajaran` kini berisi 2023/2024–2026/2027.
2. **Menu "Tambah Siswa" dihapus dari sidebar** — entri `siswa.create` dihapus dari `CoreModule::menus()` (child Data Siswa) dan row `menus` dengan key `siswa.create` dihapus dari DB. Penambahan siswa tetap dapat dilakukan lewat tombol **Tambah** di halaman `/siswa`. `php artisan siskedo:sync` → 0 dibuat, 25 diperbarui.

### Belum Selesai (Pending)

1. **Uji coba di browser & shared hosting** — verifikasi fungsional seluruh alur setelah FK tahun ajaran dan penyederhanaan menu.

### Verifikasi

- `php artisan migrate --force` — migrasi berhasil (tabel terbuat, FK added).
- `php artisan siskedo:sync` → 34 permission + 26 menu tersinkron (idempotent).
- `php artisan cache:clear` + `view:clear` — cache invalidated.
- User Super Admin (`admin@siskedo.id`) dapat login dan menu **Referensi** > **Akademik** muncul di sidebar navigasi.
- Route `GET /referensi/akademik` merender Livewire component tanpa error `MultipleRootElementsDetectedException`.
- Setiap submenu referensi (`agama`, `pendidikan`, `pekerjaan`, dst) memiliki route dan bisa diakses; menampilkan badge "Aktif"/"Nonaktif" dan form CRUD.
- **Health form FK**: `BukuIndukShow` health table renders `$row->tahunAjaran?->tahun_ajaran`; Tambah/Edit modal pakai dropdown tahun ajaran dari `TahunAjaran`; validasi `exists:tahun_ajaran,id` diterapkan di `rulesKesehatan()`; hapus konfirmasi pakai `<flux:modal name="hapus-kesehatan">`.

---

### 📄 Perubahan di `docs/PROGRESS.md`:

- Bagian **Fase B: Modul Data Akademik & Referensi** baru menambahkan detail implementasi tahun ajaran, menu referensi, komponen Livewire, dan status verifikasi.

### Sisa / Lanjutan (Fase B Lanjutan)

1. **Integrasi health form ke FK `tahun_ajaran_id`** — mengganti input text tahun di form kesehatan dengan dropdown dari tabel `tahun_ajaran`.

2. **Seeder data referensi penuh** — isi tabel agama, pendidikan, pekerjaan, penghasilan, dll. dari acuan F-PD/Dapodik.

3. **Implementasi alur "Layak PIP"** — service logic penghitung kelayakan berdasarkan penghasilan, kebutuhan khusus, dan status KIP.

4. **Laporan & Cetak** — laporan per-program, per-periode, cetak surat bantuan PDF via mPDF.

5. **Uji coba di shared hosting** — test fitur di Lingkungan target (shared hosting, path relatif aman).

---

## Fase A: Fondasi Modul Buku Induk (Menu Terpisah)

**Status: Selesai** (tersalin dari sebelumnya, lihat di atas)

### Selesai
- (detailed items...)

### Sisa / Catatan (lanjut Fase B-D)
- (detailed items...)

### Keputusan
- Buku Induk sebagai menu terpisah (bukan aksi di dalam daftar Siswa) sesuai desain eksklusif SISKEDO.
- UUID sebagai route key mencegah enumerasi ID integer di URL; otorisasi Policy/RBAC tetap wajib.
- Foto_path menyimpan path relatif di storage privat; download melalui signed URL akan diimplementasikan di Fase C.
- Modul Rombel/tahun ajaran/kelas dipisahkan (master data) - di Buku Induk hanya menampilkan placeholder hingga modul dibuat.

### Sisa / Catatan (lanjut Fase B-D)
- **Fase B**: Riwayat Rombel/Kelas & Riwayat Keaktifan (tabel histori, CRUD di detail Buku Induk).
- **Fase C**: Arsip Dokumen kependudukan (Akta/KK) - menu terpisah "Arsip Dokumen", upload privat, integrasi di Buku IndukShow.
- **Fase D**: Template cetak PDF Buku Induk (DomPDF/mPDF).
- **Fase E**: Foto profil upload, timeline visual, indikator kelengkapan arsip.
- Test Pest untuk form/route-binding UUID dan komponen Buku Induk (disarankan fase selanjutnya).
- 16 file debug di root (`check_*.php`, `test_*.py`) tetap untracked, tidak ikut commit.
