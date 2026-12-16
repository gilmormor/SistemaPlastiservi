@extends("theme.$theme.layout")
@section('titulo')
Registrar Producción por Lote
@endsection

@section("styles")
    {{-- Pantallas de planta: se usan de pie y muchas veces desde un telefono.
         Esta hoja convierte las tablas marcadas con .tabla-ficha-movil en
         fichas apiladas por debajo de 768px. En pantalla normal no cambia nada. --}}
    <link rel="stylesheet" href="{{ asset('assets/pages/css/tabla-ficha-movil.css') }}">
@endsection

<?php
    /* Lo lee producto/buscar.js: permite elegir varios productos en el modal de
       busqueda, igual que en opdetregprodtemp/listaropdet. */
    $selecmultprod = true;
?>

@section("scripts")
    <script>
        const RPL_RUTA_CONSULTA = "{{ url('regprodlote/consultar') }}";
        /* El separador del codigo de lote sale de la constante del modelo: una
           sola definicion para el PHP, el SQL, la etiqueta y este js. */
        var RPL_SEP = "{{ \App\Models\OpDetRegProd::SEP_LOTE }}";
        /* Pagina del DataTable de primeras etapas. El javascript le pega los
           filtros como query string, igual que en todas las consultas. */
        const RPL_RUTA_OPS = "{{ url('regprodlote/opspagina') }}";
        /* Base del enlace del boton Iniciar/Continuar de cada fila. El id del
           item se pega en el javascript; iniciar() lo revalida igual. */
        const RPL_RUTA_INICIAR = "{{ url('regprodlote/iniciar') }}";
    </script>
    <script src="{{autoVer("assets/pages/scripts/general.js")}}" type="text/javascript"></script>
    <script src="{{autoVer("assets/pages/scripts/regprodlote/index.js")}}" type="text/javascript"></script>
    @if($tablas['opsiniciar'])
        {{-- Solo si se dibuja la caja de consulta: sin ella estos tres sobran. --}}
        <script src="{{autoVer("assets/pages/scripts/regprodlote/consultaopini.js")}}" type="text/javascript"></script>
        <script src="{{autoVer("assets/pages/scripts/producto/buscar.js")}}" type="text/javascript"></script>
        <script src="{{autoVer("assets/pages/scripts/cliente/buscar.js")}}" type="text/javascript"></script>
    @endif
@endsection

