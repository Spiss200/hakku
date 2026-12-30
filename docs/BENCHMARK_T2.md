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

## 8. Uji Teknis Groq API (**TIDAK dipakai di produksi**)

> **Status produksi:** **Uji teknis saja — TIDAK dipakai di produksi.** Server produksi **`https://hakku.my.id`** tetap menggunakan **`LLM_PROVIDER=fallback`** (tanpa kunci API). Seluruh kunci API yang pernah ter-paste ke chat wajib dicabut di `console.groq.com/keys`.

- **Endpoint uji**: `GET https://api.groq.com/openai/v1/models` dan `POST https://api.groq.com/openai/v1/chat/completions` (29 Des 2026)
- **Hasil 1 panggilan surat (`qwen/qwen3.8-27b`)**: `latency_ms=634`, `total_tokens=139`, `bersih_dari_think=True`
- **Respons teks**: `"Dengan hormat, saya mengajukan pengaduan terkait pembelian sepatu lari senilai Rp480.000 yang diterima dalam kondisi rusak, sebagaimana dibuktikan dengan struk pembelian (Lampiran B1) dan dokumentasi foto kerusakan (Lampiran B2)."`

### 8.1 Hasil Uji 5x Pipeline Laravel Asli (`DraftComplaintTool` + `VerifierService`)

Pengukuran dilakukan **30 Des 2026** di dalam container `app` VPS (`HK-2026-0001`, `refund-ecommerce`, 3 bukti `B1`–`B3`, tanpa mengubah data DB / tanpa mem-flip produksi — `.env` tetap **`LLM_PROVIDER=fallback`**):

- **Ping koneksi `hakku:llm-ping --provider=api` (`qwen/qwen3.8-27b`)**: **OK** (`latencyMs=1124`, `promptTokens=31`, `evalTokens=2`, `contentClean=YA`, `thinkingLen=0 chars`).

| model (Groq) | lolos verifier 1x via `api` | jatuh ke `fallback` (`HTTP 429`) | perlu perbaikan | gagal verifier | rata2 detik (5 run) | `thinking` leak |
|---|---:|---:|---:|---:|---:|---:|
| `qwen/qwen3.8-27b` | **`3/5`** *(saat sukses: `1.67–2.24 s`, `pass_strict=true`, `issues=[]`)* | `2/5` *(OTPM limit `1.000` tok/mnt)* | `0/5` | `0/5` | `1.24 s` | `0` |
| `openai/gpt-oss-20b` | **`4/5`** *(saat sukses: `1.09–2.38 s`, `pass_strict=true`, `issues=[]`)* | `1/5` *(TPM limit `8.000` tok/mnt)* | `0/5` | `0/5` | `1.25 s` | `0` |

**Rincian mentah per run (`qwen/qwen3.8-27b`):**
- `#1`: `LOLOS_1X` | `api` | `2238 ms` | `clean=true` | `strict=true` | `cit=[R1+ref..R10+ref]`
- `#2`: `FALLBACK_USED` | `fallback` | `132 ms` | `clean=true` | `strict=true` *(akibat `HTTP 429`)*
- `#3`: `FALLBACK_USED` | `fallback` | `119 ms` | `clean=true` | `strict=true` *(akibat `HTTP 429`)*
- `#4`: `LOLOS_1X` | `api` | `1671 ms` | `clean=true` | `strict=true` | `cit=[R1+ref,R2+ref,R3+ref,R4+ref,R6+ref,R7+ref,R8+ref,R10+ref]`
- `#5`: `LOLOS_1X` | `api` | `2044 ms` | `clean=true` | `strict=true` | `cit=[R3+ref,R4+ref,R7+ref,R8+ref,R10+ref]`

