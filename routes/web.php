<?php

use App\Http\Controllers\DashboardController;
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

// --- Placeholders (Member 1). Each owner replaces their own line with their real routes. ---
Route::middleware('auth')->group(function () {
    Route::view('/employees', 'placeholder', ['name' => 'Directory'])->name('employees.index');         // Member 2
    Route::view('/announcements', 'placeholder', ['name' => 'Notices'])->name('announcements.index');   // Member 3
    Route::view('/documents', 'placeholder', ['name' => 'Documents'])->name('documents.index');         // Member 4
});

require __DIR__.'/auth.php';
