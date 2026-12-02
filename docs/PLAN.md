# Rencana FASE 0 – SISKEDO (Sistem Informasi SDN Kedungrejo)

> **Catatan Penting:** Semua perencanaan dimulai dari asumsi lingkungan **PHP 8.4** (local Laragon path: `C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe` dan hosting sudah menyediakan PHP 8.4.28). Semua checklist, requirement, dan perintah Artisan diasumsikan menggunakan versi ini. Tidak ada perubahan struktur karena versi PHP, hanya perlu memastikan ekstensi terinstal di kedua lingkungan.

---

## 1. Audit Hosting – checklist perintah terminal

| # | Checklist | Catatan |
|---|-----------|---------|
| 1 | `php -v` → versi **8.4** | Di lokal: PHP 8.4.24 (Laragon). Di hosting: PHP 8.4.28 (NTS). |
| 2 | `php -m` → ekstensi dibutuhkan: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `mysqli`, `pdo_mysql`, `xml`, `zip`, `openssl`, `intl`, `ionCube` | Pastikan ada di kedua lingkungan. |
| 3 | `composer --version` → versi 2+ | |
| 4 | Cek `php.ini`: `upload_max_filesize`, `post_max_size`, `memory_limit`, `max_execution_time` | Pastikan mengizinkan upload Excel > 2 MB dan ekspor Dapodik. |
| 5 | `php -i | grep open_basedir` → nilai atau `no value` | Jika ada batasan, perlu sintaks penulisan path relatif yang aman. |
| 6 | `df -h` → kuota disk tersedia | |
| 7 | Struktur `public_html` → ada symlink `storage -> /home/.../storage/app/public` | Validasi fallback jika symlink tidak bisa. |
| 8 | `crontab -l` → ada scheduler Laravel (`schedule:run` tiap menit) | Pastikan `ea-php82` atau versi 8.4 bisa menjalankan Artisan. |
| 9 | `exec ON/OFF` → `exec ON` | Hindari `shell_exec`, `passthru` di produksi. |
|10| `ln -s` sintaks contoh: `ln -s /home/user/siskedo/public ~/public_html/siskedo` | Pastikan `./public` ter‑direct ke `public_html/<domain>`. |
|11| Database → MySQL/MariaDB versi 10.11.19 (di hosting) | |
|12| Rate limit login, 2FA opsional | Konfigurasi di kemudian hari. |

**Pertanyaan konfirmasi:**
- Sudah pasti alamat domain dan folder `public_html/web.sdnkedungrejo.sch.id` (atau sesuai domain Anda)?
- Apakah `open_basedir` kosong (tidak ada batasan) atau perlu penyesuaian path di kode?
- Ukuran upload maksimal berapa yang disetujui (default hosting sering 2 MB, bisa di‑override via `.htaccess`)?

---

## 2. Arsitektur – struktur folder/modul & deploy shared hosting

- **Laravel 12** diletakkan di root proyek `C:\laragon\www\siskedo`.
- **Folder `public/`** adalah folder yang diexpose ke web server. Di shared hosting, `public_html/<domain>` akan menunjuk ke `./public/` via `.htaccess` atau konfigurasi VirtualHost.
- **`vendor/`** ikut dibundel (commit) sehingga server produksi tidak butuh `composer install`.
- **`storage/app/public/`** berisi file ekspor PDF, foto siswa, bukti pembayaran bantuan. Kalau symlink `storage -> ...` tidak bisa dibuat, gunakan fitur signed URL di controller.
- **Web installer**: menjalankan `php artisan install` (custom command) yang cek requirement, input DB, buat super admin, `migrate + seed`, tulis `.env`, lalu kunci installer (menghapus route installer atau menandai tabel `settings` dengan `installed = 1`).
- **Updater/patch**: dari halaman admin mengunggah paket zip bertanda tangan. Proses: pre‑check → backup DB + file → `maintenance mode` → `composer install --no-dev` → `php artisan migrate` → `php artisan optimize`. Jika gagal: rollback ke versi sebelumnya (restore DB dump & file lama). Semua dijalankan di dalam `maintenance mode`.

**Struktur folder:**
```
siskedo/
├─ app/
├─ bootstrap/
├─ config/
├─ database/
├─ public/                <-- di‑map ke public_html/domain/
├─ routes/
├─ storage/               <-- symlink ke /home/.../storage/app/public (jika izinkan)
├─ .env
├─ composer.json
├─ package.json (hanya untuk build lokal, tidak di‑install di server)
├─ tailwind.config.js
└─ ...
```

---

## 3. Flux UI – komponen gratis vs Pro & strategi `x-ui.*`

Dokumentasi Flux versi terbaru (2026) menyediakan komponen berikut **gratis**:

| Grup | Komponen gratis | Catatan |
|------|----------------|---------|
| Layout | ` flux-collapse`, ` flux-accordion`, ` flux-tabs` | |
| Data entry | ` flux-input`, ` flux-textarea`, ` flux-select`, ` flux-radio`, ` flux-checkbox`, ` flux-switch`, ` flux-date-picker` (native HTML5 fallback) | |
| Display | ` flux-badge`, ` flux-tag`, ` flux-alert`, ` flux-notification` | |
| Table | ` flux-table` (basic), ` flux-pagination` | |
| Chart | ` flux-chart` (via Chart.js) — gratis untuk grafik sederhana | |
| Feedback | ` flux-toast`, ` flux-dialog` | |
| Navigasi | ` flux-navbar`, ` flux-sidebar`, ` flux-breadcrumb` | |

**Pro (berbayar) yang mungkin dibutuhkan:**
- ` flux-progress-step` (stepper) — bisa digantikan dengan komponen internal kustom.
- ` flux-data-table` (fitur sorting/ filtering advanced) — akan dibangun ulang menggunakan tabel generik kustom.
- ` flux-modal` dengan animasi lanjut — bisa dibungkus `x-ui-modal`.

**Strategi `x-ui.*`:**
Setiap komponen Flux yang dibutuhkan (baik gratis maupun Pro) akan dibungkus dalam komponen internal, misalnya:
- `x-flux-date-picker` → mengemas ` flux-date-picker` beserta logika validasi dan label ID.
- `x-flux-data-table` → menampung definisi kolom, pencarian, sort, paginasi, aksi massal; secara internal menggunakan ` flux-table` + emit event ke komponen induk.
- `x-ui-toast` → standar toast info/ success/ error yang konsisten seluruh aplikasi.
- Jika suatu saat lisensi Pro dibeli, cukup gantikan implementasi di dalam `x-ui.*` tanpa mengubah halaman yang menggunakan komponen tersebut.