**Rincian mentah per run (`openai/gpt-oss-20b`):**
- `#1`: `LOLOS_1X` | `api` | `1403 ms` | `clean=true` | `strict=true` | `cit=[R3+ref,R4+ref,R8+ref]`
- `#2`: `LOLOS_1X` | `api` | `1168 ms` | `clean=true` | `strict=true` | `cit=[R1+ref,R3+ref,R4+ref,R7+ref]`
- `#3`: `LOLOS_1X` | `api` | `2379 ms` | `clean=true` | `strict=true` | `cit=[R1+ref,R3+ref,R4+ref,R7+ref,R8+ref,R10+ref]`
- `#4`: `LOLOS_1X` | `api` | `1093 ms` | `clean=true` | `strict=true` | `cit=[R1+ref,R3+ref,R4+ref,R7+ref]`
- `#5`: `FALLBACK_USED` | `fallback` | `226 ms` | `clean=true` | `strict=true` *(akibat `HTTP 429`)*

**Status produksi (30 Des 2026, diperbarui):**
- Produksi **`https://hakku.my.id`** **SUDAH di-flip** ke **`LLM_PROVIDER=api`**, `HAKKU_API_BASE_URL=https://api.groq.com/openai/v1`, **`HAKKU_API_MODEL=openai/gpt-oss-20b`**, lalu `app`, `queue`, dan `scheduler` di-recreate (`up -d --force-recreate`) dan seluruh cache Laravel diperbarui (`optimize:clear`, `config:cache`, `route:cache`, `view:cache`, `restart queue scheduler`).
- **Verifikasi alur nyata `HK-2026-0001` (`v4`, demo):** selesai dalam 9 langkah (`1752 ms`), panel `"Lihat detail teknis"` menampilkan **`Provider penyusun: api`** dan **`Model / latensi: openai/gpt-oss-20b (1708 ms)`**, lolos verifier, approval manusia ter-lock sampai checkbox dicentang, terkirim (simulasi), dan simulasi balasan `Ditolak` berhasil mengembalikan status ke **`escalate_ready`** (`bpsk`).
- **Catatan temuan `hakku:llm-ping --provider=api` pada `openai/gpt-oss-20b`:** perintah `HakkuLlmPingCommand.php` mengirim `max_tokens: 32`. Karena `openai/gpt-oss-20b` adalah model reasoning, seluruh 32 token habis untuk penalaran sehingga `content` kosong (`GAGAL: content kosong.`). Saat diuji dengan `ApiDriver::chat(..., ['max_tokens' => 512])`, respons normal: `provider=api | model=openai/gpt-oss-20b | ms=520 | prompt=88 | eval=66 | clean=YA | content=OK`. (Tidak ada perubahan kode `app/` karena kode dibekukan.)

### JSON Mentah `/models` (tanpa API key)

