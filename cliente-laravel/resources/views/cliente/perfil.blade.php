@extends('layouts.app')
@section('title', 'Mi perfil')

@push('styles')
<style>
    .profile-page { max-width: 1100px; }
    .profile-heading { background: #eef5fb; border-radius: 1rem; }
    .profile-card { border: 1px solid #e1e9f1; border-radius: 1rem; }
    .profile-avatar { width: 96px; height: 96px; border-radius: 50%; }
    .profile-placeholder { display: inline-grid; place-items: center; background: #e7f1fa; color: #185581; }
</style>
@endpush

@section('content')
<section class="container profile-page py-4 py-lg-5">
    <header class="profile-heading p-4 mb-4">
        <h1 class="display-6 fw-bold text-water-deep mb-2">Mi perfil</h1>
        <p class="text-secondary mb-0">Administra tus datos personales, tu fotografía y la contraseña de tu cuenta.</p>
    </header>
    @foreach (['success' => 'success', 'error' => 'danger'] as $estado => $estilo)
        @if (session($estado))
            <div class="alert alert-{{ $estilo }}" role="{{ $estado === 'error' ? 'alert' : 'status' }}">{{ session($estado) }}</div>
        @endif
    @endforeach
    <div class="row g-4 align-items-start">
        <div class="col-lg-8 d-grid gap-4">
            <section class="card profile-card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-water-deep mb-3">Datos personales</h2>
                    @include('cliente.estado-perfil', ['seccion' => 'datos'])
                    <form method="POST" action="{{ route('cliente.profile.update') }}">
                        @csrf
                        @method('PATCH')
                        @include('cliente.datos')
                        <button class="btn btn-water mt-4" type="submit">Guardar cambios</button>
                    </form>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card profile-card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-water-deep mb-3">Fotografía</h2>
                    @include('cliente.estado-perfil', ['seccion' => 'foto'])
                    @php
                        $imagen = $cliente['imagen'] ?? null;
                        $imagenValida = is_string($imagen) && filter_var($imagen, FILTER_VALIDATE_URL) !== false
                            && in_array(strtolower((string) parse_url($imagen, PHP_URL_SCHEME)), ['http', 'https'], true);
                    @endphp
                    <div class="mb-3" data-product-media>
                        @if ($imagenValida)
                            <img class="profile-avatar object-fit-cover" src="{{ $imagen }}" width="96" height="96"
                                alt="Fotografía de perfil" data-product-image>
                        @endif
                        <span @class(['profile-avatar profile-placeholder', 'd-none' => $imagenValida])
                            role="img" aria-label="Avatar predeterminado" data-product-image-fallback>
                            <svg width="42" height="42" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21v-2a8 8 0 0 1 16 0v2z"/>
                            </svg>
                        </span>
                    </div>
                    <form method="POST" action="{{ route('cliente.profile.image') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label" for="imagen">Selecciona una imagen</label>
                        <input @class(['form-control', 'is-invalid' => $errors->has('imagen')])
                            id="imagen" name="imagen" type="file" accept=".jpg,.jpeg,.png,.webp"
                            aria-describedby="formatos-foto" required>
                        @error('imagen') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <p class="form-text mb-0" id="formatos-foto">JPG, JPEG, PNG o WebP. Máximo 2 MB.</p>
                        <button class="btn btn-water mt-3" type="submit">Actualizar fotografía</button>
                    </form>
                </div>
            </section>
        </div>
        <div class="col-lg-8">
            <section class="card profile-card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-water-deep mb-2">Seguridad</h2>
                    <p class="text-secondary small">Puedes cambiar la contraseña por separado de tus datos personales y tu foto.</p>
                    @include('cliente.estado-perfil', ['seccion' => 'seguridad'])
                    <form method="POST" action="{{ route('cliente.password.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            @foreach ([
                                'current_password' => 'Contraseña actual',
                                'password' => 'Nueva contraseña',
                                'password_confirmation' => 'Confirmar contraseña',
                            ] as $campo => $etiqueta)
                                <div class="{{ $loop->first ? 'col-12' : 'col-sm-6' }}">
                                    <label class="form-label" for="{{ $campo }}">{{ $etiqueta }}</label>
                                    <input @class(['form-control', 'is-invalid' => $errors->has($campo)])
                                        id="{{ $campo }}" name="{{ $campo }}" type="password"
                                        autocomplete="{{ $loop->first ? 'current-password' : 'new-password' }}"
                                        @unless ($loop->first) minlength="8" @endunless required>
                                    @error($campo) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endforeach
                        </div>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="mostrar-contrasenas">
                            <label class="form-check-label" for="mostrar-contrasenas">Mostrar contraseñas</label>
                        </div>
                        <button class="btn btn-water mt-4" type="submit">Actualizar contraseña</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const mostrarContrasenas = document.getElementById('mostrar-contrasenas');
    mostrarContrasenas.addEventListener('change', () => {
        for (const campo of ['current_password', 'password', 'password_confirmation']) {
            document.getElementById(campo).type = mostrarContrasenas.checked ? 'text' : 'password';
        }
    });
</script>
@endpush