@section('contenido')
<div class="row">
    <div class="col-lg-12">
        @include('includes.mensaje')

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Registrar Producción</h3>
            </div>
            <div class="box-body">
                {{-- El buscador solo se pinta si alguna de las etapas del usuario
                     PUEDE recibir material de una anterior. Quien solo tiene etapas
                     iniciales no va a tener nunca un lote que escribir: el campo le
                     haria buscar un numero que no existe. Lo decide el controlador
                     en puedeEntrarPorLote(). --}}
                @if($tablas['usalote'])
                {{-- Campo grande y con foco: esta pantalla se usa de pie, junto a la
                     maquina, y a veces desde una tablet. El operario solo tiene que
                     leer el numero de la etiqueta del rollo. --}}
                <form action="{{ route('regprodlote_buscar') }}" method="post" id="form-lote">
                    @csrf
                    <div class="row">
                        <div class="col-xs-12 col-md-6 col-md-offset-3 text-center">
                            <label for="ot_id" style="font-size:16px;">
                                Código de lote que va a procesar
                            </label>
                            {{-- TRES CAJAS: OT, OP y Lote. La OT y la OP no son datos de
                                 relleno, son dígitos de verificación: si el operario teclea
                                 mal el lote, las tres partes no cuadran y el registro no
                                 entra. Un correlativo suelto no avisa de nada.
                                 Escaneando con lector de código de barras llega el código
                                 completo en una sola caja; el JS lo reparte y el servidor
                                 también sabe repartirlo.

                                 EN REJILLA, NO EN input-group: un input-group de Bootstrap 3
                                 NUNCA se apila, así que en un teléfono las tres cajas y el
                                 botón se aplastaban en una sola línea hasta que no se leía
                                 ni el rótulo de cada una. Con col-xs-4 las tres caben
                                 siempre, y el botón va debajo a lo ancho.
                                 El rótulo encima de cada caja hace de separador: dice cuál
                                 es cuál sin gastar ancho, que es lo que escasea. --}}
                            <div class="row" style="margin-left:-5px; margin-right:-5px;">
                                @foreach ([
                                    ['id' => 'ot_id',   'rot' => 'OT',   'tit' => 'Orden de Trabajo, de la etiqueta'],
                                    ['id' => 'op_id',   'rot' => 'OP',   'tit' => 'Orden de Producción, de la etiqueta'],
                                    ['id' => 'lote_id', 'rot' => 'Lote', 'tit' => 'Número de lote, de la etiqueta'],
                                ] as $aux_caja)
                                    <div class="col-xs-4" style="padding-left:5px; padding-right:5px;">
                                        <label for="{{ $aux_caja['id'] }}"
                                               style="font-size:13px; font-weight:600; color:#777; margin-bottom:2px;">
                                            {{ $aux_caja['rot'] }}
                                        </label>
                                        {{-- inputmode numeric: en el teléfono abre el teclado de
                                             números, que es lo único que se escribe aquí.
                                             El tamaño de letra no baja de 16px a propósito: por
                                             debajo, el navegador del teléfono hace zoom solo al
                                             enfocar el campo y descoloca la pantalla. --}}
                                        <input type="text" name="{{ $aux_caja['id'] }}" id="{{ $aux_caja['id'] }}"
                                               class="form-control rpl-parte"
                                               style="font-size:24px; height:54px; text-align:center; padding-left:4px; padding-right:4px;"
                                               inputmode="numeric" autocomplete="off"
                                               @if($aux_caja['id'] === 'ot_id') autofocus @endif
                                               @if($aux_caja['id'] === 'lote_id') maxlength="10" @endif
                                               placeholder="{{ $aux_caja['rot'] }}" title="{{ $aux_caja['tit'] }}">
                                    </div>
                                @endforeach
                            </div>
                            {{-- El botón, debajo y a lo ancho: en un teléfono se pulsa con el
                                 pulgar y compitiendo por el ancho con las cajas quedaba
                                 inservible. --}}
                            <button class="btn btn-primary btn-lg btn-block" type="submit" id="btncontinuar"
                                    style="height:54px; margin-top:10px;">
                                <i class="fa fa-arrow-right"></i> Continuar
                            </button>
                            <small class="text-muted">
                                Es el código completo que viene en la etiqueta del rollo, con
                                el formato <b>OT{{ \App\Models\OpDetRegProd::SEP_LOTE }}OP{{ \App\Models\OpDetRegProd::SEP_LOTE }}Lote</b>.
                                También puede escanearlo con el lector.
                            </small>
                        </div>
                    </div>
                </form>

                {{-- Ficha de confirmacion: aparece al escribir el lote, antes de
                     continuar, para que el operario vea que es el rollo correcto. --}}
                <div class="row" style="margin-top:22px;">
                    <div class="col-xs-12 col-md-6 col-md-offset-3">
                        <div id="rpl-ficha" style="display:none;">
                            {{-- table-responsive: en un teléfono una tabla se sale del
                                 ancho y arrastra toda la página en horizontal. --}}
                            <div class="table-responsive">
                            <table class="table table-condensed table-bordered">
                                <tr><th style="width:38%;">Lote</th><td id="rpl-lote"></td></tr>
                                <tr><th>Producto</th><td id="rpl-producto"></td></tr>
                                <tr><th>Producción del lote</th><td id="rpl-kg"></td></tr>
                                {{-- Lo que queda de verdad. Sin estas filas el operario
                                     leia solo la produccion del lote y se enteraba de que
                                     no quedaba material al volver rebotado de la pantalla
                                     siguiente, ya desde la maquina. Las dos de arriba se
                                     ocultan cuando valen cero: una tabla con "0,00 kg" en
                                     todo se lee peor que una tabla corta. --}}
                                <tr id="rpl-fila-consumido"><th>Ya procesado</th><td id="rpl-consumido"></td></tr>
                                <tr id="rpl-fila-apartado"><th>Pendiente de aprobar</th><td id="rpl-apartado"></td></tr>
                                <tr id="rpl-fila-disponible"><th>Disponible para procesar</th><td id="rpl-disponible"></td></tr>
                                <tr><th>Viene de</th><td id="rpl-origen"></td></tr>
                                <tr><th>Continúa en</th><td id="rpl-destino"></td></tr>
                            </table>
                            </div>
                            {{-- El mismo aviso que hoy recibe al rebotar, pero ANTES de
                                 salir de esta pantalla. Rojo si no queda nada, amarillo
                                 si queda pero hay algo apartado. --}}
                            <div id="rpl-aviso" class="alert" style="display:none; margin-top:10px;"></div>
                        </div>
                        <div id="rpl-error" class="alert alert-danger" style="display:none;"></div>
                    </div>
                </div>
                @else
                    {{-- Sin buscador queda el bloque de abajo. Si tampoco hay OP, este
                         texto es lo unico que explica por que la pantalla esta vacia. --}}
                    {{-- El texto no depende de cuantas ordenes haya: la consulta de
                         abajo no se lanza al entrar, asi que aqui no se sabe -ni se
                         consulta a proposito, que es justo lo que se queria evitar. --}}
                    <p class="text-muted" style="margin:0;">
                        @if($tablas['opsiniciar'])
                            Sus etapas son el <strong>inicio</strong> de la orden de produccion, asi que
                            no se registra contra ningun lote: busque la orden en la consulta de abajo.
                        @else
                            No tiene etapas de produccion desde las que registrar.
                            Consulte con el administrador.
                        @endif
                    </p>
                @endif
            </div>
        </div>

        {{-- PRIMERA ETAPA DE LA OP: no hay lote de origen que escribir, asi que
             por el buscador de arriba no se puede entrar nunca. Caja de consulta
             con los MISMOS filtros que opdetregprodtemp/listaropdet, menos el de
             Lote: en la primera etapa no hay lote de origen que escribir.

             La tabla nace VACIA: la consulta la lanza el boton Consultar. Y va
             contra regprodlote/opspagina, que pagina de verdad dentro de MySQL
             (datatables()->query()), no trayendose todas las filas a PHP. --}}
        @if($tablas['opsiniciar'])
        <div class="box box-success collapsed-box">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-play-circle text-green"></i>
                    Primera etapa: ordenes de produccion sin lote de origen
                </h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
                </div>
            </div>
            <div class="box-body">
                <div class="row">
                    <form action="#" class="d-inline" method="get" onsubmit="return false;">
                        @csrf
                        <input type="hidden" name="selecmultprod" id="selecmultprod" value="{{ $selecmultprod }}">
                        <div class="col-xs-12 col-md-9 col-sm-12">
                            <div class="col-xs-12 col-md-12 col-sm-12">
                                <div class="col-xs-12 col-md-6 col-sm-6" data-toggle='tooltip' title="Fecha Inicial">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="fechad">Fecha Ini:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <input type="text" bsDaterangepicker class="form-control datepicker" name="fechad" id="fechad" placeholder="DD/MM/AAAA" readonly>
                                    </div>
                                </div>
                                <div class="col-xs-12 col-md-6 col-sm-6" data-toggle='tooltip' title="Fecha Final">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="fechah">Fecha Fin:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <input type="text" class="form-control datepicker" name="fechah" id="fechah" value="{{ $tablas['fechaAct'] }}" placeholder="DD/MM/AAAA" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-md-12 col-sm-12">
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="RUT">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="rut">RUT:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <div class="input-group">
                                            <input type="text" name="rut" id="rut" class="form-control" placeholder="F2 Buscar" onkeyup="llevarMayus(this);" maxlength="12" data-toggle='tooltip'/>
                                            <span class="input-group-btn">
                                                <button class="btn btn-default" type="button" id="btnbuscarcliente" name="btnbuscarcliente" data-toggle='tooltip' title="Buscar">Buscar</button>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Sucursal">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="sucursal_id" class="control-label">Sucursal:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <select name="sucursal_id[]" id="sucursal_id" multiple class='selectpicker form-control' data-live-search='true' data-actions-box='true'>
                                            @foreach($tablas['sucursales'] as $sucursal)
                                                <option value="{{$sucursal->id}}">{{$sucursal->nombre}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-md-12 col-sm-12">
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Número Nota de Venta">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="notaventa_id">NotaVenta:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <input type="text" name="notaventa_id" id="notaventa_id" class="form-control" maxlength="12"/>
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Número OT">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="ot_id">OT:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <input type="text" name="ot_id" id="ot_id" class="form-control" maxlength="8"/>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-md-12 col-sm-12">
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Orden Produccion">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="op_id">OP:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <input type="text" name="op_id" id="op_id" class="form-control" maxlength="6"/>
                                    </div>
                                </div>
                                {{-- Aqui NO va el filtro de Lote: esta consulta lista
                                     justo las etapas que no tienen lote de origen. --}}
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Código Producto">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="producto_idPxP" class="control-label">Producto:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        <div class="input-group">
                                            <input type="text" name="producto_idPxP" id="producto_idPxP" class="form-control" tipoval="numericootro"/>
                                            <span class="input-group-btn">
                                                <button class="btn btn-default" type="button" id="btnbuscarproductogen" name="btnbuscarproductogen">Buscar</button>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-md-12 col-sm-12">
                                {{-- Maquina asignada al item en la programacion. listaropdet
                                     ofrece las de LA etapa en que esta parado el usuario; aqui
                                     no hay una sola, asi que van las de todas sus etapas. Si no
                                     hay ninguna, el select queda deshabilitado y lo dice, en
                                     vez de aparecer vacio sin explicacion. --}}
                                <div class="col-xs-12 col-sm-6" data-toggle='tooltip' title="Máquina asignada al ítem">
                                    <div class="col-xs-12 col-md-4 col-sm-4 text-left">
                                        <label for="maquina_id" class="control-label">Máquina:</label>
                                    </div>
                                    <div class="col-xs-12 col-md-8 col-sm-8">
                                        @if(count($tablas['maquinas']) > 0)
                                            <select name="maquina_id[]" id="maquina_id" multiple
                                                    class='selectpicker form-control'
                                                    data-live-search='true' data-actions-box='true'
                                                    title="Todas">
                                                @foreach($tablas['maquinas'] as $maquina)
                                                    <option value="{{$maquina->id}}">{{$maquina->nombre}}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <select id="maquina_id" class="form-control" disabled>
                                                <option>Sin máquinas en sus etapas</option>
                                            </select>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xs-12 col-md-3 col-sm-12 text-center">
                            <button type="button" id="btnconsultar" name="btnconsultar" class="btn btn-success tooltipsC" title="Consultar">Consultar</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="row">
                <div><legend></legend></div>
            </div>
            <div class="table-responsive">
                <table class="table display AllDataTables table-hover table-condensed tabla-ficha-movil" id="tabla-data-consulta" data-page-length="25">
                    <thead>
                        <tr>
                            {{-- La Accion va PRIMERA: en esta pantalla el boton es a lo que
                                 se viene, no el ultimo dato que se mira. --}}
                            <th title="Entrar a registrar">Acción</th>
                            <th title="Orden de Produccion">OP</th>
                            {{-- La prioridad se muestra porque es el orden inicial de la
                                 tabla: sin verla, no se entiende por que una OP esta
                                 arriba de otra. --}}
                            <th title="Prioridad de la orden de produccion">Prior.</th>
                            <th title="Etapa de Produccion">Etapa</th>
                            <th title="Nota de Venta / Orden de Trabajo">NV / OT</th>
                            <th title="Producto y cliente">Producto</th>
                            <th title="Kg programados que recibe la etapa">Kg Program.</th>
                            <th title="Kg ya producidos y aprobados">Kg Produc.</th>
                            <th title="Kg que quedan por producir">Kg Saldo</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="box-footer">
                <small class="text-muted">
                    Estas etapas son el inicio de su orden de produccion: no vienen de
                    ningun lote, asi que los kilos se escriben directamente. Al guardar,
                    el registro queda enviado a aprobacion del supervisor.
                </small>
            </div>
        </div>
        @endif

        {{-- Lo que el supervisor le rechazo a ESTE operario. El controlador ya
             filtro por usuario, etapas y sucursales: aqui no se vuelve a decidir
             quien ve que. Si no tiene rechazos, el bloque no se dibuja. --}}
        @if(count($tablas['rechazados']) > 0)
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-exclamation-triangle text-red"></i>
                    Registros que el supervisor le devolvio para corregir
                    <span class="label label-danger">{{ count($tablas['rechazados']) }}</span>
                </h3>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    {{-- tabla-ficha-movil: en el telefono cada rechazo se dibuja como
                         una ficha, con el motivo entero a la vista. Antes habia que
                         arrastrar la tabla de lado para leerlo, que es justo lo que el
                         operario necesita para corregir. --}}
                    <table class="table table-condensed table-bordered tabla-ficha-movil">
                        <thead>
                            <tr>
                                <th style="width:70px;">Registro</th>
                                <th style="width:110px;">OP / Item</th>
                                <th style="width:150px;">Etapa</th>
                                <th style="width:90px;" class="text-right">Kg Prod.</th>
                                <th style="width:90px;" class="text-right">Kg Scrap</th>
                                <th>Motivo del rechazo</th>
                                <th style="width:110px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($tablas['rechazados'] as $rech)
                            <tr>
                                <td data-rot="Registro"><strong>#{{ $rech->id }}</strong></td>
                                <td data-rot="OP / Ítem">{{ $rech->op_id }} / {{ $rech->opdet_id }}</td>
                                <td data-rot="Etapa">{{ $rech->etapa_nombre }}</td>
                                <td data-rot="Kg Prod." class="text-right">{{ number_format($rech->kgprod, 2, ',', '.') }}</td>
                                <td data-rot="Kg Scrap" class="text-right">{{ number_format($rech->kgscrap, 2, ',', '.') }}</td>
                                {{-- El motivo se muestra completo y a la vista, no en un tooltip:
                                     es justo lo que el operario tiene que leer para corregir. --}}
                                <td data-rot="Motivo del rechazo" class="text-red">{{ $rech->aprobobs }}</td>
                                <td class="text-center">
                                    <a href="{{ route('regprodlote_corregir', ['id' => $rech->id]) }}"
                                       class="btn btn-warning btn-sm">
                                        <i class="fa fa-pencil"></i> Corregir
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <small class="text-muted">
                    Al guardar la correccion, el registro vuelve a quedar enviado a aprobacion.
                </small>
            </div>
        </div>
        @endif
    </div>
</div>

@if($tablas['opsiniciar'])
    {{-- Modales de los dos botones Buscar de los filtros. --}}
    @include('generales.buscarclientebd')
    @include('generales.buscarproductobd')
@endif
@endsection
