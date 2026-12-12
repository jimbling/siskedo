# SISKEDO — Panduan Menambah Halaman & Menu Baru

Dokumen rujukan agar halaman baru tidak gagal render sidebar / menu / permission.

## Masalah yang pernah terjadi

- Menambah route Livewire full-page langsung tanpa `->layout('layouts.app')` menyebabkan **sidebar hilang**.
- Penyebab: komponen merender view sendiri tanpa layout utama (`layouts.app`) yang memuat sidebar + `NavigationComposer`.
- Pola benar (lihat `SiswaIndex`, `BukuIndukIndex`): route menunjuk ke class Livewire, dan `render()` mengembalikan `view(...)->layout('layouts.app')`.

## Checklist menambah halaman baru (full-page Livewire)

1. Buat komponen Livewire (`php artisan make:livewire ...`).
2. Di `render()` wajib: `return view(...)->layout('layouts.app');`
3. Daftarkan route di `routes/web.php` ke class Livewire (bukan closure yang merender blade wrapper).
4. Tambahkan permission + menu di `app/Modules/Core/CoreModule.php` (atau module terkait), lalu jalankan `php artisan siskedo:sync`.
5. Pastikan user/role punya permission (Super Admin biasanya sudah via sync).
6. Bersihkan cache: `php artisan view:clear; php artisan route:clear; php artisan cache:clear`.

## Yang HARUS dihindari

- Jangan pakai wrapper view `@extends('layouts.app')` + `@livewire(...)` untuk halaman Livewire full-page. Ini pola salah di project ini dan bikin sidebar hilang.
- Jangan insert menu langsung ke DB tanpa `siskedo:sync`/`bumpCacheVersion()` karena menu di-cache (`Menu::treeFor()` cache 5 menit).

## File kunci

- `routes/web.php` — definisi route.
- `app/Modules/Core/CoreModule.php` — definisi menu + permission modul.
- `app/Support/Modules/MenuSynchronizer.php` — sync menu/permission (`artisan siskedo:sync`).
- `app/Models/Menu.php` — `treeFor()` (cached), `buildTreeFor()`, `bumpCacheVersion()`.
- `app/View/Composers/NavigationComposer.php` — mengisi `$navigation` untuk layout.
- `resources/views/layouts/app.blade.php` — layout utama + sidebar.

## Troubleshooting cepat

| Gejala | Penyebab | Solusi |
|---|---|---|
| Sidebar hilang di halaman baru | `render()` tidak pakai `->layout('layouts.app')` | Tambahkan `->layout('layouts.app')` |
| Menu baru tidak muncul | Cache menu / belum sync | `php artisan siskedo:sync` lalu `cache:clear` |
| Akses route 403 | User belum punya permission | Sync/assign permission ke role |
| Menu muncul tapi route mati | Route belum terdaftar / nama salah | Cek `routes/web.php` dan `Route::has()` |

---

## Catatan fitur Rombel (Manajemen Rombel)

### Logika UI (Dual List Box Modern)

1. **Saat buka halaman**: panel kiri langsung menampilkan siswa **belum termapping rombel** untuk Tahun Ajaran terpilih (default TA aktif).
2. **Dual List Box**: panel kiri = belum ditempatkan, panel kanan = anggota rombel kelas terpilih. Klik nama siswa untuk memilih (highlight). Bisa pilih banyak.
3. **Tombol tengah** memindahkan data:
   - `>` pindahkan terpilih (kiri → kanan/kelas)
   - `>>` pindahkan semua yang belum ditempatkan ke kelas
   - `<` keluarkan terpilih dari rombel (kanan → kiri)
   - `<<` keluarkan semua dari kelas
4. **Keluarkan dari rombel** = hapus record `siswa_rombel` untuk TA tersebut (bukan ubah status siswa global). Ini dipakai untuk koreksi mapping salah.
5. **Penempatan** = buat record `siswa_rombel` aktif untuk TA+kelas tujuan (lewat `RombelService::tempatkanMassal()`).

### Kondisi operasional (kasus nyata)

- Semua siswa pernah masuk Rombel 1 TA 2026/2027 secara massal (salah mapping).
- Langkah koreksi: pilih TA 2026/2027 + Kelas 1 → klik `<<` (keluarkan semua). Ulangi per kelas jika perlu. Lalu mapping ulang per kelas dengan memilih siswa di panel kiri dan klik `>`.

### File terkait

- `app/Livewire/Akademik/RombelIndex.php` — state + aksi dual list box (toggle/pilih semua/pindah/keluar), render dengan `->layout('layouts.app')`.
- `resources/views/livewire/akademik/rombel-index.blade.php` — UI dual list box modern (dua panel + tombol tengah).
- `app/Services/RombelService.php` — `siswaBelumDitempatkan()`, `siswaDiRombel()`, `tempatkanMassal()`, `keluarkanMassal()`.
- `app/Models/SiswaRombel.php` — riwayat rombel (unik `siswa_id + tahun_ajaran_id`, tanpa soft delete).
- `app/Models/Kelas.php` — master kelas 1-6.

### Catatan teknis

- `keluarkanMassal()` menghapus record `siswa_rombel` (hard delete record mapping, bukan soft delete). Aman untuk koreksi mapping; tidak menghapus data siswa.
- `SiswaRombel` tidak pakai SoftDeletes, jadi setelah dikeluarkan bisa ditempatkan ulang tanpa bentrok unique.
- "Pilih semua" bekerja pada daftar yang sedang tampil (menghormati filter cari).
