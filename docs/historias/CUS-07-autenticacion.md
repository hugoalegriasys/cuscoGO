# CUS-07 — Autenticación, Registro y Control de Acceso por Roles (Web + API con Laravel Sanctum)

## 1. Ficha de la Historia de Usuario y resumen de la funcionalidad

| Campo | Detalle |
|---|---|
| Identificador | CUS-07 |
| Título | Autenticación, Registro y Control de Acceso por Roles (Web + API con Laravel Sanctum) |
| Módulo | Acceso, identidad y autorización de la plataforma |
| Actor principal | Visitante / turista / administrador |
| Estado | Implementado (Web + API + pruebas unitarias, feature y E2E) |

**Narración:** Como visitante que quiere usar cuscoGO, quiero registrar una cuenta turista e iniciar sesión desde el navegador, para acceder a disponibilidad, cercanía y transporte con mi identidad. Como administrador, quiero autenticarme con un token Sanctum o con mi sesión web y entrar solo al catálogo, la verificación y la telemetría, para gestionar el destino sin exponer funciones administrativas a los turistas.

**Criterios de aceptación:**

- El registro web está en `GET/POST /register` y el API en `POST /api/register`; el campo `role` enviado por el cliente está prohibido y toda cuenta nueva se crea como `turista`.
- El login web está en `GET/POST /login`, usa la guardia `web`, regenera la sesión tras autenticar y redirige a `/sitios` si es `admin` o a `/sitios/disponibilidad` si es `turista`.
- El login API está en `POST /api/login`, valida credenciales con el hash almacenado y devuelve un token personal de Sanctum; `GET /api/me` devuelve el perfil y `POST /api/logout` elimina el token actual.
- `POST /logout` cierra la sesión web, invalida la sesión y regenera el token CSRF.
- El middleware `role` bloquea con HTTP `403` el acceso entre roles: un `turista` no entra a Sitios/Telemetría y un `admin` no entra a Disponibilidad/Cercanía/Transporte.
- Las rutas protegidas sin autenticar redirigen a `/login` en Web y devuelven HTTP `401` en API.
- Los limiters `login` (5/minuto por IP + correo) y `register` (5/minuto por IP) protegen los formularios y endpoints de autenticación; al excederse Laravel responde HTTP `429`.
- Las respuestas JSON mantienen el envelope `{exitoso, mensaje, datos}` o `{exitoso, mensaje, errores}` y conservan transitoriamente claves legadas (`message`, `errors`, `status`, `data`, `error`).
- Las contraseñas se almacenan con hash (`cast` `hashed` en `User` y `Hash::make()` en el seeder); las vistas incluyen campos CSRF y `data-cy` para automatización.
- Todas las respuestas pasan por `CabecerasSeguridad` y `SecurityHeaders`: `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` y eliminación de `X-Powered-By`.
- Las credenciales demo (`SEED_ADMIN_*` y `SEED_TURISTA_*`) solo se siembran cuando `APP_ENV=local` o `testing`.

**Nota de actualización de alcance en `README.md`:** se corrigió la insignia de `Laravel 11.x` a `Laravel 12.x`, se cambió el encabezado «Módulos y Historias de Usuario (CUS-01 a CUS-10)» por «Módulos y Historias de Usuario» y se eliminaron las historias antiguas no implementadas `CUS-07 — Excepciones de Horario y Turnos Nocturnos`, `CUS-08 — Gestión Administrativa y Persistencia de Tarifas`, `CUS-09 — Unicidad y Moderación de Reseñas` y `CUS-10 — Autenticación, Tokens de Acceso y Control de Roles`. En su lugar se documentó el nuevo `CUS-07` con su contrato de acceso, matriz Web/API, regla `role => prohibited`, rate limiting y envelope JSON. También se actualizó la descripción general para mencionar autenticación de visitantes y administradores.

## 2. Resumen Técnico de Cambios Realizados

### 2.1 Rutas implementadas

