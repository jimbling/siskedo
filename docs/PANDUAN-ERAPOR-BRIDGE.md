# Panduan Integrasi e-Rapor Bridge dengan SISKEDO

Panduan ini menjelaskan cara menghubungkan **e-Rapor** (lewat aplikasi **Bridge e-Rapor** di laptop) dengan **SISKEDO** untuk menarik dan mengunggah data rapor.

Ada **dua arah integrasi** yang independen. Anda boleh memakai salah satu atau keduanya.

| Arah | Nama di SISKEDO | Arti | Cocok untuk |
|---|---|---|---|
| **Tarik (pull)** | Tarik dari Bridge e-Rapor (SISKEDO → Bridge) | SISKEDO memanggil API Bridge di laptop | SISKEDO dan Bridge di komputer yang sama, atau Bridge bisa diakses lewat tunnel HTTPS |
| **Unggah (push)** | Unggah ke SISKEDO (Bridge → SISKEDO) | Bridge di laptop mengirim rapor ke SISKEDO | SISKEDO di homelab/VPS/online, laptop dan SISKEDO beda perangkat (disarankan) |

> **Penting:** Kredensial **Tarik** dan **Unggah** berbeda dan tidak boleh tertukar.

```text
TARIK (pull):    SISKEDO  ── request HMAC ──▶  Bridge e-Rapor (laptop)  ──▶ PostgreSQL e-Rapor (read-only)
UNGGAH (push):   Bridge e-Rapor (laptop)  ── request HMAC ──▶  SISKEDO  ──▶ antrean pratinjau ──▶ admin tinjau & simpan
```

---

## 1. Prasyarat

### Di laptop sekolah (e-Rapor + Bridge)
- PHP 8.2+ dengan ekstensi `pdo_pgsql`.
- Folder Bridge di `C:\erapor-bridge`.
- Database e-Rapor dapat diakses read-only memakai role `erapor_ro` yang diatur di `C:\erapor-bridge\.env`.
- Untuk mode **push**: laptop dapat menjangkau alamat SISKEDO (Tailscale/HTTPS).

### Di SISKEDO
- Akun dengan izin `rapor.manage` untuk mengubah koneksi dan `rapor.import` untuk menyimpan rapor.
- Halaman **Akademik → Rapor → tab Koneksi e-Rapor**.

### Pengecekan Bridge di laptop
Jalankan di PowerShell:

```powershell
C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe C:\erapor-bridge\bin\bridge.php doctor
```

Pastikan koneksi database e-Rapor dan adapter (`sd2025`) terbaca benar.

---

## 2. Peta Kredensial (Jangan Tertukar)

| Yang diisi di SISKEDO | Harus sama dengan yang di `C:\erapor-bridge\.env` | Dipakai untuk |
|---|---|---|
| Kartu **Tarik**: Client ID | `BRIDGE_CLIENT_ID` | SISKEDO → Bridge |
| Kartu **Tarik**: Client Secret | `BRIDGE_CLIENT_SECRET` | SISKEDO → Bridge |
| Kartu **Unggah**: Client ID pengirim | `BRIDGE_PUSH_CLIENT_ID` | Bridge → SISKEDO |
| Kartu **Unggah**: Client Secret pengirim | `BRIDGE_PUSH_CLIENT_SECRET` | Bridge → SISKEDO |

URL:

| Yang diisi di SISKEDO / Bridge | Nilai |
|---|---|
| Kartu **Tarik** → URL Bridge | Alamat API Bridge, mis. `http://127.0.0.1:8536` (satu laptop) |
| Bridge `.env` → `BRIDGE_PUSH_URL` | Alamat dasar SISKEDO, mis. `http://127.0.0.1:8000` atau `http://100.127.44.119:8095` |
| Bridge `.env` → `BRIDGE_ERAPOR_PDF_DIR` | Folder `public` e-Rapor (berisi subfolder `pdf/`), dipakai untuk endpoint PDF tarik dan unggah PDF push |

`BRIDGE_PUSH_URL` boleh diisi alamat dasar SISKEDO; Bridge otomatis menambahkan `/api/erapor/ingest`.

---

## 3. Topologi Koneksi

