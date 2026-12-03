<?php

use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PortfolioController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\ExperienceController;
use App\Http\Controllers\Admin\CertificationController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [HomeController::class, 'products'])->name('products.index');
Route::get('/products/{product:slug}', [HomeController::class, 'productDetail'])->name('products.show');
Route::get('/portfolio', [HomeController::class, 'portfolio'])->name('portfolio.index');
Route::get('/portfolio/{portfolio:slug}', [HomeController::class, 'portfolioDetail'])->name('portfolio.show');
Route::get('/services', [HomeController::class, 'services'])->name('services.index');
Route::get('/services/{service:slug}', [HomeController::class, 'serviceDetail'])->name('services.show');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contactPage'])->name('contact.index');
Route::get('/tools', [HomeController::class, 'tools'])->name('tools.index');
Route::get('/tools/merge-pdf', [\App\Http\Controllers\Tools\ToolController::class, 'mergePdf'])->name('tools.merge-pdf');
Route::get('/tools/image-converter', [\App\Http\Controllers\Tools\ToolController::class, 'imageConverter'])->name('tools.image-converter');
Route::get('/tools/exif-cleaner', [\App\Http\Controllers\Tools\ToolController::class, 'exifCleaner'])->name('tools.exif-cleaner');
Route::get('/tools/pdf-watermark', [\App\Http\Controllers\Tools\ToolController::class, 'pdfWatermark'])->name('tools.pdf-watermark');
Route::get('/tools/pdf-to-jpg', [\App\Http\Controllers\Tools\ToolController::class, 'pdfToJpg'])->name('tools.pdf-to-jpg');
Route::get('/tools/image-to-pdf', [\App\Http\Controllers\Tools\ToolController::class, 'imageToPdf'])->name('tools.image-to-pdf');
Route::get('/tools/heic-to-jpg', [\App\Http\Controllers\Tools\ToolController::class, 'heicToJpg'])->name('tools.heic-to-jpg');
Route::get('/tools/pdf-split-organize', [\App\Http\Controllers\Tools\ToolController::class, 'pdfSplitOrganize'])->name('tools.pdf-split-organize');
Route::get('/tools/compress-image', [\App\Http\Controllers\Tools\ToolController::class, 'compressImage'])->name('tools.compress-image');
Route::get('/tools/scanner', [\App\Http\Controllers\Tools\ToolController::class, 'scanner'])->name('tools.scanner');
Route::get('/tools/pas-foto', [\App\Http\Controllers\Tools\ToolController::class, 'pasFoto'])->name('tools.pas-foto');
Route::get('/tools/qr-code', [\App\Http\Controllers\Tools\ToolController::class, 'qrCode'])->name('tools.qr-code');
Route::get('/tools/set-image-on-pdf', [\App\Http\Controllers\Tools\ToolController::class, 'setImageOnDocx'])->name('tools.set-image-on-pdf');
Route::get('/tools/set-image-on-docx', fn () => redirect()->route('tools.set-image-on-pdf'))->name('tools.set-image-on-docx');
Route::post('/tools/set-image-on-docx/render', \App\Http\Controllers\Tools\DocxPreviewController::class)->middleware('throttle:10,1')->name('tools.set-image-on-docx.render');
Route::post('/tools/set-image-on-docx/repair', [\App\Http\Controllers\Tools\DocxPreviewController::class, 'repair'])->middleware('throttle:10,1')->name('tools.set-image-on-docx.repair');
Route::get('/tools/{tool:slug}/launch', [HomeController::class, 'launchTool'])->middleware('throttle:30,1')->name('tools.launch');
Route::get('/download-cv', [HomeController::class, 'downloadCv'])->middleware('throttle:15,1')->name('cv.download');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', \App\Http\Controllers\RobotsController::class)->name('robots');
Route::post('/contact/send', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.send');

/*
|--------------------------------------------------------------------------
| Admin CMS Routes (Protected by Auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // CRUD Modules
    // These controllers intentionally do not expose a public "show" page in the CMS.
    Route::resource('portfolios', PortfolioController::class)->except(['show']);
    Route::patch('portfolios/{portfolio}/toggle', [PortfolioController::class, 'toggleStatus'])->name('portfolios.toggle');
    Route::resource('products', ProductController::class)->except(['show']);
    Route::resource('services', ServiceController::class)->except(['show']);
    Route::patch('services/{service}/toggle', [ServiceController::class, 'toggleStatus'])->name('services.toggle');
    Route::resource('tools', ToolController::class)->except(['show']);
    Route::resource('experiences', ExperienceController::class)->except(['create', 'edit', 'show']);
    Route::resource('certifications', CertificationController::class)->except(['create', 'edit', 'show']);

    // Messages Inbox
    Route::get('/messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
    Route::delete('/messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

    // Hardened Backup Export & Import Routes
    Route::middleware('backup.manage')->group(function () {
        Route::get('/backup/export', [BackupController::class, 'exportBackup'])->middleware('password.confirm')->name('backup.export');
        Route::post('/backup/preview', [BackupController::class, 'previewImport'])->name('backup.preview');
        Route::post('/backup/import', [BackupController::class, 'importBackup'])->middleware('throttle:5,1')->name('backup.import');
    });

    // Settings & Hero Gallery Dedicated Routes
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/hero-photos', [SettingController::class, 'updateHeroPhotos'])->name('settings.hero_photos.update');
    Route::delete('/settings/hero-photos/{index}', [SettingController::class, 'deleteHeroPhoto'])->name('settings.hero_photos.delete');
});

// Alias for Laravel Breeze default auth tests.
// Non-admin users are sent home instead of being trapped in a 403 response.
Route::get('/dashboard', DashboardRedirectController::class)
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
