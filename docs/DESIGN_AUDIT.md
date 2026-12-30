# Laporan Audit Desain & Peramban Nyata — HAKKU (H19)

Skill auditor: **`.agents/skills/design-audit/`** (diambil dari `github.com/emilkowalski/skills`, lisensi MIT) dengan pembatas keras **`.agents/skills/design-audit/OVERRIDES.md`**.
Halaman diaudit: `welcome` (`/`), `login` (`/login`), `dashboard` (`/dashboard`), `cases/index` (`/kasus`), dan `cases/show` (`/kasus/HK-2026-0001`).

> **Prinsip Kunci Identitas:** Font **Newsreader + IBM Plex Sans + IBM Plex Mono** (keputusan tim H19, menggantikan Bitter + Public Sans + Courier Prime), palet **ink teal + kuningan + kertas hangat**, segel kuningan, metafora berkas perkara, glosarium H12, verifier, gerbang consent, state machine, dan panel `"Lihat detail teknis"` **tidak boleh diubah**.

---

## 1. Temuan Audit Awal (Sebelum Perbaikan)

| # | Tingkat | Halaman / Berkas | Temuan | Sumber Skill | Keputusan | Alasan (1 baris) |
|---|---|---|---|---|---|---|
| A1 | **Tinggi** | `resources/views/components/modal.blade.php:67`, `resources/views/dashboard.blade.php:297` | Memakai `transition-all` alih-alih properti eksplisit (rawan animasi layout/paint tak sengaja). | `emil-design-eng` §4 | **Diperbaiki** | Ganti ke `transition-transform transition-opacity` / `transition-colors transition-transform` tanpa mengubah tampilan. |
| A2 | **Tinggi** | `resources/views/components/drawer.blade.php:27`, `resources/views/components/dropdown.blade.php:25` | Memakai `ease-in` saat exit UI (menunda momen awal respons pengguna). | `emil-design-eng` §5 | **Diperbaiki** | Ganti ke `ease-hakku-exit` agar transisi keluar tetap responsif dan sesuai token gerak. |
| A3 | **Tinggi** | `resources/css/app.css` | Belum ada `touch-action: manipulation` dan `-webkit-tap-highlight-color: transparent` pada kontrol sentuh mobile. | `mobile-native` §2, §5 | **Diperbaiki** | Tambahkan di `@layer base` pada `button, a, [role="button"], summary` agar tap mobile instan tanpa flash abu-abu. |
| A4 | **Sedang** | `resources/css/app.css` | Belum ada `user-select: none` pada tombol (long-press di ponsel memilih teks tombol). | `mobile-native` §8 | **Diperbaiki** | Batasi hanya pada `button, [role="button"]`; teks isi, nomor kasus, dan badan surat tetap dapat disalin. |
| A5 | **Sedang** | `tailwind.config.js`, `resources/css/app.css` | Hover transform (`surface-l1-hover`, `hakku-btn-primary`, `g:hover > .hakku-bar-grow`) tidak dibungkus `@media (hover: hover) and (pointer: fine)` (rawan sticky hover di ponsel). | `mobile-native` §1, `emil-design-eng` §7 | **Diperbaiki** | Tambahkan `future: { hoverOnlyWhenSupported: true }` di `tailwind.config.js` dan bungkus rule hover transform CSS dengan `@media (hover: hover) and (pointer: fine)`. |
| A6 | **Sedang** | `resources/views/layouts/app.blade.php`, `guest.blade.php`, `welcome.blade.php`, `cases/index.blade.php`, `cases/show.blade.php` | Meta viewport belum memiliki `viewport-fit=cover` dan sticky bottom bar mobile belum memberi padding `env(safe-area-inset-bottom)`. | `mobile-native` §7 | **Diperbaiki** | Tambahkan `viewport-fit=cover` (tanpa mematikan zoom) dan `pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))]` pada sticky bar mobile. |
| A7 | **Sedang** | `resources/views/components/case-mobile-card.blade.php` | Risiko kata sangat panjang tanpa spasi memicu overflow di 320px (`break-ui`). | `break-ui` Phase 4 | **Diperbaiki** | Pakai `[overflow-wrap:anywhere]` pada judul kartu mobile `line-clamp-2` dan verifikasi di 320/360/390/768/1280px. |
| A8 | **Tinggi** | `resources/views/welcome.blade.php` (`320px`) | Playwright mendeteksi overflow horizontal **`scrollWidth=323 > innerWidth=320`** (header brand + `Masuk` + `Daftar`). | Playwright H19.2 | **Diperbaiki** | Rapatkan padding/gap header khusus `<640px` (`px-3 sm:px-6`, `gap-2 sm:gap-4`, `px-3/3.5 sm:px-4/5`) agar muat bersih di 320px dengan target sentuh tetap `>=44px`. |
| A9 | **Tinggi** | `resources/views/components/stat-card.blade.php` (`320/360/390/390x640`) | Playwright mendeteksi 3 tautan footer KPI `"Lihat →"` (`38x18px`), `"Cek →"` (`33x18px`), `"Inbox →"` (`41x18px`) di bawah target sentuh 44px. | Playwright H19.2 | **Diperbaiki** | Beri `min-h-[44px] min-w-[44px] -my-2 inline-flex items-center justify-end` agar area ketuk >=44px tanpa mempertebal tinggi kartu. |
| A10 | **Tinggi** | `resources/views/components/sidebar.blade.php` (`1280px`), `citation-chip.blade.php` | Playwright mendeteksi label grup sidebar `"Utama"` & `"Arsip & Acuan"` (`text-paper/45`) kontras **4.03:1 < 4.5:1 AA** di atas `#0C2129`; footer tooltip `text-paper/60` juga ditingkatkan. | Playwright H19.2 | **Diperbaiki** | Naikkan label grup sidebar ke `text-paper/70`, email pengguna ke `text-paper/75`, dan catatan kaki tooltip ke `text-paper/75`. |
| A11 | **Tinggi** | `resources/views/cases/show.blade.php`, `citation-chip.blade.php` (`320/360/390/390x640`) | Playwright mendeteksi tombol `"Lihat 7 tahap"` setinggi `36px` (`<44px`) dan chip sitasi inline (`[R3]`, `[R4]`, `[B1]`, `[B2]`, `[B3]`) berukuran `28x17px`. | Playwright H19.2 | **Diperbaiki** | Naikkan `"Lihat 7 tahap"` ke `min-h-[44px]`; untuk chip sitasi inline di dalam badan surat mono, tambahkan hit-area sentuh tak terlihat `before:-inset-x-2 before:-inset-y-3` (khusus mobile) tanpa merusak tinggi baris surat. |

