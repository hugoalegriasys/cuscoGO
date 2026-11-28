# CuscoGo - API & Plataforma Turística de Cusco

<p align="left">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel" alt="Laravel Version">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php" alt="PHP Version">
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql" alt="MySQL Version">
  <img src="https://img.shields.io/badge/Tests-Passing-brightgreen?style=for-the-badge" alt="Build Status">
</p>

**CuscoGo** es un sistema backend y API REST diseñado para optimizar la experiencia turística en la región de Cusco. Permite autenticar visitantes y administradores, consultar en tiempo real el aforo de los principales atractivos turísticos, verificar la operatividad y horarios de los sitios patrimoniales, cotizar servicios de transporte oficial y registrar reseñas verificadas.

---

## 🚀 Módulos y Historias de Usuario

- **CUS-01 — Consulta de Aforo en Tiempo Real:** Cálculo dinámico de niveles de ocupación (`Bajo`, `Moderado`, `Alto`) con validación defensiva de capacidad máxima.
- **CUS-02 — Registrar Reseña:** Validación de calificaciones (1 a 5 estrellas), validación de comentarios y cálculo de promedios ponderados.
- **CUS-03 — Evaluación de Estado de Operatividad:** Verificación en tiempo real del estado de apertura (`abierto/cerrado`) comparando la hora actual con el horario de atención.
- **CUS-04 — Cálculo del Costo del Transporte Turístico:** Cotización por modalidad (`BUS_COLECTIVO`, `TREN`, `PRIVADO`) multiplicando por cantidad de pasajeros o tarifa plana por vehículo.
- **CUS-05 — Búsqueda de Sitios por Cercanía (GPS):** Listado y ordenamiento de atractivos turísticos según proximidad geográfica utilizando la fórmula de Haversine.
- **CUS-06 — Telemetría IoT y Resiliencia de Aforo:** Cliente HTTP con timeout (3s), reintentos, caché de 15 segundos, persistencia en `aforo_lecturas` y fallback a última lectura conocida.
- **CUS-07 — Autenticación, Registro y Control de Acceso por Roles (Web + API con Sanctum):** Registro `turista`, login web con sesión, login API con token Sanctum, cierre de sesión, perfil autenticado y middleware por rol.

### CUS-07 — Contrato de acceso

| Capacidad | Web | API (Sanctum) |
|---|---|---|
| Registro de turistas | `GET/POST /register` | `POST /api/register` |
| Inicio de sesión | `GET/POST /login` | `POST /api/login` |
| Cierre de sesión | `POST /logout` | `POST /api/logout` |
| Perfil actual | — | `GET /api/me` |

- `admin`: catálogo `sitios`, verificación de operatividad y telemetría.
- `turista`: disponibilidad, búsqueda por cercanía y cálculo de transporte.
- El campo `role` enviado por el cliente está prohibido: toda cuenta nueva es `turista`.
- Límite de 5 intentos por minuto para `login` (IP + correo) y `register` (IP).
- Respuestas JSON: `{exitoso, mensaje, datos}` o `{exitoso, mensaje, errores}`; 401 `No autorizado.` y 403 `Acceso denegado.`.

---

## 🛠️ Requisitos del Sistema

* **PHP:** `>= 8.2` (extensiones `pdo`, `mbstring`, `bcmath`, `curl`)
* **Base de Datos:** MySQL `8.0+`
* **Composer:** `2.x`

---

## ⚙️ Instalación y Configuración

```bash
# 1. Clonar el repositorio e instalar dependencias
git clone https://github.com/hugoalegriasys/cuscoGO.git
cd cuscoGO
composer install
npm ci

# 2. Configurar variables de entorno
cp .env.example .env
php artisan key:generate

# 3. Compilar los assets de Vite/Tailwind (necesario para los estilos)
npm run build

# 4. Migraciones y Seeders (Sitios de Cusco, tarifas base y usuarios demo)
php artisan migrate --seed

# 5. Configurar Laravel Sanctum (si no está publicado)
php artisan install:api

# 6. Iniciar el servidor
php artisan serve
```

> **Importante:** `public/build` está ignorado por Git, por lo que el CSS/JS compilado no se versiona. Si al abrir `/sitios` aparece `Vite manifest not found` o la página carga sin estilos, ejecuta `npm ci && npm run build` (en Windows: `copy .env.example .env` para el paso 2).
>
> Las fotografías **sí están versionadas** en `public/images`. Si no ves las imágenes, confirma que estás en la rama `main` (`git branch --show-current`) y que hiciste `git pull origin main`.
>
> Las credenciales demo se definen en `.env.example` con `SEED_ADMIN_*` y `SEED_TURISTA_*`; el seeder solo las crea cuando `APP_ENV=local` o `testing`.
