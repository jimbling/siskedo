## Progress: Rekap Bantuan UI Redesign

### Selama Sesi ini:
- ✅ **Donut Chart Baru**: Menampilkan proporsi bantuan per kategori (PIP, BSM, SIABAZKu, Lainnya) dengan warna pastel lembut
- ✅ **Dropdown Tahun**: Berfungsi memilih tahun tertentu atau "— Semua Tahun —" untuk data gabungan
- ✅ **Validasi Syntax**: `php -l` dan `npm run build` lolos tanpa error
- ✅ **View Cache Dibersihkan**: `php artisan view:clear` untuk menghindari stale compiled view
- ✅ **Data dari Database**: Dropdown dan chart menggunakan data langsung dari tabel `siswa_program_bantuan`, tidak hardcode

### Komponen yang Diubah:
1. `resources/views/livewire/bantuan/rekap-bantuan-index.blade.php`
   - Ganti bar chart + trend lama dengan Chart.js Donut
   - Tambahkan `<canvas id="bantuanChart">` dan script Chart.js dari CDN
   - Script mendeteksi `livewire:initialized` dan render chart dengan `@json($donutData)`
   - Ketika tahun diubah, view akan re-render dan chart otomatis update

2. `app/Livewire/Bantuan/RekapBantuanIndex.php`
   - Tambah komputasi `$donutData` dari `$perProgram` (semua program aktif termasuk 0 value)
   - Pass `donutData` ke view

### Cara Kerja:
1. User buka `/rekap-bantuan`
2. Dropdown tahun muncul dari query database (`tahun_terima` distinct)
3. Pilih tahun → chart donut memperbarui label/data sesuai tahun terpilih
4. Pilih "— Semua Tahun —" → chart menampilkan seluruh sejarah
5. Semua kategori bantuan tetap tampil (termasuk 0 penerima) dengan warna berbeda

### Catatan Penting:
- Saat ini hanya ada data tahun **2026** di database → dropdown hanya menampilkannya
- Untuk menambah tahun: insert data ke `siswa_program_bantuan` dengan `tahun_terima` lain
- Chart warnanya soft pastel: `#10b981` (emerald), `#f59e0b` (amber), `#0ea5e9` (sky), `#f43f5e` (rose), `#6366f1` (indigo), `#14b8a6` (hijau tua)