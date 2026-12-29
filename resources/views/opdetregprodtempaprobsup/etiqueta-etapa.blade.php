<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="lote-codigo" content="{{ $produccion->codigo }}">
    {{-- Lo lee general.js al cargarse el iframe para mostrar u ocultar el boton
         "Imprimir tarja" del pie del modal. Va aqui y no como parametro de quien abre
         la etiqueta: asi el boton aparece en todas las pantallas que la muestran
         sin tener que tocarlas una por una. --}}
    <meta name="imprime-tarja" content="{{ $imprimeTarja ?? 0 }}">
    <meta name="lote-id" content="{{ $produccion->id }}">
    <meta name="lote-codigo" content="{{ $produccion->codigo }}">
    {{-- Lo lee etiqueta-movil.js para rotular el modal que contiene esta
         etiqueta con el codigo de lote completo en vez de un numero suelto. --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta Etapa — OP {{ $op->id }}</title>
    <style>
        /* Medida fisica de la etiqueta termica: 10.4 cm x 5.08 cm */
        @page {
            size: 10.4cm 5.08cm;
            margin: 0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            background: #fff;
            /* Fuentes con trazo grueso/uniforme — mejor render en impresoras termicas
               que Arial regular (que sale borroso). Se usa sans-serif bold por defecto. */
            font-family: "Arial Black", "Helvetica Neue", Helvetica, Arial, sans-serif;
            font-weight: bold;
            -webkit-font-smoothing: none;
            -moz-osx-font-smoothing: grayscale;
            color: #000;
        }

        .etiqueta {
            width: 10.4cm;
            height: 5.08cm;
            padding: 2mm 3mm;
            margin: 0 auto;
            page-break-inside: avoid;
            page-break-after: always;
            overflow: hidden;
        }
        .etiqueta-titulo {
            text-align: center;
            font-size: 8pt;
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 1px;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.1;
        }
        .etiqueta-proxima {
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
            background: #000;
            color: #fff;
            padding: 1px 3px;
            margin-bottom: 2px;
            line-height: 1.1;
        }
        .etiqueta-body {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        .etiqueta-datos {
            display: table-cell;
            vertical-align: top;
            font-size: 7.5pt;
            font-weight: bold;
            padding-right: 2mm;
        }
        .etiqueta-datos table { width: 100%; border-collapse: collapse; }
        .etiqueta-datos td {
            padding: 0 2px;
            vertical-align: top;
            font-weight: bold;
            line-height: 1.15;
        }
        .etiqueta-datos td:first-child { white-space: nowrap; width: 1%; padding-right: 3px; }
        .etiqueta-qr {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            width: 22mm;
        }
        .etiqueta-qr small {
            display: block;
            font-size: 6pt;
            font-weight: bold;
            margin-top: 1px;
        }

        .btn-imprimir {
            display: block;
            width: 200px;
            margin: 10px auto 5px;
            padding: 8px 16px;
            background: #5cb85c;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }
        @media print {
            .btn-imprimir { display: none !important; }
            body { margin: 0; }
            .etiqueta { margin: 0; border: none; }
        }
    </style>
</head>
<body>

<button class="btn-imprimir" onclick="window.print()">Imprimir etiqueta</button>

<div class="etiqueta">
    <br>
    @if($produccion->es_muestra)
    <div style="background:#e65100;color:#fff;text-align:center;font-size:9pt;font-weight:bold;padding:2px 4px;margin-bottom:2px;letter-spacing:0.5px;">
        🔬MUESTRA CC — NO ES PRODUCCIÓN
    </div>
    @endif
    <div class="etiqueta-titulo">
        Etapa: {{ $produccion->opdet->areaproduccionsucetapaprod->etapaprod->nombre ?? '—' }}
    </div>
    <div class="etiqueta-proxima">
        Proxima: {{ $proximaEtapaNombre }}
    </div>
    <div class="etiqueta-body">
        <div class="etiqueta-datos">
            <table>
                <tr>
                    <td>Producto:</td>
                    <td>id {{ $producto_id }} - {{ $productoNombre }}</td>
                </tr>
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
                    <td>Cant / Kg:</td>
                    <td>{{ number_format($produccion->cantprod, 0, ',', '.') }} {{ $produccion->unidadmedidasal->nombre ?? 'UM' }} /
                        {{ number_format($produccion->kgprod, 2, ',', '.') }} kg</td>
                </tr>
                <tr>
                    <td>Fecha:</td>
                    <td>{{ $produccion->aprobfechahora ? \Carbon\Carbon::parse($produccion->aprobfechahora)->format('d/m/Y H:i') : '—' }}</td>
                </tr>
                <tr>
                    <td>OT/OP/Det:</td>
                    <td>OT-{{ $ot->id }} / OP-{{ $op->id }} / {{ $otdet->id }}</td>
                </tr>
                <tr>
                    <td>OpDet:</td>
                    <td>{{ $opdet->id }}</td>
                </tr>
                <tr>
                    <td>Operario:</td>
                    <td>{{ $operarioNombre }}</td>
                </tr>
                <tr>
                    <td>Maquina:</td>
                    <td>
                        @if($maquina)
                            Id:{{ $maquina->id }} Nom:{{ $maquina->nombre }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            </table>
        </div>
        <div class="etiqueta-qr">
            <div id="qrcode"></div>
            {{-- El codigo de lote completo: OT-OP-Lote. El numero suelto no decia de
                 donde venia el material, y es el que el operario teclea en la
                 pantalla de Registrar por lote, donde las tres partes se validan
                 juntas. El formato lo da el accessor del modelo. --}}
            <small>Lote: {{ $produccion->codigo }}</small>
            @if($empresaNombre)
                <small style="font-weight:normal;">{{ $empresaNombre }}</small>
            @endif
        </div>
    </div>
</div>

<!-- QR Code library (CDN) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("qrcode"), {
        /* El QR lleva el codigo COMPLETO: es lo que entregara el lector de codigo
           de barras al campo de la pantalla, que sabe repartirlo en sus tres
           partes. Con el id suelto no habria nada que verificar. */
        text: "{{ $produccion->codigo }}",
        width: 70,
        height: 70,
        correctLevel: QRCode.CorrectLevel.M
    });
</script>

{{-- La etiqueta mide 10,4 cm porque es fisica. En el telefono no cabe y se
     cortaba por la derecha. Este script la encoge SOLO EN PANTALLA hasta que
     quepa; al imprimir se quita la escala y el papel sale igual. --}}
<script src="{{ asset('assets/pages/scripts/etiqueta-movil.js') }}"></script>
</body>
</html>
