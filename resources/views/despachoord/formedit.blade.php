<?php
    use App\Models\InvBodegaProducto;
    use Illuminate\Http\Request;
    use App\Models\DespachoSolDet;
    use App\Models\DespachoOrd;
?>
<input type="hidden" name="updated_at" id="updated_at" value="{{$data->updated_at}}">
<input type="hidden" name="id" id="id" value="{{$data->id}}">
<input type="hidden" name="despachosol_id" id="despachosol_id" value="{{$data->despachosol_id}}">
<input type="hidden" name="notaventa_id" id="notaventa_id" value="{{$data->notaventa_id}}">
<input type="hidden" name="aux_sta" id="aux_sta" value="{{$aux_sta}}">
<input type="hidden" name="aux_fechaphp" id="aux_fechaphp" value="{{old('aux_fechaphp', $fecha ?? '')}}">
<input type="hidden" name="aux_iva" id="aux_iva" value="{{$empresa->iva}}">
<input type="hidden" name="direccioncot" id="direccioncot" value="{{old('direccioncot', $data->direccioncot ?? '')}}">
<input type="hidden" name="cliente_id" id="cliente_id" value="{{old('cliente_id', $data->cliente_id ? $data->cliente_id : $data->notaventa->cliente_id ?? '')}}">
<input type="hidden" name="comuna_id" id="comuna_id" value="{{old('comuna_id', $data->comuna_id ?? '')}}">
<input type="hidden" name="formapago_id" id="formapago_id" value="{{old('formapago_id', $data->formapago_id ?? '')}}">
<input type="hidden" name="plazopago_id" id="plazopago_id" value="{{old('plazopago_id', $data->plazopago_id ?? '')}}">
<input type="hidden" name="giro_id" id="giro_id" value="{{old('giro_id', $data->giro_id ?? '')}}">
<input type="hidden" name="sucursal_id" id="sucursal_id" value="{{old('sucursal_id', $sucurArray[0] ?? '')}}">


@if($aux_sta==1)
    <input type="hidden" name="vendedor_id" id="vendedor_id" value="{{old('vendedor_id', $vendedor_id ?? '')}}">
@else
    <input type="hidden" name="vendedor_id" id="vendedor_id" value="{{old('vendedor_id', $data->vendedor_id ?? '')}}">
@endif
<input type="hidden" name="region_id" id="region_id" value="{{old('region_id', $data->region_id ?? '')}}">
<input type="hidden" name="provincia_id" id="provincia_id" value="{{old('provincia_id', $data->provincia_id ?? '')}}">
<input type="hidden" name="usuario_id" id="usuario_id" value="{{old('usuario_id', auth()->id() ?? '')}}">

<input type="hidden" name="neto" id="neto" value="{{old('neto', $data->neto ?? '')}}">
<input type="hidden" name="iva" id="iva" value="{{old('iva', $data->iva ?? '')}}">
<input type="hidden" name="total" id="total" value="{{old('total', $data->total ?? '')}}">
<input type="hidden" name="imagen" id="imagen" value="{{old('imagen', $data->oc_file ?? '')}}">

<?php
    $disabledReadOnly = "";
    $disabledcliente = "";
    $enableCamposCot = ""; //Este campo lo cambio a disbles si llegara a necesitar desactivar los campos marcados con esta variable
    //Si la pantalla es de aprobacion de Cotizacion desactiva todos input
    //$aux_statusPant=='0', Pantalla normal CRUD de Cotizacion
    //$aux_statusPant=='1', Aprobar o rechazar cotización. Y colocar una observacion
    if($aux_sta==3){
        $disabledReadOnly = ' disabled ';
    }
    $disabledReadOnly = " readonly";
    $aux_concot = false;
    if ($aux_sta==2 and $data->cotizacion_id and $data->id){
        $disabledcliente = ' disabled ';
        $aux_concot = true;
    }
    $disabledcliente = " disabled";

