# Diagrama de Arquitectura del Backend — Encomiendas SV → US

Este documento describe visualmente cómo funciona el backend actualmente: ciclo de vida de cada petición, capas de seguridad, flujo logístico completo y modelo de base de datos.

---

## 1. Arquitectura por Capas y Ciclo de Vida de una Petición

```mermaid
flowchart TD
    Client["Cliente Web / SPA / App Movil"] -->|HTTPS + Cookie HttpOnly firmada| Router["Laravel 11 Router (/api/v1)"]

    subgraph SecurityLayer ["Capa de Seguridad y Guards (bootstrap/app.php)"]
        Router --> RateLimit["Rate Limiter (auth-login: 10/min, api: 120/min)"]
        RateLimit --> CookieGuard["AuthenticateFromSignedCookie (Verifica HMAC-SHA256 + Descifra AES)"]
        CookieGuard -->|Cookie alterada| Err401["401 INVALID_AUTH_COOKIE"]
        CookieGuard -->|Inyecta Bearer Token| SanctumGuard["Guard auth:sanctum (Valida personal_access_tokens)"]
        SanctumGuard --> PermGuard["RequirePermission (Lee atributo PHP 8 #[Permission])"]
        PermGuard --> CacheRBAC[("Cache / Redis (rbac:user:{id})")]
        PermGuard -->|Sin permiso| Err403["403 FORBIDDEN"]
    end

    subgraph HttpLayer ["Capa HTTP (Controladores Ultra Delgados)"]
        PermGuard --> FormReq["FormRequest (Validacion + toDto)"]
        FormReq --> DTO["DTO Inmutable (readonly class)"]
        DTO --> Controller["Controller (Sin logica de negocio)"]
    end

    subgraph DomainLayer ["Capa de Negocio (App/Modules/*)"]
        Controller --> Action["Action (Caso de Uso SRP + DB::transaction)"]
        Action --> TruckGuard["TruckAccessGuard (Aisla repartidor a su camion)"]
        Action --> Services["Services (PinPepperHasher, SignedCookieService, WeightConverter, PricingService)"]
        Action --> Enums["Enums (TripStatus, TripType, PackageStatus)"]
    end

    subgraph DataLayer ["Capa de Datos y Cache"]
        Action --> DB[("Base de Datos SQL (Indices compuestos + lockForUpdate)")]
        Services --> CacheSettings[("Cache / Redis (price_per_lb y RBAC)")]
    end

    Action --> ApiResp["ApiResponse JSON (+ Set-Cookie en Auth)"]
    ApiResp --> Client
```

---

## 2. Flujo de Login, PIN + Pepper y Cookie Firmada

```mermaid
sequenceDiagram
    participant C as Cliente
    participant AC as AuthController
    participant LA as LoginAction
    participant PP as PinPepperHasher
    participant PR as PermissionResolver
    participant SC as SignedCookieService
    participant DB as Base de Datos
    participant RD as Cache / Redis

    C->>AC: POST /api/v1/auth/login (email, password)
    AC->>LA: execute(LoginData)
    LA->>DB: Buscar User activo + Role
    LA->>PP: verify(password, user.password)
    PP->>PP: HMAC-SHA256(password, AUTH_PIN_PEPPER) + Argon2id
    PP-->>LA: Valido
    LA->>PR: getPermissionsForUser(user)
    PR->>RD: Cache::remember(rbac:user:{id})
    RD-->>PR: permisos del rol + permisos directos
    LA->>DB: Crear token Sanctum (personal_access_tokens)
    LA->>SC: makeAuthCookie(plainTextToken)
    SC->>SC: AES Encrypt + HMAC-SHA256 Signature
    SC-->>LA: Cookie HttpOnly firmada
    LA-->>AC: AuthResultData
    AC-->>C: 200 OK + Set-Cookie (enc_auth_token)
```

---

## 3. Flujo Logístico Completo (El Salvador → Estados Unidos)

```mermaid
flowchart LR
    A["1. Admin / Secretaria configura price_per_lb global (Cache)"] --> B["2. Registro de Clientes (SV y US) + Rutas con puntos en mapa"]
    B --> C["3. Registro de Paquetes (seco, frio, congelado)"]
    C --> C1["Convierte peso a lb y kg + Calcula total_price"]
    C1 --> C2["current_country_id = SV (status: received)"]
    C2 --> D["4. Creacion de Viaje Internacional (SV -> US)"]
    D --> E["Estados: pendiente -> iniciado -> en_camino -> completado"]
    E -->|Al llegar a completado| F["UPDATE masivo en BD: current_country_id = US (arrived_destination_country)"]
    F --> G["5. Repartidor en US carga paquetes a SU camion asignado"]
    G --> G1["Valida: driver_id == auth.id, mismo pais US, max_weight_lb y max_packages (lockForUpdate)"]
    G1 --> H["6. Repartidor inicia ruta asignada (local_delivery: iniciado)"]
    H --> I["en_camino -> completado (paquetes pasan a delivered)"]
```