**Catatan pengguna:** Untuk SISKEDO, kita pakai **Flux gratis** untuk komponen seperti toast, modal, konfirmasi, dan yang lainnya. Jika suatu komponen Pro yang dibutuhkan di masa depan, cukup pakai `x-ui.*` wrapper untuk mengganti tanpa mengubah halaman.

---

## 4. Sistem Desain SISKEDO – visual & design token

### Arah visual yang dipilih: **Opsi B – Modern Minimal**

- **Palet warna utama**: Tema terang: hijau muda + gris soft; gelap: gelap‑charcoal dengan highlight hijau.
- **Deskripsi**: Lebar netral, cocok untuk dashboard yang dinamis (grafik), tetap identik SISKEDO karena warna diambil dari identifikasi sekolah namun tidak kental seperti ungu.
- **Design token (CSS variables) satu tempat**:
  ```css
  :root { 
    --color-primary: #6c5ce7; 
    --color-success: #22c55e; 
    --color-warning: #f6e05e; 
    --color-danger: #ef4444; 
    --radius-sm: 0.375rem; 
    --radius-md: 0.5rem; 
    --radius-lg: 0.75rem; 
    --shadow-sm: 0 1px 2px 0 rgba(0,0,0,0.05); 
    --spacing-1: 0.25rem; 
    --spacing-2: 0.5rem; 
    --spacing-3: 1rem; 
    --font-base: 0.875rem/1.5 'Poppins', sans-serif; 
  }
  ```
- Tailwind dikonfigurasi `theme.extend.colors` dan `theme.extend.fontFamily` berdasarkan variabel ini, sehingga perubahan token hanya perlu diubah satu file.
- **Tipografi**: gunakan `Poppins` (web‑safe) atau font khas sekolah jika ada. Ukuran header dashboard lebih besar dari biasanya untuk memberikan kesan "eksklusif".
- **Tema gelap (dark mode)**: diasumsikan dikembangkan seiring perkembangan fitur, namun awalnya fokus pada terang.

**Pertanyaan:**
- **Logo SDN Kedungrejo sudah ada format file apa (SVG/PNG)?** Saya butuh untuk mengintegrasikan ke varian warna B.
- Apakah pemilik sekolah ingin **tema gelap (dark mode) diasumsikan dari awal** atau hanya terang saja?

---

## 5. Pustaka Komponen Internal

### 5.1 Tabel Data Generik
- **Definisi disimpan di tabel `data_table_definitions`**: `name`, `model` (mis. `App\Models\Siswa`), `columns` (JSON: `{ field: 'nama', label: 'Nama', searchable: true, sortable: true, type: 'text|date|enum|relation' }`), `filters`, `actions` (massal/ per baris).
- **Livewire component** `DataTableTable` menerima `$definitionId` dan merender tabel sesuai konfigurasi. Tiap modul (siswa, bantuan, dst.) hanya perlu mendefinisikan kolom di admin, tidak perlu menulis ulang HTML tabel.

### 5.2 Renderer Form Berbasis Konfigurasi
- **Tabel `form_sections`**: `name`, `order`, `is_active`.
- **Tabel `form_fields`**: `section_id`, `order`, `name`, `type` (text, date, select, enum, relation), `label`, `validation_rules`, `is_required`, `reference_table` (jika select dari refs), `custom_options` (untuk select multi).
- **Livewire component** `FormRenderer` menerima `siswa_id` (atau null buat form baru) dan `section_id`. Ia akan membaca tabel `form_fields` dan merender field‑field secara dinamis, termasuk pemetaan custom field dari admin.
- **Pencarian global** (Cmd/Ctrl+K) bisa memanfaatkan definisi field yang searchable untuk membangun query `WHERE ... LIKE %...%`.

### 5.3 Pola CRUD Dasar (Livewire)
Setiap modul mengikuti pola:
1. `Component` Livewire (`SiswaComponent`, `BantuanComponent`).
2. `FormRequest` untuk validasi (termasuk validasi NIK/NISN/KK di level request).
3. `Service/Action` class untuk bisnis logic (mis. `CalculateEligibilityForPIP`).
4. `Redirect` kembali dengan `toast` sukses/gagal.

### 5.4 Komponen UI Khas (dibungkus `x-ui.*`)
| Komponen | Deskripsi | Wrapper `x-*` |
|----------|-----------|---------------|
| **Kartu Statistik** | Menampilkan jumlah siswa, bantuan, dll. | `x-stat-card` |
| **Timeline** | Riwayat kelas, mutasi, periode. | `x-timeline` |
| **Badge Status** | Layak PIP, status verifikasi, dll. | `x-badge` |
| **Empty State** | Ketika data masih kosong dengan pesan motivasi. | `x-empty-state` |
| **Stepper** | Form multi‑step (seperti pendaftaran). | `x-flux-stepper` (bisa pakai `flux-progress-step` jika ada lisensi, atau kustom) |
| **Panel Info** | Panel sekunder di halaman detail. | `x-panel` |

Setiap wrapper menerima props `title`, `class` (via Tailwind), dan slot untuk konten. Jika suatu komponen Pro diwanti, cukup ganti impor di dalam wrapper tanpa mengubah seluruh halaman.

**Pertanyaan:** **Sudah punya konvensi nama komponen `x-ui.*` di awal kode, atau perlu desain ulang struktur folder komponen?**

---

## 6. ERD Lengkap (Mermaid + Daftar Tabel & Kolom)

Berikut pemetaan setiap field dari `SPESIFIKASI-FIELD.md` ke tabel/kolom basis data. Field yang hanya ada di satu sumber (PDF atau Excel) ditandai, serta field nonaktif untuk jenjang SD.

### 6.1 Diagram Mermaid (ringkas)

