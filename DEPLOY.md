# Checklist Deploy

Sistem Antrean Loket Puskesmas Saronggi. Jalankan dari akar proyek.

## 1. Prasyarat

- PHP 8.3 atau lebih baru, Composer, Node.js, dan MySQL.
- Domain dengan HTTPS. Dokumen root web server harus menunjuk ke folder `public/`.
- Folder `storage/` dan `bootstrap/cache/` dapat ditulis oleh pengguna web server.
- File `.env` berada di luar akses publik dan tidak masuk repositori.
- Cadangkan database sebelum deploy atau migrasi.

## 2. Konfigurasi `.env` produksi

```dotenv
APP_NAME="Antrean Puskesmas Saronggi"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_KEY_PRODUKSI
APP_DEBUG=false
APP_URL=https://antrean.domain-anda.ac.id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_pengguna
DB_PASSWORD=kata-sandi-database

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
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

Jangan memakai nilai `APP_KEY` lokal. Buat key produksi sekali dengan `php artisan key:generate --force` hanya saat pertama kali menyiapkan aplikasi.

## 3. Pasang dan build

```bash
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
- Jangan menjalankan `php artisan db:seed` atau `DatabaseSeeder` di produksi karena akan membuat akun demo.
- Command akun bersifat interaktif dan meminta nama, email, serta kata sandi.
- Ulangi `php artisan optimize` setelah mengubah `.env` atau konfigurasi. Gunakan `php artisan optimize:clear` saat troubleshooting.

## 4. Pemeriksaan setelah deploy

- `GET /up` membalas 200.
- `/display` dapat dibuka tanpa login dan menampilkan layar ruang tunggu.
- `/login` dapat dibuka; `/register` membalas 404.
- Login admin: dasbor menampilkan Kelola Loket dan Riwayat Antrean.
- Di halaman Riwayat, tombol Ekspor CSV mengunduh berkas dengan nomor, loket pemanggil, dan waktu yang benar.
- Login petugas: halaman loket dapat dibuka, nomor dapat diterbitkan, dipanggil, dipanggil ulang, dilewati, diselesaikan, dan dikembalikan.
- Display memperbarui nomor dalam beberapa detik.
- Klik tombol **Aktifkan Suara** di `/display` sebelum panggilan pertama; label harus berubah menjadi **Matikan Suara** dan petunjuk menjadi `Suara aktif. Klik untuk mematikan.`.
- Pastikan tab browser tidak mute dan volume perangkat display tidak nol, lalu panggil satu nomor uji; suara harus terdengar sekali per panggilan.
- Dengarkan akhir pengumuman: `Loket satu` untuk `DAFTAR` dan `Loket dua` untuk `DAFTAR2`, bukan `Loket pendaftaran`.
- Buka `https://<domain>/suara/angka/1.mp3` dan `https://<domain>/suara/angka/2.mp3` di browser; kedua berkas harus dapat diputar. Ganti `<domain>` dengan domain produksi.
- Jika tetap sunyi, buka DevTools browser dan periksa konsol untuk pesan `[SuaraAntrean]`, lalu periksa `storage/logs/laravel.log`.
- Periksa `storage/logs/laravel.log`; tidak boleh ada error 500 atau kegagalan audio.
- Login admin: halaman Kelola Display dapat mengunggah, mengganti, dan menghapus poster; `/display` menampilkan poster saat ada dan menyembunyikan slot saat tidak ada.
- Pastikan hanya ada loket `DAFTAR` dan `DAFTAR2`:

```bash
php artisan tinker --execute="dump(App\\Models\\Loket::query()->pluck('kode')->all());"
```

- Pastikan tidak ada akun demo di produksi:

```bash
php artisan tinker --execute="dump(App\\Models\\User::query()->pluck('email')->all());"
```

## 5. Operasional

- Reset nomor harian mengikuti tanggal lokal `Asia/Jakarta`; tidak memerlukan cron.
- Layar display memerlukan satu klik **Aktifkan Suara** setelah browser dibuka atau dimuat ulang; status tersimpan di perangkat tersebut sampai diubah lagi.
- Suara hanya memakai rekaman lokal di `public/suara/`; tidak ada TTS eksternal.
- Suara panggilan memakai `public/suara/kata/loket.mp3` lalu `public/suara/angka/1.mp3` untuk `DAFTAR` atau `public/suara/angka/2.mp3` untuk `DAFTAR2`. Klip `public/suara/kata/pendaftaran.mp3` dan `public/suara/kata/pengaduan.mp3` tidak dipakai dan boleh dihapus.
- Cadangkan database secara berkala. Riwayat antrean dan log panggilan tidak dipangkas otomatis pada versi ini.
- Poster display disimpan di `storage/app/public/display/`; pastikan folder ini ikut cadangan/deploy dan `php artisan storage:link` sudah dijalankan.
- Setelah reset database di lingkungan pengembangan, poster dipulihkan otomatis dari file terbaru di folder `display` saat `/display` atau halaman Kelola Display dibuka. Jangan menghapus file di folder itu kecuali memang ingin menghapus poster.
- Jika loket tambahan ditambahkan, sediakan klip suara dan mapping loket sebelum dipakai.
- Halaman operator wajib diakses lewat HTTPS dan tidak boleh dibuka tanpa login.
