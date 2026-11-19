<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Cliente extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'clientes';

    protected $fillable = [
        'nombres',
        'apellidos',
        'correo',
        'google_id',
        'contraseña',
        'telefono',
        'imagen',
        'estado',
    ];

    protected $hidden = [
        'contraseña',
        'google_id',
    ];

    public function getAuthPassword()
    {
        return $this->contraseña;
    }

    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
        ];
    }

    public function direcciones()
    {
        return $this->hasMany(Direccion::class);
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }
}
