<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'landing-page-company-profile-high-conversion' => [
                'price' => 1500000,
                'description' => 'Mulai dari landing page satu halaman yang bersih, responsif, dan fokus mengarahkan pengunjung ke WhatsApp atau formulir kontak. Cocok untuk UMKM, klinik, villa, restoran, freelancer, dan bisnis yang baru mulai online. Termasuk 5–7 section, tombol WhatsApp, form kontak, Google Maps, SEO on-page dasar, dan 1 kali revisi minor. Domain, hosting, copywriting, dan halaman tambahan dihitung terpisah.',
            ],
            'company-profile-cms' => [
                'price' => 4500000,
                'description' => 'Website company profile profesional dengan panel CMS agar Anda bisa mengubah teks, gambar, layanan, galeri, dan artikel sendiri tanpa coding. Cocok untuk perusahaan jasa, klinik, sekolah, properti, dan bisnis yang websitenya perlu diperbarui rutin. Paket mulai mencakup 5–8 halaman, CMS admin, training singkat, SEO on-page dasar, dan 2 revisi minor. Konten, foto, domain, dan hosting disiapkan terpisah.',
            ],
            'custom-web-app-dashboard' => [
                'price' => 7500000,
                'description' => 'Sistem web custom berbasis Laravel untuk menggantikan Excel, WhatsApp, dan pencatatan manual: dashboard, data operasional, laporan, dan alur kerja yang mengikuti proses bisnis Anda. Paket mulai mencakup login admin, role dasar, 2–3 modul CRUD, pencarian/filter, export Excel/PDF, deployment, dokumentasi, dan 1–2 revisi minor. Integrasi pembayaran, migrasi data kompleks, mobile app, dan multi-cabang dihitung terpisah.',
            ],
            'ecommerce-store-payment-gateway' => [
                'price' => 6500000,
                'description' => 'Toko online siap jualan dengan katalog produk, kategori, pencarian, keranjang, checkout, payment gateway, integrasi ongkir, dan panel pengelolaan pesanan. Cocok untuk brand fashion, skincare, kuliner, furniture, dan retail yang ingin memiliki channel penjualan sendiri. Paket mulai mencakup admin stok sederhana, notifikasi order, SEO dasar, dan training admin. Upload produk, foto, marketplace, dan multi-gudang dihitung terpisah.',
            ],
            'restful-api-backend-integration' => [
                'price' => 3500000,
                'description' => 'Pembuatan REST API yang aman dan siap dihubungkan ke aplikasi mobile, dashboard, atau sistem pihak ketiga. Paket mulai mencakup autentikasi JWT/Sanctum, dokumentasi API, caching, rate limiting, webhook, dan integrasi layanan eksternal sesuai scope. Harga menyesuaikan jumlah endpoint, aturan bisnis, dan kompleksitas integrasi.',
            ],
            'website-speed-optimization' => [
                'price' => 1000000,
                'description' => 'Optimasi kecepatan website untuk memperbaiki skor PageSpeed/Core Web Vitals, waktu loading, dan pengalaman pengguna. Paket mulai mencakup audit performa, kompresi gambar ke WebP, minifikasi aset, browser caching, CDN, serta perbaikan LCP dan CLS. Fokus pada optimasi, bukan redesign atau penambahan fitur baru.',
            ],
            'figma-slicing-tailwind-blade' => [
                'price' => 1000000,
                'description' => 'Mengubah desain Figma/Adobe XD menjadi halaman web responsif dengan Tailwind CSS dan Laravel Blade yang rapi, pixel-perfect, dan siap diintegrasikan ke backend. Cocok untuk landing page, company profile, atau komponen UI. Harga mulai untuk satu halaman/komponen dengan 1–2 revisi minor; halaman tambahan dan animasi kompleks dihitung terpisah.',
            ],
            'bug-fixing-malware-maintenance' => [
                'price' => 500000,
                'description' => 'Perbaikan website yang error, blank screen, gagal update Laravel/PHP, terkena malware/backdoor, atau butuh pemeliharaan rutin agar tetap aman dan stabil. Paket mulai mencakup audit awal, perbaikan bug, pembersihan malware, update dependensi dasar, dan backup. Maintenance bulanan tersedia mulai Rp500.000/bulan sesuai kebutuhan.',
            ],
            'payment-gateway-whatsapp-integration' => [
                'price' => 1800000,
                'description' => 'Integrasi pembayaran otomatis Midtrans/Xendit/Tripay/Doku dan notifikasi WhatsApp ke website atau aplikasi yang sudah berjalan. Paket mulai mencakup QRIS, virtual account, webhook dengan validasi signature, WA gateway, serta pengujian sandbox hingga live. Harga belum termasuk pembuatan aplikasi utama dan biaya transaksi pihak ketiga.',
            ],
            'vps-setup-migration' => [
                'price' => 1500000,
                'description' => 'Setup VPS Linux, Nginx/PHP/MySQL, SSL HTTPS, domain, firewall, dan migrasi website lama ke server baru dengan proses yang terkontrol. Cocok untuk website yang mulai membutuhkan performa dan kontrol server lebih baik. Paket mulai mencakup instalasi stack, migrasi file/database, konfigurasi DNS, dan auto-backup dasar. Biaya VPS, domain, dan layanan pihak ketiga terpisah.',
            ],
        ];

        foreach ($services as $slug => $data) {
            DB::table('services')
                ->where('slug', $slug)
                ->update([
                    'price' => $data['price'],
                    'description' => $data['description'],
                    'has_discount' => false,
                    'discount_price' => null,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        $prices = [
            'landing-page-company-profile-high-conversion' => 1750000,
            'company-profile-cms' => 6000000,
            'custom-web-app-dashboard' => 10000000,
            'ecommerce-store-payment-gateway' => 8000000,
            'restful-api-backend-integration' => 5000000,
            'website-speed-optimization' => 1500000,
            'figma-slicing-tailwind-blade' => 1500000,
            'bug-fixing-malware-maintenance' => 800000,
            'payment-gateway-whatsapp-integration' => 2500000,
            'vps-setup-migration' => 2000000,
        ];

        foreach ($prices as $slug => $price) {
            DB::table('services')
                ->where('slug', $slug)
                ->update(['price' => $price, 'updated_at' => now()]);
        }
    }
};
