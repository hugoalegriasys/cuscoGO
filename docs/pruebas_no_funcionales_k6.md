# Ficha de Diseño de Prueba No Funcional con k6

| Campo | Detalle |
| :--- | :--- |
| **Tipo de Prueba** | Rendimiento y Carga |
| **Objetivo** | Verificar los tiempos de respuesta, estabilidad y comportamiento de los endpoints y vistas web de la plataforma turística **cuscoGO** bajo concurrencia de usuarios. |
| **Escenario o funcionalidad evaluada** | Turistas ingresan simultáneamente a consultar operatividad/disponibilidad de sitios (`CUS-03`), calcular costos de transporte colectivo/privado/tren (`CUS-04`), buscar atractivos cercanos por GPS (`CUS-05`), consultar aforo y telemetría IoT (`CUS-01` / `CUS-06`) y revisar reseñas. |
| **Cantidad de usuarios virtuales** | 20 usuarios virtuales concurrentes (con escalamiento progresivo: 5 VUs de calentamiento -> 20 VUs sostenidos -> 0 VUs de enfriamiento). |
| **Duración o patrón de carga** | Patrón por etapas (`stages`) de 1 minuto total: 15 segundos subiendo hasta 5 usuarios, 30 segundos manteniendo 20 usuarios simultáneos consultando los módulos del sistema y 15 segundos descendiendo a 0. |
| **Métrica principal** | Tiempo de respuesta (`http_req_duration` promedio y percentil 95) y tasa de validaciones aprobadas (`checks`) por cada flujo del sistema. |
| **Umbral de aceptación** | Tiempo de respuesta `p(95)` menor a 800 ms (`p(95)<800`) y más del 95% de `checks` funcionales aprobados (`rate>0.95`), con 0% de errores inesperados de servidor (HTTP 500). |
| **Resultado esperado** | El sistema completa las consultas de disponibilidad, cálculo de transporte, cercanía GPS y telemetría en menos de 800 ms (p95) sin caídas ni errores de servidor. |
| **Herramienta seleccionada** | k6 |

**Resultado a analizar:**

- Revisar el promedio y el percentil 95 (`p(95)`) obtenidos en cada módulo (`group_duration`) y en el total de peticiones (`http_req_duration`), verificando si los tiempos se mantienen estables durante los 30 segundos de carga máxima (20 VUs) o si se degradan.
- **Criterio de cumplimiento:** Cumple si el percentil 95 del tiempo de respuesta es menor a 800 ms (`< 0.8 s`) y los `checks` superan el 95%; no cumple si supera los 800 ms o aparecen errores HTTP 500.

---

## 1. Verificación previa de la estructura real del sistema

Antes de diseñar los scripts se inspeccionaron `routes/web.php`, `routes/api.php`, los `FormRequest`, los controladores CUS-01 a CUS-06 y `database/seeders`. Esto evitó suponer endpoints inexistentes.

Hallazgos que condicionan el diseño:

1. **Autenticación real.** Tras CUS-07, las rutas web de turista (`/sitios/disponibilidad`, `/sitios/cercanos`, `/transporte/calcular`) usan `auth + role:turista`; `/sitios/telemetria` y `/admin/sitios` usan `auth + role:admin`. Las rutas API equivalentes usan `auth:sanctum` con los mismos roles. Por eso los scripts hacen **un solo login por rol en `setup()`** y reutilizan el token/cookie en todos los VUs: 20 logins por VU saturarían el limiter `throttle:login` (5 intentos por IP + correo).
2. **Envelope JSON.** La mayoría de las APIs devuelve `{ exitoso, mensaje, datos }` (trait `RespuestasApi`) y en errores `{ exitoso: false, mensaje, errores }`. Las APIs públicas de aforo (`SitioAforoController`) y del flujo unificado (`SitioUnificadoController`) tienen contratos propios `{ sitio_id, nivel_aforo }` y `{ status, ... }`.
3. **422 controladas.** `CalcularCostoTransporteRequest`, `BuscarSitiosCercanosRequest` y `ConsultarDisponibilidadRequest` devuelven 422 con envelope de error. Se usa `http.setResponseCallback(http.expectedStatuses(200, 422))` en esos bloques para que Laravel no las trate como fallos de red.
4. **Datos sembrados.** `SitioSeeder` crea seis sitios operativos con `sensor_id`, `capacidad`, coordenadas y horarios `09:00–17:00` para los siete días. `DatabaseSeeder` crea usuarios demo `admin@cuscogo.test / Admin12345!` y `turista@cuscogo.test / Turista12345!` (también los alias `.pe / password`). El sitio `Museo de Arte Religioso` se deja sin histórico para demostrar el 503, por eso la prueba de telemetría usa un `sitio_id` descubierto dinámicamente desde `/api/sitios/cercanos`.
5. **Escrituras intencionalmente excluidas.** No se publican reseñas por carga: `POST /sitios/{id}/resenas` y `POST /sitios/{slug}/resenas` tienen `throttle:10,1`. La prueba solo consulta `GET /sitios/{id}/resenas`, de modo que el único efecto secundario son tokens Sanctum/sesiones de login.

