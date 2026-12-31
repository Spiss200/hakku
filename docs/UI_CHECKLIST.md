# UI Checklist Manual — HAKKU (H14)

> **Catatan penting:** Agent **tidak mengambil screenshot** dan **tidak mengklaim** telah memeriksa tampilan secara visual. Daftar periksa ini wajib diisi/diverifikasi oleh **manusia** pada peramban nyata.

## Ukuran Layar Wajib
- [ ] **320px** (ponsel kecil)
- [ ] **360px** (ponsel Android umum)
- [ ] **390px** (iPhone umum)
- [ ] **768px** (tablet potret)
- [ ] **1280px** (desktop standar)

## 1. Dashboard (`/dashboard`)
- [ ] Pada akun kosong, tampil ilustrasi berkas SVG + tombol **"Salin 3 kasus contoh"** dan **"Lapor masalah"**.
- [ ] Pada akun berisi data, grid bento 12 kolom terlihat seimbang di desktop: kartu **hero "Uang kembali"** ink gelap (angka kuningan besar + sparkline 8 minggu + pill tren), 3 tile kecil dengan garis aksen kiri, panel grafik 7 kolom, kolom **"Batas waktu terdekat"** 5 kolom.
- [ ] Di 320/360/390/768px bento jatuh rapi menjadi satu kolom tanpa overflow horizontal (`scrollWidth <= clientWidth`).
- [ ] Grafik batang: 3 gridline berlabel nilai, baseline tegas, sumbu-y **"Jumlah laporan"**, garis putus-putus **"rata-rata"**, label nilai di atas bar.
- [ ] Menyorot/menekan `Tab` ke setiap batang menampilkan tooltip jumlah berkas & total rupiah persis, dan ring fokus kuningan terlihat jelas.
- [ ] Item tenggat lewat menampilkan bar kiri merah **dan** teks `"(Sudah lewat)"` (tidak mengandalkan warna saja).

## 2. Daftar Masalah (`/kasus`)
- [ ] Di desktop (`>= 1024px`), tabel memakai kepadatan rapat (`density-compact`, kontrol 32px) dengan header `thead` lengket (sticky) dan angka nominal/tanggal sejajar (`tabular-nums`).
- [ ] Di ponsel (**320 / 360 / 390px**), setiap item tampil sebagai **kartu ResourceList** 5 baris:
  - [ ] Baris 1: ikon jenis berkas (20px) + judul masalah 15px semibold **maks. 2 baris** (`line-clamp-2`, bukan terpotong 1 baris).
  - [ ] Baris 2: nomor kasus (`IBM Plex Mono` 11px) · nama pihak.
  - [ ] Baris 3: rail progres mini 7 tahap + label `"Tahap {n} dari 7"`.
  - [ ] Baris 4: chip tenggat berikon jam (`"Lewat {n} hari"` / `"Sisa {n} hari"` + tanggal) dan teks `"(Sudah lewat)"` bila lewat.
  - [ ] Baris 5: nominal (`tabular-nums`, kiri) + **tombol aksi eksplisit** terlihat (`"Tinjau"`, `"Setujui"`, `"Lengkapi bukti"`, `"Buka"`) di kanan.
- [ ] Jarak antar kartu `12px`, seluruh target sentuh mobile `>= 44px`, nol overflow horizontal di 320/360/390px.
- [ ] Input pencarian & select memiliki `font-size >= 16px` di ponsel (tidak memicu auto-zoom iOS) dan tinggi sentuh `>= 44px`.

## 3. Detail Masalah (`/kasus/{caseNumber}`)
- [ ] Rail progres horizontal **7 tahap** tampil di atas; tahap aktif ditonjolkan dengan warna ink gelap & angka kuningan, tahap selesai bertanda centang hijau.
- [ ] Header menampilkan maksimal **2 badge** (status + tahap), judul Newsreader dengan letterpress halus, dan 1 tombol aksi utama.
- [ ] Pada surat yang lulus pemeriksaan, **segel kuningan** bundar tampil bersama `"Sudah dicek — aman dikirim"`.
- [ ] Di ponsel (`< 768px`), aksi utama menempel di bawah layar tanpa menutupi isi terakhir.
- [ ] Modal **Setujui & Kirim**: tombol kirim tetap nonaktif sampai checkbox *"Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim."* dicentang.
- [ ] Panel **"Lihat detail teknis"** tetap dapat dibuka dan menampilkan `Riwayat kerja AI`, versi surat, provider, serta kode pemeriksaan.

