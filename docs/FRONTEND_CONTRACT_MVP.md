# Contrato Frontend MVP — API v1 (`/api/v1`)

Documento de integración exacto generado directamente desde los `FormRequest`, controladores, `Enums` y rutas actuales del backend Laravel 11.

**Base URL local:** `http://localhost:8000/api/v1`  
**Autenticación:** Cookie `HttpOnly` cifrada y firmada (`enc_auth_token`) enviada automáticamente con `credentials: 'include'` / `withCredentials: true`.  
**CORS permitido por defecto:** `http://localhost:3000`, `http://localhost:5173`.

---

## 1. Contratos JSON Exactos por Endpoint

### 1.1 Auth

#### `POST /api/v1/auth/register` *(Público — throttle 10/min)*
- **Request:**
```json
{
  "name": "Carlos Repartidor",
  "email": "carlos@encomiendas.com",
  "password": "ClaveSegura123!",
  "password_confirmation": "ClaveSegura123!",
  "device_name": "web"
}
```
- **Response `201 Created`** *(+ `Set-Cookie: enc_auth_token=...; HttpOnly; SameSite=Lax`)*:
```json
{
  "status": "success",
  "message": "Usuario registrado con rol base.",
  "data": {
    "id": 5,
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

#### `POST /api/v1/auth/login` *(Público — throttle 10/min)*
- **Request:**
```json
{
  "email": "admin@encomiendas.local",
  "password": "Admin1234!",
  "device_name": "web"
}
```
- **Response `200 OK`** *(+ `Set-Cookie: enc_auth_token=...; HttpOnly; SameSite=Lax`)*:
```json
{
  "status": "success",
  "message": "Inicio de sesión exitoso.",
  "data": {
    "id": 1,
    "name": "Administrador Principal",
    "email": "admin@encomiendas.local",
    "role": "admin",
    "permissions": [
      "customers.manage",
      "customers.view",
      "packages.create",
      "packages.view",
      "routes.manage",
      "routes.view",
      "settings.manage_pricing",
      "trips.manage",
      "trips.update_status",
      "trips.view",
      "trucks.load_packages",
      "trucks.manage_all",
      "trucks.start_route",
      "trucks.view_assigned",
      "users.manage_permissions",
      "users.view"
    ],
    "is_active": true
  }
}
```

#### `GET /api/v1/auth/me` *(Autenticado)*
- **Response `200 OK`:** Mismo objeto `data` (`AuthUser`) que `/login`.

#### `POST /api/v1/auth/logout` *(Autenticado)*
- **Response `200 OK`** *(+ cookie expirada)*:
```json
{
  "status": "success",
  "message": "Sesión cerrada correctamente.",
  "data": null
}
```

---

### 1.2 Usuarios y Permisos Extra (`Admin`)

#### `GET /api/v1/admin/users?role=repartidor&search=Juan&cursor=...`
- **Permiso:** `users.manage_permissions` o `trucks.manage_all`
- **Response `200 OK` (`CursorPaginated<AdminUserItem>`):**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "data": [
      {
        "id": 4,
        "name": "Juan Encomendista US",
        "email": "repartidor.us@encomiendas.local",
        "role": "repartidor",
        "is_active": true
      }
    ],
    "path": "http://localhost:8000/api/v1/admin/users",
    "per_page": 25,
    "next_cursor": null,
    "next_page_url": null,
    "prev_cursor": null,
    "prev_page_url": null
  }
}
```