| Topologi | Arah | Alamat yang dipakai |
|---|---|---|
| SISKEDO dan Bridge di **satu laptop** | Tarik | `ERAPOR_BRIDGE_URL=http://127.0.0.1:8536`, Bridge `.env`: `BRIDGE_LISTEN=127.0.0.1:8536` |
| SISKEDO dan Bridge di **satu laptop** | Unggah | `BRIDGE_PUSH_URL=http://127.0.0.1:8000` (sesuaikan port SISKEDO lokal) |
| SISKEDO di **homelab/VPS**, Bridge di laptop | Unggah (disarankan) | `BRIDGE_PUSH_URL=http://100.127.44.119:8095` (alamat Tailscale SISKEDO) |
| SISKEDO di **homelab/VPS**, Bridge di laptop | Tarik | Bridge laptop harus diekspos lewat Tailscale Serve atau Cloudflare Tunnel; isi URL HTTPS tunnel di kartu Tarik |
| SISKEDO di VPS di balik **Cloudflare Access** | Unggah | Tambahkan `BRIDGE_PUSH_ACCESS_CLIENT_ID` dan `BRIDGE_PUSH_ACCESS_CLIENT_SECRET` di `.env` Bridge |

> Jangan membuka port Bridge langsung ke internet. Untuk akses dari mesin lain, gunakan tunnel aman (Tailscale Serve atau Cloudflare Tunnel).

---

## 4. Mode Tarik (Pull): SISKEDO → Bridge

Gunakan mode ini bila Anda ingin menekan tombol **Tarik** di SISKEDO untuk mengambil rapor langsung dari Bridge.

### 4.1 Siapkan Bridge di laptop

Di `C:\erapor-bridge\.env`:

```dotenv
BRIDGE_LISTEN=127.0.0.1:8536
BRIDGE_CLIENT_ID=siskedo
BRIDGE_CLIENT_SECRET=<secret acak panjang>
# Folder public e-Rapor (berisi subfolder pdf/) agar PDF rapor ikut diarsipkan
BRIDGE_ERAPOR_PDF_DIR=C:\newappraporsd2025\wwwroot\public
```

Jalankan API Bridge:

```powershell
C:\erapor-bridge\bin\start-api.bat
```

Atau langsung:

```powershell
C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe -S 127.0.0.1:8536 -t C:\erapor-bridge\public C:\erapor-bridge\public\router.php
```

Biarkan terminal ini berjalan selama SISKEDO menarik data.

### 4.2 Isi form di SISKEDO

Buka **Akademik → Rapor → Koneksi e-Rapor**, kartu **Tarik dari Bridge e-Rapor (SISKEDO → Bridge)**:

| Field | Isi |
|---|---|
| URL Bridge | `http://127.0.0.1:8536` (satu laptop) atau URL tunnel HTTPS |
| Client ID | `siskedo` — samakan dengan `BRIDGE_CLIENT_ID` |
| Client Secret | Samakan dengan `BRIDGE_CLIENT_SECRET` |
| Timeout (detik) | `30` |
| Cloudflare Access | Kosongkan untuk lokal |

Klik **Uji Koneksi**. Jika berhasil akan tampil adapter, versi API, jumlah semester, dan latensi. Lalu klik **Simpan Konfigurasi Tarik**.

> Jika SISKEDO dan Bridge beda mesin, pastikan Bridge di laptop sudah dapat diakses lewat Tailscale Serve/Cloudflare Tunnel sebelum mengisi URL.

### 4.3 Tarik data rapor

1. Buka **Akademik → Rapor → tab Tarik e-Rapor**.
2. Pilih **Semester e-Rapor**, **Tahun Ajaran SISKEDO**, dan **Semester SISKEDO**.
3. Klik **Cek & Pratinjau**.
4. Periksa ringkasan dan peringatan (nama beda, mapel tidak dikenali, dsb.).
5. Klik **Simpan** setelah yakin. Data belum masuk ke tabel rapor sebelum disimpan.
6. Jika `BRIDGE_ERAPOR_PDF_DIR` sudah diatur di Bridge dan PDF rapor tersedia, SISKEDO otomatis mengunduh PDF tiap siswa lalu menggabungkannya per kelas menjadi satu **arsip PDF** (lihat tab **Arsip PDF**). Kolom PDF pada pratinjau menandai siswa yang PDF-nya tersedia. Kegagalan mengambil/menggabung PDF tidak membatalkan penyimpanan data rapor — cukup tampil peringatan.

---

## 5. Mode Unggah (Push): Bridge → SISKEDO

Gunakan mode ini bila SISKEDO berada di homelab/VPS dan Bridge ada di laptop sekolah. Data dikirim dari laptop ke antrean pratinjau SISKEDO, lalu ditinjau admin.

### 5.1 Aktifkan penerimaan push di SISKEDO

Buka **Akademik → Rapor → Koneksi e-Rapor**, kartu **Unggah ke SISKEDO (Bridge → SISKEDO)**:

1. Centang **Aktifkan penerimaan push e-Rapor**.
2. Isi **Client ID pengirim**, misalnya `siskedo-laptop`.
3. Klik **Buat Secret Acak**. Secret baru akan tampil sekali — segera salin.
4. Klik **Simpan Konfigurasi Unggah**.
5. Catat **Endpoint penerimaan push** yang ditampilkan, misalnya:
   ```text
   http://100.127.44.119:8095/api/erapor/ingest
   ```
   Alamat dasar sebelum `/api/erapor/ingest` dipakai sebagai `BRIDGE_PUSH_URL`.

Status di kartu harus berubah menjadi **Siap menerima push**.

> Jika secret tidak sempat disalin, buat secret baru dengan tombol **Buat Secret Acak**, lalu perbarui `BRIDGE_PUSH_CLIENT_SECRET` di laptop. Secret tidak dapat dilihat lagi setelah halaman ditutup.

### 5.2 Isi `.env` Bridge di laptop

Edit `C:\erapor-bridge\.env`:

```dotenv
BRIDGE_PUSH_URL=http://100.127.44.119:8095
BRIDGE_PUSH_CLIENT_ID=siskedo-laptop
BRIDGE_PUSH_CLIENT_SECRET=<secret yang dibuat di SISKEDO>
BRIDGE_PUSH_TIMEOUT=60
# Opsional: folder public e-Rapor (berisi subfolder pdf/) agar PDF rapor ikut dikirim ke arsip SISKEDO
BRIDGE_ERAPOR_PDF_DIR=C:\newappraporsd2025\wwwroot\public
```

Opsional bila SISKEDO di balik Cloudflare Access:

```dotenv
BRIDGE_PUSH_ACCESS_CLIENT_ID=<client id Access>
BRIDGE_PUSH_ACCESS_CLIENT_SECRET=<client secret Access>
```

Catatan:
- Ganti `http://100.127.44.119:8095` dengan alamat SISKEDO yang benar.
- Untuk uji lokal satu laptop, misal SISKEDO dilayani `php artisan serve` di port 8000:
  ```dotenv
  BRIDGE_PUSH_URL=http://127.0.0.1:8000
  ```
- `BRIDGE_PUSH_URL` boleh alamat dasar atau endpoint lengkap.

### 5.3 Cek koneksi dari laptop

Jalankan di PowerShell:

```powershell
C:\erapor-bridge\bin\push-rapor.bat --ping
```

Contoh output sukses:

```text
PING OK (HTTP 200)
Aplikasi    : SISKEDO
Waktu server: 2026-12-21T16:26:41+07:00
Client ID   : siskedo-laptop
Request ID  : bridge-push-xxxxxxxxxxxx
```

Jika `--ping` sukses, berarti alamat, koneksi, dan kredensial push sudah benar.

### 5.4 Uji validasi data (dry-run)

```powershell
C:\erapor-bridge\bin\push-rapor.bat 20261 --dry-run
```

Contoh output:

```text
Mengirim 67 rapor semester 20261 ke SISKEDO (mode pratinjau)...
BERHASIL (HTTP 200)
Mode        : pratinjau (tidak menyimpan)
Semester    : 20261
Tujuan      : tahun ajaran #4 / Ganjil
Jumlah siswa: 67
Ringkasan   : 67 siap disimpan, 67 akan ditimpa, 0 nama berbeda, 0 NISN tidak ditemukan, 0 dilewati
```

Arti ringkasan:
- **siap disimpan**: jumlah rapor valid yang akan masuk antrean.
- **akan ditimpa**: rapor untuk siswa/semester yang sama sudah ada di SISKEDO dan akan diganti.
- **nama berbeda**: NISN cocok tetapi nama di e-Rapor berbeda dengan data induk SISKEDO.
- **NISN tidak ditemukan**: siswa belum ada di SISKEDO; perlu ditambahkan dulu atau dilewati.
- **dilewati**: baris tidak dipakai.

Dry-run **tidak** membuat antrean dan **tidak** mengubah data.

### 5.5 Kirim ke antrean SISKEDO

```powershell
C:\erapor-bridge\bin\push-rapor.bat 20261
```

Contoh output:

```text
Mengirim 67 rapor semester 20261 ke SISKEDO (mode antrean)...
BERHASIL (HTTP 200)
Mode        : antrean pratinjau SISKEDO
Inbox ID    : 35507c69-fce2-4af0-a843-77c084c5e823
Status      : pending
Semester    : 20261
Tujuan      : tahun ajaran #4 / Ganjil
Jumlah siswa: 67
Ringkasan   : 67 siap disimpan, 67 akan ditimpa, 0 nama berbeda, 0 NISN tidak ditemukan, 0 dilewati

PDF rapor   : 67 terkirim, 0 gagal/tidak ditemukan

Data masuk ANTREAN di SISKEDO. Buka SISKEDO -> Rapor -> Tarik e-Rapor -> Antrean dari Laptop untuk meninjau lalu menyimpan.
```