```mermaid
erDiagram
    SISWA ||--|{ ORANG_TUWAI : "1-N"
    SISWA ||--|{ PENGUKURAN_PERIODIK : "1-N"
    SISWA ||--|{ PRESTASI : "1-N"
    SISWA ||--|{ BEASISWA : "1-N"
    SISWA ||--|{ KARTE_Kesejahteraan : "1-N"
    SISWA ||--|{ DOKUMENTARSIP : "1-N"
    SISWA ||--|{ RIWAYAT_KELAS : "1-N"
    SISWA ||--|{ MUTASI : "1-N"
    SISWA ||--|{ BANTUAN : "1-N"
    SISWA ||--|{ KEBUTUHAN_KHUSUS : "M-N"

    ORANG_TUWAI {
        int id_pk
        int siswa_fk
        string hubungan ("ayah/ibu/wali")
        string nama
        string nik
        int tahun_lahir
        int jenjang_pendidikan_fk
        string pekerjaan_fk
        string penghasilan_rangkaian_fk
        boolean kebutuhan_khusus
    }

    KEBUTUHAN_KHUSUS {
        int id_pk
        string kode (18 opsi)
        string label
    }

    PENGUKURAN_PERIODIK {
        int id_pk
        int siswa_fk
        decimal tinggi_badan
        decimal berat_badan
        decimal lingkar_kepala
        date tanggal_periode
    }

    PRESTASI {
        int id_pk
        int siswa_fk
        string jenis (Sains/Seni/Olahraga/Lain)
        string tingkat (Sekolah/Kab./Prov./Nasional/Internasional)
        string nama_prestasi
        int tahun
        string penyelenggara
        string peringkat
    }

    BEASISWA {
        int id_pk
        int siswa_fk
        string jenis (Anak berprestasi/Miskin/Pendidikan/Unggulan)
        string keterangan
        date_tahun_mulai
        date_tahun_selesai
    }

    KARTE_Kesejahteraan {
        int id_pk
        int siswa_fk
        string jenis (PKH/PIP/Kartu Perlindungan/SKS/Kesehatan)
        string nomor_kartu
        string nama_di_kartu
    }

    DOKUMENTARSIP {
        int id_pk
        int siswa_fk
        string kategori (akte, KK, surat_ijin, dll.)
        string versi
        string file_path (private storage)
        boolean status_verifikasi
    }

    RIWAYAT_KELAS {
        int id_pk
        int siswa_fk
        string tahun_ajaran
        string semester
        string rombel
        string wali_kelas_fk
        enum status ("Masuk","Naik","Pindah","Lulus")
    }

    MUTASI {
        int id_pk
        int siswa_fk
        enum tipe ("Masuk","Keluar")
        date tanggal
        string alasan
        string Sekolah_asal_tujuan
    }

    BANTUAN {
        int id_pk
        int siswa_fk
        int program_bantuan_fk
        date periode_mulai
        date periode_selesai
        string kriteria
        string status_verifikasi (pending/terverifikasi/ditolak)
        decimal nominal
        string status_cair (belum/cair)
        int rekening_bank_fk
        string bukti_path
    }

    PROGRAM_BANTUAN {
        int id_pk
        string kode (PIP/KIP/PKH/Beasiswa dst.)
        string label
        string alias (sebagai sinonim)
    }

    REKENING_BANK {
        int id_pk
        int siswa_fk
        string bank_name
        string no_rekening (terenkripsi)
        string atas_nama
    }

    WILAYAH {
        int id_pk
        string nama (Provinsi, Kabupaten, Kecamatan, Kelurahan)
        string kode
    }

    AGAMA {
        int id_pk
        string kode (01-07)
        string label
    }

    PENDIDIKAN {
        int id_pk
        string kode (01-11)
        string label
        string alias (seperti SMA sederajat)
    }

    PENghasilan_RANGKAIAN {
        int id_pk
        string kode rentang (mis. <1.000.000, 1-3jt, >3jt)
        string label
        string alias (sebagai mapping antar PDF/Excel)
    }
```

### 6.2 Daftar Tabel & Kolom Utama (merge PDF + Excel)

| Sumber | Field | Tabel / Kolom | Catatan |
|--------|-------|---------------|---------|
| **PDF F‑PD** | Nama lengkap | `siswa.nama_lengkap` | |
| | Jenis kelamin | `siswa.jenis_kelamin` | enum L/P |
| | NISN | `siswa.nisn` | 10 digit, opsional,unik |
| | NIK / No. KITAS | `siswa.nik` | 16 digit, validasi, JANGAN campur No. KK |
| | No. KK | `siswa.no_kk` | 16 digit |
| | Tempat lahir | `siswa.tempat_lahir` | |
| | Tanggal lahir | `siswa.tanggal_lahir` | date ISO |
| | Agama | `agama.kode` + `siswa.agama_id` | rel ref |
| | Kewarganegaraan | `siswa.kewarganegaraan` | WNI/WNA |
| | Kebutuhan khusus | `kebutuhan_khusus.kode` pivot siswa | 18 opsi |
| | Alamat jalan | `siswa.alamat_jalan` | |
| | RT/RW | `siswa.rt`, `siswa.rw` | angka |
| | Nama dusun | `siswa.nama_dusun` | |
| | Kelurahan/Desa | `wilayah.kelurahan_id` (opsional) | rel ref |
| | Kecamatan | `wilayah.kecamatan_id` | awalan "Kec." di Excel |
| | Kode pos | `siswa.kode_pos` | 5 digit |
| | Lintang/Bujur | `siswa.lintang`, `siswa.bujur` | desimal; mapping ke peta |
| | Tempat tinggal | `siswa.tempat_tinggal` | ref 01‑05 |
| | Moda transportasi | `siswa.moda_transportasi` | ref 01‑09 + 99 |
| | Telepon rumah | `siswa.telepon_rumah` | |
| | No. HP | `siswa.no_hp` | |
| | Email | `siswa.email` | |
| | Ayah/Ibu/Wali (nama, NIK, thn lahir, pendidikan, pekerjaan, penghasilan, kebutuhan khusus) | `orang_tuwai` (tabel satunya + kolom `hubungan`) | rel ref |
| | Periodik (tinggi badan, berat badan, lingkar kepala) | `pengukuran_periodik` | per‑periode |
| | Jarak rumah ke sekolah | `siswa.jarak_rumah_ke_sekolah` (km) | |
| | Waktu tempuh | `siswa.waktu_tempuh_jam`, `...menit` | |
| | Jumlah saudara kandung | `siswa.jml_saudara_kandung` | |
| | Rombel saat ini | `riwayat_kelas.rombel` | |
| | No. Seri Ijazah | `pendaftaran.no_seri_ijazah` | hanya SD (dinaktivkan untuk jenjang lain) |
| | No. Peserta UN SMP | `pendaftaran.no_peserta_UN_smp` | nonaktif untuk SD |
| | Kompetensi keahlian (SMK) | `pendaftaran.kompetensi_keahlian` | nonaktif SD |
| | Jenis pendaftaran | `pendaftaran.jenis_pendaftaran` (Baru/Pindah/Kembali) | |
| | Sekolah asal | `pendaftaran.sekolah_asal_id` | rel ref |
| | Keluar karena | `mutasi.tipe` (Mutasi/Dikeluarkan/Mengundur ds.) | |
| | Tanggal keluar | `mutasi.tanggal_keluar` | |
| | Data Ayah/Ibu/Wali (detail dari Excel) | `orang_tuwai` (sama tabel, field tambahan di row) | |

