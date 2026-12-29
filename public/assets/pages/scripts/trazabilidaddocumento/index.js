$(document).ready(function () {
    $("#btnbuscartraz").on("click", buscarTrazabilidad);
});

// ── Modal etiqueta (mismo modal/patrón que op/seguimiento.js) ──────────────────
function verEtiquetaEtapa(opdetregprod_id) {
    $('#modalEtiquetaId').text('#' + opdetregprod_id);
    $('#ifrEtiquetaEtapa').attr('src', '/opdetregprodtempaprobsup/etiqueta-etapa/' + opdetregprod_id);
    $('#modalEtiquetaEtapa').modal('show');
}

function imprimirEtiquetaEtapa() {
    var iframe = document.getElementById('ifrEtiquetaEtapa');
    if (iframe && iframe.contentWindow) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }
}

/* El cierre de este modal lo maneja general.js, que ademas de limpiar el
   iframe distingue el cierre de verdad del cierre temporal para mostrar la
   tarja de pallet. Habia aqui una copia reducida que limpiaba siempre: al
   volver de la tarja la etiqueta aparecia en blanco y sin su boton. */

function buscarTrazabilidad() {
    var params = {
        nrofactura:   $("#nrofactura").val(),
        nroguia:      $("#nroguia").val(),
        notaventa_id: $("#notaventa_id").val(),
        // OT y OP: entrada para la produccion que no viene de una nota de venta
        ot_id:       $("#ot_id").val(),
        op_id:       $("#op_id").val(),
        lote_id:     $("#lote_id").val(),
        producto_id: $("#producto_id").val(),
        fechad:      $("#fechad").val(),
        fechah:      $("#fechah").val()
    };

    var $cont = $("#trz-resultados");
    $cont.html('<div class="trz-empty"><i class="fa fa-spinner fa-spin"></i> Buscando...</div>');

    $.get("/trazabilidaddocumento/buscar", params)
        .done(function (resp) {
            renderResultados(resp.items || [], resp.nv_info, resp.ot_info, resp.op_info, resp.cadenas || []);
        })
        .fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : "Error al buscar la trazabilidad.";
            $cont.html('<div class="trz-empty" style="color:#a93226;"><i class="fa fa-exclamation-triangle"></i> ' + msg + '</div>');
        });
}

// Aviso del estado de la NV: aclara si no existe, si no tiene OT creada, o
// que OT(s) tiene y en que estado. Sin esto, una NV sin OT devolvia "sin
// resultados" sin explicar el motivo.
function renderAvisoNv(nv, hayItems) {
    if (!nv) return '';

    if (!nv.existe) {
        return '<div class="trz-empty" style="color:#a93226;border-left:3px solid #a93226;padding-left:10px;">' +
               '<i class="fa fa-exclamation-triangle"></i> La Nota de Venta <strong>' + nv.notaventa_id +
               '</strong> no existe.</div>';
    }

    if (!nv.ots.length) {
        return '<div class="trz-empty" style="color:#b7600a;border-left:3px solid #f39c12;padding-left:10px;">' +
               '<i class="fa fa-exclamation-triangle"></i> La Nota de Venta <strong>' + nv.notaventa_id +
               '</strong> existe pero <strong>no tiene ninguna OT creada</strong>, por lo que aun no hay produccion ni lotes que trazar.</div>';
    }

    // La NV tiene OT: no se muestra panel aparte. El estado de cada OT se ve
    // dentro de la cadena de trazabilidad, junto a su propio chip (renderItem).
    // Solo se avisa si ninguna OT llego a generar OP, porque en ese caso la
    // busqueda no devuelve lotes y conviene explicar por que.
    var conOp = nv.ots.filter(function (o) { return o.con_op; }).length;
    if (conOp === 0) {
        var det = nv.ots.map(function (o) {
            if (o.anulada)        return 'OT-' + o.id + ' anulada';
            if (o.rechazada)      return 'OT-' + o.id + ' rechazada';
            if (!o.aprobada)      return 'OT-' + o.id + ' pendiente de aprobar';
            return 'OT-' + o.id + ' aprobada pero sin OP';
        }).join(', ');
        return avisoNaranja('La Nota de Venta <strong>' + nv.notaventa_id +
                            '</strong> tiene OT pero aun no hay produccion: ' + det + '.');
    }

    /* Cuarto caso, el que faltaba: hay OT y hay OP, pero todavia no se registro
       produccion. Esta pantalla traza desde los LOTES hacia arriba, asi que sin
       un opdetregprod no dibuja nada y quedaba solo el "Sin resultados"
       generico, que hace pensar que la NV no tiene trazabilidad cuando la tiene
       hasta la OP. Solo se muestra cuando la busqueda no devolvio nada: si hay
       lotes, la cadena ya se ve y el aviso sobraria. */
    if (!hayItems) {
        var opsNv = [];
        nv.ots.forEach(function (o) { opsNv = opsNv.concat(o.ops_det || []); });
        return avisoNaranja('La Nota de Venta <strong>' + nv.notaventa_id + '</strong> ' +
                            textoAvanceOts(nv.ots) + '. ' + cierreSinLotes(opsNv));
    }
    return '';
}

