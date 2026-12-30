<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarja de Pallet — Lote {{ $produccion->codigo }}</title>
    {{-- El codigo OT-OP-Lote viaja en un <meta> para que el titulo del modal
         que contiene este iframe muestre "2-2-11" y no el id del registro. Es
         el mismo mecanismo que usa la etiqueta de etapa: la hoja declara su
         dato y el JS lo lee al cargar, asi sirve para cualquier pantalla que
         abra la tarja sin pasarle el codigo a ninguna. --}}
    <meta name="lote-codigo" content="{{ $produccion->codigo }}">
    <style>
        /* Hoja carta: la tarja se cuelga del pallet, no se pega al paquete.
           Por eso no comparte nada con la etiqueta termica de 10,4 x 5,08 cm. */
        /* margin 0 a proposito: con margen de pagina el navegador reserva esa
           franja y dibuja ahi SU encabezado y SU pie -titulo, direccion, "1 de 1"
           y la fecha-, que no son parte de la tarja. Sin espacio reservado no los
           dibuja. El aire de la hoja lo pone el padding de .hoja, mas abajo. */
        @page { size: letter portrait; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
        }
        /* El margen de la hoja vive aqui y no en @page (ver la nota de arriba).
           14mm deja el mismo aire que tenia antes y entra en cualquier impresora:
           el area no imprimible de una carta ronda los 5mm por lado. */
        .hoja { width: 100%; max-width: 100%; margin: 0 auto; padding: 14mm; }

        .cab { display: table; width: 100%; border-bottom: 3px solid #000; padding-bottom: 3mm; margin-bottom: 4mm; }
        .cab-izq { display: table-cell; vertical-align: top; }
        .cab-der { display: table-cell; vertical-align: top; text-align: right; width: 32mm; }
        .cab h1 { font-size: 20pt; letter-spacing: 1px; text-transform: uppercase; line-height: 1.1; }
        .cab .empresa { font-size: 10pt; font-weight: bold; text-transform: uppercase; }
        .cab .etapa { font-size: 12pt; margin-top: 1mm; }

        /* El codigo de lote es el dato que mas se busca en la hoja desde lejos:
           va grande y enmarcado, no en una fila mas de la tabla. */
        .lote { margin: 0 0 4mm 0; border: 2px solid #000; padding: 2mm 3mm; text-align: center; }
        .lote .rot { font-size: 9pt; text-transform: uppercase; letter-spacing: 1px; }
        .lote .val { font-size: 26pt; font-weight: bold; letter-spacing: 2px; line-height: 1.1; }

        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
        table.datos th, table.datos td { border: 1px solid #000; padding: 2mm 3mm; text-align: left; vertical-align: top; }
        table.datos th { width: 32mm; background: #eee; font-size: 10pt; text-transform: uppercase; }

        .titulo-bloque {
            font-size: 12pt; font-weight: bold; text-transform: uppercase;
            background: #000; color: #fff; padding: 1.5mm 3mm; margin-bottom: 0;
        }
        /* Los valores del pallet se leen y se verifican a mano en bodega:
           van en una grilla amplia, no apretados. */
        table.campos { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
        table.campos th, table.campos td { border: 1px solid #000; padding: 3mm; }
        table.campos th { background: #eee; text-align: left; font-size: 11pt; width: 55%; }
        table.campos td { text-align: right; font-size: 16pt; font-weight: bold; }
        table.campos td .unidad { font-size: 10pt; font-weight: normal; }

        .apto { text-align: center; font-weight: bold; font-size: 11pt; padding: 2mm; border: 1px solid #000; margin-bottom: 5mm; }

        .firmas { display: table; width: 100%; margin-top: 10mm; }
        .firma { display: table-cell; width: 50%; padding: 0 8mm; text-align: center; vertical-align: bottom; }
        .firma .linea { border-top: 1px solid #000; padding-top: 1.5mm; font-size: 9pt; text-transform: uppercase; }

        .pie { margin-top: 6mm; font-size: 8pt; color: #555; text-align: center; }

        /* Al imprimir no deben salir los botones de la pantalla ni fondos de UI. */
        @media print { .no-imprimir { display: none !important; } }
    </style>
</head>
<body>
<div class="hoja">

    <div class="cab">
        <div class="cab-izq">
            @if($empresaNombre)<div class="empresa">{{ $empresaNombre }}</div>@endif
            <h1>Tarja de Pallet</h1>
            <div class="etapa">Etapa: <strong>{{ $etapaNombre }}</strong></div>
        </div>
        <div class="cab-der">
            <div id="qrcode" style="display:inline-block;"></div>
        </div>
    </div>

    <div class="lote">
        <div class="rot">Lote</div>
        {{-- El codigo OT-OP-Lote lo arma el accessor del modelo: una sola
             definicion para la etiqueta, el buscador y esta tarja. --}}
        <div class="val">{{ $produccion->codigo }}</div>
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

    {{-- La aptitud sale SOLO cuando esta definida. Si el producto no tiene
         materia prima declarada en su acuerdo tecnico, textoAptoAlimento()
         devuelve 'SIN DEFINIR': un recuadro que no informa nada y que en una
         hoja que se cuelga del pallet solo distrae. El 'APTO' y el 'NO APTO'
         si se imprimen, que es lo que Control de Calidad necesita ver. --}}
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
            <tr><td colspan="2" style="text-align:center;font-weight:normal;font-size:11pt;">
                Esta etapa no tiene campos adicionales configurados.
            </td></tr>
        @endforelse
    </table>

    <div class="firmas">
        {{-- Dos firmas, no tres: el operario ya queda identificado arriba, en
             la fila "Operario" de los datos del lote, asi que firmar era
             repetir el mismo dato. --}}
        <div class="firma"><div class="linea">Supervisor</div></div>
        <div class="firma"><div class="linea">Recepción bodega</div></div>
    </div>

    <div class="pie">
        Lote {{ $produccion->codigo }} · OpDet {{ $opdet->id }} · Impreso {{ date('d/m/Y H:i') }}
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    /* Mismo contenido que el QR de la etiqueta: el codigo completo OT-OP-Lote,
       que es lo que el lector entrega al campo de Registrar por lote. */
    new QRCode(document.getElementById("qrcode"), {
        text: "{{ $produccion->codigo }}",
        width: 100,
        height: 100,
        correctLevel: QRCode.CorrectLevel.M
    });
</script>
</body>
</html>
