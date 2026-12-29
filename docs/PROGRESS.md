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

## Perbaikan Updater & Rilis Uji 1.1.1

### Selesai:
- Auto-deteksi berkas yang dihapus: `siskedo:build-update` membandingkan dengan paket rilis sebelumnya (`--previous` atau rilis terbaru yang lebih lama di `storage/app/private/siskedo/releases`) dan mengisi manifest `deletes`; server menghapusnya saat update dan memulihkannya saat rollback (test baru).
- Peringatan build bila `public/build/manifest.json` belum ada (ingatkan menjalankan `npm run build`).
- Unggahan update: `total` potongan divalidasi konsisten per `upload_id` (422 bila berbeda); sisa potongan/ZIP terbengkalai di `updates/uploads` dibersihkan otomatis setelah 24 jam (`update.upload_ttl_hours`).
- `VERSION` dinaikkan ke `1.1.1`; paket uji dibangun: `storage/app/private/siskedo/releases/siskedo-1.1.1-slim.zip` (343 berkas, 1 hapus aset CSS lama, 57 migrasi, tanda tangan valid).
- Test: `UpdateSystemTest` 11 tests (81 assertions) lulus.

### Sisa:
- Instalasi masih berjalan dalam satu request (`set_time_limit(0)`); belum dipecah menjadi tahap polling.

## Progress: Lonceng Notifikasi & Pusat Notifikasi

### Selesai:
- **NotificationSummaryService** (`app/Services/NotificationSummaryService.php`): ringkasan turunan tanpa tabel baru untuk 13 kategori: foto belum, data pokok belum lengkap (NIK, No. KK, tanggal lahir, agama, alamat, nama ayah/ibu), rombel belum, rapor belum, dokumen wajib belum lengkap (definisi ketat `file_path` + seluruh `DokumenSiswa::JENIS_WAJIB`, siswa aktif), dokumen menunggu verifikasi, mutasi masuk menunggu, antrean e-Rapor pending, pengukuran fisik belum, bantuan menunggu verifikasi, bantuan cair belum diambil, tahun ajaran aktif belum ditetapkan, backup bermasalah. Semua item dibatasi izin modul; `detail()` mengembalikan rincian terbatas (maks. 20) dengan cek izin ulang.
- **Lonceng notifikasi** (`App\Livewire\NotificationBell` + view + `x-notification-icon`): badge = jumlah kategori aktif (bukan jumlah siswa), dropdown Alpine menampilkan ringkasan judul + jumlah tanpa nama siswa, tautan ke Pusat Notifikasi. Dipasang di header `layouts/app.blade.php` sebelum theme toggle.
- **Pusat Notifikasi** (`/notifikasi`, `notifikasi.index`, `App\Livewire\NotificationCenter`): statistik kategori aktif/temuan/aman, dikelompokkan per modul, daftar nol tetap ditampilkan sebagai aman, tombol "Lihat daftar" memuat rincian terbatas sesuai izin.
- **Deep link + filter URL**: Buku Induk (`filter=belum-foto|data-belum|belum-rapor`), Arsip Dokumen (`status=lengkap|belum`, `cakupan=aktif`, `verifikasi=menunggu`, `q`), Mutasi Masuk (`status=menunggu|cocok|dibatalkan`), Bantuan Program (`program=semua`, `tahun=semua`, `statusCair`, `statusAmbil`, `q`), Rapor (`tab=erapor` khusus `rapor.import`), Kesehatan (`tab=dashboard|data|impor`).
- **Sinkronisasi Dashboard**: statistik kelengkapan dokumen aktif kini memakai definisi ketat yang sama dengan notifikasi (`NotificationSummaryService::statistikDokumenAktif()`).
- **Perbaikan berkas terpotong**: `resources/views/livewire/buku-induk/buku-induk-show.blade.php` pada commit sebelumnya terpotong di modal hapus beasiswa; dilengkapi modal hapus beasiswa, kesejahteraan, rekening, dan penutup root div sehingga halaman detail siswa kembali dapat dirender.
- **Aset**: `npm run build` dijalankan (kelas Tailwind baru untuk notifikasi ikut terkompilasi).
- **Test**: `NotificationTest` 11 tests lulus; `RaporTest`, `VerifikasiDokumenTest`, `ErapPushInboxTest`, `BantuanLainnyaSuratTest`, `BukuIndukTest`, `BantuanProgramKelasTest`, `MutasiMasukTest`, `DashboardTest`, `NonAktifTest` lulus.

### Belum/Datang:
- Opsional: deep link `NonAktifIndex` (`statusDokumen`, `tab`) bila nanti dibutuhkan.
- Opsional: penanda "update gagal" pada notifikasi sistem belum ditambahkan.
- Perubahan belum di-commit.

## Progress: Dua Jenis Foto Siswa (Masuk/Kelas 1 & Lulus/Kelas 6)

