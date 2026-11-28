{{-- Ficha integral del flujo unificado: todo el viaje en una sola pantalla. --}}
@extends('layouts.app')

@section('titulo', $sitio->nombre.' · cuscoGO')

@section('contenido')
    @php
        $archivoMapa = config('sitios_imagenes.imagenes')[Illuminate\Support\Str::slug($sitio->nombre)] ?? null;
    @endphp

    <article class="space-y-10" data-cy="pagina-detalle"
             data-url-aforo="{{ $urlAforo }}"
             data-url-aforo-detalle="{{ $urlAforoDetalle }}"
             data-url-transporte="{{ $urlTransporte }}"
             data-latitud="{{ $sitio->latitud }}"
             data-longitud="{{ $sitio->longitud }}">
        <header class="grid gap-6 md:grid-cols-[1fr_1.25fr] md:items-end">
            <div class="overflow-hidden rounded-2xl border border-surface-container-highest bg-surface-container">
                @if ($imagenUrl)
                    <img src="{{ $imagenUrl }}" alt="{{ $sitio->nombre }}" class="h-72 w-full object-cover md:h-96">
                @elseif ($archivoMapa)
                    <img src="{{ asset('images/'.$archivoMapa) }}" alt="{{ $sitio->nombre }}" class="h-72 w-full object-cover md:h-96">
                @else
                    <div class="flex h-72 items-center justify-center text-primary/30 md:h-96">
                        <span class="material-symbols-outlined text-7xl">account_balance</span>
                    </div>
                @endif
            </div>

            <div>
                <p class="font-label-sm text-label-sm uppercase tracking-[0.2em] text-secondary">{{ $sitio->categoria }} · {{ $sitio->ubicacion }}</p>
                <h1 class="mt-3 font-display text-display-mobile text-primary md:text-display">{{ $sitio->nombre }}</h1>
                <p class="mt-4 font-body-lg text-body-lg text-on-surface-variant">{{ $sitio->descripcion }}</p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <span class="rounded-full border border-primary/20 bg-primary-fixed/25 px-4 py-2 font-label-md text-label-md font-semibold text-primary" data-cy="estado-sitio">
                        {{ $estadoHoy->operativo ? 'Abierto ahora' : ($sitio->activo ? 'Cerrado ahora' : 'Temporalmente inactivo') }}
                    </span>
                    <span class="rounded-full border border-surface-container-highest bg-surface-container-low px-4 py-2 font-label-md text-label-md text-on-surface-variant">
                        {{ $estadoHoy->horaApertura }} - {{ $estadoHoy->horaCierre }}
                    </span>
                    @if ($promedioResenas > 0)
                        <span class="rounded-full border border-surface-container-highest bg-surface-container-low px-4 py-2 font-label-md text-label-md text-on-surface-variant">
                            ★ {{ number_format($promedioResenas, 1) }} / 5
                        </span>
                    @endif
                </div>
                <p class="mt-3 font-body-sm text-body-sm text-on-surface-variant">{{ $estadoHoy->mensaje }}</p>
            </div>
        </header>

        <section class="grid gap-6 lg:grid-cols-3" data-cy="detalle-informacion">
            <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-6">
                <h2 class="font-headline-sm text-headline-sm text-primary">Historia</h2>
                <p class="mt-3 font-body-md text-body-md leading-relaxed text-on-surface-variant">
                    {{ $sitio->historia ?: 'Este sitio todavía no tiene una historia registrada.' }}
                </p>
            </div>

            <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-6">
                <h2 class="font-headline-sm text-headline-sm text-primary">Horarios por día</h2>
                <ul class="mt-3 space-y-2 font-body-sm text-body-sm text-on-surface-variant">
                    @forelse ($horariosPorDia as $horario)
                        <li class="flex items-center justify-between {{ $horario['es_hoy'] ? 'font-semibold text-primary' : '' }}">
                            <span>{{ $horario['dia'] }} {{ $horario['es_hoy'] ? '(hoy)' : '' }}</span>
                            <span>{{ $horario['activo'] ? $horario['apertura'].' - '.$horario['cierre'] : 'Cerrado' }}</span>
                        </li>
                    @empty
                        <li>No hay horarios registrados; se aplica 09:00 - 17:00.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-6" data-cy="bloque-aforo">
                <h2 class="font-headline-sm text-headline-sm text-primary">Aforo en tiempo real</h2>
                <p class="mt-3 font-display text-display-mobile text-primary" id="aforo-nivel" data-cy="aforo-nivel">Consultando...</p>
                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-surface-container">
                    <div id="aforo-barra" class="h-full w-0 rounded-full bg-primary transition-all duration-500"></div>
                </div>
                <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
                    <span id="aforo-porcentaje" data-cy="aforo-porcentaje">--</span>% de ocupación ·
                    <span id="aforo-sensor">sensor en línea</span>
                </p>
                <a href="{{ route('aforo.index') }}" class="mt-4 inline-block font-label-md text-label-md font-semibold text-primary underline decoration-primary/30 underline-offset-4">
                    Ver panel completo de aforo
                </a>
            </div>
        </section>

        <section class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-6" data-cy="bloque-transporte">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-primary">Cómo llegar desde tu ubicación</h2>
                    <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                        Usamos tu GPS guardado; si no lo autorizaste, tomamos la Plaza de Armas como origen.
                    </p>
                </div>
                <button id="btn-calcular-transporte" type="button"
                        class="rounded-xl bg-primary px-4 py-2 font-label-md text-label-md font-semibold text-on-primary hover:bg-primary-container"
                        data-cy="btn-calcular-transporte">
                    Calcular opciones
                </button>
            </div>
            <div id="resultado-transporte" class="mt-5 grid gap-3 md:grid-cols-3" data-cy="resultado-transporte">
                <p class="font-body-sm text-body-sm text-on-surface-variant">Pulsa “Calcular opciones” para ver tarifas referenciales.</p>
            </div>
        </section>

        <section class="grid gap-8 lg:grid-cols-[1fr_1fr]" data-cy="bloque-resenas">
            <div>
                <h2 class="font-headline-md text-headline-md text-primary">Opiniones de viajeros</h2>
                <div class="mt-4 space-y-3" data-cy="lista-resenas">
                    @forelse ($resenas as $resena)
                        <div class="rounded-xl border border-surface-container-highest bg-surface-container-low p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-label-md text-label-md font-semibold text-primary">
                                    {{ $resena->usuario?->name ?? 'Visitante' }}
                                </p>
                                <p class="font-label-md text-label-md text-secondary">{{ str_repeat('★', $resena->calificacion) }}</p>
                            </div>
                            <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">{{ $resena->comentario }}</p>
                            <p class="mt-2 font-label-sm text-label-sm text-on-surface-variant">{{ $resena->created_at?->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-surface-container-highest p-5 font-body-sm text-body-sm text-on-surface-variant">
                            Sé la primera persona en compartir tu experiencia.
                        </p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-6">
                <h2 class="font-headline-sm text-headline-sm text-primary">Deja tu reseña</h2>

                {{-- El flujo unificado exige sesión; CUS-02 mantiene su formulario público aparte. --}}
                @auth
                    <form method="POST" action="{{ $urlResenas }}" class="mt-4 space-y-4" data-cy="form-resena-detalle">
                        @csrf
                        <div>
                            <label for="calificacion" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Calificación</label>
                            <select id="calificacion" name="calificacion" class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
                                @for ($nota = 5; $nota >= 1; $nota--)
                                    <option value="{{ $nota }}" @selected(old('calificacion') == $nota)>{{ $nota }} estrella{{ $nota === 1 ? '' : 's' }}</option>
                                @endfor
                            </select>
                            @error('calificacion') <p class="font-body-sm text-body-sm text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="comentario" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Comentario</label>
                            <textarea id="comentario" name="comentario" rows="4" maxlength="500"
                                      class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md"
                                      placeholder="Cuéntanos cómo fue tu visita">{{ old('comentario') }}</textarea>
                            @error('comentario') <p class="font-body-sm text-body-sm text-error">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="rounded-xl bg-primary px-4 py-2 font-label-md text-label-md font-semibold text-on-primary hover:bg-primary-container">
                            Publicar reseña
                        </button>
                    </form>
                @else
                    <div class="mt-4 rounded-xl border border-primary/20 bg-primary-fixed/20 p-4">
                        <p class="font-body-md text-body-md text-primary">
                            Inicia sesión para publicar tu opinión en este sitio.
                        </p>
                        <div class="mt-3 flex gap-3 font-label-md text-label-md font-semibold">
                            <a href="{{ route('login') }}" class="text-primary underline underline-offset-4">Iniciar sesión</a>
                            <a href="{{ route('register') }}" class="text-primary underline underline-offset-4">Crear cuenta</a>
                        </div>
                    </div>
                @endauth
            </div>
        </section>
    </article>

    <script>
        /*
         * Los datos dinámicos se piden a las APIs públicas del flujo unificado.
         * Si falla el proveedor IoT, se conserva el texto inicial en vez de
         * romper la ficha: el contenido estático ya viene del servidor.
         */
        const bloque = document.querySelector('[data-cy="pagina-detalle"]');
        const urlAforo = bloque.dataset.urlAforo;
        const urlAforoDetalle = bloque.dataset.urlAforoDetalle;
        const urlTransporte = bloque.dataset.urlTransporte;
        const claveLat = 'cuscoGO:latitud';
        const claveLng = 'cuscoGO:longitud';
        const latGuardada = parseFloat(localStorage.getItem(claveLat)) || -13.5167;
        const lngGuardada = parseFloat(localStorage.getItem(claveLng)) || -71.9788;

        async function cargarAforo() {
            try {
                const respuesta = await fetch(urlAforo, { headers: { 'Accept': 'application/json' } });
                if (!respuesta.ok) { return; }
                const datos = await respuesta.json();
                document.getElementById('aforo-nivel').textContent = datos.nivel_aforo ?? 'Sin dato';
            } catch (error) {
                document.getElementById('aforo-nivel').textContent = 'Aforo no disponible';
            }

            try {
                const respuesta = await fetch(urlAforoDetalle, { headers: { 'Accept': 'application/json' } });
                if (!respuesta.ok) { return; }
                const datos = await respuesta.json();
                const porcentaje = datos.porcentaje ?? 0;
                document.getElementById('aforo-porcentaje').textContent = porcentaje;
                document.getElementById('aforo-barra').style.width = porcentaje + '%';
                document.getElementById('aforo-sensor').textContent = datos.estado_sensor === 'activo' ? 'sensor activo' : 'sin sensor';
            } catch (error) {
                document.getElementById('aforo-porcentaje').textContent = '--';
            }
        }

        async function calcularTransporte() {
            const parametros = new URLSearchParams({
                latitud: String(latGuardada),
                longitud: String(lngGuardada),
                pasajeros: '1'
            });
            const contenedor = document.getElementById('resultado-transporte');
            contenedor.textContent = 'Calculando tarifas referenciales...';

            try {
                const respuesta = await fetch(urlTransporte + '?' + parametros.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await respuesta.json();
                if (!respuesta.ok) { throw new Error(json.message ?? 'No se pudo calcular'); }

                contenedor.innerHTML = '';
                json.data.opciones.forEach(function (opcion) {
                    const tarjeta = document.createElement('div');
                    tarjeta.className = 'rounded-xl border border-surface-container-highest bg-surface p-4';
                    tarjeta.innerHTML =
                        '<p class="font-label-md text-label-md font-semibold text-primary">' + opcion.nombre + '</p>' +
                        '<p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">' + opcion.descripcion + '</p>' +
                        '<p class="mt-3 font-headline-sm text-headline-sm text-primary">S/ ' + opcion.costo_total.toFixed(2) + '</p>' +
                        '<p class="font-label-sm text-label-sm text-on-surface-variant">' +
                        json.data.distancia_km + ' km · ' + json.data.pasajeros + ' pasajero(s)</p>';
                    contenedor.appendChild(tarjeta);
                });
            } catch (error) {
                contenedor.textContent = 'No pudimos calcular el transporte en este momento.';
            }
        }

        document.getElementById('btn-calcular-transporte').addEventListener('click', calcularTransporte);
        cargarAforo();
    </script>
@endsection