| Método | URL | Nombre | Controlador / acción | Middleware |
|---|---|---|---|---|
| GET | `/` | — | `Closure` → `welcome` | público |
| GET | `/login` | `login` | `AutenticacionController@index` | `guest` |
| POST | `/login` | `login.store` | `AutenticacionController@autenticar` | `guest` + `throttle:login` |
| GET | `/register` | `register` | `AutenticacionController@registrarVista` | `guest` |
| POST | `/register` | `register.store` | `AutenticacionController@registrar` | `guest` + `throttle:register` |
| POST | `/logout` | `logout` | `AutenticacionController@cerrarSesion` | `auth` |
| GET | `/sitios/cercanos` | `sitios.cercanos` | `CercaniaController@index` | `auth` + `role:turista` |
| POST | `/sitios/cercanos` | `sitios.cercanos.buscar` | `CercaniaController@buscarWeb` | `auth` + `role:turista` |
| GET | `/sitios/disponibilidad` | `sitios.disponibilidad.index` | `DisponibilidadController@index` | `auth` + `role:turista` |
| POST | `/sitios/disponibilidad/evaluar` | `sitios.disponibilidad.evaluar` | `DisponibilidadController@evaluar` | `auth` + `role:turista` |
| GET | `/transporte/calcular` | `transporte.calcular` | `TransporteController@index` | `auth` + `role:turista` |
| POST | `/transporte/calcular` | `transporte.calcular.evaluar` | `TransporteController@calcularWeb` | `auth` + `role:turista` |
| GET | `/sitios/telemetria` | `sitios.telemetria.index` | `TelemetriaController@index` | `auth` + `role:admin` |
| GET/POST/PUT/PATCH/DELETE | `/sitios...` | `sitios.*` | `SitioPatrimonialController` resource | `auth` + `role:admin` |
| POST | `/sitios/{sitio}/verificar` | `sitios.verificar` | `SitioPatrimonialController@verificar` | `auth` + `role:admin` |
| POST | `/api/register` | `api.register` | `AutenticacionApiController@registrar` | `throttle:register` |
| POST | `/api/login` | `api.login` | `AutenticacionApiController@login` | `throttle:login` |
| GET | `/api/me` | `api.me` | `AutenticacionApiController@me` | `auth:sanctum` |
| POST | `/api/logout` | `api.logout` | `AutenticacionApiController@logout` | `auth:sanctum` |
| POST | `/api/disponibilidad/evaluar` | `api.disponibilidad.evaluar` | `DisponibilidadController@evaluar` | `auth:sanctum` + `role:turista` |
| POST | `/api/transporte/calcular` | `api.transporte.calcular` | `TransporteController@calcularApi` | `auth:sanctum` + `role:turista` |
| GET/POST | `/api/sitios/cercanos` | `api.sitios.cercanos` | `CercaniaController@buscarApi` | `auth:sanctum` + `role:turista` |
| GET | `/api/sitios/{sitio}/telemetria` | `api.sitios.telemetria` | `TelemetriaController@showApi` | `auth:sanctum` + `role:admin` + `whereNumber` |

`Route::bind('sitio')` se conserva condicional: resuelve `App\Models\Sitio` solo para la telemetría API y `SitioPatrimonial` para el catálogo. La ruta `/sitios/telemetria` se declara antes del resource para que `{sitio}` no capture el segmento literal `telemetria`.

### 2.2 Matriz de control de acceso por rol

| Perfil | Web permitido | API permitido | Restricción |
|---|---|---|---|
| Invitado | `/`, `/login`, `/register` | `POST /api/register`, `POST /api/login` | No puede ver catálogo, telemetría, disponibilidad, cercanía ni transporte |
| `turista` | Disponibilidad, Cercanía, Transporte, `/logout` | `disponibilidad`, `transporte`, `cercanos`, `/api/me`, `/api/logout` | `403` en Sitios y Telemetría |
| `admin` | Sitios (resource), `/sitios/{sitio}/verificar`, Telemetría, `/logout` | `/api/sitios/{sitio}/telemetria`, `/api/me`, `/api/logout` | `403` en vistas y APIs de turista |
| Autenticado sin rol coincidente | Redirección a `/login` desde `guest` cuando corresponde | `401` si no hay token; `403` si el token es de otro rol | Middleware `role` con `in_array(..., true)` |

### 2.3 Archivos creados y modificados

