## Progress: Verifikasi Keaslian Buku Induk (QR + Tanda Tangan Digital)

### Selesai:
- ✅ Uji homelab 1.1.0 **berhasil**: cetak ulang Buku Induk menampilkan QR asli dan halaman verifikasi `/v/{token}` dapat dibuka.
- ✅ QR asli pada PDF Buku Induk berisi URL `/v/{token}` (token acak 128-bit, tanpa data pribadi di QR).
- ✅ Tabel `dokumen_verifikasi` + model `DokumenVerifikasi`: menyimpan snapshot minimal, `content_sha256`, `pdf_sha256`, signature RSA-SHA256, status (`pending`/`valid`/`superseded`/`revoked`), serial, penerbit & penandatangan.
- ✅ `DocumentVerificationService`: terbit, tanda tangani, verifikasi, supersede saat cetak ulang, revoke, masking NISN (`00••••••78`).
- ✅ `QrCodeService` memakai `bacon/bacon-qr-code` GDLibRenderer (PNG data URI) untuk mPDF.
- ✅ Halaman publik `/v/{token}` (mobile-first, noindex, throttle 60/menit) + halaman tidak ditemukan; nama sekolah yang tampil (bukan SISKEDO).
- ✅ Cetak ulang: dokumen lama otomatis `superseded` dan menunjuk ke versi terbaru; status/keterangan terlihat di halaman publik & API.
- ✅ API publik: `GET /api/v1/verifikasi/{token}` dan `POST /api/v1/verifikasi/{token}/cocokkan` (`pdf_sha256`).
- ✅ Kunci RSA khusus dokumen (terpisah dari kunci updater), otomatis dibuat di `storage/app/private/siskedo/keys`; perintah `php artisan siskedo:verification:key` (opsional `--force`).
- ✅ Footer PDF & blok tanda tangan memakai nama sekolah; QR + serial + nama sekolah + Kepala Sekolah.
- ✅ Test `VerifikasiDokumenTest`: 5 lulus (55 assertions); total suite 100 lulus, 2 skipped.
- ✅ Versi dinaikkan ke `1.1.0`.

### Fase API — selesai diuji di homelab (1.1.0):
- ✅ `GET /api/v1/verifikasi/{token}`: token sah → `valid:true`, `tanda_tangan.valid:true`, NISN tersamar, tanpa data sensitif.
- ✅ `POST /api/v1/verifikasi/{token}/cocokkan`: hash PDF benar → `match:true, valid:true`; hash salah → `match:false, valid:false`.
- ✅ Token acak → HTTP `404` dengan `"status":"tidak_ditemukan"`.
- ✅ Cetak ulang: token lama → `status:superseded`, `digantikan_oleh` berisi serial + URL versi baru (`BI/2026/000002`); token baru → `valid:true`.
- ✅ `content_sha256` sama saat data tidak berubah; `pdf_sha256` berubah karena token/serial/waktu terbit baru (wajar).
- ✅ Dokumentasi: `docs/API-VERIFIKASI.md`.
- Belum dibuat (opsional menunggu kebutuhan): pembatasan CORS per-origin (saat ini `Access-Control-Allow-Origin: *`), kunci API untuk mitra, endpoint kunci publik untuk verifikasi offline, halaman unggah PDF untuk cek mandiri.

### Catatan:
- Kunci privat ada di storage privat dan tidak ikut paket update; cadangkan berkas kunci.
- `php artisan migrate --force` diperlukan (otomatis saat update via GUI).
- Batas privasi: NISN disamarkan di halaman/API publik; NIK/KK/alamat/foto tidak pernah dikembalikan.

---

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

