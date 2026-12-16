{{-- Modal CC por Lote: cobertura de etapas de un lote concreto.

     Vive en un parcial porque lo usan las DOS pantallas de solicitud de
     despacho -crear (form) y editar (formedit)- y estaba solo en la de crear:
     en editar el enlace "Ver etapas CC" llamaba a una funcion que no existia
     y no hacia nada. Duplicarlo era garantizar que volvieran a separarse. --}}
<div class="modal fade" id="modalCcLote" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width:90%;max-width:900px;">
        <div class="modal-content" style="border-radius:6px;">
            <div class="modal-header" style="background:#d9534f;color:#fff;border-radius:6px 6px 0 0;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;"><span>&times;</span></button>
                <h4 class="modal-title" style="font-size:14px;">
                    <i class="fa fa-search"></i>&nbsp; Cobertura CC — Lote <span id="modalCcLoteId"></span>
                </h4>
            </div>
            <div class="modal-body" id="modalCcLoteBody" style="padding:12px;max-height:70vh;overflow-y:auto;">
                <div class="text-center" style="padding:30px;">
                    <i class="fa fa-spinner fa-spin fa-2x"></i><br>
                    <span style="color:#888;">Cargando...</span>
                </div>
            </div>
            <div class="modal-footer" style="padding:8px 16px;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
<script>
function verDetalleCCLote(loteId, aux_cod) {
    /* El titulo muestra el codigo OT-OP-Lote (3-3-21), que es como el lote se
       ve en la etiqueta y en el resto del modulo; el id suelto -#21- no le
       dice nada a quien prepara el despacho. El id sigue viajando como
       parametro: es el que entiende reportcclote/consultar.
       Si la llamada no manda codigo se mantiene el formato anterior. */
    $('#modalCcLoteId').text(aux_cod ? aux_cod : '#' + loteId);
    $('#modalCcLoteBody').html('<div class="text-center" style="padding:30px;"><i class="fa fa-spinner fa-spin fa-2x"></i><br><span style="color:#888;">Cargando...</span></div>');
    $('#modalCcLote').modal('show');
    $.ajax({
        url  : '/reportcclote/consultar',
        data : { opdetregprod_id: loteId },
        type : 'GET',
        success: function (html) {
            $('#modalCcLoteBody').html(html);
            $('[data-toggle="tooltip"], .tooltipsC').tooltip();
        },
        error: function (xhr) {
            $('#modalCcLoteBody').html('<div class="alert alert-danger">' + (xhr.responseText || 'Error al cargar datos.') + '</div>');
        }
    });
}

// Muestra el PDF de reportcclote en el modal global myModalpdf, ocultando el
// modal de detalle CC (modalCcLote) y restaurándolo al cerrar el PDF (mismo
// patrón que genpdfOD/genpdfSD en general.js).
function verPdfCcLote(url, aux_venmodant = "modalCcLote") {
    $("#venmodant").val("");
    if (aux_venmodant != "") {
        $("#" + aux_venmodant).modal('hide');
        $("#venmodant").val(aux_venmodant);
    }
    $('#contpdf').attr('src', url);
    $("#myModalpdf").modal('show');
}
</script>