---

## 2. Archivos creados y cambios realizados

| Archivo | Acción | Contenido |
| :--- | :--- | :--- |
| `docs/pruebas_no_funcionales_k6.md` | Creado | Esta ficha, matriz de endpoints, comandos y criterios de análisis. |
| `k6/smoke_test.js` | Creado | Prueba rápida con `vus: 5`, `duration: '10s'`. Valida portada, vistas públicas, APIs públicas de aforo/transporte y una API autenticada (`/api/me`). |
| `k6/cuscogo_rendimiento_integral.js` | Creado | Prueba de carga con `stages` de 15s → 5 VUs, 30s → 20 VUs, 15s → 0 VUs; umbrales `p(95)<800` y `checks rate>0.95`; seis `group()` reales. |

**No se modificaron** archivos de PHPUnit (`tests/`), Cypress (`cypress/`), controladores, rutas ni migraciones. No se hizo commit ni push.

Convenciones de comentarios (coherentes con `cypress/`):

```js
/**
 * Propósito: ...
 * Importancia: ...
 * Given: ...
 * When: ...
 * Then: ...
 */
```

Variables de entorno soportadas (los valores por defecto corresponden al seeder):

| Variable | Default |
| :--- | :--- |
| `BASE_URL` | `http://127.0.0.1:8000` |
| `SEED_ADMIN_EMAIL` | `admin@cuscogo.test` |
| `SEED_ADMIN_PASSWORD` | `Admin12345!` |
| `SEED_TURISTA_EMAIL` | `turista@cuscogo.test` |
| `SEED_TURISTA_PASSWORD` | `Turista12345!` |

---

## 3. Matriz de endpoints y escenarios cubiertos