## 4. Halaman Auth & Landing (`/`, `/login`, `/register`, `/forgot-password`)
- [ ] **320px / 360px / 768px / 1280px**: tidak ada overflow horizontal pada landing maupun form auth.
- [ ] Desktop (`>= 1024px`): layout **dua panel** — kiri ink gelap (brand HAKKU, segel kuningan, kalimat nilai, 3 langkah), kanan kartu kertas untuk form.
- [ ] Mobile (`320/360/390px`): panel ink menjadi header ringkas di atas, form satu kolom rapi.
- [ ] Judul memakai font display Newsreader, label small-caps jelas, input tinggi `>= 46px` (`font-size >= 16px` di ponsel), tombol utama berwarna kuningan (`bg-brass2`).
- [ ] Semua label tetap Bahasa Indonesia (tanpa sisa label Inggris).
- [ ] Favicon SVG/PNG, `apple-touch-icon`, `manifest.webmanifest`, dan judul tab `{Halaman} — HAKKU` tampil benar di browser.

## 5. Jalur Keyboard, Aksesibilitas, Motion, & Konsistensi (H17.6)
- [ ] **Daftar kasus (`/kasus`)**: `Tab` menjangkau chip filter → pencarian → checkbox pilih → tautan judul kasus → tombol `Buka`/`Hapus`; `Space` memilih checkbox.
- [ ] **Kartu mobile**: `Tab` berpindah berurutan dari judul kartu (`<a>`) → checkbox (bila ada) → tombol aksi eksplisit (`Tinjau`/`Setujui`/`Lengkapi bukti`/`Buka`) → tombol `Hapus`.
- [ ] **Modal persetujuan**: fokus ring kuningan terlihat pada tombol `Setujui & Kirim`, checkbox izin wajib (`Space` mencentang), tombol `Batal`/`Kirim`, dan **`Esc`** menutup modal.
- [ ] **Panel detail teknis**: `<summary>` dapat dibuka/tutup dengan `Enter` atau `Space`.
- [ ] **Tooltip grafik (`/dashboard`)**: `Tab` memfokus setiap batang `<g tabindex="0">`, menampilkan tooltip jumlah & rupiah persis; `Enter`/`Space` mengunci pilihan.
- [ ] Navigasi sidebar 256px dengan gradien ink halus, pemisah antar kelompok (`Utama`, `Arsip & Acuan`), dan rail kuningan di kiri item aktif.
- [ ] Kontras teks AA pada semua permukaan (`L0` paper, `L1` kartu, `L2` inset, `L3` ink gelap).
- [ ] Saat `prefers-reduced-motion: reduce` aktif, seluruh batang grafik **tetap terlihat penuh** dan animasi mati seketika.
- [ ] Sparkline saat data nol/1 minggu menampilkan keadaan jujur (`"Belum ada tren"` / `"Belum ada tren pembanding"`), bukan lonjakan palsu.
- [ ] Tidak ada permintaan jaringan ke CDN font/CSS/JS eksternal pada tab Network DevTools.
- [ ] Footer & halaman `/korpus` tetap menampilkan disclaimer ringkasan aturan & bukan nasihat hukum.

## 6. Pemeriksaan Motion, Kedalaman, & Skeleton Proses Agen (HOTFIX-2.UI)
- [ ] **Koreografi masuk `/dashboard`**: hero ink muncul pertama, diikuti 3 tile KPI (stagger `60ms`), panel grafik (`240ms`), daftar tenggat (`300ms`), dan panel teknis (`360ms`) — selesai `< 700ms`.
- [ ] **Count-up KPI & hero**: angka bergerak `0 → nilai akhir` dalam `600ms` dengan `tabular-nums` tanpa goyang dan mendarat tepat pada nominal Rupiah asli; saat `prefers-reduced-motion` aktif langsung menampilkan nilai akhir.
- [ ] **Sparkline & batang grafik**: garis sparkline tergambar `700ms` + titik ujung berdenyut sekali (`>= 2` minggu); batang grafik naik `2px` dan lebih terang saat hover/fokus `Tab`, tooltip muncul halus `120ms`.
- [ ] **Segel kuningan & rail 7 tahap**: segel "ditekan" (`scale 1.12→1`, rotasi `-10deg→-6deg`, hover `-4deg`); rail tahap selesai terisi berurutan (`70ms`), cincin tahap aktif berdenyut **2 siklus lalu berhenti**.
- [ ] **Micro-interaction**: tombol utama angkat `1px` + shadow kuningan + `active: scale .98`; rail kiri sidebar tumbuh saat hover/aktif; ring fokus input melebar `120ms` & label small-caps naik halus.
- [ ] **Skeleton proses agen (`/kasus/{caseNumber}`)**: menekan `"Susun surat bantuan"` menampilkan skeleton berbentuk surat dengan shimmer halus + teks jujur (`"Menyusun surat…"`, `"Memeriksa kutipan…"`), tanpa persentase palsu. Saat `prefers-reduced-motion`, shimmer diam tetapi skeleton tetap tampil.
- [ ] **Modal & toast**: modal fade backdrop `180ms` + panel `scale .96→1` `240ms` (`Esc` menutup, fokus tetap terperangkap); toast masuk dari bawah `240ms` dengan progress hairline auto-dismiss (non-error/non-undo).
- [ ] **Kedalaman & auth ambient**: shadow dua lapis & inner top hairline halus terasa di kartu L1; panel ink login/register/landing memiliki vignette + drift ambient lambat `20s` (diam saat `prefers-reduced-motion`).