#### `GET /api/v1/admin/users/{user}/permissions`
- **Permiso:** `users.manage_permissions`
- **Response `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "user_id": 4,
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

#### `PUT /api/v1/admin/users/{user}/permissions`
- **Permiso:** `users.manage_permissions`
- **Request:**
```json
{
  "permissions": ["customers.manage", "packages.create"]
}
```
- **Response `200 OK`:**
```json
{
  "status": "success",
  "message": "Permisos del usuario actualizados correctamente.",
  "data": {
    "user_id": 4,
    "effective_permissions": [
      "customers.manage",
      "packages.create",
      "routes.view",
      "trips.update_status",
      "trucks.load_packages",
      "trucks.start_route",
      "trucks.view_assigned"
    ]
  }
}
```

---

### 1.3 Países y Rutas en Mapa (`Geography`)

#### `GET /api/v1/countries`
- **Permiso:** `routes.view`
- **Response `200 OK`:**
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

#### `GET /api/v1/routes?cursor=...`
- **Permiso:** `routes.view`
- **Response `200 OK` (`CursorPaginated<DeliveryRoute>`):**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "data": [
      {
        "id": 2,
        "country_id": 2,
        "name": "Ruta DMV Virginia - Maryland",
        "description": "Distribución de encomiendas en zona metropolitana DC",
        "is_active": true,
        "created_at": "2026-12-09T04:00:00.000000Z",
        "country": { "id": 2, "code": "US", "name": "Estados Unidos" },
        "points": [
          {
            "id": 4,
            "route_id": 2,
            "label": "Bodega Arlington VA",
            "address": "1200 N Glebe Rd, Arlington, VA",
            "latitude": 38.8816,
            "longitude": -77.091,
            "sequence_order": 1
          }
        ]
      }
    ],
    "path": "http://localhost:8000/api/v1/routes",
    "per_page": 25,
    "next_cursor": null,
    "next_page_url": null,
    "prev_cursor": null,
    "prev_page_url": null
  }
}
```

#### `POST /api/v1/routes`
- **Permiso:** `routes.manage`
- **Request:**
```json
{
  "country_id": 2,
  "name": "Ruta Houston Norte",
  "description": "Entregas zona norte",
  "points": [
    {
      "label": "Bodega Central",
      "address": "100 Main St, Houston, TX",
      "latitude": 29.7604,
      "longitude": -95.3698,
      "sequence_order": 1
    }
  ]
}
```
- **Response `201 Created`:** Objeto `DeliveryRoute` completo con `country` y `points[]`.

---

### 1.4 Clientes (`Customers`)

#### `GET /api/v1/customers?search=01234567&cursor=...`
- **Permiso:** `customers.view`
- **Response `200 OK` (`CursorPaginated<Customer>`):**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "data": [
      {
        "id": 1,
        "country_id": 1,
        "full_name": "José Pérez",
        "phone": "+50370001111",
        "dui": "01234567-8",
        "email": "jose@correo.com",
        "address": "San Salvador, Col. Escalón",
        "created_at": "2026-12-09T04:00:00.000000Z"
      }
    ],
    "path": "http://localhost:8000/api/v1/customers",
    "per_page": 25,
    "next_cursor": null,
    "next_page_url": null,
    "prev_cursor": null,
    "prev_page_url": null
  }
}
```

#### `POST /api/v1/customers`
- **Permiso:** `customers.manage`
- **Request:**
```json
{
  "full_name": "José Pérez",
  "phone": "+50370001111",
  "dui": "01234567-8",
  "country_id": 1,
  "email": "jose@correo.com",
  "address": "San Salvador, Col. Escalón",
  "notes": "Llamar antes de llegar"
}
```
- **Response `201 Created`:** Objeto `Customer`.

---

### 1.5 Tarifa Global por Libra (`Pricing`)

#### `GET /api/v1/settings/pricing`
- **Permiso:** `packages.view` o `settings.manage_pricing`
- **Response `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": { "price_per_lb": 5.0 }
}
```

#### `PUT /api/v1/settings/pricing`
- **Permiso:** `settings.manage_pricing`
- **Request:** `{ "price_per_lb": 6.50 }`
- **Response `200 OK`:** `{ "status": "success", "message": "Precio global por libra actualizado correctamente.", "data": { "price_per_lb": 6.5 } }`

---

### 1.6 Paquetes y Categorías (`Logistics — Packages`)

#### `GET /api/v1/package-categories`
- **Permiso:** `packages.view` o `trucks.view_assigned`
- **Response `200 OK`:**
```json
{
  "status": "success",
  "message": "OK",
  "data": [
    { "id": 1, "code": "seco", "name": "Seco", "description": "Paquetería seca estándar" },
    { "id": 2, "code": "frio", "name": "Frío", "description": "Productos refrigerados" },
    { "id": 3, "code": "congelado", "name": "Congelado", "description": "Productos con cadena de congelación" }
  ]
}
```

#### `GET /api/v1/packages`
- **Permiso:** `packages.view` o `trucks.view_assigned`
- **Query params opcionales:**
  - `current_country_id`: `number`
  - `category_id`: `number`
  - `status`: `PackageStatus`
  - `search`: `string` *(filtra por `tracking_code`, `sender.full_name/phone` o `recipient.full_name/phone`)*
  - `unassigned_to_truck`: `true | false` *(solo paquetes con `truck_id === null` en estado `received` o `arrived_destination_country`)*
  - `cursor`: `string`
- **Response `200 OK` (`CursorPaginated<PackageItem>`):**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "data": [
      {
        "id": 10,
        "tracking_code": "ENC-20261209-AB12CD",
        "category_id": 3,
        "sender_id": 1,
        "recipient_id": 2,
        "origin_country_id": 1,
        "destination_country_id": 2,
        "current_country_id": 2,
        "trip_id": 4,
        "truck_id": null,
        "weight_lb": 10.0,
        "weight_kg": 4.536,
        "rate_per_lb": 6.5,
        "total_price": 65.0,
        "status": "arrived_destination_country",
        "created_at": "2026-12-09T04:00:00.000000Z",
        "category": { "id": 3, "code": "congelado", "name": "Congelado" },
        "origin_country": { "id": 1, "code": "SV", "name": "El Salvador" },
        "destination_country": { "id": 2, "code": "US", "name": "Estados Unidos" },
        "current_country": { "id": 2, "code": "US", "name": "Estados Unidos" }
      }
    ],
    "path": "http://localhost:8000/api/v1/packages",
    "per_page": 25,
    "next_cursor": null,
    "next_page_url": null,
    "prev_cursor": null,
    "prev_page_url": null
  }
}
```

