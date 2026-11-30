# INFORME FINAL DE AUDITORÍA DE CALIDAD DE SOFTWARE

## PLATAFORMA TURÍSTICA CUSCOGO — GRUPO N.° 2

| Campo | Detalle |
| :--- | :--- |
| **Universidad** | Universidad Continental — Facultad de Ingeniería — Escuela Académico Profesional de Ingeniería de Sistemas e Informática |
| **Asignatura** | Pruebas y Calidad de Software |
| **Proyecto** | Plataforma Turística CuscoGO (Grupo N.° 2) |
| **Docente** | Mtr. Jisbaj Gamarra Salas |
| **Repositorio** | https://github.com/hugoalegriasys/cuscoGO.git |
| **Rama auditada** | `main` (HEAD `7a0eb6a`) |
| **Fecha de auditoría** | 30 de noviembre de 2026 |
| **Sede** | Cusco |

### Integrantes del equipo

| N.° | Integrante | Usuario GitHub | Rol asignado | Participación |
| :---: | :--- | :--- | :--- | :---: |
| 1 | Balderrama Quispe, Rober Andi | `ROBERT-ANDI` | Admin. BD / Aseguramiento de Calidad | 100% |
| 2 | Ccalluchi Cuba, Erick Oswaldo | `Erick Oswaldo Ccalluchi Cuba` | Desarrollador Backend / Documentador | 100% |
| 3 | Quispe Montes, Jean Antony | `Antony` | Jefe de Proyecto / QA Lead | 100% |
| 4 | Alegria Gomez, Hugo Cesar | `hugoalegriasys` | Automatización de Pruebas / Revisor Técnico | 100% |

> Nota de auditoría: la rama `main` presenta una modificación local no confirmada en `docs/historias/CUS-03-disponibilidad.md` (1 inserción, 1 eliminación). El informe se emite sobre el estado real del árbol de trabajo y no ejecuta `git commit`.

---

## 1. Información general del proyecto

### 1.1. Resumen ejecutivo

CuscoGO es una plataforma web y API REST construida en Laravel 12 que integra aforo en tiempo real, reseñas, disponibilidad horaria, cotización de transporte, búsqueda por cercanía GPS, telemetría IoT resistente a fallos, autenticación con roles y un flujo unificado de ficha pública con mapa y panel administrativo.

**Stack técnico verificado en `composer.json` y `package.json`:**

| Capa | Tecnología | Evidencia verificada |
| :--- | :--- | :--- |
| Lenguaje | PHP `^8.2` | `composer.json:9` |
| Framework | Laravel `^12.0` | `composer.json:10` |
| Autenticación API | `laravel/sanctum: ^4.0` | `composer.json:11` |
| Pruebas PHP | `phpunit/phpunit: ^11.5.50` | `composer.json:21` |
| Estilo de código | `laravel/pint: ^1.24` | `composer.json:17` |
| Utilidades | `fakerphp/faker`, `mockery/mockery`, `laravel/pail`, `laravel/sail`, `nunomaduro/collision` | `composer.json:14-22` |
| Frontend | Vite `^7.0.7`, Tailwind CSS `^4.0.0`, `@tailwindcss/vite` | `package.json:10,15,16` |
| E2E | Cypress `^16.3.0` | `package.json:13` |
| HTTP cliente | Axios `^1.11.0` | `package.json:11` |
| Base de pruebas | SQLite `:memory:` | `phpunit.xml:26-27` |
| Base de ejecución local | MySQL 8.0 según documentación | `README.md:6,43` |

**Tabla resumen de la auditoría ejecutada el 30/11/2026:**