| Archivo | Estado | Detalle |
|---|---|---|
| `app/Contracts/AutenticacionServiceInterface.php` | Creación | Contrato con `registrar`, `intentar`, `verificarCredenciales`, `iniciarSesion`, `cerrarSesion` y `usuarioAutenticado`. |
| `app/Contracts/UsuarioRepositoryInterface.php` | Creación | Contrato con `crear` y `buscarPorCorreo`. |
| `app/Services/AutenticacionService.php` | Creación | Servicio final que fuerza `User::ROL_TURISTA`, normaliza correo, usa `StatefulGuard` y `Hasher`. |
| `app/Repositories/UsuarioRepository.php` | Creación | Implementación Eloquent del repositorio de usuarios. |
| `app/Http/Concerns/RespuestasApi.php` | Creación | Trait con `respuestaExitosa()` y `respuestaFallida()`; conserva claves legadas. |
| `app/Http/Requests/LoginRequest.php` | Creación | Reglas `email`, `password`, `remember`; JSON 422 con mensaje «Los datos de acceso no son válidos.». |
| `app/Http/Requests/RegisterRequest.php` | Creación | Reglas `name`, `email` unique, `password` confirmed y `role => prohibited`. |
| `app/Http/Controllers/AutenticacionController.php` | Creación | Vistas, login, registro, logout y redirección por rol. |
| `app/Http/Controllers/AutenticacionApiController.php` | Creación | `registrar`, `login`, `me` y `logout` con tokens Sanctum. |
| `app/Http/Middleware/RoleMiddleware.php` | Creación | Alias `role`; devuelve `401`/`403` en API, invitado a `/login` o `abort(403)` en Web. |
| `app/Http/Middleware/SecurityHeaders.php` | Creación | Cabeceras globales y eliminación de `X-Powered-By`. |
| `config/sanctum.php` | Creación | Configuración publicada de Sanctum (`guard => ['web']`, dominios stateful, middleware). |
| `database/migrations/2026_11_28_000000_add_role_to_users_table.php` | Creación | Columna `role` VARCHAR(20), default `turista`, índice `users_role_index`. |
| `database/migrations/2026_11_28_165344_create_personal_access_tokens_table.php` | Creación | Tabla `personal_access_tokens` de Sanctum. |
| `resources/views/auth/login.blade.php` | Creación | Formulario CSRF con `data-cy="login-form"`, `login-error`, `login-submit`. |
| `resources/views/auth/register.blade.php` | Creación | Formulario CSRF sin campo `role`, con `data-cy="register-form"` y `register-error`. |
| `composer.json` / `composer.lock` | Modificación | Dependencia `laravel/sanctum: ^4.0` y resolución de lock. |
| `config/auth.php` | Modificación | Guardia `api` con driver `sanctum`. |
| `app/Models/User.php` | Modificación | Constantes `ROL_ADMIN`/`ROL_TURISTA`, `fillable` con `role`, `esAdmin()`, `esTurista()` y cast `password => hashed`. |
| `app/Providers/AppServiceProvider.php` | Modificación | Bindings de `StatefulGuard`, `UsuarioRepositoryInterface` y `AutenticacionServiceInterface`; limiters `login` y `register`. |
| `bootstrap/app.php` | Modificación | Alias `role`, middleware global `SecurityHeaders` y render 401/403 con envelope. |
| `routes/web.php` | Modificación | Rutas `guest`, `auth`, grupos por rol y binding condicional de `{sitio}`. |
| `routes/api.php` | Modificación | Rutas públicas de auth, grupos `auth:sanctum` + `role`. |
| `database/factories/UserFactory.php` | Modificación | `role` por defecto `turista` y estado `admin()`. |
| `database/seeders/DatabaseSeeder.php` | Modificación | Usuarios demo env-only y llamada a `SitioSeeder`. |
| `.env.example` | Modificación | Variables `SEED_ADMIN_EMAIL/PASSWORD` y `SEED_TURISTA_EMAIL/PASSWORD`. |
| `README.md` | Modificación | Alcance real de CUS-01..CUS-07, contrato de acceso y Laravel 12. |
| `resources/views/layouts/app.blade.php` | Modificación | Navegación por invitado/admin/turista y botón `data-cy="logout-button"`. |
| `resources/views/welcome.blade.php` | Modificación | Enlaces por `@guest`/`@auth` y por rol. |
| `resources/views/sitios/cercanos.blade.php` | Modificación | Formulario de logout en el header propio. |
| `resources/views/sitios/disponibilidad.blade.php` | Modificación | Formulario de logout en el header propio. |
| `resources/views/sitios/telemetria.blade.php` | Modificación | Formulario de logout en el header propio. |
| `resources/views/transporte/calcular.blade.php` | Modificación | Formulario de logout en el header propio. |
| `app/Exceptions/SensorNoDisponibleException.php` | Modificación | Respuesta 503 con envelope y clave legada `message`. |
| `app/Http/Controllers/CercaniaController.php` | Modificación | Respuestas API con `RespuestasApi`. |
| `app/Http/Controllers/DisponibilidadController.php` | Modificación | Respuestas API con `RespuestasApi`. |
| `app/Http/Controllers/TelemetriaController.php` | Modificación | Respuestas 200/503 con `RespuestasApi`. |
| `app/Http/Controllers/TransporteController.php` | Modificación | Respuestas API con `RespuestasApi`. |
| `app/Http/Requests/BuscarSitiosCercanosRequest.php` | Modificación | Validación 422 con `RespuestasApi`. |
| `app/Http/Requests/CalcularCostoTransporteRequest.php` | Modificación | Validación 422 con `RespuestasApi`. |
| `app/Http/Requests/ConsultarDisponibilidadRequest.php` | Modificación | Validación 422 con `RespuestasApi`. |
| `app/Http/Requests/VerificarOperatividadRequest.php` | Modificación | Validación 422 con `RespuestasApi`. |
| `cypress.config.js` | Modificación | `supportFile: 'cypress/support/e2e.js'` (antes desactivado). |
| `cypress/support/e2e.js` | Creación | Comandos `obtenerTokenCsrf`, `login`, `loginComoAdmin` y `loginComoTurista` con `cy.session()` y `cy.env()`. |
| `cypress/e2e/autenticacion_local.cy.js` | Creación | 5 escenarios CA-01..CA-05. |
| `cypress/e2e/cercania_local.cy.js` | Modificación | `beforeEach` con `cy.loginComoTurista()`. |
| `cypress/e2e/disponibilidad_local.cy.js` | Modificación | `beforeEach` con `cy.loginComoTurista()`. |
| `cypress/e2e/telemetria_local.cy.js` | Modificación | `beforeEach` con `cy.loginComoAdmin()`. |
| `cypress/e2e/transporte_local.cy.js` | Modificación | `beforeEach` con `cy.loginComoTurista()`. |
| `tests/TestCase.php` | Modificación | Helpers de autenticación para Web y Sanctum. |
| `tests/Unit/AutenticacionServiceTest.php` | Creación | 4 pruebas unitarias del servicio. |
| `tests/Feature/AutenticacionFeatureTest.php` | Creación | 8 pruebas Web. |
| `tests/Feature/AutenticacionApiFeatureTest.php` | Creación | 9 pruebas API. |
| `tests/Feature/CercaniaFeatureTest.php` | Modificación | `setUp()` autentica como turista. |
| `tests/Feature/DisponibilidadFeatureTest.php` | Modificación | `setUp()` autentica como turista. |
| `tests/Feature/TransporteFeatureTest.php` | Modificación | `setUp()` autentica como turista. |
| `tests/Feature/SitioPatrimonialControllerTest.php` | Modificación | `setUp()` autentica como admin. |
| `tests/Feature/TelemetriaFeatureTest.php` | Modificación | `setUp()` autentica como admin. |
| `tests/Feature/ZonaHorariaSitiosTest.php` | Modificación | `setUp()` autentica como admin. |
| `tests/Feature/SitiosImagenesTest.php` | Modificación | 4 pruebas autentican como admin y 1 como turista. |
| `docs/historias/CUS-07-autenticacion.md` | Creación | Documentación de la historia. |
| `CHANGELOG.md` | Modificación | Entrada cronológica `[CUS-07] - 2026-11-28`. |

