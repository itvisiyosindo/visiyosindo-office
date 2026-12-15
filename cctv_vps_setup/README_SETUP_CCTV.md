# Panduan Setup Live CCTV (Pilot Kantor Pusat - Dahua `192.168.0.88`)

Arsitektur:
`Dahua 192.168.0.88 (LAN Kantor)` -> `Tailscale (PC Kantor)` -> `Tailscale + go2rtc (VPS)` -> `Reverse Proxy HTTPS + Session CI3` -> `Menu Live CCTV`

---

## Langkah 1 — Import Database & Config `.env` Sistem Office
1. Import file `sql_cctv_monitoring.sql` ke database sistem office (membuat tabel `cctv_camera` + 5 kamera awal `kp_dahua_1` s/d `kp_dahua_5`).
2. Tambahkan baris ini di file `.env` pada server VPS (opsional, karena default-nya sudah `/cctv-stream`):
   ```env
   CCTV_STREAM_BASE_URL=/cctv-stream
   ```

---

## Langkah 2 — Pasang Tailscale di 1 PC Kantor (`192.168.0.x`)
1. Buat akun gratis di https://tailscale.com (bisa login Google).
2. Install **Tailscale** di 1 PC kantor yang selalu nyala di jaringan `192.168.0.x` (untuk tes awal boleh di PC Anda sekarang).
3. Buka PowerShell (Run as Administrator) di PC kantor tersebut, jalankan:
   ```powershell
   tailscale up --advertise-routes=192.168.0.0/24
   ```
4. Buka dashboard web Tailscale (`https://login.tailscale.com/admin/machines`) -> klik ikon `...` pada PC kantor -> **Edit route settings** -> centang **`192.168.0.0/24`** -> **Save**.

---

## Langkah 3 — Pasang Tailscale & `go2rtc` di VPS (Ubuntu/Debian)
Login SSH ke VPS, lalu jalankan:

### A. Install Tailscale di VPS
```bash
curl -fsSL https://tailscale.com/install.sh | sh
sudo tailscale up --accept-routes
```
Tes dari VPS apakah sudah bisa menjangkau box Dahua kantor:
```bash
nc -zv 192.168.0.88 554
```
Jika muncul `succeeded` / `open`, tunnel Kantor -> VPS sudah berhasil!

### B. Install `go2rtc` di VPS
```bash
sudo mkdir -p /opt/go2rtc /etc/go2rtc
curl -L -o /opt/go2rtc/go2rtc https://github.com/AlexxIT/go2rtc/releases/latest/download/go2rtc_linux_amd64
sudo chmod +x /opt/go2rtc/go2rtc
```
Salin `cctv_vps_setup/go2rtc.yaml.example` ke `/etc/go2rtc/go2rtc.yaml` lalu isi username & password **khusus read-only** box Dahua (`sudo chmod 600 /etc/go2rtc/go2rtc.yaml`).

Buat service systemd `/etc/systemd/system/go2rtc.service`:
```ini
[Unit]
Description=go2rtc CCTV Relay
After=network-online.target tailscaled.service

[Service]
ExecStart=/opt/go2rtc/go2rtc -config /etc/go2rtc/go2rtc.yaml
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
```
Aktifkan service:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now go2rtc
sudo systemctl status go2rtc
```

---

## Langkah 4 — Reverse Proxy HTTPS di VPS (Wajib Login CI3)

### Jika VPS pakai **Nginx** (disarankan)
Tambahkan blok ini di dalam `server { ... }` domain sistem office:
```nginx
# Cek session login & role CI3 (Direktur, HRD, Admin, Security)
location = /_cctv_auth {
    internal;
    proxy_pass http://127.0.0.1/cctv/auth_check;
    proxy_pass_request_body off;
    proxy_set_header Content-Length "";
    proxy_set_header Host $host;
    proxy_set_header Cookie $http_cookie;
    proxy_set_header X-Forwarded-Proto $scheme;
}

# Proxy ke go2rtc (mendukung WebSocket untuk MSE/WebRTC)
location /cctv-stream/ {
    auth_request /_cctv_auth;
    proxy_pass http://127.0.0.1:1984/;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
    proxy_read_timeout 86400s;
}
```
Lalu reload Nginx:
```bash
sudo nginx -t && sudo systemctl reload nginx
```
*(Catatan: jika PHP-FPM/domain berjalan di port lokal selain `80`, sesuaikan `proxy_pass http://127.0.0.1/cctv/auth_check;` dengan port/upstream lokal sistem office Anda.)*

### Jika VPS pakai **Apache**
Aktifkan modul `proxy`, `proxy_http`, `proxy_wstunnel` (`sudo a2enmod proxy proxy_http proxy_wstunnel`), lalu tambahkan di VirtualHost HTTPS sistem office:
```apache
ProxyPass        /cctv-stream/api/ws ws://127.0.0.1:1984/api/ws
ProxyPassReverse /cctv-stream/api/ws ws://127.0.0.1:1984/api/ws
ProxyPass        /cctv-stream/       http://127.0.0.1:1984/
ProxyPassReverse /cctv-stream/       http://127.0.0.1:1984/
```
*(Untuk Apache, proteksi tambahan endpoint `/cctv-stream/` disarankan membatasi atau memakai Nginx di depan jika butuh `auth_request` per session CI3.)*

---

## Menambah Hikvision (`192.168.50.193`) atau Cabang Lain (Tahap 2)
1. Install Tailscale di 1 PC yang berada di jaringan WiFi CCTV cabang tersebut dan advertise subnet-nya (`--advertise-routes=192.168.50.0/24`).
2. Tambah stream key baru di `/etc/go2rtc/go2rtc.yaml` VPS, lalu `sudo systemctl restart go2rtc`.
3. Di web sistem office, login sebagai **Administrator** -> buka menu **Live CCTV** -> klik **+ Tambah Kamera** -> isi Lokasi (misal `Cabang Surabaya`) & Stream Key-nya. Tidak perlu ubah kode lagi.
