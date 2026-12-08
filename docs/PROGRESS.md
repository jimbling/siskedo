# Fase 1b: Sistem Desain + Pustaka Komponen Internal âœ…

**Tanggal:** 2026-12-02  
**Target:** Fondasi visual + pustaka komponen `x-ui.*` + layout + auth + installer

---

## âœ… 1. Design Token & Visual (Opsi B â€“ Modern Minimal)

- `resources/css/app.css` berisi desain token SISKEDO:
  - **Palet:** hijau muda + gris soft (terang), charcoal + hijau (gelap)
  - **Font:** Poppins sebagai font khas
  - **Radius & Shadow:** `var(--radius-siskedo-sm/-md/-lg/-xl)` dan `var(--shadow-siskedo-soft/float)`
- Layout utama `resources/views/layouts/app.blade.php` dengan desain konsisten

## âœ… 2. Pustaka Komponen `x-ui.*` (Blade Components)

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

## âœ… 3. Tata Letak & Navigasi

- Layout `resources/views/layouts/app.blade.php`:
  - **Header guest:** Hero branding "SISKEDO", subtitle, tombol theme-toggle, link login
  - **Header auth:** Judul halaman, nama user + badge peran, tombol logout (form POST), theme-toggle, navigasi toggle sidebar
  - **Sidebar:** Dinamis via AlpineJS (`x-data`, `x-on`):
    - Width: `lg:w-64` (default) â†” `lg:w-20` (collapse)
    - Tombol toggle di header kiri (ikona panah)
    - Menyembunyikan label teks saat collapse; icon tetap terlihat
    - Footer logout menyembunyikan teks "Keluar" saat collapsed
    - Persist status ke `localStorage.getItem('siskedo.sidebar')`
  - **Footer:** Â© date + brand

## âœ… 4. Komponen Livewire

- `App\Livewire\Auth\Login.php` â€” Login dengan rate limiter (5 percobaan/IP, 60 detik kunci)
- `App\Livewire\Dashboard.php` â€” Dashboard dengan 4 `x-ui.stat-card`, timeline aktivitas, checklist kesiapan sistem
- `resources/views/livewire/auth/login.blade.php` â€” Form login desain SISKEDO
- `resources/views/livewire/dashboard.blade.php` â€” Halaman dashboard dengan grid kartu, timeline, checklist

## âœ… 5. Auth & RBAC

- Model `User` dilengkapi trait `HasRoles` Spatie
- 14 permission inti + role **Super Admin** sudah di-seed
- Middleware `EnsureInstalled` (terdaftar di `bootstrap/app.php`):
  - Jika `storage/app/installed.lock` tidak ada â†’ redirect ke `/install`
  - Jika sudah terinstal â†’ izinkan akses route terproteksi
- Rute: `/install` â†’ `/login` â†’ `/dashboard` â†’ `/logout`
- `/dashboard` hanya bisa diakses setelah login + sistem terinstall

## âœ… 6. Installer Flow

- `app/Http/Controllers/Install/InstallerController.php`:
  - **Index:** Cek persyaratan server (PHP version, ekstensi, writable path, APP_KEY)
  - **Store:** Buat user Super Admin, assign role, buat file `storage/app/installed.lock`, redirect ke login dengan pesan sukses
- `resources/views/install/index.blade.php` â€” Form input nama, email, password (+ konfirmasi) jika persyaratan terpenuhi; menampilkan daftar gagal jika belum

## âœ… 7. Build Asset

- `npm run build` menghasilkan `public/build/manifest.json`, `public/build/assets/app-*.css`, `app-*.js`
- Layout menggunakan `@vite(['resources/css/app.css', 'resources/js/app.js'])` untuk memuat asset

## âœ… 8. Struktur File Penting (Fase 1b)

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

## âœ… 9. Dependensi Sudah Terinstal

- `laravel/framework` v12.75.0
- `livewire/livewire` v4.4.10
- `livewire/flux` v2.22.0 (free: Button, Dropdown, Icon, Separator, Tooltip)
- `spatie/laravel-permission` v8.5.2

## ðŸ“‹ 10. Checklist Validasi Fase 1b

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

## âœ… 11. Git & Dokumentasi Desain (Baru)

- **Repo Git diinisialisasi** dengan commit awal: `Fase 1b: fondasi SISKEDO (layout, komponen x-ui, auth, installer, design system)`.
- **File `docs/DESIGN-SYSTEM.md` dibuat** sebagai Master Design SISKEDO. Referensi ini **WAJIB** dibaca sebelum menambah halaman baru.
- **Aturan privasi (.gitignore):**
  - File data nyata (`docs/*.xlsx`, `docs/*.pdf`, `docs/*.xls`) tidak di-commit.
  - `database/*.sqlite*` tidak di-commit.
  - `.env` dan `storage/app/installed.lock` tidak di-commit.
- **Validasi build & test:**
  - `npm run build` sukses â†’ `public/build/assets/app-*.css` & `app-*.js`.
  - `php artisan view:clear` sukses.
  - Livewire test `Login` & `Dashboard` OK (cek status 200).
- **Catatan kompatibilitas:** Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut â‰¥8.4.1.

## âœ… Fase 2 (Fondasi): Menu Dinamis & Registry Modul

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
1. Seluruh kondisi dikalkulasi di blok `@php` memakai `match()` (PHP 8) â€” tanpa `@switch`.
2. HTML anak (`$childrenHtml`) dirender sebagai string PHP sekali, output via `{!! $childrenHtml !!}` â€” tanpa `@foreach` di dalam komponen.
3. Body view murni `{{ }}` + Alpine `x-show`; hanya **dua** `@if...@endif` terpisah di bagian akhir (tanpa `@else`) untuk dua cabang render, sehingga `endif` seimbang saat dibungkus Livewire.
4. Ikon SVG disimpan sebagai string `$iconSvg` yang sudah dikalkulasi, output `{!! $iconSvg !!}`.

**Validasi:** `php artisan view:clear` + `view:cache` sukses; `GET /dashboard` â†’ **HTTP 200**.

### Verifikasi Fase 2
- `php artisan siskedo:sync` â†’ 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard`.
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan).

### Fix: ParseError pada `/dashboard` (Livewire + Blade @switch)

**Masalah:** `GET /dashboard` 500 dengan `ParseError: syntax error, unexpected end of file` di `resources/views/components/ui/nav-item.blade.php:161`.

**Penyebab:** Komponen `nav-item.blade.php` memakai Blade `@switch`/`@case`/`@break`/`@endswitch` **di dalam** blok `@if`/`@else`/`@endif`. Compiler `ExtendBlade` milik Livewire membungkus tiap kontrol-arus Blade dengan cek `isRenderingLivewireComponent()` + `<?php endif; ?>`, sehingga struktur bersarang menghasilkan **duplikasi `endif`** yang memicu error sintaks.

**Perbaikan:**
1. Seluruh kondisi dikalkulasi di blok `@php` memakai `match()` (PHP 8) â€” tanpa `@switch`.
2. HTML anak (`$childrenHtml`) dirender sebagai string PHP sekali, output via `{!! $childrenHtml !!}` â€” tanpa `@foreach` di dalam komponen.
3. Body view murni `{{ }}` + Alpine `x-show`; hanya **dua** `@if...@endif` terpisah di bagian akhir (tanpa `@else`) untuk dua cabang render, sehingga `endif` seimbang saat dibungkus Livewire.
4. Ikon SVG disimpan sebagai string `$iconSvg` yang sudah dikalkulasi, output `{!! $iconSvg !!}`.

**Validasi:** `php artisan view:clear` + `view:cache` sukses; `GET /dashboard` â†’ **HTTP 200**.

### Verifikasi Fase 2
- `php artisan siskedo:sync` â†’ 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard`.
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan).

### Sisa / Lanjutan (Fase 3)

**Sudah Dikerjakan (Fase 3 â€” Fondasi Data):**

1. **Migrasi Database** â€” 3 file migrasi baru:
   - `2026_12_02_140000_create_reference_tables.php` â€” 9 tabel referensi (agama, pendidikan, pekerjaan, penghasilan_rangkaian, kebutuhan_khusus, tempat_tinggal, moda_transportasi, alasan_layak_pip, program_bantuan) dengan struktur seragam `kode`, `label`, `alias`, `sort`, `is_active`.
   - `2026_12_02_140100_create_siswa_table.php` â€” tabel `siswa` lengkap field inti (NIK, No. KK, nisn, nis, nama, jeniskelamin, agama, alamat, kontak, pendaftaran, status, soft delete, hash NIK/No KK untuk pencarian/cek duplikat).
   - `2026_12_02_140200_create_siswa_detail_tables.php` â€” 5 tabel relasi/histori: `orang_tua_wali`, `pengukuran_periodik`, `prestasi`, `beasiswa`, `kesejahteraan`, `rekening_bank`.

2. **Model Eloquent** (15 file baru):
   - `Agama`, `Pendidikan`, `Pekerjaan`, `PenghasilanRangkaian`, `KebutuhanKhusus`, `ProgramBantuan`, `TempatTinggal`, `ModaTransportasi`, `AlasanLayakPip` â€” tabel referensi sederhana.
   - `Siswa` â€” model inti dengan cast `encrypted` untuk `nik`/`no_kk`, hash SHA-256 columns `nik_hash`/`no_kk_hash`, scope `aktif` & `cari`, mutator `nikMasked()`/`noKkMasked()`, relasi ke agama, orangTuaWali, pengukuranPeriodik, prestasi, beasiswa, kesejahteraan, rekeningBank, kebutuhanKhusus (BelongsToMany).
   - `OrangTuaWali` â€” ayah/ibu/wali satu tabel dengan kolom `hubungan`.
   - `PengukuranPeriodik`, `Prestasi`, `Beasiswa`, `Kesejahteraan`, `RekeningBank` â€” tabel histori per siswa.

3. **Livewire Components** (2 component + 2 view):
   - `SiswaIndex` â€” halaman daftar siswa dengan search, filter status/agama, pagination 15 per halaman.
   - `SiswaForm` â€” form create/edit dengan validasi NIK (16 digit), No KK (16 digit), NISN (10 digit), semua field dari SPESIFIKASI-FIELD.md.
   - Views: `resources/views/livewire/siswa/siswa-index.blade.php`, `siswa-form.blade.php`.

4. **Routes** (routes/web.php):
   - `GET /siswa` â†’ daftar siswa.
   - `GET /siswa/create` â†’ form create.
   - `GET /siswa/{siswa}/edit` â†’ form edit.
   - `POST /siswa/{siswa}` â†’ update.
   - `DELETE /siswa/{siswa}` â†’ soft delete.

5. **Verifikasi**: `GET /dashboard` â†’ HTTP 200; `GET /siswa` â†’ HTTP 200; `php artisan siskedo:sync` â†’ 15 permission + 12 menu tersinkron.

