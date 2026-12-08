# PRD: Sistem Antrean Loket Puskesmas Saronggi

Status: Draf v0.22 (7 Desember 2026)
Pemilik: Brahman
Sifat sistem: Sementara (jembatan) sampai puskesmas memakai sistem terpusat yang juga menangani antrean loket.

Dokumen ini adalah sumber kebenaran untuk apa yang dibangun. Bagian bertanda TBD belum disepakati dengan pihak puskesmas. Jangan menebak jawabannya: tanyakan atau buat agar dapat diatur lewat pengaturan.

## 1. Latar belakang dan tujuan

Puskesmas Saronggi memakai sistem puskesmas terpusat (SIMPUS) untuk pendaftaran, tujuan poli, rekam medis, dan kebijakan MJKN. SIMPUS menentukan pasien menuju poli mana dan apakah pasien MJKN atau bukan. Sistem ini tidak memiliki tempat untuk data tersebut dan tidak akan diintegrasikan dengan SIMPUS.

Kebutuhan yang tersisa adalah antrean di loket puskesmas: pasien datang, mengambil nomor, menunggu, lalu dipanggil ke salah satu loket. Setelah dilayani di loket, urusan tujuan poli dan prioritas MJKN sepenuhnya berada di SIMPUS.

**Pembaruan 9 November 2026.** Lingkup disesuaikan dengan SOP Puskesmas Saronggi: hanya ada Loket Pendaftaran. Tidak ada petugas penerima tamu terpisah; petugas loket menerbitkan nomor sekaligus memanggil nomor berikutnya. Nomor berupa angka biasa, ditampilkan tiga digit (001, 002, ...), dan direset setiap hari. Display ruang tunggu mengumumkan nomor dan Loket Pendaftaran lewat rekaman suara lokal.

SOP pasien baru dan pasien lama tetap menjadi acuan kerja petugas, tetapi hanya langkah pengambilan nomor, pemanggilan, dan penantian yang dibantu sistem. Langkah identitas, keluhan, SIMPUS, kartu berobat, rekam medis, dan distribusi klaster dilakukan di luar sistem.

Tujuan:

- Pasien dipanggil lewat nomor, bukan nama dan asal.
- Nomor yang sedang dipanggil tampil jelas di ruang tunggu.
- Panggilan nomor dan loket terdengar jelas di ruang tunggu.
- Petugas loket dapat menerbitkan nomor, memanggil dari antrean global, memanggil ulang, melewati, menyelesaikan, dan mengembalikan nomor dilewati.
- Sistem tetap kecil, stabil, dan mudah digantikan.

## 2. Prinsip desain

- Kecil dan tegas. Hanya fitur di bagian 6. Hal lain masuk bagian 7.
- Tidak menyimpan identitas pasien. Sistem hanya mengenal nomor, loket, dan waktu.
- Satu antrean global untuk Loket Pendaftaran. Loket tujuan ditetapkan saat nomor dipanggil.
- Nomor polos tanpa prefiks, contoh 1, 2, 3. Penomoran bersifat global dan direset setiap hari. Nomor ditampilkan tiga digit (001, 002, ...).
- Berjalan di server lokal puskesmas (LAN) pada satu laptop Windows khusus sebagai server + display. Halaman operator wajib login; layar display sengaja dapat dibuka tanpa login di dalam jaringan yang sama. Akses cukup dalam jaringan Wi-Fi puskesmas (tanpa hosting publik/internet publik).
- Mudah dipindahkan. Riwayat antrean dapat diekspor ke CSV.
- Aturan penomoran dan pemilihan nomor berikutnya berada di satu tempat agar mudah diubah.
- Suara panggilan memakai rekaman lokal yang disajikan sebagai aset statis. Tidak ada ketergantungan pada layanan TTS eksternal.

## 3. Pengguna dan peran

