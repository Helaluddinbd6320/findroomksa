<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingReportController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoomRequestController;
use App\Http\Controllers\SendMatchLinkController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [SearchController::class, 'index'])->name('rooms.index');

Route::get('/request', [RoomRequestController::class, 'create'])->name('requests.create');
Route::post('/request', [RoomRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
Route::get('/request/thanks', [RoomRequestController::class, 'thanks'])->name('requests.thanks');

// Admin only: policy check inside the controller, signed URL against forged clicks.
Route::get('/admin-actions/matches/{listingMatch}/send', SendMatchLinkController::class)
    ->middleware('signed')
    ->name('matches.send');

Route::prefix('r/{code}')->where(['code' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', [ListingController::class, 'show'])->name('listings.show');
    Route::get('/whatsapp', [ListingController::class, 'whatsapp'])->middleware('throttle:30,1')->name('listings.whatsapp');
    Route::post('/report', [ListingReportController::class, 'store'])->middleware('throttle:10,1')->name('listings.report');
});