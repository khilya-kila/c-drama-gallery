<?php

use App\Http\Controllers\ActorController;
use App\Http\Controllers\ActorPhotoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DramaController;
use App\Http\Controllers\DramaSearchController;
use App\Http\Controllers\DramaSettingController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\OstController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuotesOstController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ScrapbookBookController;
use App\Http\Controllers\ScrapbookController;
use App\Http\Controllers\ScrapbookPageController;
use App\Http\Controllers\StatisticsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('search', DramaSearchController::class)->name('search.dramas');

    Route::get('library', [LibraryController::class, 'index'])->name('library.index');
    Route::patch('library/{drama}/favorite', [LibraryController::class, 'toggleFavorite'])->name('library.favorite');
    Route::patch('library/{drama}/status', [LibraryController::class, 'updateStatus'])->name('library.status');
    Route::patch('library/{drama}/progress', [LibraryController::class, 'incrementProgress'])->name('library.progress');

    Route::post('dramas', [DramaController::class, 'store'])->name('dramas.store');
    Route::get('dramas/{drama}', [DramaController::class, 'show'])->name('dramas.show');
    Route::put('dramas/{drama}', [DramaController::class, 'update'])->name('dramas.update');
    Route::delete('dramas/{drama}', [DramaController::class, 'destroy'])->name('dramas.destroy');

    Route::get('genres', [GenreController::class, 'index'])->name('genres.index');
    Route::post('genres', [GenreController::class, 'store'])->name('genres.store');
    Route::put('genres/{genre}', [GenreController::class, 'update'])->name('genres.update');
    Route::delete('genres/{genre}', [GenreController::class, 'destroy'])->name('genres.destroy');

    Route::post('drama-settings', [DramaSettingController::class, 'store'])->name('drama-settings.store');
    Route::put('drama-settings/{dramaSetting}', [DramaSettingController::class, 'update'])->name('drama-settings.update');
    Route::delete('drama-settings/{dramaSetting}', [DramaSettingController::class, 'destroy'])->name('drama-settings.destroy');

    Route::post('platforms', [PlatformController::class, 'store'])->name('platforms.store');
    Route::put('platforms/{platform}', [PlatformController::class, 'update'])->name('platforms.update');
    Route::delete('platforms/{platform}', [PlatformController::class, 'destroy'])->name('platforms.destroy');

    Route::get('actors', [ActorController::class, 'index'])->name('actors.index');
    Route::post('actors', [ActorController::class, 'store'])->name('actors.store');
    Route::get('actors/{actor}', [ActorController::class, 'show'])->name('actors.show');
    Route::put('actors/{actor}', [ActorController::class, 'update'])->name('actors.update');
    Route::patch('actors/{actor}/favorite', [ActorController::class, 'toggleFavorite'])->name('actors.favorite');
    Route::delete('actors/{actor}', [ActorController::class, 'destroy'])->name('actors.destroy');

    Route::post('actors/{actor}/photos', [ActorPhotoController::class, 'store'])->name('actors.photos.store');
    Route::patch('actors/{actor}/photos/layout', [ActorPhotoController::class, 'updateLayout'])->name('actors.photos.layout');
    Route::put('actors/{actor}/photos/{photo}', [ActorPhotoController::class, 'update'])->name('actors.photos.update');
    Route::patch('actors/{actor}/photos/{photo}/profile', [ActorPhotoController::class, 'setAsProfile'])->name('actors.photos.set-profile');
    Route::delete('actors/{actor}/photos/{photo}', [ActorPhotoController::class, 'destroy'])->name('actors.photos.destroy');

    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show');
    Route::put('reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('scrapbook', [ScrapbookController::class, 'index'])->name('scrapbook.index');
    Route::post('scrapbook', [ScrapbookController::class, 'store'])->name('scrapbook.store');
    Route::post('scrapbook/media', [ScrapbookController::class, 'uploadMedia'])->name('scrapbook.media.store');
    Route::put('scrapbook/{scrapbook}', [ScrapbookController::class, 'update'])->name('scrapbook.update');
    Route::delete('scrapbook/{scrapbook}', [ScrapbookController::class, 'destroy'])->name('scrapbook.destroy');

    Route::post('scrapbook/books', [ScrapbookBookController::class, 'store'])->name('scrapbook.books.store');
    Route::put('scrapbook/books/{book}', [ScrapbookBookController::class, 'update'])->name('scrapbook.books.update');
    Route::delete('scrapbook/books/{book}', [ScrapbookBookController::class, 'destroy'])->name('scrapbook.books.destroy');

    Route::post('scrapbook/books/{book}/pages', [ScrapbookPageController::class, 'store'])->name('scrapbook.pages.store');
    Route::put('scrapbook/pages/{page}/move-item', [ScrapbookPageController::class, 'moveItem'])->name('scrapbook.pages.move-item');
    Route::put('scrapbook/pages/{page}', [ScrapbookPageController::class, 'update'])->name('scrapbook.pages.update');
    Route::delete('scrapbook/pages/{page}', [ScrapbookPageController::class, 'destroy'])->name('scrapbook.pages.destroy');

    Route::get('quotes-ost', [QuotesOstController::class, 'index'])->name('quotes-ost.index');
    Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
    Route::put('quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
    Route::patch('quotes/{quote}/favorite', [QuoteController::class, 'toggleFavorite'])->name('quotes.favorite');
    Route::delete('quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');

    Route::post('osts', [OstController::class, 'store'])->name('osts.store');
    Route::put('osts/{ost}', [OstController::class, 'update'])->name('osts.update');
    Route::patch('osts/{ost}/favorite', [OstController::class, 'toggleFavorite'])->name('osts.favorite');
    Route::delete('osts/{ost}', [OstController::class, 'destroy'])->name('osts.destroy');

    Route::get('statistics', StatisticsController::class)->name('statistics.index');
});

require __DIR__.'/settings.php';
