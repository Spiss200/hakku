# HAKKU — Agen Pendamping Hak Konsumen

> **Disclaimer Penting:** HAKKU adalah **prototipe lomba** menggunakan **data dummy** sepenuhnya (jangan memasukkan data pribadi asli). Teks aturan di dalam `rulepacks/*.json` (`"text_is_summary": true`) merupakan **ringkasan internal**, bukan kutipan verbatim undang-undang/peraturan. Pengiriman surat dan balasan penerima berjalan di **sandbox simulasi**. Aplikasi ini bersifat pendamping administratif dan **bukan nasihat hukum**.

---

## 1. Deskripsi Produk & Masalah yang Diselesaikan

Konsumen di Indonesia sering menghadapi sengketa sehari-hari — barang e-commerce rusak tanpa refund, saldo QRIS/transfer gagal namun terdebet, perpanjangan langganan otomatis tanpa pemberitahuan, hingga penolakan klaim garansi resmi. Banyak keluhan berhenti di tengah jalan karena konsumen bingung bukti apa yang wajib disiapkan, dasar hak apa yang relevan, bagaimana menyusun surat pengaduan yang rapi, dan kapan harus naik tahap eskalasi.

**HAKKU** hadir sebagai agen pendamping administratif *human-in-the-loop* (HITL) yang:
- Memandu pengumpulan bukti wajib berdasarkan jenis sengketa.
- Menyamarkan data sensitif (nomor kartu, rekening/VA, NIK, OTP) sebelum masuk ke draf.
- Menyusun draf surat pengaduan Bahasa Indonesia berbasis korpus aturan internal (tanpa mengarang pasal).
- Memverifikasi setiap klaim secara independen **di luar agen** sebelum menampilkan verdict jujur (`LOLOS` / `DITOLAK`).
- **Tidak pernah** mengirim surat secara otomatis — pengiriman wajib disetujui manusia lewat checkbox pernyataan eksplisit.

---

## 2. Fitur Utama

- **Agen Terstruktur (`HakKuAgent`) dengan 9 Tools** (`app/Agents/Tools/`):
  `parse_evidence`, `mask_sensitive`, `classify_dispute`, `load_rule_pack`, `check_required_proofs`, `draft_complaint`, `verify_citations`, `schedule_deadline`, dan `send_via_user`. Semua langkah tercatat rapi dalam `dispute_cases.tool_log` (durasi, status, provider, ringkasan) dengan batas `max_steps` dan anggaran latensi ≤ 30 detik.
- **Provider LLM Fleksibel + 3 Penjaga Thinking** (`app/Services/AI/`):
  Mendukung `fallback` (deterministik tanpa jaringan — default dev/demo aman), `ollama` (`qwen3:4b`), dan `api` (OpenAI-compatible). Dilengkapi 3 penjaga thinking wajib: `think: false`, akhiran `/no_think` pada system prompt, serta pembersihan tag `<think>...</think>` termasuk `</think>` penutup tanpa pembuka.
- **Verifier Independen di Luar Agen** (`app/Services/Verification/VerifierService.php`):
  Menghitung ulang dari database dan korpus `rulepacks/`, tidak mempercayai flag `is_verified` buatan agen. Menjalankan 7 pemeriksaan wajib: `citation_exists`, `evidence_ref_exists`, `claim_has_source`, `sensitive_masked`, `thinking_clean`, `required_proofs`, dan `pack_match`. Verdict terikat ke `complaint_id`, `version`, dan SHA-256 `content_hash`.
- **Gerbang Persetujuan Manusia (HITL)**:
  Modal konfirmasi wajib mencentang *"AI menyusun, saya yang menyetujui dan mengirim."* sebelum tombol kirim aktif. Penjaga HITL ditegakkan di lapisan HTTP **dan** service (`OutboxService::assertReadyToSend`). Mengedit draf otomatis membatalkan verdict lama dan mewajibkan verifikasi ulang.
- **Tangga Eskalasi & Scheduler SLA**:
  Status kasus mengikuti state machine eksplisit (`need_evidence → drafting → approval → sent → escalate_ready → won/lost`). Transisi ilegal ditolak HTTP `422`. Scheduler per jam (`Asia/Jakarta`) memindai kasus `sent` yang lewat SLA lalu menyiapkan draf tahap berikut tanpa mengirim otomatis.
