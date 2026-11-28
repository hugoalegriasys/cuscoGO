# Gestión de Imágenes y Catálogo de Sitios Patrimoniales

## 1. Ficha de documentación y resumen de la funcionalidad

| Campo | Detalle |
|---|---|
| Identificador | Transversal a CUS-03, CUS-05 y CUS-06 |
| Título | Gestión de Imágenes y Catálogo de Sitios Patrimoniales |
| Módulo | Catálogo, disponibilidad, cercanía y presentación visual |
| Estado | Implementado y verificado en `main` |
| Commits base | `62d9f1d`, `1698ae6`, `f44408e` |
| Fuentes de verdad | `config/sitios_imagenes.php`, `database/seeders/DatabaseSeeder.php`, `database/seeders/SitioSeeder.php`, `resources/views/sitios/partials/imagen.blade.php` |

Esta documentación describe el comportamiento real del código en la rama `main`. La cifra relevante no es “16 sitios registrados”: el catálogo patrimonial siembra **17 sitios** y el mapa de fotografías contiene **16 entradas**. Un sitio, `Museo Nacional de Arqueología`, no tiene imagen asignada y sirve para verificar el fallback.

**Criterios de aceptación verificados:**

- Las fotografías viven en `public/images` y se resuelven por `Str::slug($nombre)` contra `config('sitios_imagenes.imagenes')`.
- El catálogo `sitios_patrimoniales` contiene 17 sitios: 12 arqueológicos y 5 museos.
- El conjunto operativo `sitios` contiene 6 registros con `sensor_id` y/o coordenadas; no es el catálogo patrimonial.
- Sin imagen configurada, la vista conserva un degradado institucional y el ícono `account_balance`.
- La hora del catálogo usa `America/Lima` por defecto, de modo que 17:00 UTC se muestra como 12:00.
- Las pruebas automatizadas usan factories y subconjuntos deliberados; no todos los grupos ven los 17 sitios sembrados.

**Nota de trazabilidad:** si una revisión anterior mencionó “16 sitios”, esa cifra corresponde a las 16 fotografías del mapa `sitios_imagenes.imagenes`, no al total de registros del catálogo. La declaración literal en `database/seeders/DatabaseSeeder.php:33` es `quedan 17 sitios (12 arqueológicos y 5 museos)`.

## 2. Arquitectura implementada: rutas, configuración y archivos por capa

### Rutas

| Método | URI | Nombre | Controlador | Fuente |
|---|---|---|---|---|
| `GET\|HEAD` | `/sitios` | `sitios.index` | `SitioPatrimonialController@index` | `routes/web.php:62` |
| `POST` | `/sitios` | `sitios.store` | `SitioPatrimonialController@store` | `routes/web.php:62` |
| `GET\|HEAD` | `/sitios/create` | `sitios.create` | `SitioPatrimonialController@create` | `routes/web.php:62` |
| `GET\|HEAD` | `/sitios/{sitio}` | `sitios.show` | `SitioPatrimonialController@show` | `routes/web.php:62` |
| `PUT\|PATCH` | `/sitios/{sitio}` | `sitios.update` | `SitioPatrimonialController@update` | `routes/web.php:62` |
| `DELETE` | `/sitios/{sitio}` | `sitios.destroy` | `SitioPatrimonialController@destroy` | `routes/web.php:62` |
| `GET\|HEAD` | `/sitios/{sitio}/edit` | `sitios.edit` | `SitioPatrimonialController@edit` | `routes/web.php:62` |
| `POST` | `/sitios/{sitio}/verificar` | `sitios.verificar` | `SitioPatrimonialController@verificar` | `routes/web.php:65-66` |
| `GET\|HEAD` | `/sitios/disponibilidad` | `sitios.disponibilidad.index` | `DisponibilidadController@index` | `routes/web.php:45-46` |
| `POST` | `/sitios/disponibilidad/evaluar` | `sitios.disponibilidad.evaluar` | `DisponibilidadController@evaluar` | `routes/web.php:47-48` |
| `GET\|HEAD` | `/sitios/cercanos` | `sitios.cercanos` | `CercaniaController@index` | `routes/web.php:40-41` |
| `POST` | `/sitios/cercanos` | `sitios.cercanos.buscar` | `CercaniaController@buscarWeb` | `routes/web.php:42-43` |
| `GET\|HEAD` | `/sitios/telemetria` | `sitios.telemetria.index` | `TelemetriaController@index` | `routes/web.php:51-52` |
| `POST` | `/api/disponibilidad/evaluar` | `api.disponibilidad.evaluar` | `DisponibilidadController@evaluar` | `routes/api.php:11-12` |
| `GET\|POST` | `/api/sitios/cercanos` | `api.sitios.cercanos` | `CercaniaController@buscarApi` | `routes/api.php:18-19` |
| `GET\|HEAD` | `/api/sitios/{sitio}/telemetria` | `api.sitios.telemetria` | `TelemetriaController@showApi` | `routes/api.php:26-28` |

