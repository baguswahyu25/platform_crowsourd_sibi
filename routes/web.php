<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContributorController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\ValidatorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIBI Dataset Crowdsourcing Platform
|--------------------------------------------------------------------------
*/

// Public & Landing Routes (No Auth Required)
Route::get('/', function () {
    try {
        $activeContributors = \App\Models\User::where('role', \App\Enums\UserRole::CONTRIBUTOR->value)->where('is_active', true)->count();
        $activeValidators = \App\Models\User::where('role', \App\Enums\UserRole::VALIDATOR->value)->where('is_active', true)->count();
        $totalDatasets = \App\Models\Dataset::count();
        $validatedDatasets = \App\Models\Dataset::where('status', \App\Enums\DatasetStatus::VALIDATED->value)->count();
    } catch (\Throwable $e) {
        $activeContributors = 0;
        $activeValidators = 0;
        $totalDatasets = 0;
        $validatedDatasets = 0;
    }

    return view('pages.landing', compact(
        'activeContributors',
        'activeValidators',
        'totalDatasets',
        'validatedDatasets'
    ));
})->name('landing');

Route::get('/repository', [RepositoryController::class, 'index'])->name('repository.index');
Route::get('/repository/{id}', [RepositoryController::class, 'show'])->name('repository.show');
Route::get('/repository/{id}/download', [RepositoryController::class, 'download'])->name('repository.download');
Route::get('/repository/{id}/media', [RepositoryController::class, 'media'])->name('repository.media');

// Guest & Authentication Routes
Route::controller(AuthController::class)->name('auth.')->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.store');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->name('register.store');
    
    // Verifikasi Email OTP Routes
    Route::get('/verify-email', 'showVerifyEmail')->name('verify-email');
    Route::post('/verify-otp', 'verifyOtp')->name('verify-otp');
    Route::post('/resend-otp', 'resendOtp')->name('resend-otp');

    // Lupa Password & Reset Password Routes
    Route::get('/forgot-password', 'showForgotPassword')->name('forgot-password');
    Route::post('/forgot-password', 'sendResetLinkEmail')->name('forgot-password.store');
    Route::get('/reset-password/{token}', 'showResetPassword')->name('reset-password');
    Route::post('/reset-password', 'resetPassword')->name('reset-password.store');

    Route::post('/logout', 'logout')->name('logout');
});

// Contributor Routes
Route::middleware(['auth', 'role:contributor'])->prefix('contributor')->name('contributor.')->group(function () {
    Route::get('/dashboard', [ContributorController::class, 'dashboard'])->name('dashboard');
    Route::get('/dataset', [ContributorController::class, 'datasets'])->name('dataset.index');
    Route::get('/upload', [ContributorController::class, 'upload'])->name('dataset.upload');
    Route::post('/upload', [DatasetController::class, 'store'])->name('dataset.store');
    
    // AI Check Progress & Result Routes
    Route::get('/ai-check-failed', [DatasetController::class, 'aiCheckFailed'])->name('dataset.ai_check_failed');
    Route::get('/validation-result-failed', [DatasetController::class, 'validationResultFailed'])->name('dataset.validation_result_failed');
    Route::get('/ai-check/{id}', [DatasetController::class, 'aiCheck'])->name('dataset.ai_check');

    Route::get('/kebutuhan', [ContributorController::class, 'kebutuhan'])->name('kebutuhan.index');
});

// Validator Routes
Route::middleware(['auth', 'role:validator'])->prefix('validator')->name('validator.')->group(function () {
    Route::get('/dashboard', [ValidatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/antrean', [ValidatorController::class, 'antrean'])->name('antrean');
    Route::get('/detail/{id}', [ValidatorController::class, 'detail'])->name('detail');
    Route::post('/detail/{id}/process', [ValidatorController::class, 'processValidation'])->name('process');
    Route::get('/status', [ValidatorController::class, 'status'])->name('status');
    Route::get('/riwayat', [ValidatorController::class, 'riwayat'])->name('riwayat');
});

// Administrator Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/kebutuhan', [AdminController::class, 'kebutuhan'])->name('kebutuhan.index');
    Route::post('/kebutuhan', [AdminController::class, 'storeNeed'])->name('kebutuhan.store');
    Route::put('/kebutuhan/{id}', [AdminController::class, 'updateNeed'])->name('kebutuhan.update');
    Route::patch('/kebutuhan/{id}/toggle', [AdminController::class, 'toggleNeedStatus'])->name('kebutuhan.toggle');
    Route::delete('/kebutuhan/{id}', [AdminController::class, 'destroyNeed'])->name('kebutuhan.destroy');

    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna.index');
    Route::post('/pengguna', [\App\Http\Controllers\AdminUserController::class, 'store'])->name('pengguna.store');
    Route::patch('/pengguna/{user}', [\App\Http\Controllers\AdminUserController::class, 'update'])->name('pengguna.update');
    Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan.index');
    Route::get('/repository', [AdminController::class, 'repository'])->name('repository.index');
    Route::delete('/repository/{id}', [AdminController::class, 'destroyRepositoryDataset'])->name('repository.destroy');
});

// Dataset & General Profile Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/dataset/{dataset}/media', [DatasetController::class, 'media'])->name('dataset.media');
    Route::get('/dataset/{dataset}/validation-result', [DatasetController::class, 'validationResult'])->name('dataset.validation-result');
    Route::get('/dataset/{id}', [DatasetController::class, 'detail'])->name('dataset.detail');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.index');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