- **Sandbox Penerima (`/inbox`) & Privasi Bukti**:
  Mencatat surat keluar simulasi untuk kanal `merchant`, `platform`, `bank`, `ojk`, `bpsk`, dan `laps` lengkap dengan simulasi balasan (`dana kembali` / `ditolak`). Berkas bukti disimpan privat di `storage/app/private` dengan nama ter-hash dan otorisasi pemilik (`403` untuk pengguna lain).
- **UI Kertas Hangat Tanpa CDN Runtime**:
  Tailwind CSS v3 + Alpine.js + font self-host (`Fraunces`, `Plus Jakarta Sans`, `JetBrains Mono`), 15 komponen Blade, grafik SVG lokal, drawer detail, chip kutipan `R..`/`B..` ramah keyboard, serta toast + urungkan (*soft delete*).

---

## 3. Arsitektur & Alur Sistem

```mermaid
flowchart LR
    A["Intake Kasus & Bukti<br/>(storage/app/private)"] --> B["HakKuAgent (9 Tools)<br/>parse, mask, classify, draft"]
    B --> C["LLM Provider<br/>fallback | ollama | api<br/>(+3 penjaga thinking)"]
    C --> D["VerifierService Independen<br/>(7 cek + SHA-256 hash)"]
    D -->|"DITOLAK / Bukti Kurang"| B
    D -->|"LOLOS"| E{"Gerbang Persetujuan Manusia<br/>(Checkbox + HITL Service)"}
    E -->|"Tolak / Edit"| B
    E -->|"Setujui & Kirim"| F["Outbox Sandbox<br/>(merchant/platform/bank/ojk/bpsk/laps)"]
    F --> G{"Balasan / SLA Lewat<br/>(Simulasi & Scheduler)"}
    G -->|"Dana Kembali"| H["Status: won<br/>(Dana Pulih Tercatat)"]
    G -->|"Ditolak / Overdue"| I["escalate_ready<br/>(Siapkan Draf Tahap Berikut)"]
    I --> D
```

---

## 4. Stack & Versi

Sumber langsung dari `composer.json`, `composer.lock`, `package.json`, dan lingkungan uji:

| Komponen | Versi Constraint (`composer.json`/`package.json`) | Versi Teruji di Mesin Dev |
|---|---|---|
| PHP | `^8.3` *(lihat catatan lock di bawah)* | `8.5.4` |
| Laravel Framework | `^13.17` | Laravel 13 |
| Laravel Breeze | `^2.4` (Blade + Alpine) | Breeze 2.x |
| Laravel Tinker | `^3.0` | Tinker 3.x |
| PHPUnit | `^12.5.12` | PHPUnit 12 |
| PostgreSQL | Docker `postgres:16` | PostgreSQL 16 (port `5434`) |
| Tailwind CSS | `^3.1.0` (PostCSS) | Tailwind v3 |
| Alpine.js | `^3.4.2` | Alpine 3.x |
| Vite / laravel-vite-plugin | `^8.0.0` / `^3.1` | Vite `8.4.4` |
| Font self-host (`@fontsource`) | `fraunces ^5.3.2`, `plus-jakarta-sans ^5.3.1`, `jetbrains-mono ^5.3.1` | Bundled via Vite |
| Node.js / npm | — | `v22.24.0` / `10.9.9` |
| Composer | — | `2.9.5` |
| Docker / Docker Compose | — | `29.10.2` / `v5.4.0` |

> **Catatan `composer.lock`:** Meskipun `composer.json` mencantumkan `"php": "^8.3"`, beberapa paket `symfony/*` 8.x yang terkunci di `composer.lock` membutuhkan **PHP >= 8.4.1**. Gunakan PHP 8.4 atau 8.5 saat menjalankan `composer install` dari lock file ini.

---

## 5. Prasyarat

