@use('App\Support\RangoFechas')
{{-- Selector del periodo. Variables: $rango (RangoFechas), $accion (URL de la página actual), $extra (otros filtros a conservar, opcional). --}}
@php($extra = array_filter($extra ?? [], fn ($valor) => $valor !== null && $valor !== ''))
<section class="card mb-5" x-data="{ fechas: false }">
    <div class="pd grid gap-4">
        <div class="pills">
            @foreach (RangoFechas::PRESETS as $clave => $texto)
                <a @class(['pill', 'on' => $rango->preset === (string) $clave]) href="{{ $accion }}?{{ http_build_query([...$extra, 'rango' => $clave]) }}">{{ $texto }}</a>
            @endforeach
        </div>

        <button type="button" class="btn sm solo-movil justify-self-start" @click="fechas = ! fechas" x-text="fechas ? 'Ocultar fechas' : 'Elegir otras fechas'">Elegir otras fechas</button>

        <form method="GET" action="{{ $accion }}" class="filtro-extra grid grid-cols-2 items-end gap-3 md:grid-cols-[1fr_1fr_auto]" :class="{ abierto: fechas }">
            @foreach ($extra as $nombre => $valor)
                <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
            @endforeach
            <div class="field">
                <label for="desde">Desde</label>
                <input id="desde" type="date" name="desde" class="inp" value="{{ $rango->desde->toDateString() }}" max="{{ today()->toDateString() }}">
            </div>
            <div class="field">
                <label for="hasta">Hasta</label>
                <input id="hasta" type="date" name="hasta" class="inp" value="{{ $rango->hasta->toDateString() }}" max="{{ today()->toDateString() }}">
            </div>
            <button type="submit" class="btn pri col-span-2 md:col-span-1">Ver estas fechas</button>
        </form>

        <p class="muted text-[13px]">Mostrando: <b style="color: var(--navy)">{{ $rango->descripcion() }}</b> ({{ $rango->dias() }} {{ $rango->dias() === 1 ? 'día' : 'días' }})</p>
    </div>
</section>