## Analisa Hasil Belajar (Rapor Peserta Didik) — Fase 1 & Analitik Dasar
### Selesai
- Tabel `mata_pelajaran` (kode, nama, alias, urutan, aktif) + seeder 7 mapel default dengan alias kode leger (`PAIDBP`, `PPDK`, `BI`, `MU`, `PJODK`, `SB`, `MLBD`); `GKS` kosong diabaikan saat impor.
- Tabel `rapor` (UUID route key, unique siswa+tahun_ajaran+semester), `rapor_nilai`, `rapor_ekstrakurikuler` + model, factory, relasi Siswa/Kelas/TahunAjaran.
- Permission `rapor.view`, `rapor.import`, `rapor.manage` (awal hanya Super Admin) + menu Akademik → Analisa Hasil Belajar (`chart-bar`), via migrasi `2026_12_31_000003`–`000007` (sudah dijalankan di DB lokal).
- Impor Excel leger (PhpSpreadsheet) & PDF rapor (Python pdfplumber via Symfony Process, auto-deteksi venv/py/python3) dengan pratinjau, koreksi NISN manual + cocokkan ulang, konfirmasi nama berbeda, peringatan timpa, dan modal konfirmasi `<flux:modal>` sebelum simpan transaksional + audit log (`rapor.import`, `rapor.import.timpa`).
- Halaman `/akademik/rapor`: tab Rekap (filter tahun ajaran/semester/kelas/cari/hanya perlu perhatian, ringkasan), tab Analitik & Grafik (distribusi rata-rata, tren per semester, rata-rata per mapel, ringkasan kelas, daftar siswa perlu perhatian), tab Impor Leger/PDF.
- Halaman detail rapor (`/akademik/rapor/{uuid}`): riwayat tren siswa, nilai mapel + capaian, kehadiran, catatan wali kelas, kokurikuler, ekstrakurikuler, pengesahan; edit dengan konfirmasi modal & audit `rapor.update`.
- Halaman pengaturan (`/akademik/rapor/pengaturan`): ambang perlu perhatian di `settings` (`rapor.ambang_perhatian`, default 75) dan CRUD referensi mapel + alias.
- Buku Induk siswa: bagian **Riwayat Rapor** (hanya pemilik `rapor.view`) lintas semester + penanda mapel di bawah ambang.
- Test `tests/Feature/RaporTest.php` (12 test, 93 assertion) lulus; parser PDF diuji lokal terhadap sampel `acuan/Rapor Kelas1.pdf` (9 siswa, 7 nilai/siswa) tanpa menyimpan data asli.
- Perbaikan bug parser PDF: bila bagian **Kokurikuler/Ekstrakurikuler** tercetak di bawah tabel nilai pada halaman yang sama (contoh: rapor Kelas 2), area tabel nilai dipotong di judul bagian tersebut agar teks kokurikuler tidak ikut menjadi nama mapel terakhir (`Bahasa Jawa` terbaca utuh, alias `MLBD` cocok). Ditambah regression test `scripts/rapor/test_parse_rapor.py` (2 test lulus).
- Catatan versi: parser PDF butuh Python + `pdfplumber` (`scripts/rapor/requirements.txt`); pada server gunakan venv `/opt/buku-induk/scripts/rapor/.venv` atau `python3` sistem.
### Keputusan
- Pencocokan utama NISN; nama dinormalisasi hanya untuk verifikasi. NISN tidak ditemukan tidak disimpan otomatis; konflik nama harus dikonfirmasi manual; rapor lama pada kombinasi siswa+tahun+semester ditimpa dengan peringatan.
- Ambang perlu perhatian global di tabel settings (bukan hardcode), relasi mapel memakai `mata_pelajaran_id`.
### Sisa / Rencana Berikutnya
- Uji manual UI di browser lokal (tema terang/gelap, responsif HP) dengan data dummy.
- Impor ulang PDF rapor Kelas 2 (yang sebelumnya sempat terkena bug parser) setelah parser diperbaiki.
- Opsional Fase 2 lanjutan: ekspor PDF/Excel rekap & rapor, grafik lebih lanjut (radar mapel/kehadiran, heatmap kelas), penugasan permission ke role selain Super Admin.

