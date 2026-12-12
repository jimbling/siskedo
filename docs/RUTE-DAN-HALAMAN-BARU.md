# SISKEDO — Panduan Menambah Halaman & Menu Baru

**Versi:** 1.0  
**Tujuan:** Catatan rujukan agar halaman baru tidak gagal render sidebar / menu / permission.  
**Bahasa:** Indonesia

---

## Masalah yang pernah terjadi (dokumen ini mencegahnya kembali)

Menambah rute baru via `Route::get('/akademik/rombel', App\Livewire\Akademik\RombelIndex::class)->name(...)` secara langsung pada halaman Livewire full-page menyebabkan **sidebar hilang** saat diakses.

Penyebab: komponen Livewire full-page (`RombelIndex`) merender view sendiri tanpa `layouts.app`, sementara sidebar ada di `layouts.app` dan diisi oleh `NavigationComposer`.  
Cara halaman lain (mis. `SiswaIndex`, `BukuIndukIndex`) aman karena `render()` memanggil `->layout('layouts.app')`.

---

## Checklist menambah halaman baru (full-page Livewire)

Setiap kali menambah halaman baru, jalankan langkah ini dalam urutan:

### 1. Buat komponen Livewire (jika belum ada)

```php
php artisan make:livewire Akademik/KelasIndex
```

### 2. Tambahkan `->layout('layouts.app')` di `render()`

HARUS ada di setiap komponen full-page agar sidebar ikut ter-render:

```php
public function render(): View
{
    return view('livewire.akademik.kelas-index', [...])
        ->layout('layouts.app');   // <-- WAJIB
}
```

Opsional: tambahkan judul halaman:

```php
    ->layout('layouts.app', ['title' => 'Manajemen Kelas'])
```

atau via attribute:

```php
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class KelasIndex extends Component
```

**Jangan** pakai wrapper view (`@extends('layouts.app')` di blade) untuk halaman Livewire full-page — itu akan menyebabkan nested rendering dan sidebar kosong.

### 3. Daftarkan route di `routes/web.php`

Masukkan di dalam group `web, EnsureInstalled, auth` yang ada:

```php
Route::middleware('can:kelas.manage')->group(function () {
    Route::get('/akademik/kelas', App\Livewire\Akademik\KelasIndex::class)->name('akademik.kelas');
});
```

Jangan menambah di luar group `auth`, kecuali halaman publik.

### 4. Buat permission baru di `CoreModule.php`

Tambah nama permission di array `permissions()`:

```php
'kelas.manage',
```

### 5. Sinkronkan menu & permission ke database

Jalankan:

```bash
php artisan siskedo:sync
```

Ini akan:
- Membuat/memperbarui menu dari `CoreModule::menus()`.
- Membuat permission dari `CoreModule::permissions()`.
- Men-sync permission ke role Super Admin.
- Memanggil `Menu::bumpCacheVersion()` agar cache menu ter-reset.

### 6. Bersihkan cache (pastikan perubahan langsung terlihat)

```bash
php artisan view:clear
php artisan route:clear
php artisan cache:clear
php artisan config:clear
```

### 7. Verifikasi

1. Login sebagai Super Admin (atau user dengan permission yang baru dibuat).
2. Buka halaman baru di browser.
3. **Sidebar harus tampil penuh** dan menu baru harus ada di daftar.
4. Hard refresh (`Ctrl+F5`) jika menu belum muncul.

---

## Cara menambah menu sidebar baru

Menu di-sidebar diambil dari tabel `menus` di database, bukan langsung dari kode. Kode sumber adalah `CoreModule::menus()`.

### Langkah A: Tambahkan definisi menu di `CoreModule.php`

Tambah entri array di dalam `menus()`:

```php
[
    'key' => 'akademik',
    'label' => 'Akademik',
    'icon' => 'graduation-cap',
    'permission' => 'tahun_ajaran.manage',
    'sort' => 38,
    'children' => [
        [
            'key' => 'akademik.kelas',
            'label' => 'Manajemen Kelas',
            'icon' => 'classroom',
            'route' => 'akademik.kelas',
            'permission' => 'kelas.manage',
            'sort' => 10,
        ],
    ],
],
```

### Langkah B: Sinkronkan ke database

```bash
php artisan siskedo:sync
```

### Langkah C: Verifikasi cache

Karena `Menu::treeFor()` di-cache 5 menit, kalau tidak ingin menunggu, jalankan:

```bash
php artisan cache:clear
```

atau paksa reset versi:

```bash
php artisan tinker --execute="\App\Models\Menu::bumpCacheVersion();"
```

