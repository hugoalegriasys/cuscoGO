# CUS-01 — Consulta de aforo en tiempo real

_Auditoría técnica: 2026-11-28 · Repositorio `cuscoGO` · `main` en `f44408e` vs. `origin/feature/CUS-01-consulta-aforo` en `6e0c988` (base común: `1859152`)._

## 1. Ficha de la Historia de Usuario y resumen de la funcionalidad

| Campo | Detalle |
|---|---|
| Identificador | CUS-01 |
| Título | Consulta de aforo en tiempo real |
| Módulo | Aforo y monitoreo de sitios turísticos |
| Actor principal | Turista / visitante |
| Tipo de prueba asignado | Unitarias (PHPUnit + Mockery) + integración en contenedor IoC (PHPUnit Feature con `$this->app->make(AforoService::class)`) |
| Estado real tras la auditoría | **`main`:** dominio completo y 18 pruebas en verde; **sin rutas HTTP ni pantalla** de CUS-01. **`feature/CUS-01-consulta-aforo`:** pantalla `/aforo`, API `/api/sitios/{sitioId}/aforo`, adaptadores de sensor y 9 pruebas HTTP, **pero con reglas de negocio desactualizadas (40 % / 75 %) y sin integrar**. |
| Cambio local detectado | `package-lock.json` modificado en el árbol de trabajo; no pertenece a CUS-01. |

**Narración:** Como turista que visita Cusco, quiero consultar el nivel de aforo actual de un sitio turístico (**Bajo**, **Moderado** o **Alto**), para decidir si lo visito ahora o prefiero esperar y evitar aglomeraciones.

**Criterios de aceptación:**

- `SiteSensorInterface` expone exactamente `getCapacidad(string $sitioId): int` y `getOcupacion(string $sitioId): int`.
- El porcentaje se calcula como `($ocupacion / $capacidad) * 100` **después** de validar las entradas.
- `<= 50 %` → `Bajo`; `> 50 %` y `<= 80 %` → `Moderado`; `> 80 %` → `Alto`.
- Capacidad `<= 0`, ocupación `< 0` u ocupación `> capacidad` lanzan `\InvalidArgumentException` con los mensajes literales acordados.
- Las pruebas unitarias aíslan el servicio con Mockery sobre el contrato; las pruebas de integración resuelven `AforoService` desde el contenedor de Laravel.
- La exposición HTTP (API y pantalla) existe solo en la rama feature y debe incorporarse a `main` conservando las reglas ya corregidas allí.

**Funcionalidad:** En `main`, la funcionalidad es actualmente **solo de dominio**: `AforoService` recibe un sensor por inyección y devuelve el nivel. En la rama feature se añade una pantalla con selector de sitio y una API JSON que traduce las excepciones de dominio a `422` y los fallos del sensor a `503`. No existe en `main` el par de rutas CUS-01.

## 2. Arquitectura implementada: rutas y archivos por capa

### Rutas

| Método | URL | Nombre | Controlador / acción | Ubicación | Estado |
|---|---|---|---|---|---|
| GET | `/aforo` | `aforo.index` | `AforoVistaController@index` | `feature/CUS-01-consulta-aforo` (`routes/web.php`) | Pendiente de merge |
| GET | `/api/sitios/{sitioId}/aforo` | Sin nombre asignado | `Api\SitioAforoController@show` | `feature/CUS-01-consulta-aforo` (`routes/api.php`) | Pendiente de merge |
| GET | `/` | `home` | `HomeController@index` | Solo en feature (en `main` es `view('welcome')`) | Conflicto potencial de merge |
| — | No hay ruta CUS-01 en `main` | — | — | `main` | Dominio sin exposición HTTP |
| GET | `/api/sitios/{sitio}/telemetria` | `api.sitios.telemetria` | `TelemetriaController@showApi` | `main` | Implementado por **CUS-06**, no sustituye a CUS-01 |

Las rutas de la rama feature usan los grupos implícitos `web` y `api`. No hay FormRequest de aforo en ninguna rama: la validación es de dominio (`InvalidArgumentException`) y la conversión a código HTTP la hace el controlador de la rama feature.

### Archivos creados / modificados por capa

