# Changelog

Registro de cambios notables del proyecto **cuscoGO**.
Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/).

## [CUS-07] - 2026-11-28 - Autenticación, Registro y Control de Acceso por Roles (Web + API con Sanctum)

### 📢 Reporte de Cambios y Documentación de Implementación

#### 1. Archivos Creados / Modificados:
- `app/Contracts/AutenticacionServiceInterface.php` -> Creación - Contrato de registro, login, verificación de credenciales, sesión y usuario autenticado.
- `app/Contracts/UsuarioRepositoryInterface.php` -> Creación - Contrato de creación y búsqueda de usuarios por correo.
- `app/Services/AutenticacionService.php` -> Creación - Registro que fuerza `turista`, normalización de correo, verificación de hash y gestión de guardia.
- `app/Repositories/UsuarioRepository.php` -> Creación - Repositorio Eloquent de usuarios.
- `app/Http/Concerns/RespuestasApi.php` -> Creación - Envelope `{exitoso, mensaje, datos}` / `{exitoso, mensaje, errores}` con claves legadas.
- `app/Http/Requests/LoginRequest.php` -> Creación - Validación web/API de `email`, `password` y `remember`, con 422 en JSON.
- `app/Http/Requests/RegisterRequest.php` -> Creación - Validación de registro con `role => prohibited` y mensaje anti-escalada.
- `app/Http/Controllers/AutenticacionController.php` -> Creación - Login, registro, logout web y redirección por rol.
- `app/Http/Controllers/AutenticacionApiController.php` -> Creación - Registro, login, `/api/me` y logout con tokens Sanctum.
- `app/Http/Middleware/RoleMiddleware.php` -> Creación - Alias `role` con 401/403 para API y redirección/abort para Web.
- `app/Http/Middleware/SecurityHeaders.php` -> Creación - CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy` y eliminación de `X-Powered-By`.
- `config/sanctum.php` -> Creación - Configuración publicada de Sanctum.
- `database/migrations/2026_11_28_000000_add_role_to_users_table.php` -> Creación - Columna `role` con default `turista` e índice `users_role_index`.
- `database/migrations/2026_11_28_165344_create_personal_access_tokens_table.php` -> Creación - Tabla de tokens personales de Sanctum.
- `resources/views/auth/login.blade.php` -> Creación - Formulario CSRF con selectores `data-cy`.
- `resources/views/auth/register.blade.php` -> Creación - Formulario CSRF sin campo de rol y con selectores `data-cy`.
- `composer.json` / `composer.lock` -> Modificación - Dependencia `laravel/sanctum: ^4.0`.
- `config/auth.php` -> Modificación - Guardia `api` con driver `sanctum`.
- `app/Models/User.php` -> Modificación - Constantes de rol, `esAdmin()`, `esTurista()` y cast `password => hashed`.
- `app/Providers/AppServiceProvider.php` -> Modificación - Bindings de autenticación, sensores/repositorio de reseñas y limiters `login`/`register` a 5 por minuto.
- `bootstrap/app.php` -> Modificación - Middlewares globales de seguridad, alias `role` y render 401/403 con envelope.
- `routes/web.php` -> Modificación - Rutas `guest`, `auth`, grupos por rol, binding condicional de `{sitio}` y rutas públicas CUS-01/CUS-04.
- `routes/api.php` -> Modificación - Rutas públicas de auth, grupos `auth:sanctum` + `role` y endpoint público de aforo CUS-01.
- `database/factories/UserFactory.php` -> Modificación - Rol `turista` por defecto y estado `admin()`.
- `database/seeders/DatabaseSeeder.php` -> Modificación - Usuarios demo env-only en `local`/`testing`, conservando catálogo y tarifas.
- `.env.example` -> Modificación - Variables `SEED_ADMIN_*` y `SEED_TURISTA_*`.
- `README.md` -> Modificación - Alcance CUS-01..CUS-07, contrato de acceso, compilación Vite, imágenes versionadas y corrección a Laravel 12.
- `resources/views/layouts/app.blade.php` y 4 vistas con header propio -> Modificación - Navegación por rol y botón `data-cy="logout-button"`.
- `app/Exceptions/SensorNoDisponibleException.php`, 4 controladores y 4 `FormRequest` existentes -> Modificación - Respuestas JSON migradas al envelope común conservando claves legadas.
- `cypress.config.js`, `cypress/support/e2e.js`, 5 specs E2E -> Creación/Modificación - Comandos `cy.login*()` con `cy.session()` y cobertura 25/25 junto con el spec de aforo CUS-01.
- `tests/TestCase.php`, 3 suites nuevas y 7 suites Feature existentes -> Creación/Modificación - 21 pruebas nuevas y adaptación de regresión con `actingAs` + guardia Sanctum.
- `docs/historias/CUS-07-autenticacion.md` -> Creación - Documentación completa de la historia y sus pruebas.

#### 2. Resumen de Decisiones Técnicas y Arquitectura:
- La autenticación web y API comparten `AutenticacionServiceInterface`; la web usa la guardia `web` y la API usa tokens Sanctum.
- El registro nunca acepta un rol del cliente: `RegisterRequest` lo rechaza con `prohibited` y el servicio fuerza `User::ROL_TURISTA` como segunda defensa.
- `RoleMiddleware` devuelve `401` sin usuario y `403` con rol incorrecto; en Web redirige a `login` o aborta con `Acceso denegado.`.
- Las respuestas nuevas usan `{exitoso, mensaje, datos}` / `{exitoso, mensaje, errores}` y mantienen claves antiguas para no romper clientes previos.
- Los limiters `login` (IP + correo) y `register` (IP) previenen fuerza bruta; Cypress usa `cy.session()` para no agotarlos.
- Las credenciales demo se leen de `SEED_*` y solo se siembran en `local`/`testing`.
- Las cabeceras de CUS-04 y CUS-07 se unifican con la política más estricta: `X-Frame-Options: DENY` y `frame-ancestors 'none'`.
- La documentación detallada está en `docs/historias/CUS-07-autenticacion.md`.

#### 3. Cambios en Base de Datos:
- *Tabla:* `users` → columna `role` VARCHAR(20) NOT NULL DEFAULT `turista`, con índice `users_role_index`.
- *Tabla:* `personal_access_tokens` → id, morphs `tokenable`, `name`, `token` único, `abilities`, `last_used_at`, `expires_at` indexado y timestamps.
- *Seeder:* crea `admin@cuscogo.test` y `turista@cuscogo.test` solo en `local`/`testing`, con contraseñas hasheadas.

#### 4. Comandos de Verificación para el Desarrollador:
```bash
php artisan migrate:fresh --seed
php artisan test
vendor/bin/pint --test app/Contracts/AutenticacionServiceInterface.php app/Contracts/UsuarioRepositoryInterface.php app/Exceptions/SensorNoDisponibleException.php app/Http/Concerns/RespuestasApi.php app/Http/Controllers/AutenticacionApiController.php app/Http/Controllers/AutenticacionController.php app/Http/Controllers/CercaniaController.php app/Http/Controllers/DisponibilidadController.php app/Http/Controllers/TelemetriaController.php app/Http/Controllers/TransporteController.php app/Http/Middleware/CabecerasSeguridad.php app/Http/Middleware/RoleMiddleware.php app/Http/Middleware/SecurityHeaders.php app/Http/Requests/BuscarSitiosCercanosRequest.php app/Http/Requests/CalcularCostoTransporteRequest.php app/Http/Requests/ConsultarDisponibilidadRequest.php app/Http/Requests/LoginRequest.php app/Http/Requests/RegisterRequest.php app/Http/Requests/VerificarOperatividadRequest.php app/Repositories/UsuarioRepository.php app/Services/AutenticacionService.php app/Models/User.php app/Providers/AppServiceProvider.php bootstrap/app.php config/auth.php config/sanctum.php database/factories/UserFactory.php database/migrations/2026_11_28_000000_add_role_to_users_table.php database/migrations/2026_11_28_165344_create_personal_access_tokens_table.php database/seeders/DatabaseSeeder.php routes/web.php routes/api.php tests/TestCase.php tests/Unit/AutenticacionServiceTest.php tests/Feature/AutenticacionFeatureTest.php tests/Feature/AutenticacionApiFeatureTest.php tests/Feature/CabecerasSeguridadTest.php tests/Feature/CercaniaFeatureTest.php tests/Feature/DisponibilidadFeatureTest.php tests/Feature/SitioPatrimonialControllerTest.php tests/Feature/SitiosImagenesTest.php tests/Feature/TelemetriaFeatureTest.php tests/Feature/TransporteFeatureTest.php tests/Feature/ZonaHorariaSitiosTest.php
npm run build
php artisan serve
npx cypress run
```

**Resultado de la suite completa tras la integración:** 219 pruebas exitosas / 699 aserciones (Unit + Feature); Cypress: 25/25 escenarios E2E (incluye `aforo_local.cy.js` de CUS-01). `npm run build` y Pint dirigido a archivos CUS-07: OK.

## [CUS-01 y CUS-04 seguridad] - 2026-11-28 - Auditoría de aforo y cabeceras de seguridad

### 📢 Reporte de Cambios y Documentación de Implementación

#### 1. Archivos Creados / Modificados:
- `3968a8a` (`feat(CUS-01): integra API, pantalla y pruebas de aforo`) -> Creación / modificación - `app/Http/Controllers/AforoVistaController.php`, `app/Http/Controllers/Api/SitioAforoController.php`, contrato/servicio de aforo, vista `aforo.blade.php`, rutas Web/API y pruebas de integración.
- `84ecdbe` (`test(CUS-04): agrega pruebas de seguridad CS-01 y CS-02 en reseñas y actualiza dependencias vulnerables`) -> Creación / modificación - `tests/Feature/CabecerasSeguridadTest.php`, `composer.json` y `composer.lock`.
- `b610e63` (`fix(CUS-04): agrega cabeceras de seguridad y oculta la version de PHP`) -> Creación - `app/Http/Middleware/CabecerasSeguridad.php` y su registro global en `bootstrap/app.php`.
- `95c2b20` (`docs(CUS-01): unifica documentación de la historia`) -> Modificación - `docs/historias/CUS-01-consulta-aforo.md`.
- `df9e130` (`merge: integra main actualizado en la rama de seguridad`) -> Integración - conserva catálogo, imágenes, zona horaria y cambios de seguridad.

#### 2. Resumen de Decisiones Técnicas y Arquitectura:
- La consulta de aforo es pública y calcula niveles `Bajo`/`Moderado`/`Alto` con validación defensiva de capacidad máxima.
- El middleware `CabecerasSeguridad` aplica CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` y elimina `X-Powered-By` en todas las respuestas.
- Al integrar CUS-07 se conservaron las rutas públicas de aforo y reseñas, y se alineó `SecurityHeaders` con la misma política de frames.

