@extends('layouts.app')

@section('titulo', 'Sitios Patrimoniales · cuscoGO')

@section('contenido')
    <header class="relative mb-8 overflow-hidden rounded-2xl border border-stone-200/80 bg-surface-container-lowest shadow-sm">
        <div class="grid w-full grid-cols-1 md:grid-cols-[1.65fr_1fr]">
            <div class="relative z-10 px-6 py-7 sm:px-9 sm:py-9">
                <p class="font-label-md text-label-md uppercase tracking-wider text-secondary">CUS-03 · Catálogo de patrimonio</p>
                <h1 class="mt-3 max-w-3xl text-left font-headline-lg text-headline-lg tracking-tight text-on-surface">Sitios Patrimoniales</h1>
                <p class="mt-2 max-w-2xl font-body-lg text-body-lg leading-relaxed text-on-surface-variant/90">
                    Consulta el estado de operatividad de cada sitio según la hora actual y su horario de atención.
                </p>
            </div>
            <div class="relative min-h-32 overflow-hidden bg-gradient-to-br from-primary via-primary-container to-surface-container md:min-h-44">
                <img src="{{ asset('images/machu-picchu-3.jpg') }}" alt="Panorama de Machu Picchu y el Valle Sagrado" class="absolute inset-0 h-full w-full object-cover opacity-90" loading="lazy" decoding="async" onerror="this.style.display='none'">
                <div class="absolute inset-0 bg-gradient-to-r from-surface-container-lowest via-surface-container-lowest/45 to-primary/25 mix-blend-multiply"></div>
                <div class="absolute bottom-3 right-4 rounded-full bg-surface/85 px-3 py-1 font-label-sm text-label-sm uppercase tracking-widest text-primary backdrop-blur-sm">Cusco · Patrimonio vivo</div>
            </div>
        </div>
    </header>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 font-body-sm text-body-sm text-on-surface-variant">
            <span class="inline-flex items-center gap-2 rounded-full border border-stone-200/80 bg-surface-container-lowest px-3 py-1.5 shadow-sm">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-primary-container opacity-60"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-primary-container"></span>
                </span>
                @if ($sitios->isEmpty())
                    Catálogo vacío
                @else
                    <span class="font-semibold text-on-surface">{{ $sitios->count() }}</span> sitio(s) patrimonial(es)
                @endif
            </span>
            <span>Evaluado a las <span class="font-mono font-semibold tabular-nums text-on-surface">{{ now()->format('H:i') }}</span> (hora del servidor)</span>
        </div>

        <a
            href="{{ route('sitios.create') }}"
            class="group inline-flex items-center justify-center gap-2 self-start rounded-xl bg-primary px-5 py-3 font-label-md text-label-md uppercase tracking-wider text-on-primary shadow-sm transition-all duration-200 hover:bg-primary-container hover:shadow-md hover:shadow-primary/20"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Registrar sitio
            <span class="material-symbols-outlined text-[16px] transition-transform duration-200 group-hover:translate-x-1">arrow_forward</span>
        </a>
    </div>

    @if ($sitios->isEmpty())
        <section class="relative flex flex-col items-center justify-center overflow-hidden rounded-2xl border border-stone-200/80 bg-surface-container-lowest p-10 text-center shadow-sm sm:p-14">
            <img src="{{ asset('images/sacsayhuaman.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full select-none object-cover opacity-10 mix-blend-multiply" loading="lazy" decoding="async" onerror="this.style.display='none'">
            <div class="relative z-10 flex w-full flex-col items-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-primary/10 bg-surface-container-lowest text-primary shadow-[0_10px_30px_-18px_rgba(1,54,38,0.6)]">
                    <span class="material-symbols-outlined text-[28px]">account_balance</span>
                </div>
                <h2 class="mt-4 font-headline-sm text-headline-sm text-on-surface">Aún no hay sitios patrimoniales registrados</h2>
                <p class="mx-auto mt-2 max-w-sm font-body-sm text-body-sm leading-relaxed text-on-surface-variant/90">Registre el primer sitio para habilitar la consulta de operatividad.</p>
                <a href="{{ route('sitios.create') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 font-label-md text-label-md uppercase tracking-wider text-on-primary shadow-sm transition-all duration-200 hover:bg-primary-container hover:shadow-md">
                    Registrar el primer sitio
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </section>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($sitios as $sitio)
                @php
                    $estado = $estados[$sitio->getKey()] ?? null;

                    $clasesInsignia = match ($estado?->estado) {
                        'abierto' => 'bg-primary-fixed/60 text-primary ring-1 ring-primary/20',
                        'cerrado' => 'bg-secondary-fixed text-secondary ring-1 ring-secondary/20',
                        'inactivo' => 'bg-surface-container text-on-surface-variant ring-1 ring-outline-variant',
                        default => 'bg-surface-container text-on-surface-variant ring-1 ring-outline-variant',
                    };

                    $clasesPunto = match ($estado?->estado) {
                        'abierto' => 'bg-primary-container',
                        'cerrado' => 'bg-secondary',
                        'inactivo' => 'bg-outline',
                        default => 'bg-outline',
                    };
                @endphp

                <article class="flex flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-surface-container-lowest shadow-sm transition-shadow duration-300 hover:shadow-[0_18px_45px_-30px_rgba(1,54,38,0.35)]">
                    @include('sitios.partials.imagen', ['sitio' => $sitio])

                    <div class="flex-1 p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate font-headline-sm text-headline-sm text-on-surface">{{ $sitio->nombre }}</h2>
                                <p class="mt-1 flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface-variant">
                                    <span class="material-symbols-outlined shrink-0 text-[16px] text-secondary">location_on</span>
                                    <span class="truncate">{{ $sitio->direccion }}</span>
                                </p>
                            </div>

                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 font-label-sm text-label-sm uppercase tracking-widest {{ $clasesInsignia }}">
                                <span class="relative flex h-2 w-2">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full {{ $clasesPunto }} opacity-60"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full {{ $clasesPunto }}"></span>
                                </span>
                                {{ $estado?->estado ?? 'indeterminado' }}
                            </span>
                        </div>

                        @if ($sitio->descripcion)
                            <p class="mt-4 font-body-md text-body-md leading-relaxed text-on-surface-variant/90">{{ $sitio->descripcion }}</p>
                        @endif

                        <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-3 font-body-sm text-body-sm">
                            <span class="inline-flex items-center gap-2 text-on-surface-variant">
                                <span class="material-symbols-outlined text-[18px] text-primary">schedule</span>
                                <span class="font-mono font-semibold tabular-nums text-on-surface">{{ $sitio->horarioAtencion() }}</span>
                            </span>
                            <span class="inline-flex items-center gap-2 {{ $sitio->activo ? 'text-primary' : 'text-on-surface-variant' }}">
                                <span class="h-2 w-2 rounded-full {{ $sitio->activo ? 'bg-primary-container' : 'bg-outline' }}"></span>
                                {{ $sitio->activo ? 'Activo' : 'Temporalmente inactivo' }}
                            </span>
                        </div>

                        @if ($estado === null)
                            <p class="mt-4 rounded-xl border border-[#F0C2AE] bg-[#FDF1EC] px-3 py-2 font-body-sm text-body-sm text-[#8C2F12]">
                                El horario de atención registrado no es coherente, por lo que no fue posible evaluar el estado.
                            </p>
                        @endif
                    </div>

                    <div class="border-t border-stone-200/80 bg-surface-container-low/50 px-6 py-5">
                        @include('sitios.partials.verificar', ['sitio' => $sitio, 'estadoInicial' => $estado])
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-5 border-t border-stone-200/80 bg-surface-container-low px-6 py-3 font-label-md text-label-md">
                        <a href="{{ route('sitios.show', $sitio) }}" class="font-medium tracking-wide text-primary transition-colors hover:text-primary-container hover:underline">Ver detalle</a>
                        <a href="{{ route('sitios.edit', $sitio) }}" class="font-medium tracking-wide text-on-surface-variant transition-colors hover:text-primary hover:underline">Editar</a>
                        <form method="POST" action="{{ route('sitios.destroy', $sitio) }}" onsubmit="return confirm('¿Eliminar el sitio patrimonial &quot;{{ addslashes($sitio->nombre) }}&quot;?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-medium tracking-wide text-secondary transition-colors hover:text-secondary/80 hover:underline">Eliminar</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