/* Frase final de los avisos. Se separa porque la razon de que no haya nada que
   mostrar no siempre es la misma: con 0 etapas producidas es que la produccion
   no ha empezado, pero si ya hay etapas con lote y aun asi la busqueda vino
   vacia, el motivo son los otros filtros. Decir "aun no se ha registrado
   produccion" en ese segundo caso se contradice con el propio recuento que va
   dos palabras antes. */
function cierreSinLotes(ops) {
    var producido = (ops || []).some(function (p) { return p.etapas_con_lote > 0; });
    if (producido) {
        return 'No hay lotes que coincidan con los filtros indicados.';
    }
    return '<strong>Aun no se ha registrado produccion</strong>, por eso no hay lotes que trazar.';
}

/* Caja de aviso naranja, el mismo formato que ya usaban los tres avisos de la
   nota de venta. Se extrae para no repetir el estilo en cada caso nuevo. */
function avisoNaranja(html) {
    return '<div class="trz-empty" style="color:#b7600a;border-left:3px solid #f39c12;padding-left:10px;">' +
           '<i class="fa fa-exclamation-triangle"></i> ' + html + '</div>';
}

/* "tiene la OT-13 aprobada y la OP-11 creada (0 de 6 etapas con produccion)".
   El avance se nombra en etapas porque es la unidad en la que el operario
   registra: una OP con 6 etapas y 2 trabajadas esta a medio camino, y decir
   solo "sin lotes" no lo distinguiria de una recien programada. */
function textoAvanceOts(ots) {
    return ots.map(function (o) {
        var t = 'tiene la OT-' + o.id + ' ';
        if (o.anulada)        { t += 'anulada'; }
        else if (o.rechazada) { t += 'rechazada'; }
        else if (!o.aprobada) { t += 'pendiente de aprobar'; }
        else                  { t += 'aprobada'; }
        var ops = o.ops_det || [];
        if (ops.length) { t += ' y ' + textoAvanceOps(ops); }
        return t;
    }).join('; ');
}

function textoAvanceOps(ops) {
    return ops.map(function (p) {
        var t = 'la OP-' + p.id + ' creada (' + p.etapas_con_lote + ' de ' + p.etapas +
                ' etapas con produccion aprobada';
        /* Los registros en curso cuentan aparte: hay trabajo hecho que todavia
           no es lote porque el supervisor no lo aprobo, y sin decirlo parece
           que nadie toco la OP. */
        if (p.etapas_en_curso > 0) {
            t += ', ' + p.etapas_en_curso + ' pendiente(s) de aprobar';
        }
        return t + ')';
    }).join(', ');
}

/* Aviso entrando por OT: misma idea que el de la nota de venta. */
function renderAvisoOt(ot, hayItems) {
    if (!ot) return '';
    if (!ot.existe) {
        return '<div class="trz-empty" style="color:#a93226;border-left:3px solid #a93226;padding-left:10px;">' +
               '<i class="fa fa-exclamation-triangle"></i> La Orden de Trabajo <strong>' + ot.ot_id +
               '</strong> no existe.</div>';
    }
    if (hayItems) return '';

    var t = 'La Orden de Trabajo <strong>' + ot.ot_id + '</strong> ';
    if (ot.anulada)        { t += 'esta anulada'; }
    else if (ot.rechazada) { t += 'esta rechazada'; }
    else if (!ot.aprobada) { t += 'esta pendiente de aprobar'; }
    else                   { t += 'esta aprobada'; }
    if (ot.notaventa_id)   { t += ' (Nota de Venta ' + ot.notaventa_id + ')'; }

    var ops = ot.ops_det || [];
    if (!ops.length) {
        /* "y", no "pero": con una OT anulada o rechazada no tener OP es lo
           esperado, y el "pero" la presentaba como una anomalia. */
        t += ' y <strong>aun no tiene OP creada</strong>, por eso no hay lotes que trazar.';
    } else {
        t += ', tiene ' + textoAvanceOps(ops) + '. ' + cierreSinLotes(ops);
    }
    return avisoNaranja(t);
}

