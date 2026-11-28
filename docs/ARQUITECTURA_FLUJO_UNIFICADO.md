# Arquitectura del Flujo Unificado

## 1. Ficha de documentación

| Campo | Detalle |
|---|---|
| Identificador | Flujo unificado `inicio → ficha → reseña/admin` |
| Estado | Implementado y verificado en `main` |
| Fuentes de verdad | `routes/web.php`, `routes/api.php`, `app/Http/Controllers/SitioShowController.php`, `tests/Feature/FlujoUnificadoTest.php` |
| Objetivo | Convertir la portada aislada en un recorrido continuo sin romper CUS-01 a CUS-07 |

**Criterios de aceptación verificados:**

- La portada `/` muestra un mapa Leaflet, tarjetas ordenadas por distancia y guarda la ubicación en `localStorage`.
- La ficha `/sitios/{slug}` concentra descripción, historia, horarios, aforo, transporte y reseñas en una sola pantalla.
- Las reseñas de la ficha exigen sesión y guardan `user_id` desde `auth()`, sin campo manipulable.
- El panel `/admin/sitios` crea/edita el mismo catálogo que alimenta el mapa y la ficha, con subida de imagen a `public/images/sitios`.
- Los contratos históricos (`/aforo`, `/sitios/cercanos`, `/sitios/telemetria`, `/sitios/{id}/resenas` y las APIs autenticadas) siguen vigentes.
- La suite completa pasa con `php artisan test`; la cobertura nueva está en `tests/Feature/FlujoUnificadoTest.php`.

## 2. Problema resuelto: una sola URI GET para dos dominios

Laravel agrupa las rutas por **método HTTP + URI**. No pueden coexistir dos `GET /sitios/{sitio}` distintos: el resource histórico de CUS-03 y la ficha pública por slug. Si se registraran dos, la última ganaría y se perdería una de las dos funcionalidades.

**Given:** el resource `/sitios` de administración usa ids numéricos y el flujo nuevo usa slugs like `machu-picchu`.

**When:** llega `GET /sitios/{sitio}`.

**Then:** `SitioShowController@__invoke` resuelve el parámetro y delega:

| Valor resuelto | Controlador invocado | Vista |
|---|---|---|
| `SitioPatrimonial` (id numérico) | `SitioPatrimonialController@show($request, $sitio)` | `sitios.show` |
| `Sitio` (slug no numérico) | `SitioDetalleController@show($sitio)` | `sitios.detalle` |

El binding se define en `routes/web.php:29-49`:

- `bindingFieldFor('sitio') === 'slug'` → busca `Sitio` por `slug`.
- URI `api/sitios/.../telemetria` → busca `Sitio` por id (CUS-06).
- URI `sitios/...` con valor no numérico → busca `Sitio` por slug.
- Cualquier otro caso → busca `SitioPatrimonial` por id (CUS-03).

El nombre `sitios.detalle` se registra con `Route::match(['head'], '/sitios/{sitio:slug}', ...)` para que `route('sitios.detalle', $slug)` genere la misma URL pública sin sobrescribir el `GET` real. Así, ambas helpers devuelven `/sitios/{slug}`.

## 3. Mapa de rutas nuevas

| Método | URI | Nombre | Controlador | Propósito |
|---|---|---|---|---|
| `GET` | `/` | `inicio` | `HomeController@index` | Mapa, GPS y tarjetas ordenadas. |
| `HEAD` | `/sitios/{sitio:slug}` | `sitios.detalle` | `SitioDetalleController@show` | Alias nominal para generar URLs. |
| `GET` | `/sitios/{sitio}` | `sitios.show` | `SitioShowController@__invoke` | Dispatcher id/slug. |
| `POST` | `/sitios/{sitio:slug}/resenas` | `sitios.resenas.store` | `ResenaSitioController@store` | Reseña autenticada desde la ficha. |
| `GET` | `/admin/sitios` | `admin.sitios.index` | `SitioAdminController@index` | Listado del panel unificado. |
| `GET` | `/admin/sitios/crear` | `admin.sitios.create` | `SitioAdminController@create` | Formulario de alta. |
| `POST` | `/admin/sitios` | `admin.sitios.store` | `SitioAdminController@store` | Alta con imagen opcional. |
| `GET` | `/admin/sitios/{sitioAdmin}/editar` | `admin.sitios.edit` | `SitioAdminController@edit` | Formulario de edición. |
| `PUT` | `/admin/sitios/{sitioAdmin}` | `admin.sitios.update` | `SitioAdminController@update` | Actualización. |
| `POST` | `/admin/sitios/{sitioAdmin}/estado` | `admin.sitios.estado` | `SitioAdminController@estado` | Activar/desactivar sin borrar histórico. |
| `GET` | `/api/sitios/{sitio:slug}/aforo-detalle` | `api.sitios.unificado.aforo` | `SitioUnificadoController@aforo` | Nivel, porcentaje y estado del sensor. |
| `GET` | `/api/sitios/{sitio:slug}/transporte-desde` | `api.sitios.unificado.transporte` | `SitioUnificadoController@transporte` | Tarifas desde la ubicación del navegador. |

Las rutas administrativas nuevas usan `['auth', 'admin']`. El alias `admin` se registra en `bootstrap/app.php` y resuelve a `EnsureUserIsAdmin`, que devuelve 403 a turistas e invitados ya autenticados; el middleware `auth` se encarga de redirigir a `/login` a los invitados.

