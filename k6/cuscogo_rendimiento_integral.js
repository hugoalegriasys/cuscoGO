/**
 * Prueba de rendimiento y carga integral de cuscoGO.
 *
 * Propósito: medir p(95), estabilidad y checks de todos los módulos reales bajo
 *           el patrón de la ficha: 15s → 5 VUs, 30s → 20 VUs, 15s → 0 VUs.
 * Importancia: detecta degradación en los 30 s de carga máxima y cualquier HTTP 500,
 *              que son los criterios de aceptación del diseño no funcional.
 */

import http from 'k6/http';
import { check, group, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const EMAIL_ADMIN = __ENV.SEED_ADMIN_EMAIL || 'admin@cuscogo.test';
const PASSWORD_ADMIN = __ENV.SEED_ADMIN_PASSWORD || 'Admin12345!';
const EMAIL_TURISTA = __ENV.SEED_TURISTA_EMAIL || 'turista@cuscogo.test';
const PASSWORD_TURISTA = __ENV.SEED_TURISTA_PASSWORD || 'Turista12345!';
const SLUG = 'machu-picchu';
const LATITUD_CUSCO = '-13.5167';
const LONGITUD_CUSCO = '-71.9781';

export const options = {
  stages: [
    { duration: '15s', target: 5 },
    { duration: '30s', target: 20 },
    { duration: '15s', target: 0 },
  ],
  thresholds: {
    'http_req_duration': ['p(95)<800'],
    'checks': ['rate>0.95'],
  },
};

/** Cuerpo JSON tolerante a HTML inesperado. */
function json(respuesta) {
  try {
    return JSON.parse(respuesta.body);
  } catch (error) {
    return {};
  }
}

function headersApi(token, extra = {}) {
  return Object.assign({
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  }, extra);
}

function extraerTokenCsrf(cuerpo) {
  const meta = (cuerpo || '').match(/name="csrf-token"\s+content="([^"]+)"/);
  if (meta) {
    return meta[1];
  }

  const oculto = (cuerpo || '').match(/name="_token"[^>]*value="([^"]+)"/);
  return oculto ? oculto[1] : null;
}

/**
 * Propósito: iniciar sesión web una sola vez y conservar cookies + CSRF.
 * Importancia: las vistas protegidas usan guard `web`, no Bearer; hacer login por
 *              VU agotaría el limiter de 5 intentos por IP+correo.
 * Given: credenciales demo sembradas y servidor respondiendo /login.
 * When: se obtiene el token CSRF del HTML y se hace POST /login con CookieJar.
 * Then: se devuelven las cookies de sesión y el CSRF para reutilizar en los VUs.
 */
function iniciarSesionWeb(email, password) {
  const jar = new http.CookieJar();

  const pagina = http.get(`${BASE_URL}/login`, {
    jar,
    headers: { 'Accept': 'text/html' },
  });

  const csrf = extraerTokenCsrf(pagina.body);
  if (!csrf) {
    throw new Error('No se pudo extraer el token CSRF de /login');
  }

  const respuesta = http.post(`${BASE_URL}/login`, {
    _token: csrf,
    email,
    password,
  }, {
    jar,
    redirects: 0,
    headers: { 'Accept': 'text/html' },
  });

  if (![200, 302].includes(respuesta.status)) {
    throw new Error(`Login web falló con HTTP ${respuesta.status}`);
  }

  const cookies = jar.cookiesForURL(BASE_URL);
  const pares = Object.entries(cookies).map(([nombre, valores]) => [nombre, String(valores[0])]);

  return { csrf, cookies: pares };
}

/**
 * Propósito: obtener un token Sanctum por rol una sola vez en setup().
 * Importancia: evita 401 por token ausente y evita 429 por reintentos de login.
 */
