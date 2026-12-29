# Panduan Deploy Produksi — HAKKU (Berbasis Image GHCR)

Panduan ini men-deploy **HAKKU** dari server VPS/PaaS kosong hingga URL HTTPS hidup menggunakan image publik yang sudah dibangun CI:

- **Image**: `ghcr.io/spiss200/hakku:latest` (publik, ~262 MB, **tanpa login registry** dan **tanpa build di server**)
- **Compose produksi**: `docker-compose.prod.yml` (`postgres`, `app`, `queue`, `scheduler`, tanpa Ollama)
- **Mode default**: `LLM_PROVIDER=fallback` (berjalan penuh tanpa API key eksternal)

---

## 1. Install Docker di Server

Spesifikasi minimum: Linux (Ubuntu 22.04/24.04), 1 vCPU, 1–2 GB RAM, dan domain yang sudah mengarah ke IP publik server (mis. `hakku.contoh.id`).

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"
newgrp docker

docker --version
docker compose version
```

---

## 2. Pull Image Publik dari GHCR

Server **tidak** membangun image dari source code — cukup tarik image siap pakai dari GitHub Container Registry:

```bash
docker pull ghcr.io/spiss200/hakku:latest
```

---

## 3. Siapkan `docker-compose.prod.yml` & `.env`

Unduh file konfigurasi produksi ke `/opt/hakku` (atau clone repo branch `main` hanya untuk file konfigurasi):

```bash
sudo mkdir -p /opt/hakku && sudo chown "$USER":"$USER" /opt/hakku
cd /opt/hakku
curl -fsSL https://raw.githubusercontent.com/Spiss200/hakku/main/docker-compose.prod.yml -o docker-compose.prod.yml
curl -fsSL https://raw.githubusercontent.com/Spiss200/hakku/main/.env.example -o .env
```

Generate `APP_KEY` baru tanpa perlu memasang PHP di host:

```bash
docker run --rm ghcr.io/spiss200/hakku:latest php -r 'echo "base64:".base64_encode(random_bytes(32))."\n";'
```

Edit `/opt/hakku/.env` dan pastikan nilai berikut terisi (ganti placeholder rahasia; **jangan pernah commit `.env`**):

```env
APP_NAME=HAKKU
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:TEMPEL_HASIL_GENERATE_DI_SINI
APP_URL=https://hakku.contoh.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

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

Validasi sintaks compose sebelum menjalankan container:

```bash
docker compose -f docker-compose.prod.yml config --quiet
```

---

## 4. Jalankan Stack Produksi

```bash
cd /opt/hakku
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml ps
```

Pastikan keempat layanan (`postgres`, `app`, `queue`, `scheduler`) berstatus `running` / `healthy`.

---

## 5. Migrasi, Seeder Demo, Storage Link, & Cache Laravel

Jalankan sekali saat instalasi awal:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force --seed
docker compose -f docker-compose.prod.yml exec app php artisan storage:link
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan route:cache
docker compose -f docker-compose.prod.yml exec app php artisan view:cache
```

Akun demo untuk juri setelah `--seed`:
- **Email**: `demo@hakku.test`
- **Password**: `password`

> **Catatan:** Seluruh data yang tampil adalah data dummy dan pengiriman/balasan berada di sandbox simulasi.

---

## 6. Reverse Proxy HTTPS (Caddy)

Pasang Caddy agar sertifikat TLS/HTTPS diterbitkan dan diperpanjang otomatis:

```bash
sudo apt-get install -y debian-keyring debian-archive-keyring apt-transport-https curl
curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' | sudo gpg --dearmor -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' | sudo tee /etc/apt/sources.list.d/caddy-stable.list
sudo apt-get update && sudo apt-get install -y caddy
```

Isi `/etc/caddy/Caddyfile`:

```caddyfile
hakku.contoh.id {
    reverse_proxy 127.0.0.1:8000
}
```

Reload Caddy (pastikan port `80` dan `443` terbuka di firewall, sedangkan port `8000` cukup lokal atau dibatasi firewall — catatan: `docker-compose.prod.yml` secara default membind `"${APP_PORT:-8000}:8000"` ke seluruh interface, sehingga tutup port `8000` dari publik di firewall atau ubah binding ke `127.0.0.1:8000:8000` jika hanya diakses lewat Caddy):

```bash
sudo systemctl reload caddy
sudo systemctl status caddy --no-pager
```

Pastikan `APP_URL=https://hakku.contoh.id` di `.env` cocok dengan domain publik.

---

## 7. Cron Scheduler & Queue Worker

Di `docker-compose.prod.yml`, layanan berikut **sudah berjalan otomatis**:
- `queue`: `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`
- `scheduler`: `php artisan schedule:work` (menjalankan `ScanOverdueDeadlinesJob` tiap jam, zona waktu `Asia/Jakarta`).

Jika Anda memilih memicu scheduler lewat **cron host** (alih-alih container `scheduler`), tambahkan baris berikut dengan `crontab -e`:

```cron
* * * * * cd /opt/hakku && docker compose -f docker-compose.prod.yml exec -T app php artisan schedule:run >> /var/log/hakku-schedule.log 2>&1
```

---

## 8. Verifikasi dari Luar Jaringan

Jalankan perintah berikut dari **komputer lokal / luar server**:

```bash
# 1) Cek respons HTTPS publik (harus HTTP 200 atau 302)
curl -fsSI https://hakku.contoh.id

# 2) Cek halaman login dapat diakses
curl -fsS -o /dev/null -w "%{http_code}\n" https://hakku.contoh.id/login
```

Kemudian buka `https://hakku.contoh.id/login` di peramban dan masuk dengan `demo@hakku.test` / `password`.

Untuk inspeksi log layanan di server:

```bash
docker compose -f docker-compose.prod.yml logs --tail=50 app queue scheduler
```

---

## 9. Update ke Image Terbaru

Setiap kali CI menerbitkan image baru ke `ghcr.io/spiss200/hakku:latest`, perbarui server dengan perintah berikut (tanpa build di server):

```bash
cd /opt/hakku
docker compose -f docker-compose.prod.yml pull
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec app php artisan optimize:clear
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan route:cache
docker compose -f docker-compose.prod.yml exec app php artisan view:cache
docker compose -f docker-compose.prod.yml restart queue scheduler
```

---

## 10. Opsi Beralih ke `LLM_PROVIDER=api` (Tanpa Ubah Kode / Rebuild)

Saat API key OpenAI-compatible tersedia, ubah **hanya** `.env`:

```env
LLM_PROVIDER=api
HAKKU_API_BASE_URL=https://api.penyedia-llm.contoh/v1
HAKKU_API_KEY=ISI_KEY_RAHASIA_DI_SINI
HAKKU_API_MODEL=nama-model-pilihan
HAKKU_API_TEMPERATURE=0.3
HAKKU_API_TIMEOUT=25
HAKKU_API_RETRY=1
```

Terapkan dan uji:

```bash
cd /opt/hakku
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec app php artisan config:cache
docker compose -f docker-compose.prod.yml exec app php artisan hakku:llm-ping --provider=api
```

Jika API eksternal mengalami gangguan atau timeout, `LlmManager` otomatis jatuh kembali ke `FallbackDriver` sehingga aplikasi tetap berfungsi.
