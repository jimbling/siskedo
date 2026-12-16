# SISKEDO: Spesifikasi Field Acuan (dari F-PD Dapodik + Ekspor daftar_pd SDN Kedungrejo)

Dokumen ini adalah ACUAN AWAL, bukan final. Struktur field akan berubah di masa depan,
jadi desain harus mendukung perubahan tanpa bongkar kode (lihat bagian "Prinsip Fleksibilitas").

## A. Formulir F-PD (PDF) → seksi & field

### A1. DATA PRIBADI (no. 1-27)
| # | Field | Tipe/Aturan |
|---|---|---|
| 1 | Nama lengkap | teks; sesuai akta/ijazah |
| 2 | Jenis kelamin | enum L/P |
| 3 | NISN | angka maksimal 10 digit (tidak selalu 10 digit), opsional, unik bila terisi |
| 4 | NIK / No. KITAS (WNA) | 16 digit untuk WNI; validasi; JANGAN tertukar dengan No. KK |
| 5 | No. KK | 16 digit |
| 6 | Tempat lahir | teks |
| 7 | Tanggal lahir | date |
| 8 | No. registrasi akta lahir | teks |
| 9 | Agama & kepercayaan | ref: 01 Islam, 02 Kristen/Protestan, 03 Katolik, 04 Hindu, 05 Buddha, 06 Khonghucu, 07 Kepercayaan kpd Tuhan YME |
| 10 | Kewarganegaraan | WNI / WNA (+ nama negara bila WNA) |
| 11 | Berkebutuhan khusus | MULTI-PILIH, ref 18 opsi (Tidak, Netra A, Rungu B, Grahita ringan C, Grahita sedang C1, Daksa ringan D, Daksa sedang D1, [opsi 08 Tuna laras E - teks di PDF hilang], Wicara F, Tuna ganda G, Hiper aktif H, Cerdas istimewa I, Bakat istimewa J, Kesulitan belajar K, Narkoba N, Indigo O, Down syndrome P, Autis Q) |
| 12 | Alamat jalan | teks |
| 13-14 | RT, RW | angka |
| 15 | Nama dusun | teks |
| 16 | Kelurahan/Desa | teks (idealnya relasi ke master wilayah) |
| 17 | Kecamatan | teks |
| 18 | Kode pos | 5 digit |
| 19-20 | Lintang, Bujur | desimal; tampilkan sebagai peta (pin) |
| 21 | Tempat tinggal | ref: 01 Bersama orang tua, 02 Wali, 03 Kos, 04 Asrama, 05 Panti asuhan |
| 22 | Moda transportasi | ref: 01 Jalan kaki, 02 Kendaraan pribadi, 03 Angkot, 04 Jemputan sekolah, 05 Kereta api, 06 Ojek, 07 Andong/Bendi, 08 Perahu/Rakit, 99 Lainnya |
| 23 | Anak ke berapa | int, sesuai KK |
| 24 | Pekerjaan (untuk warga belajar) | ref pekerjaan; di SD umumnya disembunyikan |
| 25 | Punya KIP? | bool |
| 26 | Tetap akan menerima KIP? | bool |
| 27 | Alasan menolak PIP | ref: 01 Dilarang pemda, 02 Menolak, 03 Sudah mampu (muncul bila "Layak PIP" = Ya) |

### A2. DATA AYAH KANDUNG (28-34), DATA IBU KANDUNG (35-41), DATA WALI (42-47)
Struktur sama untuk ketiganya, jadi modelkan sebagai SATU tabel "orang tua/wali" dengan kolom `hubungan` (ayah/ibu/wali):
nama, NIK, tahun lahir, pendidikan (ref 01 Tidak sekolah ... 11 S3), pekerjaan (ref 12 opsi + status "Meninggal dunia"), penghasilan bulanan (ref rentang), berkebutuhan khusus (multi-pilih; hanya ayah/ibu di PDF).
Catatan: nama ibu & ayah di Dapodik tidak boleh pakai gelar.

### A3. KONTAK (48-50)
Telepon rumah, No. HP, Email.

### A4. DATA RINCIAN PESERTA DIDIK
- **Periodik** (berulang per periode, BUKAN kolom statis): tinggi badan (cm), berat badan (kg), lingkar kepala (cm).
- **Tetap/semi-tetap**: jarak rumah ke sekolah (<1 km / >1 km + angka km), waktu tempuh (jam + menit), jumlah saudara kandung.
- **Prestasi** (banyak baris): jenis (Sains/Seni/Olahraga/Lain-lain), tingkat (Sekolah/Kecamatan/Kabupaten/Provinsi/Nasional/Internasional), nama prestasi, tahun, penyelenggara, peringkat.
- **Beasiswa** (banyak baris): jenis (Anak berprestasi/Anak miskin/Pendidikan/Unggulan), keterangan, tahun mulai, tahun selesai.
- **Kesejahteraan** (banyak baris): jenis (PKH, PIP, Kartu Perlindungan Sosial, KKS, Kartu Kesehatan), nomor kartu, nama di kartu.

