{{-- Inicio del flujo unificado: mapa Leaflet, GPS local y tarjetas por cercanía. --}}
@extends('layouts.app')

@section('titulo', 'Explorar el Cusco · cuscoGO')

@section('contenido')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <section class="grid gap-8 lg:grid-cols-[1.15fr_0.85fr]" data-cy="pagina-inicio">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.2em] text-secondary">Patrimonio vivo del Cusco</p>
            <h1 class="mt-3 max-w-2xl font-display text-display-mobile text-primary md:text-display">
                Explora los sitios que te esperan hoy
            </h1>
            <p class="mt-4 max-w-xl font-body-lg text-body-lg text-on-surface-variant">
                Autoriza tu ubicación para ordenar los destinos por distancia. Si no lo haces, usamos la Plaza de Armas como referencia.
            </p>

            {{-- La Plaza de Armas es el ancla visual y geográfica del flujo. --}}
            <div class="relative mt-6 h-56 overflow-hidden rounded-2xl border border-surface-container-highest bg-surface-container sm:h-64">
                <img src="{{ asset('images/plaza_de_armas.jpg') }}"
                     alt="Plaza de Armas del Cusco"
                     class="h-full w-full object-cover"
                     loading="eager"
                     decoding="async">
                <div class="absolute inset-0 bg-gradient-to-t from-primary/60 via-primary/10 to-transparent"></div>
                <span class="absolute bottom-3 left-4 rounded-full bg-surface/85 px-3 py-1 font-label-sm text-label-sm uppercase tracking-widest text-primary shadow-sm backdrop-blur-sm">
                    Plaza de Armas del Cusco
                </span>
            </div>

            <button id="btn-geolocalizar" type="button"
                    class="mt-6 inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-3 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary-container"
                    data-cy="btn-geolocalizar">
                <span class="material-symbols-outlined text-[18px]">near_me</span>
                Usar mi ubicación
            </button>
            <p id="estado-ubicacion" class="mt-2 font-body-sm text-body-sm text-on-surface-variant" role="status"></p>

            <div class="relative mt-6">
                <div id="mapa" class="h-[26rem] w-full overflow-hidden rounded-2xl border border-surface-container-highest bg-surface-container"
                     role="application" aria-label="Mapa de sitios turísticos" data-cy="mapa-sitios"></div>

                {{-- Tarjeta flotante de la ruta calculada con OSRM. --}}
                <div id="tarjeta-ruta" class="absolute bottom-3 left-3 z-[1000] hidden w-[min(20rem,calc(100%-1.5rem))] rounded-2xl border border-surface-container-highest bg-surface/95 p-4 shadow-xl backdrop-blur" data-cy="tarjeta-ruta" role="status" aria-live="polite">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary">Ruta estimada</p>
                            <p id="ruta-destino" class="truncate font-headline-sm text-headline-sm text-primary"></p>
                        </div>
                        <button id="btn-limpiar-ruta" type="button" aria-label="Limpiar ruta" title="Limpiar ruta"
                                class="rounded-lg px-2 py-1 font-label-sm text-label-sm text-on-surface-variant transition-colors hover:bg-surface-container"
                                data-cy="btn-limpiar-ruta">✕</button>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-surface-container-low p-2">
                            <p class="font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant">Distancia</p>
                            <p id="ruta-distancia" class="font-label-md text-label-md font-semibold text-primary">—</p>
                        </div>
                        <div class="rounded-xl bg-surface-container-low p-2">
                            <p class="font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant">Tiempo</p>
                            <p id="ruta-tiempo" class="font-label-md text-label-md font-semibold text-primary">—</p>
                        </div>
                    </div>
                    <a id="ruta-google" href="#" target="_blank" rel="noopener noreferrer"
                       class="mt-3 inline-flex items-center gap-1 font-label-sm text-label-sm font-semibold text-secondary hover:underline">
                        Abrir en Google Maps <span aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
            <p id="estado-ruta" class="mt-2 font-body-sm text-body-sm text-on-surface-variant" role="status" data-cy="estado-ruta"></p>
        </div>

        <div>
            <div class="mb-4 flex items-baseline justify-between gap-4">
                <h2 class="font-headline-md text-headline-md text-primary">Sitios cercanos</h2>
                <span class="font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant">Ordenado por GPS</span>
            </div>

            <div id="lista-sitios" class="space-y-3" data-cy="lista-sitios">
                @forelse ($sitios as $sitio)
                    <a href="{{ $sitio['url'] }}"
                       class="group flex gap-4 rounded-2xl border border-surface-container-highest bg-surface-container-low p-4 transition-all hover:border-primary/30 hover:shadow-md"
                       data-cy="sitio-card"
                       data-id="{{ $sitio['id'] }}"
                       data-distancia="{{ $sitio['distancia_km'] }}"
                       data-lat="{{ $sitio['latitud'] }}"
                       data-lng="{{ $sitio['longitud'] }}">
                        <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-surface-container">
                            @if ($sitio['imagen_url'])
                                <img src="{{ $sitio['imagen_url'] }}" alt="{{ $sitio['nombre'] }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-primary/40">
                                    <span class="material-symbols-outlined">account_balance</span>
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary">{{ $sitio['categoria'] }}</p>
                            <h3 class="truncate font-headline-sm text-headline-sm text-primary">{{ $sitio['nombre'] }}</h3>
                            <p class="mt-1 line-clamp-2 font-body-sm text-body-sm text-on-surface-variant">{{ $sitio['descripcion'] }}</p>
                            <p class="mt-2 font-label-md text-label-md font-semibold text-primary">
                                <span data-distancia-texto>{{ number_format($sitio['distancia_km'], 2) }}</span> km · Ver ficha
                                <span class="material-symbols-outlined text-[14px] transition-transform group-hover:translate-x-0.5">arrow_forward</span>
                            </p>
                            <span role="button" tabindex="0" data-accion-ruta
                                  data-nombre="{{ $sitio['nombre'] }}"
                                  data-lat="{{ $sitio['latitud'] }}"
                                  data-lng="{{ $sitio['longitud'] }}"
                                  aria-label="Trazar ruta a {{ $sitio['nombre'] }}"
                                  class="mt-2 inline-flex items-center gap-1 rounded-lg border border-primary/20 bg-surface px-2 py-1 font-label-sm text-label-sm font-semibold text-primary transition-colors hover:bg-primary-fixed/40"
                                  data-cy="btn-ruta-sitio">
                                <span class="material-symbols-outlined text-[14px]">directions</span>
                                Cómo llegar
                            </span>
                        </div>
                    </a>
                @empty
                    <p class="rounded-xl border border-dashed border-surface-container-highest p-6 font-body-sm text-body-sm text-on-surface-variant">
                        Todavía no hay sitios activos con coordenadas registradas.
                    </p>
                @endforelse
            </div>
        </div>
    </section>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        /*
         * El servidor entrega el listado ordenado con Plaza de Armas como
         * referencia. El navegador guarda la ubicación elegida en localStorage
         * para reutilizarla en la ficha y en la sugerencia de transporte.
         */
        const ubicacionInicial = { lat: {{ $latitudInicial }}, lng: {{ $longitudInicial }} };
        const sitiosIniciales = @json($sitios);
        const claveLat = 'cuscoGO:latitud';
        const claveLng = 'cuscoGO:longitud';
        const estadoUbicacion = document.getElementById('estado-ubicacion');
        const leafletDisponible = typeof L !== 'undefined';
        let mapa = null;

        /*
         * Si el CDN no responde, dejamos de dibujar el mapa pero conservamos
         * las tarjetas, el guardado de coordenadas y el botón de geolocalización.
         */
        const estadoRuta = document.getElementById('estado-ruta');
        const tarjetaRuta = document.getElementById('tarjeta-ruta');
        const capasBase = leafletDisponible ? {
            mapa: L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
                subdomains: 'abcd',
                maxZoom: 20
            }),
            satelite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri',
                maxZoom: 19
            })
        } : {};
        let capaActiva = 'mapa';

        if (leafletDisponible) {
            mapa = L.map('mapa').setView([ubicacionInicial.lat, ubicacionInicial.lng], 13);
            capasBase.mapa.addTo(mapa);

            /* Selector discreto de capas: Mapa (CartoDB Voyager) / Satélite (Esri). */
            const controlCapas = L.control({ position: 'topright' });
            controlCapas.onAdd = function () {
                const contenedor = L.DomUtil.create('div', 'capas-control');
                contenedor.setAttribute('aria-label', 'Cambiar capa del mapa');
                contenedor.innerHTML = '<button type="button" data-capa="mapa" aria-pressed="true" data-cy="capa-mapa">Mapa</button>'
                    + '<button type="button" data-capa="satelite" aria-pressed="false" data-cy="capa-satelite">Satélite</button>';
                contenedor.addEventListener('click', function (evento) {
                    const boton = evento.target.closest('[data-capa]');
                    if (!boton || boton.dataset.capa === capaActiva) { return; }
                    mapa.removeLayer(capasBase[capaActiva]);
                    capaActiva = boton.dataset.capa;
                    capasBase[capaActiva].addTo(mapa);
                    contenedor.querySelectorAll('[data-capa]').forEach(function (item) {
                        item.setAttribute('aria-pressed', String(item.dataset.capa === capaActiva));
                    });
                });
                L.DomEvent.disableClickPropagation(contenedor);
                return contenedor;
            };
            controlCapas.addTo(mapa);

            /* Botón flotante para volver al punto azul del usuario. */
            const controlCentrar = L.control({ position: 'bottomright' });
            controlCentrar.onAdd = function () {
                const contenedor = L.DomUtil.create('div', 'recentrar-control');
                contenedor.innerHTML = '<button type="button" id="btn-centrar-mapa" data-cy="btn-centrar-mapa" title="Centrar en mi ubicación" aria-label="Centrar en mi ubicación">'
                    + '<span class="material-symbols-outlined text-[18px]">my_location</span></button>';
                contenedor.addEventListener('click', function () {
                    if (ubicacionUsuario) {
                        mapa.setView([ubicacionUsuario.lat, ubicacionUsuario.lng], 15);
                        return;
                    }
                    estadoUbicacion.textContent = 'Centrando en tu ubicación...';
                    obtenerUbicacion();
                });
                L.DomEvent.disableClickPropagation(contenedor);
                return contenedor;
            };
            controlCentrar.addTo(mapa);
        } else {
            estadoUbicacion.textContent = 'El mapa no está disponible ahora; mostramos el listado por cercanía.';
        }

        const marcadores = [];
        let marcadorUsuario = null;
        let circuloPrecision = null;
        let rutaCapa = null;
        let rutaDestino = null;
        let rutaPendiente = null;
        let ubicacionUsuario = null;

        const iconoSitio = leafletDisponible ? L.divIcon({
            className: 'sitio-marcador',
            html: '<span class="sitio-pin"><span class="material-symbols-outlined">place</span></span>',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -30]
        }) : null;

        function crearPopupSitio(sitio) {
            /* Se construye con DOM (no con innerHTML) para no inyectar el nombre del sitio. */
            const contenedor = document.createElement('div');
            contenedor.className = 'sitio-popup';

            const titulo = document.createElement('h4');
            titulo.textContent = sitio.nombre;

            const meta = document.createElement('p');
            meta.textContent = sitio.categoria + ' · ' + sitio.distancia_km + ' km';

            const boton = document.createElement('button');
            boton.type = 'button';
            boton.dataset.accionRuta = '';
            boton.dataset.cy = 'btn-ruta-popup';
            boton.textContent = 'Trazar ruta';
            boton.addEventListener('click', function () { trazarRuta(sitio); });

            contenedor.append(titulo, meta, boton);
            return contenedor;
        }

        function pintarMarcadores(lista) {
            if (!leafletDisponible) { return; }

            marcadores.forEach(function (marcador) { mapa.removeLayer(marcador); });
            marcadores.length = 0;

            lista.forEach(function (sitio) {
                const destino = {
                    nombre: sitio.nombre,
                    lat: Number(sitio.lat),
                    lng: Number(sitio.lng),
                    categoria: sitio.categoria,
                    distancia_km: sitio.distancia_km
                };
                const marcador = L.marker([destino.lat, destino.lng], { icon: iconoSitio })
                    .addTo(mapa)
                    .bindPopup(crearPopupSitio(destino));
                marcador.on('click', function () { trazarRuta(destino); });
                marcadores.push(marcador);
            });

            if (lista.length > 0 && !rutaCapa) {
                const puntos = lista.map(function (sitio) { return [sitio.lat, sitio.lng]; });
                if (ubicacionUsuario) {
                    puntos.push([ubicacionUsuario.lat, ubicacionUsuario.lng]);
                }
                mapa.fitBounds(puntos, { padding: [30, 30] });
            }
        }

        /*
         * Haversine en el navegador: permite reordenar sin depender de la API
         * /sitios/cercanos, que sigue autenticada para no romper CUS-05.
         */
        function calcularDistanciaKm(latOrigen, lngOrigen, latDestino, lngDestino) {
            const radianes = Math.PI / 180;
            const dLat = (latDestino - latOrigen) * radianes;
            const dLng = (lngDestino - lngOrigen) * radianes;
            const a = Math.pow(Math.sin(dLat / 2), 2)
                + Math.cos(latOrigen * radianes) * Math.cos(latDestino * radianes)
                * Math.pow(Math.sin(dLng / 2), 2);

            return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function reordenarConCoordenadas(lat, lng) {
            const distancias = {};
            const sitiosParaMapa = [];

            sitiosIniciales.forEach(function (sitio) {
                const km = calcularDistanciaKm(lat, lng, sitio.latitud, sitio.longitud);
                distancias[sitio.id] = km;
                sitiosParaMapa.push({
                    nombre: sitio.nombre,
                    categoria: sitio.categoria,
                    lat: sitio.latitud,
                    lng: sitio.longitud,
                    distancia_km: Number(km.toFixed(2))
                });
            });

            reordenarTarjetas(distancias);

            const lista = document.getElementById('lista-sitios');
            sitiosIniciales.forEach(function (sitio) {
                const tarjeta = lista.querySelector('[data-id="' + sitio.id + '"]');
                if (!tarjeta) { return; }

                const texto = tarjeta.querySelector('[data-distancia-texto]');
                if (texto) { texto.textContent = distancias[sitio.id].toFixed(2); }
                tarjeta.dataset.distancia = distancias[sitio.id].toFixed(2);
            });

            pintarMarcadores(sitiosParaMapa);
        }

        function guardarUbicacion(lat, lng, precision) {
            localStorage.setItem(claveLat, String(lat));
            localStorage.setItem(claveLng, String(lng));
            ubicacionInicial.lat = lat;
            ubicacionInicial.lng = lng;
            ubicacionUsuario = { lat: lat, lng: lng, precision: Number(precision) || 0 };

            pintarUbicacionUsuario();
            if (mapa) { mapa.setView([lat, lng], 13); }

            reordenarConCoordenadas(lat, lng);

            /* Si ya había una ruta, se recalcula desde el nuevo origen. */
            if (rutaDestino) {
                const destino = rutaDestino;
                rutaDestino = null;
                trazarRuta(destino);
            }
        }

        function pintarUbicacionUsuario() {
            if (!mapa || !ubicacionUsuario) { return; }

            /* Se reemplaza la misma capa: nunca se duplica el punto azul. */
            if (marcadorUsuario) { mapa.removeLayer(marcadorUsuario); }
            if (circuloPrecision) { mapa.removeLayer(circuloPrecision); }

            if (ubicacionUsuario.precision > 0) {
                circuloPrecision = L.circle([ubicacionUsuario.lat, ubicacionUsuario.lng], {
                    radius: Math.min(ubicacionUsuario.precision, 2000),
                    color: '#1a73e8',
                    weight: 1,
                    fillColor: '#1a73e8',
                    fillOpacity: 0.12
                }).addTo(mapa);
            }

            const icono = L.divIcon({
                className: 'usu-marcador',
                html: '<span class="usu-halo"></span><span class="usu-punto"></span>',
                iconSize: [22, 22],
                iconAnchor: [11, 11],
                popupAnchor: [0, -12]
            });

            marcadorUsuario = L.marker([ubicacionUsuario.lat, ubicacionUsuario.lng], {
                icon: icono,
                zIndexOffset: 1000
            }).addTo(mapa).bindPopup('Tu ubicación actual');
        }

        function formatearDuracion(segundos) {
            const minutos = Math.max(1, Math.round(segundos / 60));
            if (minutos < 60) { return minutos + ' min'; }
            const horas = Math.floor(minutos / 60);
            return horas + ' h ' + (minutos % 60) + ' min';
        }

        async function trazarRuta(destino) {
            if (!destino) { return; }
            if (!mapa) {
                estadoRuta.textContent = 'El mapa no está disponible; abre la ficha del sitio para más detalles.';
                return;
            }
            if (!ubicacionUsuario) {
                rutaPendiente = destino;
                estadoRuta.textContent = 'Primero necesitamos tu ubicación para calcular la ruta.';
                obtenerUbicacion();
                return;
            }

            rutaDestino = destino;
            estadoRuta.textContent = 'Calculando la ruta hacia ' + destino.nombre + '...';

            const origen = encodeURIComponent(ubicacionUsuario.lng + ',' + ubicacionUsuario.lat);
            const fin = encodeURIComponent(destino.lng + ',' + destino.lat);
            const url = 'https://router.project-osrm.org/route/v1/driving/' + origen + ';' + fin
                + '?overview=full&geometries=geojson&steps=false';

            try {
                const respuesta = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!respuesta.ok) { throw new Error('OSRM respondió ' + respuesta.status); }

                const datos = await respuesta.json();
                const ruta = datos.routes && datos.routes[0];
                if (!ruta || !ruta.geometry || !ruta.geometry.coordinates) {
                    throw new Error('Sin geometría de ruta');
                }

                if (rutaCapa) { mapa.removeLayer(rutaCapa); }
                rutaCapa = L.polyline(ruta.geometry.coordinates.map(function (punto) {
                    return [punto[1], punto[0]];
                }), {
                    color: '#1a73e8',
                    weight: 6,
                    opacity: 0.85,
                    lineCap: 'round',
                    lineJoin: 'round',
                    className: 'ruta-polilinea'
                }).addTo(mapa);

                mapa.fitBounds(rutaCapa.getBounds(), { padding: [40, 40] });

                document.getElementById('ruta-destino').textContent = destino.nombre;
                document.getElementById('ruta-distancia').textContent = (ruta.distance / 1000).toFixed(1) + ' km';
                document.getElementById('ruta-tiempo').textContent = formatearDuracion(ruta.duration);
                document.getElementById('ruta-google').href = 'https://www.google.com/maps/dir/?api=1'
                    + '&origin=' + encodeURIComponent(ubicacionUsuario.lat + ',' + ubicacionUsuario.lng)
                    + '&destination=' + encodeURIComponent(destino.lat + ',' + destino.lng)
                    + '&travelmode=driving';

                tarjetaRuta.classList.remove('hidden');
                estadoRuta.textContent = 'Ruta calculada con OSRM; tiempos aproximados.';
            } catch (error) {
                estadoRuta.textContent = 'No pudimos calcular la ruta. Revisa tu conexión e inténtalo de nuevo.';
            }
        }

        function limpiarRuta() {
            if (rutaCapa && mapa) { mapa.removeLayer(rutaCapa); }
            rutaCapa = null;
            rutaDestino = null;
            rutaPendiente = null;
            tarjetaRuta.classList.add('hidden');
            estadoRuta.textContent = '';
        }

        document.getElementById('btn-limpiar-ruta').addEventListener('click', limpiarRuta);

        /* Delegación: la lista mantiene sus data-* y su enlace a la ficha. */
        document.getElementById('lista-sitios').addEventListener('click', function (evento) {
            const boton = evento.target.closest('[data-accion-ruta]');
            if (!boton) { return; }
            evento.preventDefault();
            evento.stopPropagation();
            trazarRuta({
                nombre: boton.dataset.nombre,
                lat: Number(boton.dataset.lat),
                lng: Number(boton.dataset.lng)
            });
        });

        document.getElementById('lista-sitios').addEventListener('keydown', function (evento) {
            if (evento.key !== 'Enter' && evento.key !== ' ') { return; }
            const boton = evento.target.closest('[data-accion-ruta]');
            if (!boton) { return; }
            evento.preventDefault();
            boton.click();
        });

        function reordenarTarjetas(distancias) {
            const lista = document.getElementById('lista-sitios');
            const tarjetas = Array.from(lista.querySelectorAll('[data-cy="sitio-card"]'));
            tarjetas.sort(function (a, b) {
                const da = distancias[a.dataset.id] ?? Number(a.dataset.distancia);
                const db = distancias[b.dataset.id] ?? Number(b.dataset.distancia);
                return da - db;
            });
            tarjetas.forEach(function (tarjeta) { lista.appendChild(tarjeta); });
        }

        async function consultarApiCercania() {
            /*
             * /api/sitios/cercanos sigue autenticado (CUS-05). Para invitados
             * la respuesta 401 se ignora y se mantiene el orden del servidor.
             */
            const parametros = new URLSearchParams({
                latitud: String(ubicacionInicial.lat),
                longitud: String(ubicacionInicial.lng),
                radio_km: '{{ $radioKm }}'
            });

            try {
                const respuesta = await fetch('{{ $apiCercanasUrl }}?' + parametros.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!respuesta.ok) { return; }

                const json = await respuesta.json();
                const datos = json.data ?? [];
                if (!datos.length) { return; }

                const distancias = {};
                datos.forEach(function (sitio) { distancias[sitio.id] = sitio.distancia_km; });
                reordenarTarjetas(distancias);
                pintarMarcadores(datos.map(function (sitio) {
                    return {
                        nombre: sitio.nombre,
                        categoria: sitio.categoria,
                        lat: sitio.latitud,
                        lng: sitio.longitud,
                        distancia_km: sitio.distancia_km
                    };
                }));
            } catch (error) {
                /*
                 * El reordenamiento local ya se hizo; no sobrescribimos el
                 * mensaje de éxito con un fallo de la API opcional.
                 */
            }
        }

        const latGuardada = parseFloat(localStorage.getItem(claveLat));
        const lngGuardada = parseFloat(localStorage.getItem(claveLng));
        if (Number.isFinite(latGuardada) && Number.isFinite(lngGuardada)) {
            guardarUbicacion(latGuardada, lngGuardada, 50);
            estadoUbicacion.textContent = 'Ubicación recuperada de tu último recorrido.';
            consultarApiCercania();
        } else {
            pintarMarcadores(sitiosIniciales.map(function (sitio) {
                return {
                    nombre: sitio.nombre,
                    categoria: sitio.categoria,
                    lat: sitio.latitud,
                    lng: sitio.longitud,
                    distancia_km: sitio.distancia_km
                };
            }));
        }

        /*
         * geolocation exige contexto seguro: localhost o HTTPS. En una IP
         * de red por HTTP el navegador lo bloquea antes de llamar al API.
         */
        function obtenerUbicacion(alExito) {
            if (!navigator.geolocation || !window.isSecureContext) {
                estadoUbicacion.textContent = 'La ubicación necesita HTTPS o localhost; abre la página en 127.0.0.1.';
                estadoRuta.textContent = 'No pudimos obtener tu ubicación para calcular la ruta.';
                return;
            }

            estadoUbicacion.textContent = 'Obteniendo tu ubicación...';
            navigator.geolocation.getCurrentPosition(
                function (posicion) {
                    const lat = posicion.coords.latitude;
                    const lng = posicion.coords.longitude;
                    /* Los stubs de pruebas pueden no entregar accuracy. */
                    const precision = posicion.coords.accuracy || 0;
                    guardarUbicacion(lat, lng, precision);
                    estadoUbicacion.textContent = 'Ubicación actualizada ('
                        + lat.toFixed(4) + ', ' + lng.toFixed(4) + '). Sitios reordenados por cercanía.';
                    consultarApiCercania();
                    if (typeof alExito === 'function') { alExito(); }
                    if (rutaPendiente) {
                        const destino = rutaPendiente;
                        rutaPendiente = null;
                        trazarRuta(destino);
                    }
                },
                function (error) {
                    if (error.code === error.PERMISSION_DENIED) {
                        estadoUbicacion.textContent = 'Permiso denegado. Habilita la ubicación en el navegador e inténtalo de nuevo.';
                    } else if (error.code === error.POSITION_UNAVAILABLE) {
                        estadoUbicacion.textContent = 'No pudimos obtener tu ubicación; revisa el GPS o el Wi-Fi.';
                    } else if (error.code === error.TIMEOUT) {
                        estadoUbicacion.textContent = 'La consulta de ubicación tardó demasiado. Inténtalo otra vez.';
                    } else {
                        estadoUbicacion.textContent = 'No pudimos acceder a tu ubicación; seguimos con la Plaza de Armas.';
                    }
                    estadoRuta.textContent = 'Activa tu ubicación para poder trazar la ruta.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        }

        document.getElementById('btn-geolocalizar').addEventListener('click', function () { obtenerUbicacion(); });
    </script>
@endsection