6. **Fix Layout Sidebar Gap**: Added `sticky top-0 overflow-y-auto` ke class sidebar di `resources/views/layouts/app.blade.php` â€” sidebar tetap menempel di atas saat discroll, overflow otomatis jika konten di luar viewport.

7. **Fix Menu Siswa di Sidebar**: Menambahkan `'route' => 'siswa.index'` ke definisi `siswa` di `CoreModule.php` lalu `php artisan siskedo:sync` â€” menu "Data Siswa" kini muncul di sidebar navigasi.

8. **Fix Tombol Batal di Form Siswa**: Menambahkan metode `cancel()` ke `SiswaForm` yang mereset form dan redirect ke `siswa.index`, serta mengganti `wire:click="$reset()"` menjadi `wire:click="cancel"` di view.

9. **Hapus Badge siswa.view dari Halaman**: Menghapus `<x-ui.badge color="brand">siswa.view</x-ui.badge>` dari halaman daftar siswa dan form siswa (`resources/views/livewire/siswa/*.blade.php`).

10. **Klarifikasi Menu `/siswa`**: Router `/siswa` terdaftar di menu **Daftar Siswa** (`siswa.index`, child dari root `Data Siswa`). Root `Data Siswa` juga memiliki `route=siswa.index` sebagai toggle/link utama. Struktur menu saat ini:
    - **Data Siswa** (root, `route=siswa.index`)
      - **Daftar Siswa** (`route=siswa.index`) â† `/siswa`
      - **Tambah Siswa** (`route=siswa.create`) â† `/siswa/create`
      - **Impor Dapodik** (tanpa route, aksi placeholder)
    - Diverifikasi via `php artisan siskedo:sync` + inspeksi DB `menus`.

### Belum Selesai (Fase 3 Lanjutan)

1. **Master data referensi** â€” tabel referensi sudah dibuat migrasinya, belum di-seed data awal (agama 01-07, dll.). Bisa dilakukan melalui `php artisan tinker` atau seeder nanti.

2. **Tombol delete di daftar siswa** â€” sudah ada di view but dengan konfirmasi hapus; bisa aktifkan jika dibutuhkan.

3. **Halaman detail/semua field** â€” tombol "Detail" di daftar sekarang mengarah ke form edit (sudah cukup untuk edit data).

4. **Integrasi menu ke buku induk/print** â€” belum dibuat template cetak khusus untuk siswa.

### Verifikasi Fase 2 & 3 Gabungan

- `php artisan siskedo:sync` â†’ 15 permission + 12 menu tersinkron (idempotent).
- Akun `admin@siskedo.id` (Super Admin) dapat login dan membuka `/dashboard` (HTTP 200).
- Menu tree dari `Menu::treeFor($user)` menampilkan 5 root menu + children (Data Siswa, Bantuan, Referensi, Pengaturan) serta siswa.index kini terdaftar di sidebar.
- Layout sidebar telah diperbaiki agar tidak ada gap saat halaman discroll.
- Tombol Batal di form siswa berfungsi dengan benar (redirect ke daftar siswa).
- Badge `siswa.view` telah dihapus dari halaman utama/form siswa.
- **Transisi halaman livewire smooth**: Implementasi `wire:navigate` pada link sidebar (`nav-item.blade.php` dan `nav-link.blade.php`) dan progres bar NProgress di layout `app.blade.php` dengan warna brand SISKEDO hijau. Klik menu sidebar sekarang menampilkan bar hijau tipis di atas dan animasi fade 250ms saat berpindah halaman.
  - Link menu sidebar kini memakai `wire:navigate` (leaf + children) â†’ Livewire client-side navigation + NProgress progress bar muncul â†’ transisi halaman terasa smooth, bukan full reload.
  - Progress bar NProgress: warna di-set via CSS variable `--livewire-progress-bar-color: var(--color-brand-500, #22c55e)` di `:root` di layout.
  - **Fix dark mode hilang saat navigate**: Karena `wire:navigate` menukar DOM dan `<html>` baru tidak membawa class `dark`, listener bawaan Flux `livewire:navigated` akan memakai nilai `e.appearance` â€” yang **stale** (`'system'`) jika toggle hanya menulis ke `localStorage`. **Cara bener**: toggle must mengupdate `window.Flux.dark` agar listener Flux kembali menerapkan mode yang benar (`'dark'`/`'light'`, bukan `'system'`). Lihat `resources/views/components/ui/theme-toggle.blade.php` untuk implementasi lengkap.

### Sisa / Lanjutan (Fase 3 Lanjutan)

1. **Seeder data referensi** â€” isi tabel agama, pendidikan, pekerjaan, dll. dari acuan F-PD/Dapodik.

2. **CRUD lengkap Siswa** â€” form create/edit sudah berfungsi dengan validasi NIK (16 digit), No KK (16 digit), NISN (10 digit), semua field dari SPESIFIKASI-FIELD.md. 
   - **Tampilan komponen**: 
     - Field tanggal gunakan `type="date"` (Flux UI date picker native fallback).
     - Dropdown referensi (agama, pendidikan, pekerjaan, dll.) diisi dari seeder dan bisa diedit dari halaman admin.
   - **Indikator sukses/gagal**: Setiap akhir simpan, sistem menampilkan toast notification melalui session flash (`session()->flash('status', '...')`) yang terbaca di halaman dashboard/index oleh `x-ui.alert`. Untuk operasi di dalam form, dapat pakai `x-ui.alert` dengan type success/error.

3. **Impor Dapodik** dry-run & commit, normalisasi encoding/header.

4. **Modul Bantuan** (program, verifikasi, rekening masking) â€” sudah ada migrasi & model, perlu Livewire component & form.

5. **Modul Prestasi & Beasiswa** â€” sudah ada migrasi & model, perlu Livewire component & form.

6. **Implementasi alur "Layak PIP"** â€” service logic penghitung kelayakan berdasarkan penghasilan, kebutuhan khusus, dan status KIP.

7. **Laporan & Cetak** â€” laporan per-program, per-periode, cetak surat bantuan PDF via mPDF.

8. **Uji coba di shared hosting** â€” test fitur di Lingkungan target (shared hosting, path relatif aman, fallback bila symlink storage tidak bisa).

9. **Riwayat Kesehatan Siswa** â€” table `pengukuran_periodik` diperluas kolom semester, tahun_ajaran, created_by; Livewire component `BukuIndukShow` menambah tab Riwayat Kesehatan dengan: ringkasan total pemeriksaan, grafik tren tinggi/berat/lingkar kepala (via SVG inline), tabel riwayat per semester, form tambah/edit/hapus untuk operator/guru Super Admin (`kesehatan.manage`). Grafik menunjukkan status naik/turun/stagnan per metrik dari data terlama ke terbaru.

### ðŸ” Audit Keamanan â€” Pengaturan Akun (Selesai)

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

**Status:** âœ… Aman untuk dipakai (Super Admin). Lanjut ke pengujian fungsional di browser & deploy ke hosting.

### ðŸ“ Aturan Desain: Flux UI Toast & Modal

- **Toast (indikator sukses/gagal)**: 
  - **Solusi Utama**: Gunakan komponen Flux `<flux:toast position="bottom-end" />` di layout `resources/views/layouts/app.blade.php` yang sudah dipersist dengan `@persist('toast')`.
  - **Cara Pemicu dari Livewire Component**: Gunakan `Flux::toast(text: 'pesan', variant: 'success', duration: 4000, position: 'bottom-end')` di method `mount()` atau `save()` di SiswaIndex.php atau SiswaForm.php.
  - **Alur Kerja**: Ketika form disimpan, `session()->flash('status', 'Data berhasil disimpan.')` disimpan, lalu `SiswaIndex::mount()` memicu `Flux::toast()` yang menampilkan toast di pojok **bawah kanan** (`bottom-end`).
  - **Variasi**: `variant: 'success'` (ijo), `variant: 'warning'` (kuning), `variant: 'danger'` (merah), `duration: 0` untuk toast permanen.
  - **Posisi**: `position: 'bottom-end'` (default, pojok kanan bawah), `position: 'top-end'` (pojok kiri atas), dll.
  - *Catatan*: Penempatan `flux:toast` hanya perlu sekali di layout, tidak perlu di setiap view Livewire.

- **Konfirmasi (hapus/aksi berisiko)**: 
  - **Wajib pakai Flux modal** (`flux:modal`) untuk semua konfirmasi aksi berisiko/destruktif (hapus, nonaktifkan permanen, dll.) â€” jangan gunakan `wire:confirm` browser native.
  - **Pola standar**:
    - Trigger: tombol aksi memanggil method Livewire (mis. `wire:click="delete({{ $id }})"`) yang set ID + buka modal via `$this->modal('nama-modal')->show()`.
    - Modal: `<flux:modal name="nama-modal">` dengan `<flux:heading>`, `<flux:text>`, `<flux:modal.close>` untuk Batal, dan `<flux:button variant="danger">` untuk aksi destruktif.
    - Konfirmasi: method `deleteConfirmed()` menutup modal `$this->modal('...')->close()`, validasi, eksekusi, audit log, lalu `Flux::toast(...)`.
  - **Tombol destruktif wajib `variant="danger"`** agar pengguna waspada.
  - Untuk modal dinamis dalam loop, gunakan nama unik: `:name="'delete-item-'.$item->id"`.
  - Flux modal adalah komponen **gratis** (tersedia di Flux free edition) â€” aman dipakai tanpa lisensi Pro.

---

**Catatan Penting:**
- Setiap akhir fase, ringkasan disimpan ke `docs/PROGRESS.md` (bisa otomatis kita tulis setelah fase selesai, tapi bisa juga manual).
- Pastikan `storage/app/installed.lock` ada sebelum mencoba login/dashboard.
- Login menggunakan akun Super Admin yang dibuat saat menjalankan `/install` atau yang sudah ada dari seeding.
- Komponen `x-ui.theme-toggle` menggunakan Alpine.js dan `localStorage` untuk menyimpan preferensi tema.
- Sidebar collapse mengubah lebar dari `lg:w-64` ke `lg:w-20` dan menyimpannya di localStorage.
- Semua perubahan desain (warna, radius, shadow) didefinisikan sebagai CSS variables di `resources/css/app.css`.
- Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut â‰¥8.4.1.

---

**Catatan Penting:**

- Pastikan `storage/app/installed.lock` ada sebelum mencoba login/dashboard
- Login menggunakan akun Super Admin yang dibuat saat menjalankan `/install` atau yang sudah ada dari seeding
- Komponen `x-ui.theme-toggle` menggunakan Alpine.js dan `localStorage` untuk menyimpan preferensi tema
- Sidebar collapse mengubah lebar dari `lg:w-64` ke `lg:w-20` dan menyimpannya di localStorage
- Semua perubahan desain (warna, radius, shadow) didefinisikan sebagai CSS variables di `resources/css/app.css`
- Pastikan menjalankan perintah artisan dengan PHP 8.4 (path bin PHP 8.4.24 dari Laragon), bukan PHP default 8.2, karena `composer.lock` menuntut â‰¥8.4.1

