<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tarja de Pallet — Lote {{ $produccion->codigo }}</title>
    <style>
        /* Esta vista la arma dompdf 0.8, NO el navegador. De ahi las reglas:
           - nada de flex, grid ni display:table en divs: se usan <table> reales
           - Helvetica y NO "DejaVu Sans": las dos sacan bien los acentos, pero
             Helvetica es una de las fuentes base del PDF y no hay que
             incrustarla. Medido con la misma tarja: 3 KB contra 859 KB. En
             una planta, 859 KB por cada pallet impreso no es gratis
           - el margen lo pone setPaper/el PDF, no @page
           No lleva QR: dompdf no ejecuta javascript y todas las etiquetas del
           sistema generan el QR con qrcodejs. El codigo de lote va en grande,
           que es el dato que se busca de lejos. */
        @page { margin: 14mm; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #000;
            margin: 0;
        }
        .cab { width: 100%; border-bottom: 3px solid #000; padding-bottom: 3mm; margin-bottom: 4mm; }
        .empresa { font-size: 9pt; font-weight: bold; text-transform: uppercase; }
        .titulo { font-size: 20pt; font-weight: bold; text-transform: uppercase; }
        .etapa { font-size: 11pt; }

        /* El codigo de lote es lo que mas se busca en la hoja: grande y
           enmarcado, no una fila mas de la tabla. */
        .lote { border: 2px solid #000; padding: 2mm; text-align: center; margin-bottom: 4mm; }
        .lote-rot { font-size: 8pt; text-transform: uppercase; letter-spacing: 1px; }
        .lote-val { font-size: 24pt; font-weight: bold; letter-spacing: 2px; }

        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
        table.datos th, table.datos td { border: 1px solid #000; padding: 2mm; text-align: left; }
        table.datos th { width: 28mm; background-color: #eeeeee; font-size: 8pt; text-transform: uppercase; }

        .titulo-bloque {
            font-size: 11pt; font-weight: bold; text-transform: uppercase;
            background-color: #000; color: #fff; padding: 1.5mm 2mm;
        }
        /* Los valores del pallet se verifican a mano en bodega: grandes y con
           aire, no apretados. */
        table.campos { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
        table.campos th, table.campos td { border: 1px solid #000; padding: 3mm; }
        table.campos th { background-color: #eeeeee; text-align: left; font-size: 10pt; width: 55%; }
        table.campos td { text-align: right; font-size: 15pt; font-weight: bold; }
        .unidad { font-size: 9pt; font-weight: normal; }

        .apto { text-align: center; font-weight: bold; font-size: 10pt; padding: 2mm; border: 1px solid #000; margin-bottom: 5mm; }

        table.firmas { width: 100%; margin-top: 14mm; }
        table.firmas td { width: 50%; padding: 0 8mm; text-align: center; vertical-align: bottom; }
        .linea { border-top: 1px solid #000; padding-top: 1.5mm; font-size: 8pt; text-transform: uppercase; }

        .pie { margin-top: 6mm; font-size: 7pt; color: #555555; text-align: center; }
    </style>
</head>
<body>

    <table class="cab">
        <tr>
            <td style="border:0; padding:0;">
                @if($empresaNombre)<div class="empresa">{{ $empresaNombre }}</div>@endif
                <div class="titulo">Tarja de Pallet</div>
                <div class="etapa">Etapa: <strong>{{ $etapaNombre }}</strong></div>
            </td>
        </tr>
    </table>

    <div class="lote">
        <div class="lote-rot">Lote</div>
        {{-- El codigo OT-OP-Lote lo arma el accessor del modelo: una sola
             definicion para la etiqueta, el buscador y esta tarja. --}}
        <div class="lote-val">{{ $produccion->codigo }}</div>
    </div>

    <table class="datos">
        <tr>
            <th>Producto</th>
            <td colspan="3">id {{ $producto_id }} — {{ $productoNombre }}</td>
        </tr>
        <tr>
            <th>Cliente</th>
            {{-- Una OT libre -de stock- no tiene cliente: se dice, en vez de
                 dejar la celda vacia y que parezca un dato que falto. --}}
            <td colspan="3">{{ $clienteNombre ?: '(sin cliente — OT libre)' }}</td>
        </tr>
        <tr>
            <th>OT / OP</th>
            <td>OT-{{ $ot->id }} / OP-{{ $op->id }}</td>
            <th>Fecha</th>
            <td>{{ $produccion->aprobfechahora ? \Carbon\Carbon::parse($produccion->aprobfechahora)->format('d/m/Y H:i') : '—' }}</td>
        </tr>
        <tr>
            <th>Operario</th>
            <td>{{ $operarioNombre }}</td>
            <th>Máquina</th>
            <td>{{ $maquinaNombre }}</td>
        </tr>
        <tr>
            <th>Producción</th>
            <td colspan="3">
                {{ number_format($produccion->cantprod, 0, ',', '.') }} {{ $produccion->unidadmedidasal->nombre ?? 'UM' }}
                &nbsp;/&nbsp;
                {{ number_format($produccion->kgprod, 2, ',', '.') }} kg
            </td>
        </tr>
    </table>

    {{-- La aptitud sale SOLO cuando esta definida: si el producto no tiene
         materia prima declarada, textoAptoAlimento() devuelve 'SIN DEFINIR',
         un recuadro que no informa nada. --}}
    @if($aptoAlimento && $aptoAlimento !== 'SIN DEFINIR')
        <div class="apto">{{ $aptoAlimento }}</div>
    @endif

    <div class="titulo-bloque">Datos del pallet</div>
    <table class="campos">
        {{-- Los campos NO estan escritos aqui: vienen de la configuracion de la
             etapa. Si manana se agrega uno, sale en la tarja sin tocar la vista. --}}
        @forelse($campos as $c)
            <tr>
                <th>{{ $c->etiqueta }}</th>
                <td>
                    @if($c->valor === null || $c->valor === '')
                        {{-- Campo configurado que quedo en blanco: la celda sale
                             vacia a proposito, para anotarlo a mano en el pallet. --}}
                        &nbsp;
                    @else
                        @if($c->tipo == 'text')
                            {{ $c->valor }}
                        @else
                            {{ number_format((float) $c->valor, (int) $c->decimales, ',', '.') }}
                        @endif
                        @if($c->unidad)<span class="unidad">{{ $c->unidad }}</span>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="2" style="text-align:center;font-weight:normal;font-size:10pt;">
                Esta etapa no tiene campos adicionales configurados.
            </td></tr>
        @endforelse
    </table>

    {{-- Dos firmas, no tres: el operario ya queda identificado arriba, en la
         fila "Operario" de los datos del lote. --}}
    <table class="firmas">
        <tr>
            <td><div class="linea">Supervisor</div></td>
            <td><div class="linea">Recepción bodega</div></td>
        </tr>
    </table>

    <div class="pie">
        Lote {{ $produccion->codigo }} · OpDet {{ $opdet->id }} · Impreso {{ date('d/m/Y H:i') }}
    </div>

</body>
</html>
