<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/tes', 'pages.tests')->name('tests.index');
Route::view('/tentang', 'pages.about')->name('about');
Route::view('/penafian', 'pages.disclaimer')->name('disclaimer');
