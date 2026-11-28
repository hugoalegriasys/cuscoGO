# Changelog

Registro de cambios notables del proyecto **cuscoGO**.
Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/).

## [Imágenes y catálogo] - 2026-11-28 - Unificación visual, patrimonio arqueológico y zona horaria

### 📢 Reporte de Cambios y Documentación de Implementación

#### 1. Archivos Creados / Modificados:
- `62d9f1d` (`fix(sitios): corrige zona horaria del catálogo a America/Lima`) -> Modificación - `.env.example` añade `APP_TIMEZONE=America/Lima`; `config/app.php` cambia `'timezone' => 'UTC'` por `env('APP_TIMEZONE', 'America/Lima')`; creación de `tests/Feature/ZonaHorariaSitiosTest.php` con 2 pruebas `Given / When / Then` para 17:00 UTC -> 12:00.
- `1698ae6` (`feat(sitios): unifica diseño y agrega patrimonio arqueológico con imágenes`) -> Creación / modificación - 30 archivos, 826 inserciones y 296 eliminaciones: `config/sitios_imagenes.php`, `database/seeders/DatabaseSeeder.php`, 16 fotografías en `public/images`, vistas unificadas de catálogo/formulario/disponibilidad/telemetría/transporte, `resources/views/sitios/partials/imagen.blade.php`, `tests/Feature/SitioPatrimonialControllerTest.php` y `tests/Feature/SitiosImagenesTest.php`.
- `f44408e` (`docs: documenta compilación de Vite y verificación de imágenes`) -> Modificación - `README.md`: `npm ci`, paso obligatorio `npm run build`, nota sobre `public/build` ignorado por Git y verificación de fotos versionadas en `public/images` desde `main`.
- `docs/GESTION_IMAGENES_Y_CATALOGO.md` -> Creación - documentación técnica del catálogo de 17 sitios, mapa de 16 imágenes por slug, fallback visual, zona horaria, contratos HTTP `200`/`422`/`503`, matriz `Given / When / Then` y evidencia QA.
- `docs/historias/CUS-03-disponibilidad.md`, `docs/historias/CUS-04-transporte.md`, `docs/historias/CUS-05-cercania.md` y `docs/historias/CUS-06-telemetria-iot.md` -> Actualización - resultados globales alineados con la ejecución actual: 171 pruebas PHPUnit y 17/17 escenarios Cypress.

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

**Resultado de la suite completa:** 171 pruebas PHPUnit passing / 502 aserciones y 17/17 escenarios Cypress passing; `npm run build` exitoso.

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