### 2.4 Diagrama de dependencias

```
LoginRequest / RegisterRequest ─► AutenticacionController (web) ─► AutenticacionServiceInterface
                               └► AutenticacionApiController ───► AutenticacionServiceInterface
                                                                  │
                              StatefulGuard (web) ◄─────────────────┤
                              Hasher / password cast ◄──────────────┤
                              UsuarioRepositoryInterface ─► User ──► Sanctum token
                                                                  ▼
                                   RoleMiddleware + SecurityHeaders + RespuestasApi
```

`AppServiceProvider::register()` añade:

```php
$this->app->bind(StatefulGuard::class, static fn ($app): StatefulGuard => $app['auth']->guard('web'));
$this->app->bind(UsuarioRepositoryInterface::class, UsuarioRepository::class);
$this->app->bind(AutenticacionServiceInterface::class, AutenticacionService::class);
```

Y `boot()` registra:

```php
RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)->by(
    $request->ip().'|'.mb_strtolower((string) $request->input('email')),
));

RateLimiter::for('register', static fn (Request $request): Limit => Limit::perMinute(5)->by(
    $request->ip(),
));
```

### 2.5 Contratos de API REST

Formato común:

```json
{ "exitoso": true, "mensaje": "Operación exitosa.", "datos": {} }
```

```json
{ "exitoso": false, "mensaje": "Los datos de registro no son válidos.", "errores": { "role": ["No está permitido seleccionar un rol durante el registro. Todas las cuentas nuevas son turistas."] } }
```

| Endpoint | Autenticación | Petición | Respuesta correcta | Códigos |
|---|---|---|---|---|
| `POST /api/register` | Pública + `throttle:register` | `name`, `email`, `password`, `password_confirmation`; `role` prohibido | `201` con `datos.usuario` (`id`, `nombre`, `correo`, `rol`) y `datos.token`; mensaje «Cuenta turista creada correctamente.» | `201`, `422`, `429` |
| `POST /api/login` | Pública + `throttle:login` | `email`, `password`, `remember` opcional | `200` con `datos.usuario` y `datos.token`; mensaje «Inicio de sesión correcto.» | `200`, `401`, `422`, `429` |
| `GET /api/me` | `auth:sanctum` | — | `200` con `datos.usuario`; mensaje «Usuario autenticado.» | `200`, `401` |
| `POST /api/logout` | `auth:sanctum` | Token actual | `200` con `datos: {}`; mensaje «Sesión API cerrada correctamente.»; token eliminado | `200`, `401` |
| Rutas por rol | `auth:sanctum` + `role:...` | Según CUS-03/04/05/06 | Envelope de cada historia | `200`, `401`, `403`, `422`, `503` cuando aplica |

