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
- **Tipografi (keputusan tim H19 — menggantikan Bitter + Public Sans + Courier Prime)**:
  - `font-display` (`Newsreader`, fallback `'Source Serif 4', Georgia, serif`): judul halaman, judul seksi, angka display besar (`text-display` `56px/1.05`, `text-display-sm` `48px/1.05`, `text-h1` `34px/1.1`, `text-h2` `22px/1.25`).
  - `font-sans` (`IBM Plex Sans`, fallback `system-ui, -apple-system, sans-serif`): seluruh body, label, tombol, form, navigasi (`text-body` `14.5px/1.6`, `text-label` `10.5px/1.2`, uppercase, `tracking-[0.14em]`, `font-extrabold`).
  - `font-mono` (`IBM Plex Mono`, fallback `ui-monospace, 'Courier New', monospace`): nomor kasus, tanggal, **semua nominal rupiah**, **badan surat pengaduan**, dan **teks stempel/segel**.
  - Alasan penggantian: keterbacaan label kecil pada `320–390px` dan konsistensi angka tabular pada nominal rupiah.
  - Catatan margin (bila ditambahkan) memakai `IBM Plex Mono` italic + rotasi halus + panah SVG (bukan font tulisan tangan / Caveat).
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

## 6. Motion, Kedalaman, & Skeleton Proses Agen (HOTFIX-2.UI)
- **Token Gerak (`tailwind.config.js`)**: durasi `120`/`180`/`240`/`420`/`700ms`; easing `hakku-standard` `cubic-bezier(.22,1,.36,1)`, `hakku-entrance` `cubic-bezier(.16,1,.3,1)`, `hakku-exit` `cubic-bezier(.4,0,1,1)`.
- **Guard Performa**: hanya animasikan `transform` dan `opacity` (plus `stroke-dashoffset` untuk sparkline SVG). Dilarang menganimasikan `width`/`height`/`top`/`left`/`background-position`. Tidak ada animasi loop tak henti kecuali shimmer skeleton saat loading (`hakku-skeleton-bar`).
- **Count-up (`hakkuCountUp`)**: SSR wajib merender nilai akhir asli di dalam HTML; Alpine menganimasikan `0 → target` (`600ms`) dan mendarat tepat di nilai asli. Saat `prefers-reduced-motion: reduce`, langsung tampilkan nilai akhir.
- **Skeleton Jujur (`<x-draft-skeleton />` + `hakkuDraftProgress`)**: berbentuk surat resmi dengan shimmer GPU (`translateX`), teks status jujur (`"Menyusun surat…"`, `"Memeriksa kutipan…"`), tanpa persentase palsu.
- **Segel & Rail**: `.brass-seal-stamp` settle di `-6deg` (hover `-4deg`); `.hakku-rail-step` stagger `70ms`; `.hakku-rail-active::after` berdenyut tepat **2 siklus**.
- **Kedalaman**: shadow dua lapis (ambient + key light) + inner top hairline `1px` pada L1/L3; vignette + noise tipis pada `.surface-l3`; `.surface-l3-ambient` berjalan 1 siklus lambat `20s`.
- **Modal & Toast**: backdrop `180ms`, panel `scale .96→1` `240ms`, exit `120ms`; toast slide-in bawah `240ms` + progress hairline `scaleX` (tidak auto-dismiss bila ada aksi `Urungkan` atau error).

## 7. Standar H18 (Error Bertema, Sumbu Status vs Eskalasi, Filter Popover, Progress Ring, Toggle Sandi)
- **Pengaman `/logout` & Error Bertema**: `GET /logout` (di `routes/web.php`) hanya me-redirect ke `/login` tanpa melakukan logout; aksi logout tetap `POST` + CSRF. Seluruh `403/404/405/419/422/429/500/503` memakai `<x-guest-layout>` tanpa stack trace.
- **Pemisahan Sumbu**: selalu bedakan **`Status berkas`** (7 status alur) dari **`Jalur eskalasi`** (kanal aktif / `"Selesai pada jalur: {kanal}"`).
- **Grafik Responsif**: `<640px` batang horizontal dengan label lengkap (`hakku-h-bar`), `>=640px` batang vertikal; keduanya memakai `data-chart-bar="true"`.
- **Filter & Destructive Action (`/kasus`)**: chips status 1 baris scroll horizontal (`.hakku-scroll-fade`); filter sekunder di popover desktop / bottom sheet mobile; tombol `Hapus` hanya di menu `⋯` dengan konfirmasi, dilarang sejajar dengan grup CTA utama (`data-primary-cta-group="true"`).
- **Progress Ring & Toggle Sandi**: `<x-stat-card progressRing="..." />` untuk KPI persentase (`easeOutExpo` count-up `600ms`); `<x-password-toggle-input />` dipakai di `login`, `register`, `reset-password`, dan `confirm-password`.
- **Footer Disclaimer**: 1 baris ringkas + ikon `ⓘ` Alpine (`aria-expanded`) yang membuka teks lengkap.

