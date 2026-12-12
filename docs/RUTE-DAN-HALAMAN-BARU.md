
## Catatan fitur Rombel (Manajemen Rombel)

### Logika yang berlaku (UI)

1. **Saat buka halaman**: langsung tampilkan daftar siswa **belum termapping rombel** untuk Tahun Ajaran terpilih (default: TA aktif). Panel "Belum Ditempatkan" adalah fokus utama.
2. **Multi-select**: pilih banyak siswa sekaligus lewat **checkbox**, dengan tombol "Pilih Semua" / "Bersihkan Pilihan" di kedua panel.
3. **Keluarkan dari rombel**: klik tombol **"Keluarkan"** per baris di panel "Siswa di Rombel", atau centang banyak siswa lalu klik **"Keluarkan Terpilih dari Rombel"** (atau "Keluarkan Semua dari Kelas Ini"). Aksi ini menghapus mapping rombel (record siswa_rombel) untuk TA tersebut, tanpa mengubah status siswa global.
4. **Penempatan massal**: pilih siswa belum ditempatkan (checkbox) → pilih Kelas tujuan → klik **"Tempatkan Terpilih ke Kelas"** (atau "Tempatkan Semua").

### Kondisi operasional saat ini (catatan penting)

- Data siswa pernah masuk **Rombel 1 TA 2026/2027** secara massal (belum dipetakan per kelas yang benar).
- Langkah yang dilakukan: **keluarkan dulu** siswa dari rombel yang salah (pakai "Keluarkan Semua dari Kelas Ini" / "Keluarkan Terpilih"), lalu **mapping ulang per kelas** dengan benar.

### File terkait

- pp/Livewire/Akademik/RombelIndex.php — komponen halaman (filter TA/kelas, multi-select checkbox, tempatkan/keluarkan, promosi naik/tinggal/lulus opsional).
- esources/views/livewire/akademik/rombel-index.blade.php — UI board.
- pp/Services/RombelService.php — siswaBelumDitempatkan(), siswaDiRombel(), 	empatkanMassal(), keluarkanMassal(), prosesMassal().
- pp/Models/SiswaRombel.php — riwayat rombel (unik siswa_id + tahun_ajaran_id, tidak pakai soft delete).
- pp/Models/Kelas.php — master kelas 1-6.

### Catatan teknis

- keluarkanMassal() menghapus record siswa_rombel untuk TA (dan kelas, jika ditentukan). Ini aman untuk koreksi mapping salah; tidak menghapus data siswa.
- Untuk promosi akhir tahun (naik/tinggal/lulus) gunakan panel "Proses Naik / Tinggal / Lulus" (opsional) — ini mengubah status record sumber dan membuat record tujuan.

