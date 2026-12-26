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
- [ ] Di desktop (`>= 768px`), tabel rapi dengan angka nominal & tanggal sejajar (`tabular-nums`).
- [ ] Di ponsel (`320/360/390px`), tabel berganti menjadi tumpukan kartu yang mudah dibaca + tombol lengket bawah **"Lapor masalah baru"**.
- [ ] Input pencarian & select memiliki `font-size >= 16px` di ponsel (tidak memicu auto-zoom iOS) dan tinggi sentuh `>= 44px`.

## 3. Detail Masalah (`/kasus/{caseNumber}`)
- [ ] Rail progres horizontal **7 tahap** tampil di atas; tahap aktif ditonjolkan dengan warna ink gelap & angka kuningan, tahap selesai bertanda centang hijau.
- [ ] Header menampilkan maksimal **2 badge** (status + tahap), judul Fraunces dengan letterpress halus, dan 1 tombol aksi utama.
- [ ] Pada surat yang lulus pemeriksaan, **segel kuningan** bundar tampil bersama `"Sudah dicek — aman dikirim"`.
- [ ] Di ponsel (`< 768px`), aksi utama menempel di bawah layar tanpa menutupi isi terakhir.
- [ ] Modal **Setujui & Kirim**: tombol kirim tetap nonaktif sampai checkbox *"Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim."* dicentang.
- [ ] Panel **"Lihat detail teknis"** tetap dapat dibuka dan menampilkan `Riwayat kerja AI`, versi surat, provider, serta kode pemeriksaan.

## 4. Halaman Auth & Landing (`/`, `/login`, `/register`, `/forgot-password`)
- [ ] **320px / 360px / 768px / 1280px**: tidak ada overflow horizontal pada landing maupun form auth.
- [ ] Desktop (`>= 1024px`): layout **dua panel** — kiri ink gelap (brand HAKKU, segel kuningan, kalimat nilai, 3 langkah), kanan kartu kertas untuk form.
- [ ] Mobile (`320/360/390px`): panel ink menjadi header ringkas di atas, form satu kolom rapi.
- [ ] Judul memakai font display Fraunces, label small-caps jelas, input tinggi `>= 46px` (`font-size >= 16px` di ponsel), tombol utama berwarna kuningan (`bg-brass2`).
- [ ] Semua label tetap Bahasa Indonesia (tanpa sisa label Inggris).

## 5. Aksesibilitas, Motion, & Konsistensi
- [ ] Navigasi sidebar 256px dengan gradien ink halus, pemisah antar kelompok (`Utama`, `Arsip & Acuan`), dan rail kuningan di kiri item aktif.
- [ ] Kontras teks AA pada semua permukaan (`L0` paper, `L1` kartu, `L2` inset, `L3` ink gelap).
- [ ] Saat `prefers-reduced-motion: reduce` aktif, seluruh batang grafik **tetap terlihat penuh** dan animasi mati seketika.
- [ ] Sparkline saat data nol/1 minggu menampilkan keadaan jujur (`"Belum ada tren"` / `"Belum ada tren pembanding"`), bukan lonjakan palsu.
- [ ] Tidak ada permintaan jaringan ke CDN font/CSS/JS eksternal pada tab Network DevTools.
- [ ] Footer & halaman `/korpus` tetap menampilkan disclaimer ringkasan aturan & bukan nasihat hukum.
