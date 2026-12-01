<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DataEntryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DataEntryController::class, 'create'])->name('entries.create');
    Route::get('/entries', [DataEntryController::class, 'index'])->name('entries.index');
    Route::post('/entries', [DataEntryController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('entries.store');
    Route::get('/entries/{job}', [DataEntryController::class, 'show'])->name('entries.show');
    Route::get('/entries/{job}/status', [DataEntryController::class, 'status'])->name('entries.status');
    Route::get('/entries/{job}/file', [DataEntryController::class, 'file'])->name('entries.file');
    Route::get('/entries/{job}/review', [DataEntryController::class, 'review'])->name('entries.review');
    Route::post('/entries/{job}/confirm', [DataEntryController::class, 'confirm'])->name('entries.confirm');
    Route::get('/entries/{job}/done', [DataEntryController::class, 'done'])->name('entries.done');
});
