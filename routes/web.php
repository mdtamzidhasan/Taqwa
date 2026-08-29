<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use Illuminate\Support\Facades\Route;

Route::get('locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

// Public routes
Route::get('/', HomeController::class)->name('home');
Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
Route::get('/about', AboutController::class)->name('about');
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::get('/donate', [DonationController::class, 'create'])->name('donations.create');

// Guest authentication routes
require __DIR__.'/auth.php';

// Authenticated member routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Administration routes
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return view('admin.dashboard');
    })->name('dashboard');
});
