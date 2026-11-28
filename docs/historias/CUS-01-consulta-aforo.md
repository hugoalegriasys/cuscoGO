# CUS-01 — Consulta de aforo en tiempo real

## 1. Ficha de la Historia de Usuario y resumen de la funcionalidad

| Campo | Detalle |
|---|---|
| Identificador | CUS-01 |
| Título | Consulta de aforo en tiempo real |
| Módulo | Aforo y monitoreo de sitios turísticos |
| Actor principal | Turista / visitante |
| Estado | Implementado (Web + API + pruebas unitarias, integración, HTTP y E2E) |

La auditoría previa de este archivo marcaba rutas, vista y spec Cypress como «pendientes de merge»; ese estado quedó superado al crear el trabajo directamente en `main`, sin fusionar `origin/feature/CUS-01-consulta-aforo`. Este archivo es la documentación oficial de la historia.

**Narración:** Como turista que visita Cusco, quiero consultar el nivel de aforo actual de un sitio turístico (**Bajo**, **Moderado** o **Alto**), para decidir si lo visito ahora o prefiero esperar y evitar aglomeraciones.

**Criterios de aceptación:**

- `SiteSensorInterface` expone exactamente `getCapacidad(string $sitioId): int` y `getOcupacion(string $sitioId): int`.
- El porcentaje se calcula como `($ocupacion / $capacidad) * 100` **después** de validar las entradas.
- `<= 50 %` → `Bajo`; `> 50 %` y `<= 80 %` → `Moderado`; `> 80 %` → `Alto`.
- Capacidad `<= 0`, ocupación `< 0` u ocupación `> capacidad` lanzan `\InvalidArgumentException` con los mensajes literales acordados.
- La lectura se obtiene de un adaptador inyectado por IoC: `SimulatedSiteSensor` por defecto o `HttpSiteSensor` con `SENSOR_DRIVER=http`.
- La exposición HTTP ofrece `GET /aforo` y `GET /api/sitios/{sitioId}/aforo` con nombres de ruta explícitos.
- Los archivos protegidos (`AforoService`, `tests/Unit/AforoServiceTest.php`, `tests/Feature/AforoModelTest.php`, `app/Models/Sitio.php`, `database/seeders/SitioSeeder.php`) y la ruta `/` permanecen sin cambios.

**Funcionalidad:**

- **Web:** `GET /aforo` renderiza un selector de sitios activos; el JavaScript de la vista llama a la API con `fetch` y muestra el nivel sin recargar la página.
- **API:** `GET /api/sitios/{sitioId}/aforo` responde `200` con el nivel calculado, `422` ante lecturas inválidas y `503` cuando el sensor no está disponible.
- **Dominio:** `AforoService` conserva las reglas `50/80` y las tres validaciones defensivas; no conoce HTTP ni base de datos.

## 2. Arquitectura implementada: rutas y archivos por capa

### Rutas

| Método | URL | Nombre | Controlador / acción | Middleware |
|---|---|---|---|---|
| GET | `/aforo` | `aforo.index` | `AforoVistaController@index` | `web` |
| GET | `/api/sitios/{sitioId}/aforo` | `api.sitios.aforo` | `Api\SitioAforoController@show` | `api` |

No hay autenticación ni autorización en estas rutas. No hay FormRequest de aforo: la validación es de dominio (`InvalidArgumentException`) y el controlador API la traduce a código HTTP.

### Archivos por capa

- **Configuración:** `config/services.php` (bloque `services.aforo_sensor` con `driver` y `base_url`).
- **Contrato:** `app/Contracts/SiteSensorInterface.php` (sin cambios; `getCapacidad()` y `getOcupacion()`).
- **Adaptadores:** `app/Services/SimulatedSiteSensor.php` y `app/Services/HttpSiteSensor.php` (creados).
- **Proveedor / IoC:** `app/Providers/AppServiceProvider.php` (binding de `SiteSensorInterface`; conserva los de CUS-03/05/06).
- **HTTP:** `app/Http/Controllers/AforoVistaController.php` y `app/Http/Controllers/Api/SitioAforoController.php` (creados).
- **Rutas:** `routes/web.php` y `routes/api.php` (modificados).
- **Persistencia:** `app/Models/Sitio.php` y `database/seeders/SitioSeeder.php` (sin cambios).
- **Vista:** `resources/views/aforo/index.blade.php` (creada).
- **Pruebas:** `tests/Feature/ConsultarAforoIntegracionTest.php` y `tests/Feature/AforoPantallaTest.php` (creadas).
- **E2E:** `cypress/e2e/aforo_local.cy.js` (creado).
- **Documentación:** este archivo.

### Diagrama de dependencias