| Capa | En `main` (verificado) | En `feature/CUS-01-consulta-aforo` (pendiente) |
|---|---|---|
| Contratos | `app/Contracts/SiteSensorInterface.php`: `getCapacidad()` y `getOcupacion()` | Mismo contrato, idéntico al de `main` |
| Servicios | `app/Services/AforoService.php`: umbrales `50/80`, tres validaciones defensivas y mensajes exactos | `app/Services/AforoService.php`: umbrales antiguos `40/75`, mensaje de capacidad distinto y sin validación de ocupación negativa |
| Proveedor / IoC | `app/Providers/AppServiceProvider.php`: **sin binding** de `SiteSensorInterface`; las pruebas inyectan el mock con `$this->instance()` | Binding de `SiteSensorInterface` a `SimulatedSiteSensor` o `HttpSiteSensor` según `SENSOR_DRIVER` (`env`) |
| Adaptadores de sensor | No existe implementación de producción para CUS-01 (CUS-06 usa `HttpSiteSensorClient`) | `app/Services/SimulatedSiteSensor.php`, `app/Services/HttpSiteSensor.php` |
| HTTP | Sin controladores de aforo | `app/Http/Controllers/AforoVistaController.php`, `app/Http/Controllers/Api/SitioAforoController.php`, `app/Http/Controllers/HomeController.php` |
| Persistencia / modelo | Modelos de catálogo y telemetría de CUS-03/CUS-06 | `app/Models/Sitio.php`, migración `2026_11_18_000001_create_sitios_table.php`, `database/seeders/SitioSeeder.php` |
| Vistas y assets | `welcome.blade.php`, layout y estilos editoriales de CUS-06 | `resources/views/aforo/index.blade.php`, `home.blade.php`, `layouts/app.blade.php`, `public/css/app.css`, `public/js/aforo.js` |
| Pruebas | `tests/Unit/AforoServiceTest.php`, `tests/Feature/AforoModelTest.php` | `tests/Feature/AforoPantallaTest.php`, `tests/Feature/ConsultarAforoIntegracionTest.php`, `tests/Unit/AforoServiceTest.php` (versión antigua) |
| Documentación | `docs/historias/CUS-03…CUS-06` | `docs/historias/HU-01.md` … `HU-04.md` (HU-01 deja los umbrales como «pendientes de confirmar») |
| Auditoría | `docs/cus-01.md` (este archivo, creado en el árbol de trabajo) | — |

### Diagrama de dependencias

```
                    main — dominio verificado
Mockery ──► SiteSensorInterface ──► AforoService ──► Bajo / Moderado / Alto
                 │                        ▲
                 │ $this->instance()      │ $this->app->make()
                 ▼                        │
        AforoModelTest (IoC) ─────────────┘


               feature — capa HTTP pendiente de merge
GET /aforo ──────────────► AforoVistaController ──► Sitio (BD) ──► Blade + public/js/aforo.js

GET /api/sitios/{sitioId}/aforo
        │
        ▼
SitioAforoController ──► AforoService ──► SiteSensorInterface
        │                     │                 ├─ SimulatedSiteSensor
        │                     │                 └─ HttpSiteSensor ──► sensor HTTP externo
        │                     │
        └── 200 / 422 / 503 ──┘
```

`AppServiceProvider` de `main` ya registra los contratos de CUS-03 a CUS-06, pero **no** registra `SiteSensorInterface`; la rama feature sí lo hace. Ese binding es el punto de integración a conservar al fusionar.

## 3. Entradas, validaciones y mensajes de error exactos

### Reglas de negocio vigentes en `main`

| Porcentaje calculado | Nivel devuelto |
|---|---|
| `<= 50 %` | `Bajo` |
| `> 50 %` y `<= 80 %` | `Moderado` |
| `> 80 %` | `Alto` |

### Validaciones defensivas

| Situación | Entrada de prueba | Mensaje literal de `\InvalidArgumentException` | Código HTTP |
|---|---|---|---|
| Capacidad no positiva | capacidad `0`, ocupación `10` | `Error: La capacidad máxima debe ser mayor a cero.` | Sin HTTP en `main`; en feature se traduce a `422` con `{ "mensaje": "…" }` |
| Ocupación negativa | capacidad `100`, ocupación `-5` | `Error: La ocupación no puede ser negativa.` | Sin HTTP en `main`; en feature `422` |
| Ocupación por encima de la capacidad | capacidad `100`, ocupación `120` | `Error: La ocupación supera la capacidad máxima.` | Sin HTTP en `main`; en feature `422` |
| Sensor HTTP no disponible (rama feature) | respuesta HTTP `500` o payload sin `capacidad`/`ocupacion` | `Sensor no disponible.` (`RuntimeException` en `HttpSiteSensor`) | `503` con `{ "mensaje": "Sensor no disponible." }` |
| Sitio no seleccionado (rama feature) | `<select>` vacío | `Selecciona un sitio para consultar el aforo.` (validación en `public/js/aforo.js`) | No aplica (cliente) |

