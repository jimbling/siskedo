# SISKEDO: Sistem Informasi SDN Kedungrejo
Modul utama: Buku Induk Peserta Didik + Sistem Bantuan Peserta Didik.
Satuan pendidikan: SD Negeri Kedungrejo, Kec. Pengasih, Kab. Kulon Progo, D.I. Yogyakarta.
Aplikasi ini milik dan untuk satu sekolah (single-tenant), tampilannya harus eksklusif dan khas SISKEDO, bukan terlihat seperti template admin umum.

Baca juga: `docs/SPESIFIKASI-FIELD.md` (acuan field F-PD & ekspor Dapodik). Jika ada `docs/PLAN.md` dan `docs/PROGRESS.md`, baca keduanya di awal sesi.

## Stack (wajib)
- Laravel 12, PHP 8.2+, MySQL/MariaDB
- Livewire (komponen class-based) + Flux UI + Tailwind CSS
- DILARANG memakai Filament, AdminLTE, Bootstrap, atau jQuery
- Cek dokumentasi versi terpasang sebelum memakai API Livewire/Flux/Laravel (jangan menebak dari ingatan)
- Flux: pakai komponen gratis sebisanya. Komponen Pro (jika lisensi dibeli) WAJIB dibungkus komponen internal `x-ui.*` agar bisa diganti tanpa mengubah halaman
- Tanpa dependensi yang butuh root, Node di server, atau daemon. Queue driver `database`, scheduler via cron hosting
- Aset di-build lokal (`npm run build`) dan ikut paket rilis; `vendor/` ikut dibundel; server produksi tidak butuh Node, Composer, atau akses ke repositori berlisensi
- PDF pakai DomPDF/mPDF (bukan Browsershot/Chrome, tidak jalan di shared hosting)

## Lingkungan target
- Shared hosting, terminal non-root, tanpa Docker
- Semua fitur harus jalan di shared hosting: path relatif aman, fallback bila symlink storage tidak bisa, hindari exec/shell_exec
- Pasang lewat web installer (cek requirement, input DB, buat super admin, migrate+seed, tulis .env, kunci installer)
- Update/patch dari halaman admin (paket zip bertanda tangan + backup + rollback)

## Sistem desain SISKEDO (eksklusif)
- Semua warna, font, radius, bayangan, dan jarak didefinisikan sebagai design token (CSS variables + konfigurasi Tailwind) di satu tempat, supaya identitas visual bisa diubah tanpa menyentuh halaman
- Identitas: warna dan logo SDN Kedungrejo (tanyakan ke pemilik jika belum ada), tipografi khas, tema terang dan gelap, responsif HP/tablet
- Larang tampilan generik: jangan biarkan hasil default starter kit. Rancang layout dashboard, kartu statistik, profil siswa, dan timeline dengan karakter sendiri
- Interaktif dan informatif: dashboard dengan grafik, pencarian global (Cmd/Ctrl+K), filter tersimpan, empty state yang informatif, skeleton loading, toast, konfirmasi aksi berisiko **wajib pakai `<flux:modal>` (Flux gratis)**, indikator kelengkapan data siswa
- Aksesibel: kontras cukup, navigasi keyboard, label form jelas

## Pustaka komponen internal (dibangun lebih dulu, dipakai semua modul)
- `x-ui.*`: pembungkus komponen Flux + komponen sendiri (kartu statistik, timeline, badge status, empty state, stepper, panel info, avatar siswa)
- Tabel data generik: pencarian, filter, sort, paginasi, aksi massal, kolom dikonfigurasi lewat definisi (bukan ditulis ulang per modul)
- Renderer form berbasis konfigurasi: seksi, tab, validasi, field dinamis (custom fields dari admin)
- Pola CRUD dasar (Livewire) yang disalin tiap modul; jangan menulis CRUD dari nol lagi
- Layanan impor/ekspor, cetak PDF, dan audit log yang bisa dipakai ulang