| Peran | Kebutuhan |
| --- | --- |
| Petugas loket Pendaftaran | Menerbitkan nomor dari antrean global, mencetak tiket nomor baru dan mencetak ulang tiket milik loketnya, melihat jumlah antrean menunggu, memanggil nomor berikutnya, memanggil ulang, melewati, menyelesaikan, dan mengembalikan nomor dilewati; tidak memilih loket |
| Admin | Mengelola loket, riwayat, ekspor, akun lewat command, dan mencetak ulang tiket dari riwayat; belum ada UI manajemen pengguna |
| Pasien | Mengambil nomor, melihat layar ruang tunggu, mendengar panggilan |

Satu akun petugas hanya terhubung ke satu loket. Admin tidak terhubung ke loket dan tidak mengoperasikan antrean.

## 4. Alur utama

1. Pasien datang ke Loket Pendaftaran.
2. Petugas loket menerbitkan nomor lewat sistem. Tidak ada pilihan loket.
3. Sistem menampilkan nomor yang baru diterbitkan dalam format tiga digit. Petugas memberitahukan nomor kepada pasien dan dapat mencetak tiket demo lewat tombol Cetak Tiket. Tiket boleh tidak dicetak; mencetak tidak mengubah status antrean. Tidak ada cetak otomatis dan tidak ada kiosk.
4. Pasien menunggu di ruang tunggu dengan tiket (bila dicetak) atau nomor yang diberitahukan petugas.
5. Petugas loket memanggil nomor berikutnya dari antrean global. Sistem menetapkan loket pemanggil. Nomor dan nama loket tampil di layar dan diumumkan lewat suara.
6. Pasien menuju loket dan dilayani sesuai SOP pasien baru atau pasien lama. Petugas menandai selesai.
7. Langkah identitas, keluhan, SIMPUS, kartu berobat, rekam medis, distribusi klaster, tujuan poli, dan status MJKN dilakukan di luar sistem ini.

## 5. Aturan bisnis

**BR-1. Penomoran global.** Setiap tanggal memiliki satu penghitung global. Nomor berupa angka biasa mulai dari 1 dan naik satu setiap penerbitan. Reset otomatis terjadi pada pergantian tanggal lokal Asia/Jakarta. Nomor yang sama tidak boleh terbit dua kali pada tanggal yang sama. Nomor disimpan sebagai integer dan ditampilkan tiga digit (001, 002, ...). Penerbitan memakai tabel `penomoran_harian` sebagai pengunci.

**BR-2. Antrean per loket penerbit.** Nomor berikutnya untuk sebuah loket adalah antrean berstatus menunggu yang diterbitkan oleh loket tersebut dengan nomor urut terkecil pada tanggal tersebut. Nomor tetap berasal dari penghitung global BR-1. Waktu antre tidak dipakai sebagai penentu urutan. Antrean berstatus dilewati tidak ikut dipilih.

**BR-3. Batas panggilan.** Setiap nomor boleh dipanggil maksimal sejumlah batas (default 2 panggilan total: panggilan pertama dan satu panggil ulang). Bila operator memanggil ulang lagi sehingga jumlah panggilan melebihi batas, status berubah menjadi dilewati. Batas disimpan di pengaturan.

**BR-4. Pasien tidak hadir.** Nomor yang sudah dipanggil dan tidak dihadiri tetap dapat dipanggil ulang. Setelah melewati batas panggilan, status menjadi dilewati. Pasien yang datang setelah itu menghadap petugas loket; petugas dapat mengembalikan nomor ke antrean bila diperlukan.

**BR-5. Mengembalikan nomor yang dilewati.** Petugas loket penerbit dapat mengembalikan nomor dilewati ke status menunggu. `loket_id` dikosongkan, `diterbitkan_oleh_loket_id` tetap, dan nomor tetap sama. Nomor kembali ke daftar menunggu loket penerbit sesuai nomor urutnya.

**BR-6. Tanpa data pasien.** Tidak ada kolom nama, alamat, NIK, nomor BPJS, atau data identitas lain di sistem ini. Log panggilan juga tidak menyimpan data identitas.

**BR-7. Tanpa prioritas dan tanpa poli.** Tidak ada prioritas MJKN, lansia, ibu hamil, atau darurat di sistem ini. Tidak ada data poli tujuan. Semua itu menjadi kewenangan SIMPUS.