/* Aviso entrando por OP. */
function renderAvisoOp(op, hayItems) {
    if (!op) return '';
    if (!op.existe) {
        return '<div class="trz-empty" style="color:#a93226;border-left:3px solid #a93226;padding-left:10px;">' +
               '<i class="fa fa-exclamation-triangle"></i> La Orden de Produccion <strong>' + op.op_id +
               '</strong> no existe.</div>';
    }
    if (hayItems) return '';

    var t = 'La Orden de Produccion <strong>' + op.op_id + '</strong> pertenece a la OT-' + op.ot_id;
    if (op.notaventa_id) { t += ' (Nota de Venta ' + op.notaventa_id + ')'; }
    if (op.detalle) {
        t += ' y esta creada con ' + op.detalle.etapas + ' etapa(s): ' +
             op.detalle.etapas_con_lote + ' con produccion aprobada';
        if (op.detalle.etapas_en_curso > 0) {
            t += ' y ' + op.detalle.etapas_en_curso + ' pendiente(s) de aprobar';
        }
        t += '. ' + cierreSinLotes([op.detalle]);
    } else {
        t += '. ' + cierreSinLotes([]);
    }
    return avisoNaranja(t);
}

function renderResultados(items, nvInfo, otInfo, opInfo, cadenas) {
    var $cont = $("#trz-resultados");
    /* hayItems se pasa a los avisos para que el de "sin produccion todavia" no
       aparezca cuando la cadena ya se dibuja: ahi el estado se ve en la propia
       tarjeta y repetirlo arriba solo haria ruido. */
    var hayItems = !!items.length;
    var aviso = renderAvisoNv(nvInfo, hayItems)
              + renderAvisoOt(otInfo, hayItems)
              + renderAvisoOp(opInfo, hayItems);

    if (!items.length) {
        /* Sin lotes, pero con la cadena NV -> OT -> OP: se pinta igualmente,
           con los chips clicables y las etapas pendientes. El aviso queda
           arriba explicando por que no hay lotes. */
        var sinLotes = (cadenas || []).map(renderItemSinLotes).join('');
        /* Con aviso no se agrega el "Sin resultados" generico: el aviso ya dice
           por que no hay nada, y las dos cajas juntas se contradecian a la
           vista. Sin aviso (factura, guia, lote, producto) se mantiene igual. */
        $cont.html((aviso + sinLotes) ||
            '<div class="trz-empty"><i class="fa fa-inbox"></i> Sin resultados para los filtros indicados.</div>');
        return;
    }

    var html = aviso;
    agruparPorOp(items).forEach(function (grupo) {
        html += renderItem(grupo);
    });

    /* Las OP sin ningun lote se pintan TAMBIEN cuando hay tarjetas. Antes solo
       salian si la busqueda no devolvia nada, asi que una nota de venta con dos
       OP -una produciendo y otra sin empezar- mostraba la primera y escondia la
       segunda, que es justo la que hay que ver para saber que queda pendiente.
       Van debajo y con su propio titulo para que no se confundan con lo
       producido; el servidor ya excluyo de esta lista las OP que tienen lote. */
    if ((cadenas || []).length) {
        html += '<div class="trz-sinprod-titulo" style="margin:18px 0 8px; padding-top:12px;'
              + ' border-top:1px solid #ddd; font-weight:bold; color:#8a6d3b;">'
              + '<i class="fa fa-hourglass-half"></i> '
              + cadenas.length + (cadenas.length === 1
                    ? ' orden de producción sin producción registrada'
                    : ' órdenes de producción sin producción registrada')
              + '</div>';
        html += cadenas.map(renderItemSinLotes).join('');
    }

    $cont.html(html);
}

