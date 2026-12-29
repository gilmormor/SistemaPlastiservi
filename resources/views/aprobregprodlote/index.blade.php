@extends("theme.$theme.layout")
@section('titulo')
Aprobar Reg Prod x Lote
@endsection

@section("scripts")
    <script src="{{autoVer("assets/pages/scripts/general.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/admin/indexnew.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/producto/buscar.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/aprobregprodlote/index.js")}}" type="text/javascript"></script>
@endsection

@section('contenido')
<div class="row">
    <div class="col-lg-12">
        @include('includes.mensaje')
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-thumbs-o-up"></i> Aprobar Registro de Produccion x Lote
                </h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    {{-- Filtros --}}
                    <div class="col-xs-12 col-md-9 col-sm-12">

                        {{-- Fila 1: Etapa (varias) + Operario --}}
                        <div class="col-xs-12 col-md-12">
                            <div class="col-xs-12 col-md-6">
                                <label>Etapa de producción:</label>
                                {{-- Solo las etapas asignadas al usuario en personaetapaprod y de
                                     sus sucursales. El controlador las vuelve a exigir en el WHERE:
                                     el combo se puede manipular, el permiso no. --}}
                                <select name="etapaprod_id" id="etapaprod_id" class="selectpicker form-control"
                                        data-live-search="true" multiple data-actions-box="true"
                                        title="Todas las mías">
                                    @foreach($tablas['etapas'] as $aux_id => $aux_nombre)
                                        <option value="{{$aux_id}}">{{$aux_nombre}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xs-12 col-md-6">
                                <label>Operario:</label>
                                <select id="operario_id" name="operario_id" class="selectpicker form-control" data-live-search="true">
                                    <option value="">Todos</option>
                                    @foreach($tablas['operarios'] as $aux_op)
                                        <option value="{{$aux_op->id}}">{{$aux_op->nombre}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Fila 2: NV + OT + OP + Producto --}}
                        <div class="col-xs-12 col-md-12" style="margin-top:8px;">
                            <div class="col-xs-12 col-md-3">
                                <label>Nota de venta:</label>
                                <input type="text" name="notaventa_id" id="notaventa_id" class="form-control" placeholder="N° NV" maxlength="10">
                            </div>
                            <div class="col-xs-12 col-md-3">
                                <label>OT:</label>
                                <input type="text" name="ot_id" id="ot_id" class="form-control" placeholder="N° OT" maxlength="10">
                            </div>
                            <div class="col-xs-12 col-md-3">
                                <label>OP:</label>
                                <input type="text" name="op_id" id="op_id" class="form-control" placeholder="N° OP" maxlength="10">
                            </div>
                            <div class="col-xs-12 col-md-3">
                                <label>Producto (código):</label>
                                <div class="input-group">
                                    <input type="text" name="producto_idPxP" id="producto_idPxP" class="form-control" tipoval="numericootro" placeholder="ID(s) separados por coma">
                                    <span class="input-group-btn">
                                        <button class="btn btn-default" type="button" id="btnbuscarproducto" name="btnbuscarproducto">Buscar</button>
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Fila 3: Sucursal + Fechas --}}
                        <div class="col-xs-12 col-md-12" style="margin-top:8px;">
                            <div class="col-xs-12 col-md-4">
                                <label>Sucursal:</label>
                                <select id="sucursal_id" name="sucursal_id" class="selectpicker form-control" data-live-search="true">
                                    <option value="">Todas</option>
                                    @foreach($tablas['sucursales'] as $aux_s)
                                        <option value="{{$aux_s->id}}">{{$aux_s->nombre}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xs-12 col-md-4">
                                <label>Fecha desde:</label>
                                <input type="text" id="fecha_desde" name="fecha_desde" class="form-control date-picker" placeholder="dd/mm/aaaa" readonly>
                            </div>
                            <div class="col-xs-12 col-md-4">
                                <label>Fecha hasta:</label>
                                <input type="text" id="fecha_hasta" name="fecha_hasta" class="form-control date-picker" placeholder="dd/mm/aaaa" readonly>
                            </div>
                        </div>
                    </div>

                    {{-- Botones acción --}}
                    <div class="col-xs-12 col-md-3 col-sm-12 text-center" style="padding-top:20px;">
                        <button type="button" id="btnconsultar" class="btn btn-success btn-block tooltipsC" title="Consultar">
                            <i class="fa fa-search"></i> Consultar
                        </button>
                        <button type="button" id="btnlimpiar" class="btn btn-default btn-block tooltipsC" style="margin-top:6px;" title="Limpiar los filtros">
                            <i class="fa fa-eraser"></i> Limpiar
                        </button>
                    </div>
                </div>

                {{-- Totalizadores --}}
                <div class="row" style="margin-top:12px;" id="div-totales">
                    <div class="col-xs-12">
                        <div class="col-xs-4 col-md-2 text-center">
                            <strong>Pendientes</strong><br>
                            <span id="tot-total" style="font-size:18px; font-weight:bold;">—</span>
                        </div>
                        <div class="col-xs-4 col-md-2 text-center">
                            <strong>Kg a aprobar</strong><br>
                            <span id="tot-kg" style="font-size:18px; font-weight:bold;">—</span>
                        </div>
                        <div class="col-xs-4 col-md-3 text-center">
                            <strong class="text-red">Esperan a otro registro</strong><br>
                            <span id="tot-bloq" style="font-size:18px; font-weight:bold;">—</span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive" style="margin-top:10px;">
                    <table class="table table-striped table-bordered table-hover" id="tabla-data">
                        <thead>
                            <tr>
                                {{-- La acción va PRIMERA: con 18 columnas los botones quedaban al final y
                                     había que desplazarse hasta allá solo para aprobar. Además los tres
                                     kilos del acumulado de la OP se juntan en "Avance OP", el nombre del
                                     producto va debajo de su código, y máquina y operario comparten celda:
                                     ningún dato se pierde, solo deja de ocupar una columna cada uno. --}}
                                <th class="width80" title="Aprobar o rechazar">Acción</th>
                                <th class="width70" title="Id Registro produccion temporal">ID</th>
                                <th class="width70" title="Etapa de produccion">Etapa</th>
                                <th class="width70" title="Nota de Venta / Orden de Trabajo / Orden de Produccion. El número de ítem va en cada enlace">Trazabilidad</th>
                                <th class="width70" title="Código del producto y su nombre">Producto</th>
                                <th class="width70" title="Razon Social">Razon Social</th>
                                <th class="width70" title="Avance acumulado de la orden de producción: recibido / procesado / scrap">Avance OP</th>
                                <th class="width70" title="Kilos producidos en ESTE registro">Kg</th>
                                <th class="width70" title="Kilos de desperdicio de ESTE registro">Kg Scrap</th>
                                <th class="width70" title="Kilos de saldo">Kg Saldo</th>
                                <th class="width70" title="Acciones"></th>
                                <th class="width70" title="Máquina y operario del registro">Máquina / Operario</th>
                                <th class="width70" title="Fecha del registro">Fecha</th>
                                <th class="width70" title="Estado del cierre de la unidad de medida de salida de la etapa (rollo, bolsa, pieza, etc.)">Cierre UM Sal.</th>
                            </tr>
                        </thead>
                        {{-- Al entrar no se consulta nada: la consulta recorre media docena de
                             tablas y la pantalla puede abrirse solo de paso. Este aviso ocupa el
                             lugar de la tabla hasta que se pulsa Consultar; DataTables lo reemplaza
                             al pintar la primera vez. --}}
                        <tbody id="tbody-vacio-aviso">
                            <tr>
                                <td colspan="14" class="text-center text-muted" style="padding:18px;">
                                    <i class="fa fa-search"></i>
                                    Elija los filtros que necesite y pulse <strong>Consultar</strong>.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Lo último aprobado, con su número de lote.
     Al aprobar, ese número solo aparece en el aviso del momento: si se cierra,
     recuperarlo obligaba a saber la OP y entrar a la trazabilidad. Aquí queda a
     la vista, y el icono vuelve a abrir la etiqueta. --}}