**BR-8. Isolasi panggilan.** Petugas loket hanya dapat melihat nomor menunggu, memanggil berikutnya, memanggil ulang, melewati, menyelesaikan, atau mengembalikan nomor yang diterbitkan oleh loketnya. Tabel monitoring read-only di halaman petugas menampilkan seluruh nomor hari ini untuk kerja sama antarloket, tanpa tombol aksi antrean; tautan Cetak Tiket hanya untuk nomor milik loket petugas. Admin dapat melihat riwayat, mencetak ulang tiket, dan mengekspor tanpa mengoperasikan antrean.

**BR-9. Log panggilan.** Setiap panggilan atau panggil ulang yang menghasilkan status dipanggil menulis satu baris log panggilan yang tidak diubah: antrean, loket, nomor, jumlah panggilan, jenis, dan waktu. Panggil ulang yang melewati batas dan mengubah status menjadi dilewati tidak menulis log panggilan. Log dipakai display untuk mengumumkan setiap panggilan secara berurutan, termasuk panggilan yang terjadi cepat berturut-turut.

**BR-10. Pengumuman suara.** Display mengumumkan nomor dan nomor loket tujuan (`Loket 1` atau `Loket 2`) untuk setiap log panggilan baru, sekali per log. Nama lengkap loket tetap tampil di layar. Suara memakai rekaman lokal; tidak ada TTS eksternal. Panggilan lama tidak diputar ulang saat display dibuka. Jika suara belum aktif karena kebijakan autoplay browser, petugas mengaktifkannya sekali lewat tombol di display.

**BR-11. Satu panggilan aktif per loket.** Sebelum sebuah loket memanggil nomor berikutnya, nomor yang sedang dipanggil di loket itu harus selesai atau dilewati, termasuk dilewati karena batas panggil. Aturan ini berlaku per loket; nomor aktif di loket lain tidak memblokir loket yang berbeda.

**BR-12. Cetak tiket demo.** Tiket dapat dicetak lewat tombol Cetak Tiket memakai dialog cetak browser dengan CSS sempit; tidak ada cetak otomatis atau kiosk. Tiket hanya memuat nomor tiga digit, tanggal dan jam terbit, nama loket penerbit, serta teks edukasi menunggu panggilan; tanpa data identitas, poli, MJKN, atau prioritas. Petugas hanya dapat mencetak tiket antrean yang diterbitkan loketnya; admin dapat mencetak ulang dari riwayat. Cetak ulang tersedia dari kartu nomor baru, riwayat admin, dan baris monitoring milik loket petugas. Mencetak atau mencetak ulang tidak mengubah status antrean dan tidak menulis log panggilan. Kartu nomor baru menampilkan peringatan lembut agar nomor dicetak atau diserahkan ke pasien sebelum memanggil nomor berikutnya. Petugas dapat menekan tombol `Sudah Diserahkan` sebagai bypass manual, termasuk saat printer bermasalah. Peringatan dan status penyerahan hanya berlaku untuk nomor baru yang sedang tampil, tidak memblokir Terbitkan/Panggil, tidak mengubah status antrean, dan bukan audit trail.

## 6. Fitur Fase 1 (termasuk)

Inti (wajib):

