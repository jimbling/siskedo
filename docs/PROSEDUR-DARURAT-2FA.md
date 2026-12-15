# Panduan Darurat: Pemulihan Akses Akun Administrator Kehilangan 2FA

Dokumen ini ditujukan khusus untuk Administrator dan Developer SISKEDO (Sistem Informasi SDN Kedungrejo). Panduan ini merinci langkah-langkah penanganan darurat apabila Administrator atau pengguna sistem kehilangan akses ke perangkat autentikator (Google Authenticator/TOTP) dan tidak memiliki kode pemulihan (*recovery codes*).

---

## 1. Mekanisme Pemulihan Menggunakan CLI Artisan

Aplikasi SISKEDO menyediakan perintah Artisan khusus untuk mereset keamanan 2FA secara aman tanpa perlu melakukan modifikasi basis data secara manual melalui SQL client.

### Daftar Perintah Pemulihan:

1. **Mereset 2FA untuk satu akun tertentu:**
   ```bash
   php artisan siskedo:2fa-reset admin@sdnkedungrejo.sch.id
   ```
   *Perintah ini akan meminta konfirmasi, lalu menghapus data rahasia 2FA hanya untuk email tersebut.*

2. **Mereset 2FA untuk seluruh pengguna di sistem:**
   ```bash
   php artisan siskedo:2fa-reset --all
   ```
   *Gunakan dengan hati-hati jika seluruh staf kehilangan akses atau terjadi migrasi/kerusakan massal.*

3. **Mematikan fitur 2FA secara global (darurat total):**
   ```bash
   php artisan siskedo:2fa-reset --disable-global
   ```
   *Perintah ini mengubah pengaturan sistem (`security.two_factor_enabled` menjadi `0`), sehingga seluruh pengguna dapat login hanya menggunakan Email dan Password.*

---

## 2. Prosedur Operasional Standar (SOP) Penanganan Darurat

Jika seorang administrator kehilangan akses 2FA, ikuti prosedur berikut:

1. **Akses Terminal Server:**
   Masuk ke terminal server tempat SISKEDO di-hosting (via SSH atau panel hosting yang menyediakan terminal konsol).

2. **Jalankan Perintah Pemulihan:**
   Ketik perintah reset untuk akun yang bersangkutan:
   ```bash
   php artisan siskedo:2fa-reset <email_admin>
   ```

3. **Verifikasi Login:**
   - Minta administrator yang bersangkutan untuk mencoba login kembali menggunakan Email dan Kata Sandi mereka.
   - Sistem tidak akan lagi meminta kode TOTP karena status `two_factor_enabled` telah dikembalikan ke `false` dan kunci rahasianya dikosongkan.

4. **Konfigurasi Ulang 2FA:**
   - Setelah berhasil masuk, Administrator **wajib** pergi ke menu **Pengaturan Akun**.
   - Aktifkan kembali 2FA, scan QR Code baru menggunakan aplikasi Authenticator, dan **unduh / simpan kode pemulihan (*recovery codes*)** di tempat yang aman.

---

## 3. Catatan Keamanan Penting untuk Developer & Admin

- **Keamanan Server:** Perintah CLI `siskedo:2fa-reset` adalah "kunci master". Oleh karena itu, pastikan akses ke terminal server / SSH Anda dijaga dengan sangat ketat (gunakan SSH Key, batasi akses IP, dan jangan pernah membagikan kredensial server).
- **Audit Log:** Setiap kali perintah reset 2FA dijalankan, sistem akan mencatat peristiwa tersebut ke dalam tabel `audit_logs` untuk menjaga transparansi dan akuntabilitas keamanan sekolah.
- **Penyimpanan Kode Pemulihan:** Selalu ingatkan staf bahwa *Recovery Codes* adalah satu-satunya penyelamat ketika ponsel atau aplikasi autentikator terhapus atau berganti perangkat.
