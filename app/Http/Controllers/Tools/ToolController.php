<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\Setting;

class ToolController extends Controller
{
    public function mergePdf()
    {
        return view('tools.merge_pdf.index', [
            'settings' => $this->settings(
                'Merge PDF — Gabungkan PDF Online Tanpa Upload',
                'Gabungkan beberapa file PDF menjadi satu dokumen langsung di browser. File tidak pernah dikirim ke server.',
                'merge pdf, gabung pdf, combine pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function compressImage()
    {
        return view('tools.compress_image.index', [
            'settings' => $this->settings(
                'Image Compressor — Kompres Gambar Tanpa Upload',
                'Kompres gambar JPG, PNG, atau WebP langsung di browser. Atur kualitas dan dimensi, lalu unduh hasilnya.',
                'compress image, kompres gambar, perkecil foto, optimize image, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function setImageOnDocx()
    {
        return view('tools.set_image_on_docx.index', [
            'settings' => $this->settings(
                'Set Image On PDF — Tempel Gambar ke Dokumen PDF',
                'Tempel gambar, tanda tangan, atau stempel ke dokumen PDF. Crop, atur filter, geser posisi, lalu unduh PDF baru.',
                'set image on pdf, tempel gambar pdf, tanda tangan pdf online, crop gambar pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function imageConverter()
    {
        return view('tools.image_converter.index', [
            'settings' => $this->settings(
                'Image Converter & Resizer — Konversi dan Resize Gambar Online',
                'Konversi JPG, PNG, dan WebP serta ubah ukuran gambar secara batch langsung di browser. Atur format, kualitas, dan dimensi, lalu unduh ZIP.',
                'image converter, konversi gambar, jpg to png, png to jpg, webp converter, resize gambar online, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function pdfWatermark()
    {
        return view('tools.pdf_watermark.index', [
            'settings' => $this->settings(
                'PDF Page Numbers & Watermark — Tambah Nomor Halaman Online',
                'Tambah nomor halaman dan watermark teks atau gambar ke PDF langsung di browser. Atur posisi, opacity, rotasi, dan range halaman tanpa upload.',
                'pdf page numbers, nomor halaman pdf, watermark pdf, tambah watermark pdf, page number generator pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function heicToJpg()
    {
        return view('tools.heic_to_jpg.index', [
            'settings' => $this->settings(
                'HEIC to JPG — Konversi Foto iPhone Online Tanpa Upload',
                'Konversi foto iPhone HEIC/HEIF ke JPG, PNG, atau WebP langsung di browser. Batch, atur kualitas, unduh ZIP. Tanpa upload.',
                'heic to jpg, convert heic, heic ke jpg, foto iphone ke jpg, heic converter online, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function pdfToJpg()
    {
        return view('tools.pdf_to_jpg.index', [
            'settings' => $this->settings(
                'PDF to JPG — Konversi PDF ke Gambar Online Tanpa Upload',
                'Konversi halaman PDF menjadi gambar JPG atau PNG langsung di browser. Pilih DPI, kualitas, dan range halaman, lalu unduh ZIP.',
                'pdf to jpg, pdf ke jpg, pdf to png, convert pdf to image, ekstrak gambar pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function imageToPdf()
    {
        return view('tools.image_to_pdf.index', [
            'settings' => $this->settings(
                'Image to PDF — Gabungkan Gambar Jadi PDF Online',
                'Gabungkan gambar JPG, PNG, atau WebP menjadi satu PDF. Atur urutan, rotasi, ukuran kertas, margin, dan orientasi langsung di browser.',
                'image to pdf, jpg to pdf, gambar ke pdf, gabung gambar jadi pdf, foto ke pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function pdfSplitOrganize()
    {
        return view('tools.pdf_split_organize.index', [
            'settings' => $this->settings(
                'PDF Split & Organize — Pisah dan Atur Halaman PDF Online',
                'Pilih, putar, hapus, dan atur urutan halaman PDF langsung di browser. Unduh PDF baru atau ZIP per halaman tanpa upload.',
                'split pdf, pisah pdf, extract halaman pdf, rotate pdf, organize pdf, hapus halaman pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function scanner()
    {
        return view('tools.scanner.index', [
            'settings' => $this->settings(
                'Scanner — Scan Dokumen Jadi PDF Tanpa Upload',
                'Scan foto dokumen dengan filter ala CamScanner. Single atau multi-halaman, lalu unduh atau cetak PDF. Semua diproses di browser.',
                'scanner online, scan dokumen, scan pdf, camscanner alternatif, scan foto jadi pdf, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function pasFoto()
    {
        return view('tools.pas_foto.index', [
            'settings' => $this->settings(
                'Pas Foto Maker — Buat Pas Foto 2x3, 3x4, 4x6 Online',
                'Buat pas foto 2x3, 3x4, dan 4x6 dari foto biasa. Crop dengan panduan wajah, unduh JPG 300 DPI, dan cetak lembar A4/4R siap pakai.',
                'pas foto online, buat pas foto 3x4, pas foto 4x6, pas foto 2x3, cetak pas foto, pas foto lamaran kerja, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function qrCode()
    {
        return view('tools.qr_code.index', [
            'settings' => $this->settings(
                'QR Code Generator & Reader — Buat dan Scan QR Online',
                'Buat QR code dari teks atau URL dan scan QR dari gambar langsung di browser. Unduh PNG/SVG, tanpa upload.',
                'qr code generator, buat qr code, scan qr online, baca qr dari gambar, qr code png, qr code svg, tools online, Ady Budisantika'
            ),
        ]);
    }

    public function exifCleaner()
    {
        return view('tools.exif_cleaner.index', [
            'settings' => $this->settings(
                'EXIF Metadata Cleaner — Hapus GPS & Metadata Foto Online',
                'Lihat dan hapus metadata foto seperti GPS, kamera, dan tanggal langsung di browser. Unduh foto bersih tanpa upload.',
                'exif cleaner, hapus metadata foto, hapus gps foto, remove exif, metadata remover, privasi foto, tools online, Ady Budisantika'
            ),
        ]);
    }

    private function settings(string $title, string $description, string $keywords): array
    {
        return [
            'site_name' => $title,
            'github_url' => Setting::get('github_url', 'https://github.com/adybudi'),
            'linkedin_url' => Setting::get('linkedin_url', 'https://www.linkedin.com/in/ady-budisantika-2a6814335/'),
            'email' => Setting::get('email', 'madeady98@gmail.com'),
            'hero_avatar' => Setting::get('hero_avatar', 'uploads/profile.webp'),
            'seo_keywords' => $keywords,
            'seo_meta_desc' => $description,
            'cv_file_path' => Setting::get('cv_file_path', ''),
        ];
    }
}
