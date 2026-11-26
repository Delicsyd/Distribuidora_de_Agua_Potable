@switch($order['estado_pedido'] ?? null)
    @case('confirmado')
        <span class="badge text-bg-success">Confirmado</span>
        @break
    @case('cancelado')
        <span class="badge text-bg-secondary">Cancelado</span>
        @break
    @default
        <span class="badge text-bg-light">{{ ! empty($order['estado']) ? 'Activo' : 'Inactivo' }}</span>
@endswitch
