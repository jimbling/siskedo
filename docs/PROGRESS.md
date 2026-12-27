## Progress: Fase 1 — Manajemen Pengguna, Audit Log, Ekspor, Data Tambahan & Global Search

### Selesai:
- ✅ **Migrasi `is_active` ke tabel users** (`2027_01_01_000001`): kolom `is_active` boolean default true, diisi di User model fillable/casts, dicek di Login flow.
- ✅ **Migrasi menu & role default** (`2027_01_01_000002`): menus `pengaturan.pengguna` + `pengaturan.audit` ditambahkan ke tabel menus idempoten, default roles Super Admin/Operator Sekolah/Kepala Sekolah/Guru/Wali Kelas/Viewer dibuat via `RolePresets::ensure()`.
- ✅ **CoreModule menus** di `app/Modules/Core/CoreModule.php`: menambah `pengaturan.pengguna` (perm `users.manage`) dan `pengaturan.audit` (perm `audit.view`).
- ✅ **SyncCommand & RolePermissionSeeder**: menambahkan `RolePresets::ensure()` dan seeding semua permission dari ModuleRegistry.
- ✅ **User model**: menambah `is_active` ke fillable & casts.
- ✅ **Login check**: menambah validasi `is_active` di `app/Livewire/Auth/Login.php` (login + 2FA flow blocked jika `is_active === false`).
- ✅ **SiswaExportController** (`app/Http/Controllers/SiswaExportController.php`): export PhpSpreadsheet Xlsx dengan metadata sheet, filter `q/status/kelas_id`, NIK/KK hanya jika `siswa.view.niik`, audit `siswa.export`.
- ✅ **Export button** di `resources/views/livewire/siswa/siswa-index.blade.php`: hanya muncul bila user punya `siswa.view` + `exporter.run`.
- ✅ **Siswa model**: sudah memiliki relations `prestasi()`/`beasiswa()`/`kesejahteraan()`/`rekeningBank()` + `HasUuidRouteKey`.
- ✅ **BukuIndukShow CRUD**: menambah modal CRUD untuk Prestasi, Beasiswa, Kesejahteraan, Rekening Bank (via fixed-overlay modal, `<flux:modal>`, `$this->modal()` pattern). Menampilkan daftar lengkap (bukan hanya record pertama).
- ✅ **GlobalSearch component** (`app/Livewire/GlobalSearch.php` + view): Livewire di header, pencarian Cmd/Ctrl+K, hasil siswa (jika `siswa.view`) + tautan menu yang diizinkan.
- ✅ **GlobalSearch di layout**: `<livewire:global-search />` ditambahkan di `resources/views/layouts/app.blade.php` header berdekatan tema toggle.
- ✅ **Route registrations**: `settings.users`, `settings.audit`, `siswa.export` di `routes/web.php`.
- ✅ **RolePresets.php** & **PermissionCatalog.php**: dibuat tanpa BOM, fungsional tanpa error.
- ✅ **RekeningBank model**: sudah ada encrypted cast + `nomorMasked()` untuk menampilkan `•••• last4`.
- ✅ **AuditLogIndex**: filters `q`/`kategori`/`userId`/`dari`/`sampai`, pagination, detail modal, redact keys password/secret/token/nik/no_kk/no_rekening/two_factor dengan label readable.
- ✅ **Tests**: AccountSettingsTest lulus (5 tests, 25 assertions); NonAktifTest lulus; seluruh suite lulus.

### Belum/Datang (Fase selanjutnya):
- ⏳ Tes fitur penuh: `UserManagementTest`, `AuditLogViewerTest`, `SiswaExportTest`, `DataTambahanSiswaTest`, `GlobalSearchTest` (belum dibuat).
- ⏳ Detail modal penghapus per role/prestasi/beasiswa/kesejahteraan/rekening sudah dibuat tapi belum diuji massal.
- ⏳ Validasi `is_active === false` pencegahan login tetap perlu diuji manual.

### Catatan Teknis:
- Semua file PHP dibuat dengan UTF-8 tanpa BOM (dengan `New-Object Text.UTF8Encoding($false)` atau tool `write`).
- Migrasi self-sufficient: bisa berjalan tanpa `siskedo:sync` (menyiapkan menu/role/perm di database langsung).
- Route key sensitif: entitas siswa/dokumen/bantuan pakai UUID, bukan integer.
- Privasi: NIK/KK/no_rekening di UI dimaske/masked, di audit log di-redact.
- RBAC Spatie Permission: Super Admin terproteksi, role create/edit/disable dengan guard `users.manage`.