```
GET /aforo ──► AforoVistaController ──► Sitio (activos) ──► Blade + fetch

GET /api/sitios/{sitioId}/aforo
        │
        ▼
SitioAforoController ──► AforoService ──► SiteSensorInterface
        │                     │                 ├─ SimulatedSiteSensor
        │                     │                 └─ HttpSiteSensor ──► /sensores/{sitioId}/lectura
        └── 200 / 422 / 503 ──┘
```

`AppServiceProvider::register()` registra el binding de CUS-01 sin reemplazar los existentes:

```php
$this->app->bind(SiteSensorInterface::class, function () {
    return config('services.aforo_sensor.driver') === 'http'
        ? $this->app->make(HttpSiteSensor::class)
        : $this->app->make(SimulatedSiteSensor::class);
});
```

## 3. Entradas, validaciones y mensajes de error exactos

Web y API comparten las reglas de dominio: la forma del payload se valida en `HttpSiteSensor` y los valores de negocio en `AforoService`.

### Reglas de negocio vigentes

| Porcentaje calculado | Nivel devuelto |
|---|---|
| `<= 50 %` | `Bajo` |
| `> 50 %` y `<= 80 %` | `Moderado` |
| `> 80 %` | `Alto` |

### Errores de negocio

| Situación | Entrada | Mensaje exacto | HTTP |
|---|---|---|---|
| Capacidad no positiva | capacidad `0`, ocupación `10` | `Error: La capacidad máxima debe ser mayor a cero.` | `422` |
| Ocupación negativa | capacidad `100`, ocupación `-5` | `Error: La ocupación no puede ser negativa.` | `422` |
| Ocupación por encima de la capacidad | capacidad `100`, ocupación `120` | `Error: La ocupación supera la capacidad máxima.` | `422` |
| Sensor no disponible | HTTP 500, `ConnectionException` o payload sin enteros válidos | `Sensor no disponible.` (`RuntimeException`) | `503` |
| Sitio no seleccionado (cliente) | `<select>` vacío | `Selecciona un sitio para consultar el aforo.` | No aplica |

`HttpSiteSensor` valida solo el tipo del payload, no su rango: `120`, `-5` y capacidad `0` deben llegar a `AforoService` para producir `422`. Acepta enteros y cadenas con signo (`"85"`, `"+85"`, `"-5"`).

Ejemplo de error de negocio API:

```json
{
  "mensaje": "Error: La ocupación supera la capacidad máxima."
}
```

## 4. Lógica de negocio y respuestas del sistema

### Reglas en `AforoService`

1. Valida capacidad `> 0`, ocupación `>= 0` y ocupación `<= capacidad` antes de dividir.
2. Calcula `($ocupacion / $capacidad) * 100`.
3. Clasifica con los límites inclusivos `50` y `80`: `Bajo`, `Moderado` o `Alto`.
4. No conoce HTTP, caché ni base de datos; recibe el sensor por inyección.

### Adaptador `HttpSiteSensor`

- Usa `Http::baseUrl(config('services.aforo_sensor.base_url'))->acceptJson()->timeout(3)->retry(2, 200, throw: false)`.
- Solicita `GET /sensores/{sitioId}/lectura` y espera `{ "capacidad": int, "ocupacion": int }`.
- Guarda la lectura en un array por instancia: `AforoService` pide capacidad y ocupación, pero solo se envía **una** petición HTTP.
- Un slug vacío, un HTTP distinto de 2xx o un payload incompleto se traducen a `RuntimeException('Sensor no disponible.')`.

### Especificación del endpoint REST

`GET /api/sitios/{sitioId}/aforo` — contenedor: segmento de URL con el slug del sitio — sin autenticación.

**Respuesta `200 OK`:**

```json
{
  "sitio_id": "machu-picchu",
  "nivel_aforo": "Alto"
}
```

**Respuesta `503 Service Unavailable`:**

```json
{
  "mensaje": "Sensor no disponible."
}
```

### Visualización en la vista Blade

- El `<select>` usa el `slug` del sitio como `value` porque la API espera `/api/sitios/{slug}/aforo`.
- `aria-live="polite"` anuncia la validación y el resultado sin recargar.
- El contenedor del resultado permanece `hidden` hasta que `fetch` responde `200`.
- Los textos se escriben con `textContent` para no inyectar HTML procedente de la respuesta JSON.

## 5. Datos sembrados y selectores de prueba

### Lecturas del sensor simulado

| Sitio | Capacidad | Ocupación | Porcentaje | Nivel |
|---|---:|---:|---:|---|
| `plaza-de-armas` | 100 | 30 | 30 % | `Bajo` |
| `qorikancha` | 100 | 65 | 65 % | `Moderado` |
| `sacsayhuaman` | 100 | 90 | 90 % | `Alto` |
| `machu-picchu` | 100 | 85 | 85 % | `Alto` |
| `ollantaytambo` | 100 | 50 | 50 % | `Bajo` (frontera inclusiva) |
| Cualquier otro slug | 100 | 45 | 45 % | `Bajo` |

### Atributos `data-cy` expuestos