Códigos relevantes para la autenticación:

| Código | Significado | Cuerpo observado |
|---|---|---|
| `200` | Login/me/logout correctos | `{exitoso: true, mensaje, datos}` |
| `201` | Registro API creado | `{exitoso: true, mensaje, datos}` |
| `401` | Sin sesión/token o credenciales inválidas | `{exitoso: false, mensaje: "No autorizado."}` o `mensaje: "Credenciales incorrectas."` |
| `403` | Rol no autorizado | `{exitoso: false, mensaje: "Acceso denegado."}` |
| `422` | Validación de `LoginRequest`/`RegisterRequest` o reglas de negocio | `{exitoso: false, mensaje, errores}` más claves legadas |
| `429` | Límite de `throttle:login` o `throttle:register` excedido | Respuesta estándar de Laravel; CUS-07 no la personaliza |

Ejemplo de registro correcto:

```json
{
  "exitoso": true,
  "mensaje": "Cuenta turista creada correctamente.",
  "datos": {
    "usuario": { "id": 1, "nombre": "Turista API", "correo": "api@cuscogo.test", "rol": "turista" },
    "token": "..."
  }
}
```

### 2.6 Controles de seguridad implementados

| Control | Implementación | Evidencia en repositorio |
|---|---|---|
| Hash de contraseñas | `password => hashed` en `User::casts()` y `Hash::make()` en el seeder | `app/Models/User.php`, `database/seeders/DatabaseSeeder.php` |
| Regeneración/invalidación de sesión | `regenerate()` tras login y registro; `invalidate()` + `regenerateToken()` en logout | `app/Http/Controllers/AutenticacionController.php` |
| Rate limiting | `login` por IP + correo y `register` por IP, ambos 5/minuto | `AppServiceProvider::boot()`, middleware `throttle:*` en rutas |
| Anti-escalada de privilegios | `role => prohibited` en `RegisterRequest`; el servicio fuerza `ROL_TURISTA` | `RegisterRequest.php`, `AutenticacionService.php` |
| Credenciales demo controladas | Solo `local`/`testing`; valores desde `SEED_*` con defaults | `DatabaseSeeder.php`, `.env.example` |
| Autorización por rol | Alias `role` con comparación estricta; `401`/`403` según autenticación | `RoleMiddleware.php`, `bootstrap/app.php` |
| Cabeceras globales | Ver tabla siguiente | `CabecerasSeguridad.php`, `SecurityHeaders.php`, `bootstrap/app.php` |

| Cabecera | Valor |
|---|---|
| `Content-Security-Policy` | `default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net; font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net; img-src 'self' data: https:; connect-src 'self'` |
| `X-Frame-Options` | `DENY` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `geolocation=(self), microphone=(), camera=(), payment=(), usb=()` |
| `X-Powered-By` | Eliminada de la respuesta y con `header_remove()` |

## 3. Diseño de Casos de Prueba (formato del curso)

### 3.1 Casos de prueba funcionales y de seguridad

