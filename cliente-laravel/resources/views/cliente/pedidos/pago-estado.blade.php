@switch($payment['estado'] ?? null)
    @case('completado')
        <span class="badge text-bg-success">Pagado</span>
        @break
    @case('capturando')
        <span class="badge text-bg-warning">Por verificar</span>
        @break
    @case('rechazado')
        <span class="badge text-bg-danger">Rechazado</span>
        @break
    @case('cancelado')
        <span class="badge text-bg-secondary">Pago cancelado</span>
        @break
    @case('error')
        <span class="badge text-bg-danger">No se pudo iniciar</span>
        @break
    @default
        <span class="badge text-bg-light">{{ ($order['estado_pedido'] ?? null) === 'confirmado' ? 'Pendiente de pago' : 'Sin pago' }}</span>
@endswitch
