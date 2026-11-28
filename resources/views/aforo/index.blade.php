{{-- CUS-01: extendemos el layout de main y respetamos los nombres de sus secciones. --}}
@extends('layouts.app')

@section('titulo', 'Consulta de aforo en tiempo real · cuscoGO')

@section('contenido')
<style>
    /* Identidad cuscoGO: fondo #FAF6F0, verde bosque #0F3D2E y Newsreader/Manrope. */
    .aforo-page {
        --aforo-bg: #FAF6F0;
        --aforo-green: #0F3D2E;
        --aforo-accent: #C89B5A;
        --aforo-ink: #2F3A35;
        background-color: var(--aforo-bg);
        color: var(--aforo-green);
        font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
        border: 1px solid rgba(15, 61, 46, 0.12);
        border-radius: 1.5rem;
        padding: clamp(1.5rem, 4vw, 3rem);
        box-shadow: 0 24px 60px rgba(15, 61, 46, 0.08);
    }

    /* hidden debe prevalecer aunque Tailwind asigne display al contenedor. */
    .aforo-page [hidden] {
        display: none !important;
    }

    .aforo-page h1,
    .aforo-page h2,
    .aforo-page .aforo-badge {
        font-family: 'Newsreader', ui-serif, Georgia, serif;
    }

    .aforo-eyebrow {
        color: var(--aforo-accent);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.18em;
        text-transform: uppercase;
    }

    .aforo-encabezado h1 {
        font-size: clamp(2rem, 5vw, 3.25rem);
        font-weight: 500;
        letter-spacing: -0.02em;
        line-height: 1.1;
        margin-top: 0.5rem;
    }

    .aforo-encabezado p:last-child {
        color: var(--aforo-ink);
        margin-top: 0.75rem;
        max-width: 44rem;
    }

    .aforo-formulario {
        border-top: 1px solid rgba(15, 61, 46, 0.12);
        margin-top: 2rem;
        padding-top: 2rem;
    }

    .aforo-formulario label {
        display: block;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
    }

    .aforo-controles {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .aforo-controles select {
        background-color: #FFFFFF;
        border: 1px solid rgba(15, 61, 46, 0.25);
        border-radius: 0.75rem;
        color: var(--aforo-green);
        flex: 1 1 18rem;
        font: inherit;
        padding: 0.75rem 1rem;
    }

    .aforo-controles select:focus {
        border-color: var(--aforo-green);
        outline: 2px solid rgba(15, 61, 46, 0.2);
        outline-offset: 2px;
    }

    .aforo-controles button {
        background-color: var(--aforo-green);
        border: 0;
        border-radius: 0.75rem;
        color: #FFFFFF;
        cursor: pointer;
        font: inherit;
        font-weight: 700;
        padding: 0.75rem 1.5rem;
        transition: background-color 150ms ease, transform 150ms ease;
    }

    .aforo-controles button:hover {
        background-color: #1B5541;
        transform: translateY(-1px);
    }

    .aforo-estado {
        color: var(--aforo-ink);
        font-size: 0.9375rem;
        margin-top: 1.25rem;
    }

    .aforo-resultado {
        background-color: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(15, 61, 46, 0.12);
        border-radius: 1rem;
        margin-top: 1rem;
        padding: 1.5rem;
    }

    .aforo-resultado-label {
        color: var(--aforo-ink);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .aforo-badge {
        display: inline-block;
        font-size: 2.25rem;
        margin-top: 0.5rem;
    }

    .aforo-badge[data-nivel='Bajo'] {
        color: #2F7D5B;
    }

    .aforo-badge[data-nivel='Moderado'] {
        color: #B26B1F;
    }

    .aforo-badge[data-nivel='Alto'] {
        color: #A33B2A;
    }

    .aforo-detalle {
        color: var(--aforo-ink);
        margin-top: 0.5rem;
    }
</style>

{{-- Tarjeta principal: estilos en línea para no modificar resources/css/app.css de main. --}}
<section class="aforo-page mx-auto max-w-4xl">
    <header class="aforo-encabezado">
        <p class="aforo-eyebrow">CUS-01 · Monitoreo en tiempo real</p>
        <h1>Consulta de aforo en tiempo real</h1>
        <p>Elige un sitio turístico del Cusco para conocer su nivel de ocupación antes de visitarlo.</p>
    </header>

    <form class="aforo-formulario" data-cy="aforo-form" novalidate>
        <label for="aforo-sitio">Sitio turístico</label>
        <div class="aforo-controles">
            {{-- El value es el slug porque la API espera /api/sitios/{slug}/aforo. --}}
            <select id="aforo-sitio" name="sitio" data-cy="aforo-sitio-select">
                <option value="">Selecciona un sitio</option>
                @foreach ($sitios as $sitio)
                    <option value="{{ $sitio->slug }}">{{ $sitio->nombre }}</option>
                @endforeach
            </select>
            <button type="submit" data-cy="aforo-consultar-btn">Consultar aforo</button>
        </div>
    </form>

    {{-- aria-live anuncia la validación y el resultado sin recargar la página. --}}
    <p class="aforo-estado" data-cy="aforo-estado" aria-live="polite">Selecciona un sitio para consultar el aforo.</p>

    {{-- Oculto hasta que fetch responda 200; [hidden] se fuerza en el CSS. --}}
    <div class="aforo-resultado" data-cy="aforo-resultado" hidden>
        <p class="aforo-resultado-label">Nivel de aforo actual</p>
        <p class="aforo-badge" data-cy="aforo-nivel"></p>
        <p class="aforo-detalle" data-cy="aforo-detalle"></p>
    </div>
</section>

<script>
    (() => {
        // Tomamos los nodos por data-cy: el mismo contrato que consumen PHPUnit y Cypress.
        const form = document.querySelector('[data-cy="aforo-form"]');
        const select = document.querySelector('[data-cy="aforo-sitio-select"]');
        const estado = document.querySelector('[data-cy="aforo-estado"]');
        const resultado = document.querySelector('[data-cy="aforo-resultado"]');
        const nivel = document.querySelector('[data-cy="aforo-nivel"]');
        const detalle = document.querySelector('[data-cy="aforo-detalle"]');
        const mensajeSinSitio = 'Selecciona un sitio para consultar el aforo.';

        form.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            resultado.hidden = true;
            nivel.textContent = '';
            detalle.textContent = '';

            const slug = select.value;

            // Sin sitio seleccionado no se llama a la API; mostramos el mensaje acordado.
            if (!slug) {
                estado.textContent = mensajeSinSitio;
                return;
            }

            estado.textContent = 'Consultando aforo...';

            try {
                // fetch usa el slug del selector; el servidor responde 200, 422 o 503.
                const respuesta = await fetch(`/api/sitios/${slug}/aforo`, {
                    headers: { Accept: 'application/json' },
                });
                const datos = await respuesta.json();

                if (!respuesta.ok) {
                    estado.textContent = datos.mensaje || 'No se pudo consultar el aforo.';
                    return;
                }

                // textContent evita inyectar HTML que venga en la respuesta JSON.
                nivel.textContent = datos.nivel_aforo;
                nivel.dataset.nivel = datos.nivel_aforo;
                detalle.textContent = `Sitio consultado: ${select.options[select.selectedIndex].text}`;
                estado.textContent = 'Consulta realizada correctamente.';
                resultado.hidden = false;
            } catch (error) {
                estado.textContent = 'Sensor no disponible.';
            }
        });
    })();
</script>
@endsection
