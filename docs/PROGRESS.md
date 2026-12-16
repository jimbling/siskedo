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
## Progress: Manajemen Peserta Didik Non-Aktif (Alumni & Mutasi Keluar)

### Selesai
- Skema baru `alasan_mutasi` (7 alasan referensi, dapat diedit admin) dan `mutasi_siswa` (event log dengan UUID, snapshot sebelum/sesudah, batch UUID, pembatalan).
- Backfill otomatis siswa berstatus lulus/pindah/keluar lama ke `mutasi_siswa` (idempoten).
- `MutasiService` sebagai satu sumber logika: catat kelulusan, mutasi keluar, delegasi dari RombelService, kelulusan massal per-siswa transaksi, pembatalan (undo) bergaya void dengan alasan wajib, batas LIFO event terbaru, fallback rombel untuk data backfill, dan audit log `mutasi.dicatat`/`mutasi.dibatalkan`.
- `MutasiDashboardService` untuk statistik, kelengkapan dokumen, tahun tersedia, sebaran alasan, dan lulusan per tahun.
- Halaman Livewire: dashboard (tab Ringkasan/Alumni/Mutasi Keluar, kartu statistik pastel, grafik Chart.js, filter, progress dokumen), detail mutasi (UUID, unggah/verifikasi/hapus dokumen, riwayat, jejak audit, modal undo), Kelulusan Massal, dan Catat Mutasi Keluar (semua konfirmasi via flux:modal).
- Dokumen wajib non-aktif per tipe ditambahkan di `DokumenSiswa::wajibNonaktif()`; unggah memakai arsip privat R2 seperti ArsipDokumen.
- Menu `Peserta Didik Non-Aktif` di Akademik, menu referensi `alasan_mutasi`, permission `nonaktif.view`, `nonaktif.manage`, `nonaktif.batalkan`, serta seeder referensi.
- Perbaikan migrasi `tahap_keterangan` agar aman pada instalasi baru (plus migrasi ensure terpisah).
- Test `tests/Feature/NonAktifTest.php` (13 test) dan seluruh suite lulus (25 passed, 2 skipped); `npm run build` sukses.

### Keputusan
- Undo tidak pernah menghapus data: status record menjadi `dibatalkan` dan snapshot dipakai untuk mengembalikan status siswa/rombel.
- Mutasi Masuk dan template PDF Surat Rekomendasi Penerimaan Siswa Pindah ditunda ke fase berikutnya.
- Semua dokumen saat ini diunggah manual (tanpa generate PDF otomatis).

### Sisa / Fase Berikutnya
- Mutasi Masuk.
- Template Surat Rekomendasi Menerima Siswa Pindah (DomPDF).
- Uji manual UI di browser lokal (tema terang/gelap, responsif HP) dan verifikasi alur unggah dokumen dengan R2.
