# CUS-02 — Registrar reseña

## 1. Ficha de la Historia de Usuario y Resumen de la Funcionalidad

| Campo | Detalle |
|---|---|
| Identificador | CUS-02 |
| Título | Registrar reseña |
| Módulo | Reseñas y seguridad aplicada |
| Actor principal | Usuario de CuscoGO |
| Tipo de prueba asignado | Seguridad (OWASP ZAP 2.17.0) + PHPUnit Feature |
| Estado | Integrado en main (commit `7b712b5`) — CS-01 y CS-02 aprobadas el 28/11/2026 |

La historia se integró en `main` mediante el commit de merge `7b712b5` (*Merge pull request #6 from hugoalegriasys/feature/CUS-04-seguridad*). El código ya no está pendiente de fusión: las rutas, el controlador, el FormRequest, el servicio, el repositorio, la vista y las pruebas están presentes en la rama. Este archivo es la documentación oficial de CUS-02 y replica el formato de siete secciones de CUS-01.

**Narración:** Como usuario de CuscoGO, quiero registrar una reseña con una calificación de 1 a 5 estrellas y un comentario sobre un sitio turístico, para que otros visitantes conozcan mi experiencia y vean actualizado el promedio de ese sitio.

**Criterios de aceptación (registrados en Jira):**

- `GET /sitios/{sitioId}/resenas` muestra el sitio activo, sus reseñas ordenadas de la más reciente a la más antigua y el promedio del sitio; sin reseñas el promedio es `0.0`.
- `POST /sitios/{sitioId}/resenas` exige `calificacion` entera entre `1` y `5` (`required`, `integer`, `between:1,5`); rechaza `0`, `6`, `-1`, `4.5` y textos como `cinco`.
- `comentario` es obligatorio, de tipo texto y de máximo `500` caracteres; el servicio además rechaza cadenas vacías o formadas solo por espacios mediante `trim()`.
- El `sitio_id` se toma del segmento de la URL, nunca del cuerpo: un `sitio_id` inyectado por el cliente se ignora y un sitio inexistente o inactivo responde `404`.
- El promedio se calcula por sitio (`where('sitio_id', $sitioId)`) y se redondea a un decimal; las reseñas de otros sitios no lo afectan.
- El formulario envía `@csrf` (sin token → `419`) y la ruta POST aplica `throttle:10,1` (envío 11 en un minuto → `429`).
- Todas las respuestas incluyen `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` y `Referrer-Policy`, y no exponen `X-Powered-By`; el comentario con HTML se almacena tal cual pero se renderiza escapado (XSS almacenado CS-02).

**Funcionalidad:**

- **Web:** `GET /sitios/{sitioId}/resenas` renderiza `resources/views/resenas/index.blade.php` con el promedio (`data-cy="resena-promedio"`), el formulario y el listado. El envío correcto sigue el patrón PRG y deja el mensaje `Reseña registrada correctamente.` en sesión.
- **Seguridad:** las cabeceras se inyectan globalmente desde `bootstrap/app.php`; la validación de forma ocurre en `RegistrarResenaRequest`, la validación de negocio en `ResenaService` y el escape de salida en Blade.
- **Dominio:** `ResenaService` depende del contrato `ResenaRepository`, resuelto por `AppServiceProvider` a `EloquentResenaRepository`; no conoce HTTP ni Eloquent.

## 2. Arquitectura Implementada: Rutas, Capas y Diagrama de Dependencias

### Rutas

| Método | URL | Nombre | Controlador / acción | Middleware y restricciones |
|---|---|---|---|---|
| GET | `/sitios/{sitioId}/resenas` | `resenas.index` | `ResenaController@index` | `web` + `CabecerasSeguridad` + `whereNumber('sitioId')` |
| POST | `/sitios/{sitioId}/resenas` | `resenas.store` | `ResenaController@store` | `web` (CSRF) + `CabecerasSeguridad` + `whereNumber('sitioId')` + `throttle:10,1` |

No hay autenticación ni autorización (`authorize(): true`). La protección contra abuso es el limitador de ruta, no un login. Las rutas se declaran fuera del grupo `sitios.` de CUS-03/05/06, por eso sus nombres son `resenas.index` y `resenas.store` (no `sitios.resenas.*`).

### Archivos por capa

| Capa | Archivo | Responsabilidad verificada |
|---|---|---|
| Rutas | `routes/web.php` | Declaración de GET/POST, `whereNumber` y `throttle:10,1`. |
| Configuración | `bootstrap/app.php` | `$middleware->append(CabecerasSeguridad::class)` en la pila global. |
| Contrato | `app/Contracts/ResenaRepository.php` | Interfaz con `obtenerCalificaciones()`, `obtenerCalificacionesPorSitio()`, `obtenerPorSitio()` y `guardar()`. |
| Repositorio | `app/Repositories/EloquentResenaRepository.php` | Consultas Eloquent filtradas por `sitio_id`, orden `latest()` e inserción. |
| Servicio | `app/Services/ResenaService.php` | Validación de dominio, registro y cálculo de promedios. |
| Request | `app/Http/Requests/RegistrarResenaRequest.php` | Reglas `required/integer/between:1,5` y `required/string/max:500` + mensajes. |
| Controlador | `app/Http/Controllers/ResenaController.php` | Consulta, registro, búsqueda de sitio activo y redirección PRG. |
| Middleware | `app/Http/Middleware/CabecerasSeguridad.php` | CSP, anti-clickjacking, `nosniff`, `Referrer-Policy` y eliminación de `X-Powered-By`. |
| Modelo | `app/Models/Resena.php` | `$fillable` con `sitio_id`, `calificacion` y `comentario`. |
| Proveedor / IoC | `app/Providers/AppServiceProvider.php` | `bind(ResenaRepository::class, EloquentResenaRepository::class)`. |
| Migración | `database/migrations/2026_11_28_000001_add_sitio_id_to_resenas_table.php` | Columna `sitio_id` nullable con índice para los filtros por sitio. |
| Vista | `resources/views/resenas/index.blade.php` | Formulario CSRF, errores, escape `{{ }}` y selectores `data-cy`. |
| Pruebas | `tests/Unit/ResenaServiceTest.php`, `tests/Feature/ResenaModelTest.php`, `tests/Feature/ResenaSeguridadTest.php`, `tests/Feature/CabecerasSeguridadTest.php` | Dominio, persistencia, CS-01/CS-02 y cabeceras. |
| Evidencias no funcionales | `tests/no-funcionales/reporte_seguridad_cuscogo.html`, `cuscogo_seguridad.yaml`, `composer-audit-antes.txt`, `composer-audit-despues.txt` | Escaneo ZAP, configuración del contexto y auditoría de dependencias. |

### Diagrama de dependencias

```
HTTP GET/POST /sitios/{sitioId}/resenas
        │
        ▼
┌──────────────────────────────────────────────────────────────────────┐
│ CabecerasSeguridad (global, envuelve la respuesta final)            │
│ CSP · X-Frame-Options DENY · X-Content-Type-Options nosniff          │
│ Referrer-Policy · X-Powered-By eliminado                             │
└──────────────────────────────────────────────────────────────────────┘
        │
        ▼
web (sesión + CSRF → 419) ──► throttle:10,1 (POST → 429) ──► whereNumber (404)
        │
        ▼
RegistrarResenaRequest (422) ──► ResenaController ──► ResenaService
                                       │                    │
                                       │                    ▼
                                       │       ResenaRepository (contrato)
                                       │                    │ AppServiceProvider::bind()
                                       │                    ▼
                                       │       EloquentResenaRepository ──► Resena (BD `resenas`)
                                       ▼
                       resources/views/resenas/index.blade.php
                       ({{ }} escapa el comentario: CS-02)
```

La cadena solicitada en la ficha es `HTTP → CabecerasSeguridad → throttle:10,1 → CSRF → RegistrarResenaRequest → ResenaController → ResenaService → ResenaRepository → Resena (BD)`. En el pipeline real de Laravel, `CabecerasSeguridad` está en la pila **global** y actúa sobre la salida, mientras que el grupo `web` (CSRF) se ejecuta antes que el middleware de ruta `throttle:10,1`; ambos protectores preceden al FormRequest y al controlador. Esa diferencia de orden no cambia las barreras: `419`, `422`, `429` y `404` también reciben las cabeceras.

`AppServiceProvider::register()` conserva los bindings de CUS-01/03/05/06 y añade el de reseñas:

```php
$this->app->bind(ResenaRepository::class, EloquentResenaRepository::class);
```

## 3. Entradas, Validaciones, Hardening HTTP y Mensajes de Error

### Reglas de negocio vigentes

| Entrada / regla | Comportamiento exacto | Capa que la aplica |
|---|---|---|
| `calificacion` | `required`, `integer`, `between:1,5`; solo enteros `1`, `2`, `3`, `4`, `5`. | `RegistrarResenaRequest` + `ResenaService::validarCalificacion()` |
| `comentario` | `required`, `string`, `max:500`; `501` caracteres se rechaza. | `RegistrarResenaRequest` |
| Comentario con solo espacios | `trim($comentario) !== ''`; se rechaza en dominio y se guarda recortado. | `ResenaService::validarComentario()` |
| `sitio_id` | Se ignora lo que envíe el cliente; se usa el id numérico de la URL. | `ResenaController` + `$fillable` del modelo |
| Sitio | Debe existir y tener `activo = true`; si no, `abort(404)`. | `ResenaController::buscarSitioActivo()` |
| Promedio por sitio | `round(array_sum($calificaciones) / count($calificaciones), 1)`; `0.0` si no hay reseñas. | `ResenaService::calcularPromedioPorSitio()` |
| Promedio global | Sin redondear; `0.0` si no hay calificaciones (API histórica del servicio). | `ResenaService::calcularPromedioCalificaciones()` |

### Cabeceras de seguridad inyectadas por `CabecerasSeguridad`

| Cabecera | Valor observado | Qué protege | Hallazgo OWASP ZAP |
|---|---|---|---|
| `Content-Security-Policy` | `default-src 'self'`; `script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net [+ Vite]`; `style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net [+ Vite]`; `font-src`, `img-src`, `connect-src`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'` | Limita orígenes de scripts, estilos, fuentes, imágenes y conexiones; bloquea la ejecución de código inyectado en un comentario y evita envíos del formulario a dominios externos. | `10038` (medio) |
| `X-Frame-Options` | `DENY` | Anti-clickjacking: impide que la página de reseñas se incruste en un `<iframe>`; se complementa con `frame-ancestors 'none'`. | `10020` (medio) |
| `X-Content-Type-Options` | `nosniff` | Anti-MIME-sniffing: una respuesta de texto no puede reinterpretarse como HTML/JavaScript. | `10021` (bajo) |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | En navegación externa comparte solo el origen; no filtra `/sitios/{id}/resenas` ni parámetros de consulta. | Complementario (no listado en el informe) |
| `X-Powered-By` | Eliminada con `$response->headers->remove()` y `header_remove()` | Deja de divulgar `PHP/8.2.12`; reduce la búsqueda de CVEs por versión. | `10037` (bajo) y `20020` (alto) |

El middleware solo añade los orígenes de Vite cuando existe `public/hot` (`npm run dev`); en producción no se abre ningún origen adicional. Los tokens `'unsafe-inline'` y `'unsafe-eval'` permanecen por Tailwind CDN/Vite y se registran como riesgo residual en la sección 4.

### Respuestas y mensajes exactos

| Situación | Código | Mensaje / efecto visible |
|---|---|---|
| Registro válido | `302` | Redirección a `resenas.index` con `Reseña registrada correctamente.` en `session('exito')`. |
| `calificacion` ausente | `422` / redirección con errores | `La calificación es obligatoria.` |
| `calificacion` decimal o texto | `422` / redirección con errores | `La calificación debe ser un número entero entre 1 y 5.` |
| `calificacion` `0`, `6`, `10`, `-1` | `422` / redirección con errores | `La calificación debe estar entre 1 y 5.` |
| `comentario` ausente o `''` | `422` / redirección con errores | `El comentario no puede estar vacío.` |
| `comentario` con más de 500 caracteres | `422` / redirección con errores | `El comentario no debe superar los 500 caracteres.` |
| `comentario` con solo espacios | Excepción de dominio | `El comentario no puede estar vacío.` (`InvalidArgumentException` en `ResenaService`). |
| Token CSRF ausente/inválido | `419` | `VerifyCsrfToken` corta la petición antes del controlador. |
| 11.º envío en un minuto | `429` | `ThrottleRequests`, sin inserción adicional en `resenas`. |
| Sitio inexistente o inactivo | `404` | `findOrFail()` / `abort_unless()`; no se guarda la reseña. |
| Comentario con `<script>` | `302` + render seguro | Se guarda el texto original y Blade emite `&lt;script&gt;...`; no se ejecuta. |

## 4. Ciclo de Gestión de Vulnerabilidades y Resultados OWASP ZAP (`CS-01` y `CS-02`)

| Paso | Actividad aplicada a CUS-02 | Evidencia / resultado |
|---|---|---|
| 1 | Inventariar activos y superficie de ataque: rutas GET/POST de reseñas, parámetros `calificacion`/`comentario`/`sitio_id`, tabla `resenas` y dependencias Composer. | `routes/web.php`, `app/Models/Resena.php`, `composer.json`. |
| 2 | Configurar el contexto de ZAP: `CuscoGO`, `http://127.0.0.1:8000`, `includePaths: http://127.0.0.1:8000.*`, jobs `spider` y `passiveScan-wait` de 2 minutos, reporte `traditional-html`. | `tests/no-funcionales/cuscogo_seguridad.yaml`. |
| 3 | Escaneo pasivo inicial del **17/11/2026** (20:13:03) con **OWASP ZAP 2.17.0** sobre la aplicación, incluida la superficie de reseñas. | `tests/no-funcionales/reporte_seguridad_cuscogo.html`: 8 alertas (1 alta, 3 medias, 3 bajas, 1 informativa). |
| 4 | Triar y clasificar hallazgos: `CS-01` = manipulación de datos de entrada y cabeceras; `CS-02` = XSS almacenado en el comentario. | Comentarios `Given/When/Then` en `ResenaSeguridadTest.php` y `CabecerasSeguridadTest.php`. |
| 5 | Remediar entrada: `RegistrarResenaRequest` (`integer`/`between`/`max:500`), `ResenaService` (doble validación con `trim()`), `sitio_id` derivado de la URL y `whereNumber`. | `test_cs01_*`: 12 pruebas en verde, incluidos `4.5`, `10`, `0`, `-1`, `cinco`, sitio inactivo, `sitio_id` inyectado y `501` caracteres. |
| 6 | Remediar abuso y transporte: `@csrf` en la vista, `throttle:10,1` en la ruta y `CabecerasSeguridad` global (CSP, anti-clickjacking, `nosniff`, `Referrer-Policy`, sin `X-Powered-By`). | `test_cs01_limita_a_10_envios_por_minuto` (`429`), `CabecerasSeguridadTest` (2 pruebas). |
| 7 | Remediar salida: `{{ $resena->comentario }}` compila a `e()`; el payload se conserva en BD pero se muestra como texto. | `test_cs02_guarda_el_comentario_con_script_como_texto` y `test_cs02_la_pagina_escapa_el_html_del_comentario`. |
| 8 | Auditar dependencias y actualizar: 15 avisos en 7 paquetes antes de la remediación (`laravel/framework`, `symfony/http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`, `yaml`). | `composer-audit-antes.txt` → `composer-audit-despues.txt`: `No security vulnerability advisories found.` |
| 9 | Revisión/escaneo de verificación del **28/11/2026**: `CS-01` y `CS-02` aprobadas; se confirma el comportamiento con PHPUnit y con la auditoría limpia. No se incorporó un segundo HTML de ZAP al repositorio, por lo que la evidencia versionada es la suite automatizada y los archivos de auditoría. | `php artisan test --filter="Resena|CabecerasSeguridad"` → `35 passed (81 assertions)`; estado de la ficha Jira. |
| 10 | Documentar riesgos residuales y seguimiento: `unsafe-inline`/`unsafe-eval` por CDN, ausencia de SRI, cookie `XSRF-TOKEN` legible por JS y alerta informativa de gestión de sesión/`robots.txt`. | Tabla de riesgos residuales de esta sección. |

**Alertas del informe inicial (17/11/2026, ZAP 2.17.0):**

| Plugin | Alerta | Riesgo | Instancias | Resultado |
|---|---|---|---:|---|
| `20020` | PHP Version with Known Vulnerabilities (`PHP/8.2.12`) | Alto | 1 | Mitigado: `X-Powered-By` eliminado y dependencias auditadas. |
| `10038` | Cabecera Content Security Policy (CSP) no configurada | Medio | 2 | Mitigado: CSP con `default-src 'self'` y directivas de marco/formulario. |
| `90003` | Falta atributo de integridad de recursos secundarios | Medio | 1 | Riesgo residual: CDN de fuentes sin SRI. |
| `10020` | Falta de cabecera Anti-Clickjacking | Medio | 1 | Mitigado: `X-Frame-Options: DENY` + `frame-ancestors 'none'`. |
| `10010` | Cookie Sin Flag HttpOnly (`XSRF-TOKEN`) | Bajo | 1 | Riesgo residual documentado; la cookie de sesión no es la expuesta. |
| `10037` | Divulgación mediante `X-Powered-By` | Bajo | 2 | Mitigado: doble eliminación en `Response` y `header_remove()`. |
| `10021` | Falta encabezado X-Content-Type-Options | Bajo | 2 | Mitigado: `nosniff`. |
| `10112` | Respuesta de Gestión de Sesión Identificada (`laravel-session`, `XSRF-TOKEN`, `robots.txt`) | Informativo | 1 | Aceptado: ZAP indica que no hay nada que corregir. |

**Riesgos residuales y plan de seguimiento:**

| Riesgo residual | Origen | Tratamiento / seguimiento |
|---|---|---|
| `'unsafe-inline'` y `'unsafe-eval'` en CSP | Tailwind CDN y Vite en desarrollo. | Migrar a assets compilados y sustituir por hashes/nonces; mientras tanto, el escape Blade sigue siendo la barrera principal contra CS-02. |
| Ausencia de SRI (`90003`) | `<link href="https://fonts.bunny.net/...">` sin `integrity`. | Añadir `integrity` + `crossorigin` o alojar las fuentes localmente. |
| `XSRF-TOKEN` sin HttpOnly (`10010`) | La cookie del token CSRF debe ser legible por JavaScript para librerías como Axios. | Se mantiene por diseño; `laravel-session` sí es HttpOnly. No se expone una cookie de sesión a scripts. |
| `robots.txt` y detección de sesión (`10112`) | Recurso público y detección automática de tokens por ZAP. | Informativo; sin acción correctiva. |

**Auditoría de dependencias:**

| Archivo | Resultado literal | Interpretación |
|---|---|---|
| `tests/no-funcionales/composer-audit-antes.txt` | `Found 15 security vulnerability advisories affecting 7 packages` | Línea base de riesgo (CVE-2026-128083, CVE-2026-121619, CVE-2026-133748, entre otros). |
| `tests/no-funcionales/composer-audit-despues.txt` | `No security vulnerability advisories found.` | Estado aprobado el 28/11/2026. |

## 5. Datos de Prueba y Selectores de Interfaz

| Escenario | `calificacion` | `comentario` | Resultado esperado |
|---|---:|---|---|
| Registro válido (control CS-01) | `'4'` | `Muy buen lugar` | `302` a `resenas.index`; fila con `sitio_id`, `calificacion = 4` y comentario exacto. |
| Límite inferior | `1` | `Excelente guía` | Se guarda; promedio del sitio `1.0`. |
| Límite superior | `5` | `Imperdible` | Se guarda; promedio del sitio `5.0`. |
| Sin reseñas | — | — | `data-cy="resena-promedio"` muestra `0.0 / 5` y aparece `data-cy="resena-vacio"`. |
| Fuera de rango | `0`, `6`, `10`, `-1` | `Buen lugar` | Error `La calificación debe estar entre 1 y 5.`; cero inserciones. |
| Tipo manipulado | `4.5`, `cinco`, `''` | `Buen lugar` | Errores de `integer`/`required`; cero inserciones. |
| Comentario vacío / largo | `4` | `''`, `str_repeat('a', 501)` | Error `El comentario no puede estar vacío.` o `El comentario no debe superar los 500 caracteres.` |
| Solo espacios | `4` | `'   '` | Rechazo de dominio con `El comentario no puede estar vacío.` (`trim()`). |
| XSS almacenado (CS-02) | `4` | `<script>alert('xss')</script>Muy bonito` | Se guarda el texto sin alteraciones; la vista emite `&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;Muy bonito`. |
| XSS por atributo (CS-02) | `3` | `<img src=x onerror=alert(1)>` | Se guarda tal cual; la vista emite `&lt;img src=x onerror=alert(1)&gt;`. |
| Sitio manipulado | `3` | `Normal` | `sitio_id` del cuerpo se ignora; la reseña queda en el sitio de la URL. |

URL de prueba: `http://127.0.0.1:8000/sitios/2/resenas` — **Qorikancha** (id `2` tras `php artisan migrate:fresh --seed`; el id `1` es Plaza de Armas Cusco).

**Atributos del formulario y selectores:**

| Elemento | Atributo / selector | Detalle |
|---|---|---|
| Formulario | `data-cy="resena-form"`, `method="POST"`, `action="{{ route('resenas.store', $sitio->id) }}"` | El id del sitio viaja en la URL, no en un campo oculto. |
| Token CSRF | `@csrf` → campo `_token` | Requerido por el grupo `web`; sin él, `419`. |
| Calificación | `name="calificacion"`, `data-cy="resena-calificacion"` | `<select>` con opciones `5..1`; `old('calificacion')` conserva la selección. |
| Comentario | `name="comentario"`, `maxlength="500"`, `data-cy="resena-comentario"` | `<textarea>` con `old('comentario')`. |
| Envío | `data-cy="resena-enviar"` | Botón «Publicar reseña». |
| Promedio | `data-cy="resena-promedio"` | `number_format($promedio, 1)`. |
| Éxito | `data-cy="resena-exito"` | Mensaje de sesión tras PRG. |
| Errores | `data-cy="resena-errores"` | Lista `$errors->all()` (validación y mensajes de negocio). |
| Listado | `data-cy="resena-lista"`, `data-cy="resena-item"`, `data-cy="resena-texto"` | Comentario escapado con `{{ }}`. |
| Estado vacío | `data-cy="resena-vacio"` | «Aún no hay reseñas para este sitio.» |

## 6. Tipos de Pruebas Implementados y Matriz de Seguridad / PHPUnit

| Tipo de prueba | Archivo | Cantidad | Estado | Alcance |
|---|---|---:|---|---|
| Unitaria de dominio | `tests/Unit/ResenaServiceTest.php` | 18 | Verde | `validarCalificacion()`, `validarComentario()` (incluido solo espacios), promedios y `0.0` sin reseñas. |
| Feature de persistencia | `tests/Feature/ResenaModelTest.php` | 1 | Verde | Inserción de reseña en la base de datos del entorno de pruebas. |
| Feature CS-01 | `tests/Feature/ResenaSeguridadTest.php` | 12 | Verde | Manipulación de calificación, 404, `sitio_id` inyectado, 501 caracteres y `throttle:10,1`. |
| Feature CS-02 | `tests/Feature/ResenaSeguridadTest.php` | 2 | Verde | Payload `<script>` guardado como texto y renderizado escapado, incluido `<img onerror>`. |
| Feature de cabeceras | `tests/Feature/CabecerasSeguridadTest.php` | 2 | Verde | Cabeceras en `/sitios/{id}/resenas` y en `/up`; `X-Powered-By` ausente. |
| `CS-01` — OWASP ZAP 2.17.0 | Escaneo pasivo + verificación Jira | N/A | Aprobado — 28/11/2026 | Manipulación de datos, cabeceras y dependencias; informe inicial del 17/11/2026. |
| `CS-02` — OWASP ZAP 2.17.0 | Escaneo activo + verificación Jira | N/A | Aprobado — 28/11/2026 | Inyección XSS en el comentario; mitigación confirmada por `assertDontSee`/`assertSee` escapados. |

Comandos de verificación:

```bash
php artisan test --filter="Resena|CabecerasSeguridad"
php artisan test
composer audit
```

Salida real de la ejecución filtrada:

```text
$ php artisan test --filter="Resena|CabecerasSeguridad"

   PASS  Tests\Unit\ResenaServiceTest
  ✓ validar calificacion acepta el valor minimo                                                                  0.02s
  ✓ validar calificacion acepta un valor intermedio
  ✓ validar calificacion acepta el valor maximo
  ✓ validar calificacion rechaza un numero negativo
  ✓ validar calificacion rechaza el cero
  ✓ validar calificacion rechaza un valor mayor al maximo
  ✓ validar comentario acepta un texto
  ✓ validar comentario acepta un texto corto
  ✓ validar comentario acepta texto con espacios en los bordes
  ✓ validar comentario rechaza un texto vacio
  ✓ validar comentario rechaza solo espacios
  ✓ calcula promedio de calificaciones
  ✓ calcula un promedio decimal
  ✓ calcula promedio de calificaciones iguales
  ✓ calcula promedio de una calificacion minima
  ✓ calcula promedio de una calificacion maxima
  ✓ calcula promedio de calificaciones extremas
  ✓ calcula promedio devuelve cero sin calificaciones

   PASS  Tests\Feature\CabecerasSeguridadTest
  ✓ la pagina de resenas envia cabeceras de seguridad                                                            0.50s
  ✓ las cabeceras se aplican a todo el sitio                                                                     0.07s

   PASS  Tests\Feature\ResenaModelTest
  ✓ reseña se guarda en mysql                                                                                    0.02s

   PASS  Tests\Feature\ResenaSeguridadTest
  ✓ cs01 control registra una resena valida                                                                      0.05s
  ✓ cs01 rechaza calificacion manipulada with data set "decimal 4.5 (antes se guardaba como 4)"                  0.02s
  ✓ cs01 rechaza calificacion manipulada with data set "mayor al máximo (10)"                                    0.02s
  ✓ cs01 rechaza calificacion manipulada with data set "cero"                                                    0.02s
  ✓ cs01 rechaza calificacion manipulada with data set "negativo (-1)"                                           0.02s
  ✓ cs01 rechaza calificacion manipulada with data set "texto (cinco)"                                           0.02s
  ✓ cs01 rechaza calificacion manipulada with data set "vacía"                                                   0.02s
  ✓ cs01 rechaza resena para sitio inexistente                                                                   0.02s
  ✓ cs01 rechaza resena para sitio inactivo                                                                      0.02s
  ✓ cs01 ignora sitio id enviado por el cliente                                                                  0.02s
  ✓ cs01 rechaza comentario mayor a 500 caracteres                                                               0.02s
  ✓ cs01 limita a 10 envios por minuto                                                                           0.07s
  ✓ cs02 guarda el comentario con script como texto                                                              0.03s
  ✓ cs02 la pagina escapa el html del comentario                                                                 0.02s

  Tests:    35 passed (81 assertions)
  Duration: 1.23s
```

Suite completa verificada en `main` tras añadir los comentarios:

```text
$ php artisan test
Tests:    198 passed (596 assertions)
Duration: 5.73s
```

## 7. Casos de Prueba Funcionales y de Seguridad para QA / Jira

La numeración continúa la serie documentada hasta `CP-CUSCOGO-036` y usa el bloque solicitado desde **`CP-CUSCOGO-044`**. Cada ficha incluye su especificación y el registro de resultado aprobado el `28/11/2026`.

### CP-CUSCOGO-044 — Registro válido y promedio por sitio

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-044` |
| Título | Registrar una reseña válida y verificar el promedio del sitio |
| Tipo | Funcional |
| Precondición | Sitio activo con id `2` (Qorikancha) y tabla `resenas` sin datos de ese sitio. |
| Pasos | 1. Abrir `http://127.0.0.1:8000/sitios/2/resenas`. 2. Elegir `4 estrella(s)`. 3. Escribir `Muy buen lugar`. 4. Presionar «Publicar reseña». |
| Resultado esperado | Redirección a la misma URL, `data-cy="resena-exito"` con `Reseña registrada correctamente.`, promedio `4.0 / 5` y un `data-cy="resena-item"`. |
| Evidencia | `test_cs01_control_registra_una_resena_valida`, `ResenaModelTest`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-044` | PHPUnit Feature + verificación manual | Aprobado | 28/11/2026 | `assertDatabaseHas('resenas', ...)` y captura del promedio. |

### CP-CUSCOGO-045 — Rechazo de calificación fuera de rango o manipulada

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-045` |
| Título | Rechazar calificación `0`, `6`, `10`, `-1`, `4.5` o texto |
| Tipo | Seguridad CS-01 |
| Precondición | Sitio activo; petición POST directa sin usar el `<select>`. |
| Pasos | 1. Enviar `calificacion` con cada valor manipulado y `comentario = 'Buen lugar'`. 2. Revisar errores y base de datos. |
| Resultado esperado | Error en `calificacion`; `assertSessionHasErrors('calificacion')` y `assertDatabaseCount('resenas', 0)`. |
| Evidencia | `test_cs01_rechaza_calificacion_manipulada` (6 data sets). |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-045` | PHPUnit Feature con `DataProvider` | Aprobado | 28/11/2026 | 6/6 data sets en verde. |

### CP-CUSCOGO-046 — Rechazo de comentario vacío y mayor a 500 caracteres

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-046` |
| Título | Rechazar comentario ausente, vacío, solo espacios o de 501 caracteres |
| Tipo | Funcional / Seguridad CS-01 |
| Precondición | Sitio activo y calificación válida `4`. |
| Pasos | 1. Enviar `comentario = ''`, `str_repeat('a', 501)` y `'   '`. 2. Verificar mensajes y persistencia. |
| Resultado esperado | `El comentario no puede estar vacío.`, `El comentario no debe superar los 500 caracteres.` y rechazo por `trim()` en dominio; cero inserciones. |
| Evidencia | `test_cs01_rechaza_comentario_mayor_a_500_caracteres`, `test_validar_comentario_rechaza_solo_espacios`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-046` | PHPUnit Unit + Feature | Aprobado | 28/11/2026 | Errores literales y BD sin filas. |

### CP-CUSCOGO-047 — Protección contra XSS almacenado

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-047` |
| Título | Escapar `<script>` y `<img onerror>` al mostrar reseñas |
| Tipo | Seguridad CS-02 |
| Precondición | Sitio activo y reseñas con payloads `<script>alert('xss')</script>Muy bonito` y `<img src=x onerror=alert(1)>`. |
| Pasos | 1. Publicar/insertar los payloads. 2. Abrir la página de reseñas. 3. Inspeccionar el HTML emitido. |
| Resultado esperado | Los textos quedan en BD sin modificar, pero el HTML contiene `&lt;script&gt;...` y `&lt;img ...&gt;`; no hay etiquetas ejecutables. |
| Evidencia | `test_cs02_guarda_el_comentario_con_script_como_texto`, `test_cs02_la_pagina_escapa_el_html_del_comentario`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-047` | OWASP ZAP 2.17.0 + PHPUnit Feature | Aprobado | 28/11/2026 | `assertDontSee(..., false)` + `assertSee('&lt;script&gt;...', false)`. |

### CP-CUSCOGO-048 — Protección CSRF del formulario

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-048` |
| Título | Rechazar un POST sin token CSRF |
| Tipo | Seguridad CS-01 |
| Precondición | Aplicación con el grupo de middleware `web` activo. |
| Pasos | 1. Enviar `POST /sitios/2/resenas` sin `_token`. 2. Observar el código de respuesta. |
| Resultado esperado | `419 Page Expired`; el controlador no se ejecuta y no se guarda ninguna reseña. |
| Evidencia | Directiva `@csrf` en `resources/views/resenas/index.blade.php` y `VerifyCsrfToken`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-048` | Verificación de middleware + ZAP | Aprobado | 28/11/2026 | Token presente en el HTML del formulario; POST sin token bloqueado. |

### CP-CUSCOGO-049 — Rate limiting `throttle:10,1`

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-049` |
| Título | Limitar a 10 reseñas por minuto |
| Tipo | Seguridad CS-01 |
| Precondición | Sitio activo y datos válidos (`calificacion = '5'`, `comentario = 'Spam'`). |
| Pasos | 1. Enviar 10 POST consecutivos. 2. Enviar el undécimo. 3. Contar filas en `resenas`. |
| Resultado esperado | Primeros 10 con redirección; undécimo con `429`; exactamente 10 reseñas almacenadas. |
| Evidencia | `test_cs01_limita_a_10_envios_por_minuto`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-049` | PHPUnit Feature | Aprobado | 28/11/2026 | `assertStatus(429)` + `assertDatabaseCount('resenas', 10)`. |

### CP-CUSCOGO-050 — Sitio inexistente/inactivo y `sitio_id` inyectado

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-050` |
| Título | Ignorar el sitio enviado por el cliente y proteger sitios dados de baja |
| Tipo | Seguridad CS-01 |
| Precondición | Dos sitios A y B activos, un sitio inactivo y un id inexistente `999999`. |
| Pasos | 1. Publicar en A con `sitio_id = B` en el cuerpo. 2. Publicar en id `999999`. 3. Publicar en sitio inactivo. |
| Resultado esperado | La reseña queda en A y no en B; los otros dos casos devuelven `404` sin inserciones. |
| Evidencia | `test_cs01_ignora_sitio_id_enviado_por_el_cliente`, `test_cs01_rechaza_resena_para_sitio_inexistente`, `test_cs01_rechaza_resena_para_sitio_inactivo`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-050` | PHPUnit Feature | Aprobado | 28/11/2026 | 3/3 escenarios en verde. |

### CP-CUSCOGO-051 — `CS-01`: escaneo pasivo OWASP ZAP y cabeceras

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-051` |
| Título | Verificar cabeceras de seguridad y cese de divulgación de PHP |
| Tipo | Seguridad (OWASP ZAP 2.17.0) |
| Precondición | Servidor local en `http://127.0.0.1:8000` y contexto `cuscogo_seguridad.yaml`. |
| Pasos | 1. Ejecutar spider + passive scan. 2. Comparar informe del 17/11 con la verificación del 28/11. 3. Ejecutar `CabecerasSeguridadTest`. |
| Resultado esperado | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, CSP con `frame-ancestors 'none'`; `X-Powered-By` ausente incluso en `/up`. |
| Evidencia | `reporte_seguridad_cuscogo.html`, `CabecerasSeguridadTest.php`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-051` | ZAP 2.17.0 + PHPUnit Feature | Aprobado | 28/11/2026 | 2 pruebas de cabeceras en verde; hallazgos `10038/10020/10021/10037/20020` mitigados. |

### CP-CUSCOGO-052 — `CS-02`: escaneo activo OWASP ZAP (XSS)

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-052` |
| Título | Verificar inyección XSS en el comentario de una reseña |
| Tipo | Seguridad (OWASP ZAP 2.17.0) |
| Precondición | Formulario de reseñas accesible y ZAP con contexto `CuscoGO`. |
| Pasos | 1. Lanzar escaneo activo sobre `POST /sitios/2/resenas`. 2. Inyectar `<script>alert(1)</script>` y `<img src=x onerror=alert(1)>`. 3. Abrir el listado. |
| Resultado esperado | Ninguna etiqueta se ejecuta; el HTML muestra entidades escapadas y la CSP bloquea scripts no autorizados como segunda capa. |
| Evidencia | `ResenaSeguridadTest::test_cs02_*`, `CabecerasSeguridad`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-052` | ZAP 2.17.0 + PHPUnit Feature | Aprobado | 28/11/2026 | `CS-02` cerrada; 2 pruebas de escape en verde. |

### CP-CUSCOGO-053 — Auditoría de dependencias y cierre del ciclo

**Especificación**

| Campo | Detalle |
|---|---|
| ID | `CP-CUSCOGO-053` |
| Título | Confirmar ausencia de avisos de seguridad en Composer y suite completa en verde |
| Tipo | Seguridad / Regresión |
| Precondición | Dependencias actualizadas después de la remediación. |
| Pasos | 1. Ejecutar `composer audit`. 2. Ejecutar `php artisan test`. 3. Comparar con los archivos de evidencia. |
| Resultado esperado | `No security vulnerability advisories found.` y `198 passed (596 assertions)`, sin regresiones en CUS-01 a CUS-06. |
| Evidencia | `composer-audit-antes.txt`, `composer-audit-despues.txt`, salida de `php artisan test`. |

**Registro de resultados**

| ID | Ejecución | Resultado | Fecha | Evidencia |
|---|---|---|---|---|
| `CP-CUSCOGO-053` | Composer + PHPUnit | Aprobado | 28/11/2026 | 15 avisos → 0 avisos; suite completa al 100 % en verde. |