### A5. REGISTRASI PESERTA DIDIK (masuk)
Jenis pendaftaran (Siswa baru / Pindahan / Kembali bersekolah), NIS (nomor induk buku induk), tanggal masuk sekolah, sekolah asal.
Field khusus jenjang lain, SEMBUNYIKAN/NONAKTIFKAN untuk SD (bisa diaktifkan lagi lewat pengaturan):
Kompetensi keahlian (SMK), No. peserta UN SMP, No. seri ijazah SMP, No. SKHUN SMP.
Pertahankan: No. seri ijazah (relevan saat lulus SD).

### A6. PENDAFTARAN KELUAR
Keluar karena (01 Mutasi, 02 Dikeluarkan, 03 Mengundurkan diri, 04 Putus sekolah, 05 Wafat, 06 Hilang, + tambahkan "Lulus"), tanggal keluar, alasan.
Tanda tangan: wali kelas & orang tua/wali (untuk versi cetak).

## B. Ekspor Excel (daftar_pd) → kolom

Header dua baris (baris 5 = grup, baris 6 = sub-kolom untuk Data Ayah/Ibu/Wali). Metadata di baris 1-4 (nama sekolah, wilayah, tanggal unduh, pengunduh). Data mulai baris 7.

Kolom: No, Nama, NIPD, JK (L/P), NISN, Tempat Lahir, Tanggal Lahir (ISO yyyy-mm-dd), NIK, Agama, Alamat, RT, RW, Dusun, Kelurahan, Kecamatan, Kode Pos, Jenis Tinggal, Alat Transportasi, Telepon, HP, E-Mail, SKHUN, Penerima KPS, No. KPS,
Data Ayah/Ibu/Wali (masing-masing: Nama, Tahun Lahir, Jenjang Pendidikan, Pekerjaan, Penghasilan, NIK),
Rombel Saat Ini, No Peserta UN, No Seri Ijazah, Penerima KIP, Nomor KIP, Nama di KIP, Nomor KKS, No Registrasi Akta Lahir, **Bank, Nomor Rekening Bank, Rekening Atas Nama**, Layak PIP (usulan sekolah), Alasan Layak PIP, Kebutuhan Khusus, Sekolah Asal, Anak ke-berapa, Lintang, Bujur, No KK, Berat Badan, Tinggi Badan, Lingkar Kepala, Jml Saudara Kandung, Jarak Rumah ke Sekolah (KM).

### Temuan penting dari membandingkan PDF vs Excel
1. **Excel punya field yang TIDAK ada di PDF, tetapi penting untuk modul Bantuan**: Bank, No. rekening, Rekening atas nama, Layak PIP (usulan sekolah), Alasan Layak PIP (mis. "Siswa Miskin/Rentan Miskin"), Penerima KPS + No. KPS, Nomor KKS, Rombel saat ini. Masukkan semuanya ke skema.
2. **Label referensi BERBEDA antar sumber.** Contoh penghasilan: PDF memakai rentang "Rp500.000-Rp999.999 ... > Rp20.000.000", Excel memakai "Rp1.000.001 - Rp3.000.000", "< Rp1.000.000". Pendidikan Excel: "SMA / sederajat" vs PDF "05) SMA Sederajat". Jadi tabel referensi harus punya kolom `kode`, `label`, dan `alias` (daftar sinonim) agar impor bisa memetakan, dan harus bisa diedit admin.
3. **Format data Excel**: JK = L/P; tanggal lahir ISO; RT/RW angka; Lintang/Bujur desimal; kolom Kecamatan berisi awalan "Kec."; file mengandung karakter rusak (encoding) pada tanda pisah rentang penghasilan (mis. "â€“"). Importer wajib menormalkan encoding dan awalan.
4. **Isian kosong adalah normal** (Telepon, Email, SKHUN, KPS, data wali sering kosong atau berisi "Tidak sekolah"/"Tidak bekerja" tanpa nama).
5. Sampel Excel hanya berisi 1 baris data. Anggap data riil lebih banyak dan lebih kotor; importer harus toleran, memberi laporan baris bermasalah, dan mendukung mode "pratinjau dulu (dry-run) baru simpan".
6. Excel adalah data pribadi anak. JANGAN dimasukkan ke repo/seeder/test. Pakai data dummy hasil factory.

## C. Prinsip Fleksibilitas (karena field pasti berubah)
- Field inti = kolom tabel. Field tambahan sekolah = **custom fields** (EAV/JSON terdefinisi: label, tipe, opsi, seksi, wajib/tidak, urutan, aktif) yang dikelola dari admin dan otomatis muncul di form, detail, pencarian, ekspor, dan cetak.
- Seksi pada form & halaman detail siswa dikonfigurasi dari tabel (urutan, tampil/sembunyi per jenjang), bukan hardcode.
- Semua daftar pilihan (agama, pekerjaan, pendidikan, penghasilan, kebutuhan khusus, dst.) = tabel referensi yang bisa diedit + di-seed dari PDF ini.
- Template impor/ekspor memakai pemetaan kolom yang tersimpan (bisa disesuaikan saat format Dapodik berubah).
