# API Verifikasi Keaslian Dokumen SISKEDO

Endpoint publik, **read-only**, berbasis token QR. Tidak memerlukan login.
Sudah tersedia sejak versi `1.1.0`.

Base URL mengikuti domain aplikasi, mis. `http://100.127.44.119:8095` atau `https://sekolah.sch.id`.

## Batas akses & privasi

- Rate limit: 60 request/menit per IP (`throttle:60,1`).
- Respons `Cache-Control: no-store`, `X-Robots-Tag: noindex, nofollow`.
- NISN selalu tersamar (`00••••••78`); NIK/KK/alamat/foto/data ortu tidak pernah dikembalikan.
- Token bersifat rahasia dokumen (128-bit acak); jangan dipublikasikan bebas.

## 1. Ambil data verifikasi

```
GET /api/v1/verifikasi/{token}
```

`{token}` adalah bagian terakhir URL QR: `.../v/{token}`.

Contoh:

```bash
curl -s http://100.127.44.119:8095/api/v1/verifikasi/AbCdEfGhIjKlMnOpQrStUv
```

Respons sukses `200`:

```json
{
  "valid": true,
  "status": "valid",
  "status_label": "Dokumen Sah",
  "message": "Dokumen sah diterbitkan oleh SD Negeri Kedungrejo.",
  "url": "http://100.127.44.119:8095/v/AbCdEfGhIjKlMnOpQrStUv",
  "dokumen": {
    "jenis": "buku_induk",
    "jenis_label": "Buku Induk Peserta Didik",
    "serial": "BI/2026/000001",
    "diterbitkan_pada": "2026-12-23T06:28:21+00:00",
    "diterbitkan_wib": "23 Desember 2026, 13:28 WIB",
    "tanggal_dokumen": "2026-12-23",
    "content_sha256": "…64 hex…",
    "pdf_sha256": "…64 hex…"
  },
  "penerbit": {
    "nama_sekolah": "SD Negeri Kedungrejo",
    "npsn": "20401111"
  },
  "penandatangan": {
    "nama": "Nama Kepala Sekolah",
    "nip": "197001011990031001",
    "jabatan": "Kepala Sekolah"
  },
  "siswa": {
    "nama": "Nama Siswa",
    "nisn_masked": "00••••••78",
    "nipd": "2024001",
    "rombel": "VI A",
    "tahun_ajaran": "2026/2027"
  },
  "tanda_tangan": {
    "algoritma": "RSA-SHA256",
    "key_id": "…64 hex…",
    "valid": true
  },
  "digantikan_oleh": null
}
```

Catatan status:

| status | arti | `valid` |
|---|---|---|
| `valid` | Dokumen sah dan aktif | `true` bila tanda tangan valid |
| `superseded` | Sudah dicetak ulang/digantikan; `digantikan_oleh` berisi serial + URL versi baru | `false` |
| `revoked` | Dokumen dicabut | `false` |

Bila token tidak ada atau masih pending: `404`

```json
{
  "valid": false,
  "status": "tidak_ditemukan",
  "message": "Dokumen tidak ditemukan."
}
```

## 2. Cocokkan berkas PDF

```
POST /api/v1/verifikasi/{token}/cocokkan
Content-Type: application/json

{ "pdf_sha256": "<64 hex lowercase>" }
```

Contoh:

```bash
curl -s -X POST http://100.127.44.119:8095/api/v1/verifikasi/AbCdEfGhIjKlMnOpQrStUv/cocokkan \
  -H "Content-Type: application/json" \
  -d '{"pdf_sha256":"<sha256 berkas PDF>"}'
```

Di PowerShell, cara paling andal (tanpa masalah quoting JSON):

```powershell
$hash = (Get-FileHash -Algorithm SHA256 "Buku_Induk_*.pdf").Hash.ToLower()
curl.exe -s -X POST http://100.127.44.119:8095/api/v1/verifikasi/<TOKEN>/cocokkan `
  -d "pdf_sha256=$hash"
```

Respons `200`:

```json
{
  "match": true,
  "valid": true,
  "status": "valid",
  "serial": "BI/2026/000001",
  "signature_valid": true
}
```

- `match: false` berarti berkas PDF berbeda dari yang diterbitkan (diubah/berbeda versi).
- Hash tidak valid (bukan 64 karakter hex): `422`.

## Mengambil hash PDF di Windows/PowerShell

```powershell
(Get-FileHash -Algorithm SHA256 "Buku_Induk_2024001_Nama_Siswa.pdf").Hash.ToLower()
```

Di Linux/macOS:

```bash
sha256sum Buku_Induk_*.pdf
```

## Catatan keamanan

- Tanda tangan RSA-SHA256 disimpan per dokumen; perubahan data di database membuat `tanda_tangan.valid` menjadi `false`.
- Kunci privat tanda tangan dokumen terpisah dari kunci update aplikasi dan berada di storage privat.
- Jangan mengirim NISN/NIK asli ke API publik karena API tidak membutuhkannya.
