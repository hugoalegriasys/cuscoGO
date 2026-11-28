<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Único controlador GET para /sitios/{sitio}.
 *
 * Laravel agrupa las rutas por método + URI, así que no pueden coexistir dos
 * GET con la misma forma: el resource histórico de CUS-03 y la nueva ficha por
 * slug. Este despachador conserva el nombre `sitios.show` y decide en runtime:
 * ids numéricos siguen abriendo el catálogo patrimonial; slugs abren la ficha
 * integral del flujo unificado.
 */
final class SitioShowController extends Controller
{
    public function __construct(
        private readonly SitioPatrimonialController $catalogo,
        private readonly SitioDetalleController $ficha,
    ) {}

    /**
     * Enruta la petición al controlador correspondiente según el modelo resuelto.
     */
    public function __invoke(Request $request, Sitio|SitioPatrimonial $sitio): View|RedirectResponse
    {
        if ($sitio instanceof SitioPatrimonial) {
            return $this->catalogoPatrimonial($request, $sitio);
        }

        return $this->ficha->show($sitio);
    }

    /**
     * Reproduce auth + role:admin del resource original sin proteger los slugs.
     */
    private function catalogoPatrimonial(Request $request, SitioPatrimonial $sitio): View|RedirectResponse
    {
        if (Auth::guest()) {
            return redirect()->guest(route('login'));
        }

        if (! Auth::user()?->esAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Acceso denegado.');
        }

        return $this->catalogo->show($request, $sitio);
    }
}
