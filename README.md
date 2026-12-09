# Encomiendas y Paquetería — Backend API (`SV → US`)

API REST en **Laravel 11 (PHP 8.2+)** diseñada para empresas de logística y envíos masivos de encomiendas entre **El Salvador (`SV`)** y **Estados Unidos (`US`)**.

Combina **velocidad y escalabilidad** (índices compuestos, `cursorPaginate`, actualizaciones masivas en lote, bloqueo pesimista `lockForUpdate`, caché RBAC y tarifa global en Redis) con **seguridad endurecida** (Sanctum + cookie `HttpOnly` cifrada con AES y firmada con HMAC + contraseñas con `PIN/Pepper` en `Argon2id` + atributos PHP 8 `#[Permission]` *fail-closed*).

---

## Documentación Técnica (`docs/`)

| Documento | Contenido |
|---|---|
| **[docs/FRONTEND_CONTRACT_MVP.md](docs/FRONTEND_CONTRACT_MVP.md)** | Contrato exacto para Frontend: payloads JSON reales, bloque `types/api.ts`, matriz Permisos vs. UI y cliente `fetch`/Axios con `credentials: 'include'`. |
| **[docs/API_ENDPOINTS.md](docs/API_ENDPOINTS.md)** | Referencia completa de los endpoints `/api/v1`, validaciones, permisos y códigos de error. |
| **[docs/ARCHITECTURE_DIAGRAM.md](docs/ARCHITECTURE_DIAGRAM.md)** | Diagramas Mermaid: capas HTTP/Seguridad, secuencia de Login, flujo `SV → US` y ERD completo. *(En VS Code instala `bierner.markdown-mermaid` y abre preview con `Ctrl + Shift + V`.)* |

---

## Flujo Logístico Completo (`SV → US`)

1. **Configuración inicial (`admin` / `secretaria`):**
   - Se define la tarifa global por libra (`price_per_lb`, por defecto `$5.00`) almacenada en `system_settings` y cacheada en memoria/Redis.
   - Se crean **rutas con puntos de mapa** (`latitude`, `longitude`, `sequence_order`) y **camiones** asignados a cada repartidor (`driver_id`), país (`country_id`) y capacidad máxima (`max_weight_lb`, `max_weight_kg`, `max_packages`).
2. **Recepción en El Salvador (`SV`):**
   - Se registran clientes remitentes/destinatarios (`full_name`, `phone`, `dui`, etc.).
   - Se registran paquetes clasificados en **`seco`**, **`frio`** o **`congelado`**, ingresando peso en **`lb` o `kg`** (el backend guarda ambas unidades y calcula `total_price = weight_lb * price_per_lb` automáticamente).
   - El paquete nace con `origin_country_id = SV`, `destination_country_id = US`, `current_country_id = SV` y `status = received`.
3. **Viaje Internacional (`SV → US`):**
   - `admin` / `secretaria` crea un viaje `international` y agrupa paquetes de `SV`.
   - El viaje transiciona: `pendiente` → `iniciado` → `en_camino` → `completado`.
   - Al marcar **`completado`**, un `UPDATE` masivo atómico mueve todos los paquetes del viaje a **`current_country_id = US`** con estado `arrived_destination_country`.
4. **Distribución en Estados Unidos (`US`) por Repartidores/Encomendistas:**
   - Cada `repartidor` está **aislado estrictamente a su camión asignado** (`driver_id = auth.id`).
   - Carga paquetes disponibles en su mismo país (`US`) dentro de `max_weight_lb` y `max_packages` (con `lockForUpdate()` contra concurrencia).
   - Inicia su ruta asignada (`POST /api/v1/trucks/{truck}/start-route`), creando un viaje `local_delivery` en estado `iniciado` (sin permitir viajes activos duplicados) y cambiando los paquetes a `out_for_delivery`.
   - Al completar la ruta (`completado`), todos los paquetes pasan a `delivered`.

