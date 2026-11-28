{{-- Login del flujo unificado: comparte el layout y conserva los data-cy de Cypress. --}}
@extends('layouts.app')

@section('titulo', 'Iniciar sesión · cuscoGO')

@section('contenido')
    <section class="mx-auto max-w-md" data-cy="login-page">
        <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-8 shadow-sm">
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary">Acceso a cuscoGO</p>
            <h1 class="mt-2 font-headline-md text-headline-md text-primary">Inicia sesión</h1>
            <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
                Ingresa con tu cuenta turista o con tu cuenta administradora.
            </p>

            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-[#F0C2AE] bg-[#FDF1EC] px-4 py-3 font-body-sm text-body-sm text-[#8C2F12]"
                     role="alert" data-cy="login-error">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" data-cy="login-form">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Correo electrónico
                    </label>
                    <input id="email" name="email" type="email" required autofocus autocomplete="email"
                           value="{{ old('email') }}"
                           class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                           data-cy="login-email">
                </div>

                <div x-data="{ visible: false }">
                    <label for="password" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input id="password" name="password" :type="visible ? 'text' : 'password'" required
                               autocomplete="current-password"
                               class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 pr-12 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                               data-cy="login-password">
                        <button type="button" x-on:click="visible = ! visible"
                                class="absolute inset-y-0 right-0 px-3 font-label-sm text-label-sm text-on-surface-variant transition hover:text-primary"
                                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                            <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 font-body-sm text-body-sm text-on-surface-variant">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                           class="h-4 w-4 rounded border-surface-container-highest text-primary focus:ring-primary/30"
                           data-cy="login-remember">
                    Recordar mi sesión
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-primary px-4 py-3 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition hover:bg-primary-container"
                        data-cy="login-submit">
                    Iniciar sesión
                </button>
            </form>

            <p class="mt-6 text-center font-body-sm text-body-sm text-on-surface-variant">
                ¿Aún no tienes cuenta?
                <a href="{{ route('register') }}" class="font-medium text-primary underline underline-offset-4"
                   data-cy="login-register-link">Regístrate como turista</a>
            </p>
        </div>
    </section>
@endsection