> Catatan: Jika menambah menu secara manual langsung ke DB (bukan via `siskedo:sync`), `Menu::saved()` event tidak terpicu saat raw SQL insert, jadi cache versi **tidak** naik otomatis. Harus dipakai `bumpCacheVersion()` atau `cache:clear` secara manual.

---

## Cara menambah permission baru

1. Tambahkan nama permission di `CoreModule::permissions()`.
2. Jalankan `php artisan siskedo:sync` (membuat permission di tabel `permissions` dan sync ke Super Admin).
3. Jika ingin role lain juga punya, atur via UI Pengaturan → Pengguna atau lewat kode Seeder/Action.

---

## Referensi cepat: file yang terlibat

| File | Peran |
|---|---|
| `routes/web.php` | Mendaftarkan route + middleware `can:*` |
| `app/Modules/Core/CoreModule.php` | Definisi menu & daftar permission |
| `app/Support/Modules/MenuSynchronizer.php` | Sync menu + permission ke DB (`artisan siskedo:sync`) |
| `app/Models/Menu.php` | `treeFor()` (cached 5 menit), `buildTreeFor()`, `bumpCacheVersion()` |
| `app/View/Composers/NavigationComposer.php` | Mengirim `$navigation` ke `layouts.app` |
| `resources/views/layouts/app.blade.php` | Layout utama yang berisi sidebar |
| `app/Livewire/*/*Index.php` | Komponen halaman; **wajib** `->layout('layouts.app')` |

---

## Troubleshooting cepat

| Gejala | Penyebab probable | Solusi |
|---|---|---|
| Sidebar hilang di halaman baru | `render()` tidak pakai `->layout('layouts.app')` | Tambah `->layout('layouts.app')` |
| Menu baru tidak muncul di sidebar | Cache menu atau belum di-sync ke DB | `php artisan siskedo:sync` lalu `cache:clear` |
| Akses route 403 | User belum punya permission `xxx.manage` | Tambah permission via `siskedo:sync` atau assign ke role |
| Menu muncul tapi klik tidak ada efek | Route belum terdaftar atau `route` salah | Cek `routes/web.php` dan `Route::has('nama.route')` |

## Catatan fitur Rombel (Manajemen Rombel)

### Logika yang berlaku (UI)

1. **Saat buka halaman**: langsung tampilkan daftar siswa **belum termapping rombel** untuk Tahun Ajaran terpilih (default: TA aktif). Panel "Belum Ditempatkan" adalah fokus utama.
2. **Multi-select**: pilih banyak siswa sekaligus lewat checkbox, dengan tombol "Pilih Semua" / "Bersihkan Pilihan".
3. **Keluarkan dari rombel**: saat salah pilih rombel, pilih siswa di panel "Siswa di Rombel" lalu klik **"Keluarkan Terpilih dari Rombel"** (atau "Keluarkan Semua dari Kelas Ini"). Aksi ini menghapus mapping rombel (record siswa_rombel) untuk TA tersebut, tanpa mengubah status siswa global.
4. **Penempatan massal**: pilih siswa belum ditempatkan (checkbox) → pilih Kelas tujuan → klik **"Tempatkan Terpilih ke Kelas"** (atau "Tempatkan Semua").

### Kondisi operasional saat ini (catatan penting)

- Data siswa pernah masuk **Rombel 1 TA 2026/2027** secara massal (belum dipetakan per kelas yang benar).
- Langkah yang dilakukan: **keluarkan dulu** siswa dari rombel yang salah (pakai "Keluarkan Semua dari Kelas Ini" / "Keluarkan Terpilih"), lalu **mapping ulang per kelas** dengan benar.

### File terkait

- pp/Livewire/Akademik/RombelIndex.php — komponen halaman (filter TA/kelas, multi-select, tempatkan/keluarkan, promosi naik/tinggal/lulus opsional).
- esources/views/livewire/akademik/rombel-index.blade.php — UI board.
- pp/Services/RombelService.php — siswaBelumDitempatkan(), siswaDiRombel(), 	empatkanMassal(), keluarkanMassal(), prosesMassal().
- pp/Models/SiswaRombel.php — riwayat rombel (unik siswa_id + tahun_ajaran_id).
- pp/Models/Kelas.php — master kelas 1-6.

### Catatan teknis

- keluarkanMassal() menghapus record siswa_rombel untuk TA (dan kelas, jika ditentukan). Ini aman untuk koreksi mapping salah; tidak menghapus data siswa.
- Untuk promosi akhir tahun (naik/tinggal/lulus) gunakan panel "Proses Naik / Tinggal / Lulus" (opsional) — ini mengubah status record sumber dan membuat record tujuan.
