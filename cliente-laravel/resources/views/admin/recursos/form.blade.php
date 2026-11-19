@extends('layouts.app')

@php
    $editing = $record !== [];
    $title = ($editing ? 'Editar ' : 'Registrar ').$definition['singular'];
@endphp

@section('title', $title)

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h1 class="mb-0">{{ $title }}</h1>
            <a class="btn btn-outline-secondary" href="{{ route('admin.'.$resource.'.index') }}">Volver a {{ strtolower($definition['title']) }}</a>
        </div>

        @include('admin.flash')

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data"
                    action="{{ $editing ? route('admin.'.$resource.'.update', $record['id']) : route('admin.'.$resource.'.store') }}">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <div class="row g-3">
                        @foreach ($definition['fields'] as $field => $config)
                            @php
                                [$label, $type] = $config;
                                $value = old($field, $record[$field] ?? $config['default'] ?? '');
                                $required = ($config['required'] ?? false) && !($editing && $type === 'password');
                            @endphp

                            <div class="{{ $type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>

                                @if ($type === 'select')
                                    <select class="form-select" id="{{ $field }}" name="{{ $field }}" @required($required)>
                                        <option value="" disabled @selected($value === '')>Selecciona una opción</option>
                                        @foreach ($related[$field] ?? $config['options'] ?? [] as $key => $option)
                                            <option value="{{ $key }}" @selected((string) (is_bool($value) ? (int) $value : $value) === (string) $key)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'textarea')
                                    <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" @required($required)>{{ $value }}</textarea>
                                @elseif ($type === 'image')
                                    <input class="form-control" type="url" id="{{ $field }}" name="{{ $field }}" maxlength="255"
                                        placeholder="https://…" value="{{ old($field) }}">
                                    <label class="form-label mt-2" for="archivo_{{ $field }}">O subir un archivo</label>
                                    <input class="form-control" id="archivo_{{ $field }}" name="archivo_{{ $field }}" type="file" accept="image/jpeg,image/png,image/webp">
                                    @if (!empty($record[$field]))
                                        <div class="form-text">Deja ambos campos vacíos para conservar la imagen actual.</div>
                                    @endif
                                @elseif ($type === 'password')
                                    <input class="form-control" type="password" id="{{ $field }}" name="{{ $field }}" minlength="8" maxlength="255" autocomplete="new-password" @required($required)>
                                    @if ($editing && $field === 'password')
                                        <div class="form-text">Deja este campo vacío para conservar la contraseña actual.</div>
                                    @endif
                                @else
                                    <input class="form-control" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}"
                                        @if ($type === 'number') min="0" step="{{ $config['step'] ?? 'any' }}" @else maxlength="255" @endif
                                        @required($required)>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <button class="btn btn-primary mt-4" type="submit">{{ $editing ? 'Guardar cambios' : 'Registrar' }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
