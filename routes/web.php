<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DRecomendationController;
use App\Http\Controllers\DSocmedController;
use App\Http\Controllers\DNewspaperController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CompRecapController;
use App\Http\Controllers\CompRecapWordController;
use App\Models\DocumentBundle;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

// Halaman utama
Route::get('/', function () {
    return view('index');
})->name('home');

// Guest
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    // HIGH-03: rate limiting — maks 5 percobaan per menit per IP
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// Auth
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $summaryData = [];
        $user = Auth::user();
        if ($user->role === 'admin') {
            $summaryData = [
                'totalDokumen'   => DocumentBundle::count(),
                'totalStaff'     => User::where('role', 'staff')->count(),
                'totalAktivitas' => ActivityLog::count(),
            ];
        }
        return view('dashboard.index', $summaryData);
    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    
    // Penerbitan Dokumen
    Route::prefix('documents')->name('documents.')->group(function () {

        // Halaman utama
        Route::get('/',                        [DocumentController::class, 'index'])->name('index');
        Route::get('/download-all/{bundle}',   [DocumentController::class, 'downloadPdfAll'])->name('download-all');

        // Surat Rekomendasi
        Route::get('/recommendation',                          [DRecomendationController::class, 'create'])->name('recommendation');
        Route::post('/recommendation',                         [DRecomendationController::class, 'store'])->name('recommendation.store');
        Route::get('/recommendation/{recomendation}/edit',     [DRecomendationController::class, 'edit'])->name('recommendation.edit');
        Route::put('/recommendation/{recomendation}',          [DRecomendationController::class, 'update'])->name('recommendation.update');
        Route::get('/recommendation/{recomendation}/download-pdf', [DRecomendationController::class, 'downloadPdf'])->name('recommendation.download-pdf');
        Route::delete('/recommendation/{recomendation}',       [DRecomendationController::class, 'destroy'])->name('recommendation.destroy');

        // Lampiran Media Sosial
        Route::get('/social-media',                        [DSocmedController::class, 'create'])->name('social-media');
        Route::post('/social-media',                       [DSocmedController::class, 'store'])->name('social-media.store');
        Route::get('/social-media/{socmed}/edit',          [DSocmedController::class, 'edit'])->name('social-media.edit');
        Route::put('/social-media/{socmed}',               [DSocmedController::class, 'update'])->name('social-media.update');
        Route::get('/social-media/{socmed}/download-pdf',  [DSocmedController::class, 'downloadPdf'])->name('social-media.download-pdf');
        Route::delete('/social-media/{socmed}',            [DSocmedController::class, 'destroy'])->name('social-media.destroy');

        // Lampiran Koran
        Route::get('/newspaper',                           [DNewspaperController::class, 'create'])->name('newspaper');
        Route::post('/newspaper',                          [DNewspaperController::class, 'store'])->name('newspaper.store');
        Route::get('/newspaper/{newspaper}/edit',          [DNewspaperController::class, 'edit'])->name('newspaper.edit');
        Route::put('/newspaper/{newspaper}',               [DNewspaperController::class, 'update'])->name('newspaper.update');
        Route::get('/newspaper/{newspaper}/download-pdf',  [DNewspaperController::class, 'downloadPdf'])->name('newspaper.download-pdf');
        Route::delete('/newspaper/{newspaper}',            [DNewspaperController::class, 'destroy'])->name('newspaper.destroy');
    });

    // Manajemen Akun Staff — CRIT-02: hanya admin
    Route::prefix('staff')->name('staff.')->middleware(\App\Http\Middleware\AdminOnly::class)->group(function () {
        Route::get('/',               [StaffAccountController::class, 'index'])->name('index');
        Route::get('/search',         [StaffAccountController::class, 'search'])->name('search');
        Route::get('/check-username', [StaffAccountController::class, 'checkUsername'])->name('checkUsername');
        Route::get('/check-email',    [StaffAccountController::class, 'checkEmail'])->name('checkEmail');
        Route::post('/',              [StaffAccountController::class, 'store'])->name('store');
        Route::get('/{user}',         [StaffAccountController::class, 'show'])->name('show');
        Route::put('/{user}',         [StaffAccountController::class, 'update'])->name('update');
        Route::delete('/{user}',      [StaffAccountController::class, 'destroy'])->name('destroy');
    });

    // Track / Riwayat Aktivitas (admin only)
    Route::prefix('track')->name('track.')->middleware(\App\Http\Middleware\AdminOnly::class)->group(function () {
        Route::get('/',     [TrackController::class, 'index'])->name('index');
        Route::get('/list', [TrackController::class, 'list'])->name('list');
    });

    // Profil Admin (admin only)
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/',  [ProfileController::class, 'show'])->name('show');
        Route::put('/',  [ProfileController::class, 'update'])->name('update');
    });

    // Rekapitulasi Pengaduan
    Route::prefix('comp-recap')->name('comp-recap.')->group(function () {
        Route::get('/',              [CompRecapController::class,     'index'])->name('index');
        Route::get('/search',        [CompRecapController::class,     'search'])->name('search');
        Route::get('/create',        [CompRecapController::class,     'create'])->name('create');
        Route::get('/create-pdf',    [CompRecapController::class,     'createPdf'])->name('create-pdf');
        Route::post('/analyze',      [CompRecapWordController::class, 'analyze'])->name('analyze');
        Route::post('/preview',      [CompRecapWordController::class, 'preview'])->name('preview');
        Route::get('/{report}/edit', [CompRecapController::class,     'edit'])->name('edit');
        Route::get('/{report}',      [CompRecapController::class,     'show'])->name('show');
        Route::delete('/{report}',   [CompRecapController::class,     'destroy'])->name('destroy');
        Route::post('/download-word',[CompRecapWordController::class, 'downloadWord'])->name('download-word');
        Route::post('/download-pdf', [CompRecapWordController::class, 'downloadPdf'])->name('download-pdf');
        Route::post('/preview-word', [CompRecapWordController::class, 'previewWord'])->name('preview-word');
    });
});