---

## 4. Modelo Entidad-Relación de la Base de Datos (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "asigna rol base"
    ROLES ||--o{ ROLE_PERMISSION : "tiene"
    PERMISSIONS ||--o{ ROLE_PERMISSION : "pertenece"
    USERS ||--o{ USER_PERMISSION : "permisos extra"
    PERMISSIONS ||--o{ USER_PERMISSION : "otorgado"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokens Sanctum"

    COUNTRIES ||--o{ ROUTES : "contiene"
    ROUTES ||--o{ ROUTE_POINTS : "puntos mapa"
    COUNTRIES ||--o{ CUSTOMERS : "pais"
    COUNTRIES ||--o{ TRUCKS : "opera en"
    USERS ||--o{ TRUCKS : "driver_id (repartidor)"
    ROUTES ||--o{ TRUCKS : "ruta asignada"

    PACKAGE_CATEGORIES ||--o{ PACKAGES : "seco / frio / congelado"
    CUSTOMERS ||--o{ PACKAGES : "sender_id"
    CUSTOMERS ||--o{ PACKAGES : "recipient_id"
    COUNTRIES ||--o{ PACKAGES : "origin / destination / current_country_id"
    TRIPS ||--o{ PACKAGES : "trip_id"
    TRUCKS ||--o{ PACKAGES : "truck_id"
    TRUCKS ||--o{ TRIPS : "camion local"
    ROUTES ||--o{ TRIPS : "ruta local"

    USERS {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string password "Argon2id + Pepper"
        boolean is_active
    }

    ROLES {
        bigint id PK
        string name UK "admin | secretaria | repartidor"
    }

    PERMISSIONS {
        bigint id PK
        string name UK
    }

    SYSTEM_SETTINGS {
        string key PK "price_per_lb"
        string value
        bigint updated_by FK
    }

    COUNTRIES {
        bigint id PK
        string code UK "SV | US"
        string name
    }

    ROUTES {
        bigint id PK
        bigint country_id FK
        string name
    }

    ROUTE_POINTS {
        bigint id PK
        bigint route_id FK
        string label
        decimal latitude
        decimal longitude
        smallint sequence_order
    }

    CUSTOMERS {
        bigint id PK
        bigint country_id FK
        string full_name
        string phone
        string dui
    }

    TRUCKS {
        bigint id PK
        bigint country_id FK
        bigint driver_id FK
        bigint route_id FK
        string plate_number UK
        decimal max_weight_lb
        decimal max_weight_kg
        int max_packages
    }

    TRIPS {
        bigint id PK
        string code UK
        string type "international | local_delivery"
        bigint origin_country_id FK
        bigint destination_country_id FK
        bigint truck_id FK
        bigint route_id FK
        string status "pendiente | iniciado | en_camino | completado"
    }

    PACKAGES {
        bigint id PK
        string tracking_code UK
        bigint category_id FK
        bigint sender_id FK
        bigint recipient_id FK
        bigint origin_country_id FK
        bigint destination_country_id FK
        bigint current_country_id FK
        bigint trip_id FK
        bigint truck_id FK
        decimal weight_lb
        decimal weight_kg
        decimal rate_per_lb
        decimal total_price
        string status
    }
```

---

## 5. Mapa de Módulos (`app/Modules/`)

- **`Auth`**: Login, registro, logout, `PinPepperHasher`, `SignedCookieService`, `AuthenticateFromSignedCookie`.
- **`AccessControl`**: Roles (`admin`, `secretaria`, `repartidor`), permisos extra por usuario, `PermissionResolver` (caché Redis), atributo PHP 8 `#[Permission]`.
- **`Geography`**: Países (`SV`, `US`) y rutas con puntos geográficos ordenados.
- **`Customers`**: Registro y búsqueda indexada de clientes (`full_name`, `phone`, `dui`).
- **`Fleet`**: Camiones, capacidad dual (`lb`/`kg` + paquetes), aislamiento de repartidores (`TruckAccessGuard`), carga con `lockForUpdate` e inicio de ruta.
- **`Logistics`**: Clasificaciones (`seco`, `frio`, `congelado`), conversión `lb`/`kg`, precio global por libra cacheado, viajes y actualización masiva de país al completar viaje.
