<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\AutenticacionServiceInterface;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AutenticacionController extends Controller
{
    public function __construct(
        private readonly AutenticacionServiceInterface $autenticacion,
    ) {}

    public function index(): View
    {
        return view('auth.login');
    }

    public function registrarVista(): View
    {
        return view('auth.register');
    }

    public function autenticar(LoginRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $autenticado = $this->autenticacion->intentar(
            (string) $datos['email'],
            (string) $datos['password'],
            (bool) ($datos['remember'] ?? false),
        );

        if (! $autenticado) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Credenciales incorrectas. Verifica tu correo y contraseña.']);
        }

        $request->session()->regenerate();

        return redirect()->intended($this->rutaPorRol($this->autenticacion->usuarioAutenticado()));
    }

    public function registrar(RegisterRequest $request): RedirectResponse
    {
        $usuario = $this->autenticacion->registrar($request->validated());

        $this->autenticacion->iniciarSesion($usuario);
        $request->session()->regenerate();

        return redirect()
            ->intended($this->rutaPorRol($usuario))
            ->with('exito', 'Tu cuenta turista fue creada correctamente.');
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        $this->autenticacion->cerrarSesion();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('exito', 'Cerraste sesión correctamente.');
    }

    private function rutaPorRol(?User $usuario): string
    {
        return $usuario?->esAdmin()
            ? route('sitios.index')
            : route('sitios.disponibilidad.index');
    }
}