- **OS**: Linux, macOS, atau Windows dengan WSL2.
- **PHP**: >= `8.4.1` (diuji di `8.5.4`) beserta ekstensi:
  `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `intl`, `json`, `mbstring`, `openssl`, `pcntl`, `pcre`, `pdo`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `session`, `tokenizer`, `xml`, `zip`.
- **Composer**: 2.x
- **Node.js & npm**: Node 20+ / 22+ dan npm 10+
- **Docker & Docker Compose**: untuk menjalankan PostgreSQL 16 lokal (port `5434`).

---

## 6. Cara Menjalankan dari Nol

```bash
# 1. Clone repo dan pindah ke branch kerja
git clone https://github.com/Spiss200/hakku.git
cd hakku
git checkout feat/core-hakku

# 2. Pasang dependensi PHP & frontend (tanpa CDN runtime)
composer install
npm install

# 3. Siapkan file environment & APP_KEY
cp .env.example .env
php artisan key:generate
# Set password DB dev sesuai docker-compose.yml (hakku-postgres)
sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=secret/' .env

# 4. Nyalakan PostgreSQL 16 via Docker (port 5434)
docker compose up -d

# 5. Migrasi skema & isi korpus + akun/kasus demo
php artisan migrate --seed

# 6. Bangun aset Vite (CSS, JS, font self-host)
npm run build

# 7. Jalankan server aplikasi lokal
php artisan serve
```

Buka **`http://127.0.0.1:8000`**, lalu login memakai akun demo pada Bagian 8.

### Perintah CLI Demo & Verifikasi Cepat

```bash
# Uji provider LLM aktif (tanpa Ollama lokal, default fallback)
php artisan hakku:llm-ping --provider=fallback

# Jalankan siklus HakKuAgent untuk satu kasus
php artisan hakku:run HK-2026-0001 --fresh

# Verifikasi independen terhadap draf tertentu
php artisan hakku:verify HK-2026-0001 --draft-version=1

# Simulasi balasan sandbox (ok = dana kembali, no = ditolak)
php artisan hakku:reply HK-2026-0002 ok

# Majukan waktu demo & pindai deadline lewat SLA (Asia/Jakarta)
php artisan hakku:fast-forward HK-2026-0002 12
php artisan hakku:scan-deadline

# Jalankan seluruh test & skrip verifikasi H1–H11
bash docs/verifikasi/RUN_ALL.sh

# Jalankan test terhadap PostgreSQL terisolasi (JANGAN pakai DB dev `hakku`)
DB_CONNECTION=pgsql DB_DATABASE=hakku_test DB_HOST=127.0.0.1 DB_PORT=5434 \
  DB_USERNAME=hakku DB_PASSWORD=secret php artisan test
```

> Untuk panduan deploy produksi ke VPS/PaaS (tanpa Ollama), lihat [`docs/DEPLOY.md`](docs/DEPLOY.md).

---

## 7. Variabel Lingkungan

Salin dari `.env.example` — **jangan pernah** menaruh rahasia asli di git.

