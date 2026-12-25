# HANDOFF — HAKKU

Dokumen sumber kebenaran (*single source of truth*) untuk pengembangan **HAKKU**, aplikasi agen pendamping hak konsumen berbasis Laravel 13 + Breeze (Blade) + Tailwind + Alpine + PostgreSQL 16.

---

## 1. Status & Branch

- **Repo**: `Spiss200/hakku`
- **Branch kerja**: `feat/core-hakku` (dibuat dari `main` @ `30447a7`)
- **Tag titik aman**: `pra-hakku` (`30447a7`)
- **Task selesai**: `H0`–`H7`, `H9`, `H9.1`, `H10`, `H11`, `H12` (Poles bahasa manusia, tampilan sederhana, & onboarding akun baru)
- **Task berikutnya**: Tidak ada task kode tersisa (review visual manusia & merge `feat/core-hakku` → `main`)
- **Deadline**: Submit 5 Jan, kode dikunci 6 Jan 23:59

---

## 2. Lingkungan Nyata (jangan berasumsi)

- OS: Linux (bukan Windows)
- PHP: `8.5.4` (constraint `composer.json`: `^8.3`)
- Composer: `2.9.5`
- Laravel: `^13.17` + Breeze `^2.4` (Blade) + Alpine `^3.4.2` + Tailwind + Vite `^8.0.0`
- Node / npm: `v22.24.0` / `10.9.9`
- Database runtime (dev): PostgreSQL 16 via Docker di `127.0.0.1:5434`, db/user `hakku` (JANGAN di-refresh oleh test)
- Database test: SQLite `:memory:` (default `phpunit.xml`) **atau** PostgreSQL `hakku_test` (`DB_CONNECTION=pgsql DB_DATABASE=hakku_test DB_HOST=127.0.0.1 DB_PORT=5434 DB_USERNAME=hakku DB_PASSWORD=secret php artisan test`)
- Timezone aplikasi: `APP_TIMEZONE=Asia/Jakarta` (`config/app.php`) agar deadline SLA sesuai tanggal lokal WIB

---

## 3. Konfigurasi LLM (FINAL hasil benchmark tim)

JANGAN diubah tanpa izin tim:

- `LLM_PROVIDER=ollama|api|fallback`
- `OLLAMA_MODEL=qwen3:4b` (8b terbukti OOM / tumpah ke CPU di kedua laptop)
- `OLLAMA_HOST` = LAN rekan (GPU) atau `http://127.0.0.1:11434`
- `OLLAMA_NUM_CTX=2048`, `temperature=0.3`
- **3 Penjaga Thinking (WAJIB):**
  1. Kirim `think: false` pada setiap request.
  2. Akhiri setiap system prompt dengan `/no_think`.
  3. Strip `<think>...</think>` dari respons sebelum disimpan atau ditampilkan.
- **Anggaran latensi**: 1 siklus agen ≤ 30 detik.

Semua default konfigurasi disimpan di `config/hakku.php` (kanonik di `config('hakku.llm.*')`, dengan alias top-level untuk kompatibilitas `RUN_ALL.sh`).
Diagnosa cepat provider LLM:
- `php artisan hakku:llm-ping` (menguji provider aktif)
- `php artisan hakku:llm-ping --provider=ollama` / `--provider=api` / `--provider=fallback`
- Mengembalikan exit non-0 jika host gagal, respons kosong, atau terdeteksi kebocoran tag `<think>`.
- **Catatan mesin dev**: mesin dev tidak menjalankan LLM lokal (RAM `5.7GiB`, Ollama lokal dinonaktifkan permanen). Dev lokal memakai `LLM_PROVIDER=fallback`. Uji live hanya melalui `OLLAMA_HOST` GPU rekan atau provider `api`.
- Arsitektur: `LlmProvider` interface, `LlmResult` DTO readonly, `ThinkingGuard` (termasuk strip `</think>` penutup tanpa pembuka), `LlmManager` (rantai fallback `utama -> api (bila terkonfigurasi) -> fallback` + 1x perbaikan JSON + cek anggaran latensi), serta driver `OllamaDriver`, `ApiDriver`, dan `FallbackDriver`.

---

## 4. Aturan Keras (Hard Rules)