Respuesta correcta de la API en la rama feature:

```json
{
  "sitio_id": "plaza-de-armas",
  "nivel_aforo": "Bajo"
}
```

**Divergencia a corregir en el merge:** la rama feature lanza `La capacidad debe ser mayor a cero.` (sin el prefijo `Error:` ni la palabra `máxima`) y no valida ocupaciones negativas; además clasifica `50 %` como `Moderado` y `80 %` como `Alto`. Si se fusiona tal cual, las pruebas PU-02 y PU-04 de `main` fallarían.

## 4. Estado de avance y brechas detectadas (Auditoría técnica)

### Terminado y verificado en `main`

- `SiteSensorInterface` con los dos métodos del contrato y `AforoService` con las reglas `50/80` y las tres validaciones defensivas.
- `tests/Unit/AforoServiceTest.php` (9 pruebas) y `tests/Feature/AforoModelTest.php` (9 pruebas), ambas con comentarios `Given / When / Then`.
- Resultado real: `18 passed (24 assertions)` al ejecutar solo ambos archivos; `25 passed (48 assertions)` con `--filter=Aforo` (las 7 restantes pertenecen a CUS-06 y entran por coincidencia del nombre).
- No hay deuda de pruebas en el dominio: los nueve casos límite pasan tanto con Mockery directo como con resolución IoC.

### Pendiente en `feature/CUS-01-consulta-aforo`

- El commit `6e0c988` (`feat(CUS-01): implementar consulta de aforo en tiempo real`) añade la pantalla, la API, los adaptadores, el binding y 9 pruebas (8 HTTP + 1 de render).
- La rama parte de la base común `1859152`, muy por detrás de `main`; `git diff main..origin/feature/CUS-01-consulta-aforo` muestra la eliminación aparente de todo el trabajo de CUS-03 a CUS-06. **No debe fusionarse como reemplazo de `main`**: hay que rebase/cherry-pick selectivo resolviendo conflictos.
- Su `AforoService` y sus pruebas usan los umbrales antiguos `40/75`; hay que descartar esa versión y conservar la de `main`.
- Su API no tiene nombre de ruta, no expone el porcentaje y no usa envelope `data`; conviene acordar el contrato antes de publicarla.
- `HttpSiteSensor` usa `Http::get()` sin `timeout()` ni `retry()`, mientras CUS-06 ya implementó un cliente resiliente; evaluar reutilización o alineación.
- El binding usa `env('SENSOR_DRIVER')` y `env('SENSOR_URL')`, frente al patrón de `config/services.php` usado por CUS-06 en `main`.

### Brechas y mejoras recomendadas

1. **Merge controlado:** incorporar a `main` solo controladores, rutas, vista, JS/CSS, adaptadores y binding; mantener `AforoService` y los tests de `main`.
2. **Pruebas E2E:** no existe `cypress/e2e/*aforo*`. La carpeta solo contiene `cercania_local.cy.js`, `disponibilidad_local.cy.js`, `telemetria_local.cy.js` y `transporte_local.cy.js`. Crear un spec que use los atributos `data-cy` de la pantalla.
3. **Atributos `data-cy`:** ya están en la vista de la rama feature, pero al no estar mergeados no son verificables desde `main`.
4. **Homologación visual:** la rama feature define `--color-bg: #f6f1e7`, `--color-surface: #fffaf2`, `--color-primary: #8c3b2e` y `--color-green: #3f6b3f`; el estándar editorial del equipo documentado en CUS-06 es fondo `#FAF6F0` y verde bosque `#0F3D2E`, con Newsreader + Manrope (presentes en `resources/css/app.css` de `main`). Ajustar la vista y el CSS antes de publicar.
5. **Contrato HTTP:** añadir en `main` pruebas Feature de la API fusionada (`200`, `422`, `503`) con nombres de ruta explícitos.
6. **Documentación:** cerrar las preguntas P1/P2 de `docs/historias/HU-01.md` en la rama feature (los umbrales y la capacidad cero ya están resueltos en `main`) o archivar ese borrador tras el merge.
7. **Binding de producción:** sin el binding de `SiteSensorInterface`, `AforoService` no puede resolverse fuera de las pruebas en `main`; es requisito previo para la API/pantalla.

