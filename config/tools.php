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
            'slug' => 'image-converter',
            'name' => 'Image Converter & Resizer',
            'description' => 'Konversi JPG, PNG, dan WebP serta ubah ukuran gambar secara batch langsung di browser. Atur format, kualitas, dan dimensi, lalu unduh ZIP.',
            'category' => 'Image',
            'route' => 'tools.image-converter',
            'keywords' => 'image converter, konversi gambar, jpg to png, png to jpg, webp converter, resize gambar online',
        ],
        [
            'slug' => 'exif-cleaner',
            'name' => 'EXIF Metadata Cleaner',
            'description' => 'Lihat dan hapus metadata foto seperti GPS, kamera, dan tanggal langsung di browser. Unduh foto bersih tanpa upload.',
            'category' => 'Image',
            'route' => 'tools.exif-cleaner',
            'keywords' => 'exif cleaner, hapus metadata foto, hapus gps foto, remove exif, metadata remover, privasi foto',
        ],
        [
            'slug' => 'pdf-watermark',
            'name' => 'PDF Page Numbers & Watermark',
            'description' => 'Tambah nomor halaman dan watermark teks atau gambar ke PDF langsung di browser. Atur posisi, opacity, rotasi, dan range halaman.',
            'category' => 'PDF',
            'route' => 'tools.pdf-watermark',
            'keywords' => 'pdf page numbers, nomor halaman pdf, watermark pdf, tambah watermark pdf, page number generator pdf',
        ],
        [
            'slug' => 'pdf-to-jpg',
            'name' => 'PDF to JPG',
            'description' => 'Konversi halaman PDF menjadi gambar JPG atau PNG langsung di browser. Pilih DPI, kualitas, dan range halaman, lalu unduh ZIP.',
            'category' => 'PDF',
            'route' => 'tools.pdf-to-jpg',
            'keywords' => 'pdf to jpg, pdf ke jpg, pdf to png, convert pdf to image, ekstrak gambar pdf',
        ],
        [
            'slug' => 'image-to-pdf',
            'name' => 'Image to PDF',
            'description' => 'Gabungkan gambar JPG, PNG, atau WebP menjadi satu PDF. Atur urutan, rotasi, ukuran kertas, margin, dan orientasi langsung di browser.',
            'category' => 'PDF',
            'route' => 'tools.image-to-pdf',
            'keywords' => 'image to pdf, jpg to pdf, gambar ke pdf, gabung gambar jadi pdf, foto ke pdf',
        ],
        [
            'slug' => 'heic-to-jpg',
            'name' => 'HEIC to JPG',
            'description' => 'Konversi foto iPhone HEIC/HEIF ke JPG, PNG, atau WebP langsung di browser. Batch, atur kualitas, unduh ZIP. Tanpa upload.',
            'category' => 'Image',
            'route' => 'tools.heic-to-jpg',
            'keywords' => 'heic to jpg, convert heic, heic ke jpg, foto iphone ke jpg, heic converter online',
        ],
        [
            'slug' => 'pdf-split-organize',
            'name' => 'PDF Split & Organize',
            'description' => 'Pisah, pilih, putar, hapus, dan atur urutan halaman PDF langsung di browser. Unduh PDF baru atau ZIP per halaman.',
            'category' => 'PDF',
            'route' => 'tools.pdf-split-organize',
            'keywords' => 'split pdf, pisah pdf, extract halaman pdf, rotate pdf, organize pdf, hapus halaman pdf',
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
            'slug' => 'pas-foto',
            'name' => 'Pas Foto Maker',
            'description' => 'Buat pas foto 2x3, 3x4, dan 4x6 dari foto biasa. Crop dengan panduan wajah, unduh JPG 300 DPI, dan cetak lembar A4/4R siap pakai.',
            'category' => 'Image',
            'route' => 'tools.pas-foto',
            'keywords' => 'pas foto online, buat pas foto 3x4, pas foto 4x6, pas foto 2x3, cetak pas foto, pas foto lamaran kerja',
        ],
        [
            'slug' => 'qr-code',
            'name' => 'QR Code Generator & Reader',
            'description' => 'Buat QR code dari teks atau URL dan scan QR dari gambar langsung di browser. Unduh PNG/SVG, tanpa upload.',
            'category' => 'Utility',
            'route' => 'tools.qr-code',
            'keywords' => 'qr code generator, buat qr code, scan qr online, baca qr dari gambar, qr code png, qr code svg',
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