#### 3. Cambios en Base de Datos:
- Sin migraciones nuevas en estos commits.

#### 4. Comandos de Verificación para el Desarrollador:
```bash
php artisan test --filter=CabecerasSeguridadTest
php artisan test --filter=ConsultarAforoIntegracionTest
```

**Resultado de la suite completa en su rama:** 171 pruebas PHPUnit passing / 502 aserciones y 17/17 escenarios Cypress passing.

## [Imágenes y catálogo] - 2026-11-28 - Unificación visual, patrimonio arqueológico y zona horaria

### 📢 Reporte de Cambios y Documentación de Implementación

#### 1. Archivos Creados / Modificados:
- `62d9f1d` (`fix(sitios): corrige zona horaria del catálogo a America/Lima`) -> Modificación - `.env.example` añade `APP_TIMEZONE=America/Lima`; `config/app.php` cambia `'timezone' => 'UTC'` por `env('APP_TIMEZONE', 'America/Lima')`; creación de `tests/Feature/ZonaHorariaSitiosTest.php` con 2 pruebas `Given / When / Then` para 17:00 UTC -> 12:00.
- `1698ae6` (`feat(sitios): unifica diseño y agrega patrimonio arqueológico con imágenes`) -> Creación / modificación - 30 archivos, 826 inserciones y 296 eliminaciones: `config/sitios_imagenes.php`, `database/seeders/DatabaseSeeder.php`, 16 fotografías en `public/images`, vistas unificadas de catálogo/formulario/disponibilidad/telemetría/transporte, `resources/views/sitios/partials/imagen.blade.php`, `tests/Feature/SitioPatrimonialControllerTest.php` y `tests/Feature/SitiosImagenesTest.php`.
- `f44408e` (`docs: documenta compilación de Vite y verificación de imágenes`) -> Modificación - `README.md`: `npm ci`, paso obligatorio `npm run build`, nota sobre `public/build` ignorado por Git y verificación de fotos versionadas en `public/images` desde `main`.
- `docs/GESTION_IMAGENES_Y_CATALOGO.md` -> Creación - documentación técnica del catálogo de 17 sitios, mapa de 16 imágenes por slug, fallback visual, zona horaria, contratos HTTP `200`/`422`/`503`, matriz `Given / When / Then` y evidencia QA.
- `docs/historias/CUS-03-disponibilidad.md`, `docs/historias/CUS-04-transporte.md`, `docs/historias/CUS-05-cercania.md` y `docs/historias/CUS-06-telemetria-iot.md` -> Actualización - resultados globales alineados con la ejecución de esa rama: 171 pruebas PHPUnit y 17/17 escenarios Cypress.

