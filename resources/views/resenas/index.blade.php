@extends('layouts.app')

@section('titulo', 'Reseñas · ' . $sitio->nombre)

@section('contenido')
<div class="max-w-3xl mx-auto space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-gray-900">Reseñas de {{ $sitio->nombre }}</h1>
        <p class="text-gray-600 mt-1">
            Promedio: <strong data-cy="resena-promedio">{{ number_format($promedio, 1) }}</strong> / 5
            · {{ count($resenas) }} reseña(s)
        </p>
    </div>

    @if (session('exito'))
        <div data-cy="resena-exito" class="rounded-lg bg-green-50 border border-green-200 p-3 text-green-800">
            {{ session('exito') }}
        </div>
    @endif

    @if ($errors->any())
        <div data-cy="resena-errores" class="rounded-lg bg-red-50 border border-red-200 p-3 text-red-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('resenas.store', $sitio->id) }}" data-cy="resena-form"
          class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        @csrf

        <div>
            <label for="calificacion" class="block text-sm font-medium text-gray-700">Calificación</label>
            <select id="calificacion" name="calificacion" data-cy="resena-calificacion"
                    class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                <option value="">Selecciona de 1 a 5</option>
                @for ($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected(old('calificacion') == $i)>{{ $i }} estrella(s)</option>
                @endfor
            </select>
        </div>

        <div>
            <label for="comentario" class="block text-sm font-medium text-gray-700">Comentario</label>
            <textarea id="comentario" name="comentario" rows="3" maxlength="500" data-cy="resena-comentario"
                      class="mt-1 w-full rounded-lg border border-gray-300 p-2">{{ old('comentario') }}</textarea>
        </div>

        <button type="submit" data-cy="resena-enviar"
                class="rounded-lg bg-amber-600 px-4 py-2 font-medium text-white hover:bg-amber-700">
            Publicar reseña
        </button>
    </form>

    <ul data-cy="resena-lista" class="space-y-3">
        @forelse ($resenas as $resena)
            <li class="bg-white rounded-xl border border-gray-200 p-4" data-cy="resena-item">
                <p class="text-sm text-gray-500">{{ $resena->calificacion }} / 5 · {{ $resena->created_at?->format('d/m/Y H:i') }}</p>
                {{-- {{ }} escapa el HTML: un <script> se muestra como texto y no se ejecuta (CS-02). --}}
                <p class="mt-1 text-gray-900" data-cy="resena-texto">{{ $resena->comentario }}</p>
            </li>
        @empty
            <li class="text-gray-500" data-cy="resena-vacio">Aún no hay reseñas para este sitio.</li>
        @endforelse
    </ul>
</div>
@endsection