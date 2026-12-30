/* ====================================================================
   APROBAR REGISTRO DE PRODUCCION x LOTE — todas las etapas juntas.

   La pantalla de siempre obliga a elegir una etapa antes de ver nada, asi que
   el supervisor no sabe cuantos registros tiene pendientes hasta entrar etapa
   por etapa. Aqui los ve todos y filtra.

   Aprobar y rechazar NO se reimplementan: van a la misma ruta de siempre,
   opdetregprodtempaprobsup/aprob/{id}, que es donde vive el control de orden,
   la bodega destino, el movimiento de inventario y la trazabilidad. Esta
   pantalla solo decide QUE registro se manda y con que motivo.
   ==================================================================== */

var ARP_TABLA   = null;
var ARP_RECH_ID = null;   // registro que se esta rechazando en el modal
var ARP_ULTIMOS_CARGADOS = false;   // el bloque de abajo se carga al abrirlo, no al entrar
var ARP_RECHAZADOS_CARGADOS = false;  // idem para el de rechazados sin corregir

$(document).ready(function () {

    $('.date-picker').datepicker({
        language      : 'es',
        format        : 'dd/mm/yyyy',
        autoclose     : true,
        todayHighlight: true
    });

    /* Al entrar NO se consulta nada. La consulta recorre media docena de tablas
       y la pantalla puede abrirse solo de paso, asi que se espera a que el
       usuario pulse Consultar. La tabla queda vacia con un aviso. */
    $('#tbody-vacio-aviso').show();

    $('#btnconsultar').on('click', consultar);

    /* Limpiar deja los filtros en blanco pero NO vuelve a consultar: limpiar es
       para empezar de nuevo, no para pedir otra vez lo mismo sin filtros. */
    $('#btnlimpiar').on('click', function () {
        $('#etapaprod_id').val([]);
        if ($('#etapaprod_id').selectpicker) { $('#etapaprod_id').selectpicker('refresh'); }
        $('#operario_id, #sucursal_id').val('');
        if ($('#operario_id').selectpicker) { $('#operario_id, #sucursal_id').selectpicker('refresh'); }
        $('#notaventa_id, #ot_id, #op_id, #producto_idPxP, #fecha_desde, #fecha_hasta').val('');
    });

    /* Los ultimos aprobados se cargan la PRIMERA vez que se abre el bloque, no
       al entrar: el bloque nace colapsado y consultarlo de entrada seria otra
       consulta que nadie pidio. Despues de aprobar se recarga solo. */
    $('#box-ultimos').find('[data-widget="collapse"]').on('click', function () {
        if (!ARP_ULTIMOS_CARGADOS) {
            cargarUltimos();
        }
    });

    /* Lo mismo con los rechazados sin corregir: nace colapsado y se consulta la
       primera vez que se abre. */
    $('#box-rechazados').find('[data-widget="collapse"]').on('click', function () {
        if (!ARP_RECHAZADOS_CARGADOS) {
            cargarRechazados();
        }
    });

    /* Solo digitos en los campos de codigo; coma tambien en producto, que
       admite una lista. */
    $('#notaventa_id, #ot_id, #op_id').on('input', function () {
        $(this).val($(this).val().replace(/[^0-9]/g, ''));
    });
    $('#producto_idPxP').on('input', function () {
        $(this).val($(this).val().replace(/[^0-9,]/g, ''));
    });

    /* Buscar producto: mismo patron que reportccmuestra y reportinvmov. */
    $('#btnbuscarproducto').on('click', function () {
        $(".input-sm").val('');
        var aux_id = $('#producto_idPxP').val();
        $('#tabla-data-productos').DataTable().ajax
            .url('producto/productobuscarpage/?cliente_id=&sucursal_id=&producto_id=').load();

        if (aux_id == null || aux_id.length === 0 || /^\s+$/.test(aux_id)) {
            $('#divprodselec').hide();
            $('#productos').html('');
        } else {
            var arr = aux_id.split(',');
            $('#productos').html('');
            for (var i = 0; i < arr.length; i++) {
                $('#productos').append("<option value='" + arr[i] + "' selected>" + arr[i] + "</option>");
            }
            $('#divprodselec').show();
        }
        $('#myModalBuscarProd').modal('show');
    });

    /* Rechazar: el motivo es obligatorio. Se valida aqui y el boton no envia
       nada hasta que haya texto. */
    $('#btnrechazarRP').on('click', function () {
        var aux_obs = $.trim($('#rp-rech-obs').val());
        if (aux_obs === '') {
            $('#rp-rech-error').show();
            $('#rp-rech-obs').focus();
            return;
        }
        /* Cinturon: maxlength frena al teclear y al pegar, pero no a un valor
           puesto por codigo. La columna es varchar y con MySQL en modo estricto
           un texto mas largo aborta el guardado. */
        aux_obs = aux_obs.substring(0, maxlenMotivoRP());
        $('#rp-rech-error').hide();
        enviarAprobacion(ARP_RECH_ID, 3, aux_obs, null);
        $('#modalRechazarRP').modal('hide');
    });

    $('#rp-rech-obs').on('input', function () {
        if ($.trim($(this).val()) !== '') { $('#rp-rech-error').hide(); }
        pintarContadorRP();
    });
});

