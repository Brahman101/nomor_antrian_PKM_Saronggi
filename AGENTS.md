# AGENTS.md

Panduan kerja untuk AI coding agent di proyek Sistem Antrean Daftar Ulang Puskesmas Saronggi.

## Mulai dari sini

- Baca PRD.md sebelum mengerjakan apa pun. PRD adalah sumber kebenaran.
- Bagian bertanda TBD di PRD belum disepakati. Jangan menebak: tanyakan kepada pemilik proyek, atau buat agar dapat diatur lewat pengaturan.
- Pemilik proyek adalah desainer UI/UX dengan latar software engineering dan paling akrab dengan Laravel. Jelaskan keputusan penting secara singkat agar dapat diperiksa.

## Stack

- Laravel (versi stabil terbaru), PHP
- Blade + Livewire untuk tampilan dinamis
- Laravel Breeze untuk login
- Database: MySQL (kode harus tetap portabel ke SQLite untuk pengujian)
- Layar display memperbarui diri lewat polling 2 sampai 3 detik (interval diatur lewat `ANTREAN_POLL_DETIK`)
- Dapat di-hosting publik dengan HTTPS; halaman operator wajib login, `/display` sengaja publik
- Registrasi mandiri dinonaktifkan; akun dibuat oleh admin/pengelola
- MJKN tidak mengambil nomor; antarmuka hanya menerbitkan non-MJKN (sementara, lihat PRD)

## Perintah

- Jalankan tes: `php artisan test`
- Jalankan server lokal: `php artisan serve`
- Reset database dengan data contoh: `php artisan migrate:fresh --seed`
- Data awal produksi (poli + pengaturan, tanpa akun demo): `php artisan db:seed --class=DataAwalSeeder`
- Buat akun admin produksi: `php artisan antrean:buat-admin`

Jalankan tes sebelum menyatakan suatu langkah selesai. Untuk deploy, build aset (`npm run build`), gunakan `.env` produksi, dan jalankan `php artisan migrate --force`; jangan pernah menjalankan seed demo di produksi.

## Cara bekerja

- Satu langkah kecil per giliran, lalu berhenti dan tunggu pemilik proyek. Mulai dengan rencana singkat, bukan kode, bila langkahnya besar.
- Tes dulu untuk logika inti. Setiap aturan di PRD bagian 5 wajib punya tes (penomoran, reset harian, prioritas, dilewati, dikembalikan).
- Aturan prioritas hanya di satu fungsi (pemilihan nomor berikutnya). Jangan menyebarkan logika prioritas ke controller atau tampilan.
- Penerbitan nomor aman dari nomor ganda: gunakan transaksi database dengan penguncian (lockForUpdate) dan batasan unik (poli, jenis, tanggal, nomor_urut).
- Format kode nomor dan batas panggil ulang berada di pengaturan, bukan tertulis mati di kode.
- Nama tabel dan kolom mengikuti PRD bagian 8. Antarmuka berbahasa Indonesia.
- Zona waktu Asia/Jakarta; reset harian berdasarkan tanggal lokal.
- Gunakan komponen dan konvensi bawaan Laravel; hindari paket tambahan kecuali benar-benar perlu, dan sebutkan alasannya.
- Commit kecil dan sering, dengan pesan yang jelas, setiap satu langkah berhasil.

## Urutan pengerjaan

1. Migrasi dan model poli dan antrean; fungsi penerbitan nomor dan pemilihan nomor berikutnya, beserta tes
2. Login dan peran (petugas, admin); kelola poli
3. Tampilan petugas loket: terbitkan nomor, daftar dilewati, kembalikan
4. Tampilan pemanggil: panggil, panggil ulang, lewati, selesai
5. Layar display ruang tunggu
6. Cetak nomor
7. Riwayat dan ekspor CSV
8. Opsional: suara panggilan, teks berjalan

Jangan lompat ke langkah berikutnya sebelum langkah yang sedang dikerjakan lulus tes dan disetujui.

## Hal yang dilarang

- Menyimpan data identitas pasien (nama, alamat, NIK, nomor BPJS) dalam bentuk apa pun
- Menambah fitur di luar PRD bagian 6, atau mengerjakan hal di bagian 7
- Mengubah aturan bisnis di PRD tanpa persetujuan pemilik proyek
- Menghapus, melonggarkan, atau melewati tes agar lulus
- Membuka halaman operator tanpa login/HTTPS, atau menambah ketergantungan pada layanan eksternal di luar hosting
- Mengabaikan error: laporkan penyebabnya dan cara memperbaikinya

## Bila ragu

Berhenti dan tanyakan. Lebih baik satu pertanyaan singkat daripada asumsi yang diam-diam mengubah aturan bisnis.