/* Una orden de producción es UNA trazabilidad, aunque tenga varios puntos de
   partida. La OP 6 entra con dos lotes de materia prima (34 y 43): son dos
   ramas del mismo proceso, no dos procesos, y salían como dos tarjetas
   separadas repitiendo la misma cabecera NV / OT / OP.
   Aquí se juntan los resultados de una misma OP en una sola tarjeta, con sus
   raíces como ramas hermanas del árbol. Una OP corresponde a un único ítem de
   la OT, así que todas comparten producto, OT y nota de venta. */
function agruparPorOp(items) {
    var porOp  = {};
    var orden  = [];

    items.forEach(function (it) {
        var k = it.op_id;
        if (!porOp[k]) {
            // El primero aporta la cabecera; los demás suman sus raíces
            porOp[k] = $.extend({}, it, { raices: [], kgtotal: 0, canttotal: 0 });
            orden.push(k);
        }
        porOp[k].raices.push(it);
        porOp[k].kgtotal   += parseFloat(it.kgprod)   || 0;
        porOp[k].canttotal += parseFloat(it.cantprod) || 0;
    });

    return orden.map(function (k) { return porOp[k]; });
}

function fechaCorta(fh) {
    if (!fh) return '';
    var s = String(fh).substring(0, 16);
    if (s.length < 10) return s;
    return s.substring(8,10) + '/' + s.substring(5,7) + '/' + s.substring(0,4) +
           (s.length > 10 ? ' ' + s.substring(11,16) : '');
}

/* Cadena de chips NV -> OT -> OP. Se extrae de renderItem() porque la usan dos
   sitios: la tarjeta de un lote y la tarjeta de una OP que todavia no produjo
   nada. Deben verse y comportarse igual -mismos colores, mismos PDF al hacer
   clic-, asi que el codigo tiene que ser el mismo y no una copia.
   El chip de OP es opcional: una OT sin OP corta la cadena ahi. */
function renderFlow(it) {
    var flow = '<div class="trz-flow">';
    if (it.notaventa_id) {
        flow += '<a href="javascript:void(0)" class="trz-chip purple" style="cursor:pointer;" ' +
            'onclick="genpdfNV(' + it.notaventa_id + ',1)" title="Nota de Venta">' +
            '<i class="fa fa-file-text-o"></i> NV-' + it.notaventa_id +
        '</a>';
        flow += '<span class="trz-arrow"><i class="fa fa-long-arrow-right"></i></span>';
    }
    // Estado de la OT junto a su chip: solo se anota cuando NO esta aprobada,
    // para no ensuciar la cadena en el caso normal.
    var otCls = 'blue', otNota = '', otTitle = 'Orden de Trabajo';
    if (it.ot_anulada)        { otCls = 'red';    otNota = ' (anulada)';              otTitle = 'Orden de Trabajo — anulada'; }
    else if (it.ot_rechazada) { otCls = 'red';    otNota = ' (rechazada)';            otTitle = 'Orden de Trabajo — rechazada'; }
    else if (!it.ot_aprobada) { otCls = 'orange'; otNota = ' (pend. aprobación)';     otTitle = 'Orden de Trabajo — pendiente de aprobación'; }

    flow += '<a href="javascript:void(0)" class="trz-chip ' + otCls + '" style="cursor:pointer;" ' +
        'onclick=\'genpdf(' + it.ot_id + ',"","ver-pdf-ot","/ot/exportPdf/' + it.ot_id + '")\' title="' + otTitle + '">' +
        '<i class="fa fa-clipboard"></i> OT-' + it.ot_id + otNota +
    '</a>';
    if (it.op_id) {
        flow += '<span class="trz-arrow"><i class="fa fa-long-arrow-right"></i></span>';
        flow += '<a href="javascript:void(0)" class="trz-chip blue" style="cursor:pointer;" ' +
            'onclick=\'genpdf(' + it.op_id + ',"","ver-pdf-op","/op/exportPdf/' + it.op_id + '")\' title="Orden de Producción">' +
            '<i class="fa fa-cogs"></i> OP-' + it.op_id +
        '</a>';
    }
    flow += '</div>';
    return flow;
}

