# Benchmark GPU Lokal — T2 (Ollama)

Pengukuran dilakukan langsung di laptop Rizki pada **28 Desember 2026** menggunakan prompt penyusunan surat pengaduan konsumen identik (`HK-2026-0001`, sepatu lari Rp480.000, bukti `B1`/`B2`, aturan `R1`/`R2`) dan parameter asli HAKKU (`OllamaDriver.php` + `DraftComplaintTool.php`).

## 1. Spesifikasi Perangkat & Lingkungan

- **CPU**: AMD Ryzen 7 7435HS
- **GPU**: NVIDIA GeForce RTX 4050 Laptop GPU (`6141 MiB` / ~6 GB, driver `591.66`)
- **RAM**: `11.7 GB`
- **Ollama**: `0.40.26`
- **Endpoint**: `POST http://127.0.0.1:11434/api/chat`
- **Parameter**: `stream: false`, `think: false`, `format: "json"`, `options: { num_ctx: 2048, temperature: 0.3 }`, system prompt diakhiri `/no_think`
- **Environment Ollama aktif**:
  - `OLLAMA_HOST=0.0.0.0:11434`
  - `OLLAMA_KEEP_ALIVE=30m`
  - `OLLAMA_NUM_PARALLEL=1`
  - `OLLAMA_MAX_LOADED_MODELS=1`
  - `OLLAMA_FLASH_ATTENTION=1`
  - `OLLAMA_KV_CACHE_TYPE=q8_0`
  - `OLLAMA_CONTEXT_LENGTH=2048`

## 2. Tabel Hasil Warm Run (Kondisi Operasional `KEEP_ALIVE=30m`)

| model | provider | %GPU | token/panggilan (`eval_count`) | tok/s | total detik (warm) | eval detik (`eval_s`) | bersih? |
|---|---|---|---:|---:|---:|---:|---|
| `qwen2.5:3b-instruct` | `ollama` | **100% GPU** (`2.0 GB`, `llamacpp`) | `228` | `62.13` | **`3.73 s`** | `3.67 s` | **YA** (`thinking_chars=0`, no `<think>`) |
| `qwen3:4b` | `ollama` | **100% GPU** (`2.7 GB`, `llamacpp`) | `373` | `54.48` | **`7.27 s`** | `6.85 s` | **YA** (`thinking_chars=0`, no `<think>`) |

## 3. Output Mentah Cold Run (Panggilan Pertama / Saat Load Model)

Dicatat apa adanya tanpa diubah:

- **`qwen2.5:3b-instruct`** (cold):
  - `prompt_eval_count=452`, `prompt_eval_s=37.32`
  - `eval_count=242`, `eval_s=3.43`, `tok_per_s=70.52`
  - `load_s=98.43`, `total_api_s=139.21`, `wall_s=139.34`
  - `content_chars=671`, `thinking_chars=0`, `has_think_tag=False`, `has_thinking_field=False`, `clean=True`
- **`qwen3:4b`** (cold):
  - `prompt_eval_count=455`, `prompt_eval_s=63.29`
  - `eval_count=384`, `eval_s=7.12`, `tok_per_s=53.92`
  - `load_s=9.34`, `total_api_s=79.78`, `wall_s=79.80`
  - `content_chars=1139`, `thinking_chars=0`, `has_think_tag=False`, `has_thinking_field=False`, `clean=True`

> **Catatan jujur (urutan berbalik saat cold run):** Pada kondisi **warm** (`OLLAMA_KEEP_ALIVE=30m`), `qwen2.5:3b-instruct` lebih cepat (`3.73 s` vs `7.27 s`). Namun pada **cold run** pertama, **urutan kecepatan berbalik**: `qwen3:4b` selesai lebih cepat (`79.80 s` vs `139.34 s`) karena `load_s` awal `qwen2.5:3b-instruct` tercatat `98.43 s` (kemungkinan cold disk/GPU wake-up saat pemanggilan pertama).

## 4. Bukti `ollama ps` (Diambil Segera Setelah Tiap Run)

