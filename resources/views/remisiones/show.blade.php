@use('App\Support\Formato')
@php
    $recienEmitida = session('emitida');
    $anterior = url()->previous();
    $urlHistorial = str_starts_with($anterior, route('remisiones.index').'?') ? $anterior : route('remisiones.index');
@endphp

<x-app-layout>
    <x-slot name="titulo">Remisión {{ $remision->referencia() }}</x-slot>

    @include('remisiones.partials.estilos-documento')

    <a href="{{ $urlHistorial }}" class="btn mb-4 w-fit">
        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
        Volver a remisiones
    </a>

    @if ($recienEmitida)
        <section class="card mb-6">
            <div class="pd text-center">
                <div class="mx-auto mb-3 grid h-16 w-16 place-items-center rounded-full" style="background: var(--ok)">
                    <svg viewBox="0 0 24 24" class="h-9 w-9" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                </div>
                <h1 style="font-size: 2rem">¡Remisión generada!</h1>
                <p class="sub mx-auto">
                    Remisión <b class="mono" style="color: var(--navy)">{{ $remision->numeroFormateado() }}</b> de <b>{{ $remision->frente?->nombre }}</b> por
                    <b style="color: var(--navy)">{{ Formato::dinero($remision->total) }}</b> quedó registrada.
                    Ahora imprímela: salen <b>{{ (int) $config['remision_copias'] }} copias</b> (una para ti y dos para el cliente) para firmarlas.
                </p>
            </div>
        </section>
    @else
        <x-encabezado ceja="Remisión" :subtitulo="$remision->comprador->nombre.' · '.Formato::fecha($remision->emitida_en)">
            N° <em>{{ $remision->numeroFormateado() }}</em>
            <x-tag-frente class="align-middle text-sm" :frente="$remision->frente" />
        </x-encabezado>
    @endif

    @if ($remision->estaAnulada())
        <div class="alerta-grande mb-6" role="status">
            <h3>Remisión anulada</h3>
            <p class="text-base">
                Anulada el {{ $remision->anulada_en->format('d/m/Y h:i a') }} por {{ $remision->anuladaPor?->name ?? '—' }}.
                Motivo: <b>{{ $remision->motivo_anulacion }}</b>
            </p>
        </div>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-3 sm:flex sm:flex-wrap">
        <a class="btn acento grande col-span-2" href="{{ route('remisiones.imprimir', [$remision, 'auto' => 1]) }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6" /><rect x="3" y="9" width="18" height="8" rx="2" /><path d="M6 14h12v7H6z" /></svg>
            Imprimir {{ (int) $config['remision_copias'] }} copias
        </a>
        <a class="btn grande" href="{{ route('remisiones.pdf', $remision) }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="M7 10l5 5 5-5" /><path d="M4 19h16" /></svg>
            Descargar PDF
        </a>
        <a class="btn pri grande solo-escritorio" href="{{ route('remisiones.create') }}">+ Nueva remisión</a>
        @can('anular', $remision)
            <button type="button" class="btn grande" style="color: var(--bad); border-color: var(--bad)" x-data @click="$dispatch('open-modal', 'anular')">Anular remisión</button>
        @endcan
    </div>

    @if (! $remision->estaAnulada() && ! auth()->user()->can('anular', $remision))
        <p class="muted -mt-3 mb-6 text-[13.5px]">¿Quedó algo mal? Ya pasó el día en que se emitió: pídele al administrador que la anule.</p>
    @endif

    @can('anular', $remision)
        <x-modal name="anular" :show="$errors->anular->any()" maxWidth="lg" focusable>
            <form method="POST" action="{{ route('remisiones.anular', $remision) }}">
                @csrf
                <div class="md-hd">
                    <div class="ey" style="color: var(--bad)">Anular remisión {{ $remision->referencia() }}</div>
                    <h2>¿Seguro que quieres anularla?</h2>
                </div>
                <div class="md-bd">
                    <x-alerta-grande titulo="Revisa esto" :errores="$errors->anular->all()" />
                    <p class="text-[14px]">
                        Se devolverán <b>{{ $remision->lineas->map(fn ($l) => Formato::m3($l->cantidad_m3).' '.$l->material->simbolo().' de '.$l->material->nombre)->implode(', ') }}</b> al stock del patio
                        @if (in_array($remision->forma_pago, [\App\Enums\FormaPago::Credito, \App\Enums\FormaPago::Anticipo], true))
                            y se reversará su efecto en la cartera de <b>{{ $remision->comprador->nombre }}</b>
                        @endif.
                        La remisión no se borra: queda marcada como <b>ANULADA</b>.
                    </p>
                    <div class="field">
                        <label for="motivo">Motivo de la anulación</label>
                        <input id="motivo" name="motivo" class="inp" value="{{ old('motivo') }}" required minlength="5" maxlength="255" placeholder="Ej. Se digitó mal la cantidad">
                    </div>
                </div>
                <div class="md-ft">
                    <button type="button" class="btn" @click="$dispatch('close-modal', 'anular')">Cancelar</button>
                    <button type="submit" class="btn peligro">Sí, anular</button>
                </div>
            </form>
        </x-modal>
    @endcan

    <section class="card">
        <div class="hd">
            <h2>Así queda la remisión</h2>
            <x-tag-pago :forma="$remision->forma_pago" />
        </div>
        <div class="pd">
            <div class="rm-fluido mx-auto w-full bg-white shadow-sm" style="max-width: 74mm; border: 1px solid var(--line)">
                @include('remisiones.partials.documento', ['copia' => null, 'paraPdf' => false])
            </div>
        </div>
    </section>
</x-app-layout>
