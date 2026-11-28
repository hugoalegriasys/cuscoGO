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

            <div id="mapa" class="mt-6 h-[26rem] w-full overflow-hidden rounded-2xl border border-surface-container-highest bg-surface-container"
                 role="application" aria-label="Mapa de sitios turísticos" data-cy="mapa-sitios"></div>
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
        if (leafletDisponible) {
            mapa = L.map('mapa').setView([ubicacionInicial.lat, ubicacionInicial.lng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(mapa);
        } else {
            estadoUbicacion.textContent = 'El mapa no está disponible ahora; mostramos el listado por cercanía.';
        }

        const marcadores = [];

        function pintarMarcadores(lista) {
            if (!leafletDisponible) { return; }

            marcadores.forEach(function (marcador) { mapa.removeLayer(marcador); });
            marcadores.length = 0;

            lista.forEach(function (sitio) {
                const marcador = L.marker([sitio.lat, sitio.lng])
                    .addTo(mapa)
                    .bindPopup('<strong>' + sitio.nombre + '</strong><br>' + sitio.categoria + ' · ' + sitio.distancia_km + ' km');
                marcadores.push(marcador);
            });

            if (lista.length > 0) {
                mapa.fitBounds(lista.map(function (sitio) { return [sitio.lat, sitio.lng]; }), { padding: [30, 30] });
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

        function guardarUbicacion(lat, lng) {
            localStorage.setItem(claveLat, String(lat));
            localStorage.setItem(claveLng, String(lng));
            ubicacionInicial.lat = lat;
            ubicacionInicial.lng = lng;
            if (mapa) { mapa.setView([lat, lng], 13); }

            reordenarConCoordenadas(lat, lng);
        }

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
            guardarUbicacion(latGuardada, lngGuardada);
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

        document.getElementById('btn-geolocalizar').addEventListener('click', function () {
            /*
             * geolocation exige contexto seguro: localhost o HTTPS. En una IP
             * de red por HTTP el navegador lo bloquea antes de llamar al API.
             */
            if (!navigator.geolocation || !window.isSecureContext) {
                estadoUbicacion.textContent = 'La ubicación necesita HTTPS o localhost; abre la página en 127.0.0.1.';
                return;
            }

            estadoUbicacion.textContent = 'Obteniendo tu ubicación...';
            navigator.geolocation.getCurrentPosition(
                function (posicion) {
                    const lat = posicion.coords.latitude;
                    const lng = posicion.coords.longitude;
                    guardarUbicacion(lat, lng);
                    estadoUbicacion.textContent = 'Ubicación actualizada ('
                        + lat.toFixed(4) + ', ' + lng.toFixed(4) + '). Sitios reordenados por cercanía.';
                    consultarApiCercania();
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
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        });
    </script>
@endsection
