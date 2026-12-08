# AGENTS.md

Panduan kerja untuk AI coding agent di proyek Sistem Antrean Loket Puskesmas Saronggi.

## Mulai dari sini

- Baca PRD.md sebelum mengerjakan apa pun. PRD adalah sumber kebenaran.
- Bagian bertanda TBD di PRD belum disepakati. Jangan menebak: tanyakan kepada pemilik proyek, atau buat agar dapat diatur lewat pengaturan.
- Pemilik proyek adalah desainer UI/UX dengan latar software engineering dan paling akrab dengan Laravel. Jelaskan keputusan penting secara singkat agar dapat diperiksa.

## Lingkup

- Sistem hanya mengurus antrean loket Pendaftaran Puskesmas Saronggi.
- Data awal ada dua loket: Loket Pendaftaran 1 (kode `DAFTAR`) dan Loket Pendaftaran 2 (kode `DAFTAR2`). Penomoran harian global, tetapi antrean menjadi milik loket yang menerbitkan. Menu kelola loket tetap tersedia untuk kemungkinan loket tambahan di masa depan.
- Admin dapat mengelola satu poster/flier gambar untuk display lewat halaman admin. Poster hanya gambar statis di disk public; bila tidak ada, slot disembunyikan. Jika referensi path di pengaturan hilang atau tidak valid, poster dipulihkan dari file gambar terbaru di folder `display`; hapus poster lewat admin menghapus semua file poster agar tidak dipulihkan lagi. Poster bukan data pasien dan bukan penentu antrean/prioritas/MJKN.
- Petugas loket menerbitkan nomor dan memanggil dari antrean loketnya sendiri. Tidak ada peran penerima tamu terpisah.
- Nomor berupa angka biasa (1, 2, 3, ...), direset setiap hari secara global. Nomor ditampilkan tiga digit (001, 002, ...).
- Tidak ada data atau status poli, MJKN/non-MJKN, prioritas, atau integrasi SIMPUS. Panel display hanya memuat teks edukasi statis; semua keputusan layanan ditangani SIMPUS.
- Cetak tiket demo memakai tombol dan dialog cetak browser dengan CSS sempit pada printer biasa; tidak ada cetak otomatis dan tidak ada kiosk. Nomor tetap ditampilkan di layar petugas loket.
- Kartu nomor baru menampilkan peringatan lembut agar tiket dicetak atau diserahkan sebelum memanggil nomor berikutnya, dengan tombol `Sudah Diserahkan` sebagai bypass manual. Ini hanya peringatan untuk nomor baru yang sedang tampil: jangan memblokir Terbitkan/Panggil, jangan mengubah status antrean, dan jangan menambah penyimpanan/audit baru.
- Suara panggilan memakai rekaman lokal di `/display`. Log panggilan dipakai agar setiap panggilan dan panggil ulang diumumkan.

## Stack

- Laravel (versi stabil terbaru), PHP
- Blade + Livewire untuk tampilan dinamis
- Laravel Breeze untuk login
- Database: MySQL (kode harus tetap portabel ke SQLite untuk pengujian)
- Layar display memperbarui diri lewat polling 2 sampai 3 detik (interval diatur lewat `ANTREAN_POLL_DETIK`)
- Deployment operasional: server lokal puskesmas (LAN) pada satu laptop Windows khusus sebagai server + display; akses lewat Wi-Fi yang sama, tanpa hosting publik/internet publik. Halaman operator wajib login; `/display` sengaja dapat dibuka tanpa login di jaringan lokal.
- Mode HTTP-LAN disetujui (`SESSION_SECURE_COOKIE=false`); Wi-Fi harus terlindungi dan akun memakai kata sandi kuat.
- Registrasi mandiri dinonaktifkan; akun dibuat oleh pengelola lewat command
- Suara memakai file rekaman lokal di `public/suara/`; tidak ada layanan TTS eksternal

## Perintah

- Jalankan tes: `php artisan test`
- Jalankan server lokal: `php artisan serve`
- Reset database dengan data contoh: `php artisan migrate:fresh --seed`
- Data awal produksi (loket + pengaturan, tanpa akun demo): `php artisan db:seed --class=DataAwalSeeder`
- Buat akun admin produksi: `php artisan antrean:buat-admin`
- Buat akun petugas loket: `php artisan antrean:buat-petugas --loket=DAFTAR` atau `--loket=DAFTAR2`
- Build aset: `npm run build`
- Checklist deploy: `DEPLOY.md`

Jalankan tes sebelum menyatakan suatu langkah selesai. Untuk deploy LAN, ikuti `DEPLOY.md`: siapkan `.env` HTTP-LAN, jalankan `migrate --force`, `storage:link`, `db:seed --class=DataAwalSeeder` saja, buat akun lewat command, lalu jalankan server agar dapat diakses perangkat LAN. Jangan pernah menjalankan seed demo di produksi/operasional.

## Cara bekerja

