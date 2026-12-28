<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BackupDownloadController;
use App\Http\Controllers\BantuanSuratController;
use App\Http\Controllers\BukuIndukCetakController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\Install\InstallerController;
use App\Http\Controllers\KesehatanController;
use App\Http\Controllers\MutasiMasukSuratController;
use App\Http\Controllers\RaporArsipDownloadController;
use App\Http\Controllers\RekapBantuanController;
use App\Http\Controllers\SchoolIdentityController;
use App\Http\Controllers\SiswaExportController;
use App\Http\Controllers\UpdateUploadController;
use App\Http\Controllers\UserAvatarController;
use App\Http\Controllers\VerifikasiPublikController;
use App\Livewire\Akademik\KesehatanIndex;
use App\Livewire\Akademik\MutasiMasukForm;
use App\Livewire\Akademik\MutasiMasukIndex;
use App\Livewire\Akademik\MutasiMasukShow;
use App\Livewire\Akademik\NonAktifIndex;
use App\Livewire\Akademik\NonAktifKelulusan;
use App\Livewire\Akademik\NonAktifMutasiKeluar;
use App\Livewire\Akademik\NonAktifShow;
use App\Livewire\Akademik\RaporArsipIndex;
use App\Livewire\Akademik\RaporIndex;
use App\Livewire\Akademik\RaporPengaturan;
use App\Livewire\Akademik\RaporShow;
use App\Livewire\Akademik\RombelIndex;
use App\Livewire\ArsipDokumen;
use App\Livewire\Auth\AccountSettings;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Bantuan\BantuanLainnyaIndex;
use App\Livewire\Bantuan\BantuanProgramIndex;
use App\Livewire\Bantuan\RekapBantuanIndex;
use App\Livewire\BukuInduk\BukuIndukIndex;
use App\Livewire\BukuInduk\BukuIndukShow;
use App\Livewire\Dashboard;
use App\Livewire\NotificationCenter;
use App\Livewire\Referensi\Akademik;
use App\Livewire\Referensi\Kelas;
use App\Livewire\Referensi\ReferensiTable;
use App\Livewire\Settings\AuditLogIndex;
use App\Livewire\Settings\Backup;
use App\Livewire\Settings\IdentitasSekolah;
use App\Livewire\Settings\Navigation;
use App\Livewire\Settings\Update;
use App\Livewire\Settings\Users;
use App\Livewire\Siswa\ImportSiswa;
use App\Livewire\Siswa\SiswaForm;
use App\Livewire\Siswa\SiswaIndex;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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
    Route::get('/lupa-password', ForgotPassword::class)->name('settings.forgot-password');
    // Kompatibilitas: path lama tetap berfungsi (redirect ke path baru)
    Route::redirect('/pengaturan/lupa-password', '/lupa-password');
    Route::get('/reset-password/{token}/{email}', ResetPassword::class)->name('password.reset');
});