**Evidencia Git consultada:** `git branch -a`, `git status`, `git diff main..origin/feature/CUS-01-consulta-aforo`, `git merge-base main origin/feature/CUS-01-consulta-aforo` y `git show origin/feature/CUS-01-consulta-aforo:<archivo>`.

## 5. Datos de prueba y selectores (data-cy)

### Valores límite empleados

| ID | Capacidad | Ocupación | Porcentaje | Resultado esperado |
|---|---:|---:|---:|---|
| PU-01 | 100 | 30 | 30 % | `Bajo` |
| PU-02 | 100 | 50 | 50 % | `Bajo` (límite inclusivo) |
| PU-03 | 100 | 60 | 60 % | `Moderado` |
| PU-04 | 100 | 80 | 80 % | `Moderado` (límite inclusivo) |
| PU-05 | 100 | 90 | 90 % | `Alto` |
| PU-06 | 100 | 100 | 100 % | `Alto` |
| PU-07 | 100 | 120 | 120 % | `InvalidArgumentException` por sobrecapacidad |
| PU-08 | 100 | -5 | -5 % | `InvalidArgumentException` por ocupación negativa |
| PU-09 | 0 | 10 | — | `InvalidArgumentException` por capacidad inválida |

Los identificadores de sitio usados en los mocks son `machu-picchu` (casos normales, negativo y capacidad cero) y `Qoricancha` (sobrecapacidad). La rama feature usa además `plaza-de-armas` con `Http::fake()` y valores `30`, `40`, `60`, `75`, `90`, `120` y `0`.

### Selectores de interfaz (solo en la rama feature)

| `data-cy` | Elemento | Estado |
|---|---|---|
| `nav-aforo` | Enlace a `/aforo` en el layout | Pendiente de merge |
| `aforo-form` | Formulario de consulta | Pendiente de merge |
| `aforo-sitio-select` | Selector de sitio turístico | Pendiente de merge |
| `aforo-consultar-btn` | Botón «Consultar aforo» | Pendiente de merge |
| `aforo-estado` | Región `aria-live` con estados/errores | Pendiente de merge |
| `aforo-resultado` | Contenedor del resultado (inicialmente `hidden`) | Pendiente de merge |
| `aforo-nivel` | Badge con `Bajo` / `Moderado` / `Alto` | Pendiente de merge |
| `aforo-detalle` | Texto con el sitio consultado | Pendiente de merge |

No hay selectores `data-cy` de CUS-01 en `main` ni spec de Cypress que los consuma.

## 6. Tipos de pruebas implementados y matriz PU-01 a PU-09

| Tipo de prueba | Archivo | Cantidad | Estado | Alcance |
|---|---|---:|---|---|
| Unitaria | `tests/Unit/AforoServiceTest.php` | 9 | Verde | Mockery sobre `SiteSensorInterface`, `PHPUnit\Framework\TestCase` puro, sin framework |
| Integración en contenedor IoC | `tests/Feature/AforoModelTest.php` | 9 | Verde | `Tests\TestCase`, `$this->instance(SiteSensorInterface::class, $mock)` y `$this->app->make(AforoService::class)` |
| Integración HTTP (rama feature) | `tests/Feature/ConsultarAforoIntegracionTest.php` | 8 | Pendiente | `Http::fake()` + `GET /api/sitios/plaza-de-armas/aforo`, respuestas `200/422/503` |
| Render de pantalla (rama feature) | `tests/Feature/AforoPantallaTest.php` | 1 | Pendiente | `GET /aforo` y presencia de los `data-cy` |
| Aceptación E2E | `cypress/e2e/` | 0 | No existe | Sin spec de aforo |
| Funcionales QA / Jira | Sección 7 | 8 fichas | Documentado | CP-CUSCOGO-001 a CP-CUSCOGO-008 |

Ejecución real en `main` (2026-11-28):

```text
$ php artisan test --filter=Aforo
Tests:    25 passed (48 assertions)
Duration: 3.84s
# 18 pruebas de CUS-01 + 7 de CUS-06 (TelemetriaAforoServiceTest y TelemetriaFeatureTest)
# que entran por coincidencia del filtro "Aforo".

$ php artisan test tests/Unit/AforoServiceTest.php tests/Feature/AforoModelTest.php
Tests:    18 passed (24 assertions)
Duration: 1.64s
```

