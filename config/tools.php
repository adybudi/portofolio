<?php

return [

    'docx_preview_mode' => env('DOCX_PREVIEW_MODE', 'browser'),
    'docx_converter_url' => env('DOCX_CONVERTER_URL'),
    'docx_converter_binary' => env('DOCX_CONVERTER_BINARY', 'soffice'),

    /*
    |--------------------------------------------------------------------------
    | Internal Tools Registry
    |--------------------------------------------------------------------------
    |
    | Tools that run inside this application (client-side processing) and are
    | listed on the /tools hub. External tools keep using the Tool model.
    |
    */

    'tools' => [
        [
            'slug' => 'merge-pdf',
            'name' => 'Merge PDF',
            'description' => 'Gabungkan beberapa file PDF menjadi satu dokumen langsung di browser. File tidak pernah diunggah ke server.',
            'category' => 'PDF',
            'route' => 'tools.merge-pdf',
            'keywords' => 'merge pdf, gabung pdf, combine pdf, satukan pdf',
        ],
        [
            'slug' => 'compress-image',
            'name' => 'Image Compressor',
            'description' => 'Kompres dan perkecil ukuran gambar JPG, PNG, atau WebP langsung di browser. Tanpa upload, tanpa antre.',
            'category' => 'Image',
            'route' => 'tools.compress-image',
            'keywords' => 'compress image, kompres gambar, perkecil foto, optimize image',
        ],
        [
            'slug' => 'scanner',
            'name' => 'Scanner',
            'description' => 'Scan dokumen dari foto dengan filter ala CamScanner. Single atau multi-halaman, lalu unduh atau cetak PDF. Semua diproses di browser.',
            'category' => 'Image',
            'route' => 'tools.scanner',
            'keywords' => 'scanner online, scan dokumen, foto jadi pdf, camscanner alternatif, scan multi halaman, scan tanpa upload',
        ],
        [
            'slug' => 'set-image-on-pdf',
            'name' => 'Set Image On PDF',
            'description' => 'Tempel, geser, atur ukuran, crop, dan beri filter pada gambar di atas dokumen PDF. Unduh PDF baru langsung dari browser.',
            'category' => 'PDF',
            'route' => 'tools.set-image-on-pdf',
            'keywords' => 'pdf, tempel gambar pdf, overlay pdf, crop gambar pdf, tanda tangan pdf, set image on pdf',
        ],
    ],

];
