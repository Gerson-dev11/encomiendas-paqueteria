# Encomiendas y Paquetería — Backend API (SV → US)

Backend REST en **Laravel 11 (PHP 8.2+)** diseñado para operaciones de alto volumen de encomiendas y envíos masivos entre **El Salvador (`SV`)** y **Estados Unidos (`US`)**, con arquitectura modular limpia, seguridad endurecida y aislamiento estricto por roles y camiones.

---

## Documentación Técnica
- **Endpoints completos (request, response, permisos y errores):** [docs/API_ENDPOINTS.md](docs/API_ENDPOINTS.md)
- **Diagramas de arquitectura, flujo de seguridad y ERD:** [docs/ARCHITECTURE_DIAGRAM.md](docs/ARCHITECTURE_DIAGRAM.md) *(para verlos en VS Code instala la extensión `bierner.markdown-mermaid` y presiona `Ctrl + Shift + V`)*

---

## Arquitectura y Módulos (`app/Modules/`)

El proyecto sigue un patrón **Monolito Modular + Actions + DTOs** (controladores ultra delgados sin lógica de negocio, consultas con `select()` + `with()` + `cursorPaginate(25)`):

- **`Auth`**: Registro, login, logout, `PinPepperHasher` (`HMAC-SHA256` con `AUTH_PIN_PEPPER` + `Argon2id`), `SignedCookieService` (cookie `HttpOnly` cifrada con AES y firmada con HMAC) y `AuthenticateFromSignedCookie` integrado con **Laravel Sanctum**.
- **`AccessControl`**: RBAC con 3 roles (`admin`, `secretaria`, `repartidor`) + permisos extra asignables por usuario, caché en Redis/Cache (`PermissionResolver`) y atributo nativo de PHP 8 `#[Permission('...')]` (*fail-closed*).
- **`Geography`**: Gestión de países (`SV`, `US`) y rutas geográficas con puntos de mapa (`latitude`, `longitude`, `sequence_order`).
- **`Customers`**: Registro rápido de clientes (`full_name`, `phone`, `dui`, dirección, país) con búsqueda indexada.
- **`Fleet`**: Gestión de camiones con capacidad dual (`max_weight_lb`, `max_weight_kg`, `max_packages`), aislamiento estricto del `repartidor` a su camión asignado (`TruckAccessGuard`), carga transaccional con `lockForUpdate()` e inicio de ruta local sin viajes duplicados activos.
- **`Logistics`**: Paquetes clasificados en **`seco`**, **`frio`** y **`congelado`**, conversión automática `lb` ↔ `kg`, tarifa global por libra (`price_per_lb`) cacheada con cálculo automático de `total_price`, y viajes (`pendiente` → `iniciado` → `en_camino` → `completado`) que actualizan masivamente el `current_country_id` de los paquetes al llegar al país destino.

---

## Roles y Reglas de Acceso

| Rol | Alcance |
|---|---|
| **`admin`** | Acceso total al sistema, gestión de usuarios, permisos extra, tarifas, rutas, camiones, viajes y paquetes. |
| **`secretaria`** | Mismo alcance operativo y administrativo que `admin` (rol independiente para auditoría). |
| **`repartidor`** | Aislado únicamente a su camión y ruta asignada: puede ver su camión, ver paquetes cargables en el país de su camión, cargar paquetes respetando capacidad e iniciar/completar su ruta asignada. |

> Además, `admin` / `secretaria` puede otorgar permisos adicionales directos a cualquier usuario mediante `PUT /api/v1/admin/users/{user}/permissions` con invalidación inmediata de caché.

---

## Instalación y Puesta en Marcha

### 1. Instalar dependencias y configurar entorno
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura las variables clave en `.env`:
```env
AUTH_PIN_PEPPER=tu-clave-secreta-larga-y-aleatoria
AUTH_COOKIE_NAME=enc_auth_token
AUTH_COOKIE_SECURE=false
AUTH_COOKIE_SAME_SITE=lax
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
DEFAULT_PRICE_PER_LB=5.00
```

> En producción se recomienda `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis` y `AUTH_COOKIE_SECURE=true`.

### 2. Migrar y poblar datos iniciales (Seeder idempotente)
```bash
php artisan migrate --seed
```

El seeder ([DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)) es **100% idempotente** y crea roles, permisos, países (`SV`, `US`), clasificaciones (`seco`, `frio`, `congelado`), tarifa global `$5.00/lb`, rutas con coordenadas reales, camiones activos y estos usuarios de prueba:

| Rol | Correo | Contraseña |
|---|---|---|
| `admin` | `admin@encomiendas.local` | `Admin1234!` |
| `secretaria` | `secretaria@encomiendas.local` | `Secretaria123!` |
| `repartidor` (SV) | `repartidor.sv@encomiendas.local` | `Repartidor123!` |
| `repartidor` (US) | `repartidor.us@encomiendas.local` | `Repartidor123!` |

### 3. Levantar el servidor y ejecutar pruebas
```bash
php artisan serve
php artisan test
./vendor/bin/pint --test
```