/* Tarjeta para una cadena SIN lotes: la NV, la OT y la OP existen y se pueden
   abrir, pero aun no se registro produccion. Antes este caso no pintaba nada
   -ni siquiera los chips- porque la pantalla arranca el dibujo desde el lote.
   Debajo de la cadena van las etapas de la OP, que es lo que falta por hacer. */
function renderItemSinLotes(c) {
    var etapas = c.etapas_det || [];
    var filas = etapas.map(function (e) {
        var estado, color;
        if (e.lotes > 0)        { estado = 'producida';           color = '#1a6b1a'; }
        else if (e.en_curso > 0){ estado = 'registrada, pendiente de aprobar'; color = '#c0691a'; }
        else                    { estado = 'sin registrar';       color = '#8a99aa'; }
        return '<div style="display:flex; gap:8px; padding:3px 0; border-bottom:1px solid #f0f2f5;">' +
                 '<span style="width:22px; color:#8a99aa;">' + (e.orden !== null ? e.orden : '·') + '</span>' +
                 '<span style="flex:1; font-weight:600;">' + e.etapa_nombre + '</span>' +
                 '<span style="color:#8a99aa;">' + MASKLA(e.kg, 2) + ' kg</span>' +
                 '<span style="width:200px; text-align:right; color:' + color + ';">' + estado + '</span>' +
               '</div>';
    }).join('');

    var cab;
    if (!c.op_id) {
        cab = '<span class="lote-tag" style="background:#f39c12;">' +
              '<i class="fa fa-clock-o"></i> Sin OP</span>';
    } else {
        cab = '<span class="lote-tag" style="background:#f39c12;">' +
              '<i class="fa fa-clock-o"></i> Sin producción</span>';
    }

    return '<div class="trz-item">' +
        '<div class="trz-item-header">' +
            cab +
            '<span style="font-weight:600;">' +
                (c.producto_nombre || (c.producto_id ? ('Prod. ' + c.producto_id) : 'OT sin OP')) +
            '</span>' +
            (c.op_id
                ? '<span style="color:#8a99aa; font-size:11px;">' +
                      c.etapas_con_lote + ' de ' + c.etapas + ' etapas producidas' +
                  '</span>'
                : '') +
            (c.op_id
                ? '<span style="margin-left:auto; text-align:right; font-size:11px; color:#8a99aa;">' +
                      MASKLA(c.kgprod, 2) + ' kg &nbsp;/&nbsp; ' + MASKLA(c.cantprod, 0) + ' u.<br>programados' +
                  '</span>'
                : '') +
        '</div>' +
        '<div class="trz-item-body">' +
            renderFlow(c) +
            (filas
                ? '<div class="trz-lotes-title"><i class="fa fa-industry"></i> Etapas de la orden de producción</div>' + filas
                : '') +
        '</div>' +
    '</div>';
}

function renderItem(it) {
    var flow = renderFlow(it);

    // .trz-item es la TARJETA del resultado (borde, sombra, fondo blanco), no
    // una rama del arbol: son clases distintas y no deben confundirse.
    /* La tarjeta puede agrupar varios puntos de partida de la misma OP. Con uno
       solo la cabecera sigue mostrando su lote, como siempre; con varios se
       indica cuántos son, porque un único número de lote seria enganoso. */
    var raices  = it.raices || [it];
    var varias  = raices.length > 1;
    var kgCab   = varias ? it.kgtotal   : it.kgprod;
    var cantCab = varias ? it.canttotal : it.cantprod;

    var etiqueta;
    if (varias) {
        etiqueta = '<span class="lote-tag"><i class="fa fa-tag"></i> ' +
                   raices.length + ' lotes de inicio</span>';
    } else {
        etiqueta = '<a href="javascript:void(0)" onclick="verEtiquetaEtapa(' + it.lote_id + ')" ' +
                'title="Ver etiqueta — Lote de producción ' + (it.lote_codigo || it.lote_id) + '" class="lote-tag" style="color:#fff;">' +
                '<i class="fa fa-tag"></i> Lote ' + (it.lote_codigo || it.lote_id) +
            '</a>';
    }

    var html = '<div class="trz-item">' +
        '<div class="trz-item-header">' +
            etiqueta +
            '<span style="font-weight:600;">' + (it.producto_nombre || ('Prod. ' + it.producto_id)) + '</span>' +
            '<span style="color:#8a99aa; font-size:11px;">' + (it.etapa_nombre || '—') + '</span>' +
            '<span style="margin-left:auto; text-align:right; font-size:11px; color:#8a99aa;">' +
                MASKLA(kgCab, 2) + ' kg &nbsp;/&nbsp; ' + MASKLA(cantCab, 0) + ' u.<br>' +
                fechaCorta(it.aprobfechahora) +
            '</span>' +
        '</div>' +
        '<div class="trz-item-body">' +
            flow +
            '<div class="trz-lotes-title"><i class="fa fa-industry"></i> Cadena de lotes de producción</div>' +
            raices.map(function (r) { return renderCadenaLotes(r); }).join('') +
        '</div>' +
    '</div>';
    return html;
}

