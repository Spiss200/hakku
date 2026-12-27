---
name: hakku-ui
description: Design system, surface hierarchy, typography scale, SVG chart conventions, and hard rules for HAKKU Blade + Tailwind v3 + Alpine.js views.
---

# HAKKU UI Skill (H14)

Metafora visual: **berkas perkara di kertas** — kertas hangat, tinta teal gelap, segel kuningan.  
Dilarang: gradien ungu, glassmorphism generik, library chart eksternal, CDN runtime, atau `{!! !!}` pada konten pengguna.

## 1. Token (`tailwind.config.js` — Tailwind v3 PostCSS)
- **Warna**:
  - Kertas & kartu: `paper #F6F1E6`, `paper2 #EFE7D6`, `card #FFFDF6`, `card2 #FBF7EC`
  - Tinta & garis: `ink #152830`, `ink2 #3D5560`, `ink3 #6B7F88`, `line #D8CDB6`, `line2 #E7DECB`, `hairline rgba(21,40,48,0.08)`
  - Ink gelap (focal/sidebar): `deep #0C2129`, `deep2 #123642`, `deep3 #1B4A56`
  - Kuningan: `brass #A97E22`, `brass2 #D9B45B`, `brass3 #F0D48A`, `brassInk #2A1F08`
  - Semantik: `emerald #177E5B`, `red #C0392B`, `indigo #2F54C9`, `amber #B26A05`, `plum #8E4585`
  - *Catatan Tailwind v3:* warna di atas berupa hex datar (bukan shade map `100..900`), gunakan opacity modifier seperti `bg-emerald/30` bukan `text-emerald-100`.
- **Radius**: `card` / `hakku` = `16px`, `ctrl` = `11px`, `pill` = `999px`.
- **Spasi**: `bento` = `20px`, `section` = `32px`. Padding kartu `p-4 sm:p-6` (`16px` mobile, `24px` desktop).
- **Tipografi (H16.0 — otentik berkas & surat resmi)**:
  - `font-display` (`Bitter`, fallback `'Zilla Slab', 'Roboto Slab', Georgia, serif`): judul halaman, judul seksi, angka display besar (`text-display` `56px/1.05`, `text-display-sm` `48px/1.05`, `text-h1` `34px/1.1`, `text-h2` `22px/1.25`).
  - `font-sans` (`Public Sans`, fallback `'IBM Plex Sans', system-ui, sans-serif`): seluruh body, label, tombol, form, navigasi (`text-body` `14.5px/1.6`, `text-label` `10.5px/1.2`, uppercase, `tracking-[0.14em]`, `font-extrabold`).
  - `font-mono` (`Courier Prime`, fallback `'IBM Plex Mono', 'Courier New', monospace`): nomor kasus, tanggal, **semua nominal rupiah**, **badan surat pengaduan**, dan **teks stempel/segel**.
  - Catatan margin (bila ditambahkan di H16.6) memakai `Courier Prime` italic + rotasi halus + panah SVG (bukan font tulisan tangan / Caveat).
  - **Wajib**: `font-variant-numeric: tabular-nums` pada seluruh angka, kolom uang, tanggal, dan `.font-mono`.

## 2. Lapisan Permukaan (`resources/css/app.css`)
- **L0**: `bg-paper` + grain radial sangat halus lokal (tanpa CDN).
- **L1 (`.surface-l1`)**: kartu `#FFFDF6`, hairline `rgba(21,40,48,.08)`, shadow lembut, radius `16px`.
- **L2 (`.surface-l2`)**: inset `#FBF7EC`, tanpa shadow, hairline dalam, radius `11px`.
- **L3 (`.surface-l3`)**: **maksimal satu kartu ink gelap** per layar sebagai fokus utama (mis. Hero `"Uang kembali"` di dashboard).
- Tanda tangan visual: `.letterpress` (judul terang), `.brass-rule` (pemisah seksi), `<x-brass-seal />` (stempel bundar untuk `"Sudah dicek — aman dikirim"`).