#### `POST /api/v1/packages`
- **Permiso:** `packages.create`
- **Request:**
```json
{
  "category_id": 3,
  "sender_id": 1,
  "recipient_id": 2,
  "origin_country_id": 1,
  "destination_country_id": 2,
  "weight": 10,
  "weight_unit": "lb",
  "description": "Queso y mariscos congelados"
}
```
- **Response `201 Created`:** `PackageDetail` (incluye `category`, `sender`, `recipient`, `origin_country`, `destination_country`, `current_country`).

---

### 1.7 Viajes (`Logistics — Trips`)

#### `GET /api/v1/trips?cursor=...`
- **Permiso:** `trips.view` o `trucks.view_assigned`
- **Response `200 OK` (`CursorPaginated<TripItem>`):**
```json
{
  "status": "success",
  "message": "OK",
  "data": {
    "data": [
      {
        "id": 4,
        "code": "VIAJE-20261209-XY90Z",
        "type": "international",
        "origin_country_id": 1,
        "destination_country_id": 2,
        "truck_id": null,
        "route_id": null,
        "status": "en_camino",
        "started_at": "2026-12-09T04:10:00.000000Z",
        "completed_at": null,
        "created_at": "2026-12-09T04:05:00.000000Z",
        "origin_country": { "id": 1, "code": "SV", "name": "El Salvador" },
        "destination_country": { "id": 2, "code": "US", "name": "Estados Unidos" },
        "truck": null,
        "route": null
      }
    ],
    "path": "http://localhost:8000/api/v1/trips",
    "per_page": 25,
    "next_cursor": null,
    "next_page_url": null,
    "prev_cursor": null,
    "prev_page_url": null
  }
}
```

#### `POST /api/v1/trips`
- **Permiso:** `trips.manage`
- **Request:**
```json
{
  "type": "international",
  "origin_country_id": 1,
  "destination_country_id": 2,
  "truck_id": null,
  "route_id": null,
  "package_ids": [10, 11]
}
```
- **Response `201 Created`:** Objeto `TripItem` en estado `"pendiente"`.

