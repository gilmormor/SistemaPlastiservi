/* ====================================================================
   ETAPA EXTERNA — listado de trazabilidad.

   Muestra las tiradas de etiquetas impresas (una fila por tirada, con su
   cantidad de copias) y de que planilla salio cada una. Es el rastro del
   proceso que se ejecuta fuera del sistema.
   ==================================================================== */

var EXT_TABLA = null;

$(document).ready(function () {

    $('.date-picker').datepicker({
        language      : 'es',
        format        : 'dd/mm/yyyy',
        autoclose     : true,
        todayHighlight: true
    });

    EXT_TABLA = $('#tabla-data').DataTable({
        processing: true,
        ajax: {
            url : EXT_RUTA_LISTADO,
            type: 'GET',
            /* Los filtros se leen en cada recarga, no al construir la tabla:
               asi el boton Consultar solo tiene que llamar a ajax.reload(). */
            data: function (d) {
                d.fechad          = $('#fechad').val();
                d.fechah          = $('#fechah').val();
                d.opdetregprod_id = $('#f_opdetregprod_id').val();
            }
        },
        columns: [
            { data: 'id' },
            { data: 'created_at', render: function (d) { return formatoFechaHora(d); } },
            /* El numero de lote abre su etiqueta en el modal estandar
               (verEtiquetaEtapaConPermiso de general.js, permiso
               ver-etiqueta-registro-produccion), el mismo que usan las otras pantallas. */
            {
                data: 'lote_codigo',
                render: function (d, type, row) {
                    if (type === 'sort' || type === 'type') { return d; }
                    if (type === 'filter') { return String(d); }
                    return enlaceEtiquetaLote(row.opdetregprod_id, d);
                }
            },
            /* Lotes que se produjeron con este material. Vacio = todavia no se
               registro produccion con el lote. */
            {
                data: 'destinos',
                render: function (d, type) {
                    if (type === 'sort' || type === 'type' || type === 'filter') {
                        return d ? String(d) : '';
                    }
                    if (!d) { return '<span class="text-muted">—</span>'; }
                    /* Vienen concatenados por el GROUP_CONCAT del controlador:
                       un lote puede alimentar a varios registros. Cada uno
                       abre su propia etiqueta. */
                    var aux_sal = [];
                    $.each(String(d).split(','), function (i, v) {
                        v = $.trim(v);
                        if (v === '') { return; }
                        /* Cada uno viene como id|codigo (ver la consulta). */
                        var aux_par = v.split('|');
                        aux_sal.push(enlaceEtiquetaLote(aux_par[0], aux_par[1]));
                    });
                    return aux_sal.join(', ');
                }
            },
            {
                data: 'etapaextplanilla_id',
                render: function (d, type) {
                    if (type === 'sort' || type === 'type') { return d ? d : 0; }
                    if (type === 'filter') { return d ? String(d) : ''; }
                    /* Las etiquetas no exigen planilla (ver el amarre suave del
                       modulo), asi que esta columna puede venir vacia. */
                    if (!d) { return '<span class="text-muted">—</span>'; }
                    return '<a href="javascript:;" class="btnverplanilla" data-id="' + d + '" '
                         + 'title="Ver la planilla N° ' + d + '">#' + d + '</a>'
                         + ' <button type="button" class="btn btn-xs btn-default btnverdoc" '
                         + 'data-url="' + EXT_IMP_PLANILLA + '/' + d + '/imprimir" '
                         + 'data-titulo="Planilla N° ' + d + '" '
                         + 'title="Imprimir planilla Proceso externo">'
                         + '<i class="fa fa-print"></i></button>';
                }
            },
            { data: 'etapa',    defaultContent: '—' },
            { data: 'maquina',  defaultContent: '—' },
            { data: 'operario', defaultContent: '—' },
            { data: 'fecha',    render: function (d) { return formatoFecha(d); } },
            /* Se guarda la letra M/T/N; en pantalla se muestra el nombre. */
            { data: 'turno',    defaultContent: '—',
              render: function (d) {
                  if (!d) { return '—'; }
                  var nombres = { 'M': 'Ma\u00f1ana', 'T': 'Tarde', 'N': 'Noche' };
                  return nombres[d] || d;
              } },
            { data: 'kilos',    className: 'text-right', defaultContent: '—' },
            { data: 'unidades', className: 'text-right', defaultContent: '—' },
            { data: 'cantidad', className: 'text-right' },
            { data: 'usuario',  defaultContent: '—' },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function (d) {
                    return '<button type="button" class="btn btn-xs btn-default btnverdoc" ' +
                           'data-url="' + EXT_IMP_ETIQUETA + '/' + d + '/imprimir" ' +
                           'data-titulo="Etiquetas — Tirada N° ' + d + '" ' +
                           /* Rotulo pedido para que se distinga de los otros
                              botones de impresion de la fila. */
                           'title="Imprimir etiquetas Proceso externo">' +
                           '<i class="fa fa-print"></i></button>';
                }
            }
        ],
        order: [[0, 'desc']],
        language: {
            // Mismo origen que usa general.js para el resto de las tablas
            url: 'https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json'
        }
    });

    $('#btnconsultar').on('click', function () {
        EXT_TABLA.ajax.reload();
    });

    /* Reimprimir: va directo al dialogo de impresion, sin vista previa propia.
       Delegado porque las filas las pinta DataTables despues de cargar. */
    $(document).on('click', '.btnverdoc', function () {
        imprimirDocumento($(this).attr('data-url'));
    });

    /* Ver la planilla antes de imprimirla: se carga en el iframe del modal.
       Delegado por lo mismo que el boton de arriba. */
    $(document).on('click', '.btnverplanilla', function () {
        verPlanilla($(this).attr('data-id'));
    });

    /* Al cerrar se suelta el documento: si no, el navegador conserva la
       planilla anterior y la siguiente apertura la muestra un instante. */
    $('#modalVerPlanilla').on('hidden.bs.modal', function () {
        $('#ifrVerPlanilla').attr('src', 'about:blank');
    });
});

