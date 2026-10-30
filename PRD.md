# PRD: Sistem Antrean Loket Pendaftaran Puskesmas Saronggi

Status: Draf v0.3 (31 Oktober 2026)
Pemilik: Brahman
Sifat sistem: Sementara (jembatan) sampai puskesmas memakai sistem terpusat yang juga menangani antrean loket pendaftaran.

Dokumen ini adalah sumber kebenaran untuk apa yang dibangun. Bagian bertanda TBD belum disepakati dengan pihak puskesmas. Jangan menebak jawabannya: tanyakan atau buat agar dapat diatur lewat pengaturan.

## 1. Latar belakang dan tujuan

Puskesmas Saronggi memakai sistem puskesmas terpusat (SIMPUS) untuk pendaftaran, tujuan poli, rekam medis, dan kebijakan MJKN. SIMPUS menentukan pasien menuju poli mana dan apakah pasien MJKN atau bukan. Sistem ini tidak memiliki tempat untuk data tersebut dan tidak akan diintegrasikan dengan SIMPUS.

Kebutuhan yang tersisa adalah antrean di loket pendaftaran: pasien datang, mengambil nomor, menunggu, lalu dipanggil ke salah satu loket. Setelah dilayani di loket, urusan tujuan poli dan prioritas MJKN sepenuhnya berada di SIMPUS.

**Pembaruan 31 Oktober 2026.** Lingkup dipersempit secara tegas: sistem ini hanya mengurus antrean loket pendaftaran. Tidak ada data poli, tidak ada jenis MJKN/non-MJKN, dan tidak ada prioritas. Ada tiga antrean terpisah, yaitu Loket A, Loket B, dan Loket C. Nomor berupa angka biasa (1, 2, 3, ...) dan direset setiap hari per loket.

Tujuan:

- Pasien dipanggil lewat nomor, bukan nama dan asal.
- Nomor yang sedang dipanggil tampil jelas di ruang tunggu.
- Petugas loket dapat memanggil, memanggil ulang, melewati, dan menyelesaikan antrean loketnya sendiri.
- Sistem tetap kecil, stabil, dan mudah digantikan.

## 2. Prinsip desain

- Kecil dan tegas. Hanya fitur di bagian 6. Hal lain masuk bagian 7.
- Tidak menyimpan identitas pasien. Sistem hanya mengenal nomor, loket, dan waktu.
- Tiga antrean terpisah: Loket A, Loket B, dan Loket C. Nomor yang sama boleh muncul di loket berbeda pada hari yang sama.
- Nomor polos tanpa prefiks, contoh 1, 2, 3. Penomoran direset setiap hari per loket.
- Dapat di-hosting publik dengan HTTPS; halaman operator wajib login, sedangkan layar display sengaja publik.
- Mudah dipindahkan. Riwayat antrean dapat diekspor ke CSV.
- Aturan penomoran dan pemilihan nomor berikutnya berada di satu tempat agar mudah diubah.

## 3. Pengguna dan peran

| Peran | Kebutuhan |
| --- | --- |
| Petugas penerima tamu | Menentukan loket tujuan pasien dan menerbitkan nomor lewat sistem; melihat jumlah antrean menunggu per loket |
| Petugas loket A/B/C | Memanggil nomor berikutnya, memanggil ulang, melewati, menyelesaikan, dan mengembalikan nomor dilewati; hanya untuk loketnya sendiri |
| Admin | Mengelola loket, riwayat, ekspor, dan akun lewat command; belum ada UI manajemen pengguna |
| Pasien | Membawa nomor, melihat layar ruang tunggu, mendengar panggilan |

Satu akun hanya terhubung ke satu loket. Akun petugas penerima tamu terpisah dari akun petugas loket.

## 4. Alur utama

1. Pasien datang ke meja penerima tamu.
2. Petugas penerima tamu menentukan loket (A, B, atau C) dan menerbitkan nomor lewat sistem.
3. Sistem menampilkan nomor yang baru diterbitkan. Petugas memberitahukan nomor dan loket kepada pasien. Tidak ada cetak nomor.
4. Pasien menunggu di ruang tunggu.
5. Petugas loket memanggil nomor berikutnya dari antrean loketnya. Nomor dan nama loket tampil di layar.
6. Pasien menuju loket dan dilayani. Petugas menandai selesai.
7. Tujuan poli dan status MJKN dicatat dan diatur di SIMPUS, bukan di sistem ini.