| Elemento | Atributo |
|---|---|
| Formulario | `aforo-form` |
| Selector de sitio | `aforo-sitio-select` |
| Botón «Consultar aforo» | `aforo-consultar-btn` |
| Región `aria-live` | `aforo-estado` |
| Contenedor del resultado | `aforo-resultado` |
| Badge de nivel | `aforo-nivel` |
| Texto del sitio consultado | `aforo-detalle` |

### Matriz PU-01 a PU-09

Los nueve casos se ejecutan en las dos suites protegidas: con Mockery directo y resolviendo `AforoService` desde el contenedor IoC.

| ID | Entrada | Resultado esperado |
|---|---|---|
| PU-01 | `100 / 30` | `Bajo` |
| PU-02 | `100 / 50` | `Bajo` (límite inclusivo) |
| PU-03 | `100 / 60` | `Moderado` |
| PU-04 | `100 / 80` | `Moderado` (límite inclusivo) |
| PU-05 | `100 / 90` | `Alto` |
| PU-06 | `100 / 100` | `Alto`, sin excepción |
| PU-07 | `100 / 120` | `Error: La ocupación supera la capacidad máxima.` |
| PU-08 | `100 / -5` | `Error: La ocupación no puede ser negativa.` |
| PU-09 | `0 / 10` | `Error: La capacidad máxima debe ser mayor a cero.` |

## 6. Tipos de pruebas y escenarios verificados

Todas las pruebas nuevas están comentadas con `Given / When / Then` en español.

| Tipo de prueba | Archivo | Cantidad | Estado | Alcance |
|---|---|---:|---|---|
| Unitaria (protegida) | `tests/Unit/AforoServiceTest.php` | 9 | Verde | Mockery sobre `SiteSensorInterface`, reglas `50/80` y mensajes exactos. |
| Integración IoC (protegida) | `tests/Feature/AforoModelTest.php` | 9 | Verde | `$this->app->make(AforoService::class)` con mock inyectado. |
| Integración HTTP | `tests/Feature/ConsultarAforoIntegracionTest.php` | 10 | Verde | `Http::fake()`, límites `50/80/90`, `422`, `503`, endpoint y caché. |
| Render de pantalla | `tests/Feature/AforoPantallaTest.php` | 1 | Verde | `GET /aforo`, siete `data-cy` y opción `machu-picchu`. |
| Aceptación / E2E | `cypress/e2e/aforo_local.cy.js` | 3 | Verde | Carga inicial, validación sin sitio y consulta `machu-picchu` → `Alto`. |
| Calidad estática | Pint sobre archivos CUS-01 | N/A | Verde | `result: passed`; el full repo conserva deuda preexistente en archivos protegidos. |

Comandos de verificación:

```bash
php artisan db:seed --class=SitioSeeder --force
SENSOR_DRIVER=simulated php artisan serve --host=127.0.0.1 --port=8000
php artisan test
npx cypress run
.\vendor\bin\pint.bat --test <archivos CUS-01>
```

Resultado verificado en `main`:

```text
$ php artisan test
Tests:    182 passed (534 assertions)

$ npx cypress run
All specs passed!  20 tests, 20 passing, 0 failing
# aforo_local.cy.js: 3 passing

$ .\vendor\bin\pint.bat --test <archivos CUS-01>
result: passed
```

## 7. Casos de prueba funcionales para QA / Jira

| ID | Título | Resultado esperado | Evidencia |
|---|---|---|---|
| CP-CUSCOGO-001 | Nivel Bajo con ocupación del 30 % (PU-01) | `Bajo` en Unit e IoC | Verde — 2026-11-28 |
| CP-CUSCOGO-002 | Frontera inclusiva del 50 % (PU-02) | `Bajo`, no `Moderado` | Verde — 2026-11-28 |
| CP-CUSCOGO-003 | Nivel Moderado con ocupación del 60 % (PU-03) | `Moderado` en Unit e IoC | Verde — 2026-11-28 |
| CP-CUSCOGO-004 | Frontera inclusiva del 80 % (PU-04) | `Moderado`, no `Alto` | Verde — 2026-11-28 |
| CP-CUSCOGO-005 | Nivel Alto con 90 % y 100 % (PU-05/PU-06) | `Alto` en los cuatro escenarios | Verde — 2026-11-28 |
| CP-CUSCOGO-006 | Validaciones defensivas (PU-07/08/09) | Los tres mensajes literales | Verde — 2026-11-28 |
| CP-CUSCOGO-007 | Consulta HTTP del aforo | `200` en `50/80/90`; `422` en `120`, `-5` y capacidad `0`; `503` ante sensor caído | Verde — `ConsultarAforoIntegracionTest` |
| CP-CUSCOGO-008 | Pantalla web y selectores para Cypress | `/aforo` renderiza y `machu-picchu` muestra `Alto` | Verde — `AforoPantallaTest` + `aforo_local.cy.js` |
