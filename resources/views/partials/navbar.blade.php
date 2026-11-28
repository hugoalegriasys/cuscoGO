{{--
    Barra de navegación única del sistema.

    Se incluye desde layouts/app.blade.php y desde las vistas históricas que
    todavía renderizan su propio documento HTML. Así el mismo menú (logo,
    módulos, usuario autenticado y cierre de sesión) está presente en CUS-01,
    CUS-02, CUS-03, CUS-04, CUS-05, CUS-06, CUS-07 y en el panel admin.

    Los enlaces se construyen con route() y se protegen con Route::has() para
    que una ruta renombrada nunca dispare RouteNotFoundException en producción.
    El estado activo se calcula con request()->routeIs(), compatible con las
    rutas con parámetros (editar, mostrar, evaluar, etc.).
--}}
@php
    $navComunes = [
        ['ruta' => 'inicio', 'patron' => ['inicio'], 'etiqueta' => 'Explorar Mapa', 'cy' => 'nav-inicio'],
        ['ruta' => 'aforo.index', 'patron' => ['aforo.index'], 'etiqueta' => 'Aforo', 'cy' => 'nav-aforo'],
    ];

    /* Los módulos de turista y los del panel están protegidos por middleware;
       mostrar solo los permitidos evita enlaces que terminen en 403. */
    $navTurista = [
        ['ruta' => 'sitios.disponibilidad.index', 'patron' => ['sitios.disponibilidad.*'], 'etiqueta' => 'Disponibilidad', 'cy' => 'nav-disponibilidad'],
        ['ruta' => 'sitios.cercanos', 'patron' => ['sitios.cercanos', 'sitios.cercanos.buscar'], 'etiqueta' => 'Sitios cercanos', 'cy' => 'nav-cercanos'],
        ['ruta' => 'transporte.calcular', 'patron' => ['transporte.calcular*'], 'etiqueta' => 'Transporte', 'cy' => 'nav-transporte'],
    ];

    $navAdmin = [
        ['ruta' => 'admin.sitios.index', 'patron' => ['admin.sitios.*'], 'etiqueta' => 'Panel Admin', 'cy' => 'nav-admin'],
        ['ruta' => 'sitios.index', 'patron' => ['sitios.index', 'sitios.create', 'sitios.edit', 'sitios.show', 'sitios.detalle'], 'etiqueta' => 'Sitios Patrimoniales', 'cy' => 'nav-sitios'],
        ['ruta' => 'sitios.telemetria.index', 'patron' => ['sitios.telemetria.index'], 'etiqueta' => 'Telemetría', 'cy' => 'nav-telemetria'],
    ];

    $navAutenticado = auth()->check();
    $navEsAdmin = $navAutenticado && auth()->user()->esAdmin();
    $navEnlaces = $navAutenticado
        ? array_merge($navComunes, $navEsAdmin ? $navAdmin : $navTurista)
        : $navComunes;
@endphp

<header class="fixed top-0 z-50 w-full border-b border-surface-container-highest bg-surface/90 shadow-[0_1px_8px_rgba(1,54,38,0.03)] backdrop-blur-md" data-cy="navbar">
    <div class="mx-auto flex h-20 max-w-275 items-center justify-between gap-4 px-6">
        {{-- El logo vuelve siempre al inicio: es el ancla del flujo unificado. --}}
        <a href="{{ route('inicio') }}" class="flex shrink-0 items-center gap-3" data-cy="nav-logo">
            <span class="flex items-center justify-center text-primary-container">
                <svg class="h-6 w-6 fill-none stroke-current stroke-[1.5]" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 19h18M5 15h14M7 11h10M9 7h6M11 3h2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </span>
            <span>
                <span class="block font-headline-md text-headline-md tracking-tight text-primary">Cusco<span class="font-normal italic text-secondary">Go</span></span>
                <span class="block font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant">Patrimonio vivo del Cusco</span>
            </span>
        </a>

        <nav class="flex items-center gap-1 font-label-md text-label-md lg:gap-2" aria-label="Navegación principal">
            @foreach ($navEnlaces as $navEnlace)
                @if (Route::has($navEnlace['ruta']))
                    @php $navActivo = request()->routeIs(...(array) $navEnlace['patron']); @endphp
                    <a href="{{ route($navEnlace['ruta']) }}"
                       class="rounded-lg px-3 py-2 font-medium tracking-wide transition-colors {{ $navActivo ? 'bg-primary-fixed/40 font-semibold text-primary' : 'text-on-surface-variant hover:bg-surface-container hover:text-primary' }}"
                       @if ($navActivo) aria-current="page" @endif
                       data-cy="{{ $navEnlace['cy'] }}">{{ $navEnlace['etiqueta'] }}</a>
                @endif
            @endforeach

            @guest
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Iniciar sesión</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="group inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 font-medium tracking-wide text-on-primary shadow-sm transition-all duration-200 hover:bg-primary-container hover:shadow-md">
                        Registrarme
                        <span class="material-symbols-outlined text-[16px] transition-transform duration-200 group-hover:translate-x-0.5">arrow_forward</span>
                    </a>
                @endif
            @else
                <span class="max-w-32 truncate font-label-sm text-label-sm text-on-surface-variant" title="{{ auth()->user()->name }}" data-cy="navbar-usuario">{{ auth()->user()->name }}</span>
                {{-- Cerrar sesión es POST + CSRF: el mismo contrato que Cypress ya verifica. --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary" data-cy="logout-button">
                        Cerrar sesión
                    </button>
                </form>
            @endguest
        </nav>
    </div>
</header>
