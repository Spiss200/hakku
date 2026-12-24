# AGENTS.md — HAKKU

Baca **`docs/HANDOFF.md`** terlebih dahulu sebelum melakukan perubahan apa pun.

## Aturan Ringkas (WAJIB)
1. Kerjakan **SATU task** (`H0`–`H11`), berhenti, lapor format 5 poin, tunggu review manusia.
2. `php artisan test` **wajib hijau** setiap task — tempel angka asli output perintah.
3. **DILARANG** merge/push ke `main`. Branch kerja: `feat/core-hakku`. Commit per task: `feat(Hx): ...`.
4. Jangan commit `.env`, `vendor`, `node_modules`, atau model AI.
5. Gunakan **data dummy saja**; tanpa CDN runtime (Alpine/Tailwind/font via npm/self-host).
6. Jangan sentuh `app/Http/Controllers/Auth/*`, `routes/auth.php`, atau volume di `docker-compose.yml`.
7. Jangan hapus migration yang sudah jalan; perubahan skema wajib additive.
8. LLM `qwen3:4b` FINAL dengan **3 penjaga thinking** (`think: false`, akhiri system prompt `/no_think`, strip `<think>...</think>`), `num_ctx=2048`, `temperature=0.3`, latensi ≤ 30 detik.
9. Tanpa screenshot — tinggalkan bukti di `docs/verifikasi/Hx.{sql,sh,php}` dan jalankan `docs/verifikasi/RUN_ALL.sh`.
10. Gagal 2 percobaan → berhenti dan lapor error mentah.

Detail lengkap lingkungan, Design System, dan roadmap ada di `docs/HANDOFF.md`.
