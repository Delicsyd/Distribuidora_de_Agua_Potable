<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Distribuidora de Agua Potable</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="mx-auto card shadow-sm" style="max-width: 32rem;">
            <div class="card-body p-4 p-md-5 text-center">
                <h1 class="h3 mb-3">Acceso de clientes</h1>
                <p class="text-muted mb-4">Inicia sesión con tu cuenta de Google para continuar al catálogo.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <a class="btn btn-primary w-100" href="{{ route('google.login') }}">
                    Continuar con Google
                </a>
                <a class="btn btn-link mt-3" href="{{ route('catalogo.index') }}">Volver al catálogo</a>
            </div>
        </div>
    </main>
</body>
</html>
