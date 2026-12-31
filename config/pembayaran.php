<?php

// Tujuan pembayaran yang tampil di halaman pesanan pelanggan.
return [
    // REKENING="BRI:123,BCA:456" menjadi ['BRI' => '123', 'BCA' => '456']
    'rekening' => collect(explode(',', (string) env('REKENING', '')))
        ->map(fn ($baris) => array_map('trim', explode(':', $baris, 2)))
        ->filter(fn ($baris) => count($baris) === 2 && $baris[1] !== '')
        ->mapWithKeys(fn ($baris) => [$baris[0] => $baris[1]])
        ->all(),

    // Lokasi gambar QRIS di folder public
    'qris' => 'images/qris.jpg',
];
