@extends('layouts.admin')

@section('title', ($mode === 'create' ? 'Registrar ' : 'Editar ') . $label)

@section('content')
<div class="bg-white rounded shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-1">{{ $mode === 'create' ? 'Registrar' : 'Editar' }} {{ $label }}</h1>
            <p class="text-muted mb-0">Complete la información requerida.</p>
        </div>
        <a href="{{ route("admin.{$resource}.index") }}" class="btn btn-outline-secondary">Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ $mode === 'create' ? route("admin.{$resource}.store") : route("admin.{$resource}.update", data_get($record, 'id')) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if ($mode === 'edit')
            @if (request()->query('method') === 'PATCH')
                @method('PATCH')
            @else
                @method('PUT')
            @endif
        @endif

        <div class="row g-3">
            @foreach ($fields as $field => $config)
                @php
                    $value = old($field, data_get($record, $field));
                    $required = !empty($config['required']) ? 'required' : '';
                    $fieldType = $config['type'] ?? 'text';
                @endphp

                @if ($fieldType === 'select')
                    @php
                        $options = $config['options'] ?? [];
                        if (isset($config['relationship'])) {
                            $options = $related[$config['relationship']] ?? [];
                        }
                    @endphp
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $field }}">{{ $config['label'] }}</label>
                        <select class="form-select" id="{{ $field }}" name="{{ $field }}" {{ $required }}>
                            <option value="">Seleccionar</option>
                            @foreach ($options as $optionKey => $optionValue)
                                @php
                                    $relationship = $config['relationship'] ?? null;
                                    $optionLabel = match ($relationship) {
                                        'pedidos' => 'Pedido #' . data_get($optionValue, 'id'),
                                        'repartidores' => trim(
                                            data_get($optionValue, 'nombres', '') . ' '
                                            . data_get($optionValue, 'apellidos', '')
                                        ),
                                        'direcciones' => trim(
                                            data_get($optionValue, 'calle', '') . ' '
                                            . data_get($optionValue, 'numero', '') . ', '
                                            . data_get($optionValue, 'colonia', '')
                                        ),
                                        'clientes' => trim(
                                            data_get($optionValue, 'nombres', '') . ' '
                                            . data_get($optionValue, 'apellidos', '')
                                        ),
                                        default => is_array($optionValue)
                                            ? (data_get($optionValue, 'nombre') ?? data_get($optionValue, 'name') ?? data_get($optionValue, 'nombres') ?? $optionKey)
                                            : $optionValue,
                                    };
                                    $optionId = is_array($optionValue) ? data_get($optionValue, 'id') : $optionKey;
                                @endphp
                                <option value="{{ $optionId }}" {{ (string) old($field, data_get($record, $field)) === (string) $optionId ? 'selected' : '' }}>
                                    {{ $optionLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif ($fieldType === 'textarea')
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $field }}">{{ $config['label'] }}</label>
                        <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="4" {{ $required }}>{{ old($field, data_get($record, $field) ?? '') }}</textarea>
                    </div>
                @elseif ($fieldType === 'file')
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $field }}">{{ $config['label'] }}</label>
                        <input type="file" class="form-control" id="{{ $field }}" name="{{ $field }}" accept="image/*" {{ $required }}>
                        @if ($value)
                            <img src="{{ $value }}" alt="Imagen actual" class="mt-2" style="max-width: 120px;">
                        @endif
                    </div>
                @elseif ($fieldType === 'password')
                    @php
                        $isAdminPassword = $resource === 'administradores' && $field === 'contraseña';
                        $passwordLabel = $mode === 'edit' ? 'Nueva contraseña' : $config['label'];
                        $passwordRequired = $mode === 'edit' ? '' : ($isAdminPassword ? 'required' : $required);
                    @endphp
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $field }}">{{ $passwordLabel }}</label>
                        <input type="password" class="form-control" id="{{ $field }}" name="{{ $field }}" autocomplete="new-password" {{ $passwordRequired }}>
                        @if ($mode === 'edit')
                            <div class="form-text">Deje este campo vacío para conservar la contraseña actual.</div>
                        @endif
                    </div>
                    @if ($isAdminPassword && in_array($mode, ['create', 'edit'], true))
                        <div class="col-md-6">
                            <label class="form-label" for="contraseña_confirmation">
                                Confirmar {{ $mode === 'edit' ? 'nueva ' : '' }}contraseña
                            </label>
                            <input type="password" class="form-control" id="contraseña_confirmation" name="contraseña_confirmation" autocomplete="new-password" {{ $mode === 'create' ? 'required' : '' }}>
                        </div>
                    @endif
                @else
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $field }}">{{ $config['label'] }}</label>
                        <input type="{{ $fieldType }}" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, data_get($record, $field) ?? '') }}" {{ $required }}>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Guardar' : 'Actualizar' }}</button>
            <a href="{{ route("admin.{$resource}.index") }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
@endsection