1. Kerjakan **SATU task**, berhenti, lapor format 5 poin, tunggu review. Jangan maraton tanpa izin.
2. `php artisan test` **wajib hijau** tiap task. Tempel angka asli, jangan mengarang.
3. **DILARANG** merge/push ke `main` (tugas manusia). Commit per task: `feat(Hx): ...`.
4. Jangan commit `.env`, `vendor`, `node_modules`, atau model AI.
5. **Data dummy saja.** Jangan meminta/menulis data pribadi asli.
6. **Tanpa CDN runtime.** Alpine/Tailwind/font harus via npm atau self-host.
7. Jangan sentuh: `app/Http/Controllers/Auth/*`, `routes/auth.php`, dan volume di `docker-compose.yml`.
8. Jangan hapus migration yang sudah jalan. Perubahan skema = migration baru additive.
9. Tidak mengambil screenshot. Gantinya tinggalkan skrip verifikasi di `docs/verifikasi/Hx.{sql,sh,php}`.
10. Gagal 2 percobaan → berhenti, lapor error mentah. Jangan diam-diam memotong fitur.

---

## 5. Design System (Token Warna & Tipografi)

Jangan improvisasi warna di luar token berikut:

```
paper    #F6F1E6 · paper2   #EFE7D6 · card     #FFFDF6 · card2    #FBF7EC
ink      #152830 · ink2     #3D5560 · ink3     #6B7F88 · line     #D8CDB6 · line2 #E7DECB
deep     #0C2129 · deep2    #123642 · deep3    #1B4A56
brass    #A97E22 · brass2   #D9B45B · brass3   #F0D48A · brassInk #2A1F08
emerald  #177E5B · red      #C0392B · indigo   #2F54C9 · amber    #B26A05 · plum  #8E4585
```

- Font: `Fraunces` (display), `Plus Jakarta Sans` (body), `JetBrains Mono` (kutipan/log/nominal).
- Karakter: kertas hangat + sidebar ink-teal + aksen kuningan; radius 14px, border tipis, shadow lembut; drawer kanan; badge status; toast+undo; scrollbar kustom.
- Aksesibilitas & responsif: kontras AA, `focus-visible`, `prefers-reduced-motion`, responsif `360/768/1280` tanpa overflow.
- Copy Bahasa Indonesia manusiawi. Dilarang lorem ipsum.

---

## 6. Roadmap Task (H0–H11)

| Task | Judul | Status | Bukti |
|---|---|---|---|
| **H0** | Fondasi (`feat/core-hakku`, `pra-hakku`, `HANDOFF.md`, `config/hakku.php`, `RUN_ALL.sh`, pointer) | **Done** | `docs/verifikasi/RUN_ALL.sh` |
| **H1** | Skema (`dispute_cases`, `evidence`, `rule_packs`, `complaints`, `approvals`, `escalations`) | **Done** | `docs/verifikasi/H1.sql` |
| **H2** | Korpus `rulepacks/*.json`, `RulePackService`, seeder demo (1 user + 8 kasus) | **Done** | `docs/verifikasi/H2.php` |
| **H3** | Provider LLM (`Ollama`/`Api`/`Fallback`) + 3 penjaga thinking | **Done** | `docs/verifikasi/H3.sh` |
| **H4** | `HakKuAgent` loop plan→tool→observe (≥7 langkah, ≤30 detik) | **Done** | `docs/verifikasi/H4.php` |
| **H5** | Verifier di luar agen + uji negatif kutipan palsu | **Done** | `docs/verifikasi/H5.php` |
| **H6** | HTTP, Policy kepemilikan, state machine | **Done** | `docs/verifikasi/H6.php` |
| **H7** | UI Blade sesuai Design System + interaksi Alpine | **Done** | `docs/verifikasi/H7.sh` |
| **H8** | Gerbang persetujuan manusia (checkbox wajib, versi draf) | Pending | `docs/verifikasi/H8.php` |
| **H9** | Sandbox inbox penerima + balasan simulasi + scheduler SLA | **Done** | `docs/verifikasi/H9.php` |
| **H10** | Feature/unit test lengkap & `RUN_ALL.sh` H1–H10 | **Done** | `docs/verifikasi/H10.sh` |
| **H11** | README 9 bagian, `.env.example`, mode/akun demo, catatan deploy API | **Done** | `docs/verifikasi/H11.sh` |
| **H12** | Poles bahasa manusia, tampilan sederhana, tanggal `id`, onboarding akun baru | **Done** | `docs/verifikasi/H12.sh` |

---

## 7. Catatan SLA, Korpus Aturan & Simulasi Waktu (H3.0)

