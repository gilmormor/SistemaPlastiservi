@extends("theme.$theme.layout")
@section('titulo')
Trazabilidad Proceso Intermedio
@endsection

@section("scripts")
    <script>
        const EXT_RUTA_LISTADO = "{{ route('etapaexterna_listadopage') }}";
        const EXT_IMP_ETIQUETA = "{{ url('etapaexterna/etiqueta') }}";
        const EXT_IMP_PLANILLA = "{{ url('etapaexterna/planilla') }}";
    </script>
    {{-- general.js trae verEtiquetaEtapaConPermiso(), que abre la etiqueta del
         lote en el modal estandar. Va antes del js de la pantalla. --}}
    <script src="{{autoVer("assets/pages/scripts/general.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/etapaexterna/listado.js")}}" type="text/javascript"></script>
@endsection

@section('contenido')
<div class="row">
    <div class="col-lg-12">
        @include('includes.mensaje')

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Etiquetas impresas — Proceso Intermedio</h3>
            </div>
            <div class="box-body">
                {{-- Se listan las tiradas de etiquetas: son el registro mas fino
                     del proceso, y cada una indica de que planilla salio. --}}
                <div class="row">
                    <div class="col-xs-12 col-md-3">
                        <label for="fechad">Fecha Desde</label>
                        <input type="text" id="fechad" name="fechad" class="form-control date-picker"
                               placeholder="DD/MM/AAAA">
                    </div>
                    <div class="col-xs-12 col-md-3">
                        <label for="fechah">Fecha Hasta</label>
                        <input type="text" id="fechah" name="fechah" class="form-control date-picker"
                               placeholder="DD/MM/AAAA">
                    </div>
                    <div class="col-xs-12 col-md-3">
                        <label for="f_opdetregprod_id">N° de Lote</label>
                        <input type="text" id="f_opdetregprod_id" name="f_opdetregprod_id"
                               class="form-control" maxlength="30" placeholder="Ej: 1-1-3">
                    </div>
                    <div class="col-xs-12 col-md-3">
                        <label>&nbsp;</label><br>
                        <button type="button" id="btnconsultar" class="btn btn-success">
                            <i class="fa fa-search"></i> Consultar
                        </button>
                    </div>
                </div>

                <hr>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover table-condensed"
                           id="tabla-data" data-page-length="25">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Impresa</th>
                                <th>Lote</th>
                                <th title="Registros de producción que consumieron el lote">Producido en</th>
                                <th>Planilla</th>
                                <th>Etapa</th>
                                <th>Máquina</th>
                                <th>Operario</th>
                                <th>Fecha Prod.</th>
                                <th>Turno</th>
                                <th>Kg/Paq</th>
                                <th>Unid/Paq</th>
                                <th>Cant.</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal para VER la planilla antes de imprimirla. No se reutiliza el de
     generales porque esa planilla es una hoja carta horizontal (letter
     landscape) y necesita bastante mas ancho que los modales de PDF. --}}
<div class="modal fade" id="modalVerPlanilla" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width:1020px; max-width:96%;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-size:14px;">
                    <i class="fa fa-file-text-o"></i>&nbsp; Planilla Proceso Intermedio
                    &mdash; N&deg; <span id="verPlanillaId"></span>
                </h4>
            </div>
            <div class="modal-body" style="padding:0; height:520px;">
                <iframe id="ifrVerPlanilla" src="about:blank"
                        style="width:100%; height:520px; border:none;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="imprimirPlanillaVista()">
                    <i class="fa fa-print"></i> Imprimir planilla
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal estandar de la etiqueta del lote: el mismo que usan las otras 10
     pantallas (lo abre verEtiquetaEtapaConPermiso() en general.js). --}}
@include('generales.modaletiquetaetapa')
{{-- Lo lee ese mismo modal al cerrarse para restaurar un modal padre. --}}
<input type="hidden" name="venmodant" id="venmodant" value="">

{{-- Impresion directa, igual que en la pantalla principal. Ver la nota del
     iframe en index.blade.php sobre por que no se oculta con display:none. --}}
<iframe id="contimpresion" src="" title="Documento para imprimir"
        style="position:fixed; left:-10000px; top:0; width:996px; height:900px; border:0;"></iframe>
@endsection