## 8. Standar H19 (Audit Desain, Mobile-Native, & Peramban Nyata)
- **Skill Auditor**: `.agents/skills/design-audit/` (MIT, Emil Kowalski) hanya untuk mengkritik; seluruh saran yang melanggar Kunci Identitas (font **Newsreader/IBM Plex Sans/IBM Plex Mono**, palet **ink teal/kuningan/kertas**, segel kuningan, panel `"Lihat detail teknis"`, bebas library animasi/komponen baru) ditolak per `OVERRIDES.md`.
- **Transisi Eksplisit**: hindari `transition-all` dan `ease-in` untuk exit UI; gunakan properti eksplisit (`transition-transform transition-opacity`, `transition-colors transition-transform`) dan `ease-hakku-exit` / `ease-out`.
- **Mobile-Native**: `touch-action: manipulation` & `-webkit-tap-highlight-color: transparent` pada kontrol interaktif; `user-select: none` hanya pada `button, [role="button"]`; `future.hoverOnlyWhenSupported: true` di `tailwind.config.js` dan hover transform CSS dibungkus `@media (hover: hover) and (pointer: fine)`.
- **Safe Area & Kontras Ink**: `viewport-fit=cover` (tanpa mematikan zoom) + `env(safe-area-inset-bottom)` pada sticky bottom bar mobile; label grup sidebar minimal `text-paper/70` agar nyaman di atas `#0C2129` (AA).
- **E2E Peramban Nyata**: `npm run test:e2e` (`e2e/visual.spec.ts`) mengaudit `welcome`, `login`, `dashboard`, `cases/index`, `cases/show` di `320/360/390/768/1280` & `390x640`, menyimpan 30 screenshot ke `docs/screenshots/`, serta menguji alur penuh login → consent → kirim → tolak → naik tingkat.
- **Provenans Hukum & Surat Cetak (H20)**:
  - Sorotan frasa aturan wajib memakai `<mark class="hakku-mark">` (`#F0D48A` bg / `#2A1F08` text, kontras AAA), **tanpa `{!! !!}`** (split `before`/`match`/`after` via Blade/Alpine `x-text`).
  - Semua tautan sumber resmi memakai `target="_blank" rel="noopener noreferrer"`, ikon tautan luar, `aria-label` memuat `(tab baru)`, nama instansi (bukan URL mentah panjang), target sentuh `>=44px` di mobile, dan `focus-visible` kuningan.
  - Panel `<x-source-panel>` dibuka lewat `$dispatch('open-source-panel', payload)` dari chip `[R..]` dan baris aturan di `/korpus` dan `/`.
  - Surat cetak (`/kasus/{caseNumber}/surat/{version}/cetak`) memakai `@media print` A4 margin `2cm` hitam `11–12pt`, URL teks biasa (non-aktif), ruang tinjauan kosong, tanpa cap/stempel/klaim pengesahan pihak berwenang.
- **Topbar Sticky & Urutan Lapisan (H21)**:
  - Wrapper layout (`app.blade.php`, `guest.blade.php`, `body` di `app.css`) wajib memakai `overflow-x-clip` (bukan `overflow-x-hidden`) agar `sticky top-0` pada topbar tidak mati.
  - Topbar (`data-topbar="true"`) memakai `z-40`, `bg-paper/85 backdrop-blur-md`, state Alpine `scrolled` (`window.scrollY > 8` → `.topbar-scrolled` tanpa mengubah tinggi), dan `scroll-padding-top: calc(var(--topbar-h) + 16px)`.
  - Urutan lapisan: `topbar (z-40) < overlay mobile / drawer / source-panel (z-50) < modal (z-[60]) < toast (z-[70])`; dropdown di dalam topbar wajib `absolute`, bukan `fixed`.
- **Brand Kit, Notifikasi & Robot Stempel (H23)**:
  - Aset logo tersimpan di `public/images/brand/` (`hakku-mark.png` 512 + `192/180/32/16` + `favicon.ico`, `hakku-logo-wide.png`, `og.png` 1200×630). Sidebar/guest/kop cetak memakai `<img alt="Logo HakKu">` seukuran kotak lama agar tinggi sticky topbar (`69/65px`) tidak bergeser.
  - Dropdown notifikasi (`data-notif-panel="true"`) bersifat `absolute` di bawah wrapper `relative` topbar (`z-50`, `w-[min(92vw,360px)]`), data nyata terisolasi pemilik, fokus terjaga (`Escape` mengembalikan fokus ke lonceng).
  - Empty state `<x-notif-robot />` wajib SVG line-art (`<=96px`, tinta `#0C2129` + kuningan), animasi hanya `opacity`/`transform`/`stroke-dashoffset` dan statis penuh pada `prefers-reduced-motion`.
