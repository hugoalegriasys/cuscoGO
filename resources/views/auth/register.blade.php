{{-- Registro público: siempre crea turistas; el rol admin solo se asigna por seeder. --}}
@extends('layouts.app')

@section('titulo', 'Crear cuenta · cuscoGO')

@section('contenido')
    <section class="mx-auto max-w-lg" data-cy="register-page">
        <div class="rounded-2xl border border-surface-container-highest bg-surface-container-low p-8 shadow-sm">
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary">Nueva cuenta</p>
            <h1 class="mt-2 font-headline-md text-headline-md text-primary">Regístrate como turista</h1>
            <p class="mt-2 font-body-sm text-body-sm text-on-surface-variant">
               Las cuentas nuevas siempre se crean con el rol <strong>turista</strong>. No puedes seleccionar otro rol desde este formulario.
            </p>

            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-[#F0C2AE] bg-[#FDF1EC] px-4 py-3 font-body-sm text-body-sm text-[#8C2F12]"
                     role="alert" data-cy="register-error">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5" data-cy="register-form">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Nombre completo
                    </label>
                    <input id="name" name="name" type="text" required autofocus autocomplete="name"
                           value="{{ old('name') }}"
                           class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                           data-cy="register-name">
                </div>

                <div>
                    <label for="email" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Correo electrónico
                    </label>
                    <input id="email" name="email" type="email" required autocomplete="email"
                           value="{{ old('email') }}"
                           class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                           data-cy="register-email">
                </div>

                <div x-data="{ visible: false }">
                    <label for="password" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input id="password" name="password" :type="visible ? 'text' : 'password'" required
                               autocomplete="new-password"
                               class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 pr-12 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                               data-cy="register-password">
                        <button type="button" x-on:click="visible = ! visible"
                                class="absolute inset-y-0 right-0 px-3 font-label-sm text-label-sm text-on-surface-variant transition hover:text-primary"
                                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                            <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                        </button>
                    </div>
                    <p class="mt-1.5 font-body-sm text-body-sm text-on-surface-variant">Mínimo 8 caracteres.</p>
                </div>

                <div x-data="{ visible: false }">
                    <label for="password_confirmation" class="mb-1.5 block font-label-md text-label-md font-medium text-on-surface">
                        Confirmar contraseña
                    </label>
                    <div class="relative">
                        <input id="password_confirmation" name="password_confirmation"
                               :type="visible ? 'text' : 'password'" required autocomplete="new-password"
                               class="w-full rounded-xl border border-surface-container-highest bg-surface px-4 py-3 pr-12 font-body-md text-body-md text-on-surface outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                               data-cy="register-password-confirmation">
                        <button type="button" x-on:click="visible = ! visible"
                                class="absolute inset-y-0 right-0 px-3 font-label-sm text-label-sm text-on-surface-variant transition hover:text-primary"
                                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                            <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-primary px-4 py-3 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition hover:bg-primary-container"
                        data-cy="register-submit">
                    Crear cuenta turista
                </button>
            </form>

            <p class="mt-6 text-center font-body-sm text-body-sm text-on-surface-variant">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}" class="font-medium text-primary underline underline-offset-4"
                   data-cy="register-login-link">Inicia sesión</a>
            </p>
        </div>
    </section>
@endsection