Mengirim ulang data yang sama saat antrean masih `pending` tidak akan menggandakan data; SISKEDO mendeteksinya sebagai duplikat.

Bila `BRIDGE_ERAPOR_PDF_DIR` diisi folder `public` e-Rapor, Bridge mengunggah PDF tiap siswa ke endpoint staging `POST /api/erapor/pdf?inbox_id=...&nisn=...` (HMAC yang sama dengan push, body PDF mentah, header `X-Pdf-Filename`). Jumlah PDF yang siap tampil di daftar antrean ("N PDF siap") dan pada ringkasan antrean. Bila variabel dibiarkan kosong/folder tidak ditemukan, pengiriman data rapor tetap jalan dan baris PDF dilaporkan `dilewati`.

### 5.6 Tinjau dan simpan di SISKEDO

1. Buka **Akademik → Rapor → tab Tarik e-Rapor**.
2. Pada bagian **Antrean dari Laptop**, klik **Muat Ulang** bila daftar belum muncul.
3. Klik **Tinjau** pada antrean yang diinginkan.
4. Pilih **Tahun Ajaran SISKEDO** dan **Semester SISKEDO**.
5. Periksa pratinjau dan peringatan yang tampil.
6. Klik **Simpan** untuk memproses antrean. Riwayat akan menampilkan jumlah baru, ditimpa, dilewati, dan admin yang memproses. PDF staging digabung per kelas menjadi satu arsip PDF (sumber `erapor`) lalu staging dibersihkan. Bila arsip per kelas sudah ada untuk tahun ajaran/semester yang sama, arsip tersebut diperbarui (tidak digandakan).
7. Untuk membatalkan, gunakan **Tolak** atau **Batalkan Tinjauan** — data tidak disimpan dan PDF staging ikut dihapus.

> Kegagalan menggabung/mengarsipkan PDF hanya memunculkan peringatan; data rapor tetap tersimpan. Batas ukuran satu PDF diatur lewat `RAPOR_MAX_PDF_KB` (default 10240 KB).

---

## 6. Alur Rutin Setelah Rapor Semester Baru Terbit

1. Pastikan e-Rapor di laptop sudah berisi rapor semester baru.
2. Jalankan `push-rapor.bat --ping` untuk memastikan koneksi.
3. Jalankan `push-rapor.bat <semester_id> --dry-run` untuk mengecek jumlah siswa dan peringatan.
4. Jika sudah sesuai, jalankan `push-rapor.bat <semester_id>`.
5. Admin membuka **Akademik → Rapor → Tarik e-Rapor → Antrean dari Laptop**, meninjau, memilih tahun ajaran/semester tujuan, lalu **Simpan**.

ID semester mengikuti format e-Rapor, misalnya `20261` untuk tahun ajaran 2026/2027 semester 1 (Ganjil). Jalankan `push-rapor.bat --help` untuk melihat bantuan perintah.

---

## 7. Ganti Secret / Rotasi Kredensial

### Rotasi secret push (Bridge → SISKEDO)
1. Di SISKEDO, tab **Koneksi e-Rapor**, kartu **Unggah ke SISKEDO**, klik **Buat Secret Acak**.
2. Salin secret baru ke `BRIDGE_PUSH_CLIENT_SECRET` di `C:\erapor-bridge\.env`.
3. Uji `push-rapor.bat --ping`.
4. Secret lama otomatis tidak berlaku.

### Rotasi secret tarik (SISKEDO → Bridge)
1. Ubah `BRIDGE_CLIENT_SECRET` di `C:\erapor-bridge\.env`.
2. Restart API Bridge.
3. Di SISKEDO, kartu **Tarik dari Bridge e-Rapor**, isi **Client Secret** dengan nilai baru lalu **Simpan Konfigurasi Tarik**.
4. Klik **Uji Koneksi**.

### Ganti Client ID
Samakan nilai di kedua sisi:
- Tarik: `BRIDGE_CLIENT_ID` (Bridge) ↔ **Client ID** (SISKEDO).
- Unggah: `BRIDGE_PUSH_CLIENT_ID` (Bridge) ↔ **Client ID pengirim** (SISKEDO).

---