| Verificación | Comando / artefacto | Resultado real |
| :--- | :--- | :--- |
| Suite PHPUnit | `php artisan test` | **231 pruebas pasadas, 776 aserciones**, 14.19 s |
| Suite Unitaria | `php artisan test --testsuite=Unit` | **88 pruebas, 157 aserciones** |
| Suite Feature | `php artisan test --testsuite=Feature` | **143 pruebas, 619 aserciones** |
| Cypress | `cypress/e2e/*.cy.js` | **8 archivos, 27 escenarios `it(...)`** |
| Estilo estático | `vendor/bin/pint --test` | **FAIL: 6 archivos requieren reformatos** |
| SCA PHP | `composer audit` | **0 advertencias de seguridad** |
| SCA PHP (línea base) | `tests/no-funcionales/composer-audit-antes.txt` | **15 advertencias en 7 paquetes** |
| SCA JavaScript | `npm audit` | **No concluyente: `ECONNRESET` del endpoint de npm** |
| Rendimiento k6 | `docs/resumen_k6_cuscogo.json` | Métricas guardadas; **umbral p95 no cumplido** y banderas de umbral inconsistentes |
| Rendimiento JMeter | `tests/no-funcionales/cuscogo_rendimiento.jmx` | Configuración verificada; **sin reporte `.jtl`/HTML guardado** |
| Seguridad | `tests/no-funcionales/reporte_seguridad_cuscogo.html` | **8 alertas ZAP 2.17.0**: 1 alta, 3 medias, 3 bajas, 1 informativa |
| Rutas | `php artisan route:list --json` | **48 rutas registradas** |
| Control de versiones | `git log --oneline` | **6 PR fusionados (#1 a #6)** y commits subsecuentes en `main` |

**Dictamen ejecutivo:** la funcionalidad implementada en `main` tiene una base automatizada sólida en PHPUnit (100% de aprobación) y una línea base de seguridad PHP corregida. Persisten deudas abiertas de prioridad media/alta en rendimiento medido (p95), coherencia del resumen k6, verificación SCA de JavaScript y formato estático de 6 archivos PHP.

### 1.2. Contexto y problema en Cusco

Cusco recibe un flujo turístico elevado en destinos como la Plaza de Armas, Coricancha, Ollantaytambo y Machu Picchu. Antes de la plataforma, la información de aforo, horarios, tarifas y cercanía se gestionaba de forma dispersa, sin una interfaz única ni contratos HTTP consistentes. El Viaje de negocio reconstruido a partir del commit inicial `dbfbfd2` y de `docs/historias/` muestra un proyecto base con un único servicio de aforo, vista `welcome` y sin API, autenticación, reseñas, telemetría ni mapas.

El problema que atiende CuscoGO es la falta de una fuente única y verificable para decidir cuándo visitar, cómo llegar y cuánto pagar, con control de acceso por rol y trazabilidad de cambios. La solución implementada traslada las reglas de negocio a servicios inyectados por IoC, expone APIs con contratos consistentes y conserva rutas históricas para no romper pruebas ni clientes previos.

### 1.3. Objetivo general y alcance implementado en `main`

**Objetivo general:** proveer una plataforma turística que consolide aforo, reseñas, operatividad, transporte, cercanía, telemetría IoT, autenticación y ficha unificada, con evidencia automatizada de calidad en cada historia.

**Alcance implementado (CUS-01 a CUS-07 + Flujo Unificado):**

| ID | Historia | Evidencia principal en `main` |
| :--- | :--- | :--- |
| CUS-01 | Consulta de aforo en tiempo real | `GET /aforo`, `GET /api/sitios/{sitioId}/aforo`, `AforoService`, `HttpSiteSensor`, `SimulatedSiteSensor` |
| CUS-02 | Registrar reseña | `GET/POST /sitios/{sitioId}/resenas`, `ResenaService`, `RegistrarResenaRequest`, cabeceras de seguridad |
| CUS-03 | Evaluación de estado de operatividad | `GET/POST /sitios/disponibilidad...`, `POST /api/disponibilidad/evaluar`, `DisponibilidadService`, `HorarioAtencion` |
| CUS-04 | Cálculo del costo del transporte | `GET/POST /transporte/calcular`, `POST /api/transporte/calcular`, `TransporteService` |
| CUS-05 | Búsqueda de sitios por cercanía GPS | `GET/POST /sitios/cercanos`, `GET|POST /api/sitios/cercanos`, Haversine en SQL y PHP |
| CUS-06 | Telemetría IoT y resiliencia | `GET /sitios/telemetria`, `GET /api/sitios/{sitio}/telemetria`, caché 15 s y fallback a `aforo_lecturas` |
| CUS-07 | Autenticación, registro y roles | Web + Sanctum, `RegisterRequest` con `role => prohibited`, `RoleMiddleware`, `EnsureUserIsAdmin` |
| Flujo Unificado | Mapa, ficha, reseñas y panel admin | `/`, `/sitios/{slug}`, `/sitios/{slug}/aforo-detalle`, `/sitios/{slug}/transporte-desde`, `/admin/sitios` |

**Alcance excluido (CUS-08 a CUS-10):** según `docs/historias/CUS-07-autenticacion.md`, los identificadores históricos CUS-08 (gestión administrativa y persistencia de tarifas), CUS-09 (unicidad y moderación de reseñas) y CUS-10 (autenticación/tokens/roles) fueron retirados o renombrados; la capacidad de autenticación antes denominada CUS-10 quedó absorbida por el actual CUS-07. No existen rutas, controladores ni pruebas en `main` para los IDs CUS-08, CUS-09 o CUS-10 como historias independientes.

---

## 2. Análisis del proceso y requerimientos

### 2.1. Proceso de negocio: AS-IS vs. TO-BE

| Proceso | AS-IS (reconstruido del commit base `dbfbfd2`) | TO-BE implementado en `main` | Evidencia |
| :--- | :--- | :--- | :--- |
| Consulta de aforo | Servicio local sin HTTP ni selector público | Vista pública + API con niveles `Bajo/Moderado/Alto` y 422/503 | `routes/web.php:61`, `routes/api.php:60-61` |
| Registro de reseña | Sin formulario ni persistencia | Formulario CSRF, validación 1-5, comentario ≤500, promedio y rate limit | `routes/web.php:169-186` |
| Verificación horaria | Revisión manual del horario | Cálculo del servidor con fecha/hora y reglas `prohibited` | `routes/web.php:102-105`, `routes/api.php:27-28` |
| Cotización de transporte | Tarifas conversadas manualmente | Tres modalidades con desglose y reglas de negocio | `tests/Unit/TransporteServiceTest.php:31-176` |
| Búsqueda de sitios | Listado estático | Haversine en SQL, GPS del navegador y presets | `app/Services/CercaniaService.php:29-98` |
| Telemetría IoT | Sin sensor ni histórico | Cliente HTTP, caché 15 s, persistencia y fallback `stale=true` | `app/Services/TelemetriaAforoService.php:43-143` |
| Acceso de usuarios | Sin autenticación | Sesión web, Sanctum, roles `turista`/`admin` y 401/403 | `routes/web.php:68-205`, `routes/api.php:18-54` |
| Descubrimiento del destino | Páginas separadas | Portada con mapa OSRM/Leaflet y ficha integral por slug | `routes/web.php:58,131-137`, `cypress/e2e/inicio_ruta.cy.js` |
| Garantía de calidad | Pruebas de ejemplo del skeleton | 7 tipos de prueba, CI local reproducible y trazabilidad por PR | `phpunit.xml:7-14`, `docs/historias/` |

```mermaid
flowchart LR
    subgraph ASIS[AS-IS]
        A1[Turista] --> A2[Consulta presencial]
        A2 --> A3[Dato de aforo/horario/tarifa sin contrato]
        A3 --> A4[Decisión manual]
    end
    subgraph TOBE[TO-BE en main]
        B1[Turista o Admin] --> B2[Web o API CuscoGO]
        B2 --> B3[FormRequest + Service + Contrato IoC]
        B3 --> B4[Aforo / Reseñas / Disponibilidad / Transporte / Cercanía / Telemetría]
        B4 --> B5[Respuesta envelope + fallback + cabeceras de seguridad]
        B5 --> B6[Decisión informada y trazable]
    end
    A4 --> B1
```

### 2.2. Requerimientos funcionales (RF-01 a RF-18)

| ID | Requerimiento funcional | Evidencia de prueba / código en el repositorio |
| :--- | :--- | :--- |
| RF-01 | Mostrar pantalla pública de aforo y consultar nivel por slug | `tests/Feature/AforoPantallaTest.php`; `tests/Feature/ConsultarAforoIntegracionTest.php:41-57` |
| RF-02 | Clasificar ocupación en `Bajo`, `Moderado`, `Alto` con límites 50/80 | `tests/Unit/AforoServiceTest.php` (6 data sets); `tests/Feature/AforoModelTest.php` (6 data sets) |
| RF-03 | Rechazar capacidad ≤0, ocupación negativa o superior a capacidad | `tests/Feature/ConsultarAforoIntegracionTest.php:59-83` |
| RF-04 | Registrar y listar reseñas por sitio | `routes/web.php:169-176`; `tests/Feature/ResenaSeguridadTest.php` (CS-01) |
| RF-05 | Validar calificación 1-5 y comentario ≤500 caracteres | `tests/Feature/ResenaSeguridadTest.php` (6 data sets de calificación manipulada) |
| RF-06 | Calcular promedio por sitio, redondeado y sin afectar a otros sitios | `app/Services/ResenaService.php`, binding en `app/Providers/AppServiceProvider.php:71` |
| RF-07 | Evaluar disponibilidad por sitio registrado o horario manual | `tests/Feature/DisponibilidadFeatureTest.php` (21 pruebas) |
| RF-08 | Validar formato HH:MM, coherencia de horario y campos `prohibited` | `docs/historias/CUS-03-disponibilidad.md`; `tests/Unit/DisponibilidadServiceTest.php` (14 data sets) |
| RF-09 | Resolver operatividad con BD, zona horaria `America/Lima` y hora actual | `tests/Feature/ZonaHorariaSitiosTest.php`; `tests/Feature/SitioPatrimonialControllerTest.php` |
| RF-10 | Cotizar `BUS_COLECTIVO` y `TREN` por pasajero | `tests/Unit/TransporteServiceTest.php:31-53`; `tests/Feature/TransporteFeatureTest.php` |
| RF-11 | Aplicar tarifa fija por vehículo a `PRIVADO` | `tests/Unit/TransporteServiceTest.php:63-69`; `cypress/e2e/transporte_local.cy.js:28-45` |
| RF-12 | Rechazar pasajeros ≤0, tipo desconocido y precio negativo | `tests/Unit/TransporteServiceTest.php:72-159`; `routes/api.php:30-31` |
| RF-13 | Buscar sitios activos por distancia Haversine | `app/Services/CercaniaService.php:29-51,90-98`; `tests/Unit/CercaniaServiceTest.php` |
| RF-14 | Validar latitud, longitud y radio >0; ordenar por distancia | `app/Services/CercaniaService.php:19-27,53-61`; `tests/Feature/CercaniaFeatureTest.php` |
| RF-15 | Consultar aforo IoT en vivo con origen `iot_vivo` | `tests/Unit/TelemetriaAforoServiceTest.php`; `tests/Feature/TelemetriaFeatureTest.php` |
| RF-16 | Servir caché y fallback histórico con `stale=true` | `app/Services/TelemetriaAforoService.php:57-70,119-143` |
| RF-17 | Registrar, iniciar sesión y cerrar sesión en Web y API | `routes/web.php:68-85`; `routes/api.php:18-24,38-43`; `tests/Feature/AutenticacionApiFeatureTest.php` |
| RF-18 | Proteger recursos por rol y denegar escalada de rol | `bootstrap/app.php:36-39`; `tests/Feature/AutenticacionFeatureTest.php`; `tests/Feature/AutenticacionApiFeatureTest.php` |

### 2.3. Requerimientos no funcionales (RNF-01 a RNF-17)

| ID | Requerimiento no funcional | Configuración verificada |
| :--- | :--- | :--- |
| RNF-01 | Tiempo de respuesta p95 < 800 ms | `tests/no-funcionales/cuscogo_carga.js:13-16`; `docs/pruebas_no_funcionales_k6.md:11` |
| RNF-02 | Carga progresiva hasta 20 VUs | `k6/cuscogo_rendimiento_integral.js` (stages 15/30/15 s según `docs/pruebas_no_funcionales_k6.md:42`) |
| RNF-03 | Resiliencia ante caída del sensor (timeout 3 s, 2 reintentos) | `docs/historias/CUS-06-telemetria-iot.md`; `tests/Unit/TelemetriaAforoServiceTest.php` |
| RNF-04 | Caché por sitio de 15 segundos | `app/Services/TelemetriaAforoService.php:26,57,104` |
| RNF-05 | Fallback a última lectura válida sin sobrescribir caché | `app/Services/TelemetriaAforoService.php:109-143` |
| RNF-06 | Content-Security-Policy global | `app/Http/Middleware/CabecerasSeguridad.php:64-85`; `bootstrap/app.php:23-30` |
| RNF-07 | Protección anti-clickjacking | `app/Http/Middleware/CabecerasSeguridad.php:88-93` (`X-Frame-Options: DENY`) |
| RNF-08 | Anti-MIME sniffing y control de referrer | `app/Http/Middleware/CabecerasSeguridad.php:96-107` |
| RNF-09 | No divulgar versión de PHP | `app/Http/Middleware/CabecerasSeguridad.php:109-118` |
| RNF-10 | Protección CSRF en formularios web | `routes/web.php:77,111,173,185`; `tests/Feature/ResenaSeguridadTest.php` |
| RNF-11 | Rate limiting de login, registro y reseñas | `app/Providers/AppServiceProvider.php:87-93`; `routes/web.php:175,185`; `routes/api.php:19,23` |
| RNF-12 | Escape de HTML en comentarios | `tests/Feature/ResenaSeguridadTest.php` (CS-02, `assertDontSee`/`assertSee` escapados) |
| RNF-13 | Contraseñas hasheadas y tokens Sanctum | `app/Models/User.php` (cast `hashed`); `config/sanctum.php`; `README.md:24-37` |
| RNF-14 | Auditoría de dependencias PHP sin CVEs activos | `composer audit` → `No security vulnerability advisories found.` |
| RNF-15 | Estilo de código consistente | `laravel/pint: ^1.24` en `composer.json:17`; `vendor/bin/pint --test` con 6 hallazgos abiertos |
| RNF-16 | Regresión automatizada por capas | `phpunit.xml:7-14`; 231 pruebas y 776 aserciones |
| RNF-17 | Evidencia de rendimiento y seguridad versionada | `docs/resumen_k6_cuscogo.json`, `docs/pruebas_no_funcionales_k6.md`, `tests/no-funcionales/reporte_seguridad_cuscogo.html` |

### 2.4. Historias de usuario y criterios de aceptación verificados

| Historia | Criterios de aceptación verificados | Resultado observado |
| :--- | :--- | :--- |
| CUS-01 | Contrato `SiteSensorInterface`; porcentaje tras validar; reglas 50/80; 422 y 503 | 9 casos Unit + 9 Feature + 3 E2E; API devuelve `{sitio_id, nivel_aforo}` |
| CUS-02 | Calificación entera 1-5; comentario ≤500; `sitio_id` de URL; CSRF; throttle; escape HTML | 14 pruebas `ResenaSeguridadTest`; CS-01 y CS-02 aprobadas el 28/11/2026 según ficha |
| CUS-03 | HH:MM estricto; `apertura < cierre`; campos de resultado `prohibited`; 422 con mensajes exactos | 20 Unit + 21 Feature + 2 Model + 5 E2E; zona horaria validada |
| CUS-04 | `precio * pasajeros` para Bus/Tren; tarifa fija para Privado; validaciones exactas | 9 Unit + 12 Feature + 4 E2E |
| CUS-05 | Coordenadas finitas; Haversine R=6371 km; radio >0; orden ascendente | 7 Unit + 9 Feature + 4 E2E |
| CUS-06 | Timeout/reintentos; caché 15 s; persistencia; fallback `stale`; 503 sin histórico | 6 Unit + 4 Feature + 4 E2E |
| CUS-07 | `role => prohibited`; login web/Sanctum; 401/403; rate limits; envelope JSON | 4 Unit + 17 Feature + 5 E2E; 48 rutas registradas |

---

## 3. Desarrollo ágil del proyecto

### 3.1. Organización del desarrollo y roles

| Rol | Responsable | Responsabilidad observables en el repositorio |
| :--- | :--- | :--- |
| Jefe de Proyecto / QA Lead | Quispe Montes, Jean Antony (`Antony`) | Plan de pruebas, criterios de aceptación, trazabilidad RF/RNF y cierre de historias en `docs/historias/` |
| Admin. BD / Aseguramiento de Calidad | Balderrama Quispe, Rober Andi (`ROBERT-ANDI`) | Migraciones, seeders, integridad de datos y ejecución de suites |
| Desarrollador Backend / Documentador | Ccalluchi Cuba, Erick Oswaldo (`Erick Oswaldo Ccalluchi Cuba`) | Servicios, contratos, controladores y documentación de historias |
| Automatización / Revisor Técnico | Alegria Gomez, Hugo Cesar (`hugoalegriasys`) | Cypress, k6, PRs de integración y revisión de seguridad |

### 3.2. Iteraciones / Sprints y Modelo en V dentro de Scrum

La secuencia de integración registrada en `git log --merges` se usa como incrementos de Scrum: cada PR fusionado entregó un incremento potencialmente liberable y su evidencia de verificación.

| Incremento | PR / commit de merge | Incremento entregado |
| :--- | :--- | :--- |
| I-1 | `805cfbf90d7cd9e079526fde6babb2fd2b10ba56` (#1) | Disponibilidad inicial |
| I-2 | `74999e6c02ee6c1844232ace283671b01050c84a` (#2) | Cálculo de transporte |
| I-3 | `04832f10d93e06c22ea6768f584aede897680f43` (#3) | Reseñas |
| I-4 | `18591524bf4691a78f21e8fd83281b57695ebe9c` (#4) | Reseñas y persistencia |
| I-5 | `f77584ffd3711d5479abbf9aec9be36871148470` (#5) | Disponibilidad consolidada |
| I-6 | `7b712b519af1b21a919445556b89d85c3cbcc1d2` (#6) | Seguridad y cabeceras |
| Post-PR | `7950cde`, `1760539`, `af3fb25`, `7a0eb6a` | CUS-07, flujo unificado, mapas/OSRM y k6 |

```mermaid
flowchart TB
    subgraph SCRUM[ ciclo Scrum por incremento ]
        S1[Backlog CUS-XX] --> S2[Sprint Planning]
        S2 --> S3[Desarrollo del incremento]
        S3 --> S4[Sprint Review]
        S4 --> S5[Retrospectiva y ajuste]
        S5 --> S1
    end
    subgraph V[Modelo en V aplicado dentro de cada Sprint]
        direction LR
        L1[Requerimiento RF/RNF] --> L2[Diseño de caso y criterio GWT]
        L2 --> L3[Código: Service + Request + Controller]
        L3 --> R3[Prueba Unitaria]
        R3 --> R2[Prueba de Integración / Feature]
        R2 --> R1[Prueba E2E / Aceptación UAT]
        R1 --> R0[Regresión + No funcional + Seguridad]
        L1 -.trazabilidad.-> R1
        L2 -.trazabilidad.-> R2
        L3 -.trazabilidad.-> R3
    end
    S3 --> V
    R0 --> S4
```

### 3.3. Tecnologías utilizadas por capa

| Capa | Tecnologías verificadas | Evidencia |
| :--- | :--- | :--- |
| Presentación | Blade, Tailwind CSS 4, Vite 7, Leaflet, OSRM | `package.json`, `resources/views/`, `cypress/e2e/inicio_ruta.cy.js` |
| HTTP | Controladores Laravel 12, FormRequest, middleware global | `routes/web.php`, `routes/api.php`, `bootstrap/app.php` |
| Dominio | Contratos en `app/Contracts/`, servicios en `app/Services/` | 9 contratos y 12 servicios listados en el repositorio |
| Persistencia | Eloquent, SQLite en pruebas, MySQL local | `phpunit.xml:26-27`, `database/migrations/` |
| Seguridad | Sanctum 4, CSRF, rate limiting, CSP y cabeceras HTTP | `composer.json:11`, `AppServiceProvider.php:87-93`, `CabecerasSeguridad.php` |
| Pruebas | PHPUnit 11, Cypress 16, k6, JMeter 5.6.3, OWASP ZAP 2.17.0 | `composer.json:21`, `package.json:13`, `tests/no-funcionales/` |
| Calidad | Pint 1.24, Composer Audit, npm audit | `composer.json:17`, evidencia de ejecución |

### 3.4. Control de versiones, ramas y trazabilidad

**Estrategia de ramas observada:**

| Rama | Uso observado |
| :--- | :--- |
| `main` | Rama de integración y entrega auditada |
| `develop` | Rama de integración intermedia presente local y remotamente |
| `feature/CUS-01-aforo-tiempo-real`, `feature/CUS-02-calculo-transporte`, `feature/CUS-03-disponibilidad`, `feature/CUS-04-seguridad`, `feature/reseña` | Ramas de trabajo por historia, visibles en `git branch -a` |
| `docs/CUS-01-auditoria-aforo` | Rama documental dedicada |

**Conventional Commits verificados con hash real:**

| Hash corto | Hash completo | Mensaje |
| :--- | :--- | :--- |
| `7a0eb6a` | `7a0eb6a` | `test(k6): agrega pruebas de rendimiento y documentacion de diseno` |
| `7950cde` | `7950cde` | `feat(cus-07): implementa autenticacion, roles, sanctum, pruebas y documentacion` |
| `1760539` | `1760539` | `feat(flujo-unificado): integra mapa, ficha, resenas y panel admin` |
| `af3fb25` | `af3fb25` | `feat(mapas): marca la ubicacion y traza rutas con OSRM` |
| `b610e63` | `b610e63` | `fix(CUS-04): agrega cabeceras de seguridad y oculta la version de PHP` |
| `84ecdbe` | `84ecdbe` | `test(CUS-04): agrega pruebas de seguridad CS-01 y CS-02 en reseñas y actualiza dependencias vulnerables` |
| `3b374ed` | `3b374ed` | `test: aplica given when then en todas las pruebas y limpia pint` |

**Pull Requests fusionados:** PR #1 `805cfbf`, PR #2 `74999e6`, PR #3 `04832f1`, PR #4 `1859152`, PR #5 `f77584f`, PR #6 `7b712b5`.

---

## 4. Estrategia y planificación de pruebas

### 4.1. Enfoque de pruebas basado en riesgos

| Riesgo | Probabilidad | Impacto | Prioridad | Mitigación verificada en código |
| :--- | :---: | :---: | :---: | :--- |
| Caída del sensor IoT | Media | Alto | P1 | `TelemetriaAforoService`: caché 15 s, persistencia y fallback `stale=true` |
| Escalada de rol por payload | Media | Crítico | P1 | `RegisterRequest` con `role => prohibited`, servicio fuerza `turista`, middleware 401/403 |
| XSS almacenado en reseña | Media | Alto | P1 | Escape Blade, CSP y pruebas CS-02 |
| Error en límites 50/80 de aforo | Alta | Medio | P1 | DataProviders con 6 casos por capa y mensajes exactos |
| Cálculo indebido de tarifa privada | Media | Alto | P1 | Prueba Unit + E2E de tarifa fija |
| Coordenadas inválidas o NAN/INF | Media | Medio | P2 | `CercaniaService::validarCoordenadas()` y 422 |
| CVEs en dependencias | Media | Alto | P2 | `composer audit` limpio; línea base de 15 avisos corregida |
| Degradación bajo concurrencia | Alta | Medio | P2 | k6 con umbrales; reported p95 fuera de objetivo |
| Deriva documental de resultados | Alta | Bajo | P3 | Revisión de `docs/historias/`; se detectó desalineación en CUS-03 |
| Estilo inconsistente | Media | Bajo | P3 | Pint; 6 archivos pendientes |

### 4.2. Niveles y tipos de pruebas

Para la matriz y las fichas se agrupan **7 tipos**; el análisis estático se reporta dentro del tipo Seguridad por ser una defensa de calidad de código.

| Tipo | Herramienta | Alcance | Estado en esta auditoría |
| :--- | :--- | :--- | :--- |
| Unitarias | PHPUnit | Servicios y reglas de dominio | 88 pruebas / 157 aserciones |
| Integración | PHPUnit + `Http::fake()` + IoC | API, contenedor, BD SQLite | 143 pruebas Feature / 619 aserciones |
| Funcionales / E2E | Cypress 16 | 8 specs y 27 escenarios | Inventario verificado; ejecución no reproducida sin servidor |
| Regresión | PHPUnit (suite completa + filtros) | Cambios acumulados CUS-01..07 | 231/231 y filtro seguridad 39/39 (103 aserciones) |
| Aceptación / UAT | PHPUnit + criterios de historias | Criterios RF y CUS | Verificado por suites de aceptación; sin acta UAT externa versionada |
| No funcionales | k6, JMeter, resiliencia IoT | Carga, rendimiento, fallback | Configuración + métricas k6 guardadas; JMeter sin reporte |
| Seguridad (incluye estático y SCA) | OWASP ZAP, Pint, Composer Audit, npm audit | CVE, XSS, cabeceras, estilo | ZAP guardado, Pint FAIL, Composer OK, npm no concluyente |

### 4.3. Plan de pruebas

| Campo | Definición |
| :--- | :--- |
| Alcance | CUS-01 a CUS-07, Flujo Unificado, RF-01 a RF-18 y RNF-01 a RNF-17 en `main` |
| Responsables | Jean Antony (QA Lead), Rober Andi (BD/QA), Erick Oswaldo (Backend/Documentación), Hugo Cesar (Automatización/Revisión) |
| Ambiente | Local Windows/XAMPP, PHP 8.2, Laravel 12, SQLite `:memory:` para PHPUnit, `http://127.0.0.1:8000` para Cypress/k6/ZAP |
| Criterios de entrada | `composer install`, `npm ci`, `.env` con APP_KEY, base sembrada y `npm run build` cuando se requiera vista compilada |
| Criterios de salida | 100% PHPUnit, 0 CVEs en `composer audit`, cabeceras verificadas, métricas k6 contra umbral o deuda registrada |
| Criterios de suspensión | Fallo de suite bloqueante, 500 inesperado, pérdida de conexión con el endpoint de auditoría, datos no sembrados |
| Criterios de reanudación | Corrección del bloqueo, re-siembra, re-ejecución de la suite afectada y actualización de evidencia |

---

## 5. Diseño e implementación de pruebas

### 5.1. Matriz de casos de prueba representativos (7 tipos)

| ID | Tipo | Caso representativo | Entrada clave | Esperado | Obtenido / evidencia |
| :--- | :--- | :--- | :--- | :--- | :--- |
| CP-01 | Unitaria | Clasificación de aforo en límite | Capacidad 100, ocupación 50 | `Bajo` | Pasó (data set "ocupacion 50% (límite bajo)") |
| CP-02 | Unitaria | Tarifa fija de transporte privado | `PRIVADO`, 3 pasajeros, 45.00 | 45.00 | `assertSame(45.00, $resultado)` |
| CP-03 | Integración | API aforo con lectura inválida | Capacidad 100, ocupación 120 | 422 con mensaje exacto | `ConsultarAforoIntegracionTest.php:59-83` |
| CP-04 | Integración | Telemetría con sensor caído e histórico | `SensorNoDisponibleException` + lectura BD | 200 con `stale=true` | `tests/Feature/TelemetriaFeatureTest.php` |
| CP-05 | Funcional/E2E | Cotización web de bus interurbano | `BUS_COLECTIVO`, 2, 15.00 | `S/ 30.00` | `cypress/e2e/transporte_local.cy.js:9-26` (27 escenarios declarados) |
| CP-06 | Funcional/E2E | Bloqueo de catálogo admin a turista | Sesión turista + `/sitios` | 403 / bloqueo | `cypress/e2e/autenticacion_local.cy.js` CA-04 |
| CP-07 | Regresión | Suite completa tras integración | `php artisan test` | Todas en verde | 231 passed / 776 assertions |
| CP-08 | Regresión | Filtro de seguridad tras cambios | `--filter="Resena|CabecerasSeguridad"` | Todas en verde | 39 passed / 103 assertions |
| CP-09 | Aceptación/UAT | Registro con rol manipulado | Campo `role=admin` | Rechazo y cuenta `turista` | `AutenticacionFeatureTest`/`AutenticacionApiFeatureTest` |
| CP-10 | Aceptación/UAT | Disponibilidad en hora exacta de cierre | 17:00 dentro de 09:00-17:00 | `ABIERTO` | `DisponibilidadFeatureTest` y Cypress CA-03b |
| CP-11 | No funcional | Smoke k6 con 5 VUs / 10 s | `BASE_URL=127.0.0.1:8000` | p95 < 800 ms | 100/100 checks, p95=2.54 s → NO CUMPLE (documentado) |
| CP-12 | No funcional | Fallback IoT sin sensor | Última lectura persistida | `origen=fallback_bd`, `stale=true` | `TelemetriaAforoServiceTest` en verde |
| CP-13 | Seguridad | CS-02 XSS almacenado en comentario | `<script>...</script>` | Render escapado | `ResenaSeguridadTest` CS-02 en verde |
| CP-14 | Seguridad / SCA | Auditoría de dependencias PHP | `composer.lock` | Sin advisories | `composer audit` → 0; antes 15 en 7 paquetes |

### 5.2. Inventario completo de pruebas automatizadas

**PHPUnit — 27 archivos, 200 métodos de prueba declarados, 7 `#[DataProvider]`, 38 conjuntos de datos, 231 casos ejecutados, 776 aserciones.**

| Archivo | Métodos declarados | `#[DataProvider]` | Casos ejecutados |
| :--- | :---: | :---: | :---: |
| `tests/Unit/AforoServiceTest.php` | 4 | 1 | 9 |
| `tests/Unit/AutenticacionServiceTest.php` | 4 | 0 | 4 |
| `tests/Unit/CercaniaServiceTest.php` | 7 | 0 | 7 |
| `tests/Unit/DisponibilidadServiceTest.php` | 8 | 2 | 20 |
| `tests/Unit/EstadoOperatividadSitioServiceTest.php` | 14 | 0 | 14 |
| `tests/Unit/ExampleTest.php` | 1 | 0 | 1 |
| `tests/Unit/ResenaServiceTest.php` | 18 | 0 | 18 |
| `tests/Unit/TelemetriaAforoServiceTest.php` | 6 | 0 | 6 |
| `tests/Unit/TransporteServiceTest.php` | 9 | 0 | 9 |
| `tests/Feature/AforoModelTest.php` | 4 | 1 | 9 |
| `tests/Feature/AforoPantallaTest.php` | 1 | 0 | 1 |
| `tests/Feature/AutenticacionApiFeatureTest.php` | 9 | 0 | 9 |
| `tests/Feature/AutenticacionFeatureTest.php` | 8 | 0 | 8 |
| `tests/Feature/CabecerasSeguridadTest.php` | 3 | 0 | 3 |
| `tests/Feature/CercaniaFeatureTest.php` | 9 | 0 | 9 |
| `tests/Feature/ConsultarAforoIntegracionTest.php` | 6 | 2 | 10 |
| `tests/Feature/DisponibilidadFeatureTest.php` | 21 | 0 | 21 |
| `tests/Feature/DisponibilidadModelTest.php` | 2 | 0 | 2 |
| `tests/Feature/ExampleTest.php` | 1 | 0 | 1 |
| `tests/Feature/FlujoUnificadoTest.php` | 10 | 0 | 10 |
| `tests/Feature/ResenaModelTest.php` | 1 | 0 | 1 |
| `tests/Feature/ResenaSeguridadTest.php` | 9 | 1 | 14 |
| `tests/Feature/SitioPatrimonialControllerTest.php` | 22 | 0 | 22 |
| `tests/Feature/SitiosImagenesTest.php` | 5 | 0 | 5 |
| `tests/Feature/TelemetriaFeatureTest.php` | 4 | 0 | 4 |
| `tests/Feature/TransporteFeatureTest.php` | 12 | 0 | 12 |
| `tests/Feature/ZonaHorariaSitiosTest.php` | 2 | 0 | 2 |
| **Total** | **200** | **7** | **231** |

Fórmula de expansión verificada: `200 - 7 + 38 = 231` casos ejecutados.

**Cypress — 8 archivos, 27 escenarios `it(...)` declarados.**

| Archivo | Escenarios `it(...)` | Funcionalidad cubierta |
| :--- | :---: | :--- |
| `cypress/e2e/aforo_local.cy.js` | 3 | CUS-01 |
| `cypress/e2e/autenticacion_local.cy.js` | 5 | CUS-07 |
| `cypress/e2e/cercania_local.cy.js` | 4 | CUS-05 |
| `cypress/e2e/disponibilidad_local.cy.js` | 5 | CUS-03 |
| `cypress/e2e/inicio_geolocalizacion.cy.js` | 1 | Flujo Unificado / GPS |
| `cypress/e2e/inicio_ruta.cy.js` | 1 | Flujo Unificado / OSRM |
| `cypress/e2e/telemetria_local.cy.js` | 4 | CUS-06 |
| `cypress/e2e/transporte_local.cy.js` | 4 | CUS-04 |
| **Total** | **27** | — |

Configuración: `cypress.config.js:5-13` (`baseUrl`, `specPattern`, `video: false`, `defaultCommandTimeout: 10000`).

**Fragmentos reales en formato Given-When-Then:**

Unitaria — `tests/Unit/TransporteServiceTest.php:23-36`:

```php
/**
 * Given: tipo de servicio `BUS_COLECTIVO`, 2 pasajeros y precio unitario 1.00.
 * When: se calcula el costo del transporte con esos datos.
 * Then: el costo total es 2.00, porque se cobra 1.00 por pasajero.
 */
public function test_calcula_el_costo_total_para_bus_colectivo_urbano(): void
{
    $resultado = $this->servicio->calcularCostoTransporte(TransporteService::BUS_COLECTIVO, 2, 1.00);

    $this->assertSame(2.00, $resultado);
}
```

Integración — `tests/Feature/ConsultarAforoIntegracionTest.php:43-57`:

```php
// Given: sensor falso con capacidad 100 y la ocupación del caso límite.
Http::fake([
    '*' => Http::response(['capacidad' => 100, 'ocupacion' => $ocupacion], 200),
]);

// When: se consulta la API con el slug del sitio.
$respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

// Then: el JSON devuelve el slug y clasifica con las reglas 50/80.
$respuesta->assertOk()
    ->assertExactJson([
        'sitio_id' => 'machu-picchu',
        'nivel_aforo' => $nivelEsperado,
    ]);
```

E2E — `cypress/e2e/transporte_local.cy.js:10-26`:

```js
/**
 * Given: `BUS_COLECTIVO`, 2 pasajeros y precio unitario 15.00.
 * When: se envía el formulario y se espera la tarjeta de resultado.
 * Then: el badge es `COBRO POR PASAJERO` y el total es `S/ 30.00`.
 */
cy.get('[data-cy="tipo-servicio"]').select('BUS_COLECTIVO');
cy.get('[data-cy="pasajeros"]').clear().type('2');
cy.get('[data-cy="precio-unitario"]').clear().type('15.00');
cy.get('form').contains('button', 'Calcular costo total').click();
cy.get('[data-cy="badge-resultado"]').should('contain', 'COBRO POR PASAJERO');
cy.get('[data-cy="costo-total"]').should('contain', 'S/ 30.00');
```

### 5.3. Pruebas no funcionales (k6, JMeter y resiliencia IoT)

**Artefactos k6:**

| Artefacto | Configuración verificada |
| :--- | :--- |
| `tests/no-funcionales/cuscogo_carga.js:7-17` | stages 10s→10 VUs, 20s→30 VUs, 10s→0; umbrales `p(95)<800` y `checks rate>0.95`; ruta `GET /sitios/disponibilidad` |
| `k6/smoke_test.js` | 5 VUs / 10 s; valida portada, vistas públicas, APIs públicas y `/api/me` |
| `k6/cuscogo_rendimiento_integral.js` | 15s→5 VUs, 30s→20 VUs, 15s→0 VUs; seis grupos funcionales |
| `docs/pruebas_no_funcionales_k6.md` | Diseño, matriz de endpoints, comandos e interpretación |
| `docs/resumen_k6_cuscogo.json` | Resultado guardado con métricas exactas |

**Métricas exactas de `docs/resumen_k6_cuscogo.json`:**

| Métrica | Valor guardado |
| :--- | :--- |
| `http_reqs.count` | 188 |
| `http_reqs.rate` | 1.9634260453120738 req/s |
| `iterations.count` | 1 |
| `vus_max.max` | 20 |
| `http_req_duration.avg` | 5761.505271808511 ms |
| `http_req_duration.p(95)` | 9613.40927 ms |
| `http_req_duration.max` | 9761.9317 ms |
| `http_req_duration.min` | 423.3841 ms |
| `http_req_duration{threshold p(95)<800}` | `true` (bandera inconsistente con el valor medido) |
| `checks.passes` | 362 |
| `checks.fails` | 0 |
| `checks.value` | 1 |
| `checks{threshold rate>0.95}` | `false` (bandera inconsistente con 362/0) |
| `http_req_failed.passes` | 0 |
| `http_req_failed.fails` | 125 |
| `http_req_failed.value` | 0 |
| `group_duration.p(95)` | 28062.30022 ms |
| `data_received.count` | 2896381 bytes |
| `data_sent.count` | 206324 bytes |

Ejecuciones documentadas en `docs/pruebas_no_funcionales_k6.md:173-186`:

| Comando documentado | Checks | p95 | Dictamen documentado |
| :--- | :--- | :--- | :--- |
| `k6 run k6/smoke_test.js` | 100/100, 0 HTTP 500 | 2.54 s | NO CUMPLE el umbral de 800 ms |
| `k6 run k6/cuscogo_rendimiento_integral.js --stage 2s:1 --stage 2s:2 --stage 1s:0` | 92/92, 0 HTTP 500 | 1.49 s | Referencia no representativa de 20 VUs |

Causa registrada: `php artisan serve` es monohilo en el entorno Windows; la recomendación documentada es medir contra Apache/PHP-FPM de XAMPP con `BASE_URL` apuntando al virtual host.

**JMeter:** `tests/no-funcionales/cuscogo_rendimiento.jmx` declara JMeter 5.6.3, 10 hilos, ramp-up 5 s, 1 iteración, `GET http://127.0.0.1:8000/sitios/disponibilidad` y `DurationAssertion` de 500 ms (`:5,20-21,28-49`). No existe un `.jtl` ni reporte HTML guardado en el repositorio; por tanto no se reportan tiempos observados. Comando reproducible:

```powershell
jmeter -n -t tests/no-funcionales/cuscogo_rendimiento.jmx -l resultados/jmeter_cuscogo.jtl -e -o resultados/jmeter_html
```

Comandos k6 exactos:

```powershell
php artisan migrate:fresh --seed
php artisan serve
k6 run k6/smoke_test.js
k6 run k6/cuscogo_rendimiento_integral.js
k6 run k6/cuscogo_rendimiento_integral.js --summary-export=resultados/integral_summary.json
```

**Resiliencia IoT:** `TelemetriaAforoService` implementa caché `telemetria:sitio:{id}` con TTL de 15 s (`:26,57,104`), consulta en vivo con persistencia en `aforo_lecturas` (`:77-106`) y fallback ordenado por `registrado_en DESC, id DESC` sin escribir caché para permitir recuperación inmediata (`:109-143`). `tests/Unit/TelemetriaAforoServiceTest.php` y `tests/Feature/TelemetriaFeatureTest.php` validan HTTP 500, timeout, sin lecturas y respaldo con `stale=true`.

### 5.4. Pruebas de seguridad (OWASP ZAP y hardening HTTP)

**Configuración:** `tests/no-funcionales/cuscogo_seguridad.yaml` define contexto `CuscoGO`, URL `http://127.0.0.1:8000`, jobs `spider` y `passiveScan-wait` de 2 minutos y reporte `traditional-html` en `tests/no-funcionales/`. El reporte guardado `reporte_seguridad_cuscogo.html` corresponde al escaneo inicial del 17/11/2026 con ZAP 2.17.0.

| Alerta ZAP | Nombre | Nivel | Instancias | Estado real |
| :--- | :--- | :---: | :---: | :--- |
| 20020 | PHP Version with Known Vulnerabilities (`PHP/8.2.12`) | Alto | 1 | Mitigado: `X-Powered-By` eliminado en middleware; versión de PHP no corregida en entorno |
| 10038 | Cabecera CSP no configurada | Medio | 2 | Corregido: CSP con `default-src 'self'` y directivas de marco/formulario |
| 90003 | Falta atributo de integridad (SRI) | Medio | 1 | Deuda abierta: CDNs de fuentes sin `integrity` |
| 10020 | Falta cabecera Anti-Clickjacking | Medio | 1 | Corregido: `X-Frame-Options: DENY` + `frame-ancestors 'none'` |
| 10010 | Cookie sin flag HttpOnly (`XSRF-TOKEN`) | Bajo | 1 | Mitigado por diseño: token CSRF legible por JS; cookie de sesión sí es HttpOnly |
| 10037 | Divulgación mediante `X-Powered-By` | Bajo | 2 | Corregido con doble eliminación |
| 10021 | Falta `X-Content-Type-Options` | Bajo | 2 | Corregido con `nosniff` |
| 10112 | Respuesta de gestión de sesión identificada | Informativo | 1 | Aceptado: ZAP indica que no hay nada que corregir |

**Hardening verificado en `app/Http/Middleware/CabecerasSeguridad.php`:** CSP (`:64-85`), `X-Frame-Options: DENY` (`:93`), `X-Content-Type-Options: nosniff` (`:100`), `Referrer-Policy: strict-origin-when-cross-origin` (`:107`) y eliminación de `X-Powered-By` (`:117-118`). Registro global en `bootstrap/app.php:29-30`. `tests/Feature/CabecerasSeguridadTest.php` valida las cabeceras en reseñas, en todo el sitio y en la portada con Leaflet/OSRM.

CS-01 y CS-02 están documentadas como aprobadas el 28/11/2026 en `docs/historias/CUS-02-registrar-resena.md`; no se incorporó un segundo HTML de ZAP posterior a la remediación, por lo que la verificación versionada es la suite automatizada y el `composer audit` limpio.

### 5.5. Análisis de dependencias y vulnerabilidades SCA

**Línea base (`tests/no-funcionales/composer-audit-antes.txt`):** `Found 15 security vulnerability advisories affecting 7 packages`.

| Paquete | CVE | Severidad declarada en el archivo |
| :--- | :--- | :--- |
| `laravel/framework` | CVE-2026-128083 | low |
| `symfony/http-foundation` | CVE-2026-121619 | no declarada |
| `symfony/http-foundation` | CVE-2026-133748 | no declarada |
| `symfony/http-foundation` | CVE-2026-135802 | no declarada |
| `symfony/http-foundation` | CVE-2026-135801 | no declarada |
| `symfony/http-foundation` | CVE-2026-118514 | no declarada |
| `symfony/http-kernel` | CVE-2026-133743 | no declarada |
| `symfony/http-kernel` | CVE-2026-123339 | no declarada |
| `symfony/mailer` | CVE-2026-133751 | no declarada |
| `symfony/mailer` | CVE-2026-133755 | no declarada |
| `symfony/mime` | CVE-2026-45070 | medium |
| `symfony/routing` | CVE-2026-133746 | no declarada |
| `symfony/routing` | CVE-2026-133754 | no declarada |
| `symfony/routing` | CVE-2026-118516 | no declarada |
| `symfony/yaml` | CVE-2026-123792 | no declarada |

**Estado actual:** `composer audit` devuelve `No security vulnerability advisories found.`, idéntico a `tests/no-funcionales/composer-audit-despues.txt`. La reducción es de 15 a 0 avisos.

**Limitación de datos SCA:** `composer.lock` y `package-lock.json` no contienen campos `CWE`, `CVSS`, `EPSS` ni `KEV`; el reporte ZAP guardado enumera CVEs por severidad pero tampoco incluye esas puntuaciones. En consecuencia, **CWE, CVSS, EPSS y KEV no se encuentran verificados en el repositorio** y no se inventan valores para ellos.

**JavaScript:** `npm audit` y `npm audit --json` fallaron con `read ECONNRESET` al consultar `https://registry.npmjs.org/-/npm/v1/security/advisories/bulk`. No hay resultado SCA de Node.js concluyente en esta auditoría.

---

## 6. Resultados y calidad del software

### 6.1. Tabla consolidada de resultados de ejecución

| Herramienta | Comando | Resultado | Dictamen |
| :--- | :--- | :--- | :--- |
| PHPUnit (total) | `php artisan test --colors=never` | 231 passed, 776 assertions, 14.19 s | CUMPLE |
| PHPUnit Unit | `php artisan test --testsuite=Unit` | 88 passed, 157 assertions | CUMPLE |
| PHPUnit Feature | `php artisan test --testsuite=Feature` | 143 passed, 619 assertions | CUMPLE |
| PHPUnit regresión seguridad | `php artisan test --filter="Resena|CabecerasSeguridad"` | 39 passed, 103 assertions | CUMPLE |
| Pint | `vendor/bin/pint --test` | 6 archivos con fixers pendientes | NO CUMPLE |
| Composer Audit | `composer audit --format=plain` | 0 advisories | CUMPLE |
| npm Audit | `npm audit` | Error de red `ECONNRESET` | NO CONCLUYENTE |
| Cypress | Revisión de specs | 8 archivos, 27 escenarios | INVENTARIO OK |
| k6 (documentado) | `k6 run k6/smoke_test.js` | 100/100 checks, p95 2.54 s | NO CUMPLE umbral 800 ms |
| k6 (guardado) | `docs/resumen_k6_cuscogo.json` | p95 9613.40927 ms, 362 checks, 0 fails | NO CUMPLE + banderas inconsistentes |
| JMeter | Revisión de `.jmx` | 10 hilos, ramp-up 5 s, aserción 500 ms | SIN RESULTADO GUARDADO |
| OWASP ZAP | Reporte HTML del 17/11 | 8 alertas (1 alta, 3 medias, 3 bajas, 1 info) | REMEDIACIÓN PARCIAL |

### 6.2. Registro de defectos y hallazgos

| ID | Hallazgo | Evidencia | Estado | Prioridad |
| :--- | :--- | :--- | :--- | :--- |
| H-01 | 15 avisos de seguridad PHP en la línea base | `composer-audit-antes.txt` | Corregido | P1 |
| H-02 | Manipulación de calificación y XSS en reseñas | `ResenaSeguridadTest.php` CS-01/CS-02 | Corregido | P1 |
| H-03 | Cabeceras CSP, anti-clickjacking, nosniff y versión PHP expuesta | Reporte ZAP + `CabecerasSeguridad.php:64-118` | Corregido | P1 |
| H-04 | Escalada de rol mediante campo `role` del cliente | `RegisterRequest` + `AutenticacionService` | Corregido | P1 |
| H-05 | p95 por encima de 800 ms en ejecuciones k6 documentadas y guardadas | `docs/pruebas_no_funcionales_k6.md:181-184`; `resumen_k6_cuscogo.json` | Mitigado | P1 |
| H-06 | Banderas de umbral contradictorias en el JSON guardado de k6 | `resumen_k6_cuscogo.json:72-74,95-98` vs p95 9613.40927 ms | Deuda abierta | P1 |
| H-07 | `vendor/bin/pint --test` falla en 6 archivos | Salida real de Pint | Deuda abierta | P2 |
| H-08 | `npm audit` no verificable por `ECONNRESET` | Salida real de npm | Deuda abierta | P2 |
| H-09 | SRI ausente en recursos CDN (ZAP 90003) | Reporte ZAP | Deuda abierta | P3 |
| H-10 | JMeter sin resultado guardado y umbral 500 ms distinto al de k6 | `cuscogo_rendimiento.jmx:47-49` | Deuda abierta | P3 |
| H-11 | Deriva documental: `CUS-03-disponibilidad.md` reporta 164/477 frente a 231/776 reales, con cambio local no confirmado | `git diff` y salida de `php artisan test` | Deuda abierta | P3 |
| H-12 | `XSRF-TOKEN` sin HttpOnly | Reporte ZAP 10010 | Mitigado | P3 |

Conteo: 4 Corregidos, 2 Mitigados, 6 Deuda abierta.

### 6.3. Priorización y tratamiento

| Prioridad | Hallazgos | Tratamiento recomendado |
| :--- | :--- | :--- |
| P1 | H-01 a H-06 | Mantener suites de regresión; corregir exportación de umbrales k6; medir en servidor multi-worker antes de aceptar rendimiento |
| P2 | H-07, H-08 | Ejecutar `vendor/bin/pint` y confirmar con `--test`; reintentar `npm audit` con red estable y guardar evidencia |
| P3 | H-09 a H-12 | Añadir SRI o auto-hospedar fuentes; guardar reporte JMeter; sincronizar documentación y confirmar el cambio local |

### 6.4. Métricas de calidad con fórmulas explícitas

| Métrica | Fórmula | Cálculo | Valor |
| :--- | :--- | :--- | :---: |
| Tasa de aprobación PHPUnit | `pasadas / total * 100` | `231 / 231 * 100` | 100% |
| Densidad de aserciones | `aserciones / pruebas` | `776 / 231` | 3.36 |
| Cobertura de historias | `CUS implementados / CUS planificados * 100` | `7 / 10 * 100` | 70% |
| Escenarios Cypress por spec | `escenarios / archivos` | `27 / 8` | 3.375 |
| Adherencia Pint | `(archivos PHP - archivos con fixers) / archivos PHP * 100` | `(134 - 6) / 134 * 100` | 95.52% |
| Reducción de avisos PHP | `(antes - después) / antes * 100` | `(15 - 0) / 15 * 100` | 100% |
| Tasa de checks k6 guardados | `passes / (passes + fails) * 100` | `362 / (362 + 0) * 100` | 100% |
| Cumplimiento umbral p95 | `umbrales cumplidos / umbrales definidos * 100` | `0 / 1 * 100` | 0% |
| Cobertura de tipos de prueba | `tipos con evidencia / 7 * 100` | `7 / 7 * 100` | 100% |
| Cierre de hallazgos | `(Corregidos + Mitigados) / total * 100` | `(4 + 2) / 12 * 100` | 50% |

> La denominación de 134 archivos PHP corresponde a `app/`, `bootstrap/`, `config/`, `database/`, `routes/` y `tests/`; Pint señaló 6 de ellos.

### 6.5. Evaluación según ISO/IEC 25010

| Característica | Valoración 1-5 | Sustento técnico |
| :--- | :---: | :--- |
| Adecuación funcional | 4.5 | RF-01 a RF-18 con 18 requerimientos mapeados a pruebas; CUS-08 a CUS-10 fuera de alcance documentado |
| Eficiencia de rendimiento | 2.5 | Funcionalidad correcta, pero p95 medido 9613.40927 ms y documento de smoke con 2.54 s frente al objetivo de 800 ms |
| Compatibilidad | 4.0 | Contratos JSON con claves legadas; rutas numéricas y por slug conviven en `routes/web.php` |
| Usabilidad | 4.0 | Selectores `data-cy`, formularios con mensajes en español, portada con mapa y ficha unificada |
| Fiabilidad | 4.0 | Caché, persistencia y fallback IoT; 0 errores inesperados en suites PHPUnit y checks k6 |
| Seguridad | 3.5 | Composer audit limpio y cabeceras corregidas; persisten SRI, npm no verificable y banderas k6 inconsistentes |
| Mantenibilidad | 3.5 | Contratos e IoC bien delimitados; 6 archivos incumplen Pint y documentación tiene deriva de cifras |
| Portabilidad | 4.0 | SQLite en pruebas, MySQL local, Vite/Tailwind y comandos reproducibles en Windows |

---

## 7. Conclusiones y recomendaciones priorizadas

1. **P1 — Corregir la coherencia del resumen k6:** regenerar `--summary-export` con `k6 run` sobre el servidor objetivo y verificar que `thresholds.p(95)<800` sea `false` cuando `p(95)=9613.40927 ms`. La bandera actual `true` puede inducir a un dictamen falso.
2. **P1 — Medir rendimiento en un servidor multi-worker:** repetir `k6 run k6/cuscogo_rendimiento_integral.js` contra Apache/PHP-FPM con `BASE_URL` real; el cuello identificado es `php artisan serve` monohilo.
3. **P1 — Mantener la barrera de regresión:** la suite de 231 pruebas y 776 aserciones debe ejecutarse antes de cada merge a `main`, junto con `--filter="Resena|CabecerasSeguridad"`.
4. **P2 — Normalizar estilo:** ejecutar `vendor/bin/pint` sobre los 6 archivos identificados y confirmar `vendor/bin/pint --test` en verde.
5. **P2 — Cerrar SCA JavaScript:** repetir `npm audit` con conectividad estable y versionar el resultado; hoy el endpoint respondió `ECONNRESET`.
6. **P3 — Completar SRI y evidencia JMeter:** añadir `integrity`/`crossorigin` o auto-hospedar fuentes, y guardar `.jtl` + HTML de JMeter para comparar su umbral de 500 ms con el de k6.
7. **P3 — Sincronizar documentación:** actualizar `docs/historias/CUS-03-disponibilidad.md` a 231/776 y confirmar o descartar el cambio local pendiente.

---

## Anexos técnicos

### Anexo A — Inventario de artefactos PHPUnit

Ver sección 5.2. Resumen: 27 archivos, 200 métodos declarados, 7 `#[DataProvider]`, 38 data sets, 231 casos ejecutados, 776 aserciones.

### Anexo B — Inventario de artefactos Cypress

Ver sección 5.2. Resumen: 8 specs, 27 escenarios `it(...)`, configuración en `cypress.config.js`.

### Anexo C — Artefactos no funcionales

| Archivo | Contenido |
| :--- | :--- |
| `tests/no-funcionales/cuscogo_carga.js` | k6 básico, stages 10/30/10 s, umbrales 800 ms y 95% checks |
| `tests/no-funcionales/cuscogo_rendimiento.jmx` | JMeter 5.6.3, 10 hilos, ramp-up 5 s, aserción 500 ms |
| `tests/no-funcionales/cuscogo_seguridad.yaml` | Contexto ZAP, spider + passiveScan-wait, reporte HTML |
| `tests/no-funcionales/reporte_seguridad_cuscogo.html` | 8 alertas del escaneo del 17/11/2026 |
| `docs/pruebas_no_funcionales_k6.md` | Diseño, matriz de endpoints y ejecuciones documentadas |
| `docs/resumen_k6_cuscogo.json` | Métricas exactas guardadas de k6 |
| `k6/smoke_test.js` | Smoke 5 VUs / 10 s |
| `k6/cuscogo_rendimiento_integral.js` | Carga integral hasta 20 VUs |

### Anexo D — Rutas, contratos y servicios

| Grupo | Cantidad verificada | Evidencia |
| :--- | :---: | :--- |
| Rutas totales | 48 | `php artisan route:list --json` |
| Contratos en `app/Contracts/` | 9 | `AutenticacionServiceInterface`, `CercaniaServiceInterface`, `DisponibilidadServiceInterface`, `ResenaRepository`, `SiteSensorClientInterface`, `SiteSensorInterface`, `TelemetriaAforoServiceInterface`, `TransporteServiceInterface`, `UsuarioRepositoryInterface` |
| Servicios en `app/Services/` | 12 | Aforo, Autenticación, Cercanía, Disponibilidad, HttpSiteSensor, HttpSiteSensorClient, Resena, SensorDemo, SimulatedSiteSensor, Telemetría, TransporteDesdeUbicación, Transporte |
| Middleware de seguridad | 4 | `CabecerasSeguridad`, `SecurityHeaders`, `EnsureUserIsAdmin`, `RoleMiddleware` |
| Historias documentadas | 7 | `docs/historias/CUS-01` a `CUS-07` |

### Anexo E — Trazabilidad de PRs y commits

PR #1 `805cfbf`, #2 `74999e6`, #3 `04832f1`, #4 `1859152`, #5 `f77584f`, #6 `7b712b5`. Commits posteriores: `7950cde` (CUS-07), `1760539` (flujo unificado), `af3fb25` (mapas/OSRM), `b40fa6f` (navbar), `34f3d03` (foto Plaza de Armas), `7a0eb6a` (k6). Ramas listadas en la sección 3.4.

### Anexo F — Evidencia de seguridad y SCA

| Evidencia | Resultado |
| :--- | :--- |
| `composer-audit-antes.txt` | 15 advisories / 7 paquetes |
| `composer-audit-despues.txt` | `No security vulnerability advisories found.` |
| `composer audit` en vivo | Ídem al archivo "después" |
| `npm audit` en vivo | `ECONNRESET`, sin dictamen |
| Reporte ZAP | 1 alta, 3 medias, 3 bajas, 1 informativa |
| `CabecerasSeguridadTest.php` | 3 pruebas en verde |
| `ResenaSeguridadTest.php` | 14 pruebas en verde |

### Anexo G — Fichas detalladas de casos de prueba (14 casos: 2 por tipo)

> Nota de evidencia: las referencias `Captura C1` a `Captura F1` son evidencia externa aportada por el equipo y **no se encuentran versionadas en el repositorio**. Si se conservan, deben guardarse en `docs/evidencias/`. Los resultados ejecutados en esta auditoría se identifican con el comando y el archivo versionado correspondiente.

#### Tipo 1: Pruebas Unitarias

**CP-01 — Clasificación de aforo en límite bajo**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Unitaria |
| **ID / Prioridad** | CP-01 / Alta (RF-02) |
| **Objetivo** | Verificar que una ocupación de 50 sobre 100 se clasifica exactamente como `Bajo`. |
| **Precondición** | Mock de `SiteSensorInterface` inyectado en `AforoService`, con capacidad 100 y ocupación 50 para `machu-picchu`. |
| **Datos de entrada** | `sitioId='machu-picchu'`, sensor simulado con `capacidad=100`, `ocupacion=50` |
| **Pasos** | 1. Instanciar `AforoService` con el mock. 2. Ejecutar `calcularNivelAforo('machu-picchu')`. 3. Comparar el resultado. |
| **Resultado esperado** | `Bajo` |
| **Resultado obtenido** | **APROBADO** en `tests/Unit/AforoServiceTest.php:21-61`, data set `'Ocupacion 50% (Límite Bajo)'` (`assertEquals`). Evidencia ejecutada con `php artisan test --testsuite=Unit`; captura externa **C1**. |

**CP-02 — Tarifa fija de transporte privado**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Unitaria |
| **ID / Prioridad** | CP-02 / Alta (RF-11) |
| **Objetivo** | Confirmar que la modalidad `PRIVADO` mantiene una tarifa fija sin multiplicar por pasajeros. |
| **Precondición** | Instancia aislada de `TransporteService`. |
| **Datos de entrada** | `TransporteService::PRIVADO`, `pasajeros=3`, `precio_unitario=45.00` |
| **Pasos** | 1. Invocar `calcularCostoTransporte(TransporteService::PRIVADO, 3, 45.00)`. 2. Validar igualdad estricta con `assertSame`. |
| **Resultado esperado** | `45.00` |
| **Resultado obtenido** | **APROBADO** en `tests/Unit/TransporteServiceTest.php:63-69`. Evidencia ejecutada con `php artisan test --testsuite=Unit`; captura externa **C1**. |

#### Tipo 2: Pruebas de Integración

**CP-03 — API de aforo con lectura inválida**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Integración |
| **ID / Prioridad** | CP-03 / Alta (RF-03) |
| **Objetivo** | Verificar la traducción de una excepción de dominio a código HTTP `422` en la API REST. |
| **Precondición** | `config('services.aforo_sensor.driver')='http'` y respuesta simulada con `Http::fake()`. |
| **Datos de entrada** | `capacidad=100`, `ocupacion=120` |
| **Pasos** | 1. Simular respuesta del sensor. 2. Ejecutar `GET /api/sitios/machu-picchu/aforo`. 3. Validar estado y JSON exacto. |
| **Resultado esperado** | HTTP `422` y `{"mensaje":"Error: La ocupación supera la capacidad máxima."}` |
| **Resultado obtenido** | **APROBADO** en `tests/Feature/ConsultarAforoIntegracionTest.php:59-83`. Evidencia ejecutada con `php artisan test --testsuite=Feature`; captura externa **C1**. |

**CP-04 — Telemetría IoT con sensor caído e histórico en base de datos**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Integración |
| **ID / Prioridad** | CP-04 / Alta (RF-15, RF-16 / RNF-03, RNF-04, RNF-05) |
| **Objetivo** | Verificar la recuperación automática desde la última lectura histórica con bandera `stale=true`. |
| **Precondición** | Sitio registrado con `sensor_id` y lectura previa persistida en `aforo_lecturas`. |
| **Datos de entrada** | Excepción `SensorNoDisponibleException` simulada en el cliente HTTP. |
| **Pasos** | 1. Simular caída del sensor. 2. Llamar a `obtenerAforoConFallback`. 3. Inspeccionar el DTO y la respuesta API. |
| **Resultado esperado** | HTTP `200`, `origen=fallback_bd`, `stale=true` y sin error `500`. |
| **Resultado obtenido** | **APROBADO** en `tests/Unit/TelemetriaAforoServiceTest.php:109-131` y `tests/Feature/TelemetriaFeatureTest.php:70-95`. Captura externa **C1**. |

#### Tipo 3: Pruebas Funcionales / E2E (Cypress)

**CP-05 — Cotización web de bus interurbano**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Funcional / E2E |
| **ID / Prioridad** | CP-05 / Alta (RF-10) |
| **Objetivo** | Validar el flujo completo de cotización de transporte en navegador real. |
| **Precondición** | `cy.loginComoTurista()` y servidor activo en `http://127.0.0.1:8000`. |
| **Datos de entrada** | `BUS_COLECTIVO`, `pasajeros=2`, `precio_unitario=15.00` |
| **Pasos** | 1. Visitar `/transporte/calcular`. 2. Completar formulario. 3. Enviar. 4. Verificar badge y monto total. |
| **Resultado esperado** | Badge `COBRO POR PASAJERO` y total `S/ 30.00`. |
| **Resultado obtenido** | Escenario `CA-01` declarado en `cypress/e2e/transporte_local.cy.js:9-26`. Ejecución reportada por el equipo en **Captura C2** (externa); no reproducida en esta auditoría. |

**CP-06 — Bloqueo de catálogo administrativo para usuario turista**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Funcional / E2E |
| **ID / Prioridad** | CP-06 / Alta (RF-18) |
| **Objetivo** | Verificar el control de acceso por roles desde la interfaz web. |
| **Precondición** | Sesión autenticada mediante `cy.loginComoTurista()`. |
| **Datos de entrada** | Navegación directa hacia `/sitios` o `/admin/sitios`. |
| **Pasos** | 1. Iniciar sesión como turista. 2. Intentar abrir la ruta administrativa. 3. Verificar rechazo. |
| **Resultado esperado** | Acceso denegado (`403`) o redirección bloqueada. |
| **Resultado obtenido** | Escenario `CA-04` declarado en `cypress/e2e/autenticacion_local.cy.js:79`; respaldo en `tests/Feature/AutenticacionFeatureTest.php` y `tests/Feature/FlujoUnificadoTest.php:174`. Ejecución reportada en **Captura C2** (externa). |

#### Tipo 4: Pruebas de Regresión

**CP-07 — Suite completa de regresión tras integración del Flujo Unificado**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Regresión |
| **ID / Prioridad** | CP-07 / Crítica (RF-01..RF-18 / RNF-16) |
| **Objetivo** | Confirmar que la integración de `CUS-01` a `CUS-07` y el flujo unificado no rompieron rutas previas. |
| **Precondición** | Dependencias instaladas, base SQLite en memoria y binding condicional `{sitio}` vigente. |
| **Datos de entrada** | `php artisan test --colors=never` |
| **Pasos** | 1. Ejecutar toda la batería Unit y Feature. 2. Verificar conteo de pruebas y aserciones. |
| **Resultado esperado** | 100% de pruebas aprobadas (`0` fallos). |
| **Resultado obtenido** | **APROBADO**: `231 passed`, `776 assertions` en `14.19 s`. Evidencia ejecutada en esta auditoría; captura externa **C1**. |

**CP-08 — Regresión dirigida de seguridad aplicativa**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Regresión |
| **ID / Prioridad** | CP-08 / Alta (RNF-06..RNF-12, RNF-16) |
| **Objetivo** | Revalidar controles anti-XSS, CSRF, validación estricta y cabeceras HTTP tras cambios en vistas. |
| **Precondición** | Middleware `CabecerasSeguridad` registrado globalmente. |
| **Datos de entrada** | `php artisan test --filter="Resena|CabecerasSeguridad" --colors=never` |
| **Pasos** | 1. Ejecutar filtro de seguridad. 2. Comprobar que todas las aserciones pasen. |
| **Resultado esperado** | `0` fallos en las 39 pruebas filtradas. |
| **Resultado obtenido** | **APROBADO**: `39 passed`, `103 assertions` en `0.78 s`. Evidencia ejecutada en esta auditoría; captura externa **C1**. |

#### Tipo 5: Pruebas de Aceptación (UAT)

**CP-09 — Registro con intento de escalada de rol (`role=admin`)**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Aceptación / UAT |
| **ID / Prioridad** | CP-09 / Crítica (CUS-07 / RF-18) |
| **Objetivo** | Cumplir el criterio de aceptación de `CUS-07` que impide auto-asignarse rol administrador. |
| **Precondición** | Endpoints `/register` y `/api/register` disponibles. |
| **Datos de entrada** | Datos válidos de registro + campo manipulado `role = "admin"`. |
| **Pasos** | 1. Enviar petición de registro con `role=admin`. 2. Verificar rechazo y ausencia de usuario creado. |
| **Resultado esperado** | Web: `302` a `/register`, error de sesión en `role`, `assertGuest()` y DB sin usuario. API: `422` con `assertJsonValidationErrors('role')`. |
| **Resultado obtenido** | **APROBADO** en `tests/Feature/AutenticacionFeatureTest.php:68-82` y `tests/Feature/AutenticacionApiFeatureTest.php:56-61`; escenario Cypress `CA-02` en `cypress/e2e/autenticacion_local.cy.js:39`. Capturas externas **C1** y **C2**. |

**CP-10 — Disponibilidad horaria en límite exacto de cierre**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Aceptación / UAT |
| **ID / Prioridad** | CP-10 / Alta (CUS-03 / RF-07, RF-09) |
| **Objetivo** | Cumplir el criterio de aceptación de `CUS-03` sobre límites horarios inclusivos. |
| **Precondición** | Sitio patrimonial activo con horario `09:00` a `17:00` (`America/Lima`). |
| **Datos de entrada** | `hora_actual = "17:00"` |
| **Pasos** | 1. Evaluar disponibilidad del sitio. 2. Verificar estado devuelto. |
| **Resultado esperado** | `ABIERTO` |
| **Resultado obtenido** | **APROBADO** en `tests/Feature/DisponibilidadFeatureTest.php` y escenario Cypress `CA-03b` en `cypress/e2e/disponibilidad_local.cy.js:115`. Capturas externas **C1** y **C2**. |

#### Tipo 6: Pruebas No Funcionales (Rendimiento, Carga y Resiliencia)

**CP-11 — Prueba de rendimiento concurrente con Apache JMeter y carga con k6**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | No funcional |
| **ID / Prioridad** | CP-11 / Alta (RNF-01, RNF-02) |
| **Objetivo** | Medir tiempos de respuesta y tasa de error bajo peticiones concurrentes sobre `/sitios/disponibilidad`. |
| **Precondición** | Servidor activo en `http://127.0.0.1:8000` con base de datos sembrada. |
| **Datos de entrada** | Plan JMeter (`10` hilos, rampa `5 s`, aserción `<= 500 ms`) y script k6 (`30` VUs, `40 s`, umbral `p(95)<800`). |
| **Pasos** | 1. Ejecutar `cuscogo_rendimiento.jmx` en JMeter. 2. Ejecutar `k6 run tests/no-funcionales/cuscogo_carga.js`. 3. Analizar latencias y fallos HTTP. |
| **Resultado esperado** | `0%` de error HTTP; JMeter `<= 500 ms`; k6 `p(95) < 800 ms`. |
| **Resultado obtenido** | **JMeter**: `10` muestras, promedio `247 ms`, máx. `309 ms`, `0.00%` error según **Captura D2** (externa, no versionada); el repositorio solo contiene `tests/no-funcionales/cuscogo_rendimiento.jmx`. **k6**: `162/162` checks y `0/324` HTTP fallidos en la ejecución local del 30/11/2026 (**Captura D1**, externa), con `p(95)=3.00 s` → **UMBRAL NO CUMPLE**. El archivo versionado `docs/resumen_k6_cuscogo.json` registra `p(95)=9613.40927 ms` para otra corrida; ambas evidencias se conservan con su origen. |

**CP-12 — Resiliencia de telemetría IoT ante fallo total del sensor**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | No funcional |
| **ID / Prioridad** | CP-12 / Alta (RNF-03, RNF-04, RNF-05) |
| **Objetivo** | Garantizar continuidad operativa y degradación controlada sin errores `500` cuando falla el sensor externo. |
| **Precondición** | Caché vacía y última lectura válida persistida en base de datos. |
| **Datos de entrada** | Fallo simulado con timeout de `3 s` y `2` reintentos (`200 ms`). |
| **Pasos** | 1. Simular caída de red del sensor. 2. Agotar timeout/reintentos. 3. Consultar telemetría y verificar bandera `stale` y origen. |
| **Resultado esperado** | Sin HTTP `500`; tras agotar los reintentos responde con `stale=true`, `origen=fallback_bd` y la última lectura válida. |
| **Resultado obtenido** | **APROBADO** en `tests/Unit/TelemetriaAforoServiceTest.php:109-131` y `tests/Feature/TelemetriaFeatureTest.php:70-95`. Captura externa **C1**. |

#### Tipo 7: Pruebas de Seguridad y Análisis SCA

**CP-13 — CS-02: Prevención de XSS almacenado y verificación de cabeceras HTTP**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Seguridad |
| **ID / Prioridad** | CP-13 / Crítica (RNF-06, RNF-07, RNF-08, RNF-12) |
| **Objetivo** | Confirmar que las etiquetas `<script>` se escapan en Blade y las cabeceras defensivas están activas. |
| **Precondición** | Sitio activo y middleware `CabecerasSeguridad` registrado globalmente. |
| **Datos de entrada** | Comentario con payload `<script>alert('XSS')</script>` e inspección HTTP de portada. |
| **Pasos** | 1. Publicar reseña con script. 2. Verificar renderizado escapado. 3. Inspeccionar headers en DevTools. |
| **Resultado esperado** | Script neutralizado en HTML; presencia de `CSP`, `X-Frame-Options: DENY` y `nosniff`; ausencia de `X-Powered-By`. |
| **Resultado obtenido** | **APROBADO** en `tests/Feature/ResenaSeguridadTest.php` (CS-02) y `tests/Feature/CabecerasSeguridadTest.php`. El reporte ZAP versionado `tests/no-funcionales/reporte_seguridad_cuscogo.html` documenta los hallazgos iniciales corregidos; no existe un ZAP posterior guardado. DevTools en **Captura E2** (externa). |

**CP-14 — Auditoría de vulnerabilidades en dependencias (SCA)**

| Campo | Detalle |
| :--- | :--- |
| **Tipo** | Seguridad / SCA |
| **ID / Prioridad** | CP-14 / Alta (RNF-14) |
| **Objetivo** | Verificar la erradicación de vulnerabilidades conocidas en dependencias PHP. JavaScript queda como verificación no concluyente. |
| **Precondición** | Archivos `composer.lock` y `package-lock.json` actualizados. |
| **Datos de entrada** | `composer audit --format=plain` y `npm audit`. |
| **Pasos** | 1. Ejecutar auditoría de Composer y npm. 2. Comparar contra la línea base (`15` avisos en `7` paquetes). |
| **Resultado esperado** | `0` advertencias activas en PHP. |
| **Resultado obtenido** | **APROBADO para PHP**: `No security vulnerability advisories found.` (`15 → 0` avisos cerrados), evidencia **Captura F1** (externa) y ejecución `composer audit` en esta auditoría. **No concluyente para JavaScript**: `npm audit` devolvió `read ECONNRESET` desde el endpoint de npm; no se afirma `0` avisos JS. |

### Anexo H — Comandos reproducibles de verificación

```powershell
# 1) Estado y rama
git status --short
git branch --show-current
git log --oneline -30

# 2) Pruebas PHPUnit
php artisan test --colors=never
php artisan test --testsuite=Unit --colors=never
php artisan test --testsuite=Feature --colors=never
php artisan test --filter="Resena|CabecerasSeguridad" --colors=never

# 3) Estilo y SCA
vendor/bin/pint --test
composer audit --format=plain
npm audit

# 4) Inventario de specs Cypress
Get-ChildItem -Path cypress/e2e -Filter *.cy.js

# 5) Ejecución E2E (requiere servidor y base sembrada)
php artisan migrate:fresh --seed
php artisan serve
npx cypress run

# 6) Rendimiento k6
k6 run k6/smoke_test.js
k6 run k6/cuscogo_rendimiento_integral.js
k6 run k6/cuscogo_rendimiento_integral.js --summary-export=resultados/integral_summary.json
k6 inspect k6/smoke_test.js
k6 inspect k6/cuscogo_rendimiento_integral.js

# 7) JMeter (sin reporte guardado en el repositorio)
jmeter -n -t tests/no-funcionales/cuscogo_rendimiento.jmx -l resultados/jmeter_cuscogo.jtl -e -o resultados/jmeter_html

# 8) Seguridad y rutas
php artisan route:list --json
# OWASP ZAP con tests/no-funcionales/cuscogo_seguridad.yaml

# 9) Compilación frontend
npm ci
npm run build
```
