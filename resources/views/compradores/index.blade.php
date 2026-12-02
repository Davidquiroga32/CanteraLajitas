@use('App\Support\Formato')
@use('App\Enums\TipoDocumento')
@php
    $esAdmin = auth()->user()->can('admin');
    $vacio = ['id' => null, 'nombre' => '', 'tipo_documento' => 'NIT', 'documento' => '', 'ciudad' => 'San José del Guaviare', 'impuestos' => 'no', 'retefuente' => false, 'reteica' => false];
    $formulario = $errors->comprador->any()
        ? ['id' => old('_editando') ? (int) old('_editando') : null, 'nombre' => old('nombre'), 'tipo_documento' => old('tipo_documento', 'NIT'), 'documento' => old('documento'), 'ciudad' => old('ciudad'), 'impuestos' => old('impuestos', 'no'), 'retefuente' => (bool) old('retefuente'), 'reteica' => (bool) old('reteica')]
        : $vacio;
    $urlLista = route('compradores.index', request()->except('ver'));
    $retenciones = \App\Support\Retenciones::vigentes();
@endphp

<x-app-layout>
    <x-slot name="titulo">Compradores</x-slot>

    <div x-data="{
            form: @js($formulario),
            nuevo() { this.form = @js($vacio); this.$dispatch('open-modal', 'comprador') },
            editar(c) { this.form = { ...c }; this.$dispatch('close-panel'); this.$dispatch('open-modal', 'comprador') },
        }">
        @if ($verEliminados)
            <x-encabezado ceja="Directorio" subtitulo="Compradores que se quitaron de la lista. Sus remisiones y pagos siguen mostrando su nombre; si vuelve a comprar, restáuralo.">
                Compradores <em>eliminados</em>
                <x-slot name="acciones">
                    <a class="btn" href="{{ route('compradores.index') }}">← Volver a compradores</a>
                </x-slot>
            </x-encabezado>
        @else
            <x-encabezado ceja="Directorio" subtitulo="Empresas y personas a las que se les ha vendido. Sus datos se reutilizan al hacer una remisión.">
                Compradores
                <x-slot name="acciones">
                    <button type="button" class="btn pri" @click="nuevo()">+ Nuevo comprador</button>
                </x-slot>
            </x-encabezado>
        @endif

        <x-alerta-grande class="mb-5" titulo="No se pudo eliminar" :errores="$errors->eliminar->all()" />

        <section class="card">
            <form method="GET" action="{{ route('compradores.index') }}" class="flex flex-wrap items-end gap-3 border-b px-[22px] py-[18px]" style="border-color: var(--line)" x-data="filtroEnVivo" role="search">
                @if ($verEliminados)<input type="hidden" name="eliminados" value="1">@endif
                <div class="field min-w-[240px] flex-1">
                    <label for="q">Buscar</label>
                    <input id="q" type="search" name="q" class="inp" value="{{ $busqueda }}" placeholder="Escribe un nombre, documento o municipio…" autocomplete="off">
                </div>
            </form>

            <div data-vivo="lista">
            <div class="tw">
                <table class="t t-movil">
                    <thead>
                        <tr>
                            <th>Comprador</th>
                            <th>Documento</th>
                            <th>Municipio</th>
                            <th class="num">Compras</th>
                            <th class="num">Total comprado</th>
                            <th class="num">Cartera</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($compradores as $comprador)
                            @php($url = route('compradores.index', [...request()->except('ver'), 'ver' => $comprador->id]))
                            <tr @class(['lk' => ! $verEliminados]) @unless ($verEliminados) onclick="window.location='{{ $url }}'" @endunless>
                                <td class="principal">
                                    @if ($verEliminados)
                                        <span class="font-medium">{{ $comprador->nombre }}</span>
                                    @else
                                        <a href="{{ $url }}" class="font-medium" style="color: var(--navy)">{{ $comprador->nombre }}</a>
                                    @endif
                                    <div><span @class(['tag mt-1', 'g' => $comprador->tipo_documento === TipoDocumento::CC])>{{ $comprador->tipo_documento->tipoComprador() }}</span></div>
                                </td>
                                <td class="mono whitespace-nowrap text-[13px]" data-label="Documento">{{ $comprador->documentoCompleto() }}</td>
                                <td data-label="Municipio">{{ $comprador->ciudad ?? '—' }}</td>
                                <td class="num" data-label="Compras">{{ $comprador->compras }}</td>
                                <td class="num" data-label="Total comprado">{{ Formato::dinero($comprador->total_comprado) }}</td>
                                <td class="num" data-label="Cartera">
                                    @if ((int) $comprador->saldo_credito > 0)
                                        <span class="tag c">Debe {{ Formato::dinero($comprador->saldo_credito) }}</span>
                                    @elseif ((int) $comprador->saldo_anticipo > 0)
                                        <span class="tag v">A favor {{ Formato::dinero($comprador->saldo_anticipo) }}</span>
                                    @else
                                        <span class="muted">Al día</span>
                                    @endif
                                    @if ($verEliminados)
                                        <form method="POST" action="{{ route('compradores.restaurar', $comprador) }}" class="mt-2">
                                            @csrf
                                            <button type="submit" class="btn sm">Restaurar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    {{ $busqueda !== '' ? 'No se encontraron compradores con "'.$busqueda.'".' : ($verEliminados ? 'No hay compradores eliminados.' : 'Aún no hay compradores registrados.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($compradores->hasPages())
                <div class="px-[22px] py-4">{{ $compradores->links() }}</div>
            @endif
            </div>
        </section>

        @if ($esAdmin && ! $verEliminados && $eliminados > 0)
            <p class="muted mt-4 text-[13px]">
                <a href="{{ route('compradores.index', ['eliminados' => 1]) }}" class="underline" style="color: var(--navy)">Ver compradores eliminados ({{ $eliminados }})</a>
            </p>
        @endif

        {{-- Panel con el historial del comprador --}}
        @if ($seleccionado)
            <x-panel-lateral nombre="comprador" abierto :al-cerrar="$urlLista"
                             :ceja="$seleccionado->tipo_documento->tipoComprador()"
                             :titulo="$seleccionado->nombre"
                             :detalle="$seleccionado->documentoCompleto().' · '.($seleccionado->ciudad ?? '—')">
                <div class="mb-5 grid grid-cols-2 gap-4">
                    <div>
                        <small class="muted">Compras realizadas</small>
                        <div class="cifra">{{ $seleccionado->compras }}</div>
                    </div>
                    <div>
                        <small class="muted">Total comprado</small>
                        <div class="cifra">{{ Formato::dinero($seleccionado->total_comprado) }}</div>
                    </div>
                    <div class="rounded-lg p-3" style="background: var(--badl)">
                        <small style="color: #7d3720">Debe</small>
                        <div class="mono text-lg font-medium" style="color: #7d3720">{{ Formato::dinero($seleccionado->saldo_credito) }}</div>
                    </div>
                    <div class="rounded-lg p-3" style="background: var(--okl)">
                        <small style="color: #2e4a2a">Anticipo a favor</small>
                        <div class="mono text-lg font-medium" style="color: #2e4a2a">{{ Formato::dinero($seleccionado->saldo_anticipo) }}</div>
                    </div>
                </div>

                <p class="mb-4 text-[14px]">
                    <span class="muted">Impuestos:</span>
                    @if ($seleccionado->aplicaRetenciones())
                        <b>{{ collect([$seleccionado->retefuente ? $retenciones->etiquetaRetefuente() : null, $seleccionado->reteica ? $retenciones->etiquetaReteica() : null])->filter()->implode(' y ') }}</b>
                    @else
                        <b>No paga</b>
                    @endif
                </p>

                <div class="mb-6 flex flex-wrap gap-2">
                    <a class="btn acento" href="{{ route('remisiones.create', ['comprador' => $seleccionado->id]) }}">Vender a este comprador →</a>
                    @if ($esAdmin)
                        <button type="button" class="btn" @click="editar(@js(['id' => $seleccionado->id, 'nombre' => $seleccionado->nombre, 'tipo_documento' => $seleccionado->tipo_documento->value, 'documento' => $seleccionado->documento, 'ciudad' => $seleccionado->ciudad, 'impuestos' => $seleccionado->aplicaRetenciones() ? 'si' : 'no', 'retefuente' => $seleccionado->retefuente, 'reteica' => $seleccionado->reteica]))">Editar datos</button>
                        <button type="button" class="btn" @click="$dispatch('open-modal', 'anticipo')">Registrar anticipo</button>
                        <a class="btn" href="{{ route('cartera.show', $seleccionado) }}">Ver cartera</a>
                        <button type="button" class="btn" style="color: var(--bad); border-color: var(--bad)" @click="$dispatch('close-panel'); $dispatch('open-modal', 'eliminar-comprador')">Eliminar comprador</button>
                    @endif
                </div>

                <h2 class="mb-2" style="font-size: 1.1rem">Historial de compras</h2>
                @forelse ($seleccionado->historial as $remision)
                    <div class="flex items-start justify-between gap-3 border-b py-3" style="border-color: var(--line)">
                        <div class="min-w-0">
                            <span class="mono font-medium" style="color: var(--navy)">{{ $remision->numeroFormateado() }}</span> <x-tag-frente :frente="$remision->frente" />
                            <x-tag-pago :forma="$remision->forma_pago" class="ml-1" />
                            <div class="muted text-[12.5px]">
                                {{ Formato::fecha($remision->emitida_en) }} ·
                                {{ $remision->lineas->map(fn ($l) => $l->material->nombre.' '.Formato::m3($l->cantidad_m3).' '.$l->material->simbolo())->implode(', ') }}
                            </div>
                        </div>
                        <b class="mono whitespace-nowrap text-[13px]">{{ Formato::dinero($remision->total) }}</b>
                    </div>
                @empty
                    <p class="muted">Sin compras todavía.</p>
                @endforelse
            </x-panel-lateral>

            @if ($esAdmin)
                <x-modal-pago-cartera :comprador="$seleccionado" tipo="anticipo" volver="compradores" ayuda='El dinero queda a favor del comprador y se descuenta cuando paga una remisión con "Anticipo".' />

                @php($tieneSaldo = (int) $seleccionado->saldo_credito > 0 || (int) $seleccionado->saldo_anticipo > 0)
                <x-modal name="eliminar-comprador" maxWidth="lg" focusable>
                    <form method="POST" action="{{ route('compradores.destroy', $seleccionado) }}">
                        @csrf
                        @method('DELETE')
                        <div class="md-hd">
                            <div class="ey" style="color: var(--bad)">Eliminar comprador</div>
                            <h2>¿Seguro que quieres eliminar a {{ $seleccionado->nombre }}?</h2>
                        </div>
                        <div class="md-bd">
                            @if ($tieneSaldo)
                                <div class="alerta-grande">
                                    <h3>Todavía no se puede eliminar</h3>
                                    <p class="text-base">
                                        @if ((int) $seleccionado->saldo_credito > 0)
                                            Debe <b>{{ Formato::dinero($seleccionado->saldo_credito) }}</b>. Primero registra sus abonos en Cartera.
                                        @else
                                            Tiene <b>{{ Formato::dinero($seleccionado->saldo_anticipo) }}</b> de anticipo a favor. Primero se debe gastar o devolver con "Devolver anticipo" en Cartera.
                                        @endif
                                    </p>
                                </div>
                            @else
                                <ul class="grid list-disc gap-2 pl-5 text-[15px]">
                                    <li>Sale de la lista de compradores y <b>ya no aparece</b> al hacer una remisión.</li>
                                    @if ($seleccionado->compras > 0)
                                        <li>Sus <b>{{ $seleccionado->compras }}</b> remisiones y sus pagos <b>no se borran</b>: siguen mostrando su nombre y documento.</li>
                                    @endif
                                    <li>Si fue un error, lo puedes traer de vuelta desde <b>"Compradores eliminados"</b>, al final de la lista.</li>
                                </ul>
                            @endif
                        </div>
                        <div class="md-ft">
                            <button type="button" class="btn" @click="$dispatch('close-modal', 'eliminar-comprador')">{{ $tieneSaldo ? 'Entendido' : 'No, cancelar' }}</button>
                            @unless ($tieneSaldo)
                                <button type="submit" class="btn peligro">Sí, eliminar</button>
                            @endunless
                        </div>
                    </form>
                </x-modal>
            @endif
        @endif

        {{-- Crear / editar comprador --}}
        <x-modal name="comprador" :show="$errors->comprador->any()" maxWidth="lg" focusable>
            <form method="POST" :action="form.id ? @js(url('/compradores')) + '/' + form.id : @js(route('compradores.store'))">
                @csrf
                <input type="hidden" name="_method" value="PATCH" :disabled="! form.id">
                <input type="hidden" name="_editando" :value="form.id">
                <div class="md-hd">
                    <div class="ey" x-text="form.id ? 'Editar comprador' : 'Nuevo registro'"></div>
                    <h2 x-text="form.id ? form.nombre : 'Crear comprador'"></h2>
                </div>
                <div class="md-bd">
                    <x-alerta-grande titulo="Revisa estos datos" :errores="$errors->comprador->all()" />
                    <div class="field">
                        <label for="c-nombre">Nombre o razón social</label>
                        <input id="c-nombre" name="nombre" class="inp" x-model="form.nombre" required maxlength="150">
                    </div>
                    <div class="field">
                        <span class="lbl">Tipo de documento</span>
                        <div class="seg">
                            <label><input type="radio" name="tipo_documento" value="NIT" x-model="form.tipo_documento"> NIT (empresa)</label>
                            <label><input type="radio" name="tipo_documento" value="CC" x-model="form.tipo_documento"> Cédula (persona)</label>
                        </div>
                    </div>
                    <div class="f2">
                        <div class="field">
                            <label for="c-documento" x-text="form.tipo_documento === 'NIT' ? 'Número de NIT' : 'Número de cédula'"></label>
                            <input id="c-documento" name="documento" class="inp mono" x-model="form.documento" required maxlength="30" inputmode="numeric" :placeholder="form.tipo_documento === 'NIT' ? '900.412.118-3' : '17.345.220'">
                        </div>
                        <div class="field">
                            <label for="c-ciudad">Municipio</label>
                            <input id="c-ciudad" name="ciudad" class="inp" x-model="form.ciudad" required maxlength="80">
                        </div>
                    </div>
                    <x-campo-impuestos modelo="form" />
                </div>
                <div class="md-ft">
                    <button type="button" class="btn" @click="$dispatch('close-modal', 'comprador')">Cancelar</button>
                    <button type="submit" class="btn pri">Guardar comprador</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
