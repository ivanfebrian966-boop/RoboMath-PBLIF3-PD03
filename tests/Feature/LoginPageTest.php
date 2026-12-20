<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_mobile_login_context_is_specific_to_each_role_while_desktop_copy_stays_generic(): void
    {
        $roles = [
            'siswa' => ['Yuk, masuk ke dashboard belajarmu!', 'Masuk ke Dashboard Siswa'],
            'guru' => ['Selamat datang, Bapak/Ibu Guru!', 'Masuk ke Dashboard Guru'],
            'admin' => ['Panel Admin RoboMath', 'Masuk ke Dashboard Admin'],
        ];

        foreach ($roles as $role => [$heading, $submitLabel]) {
            $this->get(route('login', ['role' => $role]))
                ->assertOk()
                ->assertSee('data-login-role="'.$role.'"', false)
                ->assertSee('Selamat datang!')
                ->assertSee('Masuk untuk lanjutkan belajar matematika.')
                ->assertSee('Masuk sekarang')
                ->assertSee($heading)
                ->assertSee($submitLabel)
                ->assertSee('.role-switch{display:grid}', false)
                ->assertSee('aria-current="page"', false);
        }
    }
}
