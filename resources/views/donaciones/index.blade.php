@use('App\Support\Formato')
@php
    $nombreMes = ucfirst($mes->locale('es')->translatedFormat('F \d\e Y'));
    $anterior = $mes->subMonthNoOverflow()->format('Y-m');
    $siguiente = $esMesActual ? null : $mes->addMonthNoOverflow()->format('Y-m');
    $colorBarra = $resumen->superado() ? 'var(--bad)' : ($resumen->porcentaje() >= 80 ? 'var(--orange)' : 'var(--ok)');
@endphp

<x-app-layout>
    <x-slot name="titulo">Donaciones</x-slot>

    <div x-data>
        <x-encabezado ceja="Donaciones" subtitulo="Material que se regala: no suma como venta. Aquí ves cuánto se ha donado en el mes frente al tope que fijes; si se pasa, al emitir una donación aparece el aviso.">
            Donaciones <em>y tope mensual</em>
            <x-slot name="acciones">
                <button type="button" class="btn pri" @click="$dispatch('open-modal', 'tope')">{{ $resumen->tieneTope() ? 'Cambiar tope' : 'Poner tope mensual' }}</button>
            </x-slot>
        </x-encabezado>

        <div class="mb-4 flex items-center justify-between gap-2">
            <a class="btn sm" href="{{ route('donaciones.index', ['mes' => $anterior]) }}" aria-label="Mes anterior">← Anterior</a>
            <h2 class="text-center text-lg font-semibold" style="color: var(--navy)">{{ $nombreMes }}</h2>
            @if ($siguiente)
                <a class="btn sm" href="{{ route('donaciones.index', ['mes' => $siguiente]) }}" aria-label="Mes siguiente">Siguiente →</a>
            @else
                <span class="btn sm invisible" aria-hidden="true">Siguiente →</span>
            @endif
        </div>

        @if ($resumen->superado())
            <div class="alerta-grande mb-5" role="alert">
                <h3>Se superó el tope de donaciones</h3>
                <p class="text-base">
                    En {{ mb_strtolower($nombreMes) }} se han donado <b>{{ Formato::dinero($resumen->donado) }}</b> y el tope es
                    <b>{{ Formato::dinero($resumen->tope) }}</b>: se pasó por <b>{{ Formato::dinero($resumen->exceso()) }}</b>. Avísale al dueño.
                </p>
            </div>
        @endif

        <div class="kpis mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-kpi etiqueta="Tope mensual" :valor="$resumen->tieneTope() ? Formato::dinero($resumen->tope) : 'Sin tope'" color="var(--navy)">
                {{ $resumen->tieneTope() ? 'Lo fija el administrador' : 'Ponle un tope para recibir el aviso' }}
            </x-kpi>
            <x-kpi etiqueta="Donado en el mes" :valor="Formato::dinero($resumen->donado)" color="var(--brown)">
                {{ $remisiones->count() }} remisión(es) de donación
            </x-kpi>
            @if ($resumen->tieneTope())
                <x-kpi :etiqueta="$resumen->superado() ? 'Se pasó por' : 'Disponible'" :valor="Formato::dinero($resumen->superado() ? $resumen->exceso() : $resumen->disponible())" :color="$resumen->superado() ? 'var(--bad)' : 'var(--ok)'">
                    {{ Formato::numero($resumen->porcentaje(), 1) }}% del tope usado
                </x-kpi>
            @endif
        </div>

        @if ($resumen->tieneTope())
            <div class="mb-6" role="img" aria-label="{{ Formato::numero($resumen->porcentaje(), 1) }}% del tope usado">
                <div class="h-3 overflow-hidden rounded-full" style="background: #e6e9f1">
                    <div class="h-full rounded-full" style="width: {{ min(100, $resumen->porcentaje()) }}%; background: {{ $colorBarra }}"></div>
                </div>
            </div>
        @endif

        <section class="card">
            <div class="hd"><h2>Remisiones de donación</h2><span class="muted text-xs">{{ $nombreMes }} · sin anuladas</span></div>
            <div class="tw">
                <table class="t t-movil">
                    <thead>
                        <tr>
                            <th>Remisión</th>
                            <th>Fecha</th>
                            <th>Recibe</th>
                            <th>Materiales</th>
                            <th>Vendedor</th>
                            <th class="num">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($remisiones as $remision)
                            @php($url = route('remisiones.show', $remision))
                            <tr class="lk" onclick="window.location='{{ $url }}'">
                                <td class="mono" data-label="Remisión"><a href="{{ $url }}" class="font-medium" style="color: var(--navy)">{{ $remision->numeroFormateado() }}</a> <x-tag-frente :frente="$remision->frente" /></td>
                                <td class="whitespace-nowrap" data-label="Fecha">{{ Formato::fechaCorta($remision->emitida_en) }} <span class="mono muted text-[12px]">{{ $remision->emitida_en->format('H:i') }}</span></td>
                                <td class="principal">{{ $remision->comprador->nombre }}</td>
                                <td data-label="Materiales">
                                    <span class="inline-flex flex-wrap justify-end gap-1 md:justify-start">
                                        @foreach ($remision->lineas as $linea)
                                            <span class="tag g">{{ $linea->material->nombre }} · {{ Formato::m3($linea->cantidad_m3) }} {{ $linea->material->simbolo() }}</span>
                                        @endforeach
                                    </span>
                                </td>
                                <td data-label="Vendedor">{{ explode(' ', $remision->vendedor->name)[0] }}</td>
                                <td class="num" data-label="Valor"><b>{{ Formato::dinero($remision->total) }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No hubo donaciones en {{ mb_strtolower($nombreMes) }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <x-modal name="tope" :show="$errors->tope->any()" maxWidth="lg" focusable>
            <form method="POST" action="{{ route('donaciones.tope') }}">
                @csrf
                @method('PUT')
                <div class="md-hd">
                    <div class="ey">Donaciones</div>
                    <h2>Tope mensual de donaciones</h2>
                </div>
                <div class="md-bd">
                    <x-alerta-grande titulo="Revisa este dato" :errores="$errors->tope->all()" />
                    <div class="field">
                        <label for="tope">Valor máximo a donar por mes (pesos)</label>
                        <input id="tope" name="tope" class="inp mono" inputmode="numeric" value="{{ old('tope', $resumen->tope) }}" placeholder="Ej. 10000000" autocomplete="off">
                    </div>
                    <p class="muted text-[14px]">
                        Cuando las donaciones del mes pasen de este valor, al emitir una nueva donación aparecerá un aviso. No bloquea la remisión.
                        Déjalo vacío para quitar el tope.
                    </p>
                </div>
                <div class="md-ft">
                    <button type="button" class="btn" @click="$dispatch('close-modal', 'tope')">Cancelar</button>
                    <button type="submit" class="btn pri">Guardar tope</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