#### `PATCH /api/v1/trips/{trip}/status`
- **Permiso:** `trips.update_status` o `trips.manage`
- **Request:** `{ "status": "iniciado" }` *(válidos: `pendiente` → `iniciado` → `en_camino` → `completado`, o `iniciado` → `completado`)*
- **Response `200 OK`:** Objeto `TripItem` actualizado.

---

### 1.8 Camiones y Ruta de Repartidor (`Fleet — Trucks`)

#### `GET /api/v1/trucks?cursor=...` y `GET /api/v1/trucks/{truck}`
- **Permiso:** `trucks.view_assigned` o `trucks.manage_all` *(repartidor solo ve su propio camión)*
- **Response `200 OK` (`TruckItem`):**
```json
{
  "id": 2,
  "country_id": 2,
  "driver_id": 4,
  "route_id": 2,
  "plate_number": "US-VA-2001",
  "model": "Ford E-450 Box Truck",
  "max_weight_lb": 2000,
  "max_weight_kg": 907.18,
  "max_packages": 200,
  "is_active": true,
  "country": { "id": 2, "code": "US", "name": "Estados Unidos" },
  "driver": { "id": 4, "name": "Juan Encomendista US", "email": "repartidor.us@encomiendas.local" },
  "route": {
    "id": 2,
    "name": "Ruta DMV Virginia - Maryland",
    "points": [
      {
        "id": 4,
        "route_id": 2,
        "label": "Bodega Arlington VA",
        "address": "1200 N Glebe Rd, Arlington, VA",
        "latitude": 38.8816,
        "longitude": -77.091,
        "sequence_order": 1
      }
    ]
  }
}
```

#### `POST /api/v1/trucks`
- **Permiso:** `trucks.manage_all`
- **Request:**
```json
{
  "country_id": 2,
  "driver_id": 4,
  "route_id": 2,
  "plate_number": "US-MD-3005",
  "model": "Isuzu NPR",
  "max_weight": 1200,
  "weight_unit": "lb",
  "max_packages": 120
}
```
- **Response `201 Created`:** Objeto `TruckItem`.

#### `POST /api/v1/trucks/{truck}/packages`
- **Permiso:** `trucks.load_packages` o `trucks.manage_all`
- **Request:** `{ "package_ids": [10, 11] }`
- **Response `200 OK`:**
```json
{
  "status": "success",
  "message": "Paquetes cargados al camión correctamente.",
  "data": {
    "truck_id": 2,
    "loaded_count": 2,
    "total_packages_on_truck": 2,
    "total_weight_lb": 21.023,
    "remaining_weight_lb": 1978.977
  }
}
```

#### `POST /api/v1/trucks/{truck}/start-route`
- **Permiso:** `trucks.start_route` o `trucks.manage_all`
- **Request:** *(cuerpo vacío)*
- **Response `201 Created`:** Objeto `TripItem` (`type: "local_delivery"`, `status: "iniciado"`, con `truck` y `route.points`).

---

## 2. Archivo `types/api.ts` (Listo para Copiar)