<div class="row">
    <div class="col-lg-12">
        <div class="box box-success collapsed-box" id="box-ultimos">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-check-circle"></i> Últimos aprobados
                    <small class="text-muted" style="font-size:12px;">— los 15 más recientes de sus etapas</small>
                </h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
                </div>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-condensed table-bordered table-hover" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th title="N° de lote creado al aprobar">Lote</th>
                                <th>Fecha</th>
                                <th>Etapa</th>
                                <th>CodProd</th>
                                <th>Producto</th>
                                <th class="text-right">Kg</th>
                                <th>OP</th>
                                <th>Operario</th>
                                <th>Aprobó</th>
                                <th title="Ver la etiqueta del lote">Etiqueta</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-ultimos">
                            <tr><td colspan="10" class="text-muted">Cargando…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Rechazos que siguen sin corregir, en las etapas del supervisor.
     En regprodlote cada operario ve SOLO los suyos (se filtra por usuario_id),
     que es lo correcto para corregir; pero entonces nadie ve el conjunto y un
     rechazo que el operario no mira se queda ahí sin que nadie lo note. Aquí se
     filtra por etapa y sucursal, no por usuario. Es de solo lectura: corregir
     sigue siendo del operario, que es quien registró. --}}
<div class="row">
    <div class="col-lg-12">
        <div class="box box-warning collapsed-box" id="box-rechazados">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-thumbs-o-down"></i> Rechazados pendientes de corrección
                    <span class="label label-danger" id="rech-contador" style="display:none;"></span>
                    <small class="text-muted" style="font-size:12px;">— de sus etapas, los haya rechazado quien los haya rechazado</small>
                </h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
                </div>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-condensed table-bordered table-hover" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th title="Registro de producción rechazado">Registro</th>
                                <th title="Fecha del rechazo">Fecha</th>
                                <th title="Días que lleva sin corregirse">Días</th>
                                <th>Etapa</th>
                                <th>CodProd</th>
                                <th>Producto</th>
                                <th class="text-right">Kg</th>
                                <th>OP</th>
                                <th title="Operario del registro">Operario</th>
                                <th title="Usuario que registró la producción: es quien puede corregirla">Lo registró</th>
                                <th title="Motivo del rechazo. Incluye quién rechazó y cuándo">Motivo</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-rechazados">
                            <tr><td colspan="11" class="text-muted">Cargando…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Rechazo: la observación es obligatoria, por eso tiene modal propio y no un
     swal de confirmación como la aprobación. --}}
