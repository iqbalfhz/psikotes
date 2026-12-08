<?php

use App\Http\Controllers\ColorVisionTestController;
use App\Http\Controllers\FigureReasoningTestController;
use App\Http\Controllers\KraepelinTestController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/tes', 'pages.tests')->name('tests.index');
Route::view('/riwayat', 'pages.history')->name('history');
Route::view('/tentang', 'pages.about')->name('about');
Route::view('/disclaimer', 'pages.disclaimer')->name('disclaimer');
Route::permanentRedirect('/penafian', '/disclaimer');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Registered before the generic {slug} routes so these engines win for their tests.
Route::get('/tes/buta-warna', [ColorVisionTestController::class, 'show'])->name('color-vision.show');
Route::get('/tes/buta-warna/kerjakan', [ColorVisionTestController::class, 'take'])->name('color-vision.take')->middleware('throttle:tes');
Route::post('/tes/buta-warna/hasil', [ColorVisionTestController::class, 'grade'])->name('color-vision.grade')->middleware('throttle:tes');

Route::get('/tes/tes-koran', [KraepelinTestController::class, 'show'])->name('kraepelin.show');
Route::get('/tes/tes-koran/kerjakan', [KraepelinTestController::class, 'take'])->name('kraepelin.take')->middleware('throttle:tes');
Route::post('/tes/tes-koran/hasil', [KraepelinTestController::class, 'grade'])->name('kraepelin.grade')->middleware('throttle:tes');

Route::get('/tes/penalaran-gambar', [FigureReasoningTestController::class, 'show'])->name('figure-reasoning.show');
Route::get('/tes/penalaran-gambar/kerjakan', [FigureReasoningTestController::class, 'take'])->name('figure-reasoning.take')->middleware('throttle:tes');
Route::post('/tes/penalaran-gambar/hasil', [FigureReasoningTestController::class, 'grade'])->name('figure-reasoning.grade')->middleware('throttle:tes');

Route::get('/tes/{slug}', [TestController::class, 'show'])->name('tests.show');
Route::get('/tes/{slug}/kerjakan', [TestController::class, 'take'])->name('tests.take')->middleware('throttle:tes');
Route::post('/tes/{slug}/hasil', [TestController::class, 'grade'])->name('tests.grade')->middleware('throttle:tes');