---

## ðŸ“¦ Status Kode yang Dihasilkan (Ringkas)

- `docs/PROGRESS.md` â€” Ringkasan Fase 1b (file ini)
- `docs/PLAN.md` â€” Rencana lengkap FASE 0 (sudah dibuat sebelumnya)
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
- **UUID route key** untuk `siswa`: migrasi `2026_12_03_025815` (kolom `uuid` unique + backfill), `getRouteKeyName()` â†’ `uuid`, generate di event `creating`. URL edit kini `/siswa/{uuid}/edit` (anti-enumerasi).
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
   - `2026_12_06_000001_create_tahun_ajaran_table.php` â€” tabel `tahun_ajaran` (id, `tahun_ajaran` unique string 10 format `2024/2025`, `keterangan` nullable text, `aktif` boolean default false, `tanggal_mulai`/`tanggal_selesai` nullable dates, timestamps).
   - `2026_12_06_000002_add_tahun_ajaran_to_pengukuran_periodik.php` â€” menambah `tahun_ajaran_id` FK ke tabel `pengukuran_periodik` (constrained ke `tahun_ajaran`, nullOnDelete).

2. **Model Eloquent**
   - `app/Models/TahunAjaran.php` â€” model baru dengan field `tahun_ajaran`, `semester_aktif`, `aktif`, `tanggal_mulai`, `tanggal_selesai`, `keterangan`. Relasi `HasMany` ke `PengukuranPeriodik` (via `tahun_ajaran_id`).
   - `app/Models/PengukuranPeriodik.php` â€” ditambahkan `tahun_ajaran_id` ke fillable, relasi `belongsTo` ke `TahunAjaran` (method `tahunAjaran()`).

3. **Seeder & Data Awal**
   - `database/seeders/AkademikSeeder.php` â€” seed data awal: `2023/2024`, `2024/2025`, `2025/2026` (aktif), `2026/2027`.
   - Terintegrasi ke `database/seeders/DatabaseSeeder::run()`.

4. **Livewire Components**
   - `app/Livewire/Referensi/Akademik.php` â€” CRUD lengkap: simpan, edit, activate/deactivate, delete. Validasi `regex:/^\d{4}\/\d{4}$/` untuk `tahun_ajaran`, unique per session (ignore editing id).
   - `resources/views/livewire/referensi/akademik.blade.php` â€” view komponen satu root `<div>` (gagal MultipleRootElementsDetectedException), Tailwind/Flux desain SISKEDO, ringkasan statistik, form tambah/edit, tabel daftar dengan aksi (aktifkan/tidak aktifkan/edit/hapus).
   - `app/Livewire/Referensi/ReferensiTable.php` â€” komponen generic untuk mengelola tabel referensi (agama, pendidikan, pekerjaan, dll.) dengan operasi CRUD, toggle aktif, validasi kode/label unik.
   - `resources/views/livewire/referensi/referensi-table.blade.php` â€” view generic menggunakan komponen `x-ui.*`.

5. **Core Module**
   - `app/Modules/Core/CoreModule.php` â€” menambah permission `tahun_ajaran.manage`, `referensi.manage`, `agama.manage`, `pendidikan.manage`, `pekerjaan.manage`, `penghasilan.manage`, `kebutuhan_khusus.manage`, `tempat_tinggal.manage`, `moda_transportasi.manage`, `alasan_layak_pip.manage`, `program_bantuan.manage`. Menambah submenu referensi: Akademik, Agama, Pendidikan, Pekerjaan, Penghasilan, Kebutuhan Khusus, Tempat Tinggal, Moda Transportasi, Alasan Layak PIP, Program Bantuan.

6. **Routes**
   - `routes/web.php` â€” grup `Route::middleware('can:referensi.manage')->group(...)` menambah 11 route: `referensi.akademik`, `referensi.agama`, `referensi.pendidikan`, `referensi.pekerjaan`, `referensi.penghasilan`, `referensi.kebutuhan_khusus`, `referensi.tempat_tinggal`, `referensi.moda_transportasi`, `referensi.alasan_layak_pip`, `referensi.program_bantuan`, dan `referensi.akademik` (CRUD tahun ajaran).

7. **Menu Status**
   - Setelah `php artisan siskedo:sync` dieksekusi, semua 11 submenu referensi menampilkan status "Tersedia" (active=1, route tersedia) di sidebar, bukan "Segera".

### Selesai (Integrasi Health Form ke FK)

1. **Integrasi health form ke FK `tahun_ajaran_id`** â€” `BukuIndukShow` sekarang memakai `$kesehatanTahunAjaranId` (int) dengan `<select wire:model="kesehatanTahunAjaranId">` yang diisi dari `TahunAjaran::orderBy('tahun_ajaran')->get()`. Validasi memakai `exists:tahun_ajaran,id`. Simpan mengisi `tahun_ajaran_id` dan menyinkronkan kolom string `tahun_ajaran`; form edit memetakan data legacy (string) ke FK yang cocok; form default memilih tahun ajaran aktif. Tabel riwayat menampilkan `$row->tahunAjaran?->tahun_ajaran` dengan fallback string. Konfirmasi hapus kesehatan kini memakai `<flux:modal name="hapus-kesehatan">` + `Flux::toast`. `php artisan view:clear` sukses.

### Selesai (Seeder Data Referensi & Menu Sidebar)

1. **Seeder data referensi** â€” `ReferenceSeeder` (agama 7, pendidikan 10, pekerjaan 14, penghasilan 7, kebutuhan khusus 18, tempat tinggal 6, moda transportasi 9, alasan layak PIP 9, program bantuan 5) dan `AkademikSeeder` (tahun ajaran 4) dieksekusi via `php artisan db:seed --class=DatabaseSeeder`. `tahun_ajaran` kini berisi 2023/2024â€“2026/2027.
2. **Menu "Tambah Siswa" dihapus dari sidebar** â€” entri `siswa.create` dihapus dari `CoreModule::menus()` (child Data Siswa) dan row `menus` dengan key `siswa.create` dihapus dari DB. Penambahan siswa tetap dapat dilakukan lewat tombol **Tambah** di halaman `/siswa`. `php artisan siskedo:sync` â†’ 0 dibuat, 25 diperbarui.

### Belum Selesai (Pending)

1. **Uji coba di browser & shared hosting** â€” verifikasi fungsional seluruh alur setelah FK tahun ajaran dan penyederhanaan menu.

### Verifikasi

- `php artisan migrate --force` â€” migrasi berhasil (tabel terbuat, FK added).
- `php artisan siskedo:sync` â†’ 34 permission + 26 menu tersinkron (idempotent).
- `php artisan cache:clear` + `view:clear` â€” cache invalidated.
- User Super Admin (`admin@siskedo.id`) dapat login dan menu **Referensi** > **Akademik** muncul di sidebar navigasi.
- Route `GET /referensi/akademik` merender Livewire component tanpa error `MultipleRootElementsDetectedException`.
- Setiap submenu referensi (`agama`, `pendidikan`, `pekerjaan`, dst) memiliki route dan bisa diakses; menampilkan badge "Aktif"/"Nonaktif" dan form CRUD.
- **Health form FK**: `BukuIndukShow` health table renders `$row->tahunAjaran?->tahun_ajaran`; Tambah/Edit modal pakai dropdown tahun ajaran dari `TahunAjaran`; validasi `exists:tahun_ajaran,id` diterapkan di `rulesKesehatan()`; hapus konfirmasi pakai `<flux:modal name="hapus-kesehatan">`.

---

### ðŸ“„ Perubahan di `docs/PROGRESS.md`:

- Bagian **Fase B: Modul Data Akademik & Referensi** baru menambahkan detail implementasi tahun ajaran, menu referensi, komponen Livewire, dan status verifikasi.

### Sisa / Lanjutan (Fase B Lanjutan)

1. **Integrasi health form ke FK `tahun_ajaran_id`** â€” mengganti input text tahun di form kesehatan dengan dropdown dari tabel `tahun_ajaran`.

2. **Seeder data referensi penuh** â€” isi tabel agama, pendidikan, pekerjaan, penghasilan, dll. dari acuan F-PD/Dapodik.

3. **Implementasi alur "Layak PIP"** â€” service logic penghitung kelayakan berdasarkan penghasilan, kebutuhan khusus, dan status KIP.

4. **Laporan & Cetak** â€” laporan per-program, per-periode, cetak surat bantuan PDF via mPDF.

5. **Uji coba di shared hosting** â€” test fitur di Lingkungan target (shared hosting, path relatif aman).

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

---

## Fase 3: Backup & Restore Database (Selesai)

**Tanggal:** 2026-12-08  
**Target:** Modul backup & restore di `/pengaturan/backup` (pure PHP PDO + ZipArchive, tanpa exec/shell_exec)

### Selesai

1. **Migrasi & Model**
   - `database/migrations/2026_12_08_000001_create_backup_tables.php` â€” tabel `backup_logs` + `settings`.
   - `app/Models/BackupLog.php` â€” kolom `uuid` unique (route key), `disk_path`, `size_bytes`, `steps` (array), `payload` (array), `error_message`, `finished_at`; method `appendStep`, `finish`, `statusLabel`, `statusColor`, `getRouteKeyName` â†’ `uuid`.
   - `app/Models/Settings.php` â€” static `get` / `put` keyâ€“value (untuk `backup.retention_days`).

2. **Service** â€” `app/Services/BackupService.php`
   - **SQLite**: `VACUUM INTO` dump â†’ ZIP `dump.sqlite` + `manifest.json` (checksum SHA-256) â†’ selesai dalam satu request.
   - **MySQL**: inisialisasi payload di `run()`, lanjut via `processStep()` polling per tabel (struktur + data chunk 500 baris) sampai ZIP `dump.sql` dibuat.
   - **Restore**: validasi integritas ZIP â†’ manifest â†’ checksum SHA-256 â†’ driver cocok â†’ `executeRestore`; `SET FOREIGN_KEY_CHECKS=0` untuk MySQL; SQLite copy snapshot ke `database.sqlite` (+ hapus `-wal`/`-shm`).
   - **Prune**: hapus ZIP di atas retensi (default 30 hari) + bersihkan log lama.

3. **Livewire** â€” `app/Livewire/Settings/Backup.php`
   - Form retensi (min 1, max 365), tombol **Backup Sekarang** / **Restore dari File** / **Bersihkan > 30 hari**.
   - Modal `<flux:modal name="restore-backup">` (existing / external) + `<flux:modal name="hapus-backup">` (konfirmasi hapus).
   - Restore external: unggah file `.zip`/`.sql`/`.sqlite` (max 1 GB, validasi ekstensi via closure) + password admin (`Hash::check`).
   - `runPrune` + `saveRetention` menyimpan ke tabel `settings`.
   - Toast via `Flux::toast()`; audit log via `AuditLogger::record('backup.started|completed|failed|restored|deleted|pruned', ...)`.