function loginApi(email, password) {
  const respuesta = http.post(
    `${BASE_URL}/api/login`,
    JSON.stringify({ email, password }),
    { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' } },
  );

  const token = json(respuesta)?.datos?.token;
  if (!token) {
    throw new Error(`No se obtuvo token API para ${email}. HTTP ${respuesta.status}: ${respuesta.body?.slice(0, 200)}`);
  }

  return token;
}

function headersWeb(sesion, extra = {}) {
  const cookie = sesion.cookies.map(([nombre, valor]) => `${nombre}=${valor}`).join('; ');

  return Object.assign({
    'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
    'Cookie': cookie,
    'X-CSRF-TOKEN': sesion.csrf,
  }, extra);
}

/** check + centinela explícito de HTTP 500 para cada validación funcional. */
function verificar(respuesta, nombre, condicion) {
  return check(respuesta, {
    [nombre]: (r) => r.status !== 500 && condicion(r),
    [`${nombre} · sin HTTP 500`]: (r) => r.status !== 500,
  });
}

/**
 * Propósito: preparar sesiones web, tokens API y un sitioId real antes de la carga.
 * Importancia: los 20 VUs comparten credenciales sin disparar rate limits ni escribir reseñas.
 * Given: base sembrada con usuarios admin/turista y sitios con sensores.
 * When: setup() hace 2 logins API, 2 logins web y una búsqueda de cercanía.
 * Then: se entregan tokens, sesiones y el primer sitio activo a todos los VUs.
 */
export function setup() {
  const tokenTurista = loginApi(EMAIL_TURISTA, PASSWORD_TURISTA);
  const tokenAdmin = loginApi(EMAIL_ADMIN, PASSWORD_ADMIN);
  const webTurista = iniciarSesionWeb(EMAIL_TURISTA, PASSWORD_TURISTA);
  const webAdmin = iniciarSesionWeb(EMAIL_ADMIN, PASSWORD_ADMIN);

  const cercania = http.get(
    `${BASE_URL}/api/sitios/cercanos?latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&radio_km=100`,
    { headers: headersApi(tokenTurista) },
  );

  const sitioId = Number(json(cercania)?.datos?.data?.[0]?.id || 1);

  return { tokenTurista, tokenAdmin, webTurista, webAdmin, sitioId };
}

export default function (datos) {
  /**
   * Propósito: verificar las vistas públicas de entrada (portada, aforo y ficha).
   * Importancia: son la puerta de acceso; una caída aquí invalida todo el flujo.
   * Given: VU sin sesión.
   * When: abre /, /aforo y /sitios/{slug}.
   * Then: 200 HTML y sin HTTP 500 durante los 30 s de 20 VUs.
   */
  group('Vistas Web · públicas', () => {
    const cabecerasHtml = { 'Accept': 'text/html' };

    const inicio = http.get(`${BASE_URL}/`, { headers: cabecerasHtml });
    verificar(inicio, 'GET / → 200', (r) => r.status === 200 && (r.body || '').includes('cuscoGO'));

    const aforo = http.get(`${BASE_URL}/aforo`, { headers: cabecerasHtml });
    verificar(aforo, 'GET /aforo → 200', (r) => r.status === 200);

    const ficha = http.get(`${BASE_URL}/sitios/${SLUG}`, { headers: cabecerasHtml });
    verificar(ficha, `GET /sitios/${SLUG} → 200`, (r) => r.status === 200);
  });

  /**
   * Propósito: cargar la vista protegida y evaluar operatividad en CUS-03.
   * Importancia: comprueba que el cálculo sigue en servidor (no se confía en `estado`).
   * Given: sesión web turista y sitio con horario 09:00–17:00 sembrado.
   * When: se abre /sitios/disponibilidad y se evalúa a las 10:00 por API.
   * Then: vista 200 y `datos.estado` ∈ {ABIERTO, CERRADO}; hora inválida → 422 controlada.
   */
  group('CUS-03 · Operatividad / Disponibilidad', () => {
    const vista = http.get(`${BASE_URL}/sitios/disponibilidad`, {
      headers: headersWeb(datos.webTurista),
    });
    verificar(vista, 'GET /sitios/disponibilidad (web turista) → 200', (r) => r.status === 200);

    const evaluar = http.post(
      `${BASE_URL}/api/disponibilidad/evaluar`,
      JSON.stringify({ sitio_id: datos.sitioId, hora_actual: '10:00' }),
      { headers: headersApi(datos.tokenTurista) },
    );
    verificar(
      evaluar,
      'POST /api/disponibilidad/evaluar → estado calculado',
      (r) => r.status === 200 && ['ABIERTO', 'CERRADO'].includes(json(r)?.datos?.estado),
    );

    // 422 controlada: no debe contarse como fallo de red.
    http.setResponseCallback(http.expectedStatuses(200, 422));
    const invalida = http.post(
      `${BASE_URL}/api/disponibilidad/evaluar`,
      JSON.stringify({ hora_actual: '25:00', apertura: '09:00', cierre: '17:00' }),
      { headers: headersApi(datos.tokenTurista) },
    );
    verificar(
      invalida,
      'POST /api/disponibilidad/evaluar inválida → 422',
      (r) => r.status === 422 && json(r)?.exitoso === false,
    );
    http.setResponseCallback(null);
  });

  /**
   * Propósito: medir los tres tipos de servicio de CUS-04 y la variante desde ubicación.
   * Importancia: PRIVADO es tarifa fija; un bug de multiplicación inflaría el cobro.
   * Given: tarifas de referencia del TransporteService y sesión turista.
   * When: se calculan BUS_COLECTIVO, TREN, PRIVADO, payloads inválidos y transporte-desde.
   * Then: totales 70/220/150, modalidad correcta, 422 controladas y sin HTTP 500.
   */
  group('CUS-04 · Transporte', () => {
    const vista = http.get(`${BASE_URL}/transporte/calcular`, {
      headers: headersWeb(datos.webTurista),
    });
    verificar(vista, 'GET /transporte/calcular (web turista) → 200', (r) => r.status === 200);

    const buscar = (cuerpo, nombre, condicion) => {
      const respuesta = http.post(
        `${BASE_URL}/api/transporte/calcular`,
        JSON.stringify(cuerpo),
        { headers: headersApi(datos.tokenTurista) },
      );
      verificar(respuesta, nombre, condicion);
    };

    buscar(
      { tipo_servicio: 'BUS_COLECTIVO', pasajeros: 2, precio_unitario: 35 },
      'POST transporte BUS_COLECTIVO → total 70',
      (r) => r.status === 200 && json(r)?.datos?.costo_total === 70,
    );

    buscar(
      { tipo_servicio: 'TREN', pasajeros: 1, precio_unitario: 220 },
      'POST transporte TREN → total 220',
      (r) => r.status === 200 && json(r)?.datos?.costo_total === 220,
    );

    buscar(
      { tipo_servicio: 'PRIVADO', pasajeros: 3, precio_unitario: 150 },
      'POST transporte PRIVADO → tarifa fija 150',
      (r) => r.status === 200
        && json(r)?.datos?.costo_total === 150
        && json(r)?.datos?.modalidad_cobro === 'TARIFA FIJA POR VEHÍCULO',
    );

    // 422 controladas: pasajeros = 0 y tipo vacío manipulados desde el cliente.
    http.setResponseCallback(http.expectedStatuses(200, 422));
    buscar(
      { tipo_servicio: 'BUS_COLECTIVO', pasajeros: 0, precio_unitario: 35 },
      'POST transporte con 0 pasajeros → 422',
      (r) => r.status === 422 && json(r)?.exitoso === false,
    );
    buscar(
      { tipo_servicio: '', pasajeros: 2, precio_unitario: 35 },
      'POST transporte con tipo vacío → 422',
      (r) => r.status === 422 && json(r)?.exitoso === false,
    );
    http.setResponseCallback(null);

    const desde = http.get(
      `${BASE_URL}/api/sitios/${SLUG}/transporte-desde?latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&pasajeros=2`,
      { headers: { 'Accept': 'application/json' } },
    );
    verificar(
      desde,
      `GET /api/sitios/${SLUG}/transporte-desde → status ok`,
      (r) => r.status === 200 && json(r)?.status === 'ok' && Array.isArray(json(r)?.data?.opciones),
    );
  });

  /**
   * Propósito: ejercitar búsqueda por GPS en web y API (GET y POST).
   * Importancia: CUS-05 ordena por Haversine en servidor; la latitud inválida debe espaldarse.
   * Given: coordenadas reales de Plaza de Armas y sesión/token de turista.
   * When: se abre la vista, se busca por GET y POST y se envía latitud 100.
   * Then: resultados con `distancia_km` y 422 controlada sin HTTP 500.
   */
  group('CUS-05 · Cercanía GPS', () => {
    const vista = http.get(`${BASE_URL}/sitios/cercanos`, {
      headers: headersWeb(datos.webTurista),
    });
    verificar(vista, 'GET /sitios/cercanos (web turista) → 200', (r) => r.status === 200);

    const query = `latitud=${LATITUD_CUSCO}&longitud=${LONGITUD_CUSCO}&radio_km=100`;

    const porPost = http.post(
      `${BASE_URL}/api/sitios/cercanos`,
      JSON.stringify({ latitud: -13.5167, longitud: -71.9781, radio_km: 100 }),
      { headers: headersApi(datos.tokenTurista) },
    );
    verificar(
      porPost,
      'POST /api/sitios/cercanos → resultados ordenados',
      (r) => r.status === 200 && json(r)?.datos?.total >= 1 && Array.isArray(json(r)?.datos?.data),
    );

    const porGet = http.get(`${BASE_URL}/api/sitios/cercanos?${query}`, {
      headers: headersApi(datos.tokenTurista),
    });
    verificar(
      porGet,
      'GET /api/sitios/cercanos → mismo contrato',
      (r) => r.status === 200 && json(r)?.datos?.total >= 1,
    );

    http.setResponseCallback(http.expectedStatuses(200, 422));
    const invalida = http.post(
      `${BASE_URL}/api/sitios/cercanos`,
      JSON.stringify({ latitud: 100, longitud: -71.9781, radio_km: 100 }),
      { headers: headersApi(datos.tokenTurista) },
    );
    verificar(
      invalida,
      'POST /api/sitios/cercanos con latitud 100 → 422',
      (r) => r.status === 422 && json(r)?.exitoso === false,
    );
    http.setResponseCallback(null);
  });

  /**
   * Propósito: cubrir CUS-01 (aforo), CUS-06 (telemetría IoT) y el panel admin.
   * Importancia: la telemetría usa caché de 15 s y fallback; es el módulo con más
   *              probabilidad de degradarse cuando sube la concurrencia.
   * Given: sensores simulados, un sitio con histórico y tokens/sesión de admin.
   * When: se consultan aforo simple, detalle, telemetría API y vistas admin.
   * Then: niveles/DTO válidos, 200 en admin y cero HTTP 500.
   */
  group('CUS-01 / CUS-06 · Aforo y Telemetría', () => {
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

    const telemetria = http.get(`${BASE_URL}/api/sitios/${datos.sitioId}/telemetria`, {
      headers: headersApi(datos.tokenAdmin),
    });
    verificar(
      telemetria,
      `GET /api/sitios/${datos.sitioId}/telemetria → DTO válido`,
      (r) => r.status === 200 && json(r)?.exitoso === true && typeof json(r)?.datos?.ocupacion === 'number',
    );

    const panelTelemetria = http.get(`${BASE_URL}/sitios/telemetria`, {
      headers: headersWeb(datos.webAdmin),
    });
    verificar(panelTelemetria, 'GET /sitios/telemetria (web admin) → 200', (r) => r.status === 200);

    const panelAdmin = http.get(`${BASE_URL}/admin/sitios`, {
      headers: headersWeb(datos.webAdmin),
    });
    verificar(panelAdmin, 'GET /admin/sitios (web admin) → 200', (r) => r.status === 200);
  });

  /**
   * Propósito: consultar reseñas del flujo CUS-02 sin escribir en base.
   * Importancia: evita el throttle:10,1 y no altera promedios durante la carga.
   * Given: sitio activo con reseñas sembradas por el flujo unificado.
   * When: 20 VUs abren /sitios/{id}/resenas.
   * Then: 200 HTML y sin HTTP 500.
   */
  group('Reseñas · CUS-02 (solo lectura)', () => {
    const resenas = http.get(`${BASE_URL}/sitios/${datos.sitioId}/resenas`, {
      headers: { 'Accept': 'text/html' },
    });
    verificar(
      resenas,
      `GET /sitios/${datos.sitioId}/resenas → 200`,
      (r) => r.status === 200 && (r.body || '').length > 0,
    );
  });

  sleep(1);
}
