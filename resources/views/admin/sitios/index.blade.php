{{-- Listado del panel admin del flujo unificado. --}}
@extends('layouts.app')

@section('titulo', 'Panel Admin · cuscoGO')

@section('contenido')
    <div class="flex flex-wrap items-center justify-between gap-4" data-cy="panel-admin">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-[0.2em] text-secondary">Administración</p>
            <h1 class="mt-2 font-display text-display-mobile text-primary md:text-display">Sitios del flujo unificado</h1>
        </div>
        <a href="{{ route('admin.sitios.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 font-label-md text-label-md font-semibold text-on-primary hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Nuevo sitio
        </a>
    </div>

    <div class="mt-8 overflow-x-auto rounded-2xl border border-surface-container-highest bg-surface-container-low">
        <table class="w-full min-w-5xl text-left font-body-sm text-body-sm">
            <thead class="bg-surface-container font-label-sm text-label-sm uppercase tracking-widest text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Sitio</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Capacidad</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-surface-container-highest">
                @forelse ($sitios as $sitio)
                    <tr>
                        <td class="px-4 py-3 font-label-md text-label-md font-semibold text-primary">{{ $sitio->nombre }}</td>
                        <td class="px-4 py-3 text-on-surface-variant">{{ $sitio->slug }}</td>
                        <td class="px-4 py-3 text-on-surface-variant">{{ $sitio->categoria }}</td>
                        <td class="px-4 py-3 text-on-surface-variant">{{ $sitio->capacidad ?? 100 }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-3 py-1 font-label-sm text-label-sm {{ $sitio->activo ? 'bg-primary-fixed/40 text-primary' : 'bg-secondary-fixed text-secondary' }}">
                                {{ $sitio->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('admin.sitios.edit', $sitio) }}" class="font-label-md text-label-md font-semibold text-primary underline underline-offset-4">Editar</a>
                                <a href="{{ route('sitios.detalle', $sitio->slug) }}" class="font-label-md text-label-md text-on-surface-variant underline underline-offset-4">Ver ficha</a>
                                {{-- Alternar estado sin borrar horarios ni histórico de sensores. --}}
                                <form method="POST" action="{{ route('admin.sitios.estado', $sitio) }}">
                                    @csrf
                                    <input type="hidden" name="activo" value="{{ $sitio->activo ? 0 : 1 }}">
                                    <button type="submit" class="font-label-md text-label-md font-semibold text-secondary underline underline-offset-4">
                                        {{ $sitio->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-on-surface-variant">No hay sitios registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $sitios->links() }}</div>
@endsection