| Módulo | Ruta real | Método | Request relevante | Respuesta esperada | Escenario Given / When / Then | Script |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Vistas Web | `/` | GET | — | 200 HTML con mapa y tarjetas | **Given** portada pública sin sesión; **When** 20 VUs la abren; **Then** 200 y sin 500. | Integral |
| Vistas Web | `/aforo` | GET | — | 200 HTML con selector | **Given** pantalla CUS-01 pública; **When** se consulta bajo carga; **Then** 200 y sin 500. | Smoke / Integral |
| Vistas Web | `/sitios/{slug}` | GET | `slug=machu-picchu` | 200 HTML ficha integral | **Given** ficha pública por slug; **When** se abre simultáneamente; **Then** 200 y sin 500. | Smoke / Integral |
| Reseñas (CUS-02) | `/sitios/{sitioId}/resenas` | GET | id descubierto desde `/api/sitios/cercanos` | 200 HTML con promedio | **Given** sitio activo sembrado; **When** se revisan reseñas; **Then** 200 y sin 500. | Smoke / Integral |
| Auth (CUS-07) | `/api/login` | POST | `{email,password}` | 200 con `datos.token` | **Given** credenciales demo; **When** `setup()` hace login una vez por rol; **Then** token Bearer disponible para todos los VUs. | Smoke / Integral |
| Auth (CUS-07) | `/api/me` | GET | Bearer turista | 200 con `datos.usuario.rol = turista` | **Given** token válido; **When** se consulta el perfil; **Then** 200 y rol correcto. | Smoke / Integral |
| CUS-03 | `/sitios/disponibilidad` | GET | sesión turista | 200 HTML | **Given** sesión turista; **When** se abre el panel; **Then** 200 y sin 500. | Integral |
| CUS-03 | `/api/disponibilidad/evaluar` | POST | `{sitio_id,hora_actual:"10:00"}` | 200 con `datos.estado ∈ {ABIERTO,CERRADO}` | **Given** sitio con horario `09:00–17:00`; **When** se evalúa a las 10:00; **Then** estado calculado por servidor, no tomado del cliente. | Integral |
| CUS-03 (negativo) | `/api/disponibilidad/evaluar` | POST | `{hora_actual:"25:00",apertura:"09:00",cierre:"17:00"}` | 422 con `exitoso:false` | **Given** hora inválida; **When** se envía; **Then** 422 controlada y no cuenta como fallo de red. | Integral |
| CUS-04 | `/transporte/calcular` | GET | sesión turista | 200 HTML | **Given** sesión turista; **When** se abre el formulario; **Then** 200 y sin 500. | Integral |
| CUS-04 | `/api/transporte/calcular` | POST | `{tipo_servicio:"BUS_COLECTIVO",pasajeros:2,precio_unitario:35}` | 200, `datos.costo_total = 70` | **Given** precio unitario explícito enviado por el script; **When** se calculan 2 pasajeros; **Then** total por pasajero. | Smoke / Integral |
| CUS-04 | `/api/transporte/calcular` | POST | `{tipo_servicio:"TREN",pasajeros:1,precio_unitario:220}` | 200, total `220` | **Given** precio unitario explícito enviado por el script; **When** se calcula 1 pasajero; **Then** total correcto. | Integral |
| CUS-04 | `/api/transporte/calcular` | POST | `{tipo_servicio:"PRIVADO",pasajeros:3,precio_unitario:150}` | 200, `modalidad_cobro = TARIFA FIJA POR VEHÍCULO`, total `150` | **Given** servicio privado; **When** se calculan 3 pasajeros; **Then** no se multiplica por pasajeros. | Integral |
| CUS-04 (negativo) | `/api/transporte/calcular` | POST | `pasajeros:0` y `tipo_servicio:""` | 422 | **Given** payload manipulado; **When** se envía; **Then** 422 controlada vía `expectedStatuses(200, 422)`. | Integral |
| CUS-04 unificado | `/api/sitios/{slug}/transporte-desde` | GET | `latitud,longitud,pasajeros` | 200 con `{status:"ok",data:{sitio_id,distancia_km,opciones:[...]}}` | **Given** ubicación del navegador; **When** se piden opciones desde la ficha; **Then** `data.opciones` es un arreglo y no hay 500. | Smoke / Integral |
| CUS-05 | `/sitios/cercanos` | GET | sesión turista | 200 HTML | **Given** sesión turista; **When** se abre la búsqueda; **Then** 200 y sin 500. | Integral |
| CUS-05 | `/api/sitios/cercanos` | GET/POST | `latitud:-13.5167, longitud:-71.9781, radio_km:100` | 200 con `datos.total ≥ 1` y `datos.data` ordenado | **Given** coordenadas de Plaza de Armas; **When** se buscan sitios en 100 km; **Then** resultados con `distancia_km` ascendente. | Smoke / Integral |
| CUS-05 (negativo) | `/api/sitios/cercanos` | POST | `latitud:100` | 422 | **Given** latitud imposible; **When** se envía; **Then** 422 controlada y no cuenta como fallo de red. | Integral |
| CUS-01 | `/api/sitios/{slug}/aforo` | GET | `slug=machu-picchu` | 200 con `{sitio_id,nivel_aforo ∈ {Bajo,Moderado,Alto}}` | **Given** sensor simulado sembrado; **When** se consulta el nivel; **Then** nivel válido y sin 500. | Smoke / Integral |
| CUS-01 unificado | `/api/sitios/{slug}/aforo-detalle` | GET | `slug=machu-picchu` | 200 con `{status:"ok",porcentaje,ocupacion,capacidad}` | **Given** ficha integral; **When** se pide detalle de aforo; **Then** porcentaje numérico y estado sensor. | Smoke / Integral |
| CUS-06 | `/api/sitios/{id}/telemetria` | GET | Bearer admin, id con histórico | 200 con `datos.ocupacion`, `datos.origen`, `datos.stale` | **Given** sitio con lectura histórica; **When** admin consulta telemetría; **Then** DTO en `datos` y sin 500. | Integral |
| CUS-06 | `/sitios/telemetria` | GET | sesión admin | 200 HTML | **Given** sesión admin; **When** se abre el panel; **Then** 200 y sin 500. | Integral |
| Admin unificado | `/admin/sitios` | GET | sesión admin | 200 HTML | **Given** sesión admin; **When** se abre el panel; **Then** 200 y sin 500. | Integral |

