@extends('layouts.app')

@section('title', $definition['title'])

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h1 class="mb-0">{{ $definition['title'] }}</h1>
            @if ($resource !== 'pedidos')
                <a class="btn btn-primary" href="{{ route('admin.'.$resource.'.create') }}">Registrar {{ $definition['singular'] }}</a>
            @endif
        </div>

        @include('admin.flash')

        @if ($loadError)
            <div class="alert alert-danger" role="alert">La API no pudo cargar los registros. Vuelve a intentarlo en unos minutos.</div>
        @elseif ($records === [])
            <p class="text-body-secondary">No hay registros.</p>
        @else
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <caption class="visually-hidden">{{ $definition['title'] }}</caption>
                        <thead class="table-light">
                            <tr>
                                <th scope="col">ID</th>
                                @foreach ($definition['columns'] as $field)
                                    <th scope="col">{{ $definition['fields'][$field][0] }}</th>
                                @endforeach
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <th scope="row">{{ $record['id'] }}</th>
                                    @foreach ($definition['columns'] as $field)
                                        <td>
                                            @include('admin.recursos.value', ['value' => $record[$field] ?? null, 'config' => $definition['fields'][$field]])
                                        </td>
                                    @endforeach
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.'.$resource.'.show', $record['id']) }}">Ver</a>
                                            @if ($resource !== 'pedidos')
                                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.'.$resource.'.edit', $record['id']) }}">Editar</a>
                                            @endif
                                            @if ($resource === 'productos')
                                                <form method="POST" action="{{ route('admin.productos.update', $record['id']) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="{{ ($record['estado'] ?? false) ? 0 : 1 }}">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">{{ ($record['estado'] ?? false) ? 'Desactivar' : 'Activar' }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
