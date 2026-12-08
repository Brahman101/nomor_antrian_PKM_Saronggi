# Checklist Deploy

Sistem Antrean Loket Puskesmas Saronggi. Jalankan dari akar proyek.

Mode operasional: **server lokal puskesmas (LAN)** pada satu laptop Windows khusus sebagai server + display. Tanpa hosting publik/internet publik. Halaman operator wajib login; `/display` sengaja dapat dibuka tanpa login di jaringan lokal.

## 1. Prasyarat

- Laptop Windows khusus (server + display), terhubung daya stabil (disarankan UPS), sleep/hibernate dimatikan saat jam layanan, update/restart Windows dijadwalkan di luar jam layanan.
- Stack PHP lokal: PHP 8.3+ , Composer, MySQL/MariaDB, web server (Laragon/Nginx/Apache). Node.js hanya jika perlu build ulang aset (`public/build` sudah ada).
- Wi-Fi/router yang sama untuk laptop server dan perangkat loket/HP; IP laptop server dibuat tetap (DHCP reservation/static).
- Firewall Windows mengizinkan port aplikasi pada jaringan Private.
- Folder `storage/` dan `bootstrap/cache/` dapat ditulis. Cadangkan database dan `storage/app/public/display/` sebelum deploy/migrasi.

## 2. Konfigurasi `.env` (HTTP-LAN)

```dotenv
APP_NAME="Antrean Puskesmas Saronggi"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_KEY_PRODUKSI
APP_DEBUG=false
APP_URL=http://IP-LAPTOP:PORT
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=antrean_saronggi
DB_USERNAME=nama_pengguna
DB_PASSWORD=kata-sandi-database

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database

ANTREAN_POLL_DETIK=3
ANTREAN_JEDA_KLIP_MS=40
ANTREAN_JEDA_ANGKA_MS=0
ANTREAN_JEDA_PANGGILAN_MS=700
ANTREAN_BACKLOG_MENIT=10
ANTREAN_BACKLOG_MAKS=20
```

- Ganti `IP-LAPTOP:PORT` dengan alamat LAN laptop server (contoh `http://192.168.1.10:8000`).
- `SESSION_SECURE_COOKIE=false` karena mode HTTP-LAN disetujui. Pastikan Wi-Fi terlindungi (WPA2/3), hanya perangkat puskesmas yang terhubung, dan akun memakai kata sandi kuat.
- Jangan memakai nilai `APP_KEY` lokal. Buat key sekali dengan `php artisan key:generate --force` saat pertama kali menyiapkan aplikasi.

## 3. Pasang dan siapkan

Jalankan dari folder proyek (PowerShell di Windows):

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan db:seed --class=DataAwalSeeder
php artisan antrean:buat-admin
php artisan antrean:buat-petugas --loket=DAFTAR
php artisan antrean:buat-petugas --loket=DAFTAR2
php artisan optimize
```

- `DataAwalSeeder` hanya membuat pengaturan awal dan dua loket: `DAFTAR` / `Loket Pendaftaran 1` serta `DAFTAR2` / `Loket Pendaftaran 2`.
- Jangan menjalankan `php artisan db:seed` atau `DatabaseSeeder` di produksi/operasional karena akan membuat akun demo.
- Command akun bersifat interaktif dan meminta nama, email, serta kata sandi.
- Ulangi `php artisan optimize` setelah mengubah `.env` atau konfigurasi. Gunakan `php artisan optimize:clear` saat troubleshooting.

## 4. Menjalankan server LAN

- **Uji cepat** (bukan untuk operasional harian): `php artisan serve --host=0.0.0.0 --port=8000` lalu akses dari perangkat lain ke `http://IP-LAPTOP:8000`.
- **Operasional LAN**: gunakan web server Laragon/Nginx/Apache dengan document root ke `public/`, lalu akses lewat `http://IP-LAPTOP` (atau port yang disiapkan).
- Pastikan laptop server dan perangkat klien berada di Wi-Fi yang sama dan port tidak diblok firewall.

