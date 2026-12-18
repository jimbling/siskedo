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

## Progress: Mutasi Masuk + Surat Rekomendasi Menerima Murid Pindahan

### Selesai
- Migrasi perluasan `school_identity` (pangkat/golongan kepala sekolah, dusun, kelurahan, kecamatan, kabupaten, provinsi, kode pos) dan tabel `mutasi_masuk` terpisah dari `siswa` (UUID, NISN unik 10 digit, nomor surat unik, status menunggu/cocok/dibatalkan, `siswa_id` unik nullable, snapshot siswa, arsip surat pindah privat, audit).
- `SchoolIdentity`: helper `alamatLengkap()`, `alamatWilayah()`, `unitKerja()` (nama sekolah + Kapanewon {kecamatan}), `tempatTtd()`, dan `kurangUntukSuratRekomendasi()`.
- Form Pengaturan → Identitas Sekolah diperluas dengan field wilayah, Pangkat/Gol. Ru, dan Kode Pos.
- Model `MutasiMasuk` (+ factory, seeder kosong, relasi `Siswa::mutasiMasuk()`), service `MutasiMasukService` (catat/ubah/batal + restore snapshot, cocokkan NISN manual & otomatis, cocokkanSemuaMenunggu, unggah/hapus surat pindah privat, audit log), dan `MutasiMasukSuratService` (mPDF, A4, seluruh data dari DB, blokir cetak bila identitas sekolah belum lengkap).
- Halaman Livewire: daftar Mutasi Masuk (statistik, pencarian, filter status/tahun, cocokkan semua/satu), form catat/ubah, halaman detail (badge, aksi cetak/pratinjau surat rekomendasi, unggah/lihat/unduh/hapus surat pindah Dapodik, batalkan via flux:modal, jejak audit, tautan Buku Induk).
- Controller `MutasiMasukSuratController` untuk surat rekomendasi (inline/unduh) dan surat pindah Dapodik (dokumen privat berotorisasi).
- Integrasi `SiswaImportService::import()`: pencocokan otomatis mutasi menunggu berdasarkan NISN setelah import; hasil `mutasiMasukCocok` ditampilkan di ImportSiswa. Mutasi yang dicatat setelah siswa ada otomatis cocok.
- Hasil cocok: `siswa.jenis_pendaftaran = 'pindah'`, isi `sekolah_asal` bila kosong, badge **Siswa Pindahan** di Buku Induk.
- Route UUID (`/{mutasiMasuk}`), menu **Mutasi Masuk** di Akademik (ikon `user-plus`), permission `mutasi_masuk.view` & `mutasi_masuk.manage`, sudah `siskedo:sync` di DB lokal.
- Data identitas persuratan lokal diisi (Kedungtangkil, Karangsari, Pengasih, Kulon Progo, D.I. Yogyakarta, Penata Muda Tk.1 / IIIb); kode pos dikosongkan mengikuti template.
- Test `tests/Feature/MutasiMasukTest.php` (11 test) lulus; seluruh suite 36 passed, 2 skipped.
- Koreksi aturan NISN: tidak selalu 10 digit. Validasi di Mutasi Masuk dan form Siswa kini menerima angka 1–10 digit (bukan wajib tepat 10), tetap unik dan wajib pada Mutasi Masuk. Pencocokan NISN tetap berjalan untuk NISN pendek.
- Badge **Siswa Pindahan** memakai `x-ui.badge` varian `solid` (hijau tua + teks putih) agar tetap terbaca di banner dan mode gelap, bukan latar putih transparan.
- Mutasi yang sudah **cocok** kini terkunci: ubah dan batalkan dinonaktifkan di UI, form edit menolak akses, dan service menolak perubahan/pembatalan. Pengelolaan data siswa dilakukan melalui menu Data Siswa / Buku Induk.
- Surat rekomendasi memakai watermark logo sekolah di tengah halaman dari `school_identity.logo_path` (mPDF `SetWatermarkImage`, alpha 0.08, 84 mm).

### Keputusan
- Surat rekomendasi memakai mPDF (bukan DomPDF) sesuai pustaka terpasang dan pola BantuanSuratService.
- Mutasi Masuk tidak membuat data siswa baru dan tidak menghapus data saat dibatalkan; pembatalan hanya tersedia sebelum data cocok. Setelah cocok, data terkunci dan dikelola lewat Data Siswa.
- NISN boleh dikoreksi selama mutasi masih berstatus menunggu. Setelah cocok, NISN dan data mutasi tidak dapat diubah.
- Surat pindah Dapodik opsional & tidak menghalangi pencocokan; file divalidasi PDF/JPG/JPEG/PNG/WebP maks 5 MB.

### Sisa
- Uji manual UI di browser lokal (tema terang/gelap, responsif HP) dan pakai data dummy.
- (Opsional) Rapikan `BantuanSuratService` agar tidak lagi hardcode Kapanewon/TTD.
- Jejak Audit di halaman detail Mutasi Masuk kini berupa kartu berbahasa Indonesia dengan toggle "Dapat dimengerti" / "Informasi teknis" (JSON `old_values`/`new_values`), memakai trait `App\Models\Concerns\AuditLogMutasiMasuk` pada model `AuditLog`.
- Buku Induk: tambah filter **tahun masuk/angkatan** (dropdown dari DB, jumlah siswa per tahun), kolom **Tahun Masuk**, dan ringkasan "N siswa masuk tahun X". Tahun diambil dari 4 digit pertama `tahun_masuk` (mis. `2026/2027` → 2026), fallback ke `tanggal_masuk`. Helper `Siswa::tahunAngkatan()`. Test `BukuIndukTest` diperluas; seluruh suite 37 passed, 2 skipped.
- Catatan data lokal: 69 siswa, kolom `tahun_masuk` dan `tanggal_masuk` masih kosong; opsi filter akan terisi setelah pembenahan data siswa satu per satu.
- Buku Induk: tambah kolom thumbnail foto siswa (40×40, `object-cover`) sebelum kolom Nama, memakai route terotorisasi `siswa.foto`; fallback inisial 2 huruf bila foto kosong/gagal dimuat. Test `BukuIndukTest` ditambah (3 passed, 1 skipped).
- Pengaturan Akun: hilangkan badge "My Account" di header; kartu Hak Akses ditata ulang per kelompok (Siswa, Akademik, Bantuan, Dokumen & Kesehatan, Referensi, Sistem) dengan label Indonesia + penjelasan singkat dan kode izin kecil. Tata letak halaman: kartu identitas horizontal full-width di atas, lalu grid 2 kolom dengan sidebar navigasi (anchor ke tiap bagian, sticky di desktop) + kolom konten: Informasi Pribadi, lalu Keamanan Akun & Foto Profil sejajar, lalu 2FA, lalu Hak Akses dengan kelompok disusun 2–3 kolom. Padding ganda kartu dihapus. Test `AccountSettingsTest` baru (2 passed).
- Keamanan sesi: hapus opsi "Ingat saya" (remember-me) di form login dan alur login/2FA; `SESSION_LIFETIME=30` menit dan `SESSION_ENCRYPT=true` di `.env`/`.env.example`. Test `LoginSessionSecurityTest` baru (termasuk uji login berhasil masuk dashboard tanpa remember). Catatan produksi: jika diakses lewat HTTP (mis. IP:port), set `SESSION_SECURE_COOKIE=false`; wajib `true` saat sudah HTTPS. Rotasi `remember_token` + truncate `sessions` untuk memutus cookie lama.
- Tambah folder lokal `/acuan/` di `.gitignore` agar tidak ikut ter-commit.
