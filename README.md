# VolleyPro

Sistema web para administrar una distribuidora de artículos de voleibol. Está desarrollado con Laravel 11, Blade, MySQL y Vite. Incluye gestión de productos, categorías, proveedores, clientes, inventario, compras, pedidos y reportes.

## Requisitos

- PHP 8.2 o superior y extensiones requeridas por Laravel.
- Composer.
- Node.js y npm.
- MySQL 8 / MariaDB compatible.
- Git.
- Postman (para probar la API).

## Instalación local

1. Clonar el repositorio y entrar a la carpeta:

   ```bash
   git clone https://github.com/JohanMoralesDev/Distribuidora_VoleyPro.git
   cd Distribuidora_VoleyPro
   ```

2. Instalar dependencias PHP y JavaScript:

   ```bash
   composer install
   npm install
   ```

3. Crear el archivo de entorno y generar la clave:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   En Windows PowerShell, si `cp` no funciona, usa `Copy-Item .env.example .env`.

4. Crear la base de datos `volleypro` en MySQL y ajustar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`.

5. Instalar Sanctum y actualizar el archivo de bloqueo de Composer, ya que esta rama incorpora la dependencia en `composer.json`:

   ```bash
   composer update laravel/sanctum
   ```

5. Ejecutar migraciones y datos de demostración:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

6. Compilar recursos y arrancar Laravel:

   ```bash
   npm run build
   php artisan serve
   ```

   Para desarrollar estilos y JavaScript en otra terminal: `npm run dev`.

> El seeder incluye un usuario administrador de demostración (`admin@volleypro.com`). La contraseña de desarrollo configurada en el seeder no debe utilizarse en producción: cámbiala inmediatamente y no publiques credenciales reales.

## Integración de API externa: API Colombia

VolleyPro consume [API Colombia](https://docs.api-colombia.com/) para consultar departamentos y municipios. Los datos se muestran en el formulario de clientes, evitando escribir manualmente cada ubicación.

- `GET /api/v1/locations/departments`: lista departamentos.
- `GET /api/v1/locations/departments/{department}/cities`: municipios del departamento seleccionado.

El cliente HTTP usa tiempo máximo de espera, reintentos, caché de 12 horas y una respuesta controlada cuando el proveedor externo no está disponible. La URL base se configura con `API_COLOMBIA_BASE_URL` en `.env`.

## API REST propia (v1)

Base URL local: `http://127.0.0.1:8000/api/v1`.

### Autenticación con Sanctum

| Método | Endpoint | Acceso | Descripción |
|---|---|---|---|
| POST | `/auth/login` | Público | Inicia sesión y entrega un token Bearer |
| GET | `/auth/me` | Token | Datos del usuario autenticado |
| POST | `/auth/logout` | Token | Revoca el token actual |

El inicio de sesión requiere `email`, `password` y `device_name`. Solo usuarios activos con rol administrador o empleado pueden generar tokens para esta API.

### Productos

Todos los endpoints de productos requieren un token Sanctum y rol administrador o empleado.

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/products` | Lista productos paginados |
| POST | `/products` | Crea un producto |
| GET | `/products/{id}` | Consulta un producto |
| PUT/PATCH | `/products/{id}` | Actualiza un producto |
| DELETE | `/products/{id}` | Desactiva el producto (borrado lógico) |

Filtros disponibles en listado: `search`, `category_id`, `active` y `per_page` (máximo 100).

Enviar el token en cada solicitud protegida:

```http
Authorization: Bearer TU_TOKEN
Accept: application/json
```

Ejemplo de cuerpo para crear o actualizar un producto:

```json
{
  "category_id": 1,
  "name": "Balón de voleibol",
  "sku": "VOL-001",
  "price": 120000,
  "sale_price": 110000,
  "stock": 10,
  "minimum_stock": 3,
  "is_active": true
}
```

La validación comprueba que la categoría y el proveedor existan, que el SKU sea único y que el precio de oferta no supere el precio normal.

## Pruebas con Postman

Importar `postman/VolleyPro-API.postman_collection.json`. Configurar la variable `base_url`, ejecutar primero el login y usar una cuenta local válida. La colección guarda el token automáticamente y contiene solicitudes para autenticación, consulta y CRUD de productos, departamentos y municipios.

Para ejecutar las pruebas automatizadas:

```bash
php artisan test
```

## Seguridad y configuración

- No subir el archivo `.env`, tokens ni contraseñas.
- Cambiar la contraseña de demostración antes de desplegar.
- En producción, usar `APP_DEBUG=false`, HTTPS y credenciales de base de datos con permisos mínimos.
- Los endpoints de escritura requieren autenticación y rol autorizado.
- Las consultas a la API externa están limitadas y cacheadas para reducir solicitudes.

## Tecnologías

Laravel 11 · PHP 8.2+ · MySQL/MariaDB · Laravel Sanctum · Blade · Tailwind CSS · Vite · API Colombia · Postman.