- **SLA realistis** pada `rulepacks/*.json` (`sla_days` level pack = SLA tahap pertama):
  - `refund-ecommerce`: merchant 7, platform 14, bpsk 30
  - `transaksi-gagal-terdebet`: bank 10, ojk 20, laps 60
  - `langganan-auto-renew`: merchant 7, platform 14, bpsk 30
  - `garansi-ditolak`: merchant 7, platform 14, bpsk 30
- **Teks aturan adalah RINGKASAN**: tiap rule pack menandai `"text_is_summary": true`. Isi aturan **bukan kutipan verbatim** pasal undang-undang; verifier memvalidasi terhadap korpus internal `rulepacks/`. Aplikasi HAKKU bukan nasihat hukum.
- **Simulasi waktu demo**: gunakan `php artisan hakku:fast-forward {case_number} {hari}` untuk memundurkan `deadline_at` dan `sla_due_at` kasus agar alur eskalasi bisa didemokan tanpa menunggu berhari-hari.

---

## 8. HakKuAgent, CLI `hakku:run`, dan Format `tool_log` (H4)

- **Menjalankan siklus agen**:
  - `php artisan hakku:run HK-2026-0001` (lanjutkan / tambah versi draf baru)
  - `php artisan hakku:run HK-2026-0001 --fresh` (reset `tool_log` sebelum run baru; nomor versi draf tetap naik agar riwayat tidak dobel)
- **9 Tools terdaftar di `ToolRegistry`**: `parse_evidence`, `mask_sensitive`, `classify_dispute`, `load_rule_pack`, `check_required_proofs`, `draft_complaint`, `verify_citations`, `schedule_deadline`, `send_via_user`.
- **Invarian keras**: agen **tidak pernah** membuat/mengubah record `approvals`; `send_via_user` selalu menolak pengiriman jika belum ada approval manusia (`approved` + `consent_checked = true`) untuk versi draf tersebut.
- **Format baku `dispute_cases.tool_log`** (siap dirender UI pada H7):
  ```json
  {
    "step": 1,
    "tool": "parse_evidence",
    "args_ringkas": "case=HK-2026-0001",
    "hasil_ringkas": "3 bukti diurai dan dikunci ke label B1..B3",
    "ms": 2,
    "ok": true,
    "provider": "internal"
  }
  ```

---

## 9. Verifier Independen, `hakku:verify`, dan Kode Issue (H5)

- **Menjalankan verifikasi mandiri (di luar agen)**:
  - `php artisan hakku:verify HK-2026-0001` (verifikasi versi draf terbaru)
  - `php artisan hakku:verify HK-2026-0001 --draft-version=2` (verifikasi versi tertentu; memakai `--draft-version` agar tidak bentrok dengan flag global Symfony `--version`)
  - Exit code `0` bila `LOLOS`, `1` bila ditemukan `blocker`.
- **Prinsip**: `VerifierService` menghitung ulang langsung dari DB + `RulePackService`, tidak pernah mempercayai flag `is_verified` dari agen. Verdict terikat ke `complaint_id`, `version`, dan `content_hash` (SHA-256); mengedit draf otomatis membatalkan verdict lama.
- **Daftar kode issue (`severity: blocker|warning`)**:
  - `citation_exists` — kutipan `R..` tidak ada di korpus rule pack kasus.
  - `evidence_ref_exists` — rujukan bukti `B..` tidak ada pada bukti milik kasus.
  - `claim_has_source` — klaim nominal, nomor pesanan/referensi, atau tanggal tidak didukung nilai klaim/fakta/bukti.
  - `sensitive_masked` — nomor kartu/rekening/VA/NIK/OTP telanjang muncul di subject/body draf.
  - `thinking_clean` — bocoran tag `<think>`/`</think>` atau preamble penalaran internal LLM.
  - `required_proofs` — jenis bukti wajib rule pack belum terpenuhi.
  - `pack_match` — rule pack tidak ditemukan atau tidak cocok dengan kategori kasus.

---

## 10. UI Design System, Komponen Blade & Build (H7)

