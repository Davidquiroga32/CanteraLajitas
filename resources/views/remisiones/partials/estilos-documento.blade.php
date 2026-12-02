{{--
    Estilos de la remisión en formato de tirilla para impresora térmica de 80 mm
    (72 mm imprimibles). Solo negro: las térmicas no imprimen colores ni grises.
    Compatibles con dompdf (tablas, sin flex ni grid).
--}}
<style>
    .rm { width: 72mm; margin: 0 auto; box-sizing: border-box; padding: 2mm 1mm 3mm; font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11.5px; line-height: 1.3; color: #000; background: #fff; }
    .rm-fluido .rm { width: 100%; max-width: 72mm; }
    .rm table { width: 100%; border-collapse: collapse; }
    .rm td { padding: 0; vertical-align: top; }
    .rm-c { text-align: center; }
    .rm-d { text-align: right; white-space: nowrap; }
    .rm-b { font-weight: bold; }
    .rm-logo { display: block; margin: 0 auto 1.5mm; width: 30mm; height: auto; filter: grayscale(1) contrast(1.3); }
    .rm-empresa { font-size: 13px; font-weight: bold; text-align: center; }
    .rm-frente { margin-top: 1.2mm; text-align: center; font-weight: bold; font-size: 12.5px; letter-spacing: .4px; }
    .rm-chico { font-size: 9.5px; line-height: 1.25; }
    .rm-sep { border-top: 1px dashed #000; margin: 2mm 0; height: 0; }
    .rm-sep2 { border-top: 2px solid #000; margin: 2mm 0; height: 0; }
    .rm-titulo { font-size: 13px; font-weight: bold; text-align: center; letter-spacing: .3px; }
    .rm-control { margin-top: 1.2mm; }
    .rm-control td { border: 1px solid #000; text-align: center; font-weight: bold; font-size: 9.5px; letter-spacing: .3px; padding: .6mm .5mm; white-space: nowrap; }
    .rm-vigencia { margin-top: 1mm; text-align: center; font-weight: bold; font-size: 11px; letter-spacing: .3px; }
    .rm-numero { font-size: 22px; font-weight: bold; text-align: center; letter-spacing: 1px; margin-top: .5mm; }
    .rm-copia { margin: 1mm auto 0; border: 1.5px solid #000; text-align: center; font-weight: bold; font-size: 10.5px; letter-spacing: 1px; padding: .6mm 0; }
    .rm-anulada { margin-top: 2mm; border: 2px solid #000; text-align: center; font-weight: bold; font-size: 13px; padding: 1mm; }
    .rm-et { font-weight: bold; font-size: 10px; letter-spacing: .2px; }
    .rm-dato td { padding: .4mm 0; }
    .rm-dato .rm-et { width: 22mm; }
    .rm-mat-cab td { font-weight: bold; font-size: 10px; border-bottom: 1px solid #000; padding-bottom: .8mm; }
    .rm-mat-nombre td { padding-top: 1.4mm; font-weight: bold; }
    .rm-mat-calc td { padding-bottom: .6mm; }
    .rm-tot td { padding: .5mm 0; }
    .rm-total td { font-size: 15px; font-weight: bold; padding-top: 1mm; }
    .rm-obs { min-height: 14mm; }
    .rm-firma { margin-top: 13mm; border-top: 1px solid #000; padding-top: .8mm; text-align: center; }
    .rm-pie { margin-top: 3mm; text-align: center; font-size: 9.5px; }
</style>
