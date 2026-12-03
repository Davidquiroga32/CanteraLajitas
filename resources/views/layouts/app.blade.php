<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ config('app.name', 'Cantera Lajitas') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
        @include('layouts.partials.app-instalable')

        @include('layouts.partials.fuentes')

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{--
            Precarga: al dejar el mouse sobre un enlace (o al tocarlo en el celular) Chrome
            pide esa página de una vez, y al soltar aparece al instante. Solo páginas de
            consulta: nunca descargas (se anotan en Auditoría), impresión ni cerrar sesión.
            Es "prefetch" y no "prerender" para que no cambie la página anterior guardada
            en la sesión (los botones "Volver" dependen de ella).
        --}}
        <script type="speculationrules">
            {
                "prefetch": [{
                    "where": {
                        "and": [
                            { "href_matches": "/*" },
                            { "not": { "href_matches": ["/logout", "/*exportar*", "/*excel*", "/*pdf*", "/*imprimir*", "/*estado-cuenta*"] } },
                            { "not": { "selector_matches": "[data-sin-precarga], [download], [target]" } }
                        ]
                    },
                    "eagerness": "moderate"
                }]
            }
        </script>
    </head>
    @php($conBarraInferior = ! request()->routeIs('remisiones.create'))
    <body x-data="{ menuAbierto: false }" x-effect="document.documentElement.style.overflow = menuAbierto ? 'hidden' : ''" @class(['con-bnav' => $conBarraInferior])>
        {{-- Barra superior del celular: logo, nombre de la página y menú. --}}
        <header class="mtop noprint">
            <a href="{{ route('dashboard') }}" class="mtop-logo" aria-label="Cantera Lajitas — Inicio">
                <img src="{{ asset('images/logo-cantera-lajitas.png') }}" alt="Cantera Lajitas SAS" width="44" height="41">
            </a>
            <span class="mtop-titulo">{{ $titulo ?? 'Cantera Lajitas' }}</span>
            <button type="button" class="mtop-menu" @click="menuAbierto = true" :aria-expanded="menuAbierto" aria-controls="menu-principal" aria-label="Abrir menú">
                <x-icono nombre="menu" class="h-6 w-6" />
            </button>
        </header>

        <div class="app">
            @include('layouts.sidebar')

            <div class="ct">
                <main class="pg">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @if ($conBarraInferior)
            @include('layouts.partials.barra-inferior')
        @endif

        @if (session('ok'))
            <div class="toast noprint" role="status" x-data="{ visible: true }" x-show="visible" x-init="setTimeout(() => visible = false, 3500)" x-transition>
                {{ session('ok') }}
            </div>
        @endif
    </body>
</html>