- F1. Login petugas dan admin
- F2. Kelola loket (kode, nama, aktif); data awal dua loket: `Loket Pendaftaran 1` (kode `DAFTAR`) dan `Loket Pendaftaran 2` (kode `DAFTAR2`). Menu dipertahankan untuk kemungkinan loket tambahan di masa depan.
- F3. Terbitkan nomor oleh petugas loket di halaman loket: tampilkan nomor baru tiga digit, jumlah antrean menunggu loket tersebut, dan nama loket penerbit hanya di kartu nomor baru petugas; tidak ada pilihan loket. Tombol Terbitkan dinonaktifkan selama permintaan, memakai `wire:target="terbitkan"`, dan meminta konfirmasi sederhana sebelum menyimpan. Kartu nomor baru menyediakan tombol Cetak Tiket dan peringatan lembut penyerahan dengan tombol Sudah Diserahkan (BR-12).
- F4. Tampilan petugas loket: panggil berikutnya dari antrean loketnya sendiri, panggil ulang, lewati, selesai; hanya untuk nomor yang diterbitkan oleh loket tersebut. Loket belum boleh memanggil nomor berikutnya selama nomor yang sedang dipanggil belum selesai atau dilewati (BR-11).
- F5. Daftar nomor dilewati loket penerbit dengan tombol kembalikan ke antrean loket tersebut
- F6. Layar display ruang tunggu dua kolom. Kolom kiri menampilkan satu panggilan besar berisi nomor dan nama loket serta dua kartu nomor selanjutnya (satu per loket; kartu kosong menampilkan `Tidak ada antrean`) di bagian tengah, dengan panel ringkas `Cara Mengambil Nomor` diposisikan paling bawah. Kolom kanan menampilkan poster/flier gambar sebagai elemen utama, dengan kartu `Pasien Non-MJKN` di ujung kiri dan kartu `Mobile JKN` di ujung kanan dalam satu baris di bawah poster. Slot poster disembunyikan bila tidak ada poster. Nomor tiga digit, kontras tinggi, terbaca dari sekitar 5 meter. Teks informasi hanya edukasi, bukan data pasien, penentu antrean, prioritas, atau integrasi MJKN.
- F7. Riwayat antrean (nomor, loket pemanggil, waktu ambil, waktu dipanggil, waktu selesai), tautan cetak ulang tiket, dan ekspor CSV untuk admin
- F8. Suara panggilan lokal di display: nomor dan nomor loket (`Loket 1` atau `Loket 2`), diputar setiap panggil dan panggil ulang, dengan tombol aktifkan suara dan batas backlog
- F9. Tabel monitoring antrean hari ini read-only di halaman petugas: nomor, loket penerbit, loket pemanggil, status, dan waktu; tanpa tombol aksi antrean dan tanpa data pasien. Tautan Cetak Tiket hanya tersedia untuk nomor milik loket petugas.
- F10. Admin mengelola satu poster/flier gambar di layar display: unggah, ganti, atau hapus. Poster hanya gambar statis (JPG/PNG/WebP, maks. 2 MB), bukan pengganti informasi antrean, dan tidak memuat data pasien/prioritas/MJKN. Jika tidak ada poster, slot disembunyikan.
- F11. Cetak tiket antrean demo: tombol Cetak Tiket pada kartu nomor baru, serta cetak ulang dari riwayat admin dan tabel monitoring petugas untuk nomor milik loketnya. Tiket memakai dialog cetak browser dengan CSS sempit, printer biasa, tanpa paket tambahan, dan tanpa data pasien/prioritas/MJKN.

Pendukung:

- Pembuatan akun admin dan petugas loket lewat command; belum ada UI manajemen pengguna
- Indikator koneksi terputus dan pemulihan otomatis pada layar display
- Interval polling display dapat diatur lewat `ANTREAN_POLL_DETIK`
- Log panggilan disimpan sebagai riwayat panggilan dan sumber pengumuman suara
- Backlog suara dibatasi lewat pengaturan aplikasi agar display yang baru menyala tidak memutar panggilan lama

## 7. Di luar cakupan (tidak termasuk)

- Data identitas pasien, rekam medis, farmasi, pembayaran
- Langkah SOP pasien baru/lama di luar antrean: KTP/KK, keluhan, NIK, entry SIMPUS, kartu berobat, distribusi rekam medis, dan klaster tujuan
- Integrasi SIMPUS/MJKN, data poli, dan prioritas MJKN
- Kiosk mandiri, cetak otomatis tanpa tombol, notifikasi WhatsApp/SMS, aplikasi mobile
- Suara panggilan berbasis layanan TTS eksternal/cloud dan teks berjalan
- Pembuatan rekaman suara oleh sistem; rekaman disediakan manual
- Laporan analitik lengkap
- UI manajemen pengguna; akun dibuat lewat command

## 8. Model data awal

