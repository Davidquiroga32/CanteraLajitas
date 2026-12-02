@use('App\Support\Formato')
@php
    $cuentas = [
        ['titulo' => 'Deuda (compras a crédito)', 'filas' => $credito, 'vacio' => 'No tiene compras a crédito.', 'sumaTexto' => 'Debe más', 'restaTexto' => 'Abonó'],
        ['titulo' => 'Anticipos (saldo a favor)', 'filas' => $anticipos, 'vacio' => 'No ha dejado anticipos.', 'sumaTexto' => 'Entregó', 'restaTexto' => 'Usó o se devolvió'],
    ];
    $anterior = url()->previous();
    $origenes = [
        route('cartera.index') => 'Volver a cartera',
        route('compradores.index') => 'Volver a compradores',
        route('reportes.deudores') => 'Volver a clientes que deben',
        route('reportes.cliente', $comprador) => 'Volver al reporte del cliente',
    ];
    [$urlVolver, $textoVolver] = [route('cartera.index'), 'Volver a cartera'];
    foreach ($origenes as $url => $texto) {
        if ($anterior === $url || str_starts_with($anterior, $url.'?')) {
            [$urlVolver, $textoVolver] = [$anterior, $texto];
        }
    }
@endphp

<x-app-layout>
    <x-slot name="titulo">Cartera · {{ $comprador->nombre }}</x-slot>

    <a href="{{ $urlVolver }}" class="btn mb-4 w-fit">
        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
        {{ $textoVolver }}
    </a>

    <x-encabezado :ceja="'Cartera · '.$comprador->documentoCompleto()" :subtitulo="$comprador->ciudad">
        {{ $comprador->nombre }}
        <x-slot name="acciones">
            <a class="btn" href="{{ route('cartera.estado-excel', $comprador) }}">Estado de cuenta Excel</a>
            <a class="btn" href="{{ route('cartera.estado-pdf', $comprador) }}">Estado de cuenta PDF</a>
        </x-slot>
    </x-encabezado>

    <div class="kpis mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="kp" style="--c: var(--bad)">
            <div class="l">Debe</div>
            <div class="v" style="color: {{ $deuda > 0 ? 'var(--bad)' : 'var(--navy)' }}">{{ Formato::dinero($deuda) }}</div>
            <button type="button" class="btn pri mt-2 w-full sm:w-auto" x-data @click="$dispatch('open-modal', 'abono')" @disabled($deuda <= 0)>Registrar abono</button>
        </div>
        <div class="kp" style="--c: var(--ok)">
            <div class="l">Anticipo a favor</div>
            <div class="v" style="color: {{ $anticipo > 0 ? 'var(--ok)' : 'var(--navy)' }}">{{ Formato::dinero($anticipo) }}</div>
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" class="btn w-full sm:w-auto" x-data @click="$dispatch('open-modal', 'anticipo')">Registrar anticipo</button>
                @if ($anticipo > 0)
                    <button type="button" class="btn w-full sm:w-auto" style="color: var(--bad); border-color: var(--bad)" x-data @click="$dispatch('open-modal', 'devolucion')">Devolver anticipo</button>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-5">
        @foreach ($cuentas as $cuenta)
            <section class="card">
                <div class="hd"><h2>{{ $cuenta['titulo'] }}</h2><span class="muted text-xs">Lo más reciente primero</span></div>
                <div class="tw mt-3">
                    <table class="t t-movil">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Movimiento</th>
                                <th>Detalle</th>
                                <th class="num">{{ $cuenta['sumaTexto'] }}</th>
                                <th class="num">{{ $cuenta['restaTexto'] }}</th>
                                <th class="num">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cuenta['filas'] as $fila)
                                @php($m = $fila['movimiento'])
                                <tr>
                                    <td class="whitespace-nowrap" data-label="Fecha">{{ $m->registrado_en->format('d/m/Y') }}</td>
                                    <td class="principal">{{ $m->tipo->label() }}</td>
                                    <td data-label="Detalle">
                                        @if ($m->remision)
                                            <a class="mono underline" style="color: var(--navy)" href="{{ route('remisiones.show', $m->remision) }}">{{ $m->remision->referencia() }}</a>
                                        @endif
                                        {{ $m->medio_pago?->label() }}
                                        <span class="muted">{{ $m->nota }}</span>
                                    </td>
                                    <td class="num" data-label="{{ $cuenta['sumaTexto'] }}">{{ $m->valor > 0 ? Formato::dinero($m->valor) : '—' }}</td>
                                    <td class="num" data-label="{{ $cuenta['restaTexto'] }}">{{ $m->valor < 0 ? Formato::dinero(-$m->valor) : '—' }}</td>
                                    <td class="num" data-label="Saldo"><b>{{ Formato::dinero($fila['saldo']) }}</b></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="empty">{{ $cuenta['vacio'] }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>

    {{-- Registrar abono / anticipo --}}
    <x-modal-pago-cartera :comprador="$comprador" tipo="abono" :ayuda="'Debe actualmente '.Formato::dinero($deuda).'. El abono no puede ser mayor.'" />
    <x-modal-pago-cartera :comprador="$comprador" tipo="anticipo" ayuda='El dinero queda a favor del comprador y se descuenta cuando paga una remisión con "Anticipo".' />

    {{-- Devolver anticipo: primero los datos y después una confirmación con el resumen. --}}
    @if ($anticipo > 0 || $errors->devolucion->any())
        @php($conErrores = $errors->devolucion->any())
        <x-modal name="devolucion" :show="$conErrores" maxWidth="lg" focusable>
            <form method="POST" action="{{ route('cartera.devolucion', $comprador) }}"
                  x-data="{
                      paso: 'datos',
                      pesos: @js((int) preg_replace('/\D/', '', (string) ($conErrores ? old('valor') : $anticipo))),
                      medio: @js(old('medio_pago', 'transferencia')),
                      revisar() { if (this.pesos > 0 && this.pesos <= {{ $anticipo }}) { this.paso = 'confirmar' } else { this.paso = 'datos'; this.$refs.valor.focus() } },
                  }"
                  @close-modal.window="paso = 'datos'">
                @csrf
                <div class="md-hd">
                    <div class="ey" style="color: var(--bad)">{{ $comprador->nombre }}</div>
                    <h2 x-text="paso === 'datos' ? 'Devolver anticipo' : '¿Seguro que vas a devolver esta plata?'">Devolver anticipo</h2>
                </div>

                <div class="md-bd" x-show="paso === 'datos'">
                    <x-alerta-grande titulo="Revisa estos datos" :errores="$errors->devolucion->all()" />
                    <p class="aviso text-[14px]">Tiene <b>{{ Formato::dinero($anticipo) }}</b> a favor. Registra aquí la plata que la empresa le devuelve porque no la gastó. No puede ser más que el saldo a favor.</p>
                    <div class="field">
                        <label for="devolucion-valor">Valor a devolver (pesos)</label>
                        <input id="devolucion-valor" x-ref="valor" name="valor" class="inp mono text-lg" inputmode="numeric" autocomplete="off" required x-miles value="{{ $conErrores ? old('valor') : number_format($anticipo, 0, ',', '.') }}" @input="pesos = Number($el.value.replace(/\D/g, '')) || 0">
                        <p class="text-[13px]" style="color: var(--bad)" x-show="pesos > {{ $anticipo }}" x-cloak>No puede ser más de {{ Formato::dinero($anticipo) }}.</p>
                    </div>
                    <div class="field">
                        <span class="lbl">¿Cómo se le devuelve?</span>
                        <div class="seg">
                            <label><input type="radio" name="medio_pago" value="transferencia" x-model="medio"> Transferencia</label>
                            <label><input type="radio" name="medio_pago" value="efectivo" x-model="medio"> Efectivo</label>
                        </div>
                    </div>
                    <div class="f2">
                        <div class="field">
                            <label for="devolucion-fecha">Fecha</label>
                            <input id="devolucion-fecha" type="date" name="fecha" class="inp" max="{{ now()->format('Y-m-d') }}" value="{{ old('fecha', now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="field">
                            <label for="devolucion-nota">Nota (opcional)</label>
                            <input id="devolucion-nota" name="nota" class="inp" maxlength="255" value="{{ $conErrores ? old('nota') : '' }}" placeholder="Ej. Transferencia Bancolombia">
                        </div>
                    </div>
                </div>

                <div class="md-bd" x-show="paso === 'confirmar'" x-cloak>
                    <div class="alerta-grande">
                        <h3>Vas a devolver <span x-text="'$ ' + pesos.toLocaleString('es-CO')"></span></h3>
                        <ul>
                            <li>A <b>{{ $comprador->nombre }}</b>, <span x-text="medio === 'efectivo' ? 'en efectivo' : 'por transferencia'"></span>.</li>
                            <li>Su saldo a favor quedará en <b x-text="'$ ' + ({{ $anticipo }} - pesos).toLocaleString('es-CO')"></b>.</li>
                            <li>Queda registrado en su estado de cuenta y en Auditoría.</li>
                        </ul>
                    </div>
                </div>

                <div class="md-ft">
                    <template x-if="paso === 'datos'">
                        <div class="contents">
                            <button type="button" class="btn" @click="$dispatch('close-modal', 'devolucion')">Cancelar</button>
                            <button type="button" class="btn peligro" @click="revisar()">Devolver</button>
                        </div>
                    </template>
                    <template x-if="paso === 'confirmar'">
                        <div class="contents">
                            <button type="button" class="btn" @click="paso = 'datos'">No, revisar</button>
                            <button type="submit" class="btn peligro">Sí, devolver</button>
                        </div>
                    </template>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