```json
{"object":"list","data":[{"model_card":"https://openai.com/index/gpt-oss-model-card","id":"openai/gpt-oss-120b","object":"model","created":1754408224,"owned_by":"OpenAI","active":true,"context_window":131072,"public_apps":null,"max_completion_tokens":65536,"hugging_face_id":"openai/gpt-oss-120b","name":"GPT OSS 120B","input_modalities":["text"],"output_modalities":["text"],"context_length":131072,"max_output_length":65536,"pricing":{"prompt":"0.00000033","completion":"0.00000071","image":"0","request":"0","input_cache_read":"0.00000017"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["tools","json_mode","structured_outputs","reasoning"]},{"model_card":"https://huggingface.co/openai/whisper-large-v3","id":"whisper-large-v3","object":"model","created":1693721698,"owned_by":"OpenAI","active":true,"context_window":448,"public_apps":null,"max_completion_tokens":448,"hugging_face_id":"openai/whisper-large-v3","name":"Whisper","input_modalities":["audio"],"output_modalities":["transcription"],"context_length":448,"max_output_length":448},{"id":"canopylabs/orpheus-arabic-saudi","object":"model","created":1765926439,"owned_by":"Canopy Labs","active":true,"context_window":4000,"public_apps":null,"max_completion_tokens":50000,"name":"Canopy Labs Orpheus Arabic Saudi","input_modalities":["text"],"output_modalities":["speech"],"context_length":4000,"max_output_length":50000,"pricing":{"prompt":"0.00004","image":"0","request":"0","input_cache_read":"0.00002"}},{"id":"meta-llama/llama-prompt-guard-2-22m","object":"model","created":1748632101,"owned_by":"Meta","active":true,"context_window":512,"public_apps":null,"max_completion_tokens":512,"name":"Llama Prompt Guard 2 22M","input_modalities":["text"],"output_modalities":["text"],"context_length":512,"max_output_length":512,"pricing":{"prompt":"0.00000003","completion":"0.00000003","image":"0","request":"0","input_cache_read":"0.000000015"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"]},{"id":"allam-2-7b","object":"model","created":1737672203,"owned_by":"SDAIA","active":true,"context_window":4096,"public_apps":null,"max_completion_tokens":4096,"hugging_face_id":"ALLaM-AI/ALLaM-2.0-7B-Instruct","name":"ALLaM-2-7b","input_modalities":["text"],"output_modalities":["text"],"context_length":4096,"max_output_length":4096,"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["json_mode"]},{"id":"meta-llama/llama-prompt-guard-2-86m","object":"model","created":1748632165,"owned_by":"Meta","active":true,"context_window":512,"public_apps":null,"max_completion_tokens":512,"name":"Prompt Guard 2 86M","input_modalities":["text"],"output_modalities":["text"],"context_length":512,"max_output_length":512,"pricing":{"prompt":"0.00000004","completion":"0.00000004","image":"0","request":"0","input_cache_read":"0.00000002"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["json_mode"]},{"model_card":"openai/gpt-oss-safeguard-20b","id":"openai/gpt-oss-safeguard-20b","object":"model","created":1761708789,"owned_by":"OpenAI","active":true,"context_window":131072,"public_apps":null,"max_completion_tokens":65536,"hugging_face_id":"openai/gpt-oss-safeguard-20b","name":"Safety GPT OSS 20B","input_modalities":["text"],"output_modalities":["text"],"context_length":131072,"max_output_length":65536,"pricing":{"prompt":"0.00000017","completion":"0.00000036","image":"0","request":"0","input_cache_read":"0.00000009"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["tools","json_mode","structured_outputs","reasoning"]},{"id":"whisper-large-v3-turbo","object":"model","created":1728413088,"owned_by":"OpenAI","active":true,"context_window":448,"public_apps":null,"max_completion_tokens":448,"hugging_face_id":"openai/whisper-large-v3-turbo","name":"Whisper Large V3 Turbo","input_modalities":["audio"],"output_modalities":["transcription"],"context_length":448,"max_output_length":448},{"model_card":"https://openai.com/index/gpt-oss-model-card","id":"openai/gpt-oss-20b","object":"model","created":1754407957,"owned_by":"OpenAI","active":true,"context_window":131072,"public_apps":null,"max_completion_tokens":65536,"hugging_face_id":"openai/gpt-oss-20b","name":"GPT OSS 20B","input_modalities":["text"],"output_modalities":["text"],"context_length":131072,"max_output_length":65536,"pricing":{"prompt":"0.00000017","completion":"0.00000036","image":"0","request":"0","input_cache_read":"0.00000009"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["tools","json_mode","structured_outputs","reasoning"]},{"id":"qwen/qwen3.8-27b","object":"model","created":1786984846,"owned_by":"Alibaba Cloud","active":true,"context_window":131072,"public_apps":null,"max_completion_tokens":16384,"name":"Qwen/Qwen3.8-27B","input_modalities":["text","image"],"output_modalities":["text"],"context_length":131072,"max_output_length":16384,"pricing":{"prompt":"0.0000008","completion":"0.000004","image":"0","request":"0","input_cache_read":"0.0000004"},"supported_sampling_parameters":["temperature","top_p","stop","seed","max_tokens"],"supported_features":["tools","json_mode","reasoning"]},{"id":"canopylabs/orpheus-v1-english","object":"model","created":1766186316,"owned_by":"Canopy Labs","active":true,"context_window":4000,"public_apps":null,"max_completion_tokens":50000,"name":"Canopy Labs Orpheus V1 English","input_modalities":["text"],"output_modalities":["speech"],"context_length":4000,"max_output_length":50000,"pricing":{"prompt":"0.000022","image":"0","request":"0","input_cache_read":"0.000011"}}]}
```
