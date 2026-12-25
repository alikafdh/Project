<?php

use App\Http\Controllers\Admin\CarouselController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DesaBinaanController;
use App\Http\Controllers\Admin\FeedbackManageController;
use App\Http\Controllers\Admin\JadwalBukaController;
use App\Http\Controllers\Admin\KlasterController;
use App\Http\Controllers\Admin\LayananController;
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\PostManageController;
use App\Http\Controllers\Admin\ProfileManageController;
use App\Http\Controllers\Admin\ReminderController;
use App\Http\Controllers\Admin\UserManageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\FeedbackController as PublicFeedbackController;
use App\Http\Controllers\Public\HomeController as PublicHomeController;
use App\Http\Controllers\Public\PostController as PublicPostController;
use App\Http\Controllers\Public\ProfileController as PublicProfileController;
use App\Http\Controllers\Public\ServiceController as PublicServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - UPTD Puskesmas Cilimus
|--------------------------------------------------------------------------
*/

// Portal Publik (Frontend)
Route::name('public.')->group(function () {
    Route::get('/', [PublicHomeController::class, 'index'])->name('home');

    Route::get('/profil', [PublicProfileController::class, 'index'])->name('profile.index');
    Route::get('/profil/visi-misi', [PublicProfileController::class, 'visiMisi'])->name('profile.visi-misi');
    Route::get('/profil/struktur', [PublicProfileController::class, 'strukturOrganisasi'])->name('profile.struktur');
    Route::get('/profil/struktur/unduh-bagan', [PublicProfileController::class, 'downloadBagan'])->name('profile.struktur.download');
    Route::get('/profil/wilayah', [PublicProfileController::class, 'wilayahKerja'])->name('profile.wilayah');
    Route::get('/profil/fasilitas', [PublicProfileController::class, 'fasilitas'])->name('profile.fasilitas');

    Route::get('/layanan', [PublicServiceController::class, 'index'])->name('services.index');
    Route::get('/layanan/alur', [PublicServiceController::class, 'alurPelayanan'])->name('services.alur');
    Route::get('/layanan/alur/panduan', [PublicServiceController::class, 'panduanAlur'])->name('services.alur.panduan');
    Route::get('/layanan/{slug}', [PublicServiceController::class, 'show'])->name('services.show');

    Route::get('/informasi', [PublicPostController::class, 'index'])->name('posts.index');
    Route::get('/informasi/{slug}/unduh-pdf', [PublicPostController::class, 'downloadPdf'])->name('posts.download');
    Route::get('/informasi/{slug}', [PublicPostController::class, 'show'])->name('posts.show');

    Route::get('/kontak', [PublicFeedbackController::class, 'index'])->name('feedback.index');
    Route::post('/kontak/kirim-saran', [PublicFeedbackController::class, 'store'])->name('feedback.store');
});

// Redirect default Breeze dashboard ke Admin Dashboard
Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'status:aktif'])->name('dashboard');

// Halaman Login & Autentikasi Admin Pengelola
Route::get('/admin/login', [\App\Http\Controllers\Admin\AuthController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [\App\Http\Controllers\Admin\AuthController::class, 'authenticate']);

/*
|--------------------------------------------------------------------------
| Backoffice CMS (Dikerjakan oleh Anggota 2 - Backend)
| Terproteksi Middleware: auth & status:aktif
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'status:aktif'])->prefix('admin')->name('admin.')->group(function () {
    // Logout route for admin
    Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

    // 1. Dashboard CMS
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Kelola Informasi / Posts (Laporan, Berita, Agenda)
    Route::post('posts/upload-attachment', [PostManageController::class, 'uploadAttachment'])->name('posts.upload-attachment');
    Route::resource('posts', PostManageController::class)->except(['show']);

    // 3. Kelola Klaster ILP & Layanan Poliklinik
    Route::resource('klaster', KlasterController::class)->except(['show']);
    Route::get('/clusters', [KlasterController::class, 'index'])->name('clusters.index');
    Route::post('/layanan/jadwal-buka', [JadwalBukaController::class, 'store'])->name('layanan.jadwal-buka.store');
    Route::put('/layanan/jadwal-buka/{jadwalBuka}', [JadwalBukaController::class, 'update'])->name('layanan.jadwal-buka.update');
    Route::delete('/layanan/jadwal-buka/{jadwalBuka}', [JadwalBukaController::class, 'destroy'])->name('layanan.jadwal-buka.destroy');
    Route::resource('layanan', LayananController::class)->except(['show']);

    // 4. Kelola Profil Puskesmas, Pegawai/SOTK & Carousel Beranda
    Route::get('/profil', [ProfileManageController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileManageController::class, 'update'])->name('profil.update');
    Route::post('/desa-binaan', [DesaBinaanController::class, 'store'])->name('desa-binaan.store');
    Route::put('/desa-binaan/{desaBinaan}', [DesaBinaanController::class, 'update'])->name('desa-binaan.update');
    Route::delete('/desa-binaan/{desaBinaan}', [DesaBinaanController::class, 'destroy'])->name('desa-binaan.destroy');
    Route::put('/pegawai/bagan-sotk', [PegawaiController::class, 'updateBagan'])->name('pegawai.bagan.update');
    Route::delete('/pegawai/bagan-sotk', [PegawaiController::class, 'destroyBagan'])->name('pegawai.bagan.destroy');
    Route::resource('pegawai', PegawaiController::class)->except(['show']);
    Route::resource('carousel', CarouselController::class)->except(['show']);

    // 5. Kotak Masuk Saran Warga
    Route::get('/saran', [FeedbackManageController::class, 'index'])->name('saran.index');
    Route::get('/feedback', [FeedbackManageController::class, 'index'])->name('feedback.index');
    Route::get('/saran/{saran}', [FeedbackManageController::class, 'show'])->name('saran.show');
    Route::patch('/saran/{saran}/read', [FeedbackManageController::class, 'markAsRead'])->name('saran.read');
    Route::delete('/saran/{saran}', [FeedbackManageController::class, 'destroy'])->name('saran.destroy');

    // 6. Otomasi Reminder WhatsApp Pasien
    Route::prefix('reminders')->name('reminders.')->group(function () {
        Route::get('/patients', [ReminderController::class, 'patients'])->name('patients');
        Route::post('/patients', [ReminderController::class, 'storePatient'])->name('storePatient');
        Route::get('/schedules', [ReminderController::class, 'schedules'])->name('schedules');
        Route::post('/schedules', [ReminderController::class, 'storeSchedule'])->name('storeSchedule');
        Route::get('/logs', [ReminderController::class, 'logs'])->name('logs');
        Route::post('/send-test', [ReminderController::class, 'sendTest'])->name('sendTest');
        Route::post('/retry/{id}', [ReminderController::class, 'retry'])->name('retry');
        Route::get('/export/excel', [ReminderController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf', [ReminderController::class, 'exportPdf'])->name('export.pdf');
        Route::put('/{reminder}', [ReminderController::class, 'update'])->name('update');
        Route::patch('/{reminder}/toggle', [ReminderController::class, 'toggleStatus'])->name('toggle');
        Route::delete('/{reminder}', [ReminderController::class, 'destroy'])->name('destroy');
    });

    // 7. Kelola Akun Admin (Khusus Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', UserManageController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