| **Excel daftar_pd** | Field | Tabel / Kolom | Catatan |
|----------------------|-------|---------------|---------|
| No | — | (urutan baris) | |
| Nama | `siswa.nama_lengkap` | | |
| NIPD | `siswa.nipd` (opsional) | field tambahan sekolah | |
| JK (L/P) | `siswa.jenis_kelamin` | | |
| NISN | `siswa.nisn` | | |
| Tempat Lahir | `siswa.tempat_lahir` | | |
| Tanggal Lahir (ISO) | `siswa.tanggal_lahir` | | |
| NIK | `siswa.nik` | | |
| Agama | `agama.kode` | | Label bisa berbeda (PDF 01‑07, Excel berbagai) |
| Alamat | `siswa.alamat_jalan` | | |
| RT | `siswa.rt` | angka |
| RW | `siswa.rw` | angka |
| Dusun | `siswa.nama_dusun` | | |
| Kelurahan | `wilayah.kelurahan_id` | | |
| Kecamatan | `wilayah.kecamatan_id` | awalan "Kec." harus dinormalkan |
| Kode Pos | `siswa.kode_pos` | 5 digit |
| Jenis Tinggal | `siswa.tempat_tinggal` | ref 01‑05 |
| Alat Transportasi | `siswa.moda_transportasi` | ref 01‑09 + 99 |
| Telepon | `siswa.telepon_rumah` | | |
| HP | `siswa.no_hp` | | |
| E‑Mail | `siswa.email` | | |
| SKHUN | `siswa.skhun` (opsional) | | |
| Penerima KPS | `siswa.penerima_kps` (bool) | | |
| No. KPS | `siswa.no_kps` (opsional) | | |
| Data Ayah/Ibu/Wali (per baris: Nama, thn lahir, jenjang pend., pekerjaan, penghasilan, NIK) | `orang_tuwai` (satu baris per hubungan) | label penghasilan & pendidikan BERBEDA antar sumber |
| Rombel Saat Ini | `riwayat_kelas.rombel` | | |
| No Peserta UN | `pendaftaran.no_peserta_UN_smp` | nonaktif SD |
| No Seri Ijazah | `pendaftaran.no_seri_ijazah` | relevan SD |
| Penerima KIP | `siswa.penerima_kip` (bool) | | |
| Nomor KIP | `siswa.nomor_kip` (opsional) | | |
| Nama di KIP | `siswa.nama_di_kip` (opsional) | | |
| Nomor KKS | `siswa.nomor_kks` (opsional) | | |
| Layak PIP (usulan sekolah) | `siswa.layak_pip` (bool) | | field penting untuk Bantuan |
| Alasan Layak PIP | `siswa.alasan_layak_pip` (ref) | | mis. "Siswa Miskin/Rentan Miskin" |
| Kebutuhan Khusus | `kebutuhan_khusus.kode` | 18 opsi sama PDF |
| Sekolah Asal | `pendaftaran.sekolah_asal_id` | | |
| Anak ke‑berapa | `siswa.anak_ke_berapa` int | sesuai KK |
| Lintang/Bujur | `siswa.lintang`, `siswa.bujur` | desimal |
| No KK | `siswa.no_kk` | | |
| Berat Badan | `pengukuran_periodik.berat_badan` kg | periodik |
| Tinggi Badan | `pengukuran_periodik.tinggi_badan` cm | periodik |
| Lingkar Kepala | `pengukuran_periodik.lingkar_kepala` cm | periodik |
| Jml Saudara Kandung | `siswa.jml_saudara_kandung` | | |
| Jarak Rumah ke Sekolah (KM) | `siswa.jarak_rumah_ke_sekolah` decimal | | |

**Catatan mapping:**
- Field hanya ada di PDF: `No. registrasi akta lahir`, `Tempat tinggal` ref detail, `Alasan menolak PIP` ref 01‑06.
- Field hanya ada di Excel: `Bank`, `Nomor Rekening Bank`, `Rekening Atas Nama`, `Layak PIP (usulan sekolah)`, `Alasan Layak PIP`, `Penerima KPS + No. KPS`, `Nomor KKS`.
- **Label berbeda:** misal `penghasilan`: PDF pakai rentang "Rp500.000‑Rp999.999", Excel "Rp1.000.001‑Rp3.000.000". Oleh itu tabel `penghasilan_rangkaian` punya `kode`, `label`, `alias` (daftar sinonim) agar importer bisa memetakan otomatis dan admin bisa diedit.
- **Pendidikan:** PDF: "05) SMA Sederajat"; Excel: "SMA / sederajat". Tabel `pendidikan` punya `alias` untuk sinkronisasi.

**Pertanyaan:**
- **Field `Bank`, `No. rekening`, `Atas nama`** perlu dibuat tabel terpisah `rekening_bank` atau tetap kolom di tabel `siswa` dengan enkripsi? Saran: tabel terpisah + enkripsi kolom `no_rekening`.
- **Apakah kita perlu membuat view/virtual column** untuk ekspor PDF (F‑PD) agar field yang hanya ada di Excel juga bisa dicetak dengan kondisi "kosong jika tidak terisi"?

---

## 7. Tabel Referensi (kode, label, alias) & Strategi Pemetaan Label

### 7.1 Tabel utama referensi
| Tabel | Kolom utama | Contoh data |
|-------|-------------|-------------|
| `agama` | `kode` (char 2), `label` (Indonesia), `alias` (text, koma‑pisah untuk sinonim) | 01 – Islam, alias: "Islam, Agama Islam" |
| `pendidikan` | `kode`, `label`, `alias` | 01 – Tidak sekolah, alias: "Belum Sekolah, Tdk Lulus SD" |
| `pekerjaan` | `kode`, `label`, `alias` | 01 – Tidak bekerja, alias: "PKWT, Pegawai Negeri" |
| `penghasilan_rangkaian` | `kode` (rentang), `label`, `alias` | <Rp1.000.000 – alias: "<1jt, Rendah" |
| `kebutuhan_khusus` | `kode` (2 huruf), `label`, `alias` | C1 – Grahita sedang, alias: "C1,Sedang" |
| `program_bantuan` | `kode`, `label`, `alias` | PIP – alias: "Penyejahteraan Indonesia Primer" |
| `wilayah` | `kode`, `label`, `alias` | 3504 – Kulon Progo, alias: "Kab. Kulon Progo" |

