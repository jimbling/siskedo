<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

class UserAvatarController extends Controller
{
    /**
     * Tampilkan avatar pengguna dari storage private.
     */
    public function show(Request $request, User $user)
    {
        abort_unless($request->user()?->id === $user->id || $request->user()?->can('users.manage'), 403);
        abort_unless($user->avatar_path, 404);

        if (! Storage::disk('local')->exists($user->avatar_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($user->avatar_path);
    }

    /**
     * Simpan/Update avatar pengguna.
     */
    public function store(Request $request, User $user)
    {
        abort_unless($request->user()?->id === $user->id || $request->user()?->can('users.manage'), 403);

        $request->validate([
            'avatar' => 'image|max:2048|mimes:jpeg,png,jpg,webp',
        ]);

        // Hapus avatar lama jika ada
        if ($user->avatar_path && Storage::disk('local')->exists($user->avatar_path)) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        // Simpan avatar baru
        $path = $request->file('avatar')->store('siskedo/avatars', 'local');

        $user->update(['avatar_path' => $path]);

        \App\Services\AuditLogger::record('avatar_updated', $user, [], ['avatar_path' => $path]);

        return back()->with('status', 'Foto profile berhasil diupdate.');
    }

    /**
     * Hapus avatar pengguna.
     */
    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()?->id === $user->id || $request->user()?->can('users.manage'), 403);

        if ($user->avatar_path && Storage::disk('local')->exists($user->avatar_path)) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        $user->update(['avatar_path' => null]);

        \App\Services\AuditLogger::record('avatar_removed', $user, [], []);

        return back()->with('status', 'Foto profile dihapus.');
    }
}