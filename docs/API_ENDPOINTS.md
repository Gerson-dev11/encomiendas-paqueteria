# Documentación de API — Sistema de Encomiendas (v1)

**Base URL:** `/api/v1`  
**Formato:** `Content-Type: application/json` y `Accept: application/json`

---

## 1. Autenticación, Cookies Firmadas y Errores Globales

### Cómo funciona la autenticación
- Al hacer `POST /api/v1/auth/register` o `POST /api/v1/auth/login`, el backend valida la contraseña/PIN con `AUTH_PIN_PEPPER` (`HMAC-SHA256` + `Argon2id`) y emite una cookie **`HttpOnly`, cifrada y firmada con HMAC** (por defecto `enc_auth_token`).
- En cada petición protegida, el cliente (web/SPA con `credentials: 'include'` o cliente HTTP con cookies) envía automáticamente esa cookie.
- Si la cookie es alterada o malformada, el middleware `auth.cookie` rechaza la petición con **`401 Unauthorized`** (`INVALID_AUTH_COOKIE`) antes de llegar al controlador.

### Formato estándar de respuestas

**Éxito:**
```json
{
  "status": "success",
  "message": "OK",
  "data": {}
}
```

**Error de dominio / seguridad:**
```json
{
  "status": "error",
  "code": "FORBIDDEN",
  "message": "No tienes permisos para realizar esta acción."
}
```

