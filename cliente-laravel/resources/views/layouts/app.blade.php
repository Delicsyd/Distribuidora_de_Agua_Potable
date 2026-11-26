<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b4f8a">
    <title>@yield('title', 'Inicio') | Distribuidora de Agua Potable</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex min-vh-100 flex-column">
    <a class="visually-hidden-focusable skip-link" href="#main-content">Saltar al contenido</a>

    <header>
        <nav class="navbar navbar-expand-xl navbar-dark site-navbar" aria-label="Navegación principal">
            <div class="container">
                <a class="navbar-brand" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true"></span>
                    <span>Distribuidora de Agua Potable</span>
                </a>
                <a @class(['nav-link d-inline-flex align-items-center gap-2 order-xl-1 flex-shrink-0', 'active' => request()->routeIs('cart.*')])
                    href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif>
                    <span aria-hidden="true">&#128722;</span>
                    <span class="d-none d-xl-inline">Carrito</span>
                    <span class="visually-hidden d-xl-none">Carrito</span>
                    <span class="badge rounded-pill text-bg-light" data-cart-count>{{ array_sum(session('cart', [])) }}</span>
                    <span class="visually-hidden">unidades</span>
                </a>
                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#publicNavbar"
                    aria-controls="publicNavbar"
                    aria-expanded="false"
                    aria-label="Abrir menú de navegación"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="publicNavbar">
                    <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
                        @foreach (['home' => 'Inicio', 'about' => 'Nosotros', 'catalog.index' => 'Catálogo', 'contact' => 'Contacto'] as $route => $label)
                            <li class="nav-item">
                                <a @class(['nav-link', 'active' => request()->routeIs($route === 'catalog.index' ? 'catalog.*' : $route)])
                                    href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                            </li>
                        @endforeach
                        <li class="nav-item dropdown">
                            @php($clienteAutenticado = session()->has('api_customer_token'))
                            <button @class(['nav-link dropdown-toggle', 'active' => request()->routeIs('cliente.*')])
                                type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ $clienteAutenticado ? \Illuminate\Support\Str::limit(session('api_customer_profile.nombres') ?? 'Mi cuenta', 20) : 'Mi cuenta' }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-xl-end">
                                @if ($clienteAutenticado)
                                    <li><a class="dropdown-item" href="{{ route('cliente.profile') }}">Mi perfil</a></li>
                                    <li><a class="dropdown-item" href="{{ route('cliente.orders.index') }}">Mis pedidos</a></li>
                                    <li><a class="dropdown-item" href="{{ route('cliente.orders.index', ['pagos' => 1]) }}">Mis pagos</a></li>
                                    <li>
                                        <form method="POST" action="{{ route('cliente.logout') }}">
                                            @csrf
                                            <button class="dropdown-item" type="submit">Cerrar sesión de cliente</button>
                                        </form>
                                    </li>
                                @else
                                    <li><a class="dropdown-item" href="{{ route('cliente.login') }}">Iniciar sesión</a></li>
                                    <li><a class="dropdown-item" href="{{ route('cliente.register') }}">Crear cuenta</a></li>
                                @endif
                            </ul>
                        </li>
                        @if (session()->has('api_admin_token'))
                            <li class="nav-item dropdown">
                                <button @class(['nav-link dropdown-toggle', 'active' => request()->routeIs('admin.*')])
                                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Administración
                                </button>
                                <ul class="dropdown-menu dropdown-menu-lg-end">
                                    <li><a class="dropdown-item" href="{{ route('admin.inicio') }}">Panel</a></li>
                                    @foreach (['administradores', 'productos', 'proveedores', 'clientes', 'pedidos'] as $module)
                                        <li>
                                            <a @class(['dropdown-item', 'active' => request()->routeIs('admin.'.$module.'.*')])
                                                href="{{ route('admin.'.$module.'.index') }}">{{ ucfirst($module) }}</a>
                                        </li>
                                    @endforeach
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('admin.logout') }}">
                                            @csrf
                                            <button class="dropdown-item" type="submit">Cerrar sesión</button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a @class(['nav-link', 'active' => request()->routeIs('admin.login')]) href="{{ route('admin.login') }}">Administración</a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="site-main flex-grow-1" id="main-content">
        @yield('content')
    </main>

    <footer class="site-footer mt-auto">
        <div class="container py-4">
            <small>&copy; {{ now()->year }} Distribuidora de Agua Potable</small>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
