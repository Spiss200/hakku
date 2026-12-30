# Monitoring Uptime & Backup — HAKKU

Catatan pemantauan layanan produksi **`https://hakku.my.id`** (VPS `31.58.231.219`).

Perintah baca pencatat otomatis (tiap 15 menit):
```bash
tail -30 /var/log/hakku-uptime.log
grep -c ' 200$' /var/log/hakku-uptime.log
grep -v ' 200$' /var/log/hakku-uptime.log | tail -20
```

## Ringkasan `/var/log/hakku-uptime.log`

| Tanggal | Jam Baca (WIB) | Total Cek | Jumlah `200` | Non-`200` | Catatan |
|---|---|---:|---:|---:|---|
| 2026-12-30 | 22:35 | 98 | 98 | 0 | Log aktif hingga `2026-12-30 15:30` (waktu server UTC / `22:30 WIB`). Semua cek `200`. |

## Log Pemeriksaan Manual

| Tanggal | Jam (WIB) | Kode HTTP | Catatan |
|---|---|---:|---|
| 2026-12-28 | 22:39 | 200 | Verifikasi awal DNS `hakku.my.id` & `www.hakku.my.id` → `31.58.231.219`, HTTPS Caddy aktif, 4 container sehat. |
| 2026-12-29 | 21:15 | 200 | Baseline A2 lulus (`pull`, `up -d`, `ps` 4 container sehat, cache Laravel segar). `<form action="https://hakku.my.id/login">` terkonfirmasi HTTPS. Backup harian `/opt/backup/hakku.sh` (cron `15 3 * * *`) + uji restore ke `hakku_restoretest` sukses (`11` baris `dispute_cases`). |
| 2026-12-30 | 20:26 | 200 | `/halaman-tidak-ada` mengembalikan `404` bertema HAKKU (`Halaman tidak ditemukan (404) — HAKKU`). `GET /logout` mengembalikan `302 Found` → `https://hakku.my.id/login` (`200`). `LLM_PROVIDER=fallback`. 4 container sehat (`app` & `scheduler` `Up 3 hours`, `queue` `Up 4 minutes`, `postgres` `Up 2 days`). |

## Catatan Operasional

- **Mode LLM produksi saat ini**: `LLM_PROVIDER=api` (`openai/gpt-oss-20b` via Groq `https://api.groq.com/openai/v1`), diaktifkan pada **30 Des 2026** setelah recreate `app`, `queue`, `scheduler` + rebuild cache Laravel. Terverifikasi pada `HK-2026-0001 v4` (`provider=api`, `openai/gpt-oss-20b (1708 ms)`, 9 langkah, `escalate_ready` pasca simulasi `Ditolak`). *(Catatan: `hakku:llm-ping` memakai `max_tokens=32` sehingga `content` kosong pada model reasoning `gpt-oss-20b`; dengan `max_tokens=512` `ApiDriver` mengembalikan `OK` dalam `520 ms`.)*
- **Backup DB otomatis**: `/opt/backup/hakku.sh` → `/opt/backup/hakku-YYYY-MM-DD.sql.gz` (retensi 7 hari, cron `15 3 * * *` waktu server UTC / `10:15 WIB`).
- **Uji restore terakhir**: `2026-12-29` dari `hakku-2026-12-29.sql.gz` (`63K`) → `RESTORE_OK`, `11` baris pada `dispute_cases`, DB uji `hakku_restoretest` langsung dihapus.
- **Firewall host**: `ufw status` masih `inactive`; port `8000` container `hakku-app-1` sudah dibind ke `127.0.0.1:8000`.