## 5. Aturan bisnis

**BR-1. Penomoran.** Setiap loket memiliki penghitung sendiri per hari. Nomor berupa angka biasa mulai dari 1 dan naik satu setiap penerbitan. Reset otomatis terjadi pada pergantian tanggal lokal Asia/Jakarta. Nomor yang sama boleh muncul di loket berbeda pada hari yang sama.

**BR-2. FIFO per loket.** Nomor berikutnya untuk suatu loket adalah antrean berstatus menunggu dengan waktu antre paling awal. Bila waktu antre sama, id yang lebih kecil dipilih. Antrean berstatus dilewati tidak ikut dipilih.

**BR-3. Batas panggilan.** Setiap nomor boleh dipanggil maksimal sejumlah batas (default 2 panggilan total: panggilan pertama dan satu panggil ulang). Bila operator memanggil ulang lagi sehingga jumlah panggilan melebihi batas, status berubah menjadi dilewati. Batas disimpan di pengaturan.

**BR-4. Pasien tidak hadir.** Nomor yang sudah dipanggil dan tidak dihadiri tetap dapat dipanggil ulang. Setelah melewati batas panggilan, status menjadi dilewati. Pasien yang datang setelah itu menghadap petugas loket.

**BR-5. Mengembalikan nomor yang dilewati.** Petugas loket dapat mengembalikan nomor dilewati ke status menunggu. Waktu antre diperbarui ke waktu pengembalian sehingga nomor itu berada di belakang antrean loket tersebut. Nomor tetap sama.

**BR-6. Tanpa data pasien.** Tidak ada kolom nama, alamat, NIK, nomor BPJS, atau data identitas lain di sistem ini.

**BR-7. Tanpa prioritas dan tanpa poli.** Tidak ada prioritas MJKN, lansia, ibu hamil, atau darurat di sistem ini. Tidak ada data poli tujuan. Semua itu menjadi kewenangan SIMPUS.

**BR-8. Isolasi loket.** Setiap petugas loket hanya dapat melihat dan memanggil antrean loketnya sendiri. Admin dapat melihat seluruh loket untuk keperluan riwayat dan ekspor.

## 6. Fitur Fase 1 (termasuk)

Inti (wajib):

- F1. Login petugas dan admin
- F2. Kelola loket (kode, nama, aktif); data awal Loket A, B, dan C
- F3. Terbitkan nomor oleh petugas penerima tamu: pilih loket, tampilkan nomor baru, dan jumlah antrean menunggu per loket
- F4. Tampilan petugas loket: panggil berikutnya, panggil ulang, lewati, selesai; hanya untuk loket yang terhubung ke akun
- F5. Daftar nomor dilewati per loket dengan tombol kembalikan ke antrean
- F6. Layar display ruang tunggu: satu panggilan besar berisi nomor dan nama loket, ditambah baris kecil status terakhir tiap loket; kontras tinggi, terbaca dari sekitar 5 meter
- F7. Riwayat antrean (nomor, loket, waktu ambil, waktu dipanggil, waktu selesai) dan ekspor CSV untuk admin

Pendukung:

- Pembuatan akun petugas loket dan petugas penerima tamu lewat command; belum ada UI manajemen pengguna
- Indikator koneksi terputus dan pemulihan otomatis pada layar display
- Interval polling display dapat diatur lewat `ANTREAN_POLL_DETIK`

## 7. Di luar cakupan (tidak termasuk)

- Data identitas pasien, rekam medis, farmasi, pembayaran
- Integrasi SIMPUS/MJKN, data poli, dan prioritas MJKN
- Kiosk mandiri, cetak nomor, notifikasi WhatsApp/SMS, aplikasi mobile
- Suara panggilan dan teks berjalan
- Laporan analitik lengkap
- UI manajemen pengguna; akun dibuat lewat command

## 8. Model data awal

- loket: id, kode (unik), nama, aktif
- antrean: id, loket_id, tanggal, nomor_urut, status (menunggu | dipanggil | selesai | dilewati), jumlah_panggil, waktu_antri, waktu_dipanggil, waktu_selesai
  - Unik: (loket_id, tanggal, nomor_urut)
  - Nomor yang ditampilkan adalah nomor_urut; tidak ada kolom kode atau prefiks
- users: id, name, email, password, peran (petugas | penerima | admin), loket_id (nullable)
  - Petugas loket wajib memiliki loket_id; penerima dan admin tidak
