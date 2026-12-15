<?php

use App\Http\Controllers\Web\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

// Set a new password from the link in the email (no sign-up anywhere).
Route::get('password/reset/{token}', [PasswordResetController::class, 'create'])->name('password.reset');
Route::post('password/reset', [PasswordResetController::class, 'store'])->name('password.reset.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('modules', 'pages::modules.index')->name('modules.index');
    Route::view('setup', 'setup')->name('setup');
});

Route::middleware(['auth', 'verified', 'superadmin'])->prefix('admin')->group(function () {
    Route::livewire('users', 'pages::admin.users')->name('admin.users');
});

require __DIR__.'/settings.php';