```ts
// types/api.ts

export type UserRole = 'admin' | 'secretaria' | 'repartidor';

export type PermissionName =
  | 'customers.view'
  | 'customers.manage'
  | 'routes.view'
  | 'routes.manage'
  | 'packages.view'
  | 'packages.create'
  | 'settings.manage_pricing'
  | 'trips.view'
  | 'trips.manage'
  | 'trips.update_status'
  | 'trucks.view_assigned'
  | 'trucks.load_packages'
  | 'trucks.start_route'
  | 'trucks.manage_all'
  | 'users.view'
  | 'users.manage_permissions';

export type WeightUnit = 'lb' | 'kg';
export type PackageCategoryCode = 'seco' | 'frio' | 'congelado';
export type TripType = 'international' | 'local_delivery';
export type TripStatus = 'pendiente' | 'iniciado' | 'en_camino' | 'completado';
export type PackageStatus =
  | 'received'
  | 'in_transit_international'
  | 'arrived_destination_country'
  | 'loaded_on_truck'
  | 'out_for_delivery'
  | 'delivered';

export type ApiErrorCode =
  | 'UNAUTHENTICATED'
  | 'INVALID_AUTH_COOKIE'
  | 'INVALID_CREDENTIALS'
  | 'USER_INACTIVE'
  | 'FORBIDDEN'
  | 'TRUCK_ACCESS_DENIED'
  | 'TRIP_ACCESS_DENIED'
  | 'TRUCK_ROUTE_MISSING'
  | 'TRUCK_EMPTY'
  | 'TRUCK_ACTIVE_TRIP_EXISTS'
  | 'TRUCK_PACKAGE_CAPACITY_EXCEEDED'
  | 'TRUCK_WEIGHT_CAPACITY_EXCEEDED'
  | 'PACKAGES_NOT_FOUND'
  | 'PACKAGE_WRONG_COUNTRY'
  | 'PACKAGE_NOT_LOADABLE'
  | 'PACKAGES_ORIGIN_MISMATCH'
  | 'INVALID_TRIP_TRANSITION'
  | 'INVALID_WEIGHT'
  | 'INVALID_WEIGHT_UNIT'
  | 'INVALID_PRICE'
  | 'USER_NOT_FOUND'
  | 'DEFAULT_ROLE_MISSING'
  | 'DOMAIN_ERROR'
  | 'ERROR';

export interface ApiSuccessResponse<T> {
  status: 'success';
  message: string;
  data: T;
}

export interface ApiErrorResponse {
  status: 'error';
  code: ApiErrorCode;
  message: string;
  errors?: Record<string, string[]>;
}

export interface ValidationErrorResponse {
  message: string;
  errors: Record<string, string[]>;
}

export interface CursorPaginated<T> {
  data: T[];
  path: string;
  per_page: number;
  next_cursor: string | null;
  next_page_url: string | null;
  prev_cursor: string | null;
  prev_page_url: string | null;
}

// --- Auth & Users ---
export interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: UserRole | null;
  permissions: PermissionName[];
  is_active: boolean;
}

export interface AdminUserItem {
  id: number;
  name: string;
  email: string;
  role: UserRole | null;
  is_active: boolean;
}

export interface UserPermissionsSummary {
  user_id: number;
  role: UserRole | null;
  direct_permissions: PermissionName[];
  effective_permissions: PermissionName[];
}

export interface LoginPayload {
  email: string;
  password: string;
  device_name?: string;
}

export interface RegisterPayload {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  device_name?: string;
}

// --- Geography ---
export interface CountrySummary {
  id: number;
  code: string;
  name: string;
  is_active?: boolean;
}

export interface RoutePoint {
  id: number;
  route_id: number;
  label: string;
  address: string | null;
  latitude: number;
  longitude: number;
  sequence_order: number;
}

export interface DeliveryRoute {
  id: number;
  country_id: number;
  name: string;
  description: string | null;
  is_active: boolean;
  created_at?: string;
  country?: CountrySummary;
  points?: RoutePoint[];
}

export interface CreateRoutePayload {
  country_id: number;
  name: string;
  description?: string | null;
  points: Array<{
    label: string;
    address?: string | null;
    latitude: number;
    longitude: number;
    sequence_order?: number;
  }>;
}

// --- Customers ---
export interface Customer {
  id: number;
  country_id: number | null;
  full_name: string;
  phone: string;
  dui: string | null;
  email: string | null;
  address: string | null;
  notes?: string | null;
  created_at?: string;
}

export interface CreateCustomerPayload {
  full_name: string;
  phone: string;
  dui?: string | null;
  country_id?: number | null;
  email?: string | null;
  address?: string | null;
  notes?: string | null;
}

// --- Pricing & Packages ---
export interface PricingSetting {
  price_per_lb: number;
}

export interface PackageCategory {
  id: number;
  code: PackageCategoryCode;
  name: string;
  description?: string | null;
}

export interface PackageItem {
  id: number;
  tracking_code: string;
  category_id: number;
  sender_id: number;
  recipient_id: number;
  origin_country_id: number;
  destination_country_id: number;
  current_country_id: number;
  trip_id: number | null;
  truck_id: number | null;
  weight_lb: number;
  weight_kg: number;
  rate_per_lb: number;
  total_price: number;
  description?: string | null;
  status: PackageStatus;
  created_at?: string;
  category?: PackageCategory;
  sender?: Pick<Customer, 'id' | 'full_name' | 'phone'>;
  recipient?: Pick<Customer, 'id' | 'full_name' | 'phone'>;
  origin_country?: CountrySummary;
  destination_country?: CountrySummary;
  current_country?: CountrySummary;
}

export interface CreatePackagePayload {
  category_id: number;
  sender_id: number;
  recipient_id: number;
  origin_country_id: number;
  destination_country_id: number;
  weight: number;
  weight_unit: WeightUnit;
  description?: string | null;
}

// --- Trips ---
export interface TripItem {
  id: number;
  code: string;
  type: TripType;
  origin_country_id: number;
  destination_country_id: number;
  truck_id: number | null;
  route_id: number | null;
  status: TripStatus;
  started_at: string | null;
  completed_at: string | null;
  created_at?: string;
  origin_country?: CountrySummary;
  destination_country?: CountrySummary;
  truck?: { id: number; plate_number: string; driver_id?: number | null } | null;
  route?: { id: number; name: string; points?: RoutePoint[] } | null;
}

export interface CreateTripPayload {
  type: TripType;
  origin_country_id: number;
  destination_country_id: number;
  truck_id?: number | null;
  route_id?: number | null;
  package_ids?: number[];
}

// --- Trucks ---
export interface TruckItem {
  id: number;
  country_id: number;
  driver_id: number | null;
  route_id: number | null;
  plate_number: string;
  model: string | null;
  max_weight_lb: number;
  max_weight_kg: number;
  max_packages: number;
  is_active: boolean;
  country?: CountrySummary;
  driver?: { id: number; name: string; email: string } | null;
  route?: { id: number; name: string; points?: RoutePoint[] } | null;
}

export interface CreateTruckPayload {
  country_id: number;
  driver_id?: number | null;
  route_id?: number | null;
  plate_number: string;
  model?: string | null;
  max_weight: number;
  weight_unit: WeightUnit;
  max_packages: number;
}

export interface LoadTruckPackagesResult {
  truck_id: number;
  loaded_count: number;
  total_packages_on_truck: number;
  total_weight_lb: number;
  remaining_weight_lb: number;
}
```