---

## 2. Temuan yang DITOLAK (Melanggar Kunci Identitas)

| # | Saran dari Skill | Alasan Penolakan |
|---|---|---|
| R1 | Memasang `motion` (`motion.dev`) untuk animasi spring & exit (`emil-design-eng` §3) | **Ditolak:** melanggar Kunci Identitas — dilarang menambah library animasi baru; seluruh gerak wajib CSS + Alpine.js saja. |
| R2 | Mengganti modal/drawer/dropdown/toast Blade+Alpine dengan Radix / Base UI / Sonner (`pick-ui-library`) | **Ditolak:** melanggar Kunci Identitas — dilarang menambah library komponen baru. |
| R3 | Mengganti tipografi/palet ke tampilan minimalis sistem netral | **Ditolak:** melanggar Kunci Identitas — **Newsreader + IBM Plex Sans + IBM Plex Mono**, palet **ink teal + kuningan + kertas hangat**, dan segel kuningan adalah identitas inti HAKKU. |
| R4 | Menghapus/menyederhanakan informasi teknis (`Riwayat kerja AI`, kode issue, provider) demi estetika | **Ditolak:** melanggar Kunci Identitas & aturan lomba — panel `"Lihat detail teknis"` wajib tetap utuh dan dapat dibuka juri. |
| R5 | Menghapus animasi shimmer saat proses agen atau memakai `user-scalable=no` | **Ditolak:** shimmer skeleton loading diperbolehkan (`prefers-reduced-motion` mematikannya); `user-scalable=no` ditolak karena merusak aksesibilitas zoom. |

---

## 3. Catatan Perubahan (H19.3)