## 7. Pemeriksaan Perbaikan Bug & Poles Mobile–Desktop (H18)
- [ ] **`GET /logout` & halaman error bertema (`403/404/405/419/422/429/500/503`)**: membuka `/logout` langsung via GET me-redirect ke `/login` (tidak 405, sesi tetap aktif); halaman `404`/`405` bertema HAKKU tanpa teks debug Symfony.
- [ ] **Sumbu label jelas**: di `/kasus`, kartu mobile, dan detail kasus, sumbu 7 tahap berlabel **`Status berkas`** dan sumbu eskalasi berlabel **`Jalur eskalasi`** (kasus selesai menampilkan `"Selesai pada jalur: {kanal}"`).
- [ ] **Grafik responsif (`<640px` vs `>=640px`)**: di 320/360/390px tampil grafik batang **horizontal** dengan nama tahap lengkap & petunjuk *"Ketuk batang untuk melihat total rupiah"*; di `>=640px` tetap vertikal.
- [ ] **Daftar `/kasus`**: chips status 1 baris horizontal scroll ber-fade; `"Jenis masalah"` & `"Urutkan"` tersembunyi di tombol **`Filter`** (popover desktop / bottom sheet mobile + badge jumlah filter aktif); **`Hapus`** berada di menu `⋯` dengan konfirmasi (bukan sejajar CTA utama); hanya ada **satu** CTA `"Lapor masalah"` per ukuran layar.
- [ ] **Dashboard `/dashboard`**: bawah kartu hero `"Uang kembali"` 2 kolom bersih; sparkline bergradasi kuningan tipis (tetap jujur `"belum ada tren pembanding"` bila `< 2` minggu); badge tenggat 1 baris + tanggal di sampingnya; KPI mobile 2 kolom (`Sedang berjalan` + `Batas ≤ 3 hari`) lalu `Surat siap kirim` penuh dengan **progress ring SVG**; preview 1–2 baris `"Riwayat kerja AI terbaru"` beserta waktu nyata.
- [ ] **Detail kasus (`/kasus/{caseNumber}`)**: 5 kartu menu (grid 2 kolom desktop, 1 kolom mobile) berikon garis `stroke 1.6` + badge data nyata; `"Lihat detail teknis"` tampil lebih kalem/sekunder tapi tetap bisa dibuka; stepper tidak terpotong `"N..."`.
- [ ] **Landing, login, sidebar drawer, footer**: landing punya 1 kartu pratinjau di above-the-fold + navbar sticky frosted + garis vertikal penghubung `1→2→3`; login ringkas di viewport pendek `<700px` tinggi, toggle lihat sandi di 4 halaman auth, tombol `"Isi akun demo"` mengisi `demo@hakku.test`; sidebar drawer mobile slide-in + backdrop blur; footer 1 baris + ikon `ⓘ` yang bisa dibuka.