**Mengapa kolom `alias`?** Saat impor Excel/Dapodik, sistem akan mencocokkan nilai kolom dengan `alias` dari tabel referensi. Jika ada kecocokan, `kode` terisi otomatis; jika tidak, admin bisa menambahkan alias baru dari halaman admin.

### 7.2 Alur pemetaan label antar sumber
1. **Ekspor Dapodik (Excel)** di‑upload → parser membaca nilai setiap kolom.
2. Untuk kolom bertipe referensi (agama, pendidikan, pekerjaan, penghasilan, kebutuhan khusus), sistem melakukan `WHERE alias LIKE %value% OR label LIKE %value%` di tabel referensi.
3. Jika ditemukan satu kecocokan → ambil `kode` dan simpan ke tabel relasi.
4. Jika ditemukan banyak (≥2) → tampilkan dialog pemilihan ke pengguna admin (misal: pilih agama yang sesuai).
5. Jika tidak ditemukan → field ditandai merah di laporan "baris bermasalah" dan admin diminta menambah alias dari halaman admin.

**Pertanyaan:**
- **Apakah kita ingin otomatisasi penuh (tanpa konfirmasi admin)** untuk label yang pasti cocok (misal kode 2 digit pasti 1 agama), atau **selalu minta konfirmasi** ketika ada lebih dari 1 kandidat?

---

## 8. Custom Fields + Konfigurasi Seksi Form dari Admin

### 8.1 Mekanisme munculnya custom field
- Admin menambah baris di tabel `custom_fields`:
  - `name` (mis. `nilai_tambahan`)
  - `label` (teks tampil di UI)
  - `type` (text, date, select, enum, relation)
  - `reference_table` (jika type select/relation)
  - `section` (nama seksi, mis. ` data_prenatal`, ` data_kebidanan`)
  - `order` (urutan dalam seksi)
  - `is_required` (bool)
  - `is_active` (bool, bisa dinonaktifkan tanpa hapus)
  - `visible_per_jenjang` (enum: semua, sd, smk, dll.)

- Saat **form tambah/ubah siswa** dimuat, Livewire component `FormRenderer` akan:
  1. Ambil daftar `section` yang aktif per jenjang pendaftaran.
  2. Untuk masing‑section, ambil `form_fields` (termasuk custom field).
  3. Render input sesuai `type`, dengan validasi dari `validation_rules`.
  4. Field custom juga ikut validasi NIK/NISN/KK di level request (jika tipe text dengan pola NIK).

### 8.2 Appear di Detail & Pencarian
- **Halaman detail siswa**: sama renderer, tapi tampil dalam mode baca‑hanya (`mode: "view"`). Setiap field (termasuk custom) muncul di bawah header profil.
- **Pencarian global (Cmd/Ctrl+K)**: query builder dibangun otomatis dari field yang memiliki `searchable: true` di definisi `form_fields`. User bisa memilih "Cari nama", "Cari NISN", atau custom field yang dipilih.

### 8.3 Impor/Ekspor
- **Impor**: definisi pemetaan kolom Excel mengandalkan tabel `field_mappings` (satu‑baris per kolom Excel: `excel_column_name`, `custom_field_name`, `is_active`). Jika kolom tidak ada daftar, sistem beri label "Tidak dipetakan – lewati" namun catat di laporan masalah.
- **Ekspor (PDF/F‑PD & Excel)**: saat generate, renderer membaca `form_fields` yang aktif dan menyertakan kolom tersebut di PDF (via mPDF) maupun header Excel. Custom field ikut diekspor jika `is_export: true`.

### 8.4 Cetak Buku Induk
- Template cetak di‑konfigurasi dari seksi yang dinonaktif/diaktifkan. Setiap seksi memiliki `print_order`. Field custom ikut mencetak jika `print: true`.

**Pertanyaan:**
- **Berapa maksimal jumlah custom field** yang boleh dibuat per sekolah (batas performa)? Bisa di‑batasi 50‑100 field per tabel, tapi perlu diuji.
- **Apakah custom field boleh juga digunakan untuk filter di tabel data generik?** (ya, melalui `searchable: true`).

---

## 9. Modul Bantuan (PIP/KIP/PKH/Beasiswa & dst.)

### 9.1 Struktur data utama
- **Tabel `program_bantuan`**: `kode`, `label`, `alias`, `jenis_bantuan` (PIP, KIP, PKH, Beasiswa, KKS, dll.), `ketentuan_pendaftaran` (text), `aktif`.
- **Tabel `bantuan_siswa`**: `id`, `siswa_id`, `program_bantuan_id`, `periode_mulai`, `periode_selesai`, `kriteria` (text), `status_verifikasi` (pending/terverifikasi/ditolak), `nominal`, `status_cair` (belum/cair/telat), `tanggal_cair`, `rekening_bank_id`, `bukti_path` (path file di storage privat).
- **Tabel `rekening_bank`**: `siswa_id`, `bank_name`, `no_rekening` (ENkripsi), `atas_nama`. Enkripsi menggunakan **PHP `openssl_encrypt`** dengan kunci dari `.env` (`BANTUAN_ENCRYPTION_KEY`). UI menampilkan "no rekening termasker" (mis. `****1234`) kecuali pengguna berhak (guru/ketua/sekolah).

### 9.2 Alur "Layak PIP"
1. Saat input data siswa (form F‑PD), ada tanda tanya `Layak PIP?` (bool).
2. Jika "Ya", field `alasan_layak_pip` muncul (ref: 01‑06 atau free text).
3. Logika hitung di **Service** `CalculatePIPEligibility`:
   - Mengambil `penghasilan_rangkaian` siswa, `kebutuhan_khusus`, `penerima_kip`.
   - Jika `penghasilan` < batas miskin (sesuai kesepakatan pemerintah) → layak.
   - Jika ada `kebutuhan_khusus` tipe C1‑C4 atau `kebutuhan_khusus` tertentu → tambah skor.
   - Hasil skor muncul di halaman verifikasi.
4. **Verifikasi**: Operator Sekolah atau Kepala Sekolah mengubah status `status_verifikasi` di halaman daftar bantuan. Catatan verifikasi disimpan (`verifikasi_by`, `verifikasi_at`, `catatan`).

### 9.3 Data Rekening (masking)
- Saat disimpan: `openssl_encrypt(no_rekening, 'aes-256-cbc', env('BANTUAN_ENCRYPTION_KEY'), 0, env('BANTUAN_IV'))`.
- Saat ditampilkan UI: kode helper `maskNoRekening($noAsli)` → `****1234` (menampilkan 4 digit terakhir).
- Hanya **Super Admin** dan **Kepala Sekolah** yang bisa melihat full no rekening melalui button "Lihat penuh" yang dilindungi policy Spatie.

