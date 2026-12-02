<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Install\InstallerController;
use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Rute aplikasi SISKEDO
|
*/

// Rute Instalasi (hanya boleh diakses sebelum sistem terinstall)
Route::middleware(['web'])->group(function () {
    Route::get('/install', [InstallerController::class, 'index'])->name('install.index');
    Route::post('/install', [InstallerController::class, 'store'])->name('install.store');
});

// Rute Auth (hanya untuk guest)
Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/login', Login::class)->name('login');
});

// Rute Terproteksi (hanya setelah sistem terinstal dan user login)
Route::middleware(['web', 'EnsureInstalled', 'auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::post('/logout', [LogoutController::class, 'store'])->name('logout');
});

// Rute awal (redirect ke dashboard atau login)
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});
