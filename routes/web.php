<?php

use App\Http\Controllers\Admin\LetterTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Warga\LetterRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\LetterRequestController as AdminLetterRequestController;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ===== ADMIN =====
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('letter-types', LetterTypeController::class)->except('show');
        
        Route::get('letter-requests/{letterRequest}/attachment', [AdminLetterRequestController::class, 'attachment'])
            ->name('letter-requests.attachment');

        Route::get('letter-requests/{letterRequest}/pdf', [AdminLetterRequestController::class, 'pdf'])
            ->name('letter-requests.pdf');

        Route::resource('letter-requests', AdminLetterRequestController::class)
            ->only(['index', 'show']);

        Route::patch('letter-requests/{letterRequest}/status', [AdminLetterRequestController::class, 'updateStatus'])
            ->name('letter-requests.status');
});

// ===== WARGA =====
Route::middleware(['auth', 'role:warga'])
    ->prefix('warga')
    ->name('warga.')
    ->group(function () {
        Route::get('letter-requests/{letterRequest}/attachment', [LetterRequestController::class, 'attachment'])
            ->name('letter-requests.attachment');

        Route::get('letter-requests/{letterRequest}/pdf', [LetterRequestController::class, 'pdf'])
            ->name('letter-requests.pdf');

        Route::resource('letter-requests', LetterRequestController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    });

require __DIR__.'/auth.php';