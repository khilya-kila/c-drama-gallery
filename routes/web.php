<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('library', 'Library')->name('library.index');
    Route::inertia('actors', 'Actors')->name('actors.index');
    Route::inertia('reviews', 'Reviews')->name('reviews.index');
    Route::inertia('scrapbook', 'Scrapbook')->name('scrapbook.index');
    Route::inertia('quotes-ost', 'QuotesOst')->name('quotes-ost.index');
    Route::inertia('statistics', 'Statistics')->name('statistics.index');
});

require __DIR__.'/settings.php';