- **Jalur CSS**: Tailwind **v3** via PostCSS (`tailwind.config.js` + `postcss.config.js`) + Alpine.js bawaan Breeze. **Tanpa CDN runtime.**
- **Font self-host** via npm (`resources/js/app.js`): `@fontsource/fraunces`, `@fontsource/plus-jakarta-sans`, `@fontsource/jetbrains-mono`.
- **Cara build**: `npm run build` (menghasilkan `public/build/manifest.json` + aset CSS/JS/font lokal).
- **15 Komponen Blade** (`resources/views/components/`): `sidebar`, `topbar`, `stat-card`, `badge-status`, `chip-filter`, `table-row`, `drawer`, `letter`, `citation-chip`, `evidence-card`, `agent-log`, `escalation-ladder`, `toast`, `modal`, `empty-state`.
- **Keamanan render**: 0 penggunaan `{!! !!}` pada `resources/`; komponen `letter` memisahkan token `[R..]` / `[B..]` di PHP lalu merender teks ter-escape `{{ $token }}` + `<x-citation-chip>`.
- **Gerbang persetujuan**: modal `approve-modal` mewajibkan centang `"AI menyusun, saya yang menyetujui dan mengirim."` (tombol kirim disabled sampai dicentang); edit draf menaikkan versi dan membatalkan verdict lama.

---

## 11. Sandbox Penerima, Simulasi Balasan & Scheduler SLA (H9)

- **Tabel & Service**: `outbox_messages` (`OutboxMessage`) + `App\Services\Sandbox\OutboxService` untuk kanal `merchant`, `platform`, `bank`, `ojk`, `bpsk`, `laps` (semua bertanda `is_simulated = true`).
- **Halaman `/inbox`**: menampilkan filter chip per kanal, status balasan (`Menunggu Balasan` / `Dana Kembali (Simulasi)` / `Ditolak (Simulasi)`), SLA jatuh tempo (WIB), dan tombol aksi simulasi balasan untuk pemilik kasus.
- **CLI demo cepat**:
  - `php artisan hakku:reply HK-2026-0002 ok` — simulasi **dana kembali** (status `won`, catat nominal pulih, deadline selesai).
  - `php artisan hakku:reply HK-2026-0002 no` — simulasi **ditolak** (status `escalate_ready`, siapkan tahap & draf berikut tanpa mengirim).
  - `php artisan hakku:scan-deadline` — pindai manual kasus `sent` yang lewat SLA (`Asia/Jakarta`), idempoten, menyiapkan draf tahap berikut tanpa mengirim. Tambahkan `--queue` untuk memasukkannya ke database queue.
- **Scheduler**: `ScanOverdueDeadlinesJob` terjadwal **per jam** (`routes/console.php`, timezone `Asia/Jakarta`, `withoutOverlapping()`).
- **Invarian HITL**: baik `simulateReply('no')` maupun `scanOverdueDeadlines` **tidak pernah** membuat approval dan **tidak pernah** mengirim surat otomatis.
- **Perbaikan Gerbang Persetujuan Eskalasi (`H9.1`)**:
  - Keputusan desain: memperluas `approve()` (dan `reject()`) agar menerima status **`approval` DAN `escalate_ready`** (bukan menambah transisi `escalate_ready → approval`) agar status **Siap Eskalasi** tetap jelas sampai manusia menyetujui & mengirim draf tahap berikut.
  - Peta transisi terbaru `CaseStateMachine::TRANSITIONS`:
    - `need_evidence` → `['drafting']`
    - `drafting` → `['need_evidence', 'approval']`
    - `approval` → `['drafting', 'sent']`
    - `sent` → `['escalate_ready', 'won', 'lost']`
    - `escalate_ready` → `['drafting', 'sent', 'won', 'lost']`
    - `won` / `lost` → `[]`
  - Setiap pengiriman tahap baru (`performSend`) menaikkan `facts.step`, mereset `deadline_at` sesuai SLA tahap aktif (`Asia/Jakarta`), memperbarui baris `escalations` pada level yang benar, dan mencatat `outbox_messages` baru (`is_simulated = true`).
  - Eskalasi manual (`escalate()`) hanya boleh dari status `sent`, sehingga tidak ada anak tangga ladder yang bisa dilompati.

---

## 12. Pengerasan Uji, Sumber `step`, & Penjaga HITL Service (H10)