// Aplana el árbol (puede ramificarse, ej. un lote consumido de 2 lotes previos
// que a su vez vienen de un mismo lote más antiguo) en una lista única de
// lotes.
//
// NO se suma nada: lo que se muestra es kgprod, la producción del propio lote,
// que es suya y no cambia porque el lote aparezca en dos ramas. Antes se
// acumulaba el kg del VINCULO con el lote vecino, y eso hacía que el mismo lote
// saliera con una cifra distinta según se entrara a la consulta por el
// principio o por el final de la cadena (medido: 3-3-17 decía 100 kg entrando
// por la guía y 309 kg entrando por la nota de venta; produjo 309).
function aplanarArbolLotes(nodos, campoHijos) {
    var porLote = {};
    (function recorrer(lista) {
        (lista || []).forEach(function (n) {
            if (!porLote[n.lote_id]) {
                porLote[n.lote_id] = {
                    lote_id: n.lote_id,
                    /* La produccion del lote, tal cual: es la misma que lleva
                       impresa su etiqueta. */
                    kgprod: parseFloat(n.kgprod) || 0,
                    /* El codigo OT-OP-Lote viaja con el nodo: sin copiarlo aqui,
                       la cadena mostraba "Lote 3" en vez de "Lote 1-1-3". */
                    lote_codigo: n.lote_codigo,
                    es_temp: n.es_temp, rechazado: n.rechazado, estado: n.estado,
                    etapa_nombre: n.etapa_nombre,
                    despacho: n.despacho || []
                };
            }
            recorrer(n[campoHijos]);
        });
    })(nodos);
    return Object.keys(porLote).map(function (k) { return porLote[k]; })
        .sort(function (a, b) { return a.lote_id - b.lote_id; });
}

// Cadena de lotes respetando la jerarquía real: cada lote cuelga, indentado,
// del lote del que proviene. Antes se mostraba una lista plana ordenada por
// número, y eso perdía la estructura: no se veía que el lote 48 sale del 41,
// ni que una etapa que se divide en dos (una impresión que alimenta a dos
// sellados) abre dos ramas paralelas.
//
// Hacia arriba la cadena se recorre hasta el lote consultado, indentando un
// nivel por eslabón; hacia abajo se despliega el árbol completo.
function renderCadenaLotes(it) {
    // Los orígenes se aplanan: hacia arriba la cadena es lineal y lo que
    // interesa es el recorrido hasta el lote consultado, no sus ramas.
    var antes = aplanarArbolLotes(it.origenes, 'origenes');

    var html     = '';
    var abiertos = 0;

    /* Cada eslabon abre su propia rama (.trz-rama), que es lo que dibuja el
       conector en codo y corta la linea cuando ya no hay nada mas abajo. */
    antes.forEach(function (o) {
        html += '<div class="trz-tree"><div class="trz-rama">' + filaLote(o, false);
        abiertos++;
    });

    /* Si el lote tiene continuación, el despacho real cuelga de los lotes de
       las etapas siguientes, no de este. */
    var aux_tiene_destinos = (it.destinos || []).length > 0;

    html += '<div class="trz-tree"><div class="trz-rama">';
    abiertos++;
    html += filaLote({
        lote_id:      it.lote_id,
        /* Mismo motivo: el nodo se arma a mano y hay que pasarle el codigo. */
        lote_codigo:  it.lote_codigo,
        kgprod:       it.kgprod,
        etapa_nombre: it.etapa_nombre,
        despacho:     aux_tiene_destinos ? [] : (it.despacho || [])
    }, true);

    html += renderRamasLotes(it.destinos);

    // Cada nivel abrio dos divs: el .trz-tree y su .trz-rama
    while (abiertos-- > 0) { html += '</div></div>'; }
    return html;
}