## Dashboard — Penataan Ulang Layout & Keseimbangan Kartu
### Selesai
- Grid utama diubah dari 12 kolom (8/4) menjadi 10 kolom: kiri 60% (`xl:col-span-6`), kanan 40% (`xl:col-span-4`) supaya kolom kanan tidak kosong.
- Kartu statistik Data Peserta Didik 8 → 6: "Total Siswa" + "Siswa Aktif" digabung jadi satu kartu (sub: "dari X total siswa"); "Penerima KIP" + "Layak PIP" digabung jadi kartu "Siswa Bantuan" (hitung distinct via `orWhere`, sub: "KIP X • PIP Y"). Semua grid statistik sekarang `lg:grid-cols-3` dengan `gap-5` agar kartu lebih lega.
- Komponen `x-dashboard.stat-card` mendapat props opsional `sub` untuk catatan kecil di bawah angka.
- Kolom kanan kini dua kartu: **Log Aktivitas Live** (scroll `max-h-[52vh]`) + **Riwayat Backup** (4 backup terakhir: badge status, nama file, retensi dari `settings`, tombol "Kelola" ke `settings.backup` bila punya izin `backup.manage`); keduanya dalam wrapper `xl:sticky`.
- Test `DashboardTest` ditambah kasus kartu gabungan + riwayat backup (4 test, 29 assertion lulus; suite lengkap 66 passed, 2 skip lama).
- Kartu **Analitik Nilai Rapor** (dua grafik ditumpuk vertikal, tinggi `h-36`/`h-44`) dan **Rata-rata Nilai per Kelas** dipindah ke kolom kanan di bawah Riwayat Backup agar kolom kanan terisi sampai bawah; wrapper `sticky` dilepas karena kolom kanan kini lebih tinggi dari viewport. Script grafik tetap di section kiri (`$el` mencakup seluruh root komponen).
- Perbaikan grafik melebihi lebar kartu: grid grafik diberi `grid-cols-1` (track `minmax(0,1fr)`), item kartu grafik `min-w-0 overflow-hidden`, container grafik `w-full min-w-0`, canvas `block max-w-full`, dan kolom kiri/kanan `min-w-0` — mencegah lebar intrinsik canvas Chart.js mendorong track grid.
### Keputusan
- Penggabungan kartu tanpa menghapus properti lama (`totalSiswa`, `siswaKip`, `siswaLayakPip` tetap ada) agar test & komponen lain tidak berubah; hanya presentasi view yang disatukan.
- Riwayat backup memakai properti `riwayatBackup` baru dari `BackupLog` (4 teratas), bukan hanya status terakhir, agar kartu kanan terasa informatif.
### Sisa / Rencana Berikutnya
- Uji visual di browser (tema terang/gelap, mobile/tablet) setelah `git pull` di homelab — tidak ada migrasi untuk perubahan ini.

## Perbaikan Impor PDF Rapor — Layout Tabel Dinamis
### Selesai
- Parser `scripts/rapor/parse_rapor.py` kini membaca tabel **nilai**, **ekstrakurikuler**, dan **catatan wali kelas** dari sel tabel PDF (pdfplumber `extract_tables()`), bukan koordinat x yang di-hardcode untuk Kelas 1. Layout Kelas 3 (kolom nama/nilai lebih ke kiri, nama mapel 2–3 baris, ekskul 3 baris, catatan wali kelas bergeser) kini terbaca utuh; hasil `extract_tables()` di-cache per halaman.
- Fallback parser berbasis kata tetap dipertahankan untuk PDF tanpa garis tabel.
- Tambah 2 mapel default Kurikulum Merdeka: **IPAS** (`Ilmu Pengetahuan Alam dan Sosial (IPAS)`) dan **Bahasa Inggris** melalui migrasi `2026_12_31_000010_add_ipas_bahasa_inggris_to_mata_pelajaran.php` + `MataPelajaranSeeder`, lengkap dengan alias.
- Peringatan mapel tidak dikenali kini memberi arahan ke **Pengaturan Analisa Hasil Belajar**, dengan tautan langsung di pratinjau bagi pemilik izin `rapor.manage`.
- Verifikasi: test parser Python 4 lulus; `RaporTest` 13 test / 102 assertion lulus; uji lokal `acuan/Rapor Kelas1.pdf` (9/9 siswa siap, 63 nilai) dan `acuan/Rapor Kelas3.pdf` (13/13 siswa siap, 117 nilai, 0 mapel tak dikenal, 35 ekskul) tanpa menyimpan data asli ke repo.
### Keputusan
- Kolom tabel dibaca dari struktur sel PDF agar tahan terhadap perbedaan margin/lebar kolom antar kelas/versi rapor; nama mapel dinormalkan (baris barulah digabung spasi).
- Mapel baru ditambahkan lewat migrasi idempoten agar instalasi lama ikut mendapatkannya tanpa perlu seed ulang.
### Sisa / Rencana Berikutnya
- Jalankan `php artisan migrate` di server setelah `git pull` (hanya menambah 2 mapel default; tidak mengubah data rapor).
- Uji manual unggah PDF Kelas 3 di browser dan periksa hasil pratinjau sebelum disimpan.