El parámetro `{sitio}` tiene un binding condicional en `routes/web.php:21-29`: si la URI empieza por `api/sitios/` y termina en `/telemetria`, resuelve `App\Models\Sitio`; en cualquier otro caso resuelve `App\Models\SitioPatrimonial`.

### Archivos por capa

| Capa | Archivo | Responsabilidad literal |
|---|---|---|
| Configuración | `config/sitios_imagenes.php` | Mapa `slug` -> archivo de `public/images`. |
| Configuración | `config/app.php:69` | `'timezone' => env('APP_TIMEZONE', 'America/Lima')`. |
| Configuración | `.env.example:6` | `APP_TIMEZONE=America/Lima`. |
| Datos | `database/seeders/DatabaseSeeder.php:37-181` | 17 sitios patrimoniales con `updateOrCreate` por `nombre`. |
| Datos | `database/seeders/SitioSeeder.php:31-132` | 6 sitios operativos, lecturas iniciales y horarios. |
| Modelo | `app/Models/SitioPatrimonial.php` | Catálogo con `fillable`, casts, accessors/mutators de hora y `scopeActivos`. |
| Modelo | `app\Models\Sitio.php` | Sitios operativos con `slug`, `sensor_id`, coordenadas, `horarios()` y `aforoLecturas()`. |
| Controlador | `app/Http/Controllers/SitioPatrimonialController.php` | CRUD del catálogo y evaluación AJAX `verificar`. |
| Controlador | `app/Http/Controllers/DisponibilidadController.php` | Formulario/API con `ZONA_HORARIA = 'America/Lima'`. |
| Vista | `resources/views/sitios/index.blade.php` | Tarjetas del catálogo; incluye el partial de imagen. |
| Vista | `resources/views/sitios/show.blade.php` | Detalle del sitio patrimonial; incluye el partial de imagen. |
| Vista | `resources/views/sitios/partials/imagen.blade.php` | Resolución de imagen por slug y fallback visual. |
| Vista | `resources/views/sitios/disponibilidad.blade.php` | Selector de sitios operativos y vista previa de imagen. |
| Assets | `vite.config.js`, `resources/css/app.css` | Compilación de estilos Tailwind y tokens del diseño editorial. |

### Diagrama de dependencias

```
DatabaseSeeder (17 sitios patrimoniales)
        |
        v
SitioPatrimonial.nombre
        |
        v  Str::slug($nombre)
config('sitios_imagenes.imagenes') ---> public/images/<archivo>
        |                                      |
        | sin entrada                          v
        v                         partial imagen.blade.php
degradado + icono account_balance       |            |
                                        v            v
                              sitios/index     sitios/show
                                             |
SitioSeeder (6 sitios operativos)             v
        |                       disponibilidad.blade.php
        v                         @json($imagenesPorOpcion)
DisponibilidadController --------------------> vista previa por id
```

### Mapa slug -> archivo

La tabla siguiente reproduce literalmente `config/sitios_imagenes.php:14-31`.

