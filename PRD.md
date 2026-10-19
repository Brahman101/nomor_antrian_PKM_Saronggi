# PRD: Sistem Antrean Daftar Ulang Puskesmas Saronggi

Status: Draf v0.1 (17 Oktober 2026)
Pemilik: Brahman
Sifat sistem: Sementara (jembatan) sampai sistem antrean modular yang terhubung ke MJKN tersedia.

Dokumen ini adalah sumber kebenaran untuk apa yang dibangun. Bagian bertanda TBD belum disepakati dengan pihak puskesmas. Jangan menebak jawabannya: tanyakan atau buat agar dapat diatur lewat pengaturan.

## 1. Latar belakang dan tujuan

Puskesmas Saronggi membutuhkan sistem antrean sederhana untuk pasien yang telah melakukan daftar ulang di loket pendaftaran. Sistem ini juga menjadi alat untuk mendorong penggunaan Mobile JKN (MJKN): pasien yang mendaftar lewat MJKN diprioritaskan dalam pemanggilan.

Pemanggilan sebelumnya memakai nama dan asal pasien. Sistem ini menggantinya dengan nomor antrean, sehingga identitas pasien tidak diumumkan.

Sistem ini bersifat sementara karena puskesmas berencana memakai sistem modular yang terhubung langsung ke MJKN, namun sistem itu belum tersedia sementara desakan dari pihak BPJS masih ada.

Tujuan:

- Pasien dipanggil lewat nomor, bukan nama dan asal.
- Pasien MJKN dilayani lebih dulu (prioritas mutlak).
- Nomor yang sedang dipanggil tampil jelas di ruang tunggu.
- Sistem tetap kecil, stabil, dan mudah digantikan.

## 2. Prinsip desain

- Kecil dan tegas. Hanya fitur di bagian 6. Hal lain masuk bagian 7.
- Tidak menyimpan identitas pasien. Sistem hanya mengenal nomor, poli, dan jenis.
- Berjalan di jaringan lokal. Tidak bergantung pada internet.
- Mudah dipindahkan. Riwayat antrean dapat diekspor ke CSV.
- Aturan bisnis di satu tempat. Terutama aturan prioritas dan format nomor.

## 3. Pengguna dan peran

| Peran | Kebutuhan |
| --- | --- |
| Petugas loket | Menerbitkan nomor setelah daftar ulang; menangani pasien yang dilewati |
| Petugas pemanggil | Memanggil, memanggil ulang, melewati, menyelesaikan. TBD: petugas loket atau petugas tiap poli |
| Pasien | Membawa nomor, melihat layar ruang tunggu, mendengar panggilan |
| Admin | Mengelola poli, akun petugas, pengaturan, ekspor riwayat |

## 4. Alur utama

1. Pasien mengantre dan daftar ulang di loket (barisan di loket tetap manual; TBD: konfirmasi).
2. Petugas loket menerima data pasien di sistem mereka sendiri (di luar sistem ini) dan menentukan poli tujuan.
3. Petugas loket menerbitkan nomor di sistem ini: pilih poli dan jenis (MJKN atau non-MJKN). Nomor dicetak di kertas.
4. Pasien menunggu di ruang tunggu.
5. Pemanggil memanggil nomor berikutnya; nomor tampil di layar (dan bersuara bila fitur suara aktif).
6. Pasien menuju poli dan mendapat pelayanan; pemanggil menandai selesai.

## 5. Aturan bisnis

**BR-1. Prioritas mutlak.** Untuk setiap poli, nomor berikutnya adalah antrean MJKN berstatus menunggu yang paling awal. Bila tidak ada, baru antrean non-MJKN berstatus menunggu yang paling awal. Antrean berstatus dilewati tidak ikut dipilih. Aturan ini berada di satu fungsi agar mudah diubah.

**BR-2. Penomoran.** Penghitung terpisah per poli, per jenis, per hari; reset otomatis tiap hari (zona waktu Asia/Jakarta). Format kode: [kode poli][kode jenis]-[urut 3 digit], contoh UJ-003 (Poli Umum, MJKN, nomor 3) dan UN-003 (Poli Umum, non-MJKN). Format dapat diatur; belum disepakati dengan puskesmas (TBD).

**BR-3. Status jenis pasien.** Petugas loket memilih jenis (MJKN atau non-MJKN) secara manual saat menerbitkan nomor. Cara verifikasi bukti MJKN adalah proses puskesmas, di luar sistem (TBD).

**BR-4. Pasien tidak hadir.** Nomor dipanggil, lalu dipanggil ulang. Bila tetap tidak hadir setelah batas panggilan (default 2 kali panggil ulang, dapat diatur), status menjadi dilewati. Pasien yang datang setelah itu menghadap petugas loket.

