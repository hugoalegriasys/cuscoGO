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

    {{-- Una sola definición de cabecera para todo el sistema. --}}
    @include('partials.navbar')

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