### Matriz PU-01 a PU-09

| ID | Método real (Unitaria / Integración IoC) | Entrada | Resultado esperado | Estado | Escenario TDD |
|---|---|---|---|---|---|
| PU-01 | `test_calcular_nivel_aforo_retorna_estado_correcto` / `test_calcular_nivel_aforo_retorna_estado_correcto_mediante_ioc` (`DataProvider`, «Ocupacion 30%» / «Ocupación 30%») | `100 / 30` | `Bajo` | **Verde** | **Dado** un sensor con 100/30 para `machu-picchu`; **cuando** se calcula el nivel; **entonces** devuelve `Bajo`. |
| PU-02 | Métodos del PU-01 («Ocupacion 50% (Límite Bajo)») | `100 / 50` | `Bajo` | **Verde** | **Dado** ocupación exactamente en el 50 %; **cuando** se calcula; **entonces** permanece en `Bajo` (frontera inclusiva). |
| PU-03 | Métodos del PU-01 («Ocupacion 60%») | `100 / 60` | `Moderado` | **Verde** | **Dado** 100/60; **cuando** se calcula; **entonces** devuelve `Moderado`. |
| PU-04 | Métodos del PU-01 («Ocupacion 80% (Límite Moderado)») | `100 / 80` | `Moderado` | **Verde** | **Dado** ocupación exactamente en el 80 %; **cuando** se calcula; **entonces** no pasa a `Alto`. |
| PU-05 | Métodos del PU-01 («Ocupacion 90%») | `100 / 90` | `Alto` | **Verde** | **Dado** 100/90; **cuando** se calcula; **entonces** devuelve `Alto`. |
| PU-06 | Métodos del PU-01 («Ocupacion 100% (Capacidad llena)») | `100 / 100` | `Alto` | **Verde** | **Dado** la capacidad completa; **cuando** se calcula; **entonces** devuelve `Alto` sin lanzar excepción. |
| PU-07 | `test_calcular_nivel_aforo_lanza_error_por_sobrecapacidad` (ambas suites) | `100 / 120` en `Qoricancha` | `InvalidArgumentException`: `Error: La ocupación supera la capacidad máxima.` | **Verde** | **Dado** una lectura por encima del máximo; **cuando** se calcula; **entonces** se lanza la excepción con ese mensaje exacto. |
| PU-08 | `test_lanza_excepcion_si_ocupacion_es_negativa` (ambas suites) | `100 / -5` en `machu-picchu` | `InvalidArgumentException`: `Error: La ocupación no puede ser negativa.` | **Verde** | **Dado** una lectura defectuosa negativa; **cuando** se calcula; **entonces** se rechaza antes de dividir. |
| PU-09 | `test_lanza_excepcion_si_capacidad_es_invalida` (ambas suites) | `0 / 10` en `machu-picchu` | `InvalidArgumentException`: `Error: La capacidad máxima debe ser mayor a cero.` | **Verde** | **Dado** capacidad cero; **cuando** se calcula; **entonces** se evita la división por cero y se lanza la excepción. |

Cada caso se ejecuta dos veces: una con `new AforoService($sensorMock)` y otra con el servicio resuelto por el contenedor. Las nueve excepciones y los seis niveles están cubiertos en ambas vías.

## 7. Casos de prueba funcionales para QA / Jira

### CP-CUSCOGO-001 — Nivel Bajo con ocupación del 30 % (PU-01)

- **Objetivo:** Confirmar la clasificación `Bajo` por debajo del primer límite.
- **Precondiciones:** `AforoService` desplegado en `main`; sensor simulado `100/30` para `machu-picchu`.
- **Pasos:** Ejecutar `php artisan test --filter=Aforo`; localizar PU-01 en Unit e IoC.
- **Resultado esperado:** Ambos métodos devuelven `Bajo`; dos pruebas verdes.
- **Registro de resultados:** **Verde — 2026-11-28** (`18 passed, 24 assertions`).

### CP-CUSCOGO-002 — Frontera inclusiva del 50 % (PU-02)

- **Objetivo:** Verificar que exactamente el 50 % sigue siendo `Bajo`.
- **Precondiciones:** Sensor simulado `100/50`.
- **Pasos:** Ejecutar el DataProvider de `AforoServiceTest` y `AforoModelTest`.
- **Resultado esperado:** `Bajo` en ambas suites; ninguna excepción.
- **Registro de resultados:** **Verde — 2026-11-28**. Riesgo: la versión de la rama feature devolvería `Moderado`.

