<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="lote-codigo" content="{{ $produccion->codigo }}">
    {{-- Lo lee etiqueta-movil.js para rotular el modal que contiene esta
         etiqueta con el codigo de lote completo en vez de un numero suelto. --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta Bodega — OP {{ $op->id }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #fff; }

        .etiqueta {
            width: 10cm;
            min-height: 7cm;
            border: 2px solid #000;
            padding: 8px 10px;
            margin: 10px auto;
            page-break-inside: avoid;
        }
        .etiqueta-titulo {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 4px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .etiqueta-body {
            display: flex;
            gap: 8px;
        }
        .etiqueta-datos {
            flex: 1;
            font-size: 8pt;
        }
        .etiqueta-datos table { width: 100%; border-collapse: collapse; }
        .etiqueta-datos td { padding: 2px 3px; vertical-align: top; }
        .etiqueta-datos td:first-child { font-weight: bold; white-space: nowrap; width: 1%; padding-right: 6px; }
        .etiqueta-datos .val-grande {
            font-size: 10pt;
            font-weight: bold;
        }
        .etiqueta-qr {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 80px;
        }
        .etiqueta-qr small { font-size: 6pt; text-align: center; margin-top: 3px; }
        .etiqueta-footer {
            border-top: 1px solid #ccc;
            margin-top: 6px;
            padding-top: 3px;
            font-size: 7pt;
            color: #555;
            text-align: right;
        }

        /* Botón de impresión (se oculta al imprimir) */
        .btn-imprimir {
            display: block;
            width: 200px;
            margin: 20px auto 5px;
            padding: 8px 16px;
            background: #337ab7;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
        }
        @media print {
            .btn-imprimir { display: none !important; }
            body { margin: 0; }
            .etiqueta { margin: 0; border: 2px solid #000; }
        }
    </style>
</head>
<body>

<button class="btn-imprimir" onclick="window.print()">Imprimir etiqueta</button>

<div class="etiqueta">
    @if($produccion->es_muestra)
    <div style="background:#e65100;color:#fff;text-align:center;font-size:10pt;font-weight:bold;padding:3px 6px;margin-bottom:4px;letter-spacing:0.5px;">
        🔬MUESTRA CC — NO ES PRODUCCIÓN
    </div>
    @endif
    <div class="etiqueta-titulo">Ingreso {{ $bodegaNombre }}</div>
    <div class="etiqueta-body">
        <div class="etiqueta-datos">
            <table>
                <tr>
                    <td>Producto:</td>
                    <td class="val-grande">{{ $productoNombre }}</td>
                </tr>
                <tr>
                    <td>Cód. Producto:</td>
                    <td>{{ $producto_id }}</td>
                </tr>
                <tr>
                    <td>Cant / Kg:</td>
                    <td><strong>{{ number_format($produccion->cantprod, 0, ',', '.') }}</strong>
                        {{ $produccion->unidadmedidasal->nombre ?? 'UM' }} / <strong>{{ number_format($produccion->kgprod, 2, ',', '.') }}</strong> kg</td>
                </tr>
                <tr>
                    <td>Fecha prod.:</td>
                    <td>{{ $produccion->aprobfechahora ? \Carbon\Carbon::parse($produccion->aprobfechahora)->format('d/m/Y H:i') : '—' }}</td>
                </tr>
                <tr>
                    <td>OT / OP:</td>
                    <td>OT-{{ $ot->id }} / OP-{{ $op->id }}</td>
                </tr>
                <tr>
                    <td>Det. OT:</td>
                    <td>{{ $otdet->id }}</td>
                </tr>
                @if($notaventa_id)
                <tr>
                    <td>N° Venta:</td>
                    <td><strong>{{ $notaventa_id }}</strong></td>
                </tr>
                @endif
                @if($clienteNombre)
                <tr>
                    <td>Cliente:</td>
                    <td>{{ $clienteNombre }}</td>
                </tr>
                @endif
                {{-- Aptitud para contacto con alimentos (pedido de Control de Calidad).
                     El color distingue de un vistazo apto / no apto / sin definir. --}}
                {{-- La aptitud se imprime SOLO cuando esta definida: 'SIN DEFINIR' es
                     la respuesta de textoAptoAlimento() cuando el producto no tiene
                     materia prima declarada en su acuerdo tecnico, y en una etiqueta
                     del tamano de esta ocupa una linea sin decir nada. El APTO y el
                     NO APTO siguen saliendo, que es lo que pidio Control de Calidad. --}}
                @if($aptoAlimento && $aptoAlimento !== 'SIN DEFINIR')
                <tr>
                    <td colspan="2" style="padding-top:2px;">
                        <strong style="font-size:7pt; {{ $aptoAlimento === 'APTO PARA CONTACTO CON ALIMENTOS' ? 'color:#1b6e3f;' : ($aptoAlimento === 'NO APTO PARA CONTACTO CON ALIMENTOS' ? 'color:#9c2b21;' : 'color:#777;') }}">
                            {{ $aptoAlimento }}
                        </strong>
                    </td>
                </tr>
                @endif
                <tr>
                    <td>Lote:</td>
                    {{-- Codigo de lote completo OT-OP-Lote (accessor del modelo). --}}
                    <td style="font-size:7pt; color:#555;">{{ $produccion->codigo }}</td>
                </tr>
            </table>
        </div>
        <div class="etiqueta-qr">
            <div id="qrcode"></div>
            <small>Lote: {{ $produccion->codigo }}</small>
            @if($empresaNombre)
                <small>{{ $empresaNombre }}</small>
            @endif
        </div>
    </div>
</div>

<!-- QR Code library (CDN) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("qrcode"), {
        /* El QR lleva el codigo COMPLETO, para que el lector entregue las tres
           partes y se puedan verificar entre si. */
        text: "{{ $produccion->codigo }}",
        width: 75,
        height: 75,
        correctLevel: QRCode.CorrectLevel.M
    });
</script>

{{-- La etiqueta mide 10,4 cm porque es fisica. En el telefono no cabe y se
     cortaba por la derecha. Este script la encoge SOLO EN PANTALLA hasta que
     quepa; al imprimir se quita la escala y el papel sale igual. --}}
<script src="{{ asset('assets/pages/scripts/etiqueta-movil.js') }}"></script>
</body>
</html>
