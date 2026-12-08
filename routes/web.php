<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// --- Placeholders (Member 1). Each owner replaces their own line with their real routes. ---
Route::middleware('auth')->group(function () {
    Route::view('/employees', 'placeholder', ['name' => 'Directory'])->name('employees.index');         // Member 2
    Route::view('/announcements', 'placeholder', ['name' => 'Notices'])->name('announcements.index');   // Member 3
    Route::view('/documents', 'placeholder', ['name' => 'Documents'])->name('documents.index');         // Member 4
});