// Rute Terproteksi (hanya setelah sistem terinstal dan user login)
Route::middleware(['web', 'EnsureInstalled', 'auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/notifikasi', NotificationCenter::class)->name('notifikasi.index');

    // Akun Saya (semua user login boleh kelola akunnya sendiri, termasuk 2FA)
    Route::get('/pengaturan/akun', AccountSettings::class)->name('settings.account');

    // Rute CRUD Siswa (hanya untuk user dengan permission siswa.view/edit/delete)
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/siswa', SiswaIndex::class)->name('siswa.index');
        Route::get('/siswa/create', SiswaForm::class)->name('siswa.create');
        Route::get('/siswa/{siswa}/edit', SiswaForm::class)->name('siswa.edit');
    });

    Route::middleware('can:siswa.edit')->group(function () {
        Route::post('/siswa/{siswa}', SiswaForm::class)
            ->name('siswa.update');
    });

    Route::middleware('can:siswa.delete')->group(function () {
        Route::delete('/siswa/{siswa}', function (Siswa $siswa) {
            abort_unless(auth()->user()?->can('siswa.delete', $siswa), 403);
            $siswa->delete(); // soft delete

            return redirect()->route('siswa.index')->with('status', 'Siswa berhasil dihapus.');
        })->name('siswa.destroy');
    });

    // Rute Import Data Siswa (hanya importer.run)
    Route::middleware('can:importer.run')->group(function () {
        Route::get('/siswa/import', ImportSiswa::class)->name('siswa.import');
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
            $path = $dir.DIRECTORY_SEPARATOR.$safeName;
            $real = realpath($path);
            $realDir = realpath($dir);

            if ($real === false || $realDir === false || ! str_starts_with($real, $realDir.DIRECTORY_SEPARATOR) || ! is_file($real)) {
                abort(404);
            }

            return response()->download($real, $safeName, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        })->name('siswa.import.download-log');
    });

    Route::get('/pengaturan/navigasi', Navigation::class)->name('settings.navigation');

    // Identitas Sekolah (hanya Super Admin / settings.manage)
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/pengaturan/identitas-sekolah', IdentitasSekolah::class)->name('settings.sekolah-identity');
        Route::get('/identitas-sekolah/logo', [SchoolIdentityController::class, 'logo'])->name('school-identity.logo');
        Route::get('/identitas-sekolah/kop', [SchoolIdentityController::class, 'kop'])->name('school-identity.kop');
    });

    // Rute Buku Induk (hanya siswa.view / dokumen sesuai akses)
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/buku-induk', BukuIndukIndex::class)->name('buku-induk.index');
        Route::get('/buku-induk/{siswa:uuid}', BukuIndukShow::class)->name('buku-induk.show');
    });

    // Route untuk download PDF Buku Induk yang sudah di-generate
    Route::get('/buku-induk/{siswa:uuid}/download', [BukuIndukCetakController::class, 'download'])
        ->name('buku-induk.download')
        ->middleware('can:siswa.view');
    Route::post('/buku-induk/{siswa:uuid}/cetak', [BukuIndukCetakController::class, 'cetak'])
        ->name('buku-induk.cetak-process')
        ->middleware('can:siswa.view');

    // Rute Bantuan
    Route::middleware('can:bantuan.view')->group(function () {
        Route::get('/bantuan', BantuanProgramIndex::class)->name('bantuan.program');
        // Unduh PDF Surat Keterangan (regenerate jika belum ada)
        Route::get('/bantuan/{bantuan:uuid}/surat/download', [BantuanSuratController::class, 'download'])
            ->name('bantuan.surat.download');
        Route::get('/bantuan/{bantuan:uuid}/surat/download-aktivasi', [BantuanSuratController::class, 'download'])
            ->name('bantuan.surat.download_aktivasi');
        // Unduh hasil Cetak Masal (gabungan PDF per Tahun+Tahap)
        Route::get('/bantuan/cetak-masal/download/{filename}', [BantuanSuratController::class, 'downloadMasal'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('bantuan.cetak-masal-download');

        // Rekap Bantuan: halaman analisis + cetak PDF rekap tahunan
        Route::get('/rekap-bantuan', RekapBantuanIndex::class)->name('bantuan.rekap');
        Route::get('/rekap-bantuan/{tahun}/download', [RekapBantuanController::class, 'download'])
            ->name('bantuan.rekap.download');

        // Bantuan Lainnya: manajemen penerima bantuan non-PIP secara manual
        Route::get('/bantuan-lainnya', BantuanLainnyaIndex::class)->name('bantuan.lainnya');
    });

    // Arsip Dokumen (akses view dokumen)
    Route::middleware('can:dokumen.view')->group(function () {
        Route::get('/arsip-dokumen', ArsipDokumen::class)->name('arsip-dokumen.index');
    });
    Route::middleware('can:dokumen.download')->group(function () {
        Route::get('/dokumen/{dokumen}/download', [DokumenController::class, 'download'])->name('dokumen.download');
        Route::get('/dokumen/{dokumen}/preview', [DokumenController::class, 'preview'])->name('dokumen.preview');
    });
    // Foto siswa: boleh diakses user yang punya izin siswa.view
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/siswa/{siswa:uuid}/foto', [DokumenController::class, 'foto'])->name('siswa.foto');
        Route::get('/siswa/{siswa:uuid}/foto/{jenis}', [DokumenController::class, 'fotoJenis'])
            ->whereIn('jenis', array_keys(\App\Models\FotoSiswa::JENIS))
            ->name('siswa.foto.jenis');
    });

    // Avatar Profil Pengguna
    Route::middleware('auth')->group(function () {
        Route::get('/pengguna/{user:uuid}/avatar', [UserAvatarController::class, 'show'])
            ->name('user.avatar.show');

        Route::post('/pengguna/{user:uuid}/avatar', [UserAvatarController::class, 'store'])
            ->name('user.avatar.store');

        Route::delete('/pengguna/{user:uuid}/avatar', [UserAvatarController::class, 'destroy'])
            ->name('user.avatar.destroy');
    });

    // Rute Akademik: Manajemen Rombel
    Route::middleware('can:rombel.manage')->group(function () {
        Route::get('/akademik/rombel', RombelIndex::class)->name('akademik.rombel');
    });

    // Rute Akademik: Riwayat Kesehatan
    Route::middleware('can:kesehatan.manage')->group(function () {
        Route::get('/akademik/kesehatan', KesehatanIndex::class)->name('akademik.kesehatan');
        Route::get('/akademik/kesehatan/template', [KesehatanController::class, 'template'])->name('akademik.kesehatan.template');
        Route::get('/akademik/kesehatan/export/siswa/{siswa:uuid}', [KesehatanController::class, 'exportSiswa'])->name('akademik.kesehatan.export.siswa');
        Route::get('/akademik/kesehatan/export/kelas', [KesehatanController::class, 'exportKelas'])->name('akademik.kesehatan.export.kelas');
    });

    // Rute Akademik: Peserta Didik Non-Aktif (Alumni & Mutasi Keluar)
    Route::middleware('can:nonaktif.view')->group(function () {
        Route::get('/akademik/non-aktif', NonAktifIndex::class)->name('akademik.non-aktif');
        Route::get('/akademik/non-aktif/{mutasi:uuid}', NonAktifShow::class)->name('akademik.non-aktif.show');
    });

    Route::middleware('can:nonaktif.manage')->group(function () {
        Route::get('/akademik/non-aktif-kelulusan', NonAktifKelulusan::class)->name('akademik.non-aktif.kelulusan');
        Route::get('/akademik/non-aktif-mutasi-keluar', NonAktifMutasiKeluar::class)->name('akademik.non-aktif.mutasi-keluar');
    });

    // Rute Akademik: Mutasi Masuk (pencatatan terpisah + rekonsiliasi NISN)
    Route::middleware('can:mutasi_masuk.view')->group(function () {
        Route::get('/akademik/mutasi-masuk', MutasiMasukIndex::class)->name('akademik.mutasi-masuk');

        // Rute statis harus didaftarkan sebelum parameter {mutasiMasuk}.
        Route::middleware('can:mutasi_masuk.manage')->group(function () {
            Route::get('/akademik/mutasi-masuk/create', MutasiMasukForm::class)->name('akademik.mutasi-masuk.create');
            Route::get('/akademik/mutasi-masuk/{mutasiMasuk}/edit', MutasiMasukForm::class)->name('akademik.mutasi-masuk.edit');
        });

        Route::get('/akademik/mutasi-masuk/{mutasiMasuk}/surat', [MutasiMasukSuratController::class, 'surat'])->name('akademik.mutasi-masuk.surat');
        Route::get('/akademik/mutasi-masuk/{mutasiMasuk}/surat-pindah', [MutasiMasukSuratController::class, 'suratPindah'])->name('akademik.mutasi-masuk.surat-pindah');
        Route::get('/akademik/mutasi-masuk/{mutasiMasuk}', MutasiMasukShow::class)->name('akademik.mutasi-masuk.show');
    });

    // Rute Akademik: Analisa Hasil Belajar (Rapor Peserta Didik)
    Route::middleware('can:rapor.view')->group(function () {
        Route::get('/akademik/rapor', RaporIndex::class)->name('akademik.rapor');

        Route::middleware('can:rapor.manage')->group(function () {
            Route::get('/akademik/rapor/pengaturan', RaporPengaturan::class)->name('akademik.rapor.pengaturan');
        });

        Route::get('/akademik/rapor/arsip', RaporArsipIndex::class)->name('akademik.rapor.arsip');
        Route::get('/akademik/rapor/arsip/download/{arsip:uuid}', [RaporArsipDownloadController::class, 'unduhSatu'])->name('rapor.arsip.download');
        Route::post('/akademik/rapor/arsip/download-massal', [RaporArsipDownloadController::class, 'unduhMassal'])->name('rapor.arsip.download-massal');

        // Wildcard {rapor:uuid} harus didaftarkan paling akhir agar tidak menelan /arsip.
        Route::get('/akademik/rapor/{rapor:uuid}', RaporShow::class)->name('akademik.rapor.show');
    });

    // Rute Referensi (Admin Manajemen)
    Route::middleware('can:referensi.manage')->group(function () {
        Route::get('/referensi/akademik', Akademik::class)->name('referensi.akademik');
        Route::get('/referensi/kelas', Kelas::class)->name('referensi.kelas');
        Route::get('/referensi/agama', ReferensiTable::class)->name('referensi.agama');
        Route::get('/referensi/pendidikan', ReferensiTable::class)->name('referensi.pendidikan');
        Route::get('/referensi/pekerjaan', ReferensiTable::class)->name('referensi.pekerjaan');
        Route::get('/referensi/penghasilan', ReferensiTable::class)->name('referensi.penghasilan');
        Route::get('/referensi/kebutuhan_khusus', ReferensiTable::class)->name('referensi.kebutuhan_khusus');
        Route::get('/referensi/tempat_tinggal', ReferensiTable::class)->name('referensi.tempat_tinggal');
        Route::get('/referensi/moda_transportasi', ReferensiTable::class)->name('referensi.moda_transportasi');
        Route::get('/referensi/alasan_layak_pip', ReferensiTable::class)->name('referensi.alasan_layak_pip');
        Route::get('/referensi/program_bantuan', ReferensiTable::class)->name('referensi.program_bantuan');
        Route::get('/referensi/alasan_mutasi', ReferensiTable::class)->name('referensi.alasan_mutasi');
    });

    Route::post('/logout', [LogoutController::class, 'store'])->name('logout');

    // Rute Backup & Restore Database (hanya Super Admin/Operator yang punya backup.manage)
    Route::middleware('can:backup.manage')->group(function () {
        Route::get('/pengaturan/backup', Backup::class)->name('settings.backup');
        Route::get('/pengaturan/backup/download/{uuid}', BackupDownloadController::class.'@download')->name('backup.download');
    });

    // Rute Pembaruan Aplikasi (hanya pemegang update.run)
    Route::middleware('can:update.run')->group(function () {
        Route::get('/pengaturan/pembaruan', Update::class)->name('settings.update');
        Route::post('/pengaturan/pembaruan/unggah', [UpdateUploadController::class, 'store'])->name('settings.update.upload');
    });

    // Rute Pengaturan: Manajemen Pengguna (hanya pemegang users.manage)
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/pengaturan/pengguna', Users::class)->name('settings.users');
    });

    // Rute Pengaturan: Jejak Audit (hanya pemegang audit.view)
    Route::middleware('can:audit.view')->group(function () {
        Route::get('/pengaturan/audit', AuditLogIndex::class)->name('settings.audit');
    });

    // Rute Ekspor Data Siswa ke Excel (siswa.view + exporter.run)
    Route::middleware('can:siswa.view')->group(function () {
        Route::get('/siswa/export', [SiswaExportController::class, 'export'])->name('siswa.export');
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
Route::get('/favicon.ico', [SchoolIdentityController::class, 'favicon'])->name('school-identity.favicon');

// Verifikasi keaslian dokumen via QR (publik, tanpa login)
Route::get('/v/{token}', [VerifikasiPublikController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{16,64}')
    ->middleware('throttle:60,1')
    ->name('verifikasi.public');
