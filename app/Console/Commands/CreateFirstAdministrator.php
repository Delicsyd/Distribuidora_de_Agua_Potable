<?php

namespace App\Console\Commands;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateFirstAdministrator extends Command
{
    protected $signature = 'admin:create-first';

    protected $description = 'Create the first administrator using an existing active Administrator role';

    public function handle(): int
    {
        if (Administrador::query()->exists()) {
            $this->error('Ya existe al menos un administrador; este comando solo crea el primero.');

            return self::FAILURE;
        }

        $role = Rol::query()
            ->where('nombre', 'Administrador')
            ->where('estado', true)
            ->first();

        if ($role === null) {
            $this->error('No existe un rol activo llamado Administrador. No se creó ningún rol.');

            return self::FAILURE;
        }

        $data = [
            'nombres' => $this->ask('Nombres'),
            'apellidos' => $this->ask('Apellidos'),
            'correo' => $this->ask('Correo electrónico'),
            'usuario' => $this->ask('Usuario'),
            'telefono' => $this->ask('Teléfono'),
            'direccion' => $this->ask('Dirección (opcional)'),
            'url_imagen' => $this->ask('URL de imagen (opcional)', ''),
            'contraseña' => $this->secret('Contraseña'),
            'contraseña_confirmation' => $this->secret('Confirmar contraseña'),
        ];

        $validator = Validator::make($data, [
            'nombres' => 'required|string|max:255',
            'apellidos' => 'required|string|max:255',
            'correo' => 'required|email|max:255',
            'usuario' => 'required|string|max:255|unique:administradores,usuario',
            'telefono' => 'required|string|max:255|unique:administradores,telefono',
            'direccion' => 'nullable|string|max:255',
            'url_imagen' => 'nullable|string|max:255',
            'contraseña' => 'required|string|min:8|max:255|confirmed',
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        unset($data['contraseña_confirmation']);

        Administrador::query()->create([
            ...$data,
            'contraseña' => Hash::make($data['contraseña']),
            'rol_id' => $role->id,
            'estado' => 'Activo',
        ]);

        $this->info('Administrador inicial creado correctamente.');

        return self::SUCCESS;
    }
}
