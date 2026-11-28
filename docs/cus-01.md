# CUS-01 — Consulta de aforo en tiempo real

**Estado final: INTEGRADO Y APROBADO EN `main` (2026-11-28).**

La historia quedó completa mediante creación directa sobre `main`, sin fusionar `origin/feature/CUS-01-consulta-aforo`. Por tanto, el trabajo de CUS-03 a CUS-06 se conservó intacto, al igual que la ruta `/`, el modelo `Sitio`, `SitioSeeder`, `AforoService` y sus pruebas unitarias/IoC.

## Alcance integrado

| Capa | Archivo | Resultado |
|---|---|---|
| Configuración | `config/services.php` | `services.aforo_sensor.driver` (`SENSOR_DRIVER`, por defecto `simulated`) y `services.aforo_sensor.base_url` (`SENSOR_URL` → `IOT_SENSOR_BASE_URL` → `https://iot.cuscogo.local/api`). |
| Adaptadores | `app/Services/SimulatedSiteSensor.php` | Lecturas deterministas: `plaza-de-armas 100/30`, `qorikancha 100/65`, `sacsayhuaman 100/90`, `machu-picchu 100/85`, `ollantaytambo 100/50`; resto `100/45`. |
| Adaptadores | `app/Services/HttpSiteSensor.php` | `GET /sensores/{sitioId}/lectura` con `baseUrl`, `acceptJson`, `timeout(3)`, `retry(2, 200, throw: false)`, caché en memoria por petición y `RuntimeException('Sensor no disponible.')`. |
| IoC | `app/Providers/AppServiceProvider.php` | `SiteSensorInterface` → `HttpSiteSensor` si el driver es `http`; si no, `SimulatedSiteSensor`. Bindings previos de CUS-03/05/06 conservados. |
| Web | `routes/web.php` + `app/Http/Controllers/AforoVistaController.php` | `GET /aforo` (`aforo.index`) lista sitios activos ordenados por nombre. |
| API | `routes/api.php` + `app/Http/Controllers/Api/SitioAforoController.php` | `GET /api/sitios/{sitioId}/aforo` (`api.sitios.aforo`) responde `200`, `422` o `503`. |
| Vista | `resources/views/aforo/index.blade.php` | Identidad cuscoGO (`#FAF6F0`, verde bosque `#0F3D2E`, Newsreader + Manrope), selector de sitios activos, `fetch` y los siete `data-cy` acordados. |
| Pruebas | `tests/Feature/ConsultarAforoIntegracionTest.php` | 10 pruebas HTTP con `Http::fake()`: límites `50/80/90`, mensajes exactos de `422`, `503` por HTTP 500, `ConnectionException` y payload inválido, endpoint y caché. |
| Pruebas | `tests/Feature/AforoPantallaTest.php` | Render `200` de `/aforo` con todos los `data-cy` y la opción `machu-picchu`. |
| E2E | `cypress/e2e/aforo_local.cy.js` | Carga inicial, validación sin sitio y consulta de `machu-picchu` con badge `Alto`. |

## Contrato HTTP

```json
{ "sitio_id": "machu-picchu", "nivel_aforo": "Alto" }
```

| Situación | Código | Cuerpo |
|---|---:|---|
| Lectura válida | 200 | `{ "sitio_id": "...", "nivel_aforo": "Bajo|Moderado|Alto" }` |
| `InvalidArgumentException` | 422 | `{ "mensaje": "<mensaje literal>" }` |
| `RuntimeException` del sensor | 503 | `{ "mensaje": "Sensor no disponible." }` |

Se conservan las reglas vigentes: `<= 50 %` → `Bajo`, `> 50 %` y `<= 80 %` → `Moderado`, `> 80 %` → `Alto`, con los tres mensajes literales originales de `\InvalidArgumentException`.

## Verificación en `main`

| Caso | Estado | Evidencia |
|---|---|---|
| CP-CUSCOGO-007 — Consulta HTTP del aforo | **VERDE** | `ConsultarAforoIntegracionTest`: `200` en `50/80/90`, `422` para `120`, `-5` y capacidad `0` con mensaje exacto, `503` para sensor no disponible. |
| CP-CUSCOGO-008 — Pantalla web y selectores para Cypress | **VERDE** | `AforoPantallaTest` + `aforo_local.cy.js`: `/aforo` renderiza y el flujo `machu-picchu` muestra `Alto`. |

```text
$ php artisan test
Tests:    182 passed (534 assertions)

$ npx cypress run
All specs passed!  20 tests, 20 passing, 0 failing
# aforo_local.cy.js: 3 passing

$ .\vendor\bin\pint.bat <archivos CUS-01>
result: fixed (solo AppServiceProvider y SitioAforoController)
```

La documentación de auditoría previa (`docs/historias/CUS-01-consulta-aforo.md`) queda como registro del análisis; este archivo es el cierre oficial de la historia en `main`.
