<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateFirstAdministratorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_first_admin_with_existing_role_and_hashed_password(): void
    {
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);

        $this->artisan('admin:create-first')
            ->expectsQuestion('Nombres', 'Ana')
            ->expectsQuestion('Apellidos', 'López')
            ->expectsQuestion('Correo electrónico', 'ana@example.test')
            ->expectsQuestion('Usuario', 'ana-admin')
            ->expectsQuestion('Teléfono', '5512345678')
            ->expectsQuestion('Dirección (opcional)', 'Centro')
            ->expectsQuestion('URL de imagen (opcional)', '')
            ->expectsQuestion('Contraseña', 'Secreta123')
            ->expectsQuestion('Confirmar contraseña', 'Secreta123')
            ->expectsOutputToContain('Administrador inicial creado correctamente.')
            ->assertExitCode(0);

        $admin = Administrador::where('usuario', 'ana-admin')->firstOrFail();
        $this->assertSame($role->id, $admin->rol_id);
        $this->assertTrue(Hash::check('Secreta123', $admin->contraseña));
    }

    public function test_command_refuses_to_replace_an_existing_administrator(): void
    {
        $role = Rol::create(['nombre' => 'Administrador', 'estado' => true]);
        Administrador::create([
            'nombres' => 'Existente',
            'apellidos' => 'Administrador',
            'correo' => 'existing@example.test',
            'usuario' => 'existing-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5599999999',
            'direccion' => '',
            'estado' => 'Activo',
        ]);

        $this->artisan('admin:create-first')
            ->expectsOutputToContain('Ya existe al menos un administrador')
            ->assertExitCode(1);
    }
}