---

## 4. Comandos exactos de ejecución

Ejecutar desde la raíz de `C:\xampp\htdocs\cuscoGO`.

### 4.1 Preparar base y servidor

```powershell
cd C:\xampp\htdocs\cuscoGO

# 1) Base limpia y datos demo (credenciales y seis sitios con sensores)
php artisan migrate:fresh --seed

# 2) Servidor de desarrollo en otra terminal
php artisan serve
```

> `migrate:fresh --seed` **borra y recrea** la base configurada en `.env`. Si tienes datos que quieras conservar, omití este paso y usa una base de pruebas separada.

### 4.2 Smoke test (5 VUs / 10 s)

```powershell
k6 run k6/smoke_test.js

# Con BASE_URL personalizada
$env:BASE_URL = "http://127.0.0.1:8000"
k6 run k6/smoke_test.js
```

### 4.3 Prueba integral de carga (1 minuto, hasta 20 VUs)

```powershell
k6 run k6/cuscogo_rendimiento_integral.js
```

### 4.4 Exportar resumen a JSON

```powershell
# Smoke
k6 run k6/smoke_test.js --summary-export=resultados/smoke_summary.json

# Integral
k6 run k6/cuscogo_rendimiento_integral.js --summary-export=resultados/integral_summary.json
```

Si la carpeta `resultados/` no existe, créala antes:

```powershell
New-Item -ItemType Directory -Path resultados -Force
```

### 4.5 Verificación rápida de sintaxis (sin ejecutar carga)

```powershell
k6 inspect k6/smoke_test.js
k6 inspect k6/cuscogo_rendimiento_integral.js
```

---

## 5. Interpretación del resultado

En la salida de k6, revisar en este orden:

1. `checks.........................: 100.00%` → debe ser `> 95%`.
2. `http_req_duration... p(95)=...` → debe ser `< 800 ms`.
3. `group_duration` por módulo → comparar el `p(95)` de cada `group()` contra el global para detectar si un módulo (por ejemplo CUS-06 por caché/fallback) degrada al resto.
4. Buscar `http_req_failed` y cualquier check con `sin HTTP 500` en rojo → cualquier 500 invalida la prueba aunque el promedio sea bajo.
5. Si aparecen 429 durante la carga, revisar el limiter: significa que se reintentó el login por VU o que se publicaron reseñas; los scripts están diseñados para evitar ambas cosas.

**Dictamen esperado:** `CUMPLE` si `p(95) < 800 ms`, `checks > 95%` y cero HTTP 500. En caso contrario, `NO CUMPLE` con el módulo responsable identificado por `group_duration`.

---

## 6. Validación ejecutada durante la entrega

Se ejecutaron los scripts contra el servidor ya levantado en `http://127.0.0.1:8000` (sin `migrate:fresh --seed`, para no destruir datos existentes):

| Comando | Resultado funcional | Resultado de umbral |
| :--- | :--- | :--- |
| `k6 inspect k6/smoke_test.js` | Sintaxis y opciones correctas (`vus:5`, `duration:10s`) | N/A |
| `k6 inspect k6/cuscogo_rendimiento_integral.js` | Sintaxis y `stages` 15/30/15 correctos | N/A |
| `k6 run k6/smoke_test.js` | **100/100 checks**, 0 HTTP 500 | `p(95)=2.54 s` → **NO CUMPLE** el umbral de 800 ms |
| `k6 run k6/cuscogo_rendimiento_integral.js --stage 2s:1 --stage 2s:2 --stage 1s:0` (reducción solo para validar) | **92/92 checks**, 0 HTTP 500, incluidas sesiones web turista/admin y las 422 controladas | `p(95)=1.49 s` → referencia no representativa de 20 VUs |

**Causa del tiempo observado:** `php artisan serve` es monohilo. Una petición aislada tarda ~0.54–0.72 s en este entorno Windows/Laravel; con 5 VUs concurrentes se encola y el `p(95)` sube a ~2.5 s. No es un fallo funcional: los checks y el centinela de HTTP 500 pasan al 100%.

**Recomendación para medir el umbral real:** ejecutar la misma prueba contra Apache/PHP-FPM de XAMPP (o un servidor con varios workers) apuntando `BASE_URL` al virtual host, y usar `php artisan serve` únicamente para la validación funcional de los scripts. El criterio de aceptación de la ficha se mantiene en `p(95) < 800 ms`.
