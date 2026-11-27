<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Panggil Ulang (default)
    |--------------------------------------------------------------------------
    |
    | Nilai cadangan untuk jumlah panggilan (termasuk panggil pertama)
    | sebelum sebuah nomor berstatus dilewati. Nilai di tabel pengaturan
    | (kunci: batas_panggil_ulang) selalu diutamakan.
    |
    */

    'batas_panggil_ulang' => 2,

    /*
    |--------------------------------------------------------------------------
    | Interval Polling Layar Display (detik)
    |--------------------------------------------------------------------------
    */

    'poll_detik' => (int) env('ANTREAN_POLL_DETIK', 3),

    'info_display' => [
        'judul' => 'Informasi Antrean',
        'subjudul' => 'Puskesmas Saronggi',
        'cara_judul' => 'Cara Mengambil Nomor',
        'cara' => [
            'Ambil nomor di loket pendaftaran.',
            'Nomor berurutan dan tampil di layar ini.',
            'Dengarkan panggilan nomor dan nama loket.',
            'Jika nomor Anda dipanggil, segera ke loket.',
            'Berhalangan? Beri tahu petugas agar antrean diatur.',
        ],
        'umum_judul' => 'Pasien Umum',
        'umum' => 'Pasien umum mengambil nomor di loket pendaftaran. Ikuti arahan petugas.',
        'mobile_jkn_judul' => 'Mobile JKN',
        'mobile_jkn' => 'Mobile JKN adalah aplikasi resmi BPJS Kesehatan untuk layanan administrasi dan kesehatan. Pengambilan nomor tetap di loket pendaftaran. Butuh bantuan? Tanyakan ke petugas.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Suara Display
    |--------------------------------------------------------------------------
    |
    | Backlog membatasi panggilan lama yang boleh diumumkan saat display
    | tersambung kembali. Jeda dalam milidetik menjaga klip tidak bertumpuk.
    |
    */

    'suara' => [
        'direktori' => 'suara',
        'jeda_klip_ms' => (int) env('ANTREAN_JEDA_KLIP_MS', 40),
        'jeda_angka_ms' => (int) env('ANTREAN_JEDA_ANGKA_MS', 0),
        'jeda_panggilan_ms' => (int) env('ANTREAN_JEDA_PANGGILAN_MS', 700),
        'backlog_menit' => (int) env('ANTREAN_BACKLOG_MENIT', 10),
        'backlog_maks' => (int) env('ANTREAN_BACKLOG_MAKS', 20),
        'peta_loket' => [
            'DAFTAR' => 'angka/1.mp3',
            'DAFTAR2' => 'angka/2.mp3',
        ],
    ],

];