---

## 3. Matriz de Permisos vs. UI por Rol

> **Regla clave en Frontend:** evalúa siempre `user.permissions.includes(permiso)` (no solo `user.role`), porque el `admin` puede asignar permisos extra a un `repartidor`.

| Vista / Módulo UI | Ruta Frontend sugerida | Permiso requerido | `admin` | `secretaria` | `repartidor` | Acciones / Botones habilitados |
|---|---|---|---|---|---|---|
| **Login / Registro** | `/login`, `/register` | Público | Sí | Sí | Sí | Iniciar sesión / registrarse |
| **Clientes** | `/customers` | `customers.view` | Sí | Sí | No* | Listar y buscar (`?search=`); botón "Nuevo cliente" si tiene `customers.manage` |
| **Paquetes** | `/packages` | `packages.view` o `trucks.view_assigned` | Todos | Todos | Solo su país / camión | Filtros `?search=`, `?unassigned_to_truck=true`; botón "Registrar paquete" solo con `packages.create` |
| **Tarifa Global (`$/lb`)** | `/settings/pricing` | `settings.manage_pricing` | Sí | Sí | No* | Ver y editar `price_per_lb` |
| **Rutas y Mapa** | `/routes` | `routes.view` | Sí | Sí | Solo lectura | Ver mapa con `route.points`; botón "Crear ruta" solo con `routes.manage` |
| **Viajes Internacionales** | `/trips` | `trips.view` o `trucks.view_assigned` | Todos | Todos | Solo viajes de su camión | Botón "Crear viaje SV→US" solo con `trips.manage`; botones de estado (`iniciado`/`en_camino`/`completado`) con `trips.update_status` |
| **Flota / Mi Camión** | `/trucks` | `trucks.view_assigned` o `trucks.manage_all` | Todos | Todos | Solo su camión | Botón "Registrar camión" solo con `trucks.manage_all`; "Cargar paquetes" con `trucks.load_packages`; "Iniciar ruta" con `trucks.start_route` |
| **Usuarios y Permisos** | `/admin/users` | `users.manage_permissions` | Sí | Sí | No* | Listar (`GET /admin/users`), filtrar por `?role=` y asignar permisos extra |

