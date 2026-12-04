# Distribuidora de Agua Potable ? Administrador

Panel administrativo Laravel. Consume la API para autenticar administradores y operar los recursos. La API y el cliente se ejecutan como aplicaciones independientes.

## Instalaci?n

1. Copia .env.example a .env.
2. Ejecuta composer install y php artisan key:generate.
3. Configura API_ADMIN_URL=http://127.0.0.1:8000/api y SESSION_DRIVER=file.
4. Ejecuta npm install y npm run build si necesitas compilar recursos.
5. Inicia php artisan serve --port=8002 y abre http://127.0.0.1:8002/admin/login.

Primero inicia la API en el puerto 8000 y el cliente en el 8001. Las credenciales de base de datos, Cloudinary y PayPal se configuran en la API.

## Repositorios del sistema

- [Administrador](https://github.com/Delicsyd/Distribuidora_de_Agua_Potable)
- [API](https://github.com/Delicsyd/Distribuidora_de_Agua_Potable_API)
- [Cliente](https://github.com/Delicsyd/Distribuidora_de_Agua_Potable_Cliente)