4. **View** â€” `resources/views/livewire/settings/backup.blade.php`
   - Desain SISKEDO: `x-ui.page-header`, `x-ui.card`, `x-ui.badge`, status & progress area dengan `wire:poll.2s="processStep"` saat `isRunning`.
   - Riwayat backup (15 entri terakhir) dengan tombol Unduh / Restore / Hapus.

5. **Routes** â€” `routes/web.php`
   - `GET /pengaturan/backup` â†’ `App\Livewire\Settings\Backup` (`settings.backup`).
   - `GET /pengaturan/backup/download/{uuid}` â†’ `App\Http\Controllers\BackupDownloadController` (`backup.download`).
   - Keduanya dalam grup `Route::middleware('can:backup.manage')`.

6. **Controller** â€” `app/Http\Controllers\BackupDownloadController@download`
   - Cari `BackupLog` by `uuid`, cek `auth()->user()->can('backup.manage')`, stream download dari disk `local` (`storage/app/private/siskedo/backups/`).

7. **Console** â€” `app\Console\Commands\BackupPruneCommand` (`siskedo:backup-prune`)
   - `routes/console.php`: `Schedule::command('siskedo:backup-prune')->dailyAt('02:00');` + backup bulanan via `Schedule::call(...)` jam 02:30.

8. **Menu & Sinkronisasi** â€” `app/Modules/Core/CoreModule.php`
   - Child `pengaturan.backup` (sort 30, icon `download`, permission `backup.manage`).
   - `php artisan siskedo:sync` â†’ menu baru tersinkron (1 dibuat, 25 diperbarui, 34 permission).

### Keputusan

- Backup disimpan di `storage/app/private/siskedo/backups/` (private disk, bukan publik).
- Restore SQLite tidak memerlukan koneksi aktif: file lama di-rename `database.sqlite.old_*`, salinan di-`copy`, lalu `VACUUM` dijalankan (aman di Windows).
- Manifest + checksum SHA-256 wajib untuk file ZIP eksternal; driver manifest harus sama dengan driver DB aktif (SQLite â†” SQLite, MySQL â†” MySQL/MariaDB).
- Prune otomatis per hari jam 02:00 via scheduler hosting; backup bulanan dijadwal via `Schedule::call(...)->monthly()->at('02:30')`.
- `backup.manage` permission sudah ada; route download wajib memverifikasi permission di controller untuk defensif tambahan.

### Verifikasi UI & Perbaikan Bug (2026-12-04, SQLite/Laragon)

**Checklist uji browser (semua lulus, belum ditemukan bug):**

| # | Fitur | Hasil |
|---|-------|-------|
| 1 | Backup Sekarang (progress live) | âœ… Lulus â€” ZIP + `manifest.json` + checksum SHA-256 terbentuk |
| 2 | Unduh backup | âœ… Lulus â€” lewat `/pengaturan/backup/download/{uuid}` berotorisasi |
| 3 | Restore dari riwayat UI | âœ… Lulus â€” password salah ditolak, password benar memulihkan data |
| 4 | Restore upload `.zip` | âœ… Lulus â€” validasi ekstensi/integritas/manifest/checksum/driver |
| 5 | Hapus manual | âœ… Lulus â€” konfirmasi `<flux:modal>`, file + log terkait terhapus |
| 6 | Auto hapus (prune) | âœ… Lulus via `php artisan siskedo:backup-prune` + scheduler harian 02:00 |

- Data uji: siswa ID 1 (`Intan Pariwara Upa99`, NISN `1231213123`, UUID `6a34fe54-db5e-4d45-b060-ee155eb49401`) dihapus lalu pulih dua kali (history + upload ZIP); total 3 siswa aktif setelah restore.
- Waktu tampilan memakai `Asia/Jakarta` (`config/app.php` â†’ `env('APP_TIMEZONE','Asia/Jakarta')`, `.env`/`.env.example` diperbarui).

**Bug yang ditemukan saat uji & diperbaiki:**

1. **`MultipleRootElementsDetectedException`** â€” modal diletakkan di dalam satu root `<div>` di `backup.blade.php`.
2. **`TypeError` pada download** â€” `BackupDownloadController::download()` mengembalikan `\Symfony\Component\HttpFoundation\Response`.
3. **Judul halaman `&amp;`** â€” diperbaiki di view.
4. **Error 500 upload ZIP**: `Call to undefined method BackupService::repairRestoredLogs()` â€” method dipanggil di tiga jalur restore tapi definisinya gagal ditambahkan. Sekarang ditambahkan (private) dan dipanggil setelah `executeRestore`/`restoreSqliteFile`. Log `running` hasil snapshot lama diperbaiki: `success` + `filename`/`disk_path`/`size_bytes` jika file ZIP ada, otherwise `failed` dengan pesan `Proses terputus karena restore database`.
5. **Status "Gagal" + toast "Berhasil"** â€” stale log (id=8, uuid `35cd2252-â€¦`, jam 09:52) tersangkut `failed` karena filenya sudah dihapus saat cleanup. Log stale dihapus, backup baru dibuat (id=9, uuid `73c934c6-c114-45b0-872e-e14d0260b824`, status `success`).
6. **Log `type=prune` tampil seperti backup** â€” ditambah `BackupLog::typeLabel()` (`Backup` / `Pembersihan` / `Restore`) dan `isBackup()`. Riwayat: baris pembersihan menampilkan pesan langkah (mis. *"Hapus 0 file lama (retention 30 hari)"*) tanpa tombol Unduh/Restore/Hapus; `refreshLogs()` memfilter `type=backup` agar kartu "Status Backup Terbaru" tidak diambil alih log prune.
7. **Duplikasi logika prune** â€” `BackupPruneCommand` direfactor memakai `BackupService::prune()` sebagai satu-sumber logika, lalu menghapus baris log DB yang lewat retensi.

**Catatan penting tentang log PRUNE:** kemunculan tipe "Pembersihan" di riwayat adalah **perilaku yang diharapkan** â€” ini catatan audit kapan cleanup dijalankan (manual via UI/artisan atau otomatis via scheduler). Status `success` berarti proses selesai tanpa error, **bukan** berarti ada file yang terhapus; "Hapus 0 file lama" berarti semua backup masih di bawah batas retensi (30 hari). Log ini tidak memiliki file fisik sehingga tidak bisa diunduh/di-restore.

### Sisa / Catatan

- **Belum diuji di MySQL** â€” implementasi chunked `processStep` siap tapi butuh uji dengan database MySQL sesungguhnya.
- **Retensi default 30 hari** â€” `backup.retention_days` dapat diubah admin (1â€“365 hari); jika tidak pernah diubah, default 30 dipakai.
- **Belum ada Pest** â€” pertimbangkan test untuk `BackupService::run()` (SQLite), `restoreFromArchive`, `repairRestoredLogs`, dan `splitSqlStatements`.
- **Belum ada fitur restore eksternal multi-driver** â€” hanya mendukung driver yang sama; file `.sql` tidak bisa di-restore ke SQLite dan sebaliknya.
- **Belum ada backup otomatis saat update sistem** â€” jadwal bulanan yang terpasang seharusnya menangani; cek manual saat deploy.
- **Uji shared hosting** â€” verifikasi cron scheduler + path relatif storage privat saat deploy.

---

## Fase: Dashboard Akademik (Data Peserta Didik Realtime)

**Status: Selesai (cukup untuk saat ini, dikembangkan lebih lanjut nanti)**

**Tanggal:** 2026-12-04

### Selesai
- **`app/Livewire/Dashboard.php`** dirombak: semua data diambil realtime dari database di `mount()` (bukan embed HTML statis).
- **`resources/views/livewire/dashboard.blade.php`** didesain ulang fokus **data peserta didik & akademik**, bukan overview sistem.

### Data yang Ditampilkan (semua real dari DB)
- **Statistik siswa** (`Siswa`): total, aktif, lulus, pindah/keluar, layak PIP, penerima KIP.
- **Grafik status siswa** â€” distribusi `aktif/lulus/pindah/keluar` (`groupBy status`).
- **Grafik jenis kelamin** (`groupBy jenis_kelamin`) + **distribusi agama** (`Siswa` Ã— `Agama`).
- **Grafik angkatan** â€” jumlah siswa per `tahun_masuk`.
- **Kelengkapan dokumen** â€” memakai `DokumenSiswa::JENIS_WAJIB` (akta_kelahiran + kk): hitung siswa lengkap vs belum + persentase.
- **Tahun ajaran aktif** dari `TahunAjaran` (badge hero).
- **Aktivitas terbaru** â€” backup terakhir (`BackupLog`) + siswa terbaru (`Siswa.created_at`).
- **Status sistem** â€” hanya **1 kartu kecil** (DB terhubung, T.A. aktif, backup tersedia) + ringkasan backup.

### Keputusan
- Grafik dibuat dengan **progress bar Tailwind + CSS variable design token** (tanpa library chart eksternal, aman untuk shared hosting).
- Data dipindah ke komponen Livewire (bukan query di Blade) agar idiomatik dan mudah dikembangkan (grafik/polling lanjutan).
- Sistem sengaja diminimalkan: dari 4 kartu + checklist penuh â†’ **1 kartu "Status Sistem"**; fokus utama = peserta didik/akademik.

### Verifikasi
- `php -l app/Livewire/Dashboard.php` â†’ OK.
- `php artisan view:cache` â†’ Blade valid.
- Smoke test sementara (`Livewire::test(Dashboard::class)->assertOk()` + assert "Total Siswa"/"Status Siswa"/"Kelengkapan Dokumen"/"Status Sistem") â†’ **lulus (1 test, 5 assertions)**, lalu file test dihapus.
- `tests/Feature/BukuIndukTest.php` tetap lulus (tanpa regresi). `ExampleTest` 302 (auth) sudah ada sebelumnya, tidak terkait perubahan.

### Sisa / Lanjutan (saat dikembangkan lagi)
- Grafik tren kelulusan per tahun ajaran (butuh data status/riwayat per T.A.).
- Filter dashboard per tahun ajaran / kelas (setelah modul rombel tersedia).
- Tambah grafik prestasi/beasiswa bila datanya sudah terisi.
- Pertimbangkan widget "siswa perlu perhatian" (dokumen belum lengkap) dengan tautan langsung ke buku induk.
- Chart library lokal (kalau perlu grafik lebih kaya) harus dibundel di build, bukan CDN.

---

## Fase: Import Data Siswa dari Excel (Dapodik)

**Status: Selesai (dengan catatan uji di browser)**

