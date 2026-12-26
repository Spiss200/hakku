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
- **Tipografi**:
  - `font-display` (`Fraunces`): `text-display` (`56px/1.05`), `text-display-sm` (`48px/1.05`), `text-h1` (`34px/1.1`), `text-h2` (`22px/1.25`)
  - `font-sans` (`Plus Jakarta Sans`): `text-body` (`14.5px/1.6`), `text-label` (`10.5px/1.2`, uppercase, `tracking-[0.14em]`, `font-extrabold`)
  - `font-mono` (`JetBrains Mono`): nomor kasus, tanggal, dan **semua nominal rupiah**
  - **Wajib**: tambahkan `tabular-nums` pada seluruh angka dan kolom uang.

## 2. Lapisan Permukaan (`resources/css/app.css`)
- **L0**: `bg-paper` + grain radial sangat halus lokal (tanpa CDN).
- **L1 (`.surface-l1`)**: kartu `#FFFDF6`, hairline `rgba(21,40,48,.08)`, shadow lembut, radius `16px`.
- **L2 (`.surface-l2`)**: inset `#FBF7EC`, tanpa shadow, hairline dalam, radius `11px`.
- **L3 (`.surface-l3`)**: **maksimal satu kartu ink gelap** per layar sebagai fokus utama (mis. Hero `"Uang kembali"` di dashboard).
- Tanda tangan visual: `.letterpress` (judul terang), `.brass-rule` (pemisah seksi), `<x-brass-seal />` (stempel bundar untuk `"Sudah dicek — aman dikirim"`).

## 3. Ikon, Grafik, & Motion
- Ikon: inline SVG satu set, `stroke-width="1.6"`, ukuran `w-4 h-4` (16), `w-5 h-5` (20), atau `w-6 h-6` (24).
- Grafik: inline SVG buatan sendiri tanpa library — wajib baseline tegas, 3 gridline berlabel, sumbu-y, garis rata-rata putus-putus berlabel `"rata-rata"`, label nilai langsung di atas bar, bar `tabindex="0"` + tooltip hover/fokus nilai rupiah.
- Motion: transisi `150–220ms`, `.hakku-reveal` & `.hakku-bar-grow` wajib dihormati `@media (prefers-reduced-motion: reduce)`.

## 4. Responsif, Aksesibilitas, & Glosarium H12
- Target sentuh `min-h-[44px]`; input di `<768px` otomatis `font-size: 16px`.
- Fokus keyboard `:focus-visible` kuningan `2px`.
- Tabel berubah menjadi kartu di `<768px` dengan aksi utama lengket bawah.
- Jangan ubah glosarium bahasa manusia H12, logika verifier, gerbang consent, atau menghapus informasi teknis di panel lipat `"Lihat detail teknis"`.
- Jangan gunakan warna saja untuk urgensi: sertakan bar kiri **dan** teks `"(Sudah lewat)"`.
