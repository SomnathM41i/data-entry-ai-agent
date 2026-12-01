<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ConnectClaudeController;
use App\Http\Controllers\DataEntryController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\RequireDeployKey;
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
    Route::post('/entries/{job}/discard', [DataEntryController::class, 'discard'])->name('entries.discard');
    Route::get('/profiles', [ProfileController::class, 'index'])->name('profiles.index');
    Route::get('/profiles/export', [ProfileController::class, 'export'])->name('profiles.export');
    Route::get('/profiles/{profile}', [ProfileController::class, 'show'])->name('profiles.show');
    Route::post('/profiles/{profile}/sync', [ProfileController::class, 'sync'])->name('profiles.sync');

    Route::get('/entries/{job}/done', [DataEntryController::class, 'done'])->name('entries.done');

    // Admins only: link the app to their own Claude account
    Route::middleware('can:admin')->group(function () {
        Route::get('/connect-claude', [ConnectClaudeController::class, 'show'])->name('claude.connect');
        Route::post('/connect-claude', [ConnectClaudeController::class, 'store'])->name('claude.connect.create');
        Route::delete('/connect-claude', [ConnectClaudeController::class, 'destroy'])->name('claude.connect.remove');
    });
});

// Setup page for shared hosting. Switched off unless DEPLOY_KEY is set.
Route::middleware(RequireDeployKey::class)->prefix('deploy')->name('deploy.')->group(function () {
    Route::get('/unlock', [DeployController::class, 'login'])->name('login');
    Route::post('/unlock', [DeployController::class, 'unlock'])->name('unlock');
    Route::get('/', [DeployController::class, 'index'])->name('index');
    Route::post('/run/{action}', [DeployController::class, 'run'])->name('run');
    Route::post('/admin', [DeployController::class, 'createAdmin'])->name('admin');
    Route::post('/lock', [DeployController::class, 'lock'])->name('lock');
});