| Slug calculado | Archivo en `public/images` |
|---|---|
| `machu-picchu` | `machu-picchu-3.jpg` |
| `qorikancha` | `Qoricancha.jpg` |
| `sacsayhuaman` | `sacsayhuaman.jpg` |
| `salineras-de-maras` | `interna-Salineras-de-Maras-1.jpg` |
| `ollantaytambo` | `Ollantaytambo.jpg` |
| `pisac` | `15-Pisac-nX-2.jpg` |
| `tipon` | `Tipon.jpg` |
| `pikillacta` | `Piquillacta_Archaeological_site_-_street.jpg` |
| `moray` | `Moray_-_Qechuyoq.JPG` |
| `tambomachay` | `Tambomachay.jpg` |
| `qenqo` | `complejo-arqueologico-qenqo_portada.jpg` |
| `puka-pukara` | `puca-pucara-full.jpg` |
| `museo-inka` | `entrada-museo-inka-cusco-sm.jpg` |
| `museo-de-arte-religioso` | `museo-de-arte-religioso.jpg` |
| `museo-de-arte-precolombino` | `Casa_Cabrera_Cusco.jpg` |
| `museo-de-la-coca` | `Museo-de-la-Coca.jpg` |

Los nombres con acento o apóstrofo se normalizan con `Str::slug`: `Tipón` -> `tipon`; `Q'enqo` -> `qenqo`. De ahí que los archivos no copien necesariamente la grafía original del sitio.

## 3. Catálogo sembrado y conjuntos de datos

### Sitios patrimoniales del catálogo (17)

Fuente: `database/seeders/DatabaseSeeder.php:37-181`. La tabla `sitios_patrimoniales` es la que alimenta `GET /sitios` y `GET /sitios/{sitio}`.

| # | Nombre | Grupo | Horario | `activo` | Imagen configurada |
|---:|---|---|---|---|---|
| 1 | Machu Picchu | Arqueológico | 06:00 - 17:00 | `true` | Sí |
| 2 | Qorikancha | Arqueológico | 08:30 - 18:00 | `true` | Sí |
| 3 | Sacsayhuamán | Arqueológico | 07:00 - 18:00 | `true` | Sí |
| 4 | Salineras de Maras | Arqueológico | 08:00 - 17:30 | `false` | Sí |
| 5 | Ollantaytambo | Arqueológico | 07:00 - 17:00 | `true` | Sí |
| 6 | Pisac | Arqueológico | 08:00 - 18:00 | `true` | Sí |
| 7 | Tipón | Arqueológico | 08:00 - 16:00 | `true` | Sí |
| 8 | Pikillacta | Arqueológico | 08:00 - 17:00 | `true` | Sí |
| 9 | Moray | Arqueológico | 08:00 - 17:00 | `true` | Sí |
| 10 | Tambomachay | Arqueológico | 08:00 - 17:00 | `true` | Sí |
| 11 | Q'enqo | Arqueológico | 08:00 - 17:00 | `true` | Sí |
| 12 | Puka Pukara | Arqueológico | 08:00 - 17:00 | `true` | Sí |
| 13 | Museo Inka | Museo | 09:00 - 18:00 | `true` | Sí |
| 14 | Museo de Arte Religioso | Museo | 09:00 - 18:00 | `true` | Sí |
| 15 | Museo de Arte Precolombino | Museo | 10:00 - 18:00 | `true` | Sí |
| 16 | Museo Nacional de Arqueología | Museo | 09:00 - 17:00 | `true` | No |
| 17 | Museo de la Coca | Museo | 10:00 - 18:00 | `true` | Sí |

`Salineras de Maras` tiene imagen pero está inactivo; el catálogo lo muestra como `inactivo` porque `SitioPatrimonial` evalúa `activo` antes que la hora. `Museo Nacional de Arqueología` es el único caso sin entrada en el mapa y por eso ejercita el fallback en `tests/Feature/SitiosImagenesTest.php:110-122`.

### Sitios operativos de CUS-03, CUS-05 y CUS-06 (6)

Fuente: `database/seeders/SitioSeeder.php:31-90`. Esta tabla es `sitios`, distinta de `sitios_patrimoniales`.

