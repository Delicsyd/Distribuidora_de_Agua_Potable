<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Carga de imágenes con Cloudinary

Configura `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY` y `CLOUDINARY_API_SECRET` en `.env`. Los formularios de productos y clientes aceptan imágenes JPG, PNG o WEBP de hasta 5 MB y las envían a Cloudinary. Al terminar, la página muestra una vista previa y el enlace público devuelto por Cloudinary.

Las imágenes se cargan desde el formulario de producto del panel o desde el perfil del cliente. Si cambias las credenciales, limpia la configuración en caché con `php artisan config:clear`.

## Acceso administrativo y catálogo

El panel y las operaciones administrativas de la API requieren una cuenta activa con el rol activo `Administrador`. Para crear la primera cuenta, la base debe tener ese rol y no debe contener administradores. Ejecuta `php artisan admin:create-first`; el comando solicita los datos de forma interactiva, hashea la contraseña y no crea roles.

El catálogo público usa `GET /api/catalogo/productos` y `GET /api/catalogo/productos/{id}`. Las consultas públicas muestran productos activos sin token. Las rutas CRUD administrativas requieren un token.

El sitio se ejecuta desde `cliente-laravel` con `php artisan serve --port=8001`. Su `API_BASE_URL` apunta a `http://127.0.0.1:8000/api`. El catálogo y el carrito son públicos. Los clientes con sesión pueden confirmar el carrito y consultar el historial en **Mis pedidos**.

Si abres el panel web original desde `php artisan serve` en Windows, pon en `API_ADMIN_URL` la URL de otra instancia de la API. Por ejemplo, con XAMPP y esta carpeta en `htdocs`, usa `http://127.0.0.1/Distribuidora_de_Agua_Potable/public/api`. El servidor integrado requiere otra instancia para atender las solicitudes HTTP que envía el panel.

El acceso de clientes con Google se inicia desde `/cliente/login`. Google debe tener registrada como URI de redirección la URL exacta de `GOOGLE_REDIRECT_URI` (por ejemplo, `http://127.0.0.1:8000/auth/google/callback`). Ejecuta `php artisan migrate` para agregar `google_id` y permitir teléfono nulo solo para nuevas cuentas OAuth; la migración conserva los datos y teléfonos actuales.

## API REST administrativa

La aplicación está desarrollada en **PHP 8.2 o superior** con el framework **Laravel 12**. La API REST reutiliza los modelos y la conexión a la base de datos configurada en `.env`; verifica que `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` apunten a la misma base de datos del proyecto.

Laravel Sanctum ya está instalado en este proyecto. El comando `php artisan install:api` se usa al configurar Sanctum en una instalación que aún no lo tiene; no es necesario volver a ejecutarlo aquí porque ya existen las rutas y migraciones de API.

Inicia la aplicación local con:

```bash
php artisan serve
```

La colección Postman está en [`postman/Distribuidora_Agua_Potable.postman_collection.json`](postman/Distribuidora_Agua_Potable.postman_collection.json) y el entorno de ejemplo en [`postman/Local.postman_environment.json`](postman/Local.postman_environment.json). Impórtalos en Postman, selecciona el entorno **Distribuidora Agua Potable - Local** y ejecuta la colección completa en orden con un retraso de **1100 ms** entre solicitudes (la API limita las solicitudes a 60 por minuto). Los cuerpos JSON incluyen los datos de muestra; la colección crea primero los registros relacionados y los elimina al final. Para repetir la ejecución, vuelve a ejecutar la colección completa.

Para autenticar las operaciones administrativas, envía `POST /api/login` con `usuario` y `contraseña` de un administrador activo que tenga el rol activo `Administrador`. Envía el token recibido en las solicitudes protegidas con `Authorization: Bearer <token>`. Las cuentas inactivas y otros roles no reciben tokens. El catálogo público en `/api/catalogo/productos` no requiere token.

Todos los recursos tienen operaciones `GET` (listado y consulta por ID), `POST` (crear), `PUT` (actualización parcial con los campos enviados) y `DELETE` (eliminar). Las respuestas usan JSON; los datos inválidos regresan `422` con el detalle en `errors`, y los IDs inexistentes regresan `404`.

| Recurso | Ruta base |
| --- | --- |
| Roles | `/api/roles` |
| Administradores | `/api/administradores` |
| Categorías | `/api/categorias` |
| Presentaciones | `/api/presentaciones` |
| Marcas | `/api/marcas` |
| Productos | `/api/productos` |
| Clientes | `/api/clientes` |
| Direcciones | `/api/direcciones` |
| Métodos de pago | `/api/metodos-pago` |
| Pedidos | `/api/pedidos` |
| Productos de pedido | `/api/productos-pedido` |
| Repartidores | `/api/repartidores` |
| Entregas | `/api/entregas` |
| Usuarios | `/api/usuarios` |

Para comprobar la API sin Postman, ejecuta las pruebas CRUD contra la base de datos SQLite en memoria:

```bash
php artisan test --filter=ApiCrudTest
```

En Windows, si PHPUnit informa que falta el controlador SQLite, habilita `extension=pdo_sqlite` en el `php.ini` usado por PHP CLI y abre una terminal nueva antes de ejecutar las pruebas.