| ID | Requisito / Criterio | Técnica | Objetivo | Precondición | Datos | Pasos | Resultado esperado | Prioridad |
|---|---|---|---|---|---|---|---|---|
| CP-07-01 | Registro web crea turista | Cypress E2E (CA-01) | Validar registro desde el navegador y destino por rol | Servidor local y BD sembrada | Correo `turista-<timestamp>@cuscogo.test`, password `Turista12345!` | Obtener CSRF en `/register`, POST, visitar `/sitios/disponibilidad` | `logout-button` visible; sesión iniciada | Alta |
| CP-07-02 | Registro web sin campo `role` | PHPUnit Feature | Confirmar que la vista no expone selección de rol | `withoutVite()` | `GET /register` | Solicitar vista | `data-cy="register-form"`, `password_confirmation`, ausencia de `name="role"` | Alta |
| CP-07-03 | Redirección por rol | PHPUnit Feature | Verificar destino de admin y turista tras login | Usuarios factory con hash | `admin@cuscogo.test` / `Turista` | POST `/login` | Admin → `sitios.index`; turista → `sitios.disponibilidad.index` | Alta |
| CP-07-04 | Logout web | PHPUnit Feature + Cypress CA-03 | Invalidar sesión y volver a login | Sesión iniciada | Usuario demo turista | POST `/logout` o click `logout-button` | Redirect `login`, `assertGuest`, mensaje «Cerraste sesión correctamente.» | Alta |
| CP-07-05 | Registro API | PHPUnit Feature | Crear usuario y token Sanctum | BD SQLite `RefreshDatabase` | `api@cuscogo.test` | `POST /api/register` | `201`, `exitoso: true`, `rol: turista`, 1 token | Alta |
| CP-07-06 | Login/me/logout API | PHPUnit Feature | Ciclo completo con token | Usuario factory | `login@cuscogo.test` | POST login → GET me → POST logout | `200`, token, datos del usuario y token eliminado | Alta |
| CP-07-07 | Login API inválido | PHPUnit Feature | Rechazar contraseña incorrecta | Usuario existente | Password `Incorrecta123!` | `POST /api/login` | `401`, `exitoso: false`, «Credenciales incorrectas.» | Alta |
| CS-07-01 | Escalada de privilegios Web | PHPUnit Feature + Cypress CA-02 | Impedir `role=admin` en el formulario | `/register` accesible | `role: admin` | POST registro con rol extra | Redirect a `register`, error en `role`, usuario no creado | Alta |
| CS-07-02 | Escalada de privilegios API | PHPUnit Feature | Rechazar `role` en JSON | API disponible | `role: admin` | `POST /api/register` | `422`, `exitoso: false`, error de validación `role`, sin usuario | Alta |
| CS-07-03 | Acceso 403 turista → admin | PHPUnit Feature + Cypress CA-04 | Proteger catálogo administrativo | Sesión turista | Usuario demo turista | GET `/sitios` con `failOnStatusCode: false` | HTTP `403` y «Acceso denegado.» | Alta |
| CS-07-04 | Acceso 403 admin → turista | PHPUnit Feature + Cypress CA-05 | Proteger vistas de turista | Sesión admin | Usuario demo admin | GET `/sitios/disponibilidad` | HTTP `403` y «Acceso denegado.» | Alta |
| CS-07-05 | 403 entre roles en API | PHPUnit Feature | Proteger telemetría y disponibilidad API | Tokens de ambos roles | Sitio con `sensor_id` | GET telemetría como turista; POST disponibilidad como admin | `403`, `exitoso: false`, «Acceso denegado.» | Alta |
| CS-07-06 | Rutas sin autenticar | PHPUnit Feature | Redirigir Web y devolver 401 API | Sin sesión/token | — | GET availability; GET `/api/me`; POST cercanía | Web → `login`; API → `401` con «No autorizado.» | Alta |
| CS-07-07 | Cabeceras de seguridad | PHPUnit Feature | Confirmar cabeceras aplicadas | `withoutVite()` | GET `/login` | Solicitar vista | `X-Content-Type-Options: nosniff` y `X-Frame-Options: DENY`; el resto definido en middleware | Media |
| CS-07-08 | Rate limiting | Revisión de implementación / prueba manual | Evitar fuerza bruta y enumeración | Limiter activo | 6 intentos en un minuto | Repetir POST login/registro | Sexta petición HTTP `429` según limiter | Media |
| UAT-07-01 | Aceptación Web | Cypress CA-01..CA-05 | Recorrido real de registro, login, logout y barreras | `php artisan serve` en `127.0.0.1:8000` | Usuarios demo | `npx cypress run --spec cypress/e2e/autenticacion_local.cy.js` | 5/5 escenarios passing | Alta |
| REG-07-01 | Regresión Web/API preexistente | PHPUnit Feature | Mantener CUS-01/03/04/05/06 tras proteger rutas | Helpers en `tests/TestCase.php` | Suites Feature existentes | `php artisan test` | 219 pruebas, 699 aserciones, 0 fallos | Alta |

| REG-07-02 | Regresión E2E preexistente | Cypress | Mantener 5 specs existentes con login por rol y aforo público | Servidor local y BD sembrada | 5 specs anteriores | `npx cypress run` | 25/25 escenarios passing | Alta |
### 3.2 Escenarios Given-When-Then (Dado-Cuando-Entonces) — `AutenticacionServiceTest`

| Método (`#[Test]`) | Dado | Cuando | Entonces |
|---|---|---|---|
| `el_registro_fuerza_el_rol_turista_y_normaliza_el_correo` | El repositorio captura los datos que recibe el servicio | El cliente envía correo en mayúsculas con espacios y `role: admin` | Se crea con `role: turista`, correo `turista@cuscogo.test`, nombre sin espacios externos y password intacto |
| `intentar_normaliza_el_correo_y_respeta_recordar_sesion` | Un guard simulado verifica argumentos exactos | Se intenta login con correo en mayúsculas y `remember: true` | `attempt()` recibe el correo normalizado y `true`; el resultado es `true` |
| `verificar_credenciales_devuelve_usuario_solo_si_el_hash_coincide` | Repositorio devuelve usuario y hasher valida el hash | Se verifican credenciales válidas | Se devuelve el mismo usuario |
| `el_servicio_implementa_el_contrato_de_autenticacion` | Existe `AutenticacionServiceInterface` | Se instancia `AutenticacionService` | Es instancia del contrato |