## Integrasi Bridge e-Rapor (Tarik Rapor via API Lokal) — Fase 1
### Selesai
- Konfigurasi `services.erapor_bridge` + `.env` (`ERAPOR_BRIDGE_URL`, `ERAPOR_BRIDGE_CLIENT_ID`, `ERAPOR_BRIDGE_CLIENT_SECRET`, `ERAPOR_BRIDGE_TIMEOUT`) untuk Bridge e-Rapor lokal `http://127.0.0.1:8536` (HMAC-SHA256, read-only).
- `ErapBridgeClient` (Laravel HTTP + signature HMAC, pagination otomatis siswa/rapor) dan `ErapRaporSyncService` (pratinjau, pencocokan NISN + nama, pemetaan mapel via `MataPelajaranResolver`, pemetaan nilai/kekuatan/perlu peningkatan, kehadiran, catatan wali, ekskul, kokurikuler, simpan per kelas).
- Sumber rapor baru `api` (`Rapor::SUMBER_API`, label "Tarik e-Rapor"); `RaporImportService` kini menerima `sumber=api` dan kolom `kekuatan`/`perlu_peningkatan` pada `rapor_nilai`.
- Command `php artisan erapor:cek` dan `php artisan erapor:tarik {semester_id} [--dry-run] [--force] [--tahun-ajaran=] [--semester=]`.
- Tab **Tarik e-Rapor** di halaman `/akademik/rapor` (Livewire): pilih semester e-Rapor, tahun ajaran & semester SISKEDO, Cek & Pratinjau, centang konfirmasi nama beda / lewati baris, lalu modal konfirmasi simpan + audit `rapor.erapor.sync`.
- Test `tests/Feature/ErapBridgeTest.php` (5 test, 53 assertion) + `RaporTest` (13 test) seluruhnya lulus (18 passed, 155 assertion).
### Keputusan
- Bridge tetap sistem terpisah di `C:\erapor-bridge`; SISKEDO tidak pernah konek langsung ke PostgreSQL e-Rapor.
- Sinkronisasi bersifat manual lewat pratinjau (tidak ada penjadwalan otomatis); rapor yang sudah ada pada siswa+tahun ajaran+semester sama akan ditimpa setelah konfirmasi dan dicatat di audit log.
- Kelas tujuan diambil dari tingkat kelas e-Rapor yang dipetakan ke tabel `kelas` SISKEDO; nama beda wajib dicentang manual; NISN tidak ditemukan/mapel tak dikenal dilewati dengan peringatan.
### Sisa
- Uji manual tarik e-Rapor lewat UI di browser lokal terhadap data nyata (dry-run menunjukkan 67 siswa siap, 16 akan menimpa rapor lama).
- Pembentukan/pemetaan ulang mapel tak dikenal (bila ada) melalui Pengaturan Analisa Hasil Belajar.
## Integrasi Bridge e-Rapor — Fase 2 (Koneksi e-Rapor + Push Antrean Pratinjau)
### Selesai
- **Koneksi e-Rapor** (`ErapIntegrationSettings`): kredensial pull & push disimpan di tabel `settings` (`erapor.*`) dengan secret terenkripsi `Crypt` (APP_KEY); fallback ke `config/services.php` / `.env` bila DB belum diisi. Prioritas DB > `.env`; audit `rapor.erapor.konfigurasi` hanya mencatat nama field.
- **Tab "Koneksi e-Rapor"** di `/akademik/rapor` (izin `rapor.manage`): kartu Tarik (URL, Client ID/Secret, timeout, opsional Cloudflare Access + tombol Uji Koneksi) dan kartu Unggah (toggle aktif, Client ID, tombol Buat Secret Acak yang tampil sekali + salin, endpoint ingest, status push terakhir).
- **`ErapBridgeClient`** membaca konfigurasi dari resolver (bukan langsung `.env`), mendukung override untuk uji koneksi dan header Cloudflare Access opsional.
- **Endpoint `POST /api/erapor/ingest`** (`routes/api.php`, stateless): middleware `VerifyErapPushSignature` (HMAC-SHA256 `X-Client-Id`, `X-Timestamp`, `X-Nonce`, `X-Signature`, toleransi ±300 detik, anti-replay nonce via cache) + throttle 60/menit. Mode `ping`, `preview` (validasi tanpa simpan), `queue` (antrean `pending`, idempoten untuk kiriman identik yang masih pending).
- **Antrean push** (`erapor_inbox`): `ErapInbox` + `ErapInboxService`; `ErapRaporSyncService::pratinjauItems()` dipakai bersama pull & push. UI tab **Tarik e-Rapor** kini punya bagian **Antrean dari Laptop** (Tinjau → pratinjau + pilih tahun ajaran/semester tujuan → Simpan/Tolak; riwayat terakhir). Simpan memakai `sumber=api` + audit `rapor.erapor.sync` dan `rapor.erapor.inbox`.
- **Bridge CLI push**: `C:\erapor-bridge\src\Push\Pusher.php`, `bin\push.php`, `bin\push-rapor.bat` (`--ping`, `--dry-run`, `20261`), konfigurasi `BRIDGE_PUSH_*` di `.env`/`.env.example`, dokumentasi README (termasuk matriks topologi lokal/homelab/VPS).
- **Tes**: `tests/Feature/ErapPushInboxTest.php` (5 test, 116 assertion) lulus; total bersama `ErapBridgeTest` + `RaporTest` = 23 passed.
- **Uji end-to-end lokal** (bridge `127.0.0.1:8536` → SISKEDO `127.0.0.1:8095`): `push-rapor.bat --ping` OK; `push 20261 --dry-run` → 67 siswa, 67 siap, 67 akan ditimpa; `push 20261` → inbox pending `35507c69-fce2-4af0-a843-77c084c5e823`; kirim ulang terdeteksi duplikat (tidak digandakan). Data sengaja dibiarkan di antrean untuk ditinjau lewat UI. Pull lokal (`erapor:cek`, `erapor:tarik 20261 --dry-run`) tetap berjalan.
### Keputusan
- Dua pasang kredensial terpisah: pull (SISKEDO → bridge) dan push (bridge → SISKEDO); secret disimpan terenkripsi (bukan hash) karena verifikasi HMAC butuh nilai asli di server.
- Push selalu masuk antrean pratinjau dulu; tidak ada penyimpanan otomatis dari endpoint.
- Homelab belum diuji (listrik mati): langkah nanti = tarik kode + `php artisan migrate` di homelab, buat secret di tab Koneksi e-Rapor, salin `BRIDGE_PUSH_URL=http://100.127.44.119:8095` + Client ID/Secret ke `.env` bridge laptop, lalu `push-rapor.bat --ping` dan `push-rapor.bat 20261`.
### Sisa
- Uji manual di browser lokal: buka `/akademik/rapor` → tab **Koneksi e-Rapor** (Uji Koneksi, salin secret push) dan tab **Tarik e-Rapor** → **Antrean dari Laptop** → Tinjau → Simpan/Tolak.
- Uji end-to-end ke homelab setelah listrik menyala (via Tailscale `100.127.44.119:8095`).
- Opsional: autostart bridge di laptop dan penjadwalan push.

