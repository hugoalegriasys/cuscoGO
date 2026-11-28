{{-- Alta y edición de sitios: el mismo catálogo que luego ve el viajero. --}}
@extends('layouts.app')

@section('titulo', $titulo.' · cuscoGO')

@section('contenido')
    <p class="font-label-sm text-label-sm uppercase tracking-[0.2em] text-secondary">Panel Admin</p>
    <h1 class="mt-2 font-display text-display-mobile text-primary">{{ $titulo }}</h1>

    <form method="POST" action="{{ $accion }}" enctype="multipart/form-data" class="mt-8 rounded-2xl border border-surface-container-highest bg-surface-container-low p-6" data-cy="form-admin-sitio">
        @csrf
        @if ($metodo !== 'POST')
            @method($metodo)
        @endif

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="nombre" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Nombre</label>
                <input id="nombre" name="nombre" required maxlength="150" value="{{ old('nombre', $sitio->nombre) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
                @error('nombre') <p class="font-body-sm text-body-sm text-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="slug" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Slug público</label>
                <input id="slug" name="slug" required maxlength="150" value="{{ old('slug', $sitio->slug) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
                @error('slug') <p class="font-body-sm text-body-sm text-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="categoria" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Categoría</label>
                <input id="categoria" name="categoria" required maxlength="80" value="{{ old('categoria', $sitio->categoria) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div>
                <label for="ubicacion" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Ubicación</label>
                <input id="ubicacion" name="ubicacion" maxlength="255" value="{{ old('ubicacion', $sitio->ubicacion) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div class="md:col-span-2">
                <label for="descripcion" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000"
                          class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">{{ old('descripcion', $sitio->descripcion) }}</textarea>
            </div>

            <div class="md:col-span-2">
                <label for="historia" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Historia</label>
                <textarea id="historia" name="historia" rows="4" maxlength="5000"
                          class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">{{ old('historia', $sitio->historia) }}</textarea>
            </div>

            <div>
                <label for="latitud" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Latitud</label>
                <input id="latitud" name="latitud" type="number" step="any" value="{{ old('latitud', $sitio->latitud) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div>
                <label for="longitud" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Longitud</label>
                <input id="longitud" name="longitud" type="number" step="any" value="{{ old('longitud', $sitio->longitud) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div>
                <label for="sensor_id" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">ID del sensor</label>
                <input id="sensor_id" name="sensor_id" maxlength="50" value="{{ old('sensor_id', $sitio->sensor_id) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div>
                <label for="capacidad" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Capacidad</label>
                <input id="capacidad" name="capacidad" type="number" min="1" value="{{ old('capacidad', $sitio->capacidad ?? 100) }}"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
            </div>

            <div class="md:col-span-2">
                <label for="imagen" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">Imagen (JPG/PNG/WebP, máx. 2 MB)</label>
                <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp"
                       class="w-full rounded-lg border border-surface-container-highest bg-surface px-3 py-2 font-body-md text-body-md">
                @if ($sitio->imagen)
                    <img src="{{ asset('images/sitios/'.$sitio->imagen) }}" alt="Imagen actual" class="mt-3 h-24 rounded-lg object-cover">
                @endif
                @error('imagen') <p class="font-body-sm text-body-sm text-error">{{ $message }}</p> @enderror
            </div>

            <label class="md:col-span-2 flex items-center gap-2 font-body-md text-body-md text-on-surface">
                {{-- El checkbox ausente se normaliza a false en el controlador. --}}
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $sitio->activo))>
                Sitio activo y visible en el mapa
            </label>
        </div>

        <div class="mt-8 flex gap-3">
            <button type="submit" class="rounded-xl bg-primary px-5 py-2 font-label-md text-label-md font-semibold text-on-primary hover:bg-primary-container">
                Guardar sitio
            </button>
            <a href="{{ route('admin.sitios.index') }}" class="rounded-xl px-5 py-2 font-label-md text-label-md font-semibold text-on-surface-variant hover:bg-surface-container">Cancelar</a>
        </div>
    </form>
@endsection
