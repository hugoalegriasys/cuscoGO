<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SitioAdminRequest;
use App\Models\Sitio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Panel administrativo del flujo unificado (/admin/sitios).
 *
 * Gestiona el mismo catálogo que consume el mapa y la ficha: alta, edición,
 * activación/desactivación y subida de imágenes. Se protege con auth + admin
 * en la capa de rutas; este controlador asume que esa comprobación ya pasó.
 */
final class SitioAdminController extends Controller
{
    public function index(): View
    {
        $sitios = Sitio::query()->orderBy('nombre')->paginate(15);

        return view('admin.sitios.index', ['sitios' => $sitios]);
    }

    /**
     * Formulario de alta con valores iniciales coherentes con la ficha.
     */
    public function create(): View
    {
        return view('admin.sitios.form', [
            'sitio' => new Sitio(['activo' => true, 'capacidad' => 100]),
            'accion' => route('admin.sitios.store'),
            'metodo' => 'POST',
            'titulo' => 'Registrar sitio',
        ]);
    }

    public function store(SitioAdminRequest $request): RedirectResponse
    {
        $sitio = Sitio::query()->create($this->datosValidados($request));
        $this->guardarImagen($request, $sitio);

        return redirect()
            ->route('admin.sitios.edit', $sitio)
            ->with('estado', 'Sitio registrado correctamente.');
    }

    /**
     * El nombre del parámetro coincide con {sitioAdmin} de la ruta para que
     * Laravel resuelva el modelo con el binding global de sitios.
     */
    public function edit(Sitio $sitioAdmin): View
    {
        return view('admin.sitios.form', [
            'sitio' => $sitioAdmin,
            'accion' => route('admin.sitios.update', $sitioAdmin),
            'metodo' => 'PUT',
            'titulo' => 'Editar '.$sitioAdmin->nombre,
        ]);
    }

    public function update(SitioAdminRequest $request, Sitio $sitioAdmin): RedirectResponse
    {
        $sitioAdmin->fill($this->datosValidados($request))->save();
        $this->guardarImagen($request, $sitioAdmin);

        return redirect()
            ->route('admin.sitios.edit', $sitioAdmin)
            ->with('estado', 'Cambios guardados correctamente.');
    }

    /**
     * Activa o desactiva un sitio sin borrar su histórico de telemetría.
     */
    public function estado(Request $request, Sitio $sitioAdmin): RedirectResponse
    {
        $datos = $request->validate(['activo' => ['required', 'boolean']]);
        $sitioAdmin->forceFill(['activo' => (bool) $datos['activo']])->save();

        return back()->with(
            'estado',
            $sitioAdmin->activo ? 'Sitio activado en el mapa.' : 'Sitio desactivado del mapa.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidados(SitioAdminRequest $request): array
    {
        $datos = $request->validated();
        unset($datos['imagen']);

        /*
         * El checkbox no envía valor cuando está destildado: normalizamos a
         * false para que la desactivación sea persistente, no ambigua.
         */
        $datos['activo'] = (bool) ($datos['activo'] ?? false);

        return $datos;
    }

    /**
     * Guarda la fotografía en public/images/sitios (no en storage) porque el
     * catálogo de imágenes existente ya sirve desde public/images.
     */
    private function guardarImagen(SitioAdminRequest $request, Sitio $sitio): void
    {
        if (! $request->hasFile('imagen')) {
            return;
        }

        $archivo = $request->file('imagen');
        $nombre = Str::slug((string) $sitio->nombre).'-'.$sitio->id.'.'.$archivo->getClientOriginalExtension();
        $destino = public_path('images/sitios');

        File::ensureDirectoryExists($destino);
        $archivo->move($destino, $nombre);

        $sitio->forceFill(['imagen' => $nombre])->save();
    }
}