**Error de validación (`422`):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "campo": ["Mensaje de validación."]
  }
}
```

### Códigos de error frecuentes
| HTTP | `code` | Significado |
|---|---|---|
| `401` | `INVALID_AUTH_COOKIE` | Cookie de autenticación alterada o inválida |
| `401` | `INVALID_CREDENTIALS` | Correo o contraseña/PIN incorrectos |
| `401` | `UNAUTHENTICATED` | Sin sesión válida o usuario inactivo |
| `403` | `FORBIDDEN` | El usuario no tiene el permiso requerido |
| `403` | `TRUCK_ACCESS_DENIED` | Repartidor intentando ver/operar un camión que no tiene asignado |
| `403` | `TRIP_ACCESS_DENIED` | Repartidor intentando modificar un viaje que no pertenece a su camión |
| `422` | `TRUCK_WEIGHT_CAPACITY_EXCEEDED` | La carga supera `max_weight_lb` del camión |
| `422` | `TRUCK_PACKAGE_CAPACITY_EXCEEDED` | La carga supera `max_packages` del camión |
| `422` | `PACKAGE_WRONG_COUNTRY` | El paquete no está físicamente en el país donde opera el camión |
| `422` | `INVALID_TRIP_TRANSITION` | Transición de estado inválida (`pendiente` → `iniciado` → `en_camino` → `completado`) |
| `429` | — | Rate limit excedido (`auth-login`: 10/min, `api`: 120/min) |

---

## 2. Roles y Permisos Base (RBAC)

> Un `admin` (o `secretaria`) puede asignar permisos adicionales directos a cualquier usuario mediante `PUT /api/v1/admin/users/{user}/permissions`.

| Rol | Permisos incluidos por defecto |
|---|---|
| `admin` | **Todos** los permisos del sistema |
| `secretaria` | **Todos** los permisos operativos y administrativos (igual que `admin`) |
| `repartidor` | `trucks.view_assigned`, `trucks.load_packages`, `trucks.start_route`, `trips.update_status`, `routes.view` *(aislado estrictamente a su camión asignado)* |

---

## 3. Endpoints de Autenticación (`Auth`)

### `POST /api/v1/auth/register`
Registra un usuario nuevo (se le asigna automáticamente el rol base `repartidor` y sus permisos) y devuelve la cookie firmada.

- **Auth / Permiso:** Público (`throttle:auth-login`)
- **Body:**
```json
{
  "name": "Carlos Repartidor",
  "email": "carlos@encomiendas.com",
  "password": "ClaveSegura123!",
  "password_confirmation": "ClaveSegura123!",
  "device_name": "web"
}
```
- **Validación:** `name` (req, 2-120), `email` (req, email, único), `password` (req, min 8, max 128, confirmed), `device_name` (opcional, max 64).
- **Respuesta `201 Created`** + Header `Set-Cookie: enc_auth_token=...; HttpOnly; SameSite=Lax`:
```json
{
  "status": "success",
  "message": "Usuario registrado con rol base.",
  "data": {
    "id": 2,
    "name": "Carlos Repartidor",
    "email": "carlos@encomiendas.com",
    "role": "repartidor",
    "permissions": [
      "routes.view",
      "trips.update_status",
      "trucks.load_packages",
      "trucks.start_route",
      "trucks.view_assigned"
    ],
    "is_active": true
  }
}
```

### `POST /api/v1/auth/login`
Valida credenciales con PIN + Pepper y devuelve la cookie cifrada y firmada.

- **Auth / Permiso:** Público (`throttle:auth-login`)
- **Body:**
```json
{
  "email": "admin@encomiendas.local",
  "password": "Admin1234!",
  "device_name": "web"
}
```
- **Respuesta `200 OK`** + Header `Set-Cookie: enc_auth_token=...; HttpOnly`:
```json
{
  "status": "success",
  "message": "Inicio de sesión exitoso.",
  "data": {
    "id": 1,
    "name": "Administrador Principal",
    "email": "admin@encomiendas.local",
    "role": "admin",
    "permissions": ["..."],
    "is_active": true
  }
}
```

### `GET /api/v1/auth/me`
Devuelve el usuario autenticado, su rol y sus permisos efectivos (cacheados).

- **Auth / Permiso:** Autenticado (cookie firmada + Sanctum)
- **Respuesta `200 OK`:** Mismo objeto `data` que `/login`.

### `POST /api/v1/auth/logout`
Revoca el token actual de Sanctum y expira la cookie en el navegador.

- **Auth / Permiso:** Autenticado
- **Respuesta `200 OK`** + cookie expirada:
```json
{
  "status": "success",
  "message": "Sesión cerrada correctamente.",
  "data": null
}
```

---

## 4. Gestión de Usuarios y Permisos Extra (`AccessControl`)

### `GET /api/v1/admin/users`
Lista usuarios con paginación por cursor (`cursorPaginate(25)`) y filtros opcionales por rol o búsqueda.

- **Permiso requerido:** `users.manage_permissions` o `trucks.manage_all` (`admin`, `secretaria`)
- **Query params:** `role` (opcional, ej. `repartidor`), `search` (opcional, busca en `name` o `email`), `cursor` (opcional)
- **Respuesta `200 OK`:** Paginación por cursor con `{ id, name, email, role, is_active }`.

### `GET /api/v1/admin/users/{user}/permissions`
Consulta el rol, permisos directos extra y permisos efectivos de un usuario.

- **Permiso requerido:** `users.manage_permissions` (`admin`, `secretaria`)
- **Respuesta `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "user_id": 2,
    "role": "repartidor",
    "direct_permissions": ["customers.manage"],
    "effective_permissions": [
      "customers.manage",
      "routes.view",
      "trips.update_status",
      "trucks.load_packages",
      "trucks.start_route",
      "trucks.view_assigned"
    ]
  }
}
```

### `PUT /api/v1/admin/users/{user}/permissions`
Asigna o sincroniza permisos adicionales directos a un usuario (sin quitarle los de su rol) e invalida su caché RBAC inmediatamente.

- **Permiso requerido:** `users.manage_permissions`
- **Body:**
```json
{
  "permissions": ["customers.manage", "packages.create"]
}
```
- **Respuesta `200 OK`:**
```json
{
  "status": "success",
  "message": "Permisos del usuario actualizados correctamente.",
  "data": {
    "user_id": 2,
    "effective_permissions": ["..."]
  }
}
```

---

## 5. Países y Rutas en Mapa (`Geography`)

### `GET /api/v1/countries`
Lista los países activos (`SV` El Salvador, `US` Estados Unidos, etc.).

- **Permiso requerido:** `routes.view`
- **Respuesta `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": [
    { "id": 1, "code": "SV", "name": "El Salvador", "is_active": true },
    { "id": 2, "code": "US", "name": "Estados Unidos", "is_active": true }
  ]
}
```

### `GET /api/v1/routes`
Lista rutas con sus puntos geográficos ordenados por `sequence_order` (paginación por cursor `cursorPaginate(25)`).

- **Permiso requerido:** `routes.view`
- **Query params:** `cursor` (opcional)
- **Respuesta `200 OK`:** Objeto paginado por cursor con `data[]`, `next_cursor`, `prev_cursor`.

### `POST /api/v1/routes`
Crea una ruta con sus puntos en el mapa (`latitude`, `longitude`).

- **Permiso requerido:** `routes.manage` (`admin`, `secretaria`)
- **Body:**
```json
{
  "country_id": 2,
  "name": "Ruta Virginia - Maryland",
  "description": "Entregas zona DMV",
  "points": [
    {
      "label": "Bodega Arlington",
      "address": "1200 N Glebe Rd, Arlington, VA",
      "latitude": 38.8816,
      "longitude": -77.0910,
      "sequence_order": 1
    },
    {
      "label": "Silver Spring",
      "address": "8500 Fenton St, Silver Spring, MD",
      "latitude": 38.9907,
      "longitude": -77.0261,
      "sequence_order": 2
    }
  ]
}
```
- **Respuesta `201 Created`:** Ruta creada con `country` y `points[]`.

---

## 6. Clientes (`Customers`)

### `GET /api/v1/customers`
Lista clientes con paginación por cursor y búsqueda rápida por nombre, teléfono o DUI.

- **Permiso requerido:** `customers.view` (`admin`, `secretaria`)
- **Query params:** `search` (opcional), `cursor` (opcional)
- **Respuesta `200 OK`:** Paginación por cursor con `id`, `country_id`, `full_name`, `phone`, `dui`, `email`, `address`, `created_at`.

### `POST /api/v1/customers`
Registra un cliente nuevo (mínimo `full_name` y `phone`; `dui` y demás campos opcionales).

- **Permiso requerido:** `customers.manage` (`admin`, `secretaria`)
- **Body:**
```json
{
  "full_name": "José Pérez",
  "phone": "+50370001111",
  "dui": "01234567-8",
  "country_id": 1,
  "email": "jose@correo.com",
  "address": "San Salvador, Col. Escalón",
  "notes": "Llamar antes de entregar"
}
```
- **Respuesta `201 Created`:** Cliente creado.

---

## 7. Precio Global por Libra (`Pricing`)

### `GET /api/v1/settings/pricing`
Consulta la tarifa global actual por libra (desde caché).

- **Permiso requerido:** `packages.view` o `settings.manage_pricing`
- **Respuesta `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "price_per_lb": 5.0
  }
}
```

### `PUT /api/v1/settings/pricing`
Actualiza la variable global `price_per_lb` y refresca caché. Se aplicará automáticamente a todos los paquetes nuevos.

- **Permiso requerido:** `settings.manage_pricing` (`admin`, `secretaria`)
- **Body:**
```json
{
  "price_per_lb": 6.50
}
```
- **Respuesta `200 OK`:** `{ "price_per_lb": 6.5 }`

---

## 8. Paquetes y Clasificaciones (`Logistics — Packages`)

### `GET /api/v1/package-categories`
Devuelve las clasificaciones activas (`seco`, `frio`, `congelado`).

- **Permiso requerido:** `packages.view` o `trucks.view_assigned`
- **Respuesta `200 OK`:** Lista de `{ id, code, name, description }`.

### `GET /api/v1/packages`
Lista paquetes con paginación por cursor.
- **Regla de visibilidad:**
  - `admin` / `secretaria`: ven todos los paquetes.
  - `repartidor`: solo ve los paquetes cargados en su camión asignado o los disponibles sin camión dentro del **mismo país donde opera su camión**.
- **Permiso requerido:** `packages.view` o `trucks.view_assigned`
- **Query params:** `current_country_id`, `category_id`, `status`, `search` (busca por `tracking_code`, `full_name` o `phone` de remitente/destinatario), `unassigned_to_truck=true` (solo paquetes con `truck_id IS NULL` en estado `received` o `arrived_destination_country`), `cursor` (todos opcionales)
- **Respuesta `200 OK`:** Paginación por cursor con `tracking_code`, `weight_lb`, `weight_kg`, `rate_per_lb`, `total_price`, `current_country_id`, `status`, `category`, `origin_country`, `destination_country`, `current_country`.

### `POST /api/v1/packages`
Registra un paquete clasificado (`seco`, `frio`, `congelado`), convierte automáticamente su peso a `lb` y `kg`, calcula `total_price = weight_lb * price_per_lb` y fija `current_country_id = origin_country_id`.

- **Permiso requerido:** `packages.create` (`admin`, `secretaria`)
- **Body:**
```json
{
  "category_id": 3,
  "sender_id": 1,
  "recipient_id": 2,
  "origin_country_id": 1,
  "destination_country_id": 2,
  "weight": 10,
  "weight_unit": "lb",
  "description": "Mariscos congelados"
}
```
- **Validación:** `weight_unit` debe ser `"lb"` o `"kg"`, `weight > 0`.
- **Respuesta `201 Created`:**
```json
{
  "status": "success",
  "message": "Paquete registrado con cálculo automático por libra.",
  "data": {
    "id": 10,
    "tracking_code": "ENC-20261208-AB12CD",
    "origin_country_id": 1,
    "destination_country_id": 2,
    "current_country_id": 1,
    "weight_lb": 10,
    "weight_kg": 4.536,
    "rate_per_lb": 6.5,
    "total_price": 65,
    "status": "received"
  }
}
```

---

## 9. Viajes (`Logistics — Trips`)

Estados válidos y transiciones permitidas:
`pendiente` → `iniciado` → `en_camino` → `completado` *(o `iniciado` → `completado`)*.

### `GET /api/v1/trips`
Lista viajes (paginación por cursor). El `repartidor` solo ve viajes ligados a su camión asignado.

- **Permiso requerido:** `trips.view` o `trucks.view_assigned`
- **Respuesta `200 OK`:** Paginación por cursor de viajes.

### `POST /api/v1/trips`
Crea un viaje (`international` o `local_delivery`) y opcionalmente asocia hasta 1,000 paquetes en un solo `UPDATE` masivo (validando que todos estén actualmente en `origin_country_id`).

- **Permiso requerido:** `trips.manage` (`admin`, `secretaria`)
- **Body:**
```json
{
  "type": "international",
  "origin_country_id": 1,
  "destination_country_id": 2,
  "truck_id": null,
  "route_id": null,
  "package_ids": [10, 11, 12]
}
```
- **Respuesta `201 Created`:** Viaje creado en estado `pendiente` con `code` único (`VIAJE-...`).

### `PATCH /api/v1/trips/{trip}/status`
Actualiza el estado del viaje.
- **Reglas automáticas al marcar `completado`:**
  - Si `type === "international"`: actualiza masivamente todos los paquetes del viaje cambiando `current_country_id = destination_country_id` (ej. El Salvador → Estados Unidos), limpia `truck_id` y pasa su estado a `arrived_destination_country` para que puedan cargarse en camiones del país destino.
  - Si `type === "local_delivery"`: marca todos los paquetes del viaje como `delivered`.
- **Aislamiento:** El `repartidor` solo puede actualizar viajes asignados a su propio camión (`403 TRIP_ACCESS_DENIED` si intenta otro).
- **Permiso requerido:** `trips.update_status` o `trips.manage`
- **Body:**
```json
{
  "status": "completado"
}
```
- **Respuesta `200 OK`:** Viaje actualizado con `started_at` / `completed_at`.

---

## 10. Camiones y Operación de Repartidores (`Fleet — Trucks`)

### `GET /api/v1/trucks`
Lista camiones.
- `admin` / `secretaria`: ven todos los camiones.
- `repartidor`: **solo ve el camión que tiene asignado** (`driver_id = auth.id`).
- **Permiso requerido:** `trucks.view_assigned` o `trucks.manage_all`
- **Respuesta `200 OK`:** Paginación por cursor con capacidad en `max_weight_lb`, `max_weight_kg`, `max_packages`, `driver`, `country`, `route.points`.

### `GET /api/v1/trucks/{truck}`
Detalle de un camión. Si un `repartidor` consulta un camión que no es suyo recibe `403 TRUCK_ACCESS_DENIED`.

- **Permiso requerido:** `trucks.view_assigned` o `trucks.manage_all`
- **Respuesta `200 OK`:** Detalle completo del camión y los puntos de su ruta.

### `POST /api/v1/trucks`
Registra un camión con su país de operación, repartidor asignado, ruta asignada y capacidad máxima (acepta `lb` o `kg` y almacena ambos).

- **Permiso requerido:** `trucks.manage_all` (`admin`, `secretaria`)
- **Body:**
```json
{
  "country_id": 2,
  "driver_id": 2,
  "route_id": 1,
  "plate_number": "US-VA-101",
  "model": "Isuzu NPR",
  "max_weight": 500,
  "weight_unit": "lb",
  "max_packages": 80
}
```
- **Respuesta `201 Created`:** Camión creado.

### `POST /api/v1/trucks/{truck}/packages`
Carga uno o varios paquetes (hasta 500 por lote) al camión validando:
1. Que el camión pertenezca al repartidor (o sea admin/secretaria).
2. Que todos los paquetes estén actualmente en el **mismo país** del camión (`current_country_id === truck.country_id`) y disponibles (`received` o `arrived_destination_country`).
3. Que no exceda `max_weight_lb` ni `max_packages` (con bloqueo transaccional `lockForUpdate` contra concurrencia).

- **Permiso requerido:** `trucks.load_packages` o `trucks.manage_all`
- **Body:**
```json
{
  "package_ids": [10, 11]
}
```
- **Respuesta `200 OK`:**
```json
{
  "status": "success",
  "message": "Paquetes cargados al camión correctamente.",
  "data": {
    "truck_id": 1,
    "loaded_count": 2,
    "total_packages_on_truck": 2,
    "total_weight_lb": 21.023,
    "remaining_weight_lb": 478.977
  }
}
```

### `POST /api/v1/trucks/{truck}/start-route`
Inicia la ruta asignada del camión: crea un viaje `local_delivery` en estado `iniciado` y actualiza todos los paquetes cargados en el camión a `out_for_delivery`.

- **Permiso requerido:** `trucks.start_route` o `trucks.manage_all`
- **Body:** *(vacío)*
- **Respuesta `201 Created`:** Viaje local creado en estado `iniciado` con `truck` y `route.points`.
