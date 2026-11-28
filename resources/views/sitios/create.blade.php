@extends('layouts.app')

@section('titulo', 'Registrar Sitio Patrimonial · cuscoGO')

@section('contenido')
    <header class="relative mb-8 overflow-hidden rounded-2xl border border-stone-200/80 bg-surface-container-lowest shadow-sm">
        <div class="grid w-full grid-cols-1 md:grid-cols-[1.65fr_1fr]">
            <div class="relative z-10 px-6 py-7 sm:px-9 sm:py-9">
                <p class="font-label-md text-label-md uppercase tracking-wider text-secondary">CUS-03 · Nuevo registro</p>
                <h1 class="mt-3 max-w-3xl text-left font-headline-lg text-headline-lg tracking-tight text-on-surface">Registrar Sitio Patrimonial</h1>
                <p class="mt-2 max-w-2xl font-body-lg text-body-lg leading-relaxed text-on-surface-variant/90">
                    Registra el horario de atención para que los turistas puedan consultar su estado de operatividad.
                </p>
            </div>
            <div class="relative min-h-32 overflow-hidden bg-gradient-to-br from-primary via-primary-container to-surface-container md:min-h-44">
                <img src="{{ asset('images/sacsayhuaman.jpg') }}" alt="Fortaleza inca de Sacsayhuamán en el Cusco" class="absolute inset-0 h-full w-full object-cover opacity-90" loading="lazy" decoding="async" onerror="this.style.display='none'">
                <div class="absolute inset-0 bg-gradient-to-r from-surface-container-lowest via-surface-container-lowest/45 to-primary/25 mix-blend-multiply"></div>
                <div class="absolute bottom-3 right-4 rounded-full bg-surface/85 px-3 py-1 font-label-sm text-label-sm uppercase tracking-widest text-primary backdrop-blur-sm">Catálogo del Cusco</div>
            </div>
        </div>
    </header>

    <nav class="mb-6 flex items-center gap-2 font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant" aria-label="Ruta de navegación">
        <a href="{{ route('sitios.index') }}" class="transition-colors hover:text-primary">Sitios Patrimoniales</a>
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
        <span class="text-primary" aria-current="page">Registrar sitio</span>
    </nav>

    <div class="mx-auto max-w-3xl">
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-[#F0C2AE] bg-[#FDF1EC] p-4 font-body-sm text-body-sm text-[#8C2F12]">
                <p class="font-semibold">Revisa los datos ingresados:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-stone-200/80 bg-surface-container-lowest p-8 shadow-sm transition-shadow duration-300 hover:shadow-[0_18px_45px_-30px_rgba(1,54,38,0.35)] sm:p-10">
            <div class="mb-8 flex items-center gap-3 border-b border-stone-200/80 pb-5">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-primary/10 bg-primary-fixed/30 text-primary">
                    <span class="material-symbols-outlined text-[22px]">account_balance</span>
                </span>
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Datos del sitio</h2>
                    <p class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">Completa la información y el horario de referencia.</p>
                </div>
            </div>

            @include('sitios.partials.form', [
                'accion' => route('sitios.store'),
                'metodo' => 'POST',
                'sitio' => null,
                'etiquetaBoton' => 'Registrar sitio',
            ])
        </section>
    </div>
@endsection