---

## Arquitectura Modular (`app/Modules/`)

Monolito Modular con **Actions + DTOs** (controladores ultra delgados sin lógica de negocio):

- **`Auth`**: `PinPepperHasher` (`HMAC-SHA256` + `Argon2id`), `SignedCookieService` (AES + `HMAC-SHA256`), `AuthenticateFromSignedCookie` (priorizado antes de `auth:sanctum`).
- **`AccessControl`**: Roles (`admin`, `secretaria`, `repartidor`), permisos directos extra por usuario, `PermissionResolver` cacheado y atributo PHP 8 `#[Permission]` *fail-closed*.
- **`Geography`**: Países (`SV`, `US`) y rutas con puntos geográficos ordenados.
- **`Customers`**: Clientes con índices en `dui`, `phone` y `full_name`.
- **`Fleet`**: Camiones, `TruckAccessGuard` (aislamiento anti-IDOR), carga validada por capacidad/país e inicio de ruta.
- **`Logistics`**: Categorías (`seco`, `frio`, `congelado`), `WeightConverter` (`lb` ↔ `kg`), `PricingService`, paquetes y viajes.

---

## Conexión desde Frontend (Cookie Firmada + CORS)

- La autenticación **no expone el token en el cuerpo JSON**: viaja en una cookie **`HttpOnly`, cifrada y firmada** (`enc_auth_token`).
- Todo cliente web debe enviar **`credentials: 'include'`** (`fetch`) o **`withCredentials: true`** (Axios).
- Configura el origen exacto de tu frontend en `.env` (nunca `*`):
  ```env
  CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
  ```
- Si la cookie es alterada en el cliente, el backend responde **`401 Unauthorized`** con `code: "INVALID_AUTH_COOKIE"`.

---

## Instalación y Prueba Local

### 1. Instalar dependencias y configurar `.env`
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Variables recomendadas en `.env` para desarrollo local:
```env
AUTH_PIN_PEPPER=change-this-to-a-long-random-secret-key
AUTH_COOKIE_NAME=enc_auth_token
AUTH_COOKIE_TTL=10080
AUTH_COOKIE_SECURE=false
AUTH_COOKIE_SAME_SITE=lax
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
DEFAULT_PRICE_PER_LB=5.00
RBAC_CACHE_TTL=3600
```

> **Producción:** usa `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis` y `AUTH_COOKIE_SECURE=true`.

### 2. Migrar y sembrar datos iniciales (`DatabaseSeeder` idempotente)
```bash
php artisan migrate --seed
```

El seeder es **100% idempotente** (`firstOrCreate` / `updateOrCreate`) y pobla:
- 3 roles (`admin`, `secretaria`, `repartidor`) con sus permisos
- 2 países (`SV`, `US`) y 3 clasificaciones (`seco`, `frio`, `congelado`)
- Tarifa global `price_per_lb = 5.00`
- 2 rutas con coordenadas reales (San Salvador → Comalapa y Virginia → Maryland) y 2 camiones activos (`SV-C100-01` y `US-VA-2001`)

#### Credenciales de prueba sembradas
| Rol | Correo | Contraseña | Alcance |
|---|---|---|---|
| `admin` | `admin@encomiendas.local` | `Admin1234!` | Acceso total |
| `secretaria` | `secretaria@encomiendas.local` | `Secretaria123!` | Acceso administrativo/operativo completo |
| `repartidor` (`SV`) | `repartidor.sv@encomiendas.local` | `Repartidor123!` | Camión `SV-C100-01` y ruta San Salvador |
| `repartidor` (`US`) | `repartidor.us@encomiendas.local` | `Repartidor123!` | Camión `US-VA-2001` y ruta Virginia-Maryland |

### 3. Ejecutar servidor y suite de pruebas
```bash
php artisan serve
php artisan test
./vendor/bin/pint --test
```
