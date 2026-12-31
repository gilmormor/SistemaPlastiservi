<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Control de Entrega y Recepción Producto — Lote {{ $produccion->codigo }}</title>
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
        .cab h1 { font-size: 15pt; letter-spacing: 0; text-transform: uppercase; line-height: 1.15;
                  padding-right: 4mm; }
        /* height y no width: el logo es apaisado y asi no empuja al titulo.
           print-color-adjust para que no salga lavado al imprimir. */
        .cab .logo { height: 14mm; width: auto; display: block; margin-bottom: 2mm;
                     -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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

        /* 30mm: hay que firmar a mano sobre la linea, y con 10mm el espacio
           quedaba justo. */
        .firmas { display: table; width: 100%; margin-top: 30mm; }
        .firma { display: table-cell; width: 50%; padding: 0 8mm; text-align: center; vertical-align: bottom; }
        /* line-height: el rotulo pasa a dos lineas (Nombre y Firma / Entrega
           Conforme) y sin esto quedaban pegadas. */
        .firma .linea { border-top: 1px solid #000; padding-top: 1.5mm; font-size: 9pt;
                        text-transform: uppercase; line-height: 1.45; }

        /* No se puede seleccionar ni copiar: la tarja se imprime desde aqui,
           no se pega en Word o Excel para imprimirla por fuera. Disuade, no
           impide -el HTML sigue a la vista-, y no estorba al imprimir, que usa
           la hoja tal cual. El -webkit- hace falta para Chrome. */
        body { -webkit-user-select: none; -moz-user-select: none;
               -ms-user-select: none; user-select: none; }
        .nota { margin-top: 8mm; font-size: 9pt; }
        .pie { margin-top: 6mm; font-size: 8pt; color: #555; text-align: center; }

        /* Al imprimir no deben salir los botones de la pantalla ni fondos de UI. */
        @media print { .no-imprimir { display: none !important; } }
    </style>
</head>
<body>
<div class="hoja">

    <div class="cab">
        <div class="cab-izq">
            {{-- El mismo logo y la misma ruta que los reportes de nota de venta
                 y solicitud de despacho: assets/$theme/dist/img. $theme lo
                 comparte AppServiceProvider con View::share, asi que esta en
                 toda vista. --}}
            <img class="logo" src="{{ asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png") }}" alt="Plastiservi">
            {{-- El nombre de la empresa ya va en el logo, no se repite. --}}
            <h1>Registro Control de Entrega y Recepción Producto</h1>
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
            {{-- El RUT delante del nombre: es lo que bodega y el cliente
                 cotejan en la recepcion. --}}
            <td colspan="3">
                @if($clienteNombre)
                    @if($clienteRut)RUT: {{ substr($clienteRut, 0, -1) . '-' . substr($clienteRut, -1) }}&nbsp;&nbsp;@endif{{ $clienteNombre }}
                @else
                    (sin cliente — OT libre)
                @endif
            </td>
        </tr>
        <tr>
            <th>OT / OP</th>
            <td>OT-{{ $ot->id }} / OP-{{ $op->id }}</td>
            <th>Fecha</th>
            <td>{{ $produccion->aprobfechahora ? \Carbon\Carbon::parse($produccion->aprobfechahora)->format('d/m/Y H:i') : '—' }}</td>
        </tr>
        <tr>
            {{-- La forma de embalar del item de la OT: es la instruccion con la
                 que bodega recibe el pallet. Si esta vacia la celda queda en
                 blanco, para anotarla a mano, igual que los campos de etapa. --}}
            <th>Embalaje</th>
            <td colspan="3">{{ $otdet->formaembalar ?: ' ' }}</td>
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
        {{-- El ORDEN de estas filas es el de la configuracion de la etapa
             (etapaprod_campo.orden): Unidades por Bulto, Cantidad de Bultos,
             Tara y Total Unidades. Se cambia ahi, no aqui.

             Kilos Totales Neto es la excepcion: sale del registro (kgprod) y no
             de la configuracion, porque tiene que estar en toda tarja aunque la
             etapa no tenga campos. Va en la MISMA fila que la Tara, como el
             formato en papel, asi que se emite al llegar a ese campo. Se
             reconoce por `nombre` y no por la etiqueta: el nombre es la clave
             tecnica -la que usan las formulas- y la etiqueta se puede cambiar
             desde la pantalla de configuracion. --}}
        @php $aux_kilosPuestos = false; $aux_totalPuesto = false; @endphp
        @forelse($campos as $c)
            {{-- Total Unidades se imprime desde el registro (cantprod) y no
                 desde el campo configurado, para que este en toda tarja aunque
                 la etapa no lo tenga. Es el mismo numero: ese campo tiene
                 mapea_campo = cantprod, o sea que su valor ES cantprod. Se
                 salta el campo para no decirlo dos veces. --}}
            @if($c->nombre === 'total_unidades')
                @php $aux_totalPuesto = true; @endphp
                <tr>
                    <th>{{ $c->etiqueta }}</th>
                    <td>{{ number_format($produccion->cantprod, 0, ',', '.') }}@if($c->unidad)<span class="unidad">{{ $c->unidad }}</span>@endif</td>
                </tr>
                @continue
            @endif
            {{-- Kilos Totales Neto va en su propia fila, justo ENCIMA de la
                 Tara. Se emite aqui, al llegar al campo de la tara, y no como
                 fila suelta al principio, para que las dos queden juntas sin
                 depender del numero de orden de los demas campos. --}}
            @if($c->nombre === 'peso_neto_pallet')
                @php $aux_kilosPuestos = true; @endphp
                <tr>
                    <th>Kilos Totales Neto</th>
                    <td>{{ number_format($produccion->kgprod, 2, ',', '.') }}<span class="unidad">kg</span></td>
                </tr>
            @endif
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
            {{-- Sin campos configurados se dejan las lineas en blanco y no un
                 aviso: la hoja se cuelga del pallet y esto se anota a mano. --}}
            <tr><th>Unidades por Bulto</th><td>&nbsp;</td></tr>
            <tr><th>Cantidad de Bultos</th><td>&nbsp;</td></tr>
            <tr><th>Kilos Totales Neto</th>
                <td>{{ number_format($produccion->kgprod, 2, ',', '.') }}<span class="unidad">kg</span></td></tr>
            <tr><th>Tara</th><td>&nbsp;</td></tr>
            <tr><th>Total Unidades</th>
                <td>{{ number_format($produccion->cantprod, 0, ',', '.') }}<span class="unidad">un</span></td></tr>
            @php $aux_kilosPuestos = true; $aux_totalPuesto = true; @endphp
        @endforelse
        {{-- La etapa tiene campos, pero ninguno es la Tara: los kilos no pueden
             quedarse fuera de la hoja. --}}
        @if(!$aux_kilosPuestos)
            <tr>
                <th>Kilos Totales Neto</th>
                <td>{{ number_format($produccion->kgprod, 2, ',', '.') }}<span class="unidad">kg</span></td>
            </tr>
        @endif
        {{-- La etapa tiene campos pero ninguno es Total Unidades: la cantidad
             producida no puede faltar en la hoja. --}}
        @if(!$aux_totalPuesto)
            <tr>
                <th>Total Unidades</th>
                <td>{{ number_format($produccion->cantprod, 0, ',', '.') }}<span class="unidad">un</span></td>
            </tr>
        @endif
    </table>

    <div class="firmas">
        {{-- Mismos rotulos que el formato en papel BD. Reg.02, que es el que
             bodega y el cliente ya conocen. Dos firmas, no tres: quien
             registro el lote queda en el log del registro de produccion. --}}
        <div class="firma"><div class="linea">Nombre y Firma<br>Entrega Conforme</div></div>
        <div class="firma"><div class="linea">Nombre y Firma<br>Recepción Conforme</div></div>
    </div>

    {{-- La nota del formato en papel: es la instruccion que sigue bodega. --}}
    <div class="nota">
        Nota : Se debe guardar una copia en bodega como respaldo de entrega y recepción conforme.
    </div>

    <div class="pie">
        Impreso {{ date('d/m/Y H:i') }}
    </div>

</div>

<script>
    /* Acompanian al user-select del CSS: sin esto quedan Ctrl+C, el menu del
       clic derecho ("Copiar") y el arrastre del texto. Igual que el CSS, esto
       disuade: no sustituye a un permiso. No se toca Ctrl+P, que es como se
       imprime la tarja. */
    ['copy', 'cut', 'contextmenu', 'selectstart', 'dragstart'].forEach(function (ev) {
        document.addEventListener(ev, function (e) { e.preventDefault(); });
    });
</script>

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