## 5. Pemeriksaan setelah deploy

- `GET http://IP-LAPTOP:PORT/up` membalas 200.
- `/display` dapat dibuka tanpa login dan menampilkan layar ruang tunggu.
- `/login` dapat dibuka; `/register` membalas 404.
- Login admin: dasbor menampilkan Kelola Loket dan Riwayat Antrean.
- Di halaman Riwayat, tombol Ekspor CSV mengunduh berkas dengan nomor, loket pemanggil, dan waktu yang benar.
- Login petugas: halaman loket dapat dibuka, nomor dapat diterbitkan, dipanggil, dipanggil ulang, dilewati, diselesaikan, dan dikembalikan.
- Display memperbarui nomor dalam beberapa detik.
- Klik tombol **Aktifkan Suara** di `/display` sebelum panggilan pertama; label harus berubah menjadi **Matikan Suara** dan petunjuk menjadi `Suara aktif. Klik untuk mematikan.`.
- Pastikan tab browser tidak mute dan volume perangkat display tidak nol, lalu panggil satu nomor uji; suara harus terdengar sekali per panggilan.
- Dengarkan akhir pengumuman: `Loket satu` untuk `DAFTAR` dan `Loket dua` untuk `DAFTAR2`, bukan `Loket pendaftaran`.
- Buka `http://IP-LAPTOP:PORT/suara/angka/1.mp3` dan `http://IP-LAPTOP:PORT/suara/angka/2.mp3` di browser; kedua berkas harus dapat diputar.
- Jika tetap sunyi, buka DevTools browser dan periksa konsol untuk pesan `[SuaraAntrean]`, lalu periksa `storage/logs/laravel.log`.
- Periksa `storage/logs/laravel.log`; tidak boleh ada error 500 atau kegagalan audio.
- Login admin: halaman Kelola Display dapat mengunggah, mengganti, dan menghapus poster; `/display` menampilkan poster saat ada dan menyembunyikan slot saat tidak ada.
- Pastikan hanya ada loket `DAFTAR` dan `DAFTAR2`:

```bash
php artisan tinker --execute="dump(App\\Models\\Loket::query()->pluck('kode')->all());"
```

- Pastikan tidak ada akun demo di operasional:

```bash
php artisan tinker --execute="dump(App\\Models\\User::query()->pluck('email')->all());"
```

## 6. Operasional

- Reset nomor harian mengikuti tanggal lokal `Asia/Jakarta`; tidak memerlukan cron.
- Laptop server+display harus menyala selama jam layanan; daya stabil, sleep/hibernate nonaktif, update/restart Windows di luar jam layanan.
- Layar display memerlukan satu klik **Aktifkan Suara** setelah browser dibuka atau dimuat ulang; status tersimpan di perangkat tersebut sampai diubah lagi.
- Suara hanya memakai rekaman lokal di `public/suara/`; tidak ada TTS eksternal.
- Suara panggilan memakai `public/suara/kata/loket.mp3` lalu `public/suara/angka/1.mp3` untuk `DAFTAR` atau `public/suara/angka/2.mp3` untuk `DAFTAR2`. Klip `public/suara/kata/pendaftaran.mp3` dan `public/suara/kata/pengaduan.mp3` tidak dipakai dan boleh dihapus.
- Cadangkan database dan `storage/app/public/display/` secara berkala. Riwayat antrean dan log panggilan tidak dipangkas otomatis pada versi ini.
- Poster display disimpan di `storage/app/public/display/`; pastikan folder ini ikut cadangan dan `php artisan storage:link` sudah dijalankan.
- Setelah reset database di lingkungan pengembangan, poster dipulihkan otomatis dari file terbaru di folder `display` saat `/display` atau halaman Kelola Display dibuka. Jangan menghapus file di folder itu kecuali memang ingin menghapus poster.
- Jika loket tambahan ditambahkan, sediakan klip suara dan mapping loket sebelum dipakai.
- Halaman operator wajib login dan hanya diakses dari jaringan puskesmas; `/register` tetap 404.
