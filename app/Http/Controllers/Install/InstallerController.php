<?php

namespace App\Http\Controllers\Install;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class InstallerController
{
    /**
     * Tampilkan halaman persyaratan dan form pembuatan Super Admin.
     */
    public function index()
    {
        if (file_exists(storage_path('app/installed.lock'))) {
            return redirect()->route('dashboard');
        }

        // Self-heal: bila sudah ada akun pengguna, aplikasi dianggap terinstall.
        // Cegah pembuatan Super Admin baru hanya karena file lock hilang.
        if (User::query()->exists()) {
            file_put_contents(storage_path('app/installed.lock'), now()->toDateTimeString());

            return redirect()->route('login');
        }

        $requirements = $this->checkRequirements();

        return view('install.index', compact('requirements'));
    }

    /**
     * Proses pembuatan Super Admin lalu kunci installer.
     */
    public function store(Request $request)
    {
        // Tolak bila sudah terinstall (lock ada) ATAU sudah ada akun pengguna,
        // sehingga file lock yang hilang tidak membuka celah pembuatan Super Admin baru.
        if (file_exists(storage_path('app/installed.lock')) || User::query()->exists()) {
            abort(403, 'Aplikasi sudah terinstall.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $role = Role::findOrCreate('Super Admin', 'web');
        $user->assignRole($role);

        file_put_contents(storage_path('app/installed.lock'), now()->toDateTimeString());

        return redirect()->route('login')->with('status', 'Instalasi berhasil. Silakan masuk dengan akun Super Admin Anda.');
    }

    /**
     * Cek persyaratan server.
     *
     * @return array<string, array{label: string, ok: bool, detail: string}>
     */
    private function checkRequirements(): array
    {
        $requirements = [];

        $requirements['php'] = [
            'label' => 'PHP >= 8.2',
            'ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'detail' => 'Versi terpasang: '.PHP_VERSION,
        ];

        $extensions = [
            'bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'gd', 'intl',
            'json', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml', 'zip',
        ];

        foreach ($extensions as $extension) {
            $requirements['ext_'.$extension] = [
                'label' => 'Ekstensi: '.$extension,
                'ok' => extension_loaded($extension),
                'detail' => extension_loaded($extension) ? 'Tersedia' : 'Tidak ditemukan',
            ];
        }

        foreach (['storage', 'storage/app', 'bootstrap/cache'] as $path) {
            $requirements['write_'.str_replace('/', '_', $path)] = [
                'label' => 'Dapat ditulis: '.$path,
                'ok' => is_writable(base_path($path)),
                'detail' => is_writable(base_path($path)) ? 'Writable' : 'Tidak writable',
            ];
        }

        $requirements['app_key'] = [
            'label' => 'APP_KEY terisi',
            'ok' => filled(config('app.key')),
            'detail' => filled(config('app.key')) ? 'Sudah ada' : 'Belum ada',
        ];

        return $requirements;
    }
}