// Ramas hacia abajo, recursivo: los lotes que salen de cada lote se dibujan
// dentro de él, de modo que la indentación muestra de quién viene cada uno.
function renderRamasLotes(nodos) {
    if (!nodos || !nodos.length) { return ''; }

    var html = '<div class="trz-tree">';
    nodos.forEach(function (n) {
        /* El lote y todo lo que cuelga de el van dentro de una misma rama, para
           que el conector en codo apunte al lote y la vertical se corte en el
           ultimo hermano. */
        html += '<div class="trz-rama">';
        html += filaLote(n, false);
        html += renderRamasLotes(n.destinos);
        html += '</div>';
    });
    html += '</div>';
    return html;
}

function filaLote(o, esActual) {
    var html;

    /* Registro todavia en opdetregprodtemp: no es lote, no tiene etiqueta que
       imprimir y no cuelga nada de el. Se muestra con su estado para que se vea
       que la etapa ya esta trabajada pero aun no aprobada. */
    if (o.es_temp) {
        html = '<div class="trz-tree-node">' +
            '<span class="trz-chip ' + (o.rechazado ? 'red' : 'orange') + '" ' +
                'title="Registro de producción ' + (o.lote_codigo || o.lote_id) + ' — ' + o.estado + '">' +
                '<i class="fa fa-hourglass-half"></i> Reg-' + o.lote_id +
            '</span>' +
            '<span style="font-size:11px; color:#8a99aa;">' + (o.etapa_nombre || '—') +
                ' &nbsp;·&nbsp; ' + MASKLA(o.kgprod || 0, 2) + ' kg &nbsp;·&nbsp; ' +
                '<em style="color:' + (o.rechazado ? '#a93226' : '#b7600a') + ';">' + o.estado + '</em>' +
            '</span>' +
        '</div>';
        return html;
    }

    html = '<div class="trz-tree-node' + (esActual ? ' trz-actual' : '') + '">' +
        '<a href="javascript:void(0)" onclick="verEtiquetaEtapa(' + o.lote_id + ')" ' +
            'data-lote="' + o.lote_id + '" title="Ver etiqueta — Lote de producción ' + (o.lote_codigo || o.lote_id) + '" ' +
            'class="trz-chip ' + (esActual ? 'blue' : 'gray') + '" style="cursor:pointer;">' +
            '<i class="fa fa-tag"></i> Lote ' + (o.lote_codigo || o.lote_id) + (esActual ? ' (consultado)' : '') +
        '</a>' +
        /* kgprod y no kg: lo que produjo el lote, no lo que se tomo de el. */
        '<span style="font-size:11px; color:#8a99aa;">' + (o.etapa_nombre || '—') + ' &nbsp;·&nbsp; ' + MASKLA(o.kgprod || 0, 2) + ' kg</span>' +
    '</div>';
    if (o.despacho && o.despacho.length) {
        /* El titulo va fuera del arbol: dentro recibiria un conector propio,
           como si fuera un eslabon mas de la cadena. */
        html += '<div class="trz-lotes-title" style="margin-top:6px; margin-left:16px;">' +
                    '<i class="fa fa-truck"></i> Trazabilidad de despacho</div>' +
                '<div class="trz-tree">' + renderDespacho(o.despacho) + '</div>';
    }
    return html;
}