| Nombre | `slug` | `sensor_id` | Coordenadas | Lectura histórica inicial |
|---|---|---|---|---|
| Plaza de Armas Cusco | `plaza-de-armas-cusco` | `PA-05` | `-13.5167`, `-71.9781` | 55 |
| Qorikancha | `qorikancha` | `QK-02` | `-13.5200`, `-71.9750` | 45 |
| Sacsayhuaman | `sacsayhuaman` | `SC-03` | `-13.5098`, `-71.9817` | 62 |
| Museo de Arte Religioso | `museo-de-arte-religioso` | `MA-06` | Sin coordenadas | Sin histórico, para demo HTTP 503 |
| Ollantaytambo | `ollantaytambo` | `OL-04` | `-13.2584`, `-72.2633` | 38 |
| Machu Picchu | `machu-picchu` | `MP-01` | `-13.1631`, `-72.5450` | 70 |

`DisponibilidadController@index` consulta solo `Sitio::query()->where('activo', true)->with(['horariosActivos'])->orderBy('nombre')->get()` (`app/Http/Controllers/DisponibilidadController.php:42-46`). Por eso el selector de disponibilidad ve este conjunto de 6 sitios, no los 17 del catálogo patrimonial.

### Por qué los subconjuntos no contradicen el catálogo

- `GET /sitios` muestra los 17 registros de `sitios_patrimoniales` sembrados por `DatabaseSeeder`.
- `GET /sitios/disponibilidad` muestra solo los sitios activos de `sitios` que tengan horario del día; es un formulario operativo, no el catálogo.
- `GET /sitios/cercanos` usa `CercaniaService::buscarSitiosCercanos()` sobre `sitios` con `latitud`/`longitud`; solo 5 de los 6 sitios operativos tienen coordenadas.
- `GET /sitios/telemetria` filtra `whereNotNull('sensor_id')` en `TelemetriaController@index` (`app/Http/Controllers/TelemetriaController.php:62-65`); por eso aparecen los 6 sitios con sensor.
- `tests/Feature/SitiosImagenesTest.php` crea catálogos mínimos con `SitioPatrimonial::factory()` (3, 4 o 1 sitios según el caso) y un conjunto de 4 `Sitio::factory()` para el selector; `RefreshDatabase` garantiza que esas pruebas no dependan del seeder global.
- `tests/Feature/TelemetriaFeatureTest.php` y `tests/Unit/TelemetriaAforoServiceTest.php` construyen sus propios sitios en memoria/SQLite para aislar el sensor y el fallback.

### Idempotencia del seeder

`database/seeders/DatabaseSeeder.php:176-181` usa:

```php
SitioPatrimonial::query()->updateOrCreate(
    ['nombre' => $sitio['nombre']],
    $sitio,
);
```

`database/seeders/SitioSeeder.php:92-96` hace lo propio por `nombre` y añade `['activo' => true]`. Las lecturas y horarios también usan `updateOrCreate`, por lo que ejecutar `php artisan migrate:fresh --seed` dos veces no duplica registros.

## 4. Resolución de imágenes y fallback

### Regla literal

`resources/views/sitios/partials/imagen.blade.php:13-20`:

```php
$archivoImagen = config('sitios_imagenes.imagenes')[\Illuminate\Support\Str::slug($sitio->nombre)] ?? null;
```

```blade
src="{{ asset('images/' . $archivoImagen) }}"
```

La vista recibe `$sitio` de tipo `App\Models\SitioPatrimonial` y `$clase` opcional. La foto se sirve como archivo público estático; no hay columna `imagen`, no hay relación Eloquent y no se consulta la base de datos para resolverla.

### Fallback visual

Cuando no hay entrada en el mapa, el partial aplica:

- Contenedor `relative h-36 w-full overflow-hidden bg-gradient-to-br from-primary via-primary-container to-surface-container sm:h-40`.
- Capa `bg-gradient-to-t from-primary/70 via-primary/10 to-transparent mix-blend-multiply`.
- Ícono `account_balance` en `text-primary-fixed/70`.
- Etiqueta inferior con ícono `place` y `{{ $sitio->nombre }}`.

Si la entrada existe pero el archivo falla, `onerror="this.style.display='none'"` oculta la etiqueta `<img>` y deja visible el degradado. Las imágenes se cargan con `loading="lazy"` y `decoding="async"`.

