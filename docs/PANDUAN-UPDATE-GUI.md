# Panduan Pembaruan Aplikasi SISKEDO (GUI)

Fitur ini memungkinkan pembaruan SISKEDO dipasang dari halaman admin **Pengaturan → Pembaruan Aplikasi** tanpa terminal, sekaligus tetap mendukung `git pull` bagi yang terbiasa.

## Ringkasan Alur

1. Di komputer pengembang: naikkan isi file `VERSION`, lalu bangun paket ZIP bertanda tangan.
2. Di server (homelab/shared hosting): buka **Pengaturan → Pembaruan Aplikasi**, unggah paket.
3. Aplikasi memverifikasi tanda tangan & checksum, menampilkan ringkasan perubahan di modal konfirmasi.
4. Setelah dikonfirmasi: mode pemeliharaan → cadangkan database + berkas + `.env` → salin berkas → tambah kunci `.env` baru (tidak menimpa yang lama) → `migrate --force` → bersihkan cache → cek kesehatan.
5. Bila ada langkah gagal: **rollback otomatis** mengembalikan berkas, `.env`, dan database ke kondisi sebelum pembaruan.
6. Rollback manual tersedia di tabel riwayat selama snapshot masih disimpan (3 snapshot terakhir + kegagalan terakhir).

## Kunci Tanda Tangan

- Kunci **publik** (base64 PEM) ada di `config/update.php` (default) atau `.env` `UPDATE_PUBLIC_KEY`.
- Kunci **privat** hanya disimpan lokal di luar repo, mis. `C:\laragon\siskedo-updater-private.pem`. Jangan pernah commit kunci privat.
- Kunci default SISKEDO saat ini dibuat lokal di `C:\laragon\siskedo-updater-private.pem`.
- Bila ingin membuat pasangan kunci baru: buat RSA 3072-bit dengan OpenSSL, simpan private key di luar repo, lalu isi `UPDATE_PUBLIC_KEY` dengan base64 dari PEM publik.

## Membangun Paket (Lokal)

```powershell
# 1. Naikkan versi (harus lebih besar dari versi terpasang di server)
#    contoh: ubah VERSION menjadi 1.0.1

# 2. Build paket lengkap (termasuk vendor & public/build)
& 'C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.exe' artisan siskedo:build-update `
  --key="C:/laragon/siskedo-updater-private.pem"

# Hasil default: storage/app/private/siskedo/releases/siskedo-<versi>.zip
```

Opsi tambahan:

- `--slim` — tanpa folder `vendor`. Hanya boleh dipakai bila `composer.lock` tidak berubah; server akan menolak paket slim jika hash `composer.lock` berbeda.
- `--output=<path>` — tentukan lokasi ZIP keluaran.
- `--previous=<path>` — paket rilis sebelumnya untuk mendeteksi berkas yang dihapus. Bila tidak diisi, builder otomatis memakai paket rilis terbaru yang versinya lebih lama di folder `storage/app/private/siskedo/releases/`; berkas yang hilang dicatat di manifest `deletes` dan dihapus server saat update (dipulihkan bila rollback).
- `--env-add=KEY=default` — daftarkan kunci `.env` baru; saat dipasang hanya ditambahkan jika belum ada.

Saat build, pastikan `public/build/manifest.json` sudah terbaru (`npm run build`) agar aset frontend ikut terpaket — builder menampilkan peringatan bila belum ada.

Yang **tidak** ikut paket: `.env`, `storage/`, database SQLite, `.git/`, `node_modules/`, `tests/`, cache `bootstrap/cache/*.php`.

## Memasang di Server

1. Login sebagai pengguna dengan izin `update.run` (Super Admin).
2. Buka **Pengaturan → Pembaruan Aplikasi**, pastikan semua **Pra-cek Server** hijau.
3. Pilih file ZIP. Berkas diunggah per potongan 512 KB (melewati batas `upload_max_filesize`).
4. Periksa ringkasan di modal konfirmasi (versi, commit, jumlah berkas, migrasi, kunci `.env` baru).
5. Klik **Konfirmasi & Pasang**. Aplikasi masuk mode pemeliharaan selama proses; halaman menampilkan langkah-langkah dan hasil akhir.

## Rollback Manual

- Klik **Rollback** pada baris riwayat, lalu konfirmasi di modal.
- Rollback mengembalikan berkas aplikasi, `.env`, dan **database** (snapshot sebelum pembaruan). Data yang dibuat setelah pembaruan akan hilang.
- Catatan: snapshot database memakai arsip backup pada `storage/app/private/siskedo/backups/`. Jika arsip tersebut sudah terhapus oleh retensi backup, rollback manual tidak tersedia.

## Keamanan & Batasan

- Paket hanya diterima jika tanda tangan RSA-SHA256 valid, semua path aman (tanpa `..`/path absolut), tidak menyentuh `.env`/`storage`/database SQLite, dan semua checksum SHA-256 cocok.
- Versi paket harus lebih baru dari `VERSION` terpasang.
- Unggahan per potongan divalidasi konsistensinya (`total` harus sama untuk satu `upload_id`); sisa potongan/ZIP yang terbengkalai di `updates/uploads/` dibersihkan otomatis setelah 24 jam (`update.upload_ttl_hours`).
- Proses berjalan satu request PHP (`set_time_limit(0)`). Bila hosting memutus request panjang, pertimbangkan pemecahan tahap menjadi polling seperti fitur Backup.
- Semua aksi penting tercatat di audit log (`update.completed`, `update.rolled_back`, `update.failed`).
- Jalur pengembangan selanjutnya: sumber pembaruan HTTP (`UPDATE_SERVER_URL`) dengan `latest.json` bertanda tangan, dan opsional GitHub Releases.

## Instalasi Pertama Kali

Kode fitur pembaruan ini harus sudah ada di server terlebih dahulu. Untuk homelab yang masih memakai `git pull`: tarik perubahan ini sekali secara manual (`git pull && php artisan migrate --force && php artisan optimize:clear`), setelah itu pembaruan berikutnya bisa lewat GUI.
