# Distribuidora de Agua Potable

Cliente Laravel 12 con catálogo público, carrito de compras, cuentas de clientes y administración. El cliente usa Bootstrap y Laravel HttpClient. Las páginas comparten el encabezado, el menú y el pie de página.

## Ejecutar en Windows

Necesitas PHP 8.2 o superior, Composer, Node.js y npm. La API del repositorio se ejecuta por separado y conserva su propia conexión a la base de datos.

**Terminal 1, desde la raíz del repositorio**

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Para una primera instalación de la API, consulta el [README de la raíz](../README.md). Usa la configuración de base de datos de la API y una cuenta activa con rol Administrador. El comando `php artisan admin:create-first` crea la primera cuenta cuando el rol ya existe y la tabla de administradores está vacía.

**Terminal 2, desde la raíz del repositorio**

```powershell
cd cliente-laravel
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8001
```

Copia `.env.example` y genera la clave una sola vez por instalación. Si usas otro puerto para la API, cambia `API_BASE_URL` en el `.env` del cliente. Configura `CONTACT_EMAIL` con el correo que se publicará en Contacto.

- Cliente: [http://127.0.0.1:8001](http://127.0.0.1:8001)
- API pública: [http://127.0.0.1:8000/api/catalogo/productos](http://127.0.0.1:8000/api/catalogo/productos)
- Panel: [http://127.0.0.1:8001/admin/login](http://127.0.0.1:8001/admin/login)

El cliente usa archivos para la sesión cifrada y la caché, y usa el controlador síncrono para la cola. `php artisan config:show database` desde `cliente-laravel` muestra `default: null` y `connections: []`. No se ejecutan migraciones en el cliente. Las sesiones cifradas conservan el token administrativo en el servidor. El cierre de sesión solicita su revocación a la API y borra la sesión local.

Si el proceso que sirve la API en el puerto 8000 no tiene acceso saliente a Cloudinary, configura `API_ADMIN_BASE_URL` con una instancia de la misma API que sí tenga red. Con XAMPP local se puede usar `http://127.0.0.1/Distribuidora_de_Agua_Potable/public/api` para el panel, mientras el catálogo conserva `API_BASE_URL`.

## Catálogo público

Inicio, Nosotros, Catálogo, Detalle y Contacto comparten un layout Bootstrap. El navegador abre una ruta del cliente en el puerto 8001. `CatalogController` pide los datos a `PublicCatalogService`, que usa Laravel HttpClient para consultar la API en el puerto 8000. El controlador pasa el JSON recibido a Blade. Las dos consultas públicas permiten acceso sin token.

- `GET /api/catalogo/productos` devuelve los productos activos en `data`.
- `GET /api/catalogo/productos/{id}` devuelve el producto activo solicitado en `data` o responde 404.
- El servicio espera hasta 3 segundos para conectar y hasta 8 segundos en total. El cliente muestra un aviso si la API no responde o entrega una respuesta inválida.
- Si no se configuró un correo autorizado en `CONTACT_EMAIL`, Contacto muestra una sección informativa.

## Carrito de compras

Abre el [catálogo](http://127.0.0.1:8001/catalogo), entra a un producto con existencia, selecciona una cantidad y pulsa **Agregar al carrito**. En el [carrito](http://127.0.0.1:8001/carrito), cambia cantidades, elimina un renglón o pulsa **Vaciar carrito**. El encabezado muestra el total de unidades de la sesión actual.

El cliente guarda únicamente los IDs y cantidades en la sesión en archivos. Al mostrar el carrito, recupera el catálogo activo de la API y busca ahí los productos guardados. Para agregar o cambiar cantidades, consulta el detalle actual y valida existencias. Usa el campo `precio` devuelto por la API para el precio unitario y calcula los importes en centavos de MXN. Si un producto ya no está disponible o la API falla, el carrito conserva las cantidades, permite eliminar registros y evita presentar un total incompleto como definitivo.

| Método | Ruta web del cliente | Nombre |
| --- | --- | --- |
| GET | `/carrito` | `cart.index` |
| POST | `/carrito/productos/{id}` | `cart.store` |
| PATCH | `/carrito/productos/{id}` | `cart.update` |
| DELETE | `/carrito/productos/{id}` | `cart.remove` |
| POST | `/carrito/vaciar` | `cart.clear` |

El carrito utiliza los GET existentes `/api/catalogo/productos` y `/api/catalogo/productos/{id}`. Las operaciones de escritura afectan solo la sesión del visitante. El carrito funciona sin base de datos, registro de pedidos ni integración de pagos.

Para verificarlo localmente, desde `cliente-laravel` ejecuta `php artisan test --do-not-cache-result`. Las pruebas del carrito usan respuestas HTTP simuladas e incluyen cantidades, existencias, precios actualizados, fallos de la API y conservación de la sesión.

La verificación inicial aprobó 18 pruebas del cliente, incluidas 6 del carrito, sin fallos.

### Guion de demostración del carrito

Graba a **1280 × 720 o más**. Duración sugerida **4 minutos y 40 segundos**.

| Tiempo | Paso en pantalla | Qué decir |
| --- | --- | --- |
| 0:00–0:45 | Abre el cliente en 8001 y la API en 8000. Desde la terminal del cliente, ejecuta `php artisan config:show database`. | «El sitio se ejecuta en 8001 y la API en 8000. El cliente no tiene conexiones configuradas a una base de datos». |
| 0:45–1:35 | Abre Catálogo, entra al detalle de un producto con stock y muestra los dos GET de la API y `PublicCatalogService`. | «Laravel HttpClient consulta la lista y el detalle. Precio y existencia vienen de la API». |
| 1:35–2:30 | Selecciona una cantidad, pulsa **Agregar al carrito** y muestra el icono, el contador y el renglón del producto. Regresa al catálogo y agrega otro. | «El icono cuenta unidades. El carrito muestra el precio unitario y el subtotal de cada producto». |
| 2:30–3:30 | Cambia una cantidad, guarda, compara el total y recarga. | «El cliente comprueba la existencia actual. La sesión conserva los IDs y cantidades al recargar». |
| 3:30–4:15 | Elimina un producto y muestra que el otro sigue presente. Pulsa **Vaciar carrito** y comprueba el contador en cero. | «Eliminar afecta solo el producto seleccionado. Vaciar borra únicamente los datos del carrito». |
| 4:15–4:40 | Muestra las rutas del carrito y el estado vacío. | «Las rutas del carrito viven en el cliente. La API solo se consulta para obtener los productos». |

## Cuenta del cliente

La versión anterior, con catálogo y carrito, se conserva en el [commit de respaldo `42c9236`](https://github.com/Delicsyd/Distribuidora_de_Agua_Potable/tree/42c923659644bf6514d158793916b158330d5e01).

El catálogo y el carrito están disponibles para visitantes. **Registrarse** crea una cuenta en la API y abre la sesión del cliente. **Iniciar sesión** solicita un token con el correo y la contraseña. Desde **Perfil** se consultan los datos de la cuenta y se pueden guardar de forma independiente los datos generales, la foto y la contraseña.

| Operación | Ruta del sitio en 8001 | Endpoint de API en 8000 |
| --- | --- | --- |
| Registro | `POST /cliente/registro` | `POST /api/clientes/registro` |
| Inicio de sesión | `POST /cliente/login` | `POST /api/clientes/login` |
| Ver perfil | `GET /cliente/perfil` | `GET /api/clientes/perfil` |
| Actualizar datos generales | `PATCH /cliente/perfil` | `PATCH /api/clientes/perfil` |
| Actualizar imagen | `POST /cliente/perfil/imagen` | `POST /api/clientes/perfil/imagen` |
| Cambiar contraseña | `PUT /cliente/perfil/contrasena` | `PUT /api/clientes/perfil/contrasena` |
| Cierre de sesión | `POST /cliente/logout` | `POST /api/clientes/logout` |

El token de cliente se conserva en la sesión cifrada del sitio y el servidor lo envía como `Authorization: Bearer` al consultar o actualizar el perfil. El navegador recibe la cookie de sesión y el nombre del cliente en el encabezado. Al cerrar sesión, el cliente solicita la revocación del token y elimina los datos de acceso locales. El carrito sigue disponible.

La carga de imagen usa el servicio Cloudinary que ya utiliza la API. Si el proceso PHP de la API no tiene acceso a Cloudinary, `API_CUSTOMER_BASE_URL` puede apuntar a otra instancia de la misma API, por ejemplo la de Apache/XAMPP. El catálogo conserva `API_BASE_URL`.

El acceso con Google del proyecto principal conserva las cuentas ya vinculadas. Las cuentas registradas con contraseña usan el formulario del cliente. Coincidir en el correo no vincula automáticamente las cuentas.

### Guion de demostración de cuentas de clientes

Graba a **1280 × 720 o más**. Duración sugerida **4 minutos y 40 segundos**.

| Tiempo | Qué mostrar |
| --- | --- |
| 0:00–0:35 | Abre el cliente en 8001 y el catálogo JSON en 8000. Muestra que un visitante puede ver el catálogo y el carrito. |
| 0:35–1:20 | Registra una cuenta destinada a la grabación. Comprueba que el sitio abre el perfil y muestra el nombre. Explica que el endpoint de registro devuelve un token. Mantén su valor oculto. |
| 1:20–2:10 | Cierra sesión e inicia sesión con esa cuenta. Muestra cómo cambia el menú y cómo el servicio usa el token de sesión en las solicitudes a la API. |
| 2:10–3:40 | Desde Perfil, guarda los datos generales, selecciona y carga una foto autorizada, y cambia la contraseña con su formulario independiente. |
| 3:40–4:40 | Muestra los siete endpoints de la tabla, cierra sesión, intenta abrir el perfil y vuelve al catálogo y al carrito. Explica qué operaciones requieren token y dónde se almacena. |

## Área administrativa

| Acción en el cliente | Solicitud a la API |
| --- | --- |
| Abrir catálogo o detalle público | `GET /api/catalogo/productos` o `GET /api/catalogo/productos/{id}`, acceso público |
| Iniciar sesión | `POST /api/login`, devuelve el token |
| Entrar a una pantalla administrativa | `GET /api/me`, valida el token Bearer |
| Listar o consultar un registro | `GET` |
| Crear administrador, producto, proveedor o cliente | `POST` |
| Guardar un formulario de edición | `PUT` |
| Activar o desactivar un producto en su detalle administrativo | `PATCH` |
| Eliminar un registro o pedido | `DELETE` |
| Cerrar sesión | `POST /api/logout` |

En una edición con archivos de imagen, la solicitud de transporte usa `POST` multipart con `_method=PUT` para que PHP pueda leer los archivos.

Las imágenes se editan en **Administración → Productos → Editar** del cliente en el puerto 8001. Carga un JPEG, PNG o WebP para cada campo, o introduce una URL pública directa a la imagen. El servidor de la API sube los archivos a Cloudinary y guarda las URLs HTTPS. En la instalación de Windows verificada, prepara archivos de menos de 2 MB cada uno. Después de guardar, confirma que las tres URLs devuelvan HTTP 200 y contenido de imagen.

## Referencia del código

- [Rutas web](routes/web.php), con [rutas públicas](routes/public.php) y [rutas administrativas](routes/admin.php).
- [Controlador del catálogo](app/Http/Controllers/CatalogController.php).
- [Controlador de autenticación](app/Http/Controllers/Admin/AuthController.php).
- [Controlador de operaciones administrativas](app/Http/Controllers/Admin/ResourceController.php).
- [Servicio HttpClient público](app/Services/PublicCatalogService.php) y [servicio HttpClient administrativo](app/Services/ApiAdminService.php).

Desde el cliente, ejecuta `php artisan test` para verificar las páginas, el catálogo público y los métodos del panel.