**BR-5. Mengembalikan nomor yang dilewati.** Petugas loket dapat mengembalikan nomor dilewati ke status menunggu. Asumsi sementara: waktu antrean diperbarui ke waktu pengembalian sehingga nomor itu berada di belakang jenisnya (TBD: posisi yang disepakati).

**BR-6. Tanpa data pasien.** Tidak ada kolom nama, alamat, NIK, atau nomor BPJS di sistem ini.

**BR-7. Prioritas lain (lansia, ibu hamil, darurat) belum ditentukan (TBD).** Desain harus memungkinkan penambahan lewat BR-1 tanpa menulis ulang sistem.

## 6. Fitur Fase 1 (termasuk)

Inti (wajib):

- F1. Login petugas dan admin
- F2. Kelola poli (kode, nama, aktif)
- F3. Terbitkan nomor (pilih poli dan jenis)
- F4. Tampilan pemanggil: panggil berikutnya, panggil ulang, lewati, selesai
- F5. Daftar nomor yang dilewati dengan tombol kembalikan ke antrean (untuk loket)
- F6. Layar display ruang tunggu: nomor yang sedang dipanggil per poli, besar, kontras tinggi, terbaca dari sekitar 5 meter; pesan singkat bahwa pasien MJKN dilayani lebih dahulu
- F7. Cetak nomor di kertas (CSS ukuran struk, window.print())

Pendukung:

- F8. Riwayat antrean (nomor, poli, jenis, jam ambil, jam dipanggil, jam selesai) dan ekspor CSV

Opsional (setelah inti berjalan):

- F9. Suara panggilan (text-to-speech di browser, bahasa Indonesia)
- F10. Teks berjalan di layar display

## 7. Di luar cakupan (tidak termasuk)

- Data identitas pasien, rekam medis, farmasi, pembayaran
- Integrasi JKN/MJKN atau sistem puskesmas lain
- Pendaftaran online, notifikasi WhatsApp/SMS, aplikasi mobile
- Laporan analitik lengkap
- Prioritas selain MJKN (menunggu keputusan)

## 8. Model data awal

- poli: id, kode, nama, aktif
- antrean: id, poli_id, jenis (mjkn | non_mjkn), tanggal, nomor_urut, kode, status (menunggu | dipanggil | selesai | dilewati), jumlah_panggil, waktu_antri, waktu_diambil, waktu_dipanggil, waktu_selesai
  - Unik: (poli_id, jenis, tanggal, nomor_urut)
- users: petugas dan admin dengan peran
- pengaturan: format kode, batas panggil ulang

Penerbitan nomor harus aman dari nomor ganda saat dua petugas bekerja bersamaan (transaksi database dengan penguncian).

## 9. Persyaratan non-fungsional

- Berjalan di jaringan lokal; perangkat lain membuka lewat browser.
- Data tersimpan permanen; sistem pulih sendiri setelah listrik padam dan menyala kembali.
- Layar display memperbarui diri tanpa interaksi (polling 2 sampai 3 detik pada versi awal).
- Antarmuka berbahasa Indonesia, sederhana, tombol besar, mudah dipakai petugas yang sibuk.
- Tidak dibuka ke internet publik.

## 10. Pertanyaan terbuka

1. Siapa yang memanggil: petugas loket atau petugas tiap poli?
2. Apakah barisan di loket tetap manual?
3. Format nomor dan kode poli/jenis yang disepakati?
4. Cara verifikasi status MJKN di loket?
5. Posisi nomor yang dikembalikan dari dilewati, dan jumlah panggil ulang?
6. Prioritas lansia, ibu hamil, darurat: ada atau tidak?
7. Berapa poli dan perkiraan pasien per hari?
8. Perangkat yang tersedia (komputer loket, TV, printer, speaker) dan kondisi jaringan?
9. Berapa lama sistem sementara ini dipakai, dan siapa yang merawatnya?

## 11. Kriteria selesai (skenario uji)

- Dua nomor MJKN dan satu non-MJKN menunggu di poli yang sama: urutan dipanggil MJKN, MJKN, non-MJKN.
- Tidak ada nomor MJKN menunggu: non-MJKN dipanggil.
- Nomor tiap poli dan jenis berjalan terpisah (UJ-001, UN-001, GJ-001).
- Hari berganti: nomor kembali ke 001.
- Dua petugas menerbitkan nomor bersamaan: tidak ada nomor ganda.
- Nomor dipanggil ulang sampai batas: status berubah menjadi dilewati dan tidak ikut dipilih lagi.
- Nomor dilewati dikembalikan petugas loket: kembali berstatus menunggu sesuai BR-5.
- Layar display berubah dalam beberapa detik setelah pemanggilan.
- Server dimatikan paksa lalu dinyalakan: data antrean hari itu tetap ada.
- Ekspor CSV menghasilkan riwayat yang benar.

## 12. Riwayat perubahan

v0.1 (2026-10-17): draf awal dari hasil wawancara Puskesmas Saronggi.
