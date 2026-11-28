{{-- Layout maestro del flujo unificado: una sola cabecera para mapa, fichas y panel. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'cuscoGO · Sitios Patrimoniales')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <style>[x-cloak]{display:none!important}</style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-surface text-body-md text-on-surface antialiased">

    <header class="fixed top-0 z-50 w-full border-b border-surface-container-highest bg-surface/90 shadow-[0_1px_8px_rgba(1,54,38,0.03)] backdrop-blur-md">
        <div class="mx-auto flex h-20 max-w-275 items-center justify-between px-6">
            {{-- El logo vuelve siempre al inicio: es el ancla del flujo unificado. --}}
            <a href="{{ url('/') }}" class="flex items-center gap-3">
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
            <nav class="flex items-center gap-2 font-label-md text-label-md" aria-label="Navegación principal">
                {{-- Explorar Mapa está presente en toda la app, incluso dentro del panel. --}}
                <a href="{{ route('inicio') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">
                    Explorar Mapa
                </a>
                @guest
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Iniciar sesión</a>
                    <a href="{{ route('register') }}" class="group inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 font-medium tracking-wide text-on-primary shadow-sm transition-all duration-200 hover:bg-primary-container hover:shadow-md">
                        Registrarme
                        <span class="material-symbols-outlined text-[16px] transition-transform duration-200 group-hover:translate-x-0.5">arrow_forward</span>
                    </a>
                @else
                    @if (auth()->user()->esAdmin())
                        {{-- Panel Admin del flujo nuevo; las rutas CUS-03/CUS-06 se conservan abajo. --}}
                        <a href="{{ route('admin.sitios.index') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Panel Admin</a>
                        <a href="{{ route('sitios.index') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Sitios Patrimoniales</a>
                        <a href="{{ route('sitios.telemetria.index') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Telemetría</a>
                    @else
                        <a href="{{ route('sitios.disponibilidad.index') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Disponibilidad</a>
                        <a href="{{ route('sitios.cercanos') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Sitios cercanos</a>
                        <a href="{{ route('transporte.calcular') }}" class="rounded-lg px-3 py-2 font-medium tracking-wide text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">Transporte</a>
                    @endif

                    <span class="hidden font-label-sm text-label-sm text-on-surface-variant sm:inline">{{ auth()->user()->name }}</span>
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

    <main class="flex min-h-[calc(100vh-80px)] w-full flex-1 flex-col pt-20">
        <div class="mx-auto w-full max-w-275 flex-1 px-6 py-8">
            @if (session('exito'))
                <div x-data="{ visible: true }" x-show="visible" x-transition.leave.duration.500ms
                     class="mb-6 flex items-start justify-between gap-4 rounded-xl border border-primary/20 bg-primary-fixed/25 px-4 py-3 font-body-sm text-body-sm text-primary">
                    <p class="flex items-center gap-2 font-medium">
                        <svg class="h-5 w-5 shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        {{ session('exito') }}
                    </p>
                    <button type="button" x-on:click="visible = false" class="text-primary/70 transition-colors hover:text-primary" aria-label="Cerrar">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            {{-- Mensajes de las acciones del flujo unificado (panel y reseñas). --}}
            @if (session('estado'))
                <div class="mb-6 rounded-xl border border-primary/20 bg-primary-fixed/25 px-4 py-3 font-body-sm text-body-sm text-primary">
                    {{ session('estado') }}
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ visible: true }" x-show="visible"
                     class="mb-6 flex items-start justify-between gap-4 rounded-xl border border-[#F0C2AE] bg-[#FDF1EC] px-4 py-3 font-body-sm text-body-sm text-[#8C2F12]">
                    <p class="flex items-center gap-2 font-medium">
                        <svg class="h-5 w-5 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
                        </svg>
                        {{ session('error') }}
                    </p>
                    <button type="button" x-on:click="visible = false" class="text-secondary/70 transition-colors hover:text-secondary" aria-label="Cerrar">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @yield('contenido')
        </div>
    </main>

    <footer class="w-full border-t border-surface-container-highest bg-surface-container-low py-8">
        <div class="mx-auto flex max-w-275 flex-col items-center justify-between gap-3 px-6 font-body-sm text-body-sm text-on-surface-variant md:flex-row">
            <p>© {{ date('Y') }} cuscoGO · Plataforma turística del patrimonio del Cusco</p>
            <p class="font-label-sm text-label-sm uppercase tracking-widest">CUS-03 · Catálogo y evaluación de operatividad</p>
        </div>
    </footer>
</body>
</html>
