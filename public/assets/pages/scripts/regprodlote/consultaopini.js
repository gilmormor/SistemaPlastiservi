/* ====================================================================
   PRIMERA ETAPA DE LA OP -- consulta.

   La entrada por lote de arriba no sirve para la PRIMERA etapa de una
   orden de produccion: no hay etapa anterior, asi que no hay ningun
   numero de lote que escribir. Esta tabla lista esos items para que el
   operario entre con un clic.

   Dos cosas que la diferencian del resto de las consultas:

   1) NO se consulta al cargar la pantalla (deferLoading: 0). La tabla
      nace vacia y la llena el boton Consultar. Sin eso, abrir
      "Registrar Produccion por Lote" lanzaba la consulta aunque el
      operario viniera solo a escribir un numero de lote.

   2) La paginacion es REAL: la ruta /regprodlote/opspagina usa
      datatables()->query(), que manda el LIMIT, el ORDER BY y el WHERE
      de la busqueda DENTRO de MySQL. Con 10 registros por pagina se
      traen 10 filas, no la consulta entera.
   ==================================================================== */
$(document).ready(function () {

    /* Si la caja de consulta no se dibujo (el usuario no tiene ninguna
       etapa inicial), no hay nada que inicializar. */
    if ($('#tabla-data-consulta').length === 0) {
        return;
    }

    $('.datepicker').datepicker({
        language: "es",
        autoclose: true,
        clearBtn: true,
        todayHighlight: true
    }).datepicker("setDate");

    /* El RUT se escribe sin formato al entrar al campo, igual que en el
       resto de las consultas. */
    $("#rut").focus(function () {
        eliminarFormatoRut($(this));
    });

    var table = $('#tabla-data-consulta').DataTable({
        'paging': true,
        /* scrollX mete la tabla en un carril con scroll horizontal. En un
           telefono eso es justo lo que sobra: la tabla se dibuja apilada como
           fichas (.tabla-ficha-movil) y el carril impediria que se viera.
           Se mira el ancho UNA vez, al construir la tabla; si el operario gira
           el telefono no hace falta rehacerla, porque apilada se ve bien en las
           dos orientaciones. */
        'scrollX': $(window).width() >= 768,
        'lengthChange': true,
        'ordering': true,
        'info': true,
        'autoWidth': false,
        'processing': true,
        'serverSide': true,
        /* Cero filas conocidas de entrada: DataTables pinta la tabla vacia
           y NO hace la primera peticion. La hace el boton Consultar. */
        'deferLoading': 0,
        'ajax': RPL_RUTA_OPS + datosOpsIni(),
        /* Orden inicial: prioridad y, dentro de ella, la OP mas nueva primero.
           Es el que tenia el listado antes de ser DataTable. Va aqui y no en el
           SQL porque yajra añade el orden de DataTables DETRAS del que traiga el
           builder: con un ORDER BY fijo en el servidor, pulsar una cabecera no
           cambiaria nada. */
        "order": [[2, "desc"], [1, "desc"]],
        'columns': [
            /* Las columnas que son subconsultas o expresiones del SELECT no se
               pueden poner en el WHERE por su alias, asi que van con
               searchable:false. Las buscables llevan filterColumn en el
               controlador (ver opsPorIniciarPage). */
            {data: 'opdet_id', orderable: false, searchable: false},
            {data: 'op_id'},
            {data: 'prioridad', searchable: false},
            {data: 'etapa_nombre'},
            {data: 'notaventa_ids'},
            {data: 'producto_nombre'},
            {data: 'kgrec', searchable: false},
            {data: 'kgprod', searchable: false},
            {data: 'saldo', searchable: false}
        ],
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        /* Los anchos se declaran UNA SOLA VEZ, aqui. */
        "columnDefs": [
            {"targets": 0, "width": "100px", "className": "text-center"},
            {"targets": 1, "width": "60px"},
            {"targets": 2, "width": "55px", "className": "text-center"},
            {"targets": 3, "width": "130px"},
            {"targets": 4, "width": "110px"},
            {"targets": 6, "width": "95px", "className": "text-right"},
            {"targets": 7, "width": "95px", "className": "text-right"},
            {"targets": 8, "width": "95px", "className": "text-right"}
        ],
        "createdRow": function (row, data, index) {
            $(row).attr('id', 'fila' + data.opdet_id);

            /* Rotulo de cada celda, en el mismo orden que las cabeceras. Es lo
               que lee el CSS de .tabla-ficha-movil cuando la tabla se apila en
               el telefono: alli la cabecera se oculta y cada celda tiene que
               decir de que es. La primera queda sin rotulo a proposito: es el
               boton de accion. */
            var aux_rot = ['', 'OP', 'Prioridad', 'Etapa', 'NV / OT', 'Producto',
                           'Kg Programados', 'Kg Producidos', 'Kg Saldo'];
            $('td', row).each(function (i) {
                if (aux_rot[i]) { $(this).attr('data-rot', aux_rot[i]); }
            });

            /* Accion. El rotulo distingue la primera tanda de las siguientes:
               la primera etapa tambien se trabaja en varias veces. */
            $('td', row).eq(0).html(
                '<a href="' + RPL_RUTA_INICIAR + '/' + data.opdet_id + '" class="btn btn-success btn-sm">' +
                '<i class="fa fa-play"></i> ' + (data.lotes > 0 ? 'Continuar' : 'Iniciar') + '</a>'
            );

            $('td', row).eq(1).html('<strong>' + data.op_id + '</strong>');

            /* NV y OT, cada una en su linea y rotuladas, como en el resto del
               modulo. Una OT libre no tiene nota de venta. */
            var aux_nv = data.notaventa_ids ? 'NV' + data.notaventa_ids : '<span class="text-muted">Sin NV</span>';
            $('td', row).eq(4).html(aux_nv + '<br><small class="text-muted">OT' + data.ot_id + '</small>');
            $('td', row).eq(4).attr('style', 'line-height:1.2;');

            /* Codigo y nombre del producto, con el cliente debajo. Los tres se
               pueden buscar: lo resuelve filterColumn('producto_nombre'). */
            $('td', row).eq(5).html(
                data.producto_id + ' - ' + data.producto_nombre +
                '<br><small class="text-muted">' + data.razonsocial + '</small>'
            );
            $('td', row).eq(5).attr('style', 'line-height:1.2;');

            $('td', row).eq(6).html(numeroKg(data.kgrec));

            /* Lo registrado y sin aprobar YA esta descontado del saldo. Si no se
               dijera, el operario lo registraria dos veces. */
            var aux_prod = numeroKg(data.kgprod);
            if (parseFloat(data.kgencurso) > 0) {
                aux_prod += '<br><small class="text-orange" title="Registrado y pendiente de aprobacion del supervisor">+ ' +
                            numeroKg(data.kgencurso) + ' en curso</small>';
            }
            $('td', row).eq(7).html(aux_prod);

            $('td', row).eq(8).html('<strong>' + numeroKg(data.saldo) + '</strong>');
        }
    });

    $("#btnconsultar").click(function () {
        table.ajax.url(RPL_RUTA_OPS + datosOpsIni()).load();
    });
});

/* Los filtros, como query string. Son los mismos de
   opdetregprodtemp/listaropdet salvo lote_id, que aqui no existe. */
function datosOpsIni() {
    var aux_maquina = $("#maquina_id").val();
    var aux_sucursal = $("#sucursal_id").val();

    return "?fechad=" + $("#fechad").val() +
           "&fechah=" + $("#fechah").val() +
           "&rut=" + eliminarFormatoRutret($("#rut").val()) +
           "&sucursal_id=" + (aux_sucursal || "") +
           "&notaventa_id=" + $("#notaventa_id").val() +
           "&ot_id=" + $("#ot_id").val() +
           "&op_id=" + $("#op_id").val() +
           "&producto_id=" + $("#producto_idPxP").val() +
           "&maquina_id=" + (aux_maquina || "");
}

/* Kilos con dos decimales y separador de miles, como en el resto del
   modulo. El separador se aplica solo a la parte entera: hacerlo sobre
   el numero completo le mete un punto dentro de los decimales. */
function numeroKg(valor) {
    var aux_n = parseFloat(valor);
    if (isNaN(aux_n)) { return "0,00"; }
    var aux_p = aux_n.toFixed(2).split(".");
    aux_p[0] = aux_p[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    return aux_p.join(",");
}
