# Monitoring Uptime & Backup — HAKKU

Catatan pemantauan harian layanan produksi **`https://hakku.my.id`** (VPS `31.58.231.219`).

Perintah cek cepat:
```bash
curl -fsS -o /dev/null -w "%{http_code}\n" https://hakku.my.id/login
```

## Log Uptime

| Tanggal | Jam (WIB) | Kode HTTP | Catatan |
|---|---|---:|---|
| 2026-12-28 | 22:39 | 200 | Verifikasi awal DNS `hakku.my.id` & `www.hakku.my.id` → `31.58.231.219`, HTTPS Caddy aktif, 4 container sehat. |
| 2026-12-29 | 21:15 | 200 | Baseline A2 lulus (`pull`, `up -d`, `ps` 4 container sehat, cache Laravel segar). `<form action="https://hakku.my.id/login">` terkonfirmasi HTTPS. Backup harian `/opt/backup/hakku.sh` (cron `15 3 * * *`) + uji restore ke `hakku_restoretest` sukses (`11` baris `dispute_cases`). |

## Catatan Operasional

- **Mode LLM produksi saat ini**: `LLM_PROVIDER=fallback` (dikonfirmasi oleh `.env` produksi & Bintang 29 Des 2026).
- **Backup DB otomatis**: `/opt/backup/hakku.sh` → `/opt/backup/hakku-YYYY-MM-DD.sql.gz` (retensi 7 hari, cron `15 3 * * *` waktu server UTC / `10:15 WIB`).
- **Uji restore terakhir**: `2026-12-29` dari `hakku-2026-12-29.sql.gz` (`63K`) → `RESTORE_OK`, `11` baris pada `dispute_cases`, DB uji `hakku_restoretest` langsung dihapus.
- **Catatan tanggal penting**: VPS aktif hingga `28 Jan 2027` (aman untuk `19 Jan` dan Final `17 Jan`, selisih 2 hari sebelum Awarding `30 Jan` — perlu cek panel Langganan pada task A6).
- **Firewall host**: `ufw status` masih `inactive`; port `8000` container `hakku-app-1` sudah dibind ke `127.0.0.1:8000`.