- pengaturan: kunci, nilai, deskripsi
  - Kunci yang dipakai: batas_panggil_ulang

Penerbitan nomor harus aman dari nomor ganda saat dua petugas bekerja bersamaan. Gunakan transaksi database dengan penguncian baris loket (lockForUpdate) dan batasan unik (loket_id, tanggal, nomor_urut).

## 9. Persyaratan non-fungsional

- Dapat di-hosting publik dengan HTTPS; perangkat lain membuka lewat browser. Aplikasi dan database berada di penyedia hosting; operasional bergantung pada koneksi internet puskesmas.
- Data tersimpan permanen; ketersediaan bergantung pada penyedia hosting (backup dan pemulihan menjadi tanggung jawab penyedia dan pengelola).
- Layar display memperbarui diri tanpa interaksi (polling 2 sampai 3 detik pada versi awal; interval dapat diatur).
- Antarmuka berbahasa Indonesia, sederhana, tombol besar, mudah dipakai petugas yang sibuk.
- Halaman operator tidak boleh dapat diakses tanpa login dan wajib melalui HTTPS. Registrasi mandiri dinonaktifkan; akun dibuat oleh pengelola.
- Tidak ada cetak nomor dan tidak ada kiosk. Nomor ditampilkan di layar petugas penerima tamu dan diberitahukan kepada pasien.
- Zona waktu Asia/Jakarta; reset harian berdasarkan tanggal lokal.

## 10. Pertanyaan terbuka

1. Apakah nama final loket tetap A, B, dan C, atau akan diganti nama ruangan?
2. Apakah satu akun petugas penerima tamu cukup untuk seluruh jam operasional?
3. Apakah baris status terakhir tiap loket di layar display sudah sesuai kebutuhan ruang tunggu?
4. Penyedia hosting, kepemilikan akun/domain, dan sumber anggaran biaya berulang?
5. Apakah internet puskesmas stabil dan apakah ada koneksi cadangan?
6. Apakah admin memerlukan UI manajemen akun, atau command sudah cukup?
7. Apakah nanti diperlukan cetak nomor atau kiosk mandiri? Untuk sekarang tidak termasuk.

## 11. Kriteria selesai (skenario uji)

- Petugas penerima tamu menerbitkan nomor untuk Loket A, B, dan C; masing-masing mulai dari 1 pada hari yang sama.
- Dua petugas menerbitkan nomor bersamaan untuk loket yang sama: tidak ada nomor ganda.
- Hari berganti: nomor setiap loket kembali ke 1.
- Nomor menunggu dipanggil sesuai FIFO per loket; nomor dilewati tidak ikut dipilih.
- Petugas Loket A memanggil nomor berikutnya; layar menampilkan nomor dan Loket A, serta baris status A diperbarui.
- Petugas Loket A tidak dapat melihat atau memanggil antrean Loket B.
- Nomor dipanggil ulang sampai batas: status berubah menjadi dilewati dan tidak ikut dipilih lagi.
- Nomor dilewati dikembalikan petugas loket: kembali berstatus menunggu di belakang antrean loket tersebut.
- Layar display berubah dalam beberapa detik setelah pemanggilan.
- Laptop display dimatikan/dinyalakan kembali atau internet terputus: display pulih otomatis setelah koneksi kembali.
- Halaman operator tanpa login dialihkan ke login; `/display` dapat dibuka tanpa login; `/register` mengembalikan 404.
- Ekspor CSV menghasilkan riwayat yang benar, termasuk loket dan nomor.
- Tidak ada data poli atau jenis MJKN di sistem.

## 12. Riwayat perubahan

v0.1 (2026-10-17): draf awal dari hasil wawancara Puskesmas Saronggi.
v0.2 (2026-10-26): MJKN tidak mengambil nomor; antarmuka hanya menerbitkan non-MJKN dan prioritas MJKN tidak aktif sementara. Hosting publik dengan HTTPS disetujui karena puskesmas belum memiliki server lokal; registrasi mandiri dinonaktifkan. Display memakai interval polling yang dapat diatur.
v0.3 (2026-10-31): lingkup dipersempit menjadi antrean loket pendaftaran saja. Poli, MJKN, dan prioritas dihapus karena ditangani SIMPUS. Tiga antrean terpisah (Loket A/B/C), nomor polos per loket, satu akun per loket, petugas penerima tamu menerbitkan nomor, tanpa cetak/kiosk, dan display satu panggilan besar dengan baris status per loket.