/* ------------------------------------------------------------------ filtros */
function datosFiltros() {
    var aux_etapas = $('#etapaprod_id').val() || [];
    return '?etapaprod_id='  + encodeURIComponent(aux_etapas.join(','))
         + '&operario_id='   + $('#operario_id').val()
         + '&sucursal_id='   + $('#sucursal_id').val()
         + '&notaventa_id='  + $('#notaventa_id').val()
         + '&ot_id='         + $('#ot_id').val()
         + '&op_id='         + $('#op_id').val()
         + '&producto_idPxP=' + encodeURIComponent($('#producto_idPxP').val())
         + '&fecha_desde='   + encodeURIComponent($('#fecha_desde').val())
         + '&fecha_hasta='   + encodeURIComponent($('#fecha_hasta').val());
}

function consultar() {
    /* El aviso de "pulse Consultar" se quita en cuanto hay una consulta: a
       partir de aqui manda DataTables, que pinta su propio mensaje cuando no
       encuentra nada. */
    $('#tbody-vacio-aviso').remove();

    /* Una sola peticion: trae las filas Y los totales. */
    configurarTabla('/aprobregprodlotepage' + datosFiltros());
}

/* Totales a partir de lo que la tabla ya tiene cargado, sin pedir nada al
   servidor. Se usa al consultar y cada vez que se aprueba o rechaza. */
function pintarTotales(aux_total, aux_kg, aux_bloq) {
    $('#tot-total').text(aux_total);
    $('#tot-kg').text(MASKLA(aux_kg, 2));
    $('#tot-bloq').text(aux_bloq);
}

function recalcularTotales() {
    if (!ARP_TABLA) { return; }
    var aux_kg = 0, aux_bloq = 0, aux_n = 0;
    ARP_TABLA.rows().data().each(function (d) {
        aux_n++;
        aux_kg += parseFloat(d.kgprod) || 0;
        if (!(d.puede_aprobar == 1 || d.puede_aprobar === true)) { aux_bloq++; }
    });
    pintarTotales(aux_n, aux_kg, aux_bloq);
}

/* --------------------------------------------- rechazados sin corregir */
function cargarRechazados() {
    $.ajax({
        url : '/aprobregprodlote/rechazados',
        type: 'GET',
        success: function (resp) {
            var aux_filas = resp.data || [];

            if (resp.total > 0) {
                $('#rech-contador').text(resp.total).show();
            } else {
                $('#rech-contador').hide();
            }

            if (!aux_filas.length) {
                $('#tbody-rechazados').html('<tr><td colspan="11" class="text-muted">No hay registros rechazados esperando corrección en sus etapas.</td></tr>');
                ARP_RECHAZADOS_CARGADOS = true;
                return;
            }

            var h = '';
            for (var i = 0; i < aux_filas.length; i++) {
                var f = aux_filas[i];
                /* Los que llevan varios dias se marcan: un rechazo olvidado es
                   produccion que nadie esta rehaciendo. */
                var aux_dias = parseInt(f.dias, 10) || 0;
                var aux_cls  = aux_dias >= 3 ? ' style="background:#fdf3f2;"' : '';
                h += '<tr' + aux_cls + '>'
                   + '<td><strong>#' + f.id + '</strong></td>'
                   + '<td>' + (f.fecha_txt || '') + '</td>'
                   + '<td>' + (aux_dias >= 3
                        ? '<span class="label label-danger">' + aux_dias + '</span>'
                        : aux_dias) + '</td>'
                   + '<td>' + (f.etapaprod_nombre || '') + '</td>'
                   + '<td>' + f.producto_id + '</td>'
                   + '<td>' + (f.producto_nombre || '') + '</td>'
                   + '<td class="text-right">' + MASKLA(f.kgprod, 2) + '</td>'
                   + '<td>' + (f.op_id || '') + '</td>'
                   + '<td>' + (f.operario_nombre || '') + '</td>'
                   + '<td>' + (f.registro_nombre || '') + '</td>'
                   + '<td><small>' + (f.aprobobs || '<span class="text-muted">sin motivo</span>') + '</small></td>'
                   + '</tr>';
            }

            /* El servidor devuelve como mucho 50: si hay mas, se dice. */
            if (resp.total > aux_filas.length) {
                h += '<tr><td colspan="11" class="text-muted">'
                   + 'Se muestran los ' + aux_filas.length + ' más recientes de ' + resp.total + '.'
                   + '</td></tr>';
            }

            $('#tbody-rechazados').html(h);
            ARP_RECHAZADOS_CARGADOS = true;
        },
        error: function () {
            $('#tbody-rechazados').html('<tr><td colspan="11" class="text-muted">No se pudo cargar.</td></tr>');
        }
    });
}