*\*Un `repartidor` puede ver estas vistas si el `admin` le otorga el permiso directo correspondiente.*

---

## 4. Cliente HTTP Listo para Producción (`fetch` y Axios)

### Opción A: Wrapper nativo `fetch` (`lib/apiClient.ts`)
```ts
import type { ApiErrorResponse, ApiSuccessResponse, ValidationErrorResponse } from '../types/api';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1';

export class ApiClientError extends Error {
  constructor(
    public readonly status: number,
    public readonly code: string,
    message: string,
    public readonly fieldErrors?: Record<string, string[]>,
  ) {
    super(message);
  }
}

export async function apiFetch<T>(
  path: string,
  options: RequestInit = {},
  onUnauthorized?: () => void,
): Promise<T> {
  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    credentials: 'include', // Obligatorio para enviar/recibir cookie HttpOnly firmada
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(options.headers ?? {}),
    },
  });

  const body = await response.json().catch(() => null);

  if (response.status === 401) {
    const err = body as ApiErrorResponse | null;
    onUnauthorized?.(); // Limpiar store de usuario y redirigir a /login
    throw new ApiClientError(
      401,
      err?.code ?? 'UNAUTHENTICATED',
      err?.message ?? 'Sesión expirada o cookie inválida.',
    );
  }

  if (response.status === 403) {
    const err = body as ApiErrorResponse | null;
    throw new ApiClientError(403, err?.code ?? 'FORBIDDEN', err?.message ?? 'Sin permisos.');
  }

  if (response.status === 422) {
    const val = body as ValidationErrorResponse | ApiErrorResponse | null;
    throw new ApiClientError(
      422,
      (val as ApiErrorResponse)?.code ?? 'VALIDATION_ERROR',
      val?.message ?? 'Datos inválidos.',
      val?.errors,
    );
  }

  if (response.status === 429) {
    throw new ApiClientError(429, 'TOO_MANY_REQUESTS', 'Demasiadas peticiones. Intenta en un momento.');
  }

  if (!response.ok) {
    const err = body as ApiErrorResponse | null;
    throw new ApiClientError(response.status, err?.code ?? 'ERROR', err?.message ?? 'Error inesperado.');
  }

  return (body as ApiSuccessResponse<T>).data;
}
```

### Opción B: Instancia Axios con Interceptores (`lib/axios.ts`)
```ts
import axios, { AxiosError } from 'axios';
import type { ApiErrorResponse, ValidationErrorResponse } from '../types/api';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1',
  withCredentials: true, // Obligatorio para cookie HttpOnly firmada
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

export function setupAuthInterceptor(onUnauthorized: () => void): void {
  api.interceptors.response.use(
    (response) => response,
    (error: AxiosError<ApiErrorResponse | ValidationErrorResponse>) => {
      const status = error.response?.status;
      const data = error.response?.data;

      if (status === 401) {
        // Cubre tanto UNAUTHENTICATED como INVALID_AUTH_COOKIE
        onUnauthorized();
      }

      if (status === 403) {
        // Mostrar toast: "No tienes permisos para esta acción" (o TRUCK_ACCESS_DENIED)
        console.warn('[403]', (data as ApiErrorResponse)?.code, data?.message);
      }

      if (status === 422) {
        // Devolver data.errors para pintar errores por campo en formularios
        return Promise.reject({
          status: 422,
          code: (data as ApiErrorResponse)?.code ?? 'VALIDATION_ERROR',
          message: data?.message ?? 'Error de validación.',
          errors: data?.errors ?? {},
        });
      }

      return Promise.reject(error);
    },
  );
}
```
