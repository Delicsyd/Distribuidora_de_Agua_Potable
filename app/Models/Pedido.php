<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    public const CONFIRMADO = 'confirmado';

    public const CANCELADO = 'cancelado';

    protected $table = 'pedidos';

    protected $fillable = [
        'cliente_id',
        'metodo_pago_id',
        'fecha',
        'iva',
        'descuento',
        'total',
        'imagen',
        'estado'
    ];

    protected $hidden = ['clave_idempotencia', 'huella_solicitud'];

    protected function casts(): array
    {
        return [
            'inventario_descontado_at' => 'datetime',
            'inventario_devuelto_at' => 'datetime',
            'cancelado_at' => 'datetime',
        ];
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class);
    }

    public function productosPedido()
    {
        return $this->hasMany(ProductoPedido::class);
    }

    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    public function pago()
    {
        return $this->hasOne(Pago::class);
    }
}