#### 2. Resumen de Decisiones Técnicas y Arquitectura:
- El catálogo usa `America/Lima` por defecto para que «Consultado a las» y los relojes coincidan con la hora local del Cusco.
- Las fotografías se resuelven por `Str::slug($sitio->nombre)` contra `sitios_imagenes.imagenes`; si no hay entrada o falla la carga, se conserva el degradado institucional y el ícono `account_balance`.
- El catálogo siembra 17 sitios reales del Cusco (12 arqueológicos y 5 museos) con `updateOrCreate` por `nombre`; el mapa de imágenes cubre 16 de esos sitios y deja `Museo Nacional de Arqueología` sin foto para verificar el fallback.
- `sitios_patrimoniales`, `sitios` y las factories de pruebas son conjuntos distintos: por eso el catálogo ve 17 sitios, la disponibilidad/telemetría ve 6 sitios operativos y cada prueba crea solo el subconjunto que necesita.
- La vista de disponibilidad prepara el mismo mapa imagen/sitio y muestra la vista previa al seleccionar un sitio; el mapa se serializa con `@json($imagenesPorOpcion)` y se indexa por `id`.
- El layout usa tipografía editorial Manrope/Newsreader, paleta crema/verde y assets Vite/Tailwind; por eso `public/build` debe compilarse localmente mientras `public/images` sí está versionado.
- Las pruebas nuevas y existentes siguen el estilo `Given / When / Then` en comentarios y docblocks.

