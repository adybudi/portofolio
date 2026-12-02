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