**Tanggal:** 2026-12-04

### Selesai
- **pp/Services/Import/ReferenceResolver.php** — Preload 9 tabel referensi (Agama, Pendidikan, Pekerjaan, PenghasilanRangkaian, KebutuhanKhusus, TempatTinggal, ModaTransportasi, AlasanLayakPip, ProgramBantuan) ke memory sekali per import; pencocokan nilai (kode/label/alias) dari Excel Dapodik ke ID DB dengan normalisasi 	rim + lowercase + collapse spasi. Urutan: kode persis ? label/alias ? fuzzy fallback.
- **pp/Services/Import/SiswaImportService.php** — Baca Excel (PhpSpreadsheet), mapping header (termasuk alias Dapodik Indonesia), validasi wajib + duplikat NIK/NISN (by hash), resolve referensi, simpan chunk 50 baris dalam transaksi, buat relasi OrangTuaWali, tulis log error CSV ke storage/app/private/siskedo/import-logs/.
- **pp/Livewire/Siswa/ImportSiswa.php** + **esources/views/livewire/siswa/import-siswa.blade.php** — UI upload (.xlsx/.xls/.csv, max 10MB), ringkasan hasil (total/berhasil/dilewati/kosong), tombol unduh log error CSV, tautan unduh template.
- **Route**: siswa.import (halaman), siswa.import.template (unduh template), siswa.import.download-log/{filename} (unduh log error, auth-protected).
- **Menu**: CoreModule menu siswa.import ("Impor Dapodik", permission importer.run, route siswa.import) + record DB diperbarui.

### Keputusan
- User **tidak perlu ubah referensi** manual; cukup copas hasil unduh Dapodik ke template. Mapping referensi otomatis by kode/label/alias.
- Strategi error referensi: **lewati + catat** ke log CSV yang bisa diunduh (bukan gagalkan seluruh import). Duplikat NIK/NISN juga dilewati + dicatat.
- Performa 100-an baris: aman (preload ref 1x, lookup array O(1) per baris, insert chunked transaksi). Tanpa queue/daemon.
- NIK/No KK tetap lewat model Eloquent (cast encrypted + hash otomatis).
- Privasi: log error hanya menyimpan baris/nama/alasan; file di storage privat, akses via route auth.

### Verifikasi
- php -l untuk ImportSiswa.php, SiswaImportService.php, ReferenceResolver.php ? OK.
- Route & menu terdaftar (menu DB siswa.import route+permission diperbaiki).
- **Bugfix sidebar hilang**: komponen Livewire **wajib** pakai layout layouts.app (lihat konvensi di bawah).

### Sisa
- Uji import end-to-end dengan file Dapodik nyata (format kolom bisa bervariasi antar sekolah).
- Pertimbangkan dry-run/preview sebelum commit.
- Pertimbangkan opsi "update jika NIK/NISN sudah ada" (saat ini default lewati).
- Tambah test Pest untuk ReferenceResolver (kode/label/alias/normalisasi) dan SiswaImportService (duplikat, baris gagal tidak gagalkan baris valid).

---

## Konvensi Wajib: Layout Halaman Livewire (JANGAN LUPA)

**Setiap halaman Livewire baru WAJIB menggunakan layout layouts.app** agar sidebar, header, navigasi, toast, dan tema konsisten.

Pola yang dipakai di seluruh proyek (contoh: Dashboard, SiswaIndex, BukuInduk, Backup, dll.):

`php
public function render()
{
    return view('livewire.nama-komponen')
        ->layout('layouts.app', [
            'title' => 'Judul Halaman',
        ]);
}
`

Aturan:
- Jangan membuat komponen Livewire full-page tanpa ->layout('layouts.app', ...) — sidebar/menu akan hilang.
- Gunakan 	itle yang jelas (ditampilkan di header/topbar).
- Tetap pakai pola komponen x-ui.* dan design token SISKEDO (jangan style ad-hoc yang bertabrakan).
- Untuk halaman yang butuh konfirmasi berisiko, pakai <flux:modal>.
- Setelah menambah menu baru di CoreModule.php, pastikan record di tabel menus punya oute & permission yang sesuai (jalankan sync/seed menu jika tersedia) lalu clear cache (oute:clear, iew:clear, config:clear).


---

## Fase: Perbaikan Import Excel & Form Edit Siswa (Bugfix)

**Status: Selesai (siap uji ulang)**
**Tanggal:** 2026-12-05

### Selesai
- **Import Excel (`SiswaImportService`)**: diperbaiki masalah mapping/normalisasi cell sehingga data dari template `excel_dapodik.xlsx` (66 kolom) terbaca benar; 28 field utama berhasil tersimpan.
- **Data orang tua (ayah/ibu)**: kasus data Adela Febriantina (NISN `3170001236`) ditemukan tidak punya relasi `orang_tua_wali` karena import awal gagal duplikat NIK (skip). Relasi ayah/ibu dibuat manual untuk memastikan data tampil.
- **`SiswaForm` (Livewire)**:
  - `mount()` diperbaiki agar memuat data inti + normalisasi `tanggal_lahir`/`tanggal_masuk` ke format `Y-m-d` (fix input date tidak tampil).
  - Memuat data ayah/ibu/wali dari relasi `orang_tua_wali` dengan 3 slot tetap (Ayah, Ibu, Wali).
  - `save()` dibersihkan dari duplikasi transaksi, menormalisasi tanggal kosong menjadi `null`, dan **mengecualikan field ayah/ibu** dari update tabel `siswa` (fix error `no such column: ayah`). Data ayah/ibu tetap disimpan via relasi `orang_tua_wali`.
  - Validasi diperjelas (pesan Bahasa Indonesia): tanggal lahir/masuk, NIK/NISN/No. KK, tahun lahir ayah/ibu (integer tahun, bukan tanggal lengkap).
- **`SiswaForm` (Blade/UI)**:
  - Ditambah ringkasan error validasi di atas form + highlight border merah pada field bermasalah.
  - Field Kebutuhan Khusus diubah dari multi-select ke **single select** agar konsisten dengan field lain; penyimpanan disesuaikan (`sync` satu ID).
  - Perbaikan kecil UX: placeholder/struktur input RT/RW, pesan bantuan tanggal lahir.
- **`Siswa` model**: field ayah/ibu yang tidak ada di tabel DB dihapus dari `$fillable` (mencegah mass-assignment ke kolom yang tidak ada).

### Keputusan
- Data ayah/ibu/wali **sumber kebenarannya** adalah tabel relasi `orang_tua_wali`, bukan kolom di tabel `siswa`.
- Tahun lahir ayah/ibu/wali disimpan/validasi sebagai **tahun (integer)**, bukan tanggal lengkap.
- Import yang kena duplikat NIK/NISN tetap di-skip + dicatat (aman), tapi perlu ditindaklanjuti dengan strategi update-or-skip yang lebih jelas untuk kasus data relasi.

### Sisa / Catatan
- Belum ada penambahan bug baru setelah perbaikan ini; **uji ulang end-to-end** tetap diperlukan (import file nyata, edit-simpan, reload form, cek relasi ayah/ibu/wali).
- `SiswaImportService::saveOrangTua()` perlu dipastikan menyimpan field lengkap (nama, NIK, tahun lahir, pendidikan/pekerjaan/penghasilan id) agar kasus serupa tidak terulang.
- Pertimbangkan opsi import: "lewati jika duplikat" vs "update data existing" (termasuk relasi orang tua/wali).
- File debug ad-hoc di root (`check_*.php`, `test_*.py`, dll.) tetap untracked dan sebaiknya dibersihkan manual jika sudah tidak dipakai.


---

## Fase: Perbaikan UI/UX Login (Loading, Validasi, Rate Limit & Lockout)

**Status: Selesai**
**Tanggal:** 2026-12-05

### Selesai
- **Login custom (bukan Breeze/Fortify)**: komponen `App\Livewire\Auth\Login` dibangun dari nol.
- **Indikator loading**: saat tombol "Masuk" ditekan, muncul spinner `animate-spin`, teks berubah "Memproses masuk...", input + tombol disabled, serta pesan status "Sedang memverifikasi akun Anda".
- **Validasi spesifik**:
  - Email tidak terdaftar â†’ "Email tidak terdaftar."
  - Password salah â†’ "Kata sandi salah."
  - Keduanya menampilkan "Percobaan ke-X dari Y" dan "Sisa percobaan: N".
- **Rate limit / lockout (brute-force protection)**:
  - Maksimal 5 percobaan gagal per email + IP (`MAX_ATTEMPTS = 5`, `DECAY_SECONDS = 60`), counter disimpan di cache (driver `database`, persisten antar request).
  - Setelah 5 kali gagal â†’ form terkunci, input + tombol disabled, muncul kotak peringatan rose "Akun terkunci sementara" dengan countdown "Coba lagi dalam X menit Y detik".
  - Countdown diperbarui via `wire:poll.1s="tick"` (hanya aktif saat `$isLocked`), otomatis berhenti dan mengaktifkan lagi form setelah 60 detik.
  - Status kunci dipulihkan setelah refresh lewat session `login_last_email`.
- **Fix bug**: `Undefined variable $maxAttempts` saat 5/5 â€” ditambahkan public property `$maxAttempts` di component (Livewire tidak mengekspos const ke view).

### Keputusan
- Login tetap custom Livewire (tidak menambah paket Breeze/Fortify).
- Rate limit per email + IP; email terakhir disimpan di session hanya untuk restore status kunci.
- Pesan email-tidak-terdaftar dibuat spesifik demi kejelasan UX (single-tenant, risiko enumerasi dimitigasi oleh rate limit).
- Countdown memakai polling server per detik selama lockout agar status selalu otoritatif dari server.

### Sisa / Catatan
- Perlu uji ulang end-to-end di staging/produksi (email sama, 5 kali gagal â†’ locked â†’ tunggu 60 detik â†’ aktif).
- Opsional: pertimbangkan menambah lapisan throttle global per IP (lintas email) untuk mencegah enumerasi email massal.
- Reset untuk testing: `php artisan cache:clear` atau `RateLimiter::clear('login:email|ip')`.

---

## Fase: Halaman Arsip Dokumen (split-screen) + modal unggah & konfirmasi hapus

**Tanggal:** 2026-12-05  
**Commit:** `8d34cbf` (pushed ke `main`)

### Selesai
- `app/Livewire/ArsipDokumen.php` dirombak ke layout split-screen:
  - Kiri: daftar siswa (foto inisial, nama, NISN, progress bar dokumen wajib, status Lengkap/Belum Lengkap) + pencarian & filter status.
  - Kanan: ringkasan progres + checklist dokumen wajib (Akta Kelahiran, Kartu Keluarga) dengan aksi per item.
  - `mount()` menginisialisasi state; `updatedPencarian/updatedStatusFilter()` mereset seleksi & pagination; `pilihSiswa()` reset state upload.
  - Statistik: Total Peserta Didik / Dokumen Lengkap / Perlu Dilengkapi (menghitung berbasis kehadiran kedua dokumen wajib).
