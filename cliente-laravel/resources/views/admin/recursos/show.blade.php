@extends('layouts.app')

@section('title', ucfirst($definition['singular']).' #'.$record['id'])

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h1 class="mb-0">{{ ucfirst($definition['singular']) }} #{{ $record['id'] }}</h1>
            <a class="btn btn-outline-secondary" href="{{ route('admin.'.$resource.'.index') }}">Volver a {{ strtolower($definition['title']) }}</a>
        </div>

        @include('admin.flash')

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <dl class="row mb-0">
                    @foreach ($definition['fields'] as $field => $config)
                        @continue($config[1] === 'password')
                        <dt class="col-sm-4 col-lg-3">{{ $config[0] }}</dt>
                        <dd class="col-sm-8 col-lg-9 mb-3">
                            @include('admin.recursos.value', ['value' => $record[$field] ?? null, 'previewImage' => true])
                        </dd>
                    @endforeach
                </dl>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            @if ($resource !== 'pedidos')
                <a class="btn btn-primary" href="{{ route('admin.'.$resource.'.edit', $record['id']) }}">Editar {{ $definition['singular'] }}</a>
            @endif

            <form method="POST" action="{{ route('admin.'.$resource.'.destroy', $record['id']) }}" onsubmit="return confirm('¿Eliminar este registro?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Eliminar {{ $definition['singular'] }}</button>
            </form>
        </div>
    </div>
@endsection
