# SISKEDO Design System — Master Documentation

**Versi:** 2.0.0  
**Diperbarui:** 2026-12-06  
**Status:** Aktif — aturan ini dipakai untuk kelanjutan proyek.

---

## 1. Prinsip Identitas

- SISKEDO adalah aplikasi milik **SD Negeri Kedungrejo** (single-tenant). Tampilan harus eksklusif, hangat, dan khas sekolah — bukan template admin generik.
- Palet resmi: **Cream + Navy + Orange**.
- Semua warna/font/radius/shadow didefinisikan sebagai design token di satu tempat: `resources/css/app.css` (`@theme` + `:root`). Jangan hardcode warna di halaman.

## 2. Design Tokens (Sumber: `resources/css/app.css`)

### 2.1 Palet Resmi

| Peran | Token | Hex | Penggunaan |
|---|---|---|---|
| Cream (dasar terang) | `--color-cream-100` | `#F7F2EA` | Latar utama light mode, permukaan hangat |
| Navy (identitas utama) | `--color-navy-700` | `#1C2B5A` | Sidebar, header gelap, teks kuat |
| Orange (aksen) | `--color-orange-500` / `--color-brand-500` | `#FF7A1A` | Aksi utama, item aktif, focus ring, highlight |

### 2.2 Skala Cream

| Token | Hex |
|---|---|
| `--color-cream-50` | `#FDFCFA` |
| `--color-cream-100` | `#F7F2EA` |
| `--color-cream-200` | `#EFE7D9` |
| `--color-cream-300` | `#E5D8C4` |
| `--color-cream-400` | `#D1BFAC` |
| `--color-cream-500` | `#B7A88F` |

### 2.3 Skala Navy

| Token | Hex |
|---|---|
| `--color-navy-50` | `#EEF1F8` |
| `--color-navy-100` | `#D9E0EF` |
| `--color-navy-200` | `#B6C3E0` |
| `--color-navy-300` | `#8C9FCA` |
| `--color-navy-400` | `#5870A4` |
| `--color-navy-500` | `#384C83` |
| `--color-navy-600` | `#2A3B66` |
| `--color-navy-700` | `#1C2B5A` |
| `--color-navy-800` | `#142045` |
| `--color-navy-900` | `#0D1630` |
| `--color-navy-950` | `#060B1D` |

### 2.4 Skala Brand/Orange (alias aksi)

`--color-brand-50..950` dipetakan ke skala Orange (`#FF7A1A` sebagai 500). Gunakan `brand-*` untuk aksi/aksen; gunakan `orange-*` saat butuh nama eksplisit.

### 2.5 Skala Ink (Netral Cream→Navy)

`--color-ink-50..950` adalah netral hangat yang menggabungkan cream (terang) dan navy (gelap) agar teks/latar serasi di light & dark mode.

| Token | Hex | Peran |
|---|---|---|
| `--color-ink-50` | `#F8F3EA` | Latar halaman light |
| `--color-ink-100` | `#EFE5D6` | Surface lembut |
| `--color-ink-200` | `#E3D6C1` | Border light |
| `--color-ink-300` | `#CBBBAA` | Border/muted |
| `--color-ink-400` | `#A2958A` | Teks muted |
| `--color-ink-500` | `#736C62` | Teks sekunder |
| `--color-ink-600` | `#505565` | Teks body |
| `--color-ink-700` | `#3B4255` | Teks kuat |
| `--color-ink-800` | `#232B42` | Surface gelap |
| `--color-ink-900` | `#141C30` | Card gelap |
| `--color-ink-950` | `#091020` | Latar halaman dark |

### 2.6 Radius, Bayangan, Tipografi

- Radius: `--radius-siskedo-sm` (0.375rem), `-md` (0.625rem), `-lg` (0.875rem), `-xl` (1.25rem).
- Shadow: `--shadow-siskedo-soft`, `--shadow-siskedo-float`.
- Font: **Poppins** (utama), fallback Inter/system-ui. Base 14px.
- Focus: `outline: 2px solid var(--color-brand-500)` (`.siskedo-focus`).

