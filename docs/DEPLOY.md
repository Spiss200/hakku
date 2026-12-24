# Panduan Deploy Produksi — HAKKU

Panduan ini membawa **HAKKU** dari server VPS/PaaS kosong hingga URL hidup menggunakan **`Dockerfile`** dan **`docker-compose.prod.yml`** (tanpa Ollama). Default deploy berjalan penuh menggunakan **`LLM_PROVIDER=fallback`** (tanpa API key eksternal).

---

## 1. Persiapan Server

- OS: Linux (Ubuntu 22.04/24.04 direkomendasikan), minimal 1 vCPU / 1–2 GB RAM (karena tidak menjalankan LLM lokal).
- Pasang Docker Engine + Docker Compose v2.
- Siapkan domain/subdomain (mis. `hakku.contoh.id`) yang mengarah ke IP server untuk reverse proxy HTTPS (Caddy/Nginx).

---

## 2. Clone & Konfigurasi Environment Produksi

```bash
git clone https://github.com/Spiss200/hakku.git /opt/hakku
cd /opt/hakku
git checkout feat/core-hakku

cp .env.example .env
```

Edit `.env` dan pastikan nilai berikut terisi (jangan commit `.env`):

```env
APP_NAME=HAKKU
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hakku.contoh.id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=hakku
DB_USERNAME=hakku
DB_PASSWORD=GANTI_DENGAN_PASSWORD_KUAT

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Default aman tanpa API key eksternal:
LLM_PROVIDER=fallback
```

Generate `APP_KEY` baru (menggunakan container sementara atau PHP lokal):

```bash
docker run --rm -v "$PWD":/app -w /app php:8.4-cli-alpine php -r 'echo "base64:".base64_encode(random_bytes(32))."\n";'
# Tempel hasilnya ke baris APP_KEY=... pada file .env
```

---

## 3. Build & Jalankan Stack

```bash
docker compose -f docker-compose.prod.yml up -d --build
```

Jalankan inisialisasi database, seeder demo, `storage:link`, dan optimasi cache Laravel:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force --seed
docker compose -f docker-compose.prod.yml exec app php artisan storage:link
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan route:cache
docker compose -f docker-compose.prod.yml exec app php artisan view:cache
```

Pastikan semua layanan (`postgres`, `app`, `queue`, `scheduler`) berjalan:

```bash
docker compose -f docker-compose.prod.yml ps
```

---

## 4. Queue Worker & Cron Scheduler

Di `docker-compose.prod.yml`, layanan `queue` dan `scheduler` **sudah berjalan otomatis**:
- `queue`: `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`
- `scheduler`: `php artisan schedule:work` (menjalankan `ScanOverdueDeadlinesJob` tiap jam pada zona waktu `Asia/Jakarta`).

Jika men-deploy di VPS **tanpa Docker**, gunakan cron + Supervisor:

```cron
* * * * * cd /var/www/hakku && php artisan schedule:run >> /dev/null 2>&1
```

Contoh command Supervisor untuk worker:

```ini
command=php /var/www/hakku/artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

---

## 5. Reverse Proxy HTTPS (Caddy Contoh)

```caddyfile
hakku.contoh.id {
    reverse_proxy 127.0.0.1:8000
}
```

Pastikan `APP_URL=https://hakku.contoh.id` sesuai URL publik.

---

## 6. Opsi Beralih ke `LLM_PROVIDER=api` (Ketika API Key Tersedia)

HAKKU tetap bisa dinilai tanpa API key (`LLM_PROVIDER=fallback`). Saat endpoint API OpenAI-compatible sudah tersedia, ubah **hanya** `.env` lalu muat ulang container — **tidak perlu mengubah kode**:

```env
LLM_PROVIDER=api
HAKKU_API_BASE_URL=https://api.penyedia-llm.contoh/v1
HAKKU_API_KEY=ISI_KEY_RAHASIA_DI_SINI
HAKKU_API_MODEL=nama-model-pilihan
HAKKU_API_TEMPERATURE=0.3
HAKKU_API_TIMEOUT=25
HAKKU_API_RETRY=1
```

Terapkan perubahan dan uji koneksi:

```bash
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan hakku:llm-ping --provider=api
```

Jika API eksternal sewaktu-waktu gangguan atau timeout, `LlmManager` otomatis jatuh kembali ke `FallbackDriver` sehingga aplikasi tetap menghasilkan draf sah.

---

## 7. Akses Demo Juri

Setelah `migrate --force --seed`, juri dapat login langsung memakai akun demo:
- **Email**: `demo@hakku.test`
- **Password**: `password`

> **Pengingat:** Seluruh data yang tampil adalah data dummy dan seluruh pengiriman/balasan berada di sandbox simulasi.