## 4. Capas y archivos por responsabilidad

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Entrada | `routes/web.php` | Binding compartido, dispatcher, panel admin y reseña por slug. |
| Entrada | `routes/api.php` | APIs públicas de solo lectura para la ficha. |
| Controlador | `app/Http/Controllers/HomeController.php` | Calcula distancias desde Plaza de Armas y entrega datos al mapa. |
| Controlador | `app/Http/Controllers/SitioShowController.php` | Delega según el modelo resuelto y conserva auth/role del resource. |
| Controlador | `app/Http/Controllers/SitioDetalleController.php` | Compone la ficha y reutiliza `DisponibilidadService`. |
| Controlador | `app/Http/Controllers/Sitios/ResenaSitioController.php` | Guarda reseña con autor de la sesión. |
| Controlador | `app/Http/Controllers/Admin/SitioAdminController.php` | CRUD/estado del catálogo operativo. |
| Controlador | `app/Http/Controllers/Api/SitioUnificadoController.php` | Aforo-detalle y transporte-desde. |
| Servicio | `app/Services/TransporteDesdeUbicacionService.php` | Compone `CercaniaService` + `TransporteService` existentes. |
| Request | `app/Http/Requests/ConsultarTransporteDesdeRequest.php` | Valida coordenadas y pasajeros del navegador. |
| Request | `app/Http/Requests/SitioAdminRequest.php` | Valida slug, contenido y archivo de imagen. |
| Modelo | `app/Models/Sitio.php` | `historia`, `imagen`, `capacidad`, `resenas()`, casts. |
| Modelo | `app/Models/Resena.php` | `user_id`, `usuario()`, `sitio()`. |
| Migración | `2026_11_28_000002_add_campos_flujo_unificado_to_sitios_table.php` | Columnas editoriales con `Schema::hasColumn`. |
| Migración | `2026_11_28_000003_add_user_id_to_resenas_table.php` | Autor opcional con índice. |
| Vista | `resources/views/inicio/index.blade.php` | Leaflet, GPS, `cuscoGO:latitud`, `cuscoGO:longitud`. |
| Vista | `resources/views/sitios/detalle.blade.php` | Ficha integral y consumes de las APIs públicas. |
| Vista | `resources/views/admin/sitios/*` | Panel de alta/edición. |
| Estilo | `resources/css/app.css` | Tokens `#FAF6F0`, `#0F3D2E`, Newsreader + Manrope. |

## 5. Flujo de datos por historia de usuario

### Portada con mapa

**Given:** hay sitios activos con coordenadas.

**When:** un visitante abre `/`.

**Then:** `HomeController` consulta `Sitio`, calcula distancia con `CercaniaServiceInterface`, ordena por `distancia_km` y renderiza tarjetas con enlace a `route('sitios.detalle', $slug)`. El JS intenta refrescar el orden con `/api/sitios/cercanos`; si el visitante es invitado (401), conserva el orden del servidor.

### Ficha integral

**Given:** un sitio tiene slug, descripción, historia, capacidad y horarios.

**When:** se abre `/sitios/{slug}`.

**Then:** `SitioDetalleController` reutiliza `DisponibilidadService` con un `SitioPatrimonial` en memoria para mostrar “Abierto/Cerrado ahora”, consulta reseñas y promedio mediante `ResenaService`, y expone las URLs de aforo/transporte en atributos `data-*` para el JS.

La imagen prioriza `sitio.imagen` (subida por admin) y cae al mapa `config('sitios_imagenes.imagenes')` por slug; si no hay ninguna, la vista muestra el ícono de respaldo.

### Reseña autenticada

**Given:** un turista inició sesión en la ficha.

**When:** envía `POST /sitios/{slug}/resenas`.

**Then:** `ResenaSitioController` pasa `auth()->id()` como cuarto argumento de `ResenaService::registrarResena()`. El `user_id` nunca viene del formulario. La ruta numérica histórica `POST /sitios/{sitioId}/resenas` sigue permitiendo reseñas anónimas de CUS-02.

### Panel administrativo

**Given:** un admin abre `/admin/sitios`.

**When:** crea o edita un sitio.

**Then:** `SitioAdminController` normaliza el checkbox `activo`, valida el slug semántico y guarda la imagen en `public/images/sitios/<slug>-<id>.<ext>`. El cambio aparece en la portada y en la ficha sin tocar el catálogo patrimonial de CUS-03.

## 6. Compatibilidad garantizada

| Contrato existente | Estado | Evidencia |
|---|---|---|
| `GET /aforo` | Intacto | `AforoPantallaTest`. |
| `GET/POST /sitios/cercanos` | Intacto | `CercaniaFeatureTest`. |
| `GET /sitios/{id}/resenas` | Intacto | `ResenaSeguridadTest`. |
| `GET /sitios/telemetria` | Intacto | `TelemetriaFeatureTest`. |
| `GET /api/sitios/cercanos` | Autenticado como antes | `CercaniaFeatureTest`. |
| `GET /api/sitios/{sitio}/telemetria` | Admin, con binding por id | `TelemetriaFeatureTest`. |
| `GET /sitios/{id}` | Admin o redirect a `/login` | `SitioPatrimonialControllerTest`, `FlujoUnificadoTest`. |
| Imágenes por slug y fallback | Intacto | `SitiosImagenesTest`. |

## 7. Verificación local

```bash
php artisan test
php artisan migrate:fresh --seed --force
npm run build
```

Credenciales sembradas en `local`/`testing`:

| Rol | Correo | Contraseña |
|---|---|---|
| Admin | `admin@cuscogo.pe` | `password` |
| Turista | `turista@cuscogo.pe` | `password` |
| Admin legado | `admin@cuscogo.test` | `Admin12345!` |
| Turista legado | `turista@cuscogo.test` | `Turista12345!` |

Después de sembrar quedan 6 sitios operativos, 17 sitios patrimoniales y 4 usuarios demo. `php artisan test` cubre el flujo nuevo y los contratos históricos en la misma ejecución.
