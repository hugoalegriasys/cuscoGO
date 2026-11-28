{{--
    Formulario de registro/edición de un sitio patrimonial (CUS-03).
    Recibe:
      - $accion  : string  (URL destino del formulario)
      - $metodo  : string  ('POST' para crear, 'PUT' para actualizar)
      - $sitio   : App\Models\SitioPatrimonial|null (null en registro)
--}}
<form
    method="POST"
    action="{{ $accion }}"
    x-data="{ enviando: false }"
    x-on:submit="if (enviando) return; enviando = true"
    class="space-y-6"
    novalidate
>
    @csrf
    @if (($metodo ?? 'POST') !== 'POST')
        @method(strtoupper($metodo))
    @endif

    <div>
        <label for="nombre" class="block text-sm font-semibold text-on-surface">Nombre del sitio patrimonial <span class="text-red-600">*</span></label>
        <input
            id="nombre"
            type="text"
            name="nombre"
            value="{{ old('nombre', $sitio->nombre ?? '') }}"
            maxlength="150"
            required
            placeholder="Ejemplo: Qorikancha"
            class="mt-1 block w-full rounded-lg border-surface-container-highest shadow-sm transition-all duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 @error('nombre') border-red-400 focus:border-red-500 focus:ring-red-500 @enderror"
        >
        @error('nombre')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @else
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Entre 3 y 150 caracteres. Debe ser único en el sistema.</p>
        @enderror
    </div>

    <div>
        <label for="direccion" class="block text-sm font-semibold text-on-surface">Dirección <span class="text-red-600">*</span></label>
        <input
            id="direccion"
            type="text"
            name="direccion"
            value="{{ old('direccion', $sitio->direccion ?? '') }}"
            maxlength="255"
            required
            placeholder="Ejemplo: Calle Santo Domingo, Cusco"
            class="mt-1 block w-full rounded-lg border-surface-container-highest shadow-sm transition-all duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 @error('direccion') border-red-400 focus:border-red-500 focus:ring-red-500 @enderror"
        >
        @error('direccion')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @else
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Entre 5 y 255 caracteres.</p>
        @enderror
    </div>

    <div>
        <label for="descripcion" class="block text-sm font-semibold text-on-surface">Descripción</label>
        <textarea
            id="descripcion"
            name="descripcion"
            rows="4"
            maxlength="1000"
            placeholder="Breve descripción del sitio patrimonial (opcional)"
            class="mt-1 block w-full rounded-lg border-surface-container-highest shadow-sm transition-all duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 @error('descripcion') border-red-400 focus:border-red-500 focus:ring-red-500 @enderror"
        >{{ old('descripcion', $sitio->descripcion ?? '') }}</textarea>
        @error('descripcion')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @else
            <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Hasta 1000 caracteres.</p>
        @enderror
    </div>

    <fieldset class="rounded-xl border border-stone-200/80 bg-surface-container-lowest p-4">
        <legend class="px-2 text-sm font-semibold text-on-surface">Horario de atención <span class="text-red-600">*</span></legend>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="hora_apertura" class="block text-sm font-medium text-on-surface">Hora de apertura <span class="text-red-600">*</span></label>
                <input
                    id="hora_apertura"
                    type="time"
                    step="60"
                    name="hora_apertura"
                    value="{{ old('hora_apertura', $sitio->hora_apertura ?? '09:00') }}"
                    required
                    class="mt-1 block w-full rounded-lg border-surface-container-highest shadow-sm transition-all duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 @error('hora_apertura') border-red-400 focus:border-red-500 focus:ring-red-500 @enderror"
                >
                @error('hora_apertura')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="hora_cierre" class="block text-sm font-medium text-on-surface">Hora de cierre <span class="text-red-600">*</span></label>
                <input
                    id="hora_cierre"
                    type="time"
                    step="60"
                    name="hora_cierre"
                    value="{{ old('hora_cierre', $sitio->hora_cierre ?? '17:00') }}"
                    required
                    class="mt-1 block w-full rounded-lg border-surface-container-highest shadow-sm transition-all duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 @error('hora_cierre') border-red-400 focus:border-red-500 focus:ring-red-500 @enderror"
                >
                @error('hora_cierre')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @else
                    <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Debe ser posterior a la hora de apertura.</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <div class="flex items-start gap-3 rounded-xl border border-stone-200/80 bg-surface-container-lowest p-4">
        <input
            id="activo"
            type="checkbox"
            name="activo"
            value="1"
            {{ old('activo', isset($sitio) ? $sitio->activo : true) ? 'checked' : '' }}
            class="mt-0.5 h-4 w-4 rounded border-surface-container-highest text-primary focus:ring-primary/30"
        >
        <div>
            <label for="activo" class="text-sm font-semibold text-on-surface">Sitio activo</label>
            <p class="font-body-sm text-body-sm text-on-surface-variant">Los sitios inactivos se reportan como no operativos para los turistas.</p>
            @error('activo')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
        <a
            href="{{ route('sitios.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-surface-container-highest bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-on-surface shadow-sm hover:bg-stone-50 transition-colors"
        >
            Cancelar
        </a>
        <button
            type="submit"
            x-bind:disabled="enviando"
            x-bind:class="enviando ? 'opacity-70 cursor-not-allowed' : 'hover:bg-primary-container'"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
        >
            <svg x-show="enviando" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
            </svg>
            <span x-text="enviando ? 'Guardando...' : '{{ $etiquetaBoton ?? 'Registrar sitio' }}'"></span>
        </button>
    </div>
</form>