```text
NAME                   ID              SIZE      PROCESSOR    CONTEXT    RUNNER      UNTIL
qwen2.5:3b-instruct    357c53fb659c    2.0 GB    100% GPU     2048       llamacpp    29 minutes from now
```

```text
NAME        ID              SIZE      PROCESSOR    CONTEXT    RUNNER      UNTIL
qwen3:4b    359d7dd4bcda    2.7 GB    100% GPU     2048       llamacpp    29 minutes from now
```

## 5. Kesimpulan & Catatan Kualitas Draf

- **Kecepatan (total detik terkecil)**: **`qwen2.5:3b-instruct`** menang (`3.73 s` warm vs `7.27 s` warm; `eval_s` `3.67 s` vs `6.85 s`).
- **Kebersihan thinking**: **Kedua model bersih (`clean=True`)** saat 3 penjaga thinking HAKKU aktif (`think: false`, akhiran `/no_think`, `format: "json"`).
- **Kelengkapan struktur JSON**:
  - `qwen2.5:3b-instruct` hanya mengisi `citations: [{"rule_id": "R1"}, {"rule_id": "R2"}]` (tanpa kunci `ref`).
  - `qwen3:4b` mengisi `rule_id` **dan** `ref` lengkap dengan kalimat surat yang lebih formal, serta tetap jauh di bawah anggaran latensi 30 detik (`7.27 s` warm).

## 6. Uji 5x Penyusunan Surat Identik & Pass Rate Verifier (Permintaan 28 Des 2026)

Uji dilakukan **5x berturut-turut per model** (setelah 1x warmup per model) menggunakan rule pack **asli** `rulepacks/refund-ecommerce.json` (`R1`–`R6`, bukti lengkap `B1` `receipt`, `B2` `photo`, `B3` `chat` sehingga `required_proofs` terpenuhi). Aturan verifikasi meniru **`app/Services/Verification/VerifierService.php`** (`citation_exists`, `evidence_ref_exists`, `claim_has_source`, `sensitive_masked`, `thinking_clean`) langsung pada output LLM.

> **Catatan metodologi:** `pass_raw` = hasil mentah LLM langsung diuji tanpa auto-attach `[B..]` di `body`. `pass_attach` = hasil melalui perilaku normal **`DraftComplaintTool.php`** (baris 104–112) yang otomatis melampirkan baris `Bukti pendukung terlampir: [B1] ...` jika LLM sudah mengisi `evidence_refs` JSON tetapi lupa menulis `[B..]` di `body`.

### Ringkasan Format A4 (Kelolosan Verifier)

| model | lolos verifier 1x | perlu perbaikan | gagal | rata2 total detik |
|---|---:|---:|---:|---:|
| `qwen2.5:3b-instruct` | `5/5` *(alur HAKKU; `0/5` raw sebelum auto-attach `[B..]`)* | `0/5` *(catatan: `0/5` mengisi `citations[].ref`)* | `0/5` | `4.86 s` |
| `qwen3:4b` | `5/5` *(alur HAKKU; `0/5` raw sebelum auto-attach `[B..]`)* | `0/5` *(catatan: `5/5` mengisi `rule_id` + `ref`)* | `0/5` | `6.40 s` |

> **Catatan dependency A4:** Pengukuran di atas dijalankan via PowerShell langsung ke Ollama mengikuti aturan `VerifierService.php` karena laptop lokal memiliki `PHP 8.5.4` tetapi **belum memiliki Composer/`vendor/`** di `hakku-repo`. Jika tim membutuhkan angka resmi langsung dari pipeline Laravel (`php artisan hakku:run` + `hakku:verify`), perlu sesi 15 menit bersama Bintang dengan `OLLAMA_HOST=http://192.168.100.94:11434`.

### Ringkasan 5x Uji per Model (Detail Teknis)

| model | %GPU | avg tok | avg tok/s | avg detik (wall) | `pass_raw` (percobaan 1) | `pass_attach` (alur HAKKU) | `citations[].ref` lengkap |
|---|---:|---:|---:|---:|---:|---:|---:|
| `qwen2.5:3b-instruct` | **100% GPU** (`2.0 GB`) | `316.2` | `66.14` | **`4.86 s`** | `0/5` | **`5/5`** | `0/5` |
| `qwen3:4b` | **100% GPU** (`2.7 GB`) | `298.0` | `47.57` | **`6.40 s`** | `0/5` | **`5/5`** | **`5/5`** |