### 9.4 Buktian & Riwayat
- **Buktian**: upload file (PDF/gambar bukti pendaftaran/terima). Validasi MIME (pdf, jpg, png) dan ukuran maksimal 5 MB. Disimpan di `storage/app/public/bukti_bantu/{siswa_id}/{tanggal}.{ext}`.
- **Riwayat per siswa**: satu‑satu record di `bantuan_siswa`; laporan bisa diload dengan filter `periode`, `program`, `status_cair`.

### 9.5 Laporan & Cetak
- Laporan bantuan per-program, per‑periode, dengan aggregasi nominal total, jumlah penerima, rata‑rata pembayaran.
- Cetak berupa surat bantuan (PDF) yang di‑generate via mPDF dengan template yang sudah konfigurasikan sekti‑sekti (program, periode, nominal, data rekening termasker).

**Pertanyaan:**
- **Apakah kita butuhkan fitur “pencairan parsial”** (misal. sebagian nominal dibayar dalam bulan ini, sisanya berikutnya) atau cukup `status_cair: belum/cair` satu kali?
- **Apakah enkripsi rekening harus menggunakan kunci per‑sekolah** atau kunci global?

---

## 10. Importer Dapodik & Updater

### 10.1 Importer Dapodik (header dua baris, normalisasi)

**Arsitektur:**
1. **Upload Excel** (`daftar_pd`.xls/.xlsx). Laravel validator cek MIME & ukuran.
2. **Parsing dua baris header**:
   - Baris 1: metadata (nama sekolah, tanggal unduh, pengguna).
   - Baris 2: grup kolom (mis. "Data Siswa", "Data Ayah", "Data Ibu", "Data Wali").
3. **Normalisasi Encoding**:
   - Karakter rusak seperti `â€“` (– bukan minus) diganti ke minus biasa.
   - Case‑insensitive & trim whitespace.
4. **Awalan "Kec." di kolom Kecamatan**:
   - Jika nilai dimulai dengan "Kec." (case‑insensitive) → potong awalan dan simpan nama kecamatan tanpa "Kec.", atau simpan nilai asli tapi tandai `kecamatan_raw`.
   - Lakukan `str_starts_with($value, 'Kec.')` dan `substr($value, 5)`.
5. **Pemetaan kolom vs tabel referensi** (lihat poin 7). Setiap kolom Excel dicocokkan dengan `kode`/`alias` di tabel referensi.
6. **Mode Pra‑lihat (dry‑run)**:
   - Sistem menampilkan tabel pratinjau: setiap baris dengan nilai yang sudah dinormalkan, tanda centang untuk "berhasil dipetakan", dan mered highlight baris yang gagal (misal: NIK tidak valid, KK salah panjang).
   - Dibuat laporan **RM (row problems)**: daftar nomor baris + masalah + saran perbaikan.
7. **Mode Simpan** (jika user setuju pratinjau):
   - Membuat/memperbarui `siswa`, `orang_tuwai`, `pendaftaran`, `pengukuran_periodik`, `kebutuhan_khusus`, `prestasi`, `beasiswa`, `kesejahteraan`, `mutasi` berdasarkan data ternormalisasi.
   - Setiap tabel menggunakan **upsert** (jika NISN/NIK sudah ada → update, Else → insert).
8. **Laporan sukses/gagal**: jumlah baris sukses, jumlah baris diabaikan, daftar baris bermasalah (download CSV).

**Pertanyaan:**
- **Apakah kita perlu mendukung file .xls lama (Excel 97‑2003)** atau hanya **.xlsx**?
- **Apakah proses importer bisa dijalankan oleh operator sekolah** (tanpa developer) dari halaman admin?

### 10.2 Updater (paket zip bertanda tangan, pre‑check, backup, migrate, rollback)

**Alur kerja dari halaman Admin:**

1. **Upload Paket Zip** (`siskedo‑update‑v1.2.0.zip`).
   - Paket berisi: `migrations/` (migrasi baru), `seeds/` (jika butuh seed ulang), `config/` (jika ubah konfigurasi), `assets/` (jika ganti CSS/JS), `composer.json` (dependency tambahan), `README`.
2. **Pre‑Check** (otomatis sebelum confirm):
   - Baca `version.php` di dalam paket → bandingkan dengan versi saat ini (dari tabel `settings`).
   - Cek `requirements`: ekstensi PHP, versi PHP, availability storages.
   - Cek **disk space** minimal 100 MB.
   - Jika ada dependensi Composer baru → tampilkan pesan "Harap jalankan `composer install`".
3. **Backup DB + File**:
   - `php artisan db:dump` → membuat file `.sql` di `storage/backup/`.
   - `tar -czf storage/backup/files_$(date).tar.gz storage/app/public` (atau semua di bawah `public/`).
   - Catat hash checksum backup.
4. **Maskeiner Maintenance Mode**:
   - `php artisan down --message "Sedang update ke versi X.Y.Z..."`.
5. **Proses Update**:
   - `composer install --no-dev --optimize-autoloader` (jika ada perubahan dependensi).
   - `php artisan migrate` (jalankan migrasi baru saja di‑unzip).
   - `php artisan config:cache`; `php artisan route:cache`; `php artisan view:cache`.
   - Jika ada seeder khusus update → `php artisan db:seed --class=UpdateSeeder`.
6. **Rollback (jika gagal)**:
   - Restore DB dari backup `.sql`.
   - Restore file dari `tar.gz`.
   - Matikan maintenance mode: `php artisan up`.
   - Catat log kejadian ke tabel `audit_logs` (jenis: `update_failed`).
7. **Selesai**:
   - Tabel `settings` di‑update field `last_version = 'X.Y.Z'`, `updated_at = now()`.
   - Tampilkan toast "Update berhasil ke versi X.Y.Z".
   - Arahkan ke halaman dashboard.

**Pertanyaan:**
- **Apakah kita menyimpan riwayat 5 versi terakhir** di tabel `settings` atau perlu tabel terpisah `update_histories`?
- **Apakah proses upter bisa dijadwalkan** (misal. malam hari) atau hanya secara manual dari admin?

---

## 11. RBAC, Audit Log, Backup/Restore, Perlindungan Data Pribadi