<div class="modal fade" id="modalRechazarRP" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h3 class="modal-title"><i class="fa fa-thumbs-o-down text-red"></i> Rechazar registro <span id="rp-rech-id"></span></h3>
            </div>
            <div class="modal-body">
                <div id="rp-rech-resumen" class="alert alert-warning" style="font-size:12px;"></div>
                @php
                    /* Tope del motivo leido de la propia columna y no escrito a
                       mano: si manana opdetregprodtemp.aprobobs cambia de tamano,
                       el modal lo sigue solo. Mismo patron que otnv/form. */
                    $aux_maxlenAprobobs = 300;
                    $aux_colAprobobs = DB::select(
                        'SELECT CHARACTER_MAXIMUM_LENGTH len'
                        . '  FROM INFORMATION_SCHEMA.COLUMNS'
                        . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
                        . '   AND COLUMN_NAME = ?',
                        ['opdetregprodtemp', 'aprobobs']
                    );
                    if (!empty($aux_colAprobobs) && (int) $aux_colAprobobs[0]->len > 0) {
                        $aux_maxlenAprobobs = (int) $aux_colAprobobs[0]->len;
                    }
                @endphp
                <div class="form-group">
                    <label for="rp-rech-obs" class="control-label requerido">Motivo del rechazo</label>
                    <textarea id="rp-rech-obs" class="form-control" rows="3" maxlength="{{$aux_maxlenAprobobs}}"
                              placeholder="Explique por qué se rechaza: el operario lo va a leer para corregirlo"></textarea>
                    {{-- Contador: para no descubrir el tope al chocar con el. Lo
                         pinta el js leyendo el maxlength de arriba. --}}
                    <div id="rp-rech-contador" style="font-size:11px; text-align:right; color:#888;"></div>
                    <span class="help-block" id="rp-rech-error" style="color:#dd4b39; display:none;">El motivo del rechazo es obligatorio.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnrechazarRP" class="btn btn-danger">
                    <i class="fa fa-thumbs-o-down"></i> Rechazar
                </button>
            </div>
        </div>
    </div>
</div>

@include('generales.modalpdf')
@include('generales.verpdf')
@include('generales.modaletiquetaetapa')
{{-- Modal tarja de pallet (verTarjaPalletConPermiso / abrirTarjaPallet en general.js) --}}
@include('generales.modaltarjapallet')
@include('generales.buscarproductobd')
@endsection
