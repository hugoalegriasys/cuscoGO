@extends('layouts.app')

@section('titulo', 'Reseñas · ' . $sitio->nombre)

@section('contenido')
{{--
    Vista de CUS-02 (Registrar reseña).

    Tres controles de seguridad se reflejan aquí:
      1. Todo valor dinámico se imprime con {{ }} (escape HTML automático de
         Blade) para que un comentario con <script> se vea como texto (CS-02).
      2. El formulario incluye @csrf; sin token válido Laravel responde 419.
      3. Los errores de validación (422 / redirección con errores en sesión) se
         muestran en data-cy="resena-errores". El 429 de throttle:10,1 lo
         devuelve el middleware, por lo que no se renderiza en esta plantilla.
--}}
<div class="max-w-3xl mx-auto space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-gray-900">Reseñas de {{ $sitio->nombre }}</h1>
        <p class="text-gray-600 mt-1">
            Promedio: <strong data-cy="resena-promedio">{{ number_format($promedio, 1) }}</strong> / 5
            · {{ count($resenas) }} reseña(s)
        </p>
    </div>

    {{-- Mensaje de confirmación tras el patrón PRG del controlador; también se escapa. --}}
    @if (session('exito'))
        <div data-cy="resena-exito" class="rounded-lg bg-green-50 border border-green-200 p-3 text-green-800">
            {{ session('exito') }}
        </div>
    @endif

    {{--
        Errores de RegistrarResenaRequest: calificación fuera de 1..5 o
        comentario vacío / mayor a 500 caracteres. Laravel redirige con la
        bolsa de errores en sesión (422 si la petición espera JSON); el token
        CSRF ausente o inválido produce 419 y tampoco llega al controlador.
    --}}
    @if ($errors->any())
        <div data-cy="resena-errores" class="rounded-lg bg-red-50 border border-red-200 p-3 text-red-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{--
        POST al mismo sitio de la URL: el id no se toma del formulario,
        por eso un sitio_id inyectado por el cliente es ignorado (CS-01).
        El middleware throttle:10,1 limita este envío a 10 por minuto;
        el undécimo devuelve 429 antes de validar o guardar.
    --}}
    <form method="POST" action="{{ route('resenas.store', $sitio->id) }}" data-cy="resena-form"
          class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        {{-- @csrf genera el token que el middleware VerifyCsrfToken exige (419 si falta). --}}
        @csrf

        {{-- old() repobla el formulario tras un error sin imprimir HTML sin escapar. --}}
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
                {{--
                    CS-02 (XSS almacenado): las llaves dobles compilan en
                    e($resena->comentario), que convierte <script> en
                    &lt;script&gt;. El texto se guarda tal cual en BD y solo
                    se escapa al pintarlo, así se conserva el contenido original
                    sin permitir ejecución de HTML en el navegador.
                --}}
                <p class="mt-1 text-gray-900" data-cy="resena-texto">{{ $resena->comentario }}</p>
            </li>
        @empty
            <li class="text-gray-500" data-cy="resena-vacio">Aún no hay reseñas para este sitio.</li>
        @endforelse
    </ul>
</div>
@endsection