#### 3. Cambios en Base de Datos:
- Sin migraciones nuevas en estos commits.
- `database/seeders/DatabaseSeeder.php` amplía el catálogo a 17 sitios patrimoniales y mantiene `updateOrCreate` por `nombre` para no duplicar ni borrar registros previos.
- `database/seeders/SitioSeeder.php` conserva 6 sitios operativos con `sensor_id`, coordenadas cuando aplica, lecturas históricas y horarios semanales.

#### 4. Comandos de Verificación para el Desarrollador:
```bash
npm ci
npm run build
php artisan migrate:fresh --seed
php artisan test
php artisan serve
npx cypress run
```

**Resultado de la suite completa en su rama:** 171 pruebas PHPUnit passing / 502 aserciones y 17/17 escenarios Cypress passing; `npm run build` exitoso.

## [CUS-03] - 2026-11-10 - Evaluación de Estado de Operatividad

### 📢 Reporte de Cambios y Documentación de Implementación

#### 1. Archivos Creados / Modificados:
- `database/migrations/2026_11_10_000001_create_sitios_patrimoniales_table.php` -> Creación - Tabla `sitios_patrimoniales` con columnas TIME, UNIQUE, CHECK (MySQL 8) y soft deletes.
- `app/Models/SitioPatrimonial.php` -> Creación - Modelo con fillable, casts explícitos, mutators validadores de hora (HH:MM) y normalización al leer desde BD.
- `database/factories/SitioPatrimonialFactory.php` -> Creación - Factory con estados `inactivo()` y `horarioExtendido()`.
- `database/seeders/DatabaseSeeder.php` -> Modificación - Siembra idempotente de 4 sitios patrimoniales reales del Cusco.
- `app/DTOs/EstadoOperatividadDTO.php` -> Creación - DTO `final readonly` inmutable con `toArray()` para respuestas JSON.
- `app/Contracts/DisponibilidadServiceInterface.php` -> Modificación - Se añadieron `verificarSitioAbierto()` y `evaluarEstadoOperatividad()`.
- `app/Services/DisponibilidadService.php` -> Modificación - Métodos orientados al sitio patrimonial + `declare(strict_types=1)`, delegando en la lógica pura existente.
- `app/Http/Requests/SitioPatrimonialRequest.php` -> Creación - Validación CRUD con `date_format:H:i` + `after:hora_apertura`, regla unique con ignore en update y mensajes en español.
- `app/Http/Requests/VerificarOperatividadRequest.php` -> Creación - Hora de consulta opcional; `failedValidation` sobrescrito con envolvente JSON estandarizada (422).
- `app/Http/Controllers/SitioPatrimonialController.php` -> Creación - CRUD RESTful con inyección del contrato + endpoint AJAX `verificar` con captura tipada de `InvalidArgumentException`.
- `routes/web.php` -> Modificación - `Route::model('sitio', ...)` + resource RESTful + POST `sitios/{sitio}/verificar`.
- `resources/views/layouts/app.blade.php` -> Creación - Layout responsive con alertas flash auto-ocultables (Tailwind/Alpine por CDN).
- `resources/views/sitios/index.blade.php` -> Creación - Tarjetas con insignia de estado evaluada en servidor y estado vacío.
- `resources/views/sitios/create.blade.php` -> Creación - Vista de registro de sitio.
- `resources/views/sitios/edit.blade.php` -> Creación - Vista de edición de sitio.
- `resources/views/sitios/partials/form.blade.php` -> Creación - Formulario compartido con validación visual (`@error`), inputs `type="time"` y estado de carga.
- `resources/views/sitios/partials/verificar.blade.php` -> Creación - Widget Alpine.js (fetch AJAX, spinner, insignias por estado, manejo de errores).
- `resources/views/sitios/show.blade.php` -> Creación - Detalle del sitio con evaluación de operatividad.
- `resources/views/welcome.blade.php` -> Modificación - Enlace de navegación hacia el listado de sitios patrimoniales.
- `tests/Unit/EstadoOperatividadSitioServiceTest.php` -> Creación - 14 pruebas unitarias de los métodos de sitio (modelos en memoria, sin BD).
- `tests/Feature/SitioPatrimonialControllerTest.php` -> Creación - 22 pruebas de integración del flujo HTTP/BD/vista.
- `tests/Unit/DisponibilidadServiceTest.php` -> Existente - Cubre el 100% de la Matriz de Pruebas Unitarias de CUS-03 (9 casos, sin cambios).