### Selesai:
- **Tabel `foto_siswa`** (`2027_01_02_000001_create_foto_siswa_table.php`): `uuid`, `siswa_id`, `jenis` (`masuk`|`lulus`), `tahun_ajaran_id`, `path`, `mime`, `ukuran`, `uploaded_by`; unique `(siswa_id, jenis)` (2 slot tetap per siswa).
- **Backfill data lama** (`2027_01_02_000002_backfill_foto_siswa_from_foto_path.php`): `siswa.foto_path` yang ada dipindahkan menjadi record foto; status `lulus` atau pernah rombel kelas >= 6 -> `lulus`, selain itu -> `masuk`; kolom `foto_path` tetap dipertahankan sebagai fallback legacy.
- **Model `FotoSiswa`** + factory (`masuk()`/`lulus()`); relasi `Siswa::fotoSiswa()`, `fotoMasuk()`, `fotoLulus()`, accessor `fotoUtama` (prioritas lulus lalu masuk) dan `hasFoto()`.
- **`FotoSiswaService`**: simpan/ganti/hapus per jenis ke R2 `siswa/foto/{uuid}/{jenis}-{timestamp}-{acak}.{ext}`; hanya menghapus berkas jenis yang diganti/dihapus; bersihkan `foto_path` lama bila menunjuk berkas yang sama; catat audit `siswa.foto.unggah|ganti|hapus`.
- **Route & controller**: `GET /siswa/{siswa:uuid}/foto/{jenis}` (`siswa.foto.jenis`, izin `siswa.view`); route lama `siswa.foto` tetap menyajikan foto utama/fallback legacy; R2 signed URL + fallback disk lokal.
- **UI Buku Induk**: dua slot foto di hero (Foto Masuk/Kelas 1 & Foto Lulus/Kelas 6) dengan label tahun ajaran sesi, tombol Unggah/Ganti/Hapus; modal `<flux:modal name="foto-siswa">` dengan pilihan jenis + tahun ajaran (default tahun ajaran aktif) dan saran jenis dari rombel aktif (kelas 6 -> lulus); konfirmasi hapus via `<flux:modal name="hapus-foto">`.
- **Daftar & halaman lain**: thumbnail Buku Induk, header non-aktif, dan PDF Buku Induk memakai foto utama; PDF menampilkan kedua foto berlabel jenis + tahun ajaran (fallback legacy "Foto Siswa").
- **Filter & notifikasi**: `belum-foto` kini berarti belum punya foto sama sekali (tidak ada record & `foto_path` kosong); tambah filter/notifikasi `belum-foto-masuk` (siswa aktif kelas 1 TA aktif) dan `belum-foto-lulus` (siswa aktif kelas 6 TA aktif).
- **Test**: `FotoSiswaTest` 7 tests (backfill, service ganti/hapus per jenis, Livewire upload/hapus, otorisasi, route, filter/notifikasi, PDF dua foto + fallback). Seluruh suite lulus (121 passed, 2 skipped). Aset `npm run build` dijalankan; migrasi lokal dijalankan.

### Keputusan:
- 2 slot tetap (satu foto per jenis); unggah ulang mengganti jenis yang sama saja.
- Foto lama ditebak jenisnya dari data siswa; operator bisa mengganti/menghapus koreksi.
- Foto tetap privat di R2, akses lewat route terotorisasi; izin unggah `siswa.uploadFoto`, hapus `siswa.delete`.

### Sisa/Opsional:
- Belum ada ubah jenis/tahun ajaran foto tanpa unggah ulang (saat ini koreksi dengan unggah ulang).
- File backup blade lama `buku-induk-show.backup.blade.php` tidak diubah (masih memakai `foto_path`).

## Perbaikan Kompatibilitas Mobile — Sidebar Drawer

### Selesai:
- **Sidebar mobile off-canvas** di `resources/views/layouts/app.blade.php`: tombol hamburger (`lg:hidden`) di header membuka drawer kiri (`id="sidebar-mobile"`, `w-72`, `max-w-[85vw]`) dengan backdrop, transisi slide, tutup via overlay/tombol X/Esc/klik tautan, dan kunci scroll body (`overflow-hidden`).
- **Komponen `x-ui.sidebar-content`** (`resources/views/components/ui/sidebar-content.blade.php`): isi sidebar (logo, nav, kartu profil) diekstrak agar dipakai bersama desktop & mobile; drawer mobile memakai scope `collapsed: false` sendiri sehingga label selalu tampil.
- **Header mobile**: label tombol "Keluar" disembunyikan di layar kecil (`hidden sm:inline`) agar header tidak meluap.
- **`[x-cloak] { display: none !important }`** ditambahkan di `resources/css/app.css` (sebelumnya belum ada) untuk mencegah kedipan elemen sebelum Alpine siap.
- **Aset**: `npm run build` dijalankan; kelas baru (`-translate-x-full`, `w-72`, `max-w-[85vw]`, `z-50`) terkompilasi.
- **Test**: `MobileSidebarTest` (1 test, 6 assertions) lulus; `DashboardTest` smoke lulus.
- **Perbaikan lanjutan**: `x-ui.sidebar-content` kini menerima prop `navigation` (sebelumnya `$navigation` tidak diwariskan ke komponen Blade anonim sehingga seluruh menu hilang); layout mengirim `:navigation="$navigation ?? null"` ke sidebar desktop & drawer. Test memastikan label menu tampil di kedua tempat. Rilis `1.1.3`.