## Prinsip data
- Field inti = kolom tabel. Perubahan/penambahan formulir = custom fields dari admin (tanpa ubah kode)
- Seksi form & halaman detail siswa dikonfigurasi dari tabel (urutan, tampil/sembunyi, per jenjang)
- Semua pilihan (agama, pekerjaan, pendidikan, penghasilan, kebutuhan khusus, dll.) = tabel referensi `kode`, `label`, `alias`, dapat diedit admin
- Data berulang/berhistori (periodik fisik, prestasi, beasiswa, kartu kesejahteraan, riwayat kelas, mutasi, dokumen, bantuan) = tabel relasi sendiri, bukan kolom statis
- Ayah/ibu/wali = satu tabel dengan kolom `hubungan`; pilihan ganda = tabel pivot
- Soft delete pada data siswa; perubahan data penting masuk audit log

## Aturan kode
- Konvensi Laravel; Form Request, Policy, Enum, Action/Service class
- Migrasi + factory + seeder untuk semua tabel
- Teks UI Bahasa Indonesia lewat file lang
- Test (Pest) untuk logika inti: validasi NIK/NISN/KK, mutasi, kenaikan kelas, kelayakan bantuan, importer Dapodik, updater
- Gunakan generator artisan (make:model -mfs, dst.) untuk kerangka; agen fokus pada logika
- Konfigurasi lewat .env dan tabel settings; tidak ada rahasia di repo

## Privasi & keamanan (data anak, UU PDP)
- JANGAN menaruh data siswa nyata (termasuk file Excel/PDF acuan berisi data asli) di repo, seeder, test, atau log. Pakai data dummy dari factory
- RBAC (Spatie Permission): Super Admin, Operator Sekolah, Kepala Sekolah, Guru/Wali Kelas, Viewer
- NIK, No. KK, No. rekening: enkripsi di database (atau masking di UI) + audit log akses
- Dokumen arsip di storage privat, akses lewat controller berotorisasi/signed URL, validasi MIME & ukuran
- Rate limit login, 2FA opsional, kebijakan password kuat
- **Route key sensitif pakai UUID**: untuk entitas data siswa/dokumen/bantuan, jangan pakai ID integer di URL. Tambah kolom `uuid` (unique, indexed), generate di `creating`, backfill data lama via migrasi, dan set `getRouteKeyName()` mengembalikan `uuid`. UUID mencegah enumerasi; otorisasi Policy/RBAC tetap wajib.

## Hemat token
- Kerjakan satu fase per sesi. Di akhir fase, tulis ringkasan ke `docs/PROGRESS.md` (selesai, keputusan, sisa)
- Jangan menampilkan ulang isi file setelah mengubahnya; ringkas hasil test (hanya yang gagal)
- Jangan membaca seluruh repo; baca bagian relevan saja

## Lingkungan LOKAL
path = "C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe"

### Menjalankan server lokal (Windows)
- Cek port dulu: `Get-NetTCPConnection -State Listen -LocalPort 8000` (jika sudah listen, jangan start ulang).
- Jalankan `artisan serve --no-reload` secara **detached** via `Start-Process` (jangan andalkan job background tool — proses ikut mati/exit saat job selesai):
  ```powershell
  $php = "C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe"
  $tmp = "C:\Users\ASUS\AppData\Local\Temp\opencode"
  Start-Process -FilePath $php -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8000','--no-reload' -WorkingDirectory 'C:\laragon\www\siskedo' -WindowStyle Hidden -RedirectStandardOutput "$tmp\siskedo-serve.out.log" -RedirectStandardError "$tmp\siskedo-serve.err.log"
  ```
  Tanpa `--no-reload`, mode reload default memakai forking yang gagal di Windows (`forking is not supported on this platform`).
- Verifikasi sekali dengan `curl.exe` (jangan `Invoke-WebRequest`, error saat redirect 302): `curl.exe -s -o NUL -w "%{http_code} -> %{redirect_url}" http://127.0.0.1:8000/` → `/` 302 ke `/masuk/?next=/` (route login sekarang `/masuk/`, bukan `/login`); `curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8000/masuk/` → 200.
- `.env` lokal: SQLite `database/database.sqlite`, `APP_URL=http://127.0.0.1:8000`; Vite dev server biasanya sudah aktif di port 5173.
- Setelah detached, port biasanya langsung listen (<1 detik); jika tidak, cek `$tmp\siskedo-serve.err.log` — jangan polling berulang.