### Vista previa en disponibilidad

`resources/views/sitios/disponibilidad.blade.php:40-47` construye un mapa indexado por `id`, pero calcula el archivo con la misma regla por nombre:

```php
$archivoOpcion = config('sitios_imagenes.imagenes')[\Illuminate\Support\Str::slug($sitioOpcion->nombre)] ?? null;
$imagenesPorOpcion[(string) $sitioOpcion->getKey()] = $archivoOpcion
    ? asset('images/' . $archivoOpcion)
    : null;
```

Ese mapa se entrega al navegador con `@json($imagenesPorOpcion)` en `:376`. El JavaScript en `:383-413` muestra `vista-previa-sitio`, actualiza `imagen-sitio`, `etiqueta-imagen-sitio` y alterna `sin-imagen-sitio`. Si no hay selección (`idSitio === ''`), la vista previa queda oculta.

### Lo que NO gobierna la imagen

- No se usa `$sitio->id` para buscar el archivo en el catálogo patrimonial.
- No se usa la columna `slug` de `App\Models\Sitio`; esa columna pertenece a los sitios operativos y se usa para CUS-06.
- No se guarda una ruta en `sitios_patrimoniales`.
- No se usa Vite para las fotos: Vite compila `resources/css/app.css` y `resources/js/app.js`; las fotos se sirven desde `public/images`.
- No hay accessor `imagen_url` en `SitioPatrimonial`; el modelo solo expone `horarioAtencion()`, accessors de hora y `scopeActivos`.

### Build y despliegue

`README.md:50-51` marca `npm run build` como obligatorio para los estilos. `README.md:63-65` indica que `public/build` está ignorado por Git, que `Vite manifest not found` se resuelve con `npm ci && npm run build`, y que las fotografías sí están versionadas en `public/images` solo desde `main`. El commit `f44408e` documentó esa distinción.

## 5. Zona horaria del catálogo

| Elemento | Valor literal | Fuente |
|---|---|---|
| Variable de entorno | `APP_TIMEZONE=America/Lima` | `.env.example:6` |
| Configuración Laravel | `'timezone' => env('APP_TIMEZONE', 'America/Lima')` | `config/app.php:69` |
| Constante del controlador | `private const ZONA_HORARIA = 'America/Lima';` | `app/Http/Controllers/DisponibilidadController.php:19` |
| Hora inicial del formulario | `CarbonImmutable::now(self::ZONA_HORARIA)` | `app/Http/Controllers/DisponibilidadController.php:40` |
| Hora sin hora explícita en el servicio | `Carbon::now()->format('H:i')` | `app/Services/DisponibilidadService.php:67` |
| Reloj visible | `HORA EN CUSCO · ... (America/Lima)` | `resources/views/sitios/disponibilidad.blade.php:27` |

La prueba `tests/Feature/ZonaHorariaSitiosTest.php:46-63` fija `2026-11-28 17:00:00` en UTC y comprueba `config('app.timezone') === 'America/Lima'` y `$estado->horaActual === '12:00'`. La prueba `:72-84` verifica que `GET /sitios` renderiza `12:00`.

## 6. Contratos HTTP y ejemplos JSON

### Respuesta 200 de `sitios.verificar`

`EstadoOperatividadDTO::toArray()` define las claves en `app/DTOs/EstadoOperatividadDTO.php:29-38`.

```json
{
  "sitio_id": 2,
  "nombre_sitio": "Qorikancha",
  "estado": "abierto",
  "operativo": true,
  "hora_actual": "12:00",
  "hora_apertura": "08:30",
  "hora_cierre": "18:00",
  "mensaje": "El sitio patrimonial está abierto a las 12:00. Atiende de 08:30 a 18:00."
}
```

### Respuesta 200 de telemetría

`TelemetriaController@showApi` envuelve el DTO en `data` (`app/Http/Controllers/TelemetriaController.php:49`).

```json
{
  "data": {
    "sitio_id": 6,
    "sitio_nombre": "Machu Picchu",
    "sensor_id": "MP-01",
    "ocupacion": 85,
    "stale": false,
    "origen": "iot_vivo",
    "actualizado_en": "2026-11-24 12:30:00"
  }
}
```

