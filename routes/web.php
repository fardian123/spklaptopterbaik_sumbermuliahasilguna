<?php

use App\Http\Controllers\Admin\AhpController;
use App\Http\Controllers\Admin\AlternativeController;
use App\Http\Controllers\Admin\CriterionController;
use App\Http\Controllers\Admin\CriterionValueMapController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\PriceCategoryController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RankingController;
use App\Http\Controllers\Admin\SawController;
use App\Http\Controllers\Admin\WeightController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RecommendationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rekomendasi', [RecommendationController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('recommendation.index');

/*
|--------------------------------------------------------------------------
| Autentikasi admin (manual)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->prefix('admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1') // lapis kedua per IP; pembatasan utama ada di AuthController
        ->name('login.attempt');
});

/*
|--------------------------------------------------------------------------
| Area admin (wajib login sebagai admin)
|--------------------------------------------------------------------------
*/
Route::middleware('admin')->group(function () {
    Route::post('/admin/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Kriteria
        Route::resource('criteria', CriterionController::class)
            ->parameters(['criteria' => 'criterion'])
            ->except(['show']);
        Route::patch('criteria/{criterion}/toggle', [CriterionController::class, 'toggle'])->name('criteria.toggle');

        // Pemetaan nilai kriteria
        Route::get('criteria/{criterion}/maps', [CriterionValueMapController::class, 'index'])->name('criteria.maps.index');
        Route::post('criteria/{criterion}/maps', [CriterionValueMapController::class, 'store'])->name('criteria.maps.store');
        Route::put('criteria/{criterion}/maps/{map}', [CriterionValueMapController::class, 'update'])->name('criteria.maps.update');
        Route::delete('criteria/{criterion}/maps/{map}', [CriterionValueMapController::class, 'destroy'])->name('criteria.maps.destroy');

        // Kategori harga (interval Rupiah untuk filter publik)
        Route::get('price-categories', [PriceCategoryController::class, 'index'])->name('price-categories.index');
        Route::put('price-categories/{priceCategory}', [PriceCategoryController::class, 'update'])->name('price-categories.update');

        // Alternatif
        Route::post('alternatives/preview', [AlternativeController::class, 'preview'])->name('alternatives.preview');
        Route::resource('alternatives', AlternativeController::class);

        // Bobot kriteria (aktif, manual)
        Route::get('weights', [WeightController::class, 'index'])->name('weights.index');
        Route::post('weights/manual', [WeightController::class, 'storeManual'])->name('weights.manual');
        Route::post('weights/normalize', [WeightController::class, 'normalize'])->name('weights.normalize');

        // AHP
        Route::get('ahp', [AhpController::class, 'index'])->name('ahp.index');
        Route::post('ahp', [AhpController::class, 'calculate'])->name('ahp.calculate');
        Route::get('ahp/{calculation}', [AhpController::class, 'show'])->name('ahp.show');
        Route::post('ahp/{calculation}/apply', [AhpController::class, 'apply'])->name('ahp.apply');

        // SAW, ranking, riwayat
        Route::get('saw', [SawController::class, 'index'])->name('saw.index');
        Route::post('saw', [SawController::class, 'run'])->name('saw.run');
        Route::get('saw/{run}', [SawController::class, 'show'])->name('saw.show');
        Route::get('ranking', [RankingController::class, 'index'])->name('ranking.index');

        // Import dan export
        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::post('import', [ImportController::class, 'upload'])->name('import.upload');
        Route::get('import/preview', [ImportController::class, 'preview'])->name('import.preview');
        Route::post('import/confirm', [ImportController::class, 'confirm'])->name('import.confirm');
        Route::post('import/cancel', [ImportController::class, 'cancel'])->name('import.cancel');
        Route::get('import/template/{format}', [ImportController::class, 'template'])->whereIn('format', ['csv', 'xlsx'])->name('import.template');
        Route::get('export/alternatives/{format}', [ExportController::class, 'alternatives'])->whereIn('format', ['csv', 'xlsx'])->name('export.alternatives');
        Route::get('export/ranking/{format}', [ExportController::class, 'ranking'])->whereIn('format', ['csv', 'xlsx'])->name('export.ranking');
    });
});