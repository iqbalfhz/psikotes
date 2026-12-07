<?php

use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/tes', 'pages.tests')->name('tests.index');
Route::view('/tentang', 'pages.about')->name('about');
Route::view('/penafian', 'pages.disclaimer')->name('disclaimer');

Route::get('/tes/{slug}', [TestController::class, 'show'])->name('tests.show');
Route::get('/tes/{slug}/kerjakan', [TestController::class, 'take'])->name('tests.take');
Route::post('/tes/{slug}/hasil', [TestController::class, 'grade'])->name('tests.grade');
