# SISKEDO Design System — Master Documentation

**Versi:** 1.0.0  
**Dibuat:** 2026-12-02  
**Fase:** 1b — Fondasi, Auth, RBAC, Layout, Komponen `x-ui.*`  

---

## 🎨 Design Tokens (CSS Variables)

Semua warna, radius, shadow didefinisikan di `resources/css/app.css` dan diakses melalui variabel root `:root`.

### 1.1 Palet Warna (Opsi B: Modern Minimal)

| Variabel | Nilai | Keterangan |
|----------|-------|------------|
| `--color-brand-50` | `#f0fdf4` | Brand lightest |
| `--color-brand-100` | `#dcfce7` | |
| `--color-brand-200` | `#bbf7d0` | |
| `--color-brand-300` | `#86efac` | |
| `--color-brand-400` | `#4ade80` | Primary / accent |
| `--color-brand-500` | `#22c55e` | **Primary utama** |
| `--color-brand-600` | `#16a34a` | Hover/active state |
| `--color-brand-700` | `#15803d` | Darker state |
| `--color-brand-800` | `#166534` | |
| `--color-brand-900` | `#14532d` | |
| `--color-brand-950` | `#052e16` | Deepest (mode gelap) |
| `--color-ink-50` | `#f8fafc` | Neutral lightest |
| `--color-ink-100` | `#f1f5f9` | |
| `--color-ink-200` | `#e2e8f0` | Border/garis |
| `--color-ink-300` | `#cbd5e1` | |
| `--color-ink-400` | `#94a3b8` | |
| `--color-ink-500` | `#64748b` | Text sekunder |
| `--color-ink-600` | `#475569` | |
| `--color-ink-700` | `#334155` | Text primary (terang) |
| `--color-ink-800` | `#1e293b` | Text primary (gelap) |
| `--color-ink-900` | `#0f172a` | |
| `--color-ink-950` | `#020617` | Deepest (mode gelap) |

### 1.2 Radius

| Variabel | Nilai | Keterangan |
|----------|-------|------------|
| `--radius-siskedo-sm` | `0.375rem` | Badge, ikon |
| `--radius-siskedo-md` | `0.625rem` | Input, card default |
| `--radius-siskedo-lg` | `0.875rem` | Stat-card, sidebar |
| `--radius-siskedo-xl` | `1.25rem` | Hero, section besar |

### 1.3 Bayangan

| Variabel | Nilai | Keterangan |
|----------|-------|------------|
| `--shadow-siskedo-soft` | `0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 4px 16px -4px rgba(15, 23, 42, 0.08)` | Ringan (card, hover) |
| `--shadow-siskedo-float` | `0 10px 30px -12px rgba(15, 23, 42, 0.22)` | Mengambang (hero, modal) |

### 1.4 Font

- **Font utama:** `Poppins` (Google Fonts via Bunny CDN)
- **Fallback:** `Inter, system-ui, sans-serif`
- Gunakan kelas Tailwind: `text-*, font-semibold, font-medium, uppercase tracking-widest`

### 1.5 Spacing

Dihasilkan dari `--space-*` Tailwind config. Gunakan kelas: `px-4, py-6, gap-2, sm:px-6, lg:pl-6, max-w-7xl`.

---

## 🧩 Pustaka Komponen `x-ui.*`

Semua komponen di `resources/views/components/ui/*.blade.php`.

### Komponen & Contoh Penggunaan

| Komponen | File | Contoh Penggunaan |
|----------|------|-------------------|
| `x-ui.stat-card` | `stat-card.blade.php` | `<x-ui.stat-card label="Pengguna" :value="42" icon="users" tone="brand" />` |
| `x-ui.badge` | `badge.blade.php` | `<x-ui.badge color="brand" :dot="true">Super Admin</x-ui.badge>` |
| `x-ui.empty-state` | `empty-state.blade.php` | `<x-ui.empty-state title="Belum ada data" icon="inbox" />` |
| `x-ui.page-header` | `page-header.blade.php` | `<x-ui.page-header title="Dashboard" description="Selamat datang" />` |
| `x-ui.timeline` | `timeline.blade.php` | `<x-ui.timeline :items="[{title=>'Fase 1b',time=>'Selesai'}]" />` |
| `x-ui.alert` | `alert.blade.php` | `<x-ui.alert type="error">Terjadi kesalahan.</x-ui.alert>` |
| `x-ui.nav-link` | `nav-link.blade.php` | `<x-ui.nav-link :icon="'home'" :active="routeIs('dashboard')">Dashboard</x-ui.nav-link>` |
| `x-ui.theme-toggle` | `theme-toggle.blade.php` | `<x-ui.theme-toggle />` — toggle terang/gelap |

