{{--
    Barra de navegación inferior, solo en el celular (como las apps de los bancos):
    lo que más se usa queda a un toque y al alcance del pulgar. "Más" abre el menú completo.
--}}
@php
    $usuario = auth()->user();
    $accesos = [
        ['dashboard', 'dashboard', 'Inicio', 'inicio'],
        ['remisiones.index', 'remisiones.index', 'Remisiones', 'lista'],
        null,
        $usuario->can('admin')
            ? ['cartera.index', 'cartera.*', 'Cartera', 'cartera']
            : ['materiales.index', 'materiales.*', 'Materiales', 'capas'],
    ];
@endphp

<nav class="bnav noprint" aria-label="Accesos rápidos">
    @foreach ($accesos as $acceso)
        @if ($acceso === null)
            <a class="bnav-nueva" href="{{ route('remisiones.create') }}" aria-label="Nueva remisión">
                <span class="bnav-mas"><x-icono nombre="mas" class="h-7 w-7" stroke-width="1.9" /></span>
                <span>Nueva</span>
            </a>
        @else
            @php([$ruta, $patron, $texto, $icono] = $acceso)
            <a @class(['on' => request()->routeIs($patron)]) href="{{ route($ruta) }}" @if (request()->routeIs($patron)) aria-current="page" @endif>
                <x-icono :nombre="$icono" class="h-6 w-6" />
                <span>{{ $texto }}</span>
            </a>
        @endif
    @endforeach
    <button type="button" @click="menuAbierto = true" :aria-expanded="menuAbierto" aria-controls="menu-principal">
        <x-icono nombre="menu" class="h-6 w-6" />
        <span>Más</span>
    </button>
</nav>
