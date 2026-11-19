@extends('layouts.admin')

@section('title', 'Editar producto')

@section('content')
<div class="bg-white rounded shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0">Editar producto</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.productos.index') }}">Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <p class="mb-1">{{ $error }}</p>
            @endforeach
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('admin.productos.update', $producto['id']) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="nombre">Nombre</label>
                <input class="form-control" id="nombre" name="nombre" value="{{ old('nombre', $producto['nombre'] ?? '') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="precio">Precio</label>
                <input class="form-control" id="precio" type="number" step="0.01" min="0" name="precio" value="{{ old('precio', $producto['precio'] ?? '') }}" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="descripcion">Descripción</label>
                <textarea class="form-control" id="descripcion" name="descripcion">{{ old('descripcion', $producto['descripcion'] ?? '') }}</textarea>
            </div>
            @foreach ([
                ['label' => 'Categoría', 'field' => 'categoria_id', 'options' => $categorias],
                ['label' => 'Presentación', 'field' => 'presentacion_id', 'options' => $presentaciones],
                ['label' => 'Marca', 'field' => 'marca_id', 'options' => $marcas],
            ] as $select)
                <div class="col-md-4">
                    <label class="form-label" for="{{ $select['field'] }}">{{ $select['label'] }}</label>
                    <select class="form-select" id="{{ $select['field'] }}" name="{{ $select['field'] }}" required>
                        @foreach ($select['options'] as $option)
                            <option value="{{ $option['id'] }}" @selected((string) old($select['field'], $producto[$select['field']] ?? '') === (string) $option['id'])>
                                {{ $option['nombre'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-md-4">
                <label class="form-label" for="existencia">Existencia</label>
                <input class="form-control" id="existencia" type="number" min="0" name="existencia" value="{{ old('existencia', $producto['existencia'] ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="descuento">Descuento</label>
                <input class="form-control" id="descuento" type="number" step="0.01" min="0" name="descuento" value="{{ old('descuento', $producto['descuento'] ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="estado">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="1" @selected((string) old('estado', $producto['estado'] ?? '1') === '1')>Activo</option>
                    <option value="0" @selected((string) old('estado', $producto['estado'] ?? '1') === '0')>Inactivo</option>
                </select>
            </div>
            @foreach (['imagen' => 'Imagen principal', 'imagen_secundaria' => 'Imagen secundaria', 'imagen_terciaria' => 'Imagen terciaria'] as $field => $label)
                <div class="col-md-4">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $field }}" type="file" name="{{ $field }}" accept="image/*">
                    @if (!empty($producto[$field]))
                        <img src="{{ $producto[$field] }}" alt="{{ $label }} actual" class="mt-2" style="max-width: 120px;">
                    @endif
                </div>
            @endforeach
        </div>
        <button class="btn btn-primary mt-4" type="submit">Actualizar producto</button>
    </form>
</div>
@endsection