- loket: id, kode (unik), nama, aktif
  - Data awal: `DAFTAR` / `Loket Pendaftaran 1`, `DAFTAR2` / `Loket Pendaftaran 2`
- antrean: id, loket_id (nullable), diterbitkan_oleh_loket_id (nullable), tanggal, nomor_urut, status (menunggu | dipanggil | selesai | dilewati), jumlah_panggil, waktu_antri, waktu_diambil, waktu_dipanggil, waktu_selesai
  - `loket_id` diisi saat nomor dipanggil dan dikosongkan saat nomor dikembalikan ke antrean.
  - `diterbitkan_oleh_loket_id` menyimpan loket penerbit sekaligus pemilik antrean; dipakai untuk isolasi panggilan dan boleh tampil di kartu nomor baru, tabel monitoring petugas, dan tiket. Tidak ditampilkan di display, tabel riwayat admin, atau CSV.
- Poster display disimpan sebagai file di disk `public` (`storage/app/public/display/...`) dan path aktifnya disimpan di tabel `pengaturan` dengan kunci `display_poster_path`.
  - Bila path aktif kosong atau file-nya tidak ada, sistem memakai file gambar terbaru di folder `display` lalu menyimpan kembali path-nya. Ini memulihkan poster setelah reset database tanpa menghidupkan kembali poster yang sudah dihapus admin.
  - Menghapus poster lewat admin menghapus semua file gambar poster di folder `display` dan baris pengaturan, sehingga poster tidak dipulihkan otomatis.
  - Unik: (tanggal, nomor_urut)
  - Nomor yang ditampilkan adalah `nomor_urut` tiga digit; tidak ada kolom kode atau prefiks
- penomoran_harian: tanggal (primary), nomor_terakhir
  - Menyimpan penghitung global per tanggal dan menjadi baris yang dikunci saat penerbitan nomor
- panggilan: id, antrean_id, loket_id, nomor_urut, jumlah_panggil, jenis (panggil | panggil_ulang), waktu
  - Log panggilan tidak menyimpan data identitas pasien.
  - Setiap panggilan/panggil ulang yang menghasilkan status dipanggil menulis satu baris.
- users: id, name, email, password, peran (petugas | admin), loket_id (nullable)
  - Petugas loket wajib memiliki loket_id; admin tidak
- pengaturan: kunci, nilai, deskripsi
  - Kunci yang dipakai: batas_panggil_ulang

Penerbitan nomor harus aman dari nomor ganda saat dua petugas bekerja bersamaan. Gunakan transaksi database dengan penguncian baris `penomoran_harian` (lockForUpdate) dan batasan unik (tanggal, nomor_urut). Pencatatan log panggilan dilakukan dalam transaksi yang sama dengan perubahan status antrean.

## 9. Persyaratan non-fungsional

- Berjalan di jaringan lokal puskesmas (LAN) pada satu laptop Windows khusus sebagai server + display. Perangkat petugas loket membuka aplikasi lewat browser ke alamat IP laptop server dalam Wi-Fi yang sama. Akses cukup dalam jaringan puskesmas; tidak bergantung pada hosting publik atau internet publik.
- Data tersimpan permanen di database lokal laptop server; ketersediaan bergantung pada daya, perangkat, dan jaringan lokal. Backup database dan folder poster (`storage/app/public/display`) serta pemulihan menjadi tanggung jawab pengelola.
- Laptop server+display harus selalu menyala selama jam layanan: daya stabil (disarankan UPS), sleep/hibernate dimatikan, dan pembaruan/restart Windows diatur di luar jam layanan.
- Layar display memperbarui diri tanpa interaksi (polling 2 sampai 3 detik pada versi awal; interval dapat diatur).
- Antarmuka berbahasa Indonesia, sederhana, tombol besar, mudah dipakai petugas yang sibuk.
- Halaman operator tidak boleh dapat diakses tanpa login. Registrasi mandiri dinonaktifkan; akun dibuat oleh pengelola. Mode HTTP-LAN disetujui untuk operasional internal (tanpa sertifikat HTTPS lokal), sehingga `SESSION_SECURE_COOKIE=false`; Wi-Fi harus terlindungi dan akun memakai kata sandi kuat.
- Cetak tiket demo memakai dialog cetak browser dan CSS sempit pada printer biasa; tidak ada cetak otomatis dan tidak ada kiosk. Nomor tetap ditampilkan di layar petugas loket dan dapat diberitahukan kepada pasien tanpa tiket.
- Zona waktu Asia/Jakarta; reset harian berdasarkan tanggal lokal.
- Suara memakai file rekaman lokal yang disajikan sebagai aset statis; tidak bergantung pada layanan TTS eksternal.
- Browser modern mensyaratkan interaksi pengguna sebelum audio diputar. Display menyediakan tombol Aktifkan Suara dan menyimpan preferensi di perangkat.
- Display hanya memutar log panggilan baru. Saat dibuka ulang, panggilan lama tidak diputar. Backlog dibatasi agar panggilan lama tidak diumumkan.
- Jika file audio hilang atau rusak, display tetap berjalan dan mencatat error; antrean tidak terhenti.