- `tailwind.config.js`: aktifkan `future.hoverOnlyWhenSupported: true` agar class hover Tailwind tidak menempel di perangkat sentuh (A5).
- `resources/css/app.css`: tambah `touch-action: manipulation`, `-webkit-tap-highlight-color: transparent`, `user-select: none` khusus `button, [role="button"]`, dan bungkus rule hover transform dalam `@media (hover: hover) and (pointer: fine)` (A3, A4, A5).
- `resources/views/components/modal.blade.php`: ganti `transition-all` menjadi `transition-transform transition-opacity` (A1).
- `resources/views/dashboard.blade.php`: ganti `transition-all` pada baris tenggat menjadi `transition-colors transition-transform` (A1).
- `resources/views/components/drawer.blade.php`: ganti `ease-in` exit menjadi `ease-hakku-exit` (A2).
- `resources/views/components/dropdown.blade.php`: ganti `ease-in` exit menjadi `ease-hakku-exit` `duration-120` (A2).
- `resources/views/layouts/app.blade.php`, `guest.blade.php`, `welcome.blade.php`: tambahkan `viewport-fit=cover` tanpa mematikan zoom (A6).
- `resources/views/cases/index.blade.php`, `cases/show.blade.php`: tambahkan `env(safe-area-inset-bottom, 0px)` pada sticky bottom bar mobile (A6).
- `resources/views/components/case-mobile-card.blade.php`: ubah judul kartu ke `[overflow-wrap:anywhere]` untuk mengamankan lebar 320px (A7).
- `resources/views/welcome.blade.php`: rapatkan jarak/padding header `<640px` untuk menghilangkan overflow 3px di 320px sambil menjaga tinggi sentuh `>=44px` (A8).
- `resources/views/components/stat-card.blade.php`: perluas hit area tautan aksi footer menjadi `min-h-[44px] min-w-[44px]` tanpa memperbesar tinggi visual kartu (A9).
- `resources/views/components/sidebar.blade.php`: naikkan `text-paper/45` → `text-paper/70` dan `text-paper/60` → `text-paper/75` agar kontras AA di atas permukaan ink `#0C2129` (A10).
- `resources/views/cases/show.blade.php`: naikkan tombol `"Lihat 7 tahap"` dari `min-h-[36px]` menjadi `min-h-[44px]` (A11).
- `resources/views/components/citation-chip.blade.php`: tambahkan hit area sentuh mobile `before:-inset-x-2 before:-inset-y-3`, atribut `data-inline-citation="true"`, dan naikkan catatan kaki tooltip ke `text-paper/75` (A10, A11).
- `e2e/visual.spec.ts`: perbaiki selector panel ink (`aside[class*="from-deep"], aside[class*="bg-deep"]` agar tidak salah mengaudit kartu terang `surface-l1`), kecualikan teks di dalam `.brass-seal` (latar emas radial-gradient), kecualikan `data-inline-citation="true"` (pengecualian inline WCAG 2.5.8 dengan hit-area `::before`), perketat locator modal persetujuan (`filter({ hasText: 'Konfirmasi sebelum mengirim' })`), dan uji `GET /logout` baik guest maupun login.

---

## 4. Keputusan Perubahan Tipografi (H19)

Ketentuan awal H19 mengunci **Bitter + Public Sans + Courier Prime**. Setelah audit desain dan pemeriksaan peramban nyata, tim memutuskan menggantinya menjadi:

- **Newsreader** (`font-display`) — judul halaman, judul seksi, dan angka display
- **IBM Plex Sans** (`font-sans`) — antarmuka, body, label, tombol, dan navigasi
- **IBM Plex Mono** (`font-mono`, `tabular-nums`) — badan surat, nomor kasus, tanggal, nominal rupiah, dan stempel

**Alasan:** meningkatkan keterbacaan label kecil pada lebar `320–390px` dan konsistensi angka tabular pada nominal rupiah.

Guard `docs/verifikasi/H16.sh`, `docs/verifikasi/H19.sh`, dan `.agents/skills/design-audit/OVERRIDES.md` disesuaikan untuk memeriksa fon baru (**bukan** untuk melonggarkan pemeriksaan). Palet ink teal + kuningan + kertas hangat, segel kuningan, metafora berkas perkara, glosarium H12, verifier, gerbang persetujuan, state machine, dan panel `"Lihat detail teknis"` tidak berubah.
