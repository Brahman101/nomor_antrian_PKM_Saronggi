# AGENTS.md

Panduan kerja untuk AI coding agent di proyek Sistem Antrean Loket Pendaftaran Puskesmas Saronggi.

## Mulai dari sini

- Baca PRD.md sebelum mengerjakan apa pun. PRD adalah sumber kebenaran.
- Bagian bertanda TBD di PRD belum disepakati. Jangan menebak: tanyakan kepada pemilik proyek, atau buat agar dapat diatur lewat pengaturan.
- Pemilik proyek adalah desainer UI/UX dengan latar software engineering dan paling akrab dengan Laravel. Jelaskan keputusan penting secara singkat agar dapat diperiksa.

## Lingkup

- Sistem hanya mengurus antrean loket pendaftaran.
- Ada tiga antrean terpisah: Loket A, Loket B, dan Loket C.
- Nomor berupa angka biasa (1, 2, 3, ...), direset setiap hari per loket.
- Tidak ada data poli, jenis MJKN/non-MJKN, prioritas, atau integrasi SIMPUS. Semua itu ditangani SIMPUS.
- Tidak ada cetak nomor dan tidak ada kiosk. Nomor ditampilkan di layar petugas penerima tamu.

## Stack

- Laravel (versi stabil terbaru), PHP
- Blade + Livewire untuk tampilan dinamis
- Laravel Breeze untuk login
- Database: MySQL (kode harus tetap portabel ke SQLite untuk pengujian)
- Layar display memperbarui diri lewat polling 2 sampai 3 detik (interval diatur lewat `ANTREAN_POLL_DETIK`)
- Dapat di-hosting publik dengan HTTPS; halaman operator wajib login, `/display` sengaja publik
- Registrasi mandiri dinonaktifkan; akun dibuat oleh pengelola lewat command

## Perintah

- Jalankan tes: `php artisan test`
- Jalankan server lokal: `php artisan serve`
- Reset database dengan data contoh: `php artisan migrate:fresh --seed`
- Data awal produksi (loket + pengaturan, tanpa akun demo): `php artisan db:seed --class=DataAwalSeeder`
- Buat akun admin produksi: `php artisan antrean:buat-admin`
- Buat akun petugas penerima tamu: `php artisan antrean:buat-penerima`
- Buat akun petugas loket: `php artisan antrean:buat-petugas --loket=A`
- Build aset: `npm run build`

Jalankan tes sebelum menyatakan suatu langkah selesai. Untuk deploy, build aset, gunakan `.env` produksi, dan jalankan `php artisan migrate --force`; jangan pernah menjalankan seed demo di produksi.

## Cara bekerja

- Satu langkah kecil per giliran, lalu berhenti dan tunggu pemilik proyek. Mulai dengan rencana singkat, bukan kode, bila langkahnya besar.
- Tes dulu untuk logika inti. Setiap aturan di PRD bagian 5 wajib punya tes (penomoran, reset harian, FIFO, batas panggilan, dilewati, dikembalikan, isolasi loket).
- Aturan penomoran dan pemilihan nomor berikutnya hanya di satu service. Jangan menyebarkan logika antrean ke controller atau tampilan.
- Penerbitan nomor aman dari nomor ganda: gunakan transaksi database dengan penguncian (lockForUpdate) dan batasan unik (loket_id, tanggal, nomor_urut).
- Nomor tidak memakai prefiks atau format kode. Batas panggil ulang berada di pengaturan, bukan tertulis mati di kode.
- Satu akun hanya terhubung ke satu loket. Petugas loket hanya boleh melihat dan memanggil antrean loketnya sendiri.
- Layar display menampilkan satu panggilan besar (nomor + loket) dan baris kecil status terakhir tiap loket.
- Nama tabel dan kolom mengikuti PRD bagian 8. Antarmuka berbahasa Indonesia.
- Zona waktu Asia/Jakarta; reset harian berdasarkan tanggal lokal.
- Gunakan komponen dan konvensi bawaan Laravel; hindari paket tambahan kecuali benar-benar perlu, dan sebutkan alasannya.
- Commit kecil dan sering, dengan pesan yang jelas, setiap satu langkah berhasil.

## Urutan pengerjaan

1. PRD v0.3 dan AGENTS
2. Migrasi dan model loket, antrean, dan akun; fungsi penerbitan nomor dan pemilihan nomor berikutnya, beserta tes
3. Login dan peran (penerima, petugas, admin); kelola loket
4. Halaman petugas penerima tamu: terbitkan nomor per loket
5. Halaman petugas loket: panggil, panggil ulang, lewati, selesai, daftar dilewati, kembalikan
6. Layar display ruang tunggu
7. Riwayat dan ekspor CSV
8. Seeder, command akun, build, dan checklist deploy

Jangan lompat ke langkah berikutnya sebelum langkah yang sedang dikerjakan lulus tes dan disetujui.

## Hal yang dilarang

- Menyimpan data identitas pasien (nama, alamat, NIK, nomor BPJS) dalam bentuk apa pun
- Menambah data poli, jenis MJKN/non-MJKN, prioritas, atau integrasi SIMPUS
- Menambah fitur di luar PRD bagian 6, atau mengerjakan hal di bagian 7
- Menambah cetak nomor atau kiosk tanpa persetujuan pemilik proyek
- Mengubah aturan bisnis di PRD tanpa persetujuan pemilik proyek
- Menghapus, melonggarkan, atau melewati tes agar lulus
- Membuka halaman operator tanpa login/HTTPS, atau menambah ketergantungan pada layanan eksternal di luar hosting
- Mengabaikan error: laporkan penyebabnya dan cara memperbaikinya

## Bila ragu

Berhenti dan tanyakan. Lebih baik satu pertanyaan singkat daripada asumsi yang diam-diam mengubah aturan bisnis.