- Upload dokumen via modal Flux (`unggah-dokumen`) dengan field jenis (terkunci ke siswa terpilih), nama tampilan opsional, file (pdf/jpg/jpeg/png/webp, maks 5MB), catatan.
  - Simpan ke disk `local` path `private/dokumen/{uuid}.{ext}`, record `DokumenSiswa` (`is_verified=false`). Rate-limited per user.
- Verifikasi / batalkan verifikasi toggle per dokumen (rate-limited), update `is_verified` + `verified_at`.
- Hapus dokumen memakai `<flux:modal name="hapus-dokumen">` (konfirmasi aksi berisiko, sesuai aturan harness) + `hapusDokumenConfirmed()`; file fisik dihapus lalu record dihapus.
- Aksi per baris: Lihat (eye, route `dokumen.show`), Verifikasi/Batal (check-circle), Unduh (download, route `dokumen.download`), Hapus (trash) â€” hanya muncul saat siswa terpilih.
- `resources/views/components/ui/stat-card.blade.php`: tambah ikon `user-group`, `document`, `exclamation` (inline SVG, konsisten dengan icon pack existing).
- Route halaman tetap `/arsip-dokumen` (nama `arsip-dokumen`). Link "Buka Buku Induk" ke `/buku-induk/{siswa:uuid}`.

### Keputusan
- Hapus link "Lengkapi" per-item; satu tombol "Lengkapi Dokumen" di panel kanan yang membuka modal unggah (konteks siswa terpilih).
- Upload tidak menandai terverifikasi otomatis (`is_verified=false`); verifikasi adalah aksi eksplisit terpisah.
- Konfirmasi hapus wajib via `<flux:modal>` (bukan `confirm()` browser) sesuai AGENTS.md.
- Icon pack tetap custom inline SVG di Blade (bukan Heroicons/external icon set).

### Sisa / Catatan
- Perlu uji manual end-to-end: pilih siswa â†’ unggah (akta/KK) â†’ verifikasi â†’ unduh â†’ pratinjau â†’ hapus; cek status "Lengkap" berubah.
- Belum ada otorisasi Policy eksplisit di komponen (`ArsipDokumen` hanya gated `auth` via route); pertimbangkan gate `kelola-dokumen`/`verifikasi-dokumen` saat RBAC per-peran diaktifkan.
- File debug ad-hoc di root repo sudah dibersihkan dari working tree (tidak ikut commit). `docs/import-errors-*.csv` masih untracked (artefak lokal).
- `DokumenSiswa.jenis` masih string bebas (belum enum/tabel referensi); saat modul dokumen diperluas, pertimbangkan normalisasi.

---

## Fase: Pengaturan Identitas Sekolah (singleton)

**Tanggal:** 2026-12-06  
**Status:** Selesai (local, siap push)

### Selesai
- Migrasi `school_identity` (singleton): nama satuan pendidikan, alamat, NPSN (unik), email, no. telp, nama/NIP kepala sekolah, path KOP/logo/favicon, timestamps. (`database/migrations/2026_12_07_000001_create_school_identity_table.php`)
- Model `App\Models\SchoolIdentity` dengan `instance()` (first-or-create), `kopExists()/logoExists()/faviconExists()`.
- Helper global `school_identity()` (`app/Support/helpers.php`, autoload via `composer.json` + require di `AppServiceProvider`).
- Livewire `Settings\IdentitasSekolah` (`/pengaturan/identitas-sekolah`, gate `settings.manage` / Super Admin saja):
  - Form edit data identitas + upload KOP (.png), Logo (.png), Favicon (.ico), maks 2MB, validasi mime/size.
  - Simpan ke disk `local` di `private/identitas-sekolah/{uuid}.{ext}`; file lama dihapus saat ganti.
  - Audit log `school_identity.updated` (old/new values, ip, ua) via `AuditLog`.
- Controller `SchoolIdentityController`: serve favicon publik (`/favicon.ico`, cache public), logo & kop privat (auth) via `Storage::disk('local')`.
- Favicon dinamis dari DB: `SchoolIdentityComposer` inject `faviconUrl` (cache-bust `?v=updated_at`) ke `layouts.app`; `<link rel="icon">` hanya dirender bila ada favicon tersimpan. `public/favicon.ico` default dihapus agar route dinamis tidak tertimpa file statis kosong.
- Menu `Pengaturan > Identitas Sekolah` ditambah di `CoreModule` dan `SimpleMenuSeeder`; record menu disisipkan ke DB lokal.
- Route: `settings.sekolah-identity` (auth+can:settings.manage), `school-identity.kop/logo` (auth), `school-identity.favicon` (publik).

### Keputusan
- Tabel tunggal `school_identity` (bukan key-value) agar mudah di-query modul lain (surat/dokumen resmi) dan scalable.
- Akses edit hanya Super Admin (`settings.manage`).
- File privat di disk `local`; favicon disajikan lewat controller publik (bukan storage symlink).
- Favicon dibatasi `.ico`; KOP/Logo `.png`; 2MB.

### Sisa / Catatan
- Perlu uji end-to-end: simpan data, upload ketiganya, verifikasi preview + favicon tab terganti, ganti ulang (file lama terhapus).
- Belum ada pemakaian identitas di template surat/PDF (modul berikutnya).
- `docs/import-errors-*.csv` artefak lokal, tidak di-commit.

---

## Fase 2: Buku Induk PDF (selesai)

### Bug fixed
1. **ParseError `cetak-modal.blade.php:9`**: comment ` {{-- Modal Cetak Buku Induk --}}` replaced with standalone SISKEDO-style modal page (inline CSS, no `@vite`). Rendered both from show-page Flux modal and as standalone `GET /buku-induk/{uuid}/cetak`.

2. **`date(): Argument #2 must be ?int, string given`** in `pdf-template.blade.php`: all `date('d F Y', (string) $siswa->tanggal_lahir)` replaced with `$fmtTanggal($siswa->tanggal_lahir)` helper using `strtotime()`.

3. **mPDF CSS `var(--sisked-*)` crash**: all CSS custom properties replaced with concrete hex colors (`#1a73e8`, `#1557b0`, `#666666`, `#dadce0`, etc.). KOP/logo images embedded as data URIs, preventing `_setBorderLine(["", "solid"])` empty-color crash.

### Feature implemented
- **mPDF PDF generation** with:
  - **Logo watermark** (opacity 12%, diagonal/peripheral) from `SchoolIdentity` singleton
  - **KOP header image** embedded as data URI
  - **Student data table** (all fields from DB)
  - **Kepala Sekolah name + NIP signature area**
  - Filename: `Buku_Induk_{nipd}_{nama}.pdf`
- Saved to `storage/private/siskedo/buku-induk/{uuid}.pdf`
- Routes: `GET /buku-induk/{siswa:uuid}/cetak` (create) and `POST /buku-induk/{siswa:uuid}/cetak-process` (generate+download)
- Protected by `can:siswa.view` middleware
- **E2E test passed**: generated 477KB valid PDF with all components

### Cleanup
- Removed all temporary test files
- Cleared view cache
- Fixed controller `$logoDataUri`/`$kopDataUri` passing

### Remaining
- Polish modal page (currently standalone HTML with inline CSS)
- Verify watermark diagonal position in final printed PDFs
- Verify re-print via `buku_induk_cetak` table doesn't conflict with filenames

---

## Fase 2: Buku Induk PDF (selesai)

### Perubahan DB & Uniqueness
- Dihapus composite unique (`siswa_id`, `tanggal_cetak`) dan diganti unique hanya pada `siswa_id` agar satu tanggal cetak per siswa.
- Migrasi `2026_12_10_000002_change_buku_induk_cetak_unique.php` menjalankan `DELETE FROM buku_induk_cetak WHERE id NOT IN (SELECT MAX(id) FROM buku_induk_cetak GROUP BY siswa_id)` lalu menambahkan unique index `siswa_id`. Ini menghindari `Illuminate\Database\UniqueConstraintViolationException` pada generate massal.

### UI Index (buku-induk.index)
- Ditambahkan kolom centang (select all / per-row) untuk memilih siswa.
- Setiap baris menampilkan tombol **Unduh PDF** yang aktif hanya jika siswa sudah memiliki catatan cetak (`cetakMap[]`). Jika belum di-generate, tombol menunjukkan teks "Belum di-generate".
- Kolom **Tanggal Cetak** menampilkan tanggal terakhir atau "Belum ditentukan".
- Badge **Sudah generate** muncul di baris jika pernah di-generate.
- Tombol **Generate Buku Induk** di atas tabel membuka modal menentukan tanggal; setelah dikirim, PDFs digenerate untuk siswa yang terpilih via `BukuIndukPdfService::generate()`, meregistri catatan cetak dan menyimpan file di `storage/private/siskedo/buku-induk/{uuid}.pdf`.

### Kontrol & Unduh
- **Route `GET /buku-induk/{siswa}/download`** (`BukuIndukCetakController@download`): mengunduh PDF yang sudah ada. Jika file hilang tetapi catatan ada, akan di-regenerate dari tanggal yang tersimpan. Nama file: `Buku_Induk_{nipd}_{nama}.pdf`.
- **Route `POST /buku-induk/{siswa}/cetak`** (`BukuIndukCetakController@cetak`): generate+download langsung untuk satu siswa (dari halaman show/page modal). Selanjutnya tetap bisa digunakan.
- **Route `GET /buku-induk/{siswa}/cetak`** (lama) digantikan oleh download route; alias tetap bisa untuk ?? compat.

### Service & Controller
- Ditambahkan `App\Services\BukuIndukPdfService` yang menampung logika mPDF generate + watermark + KOP + upsert catatan.
- `BukuIndukCetakController` menggunakan service: `download()` (tampilkan/download PDF sudah ada, auto-regenerate kalau perlu) dan `cetak()` (set tanggal + generate + download).
- `BukuIndukIndex` Livewire menambahkan properti `selected`, `selectAll`, `tanggalCetak`, `showGenerateModal` beserta method `generateMassal()`, `bukaModalGenerate()`, `tutupModalGenerate()`.

### Verifikasi lokal
- `php -l` OK untuk semua file PHP baru/diubah.
- `GET /buku-induk` render (200) dengan checkbox, kolom tanggal, tombol generate, badge sudah generate.
- `GET /buku-induk/{siswa}/download` mengembalikan PDF valid (477KB) beserta header Content-Disposition.
- `POST /buku-induk/{siswa}/cetak` (tanpa Livewire toast) generate PDF dan mengunduhnya.
- Unique constraint saat insert duplicate `siswa_id` sekarang diizinkan karena hanya unique pada `siswa_id`, namun `updateOrCreate` akan memperbarui tanggal_cetak.

