<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ProfileViewTest extends TestCase
{
    public function test_admin_can_view_profile(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee('TOTAL DOKUMEN');
        $response->assertSee('TOTAL PENGGUNA');
        $response->assertSee('STATUS AKUN');
        $response->assertSee('Informasi akun');
        $response->assertSee('Admin');
    }

    public function test_guru_can_view_profile(): void
    {
        $guru = User::where('role', 'guru')->first() ?? User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($guru)->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee('TOTAL KELAS');
        $response->assertSee('SISWA TERPANTAU');
        $response->assertSee('STATUS AKUN');
        $response->assertSee('Informasi akun');
        $response->assertSee('SEKOLAH');
        $response->assertSee('Guru');
    }

    public function test_siswa_can_view_profile(): void
    {
        $siswa = User::where('role', 'siswa')->first() ?? User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($siswa)->get(route('profil.show'));

        $response->assertOk();
        $response->assertSee('TOTAL POIN');
        $response->assertSee('SOAL SELESAI');
        $response->assertSee('STATUS AKUN');
        $response->assertSee('hari beruntun');
        $response->assertSee('Informasi akun');
        $response->assertSee('Edit profil');
        $response->assertSee('Ubah data');
        $response->assertSee('KELAS');
    }

    public function test_siswa_can_open_edit_profile_page(): void
    {
        $siswa = User::factory()->create([
            'name' => 'Budi Pratama',
            'email' => 'siswa-edit-profile-'.uniqid().'@example.test',
            'role' => 'siswa',
        ]);

        $response = $this->actingAs($siswa)->get(route('profil.edit'));

        $response->assertOk();
        $response->assertSee('Edit Profil');
        $response->assertSee('Nama Lengkap');
        $response->assertSee('Budi Pratama');
        $response->assertSee($siswa->email);
        $response->assertSee('Email dan password');
        $response->assertSee('Simpan Perubahan');
        $response->assertSee('Batal');
        $response->assertSee('max-w-xl', false);
        $response->assertDontSee('max-w-3xl', false);
    }
}
