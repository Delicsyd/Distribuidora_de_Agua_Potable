@extends('layouts.app')

@section('title', 'Crear cuenta')

@section('content')
    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h2 fw-bold text-water-deep mb-4">Crear cuenta</h1>
                        @include('cliente.mensajes')

                        <form method="POST" action="{{ route('cliente.register.store') }}">
                            @csrf
                            @include('cliente.datos')
                            <div class="row g-3 mt-0">
                                <div class="col-sm-6">
                                    <label class="form-label" for="password">Contraseña</label>
                                    <input class="form-control" id="password" name="password" type="password"
                                        autocomplete="new-password" minlength="8" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="password_confirmation">Confirmar contraseña</label>
                                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                                        autocomplete="new-password" minlength="8" required>
                                </div>
                            </div>
                            <button class="btn btn-water w-100 mt-4" type="submit">Crear cuenta</button>
                        </form>

                        <p class="text-secondary text-center mb-0 mt-4">
                            ¿Ya tienes cuenta? <a href="{{ route('cliente.login') }}">Iniciar sesión</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
