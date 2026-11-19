@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-7 col-xl-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h2 fw-bold text-water-deep mb-4">Iniciar sesión</h1>
                        @include('cliente.mensajes')

                        <form method="POST" action="{{ route('cliente.login.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="correo">Correo electrónico</label>
                                <input class="form-control" id="correo" name="correo" type="email"
                                    value="{{ is_scalar(old('correo')) ? old('correo') : '' }}" autocomplete="username" maxlength="255" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="password">Contraseña</label>
                                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                            </div>
                            <button class="btn btn-water w-100" type="submit">Iniciar sesión</button>
                        </form>

                        <p class="text-secondary text-center mb-0 mt-4">
                            ¿Todavía no tienes cuenta? <a href="{{ route('cliente.register') }}">Crear cuenta</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
