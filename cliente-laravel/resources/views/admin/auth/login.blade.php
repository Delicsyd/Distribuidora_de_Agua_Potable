@extends('layouts.app')

@section('title', 'Acceso administrativo')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h2 mb-4">Acceso administrativo</h1>
                        @include('admin.flash')

                        <form method="POST" action="{{ route('admin.autenticar') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="usuario">Usuario</label>
                                <input class="form-control" id="usuario" name="usuario" value="{{ old('usuario') }}" autocomplete="username" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="password">Contraseña</label>
                                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                            </div>
                            <button class="btn btn-primary w-100" type="submit">Iniciar sesión</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
