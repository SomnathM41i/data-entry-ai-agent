<?php

use App\Http\Controllers\DataEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DataEntryController::class, 'create'])->name('entries.create');
Route::post('/entries', [DataEntryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('entries.store');
