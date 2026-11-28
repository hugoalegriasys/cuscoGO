<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Sitio;
use Illuminate\View\View;

/**
 * Controlador de la pantalla /aforo (CUS-01).
 *
 * Solo prepara el listado del selector; el cálculo del nivel se hace en la API.
 */
class AforoVistaController extends Controller
{
    public function index(): View
    {
        // Los sitios inactivos no se ofrecen y solo traemos los campos que usa el select.
        $sitios = Sitio::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'slug', 'nombre']);

        // compact() crea la variable $sitios que consume resources/views/aforo/index.blade.php.
        return view('aforo.index', compact('sitios'));
    }
}