### 3.3 Tabla TDD — `AutenticacionServiceTest`

| Método | Datos de entrada | Resultado esperado |
|---|---|---|
| `el_registro_fuerza_el_rol_turista_y_normaliza_el_correo` | `name: '  Turista Demo '`, `email: '  TURISTA@CUSCOGO.TEST '`, `password: 'Secreto123!'`, `role: admin` | `crear()` recibe `name: 'Turista Demo'`, `email: 'turista@cuscogo.test'`, `role: turista`; aserciones sobre rol y correo |
| `intentar_normaliza_el_correo_y_respeta_recordar_sesion` | `email: ' TURISTA@CUSCOGO.TEST '`, `password: 'Secreto123!'`, `remember: true` | `attempt(['email' => 'turista@cuscogo.test', 'password' => 'Secreto123!'], true)` y `true` |
| `verificar_credenciales_devuelve_usuario_solo_si_el_hash_coincide` | `email: 'turista@cuscogo.test'`, `password: 'Secreto123!'`, hash coincidente | `assertSame($usuario, $resultado)` |
| `el_servicio_implementa_el_contrato_de_autenticacion` | Mocks de `StatefulGuard`, `UsuarioRepositoryInterface` y `Hasher` | `assertInstanceOf(AutenticacionServiceInterface::class, ...)` |

## 4. Inventario de Pruebas Automatizadas y Evidencia de Ejecución

### 4.1 Inventario exacto

| Tipo de prueba | Archivo | Cantidad real | Alcance |
|---|---|---|---|
| PHPUnit Unit | `tests/Unit/AutenticacionServiceTest.php` | 4 métodos `#[Test]` | Registro forzado, normalización de correo, verificación de hash, contrato |
| PHPUnit Feature Web | `tests/Feature/AutenticacionFeatureTest.php` | 8 métodos `#[Test]` | Formularios, registro, login, logout, redirección por rol y 403 |
| PHPUnit Feature API | `tests/Feature/AutenticacionApiFeatureTest.php` | 9 métodos `#[Test]` | Registro/login/me/logout, 401, 403 y token |
| Helper PHPUnit | `tests/TestCase.php` | 6 métodos (5 helpers + 1 privado) | `crearUsuario`, `autenticarComoAdmin`, `autenticarComoTurista`, `autenticarApiComoTurista`, `autenticarApiComoAdmin`, `autenticarEnTodosLosGuardias` |
| Cypress E2E | `cypress/e2e/autenticacion_local.cy.js` | 5 escenarios `it` | CA-01 registro, CA-02 rol admin, CA-03 logout, CA-04/CA-05 barreras |
| Cypress E2E existente | `cypress/e2e/cercania_local.cy.js` | 4 escenarios `it` | CUS-05 con `cy.loginComoTurista()` |
| Cypress E2E existente | `cypress/e2e/disponibilidad_local.cy.js` | 5 escenarios `it` | CUS-03 con `cy.loginComoTurista()` |
| Cypress E2E existente | `cypress/e2e/telemetria_local.cy.js` | 4 escenarios `it` | CUS-06 con `cy.loginComoAdmin()` |
| Cypress E2E existente | `cypress/e2e/transporte_local.cy.js` | 4 escenarios `it` | CUS-04 con `cy.loginComoTurista()` |
| Comandos Cypress | `cypress/support/e2e.js` | 4 comandos, 0 escenarios | `obtenerTokenCsrf`, `login`, `loginComoAdmin`, `loginComoTurista`; usa `cy.env()` y `cy.session()` |

PHPUnit Feature preexistentes adaptados (mismo número de pruebas, sin cambios de aserciones funcionales): `CercaniaFeatureTest.php` 9, `DisponibilidadFeatureTest.php` 21, `SitioPatrimonialControllerTest.php` 22, `SitiosImagenesTest.php` 5, `TelemetriaFeatureTest.php` 4, `TransporteFeatureTest.php` 11, `ZonaHorariaSitiosTest.php` 2.

### 4.2 Regresión