### Catatan (Remaining)
- Toast Flux muncul hanya dalam konteks HTTP penuh Livewire; logika generate massal bekerja, toast hanya gagal di test script non-HTTP.
- Perilaku selectAll / selected array binding di Livewire ceklist bekerja di atas; testing lebih lanjut bisa dilakukan di browser.

## 2026-12-06 — Rebrand Sidebar Cream/Navy/Orange (SELESAI)

**Status:** Selesai. Aturan baru ini WAJIB dipakai untuk kelanjutan proyek.

### Yang dikerjakan
- Rebrand design token di `resources/css/app.css`: skala Cream (#F7F2EA), Navy (#1C2B5A), Orange (#FF7A1A). `brand-*` di-remap ke Orange, `ink-*` jadi netral cream→navy agar light/dark seimbang.
- Redesign sidebar: background Navy di light & dark, item aktif Orange dengan teks Navy, hover cream transparan. Logo "SISKEDO" cream + mark Orange.
- Header, badge peran, logout, dan focus ring disesuaikan ke palet baru.
- Badge/alert sukses dipisah ke `emerald` agar semantik "sukses" tetap hijau, bukan orange.

### File yang diubah
- `resources/css/app.css`
- `resources/views/layouts/app.blade.php`
- `resources/views/components/ui/nav-item.blade.php`
- `resources/views/components/ui/nav-link.blade.php`
- `resources/views/components/ui/badge.blade.php`
- `resources/views/components/ui/alert.blade.php`
- `docs/DESIGN-SYSTEM.md` (naik ke v2.0.0, memuat aturan token & sidebar baru)

### Verifikasi
- `npm run build` sukses; warna baru ter-compile di `public/build`.
- `php artisan view:cache` sukses; `php -l` semua file terkait lulus.
- Light mode dinilai lebih jelas dibaca dan tetap modern.

### Backup / Restore
- Branch git: `backup/sebelum-rebrand-sidebar`.
- Salinan file: `storage/app/private/backup-ui/rebrand-20261206-172856/`.

### Keputusan untuk fase berikutnya
- Gunakan palet Cream/Navy/Orange dan token `cream-*`, `navy-*`, `brand-*`/`orange-*`, `ink-*` dari `app.css`.
- Sidebar selalu Navy; aksen aktif Orange; jangan hardcode warna di view.
- Sukses = emerald, warning = amber, bahaya = rose. Orange hanya untuk brand/aksi.
- Setiap halaman/komponen baru mengikuti `docs/DESIGN-SYSTEM.md` v2.0.0.

---

## 2026-12-07 — Buku Induk PDF: Transformasi Template & Polish (SELESAI)

**Status:** Selesai (siap uji browser/print lanjutan).  
**Tujuan:** Menghasilkan PDF Buku Induk yang rapi, multi-halaman, dan sesuai struktur resmi `docs/induk.pdf` / `docs/induk.md`, memakai template lama (`docs/binduk-pdf.blade.php`) sebagai acuan layout lalu ditransformasi ke sistem SISKEDO.

### Konteks & Referensi
- Referensi layout: `docs/induk.pdf` (asli, tidak dibaca langsung oleh model) dan konversi `docs/induk.md` (struktur A–H).
- Template acuan lama (Bootstrap-style): `docs/binduk-pdf.blade.php` (dipakai sebagai basis transformasi; tidak dipakai runtime).
- Engine PDF: mPDF `mpdf/mpdf` v8.3.2 (tanpa Browsershot/Chrome, aman shared hosting).
- Data uji: data dummy/factory lokal (tanpa data siswa nyata di repo/commit).

### Perubahan Utama

**1. Template PDF ditransformasi (mPDF-safe, tanpa Bootstrap runtime)**
- File: `resources/views/livewire/buku-induk/pdf-template.blade.php` (rewrite total).
- Struktur card/section A–K (menampilkan semua data terkait siswa, kolom tetap ada walau kosong):
  - A. Keterangan Peserta Didik (identitas lengkap: NIPD/NISN, nama, JK, lahir, agama, kewarganegaraan, anak ke, saudara, status anak, bahasa, alamat, kontak, akta, NIK, KK, email) + foto 3x4.
  - B. Keterangan Tempat Tinggal (alamat, RT/RW, dusun, kel/desa, kec, kab, prov, kode pos, telepon/HP, jenis tinggal, transportasi, jarak, waktu tempuh).
  - C. Data Orang Tua / Wali (tabel: hubungan, nama, NIK, tahun lahir, pendidikan, pekerjaan, penghasilan) — semua record `orang_tua_wali`.
  - D. Riwayat Sekolah / Pendaftaran (asal, jenis pendaftaran, tanggal/tahun masuk, no seri ijazah, status).
  - E. Riwayat Kelas (placeholder kolom: tahun pelajaran/semester/rombel/status; siap diisi saat modul rombel ada).
  - F. Kesehatan / Pengukuran Periodik (riwayat tinggi/berat/lingkar kepala/catatan).
  - G. Bantuan / Kesejahteraan (KIP/KPS/KKS/layak PIP/alasan).
  - H. Prestasi (jenis, tingkat, nama, tahun, penyelenggara, peringkat).
  - I. Beasiswa (jenis, keterangan, tahun mulai/selesai).
  - J. Kebutuhan Khusus & Dokumen (kebutuhan khusus + arsip dokumen + status verifikasi).
  - K. Informasi Tambahan (catatan/keterangan).
- Header: KOP (data URI) + judul "LEMBAR BUKU INDUK REGISTER" + baris identitas.
- Footer tanda tangan: lokasi+tanggal, "Kepala Sekolah", ruang TTD, nama kepala sekolah, NIP (dari `SchoolIdentity`).
- QR verifikasi: placeholder dummy (space disiapkan; integrasi QR asli menyusul).
- Multi-halaman A4 portrait, margin aman, `page-break-inside: avoid` pada card.

**2. Service PDF diperbarui**
- File: `app/Services/BukuIndukPdfService.php`.
- Data yang dikirim ke view lengkap: `siswa`, `sekolah`, `logoDataUri`, `fotoDataUri`, `qrDataUri`, `kopDataUri`, `agama`, `tempat_tinggal`, `ortu_wali` (collection), `pengukuranList/pengukuran`, `prestasiList/prestasi`, `beasiswaList/beasiswa`, `dokumenList`, `kesejahteraan`, `kebutuhanList`, `tanggal_cetak`.
- Foto siswa di-embed sebagai data URI (disk `local`).
- Watermark logo dari identitas sekolah (mPDF `SetWatermarkImage`).
- KOP di-embed sebagai data URI.
- Footer mPDF: "SISKEDO — Buku Induk Peserta Didik" + nomor halaman `{PAGENO}/{nbpg}`.
- Output: `storage/app/private/buku-induk/{siswa_uuid}.pdf`; record `BukuIndukCetak` di-`updateOrCreate` per `siswa_id`.

**3. Perbaikan layout (berdasarkan review user)**
- NISN/NIPD header dipindah jadi satu baris: `NISN/NIPD : {nisn}/{nipd}` (tidak menumpuk).
- Watermark diperkecil: alpha `0.05`, ukuran `45` (±50% halaman), posisi tengah (`F`), behind content.
- Background fill tabel dihapus (`background: none !important` pada table/th/td) agar watermark tetap terlihat.
- Ruang tanda tangan kepala sekolah: tabel vertikal dengan baris spacer `height:20mm` (mPDF-safe).
- QR dummy: dihasilkan sebagai PNG via GD (`imagecreatetruecolor`, pola grid), di-embed data URI; layout nested table vertikal ("VERIFIKASI DIGITAL" di atas, QR image di bawah, caption di bawahnya) agar tidak bergeser.

### Keputusan Teknis
- Semua styling PDF pakai warna hex konstan (tanpa CSS `var()`) karena mPDF v8 tidak stabil dengan CSS custom properties.
- Layout tabel murni (tanpa flex/grid/Bootstrap runtime) untuk kompatibilitas mPDF.
- NIK/KK ditampilkan utuh di PDF sesuai keputusan user (dokumen resmi internal sekolah); tetap terenkripsi di DB.
- Kolom yang belum ada di DB tetap ditampilkan dengan nilai `-` (ruang/field disiapkan).
- QR verifikasi masih dummy (GD pattern) sampai fitur verifikasi dokumen diimplementasikan.

### Verifikasi
- `php -l` lulus: `app/Services/BukuIndukPdfService.php`, `resources/views/livewire/buku-induk/pdf-template.blade.php`.
- Render HTML template OK (semua section A–K terdeteksi).
- Generate PDF lokal berhasil: valid `%PDF-1.4`, multi-halaman, image objects ter-embed (watermark/KOP/foto/QR).

### Commit
- `fe08ec5` — PDF redesign buku induk: struktur A-N sesuai induk.md, multi halaman, foto, footer halaman, token mPDF.
- `f541593` — PDF redesign: integrate old template layout into SISKEDO system, 14 sections A-K, foto embed, QR placeholder, signature footer, mPDF-safe tables, token colors Cream/Navy/Orange.
- `a00f904` — PDF polish: NISN/NIPD one-line header, smaller watermark, transparent table backgrounds, signature spacing, visible QR placeholder.
- `ccd7ec6` — PDF polish: watermark size 45mm (~50% page), alpha 0.05 instead of 0.12.
- `dec6a0a` — PDF: fix QR box visibility and signature gap (explicit table + 18mm spacer).
- `ab4e3f4` — PDF: embed QR dummy via GD image, add signature spacer table, pass qrDataUri from service.
- `ea51f74` — PDF: QR dummy via GD image + signature table with 20mm spacer row.
- `a8bef19` — PDF: stack QR block vertically (Verifikasi Digital on top, QR image below) using nested table.

### Sisa / Tindak Lanjut
- **Regenerate PDF** setelah update template (tombol Generate) karena file lama di storage tidak otomatis berubah.
- Uji cetak fisik A4: cek margin, ukuran foto 3x4, posisi QR, keterbacaan watermark.
- Ganti QR dummy dengan QR verifikasi asli (URL/ID dokumen + checksum/signature) saat fitur verifikasi siap.
- Isi field yang masih placeholder (`-`) bila kolom DB ditambah (saudara tiri/angkat, status anak, bahasa sehari-hari, golongan darah/penyakit/kelainan jasmani, riwayat kelas/rombel, detail ortu alamat/telepon/agama).
- Pastikan foto siswa tersimpan di path disk `local` yang konsisten (`foto_path`) agar selalu ter-embed.
- Uji shared hosting: pastikan ekstensi GD aktif (untuk QR dummy) dan `storage/app/private/buku-induk/` writable.
- Pertimbangkan nomor urut register (`No. Urut`) dari field/sequence resmi bila disepakati.

---

## 🌩️ Fase: Cloudflare R2 Integrasi Modul Bantuan (SELESAI)

**Tanggal:** 2026-12-08  
**Target:** Mengintegrasikan Cloudflare R2 untuk penyimpanan PDF rekap bantuan (full R2, tanpa fallback lokal).

### Selesai

1. **`app/Http/Controllers/RekapBantuanController.php`** — Diubah dari stream PDF via local disk ke **signed URL redirect ke R2**:
   - Generate PDF via `RekapBantuanService::generatePDF()` → menyimpan ke R2
   - Buat **presigned URL** Cloudflare R2 (expires 15 menit) via AWS SDK v3
   - `return redirect()->away($signedUrl)` → browser langsung ke R2, bukan lewat hosting
   - URL target mengandung `r2.cloudflarestorage.com` + `X-Amz-Signature` + `X-Amz-Expires=900`

2. **`app/Services/RekapBantuanService.php`** — Generate + upload ke R2:
   - Generate PDF ke string: `$mpdf->Output('S', 'S')`
   - Upload ke R2: `$disk->put($path, $pdfContent, 'public')`
   - Verifikasi `exists()` setelah upload
   - Error handling: `try/catch` + `Log::error()` + `RuntimeException` jika gagal
   - Tidak ada fallback ke lokal (full R2 support)

3. **Folder Struktur di Cloudflare R2** — Sudah dibuat 8 folder:
   - `rekap/bantuan/` → PDF rekap bantuan per tahun (`rekap-2026.pdf`)
   - `bantuan/surat/` → Surat keterangan bantuan per siswa
   - `dokumen/siswa/` → Dokumen arsip siswa
   - `buku-induk/` → PDF buku induk cetak
   - `arsip/` → Arsip dokumen sekolah
   - `siswa/foto/` → Foto siswa
   - `referensi/` → File referensi (Excel, template)
   - `backup/` → Backup database & file

4. **Konfigurasi & Verifikasi**
   - `.env`: `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_ENDPOINT`, `R2_BUCKET`, `R2_REGION=auto`, `R2_USE_PATH_STYLE_ENDPOINT=true` — **sudah benar**
   - `config/filesystems.php`: disk `r2` menggunakan S3 driver dengan path-style endpoint — **sudah benar**
   - Cloudflare bucket `siskedo-r2`: permission **Write** aktif (verifikasi: `PUT OK`, `DELETE OK`, `LIST OK`)
   - Signed URL diverifikasi: HTTP 200, Content-Type: application/pdf, 181.426 bytes, valid PDF (`%PDF-` magic bytes)
   - End-to-end test lulus: Controller → signed URL → browser redirect ke R2 → download PDF

5. **Alur Sistem (Full R2)**
   ```
   User → GET /rekap-bantuan/2026/download
        → RekapBantuanService::generatePDF() → PDF dibuat → disimpan ke R2 (rekap/bantuan/rekap-2026.pdf)
        → RekapBantuanController::download() → ambil dari R2 → signed URL → 302 redirect ke R2
        → Browser mengikuti redirect → Download PDF dari Cloudflare R2 langsung
        → Address bar: https://5e862ce09f350792e9c422bb5c2d9f88.r2.cloudflarestorage.com/...
        → User mendownload file 181.426 bytes (PDF rekap tahun 2026)
   ```

6. **Keputusan Desain**
   - **Signed URL 15 menit** — setelah kadaluarsa, klik unduh ulang (akan generate PDF baru + URL baru)
   - **Setiap unduh = Regenerate** — PDF di R2 overwrite dengan data terbaru dari database
   - **Tidak ada fallback lokal** — jika file tidak ada di R2, `abort(404)` (karena selalu dibuat dan diupload)
   - **Beban hosting tidak ada** — browser langsung mengambil dari Cloudflare R2; hosting hanya memproses request HTTP kecil

### Keputusan

- Cloudflare R2 dipilih karena: free tier 10GB, S3-compatible, private bucket, tidak butuh Node/Docker di shared hosting, mudah dikonfigurasi via AWS SDK PHP.
- Signed URL dipilih daripada Public URL karena: tidak butuh CORS policy aktif, URL bisa dikontrol kadaluwarsa, lebih fleksibel untuk dokumentasi internal sekolah.
- Folder struktur dibuat eksplisit di dashboard R2 untuk kemudahan manajemen (bisa dilihat di Cloudflare dashboard).
- Semua komponen terverifikasi: syntax OK, service generate+upload, controller signed URL, end-to-end download dari R2.

### Sisa / Catatan

- Signed URL kadaluarsa 15 menit → klik **Cetak Rekap** lagi untuk URL baru.
- Setiap unduh = PDF di R2 **di-overwrite** data terbaru (pastikan fresh).
- Jika perlu URL publik statis: isi `R2_PUBLIC_URL` di `.env` + tambah CORS policy di bucket (belum dibutuhkan karena signed URL sudah cukup).
- Struktur folder lainnya (`bantuan/surat/`, `dokumen/siswa/`, dll) siap diisi sesuai kebutuhan modul selanjutnya.
- Logika ini bisa dipakai ulang di `BantuanSuratController` dan modul lain yang butuh penyimpanan PDF.

### Verifikasi

- `php -l` OK untuk file `RekapBantuanController.php` & `RekapBantuanService.php`
- End-to-end test: Response 302 → Target URL mengandung `r2.cloudflarestorage.com` + `X-Amz-Signature` → HTTP 200 dari R2 → PDF valid 181.426 bytes
- Semua folder R2 terverifikasi muncul sebagai "Folder" (bukan file aneh) di Cloudflare dashboard
- Tidak ada file debug ad-hoc yang ikut commit (semua test script dibersihkan ke `C:/tmp/`)

---
## 2026-12-08 - Migrasi R2 Lanjutan (Bantuan Surat, Dokumen Siswa, Buku Induk, Foto Siswa) (SELESAI)

### Selesai
- antuan/surat/ (R2, full): BantuanSuratService generate PDF ke string lalu upload ke R2 (antuan/surat/{uuid}-{id}.pdf, overwrite). BantuanSuratController pakai signed URL (15 menit) + redirect ke R2; auto-generate jika belum ada/hilang.
- dokumen/siswa/ (R2, full untuk upload baru): ArsipDokumen upload ke dokumen/siswa/{siswa_uuid}/... (disk 2), hapus cek prefix R2/local. DokumenController download/preview pakai signed URL R2 (10 menit) dengan fallback legacy private/dokumen/ di local.
- uku-induk/ (R2, full): BukuIndukPdfService simpan PDF ke R2 uku-induk/{uuid}.pdf (overwrite) + baca logo/kop/foto dari R2 dulu lalu fallback local. BukuIndukCetakController download/cetak pakai signed URL R2 (15 menit), regenerate jika file hilang, fallback legacy local.
- siswa/foto/ (R2, full untuk upload baru): BukuIndukShow upload foto ke R2 siswa/foto/{uuid}.{ext} (overwrite) dan hapus sesuai prefix R2/local. DokumenController::foto sudah mendukung signed URL R2 + fallback legacy private/foto/ local.
- Dokumen upload di BukuIndukShow juga dialihkan ke R2 (dokumen/siswa/) agar konsisten.

### Keputusan
- Pola konsisten: generate/upload ? Storage::disk('r2')->put() ? verifikasi exists() ? download via AWS SDK presigned URL (edirect()->away) dengan expiry 10-15 menit.
- File bersifat cache/overwrite (key stabil per record/tahun) ? generate ulang tidak menambah beban storage.
- Fallback baca file legacy lokal dipertahankan untuk dokumen/foto lama (private/dokumen/, private/foto/) agar data lama tetap bisa diakses.
- Tidak ada fallback lokal untuk output baru modul yang sudah dimigrasi (full R2 untuk path baru).

### Verifikasi
- php -l lulus: BantuanSuratController.php, BantuanSuratService.php, DokumenController.php, ArsipDokumen.php, BukuIndukPdfService.php, BukuIndukCetakController.php, BukuIndukShow.php.
- Smoke test R2: put/get/delete OK untuk siswa/foto/* dan dokumen/siswa/*; generate surat bantuan terupload ke R2 (PDF valid, ~327KB).

### Sisa
- Folder R2 belum migrasi: rsip/, eferensi/, ackup/.
- identitas-sekolah/ (logo/kop/favicon) masih lokal; controller/service sudah disiapkan baca R2-first tapi upload belum dialihkan.
- Perlu uji klik unduh/preview via browser di home server (Tailscale) untuk semua modul yang baru dimigrasi.
- Jangan commit .env/kredensial R2.

## 2026-12-08 - Backup Dual-Layer (Lokal + R2 Offsite) (SELESAI)

### Selesai
- Backup sekarang dual-layer: file ZIP tetap dibuat di lokal (storage/app/private/siskedo/backups/) DAN otomatis diunggah ke R2 (ackup/{filename}) setelah backup sukses.
- BackupService: tambah uploadToR2() (best-effort, gagal R2 tidak menggagalkan backup lokal) + syncToR2() untuk retry manual; inishZip() dan doSqlite() memicu upload R2; prune() menghapus file lokal + salinan R2 sesuai retensi.
- BackupDownloadController: download utamakan lokal, fallback ke signed URL R2 (15 menit) jika file lokal hilang.
- BackupLog: tambah kolom 2_path, 2_error (migrasi 2026_12_28_000004_add_r2_path_to_backup_logs_table).
- UI Backup (Settings > Backup): kolom "Cadangan" menampilkan status Lokal + R2 atau tombol Kirim ke R2 (retry) bila salinan R2 belum ada.
- Hapus backup manual ikut menghapus salinan R2; prune command melaporkan jumlah lokal+R2 yang dihapus.
- .env.example ditambah variabel R2.

### Keputusan
- Backup adalah data kritis: lokal = primer (cepat, tidak tergantung internet), R2 = offsite cadangan kedua.
- Upload R2 best-effort agar backup lokal tetap berhasil walau kredensial/jaringan R2 bermasalah; UI menyediakan tombol retry.
- rsip/ dan eferensi/ diputuskan tetap lokal (skip migrasi R2) karena kebutuhan/risiko rendah.

### Verifikasi
- php -l lulus: BackupService.php, BackupDownloadController.php, BackupLog.php, Backup.php (Livewire), BackupPruneCommand.php.
- Smoke test: backup SQLite sukses -> file lokal ADA + objek R2 ADA (ackup/{uuid}.zip), 2_path tercatat, step "Salinan cadangan diunggah ke R2 (offsite)".

### Sisa
- Uji restore dari R2 fallback (skenario file lokal hilang) di home server.
- Uji klik unduh/preview modul R2 lain via browser (Tailscale/home server).
- identitas-sekolah/ (logo/kop/favicon) masih lokal; controller/service sudah siap baca R2-first tapi upload belum dialihkan.
- Jangan commit .env/kredensial R2.
