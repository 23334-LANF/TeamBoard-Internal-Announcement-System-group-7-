<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Everything except the login/register pages (routes/auth.php) needs a logged-in user.
Route::redirect('/', '/dashboard');

// --- Dashboard and profile (Member 1) ---
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// --- Employee directory (Member 2) ---
Route::middleware('auth')->group(function () {
    Route::resource('employees', EmployeeController::class)->only(['index', 'show']);
});
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('employees', EmployeeController::class)->only(['edit', 'update', 'destroy']);
});

// --- Notice board (Member 3) ---
Route::middleware('auth')->group(function () {
    Route::resource('announcements', AnnouncementController::class);
});
Route::middleware(['auth', 'admin'])->group(function () {
    Route::patch('announcements/{announcement}/pin', [AnnouncementController::class, 'togglePin'])
        ->name('announcements.pin');
});

// --- Document sharing (Member 4) ---
Route::middleware('auth')->group(function () {
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');
    Route::resource('documents', DocumentController::class)->only(['index', 'create', 'store', 'destroy']);
});

require __DIR__.'/auth.php';