## 10. Pertanyaan terbuka

1. Apakah satu akun petugas loket cukup untuk seluruh jam operasional?
2. Apakah IP laptop server akan dibuat tetap (DHCP reservation/static) dan siapa yang mencatat alamatnya?
3. Bagaimana prosedur backup rutin database dan folder poster (`storage/app/public/display`), serta uji pemulihannya?
4. Apakah tersedia UPS/daya cadangan dan prosedur aman saat listrik padam/mati mendadak?
5. Bagaimana kebijakan pembaruan Windows, sleep/hibernate, dan auto-restart agar tidak mengganggu jam layanan?
6. Apakah admin memerlukan UI manajemen akun, atau command sudah cukup?
7. Apakah cetak tiket demo akan diganti printer thermal atau kiosk mandiri di masa depan? Untuk sekarang cetak tiket memakai printer biasa lewat browser; kiosk tetap tidak termasuk.
8. Berapa lama log panggilan disimpan, dan apakah perlu pemangkasan otomatis?
9. Apakah batas backlog suara (default 10 menit atau 20 panggilan) sudah sesuai?

## 11. Kriteria selesai (skenario uji)

- Petugas Loket Pendaftaran menerbitkan tiga nomor pada hari yang sama: 001, 002, dan 003.
- Dua petugas menerbitkan nomor bersamaan: tidak ada nomor ganda.
- Hari berganti: nomor kembali ke 001.
- Nomor menunggu dipanggil sesuai nomor urut terkecil di antara nomor yang diterbitkan loket tersebut; nomor dilewati tidak ikut dipilih.
- Petugas Loket Pendaftaran menerbitkan nomor, lalu memanggil nomor berikutnya; layar menampilkan nomor dan nama lengkap loket, dua kartu nomor selanjutnya diperbarui menurut loket, dan suara mengumumkan nomor serta `Loket 1`/`Loket 2`.
- Petugas loket hanya mengelola nomor yang diterbitkan loketnya; tabel monitoring read-only menampilkan nomor kedua loket tanpa tombol aksi antrean, dengan tautan Cetak Tiket hanya untuk nomor milik loketnya.
- Admin tidak dapat membuka halaman operator loket.
- Nomor dipanggil ulang sampai batas: status berubah menjadi dilewati dan tidak ikut dipilih lagi. Panggil ulang yang menjadi dilewati tidak menghasilkan log suara dan loket boleh memanggil nomor berikutnya.
- Loket tidak dapat memanggil nomor berikutnya selama nomor yang sedang dipanggil belum selesai atau dilewati; loket lain tetap dapat memanggil nomor miliknya.
- Nomor dilewati dikembalikan petugas loket: status menjadi menunggu, `loket_id` kosong, nomor tetap dimiliki loket penerbit, dan dipanggil kembali sesuai nomor urutnya.
- Dua panggilan cepat berturut-turut: display memutar keduanya secara berurutan.
- Layar display berubah dalam beberapa detik setelah pemanggilan.
- Laptop display/server dimatikan/dinyalakan kembali atau koneksi LAN terputus: display pulih otomatis setelah koneksi kembali; panggilan lama tidak diputar ulang dan panggilan baru dalam batas backlog tetap diumumkan.
- File suara hilang atau rusak: display tetap berjalan dan error tercatat.
- Halaman operator tanpa login dialihkan ke login; `/display` dapat dibuka tanpa login di jaringan lokal; `/register` mengembalikan 404.
- Ekspor CSV menghasilkan riwayat yang benar, termasuk loket pemanggil dan nomor.
- Setelah nomor diterbitkan, tombol Cetak Tiket membuka tiket berisi nomor, tanggal/jam terbit, nama loket penerbit, dan teks menunggu panggilan; tiket tidak memuat data pasien/poli/MJKN/prioritas.
- Petugas hanya dapat membuka tiket yang diterbitkan loketnya; admin dapat membuka tiket dari riwayat; tamu dialihkan ke login.
- Cetak ulang dari riwayat admin dan monitoring petugas tidak mengubah status antrean serta tidak menulis log panggilan.
- Tidak ada data atau status poli/MJKN di sistem; panel display hanya teks edukasi statis.
- Poster display tampil bila ada file aktif; bila referensi path hilang setelah reset database, poster dipulihkan dari file gambar terbaru di folder `display`. Bila folder kosong atau poster dihapus admin, slot poster disembunyikan total tanpa mengganggu informasi antrean.
- Setiap panggilan/panggil ulang yang menghasilkan status dipanggil memiliki satu log panggilan; tidak ada log untuk panggil ulang yang menjadi dilewati.