## Panduan Pengguna Integrasi e-Rapor Bridge
### Selesai
- Menambahkan `docs/PANDUAN-ERAPOR-BRIDGE.md`: penjelasan arah tarik vs unggah, peta kredensial, topologi koneksi, langkah setup tarik/unggah, uji `--ping`/`--dry-run`/kirim antrean, alur tinjau & simpan, rotasi secret, troubleshooting, keamanan, dan ringkasan perintah bridge.

## Cetak Surat Keterangan Bantuan Lainnya (`/bantuan-lainnya`)
### Selesai
- Tombol **Cetak surat keterangan** per penerima dan **Cetak Masal** (sesuai filter aktif: jenis, tahun, status, pencarian) di halaman `/bantuan-lainnya`, memakai mesin surat yang sama dengan PIP (`BantuanSuratService`) dan rute unduh UUID `bantuan.surat.download` / `bantuan.cetak-masal-download` (PDF disimpan di R2, record ditandai `sudah_dicetak`).
- Kalimat penutup surat kini dinamis mengikuti `program_bantuan.kode` (fallback label): PIP tetap `... Penerima PIP Tahun ...`, bantuan lainnya menjadi `... Penerima BSM Tahun 2026`, `... Penerima SIABAZKu Tahun ...`, dst.
- Identitas siswa diambil dari data induk: nama, NISN, tempat/tanggal lahir, kelas (rombel aktif → riwayat rombel → rapor terbaru → snapshot bantuan), dan nama ayah/ibu dari `orang_tua_wali` bila snapshot kosong. No. Rekening & Virtual Account yang kosong ditulis `-`. Nomor surat memakai `nomor_sk` bila diisi, tanggal surat memakai `tanggal_sk` bila diisi.
- Nama file unduhan mengikuti jenis bantuan (`Surat_Keterangan_BSM_...pdf`); judul PDF juga menyebut jenis bantuan.
- Test baru `tests/Feature/BantuanLainnyaSuratTest.php` (6 test, 28 assertion); seluruh suite 81 passed, 2 skipped (pre-existing).
- Ikon tombol edit pada tabel `/bantuan-lainnya` diperbaiki menjadi ikon pensil (pencil-square) yang jelas.
### Keputusan
- Nama bantuan pada kalimat surat memakai `kode` program (sesuai contoh BSM/SIABAZKu dan badge jenis di UI), fallback ke `label` lalu "Bantuan Lainnya" bila kode kosong.
- Surat PIP lama tetap kompatibel; perbaikan `-` untuk rekening/VA kosong dan fallback identitas data induk juga berlaku untuk PIP.
### Sisa
- Uji manual cetak surat BSM/SIABAZKu di browser (pastikan kop/logo sekolah sudah diatur) dan cek unduhan dari halaman `/bantuan-lainnya`.
- Deploy: `git pull` + `php artisan optimize:clear` (tidak ada migrasi baru).