- Se protegieron las rutas con `auth` y `role`, por lo que las suites Feature existentes necesitaron usuario autenticado en `setUp()`.
- `tests/TestCase.php` centralizó la adaptación: `actingAs($usuario)` para la guardia web y `$this->app['auth']->guard('sanctum')->setUser($usuario)` para Sanctum. No se usó `Sanctum::actingAs()`.
- Se añadió `autenticarComoTurista()` en `CercaniaFeatureTest`, `DisponibilidadFeatureTest` y `TransporteFeatureTest`; `autenticarComoAdmin()` en `SitioPatrimonialControllerTest`, `TelemetriaFeatureTest` y `ZonaHorariaSitiosTest`; y `autenticarComoAdmin()`/`autenticarComoTurista()` según el caso en `SitiosImagenesTest`.
- Los E2E existentes cambiaron su `beforeEach` a `cy.loginComoTurista()` o `cy.loginComoAdmin()`. Cypress 16 eliminó `Cypress.env()`, por eso el soporte usa `cy.env([...], { timeout: 10000 })`. Las sesiones por rol se cachean con `cy.session()` para no agotar el limite de 5 intentos/minuto.
- Resultado: 0 regresiones. Tras integrar CUS-01/CUS-04, la suite completa queda en 219 pruebas / 699 aserciones.

### 4.3 Comandos reproducibles

```bash
# 1. Base local completa (comando destructivo; en la verificación real se usó migrate --seed --force)
php artisan migrate:fresh --seed

# 2. Suite PHPUnit (Unit + Feature)
php artisan test

# 3. Estilo PHP solo sobre archivos tocados por CUS-07
vendor/bin/pint --test app/Contracts/AutenticacionServiceInterface.php app/Contracts/UsuarioRepositoryInterface.php app/Exceptions/SensorNoDisponibleException.php app/Http/Concerns/RespuestasApi.php app/Http/Controllers/AutenticacionApiController.php app/Http/Controllers/AutenticacionController.php app/Http/Controllers/CercaniaController.php app/Http/Controllers/DisponibilidadController.php app/Http/Controllers/TelemetriaController.php app/Http/Controllers/TransporteController.php app/Http/Middleware/RoleMiddleware.php app/Http/Middleware/SecurityHeaders.php app/Http/Requests/BuscarSitiosCercanosRequest.php app/Http/Requests/CalcularCostoTransporteRequest.php app/Http/Requests/ConsultarDisponibilidadRequest.php app/Http/Requests/LoginRequest.php app/Http/Requests/RegisterRequest.php app/Http/Requests/VerificarOperatividadRequest.php app/Repositories/UsuarioRepository.php app/Services/AutenticacionService.php app/Models/User.php app/Providers/AppServiceProvider.php bootstrap/app.php config/auth.php config/sanctum.php database/factories/UserFactory.php database/migrations/2026_11_28_000000_add_role_to_users_table.php database/migrations/2026_11_28_165344_create_personal_access_tokens_table.php database/seeders/DatabaseSeeder.php routes/web.php routes/api.php tests/TestCase.php tests/Unit/AutenticacionServiceTest.php tests/Feature/AutenticacionFeatureTest.php tests/Feature/AutenticacionApiFeatureTest.php tests/Feature/CercaniaFeatureTest.php tests/Feature/DisponibilidadFeatureTest.php tests/Feature/SitioPatrimonialControllerTest.php tests/Feature/SitiosImagenesTest.php tests/Feature/TelemetriaFeatureTest.php tests/Feature/TransporteFeatureTest.php tests/Feature/ZonaHorariaSitiosTest.php

# 4. Assets
npm run build

# 5. Servidor y navegador (en otra terminal: php artisan serve)
npx cypress run
```

### 4.4 Última ejecución verificada

| Comando | Resultado exacto |
|---|---|
| `php artisan test` | `219 passed (699 assertions)`, duración `8.03s` |
| `npx cypress run` | `25/25` escenarios passing, duración `01:08`; `aforo_local.cy.js` 3/3, `autenticacion_local.cy.js` 5/5, `cercania_local.cy.js` 4/4, `disponibilidad_local.cy.js` 5/5, `telemetria_local.cy.js` 4/4, `transporte_local.cy.js` 4/4 |
| `npm run build` | OK — `vite v7.3.8`, 61 modules convertidos, `public/build/manifest.json` generado |
| `vendor/bin/pint --test` sobre archivos CUS-07 | `passed` |

Nota: `vendor/bin/pint --test` ejecutado sobre todo el repositorio no está limpio por 8 archivos preexistentes ajenos a CUS-07 (`app/Contracts/ResenaRepository.php`, `app/Contracts/SiteSensorInterface.php`, `app/Models/Resena.php`, `app/Services/AforoService.php`, `app/Services/ResenaService.php`, `app/Services/TransporteService.php`, `database/factories/ResenaFactory.php` y `database/migrations/2026_09_29_165349_create_resenas_table.php`). No se modificaron para mantener el alcance de esta historia.

**Resultado global:** CUS-07 añade 21 pruebas PHPUnit y 5 escenarios Cypress; tras integrar CUS-01/CUS-04 la suite queda en 219 pruebas PHPUnit y 25 escenarios Cypress sin regresiones.
