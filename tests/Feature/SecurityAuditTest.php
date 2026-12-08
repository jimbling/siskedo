<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use App\Policies\DokumenSiswaPolicy;
use App\Policies\SiswaPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Route hapus siswa wajib punya permission siswa.delete.
     * User tanpa permission harus mendapat 403 dan data tidak terhapus.
     */
    public function test_delete_siswa_tanpa_permission_ditolak(): void
    {
        $siswa = Siswa::first();

        if (! $siswa) {
            $this->markTestSkipped('Belum ada data siswa untuk diuji.');
        }

        $user = User::factory()->create();

        // Pastikan user baru tidak punya permission siswa.delete
        $this->assertFalse($user->can('siswa.delete'));

        $response = $this->actingAs($user)->delete(route('siswa.destroy', $siswa));

        $response->assertStatus(403);
        $this->assertNotNull($siswa->fresh(), 'Data siswa tidak boleh terhapus saat ditolak.');
    }

    /**
     * Policy Siswa: user tanpa permission tidak boleh delete / lihat NIK.
     */
    public function test_siswa_policy_menolak_tanpa_permission(): void
    {
        $user = User::factory()->create();
        $siswa = new Siswa(['nama_lengkap' => 'Dummy']);

        $this->assertFalse((new SiswaPolicy)->delete($user, $siswa));
        $this->assertFalse((new SiswaPolicy)->viewNik($user, $siswa));
    }

    /**
     * Policy DokumenSiswa: user tanpa permission tidak boleh verifikasi / unduh.
     */
    public function test_dokumen_policy_menolak_tanpa_permission(): void
    {
        $user = User::factory()->create();
        $dokumen = new \App\Models\DokumenSiswa(['jenis' => 'akta_kelahiran']);

        $this->assertFalse((new DokumenSiswaPolicy)->verify($user, $dokumen));
        $this->assertFalse((new DokumenSiswaPolicy)->download($user, $dokumen));
        $this->assertFalse((new DokumenSiswaPolicy)->view($user, $dokumen));
    }
}