### CP-CUSCOGO-003 — Nivel Moderado con ocupación del 60 % (PU-03)

- **Objetivo:** Validar la franja intermedia.
- **Precondiciones:** Sensor simulado `100/60`.
- **Pasos:** Ejecutar PU-03 en Unit e IoC.
- **Resultado esperado:** `Moderado` en ambas suites.
- **Registro de resultados:** **Verde — 2026-11-28**.

### CP-CUSCOGO-004 — Frontera inclusiva del 80 % (PU-04)

- **Objetivo:** Verificar que exactamente el 80 % sigue siendo `Moderado`.
- **Precondiciones:** Sensor simulado `100/80`.
- **Pasos:** Ejecutar PU-04 en Unit e IoC.
- **Resultado esperado:** `Moderado`; no debe pasar a `Alto`.
- **Registro de resultados:** **Verde — 2026-11-28**. Riesgo: la versión de la rama feature devolvería `Alto`.

### CP-CUSCOGO-005 — Nivel Alto con 90 % y 100 % (PU-05 y PU-06)

- **Objetivo:** Cubrir la franja alta y la capacidad completa.
- **Precondiciones:** Sensores simulados `100/90` y `100/100`.
- **Pasos:** Ejecutar PU-05 y PU-06 en Unit e IoC.
- **Resultado esperado:** `Alto` en los cuatro escenarios; sin excepción al 100 %.
- **Registro de resultados:** **Verde — 2026-11-28**.

### CP-CUSCOGO-006 — Validaciones defensivas (PU-07, PU-08 y PU-09)

- **Objetivo:** Comprobar los tres mensajes literales de `\InvalidArgumentException`.
- **Precondiciones:** Sensores simulados `100/120`, `100/-5` y `0/10`.
- **Pasos:** Ejecutar los tres métodos de excepción en Unit e IoC y comparar `expectExceptionMessage`.
- **Resultado esperado:** `Error: La ocupación supera la capacidad máxima.` / `Error: La ocupación no puede ser negativa.` / `Error: La capacidad máxima debe ser mayor a cero.`
- **Registro de resultados:** **Verde — 2026-11-28** (6 pruebas, una por mensaje y suite).

### CP-CUSCOGO-007 — Consulta HTTP del aforo

- **Objetivo:** Validar el contrato `GET /api/sitios/{sitioId}/aforo` y su traducción de errores.
- **Precondiciones:** Merge controlado de la API de la rama feature; `SiteSensorInterface` enlazado en `AppServiceProvider`; `Http::fake()` disponible en pruebas.
- **Pasos:** Llamar la API con `100/30`, `100/120`, capacidad `0` y HTTP `500` del sensor.
- **Resultado esperado:** `200` con `{ "sitio_id": "plaza-de-armas", "nivel_aforo": "Bajo" }`; `422` con `mensaje` para datos inconsistentes; `503` con `mensaje` para sensor caído.
- **Registro de resultados:** **Pendiente** — la API solo existe en `feature/CUS-01-consulta-aforo` y sus 8 pruebas usan umbrales `40/75`; requiere merge y actualización a `50/80`.

### CP-CUSCOGO-008 — Pantalla web y selectores para Cypress

- **Objetivo:** Verificar `/aforo`, el flujo `fetch` y los atributos `data-cy`.
- **Precondiciones:** Merge de la vista y los assets alineados con `#FAF6F0` / `#0F3D2E`; `php artisan serve` con base sembrada; spec `cypress/e2e/aforo_local.cy.js` creado.
- **Pasos:** Abrir `/aforo`, elegir un sitio, presionar «Consultar aforo» y comprobar estado, badge y detalle.
- **Resultado esperado:** Render 200 con `aforo-form`, `aforo-sitio-select`, `aforo-consultar-btn`, `aforo-estado`, `aforo-resultado`, `aforo-nivel` y `aforo-detalle`; badge coherente con las reglas `50/80`.
- **Registro de resultados:** **Pendiente** — la vista y los selectores están solo en la rama feature y no hay spec Cypress.

**Comandos de verificación:**

```bash
php artisan test --filter=Aforo
php artisan test tests/Unit/AforoServiceTest.php tests/Feature/AforoModelTest.php
# Tras el merge controlado de la rama feature:
php artisan migrate:fresh --seed
php artisan serve
npx cypress run
```