### 11.1 RBAC Spatie Permission
- **Roles**:
  - `Super Admin` – penuh hak (installer, updater, semua setting).
  - `Kepala Sekolah` – bisa verifikasi bantuan, melihat data seluruh siswa, ekspor.
  - `Operator Sekolah` – boleh input data siswa, importer, cetak PDF.
  - `Guru/Wali Kelas` – bisa melihat profil kelasnya, input nilai periodik, verifikasi bantuan khusus kelas.
  - `Viewer` – hanya baca‑saja, bisa search & lihat profil siswa.
- **Permissions** granular: `siswa.create`, `siswa.edit`, `siswa.view`, `bantuan.verify`, `bantual.cashier`, `setting.updater`, `setting.custom-fields`, dll.

### 11.2 Audit Log
- Tabel `audit_logs`: `id`, `user_id`, `action` (create, update, delete, login, logout, export, import, update_software), `subject_type` (App\Models\Siswa, .), `subject_id`, `changes` (JSON: `{"field":"penghasilan","old":"Rp500k-Rp999k","new":"Rp1jt-Rp3jt"`), `ip_address`, `user_agent`, `created_at`.
- Setiap kali form disimpan, menjalulu `AuditLog::log($request, $oldData)`.
- Setiap ekspor/impor merekam log.
- Log dapat difilter di halaman admin (filter per tanggal, per action, per user).

### 11.3 Backup/Restore
- **Scheduled backup** (via cron hosting): `php artisan schedule:run` tiap hari jam 02:00 menyala `BackupCommand` yang:
  - `mysqldump -u user -p db_name > storage/backup/db_$(date).sql` (atau pake Laravel package `spatie/laravel-backup`).
  - `tar -czf storage/backup/files_$(date).tar.gz storage/app/public`.
  - Menahan 7 hari terakhir (menghapus lama).
- **Restore**: admin mengunggah file backup `.sql` dan `.tar.gz`, sistem mengeksekusi restore melalui php artisan command yang aman (tidak perlu root).

### 11.4 Perlindungan Data Pribadi (UU PDP)
- **NIK, No. KK, No. rekening**: di‑enkripsi di database (kolom `no_kk`, `no_rekening`).
- **Masking di UI**: tampilkan hanya 4 digit terakhir, atau `****1234`.
- **Akses dokumen arsip**: hanya melalui controller berotorisasi dengan signed URL (`Storage::temporaryUrl('...', now()->addMinutes(15))`).
- **Validasi MIME & ukuran** saat upload: hanya izinkan `image/*`, `application/pdf`, max 5 MB.
- **Rate limit login** (bawaan Laravel Fortify/Passport atau Spatie Laravel Permission middleware).
- **2FA opsional**: bisa ditambahkan paket `laravel/fortify` dengan `two-factor-authentication` jika permintaan ada.

**Pertanyaan:**
- **Apakah kita pakai Spatie Laravel Permission v5 (versi terbaru untuk Laravel 12)** atau masih v4? Cek dokumentasi kompatibilitas.
- **Ingin 2FA wajib atau opsional** untuk login super admin?

---

## 12. Rancangan UX – Peta Halaman & Wireframe Teks

| Halaman | Komponen Utama | Catatan Wireframe |
|---------|----------------|-------------------|
| **Auth (Login/Register)** | `x-login-form`, `x-toast` | Logo sekolah di atas, email & password, "Lupa password"? |
| **Dashboard** | `x-stat-card` (4 kartu: total siswa, aktif bantuan, pendaftaran bulan ini, data lengkap), `flux-chart` (grafik pendaftaran per tahun), `flux-pagination` daftar cepat, `toast` notifikasi. | Cmd/Ctrl+K focus di atas kanan. |
| **Daftar Siswa** | `DataTableGenerik` (search, filter per jenjang, kolom bisa disembunyikan), tombol `Impor`, `Ekspor`, `Tambah Siswa`. | Wireframe: tabel dengan header sticky, kolom aksi (detail, ubah, hapus soft‑delete). |
| **Profil Siswa** | Tab‑tab horizontal: <br>1. **Data Dasar** (seksi F‑PD) <br>2. **Riwayat/Timeline** (periode, prestasi, mutasi) <br>3. **Arsip** (dokumen verifikasi) <br>4. **Kesehatan** (penglihatan, pendengaran, gigi, imunisasi) <br>5. **Bantuan** (program aktif, masa berlaku, nominal, rekening termasker) | Setiap tab memakai `x-tabs` + `x-panel`. Konten tiap tab di‑render via `FormRenderer` atau komponen khusus. |
| **Form Tambah/Ubah Siswa** | `FormRenderer` (dinamis), validasi NIK/NISN/KK di samping, `x-stepper` jika banyak seksi (next/prev), tombol `Simpan & Tutup`, `Simpan & Baru`. | Wireframe: progress bar di atas menunjukkan seberapa banyak seksi sudah diisi. |
| **Impor Dapodik** | `x-upload` + pratinjau tabel + daftar masalah + tombol `Simpan ke DB`. | Wireframe: dua panel: kiri = preview Excel, kanan = laporan RM. |
| **Admin Updater** | Card informasi versi + tombol `Unggah Paket` + daftar riwayat update + tombol `Mulai Update` ( setelah backup). | Wireframe: progres bar per fase (pre‑check, backup, migrate, selesai). |
| **Pengaturan (Settings)** | Sub‑halaman: <br>- Referensi (agama, pendidikan, pekerjaan, penghasilan, kebutuhan khusus, program bantuan) <br>- Custom Fields <br>- Seksi Form <br>- Wilayah/Wilayah Berjenjang <br>- Sistem (versi, backup manual). | Wireframe: tree menu kiri, form kanan. |
| **Cetak Buku Induk/F‑PD** | Pemilihan kelas/tahun, preview cetak, tombol `Generate PDF`, tombol `Download`. | Wireframe: preview area kiri, setting kanan (seperti tampilan field). |

**Alur utama pengguna (santri/ortu):**
1. Masuk → dashboard ringkasan.
2. Cari siswa via Cmd+K atau daftar → pilih profil.
3. Di tab **Bantuan** lihat status PIP, nominal, rekening termasker.
4. Jika butuh pembaharuan, klik `Ubah` → form dinamis muncul → simpan.
5. Operator sekolah impor Excel Dapodik setiap akhir semester.

**Pertanyaan:**
- **Apakah kita ingin fitur "Quick Search" (global search) yang mencakup riwayat periode, prestige, dll., atau hanya data pokok siswa?**
- **Wireframe tab pada profil siswa:** apakur urutan yang diinginkan: Data Dasar → Kesehatan → Bantuan → Riwayat? Atur urutan menurut prioritas operasional sekolah.

---

