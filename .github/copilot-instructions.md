# GitHub Copilot Instructions — HAKKU

Sumber kebenaran proyek: **`docs/HANDOFF.md`**. Aturan wajib sama dengan **`AGENTS.md`**.

- Branch kerja: `feat/core-hakku` (dilarang merge/push ke `main`).
- Kerjakan **SATU task** saja lalu berhenti dan lapor (format 5 poin).
- `php artisan test` dan `bash docs/verifikasi/RUN_ALL.sh` wajib hijau/exit 0.
- LLM `qwen3:4b` dengan 3 penjaga thinking (`think: false`, `/no_think`, strip `<think>...</think>`).
- Jangan sentuh `app/Http/Controllers/Auth/*`, `routes/auth.php`, volume `docker-compose.yml`.
- Data dummy saja, tanpa CDN runtime, tanpa screenshot (gunakan `docs/verifikasi/Hx.*`).