## 3. Ikon, Grafik, & Motion (Diperbarui H15)
- Ikon: inline SVG satu set, `stroke-width="1.6"`, ukuran `w-4 h-4` (16), `w-5 h-5` (20), atau `w-6 h-6` (24).
- Grafik: inline SVG buatan sendiri tanpa library — wajib baseline tegas, 3 gridline berlabel, sumbu-y, garis rata-rata putus-putus berlabel `"rata-rata"`, label nilai langsung di atas bar, bar `tabindex="0"` + `data-chart-bar="true"` + tooltip hover/fokus nilai rupiah.
- **Visibilitas grafik (H15.0)**: DILARANG memakai `scaleY(0)` atau `animation-fill-mode: both` pada `<rect>` SVG. Batang harus selalu terlihat 100% di state dasar dengan maupun tanpa animasi (`prefers-reduced-motion`).
- **Sparkline jujur (H15.2)**: saat `0` atau `1` minggu memiliki data, tampilkan keadaan `"Belum ada tren"` / `"Belum ada tren pembanding"`, bukan lonjakan palsu.
- **Ritme bento (H15.1)**: gunakan `items-start` (bukan `items-stretch`) agar tinggi kartu mengikuti isi; setiap tile kecil wajib memuat label, angka, kalimat penjelas, dan satu elemen pendukung (`meta` / tautan aksi).
- **Parity auth & landing (H15.3)**: layout dua panel (kiri `surface-l3` + `<x-brass-seal :compact="true" />`, kanan `surface-l1`), input `min-h-[46px]`, tombol utama kuningan `bg-brass2 text-brassInk`.
- Motion: transisi `150–220ms`, `.hakku-reveal` & `.hakku-bar-grow` hanya aktif di `@media (prefers-reduced-motion: no-preference)`.

## 4. Responsif, Aksesibilitas, & Glosarium H12
- Target sentuh `min-h-[44px]`; input di `<768px` otomatis `font-size: 16px`.
- Fokus keyboard `:focus-visible` kuningan `2px`.
- Tabel berubah menjadi kartu di `<768px` dengan aksi utama lengket bawah.
- Jangan ubah glosarium bahasa manusia H12, logika verifier, gerbang consent, atau menghapus informasi teknis di panel lipat `"Lihat detail teknis"`.
- Jangan gunakan warna saja untuk urgensi: sertakan bar kiri **dan** teks `"(Sudah lewat)"`.

## 5. Standar H17 (Favicon, Token Fungsional, Kartu Mobile, KPI Triad, Keyboard)
- **Identitas & Favicon**: `public/favicon.svg` + `npm run icons` (`scripts/generate-icons.mjs` via `sharp`) → `favicon-32.png`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, dan `manifest.webmanifest`. Title wajib `"{Halaman} — HAKKU"`.
- **Token Fungsional (adopsi Primer)**: `fg.{default,muted,subtle}`, `border.{default,muted}`, `bg.{canvas,subtle,inset}`, `accent.{fg,bg}`, `danger.*`, `success.*`, `warning.*`, serta skala spasi `sp1..sp10` (`4/8/12/16/24/32/40px`). Gunakan pada komponen baru/ubah.
- **Kartu Mobile (`<x-case-mobile-card />`)**: 5 baris wajib (ikon 20px + judul `line-clamp-2` 15px; nomor kasus + pihak; rail mini 7 tahap + `"Tahap {n} dari 7"`; chip tenggat berikon jam + `"(Sudah lewat)"`; nominal kiri + tombol aksi eksplisit kanan). Jarak `12px` (`space-y-sp3`), target sentuh `>= 44px`.
- **KPI Triad (adopsi Tremor)**: setiap `<x-stat-card />` memuat nilai utama, delta (bila ada), periode pembanding tertulis (jujur `"belum ada pembanding"` bila tidak ada baseline), dan 1 kalimat konteks.
- **Kepadatan (adopsi shadcn)**: tabel desktop `>= 1024px` memakai `.density-compact` (kontrol 32px, `thead` sticky); mobile `< 768px` tetap `>= 44px`.
- **Jalur Keyboard**: `Tab` menjangkau filter, checkbox, tautan judul, tombol aksi eksplisit, `<summary>` panel detail teknis (`Enter`/`Space`), batang grafik (`tabindex="0"` + `Enter`/`Space`), serta modal persetujuan (`Space` centang izin, `Esc` tutup).