- Satu langkah kecil per giliran, lalu berhenti dan tunggu pemilik proyek. Mulai dengan rencana singkat, bukan kode, bila langkahnya besar.
- Tes dulu untuk logika inti. Setiap aturan di PRD bagian 5 wajib punya tes (penomoran global, reset harian, urutan nomor per loket, batas panggilan, dilewati, dikembalikan, isolasi panggilan, log panggilan, pengumuman suara).
- Aturan penomoran dan pemilihan nomor berikutnya hanya di satu service. Jangan menyebarkan logika antrean ke controller atau tampilan.
- Pemilihan nomor berikutnya memakai nomor urut terkecil di antara nomor yang diterbitkan loket tersebut, bukan waktu antre. Nomor yang dikembalikan ke antrean mengikuti nomor urutnya dan tetap milik loket penerbit.
- Penerbitan nomor aman dari nomor ganda: gunakan transaksi database dengan penguncian baris `penomoran_harian` (lockForUpdate) dan batasan unik (tanggal, nomor_urut).
- Nomor tidak memakai prefiks atau format kode. Nomor tampil tiga digit. Batas panggil ulang berada di pengaturan, bukan tertulis mati di kode.
- Tombol Terbitkan Nomor dinonaktifkan selama permintaan, memakai `wire:target="terbitkan"` agar aksi lain tidak ikut menonaktifkannya, dan memakai konfirmasi sederhana sebelum menyimpan. Tidak memakai nonce.
- Satu akun petugas hanya terhubung ke satu loket. Petugas loket menerbitkan nomor, mencetak tiket, dan memanggil dari antrean loketnya, tetapi hanya boleh mengelola nomor yang diterbitkan loketnya. Admin tidak mengoperasikan antrean, tetapi dapat mencetak ulang tiket dari riwayat.
- Sebelum memanggil nomor berikutnya, nomor yang sedang dipanggil di loket itu harus selesai atau dilewati, termasuk dilewati karena batas panggil. Aturan ini berlaku per loket; nomor aktif di loket lain tidak memblokir.
- Nomor menyimpan loket penerbit di `diterbitkan_oleh_loket_id`. Nama loket penerbit tampil di kartu nomor baru dan tabel monitoring petugas; jangan tampilkan di display, riwayat admin, atau ekspor CSV. Tiket cetak boleh memuat nomor, tanggal/jam terbit, nama loket penerbit, dan teks edukasi menunggu panggilan; tidak boleh memuat data pasien/poli/MJKN/prioritas.
- Tabel monitoring di halaman petugas bersifat read-only dan menampilkan nomor kedua loket untuk kerja sama; belum ada aksi intervensi lintas loket. Hanya tautan Cetak Tiket untuk nomor milik loket petugas yang boleh tersedia di tabel ini.
- Log panggilan dibuat dalam transaksi yang sama dengan perubahan status antrean. Jangan menulis log untuk panggil ulang yang berubah menjadi dilewati.
- Display hanya memutar log panggilan baru. Jangan memutar ulang panggilan lama saat display dibuka atau dimuat ulang.
- Layar display memakai dua kolom: kiri berisi satu panggilan besar (nomor + loket) dan dua kartu nomor selanjutnya (satu per loket; kosong menampilkan `Tidak ada antrean`) di bagian tengah, dengan panel ringkas `Cara Mengambil Nomor` paling bawah; kanan terfokus pada poster dengan kartu `Pasien Non-MJKN` di ujung kiri dan `Mobile JKN` di ujung kanan dalam satu baris di bawahnya, dan slot poster disembunyikan bila tidak ada. Suara hanya diputar di display dan diakhiri nomor loket (`Loket 1`/`Loket 2`) memakai klip digit yang sudah ada.
- Nama tabel dan kolom mengikuti PRD bagian 8. Antarmuka berbahasa Indonesia.
- Zona waktu Asia/Jakarta; reset harian berdasarkan tanggal lokal.
- Gunakan komponen dan konvensi bawaan Laravel; hindari paket tambahan kecuali benar-benar perlu, dan sebutkan alasannya.
- Commit kecil dan sering, dengan pesan yang jelas, setiap satu langkah berhasil dan disetujui pemilik proyek.

## Urutan pengerjaan

1. PRD v0.5 dan AGENTS
2. Migrasi dan model loket, antrean, dan penomoran_harian; fungsi penerbitan nomor dan pemilihan nomor berikutnya, beserta tes
3. Login dan peran (petugas, admin); kelola loket
4. Halaman petugas loket: terbitkan nomor global
5. Halaman petugas loket: panggil dari antrean global, panggil ulang, lewati, selesai, daftar dilewati, kembalikan
6. Layar display ruang tunggu
7. Suara panggilan dan log panggilan
8. Riwayat dan ekspor CSV
9. Seeder, command akun, build, dan checklist deploy

Jangan lompat ke langkah berikutnya sebelum langkah yang sedang dikerjakan lulus tes dan disetujui.

## Hal yang dilarang

- Menyimpan data identitas pasien (nama, alamat, NIK, nomor BPJS) dalam bentuk apa pun
- Menambah data/status poli atau MJKN/non-MJKN, prioritas, atau integrasi SIMPUS
- Menambah fitur di luar PRD bagian 6, atau mengerjakan hal di bagian 7
- Menambah cetak otomatis, kiosk, paket print/PDF eksternal, atau mengubah tiket menjadi media data pasien/MJKN/prioritas tanpa persetujuan pemilik proyek
- Menambah layanan TTS eksternal/cloud atau paket suara baru tanpa persetujuan pemilik proyek
- Mengubah aturan bisnis di PRD tanpa persetujuan pemilik proyek
- Menghapus, melonggarkan, atau melewati tes agar lulus
- Membuka halaman operator tanpa login, atau menambah ketergantungan pada layanan eksternal/internet publik untuk operasional inti
- Mengabaikan error: laporkan penyebabnya dan cara memperbaikinya

## Bila ragu

Berhenti dan tanyakan. Lebih baik satu pertanyaan singkat daripada asumsi yang diam-diam mengubah aturan bisnis.