function renderDespacho(sols) {
    if (!sols || !sols.length) {
        return '<div class="trz-empty">Este lote aún no ha sido despachado.</div>';
    }
    var html = '';
    sols.forEach(function (sol) {
        var cSol = 's' + sol.id;
        html += '<div class="trz-rama">';
        html += '<div class="trz-tree-node">' +
            '<a href="javascript:void(0)" class="trz-chip ' + (sol.anulada ? 'red' : 'orange') + '" ' +
                'style="cursor:pointer;" data-chain="' + cSol + '" ' +
                'onclick="genpdfSD(' + sol.id + ',1)" title="Solicitud de Despacho #' + sol.id + '">' +
                '<i class="fa fa-file-text-o"></i> Sol #' + sol.id + (sol.anulada ? ' (Anulada)' : '') +
            '</a> <small style="color:#8a99aa;">' + fechaCorta(sol.fechahora) + '</small>' +
        '</div>';
        if (sol.ords && sol.ords.length) {
            html += '<div class="trz-tree">';
            sol.ords.forEach(function (ord) {
                var cOrd = cSol + '-o' + ord.id;
                html += '<div class="trz-rama">';
                html += '<div class="trz-tree-node">' +
                    '<a href="javascript:void(0)" class="trz-chip ' + (ord.anulada ? 'red' : 'blue') + '" ' +
                        'style="cursor:pointer;" data-chain="' + cOrd + '" ' +
                        'onclick="genpdfOD(' + ord.id + ',1)" title="Orden de Despacho #' + ord.id + '">' +
                        '<i class="fa fa-truck"></i> Orden #' + ord.id + (ord.anulada ? ' (Anulada)' : '') +
                    '</a> <small style="color:#8a99aa;">' + fechaCorta(ord.fechahora) + '</small>' +
                '</div>';
                if (ord.guias && ord.guias.length) {
                    html += '<div class="trz-tree">';
                    ord.guias.forEach(function (guia) {
                        var cGuia = cOrd + '-g' + guia.id;
                        html += '<div class="trz-rama">';
                        html += '<div class="trz-tree-node">' +
                            '<a href="javascript:void(0)" class="trz-chip ' + (guia.anulada ? 'red' : 'green') + '" ' +
                                'style="cursor:pointer;" data-chain="' + cGuia + '" ' +
                                'onclick="genpdfFACDin(' + guia.id + ',0)" title="Guía N°' + (guia.nrodocto || guia.id) + '">' +
                                '<i class="fa fa-file-pdf-o"></i> Guía N°' + (guia.nrodocto || guia.id) + (guia.anulada ? ' (Anulada)' : '') +
                            '</a> <small style="color:#8a99aa;">' + fechaCorta(guia.fechahora) + '</small>' +
                        '</div>';
                        if (guia.facturas && guia.facturas.length) {
                            html += '<div class="trz-tree">';
                            guia.facturas.forEach(function (fac) {
                                var cFac = cGuia + '-f' + fac.id;
                                html += '<div class="trz-rama">';
                                html += '<div class="trz-tree-node">' +
                                    '<a href="javascript:void(0)" class="trz-chip purple" ' +
                                        'style="cursor:pointer;" data-chain="' + cFac + '" ' +
                                        'onclick="genpdfFACDin(' + fac.id + ',0)" title="Factura N°' + (fac.nrodocto || fac.id) + '">' +
                                        '<i class="fa fa-file-pdf-o"></i> Fac N°' + (fac.nrodocto || fac.id) +
                                    '</a> <small style="color:#8a99aa;">' + fechaCorta(fac.fechahora) + '</small>' +
                                '</div>';
                                if (fac.ncnd && fac.ncnd.length) {
                                    html += '<div class="trz-tree">';
                                    fac.ncnd.forEach(function (n) {
                                        var esNC = n.foliocontrol_id == 5;
                                        html += '<div class="trz-rama">';
                                        html += '<div class="trz-tree-node">' +
                                            '<a href="javascript:void(0)" class="trz-chip gray" ' +
                                                'style="cursor:pointer;" ' +
                                                'onclick="genpdfFACDin(' + n.id + ',0)" title="' + (esNC ? 'NC' : 'ND') + ' N°' + (n.nrodocto || n.id) + '">' +
                                                '<i class="fa fa-file-pdf-o"></i> ' + (esNC ? 'NC' : 'ND') + ' ' + (n.nrodocto || n.id) +
                                            '</a> <small style="color:#8a99aa;">' + fechaCorta(n.fechahora) + '</small>' +
                                        '</div>';
                                        html += '</div>';   // cierra .trz-rama de la NC/ND
                                    });
                                    html += '</div>';
                                }
                                html += '</div>';   // cierra .trz-rama de la factura
                            });
                            html += '</div>';
                        }
                        html += '</div>';   // cierra .trz-rama de la guia
                    });
                    html += '</div>';
                }
                html += '</div>';   // cierra .trz-rama de la orden
            });
            html += '</div>';
        }
        html += '</div>';   // cierra .trz-rama de la solicitud
    });
    return html;
}