## 8. Pemeriksaan Peramban Nyata & Audit Desain (H19)
- [ ] **Skill auditor & overrides**: `.agents/skills/design-audit/` terpasang berdampingan dengan `hakku-ui`, dibatasi `.agents/skills/design-audit/OVERRIDES.md`, dan hasil audit tertulis di `docs/DESIGN_AUDIT.md`.
- [ ] **Playwright Chromium nyata (`npm run test:e2e`)**: LULUS pada 5 halaman (`welcome`, `login`, `dashboard`, `cases/index`, `cases/show`) di lebar **320, 360, 390, 768, 1280** dan viewport pendek **390x640** tanpa overflow horizontal, elipsis label status/tenggat, overlap interaktif, target sentuh `<44px` (`<=390px`), atau kontras ink `<AA`.
- [ ] **Screenshot 30 berkas**: tersimpan di `docs/screenshots/{halaman}-{lebar}.png` untuk tinjauan manusia akhir.
- [ ] **Platform mobile & transisi eksplisit**: `viewport-fit=cover` + `env(safe-area-inset-bottom)` aktif (zoom tetap bebas), `touch-action: manipulation`, hover transform terbungkus `@media (hover: hover) and (pointer: fine)`, tanpa `transition-all` atau `ease-in` exit.

## 9. Provenans Hukum, Tautan Sumber & Surat Siap Cetak (H20)
- [ ] **Panel provenans (`<x-source-panel>`)**: menekan chip `[R..]` di surat atau baris aturan di `/korpus` dan `/` membuka panel berisi nomor pasal, teks lengkap dengan sorotan `<mark>` kuningan lembut (kontras AA+), badge **`Kutipan resmi`** / **`Ringkasan internal`**, tombol **`Salin kutipan`**, dan 3 tautan resmi bernama instansi (`target="_blank" rel="noopener noreferrer"`, ikon tautan luar, `aria-label` memuat `(tab baru)`, target sentuh `>=44px` di ponsel).
- [ ] **SLA & tanggal**: seluruh tangga eskalasi membedakan **`hari kerja`** vs **`hari kalender`** (BPSK = `21 hari kerja`, POJK 20 hari kerja diberi penjelasan kewajiban PUJK bukan tenggat OJK); detail kasus menampilkan `Tanggal transaksi` dan `Tanggal pengaduan` terpisah.
- [ ] **Surat siap cetak (`/kasus/{caseNumber}/surat/{version}/cetak`)**: membuka pratinjau cetak A4 dengan URL sumber dicetak sebagai teks biasa (bukan tautan aktif), ruang tinjauan kosong (`Nama`, `Tanda tangan`, `Tanggal`) + *"Draf ini belum ditinjau oleh penasihat hukum berlisensi."*, tanpa cap/stempel/klaim pengesahan lembaga, serta tombol **`Cetak / unduh surat`**.

## 10. Topbar Sticky Saat Scroll (H21)
- [ ] **scroll 1400px**: topbar tetap di atas pada 320/390/1280; anchor mendarat di bawah topbar (`scroll-padding-top: calc(var(--topbar-h) + 16px)`).
- [ ] **Bayangan halus & tinggi tetap**: saat `window.scrollY > 8`, kelas `.topbar-scrolled` menampilkan bayangan tanpa mengubah tinggi header; dihormati `prefers-reduced-motion`.
- [ ] **Urutan lapisan**: `topbar (z-40) < drawer/overlay mobile (z-50) < modal (z-[60]) < toast (z-[70])`.

## 11. Brand Kit, Dropdown Notifikasi & Robot Kosong (H23)
- [ ] **Brand kit**: mark oktagon transparan (`public/images/brand/hakku-mark.png`, turunan `192/180/32/16`, `favicon.ico` 16+32+48), `hakku-logo-wide.png`, dan `og.png` (`1200x630`); monogram "H" di sidebar, guest layout, dan kop cetak diganti `<img alt="Logo HakKu">` tanpa mengubah tinggi sidebar/topbar (`69/65px`).
- [ ] **Dropdown notifikasi**: tombol lonceng (`data-notif-toggle="true"`) membuka panel `absolute` (`data-notif-panel="true"`, `z-50`, rata kanan, aman `>=12px` di `320/390`) berisi item nyata milik pengguna (`approval`, `escalate_ready`, tenggat `<=3 hari`/lewat), titik terracotta hanya bila `count > 0`, tutup via `Escape`/klik luar/klik item, fokus kembali ke lonceng.
- [ ] **Keadaan kosong**: menampilkan komponen `<x-notif-robot />` SVG line-art tinta `#0C2129` + aksen kuningan (`<=96px`), kedip/lambai/senyum halus (`prefers-reduced-motion` statis penuh), dan pesan *"Semua tenang. Tidak ada yang menunggu keputusanmu."*
