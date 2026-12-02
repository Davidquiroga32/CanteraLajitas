@use('App\Support\Formato')
@use('App\Enums\FormaPago')
{{--
    Una copia de la remisión en tirilla de papel térmico (80 mm). Se usa en la
    impresión, en el PDF (dompdf) y en el detalle, por eso usa tablas y estilos simples.
    Variables: $remision, $config, $copia, $paraPdf.
--}}
@php
    $logo = ($paraPdf ?? false) ? public_path('images/logo-cantera-lajitas.png') : asset('images/logo-cantera-lajitas.png');
    $frente = $remision->frente;
    $comprador = $remision->comprador;
    $vendedor = $remision->vendedor;
    $retenciones = \App\Support\Retenciones::vigentes();
    $conRetenciones = $remision->retefuente + $remision->reteica > 0;
@endphp

<div class="rm">
    <img class="rm-logo" src="{{ $logo }}" alt="Cantera Lajitas SAS">
    <div class="rm-empresa">{{ $config['empresa_nombre'] }}</div>
    <div class="rm-c">NIT {{ $config['empresa_nit'] }}</div>
    @if ($frente)
        <div class="rm-frente">{{ mb_strtoupper($frente->nombre) }}</div>
        <div class="rm-c rm-chico">{{ $config['empresa_direccion'] }}</div>
        <div class="rm-c rm-chico">Cel. {{ $frente->telefonos }}</div>
        <div class="rm-c rm-chico" style="margin-top: 1mm">{{ $frente->legal }}</div>
    @else
        <div class="rm-c rm-chico">{{ $config['empresa_direccion'] }}</div>
    @endif

    <div class="rm-sep2"></div>
    <div class="rm-titulo">{{ $config['remision_titulo'] }}</div>
    <table class="rm-control">
        <tr>
            <td>VERSIÓN: {{ $config['remision_version'] }}</td>
            <td>APROBADO: {{ $config['remision_aprobado'] }}</td>
        </tr>
    </table>
    <div class="rm-numero">N° {{ $remision->numeroFormateado() }}</div>
    <div class="rm-c">{{ $remision->emitida_en->format('d/m/Y') }} · {{ $remision->emitida_en->format('h:i a') }}</div>
    <div class="rm-vigencia">VÁLIDA SOLO EL {{ $remision->emitida_en->format('d/m/Y') }}</div>
    @if ($copia)
        <div class="rm-copia">{{ $copia }}</div>
    @endif
    @if ($remision->estaAnulada())
        <div class="rm-anulada">ANULADA<br><span class="rm-chico" style="font-weight: normal">{{ $remision->motivo_anulacion }}</span></div>
    @endif

    <div class="rm-sep"></div>
    <table class="rm-dato">
        <tr><td class="rm-et">CLIENTE:</td><td class="rm-b">{{ $comprador->nombre }}</td></tr>
        <tr><td class="rm-et">{{ $comprador->tipo_documento->value }}:</td><td>{{ $comprador->documento }}</td></tr>
        <tr><td class="rm-et">CONDUCTOR:</td><td>{{ $remision->conductor }}</td></tr>
        <tr><td class="rm-et">PLACA:</td><td class="rm-b">{{ $remision->placa }}</td></tr>
        <tr><td class="rm-et">MÁQUINA:</td><td>{{ $remision->maquina }}</td></tr>
        <tr><td class="rm-et">DESTINO:</td><td>{{ $remision->destino }}</td></tr>
    </table>

    <div class="rm-sep"></div>
    <table>
        <tr class="rm-mat-cab">
            <td>MATERIAL / CANT. × VR. UNIT.</td>
            <td class="rm-d">VR. TOTAL</td>
        </tr>
        @foreach ($remision->lineas as $linea)
            <tr class="rm-mat-nombre"><td colspan="2">{{ $linea->material->nombre }}</td></tr>
            <tr class="rm-mat-calc">
                <td>{{ Formato::m3($linea->cantidad_m3) }} {{ $linea->material->simbolo() }} × {{ Formato::dinero($linea->precio_m3) }}</td>
                <td class="rm-d">{{ Formato::dinero($linea->subtotal) }}</td>
            </tr>
        @endforeach
    </table>

    <div class="rm-sep"></div>
    <table>
        @if ($conRetenciones)
            <tr class="rm-tot"><td>SUBTOTAL</td><td class="rm-d">{{ Formato::dinero($remision->subtotal) }}</td></tr>
            @if ($remision->retefuente > 0)
                <tr class="rm-tot"><td>{{ mb_strtoupper($retenciones->etiquetaRetefuente()) }}</td><td class="rm-d">− {{ Formato::dinero($remision->retefuente) }}</td></tr>
            @endif
            @if ($remision->reteica > 0)
                <tr class="rm-tot"><td>{{ mb_strtoupper($retenciones->etiquetaReteica()) }}</td><td class="rm-d">− {{ Formato::dinero($remision->reteica) }}</td></tr>
            @endif
        @endif
        <tr class="rm-total"><td>{{ $conRetenciones ? 'TOTAL A PAGAR' : 'TOTAL' }}</td><td class="rm-d">{{ Formato::dinero($remision->total) }}</td></tr>
    </table>

    <div class="rm-sep"></div>
    <div><span class="rm-et">FORMA DE PAGO:</span> <b>{{ mb_strtoupper($remision->forma_pago->label()) }}</b></div>
    @if ($remision->diferencia_valor > 0)
        <table class="rm-dato">
            <tr><td>Pagado con anticipo</td><td class="rm-d">{{ Formato::dinero($remision->total - $remision->diferencia_valor) }}</td></tr>
            <tr>
                <td>Diferencia ({{ $remision->diferencia_forma_pago === FormaPago::Credito ? 'queda a crédito' : mb_strtolower($remision->diferencia_forma_pago->label()) }})</td>
                <td class="rm-d">{{ Formato::dinero($remision->diferencia_valor) }}</td>
            </tr>
        </table>
    @endif

    <div class="rm-sep"></div>
    <div class="rm-obs"><span class="rm-et">OBSERVACIONES:</span> {{ $remision->observaciones }}</div>

    <div class="rm-firma">
        <div class="rm-et">QUIEN DESPACHA</div>
        <div>{{ $vendedor->name }}</div>
    </div>
    <div class="rm-firma">
        <div class="rm-et">CLIENTE</div>
        <div>{{ $comprador->nombre }}</div>
    </div>
    <div class="rm-firma">
        <div class="rm-et">CONDUCTOR</div>
        <div>{{ $remision->conductor }}</div>
    </div>

    <div class="rm-sep"></div>
    <div class="rm-pie">{{ $remision->forma_pago === FormaPago::Donacion ? 'Material donado: no constituye venta' : 'Gracias por su compra' }}</div>
</div>