### Respuesta 422 de validación

`ConsultarDisponibilidadRequest::failedValidation()` usa `message` y `errors` (`app/Http/Requests/ConsultarDisponibilidadRequest.php:102-109`).

```json
{
  "message": "Los datos proporcionados no son válidos.",
  "errors": {
    "hora_actual": ["La hora a evaluar debe tener el formato HH:MM (00:00 a 23:59)."]
  }
}
```

`VerificarOperatividadRequest::failedValidation()` usa otra envolvente literal (`app/Http/Requests/VerificarOperatividadRequest.php:49-60`):

```json
{
  "exitoso": false,
  "mensaje": "Los datos de consulta enviados no son válidos.",
  "errores": ["La hora de consulta debe tener el formato HH:MM (ejemplo: 10:30) y estar dentro del rango 00:00 a 23:59."]
}
```

### Respuesta 503 sin respaldo

`SensorNoDisponibleException` fija `CODIGO_HTTP = 503` y `CODIGO_ERROR = 'SENSOR_NO_DISPONIBLE'` (`app/Exceptions/SensorNoDisponibleException.php:24-27`).

```json
{
  "message": "El sensor IoT no está disponible en este momento.",
  "error": "SENSOR_NO_DISPONIBLE"
}
```

En web, `render()` redirige atrás con `withErrors(['sensor' => $this->getMessage()])` (`app/Exceptions/SensorNoDisponibleException.php:66-69`).

## 7. Matriz Given / When / Then

Las filas reproducen los comentarios `Given / When / Then` presentes en configuración, vistas y pruebas.

| Dado | Cuando | Entonces | Fuente |
|---|---|---|---|
| Las fotografías viven en `public/images` | Una vista necesita la imagen de un sitio | Consulta el mapa por `Str::slug($nombre)`; sin entrada aplica degradado/ícono | `config/sitios_imagenes.php:6-11` |
| Cada sitio puede tener fotografía propia | Se renderiza la tarjeta en listado o detalle | Muestra la imagen correspondiente; si falla, conserva respaldo elegante | `resources/views/sitios/partials/imagen.blade.php:8-11` |
| El catálogo usa el mismo mapa imagen/sitio | El usuario elige un sitio en el selector | El script muestra su foto; sin archivo aplica fallback | `resources/views/sitios/disponibilidad.blade.php:36-38` |
| El selector tiene sitio elegido o modo manual | Cambia la selección o se inicializa el formulario | Muestra la foto; sin archivo, degradado de respaldo | `resources/views/sitios/disponibilidad.blade.php:379-381` |
| Sitios con fotografía propia | Se solicita `GET /sitios` | El HTML referencia cada imagen correcta | `tests/Feature/SitiosImagenesTest.php:32-35` |
| Nombres parecidos o acentuados | Se solicita `GET /sitios` | No confunde `Q'enqo`, `Puka Pukara`, `Tipón` ni `Pisac` | `tests/Feature/SitiosImagenesTest.php:56-59` |
| Ollantaytambo tiene fotografía | Se abre su detalle | Referencia `Ollantaytambo.jpg`, no una imagen ajena | `tests/Feature/SitiosImagenesTest.php:82-85` |
| Un sitio no tiene fotografía | Se abre su detalle | HTTP 200 y respaldo sin imagen prestada | `tests/Feature/SitiosImagenesTest.php:104-107` |
| El selector ofrece sitios arqueológicos | Se solicita `GET /sitios/disponibilidad` | La vista incluye `vista-previa-sitio` y las fotos correctas | `tests/Feature/SitiosImagenesTest.php:125-128` |
| La app está en `America/Lima` y son las 17:00 UTC | Se evalúa un sitio sin hora manual | `horaActual = 12:00` | `tests/Feature/ZonaHorariaSitiosTest.php:40-43` |
| Son las 17:00 UTC y hay un sitio en el catálogo | Se solicita `GET /sitios` | El reloj del listado muestra `12:00` | `tests/Feature/ZonaHorariaSitiosTest.php:65-69` |

## 8. Tipos de pruebas y resultados verificados