- **Sumber kebenaran tunggal `step`**: tabel `dispute_cases` **tidak memiliki** kolom `step`. Penghitung anak tangga eskalasi resmi disimpan di **`dispute_cases.facts['step']`** (diperbarui oleh `DisputeCaseController::performSend`). Tidak ada duplikasi kolom. *(Catatan: `escalations.level` mencatat urutan baris eskalasi, dan `tool_log[].step` mencatat urutan langkah loop agen.)*
- **Lokasi penjaga HITL lapisan service**: `App\Services\Sandbox\OutboxService::assertReadyToSend()` — dipanggil langsung di awal `OutboxService::recordSent()` dan `DisputeCaseController::performSend()`. Jalur mana pun (HTTP, job, CLI) wajib tertahan (`InvalidTransitionException` HTTP `422`) bila verdict versi tersebut belum LOLOS (`VerifierService::hasPassingVerdict`) atau belum ada record `approvals` manusia (`decision = 'approved'`, `consent_checked = true`).
- **Higienitas repo & `RUN_ALL.sh`**:
  - `docs/verifikasi/RUN_ALL.sh` kini menjalankan seluruh `H1`–`H10`; `H1.sql` otomatis dijalankan terhadap **`hakku_test`** bila PostgreSQL & `psql` tersedia, atau `LEWATI` dengan pesan eksplisit bila tidak tersedia.
  - `docs/verifikasi/H10.sh` memverifikasi 0 CDN runtime, 0 `{!! !!}`, 0 rahasia ter-commit, kelengkapan seluruh 19 kunci `config/hakku.php` di `.env.example`, dan `npm run build` sukses.

---

## 13. Finalisasi Siap Dinilai & Sisa Pekerjaan Non-Kode (H11)

- **Utang kecil (`H11.0`)**: `DisputeCaseSeeder` kini menginisialisasi `facts['step']` untuk seluruh kasus seed terkirim/eskalasi/selesai (`HK-2026-0002`: 1, `HK-2026-0004`: 2, `HK-2026-0006`: 1, `HK-2026-0007`: 2). Diuji oleh `tests/Feature/SeedConsistencyTest.php`.
- **Dokumentasi & Lisensi**: `README.md` (9 bagian + diagram Mermaid + disclaimer), `LICENSE` (MIT), `docs/DEPLOY.md`, dan `.env.example` bersih (`APP_KEY=` kosong).
- **Artefak Deploy**: `Dockerfile` (multi-stage Node 22 + Composer 2 + PHP `8.4-cli-alpine` sesuai lockfile `symfony/* >= 8.4.1`, tanpa Ollama), `.dockerignore`, `docker-compose.prod.yml` (`postgres`, `app`, `queue`, `scheduler`, default `LLM_PROVIDER=fallback`). `docker-compose.yml` dev tidak disentuh.
- **Sisa pekerjaan NON-KODE (dikerjakan manusia sebelum submit 5 Jan / kunci 6 Jan 23:59)**:
  1. Rekam **video demo** one-take (90 detik–3 menit) menampilkan alur intake → agen → verifier → approval checkbox → sandbox kirim → balasan/eskalasi → won.
  2. Finalisasi **proposal / makalah** lomba (latar belakang, arsitektur, evaluasi latensi, deklarasi AI).
  3. Desain **poster / slide presentasi** lomba.
  4. **Poles bahasa & uji visual manusia** pada ukuran layar `360px`, `768px`, dan `1280px`.
  5. Opsional: merge `feat/core-hakku` → `main` oleh manusia setelah review final, dan deploy ke VPS/PaaS mengikuti `docs/DEPLOY.md`.

---

## 14. Glosarium Bahasa Manusia & Onboarding Akun Baru (H12)

Seluruh UI, flash message, validasi FormRequest (`lang/id/`), dan format tanggal (`Carbon::setLocale('id')` + `translatedFormat`) memakai istilah ramah konsumen berikut sebagai acuan tim:

| Istilah Teknis Lama | Istilah Resmi UI (H12) |
|---|---|
| `VERDICT: LOLOS` | `Sudah dicek — aman dikirim` |
| `VERDICT: DITOLAK / BLOCKER` | `Belum bisa dikirim — ada yang perlu diperbaiki` |
| `Verifier` / `Verifikasi Ulang` | `Pemeriksaan` / `Cek ulang` |
| `LOLOS VERIFIER` (statistik) | `Surat siap kirim` |
| `Draf v1` | `Surat pengaduan` + label `versi 1` |
| `TANGGA ESKALASI & SLA` | `Jalur pengaduan & batas waktu` |
| `SLA s.d. <tanggal>` | `Balasan ditunggu sampai <tanggal>` |
| `merchant`/`platform`/`bank`/`ojk`/`bpsk`/`laps` | `Penjual` / `Platform` / `Bank` / `OJK` / `BPSK` / `LAPS SJK` |
| `Menunggu Setuju` | `Perlu persetujuanmu` |
| `Penyusunan Draf` | `Sedang menyusun surat` |
| `Perlu Bukti` | `Bukti belum lengkap` |
| `Siap Eskalasi` | `Siap naik tingkat` |
| `Selesai (Menang)` / `Ditutup (Kalah)` | `Selesai — dana kembali` / `Ditutup — tidak berhasil` |
| `Jalankan Agen` | `Susun surat bantuan` |
| `Log Agen` / `tool_log` | `Riwayat kerja AI` (di dalam panel lipat `Lihat detail teknis`) |
| `Nominal Klaim` | `Jumlah uang yang diminta` |
| `Kutipan / Isi Teks Bukti` | `Isi bukti (tempel teksnya)` |
| `Ajukan Kasus` / `Daftar Kasus Sengketa` | `Lapor masalah` / `Masalah saya` |
| `Inbox Terkirim` / `Korpus Aturan` | `Surat terkirim` / `Dasar hukum` |
| `Dana Pulih` / `Kasus Aktif` | `Uang kembali` / `Sedang berjalan` |
| Checkbox persetujuan wajib | `"Saya sudah membaca surat ini. AI yang menyusun, saya yang menyetujui dan mengirim."` |
| Penjelasan chip kutipan | `"R = dasar hukum, B = bukti kamu."` |

