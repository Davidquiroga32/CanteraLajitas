<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Imprimir remisión {{ $remision->numeroFormateado() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('remisiones.partials.estilos-documento')
    <style>
        /* Tirilla de 80 mm: el largo lo pone la impresora térmica (rollo continuo). */
        @page { margin: 0; }
        body { margin: 0; background: #ece8de; font-family: Arial, sans-serif; }
        .barra { position: sticky; top: 0; background: #162342; color: #fff; padding: 12px 16px; display: flex; gap: 10px; align-items: center; justify-content: space-between; flex-wrap: wrap; z-index: 5; }
        .barra b { font-size: 15px; }
        .barra a, .barra button { font: 600 15px Arial, sans-serif; border-radius: 8px; padding: 12px 18px; border: 0; cursor: pointer; text-decoration: none; }
        .barra .imp { background: #da7d15; color: #1c1306; }
        .barra .vol { background: #fff; color: #162342; }
        .ayuda { max-width: 420px; margin: 12px auto 0; padding: 0 12px; font-size: 13.5px; color: #3b3a35; text-align: center; }
        .tirillas { padding: 12px 0 40px; }
        .copia { width: 80mm; margin: 0 auto 16px; background: #fff; box-shadow: 0 4px 14px rgba(0, 0, 0, .14); }
        @media print {
            body { background: #fff; }
            .barra, .ayuda { display: none; }
            .tirillas { padding: 0; }
            .copia { margin: 0; box-shadow: none; break-after: page; page-break-after: always; }
            .copia:last-child { break-after: auto; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="barra">
        <b>Remisión {{ $remision->numeroFormateado() }} · {{ count($copias) }} {{ count($copias) === 1 ? 'copia' : 'copias' }}</b>
        <span style="display: flex; gap: 8px">
            <a class="vol" href="{{ route('remisiones.show', $remision) }}">Volver</a>
            <button class="imp" type="button" onclick="window.print()">Imprimir</button>
        </span>
    </div>
    <p class="ayuda">Al imprimir, elige la <b>impresora térmica</b>, papel de <b>80 mm</b> y márgenes <b>Ninguno</b>. Cada copia sale en su propia tirilla.</p>

    <div class="tirillas">
        @foreach ($copias as $copia)
            <div class="copia">
                @include('remisiones.partials.documento', ['copia' => $copia, 'paraPdf' => false])
            </div>
        @endforeach
    </div>

    @if (request()->boolean('auto'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
