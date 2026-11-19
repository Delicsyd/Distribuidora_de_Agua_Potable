@extends('layouts.admin')

@section('title', 'Detalle de ' . $label)

@section('content')
<div class="bg-white rounded shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-1">Detalle de {{ $label }}</h1>
            <p class="text-muted mb-0">ID {{ data_get($record, 'id') ?? '—' }} · Información del registro seleccionado.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route("admin.{$resource}.index") }}" class="btn btn-outline-secondary">Volver</a>
            @if ($resource !== 'pedidos')
                <a href="{{ route("admin.{$resource}.edit", data_get($record, 'id')) }}" class="btn btn-primary">Editar</a>
            @endif
        </div>
    </div>

    @foreach ($fields as $field => $config)
        @php
            $value = data_get($record, $field);
            $fieldType = $config['type'] ?? 'text';
        @endphp
        <div class="border-bottom py-3">
            <div class="fw-bold">{{ $config['label'] }}</div>
            <div>
                @if ($fieldType === 'file')
                    @if ($value)
                        <img src="{{ $value }}" alt="Imagen" style="max-width: 180px; border-radius: 12px;">
                    @else
                        <span class="text-muted">Sin imagen</span>
                    @endif
                @elseif ($field === 'estado')
                    {{ in_array(strtolower((string) $value), ['1', 'activo', 'active', 'true', 'sí', 'si']) ? 'Activo' : 'Inactivo' }}
                @elseif (in_array($field, ['contraseña', 'password']))
                    <span class="text-muted">••••••••</span>
                @elseif (in_array($field, ['precio', 'total', 'monto']))
                    ${{ number_format((float) $value, 2) }}
                @else
                    {{ $value ?? 'No aplica' }}
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
