# OVERRIDES — Kunci Identitas HAKKU (Audit-Only)

Skill di direktori `.agents/skills/design-audit/` berasal dari [`github.com/emilkowalski/skills`](https://github.com/emilkowalski/skills) (lisensi MIT).  
Di proyek **HAKKU**, skill ini dipasang **khusus sebagai AUDITOR untuk mengkritik**, **bukan** untuk mendesain ulang atau mengganti identitas visual.

## KUNCI IDENTITAS (WAJIB — TIDAK BOLEH DILANGGAR)
1. **Tipografi TETAP (keputusan tim H19, menggantikan Bitter + Public Sans + Courier Prime)**:
   - Judul / angka display: **Newsreader** (`font-display`)
   - UI / body / label / tombol / navigasi: **IBM Plex Sans** (`font-sans`)
   - Badan surat / nomor kasus / tanggal / nominal / stempel: **IBM Plex Mono** (`font-mono`, `tabular-nums`)
   - *Alasan keputusan*: keterbacaan label kecil pada `320–390px` dan konsistensi angka tabular pada nominal rupiah.
   - Guard `H16.sh` dan `H19.sh` diperbarui untuk memeriksa fon baru ini (bukan melonggarkan pemeriksaan). Dilarang mengganti ke font generik (Fraunces / Plus Jakarta Sans / JetBrains Mono / Caveat).
2. **Palet TETAP**:
   - Ink teal (`#0C2129`, `#123642`, `#1B4A56`)
   - Kuningan (`#A97E22`, `#D9B45B`, `#F0D48A`, `#2A1F08`)
   - Kertas hangat (`#F6F1E6`, `#EFE7D6`, `#FFFDF6`, `#FBF7EC`)
   - Segel kuningan (`<x-brass-seal />`) TETAP sebagai marka utama.
3. **Metafora & Bahasa TETAP**:
   - Metafora **"berkas perkara di kertas"** TETAP.
   - Glosarium bahasa manusia **H12** TETAP.
   - Logika **verifier independen**, **gerbang consent**, **state machine**, dan panel **"Lihat detail teknis"** TIDAK BOLEH DIUBAH.
4. **Teknologi TETAP**:
   - **Tailwind v3 (PostCSS) + Alpine.js + CSS saja**.
   - **Dilarang**: library komponen baru, library animasi baru (Motion/GSAP/dll.), CDN runtime, `{!! !!}` pada konten pengguna.

## Aturan Penolakan Temuan Audit
Jika saran dari `emil-design-eng`, `break-ui`, atau `mobile-native` bertentangan dengan Kunci Identitas di atas (mis. meminta memasang Motion/Radix/Base UI/Sonner, mengganti font/palet, menghapus segel kuningan, atau menyembunyikan informasi teknis), **TOLAK** temuan tersebut dan catat alasannya di `docs/DESIGN_AUDIT.md`.