## Kolom & Filter Kelas di Halaman `/bantuan` (PIP)
### Selesai
- Menambah kolom **Kelas** pada tabel penerima PIP di `/bantuan`, nilainya diambil dari snapshot bantuan → rombel aktif → rapor terbaru (`SiswaProgramBantuan::kelasLabel()`).
- Menambah filter **Kelas** (opsi mengikuti data tahun terpilih, urut alami) yang memengaruhi daftar penerima dan statistik ringkas; filter kelas direset saat tahun berganti.
- Test baru `tests/Feature/BantuanProgramKelasTest.php`; seluruh suite 82 passed, 2 skipped (pre-existing).
### Sisa
- Uji manual filter kelas di browser `/bantuan`.

## Perapian Header `/bantuan` (PIP)
### Selesai
- Mengganti header generik, kartu statistik kosong, dan blok "Rekapitulasi per Jenis Bantuan" dengan satu hero card PIP berlatar gradien soft (brand → putih → sky) dan aksen blur dekoratif, badge "Program Indonesia Pintar" + tahun/tahap aktif, judul, deskripsi relevan, dan tombol **Import Excel**.
- Ringkasan PIP ditampilkan sebagai 4 kartu kaca lembut: Total Penerima, Sudah Diambil, Sudah Dicetak, dan Dana Cair (mengikuti filter tahun/tahap/kelas aktif).
- Query `perJenis` yang tidak lagi dipakai dihapus dari `BantuanProgramIndex`.
- Keempat kartu ringkasan memakai latar putih solid, border `ink-200`, bayangan lembut, dan ikon berwarna agar bentuk kartu tetap tegas di mode terang.
## Arsip PDF Rapor pada Integrasi Bridge e-Rapor
### Selesai
- Bridge (`C:\erapor-bridge`, terpisah dari repo): `ErapPdfStore` membaca PDF rapor dari folder `public` e-Rapor (`BRIDGE_ERAPOR_PDF_DIR`), endpoint tarik baru `GET /api/v1/semester/{semesterId}/pdf?nisn=...` (HMAC, base64, maks 100 NISN), dan `Pusher::kirimPdf()` + `bin/push.php` mengunggah PDF tiap siswa ke staging SISKEDO (`POST /api/erapor/pdf?inbox_id=...&nisn=...`, body PDF mentah, HMAC, header `X-Pdf-Filename`) setelah push antrean. `.env.example`, `bin/bridge.php`, dan README bridge diperbarui.
- SISKEDO: tabel `erapor_pdf_staging` + model `ErapPdfStaging`; endpoint `POST /api/erapor/pdf` (`ErapPdfIngestController`, middleware HMAC push, throttle 300/menit) menyimpan PDF ke storage privat per antrean; batas ukuran `RAPOR_MAX_PDF_KB` (default 10240).
- `ErapBridgeClient::raporPdf()` mengunduh PDF batch (base64); `RaporPdfMerger` menggabung PDF via mPDF/FPDI; `ErapRaporPdfService` mengarsipkan PDF per kelas untuk mode tarik (link `pdf` dari payload) maupun push (staging saat commit), memperbarui arsip yang sudah ada (tanpa duplikasi) dengan `sumber=erapor`, lalu membersihkan staging saat commit/tolak.
- `ErapRaporSyncService::simpan()` mengembalikan key `arsip` (jumlah_arsip, jumlah_siswa, tidak_tersedia, pesan); kegagalan PDF tidak membatalkan simpan data rapor. UI tab Tarik e-Rapor menampilkan lencana "PDF tersedia" pada pratinjau, jumlah PDF staging pada antrean, dan toast/peringatan hasil arsip. Command `erapor:tarik` ikut melaporkan arsip.
- `docs/PANDUAN-ERAPOR-BRIDGE.md` diperbarui (BRIDGE_ERAPOR_PDF_DIR, alur arsip PDF tarik/push, troubleshooting PDF, keamanan storage). Test baru `tests/Feature/ErapRaporPdfTest.php` (3 test); `ErapBridgeTest`, `ErapPushInboxTest`, `ErapRaporPdfTest`, `RaporArsipTest` = 16 passed, 241 assertion.
### Keputusan
- PDF diambil dari link asli e-Rapor (bukan generate ulang di SISKEDO, tanpa unggah manual) dan diarsipkan satu PDF per kelas/semester/tahun ajaran mengikuti pola arsip impor PDF.
- Di Windows, mPDF/FPDI harus melepas objek pembaca sebelum berkas sumber/target ditimpa atau dihapus agar tidak terkunci.
### Sisa
- Uji manual alur tarik & push PDF di browser lokal (pastikan PDF sudah di-generate e-Rapor), lalu deploy: `git pull` + `php artisan migrate` + `php artisan optimize:clear` di homelab; salin `BRIDGE_ERAPOR_PDF_DIR` ke `.env` bridge laptop.

