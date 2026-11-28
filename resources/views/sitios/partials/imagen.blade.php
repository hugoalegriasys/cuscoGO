{{--
    Imagen representativa de un sitio patrimonial (CUS-03).

    Recibe:
      - $sitio : App\Models\SitioPatrimonial
      - $clase : string (opcional, alto del contenedor; por defecto h-36)

    Given: cada sitio del catálogo puede tener una fotografía propia en public/images.
    When: se renderiza la tarjeta del sitio en el listado o en su detalle.
    Then: se muestra la imagen correspondiente; si no existe o falla, se conserva
          un degradado institucional con el ícono del sitio como respaldo elegante.
--}}
@php
    $archivoImagen = config('sitios_imagenes.imagenes')[\Illuminate\Support\Str::slug($sitio->nombre)] ?? null;
@endphp

<div class="relative h-36 w-full overflow-hidden bg-gradient-to-br from-primary via-primary-container to-surface-container sm:h-40 {{ $clase ?? '' }}">
    @if ($archivoImagen)
        <img
            src="{{ asset('images/' . $archivoImagen) }}"
            alt="Vista del sitio patrimonial {{ $sitio->nombre }}"
            class="absolute inset-0 h-full w-full object-cover"
            loading="lazy"
            decoding="async"
            onerror="this.style.display='none'"
        >
    @endif

    <div class="absolute inset-0 bg-gradient-to-t from-primary/70 via-primary/10 to-transparent mix-blend-multiply"></div>

    <span class="absolute bottom-3 left-4 inline-flex items-center gap-1.5 rounded-full bg-surface/85 px-3 py-1 font-label-sm text-label-sm uppercase tracking-widest text-primary shadow-sm backdrop-blur-sm">
        <span class="material-symbols-outlined text-[14px]">place</span>
        {{ $sitio->nombre }}
    </span>

    @if (! $archivoImagen)
        <div class="absolute inset-0 flex items-center justify-center text-primary-fixed/70">
            <span class="material-symbols-outlined text-[42px]">account_balance</span>
        </div>
    @endif
</div>