## 8. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `push-rapor.bat --ping` gagal koneksi | URL/port SISKEDO salah, server SISKEDO mati, Tailscale belum aktif | Cek `BRIDGE_PUSH_URL`, pastikan SISKEDO berjalan, tes `http://<alamat-siskedo>/health` dari laptop |
| `--ping` HTTP 401/403 | Client ID/Secret push tidak cocok, atau push dinonaktifkan | Samakan `BRIDGE_PUSH_CLIENT_ID`/`BRIDGE_PUSH_CLIENT_SECRET` dengan kartu Unggah; centang **Aktifkan penerimaan push** |
| Uji Koneksi tarik gagal terhubung | API Bridge belum berjalan atau URL salah | Jalankan `start-api.bat`, cek `BRIDGE_LISTEN`, cek URL di kartu Tarik |
| Uji Koneksi tarik ditolak (signature/401) | Client ID/Secret tarik tidak cocok | Samakan dengan `BRIDGE_CLIENT_ID`/`BRIDGE_CLIENT_SECRET` di `.env` Bridge, simpan ulang |
| `Tidak dapat terhubung ke Bridge` dari SISKEDO remote | Bridge bind ke `127.0.0.1` dan belum diekspos | Gunakan Tailscale Serve/Cloudflare Tunnel, atau beralih ke mode push |
| Dry-run menemukan NISN tidak ditemukan | Siswa belum ada di data induk SISKEDO | Tambahkan/import siswa dulu di SISKEDO, lalu kirim ulang |
| Nama berbeda | NISN sama tetapi nama berbeda | Periksa data siswa; di pratinjau terdapat opsi konfirmasi/lewati sesuai tampilan |
| Antrean tidak muncul di SISKEDO | Belum klik Muat Ulang, atau kiriman masuk ke SISKEDO lain | Pastikan URL `BRIDGE_PUSH_URL` menunjuk SISKEDO yang sedang dibuka, lalu klik **Muat Ulang** |
| Kirim ulang menghasilkan `duplikat` | Antrean identik masih `pending` | Itu normal/idempoten; tinjau antrean yang sudah ada |
| `BRIDGE_PUSH_URL` benar tapi tetap gagal | Firewall Windows/homelab memblokir port, atau port berbeda | Pastikan port SISKEDO terbuka di jaringan/Tailscale, gunakan port yang benar |
| Push sukses tetapi baris `PDF rapor: dilewati` | `BRIDGE_ERAPOR_PDF_DIR` kosong atau folder tidak ditemukan | Isi dengan folder `public` e-Rapor (mis. `C:\newappraporsd2025\wwwroot\public`), pastikan subfolder `pdf/<semester>/` berisi PDF hasil generate e-Rapor |
| PDF tidak ikut terarsip saat tarik/commit | PDF siswa belum di-generate e-Rapor, link `pdf` kosong, atau folder tidak sesuai | Generate/cetak rapor di e-Rapor dulu; pastikan `BRIDGE_ERAPOR_PDF_DIR` benar; kegagalan PDF tidak membatalkan simpan data rapor |

---

## 9. Keamanan & Privasi

- **Jangan pernah commit** file `.env` Bridge atau SISKEDO, secret, atau data siswa nyata ke repositori.
- Secret disimpan terenkripsi di database SISKEDO dan tidak ditampilkan lagi setelah disimpan.
- Bridge hanya membaca database e-Rapor (read-only) dan hanya method `GET` untuk API tarik.
- Jika Bridge harus diakses dari mesin lain, gunakan **Tailscale Serve** atau **Cloudflare Tunnel + Access**; jangan expose port `8536` ke internet.
- Ganti secret secara berkala atau segera jika diduga bocor.
- Akses ke halaman **Koneksi e-Rapor** dibatasi izin `rapor.manage`; penyimpanan rapor dibatasi izin `rapor.import`.
- Berkas PDF rapor hanya disimpan di storage privat (`storage/app/private`) dan diunduh lewat route berotorisasi; PDF staging antrean dibersihkan setelah antrean disimpan/ditolak. Isi PDF tidak dicatat di log.

---

## 10. Ringkasan Perintah Bridge

```powershell
# Cek kesehatan konfigurasi & database e-Rapor
C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe C:\erapor-bridge\bin\bridge.php doctor

# Jalankan API Bridge untuk mode tarik
C:\erapor-bridge\bin\start-api.bat

# Bantuan perintah push
C:\erapor-bridge\bin\push-rapor.bat --help

# Cek koneksi & autentikasi push
C:\erapor-bridge\bin\push-rapor.bat --ping

# Validasi data tanpa menyimpan
C:\erapor-bridge\bin\push-rapor.bat 20261 --dry-run

# Kirim ke antrean pratinjau SISKEDO
C:\erapor-bridge\bin\push-rapor.bat 20261
```