?>
<div class="row">
    <div class="col-xs-12 col-sm-12">
        <div class="box box-danger" style="margin-bottom: 0px;margin-top: 2px;">
            <div class="box-header with-border">
                <div class="box-body">
                    @include('despachoord.datosform')
                </div>
            </div>
        </div>
    </div>    
    <div style="display:none;" class="col-xs-12 col-sm-3">
        <div class="box box-danger" style="margin-bottom: 0px;margin-top: 2px;">
            <div class="box-header with-border">
                <div class="box-body">
                    <div class="row">
                        <div class="form-group col-xs-12 col-sm-12">
                            <label id="lboc_id" name="lboc_id" for="oc_id" class="control-label">Nro OrdenCompra</label>
                            <div class="input-group">
                                <input type="text" name="oc_id" id="oc_id" class="form-control validar-texto-xml" value="{{old('oc_id', $data->oc_id ?? '')}}" placeholder="Nro Orden de Compra" {{$enableCamposCot}}/>
                            </div>
                        </div>
                        <div class="form-group col-xs-12 col-sm-12">
                            <label id="lboc_id" name="lboc_id" for="oc_file" class="control-label">Adjuntar OC</label>
                            <div class="input-group">
                                <input type="file" name="oc_file" id="oc_file" class="form-control" data-initial-preview='{{isset($data->oc_file) ? Storage::url("imagenes/notaventa/$data->oc_file") : ""}}' accept="image/*"/>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="box box-danger" style="margin-bottom: 0px;margin-top: 2px;">
    <div class="box-header with-border">
        <h3 class="box-title">Detalle - Sucursal Despacho: {{$data->despachosol->sucursal->nombre}}</h3>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover" id="tabla-data" style="font-size:14px">
                    <thead>
                        <tr>
                            <th style="display:none;" class="width30">ID</th>
                            <th style="display:none;">NotaVentaDetalle_ID</th>
                            <th style="display:none;">cotizacion_ID</th>
                            <th class="tooltipsC" title="Código Producto">CodProd</th>
                            <th style="display:none;">CódInterno</th>
                            <th style="display:none;">Cant</th>
                            <th>Cant</th>
                            <th>Desp</th>
                            <!--<th>SolDesp</th>-->
                            <th>Saldo</th>
                            <th class='tooltipsC' title='Marcar todo' style="text-align:center;display:none;">
                                <div class='checkbox'>
                                    <label style='font-size: 1.2em'>
                                        <input type='checkbox' id='marcarTodo' name='marcarTodo' checked>
                                        <span class='cr'><i class='cr-icon fa fa-check'></i></span>
                                    </label>
                                </div>
                            </th>
                            <th class="width70">OrdDesp</th>
                            <th>Bodegas</th>
                            <th style="display:none;">UnidadMedida</th>
                            <th>Nombre</th>
                            <th style="display:none;">Clase<br>Sello</th>
                            <th style="display:none;">Diam<br>Ancho</th>
                            <th style="display:none;">Diametro</th>
                            <th style="display:none;">Largo</th>
                            <th style="display:none;">Largo</th>
                            <th style="display:none;">Esp</th>
                            <th style="display:none;">Espesor</th>
                            <th>Peso</th>
                            <th style="display:none;">Peso</th>
                            <th>Kilos</th>
                            <th style="display:none;">Total Kilos</th>
                            <th style="display:none;">TU</th>
                            <th style="display:none;">TUnion</th>
                            <th style="display:none;">Desc</th>
                            <th style="display:none;">DescPorc</th>
                            <th style="display:none;">DescVal</th>
                            <th>PUnit</th>
                            <th style="display:none;">Precio Neto Unit</th>
                            <th style="display:none;">V Kilo</th>
                            <th style="display:none;">Precio X Kilo</th>
                            <th style="display:none;">Precio X Kilo Real</th>
                            <th>Sub Total</th>
                            <th style="display:none;">Sub Total Neto</th>
                            <th style="display:none;">Sub Total Neto Sin Formato</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($aux_sta==2 or $aux_sta==3)
                            <?php 
                                $aux_nfila = 0; $i = 0;
                                $cantordTotal = 0;
                            ?>
                            @foreach($detalles as $detalle)
                                <?php 
                                    $aux_nfila++;
                                    $cantordTotal = $cantordTotal + $detalle->cantdesp;
                                    $peso = $detalle->notaventadetalle->totalkilos/$detalle->notaventadetalle->cant;
                                    $totalkilosItem = ($detalle->notaventadetalle->totalkilos/$detalle->notaventadetalle->cant) * $detalle->cantdesp;
                                    $sql = "SELECT cantdesp
                                            FROM vista_sumorddespdet
                                            WHERE despachosoldet_id=$detalle->despachosoldet_id";
                                    $datasuma = DB::select($sql);
                                    if(empty($datasuma)){
                                        $sumacantorddesp= 0;
                                    }else{
                                        $sumacantorddesp= $datasuma[0]->cantdesp;
                                    }
                                    $aux_saldo = $detalle->despachosoldet->cantsoldesp - $sumacantorddesp;
                                    $subtotalItem = $detalle->cantdesp * $detalle->notaventadetalle->preciounit;
                                    $invbodegaproductos = $detalle->notaventadetalle->producto->invbodegaproductos;
                                    // Si el producto requiere fabricacion, solo mostrar las bodegas donde
                                    // efectivamente hay stock de los lotes de produccion asignados a este
                                    // item (via invmovdetnvdet, que enlaza el movimiento con la nota de venta
                                    // detalle) - ya sea que el lote siga en su bodega de produccion (aun no
                                    // aprobada la solicitud) o ya este en Picking (solicitud aprobada). Si no
                                    // hay ningun lote/picking vinculado todavia, no se muestra ninguna bodega.
                                    // Mismo criterio que en form.blade.php (crearord).
                                    /* La columna requiere_fabricacion tampoco existe en produccion, asi
                                       que hoy este bloque no se ejecutaria alla; se pide la tabla de todas
                                       formas para no depender de ese detalle. */
                                    if ($detalle->notaventadetalle->requiere_fabricacion == 1
                                        and \Illuminate\Support\Facades\Schema::hasTable('despachosoldet_opdetregprod')) {
                                        // Se restringe a los lotes asignados A ESTE item: agrupar solo por bodega
                                        // (sin filtrar por lote) hacia aparecer bodegas que tienen stock de OTROS
                                        // lotes del mismo producto ajenos a este despacho.
                                        $lotesDeEsteItem = DB::table('despachosoldet_opdetregprod')
                                            ->where('despachosoldet_id', $detalle->despachosoldet_id)
                                            ->whereNotNull('opdetregprod_id')   // la fila "sin lote" no es un lote
                                            ->pluck('opdetregprod_id');
                                        /* Si el item no tiene ningun lote -pidio solo stock sin lote, que no
                                           viene de produccion- no hay por donde filtrar. Se dejan las bodegas
                                           como en cualquier item sin fabricacion: filtrar por una lista vacia
                                           no devuelve ninguna y el item quedaria sin poder despacharse. */
                                        if ($lotesDeEsteItem->count()) {
                                            $bodegaproductoIdsConLote = DB::table('invmovdetnvdet as imdnv')
                                                ->join('invmovdet as imd', 'imd.id', '=', 'imdnv.invmovdet_id')
                                                ->join('invmovdet_opdetregprod as iodr', 'iodr.invmovdet_id', '=', 'imd.id')
                                                ->where('imdnv.notaventadetalle_id', $detalle->notaventadetalle->id)
                                                ->whereIn('iodr.opdetregprod_id', $lotesDeEsteItem)
                                                ->whereNull('imd.deleted_at')
                                                ->groupBy('imd.invbodegaproducto_id')
                                                ->havingRaw('SUM(imd.cant) > 0')
                                                ->pluck('imd.invbodegaproducto_id');
                                            $invbodegaproductos = $invbodegaproductos->whereIn('id', $bodegaproductoIdsConLote);
                                        }
                                        // En Orden de Despacho el stock ya fue reservado y movido a Picking; si hay
                                        // bodega de picking (tipo=1) se muestra solo esa, no la bodega de origen
                                        // donde aun queda el saldo no reservado del mismo lote.
                                        $bodegasPickingItem = $invbodegaproductos->filter(function ($bp) {
                                            return $bp->invbodega->tipo == 1;
                                        });
                                        if ($bodegasPickingItem->isNotEmpty()) {
                                            $invbodegaproductos = $bodegasPickingItem;
                                        }
                                    }

                                    $aux_cantBodSD = 0;
                                    $despachosoldet = DespachoSolDet::findOrFail($detalle->despachosoldet_id);
                                    //BUSCO MOVIMIENTO DE INVENTARIO DE ESTA SOLICITUD  PRODUCTO EN BODEGA DE SOLDESP
                                    //PARA SABER EL SALDO DE CANT DE PRODUCTOS APARTADOS
                                    foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                                        if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                                            foreach ($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps as $invmovdet_bodsoldesp){
                                                $aux_cantBodSD += $invmovdet_bodsoldesp->invmovdet->cant;
                                            }
                                        }
                                    }
                                    //BUSCO LOS MOVIMIENTOS DE INVENTARIO EN FUNCION DEL DESPACHO, ES DECIR LO QUE SALIO DE LA BODEGA DE SOLDESP Y QUE DESCONTO DEL INV DE PRODUCTO APARTADOS EN DICHA SOLICITUD DE DESPACHO
                                    foreach ($despachosoldet->despachoorddets as $despachoorddet){
                                        $DespachoOrd = DespachoOrd::findOrFail($despachoorddet->despachoord_id);
                                        if(!$DespachoOrd->despachoordanul ){
                                            foreach ($despachoorddet->despachoorddet_invbodegaproductos as $despachoorddet_invbodegaproducto){
                                                foreach ($despachoorddet_invbodegaproducto->invmovdet_bodorddesps as $invmovdet_bodorddesp){
                                                    //SUMO SOLO EL MOVIMIENTO DE LA BODEGA DE SOL DESPACHO
                                                    if($invmovdet_bodorddesp->invmovdet->invbodegaproducto->invbodega->nomabre == "SolDe"){
                                                        $aux_cantBodSD += $invmovdet_bodorddesp->invmovdet->cant;
                                                    }
                                                }
                                                //SI AUN NO HAY MOVIMIENTO DE INVENTARIO RESTA LOS QUE ESTA EN despachoorddet_invbodegaproducto 
                                                //ESTO ES POR SI ACASO HAY UNA ORDEN DE DESPACHO SIN GUARDAR EN LA PANTALLA INDEX DE ORDEN DE DESPACHO
                                                if (sizeof($despachoorddet_invbodegaproducto->invmovdet_bodorddesps) == 0){
                                                    if($detalle->id != $despachoorddet_invbodegaproducto->despachoorddet_id){
                                                        $aux_cantBodSD += $despachoorddet_invbodegaproducto->cant;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    $aux_ancho = $detalle->notaventadetalle->producto->diametro;
                                    $aux_anchonum = $detalle->notaventadetalle->producto->diametro;
                                    $aux_espesor = $detalle->notaventadetalle->producto->espesor;
                                    $aux_espesornum = $detalle->notaventadetalle->producto->espesor;
                                    $aux_largo = $detalle->notaventadetalle->producto->long . "Mts";
                                    $aux_largonum = $detalle->notaventadetalle->producto->long;
                                    $aux_cla_sello_nombre = isset($detalle->notaventadetalle->producto->claseprod) ? $detalle->notaventadetalle->producto->claseprod->cla_nombre : "";
                                    //$aux_producto_nombre = $detalle->notaventadetalle->producto->nombre;
                                    $aux_categoria_nombre = $detalle->notaventadetalle->producto->categoriaprod->nombre;
                                    $aux_atribAcuTec = "";
                                    $aux_staAT = false;
                                    if ($detalle->notaventadetalle->producto->acuerdotecnico != null){
                                        $AcuTec = $detalle->notaventadetalle->producto->acuerdotecnico;
                                        //$aux_producto_nombre = nl2br($AcuTec->producto->categoriaprod->nombre . ", " . $detalle->notaventadetalle->unidadmedida->nombre . ", " . $AcuTec->at_desc);
                                        $aux_ancho = $AcuTec->at_ancho . " " . ($AcuTec->at_ancho ? $AcuTec->anchounidadmedida->nombre : "");
                                        $aux_anchonum = $AcuTec->at_ancho;
                                        $aux_largo = $AcuTec->at_largo . " " . ($AcuTec->at_largo ? $AcuTec->largounidadmedida->nombre : "");
                                        $aux_largonum = $AcuTec->at_largo;
                                        $aux_espesor = number_format($AcuTec->at_espesor, 3, ',', '.');
                                        $aux_espesornum = $AcuTec->at_espesor;
                                        $aux_cla_sello_nombre = $AcuTec->claseprod->cla_nombre;
                                        $aux_atribAcuTec = $AcuTec->color->nombre . " " . $AcuTec->materiaprima->nombre . " " . $AcuTec->at_impresoobs;
                                        $aux_staAT = true;
                                    }
                                    $aux_producto_nombre = $detalle->notaventadetalle->producto->glosa;

                                    // CC (editar): validación por cadena completa de producción (BFS bidireccional centralizado)
                                    /* Lo que la solicitud tomo de stock que NO viene de produccion.
                                       Hay que mostrarlo: sin esto la etiqueta del lote aparecia junto
                                       al total de la bodega y parecia que todo venia de ese lote,
                                       cuando puede ser solo una parte. */
                                    /* Estas dos consultas corren para CADA item, sin depender de
                                       requiere_fabricacion, y despachosoldet_opdetregprod es una tabla del
                                       Modulo Produccion que NO existe en la rama de produccion: al combinar
                                       las ramas, si el codigo sube antes de correr las migraciones, editar una
                                       orden de despacho se cae con "Base table or view not found". Medido con
                                       el simulacro de tablas ausentes: 22 consultas en 10 ordenes.
                                       Sin la tabla no hay lotes asignados ni validacion CC que hacer, que es
                                       exactamente como se comporta produccion hoy. */
                                    $aux_modProdTablas = \Illuminate\Support\Facades\Schema::hasTable('despachosoldet_opdetregprod');

                                    $aux_sinLoteEdit  = 0;
                                    $lotesAsigDetEdit = [];
                                    if ($aux_modProdTablas) {
                                        $aux_sinLoteEdit = (float) DB::table('despachosoldet_opdetregprod')
                                            ->where('despachosoldet_id', $detalle->despachosoldet_id)
                                            ->whereNull('opdetregprod_id')
                                            ->sum('cant');

                                        $lotesAsigDetEdit = DB::select(
                                            'SELECT dop.opdetregprod_id, dop.cant FROM despachosoldet_opdetregprod dop'
                                            . ' WHERE dop.despachosoldet_id = ?'
                                            . ' AND dop.opdetregprod_id IS NOT NULL',   // sin lote no hay cadena CC que validar
                                            [$detalle->despachosoldet_id]
                                        );
                                    }
                                    /* Los codigos de lote, todos de una vez: en el bucle de abajo
                                       cada uno seria una consulta la primera vez. Ver codigosDeIds(). */
                                    \App\Models\OpDetRegProd::codigosDeIds(
                                        collect($lotesAsigDetEdit)->pluck('opdetregprod_id')->all());

                                    $ccLotesBloqueadosDetEdit  = [];
                                    $totalCantBloqueadaDetEdit = 0;
                                    foreach ($lotesAsigDetEdit as $la) {
                                        $ccVal = \App\Models\CcValidacion::verificarCadenaDespacho($la->opdetregprod_id);
                                        if ($ccVal['bloqueado']) {
                                            $ccLotesBloqueadosDetEdit[] = [
                                                'opdetregprod_id' => $la->opdetregprod_id,
                                                'cant'            => $la->cant,
                                                'ids_bloqueados'  => $ccVal['ids_bloqueados'],
                                                'sin_muestra'     => $ccVal['sin_muestra'],
                                            ];
                                        }
                                    }
                                    $totalCantBloqueadaDetEdit = array_sum(array_column($ccLotesBloqueadosDetEdit, 'cant'));
                                ?>
                                <tr name="fila{{$aux_nfila}}" id="fila{{$aux_nfila}}">
                                    <td style="display:none;" name="NVdet_idTD{{$aux_nfila}}" id="NVdet_idTD{{$aux_nfila}}">
                                        @if ($aux_sta==2)
                                            {{$detalle->id}}
                                        @else
                                            0
                                        @endif
                                    </td>
                                    <td style="display:none;">
                                        @if ($aux_sta==2)
                                            <input type="text" name="NVdet_id[]" id="NVdet_id{{$aux_nfila}}" class="form-control" value="{{$detalle->id}}" style="display:none;"/>
                                        @else
                                            <input type="text" name="NVdet_id[]" id="NVdet_id{{$aux_nfila}}" class="form-control" value="0" style="display:none;"/>
                                        @endif
                                    </td>
                                    <td style="display:none;">
                                        @if ($aux_sta==2)
                                            <input type="text" name="cotizaciondetalle_id[]" id="cotizaciondetalle_id{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->cotizaciondetalle_id}}" style="display:none;"/>
                                        @else
                                            <input type="text" name="cotizaciondetalle_id[]" id="cotizaciondetalle_id{{$aux_nfila}}" class="form-control" value="{{$detalle->id}}" style="display:none;"/>
                                        @endif
                                    </td>
                                    <td name="producto_idTD{{$aux_nfila}}" id="producto_idTD{{$aux_nfila}}">
                                        @if ($detalle->notaventadetalle->producto->acuerdotecnico)
                                            <a class="btn-accion-tabla btn-sm tooltipsC" title="" onclick="genpdfAcuTec({{$detalle->notaventadetalle->producto->acuerdotecnico->id}},{{$data->notaventa->cliente_id}},1)" data-original-title="Acuerdo Técnico PDF">
                                                {{$detalle->notaventadetalle->producto_id}}
                                            </a>
                                        @else
                                            {{$detalle->notaventadetalle->producto_id}}
                                        @endif
                                        <input type="text" name="producto_id[]" id="producto_id{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->producto_id}}" style="display:none;"/>
                                    </td>
                                    <td style="display:none;">
                                        <input type="text" name="codintprod[]" id="codintprod{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->producto->codintprod}}" style="display:none;"/>
                                    </td>
                                    <td style="text-align:right;display:none;">
                                        @if ($aux_sta==2)
                                            <input type="text" name="cant[]" id="cant{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->cant}}" style="display:none;"/>
                                        @else 
                                            <input type="text" name="cant[]" id="cant{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->cant - $detalle->notaventadetalle->cantusada}}" style="display:none;"/>
                                        @endif
                                    </td>
                                    <td name="cantTD{{$aux_nfila}}" id="cantTD{{$aux_nfila}}" style="text-align:right">
                                        {{$detalle->despachosoldet->cantsoldesp}}
                                    </td>
                                    <td name="cantorddespF{{$aux_nfila}}" id="cantorddespF{{$aux_nfila}}" style="text-align:right">
                                        {{$sumacantorddesp - $detalle->cantdesp}}
                                    </td>
                                    <td name="saldocantOrigF{{$aux_nfila}}" id="saldocantOrigF{{$aux_nfila}}" style="text-align:right;display:none;">
                                        {{$aux_saldo + $detalle->cantdesp}}
                                    </td>
                                    <td name="saldocantF{{$aux_nfila}}" id="saldocantF{{$aux_nfila}}" style="text-align:right">
                                        {{$aux_saldo}}
                                    </td>
                                    <td class='tooltipsC' style='text-align:center;display:none;' class='tooltipsC' title='Marcar'>
                                        <div class='checkbox'>
                                            <label style='font-size: 1.2em'>
                                                <input type="checkbox" class="checkllenarCantOrd" id="llenarCantOrd{{$aux_nfila}}" name="llenarCantOrd{{$aux_nfila}}" onclick="llenarCantOrd({{$aux_nfila}})" checked>
                                                <span class='cr'><i class='cr-icon fa fa-check'></i></span>
                                            </label>
                                        </div>
                                    </td>
                                    <td name="cantordF{{$aux_nfila}}" id="cantordF{{$aux_nfila}}" style="text-align:right">
                                        <input type="text" name="cantord[]" id="cantord{{$aux_nfila}}" class="form-control numerico cantordsum" onkeyup="actSaldo({{$aux_nfila}})" value="{{$detalle->cantdesp}}" fila="{{$aux_nfila}}" style="text-align:right;" readonly/>
                                    </td>
                                    <td name="bodegasTB{{$aux_nfila}}" id="bodegasTB{{$aux_nfila}}" style="text-align:right;">
                                        <table class="table" id="tabla-bod" style="font-size:14px;table-layout: fixed;width: 200px;">
                                            <tbody>
                                                <?php $i=0; //dd($invbodegaproductos) ?>
                                                @foreach($invbodegaproductos as $invbodegaproducto)
                                                    @if ($invbodegaproducto->invbodega->sucursal_id == $data->despachosol->sucursal_id)
                                                        <?php
                                                            $i++;
                                                            //dd($invbodegaproductos);
                                                            $request = new Request();
                                                            $request["invbodegaproducto_id"] = $invbodegaproducto->id;
                                                            $request["producto_id"] = $invbodegaproducto->producto_id;
                                                            $request["invbodega_id"] = $invbodegaproducto->invbodega_id;
                                                            $request["tipo"] = 2;
                                                            $existencia = InvBodegaProducto::existencia($request);
                                                            $aux_cant = 0;
                                                            /* Lo que ESTA orden ya tiene asignado en esta bodega. Se calcula
                                                               aqui arriba porque lo necesitan dos cosas: el techo de stock y
                                                               la decision de dibujar o no la fila de Picking. */
                                                            $aux_asignadoFila = 0;
                                                            foreach ($detalle->despachoorddet_invbodegaproductos as $aux_odBPf) {
                                                                if ($aux_odBPf->invbodegaproducto_id == $invbodegaproducto->id) {
                                                                    $aux_asignadoFila = (float) $aux_odBPf->cant * -1;
                                                                }
                                                            }
                                                            //$existencia = $invbodegaproductoobj->consexistencia($request);
                                                            $aux_stock = $invbodegaproducto->invbodega->nomabre == "SolDe" ? $aux_cantBodSD  : $existencia["stock"]["cant"];
                                                            $aux_valueStock = ""; 
                                                            if(array_key_exists($invbodegaproducto->id . "-" . $detalle->id, $arrayBodegasPicking)){
                                                                $aux_stock = $arrayBodegasPicking[$invbodegaproducto->id . "-" . $detalle->id]["stock"];
                                                                $aux_valueStock =  $aux_stock == 0 ? "" : $aux_stock;
                                                            }else{
                                                                //SI NO ESTA EN EL ARRAY DE $arrayBodegasPicking NO TIENE PICKING, ENTONCES LE ASIGNO 0
                                                                if($invbodegaproducto->invbodega->nomabre == "SolDe"){
                                                                    $aux_stock = 0;
                                                                }else{
                                                                    $aux_stock = $existencia["stock"]["cant"];

                                                                    /* existencia() es el stock BRUTO y no sabe de duenos: ahi puede
                                                                       haber material reservado, reasignado o fabricado para OTRO
                                                                       item. Esta fila es la que ofrece tomar de bodega lo que no
                                                                       esta apartado en picking, asi que se acota a lo que ESTE item
                                                                       puede tomar (mismo criterio que la pantalla de crear).

                                                                       Al EDITAR se suma lo que ESTA orden ya tiene asignado en esta
                                                                       bodega: ese material esta fuera por su culpa y vuelve si se
                                                                       baja la cantidad. Y el resultado nunca queda por debajo de lo
                                                                       suyo, porque mas abajo el input solo se precarga
                                                                       "@if ($aux_stock > 0 ...)": con un cero se perderia al guardar
                                                                       la cantidad que la orden ya tenia.

                                                                       La bandera se calcula una sola vez por pantalla; sin el Modulo
                                                                       Produccion esta pantalla se comporta igual que siempre. */
                                                                    $aux_tomadoEstaOrd = $aux_asignadoFila;
                                                                    if (!isset($aux_srActivoEd)) {
                                                                        /* && y no "and": en una asignacion "and" tiene menor
                                                                           precedencia que "=" y solo se guardaria el primer termino. */
                                                                        $aux_srActivoEd = class_exists('\App\Models\StockReserva')
                                                                            && \Illuminate\Support\Facades\Schema::hasTable('stockreserva')
                                                                            && \Illuminate\Support\Facades\Schema::hasTable('prodreasignacion');
                                                                    }
                                                                    if ($aux_srActivoEd and !empty($detalle->notaventadetalle_id)) {
                                                                        $aux_dispItemEd = \App\Models\StockReserva::disponibleParaNvdet(
                                                                            $invbodegaproducto->id, $detalle->notaventadetalle_id
                                                                        ) + $aux_tomadoEstaOrd;
                                                                        if ($aux_dispItemEd < $aux_stock) {
                                                                            $aux_stock = $aux_dispItemEd;
                                                                        }
                                                                    }
                                                                    if ($aux_stock < $aux_tomadoEstaOrd) {
                                                                        $aux_stock = $aux_tomadoEstaOrd;
                                                                    }
                                                                }
                                                            }
                                                            if ($invbodegaproducto->invbodega->sucursal_id == 1) {
                                                                $colorSuc = "#26ff00";
                                                            }
                                                            if ($invbodegaproducto->invbodega->sucursal_id == 2) {
                                                                $colorSuc = "#1500ff";
                                                            }
                                                            if ($invbodegaproducto->invbodega->sucursal_id == 3) {
                                                                $colorSuc = "#00c3ff";
                                                            }
                                                            //$stadespsinstock VARIABLE QUE ME PERMITE SABER SI EL PRODUCTO PERMITE HACER DESPACHO SIN EXISTENCIA
                                                            $stadespsinstock = 0;
                                                            if($invbodegaproducto->invbodega->tipo != 1 and $detalle->notaventadetalle->producto->categoriaprod->stadespsinstock == 1){
                                                                $stadespsinstock=$detalle->notaventadetalle->producto->categoriaprod->stadespsinstock;
                                                            }
                                                            // CC Fase 8 (editar): bloqueo en bodega picking de esta línea
                                                            $aux_cc_bloq_cant_e  = 0;
                                                            $aux_cc_bloq_lotes_e = [];
                                                            if ($totalCantBloqueadaDetEdit > 0 && array_key_exists($invbodegaproducto->id . "-" . $detalle->id, $arrayBodegasPicking)) {
                                                                $aux_cc_bloq_cant_e  = $totalCantBloqueadaDetEdit;
                                                                $aux_cc_bloq_lotes_e = $ccLotesBloqueadosDetEdit;
                                                            }
                                                            $aux_stock_base_e   = ($aux_valueStock !== '') ? (int)$aux_valueStock : (int)$aux_stock;
                                                            $aux_maxDesp_e      = ($aux_cc_bloq_cant_e > 0) ? max(0, $aux_stock_base_e - $aux_cc_bloq_cant_e) : (int)$aux_stock;
                                                            $aux_stockvalorig_e = ($aux_cc_bloq_cant_e > 0) ? $aux_maxDesp_e : $aux_stock;
                                                            $aux_cc_max_attr_e  = $aux_cc_bloq_cant_e > 0 ? 'data-cc-max="' . $aux_maxDesp_e . '"' : '';
                                                        ?>
                                                        {{-- La bodega de Picking (invbodega.tipo = 1, la que se ve como "SolDe")
                                                             solo se dibuja si tiene algo para ESTE item. Al EDITAR, "algo" es
                                                             stock en picking O una cantidad ya asignada por esta orden: una fila
                                                             con cantidad asignada y stock 0 NO se puede ocultar, porque el input
                                                             dejaria de enviarse y esa cantidad se perderia al guardar.
                                                             Las bodegas normales (tipo 2) se muestran igual que siempre. --}}
                                                        @if (in_array($invbodegaproducto->invbodega_id,$array_bodegasmodulo) AND ($invbodegaproducto->invbodega->activo == 1) AND ($invbodegaproducto->invbodega->tipo != 1 or $aux_asignadoFila > 0 or (array_key_exists($invbodegaproducto->id . "-" . $detalle->id, $arrayBodegasPicking) and $arrayBodegasPicking[$invbodegaproducto->id . "-" . $detalle->id]["stock"] > 0))) <!--SOLO MUESTRA LAS BODEGAS TIPO 1, LAS TIPO 2 NO LAS MUESTRA YA QYE SON DE DESPACHO -->
                                                            <tr name="fbod{{$invbodegaproducto->id}}" id="fbod{{$invbodegaproducto->id}}">
                                                                <td name="invbodegaproducto_idTD{{$invbodegaproducto->id}}" id="invbodegaproducto_idTD{{$invbodegaproducto->id}}" style="text-align:left;display:none;">
                                                                    <input type="text" name="invbodegaproducto_producto_id[]" id="invbodegaproducto_producto_id{{$invbodegaproducto->id}}" class="form-control" value="{{$detalle->notaventadetalle->producto_id}}" style="display:none;"/>
                                                                    <input type="text" name="invbodegaproducto_id[]" id="invbodegaproducto_id{{$invbodegaproducto->id}}" class="form-control" value="{{$invbodegaproducto->id}}" style="display:none;"/>
                                                                    <input type="text" name="invbodegaproductoNVdet_id[]" id="invbodegaproductoNVdet_id{{$aux_nfila}}" class="form-control" value="{{$detalle->id}}" style="display:none;"/>
                                                                    {{$invbodegaproducto->id}}
                                                                </td>
                                                                <td style="text-align:left;padding-right: 0px;padding-left: 2px;padding-top: 4px;padding-bottom: 4px;" class="tooltipsC" title='Bodega: {{$invbodegaproducto->invbodega->nombre}} / {{$invbodegaproducto->invbodega->sucursal->nombre}}'>
                                                                    <div class="centrarhorizontal">
                                                                        <p name="nomabreTD{{$invbodegaproducto->id}}" id="nomabreTD{{$invbodegaproducto->id}}" style="color:{{$colorSuc}};font-size: 11px;margin-bottom: 0px">{{$invbodegaproducto->invbodega->nombre}} {{$invbodegaproducto->invbodega->sucursal->abrev}}</p>
                                                                    </div>
                                                                </td>
                                                                <td style="text-align:right;padding-left: 0px;padding-right: 0px;padding-top: 4px;padding-bottom: 4px;"  class='tooltipsC' title='Stock disponible'>
                                                                    <div name="stockcantTD{{$aux_nfila}}-{{$invbodegaproducto->id}}" id="stockcantTD{{$aux_nfila}}-{{$invbodegaproducto->id}}" class="centrarhorizontal">
                                                                        {{$aux_stock}}
                                                                    </div>
                                                                </td>
                                                                <td class="width90" name="cantorddespFInput{{$invbodegaproducto->id}}" id="cantorddespFInput{{$invbodegaproducto->id}}" style="text-align:right;padding-top: 4px;padding-bottom: 4px;">
                                                                    {{-- Tambien cuando esta orden YA TIENE una cantidad asignada en
                                                                         esta bodega ($aux_asignadoFila), aunque el stock figure en 0.
                                                                         Pasa en la bodega de Picking de una orden ya despachada: el
                                                                         picking esta consumido, $aux_stock vale 0 y la cantidad no se
                                                                         dibujaba, de modo que al abrir a editar y guardar se perdia lo
                                                                         que la orden tenia. El input es el unico que la envia. --}}
                                                                    @if ($aux_stock > 0 or $stadespsinstock == 1 or $aux_asignadoFila > 0)
                                                                        @foreach($detalle->despachoorddet_invbodegaproductos as $despachoorddet_invbodegaproducto)
                                                                            @if ($despachoorddet_invbodegaproducto->invbodegaproducto_id == $invbodegaproducto->id)
                                                                                <?php 
                                                                                    $aux_cant = $despachoorddet_invbodegaproducto->cant * -1
                                                                                ?>
                                                                            @endif
                                                                        @endforeach
                                                                    @else
                                                                    <!--
                                                                        <a class='btn-sm tooltipsC' title='Sin Stock'>
                                                                            <i class='fa fa-fw fa-question-circle text-aqua'></i>
                                                                        </a>
                                                                    -->
                                                                    @endif
                                                                    <input type="text" name="invcant[]" id="invcant{{$aux_nfila}}-{{$invbodegaproducto->id}}" class="form-control tooltipsC numerico bod{{$aux_nfila}} cantord{{$aux_nfila}} {{$invbodegaproducto->invbodega->nomabre}} dismpadding" onkeyup="sumbod({{$aux_nfila}},'{{$aux_nfila}}-{{$invbodegaproducto->id}}','OD')" style="text-align:right;" value="{{($aux_cant)}}" title='Cant a despachar (máx: {{$aux_stockvalorig_e}})' nomabrbod="{{$invbodegaproducto->invbodega->nomabre}}" filabod="{{$invbodegaproducto->id}}" stockvalororig="{{$aux_stockvalorig_e}}" {!! $aux_cc_max_attr_e !!}/>
                                                                    {{-- CC (editar): badge de cant bloqueada por lotes con CC rechazada o sin muestra (NR1) --}}
                                                                    @foreach($aux_cc_bloq_lotes_e as $blInfo)
                                                                        @if(!empty($blInfo['sin_muestra']))
                                                                            <br><span class="label label-danger tooltipsC" style="font-size:9px;display:inline-block;margin-top:2px;white-space:normal;"
                                                                                title="Lote {{\App\Models\OpDetRegProd::codigoDeId($blInfo['opdetregprod_id'])}}: {{$blInfo['cant']}} un. bloqueadas — etapa requiere muestra CC y no tiene ninguna. Contacte a CC. Máx a despachar: {{$aux_stockvalorig_e}}.">
                                                                                <i class="fa fa-ban"></i> L {{\App\Models\OpDetRegProd::codigoDeId($blInfo['opdetregprod_id'])}}: -{{$blInfo['cant']}} sin muestra CC
                                                                            </span>
                                                                        @else
                                                                            <br><span class="label label-danger tooltipsC" style="font-size:9px;display:inline-block;margin-top:2px;white-space:normal;"
                                                                                title="Lote {{\App\Models\OpDetRegProd::codigoDeId($blInfo['opdetregprod_id'])}}: {{$blInfo['cant']}} un. bloqueadas — muestra CC rechazada sin desbloquear. Máx a despachar: {{$aux_stockvalorig_e}}.">
                                                                                <i class="fa fa-lock"></i> L {{\App\Models\OpDetRegProd::codigoDeId($blInfo['opdetregprod_id'])}}: -{{$blInfo['cant']}} bl. <?php
                                                                                    $mIds = array_map('trim', explode(',', $blInfo['ids_bloqueados']));
                                                                                    $mLinks = [];
                                                                                    foreach ($mIds as $mId) {
                                                                                        $mLinks[] = '<a href="javascript:void(0);" onclick="genpdfCC(' . $mId . ')" class="tooltipsC" title="Ver PDF muestra #' . $mId . '" style="color:#fff;text-decoration:underline;cursor:pointer;font-weight:bold;">Mtra.#' . $mId . '</a>';
                                                                                    }
                                                                                    echo implode(', ', $mLinks);
                                                                                ?>
                                                                            </span>
                                                                        @endif
                                                                    @endforeach
                                                                    {{-- De donde viene lo que hay en picking. El detalle va en un
                                                                         modal y no debajo del campo: con varios lotes la fila crecia
                                                                         sin control. Los datos viajan en el enlace, asi que abrirlo
                                                                         no cuesta una consulta mas. --}}
                                                                    @php
                                                                        $aux_origenEdit = [];
                                                                        foreach ($lotesAsigDetEdit as $aux_lo) {
                                                                            $aux_origenEdit[] = [
                                                                                'lote' => $aux_lo->opdetregprod_id,
                                                                                'lote_codigo' => \App\Models\OpDetRegProd::codigoDeId($aux_lo->opdetregprod_id),
                                                                                'cant' => (float) $aux_lo->cant,
                                                                            ];
                                                                        }
                                                                        if ($aux_sinLoteEdit > 0) {
                                                                            $aux_origenEdit[] = ['lote' => null, 'cant' => $aux_sinLoteEdit];
                                                                        }
                                                                    @endphp
                                                                    @if(array_key_exists($invbodegaproducto->id . '-' . $detalle->id, $arrayBodegasPicking) && count($aux_origenEdit))
                                                                        <a href="javascript:void(0)" class="od-ver-origen tooltipsC"
                                                                           data-bodega="{{$invbodegaproducto->invbodega->nombre}}"
                                                                           data-producto="{{$detalle->notaventadetalle->producto_id}}"
                                                                           data-origen="{{json_encode($aux_origenEdit)}}"
                                                                           title="Ver de qué lotes viene este material"
                                                                           style="color:#2980b9;font-weight:600;font-size:11px;display:block;margin-top:2px;">
                                                                            <i class="fa fa-tag"></i> Ver origen
                                                                        </a>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endif
                                                    @endif
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </td>

                                    <td name="cantdespF{{$aux_nfila}}" id="cantdespF{{$aux_nfila}}" style="text-align:right;display:none;">
                                        <input type="text" name="cantdesp[]" id="cantdesp{{$aux_nfila}}" class="form-control" value="{{$detalle->cantdesp}}" style="text-align:right;"/>
                                    </td>
                                    <td style="display:none;">
                                        <input type="text" name="unidadmedida_id[]" id="unidadmedida_id{{$aux_nfila}}" class="form-control" value="4" style="display:none;"/>
                                    </td>
                                    <td name="nombreProdTD{{$aux_nfila}}" id="nombreProdTD{{$aux_nfila}}">
                                        {{$aux_producto_nombre}}
                                        {{-- @if ($aux_staAT)
                                            <br><span class="small-text">{{$aux_atribAcuTec}}</span>
                                        @endif --}}
                                    </td>
                                    <td name="cla_nombreTD{{$aux_nfila}}" id="cla_nombreTD{{$aux_nfila}}" style="display:none;">
                                        {{$aux_cla_sello_nombre}}
                                    </td>
                                    <td name="diamextmmTD{{$aux_nfila}}" id="diamextmmTD{{$aux_nfila}}" style="text-align:right;display:none;">
                                        {{$aux_ancho}}
                                    </td>
                                    <td style="display:none;">
                                        <input type="text" name="diamextmm[]" id="diamextmm{{$aux_nfila}}" class="form-control" value="{{$aux_anchonum}}" style="display:none;"/>
                                    </td>
                                    <td name="longTD{{$aux_nfila}}" id="longTD{{$aux_nfila}}" style="text-align:right;display:none;">
                                        {{$aux_largo}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="long[]" id="long{{$aux_nfila}}" class="form-control" value="{{$aux_largonum}}" style="display:none;"/>
                                    </td>
                                    <td name="espesorTD{{$aux_nfila}}" id="espesorTD{{$aux_nfila}}" style="text-align:right;display:none;">
                                        {{$aux_espesor}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="espesor[]" id="espesor{{$aux_nfila}}" class="form-control" value="{{$aux_espesornum}}" style="display:none;"/>
                                    </td>
                                    <td name="pesoTD{{$aux_nfila}}" id="pesoTD{{$aux_nfila}}" style="text-align:right;">
                                        {{$peso}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="peso[]" id="peso{{$aux_nfila}}" class="form-control" value="{{$peso}}" style="display:none;"/>
                                    </td>
                                    <td name="totalkilosTD{{$aux_nfila}}" id="totalkilosTD{{$aux_nfila}}" style="text-align:right" class="subtotalkg" valor="{{$totalkilosItem}}">
                                        {{number_format($totalkilosItem, 2, ',', '.')}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="totalkilos[]" id="totalkilos{{$aux_nfila}}" class="form-control" value="{{$totalkilosItem}}" style="display:none;"/>
                                    </td>
                                    <td name="tipounionTD{{$aux_nfila}}" id="tipounionTD{{$aux_nfila}}" style="display:none;">
                                        {{$detalle->notaventadetalle->producto->tipounion}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="tipounion[]" id="tipounion{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->producto->tipounion}}" style="display:none;"/>
                                    </td>
                                    <td name="descuentoTD{{$aux_nfila}}" id="descuentoTD{{$aux_nfila}}" style="text-align:right;display:none;">
                                        <?php $aux_descPorc = $detalle->notaventadetalle->descuento * 100; ?>
                                        {{$aux_descPorc}}%
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="descuento[]" id="descuento{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->descuento}}" style="display:none;"/>
                                    </td>
                                    <td style="text-align:right;display:none;">
                                        <?php $aux_descVal = 1 - $detalle->notaventadetalle->descuento; ?>
                                        <input type="text" name="descuentoval[]" id="descuentoval{{$aux_nfila}}" class="form-control" value="{{$aux_descVal}}" style="display:none;"/>
                                    </td>
                                    <td name="preciounitTD{{$aux_nfila}}" id="preciounitTD{{$aux_nfila}}" style="text-align:right"> 
                                        {{number_format($detalle->notaventadetalle->preciounit, 3, ',', '.')}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="preciounit[]" id="preciounit{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->preciounit}}" style="display:none;"/>
                                    </td>
                                    <td style="display:none;" name="precioxkiloTD{{$aux_nfila}}" id="precioxkiloTD{{$aux_nfila}}" style="text-align:right"> 
                                        {{number_format($detalle->notaventadetalle->precioxkilo, 3, ',', '.')}}
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="precioxkilo[]" id="precioxkilo{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->precioxkilo}}" style="display:none;"/>
                                    </td>
                                    <td style="text-align:right;display:none;"> 
                                        <input type="text" name="precioxkiloreal[]" id="precioxkiloreal{{$aux_nfila}}" class="form-control" value="{{$detalle->notaventadetalle->precioxkiloreal}}" style="display:none;"/>
                                    </td>
                                    <td name="subtotalCFTD{{$aux_nfila}}" id="subtotalCFTD{{$aux_nfila}}" class="subtotalCF" style="text-align:right"> 
                                        {{number_format($subtotalItem, 0, ',', '.')}}
                                    </td>
                                    <td class="subtotalCF" style="text-align:right;display:none;"> 
                                        <input type="text" name="subtotal[]" id="subtotal{{$aux_nfila}}" class="form-control" value="{{$subtotalItem}}" style="display:none;"/>
                                    </td>
                                    <td name="subtotalSFTD{{$aux_nfila}}" id="subtotalSFTD{{$aux_nfila}}" class="subtotal" style="text-align:right;display:none;">
                                        {{$subtotalItem}}
                                    </td>
                                </tr>
                                <?php $i++;?>
                            @endforeach
                            <tr id="trneto" name="trneto">
                                <td colspan="4" style="text-align:right">
                                    <b>Total Unidades:</b>
                                </td>
                                <td style="text-align:right;padding-bottom: 0px;padding-top: 0px;padding-left: 2px;padding-right: 2px;">
                                    <div class="form-group col-xs-12 col-sm-12" style="margin-bottom: 0px;width: 100px !important">
                                        <input type="text" name="cantordTotal" id="cantordTotal" value={{$cantordTotal}} class="form-control" style="text-align:right;" readonly required/>
                                    </div>
                                </td>
                                <td colspan="3" style="text-align:right"><b>Total Kg</b></td>
                                <td id="totalkg" name="totalkg" style="text-align:right">0,00</td>
                                <td style="text-align:right"><b>Neto</b></td>
                                <td id="tdneto" name="tdneto" style="text-align:right">0,00</td>
                            </tr>
                            <tr id="triva" name="triva">
                                <td colspan="10" style="text-align:right"><b>IVA {{$empresa->iva}}%</b></td>
                                <td id="tdiva" name="tdiva" style="text-align:right">0,00</td>
                            </tr>
                            <tr id="trtotal" name="trtotal">
                                <td colspan="10" style="text-align:right"><b>Total</b></td>
                                <td id="tdtotal" name="tdtotal" style="text-align:right">0,00</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('generales.modalpdf')

{{-- Modal etiqueta de lote de producción (verEtiquetaEtapaConPermiso en general.js) --}}
@include('generales.modaletiquetaetapa')

{{-- De donde viene el material de una bodega. El handler vive en
     despachoord/crear.js, que esta pantalla tambien carga. --}}
<div class="modal fade" id="modalOrigenBodega" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-tag"></i> <span id="od-origen-titulo"></span></h4>
            </div>
            <div class="modal-body" id="od-origen-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>