| Tipo de prueba | Herramienta | Archivo | Alcance |
|---|---|---|---|
| Unitaria | PHPUnit | `tests/Unit/` | 84 casos de servicios puros, DTOs, modelos en memoria y reglas de negocio. |
| Integración | PHPUnit | `tests/Feature/` | 87 casos HTTP + BD SQLite + Blade, incluidos imágenes y zona horaria. |
| Imágenes | PHPUnit Feature | `tests/Feature/SitiosImagenesTest.php` | 5 casos: listado, nombres parecidos, detalle con imagen, detalle sin imagen y selector. |
| Zona horaria | PHPUnit Feature | `tests/Feature/ZonaHorariaSitiosTest.php` | 2 casos: servicio sin hora explícita y reloj del catálogo. |
| Aceptación E2E | Cypress | `cypress/e2e/` | 4 specs / 17 escenarios sobre `http://127.0.0.1:8000`. |
| Contrato HTTP | PHPUnit Feature | `tests/Feature/TelemetriaFeatureTest.php` | Envolvente `{ data: ... }`, HTTP `200`/`503` y `SENSOR_NO_DISPONIBLE`. |
| Carga | k6 | `tests/no-funcionales/cuscogo_carga.js` | `/sitios/disponibilidad`, `p(95)<800` y `checks rate>0.95`. |
| Rendimiento | JMeter | `tests/no-funcionales/cuscogo_rendimiento.jmx` | 10 usuarios, ramp-up 5 s, umbral 500 ms. |
| Seguridad | ZAP | `tests/no-funcionales/cuscogo_seguridad.yaml` | Spider, passive scan y reporte HTML almacenado. |

Resultado verificado en `main`:

- `npm run build`: Vite 7.3.8, 61 módulos transformados, build exitoso.
- `php artisan test`: **171 pruebas passing, 502 assertions**.
- `npx cypress run`: **17/17 escenarios passing** en 4 specs.
- Todas las pruebas automatizadas están documentadas con `Given / When / Then` en sus comentarios.

## 9. Casos funcionales para QA / Jira

Los identificadores son propuestos para esta documentación; continúan la serie usada en CUS-06 (`CP-CUSCOGO-030`).

| ID | Título | Precondición | Pasos | Resultado esperado | Evidencia |
|---|---|---|---|---|---|
| CP-CUSCOGO-031 | Catálogo completo | `php artisan migrate:fresh --seed` | Abrir `/sitios` | Contador `17` sitio(s) patrimonial(es); 16 tarjetas con foto y `Museo Nacional de Arqueología` con degradado | Captura del listado |
| CP-CUSCOGO-032 | Imagen correcta por slug | Catálogo sembrado | Buscar `Tipón` y `Q'enqo` en `/sitios` | `images/Tipon.jpg` e `images/complejo-arqueologico-qenqo_portada.jpg`, sin cruce entre ambos | HTML/captura de tarjetas |
| CP-CUSCOGO-033 | Detalle sin imagen | Catálogo sembrado | Abrir el detalle de `Museo Nacional de Arqueología` | HTTP 200, ícono `account_balance`, sin `images/Qoricancha.jpg` | Captura del detalle |
| CP-CUSCOGO-034 | Vista previa en disponibilidad | Sitios operativos sembrados | Abrir `/sitios/disponibilidad` y elegir `Machu Picchu` | `vista-previa-sitio` visible con `machu-picchu-3.jpg` | Captura del selector |
| CP-CUSCOGO-035 | Hora local del Cusco | Reloj del sistema en UTC | Comparar encabezado de `/sitios/disponibilidad` con `America/Lima` | Reloj etiquetado `HORA EN CUSCO` y hora local, no UTC | Captura del encabezado |
| CP-CUSCOGO-036 | Build sin manifiesto | Clon fresco sin `public/build` | Ejecutar `npm ci && npm run build` y abrir `/sitios` | Sin `Vite manifest not found`; estilos editoriales visibles | Captura después del build |

## 10. Comandos de ejecución

```bash
npm ci
npm run build
php artisan migrate:fresh --seed
php artisan test
php artisan serve
npx cypress run
```