### 1.1 Contoh Prop Detail

- **stat-card:** `label` (text), `:value` (number/dash), `hint` (tooltips ringkas), `icon` (nama ikon), `tone` (brand/sky/amber/red/info).
- **badge:** `color` (brand/amber/red/info/gray), `:dot` (boolean).
- **nav-link:** `icon` (string), `:active` (boolean untuk route aktif), `soon` (menandakan belum sepenuhnya aktif).
- **theme-toggle:** Menggunakan Alpine.js, `x-data="{ dark: document.documentElement.classList.contains('dark') }"`. Ikon: mode gelap → matahari, mode terang → bulan. Hover: `dark:hover:text-white`.

---

## 📐 Tata Letak (Layout)

### Struktur Utama

```
<body class="min-h-full bg-ink-50 text-ink-800 antialiased dark:bg-ink-950 dark:text-ink-100">
```

- **Header guest:** Hero branding, tombol login, subtitle SD Negeri Kedungrejo.
- **Header auth:** Tombol collapse sidebar, judul halaman, nama user + badge peran, tombol logout, theme-toggle, navigasi.
- **Sidebar:** Dinamis via Alpine.js (`x-data`, `x-on`). Width: `lg:w-64` (default) ↔ `lg:w-20` (collapse). Status disimpan di `localStorage.getItem('siskedo.sidebar')`.
- **Main Content:** Lebar dinamis: saat collapse → `max-w-full lg:pl-2 lg:pr-2`, saat expand → `max-w-7xl lg:pl-6 lg:pr-6`.
- **Footer:** © date + brand.

### Dark Mode / Light Mode

- Toggle via `x-ui.theme-toggle`.
- Status disimpan di `localStorage.flux.appearance`.
- Ikon: mode gelap → ☀️ Matahari; mode terang → 🌙 Bulan.
- Hover kontras: `dark:hover:text-white` di tombol utama.

### Navigasi & RBAC

| Rute | Middleware | Izin |
|------|-----------|------|
| `/install` | `web` | Sebelum terinstall |
| `/login` | `web, guest` | Guest |
| `/dashboard` | `web, EnsureInstalled, auth` | Setelah login+install |
| `/logout` | `web, auth` | Logout |
| `/` | `web` | Redirect |

**Peran & Izin (Spatie Permission):**
- **Super Admin:** Semua izin (14 permission).
- **Operator Sekolah:** Bisa lihat siswa, bantuan, referensi.
- **Viewer:** Batasan terbatas.

**Contoh Blade:**
```blade
@can('siswa.view')
    <x-ui.nav-link soon :icon="'users'" href="#">Siswa</x-ui.nav-link>
@endcan
```

---

## 🔒 Privasi & Keamanan

- **Jangan pernah** menyertakan data siswa nyata di repo/seeder/test/log. Pakai data dummy factory.
- RBAC: Super Admin, Operator Sekolah, Viewer.
- NIK, No. KK, rekening: enkripsi di DB atau masking di UI + audit log.
- Dokumen arsip di storage privat, akses lewat controller berotorisasi/signed URL.

---

## 📦 Status Kode (Fase 1b)

| File | Keterangan |
|------|------------|
| `resources/views/layouts/app.blade.php` | Layout utama dengan collapse + theme-toggle |
| `resources/views/components/ui/*.blade.php` (8 komponen) | Semua sudah terintegrasi |
| `resources/views/livewire/dashboard.blade.php` | 4 stat cards + timeline + checklist |
| `resources/views/livewire/auth/login.blade.php` | Form login modern (sudah diperbaiki) |
| `app/Livewire/Dashboard.php` | Dashboard Livewire |
| `app/Livewire/Auth/Login.php` | Login Livewire + rate limiter |
| `docs/PROGRESS.md` | Ringkasan Fase 1b |
| `docs/DESIGN-SYSTEM.md` | **File ini** (Master Design) |

---

## 🚀 Langkah Selanjutnya (Fase 2)

Setelah Fase 1b divalidasi, melangkah ke:

1. **Seed data tabel referensi** dari PDF/Excel (agama, pendidikan, pekerjaan, dll.).
2. **Migrasi & Model:** siswa, orang_tua_wali, periode, prestasi, beasiswa.
3. **CRUD Siswa:** form dinamis, validasi NIK/NISN/KK, search global.
4. **Impor Dapodik dry-run.**
5. **Modul Bantuan:** PIP/KIP/PKH, alur layak PIP, data rekening.

---

*Akhir kata: Dokumentasi ini adalah pedoman mutlak untuk seluruh pengembangan SISKEDO. Setiap halaman/komponen baru sebaiknya merelken file ini sebelum implementasi.*