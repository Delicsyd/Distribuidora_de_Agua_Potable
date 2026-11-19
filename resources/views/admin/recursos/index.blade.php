@extends('layouts.admin')

@section('title', $label)

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">{{ $label }}</h1>
        <p class="text-muted mb-0">Gestión administrativa</p>
    </div>
    @if ($resource !== 'pedidos')
        <a href="{{ route("admin.{$resource}.create") }}" class="btn btn-primary">Registrar</a>
    @endif
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>#</th>
                @foreach ($fields as $field)
                    <th>{{ ucfirst(str_replace(['_', '-'], ' ', $field)) }}</th>
                @endforeach
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ data_get($record, 'id') ?? '-' }}</td>
                    @foreach ($fields as $field)
                        @php $value = data_get($record, $field); @endphp
                        <td>
                            @if ($field === 'estado')
                                {{ in_array(strtolower((string) $value), ['1', 'activo', 'active', 'true', 'sí', 'si']) ? 'Activo' : 'Inactivo' }}
                            @elseif (str_contains((string) $field, 'imagen'))
                                @if ($value)
                                    <img src="{{ $value }}" alt="Imagen" style="width: 52px; height: 52px; object-fit: cover;">
                                @else
                                    <span class="text-muted">Sin imagen</span>
                                @endif
                            @elseif (in_array($field, ['precio', 'total', 'monto']))
                                ${{ number_format((float) $value, 2) }}
                            @else
                                {{ is_bool($value) ? ($value ? 'Sí' : 'No') : ($value ?? '-') }}
                            @endif
                        </td>
                    @endforeach
                    <td>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ route("admin.{$resource}.show", data_get($record, 'id')) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                            @if ($resource !== 'pedidos')
                                <a href="{{ route("admin.{$resource}.edit", data_get($record, 'id')) }}" class="btn btn-sm btn-primary">Editar</a>
                            @endif
                            <form action="{{ route("admin.{$resource}.destroy", data_get($record, 'id')) }}" method="POST" onsubmit="return confirm('¿Deseas eliminar este registro?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($fields) + 2 }}" class="text-center text-muted py-4">No hay registros disponibles.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