/**
 * Enlace al modal de la etiqueta de un lote. Se usa en dos columnas -el lote
 * de la tirada y los registros que lo consumieron-, por eso va aparte.
 */
function enlaceEtiquetaLote(id, codigo) {
    var aux_txt = codigo || id;
    return '<a href="javascript:;" title="Ver la etiqueta del lote ' + aux_txt + '" '
         /* Sin segundo parametro: general.js ya usa 'ver-etiqueta-registro-produccion'
            como permiso por defecto.
            El onclick lleva el ID, no el codigo: "...(2-2-9)" lo evaluaba el
            navegador como una resta y la etiqueta no abria. */
         + 'onclick="verEtiquetaEtapaConPermiso(' + id + ')">'
         + aux_txt + '</a>';
}

/**
 * Muestra la planilla en el modal. El parametro modal=1 evita que el documento
 * dibuje su propio boton Imprimir: aqui va en el pie del modal.
 */
function verPlanilla(id) {
    $('#verPlanillaId').text(id);
    $('#ifrVerPlanilla').attr('src', EXT_IMP_PLANILLA + '/' + id + '/imprimir?modal=1');
    $('#modalVerPlanilla').modal('show');
}

/** Imprime lo que se esta viendo, sin volver a pedirlo al servidor. */
function imprimirPlanillaVista() {
    var aux_frame = document.getElementById('ifrVerPlanilla');
    if (aux_frame && aux_frame.contentWindow) {
        aux_frame.contentWindow.focus();
        aux_frame.contentWindow.print();
    }
}

/**
 * Carga el documento en el iframe oculto y abre el dialogo de impresion.
 * Misma mecanica que en la pantalla principal (ver etapaexterna/index.js).
 */
function imprimirDocumento(url) {
    var aux_frame = document.getElementById('contimpresion');
    if (!aux_frame) { return; }

    aux_frame.onload = function () {
        // Espera a que el documento termine de autoajustar su contenido
        setTimeout(function () {
            try {
                aux_frame.contentWindow.focus();
                aux_frame.contentWindow.print();
            } catch (e) {
                alertify.error('No se pudo abrir el diálogo de impresión.');
            }
        }, 200);
    };

    aux_frame.src = url + '?modal=1';
}

/* Se formatean sin Date() para que la zona horaria no corra el dia. */
function formatoFechaHora(valor) {
    if (!valor) { return '—'; }
    var aux = valor.split(' ');
    var f   = aux[0].split('-');
    if (f.length !== 3) { return valor; }
    return f[2] + '/' + f[1] + '/' + f[0] + (aux[1] ? ' ' + aux[1].substring(0, 5) : '');
}

function formatoFecha(valor) {
    if (!valor) { return '—'; }
    var f = String(valor).split(' ')[0].split('-');
    if (f.length !== 3) { return valor; }
    return f[2] + '/' + f[1] + '/' + f[0];
}