| Variabel | Fungsi | Default (`.env.example`) | Rahasia? |
|---|---|---|---|
| `APP_NAME` | Nama aplikasi | `HAKKU` | Tidak |
| `APP_ENV` | Lingkungan (`local`/`production`) | `local` | Tidak |
| `APP_KEY` | Kunci enkripsi aplikasi (`artisan key:generate`) | *(kosong)* | **Ya** |
| `APP_DEBUG` | Mode debug (wajib `false` di produksi) | `true` | Tidak |
| `APP_URL` | URL publik aplikasi | `http://localhost:8000` | Tidak |
| `APP_TIMEZONE` | Zona waktu perhitungan SLA/deadline | `Asia/Jakarta` | Tidak |
| `DB_CONNECTION` | Driver database | `pgsql` | Tidak |
| `DB_HOST` | Host database | `127.0.0.1` | Tidak |
| `DB_PORT` | Port database | `5434` | Tidak |
| `DB_DATABASE` | Nama database dev | `hakku` | Tidak |
| `DB_USERNAME` | User database | `hakku` | Tidak |
| `DB_PASSWORD` | Password database (dev compose: `secret`) | *(kosong)* | **Ya** |
| `QUEUE_CONNECTION` | Backend queue worker | `database` | Tidak |
| `SESSION_DRIVER` | Backend sesi pengguna | `database` | Tidak |
| `CACHE_STORE` | Backend cache | `database` | Tidak |
| `LLM_PROVIDER` | Mode LLM: `fallback` \| `ollama` \| `api` | `fallback` | Tidak |
| `OLLAMA_HOST` | URL server Ollama GPU | `http://127.0.0.1:11434` | Tidak |
| `OLLAMA_MODEL` | Model Ollama (hasil benchmark tim) | `qwen3:4b` | Tidak |
| `OLLAMA_NUM_CTX` | Ukuran konteks Ollama | `2048` | Tidak |
| `OLLAMA_TEMPERATURE` | Temperatur generasi Ollama | `0.3` | Tidak |
| `OLLAMA_THINK` | Wajib `false` (penjaga thinking #1) | `false` | Tidak |
| `OLLAMA_TIMEOUT` | Timeout HTTP Ollama (detik) | `25` | Tidak |
| `OLLAMA_RETRY` | Jumlah retry 5xx/koneksi Ollama | `1` | Tidak |
| `HAKKU_API_BASE_URL` | Base URL API OpenAI-compatible | *(kosong)* | Tidak |
| `HAKKU_API_KEY` | API key provider eksternal | *(kosong)* | **Ya** |
| `HAKKU_API_MODEL` | Nama model pada provider API | *(kosong)* | Tidak |
| `HAKKU_API_TEMPERATURE` | Temperatur API eksternal | `0.3` | Tidak |
| `HAKKU_API_TIMEOUT` | Timeout HTTP API eksternal (detik) | `25` | Tidak |
| `HAKKU_API_RETRY` | Jumlah retry 5xx/koneksi API | `1` | Tidak |
| `HAKKU_TIMEOUT` | Timeout global LLM (detik) | `25` | Tidak |
| `HAKKU_LLM_RETRY` | Default retry global LLM | `1` | Tidak |
| `HAKKU_LATENCY_BUDGET_SECONDS` | Batas anggaran latensi 1 siklus agen | `30` | Tidak |
| `HAKKU_AGENT_MAX_STEPS` | Batas langkah loop `HakKuAgent` | `12` | Tidak |
| `HAKKU_SLA_DEFAULT_DAYS` | SLA fallback jika korpus tidak memuat | `7` | Tidak |

### Kapan Memakai Tiap `LLM_PROVIDER`
- **`fallback`** *(default aman)*: dipakai pada mesin dev tanpa GPU, CI/CD, dan deploy evaluasi juri tanpa API key. Berjalan 100% deterministik tanpa jaringan dari template + `RulePackService`, tetap lolos verifier.
- **`ollama`**: dipakai ketika tersedia mesin GPU dengan Ollama menjalankan `qwen3:4b` (mis. lewat `OLLAMA_HOST` LAN rekan). Wajib menjaga 3 penjaga thinking agar latensi ≤ 30 detik.
- **`api`**: opsi deploy produksi bila tersedia kredensial endpoint OpenAI-compatible (`HAKKU_API_BASE_URL`, `HAKKU_API_KEY`, `HAKKU_API_MODEL`). Jika API gagal/timeout, `LlmManager` otomatis jatuh ke `fallback`.

---

## 8. Akun Demo & Daftar 8 Kasus Dummy

Untuk juri dan penguji, aplikasi menyediakan akun demo bawaan hasil `php artisan migrate --seed`:

- **Email**: `demo@hakku.test`
- **Password**: `password`

Seluruh nama merchant, nomor pesanan, rekening, dan kronologi di bawah adalah **data fiktif/dummy**:

| No. Kasus | Judul Ringkas | Kategori | Status | Tahap Aktif | `facts.step` | Nominal (Rp) |
|---|---|---|---|---|---|---|
| `HK-2026-0001` | Refund laptop fiktif rusak saat tiba di tujuan | `refund_ecommerce` | `approval` | `merchant` | — | 4.250.000 |
| `HK-2026-0002` | Saldo terdebet ganda saat bayar QRIS kedai kopi | `failed_debit` | `sent` | `bank` | `1` | 145.000 |
| `HK-2026-0003` | Auto-renew aplikasi produktivitas tanpa notifikasi | `auto_renew_subscription` | `drafting` | `merchant` | — | 299.000 |
| `HK-2026-0004` | Klaim garansi kulkas ditolak dengan alasan tidak jelas | `warranty_claim` | `escalate_ready` | `platform` | `2` | 3.100.000 |
| `HK-2026-0005` | Pesanan sepatu belum dikirim melewati estimasi | `refund_ecommerce` | `need_evidence` | `merchant` | — | 680.000 |
| `HK-2026-0006` | Transfer antarbank gagal tapi dana terpotong | `failed_debit` | `won` | `bank` | `1` | 1.250.000 |
| `HK-2026-0007` | Penolakan refund layanan streaming pasca trial | `auto_renew_subscription` | `lost` | `platform` | `2` | 119.000 |
| `HK-2026-0008` | Claim garansi headphone nirkabel baterai drop | `warranty_claim` | `need_evidence` | `merchant` | — | 890.000 |

---

## 9. Lisensi, Atribusi & Deklarasi Penggunaan AI

- **Lisensi**: Dirilis di bawah lisensi [MIT](LICENSE).
- **Atribusi**:
  - Framework & komponen: Laravel, Laravel Breeze, Tailwind CSS, Alpine.js, Vite, PostgreSQL, PHPUnit.
  - Tipografi self-host via npm: `@fontsource/newsreader`, `@fontsource/ibm-plex-sans`, `@fontsource/ibm-plex-mono`.
  - Rujukan publik regulasi perlindungan konsumen Indonesia (disimpan statis di `rulepacks/*.json` beserta provenans per aturan di [`docs/LEGAL_SOURCES.md`](docs/LEGAL_SOURCES.md)):
    - **UU No. 8 Tahun 1999** tentang Perlindungan Konsumen (Pasal 4, 18, 19, 23, 25, 26, 45, 55) — `peraturan.go.id`, JDIH BPK, JDIH Kemendag.
    - **PP No. 80 Tahun 2019** tentang PMSE (Pasal 53, 69, 71) — `peraturan.go.id`, JDIH BPK, JDIH Kemendag.
    - **POJK No. 22 Tahun 2023** tentang Pelindungan Konsumen dan Masyarakat di Sektor Jasa Keuangan (Pasal 70, 75, 82, 96) — OJK (Salinan & FAQ resmi), JDIH BPK.
    - **PBI No. 23/6/PBI/2021** tentang Penyedia Jasa Pembayaran (Pasal 199) — Bank Indonesia, JDIH BPK.
  - Aturan yang teks verbatimnya cocok di 3 sumber resmi berlabel **Kutipan resmi** (`is_verbatim=true`); aturan yang belum terverifikasi verbatim di 3 sumber tetap berlabel **Ringkasan internal** (`is_verbatim=false`). Sinkronisasi produksi yang idempoten: `php artisan hakku:sync-rulepacks`.
  - **Acknowledgments**: Logo dibuat dengan bantuan AI dan disunting tim. Terima kasih kepada pengelola JDIH pemerintah RI (`peraturan.go.id`, JDIH BPK, JDIH Kemendag, OJK, Bank Indonesia) atas akses publik dokumen peraturan, serta seluruh pengembang pustaka open-source di atas.
- **Deklarasi Penggunaan AI**:
  - **Saat pengembangan**: Asisten AI coding digunakan untuk membantu perancangan arsitektur modular, penulisan kode boilerplate Laravel/Blade/Tailwind, penyusunan test otomatis (unit/feature/E2E), skrip verifikasi, serta dokumentasi. Seluruh perubahan ditinjau, diuji, dan diverifikasi oleh tim pengembang melalui `php artisan test` dan `docs/verifikasi/RUN_ALL.sh`.
  - **Saat runtime aplikasi**: HAKKU mendukung LLM (`qwen3:4b` via Ollama atau endpoint API OpenAI-compatible) maupun mode deterministik `fallback` hanya untuk membantu penyusunan draf surat. Keputusan verifikasi berada pada `VerifierService` deterministik di luar agen, dan **keputusan kirim 100% berada pada pengguna manusia** melalui gerbang persetujuan eksplisit.