/* ------------------------------------------------------- ultimos aprobados */
function cargarUltimos() {
    $.ajax({
        url : '/aprobregprodlote/ultimos',
        type: 'GET',
        success: function (resp) {
            var aux_filas = resp.data || [];
            if (!aux_filas.length) {
                $('#tbody-ultimos').html('<tr><td colspan="10" class="text-muted">Todavía no hay registros aprobados en sus etapas.</td></tr>');
                ARP_ULTIMOS_CARGADOS = true;
                return;
            }
            var h = '';
            for (var i = 0; i < aux_filas.length; i++) {
                var f = aux_filas[i];
                /* Lo aprobado por uno mismo se marca: la pregunta que resuelve
                   este bloque es "cual acabo de aprobar yo". */
                h += '<tr' + (f.es_mio == 1 ? ' style="background:#f4fbf4;"' : '') + '>'
                   + '<td><strong>' + (f.lote_codigo || f.lote_id) + '</strong></td>'
                   + '<td>' + (f.fecha_txt || '') + '</td>'
                   + '<td>' + (f.etapaprod_nombre || '') + '</td>'
                   + '<td>' + f.producto_id + '</td>'
                   + '<td>' + (f.producto_nombre || '') + '</td>'
                   + '<td class="text-right">' + MASKLA(f.kgprod, 2) + '</td>'
                   + '<td>' + (f.op_id || '') + '</td>'
                   + '<td>' + (f.operario_nombre || '') + '</td>'
                   + '<td>' + (f.aprobo_nombre || ('usuario ' + f.aprobusu_id))
                   + (f.es_mio == 1 ? ' <span class="label label-success" style="font-size:10px;">yo</span>' : '')
                   + '</td>'
                   + '<td><a class="btn-accion-tabla btn-sm tooltipsC" title="Ver etiqueta del lote ' + (f.lote_codigo || f.lote_id) + '"'
                   + ' onclick="verEtiquetaEtapaConPermiso(' + f.lote_id + ', \'ver-etiqueta-registro-produccion\')">'
                   + '<i class="fa fa-fw fa-tag"></i></a>'
                   /* Segundo icono SOLO si la etapa emite tarja: desde aqui se
                      reimprime sin tener que volver a aprobar nada, que es lo
                      que hacia falta cuando se cerraba el aviso del momento. */
                   + (f.imprime_tarja == 1
                        ? ' <a class="btn-accion-tabla btn-sm tooltipsC" title="Imprimir tarja de pallet del lote ' + (f.lote_codigo || f.lote_id) + '"'
                          + ' onclick="abrirTarjaPallet(' + f.lote_id + ')">'
                          + '<i class="fa fa-fw fa-file-text-o text-green"></i></a>'
                        : '')
                   + '</td>'
                   + '</tr>';
            }
            $('#tbody-ultimos').html(h);
            ARP_ULTIMOS_CARGADOS = true;
        },
        error: function () {
            $('#tbody-ultimos').html('<tr><td colspan="10" class="text-muted">No se pudo cargar.</td></tr>');
        }
    });
}

