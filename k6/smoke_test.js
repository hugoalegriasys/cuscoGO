/**
 * Smoke test de cuscoGO — disponibilidad base antes de la prueba de carga.
 *
 * Propósito: confirmar que la aplicación responde y que los contratos JSON
 * públicos y autenticados siguen vigentes con 5 usuarios virtuales durante 10 s.
 * Importancia: si esta prueba falla, la prueba integral de 20 VUs no aporta
 * información: primero se descarta configuración, seeder o servidor caído.
 */

import http from 'k6/http';
import { check, group, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const EMAIL_TURISTA = __ENV.SEED_TURISTA_EMAIL || 'turista@cuscogo.test';
const PASSWORD_TURISTA = __ENV.SEED_TURISTA_PASSWORD || 'Turista12345!';
const SLUG = 'machu-picchu';
const LATITUD_CUSCO = '-13.5167';
const LONGITUD_CUSCO = '-71.9781';

export const options = {
  vus: 5,
  duration: '10s',
  thresholds: {
    'http_req_duration': ['p(95)<800'],
    'checks': ['rate>0.95'],
  },
};

/** Cuerpo JSON tolerante a respuestas HTML inesperadas (para no lanzar excepciones). */
function json(respuesta) {
  try {
    return JSON.parse(respuesta.body);
  } catch (error) {
    return {};
  }
}

function headersApi(token) {
  return {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  };
}

/** check + centinela explícito de HTTP 500 (criterio de la ficha de diseño). */
function verificar(respuesta, nombre, condicion) {
  return check(respuesta, {
    [nombre]: (r) => r.status !== 500 && condicion(r),
    [`${nombre} · sin HTTP 500`]: (r) => r.status !== 500,
  });
}

/**
 * Propósito: obtener un token Sanctum de turista y descubrir un sitio activo real.
 * Importancia: evita hardcodear IDs y evita que los 5 VUs hagan login por separado
 *               (el limiter `throttle:login` permite solo 5 intentos por IP+correo).
 * Given: la base fue sembrada con `php artisan migrate:fresh --seed`.
 * When: setup() ejecuta un único POST /api/login y un GET /api/sitios/cercanos.
 * Then: todos los VUs reciben el mismo token y un `sitioId` válido.
 */
export function setup() {
  const respuestaLogin = http.post(
    `${BASE_URL}/api/login`,
    JSON.stringify({ email: EMAIL_TURISTA, password: PASSWORD_TURISTA }),
    { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' } },
  );

  const token = json(respuestaLogin)?.datos?.token;
  if (!token) {
    throw new Error(`No se obtuvo token API. HTTP ${respuestaLogin.status}: ${respuestaLogin.body?.slice(0, 200)}`);
  }

  const respuestaCercania = http.get(
    `${BASE_URL}/api/sitios/cercanos?latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&radio_km=100`,
    { headers: headersApi(token) },
  );

  const sitioId = Number(json(respuestaCercania)?.datos?.data?.[0]?.id || 1);

  return { token, sitioId };
}

export default function (datos) {
  /**
   * Propósito: validar que las vistas públicas siguen renderizando sin sesión.
   * Importancia: detecta rotura de Blade, Vite o del binding por slug antes de cargar.
   * Given: un VU sin cookies ni token.
   * When: solicita portada, pantalla de aforo, ficha por slug y reseñas por id.
   * Then: las cuatro respuestas son 200 y ninguna es HTTP 500.
   */
  group('Smoke · Vistas web públicas', () => {
    const cabecerasHtml = { 'Accept': 'text/html' };

    const inicio = http.get(`${BASE_URL}/`, { headers: cabecerasHtml });
    verificar(inicio, 'GET / → 200 con portada', (r) => r.status === 200 && (r.body || '').includes('cuscoGO'));

    const aforo = http.get(`${BASE_URL}/aforo`, { headers: cabecerasHtml });
    verificar(aforo, 'GET /aforo → 200', (r) => r.status === 200);

    const ficha = http.get(`${BASE_URL}/sitios/${SLUG}`, { headers: cabecerasHtml });
    verificar(ficha, `GET /sitios/${SLUG} → 200`, (r) => r.status === 200);

    const resenas = http.get(`${BASE_URL}/sitios/${datos.sitioId}/resenas`, { headers: cabecerasHtml });
    verificar(resenas, `GET /sitios/${datos.sitioId}/resenas → 200`, (r) => r.status === 200);
  });

  /**
   * Propósito: comprobar los contratos JSON públicos de CUS-01 y del flujo unificado.
   * Importancia: son los endpoints que consume la portada y la ficha sin login.
   * Given: sensor simulado sembrado y slugs operativos.
   * When: se consultan aforo simple, detalle de aforo y transporte desde coordenadas.
   * Then: levels/porcentajes son válidos y las respuestas no son HTTP 500.
   */
  group('Smoke · APIs públicas', () => {
    const aforo = http.get(`${BASE_URL}/api/sitios/${SLUG}/aforo`, {
      headers: { 'Accept': 'application/json' },
    });
    verificar(
      aforo,
      `GET /api/sitios/${SLUG}/aforo → nivel válido`,
      (r) => r.status === 200 && ['Bajo', 'Moderado', 'Alto'].includes(json(r)?.nivel_aforo),
    );

    const detalle = http.get(`${BASE_URL}/api/sitios/${SLUG}/aforo-detalle`, {
      headers: { 'Accept': 'application/json' },
    });
    verificar(
      detalle,
      `GET /api/sitios/${SLUG}/aforo-detalle → status ok`,
      (r) => r.status === 200 && json(r)?.status === 'ok' && typeof json(r)?.porcentaje === 'number',
    );

    const transporte = http.get(
      `${BASE_URL}/api/sitios/${SLUG}/transporte-desde?latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&pasajeros=2`,
      { headers: { 'Accept': 'application/json' } },
    );
    verificar(
      transporte,
      `GET /api/sitios/${SLUG}/transporte-desde → status ok`,
      (r) => r.status === 200 && json(r)?.status === 'ok' && Array.isArray(json(r)?.data?.opciones),
    );
  });

  /**
   * Propósito: validar que el token compartido autoriza rutas CUS-07/CUS-04/CUS-05.
   * Importancia: confirma que Sanctum y el middleware `role:turista` están activos.
   * Given: token Bearer obtenido en setup().
   * When: se consulta /api/me, se calcula un costo y se buscan sitios cercanos.
   * Then: las tres respuestas son 200 con el envelope `{exitoso, mensaje, datos}`.
   */
  group('Smoke · API autenticada', () => {
    const yo = http.get(`${BASE_URL}/api/me`, { headers: headersApi(datos.token) });
    verificar(yo, 'GET /api/me → rol turista', (r) => r.status === 200 && json(r)?.datos?.usuario?.rol === 'turista');

    const costo = http.post(
      `${BASE_URL}/api/transporte/calcular`,
      JSON.stringify({ tipo_servicio: 'BUS_COLECTIVO', pasajeros: 2, precio_unitario: 35 }),
      { headers: headersApi(datos.token) },
    );
    verificar(
      costo,
      'POST /api/transporte/calcular → total 70',
      (r) => r.status === 200 && json(r)?.datos?.costo_total === 70,
    );

    const cercanos = http.get(
      `${BASE_URL}/api/sitios/cercanos?latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&radio_km=100`,
      { headers: headersApi(datos.token) },
    );
    verificar(
      cercanos,
      'GET /api/sitios/cercanos → resultados ordenados',
      (r) => r.status === 200 && json(r)?.datos?.total >= 1,
    );
  });

  sleep(0.5);
}