## 13. Roadmap Fase beserta Kriteria Selesai

| Fase | Tujuan Utama | Kriteria Selesaian (DONE) |
|------|--------------|---------------------------|
| **Fase 1** | Fondasi, Auth, RBAC, Web Installer, Layout Dasar | - `composer create-laravel-app` + konfigurasi basic.<br>- Login/register dengan Spatie RBAC.<br>- Web installer cek requirement, input DB, buat super admin, `migrate+seed`, tulis `.env`, kunci installer.<br>- Layout halaman dasar (navbar, sidebar, content) menggunakan Tailwind + Flux gratis. |
| **Fase 1b** | Sistem Desain + Pustaka Komponen Internal (tabel generik, renderer form, CRUD dasar, komponen khas) | - Design token (CSS vars + Tailwind) siap pakai di seluruh halaman.<br>- Komponen `x-ui.*` (stat‑card, badge, empty‑state, stepper, timeline) terbuat dan digunakan.<br>- Tabel data generik bisa di‑konfigurasi dari admin.<br>- Renderer form berbasis tabel `form_fields` sudah bisa muncul field standar & custom.<br>- CRUD dasar siswa pakai Livewire tanpa menuliskan HTML tabel. |
| **Fase 2** | Master Data, Tabel Referensi, Siswa Inti | - Tabel referensi (agama, pendidikan, pekerjaan, penghasilan, kebutuhan khusus, program bantuan, wilayah) terisi data awal (seed dari PDF/Excel).<br>- Setiap referensi bisa diedit dari halaman admin.<br>- Modul siswa inti: CRUD, validasi NIK/NISN/KK, search global, impor dry‑run sederhana. |
| **Fase 3** | Orang Tua/Wali, Periodik, Prestasi, Beasiswa, Kesejahteraan | - Tabel `orang_tuwai` + pivot banyak‑banyak kebutuhan_khusus berjalan.<br>- Form periodik fisik (tinggal, berat, lingkar kepala) bisa disimpan per‑periode.<br>- Modul prestasi & beasiswa dapat dimasukkan per siswa.<br>- Kartu kesejahteraan (PKH/PIP) pertama kali terintegrasi. |
| **Fase 4** | Arsip Dokumen Kependudukan | - Tabel `dokumen_arsip` dengan kategori, versi, status verifikasi.<br>- Upload file + validasi MIME, signed URL untuk unduh.<br>- Tampilkan di tab arsip profil siswa.<br>- Audit log setiap unggah/unduh. |
| **Fase 5** | Riwayat Kelas & Mutasi (Masuk Sampai Keluar) | - Modul riwayat kelas (tahun ajaran, semester, rombel, wali kelas, status naik/tinggal/pindah/lulus).<br>- Modul mutasi (masuk/kelurahan keluar, alasan, tanggal).<br>- Soft‑delete siswa tetap teracak di DB tapi tidak tampil di daftar aktif. |
| **Fase 6** | Modul Bantuan | - Tabel program bantuan + rekening bank (enkripsi).<br>- Alur layak PIP + verifikasi.<br>- Nominal, status cair, bukti file.<br>- Laporan bantuan per-program & cetak surat. |
| **Fase 7** | Impor/Ekspor Dapodik & Cetak Buku Induk/F‑PD | - Importer Dapodik (header dua baris, normalisasi, dry‑run, laporan RM).<br>- Ekspor PDF Buku Induk sesuai seksi yang diaktifkan.<br>- Ekspor Excel dengan header mapping.<br>- Template cetak sudah konfigurasikan dari admin. |
| **Fase 8** | Updater, Backup/Restore | - Proses updater paket zip bertanda tangan (pre‑check, backup, migrate, rollback) siap dikerjakan dari halaman admin.<br>- Jadwal backup otomatis (cron) + restore manual.<br>- Riwayat versi 5 terakhir tercatat. |
| **Fase 9** | Hardening, Uji di Hosting, Dokumentasi | - Uji fitur di shared hosting (versi PHP, open_basedir, disk, upload).<br>- Test RBAC, audit log, enkripsi field sensitif.<br>- Uji importer dengan file Excel kotor (encoding “â€””).<br>- Tulis dokumentasi pengguna (petunjuk operator, admin, siswa/ortu).<br>- Catat semua keputusan & sisa dalam `docs/PROGRESS.md`. |

**Catatan transisi antar fase:**
- Setiap fase memiliki **output terbaca** (migrasi terbaru, tabel terisi, fitur teruji) sebelum melangkah ke fase berikutnya.
- Setiap akhir fase, ringkasan disimpan ke `docs/PROGRESS.md` (bisa otomatis kita tulis setelah fase selesai, tapi bisa juga manual).

---

# Penutup

Saya telah menyusun semua poin‑poin FASE 0 sesuai kebutuhan SISKEDO, menggabungkan panduan dari `AGENTS.md`, `SPESIFIKASI-FIELD.md`, dan masukan Anda.

**Ringkas keputusan utama dari masukan Anda:**
1. Source code diletakkan di luar `public_html` (dashboard domain menunjuk ke `public/` Laravel).
2. Flux **gratis** saja (tidak pakai Pro); strategi `x-ui.*` untuk wrapping komponen.
3. Arah visual **Opsi B – Modern Minimal** (warna hijau muda/gris + charcoal highlight).
4. **Hanya Super Admin/Administrator** dulu; RBAC lebih detail akan dikembangkan nanti.
5. **Tidak ada enkripsi** untuk field rekening PIP (hanya masking di UI), karena bukan data transaksi finansial.
6. **Importer Dapodik** manual dari admin (bukan auto), dengan fitur dry‑run & laporan baris bermasalah.
7. **Updater** manual dari admin paket zip; nanti dikembangkan fitur update otomatis.
8. **Data PIP** (file di `docs/`) menunjukkan kolom seperti `no_rekening`, `nominal`, `status_cair`, `layak_pip`, dll.; mapping sudah terlihat.
9. **Custom fields & seksi form** dikonfigurasi dari admin; akan muncul di form, detail, pencarian, impor/ekspor, cetak.
10. **Roadmap** dimulai dari Fondasi (Fase 1) hingga Hardening (Fase 9).

Saya telah menyimpan rencana lengkap ke file `docs/PLAN.md` sesuai izin Anda (Opsi 1). Selanjutnya, kita akan melangkah ke **Fase 1: Fondasi, Auth, RBAC, Web Installer, Layout Dasar** dengan fokus pada satu fase per sesi sesuai aturan "hemat token". Silakan konfirmasi atau ajukan pertanyaan lebih lanjut!