<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    public const PENDIENTE = 'pendiente';
    public const CAPTURANDO = 'capturando';
    public const COMPLETADO = 'completado';
    public const RECHAZADO = 'rechazado';
    public const CANCELADO = 'cancelado';
    public const ERROR = 'error';

    protected $table = 'pagos';

    protected $fillable = ['proveedor', 'estado', 'importe', 'moneda', 'clave_creacion', 'clave_captura'];

    protected $hidden = ['clave_creacion', 'clave_captura', 'url_aprobacion'];

    protected function casts(): array
    {
        return ['importe' => 'decimal:2', 'capturado_at' => 'datetime'];
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }
}
