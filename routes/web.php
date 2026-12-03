<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Install\InstallerController;
use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Settings\Navigation;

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

    // Rute CRUD Siswa (Fase 3)
    Route::get('/siswa', App\Livewire\Siswa\SiswaIndex::class)->name('siswa.index');
    Route::get('/siswa/create', App\Livewire\Siswa\SiswaForm::class)->name('siswa.create');
    Route::get('/siswa/{siswa}/edit', App\Livewire\Siswa\SiswaForm::class)->name('siswa.edit');
    Route::post('/siswa/{siswa}', App\Livewire\Siswa\SiswaForm::class)
        ->name('siswa.update');
    Route::delete('/siswa/{siswa}', function (\App\Models\Siswa $siswa) {
        abort_unless(auth()->user()?->can('siswa.delete', $siswa), 403);
        $siswa->delete(); // soft delete
        return redirect()->route('siswa.index')->with('status', 'Siswa berhasil dihapus.');
    })->name('siswa.destroy');

    Route::get('/pengaturan/navigasi', App\Livewire\Settings\Navigation::class)->name('settings_navigasi');

    // Rute Buku Induk
    Route::get('/buku-induk', App\Livewire\BukuInduk\BukuIndukIndex::class)->name('buku-induk.index');
    Route::get('/buku-induk/{siswa:uuid}', App\Livewire\BukuInduk\BukuIndukShow::class)->name('buku-induk.show');

    // Arsip Dokumen (read-only)
    Route::get('/arsip-dokumen', App\Livewire\ArsipDokumen::class)->name('arsip-dokumen.index');
    Route::get('/dokumen/{dokumen}/download', [App\Http\Controllers\DokumenController::class, 'download'])->name('dokumen.download');
    Route::get('/dokumen/{dokumen}/preview', [App\Http\Controllers\DokumenController::class, 'preview'])->name('dokumen.preview');
    Route::get('/siswa/{siswa:uuid}/foto', [App\Http\Controllers\DokumenController::class, 'foto'])->name('siswa.foto');

    Route::post('/logout', [LogoutController::class, 'store'])->name('logout');
});

// Rute awal (redirect ke dashboard atau login)
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});
