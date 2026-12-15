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
    // Lupa/reset kata sandi (akses guest, sebelum login)
    Route::get('/lupa-password', App\Livewire\Auth\ForgotPassword::class)->name('settings.forgot-password');
    // Kompatibilitas: path lama tetap berfungsi (redirect ke path baru)
    Route::redirect('/pengaturan/lupa-password', '/lupa-password');
    Route::get('/reset-password/{token}/{email}', App\Livewire\Auth\ResetPassword::class)->name('password.reset');
});

// Rute Terproteksi (hanya setelah sistem terinstal dan user login)
Route::middleware(['web', 'EnsureInstalled', 'auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // Rute Pengelolaan Akun (hanya untuk administrator/Super Admin)
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/pengaturan/akun', App\Livewire\Auth\AccountSettings::class)->name('settings.account');
    });


    // Rute CRUD Siswa (hanya untuk user dengan permission siswa.view/edit/delete)
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/siswa', App\Livewire\Siswa\SiswaIndex::class)->name('siswa.index');
        Route::get('/siswa/create', App\Livewire\Siswa\SiswaForm::class)->name('siswa.create');
        Route::get('/siswa/{siswa}/edit', App\Livewire\Siswa\SiswaForm::class)->name('siswa.edit');
    });

    Route::middleware('can:siswa.edit')->group(function () {
        Route::post('/siswa/{siswa}', App\Livewire\Siswa\SiswaForm::class)
            ->name('siswa.update');
    });

    Route::middleware('can:siswa.delete')->group(function () {
        Route::delete('/siswa/{siswa}', function (\App\Models\Siswa $siswa) {
            abort_unless(auth()->user()?->can('siswa.delete', $siswa), 403);
            $siswa->delete(); // soft delete
            return redirect()->route('siswa.index')->with('status', 'Siswa berhasil dihapus.');
        })->name('siswa.destroy');
    });

    // Rute Import Data Siswa (hanya importer.run)
    Route::middleware('can:importer.run')->group(function () {
        Route::get('/siswa/import', App\Livewire\Siswa\ImportSiswa::class)->name('siswa.import');
        Route::get('/siswa/import-template', function () {
            $path = base_path('docs/import-template-siswa.xlsx');
            if (! file_exists($path)) {
                abort(404);
            }
            return response()->download($path, 'template-import-siswa-siskedo.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        })->name('siswa.import.template');
        Route::get('/siswa/import/download-log/{filename}', function (string $filename) {
            $safeName = basename($filename);
            if ($safeName !== $filename || preg_match('/\A[A-Za-z0-9._-]+\z/', $safeName) !== 1) {
                abort(404);
            }

            $dir = storage_path('app/private/siskedo/import-logs');
            $path = $dir . DIRECTORY_SEPARATOR . $safeName;
            $real = realpath($path);
            $realDir = realpath($dir);

            if ($real === false || $realDir === false || ! str_starts_with($real, $realDir . DIRECTORY_SEPARATOR) || ! is_file($real)) {
                abort(404);
            }

            return response()->download($real, $safeName, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        })->name('siswa.import.download-log');
    });

    Route::get('/pengaturan/navigasi', App\Livewire\Settings\Navigation::class)->name('settings_navigasi');

    // Identitas Sekolah (hanya Super Admin / settings.manage)
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/pengaturan/identitas-sekolah', App\Livewire\Settings\IdentitasSekolah::class)->name('settings.sekolah-identity');
        Route::get('/identitas-sekolah/logo', [App\Http\Controllers\SchoolIdentityController::class, 'logo'])->name('school-identity.logo');
        Route::get('/identitas-sekolah/kop', [App\Http\Controllers\SchoolIdentityController::class, 'kop'])->name('school-identity.kop');
    });

    // Rute Buku Induk (hanya siswa.view / dokumen sesuai akses)
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/buku-induk', App\Livewire\BukuInduk\BukuIndukIndex::class)->name('buku-induk.index');
        Route::get('/buku-induk/{siswa:uuid}', App\Livewire\BukuInduk\BukuIndukShow::class)->name('buku-induk.show');
    });

    // Route untuk download PDF Buku Induk yang sudah di-generate
    Route::get('/buku-induk/{siswa:uuid}/download', [App\Http\Controllers\BukuIndukCetakController::class, 'download'])
        ->name('buku-induk.download')
        ->middleware('can:siswa.view');
    Route::post('/buku-induk/{siswa:uuid}/cetak', [App\Http\Controllers\BukuIndukCetakController::class, 'cetak'])
        ->name('buku-induk.cetak-process')
        ->middleware('can:siswa.view');

    // Rute Bantuan
    Route::middleware('can:bantuan.view')->group(function () {
        Route::get('/bantuan', App\Livewire\Bantuan\BantuanProgramIndex::class)->name('bantuan.program');
        // Unduh PDF Surat Keterangan (regenerate jika belum ada)
        Route::get('/bantuan/{bantuan:uuid}/surat/download', [App\Http\Controllers\BantuanSuratController::class, 'download'])
            ->name('bantuan.surat.download');
        Route::get('/bantuan/{bantuan:uuid}/surat/download-aktivasi', [App\Http\Controllers\BantuanSuratController::class, 'download'])
            ->name('bantuan.surat.download_aktivasi');
        // Unduh hasil Cetak Masal (gabungan PDF per Tahun+Tahap)
        Route::get('/bantuan/cetak-masal/download/{filename}', [App\Http\Controllers\BantuanSuratController::class, 'downloadMasal'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('bantuan.cetak-masal-download');

        // Rekap Bantuan: halaman analisis + cetak PDF rekap tahunan
        Route::get('/rekap-bantuan', App\Livewire\Bantuan\RekapBantuanIndex::class)->name('bantuan.rekap');
        Route::get('/rekap-bantuan/{tahun}/download', [App\Http\Controllers\RekapBantuanController::class, 'download'])
            ->name('bantuan.rekap.download');

        // Bantuan Lainnya: manajemen penerima bantuan non-PIP secara manual
        Route::get('/bantuan-lainnya', App\Livewire\Bantuan\BantuanLainnyaIndex::class)->name('bantuan.lainnya');
    });

    // Arsip Dokumen (akses view dokumen)
    Route::middleware('can:dokumen.view')->group(function () {
        Route::get('/arsip-dokumen', App\Livewire\ArsipDokumen::class)->name('arsip-dokumen.index');
    });
    Route::middleware('can:dokumen.download')->group(function () {
        Route::get('/dokumen/{dokumen}/download', [App\Http\Controllers\DokumenController::class, 'download'])->name('dokumen.download');
        Route::get('/dokumen/{dokumen}/preview', [App\Http\Controllers\DokumenController::class, 'preview'])->name('dokumen.preview');
    });
    // Foto siswa: boleh diakses user yang punya izin siswa.view
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/siswa/{siswa:uuid}/foto', [App\Http\Controllers\DokumenController::class, 'foto'])->name('siswa.foto');
    });

    // Avatar Profil Pengguna
    Route::middleware('auth')->group(function () {
        Route::get('/pengguna/{user:uuid}/avatar', [App\Http\Controllers\UserAvatarController::class, 'show'])
            ->name('user.avatar.show');

        Route::post('/pengguna/{user:uuid}/avatar', [App\Http\Controllers\UserAvatarController::class, 'store'])
            ->name('user.avatar.store');

        Route::delete('/pengguna/{user:uuid}/avatar', [App\Http\Controllers\UserAvatarController::class, 'destroy'])
            ->name('user.avatar.destroy');
    });

    // Rute Akademik: Manajemen Rombel
    Route::middleware('can:rombel.manage')->group(function () {
        Route::get('/akademik/rombel', App\Livewire\Akademik\RombelIndex::class)->name('akademik.rombel');
    });

    // Rute Akademik: Riwayat Kesehatan
    Route::middleware('can:kesehatan.manage')->group(function () {
        Route::get('/akademik/kesehatan', App\Livewire\Akademik\KesehatanIndex::class)->name('akademik.kesehatan');
        Route::get('/akademik/kesehatan/template', [App\Http\Controllers\KesehatanController::class, 'template'])->name('akademik.kesehatan.template');
        Route::get('/akademik/kesehatan/export/siswa/{siswa:uuid}', [App\Http\Controllers\KesehatanController::class, 'exportSiswa'])->name('akademik.kesehatan.export.siswa');
        Route::get('/akademik/kesehatan/export/kelas', [App\Http\Controllers\KesehatanController::class, 'exportKelas'])->name('akademik.kesehatan.export.kelas');
    });

    // Rute Referensi (Admin Manajemen)
    Route::middleware('can:referensi.manage')->group(function () {
        Route::get('/referensi/akademik', App\Livewire\Referensi\Akademik::class)->name('referensi.akademik');
        Route::get('/referensi/kelas', App\Livewire\Referensi\Kelas::class)->name('referensi.kelas');
        Route::get('/referensi/agama', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.agama');
        Route::get('/referensi/pendidikan', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.pendidikan');
        Route::get('/referensi/pekerjaan', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.pekerjaan');
        Route::get('/referensi/penghasilan', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.penghasilan');
        Route::get('/referensi/kebutuhan_khusus', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.kebutuhan_khusus');
        Route::get('/referensi/tempat_tinggal', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.tempat_tinggal');
        Route::get('/referensi/moda_transportasi', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.moda_transportasi');
        Route::get('/referensi/alasan_layak_pip', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.alasan_layak_pip');
        Route::get('/referensi/program_bantuan', App\Livewire\Referensi\ReferensiTable::class)->name('referensi.program_bantuan');
    });

    Route::post('/logout', [LogoutController::class, 'store'])->name('logout');

    // Rute Backup & Restore Database (hanya Super Admin/Operator yang punya backup.manage)
    Route::middleware('can:backup.manage')->group(function () {
        Route::get('/pengaturan/backup', App\Livewire\Settings\Backup::class)->name('settings.backup');
        Route::get('/pengaturan/backup/download/{uuid}', App\Http\Controllers\BackupDownloadController::class.'@download')->name('backup.download');
    });
});

// Rute awal (redirect ke dashboard atau login)
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Favicon publik (dapat diakses sebelum login)
Route::get('/favicon.ico', [App\Http\Controllers\SchoolIdentityController::class, 'favicon'])->name('school-identity.favicon');

