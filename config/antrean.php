<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Format Kode Nomor (default)
    |--------------------------------------------------------------------------
    |
    | Nilai cadangan untuk format kode nomor antrean. Nilai yang tersimpan
    | di tabel pengaturan (kunci: format_kode) selalu diutamakan.
    |
    | Placeholder: {poli} = kode poli, {jenis} = J atau N,
    | {urut:n} = nomor urut hari ini, rata kanan sepanjang n digit.
    |
    */

    'format_kode' => '{poli}{jenis}-{urut:3}',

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

];
