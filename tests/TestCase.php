<?php

namespace Tests;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function authenticateWebAdministrator(): void
    {
        $role = Rol::create([
            'nombre' => 'Administrador',
            'estado' => true,
        ]);
        $administrator = new Administrador([
            'nombres' => 'Prueba',
            'apellidos' => 'Administrador',
            'correo' => 'test-admin@example.test',
            'usuario' => 'test-admin',
            'contraseña' => Hash::make('Secreta123'),
            'url_imagen' => '',
            'rol_id' => $role->id,
            'telefono' => '5500000000',
            'direccion' => '',
            'estado' => 'Activo',
        ]);
        $administrator->setRelation('rol', $role);

        $this->actingAs($administrator, 'admin');
    }
}
