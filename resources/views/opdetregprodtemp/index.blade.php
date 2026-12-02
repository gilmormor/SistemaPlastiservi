@extends("theme.$theme.layout")
@section('titulo')
Registrar Produccion
@endsection

@section("scripts")
    <script>
        const RUTA_AJAX = "{{ url('opdetregprodtemppage') }}";
    </script>
    <script src="{{autoVer("assets/pages/scripts/general.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/admin/indexnew.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/opdetregprodtemp/index.js")}}" type="text/javascript"></script>
@endsection

@section('contenido')
<div class="row">
    <div class="col-lg-12">
        @include('includes.mensaje')
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title">Registrar Produccion: {{$tablas["etapaprod"]->nombre}}</h3>
                <div class="box-tools pull-right">
                    <a href="{{route('opdetregprodtemp_listaropdet')}}" class="btn btn-block btn-success btn-sm">
                        <i class="fa fa-fw fa-plus-circle"></i> Nuevo registro
                    </a>
                </div>
                {{-- Atajo al registro por lote: el operario escribe el numero de la
                     etiqueta del rollo y el sistema deduce la etapa y el item de OP.
                     Estaba aqui para poder encadenar un rollo tras otro sin volver
                     al menu, y no reemplazaba a "Nuevo registro".

                     OCULTO POR AHORA (02/12/2026) a peticion del usuario. Solo se
                     oculta en ESTA pantalla: el mismo boton sigue visible en
                     opdetregprodtemp/listaropdet, y la ruta regprodlote y su menu
                     (id 241) no se tocaron, asi que el atajo sigue funcionando.
                     Para volver a mostrarlo basta con quitar las dos lineas de
                     comentario que envuelven el div. --}}
                {{--
                <div class="box-tools pull-right" style="margin-right:6px;">
                    <a href="{{route('regprodlote')}}" class="btn btn-block btn-primary btn-sm">
                        <i class="fa fa-fw fa-tag"></i> Registrar por lote
                    </a>
                </div>
                --}}
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover" id="tabla-data">
                        <thead>
                            <tr>
                                <th class="width70">ID</th>
                                {{-- Trazabilidad en UNA columna: "NV35500 OT13 OP12".
                                     Antes eran dos ("ot" y "op/opdet") con numeros
                                     sueltos que no se distinguian entre si. El
                                     numero de item (opdet) va en el title. --}}
                                <th class="width70" title="Nota de Venta / Orden de Trabajo / Orden de Produccion">Traz</th>
                                {{-- <th class="width70">opdet_id</th> --}}
                                <th class="width70">Razon Social</th>
                                <th class="width70" title="Kilos recibidos">KgRec</th>
                                <th class="width70" title="Kilos procesados">KgProc</th>
                                <th class="width70">Kg Scrap</th>
                                <th class="width70">Kg</th>
                                <th class="width70">Kg Scrap</th>
                                <th class="width70">Kg Saldo</th>
                                <th class="width70"></th>
                                <th class="width70">Usuario</th>
                                <th class="width70">Maquina</th>
                                <th class="width70">Operario</th>
                                <th class="width70" title="Estado del cierre de la unidad de medida de salida de la etapa (rollo, bolsa, pieza, etc.)">Cierre UM Sal.</th>
                                <th class="width70">Accion</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modales que necesitan los enlaces de la columna de trazabilidad para
     abrir el PDF de la NV, la OT y la OP. Son los mismos dos includes que ya
     usa opdetregprodtemp/listaropdet; sin ellos genpdf() y genpdfNV() no
     tienen donde pintar el documento. --}}
@include('generales.modalpdf')
@include('generales.verpdf')
@endsection