/* ------------------------------------------------------------------- tabla */
function configurarTabla(url) {
    if ($.fn.DataTable.isDataTable('#tabla-data')) {
        /* Solo se destruye la instancia; el <thead> se conserva. */
        $('#tabla-data').DataTable().destroy();
    }

    ARP_TABLA = $('#tabla-data').DataTable({
        'paging'      : true,
        'lengthChange': true,
        'searching'   : true,
        'ordering'    : true,
        'info'        : true,
        'autoWidth'   : false,
        'processing'  : true,
        /* Paginado en el NAVEGADOR, no en el servidor. Con serverSide el SQL se
           ejecutaba entero en cada clic de pagina, orden o busqueda -no lleva
           LIMIT: las filas se traen todas y se recortan en PHP-, asi que lo
           unico que conseguia era repetir la consulta. Asi se trae una vez y el
           resto es instantaneo. Son los pendientes de aprobar: decenas, no
           miles. Si algun dia fueran miles, lo que toca es paginar de verdad en
           MySQL, no volver a esto. */
        'serverSide'  : false,
        'ajax'        : {
            url    : url,
            /* La misma respuesta trae los totales de la cabecera: pedirlos
               aparte era ejecutar la consulta completa otra vez. */
            dataSrc: function (json) {
                if (json.totales) {
                    pintarTotales(json.totales.total, json.totales.kgprod, json.totales.bloqueados);
                }
                return json.data;
            }
        },
        /* Por el ID, que ahora es la columna 1: la 0 son los botones. */
        'order'       : [[1, 'desc']],
        'columns'     : [
            /* La accion va primera y no se ordena por ella. */
            {defaultContent: ``, orderable: false},   // 0  aprobar / rechazar
            {data: 'id'},                             // 1
            {data: 'etapaprod_nombre'},               // 2
            /* Trazabilidad NV/OT/OP. Lleva data y render para que el buscador la
               encuentre: era {defaultContent} y el HTML lo pinta createdRow, asi
               que DataTables no tenia ningun valor con el que filtrar y escribir
               el numero de nota de venta, de OT o de OP no devolvia nada. Se
               ordena por el numero de OT, que es el que manda en la celda. */
            {data: 'ot_id', render: function (d, type, row) {
                if (type === 'sort' || type === 'type') { return parseFloat(row.ot_id) || 0; }
                if (type === 'filter') {
                    return (row.notaventa_ids || '') + ' ' + (row.ot_id || '')
                         + ' ' + (row.op_id || '');
                }
                return d;
            }},                                       // 3  trazabilidad NV/OT/OP
            /* Codigo y nombre del producto en una sola celda. El render agrega el
               nombre al texto que se busca y se ordena: si no, al escribir el
               nombre en el buscador no encontraria nada, porque el dato de la
               columna es el codigo. */
            {data: 'producto_id', render: function (d, type, row) {
                if (type === 'filter' || type === 'sort') {
                    return (row.producto_id || '') + ' ' + (row.producto_nombre || '');
                }
                return d;
            }},                                       // 4
            {data: 'razonsocial'},                    // 5
            /* Avance acumulado de la OP: recibido / procesado / scrap. Eran tres
               columnas para un dato que se lee junto. Se ordena por lo recibido. */
            {data: 'opdet_kgrec', render: function (d, type, row) {
                if (type === 'sort' || type === 'type') { return parseFloat(d) || 0; }
                if (type === 'filter') {
                    return (row.opdet_kgrec || '') + ' ' + (row.opdet_kgprod || '') + ' ' + (row.opdet_kgscrap || '');
                }
                return d;
            }},                                       // 6
            {data: 'kgprod'},                         // 7
            {data: 'kgscrap'},                        // 8
            {data: 'kgsaldo'},                        // 9
            {data: 'updatednum_at', className: "ocultar"}, // 10
            /* Maquina y operario comparten celda: son la misma pregunta -quien lo
               hizo-. El render deja los dos en el texto buscable. */
            {data: 'maquina_nombre', render: function (d, type, row) {
                if (type === 'filter' || type === 'sort') {
                    return (row.maquina_nombre || '') + ' ' + (row.operario_nombre || '');
                }
                return d;
            }},                                       // 11
            {data: 'fecharegistro_txt'},              // 12
            {defaultContent: ``}                      // 13 cierre UM
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        "createdRow": function (row, data, index) {
            $(row).attr('id', 'fila' + data.id);
            $(row).attr('name', 'fila' + data.id);
            $(row).attr('updated_at', data.updatednum_at);

            // Muestra fisica para CC: mismo resaltado que la pantalla de siempre
            if (data.es_muestra == 1) {
                $(row).css('background', '#fff3e0');
                var idCell = $('td', row).eq(1);
                idCell.html(idCell.text()
                    + '<br><span class="label" style="background:#e65100;color:#fff;font-size:10px;padding:2px 5px;">'
                    + '<i class="fa fa-flask"></i> MUESTRA CC</span>');
            }

            /* Trazabilidad: NV (puede ser mas de una), OT y OP, cada una rotulada
               y en SU linea. Antes eran cinco numeros pelados y seguidos -NV, OT,
               item de OT, OP y el propio registro- sin etiqueta que dijera cual
               era cual, y la columna quedaba muy ancha; los dos de detalle
               abrian EL MISMO PDF que el de al lado, asi que no llevaban a
               ninguna parte distinta, y el quinto era data.id, que ya se ve en la
               columna ID. Los numeros de item no se pierden: van en el title.
               Mismo formato que opdetregprodtemp/index01 y listaropdet. */
            var aux_text = '';
            if (data.notaventa_ids) {
                var aux_nvs = String(data.notaventa_ids).split(',');
                for (var n = 0; n < aux_nvs.length; n++) {
                    aux_text += `<a class="btn-accion-tabla btn-sm tooltipsC" title="Nota de Venta ${aux_nvs[n]}" onclick="genpdfNV(${aux_nvs[n]},1)" style="padding-left:0px; display:block;">
                        NV${aux_nvs[n]}
                    </a>`;
                }
            }
            aux_text += `
                <a class="btn-accion-tabla btn-sm tooltipsC" title="Orden de Trabajo ${data.ot_id} - item ${data.otdet_id}" onclick='genpdf(${data.ot_id},"","ver-pdf-ot","/ot/exportPdf/${data.ot_id}")' style="padding-left:0px; display:block;">
                    OT${data.ot_id}
                </a>
                <a class="btn-accion-tabla btn-sm tooltipsC" title="Orden de Produccion ${data.op_id} - item ${data.opdet_id}" onclick='genpdf(${data.op_id},"","ver-pdf-op","/op/exportPdf/${data.op_id}")' style="padding-left:0px; display:block;">
                    OP${data.op_id}
                </a>`;
            $('td', row).eq(3).attr('style','text-align:left; white-space:nowrap; line-height:1.2;');
            $('td', row).eq(3).html(aux_text);

            /* Producto: el codigo arriba -con sus enlaces al acuerdo tecnico y al
               arte, si los tiene- y el nombre debajo, en la misma celda. */
            var aux_cod = String(data.producto_id);
            if (data.acuerdotecnico_id != null) {
                var aux_cliente_id = data.hasOwnProperty('cliente_id') && data.cliente_id ? data.cliente_id : 0;
                aux_cod =
                `<a style="padding-left: 0px;" class="btn-accion-tabla btn-sm tooltipsC" title="Acuerdo Técnico" onclick='genpdfAcuTec(${data.acuerdotecnico_id},${aux_cliente_id},"")'>
                    ${data.producto_id}
                </a>`;
                if (data.at_impresofoto != "" && data.at_impresofoto != null) {
                    aux_cod +=
                        `<a class="btn-accion-tabla btn-sm tooltipsC" title="Ver Imagen" onclick='verpdf2(\"at/${data.at_impresofoto}\",2,"","ver-arte-acuerdo-tecnico")'>
                            <i class="fa fa-fw fa-photo"></i>
                        </a>`;
                }
            }
            $('td', row).eq(4).html('<strong>' + aux_cod + '</strong>'
                + '<br><small class="text-muted">' + (data.producto_nombre || '') + '</small>');

            /* Avance de la OP: los tres acumulados en una celda, con el detalle
               en el title para no tener que recordar el orden. */
            $('td', row).eq(6).attr('style', 'text-align:right;white-space:nowrap;');
            $('td', row).eq(6).attr('title',
                'Recibido ' + MASKLA(data.opdet_kgrec, 2) + ' kg  |  '
                + 'Procesado ' + MASKLA(data.opdet_kgprod, 2) + ' kg  |  '
                + 'Scrap ' + MASKLA(data.opdet_kgscrap, 2) + ' kg');
            $('td', row).eq(6).addClass('tooltipsC');
            $('td', row).eq(6).html('<small>' + MASKLA(data.opdet_kgrec, 2)
                + ' <span class="text-muted">/</span> ' + MASKLA(data.opdet_kgprod, 2)
                + ' <span class="text-muted">/</span> ' + MASKLA(data.opdet_kgscrap, 2) + '</small>');

            // Kilos de ESTE registro, alineados a la derecha
            var aux_nums = [
                [7, data.kgprod],
                [8, data.kgscrap],
                [9, data.kgsaldo]
            ];
            for (var k = 0; k < aux_nums.length; k++) {
                var aux_c = aux_nums[k][0], aux_v = aux_nums[k][1];
                $('td', row).eq(aux_c).attr('style', 'text-align:right');
                $('td', row).eq(aux_c).attr('data-order', aux_v);
                $('td', row).eq(aux_c).attr('data-search', aux_v);
                $('td', row).eq(aux_c).html(MASKLA(aux_v, 2));
            }

            $('td', row).eq(10).attr('updated_at', data.updatednum_at);
            $('td', row).eq(10).addClass('updated_at');

            /* Maquina arriba, operario debajo. */
            $('td', row).eq(11).html((data.maquina_nombre || '<span class="text-muted">—</span>')
                + '<br><small class="text-muted">' + (data.operario_nombre || '') + '</small>');

            // Cierre de la unidad de medida de salida
            var aux_cantprod = parseFloat(data.cantprod) || 0;
            var aux_umSal    = data.unidadmedidasal_nombre ? data.unidadmedidasal_nombre : 'UM salida';
            if (data.rollo_cerrado == 1 || aux_cantprod > 0) {
                $('td', row).eq(13).html(
                    `<span class="label" style="background-color:#5cb85c;color:#fff;padding:4px 8px;font-size:11px;" title="Este registro cerro ${aux_cantprod} ${aux_umSal}(s) de salida de la etapa">✔ ${aux_umSal} Cerrado: ${aux_cantprod}</span>`
                );
            } else {
                $('td', row).eq(13).html(
                    `<span class="label" style="background-color:#f0ad4e;color:#fff;padding:4px 8px;font-size:11px;" title="Registro parcial: kg procesados que aun no completan un(a) ${aux_umSal} de salida de la etapa">⚠ ${aux_umSal} Abierto (parcial)</span>`
                );
            }

            /* Aprobar y rechazar, separados. Las reglas de orden dentro del
               rollo llegan calculadas desde el SQL: si no corresponde, el boton
               sale deshabilitado y el motivo va en el title. El servidor lo
               vuelve a validar igual. */
            var aux_pAprob = (data.puede_aprobar == 1 || data.puede_aprobar === true) ? 1 : 0;
            var aux_pRech  = (data.puede_rechazar == 1 || data.puede_rechazar === true) ? 1 : 0;

            var aux_btnAp = aux_pAprob
                ? `<a class="btn btn-success btn-xs tooltipsC" title="Aprobar este registro"
                       onclick="aprobarRP(${data.id})" style="margin-right:4px;">
                       <i class="fa fa-thumbs-up"></i>
                   </a>`
                : `<a class="btn btn-success btn-xs tooltipsC disabled" style="margin-right:4px;opacity:.45;cursor:not-allowed;"
                       title="No se puede aprobar: hay un registro anterior pendiente del mismo rollo. Apruebe primero el anterior.">
                       <i class="fa fa-thumbs-up"></i>
                   </a>`;

            var aux_btnRe = aux_pRech
                ? `<a class="btn btn-danger btn-xs tooltipsC" title="Rechazar este registro"
                       onclick="rechazarRP(${data.id}, '${String(data.producto_id)}', '${String(data.etapaprod_nombre).replace(/'/g, "")}')">
                       <i class="fa fa-thumbs-down"></i>
                   </a>`
                : `<a class="btn btn-danger btn-xs tooltipsC disabled" style="opacity:.45;cursor:not-allowed;"
                       title="No se puede rechazar: hay un registro posterior del mismo rollo. Rechace primero el posterior.">
                       <i class="fa fa-thumbs-down"></i>
                   </a>`;

            $('td', row).eq(0).html(aux_btnAp + aux_btnRe);
            $('td', row).eq(0).attr('style', 'white-space:nowrap;text-align:center;');
        }
    });
}

/* --------------------------------------------------------------- aprobar */
function aprobarRP(id) {
    /* La bodega destino la decide la etapa: si tiene una sola se manda sin
       preguntar, y si tiene varias hay que elegir. Mismo criterio y misma ruta
       que la pantalla de siempre. */
    $.get('/opdetregprodtempaprobsup/' + id + '/bodegas', function (resp) {
        if (resp.count > 1) {
            var aux_opts = resp.bodegas.map(function (b) {
                return '<option value="' + b.id + '">' + b.nombre + '</option>';
            }).join('');
            swal({
                title  : 'Bodega de producción destino',
                text   : 'Esta etapa tiene varias bodegas. ¿Dónde se registra la producción?',
                content: {
                    element   : 'select',
                    attributes: { id: 'arp-select-bodega', className: 'form-control', innerHTML: aux_opts }
                },
                buttons: { cancel: 'Cancelar', confirm: 'Aprobar' }
            }).then(function (value) {
                if (value) {
                    enviarAprobacion(id, 2, '', document.getElementById('arp-select-bodega').value);
                }
            });
            return;
        }

        var aux_bodega = (resp.count === 1) ? resp.bodegas[0].id : null;
        swal({
            title  : '¿ Seguro desea Aprobar ?',
            text   : 'Esta acción no se puede deshacer!',
            icon   : 'warning',
            buttons: { cancel: 'Cancelar', confirm: 'Aceptar' }
        }).then(function (value) {
            if (value) { enviarAprobacion(id, 2, '', aux_bodega); }
        });
    }).fail(function () {
        Biblioteca.notificaciones('No se pudo consultar la bodega de la etapa.', 'Plastiservi', 'error');
    });
}

/* --------------------------------------------------------------- rechazar */

/* Tope del motivo: se lee del maxlength del propio textarea, que la vista saca
   de INFORMATION_SCHEMA (opdetregprodtemp.aprobobs). Asi el js no repite el
   numero y si la columna cambia de tamano lo sigue solo. */
function maxlenMotivoRP() {
    return parseInt($('#rp-rech-obs').attr('maxlength'), 10) || 300;
}

/* Contador de lo que queda por escribir, con el mismo criterio que
   createCustomContent() de general.js: avisa al ACERCARSE al tope (naranja a
   10 caracteres) y no solo al chocar con el. */
function pintarContadorRP() {
    var aux_max = maxlenMotivoRP();
    var aux_n   = ($('#rp-rech-obs').val() || '').length;
    $('#rp-rech-contador')
        .text(aux_n + ' / ' + aux_max + ' caracteres (quedan ' + (aux_max - aux_n) + ')')
        .css('color', (aux_n >= aux_max) ? '#dd4b39'
                    : ((aux_n >= aux_max - 10) ? '#f0ad4e' : '#888'));
}

function rechazarRP(id, producto_id, etapa_nombre) {
    ARP_RECH_ID = id;
    $('#rp-rech-id').text('#' + id);
    $('#rp-rech-resumen').html('Producto <strong>' + producto_id + '</strong> — etapa <strong>' + etapa_nombre + '</strong>.'
        + ' El operario verá este motivo para poder corregirlo.');
    $('#rp-rech-obs').val('');
    $('#rp-rech-error').hide();
    /* Se repinta al ABRIR, no solo al escribir: el textarea se vacia aqui y sin
       esto el contador se quedaria con la cuenta del rechazo anterior. */
    pintarContadorRP();
    $('#modalRechazarRP').modal('show');
    setTimeout(function () { $('#rp-rech-obs').focus(); }, 400);
}

/* ------------------------------------------------- envio (la ruta de siempre) */
function enviarAprobacion(id, staaprob, obs, invbodega_id) {
    var data = {
        id        : id,
        staaprob  : staaprob,
        obsaprob  : obs,
        /* El registro pudo cambiar mientras la pantalla estaba abierta: el
           servidor compara este updated_at con el de la base y rechaza si no
           coincide. El valor se guarda en la fila al pintarla. */
        updated_at: $("#fila" + id).attr("updated_at"),
        _token    : $('meta[name="csrf-token"]').attr('content') || $('input[name=_token]').val()
    };
    if (invbodega_id) {
        data['invbodega_id'] = invbodega_id;
    }

    $.ajax({
        url : '/opdetregprodtempaprobsup/aprob/' + id,
        type: 'POST',
        data: data,
        success: function (respuesta) {
            /* resp 2 = el servidor pide bodega. Puede pasar si la etapa quedo
               con varias despues de pintar la pantalla. */
            if (respuesta.resp == 2) {
                var aux_opts = respuesta.bodegas.map(function (b) {
                    return '<option value="' + b.id + '">' + b.nombre + '</option>';
                }).join('');
                swal({
                    title  : 'Seleccionar bodega de producción',
                    content: {
                        element   : 'select',
                        attributes: { id: 'arp-select-bodega2', className: 'form-control', innerHTML: aux_opts }
                    },
                    buttons: { cancel: 'Cancelar', confirm: 'Confirmar' }
                }).then(function (value) {
                    if (value) {
                        enviarAprobacion(id, staaprob, obs, document.getElementById('arp-select-bodega2').value);
                    }
                });
                return;
            }

            Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipmen);

            if (respuesta.resp == 1) {
                /* La fila se quita por la API de DataTables y NO del DOM: con el
                   paginado en el navegador, la tabla guarda sus propios datos y
                   un tr borrado a mano reaparece al cambiar de pagina.
                   draw(false) redibuja sin perder la pagina en la que se esta. */
                if (ARP_TABLA) {
                    ARP_TABLA.row('#fila' + id).remove().draw(false);
                    recalcularTotales();
                } else {
                    $("#fila" + id).remove();
                }

                /* El lote recien creado se agrega al bloque de abajo y el
                   bloque se abre: asi el numero queda a la vista aunque se
                   cierre el aviso, que es lo que obligaba a ir a buscarlo a la
                   trazabilidad de la OP. */
                /* Un rechazo cambia la lista de abajo; solo se recarga si el
                   supervisor ya la habia abierto. */
                if (staaprob == 3 && ARP_RECHAZADOS_CARGADOS) {
                    cargarRechazados();
                }

                cargarUltimos();
                var $aux_box = $('#box-ultimos');
                if ($aux_box.hasClass('collapsed-box')) {
                    $aux_box.find('[data-widget="collapse"]').trigger('click');
                }

                if (respuesta.opdetregprod_id) {
                    /* El numero de lote va en el titulo y no solo en el boton:
                       es el dato que hace falta despues y, si se cierra el
                       aviso, queda igual en "Ultimos aprobados". */
                    swal({
                        title  : 'Aprobado — lote ' + (respuesta.opdetregprod_codigo || respuesta.opdetregprod_id),
                        text   : 'Quedó registrado como lote '
                               + (respuesta.opdetregprod_codigo || respuesta.opdetregprod_id)
                               + '. ¿Desea ver la etiqueta?',
                        icon   : 'success',
                        buttons: { cancel: 'No', confirm: 'Ver etiqueta' }
                    }).then(function (value) {
                        if (value) {
                            $('#modalEtiquetaId').text('#' + respuesta.opdetregprod_id);
                            $('#ifrEtiquetaEtapa').attr('src', '/opdetregprodtempaprobsup/etiqueta-etapa/' + respuesta.opdetregprod_id);
                            /* Oculto antes de cargar: entre asignar el src y que la
                               etiqueta cargue, el boton seguiria visible con el id del
                               lote ANTERIOR, y un clic ahi abriria la tarja equivocada. */
                            $('#btnTarjaPallet').removeData('lote').hide();
                            /* El boton "Ver tarja" no se decide aqui: lo pone
                               etiquetaEtapaCargada() al cargar la etiqueta,
                               leyendo el <meta> que ella trae. Una sola regla
                               para todas las pantallas. NO se agrega una segunda
                               pregunta: en un turno se aprueban varios lotes
                               seguidos y serian dos clics por cada uno. */
                            $('#modalEtiquetaEtapa').modal('show');
                        }
                    });
                }
            } else {
                /* Rechazo del servidor -orden, registro modificado por otro-:
                   se recarga para que la pantalla muestre el estado real. */
                consultar();
            }
        },
        error: function () {
            Biblioteca.notificaciones('Error de conexión.', 'Plastiservi', 'error');
        }
    });
}