#### 2. Resumen de Decisiones Técnicas y Arquitectura:
- La lógica pura de CUS-03 ya existía en `DisponibilidadService` (métodos `estaOperativo`/`esHorarioValido`); se extendió sin romper la API, manteniendo el patrón Contrato -> Implementación con binding IoC existente en `AppServiceProvider`.
- Estados posibles del sitio: `abierto` / `cerrado` / `inactivo`; un sitio desactivado administrativamente jamás se reporta como abierto (regla de negocio).
- Triple defensa del horario de atención: mutator del modelo, FormRequest (`after:hora_apertura`) y CHECK de BD; ante datos corruptos el servicio lanza `InvalidArgumentException` y el controlador responde 422 con envolvente `{exitoso, mensaje, errores}`.
- El endpoint AJAX acepta `hora_consulta` opcional; vacío evalúa con la hora actual del sistema (`Carbon::now()`).
- UI usa Tailwind/Alpine por CDN dado que el proyecto no tiene assets compilados (`npm run build` no ejecutado).
- `Route::model('sitio', ...)` resuelve el binding del parámetro de ruta al modelo `SitioPatrimonial`.

#### 3. Cambios en Base de Datos:
- *Tabla:* `sitios_patrimoniales` (id, nombre VARCHAR(150), direccion VARCHAR(255), descripcion TEXT NULL, hora_apertura TIME, hora_cierre TIME, activo TINYINT(1) DEFAULT 1, timestamps, deleted_at).
- *Constraints / Índices:* `uq_sitios_patrimoniales_nombre` (UNIQUE en nombre); `chk_sitios_patrimoniales_horario` (hora_apertura < hora_cierre) y `chk_sitios_patrimoniales_activo` (activo IN (0,1)) aplicados en MySQL 8 (SQLite de pruebas no soporta `ADD CONSTRAINT`; la coherencia queda garantizada por validación y servicio).

#### 4. Comandos de Verificación para el Desarrollador:
```bash
# Aplicar migración y datos de ejemplo
php artisan migrate
php artisan db:seed

# Suites de pruebas del caso de uso
php artisan test --filter=EstadoOperatividadSitioServiceTest
php artisan test --filter=SitioPatrimonialControllerTest
php artisan test --filter=DisponibilidadServiceTest   # Matriz de pruebas original

# Verificación manual en el navegador
php artisan serve   # http://127.0.0.1:8000/sitios
```

**Resultado de la suite completa:** 92 pruebas exitosas / 183 aserciones (Unit + Feature).