## 3. Aturan Light & Dark Mode

- Light mode: latar `ink-50` (cream hangat), teks `ink-800`, kartu putih/cream dengan border `ink-200`.
- Dark mode: latar `ink-950` (navy pekat), teks `ink-100`, kartu `ink-900` border `ink-800`.
- Keduanya harus tetap terbaca (kontras cukup) dan serasi — jangan pakai putih/abu generik yang memutus palet.
- Toggle tema memakai `x-ui.theme-toggle` (persist `localStorage` key `flux.appearance`, sinkron Flux).

## 4. Sidebar (Aturan Baru — Wajib)

Sidebar adalah identitas visual utama SISKEDO.

- Background: `bg-navy-700` (light) / `dark:bg-navy-900` (dark), border navy.
- Logo mark: kotak `bg-brand-500 text-navy-900` (orange dengan ikon navy) + teks "SISKEDO" cream.
- Item default: teks `cream-100/80`, ikon `cream-200/70`, hover `bg-white/10 text-white`.
- Item aktif: `bg-brand-500 text-navy-900` + shadow orange lembut; ikon navy.
- Badge "Segera": `bg-white/10 text-cream-100/70`.
- Logout: teks cream, hover `bg-white/10`.
- Collapse/expand: state di `localStorage` key `siskedo.sidebar`; lebar `lg:w-64` / `lg:w-20`.
- Implementasi: `resources/views/layouts/app.blade.php` + `resources/views/components/ui/nav-item.blade.php`. Jangan duplikasi style nav di halaman.

## 5. Pustaka Komponen `x-ui.*`

Semua komponen di `resources/views/components/ui/`.

| Komponen | Fungsi |
|---|---|
| `x-ui.page-header` | Judul + deskripsi halaman |
| `x-ui.card` | Kontainer kartu standar |
| `x-ui.stat-card` | Kartu statistik dashboard |
| `x-ui.badge` | Badge status (`brand`=orange, `green`=sukses/emerald, `amber`, `red`, `gray`) |
| `x-ui.alert` | Alert (`success`=emerald, `error`, `warning`, `info`) |
| `x-ui.empty-state` | State kosong informatif |
| `x-ui.nav-item` / `x-ui.nav-link` | Navigasi sidebar |
| `x-ui.theme-toggle` | Toggle light/dark |
| `x-ui.timeline` | Timeline aktivitas/riwayat |

Catatan semantik warna:
- **Brand/Orange** = aksi utama, aktif, highlight, identitas.
- **Emerald/Green** = sukses/terverifikasi (bukan brand).
- **Amber** = peringatan/pending. **Rose/Red** = bahaya/error. **Sky** = info.

## 6. Pola UI

- Gunakan komponen Flux gratis (`flux:*`) untuk form, modal, toast, table primitives. Komponen Flux Pro harus dibungkus `x-ui.*`.
- Konfirmasi aksi berisiko pakai `<flux:modal>`.
- Tabel data: pencarian, filter, sort, paginasi, aksi massal — pola generik, jangan CRUD dari nol.
- Empty state wajib informatif (ikon + judul + aksi).
- Responsif mobile-first; aksesibel (kontras, keyboard, label jelas).

## 7. Keamanan & Privasi (berdampak ke UI)

- Data sensitif (NIK/KK) tampil masked by default; aksi reveal butuh izin + audit.
- Dokumen privat diakses lewat controller berotorisasi/signed URL.
- Jangan tampilkan/log data siswa nyata di contoh/screenshot/dummy.

## 8. Cara Restore Desain Sebelumnya (Rebrand 2026-12-06)

- Git branch: `backup/sebelum-rebrand-sidebar` (commit sebelum rebrand).
- Salinan file: `storage/app/private/backup-ui/rebrand-20261206-172856/`.

---
*Dokumen ini adalah pedoman mutlak identitas visual SISKEDO. Setiap halaman/komponen baru harus mengikuti token dan aturan di sini.*