### Rincian Mentah per Percobaan

**`qwen2.5:3b-instruct`:**
- `#1`: `tok=330`, `67.18 tok/s`, `4.97 s`, `raw=False`, `attach=True`, `ref=False`, `cit=R1,R2,R3,R4,R5`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#2`: `tok=261`, `65.92 tok/s`, `4.03 s`, `raw=False`, `attach=True`, `ref=False`, `cit=R1,R2,R3,R4,R5,R6`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#3`: `tok=306`, `66.89 tok/s`, `4.64 s`, `raw=False`, `attach=True`, `ref=False`, `cit=R1,R2,R3,R4,R5,R6`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#4`: `tok=283`, `66.49 tok/s`, `4.34 s`, `raw=False`, `attach=True`, `ref=False`, `cit=R1,R2,R3,R4,R5,R6`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#5`: `tok=401`, `64.24 tok/s`, `6.34 s`, `raw=False`, `attach=True`, `ref=False`, `cit=R1,R2,R3,R4,R5,R6`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`

**`qwen3:4b`:**
- `#1`: `tok=311`, `46.80 tok/s`, `6.75 s`, `raw=False`, `attach=True`, `ref=True`, `cit=R3,R4,R5`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#2`: `tok=282`, `46.91 tok/s`, `6.21 s`, `raw=False`, `attach=True`, `ref=True`, `cit=R3,R5`, `ev_json=B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#3`: `tok=297`, `47.39 tok/s`, `6.38 s`, `raw=False`, `attach=True`, `ref=True`, `cit=R3,R4,R5`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#4`: `tok=295`, `48.07 tok/s`, `6.25 s`, `raw=False`, `attach=True`, `ref=True`, `cit=R3,R4,R5`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`
- `#5`: `tok=305`, `48.66 tok/s`, `6.42 s`, `raw=False`, `attach=True`, `ref=True`, `cit=R3,R4,R5`, `ev_json=B1,B2,B3`, `ev_body=(kosong)`, `issue_raw=evidence_ref_missing_in_body`

### Temuan Utama 5x Uji
- **0 halusinasi** pada seluruh 10 percobaan: tidak ada kutipan `R..` palsu, tidak ada nominal/tanggal/referensi karangan, tidak ada data sensitif bocor, dan tidak ada `<think>` bocor.
- **Alasan `pass_raw = 0/5` di kedua model**: seluruh 10 output menaruh label `B..` pada array JSON `evidence_refs`, bukan `[B..]` di dalam `body` (sudah tertangani otomatis oleh `DraftComplaintTool.php`, sehingga **`pass_attach = 5/5`** untuk kedua model).
- **Perbandingan untuk keputusan tim**: `qwen2.5:3b-instruct` rata-rata `1.54 s` lebih cepat (`4.86 s` vs `6.40 s`), namun `0/5` menyertakan kunci `ref` dan cenderung mengutip `R1..R6` sekaligus. `qwen3:4b` `5/5` menyertakan `rule_id` + `ref` lengkap, lebih selektif (`R3,R4,R5` relevan untuk tahap `merchant`), `100% GPU`, dan jauh di bawah batas 30 detik.

## 7. Status Verifikasi LAN Ollama (T3 — Sisi Laptop Rizki)

- Firewall rule Windows **`Ollama LAN`**: `Enabled=True`, `Direction=Inbound`, `Action=Allow`, `Profile=Any`.
- IP Wi-Fi saat pengujian: `192.168.100.94`.
- `Invoke-RestMethod http://127.0.0.1:11434/api/tags` → **BERHASIL** (4 model terdeteksi: `qwen3:4b-instruct`, `gemma3:4b`, `qwen2.5:3b-instruct`, `qwen3:4b`).
- `Invoke-RestMethod http://192.168.100.94:11434/api/tags` → **BERHASIL** (4 model terdeteksi).
- Belum diuji dari laptop rekan di jaringan LAN yang sama.