## Perbaikan Unduhan Arsip PDF Rapor
### Selesai
- Memperbaiki `RaporArsipDownloadController::unduhSatu()` yang error `TypeError` karena `Storage::download()` mengembalikan `StreamedResponse`, sedangkan method dideklarasikan bertipe `Illuminate\Http\Response`. Return type `unduhSatu()` dan `unduhMassal()` diubah ke `Symfony\Component\HttpFoundation\Response`.
- Memperbaiki unduhan massal ZIP: `ZipArchive::open('php://output')` gagal karena stream output tidak dapat di-seek. Sekarang ZIP dibuat di berkas sementara, dialirkan lewat `response()->streamDownload()`, lalu berkas sementara dihapus otomatis.
- Test baru `test_unduh_satu_dan_massal_arsip_pdf` di `tests/Feature/RaporArsipTest.php` memverifikasi unduhan PDF tunggal (header & isi) serta arsip ZIP berisi berkas arsip. Total `RaporArsipTest` = 4 passed, 25 assertion.
### Keputusan
- Unduhan arsip tetap privat lewat route berizin `rapor.view`; berkas ZIP tidak disimpan permanen di server.

## Konfirmasi Modal Tolak & Setujui Antrean e-Rapor
### Selesai
- Menghapus `wire:confirm` (dialog bawaan browser) pada tombol **Tolak** antrean push di tab Tarik e-Rapor dan menggantinya dengan `<flux:modal name="tolak-inbox">` yang dibuka lewat `bukaTolakInbox()`.
- Modal Tolak menampilkan ringkasan informatif (semester & tahun ajaran e-Rapor, jumlah siswa, jumlah PDF staging yang akan dihapus, pengirim, waktu diterima, tujuan penyimpanan), kolom catatan penolakan opsional (maks 500 karakter, tersimpan di `erapor_inbox.catatan`), serta tombol konfirmasi dengan status loading. Ditambah `tutupTolakInbox()` dan parameter opsional `$catatan` pada `tolakInbox()`.
- Modal **Setujui & Simpan** (`konfirmasi-erapor`) diperkaya: kartu statistik Siap disimpan / Akan ditimpa / PDF siap, panel tujuan penyimpanan + info antrean, peringatan penimpaan, info arsip PDF otomatis, dan tombol "Setujui & Simpan X Rapor" dengan status loading. Ditambah method `jumlahPdfErapSiap()` dan data `eraporTujuanTahunAjaran` untuk modal.
- Test baru `test_modal_tolak_antrean_menampilkan_ringkasan_dan_menyimpan_catatan` di `tests/Feature/ErapPushInboxTest.php`. `ErapBridgeTest`, `ErapPushInboxTest`, `ErapRaporPdfTest` = 14 passed, 240 assertion.
### Keputusan
- Semua konfirmasi aksi berisiko di tab Tarik e-Rapor memakai modal Flux (bukan dialog browser) dan menyimpan alasan penolakan untuk jejak audit/riwayat antrean.
### Sisa
- Uji manual tampilan modal di browser lokal untuk mode terang/gelap dan perangkat HP.
- Catatan deploy homelab: setelah `git pull` wajib menjalankan `php artisan migrate --force` agar tabel `erapor_pdf_staging` tersedia (bila terlewat, halaman `/akademik/rapor` dan unggah PDF push menghasilkan error 500 `no such table: erapor_pdf_staging`). Setelah migrasi, kirim ulang `push-rapor.bat <semester_id>` agar PDF diunggah ke antrean yang sudah ada (antrean data terdeteksi duplikat, tidak digandakan).
## Sistem Pembaruan Aplikasi via GUI (Self-Update)
### Selesai
- Menambahkan `VERSION` (1.0.0), `config/update.php` (kunci publik RSA default, direktori kerja, batas paket, ukuran chunk), migrasi `2026_12_31_000013_create_update_logs_table.php` (tabel `update_logs` + menu `pengaturan.pembaruan` + permission `update.run` untuk Super Admin), dan model `UpdateLog`.
- `app/Services/UpdateService.php`: verifikasi tanda tangan RSA-SHA256 manifest, validasi path/whitelist, checksum SHA-256 seluruh berkas, tolak downgrade & paket slim bila `composer.lock` berubah, kunci proses (`flock`), cadangan database via `BackupService`, cadangan berkas + `.env`, mode pemeliharaan, salin berkas, tambah kunci `.env` baru tanpa menimpa, `migrate --force`, `optimize:clear`, cek kesehatan, rollback otomatis penuh (berkas + `.env` + database), rollback manual, retensi snapshot (3 terakhir + kegagalan terakhir), audit log.
- `app/Console/Commands/BuildUpdateCommand.php` (`php artisan siskedo:build-update`): paket ZIP `payload/*` + `manifest.json` + `signature.txt`; opsi `--slim`, `--key`, `--output`, `--env-add`; mengecualikan `.env`, `storage/`, SQLite, `.git`, `node_modules`, `bootstrap/cache/*.php`, `public/hot|storage`.
- `UpdateUploadController` + unggah per potongan 512 KB dari halaman **Pengaturan → Pembaruan Aplikasi** (`app/Livewire/Settings/Update.php` + view) dengan modal konfirmasi `<flux:modal>` untuk pasang & rollback, pra-cek server, riwayat, dan detail langkah.
- Menu sidebar `Pengaturan → Pembaruan Aplikasi` (izin `update.run`), route `settings.update` dan `settings.update.upload`.
- `BackupService` kini menghormati path SQLite dari config (bukan hanya `database_path`) sehingga snapshot/restore konsisten.
- Test `tests/Feature/UpdateSystemTest.php` (8 test, 56 assertion): paket valid + migrasi, tanda tangan salah, path traversal, migrasi gagal -> rollback berkas/env/DB, `.env` lama tidak tertimpa, paket slim ditolak saat lock berubah, rollback manual, unggah potongan + proteksi izin halaman.
- Dokumen `docs/PANDUAN-UPDATE-GUI.md`.
### Keputusan
- Paket default membawa `vendor/` dan `public/build`; tanpa git/composer/exec di server. Sumber manual upload dulu; `UPDATE_SERVER_URL` disiapkan untuk sumber HTTP bertanda tangan berikutnya.
- Instalasi berjalan satu request dengan `set_time_limit(0)`; rollback manual memakai arsip backup di `storage/app/private/siskedo/backups`.
### Sisa
- Deploy awal ke homelab sekali lewat `git pull && php artisan migrate --force && php artisan optimize:clear`; setelah itu pembaruan lewat GUI.
- Uji manual unggah paket hasil build di browser (mode terang/gelap, HP) dan siapkan sumber HTTP/GitHub Releases bila diperlukan.