## 12. Riwayat perubahan

v0.1 (2026-10-17): draf awal dari hasil wawancara Puskesmas Saronggi.
v0.2 (2026-10-26): MJKN tidak mengambil nomor; antarmuka hanya menerbitkan non-MJKN dan prioritas MJKN tidak aktif sementara. Hosting publik dengan HTTPS disetujui karena puskesmas belum memiliki server lokal; registrasi mandiri dinonaktifkan. Display memakai interval polling yang dapat diatur.
v0.3 (2026-10-31): lingkup dipersempit menjadi antrean loket pendaftaran saja. Poli, MJKN, dan prioritas dihapus karena ditangani SIMPUS. Tiga antrean terpisah (Loket A/B/C), nomor polos per loket, satu akun per loket, petugas penerima tamu menerbitkan nomor, tanpa cetak/kiosk, dan display satu panggilan besar dengan baris status per loket.
v0.4 (2026-11-04): dua loket (Pendaftaran dan Pengaduan) dengan satu antrean global; loket ditentukan saat panggil; nomor global harian tiga digit; log panggilan untuk pengumuman yang andal; suara panggilan lokal di display.
v0.5 (2026-11-09): lingkup disesuaikan dengan SOP Puskesmas Saronggi. Hanya satu Loket Pendaftaran; peran penerima tamu dan data awal ADUAN dihapus; petugas loket menerbitkan sekaligus memanggil; langkah identitas dan SIMPUS tetap di luar sistem.
v0.6 (2026-11-12): baris status terakhir tiap loket di display diganti nomor selanjutnya. Nomor diambil dari antrean global berstatus menunggu dan bagian tersebut tidak ditampilkan bila tidak ada antrean menunggu.
v0.7 (2026-11-19): data awal menjadi dua loket Pendaftaran (`DAFTAR` dan `DAFTAR2`) dengan satu antrean global. Keduanya memakai klip suara `pendaftaran.mp3` yang sama. Panel informasi umum statis ditambahkan ke layar display.
v0.8 (2026-11-19): nomor menyimpan loket yang menerbitkan melalui `diterbitkan_oleh_loket_id`. Nama loket penerbit hanya tampil di kartu nomor baru petugas.
v0.9 (2026-11-19): urutan pemanggilan antrean global memakai nomor urut terkecil, bukan waktu antre. Nomor yang dikembalikan ke antrean mengikuti nomor urutnya.
v0.10 (2026-11-19): tombol Terbitkan Nomor dinonaktifkan saat permintaan berjalan dan dibatasi pada aksi `terbitkan` lewat `wire:target`.
v0.11 (2026-11-19): penomoran tetap global, tetapi antrean menjadi milik loket penerbit. Petugas hanya mengelola nomor loketnya, display menampilkan dua kartu nomor selanjutnya, halaman petugas mendapat konfirmasi terbit dan tabel monitoring read-only.
v0.12 (2026-11-27): akhir pengumuman suara menyebut nomor loket (`Loket 1` atau `Loket 2`) memakai klip digit yang sudah ada; nama lengkap loket tetap tampil di display.
v0.13 (2026-11-30): panel informasi display memakai istilah Pasien Non-MJKN dan ringkasan MJKN lewat aplikasi Mobile JKN. Sebuah loket hanya boleh memanggil nomor berikutnya setelah nomor yang sedang dipanggil selesai atau dilewati; aturan ini berlaku per loket.
v0.14 (2026-12-01): admin dapat mengunggah satu poster/flier gambar untuk layar display. Poster disimpan di disk public, dikelola lewat halaman admin, dan disembunyikan bila tidak ada; bukan pengganti informasi antrean dan tidak memuat data pasien/prioritas/MJKN.
v0.15 (2026-12-01): poster display memakai setengah tinggi kolom kanan dengan gambar potret tidak dipotong; judul `Informasi Antrean` dan subjudul `Puskesmas Saronggi` dihapus dari layar.
v0.16 (2026-12-01): tinggi poster disesuaikan agar panel informasi tidak terpotong. Info memakai tinggi alaminya, poster mengisi sisa tinggi kolom kanan dan gambar tetap penuh tinggi slotnya tanpa crop.
v0.17 (2026-12-01): `Cara Mengambil Nomor` dipindahkan ke kolom kiri setelah kartu nomor selanjutnya. Kolom kanan terfokus pada poster; info `Pasien Non-MJKN` dan `Mobile JKN` jadi satu baris di bawah poster agar gambar lebih besar dan mudah dibaca.
v0.18 (2026-12-01): nomor dan kartu selanjutnya tetap di tengah kolom kiri, panel `Cara Mengambil Nomor` diposisikan paling bawah. Kartu `Pasien Non-MJKN` dan `Mobile JKN` ditempatkan di ujung kiri dan ujung kanan kolom kanan dalam satu baris.
v0.19 (2026-12-01): cetak tiket antrean demo disetujui memakai tombol dan dialog cetak browser dengan CSS sempit pada printer biasa. Tiket hanya memuat nomor, tanggal/jam terbit, loket penerbit, dan teks edukasi; cetak ulang tersedia dari kartu nomor baru, riwayat admin, dan monitoring petugas untuk nomor milik loketnya. Cetak otomatis dan kiosk tetap di luar cakupan.
v0.20 (2026-12-03): poster display dipulihkan otomatis dari file gambar terbaru di folder `display` bila path di pengaturan hilang atau tidak valid, sehingga poster bertahan setelah reset database. Hapus poster lewat admin menghapus semua file poster agar tidak dipulihkan kembali.
v0.21 (2026-12-03): kartu nomor baru menampilkan peringatan lembut penyerahan tiket dan tombol `Sudah Diserahkan` sebagai bypass manual. Gate bersifat peringatan saja, tidak memblokir penerbitan/pemanggilan dan tidak menambah aturan atau penyimpanan baru.
v0.22 (2026-12-07): deployment operasional disepakati pindah ke server lokal puskesmas (LAN) pada satu laptop Windows khusus sebagai server + display, tanpa hosting publik/internet publik. Akses cukup dari Wi-Fi yang sama; halaman operator tetap login, `/display` publik di jaringan lokal. Mode HTTP-LAN disetujui (`SESSION_SECURE_COOKIE=false`) dengan Wi-Fi terlindungi dan kata sandi kuat. Pertanyaan terbuka diperbarui ke IP tetap, backup/pemulihan, UPS/daya, dan kebijakan update/sleep Windows.