- **Akun baru**: saat dashboard kosong, tampil empty state ramah dengan tombol **"Salin 3 kasus contoh"** (`POST /kasus/contoh`, terisolasi hanya ke akun pengguna yang sedang login).
- **Detail teknis tidak dihapus**: kode issue pemeriksaan, `tool_log` (`Riwayat kerja AI`), versi surat, dan provider penyusun disimpan rapi dalam panel lipat `Lihat detail teknis` (default tertutup).

---

## 15. Perbaikan Review PR #1 — Integritas Consent & Verifikasi Anti Hijau-Palsu (H12.2)

- **Pemisahan sumber persetujuan (`approvals.source`)**: migration additive `2026_12_25_190000_add_source_to_approvals_table.php` menambah enum `source` (`human` | `sample`, default `human`, indexed). `OutboxService::assertReadyToSend()`, `SendViaUserTool`, dan `DisputeCaseController::show()` hanya menerima `source = 'human'`.
- **Onboarding atomik & idempoten**: `POST /kasus/contoh` dibatasi `throttle:5,1`; `seedSamples()` berjalan dalam `DB::transaction()` dengan `lockForUpdate()` pada baris `users`, menolak salin ulang bila contoh sudah ada, menggunakan `pg_advisory_xact_lock` untuk penomoran kasus di PostgreSQL, membuat `Escalation` `bank`, dan menyimpan fixture `Approval` (`source='sample'`, `consent_checked=false`) + `OutboxMessage` langsung tanpa melewati `recordSent()`.
- **Agregat & tampilan jujur**: `dashboard()` mengecualikan kasus `facts.is_sample=true` dari `"Uang kembali"` (menampilkannya terpisah dengan label `(contoh)`); `cases/show.blade.php` memprioritaskan indeks ladder untuk label tahap tampilan tanpa mengubah penghitung kirim `facts['step']`; `escalation-ladder` hanya menulis `"Balasan ditunggu sampai"` untuk eskalasi `sent`; penanda teks `"(Sudah lewat)"` dikembalikan di dashboard dan inbox.
- **Anti hijau-palsu & higienitas**: `docs/verifikasi/H12.sh` hanya menghapus ekspresi `$case->tool_log` (bukan seluruh baris) dan memeriksa exit code `grep` (`>= 2` selalu gagal); `docs/verifikasi/H12_FIX.sh` menjalankan uji negatif otomatis (dan dipanggil dari `RUN_ALL.sh`); `docs/verifikasi/H10.sh` menambah pola `gsk_`; `lang/id/validation.php` dilengkapi `uploaded`, `array`, `required_with`, serta atribut FormRequest.
- Rincian seluruh 11 temuan ada di **`docs/REVIEW_NOTES.md`**.

---

## 16. Catatan Penting Saat H0

- Saat H0 dibuat, terdapat **file untracked pra-eksisting** dari pekerjaan skema/model (`app/Models/{Approval,Complaint,DisputeCase,Escalation,Evidence,RulePack}.php` dan 6 file migration `2026_12_21_074321`–`074326`). File tersebut **tidak disentuh dan tidak di-commit di H0** agar di-review khusus pada task **H1**.
- Pada `package.json`, tercatat `@tailwindcss/vite: ^4.0.0` sekaligus `tailwindcss: ^3.1.0` (bawaan Breeze). Saat mengerjakan H7 nanti, pastikan satu jalur konfigurasi Tailwind yang aktif (saat ini `tailwind.config.js` + `postcss.config.js`).
