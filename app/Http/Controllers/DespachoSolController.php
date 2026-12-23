<?php

namespace App\Http\Controllers;

use App\Events\CerrarSolDesp;
use App\Events\DevolverSolDesp;
use App\Events\Notificacion;
use App\Http\Requests\ValidarDespachoSol;
use App\Models\AreaProduccion;
use App\Models\Bitacora;
use App\Models\CategoriaProd;
use App\Models\Cliente;
use App\Models\ClienteBloqueado;
use App\Models\ClienteDesBloqueado;
use App\Models\ClienteSucursal;
use App\Models\ClienteVendedor;
use App\Models\Comuna;
use App\Models\DataCobranza;
use App\Models\DespachoOrd;
use App\Models\DespachoOrd_InvMov;
use App\Models\DespachoOrdAnul;
use App\Models\DespachoSol;
use App\Models\DespachoSol_InvMov;
use App\Models\DespachoSolAnul;
use App\Models\DespachoSolDet;
use App\Models\DespachoSolDet_InvBodegaProducto;
use App\Models\DespachoSolDet_OpDetRegProd; // Trazabilidad de lotes de producción por despacho
use App\Models\DespachoSolDTE;
use App\Models\DespachoSolEnvOrdDesp;
use App\Models\Dte;
use App\Models\Empresa;
use App\Models\FormaPago;
use App\Models\Giro;
use App\Models\InvBodega;
use App\Models\InvBodegaProducto;
use App\Models\InvControl;
use App\Models\InvMov;
use App\Models\InvMovDet;
use App\Models\InvMovDet_BodOrdDesp;
use App\Models\InvMovDet_BodSolDesp;
use App\Models\InvMovDetNVDet;
use App\Models\InvMovDetOpDetRegProd;
use App\Models\InvMovModulo;
use App\Models\NotaVenta;
use App\Models\NotaVentaCerrada;
use App\Models\NotaVentaDetalle;
use App\Models\NotaVentaDetalleExt;
use App\Models\PlazoPago;
use App\Models\Producto;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use App\Models\TipoEntrega;
use App\Models\Vendedor;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DespachoSolController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('listar-solicitud-despacho');
        return view('despachosol.index');
    }

    public function despachosolpage(){
        //$datas = consultaindex();
        $datas = DespachoSol::consultaindex();
        return datatables($datas)->toJson();
    }

    public function listardespachosolpage(Request $request){
        //dd($request);
        //$datas = consultasoldesp($request);
        $datas = DespachoSol::consultasoldesp($request);
        // Prefetch models for related details to avoid N+1 queries
        $ids = array_map(function($d){ return $d->id; }, $datas);
        $despachosolMap = DespachoSol::with(['despachosoldets.despachosoldet_invbodegaproductos'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $aux_totalkilos = 0;
        $aux_totaldinero = 0;
        foreach ($datas as &$data) {
            $aux_totalkilos += ($data->totalkilos - $data->totalkilosdesp);
            $aux_totaldinero += ($data->subtotalsoldesp - $data->subtotaldesp);
            $nuevoOrdDesp = [];
            if($request->sololectura == "0"){
                // OJO: no usar $data->contorddesp. La variante del SQL que alimenta esta
                // pantalla no devuelve esa columna, con lo que el conteo quedaria en 0 y
                // apareceria el boton de cerrar o devolver en solicitudes que ya tienen
                // orden de despacho. Para evitar estas consultas hay que agregar antes
                // contorddesp a esa variante de consultasoldesp.
                $cont = DespachoSol::findOrFail($data->id)
                            ->despachoords()
                            ->whereNull('deleted_at')
                            ->whereDoesntHave('despachoordanul')
                            ->count();
                $nuevoOrdDesp1 = [
                    "a_href" => "/despachosol/cerrarsoldesp",
                    "a_class" => "btn-accion-tabla tooltipsC btncerrarsol",
                    "a_title" => "Cerrar Solicitud Despacho",
                    "a_fila" => $data->id,
                    "a_updatedt" => "$data->updated_at",
                    "b_class" => "btn btn-danger btn-xs",
                    "i_class" => "fa fa-fw fa-archive"
                ];
                if($cont == 0){
                    /*****PARA DEVOLVER SOLDESP: EL DETALLE DEBE SER IGUAL A LA SUMA POR ITEM EN LA TABLA $despachosoldet_invbodegaproducto*/
                    $aux_bancDevSolDesp = true;
                    $despachosol = isset($despachosolMap[$data->id]) ? $despachosolMap[$data->id] : DespachoSol::findOrFail($data->id);
                    foreach ($despachosol->despachosoldets as $despachosoldet) {
                        $aux_cant = 0;
                        foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                            $aux_cant += $despachosoldet_invbodegaproducto->cant + $despachosoldet_invbodegaproducto->cantex;
                        }
                        if($despachosoldet->cantsoldesp != ($aux_cant * -1)){
                            $nuevoOrdDesp[] = $nuevoOrdDesp1;
                            /* $nuevoOrdDesp .= "<a href='/despachosol/cerrarsoldesp' fila='$data->id' id='btnanular$data->id' name='btnanular$data->id' class='btn-accion-tabla tooltipsC btncerrarsol' title='Cerrar Solicitud Despacho' data-toggle='tooltip'>
                                                <button type='button' class='btn btn-danger btn-xs'><i class='fa fa-fw fa-archive'></i></button>
                                            </a>"; */
                            $aux_bancDevSolDesp = false;
                            break;
                        }
                    }
                    if($aux_bancDevSolDesp){
                        $nuevoOrdDesp[] = [
                            "a_href" => "/despachosol/devolversoldesp",
                            "a_class" => "btn-accion-tabla btn-sm tooltipsC btndevsol",
                            "a_title" => "Devolver Solicitud Despacho",
                            "a_fila" => $data->id,
                            "a_updatedt" => "$data->updated_at",
                            "b_class" => "btn btn-warning btn-xs",
                            "i_class" => "fa fa-fw fa-reply"
                        ];
                        /* $nuevoOrdDesp .= "<a href='/despachosol/devolversoldesp' fila='$data->id' id='btndevsol$data->id' name='btndevsol$data->id' class='btn-accion-tabla btn-sm tooltipsC btndevsol' title='Devolver Solicitud Despacho' data-toggle='tooltip' updated_at='$data->updated_at'>
                                            <button type='button' class='btn btn-warning btn-xs'><i class='fa fa-fw fa-reply'></i></button>
                                        </a>"; */
                    }
    
                }else{
                    $nuevoOrdDesp[] = $nuevoOrdDesp1;
                    /* $nuevoOrdDesp .= "<a href='/despachosol/cerrarsoldesp' fila='$data->id' id='btnanular$data->id' name='btnanular$data->id' class='btn-accion-tabla tooltipsC btncerrarsol' title='Cerrar Solicitud Despacho' data-toggle='tooltip'>
                                        <button type='button' class='btn btn-danger btn-xs'><i class='fa fa-fw fa-archive'></i></button>
                                    </a>"; */
                }    
            }
            $data->nuevoOrdDesp = $nuevoOrdDesp;
        }
        if(count($datas) > 0){
            $datas[0]->datosAdicionales = [
                "aux_totalkilos" => $aux_totalkilos,
                "aux_totaldinero" => $aux_totaldinero
            ];    
        }
        //dd($datas);
        return datatables($datas)->toJson();
    }

    public function listarnv()
    {
        $arrayvend = Vendedor::vendedores(); //Viene del modelo vendedores
        $vendedores1 = $arrayvend['vendedores'];
        $vendedores = Vendedor::orderBy('id')->where('sta_activo',1)->get();
        $giros = Giro::orderBy('id')->get();
        $areaproduccions = AreaProduccion::orderBy('id')->get();
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $comunas = Comuna::orderBy('id')->get();
        $fechaAct = date("d/m/Y");
        $tablashtml['comunas'] = Comuna::selectcomunas();
        $tablashtml['vendedores'] = Vendedor::selectvendedores();
        $user = Usuario::findOrFail(auth()->id());
        $tablashtml['sucurArray'] = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];
        $tablashtml['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $tablashtml['sucurArray'])->get();
        return view('despachosol.listarnotaventa', compact('giros','areaproduccions','tipoentregas','fechaAct','tablashtml'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function crear($id)
    {
    }

    public function crearsol($id)
    {
        can('crear-solicitud-despacho');
        
        //$notaventadetalle = NotaVentaDetalle::findOrFail(49551);
        //dd($notaventadetalle->otdetnvdet);
        $data = NotaVenta::findOrFail($id);
        if(isset($data->otnotaventa) and $data->otnotaventa->ot->aprobstatus == 0){
            return redirect('despachosol/listarnv')->with([
                'mensaje'=>'Nota Venta tiene OT esperando por ser aprobada. OT: ' . $data->otnotaventa->ot->id,
                'tipo_alert' => 'alert-error'
            ]);
        }
        if(isset($data->cliente->clientebloqueado->descripcion)){
            return redirect('despachosol')->with([
                'mensaje'=>'Condición financiera en revisión: ' . $data->cliente->clientebloqueado->descripcion . ". Razon Social: " . $data->cliente->razonsocial,
                'tipo_alert' => 'alert-error'
            ]);    
        }

        /* return redirect('despachosol/listarnv')->with([
            'mensaje'=>'Registro no fue creado. Registro Editado por otro usuario. Fecha Hora: ',
            'tipo_alert' => 'alert-error'
        ]); */

        //BLOQUEO POR DEUDA: DESHABILITADO POR AUTORIZACION DE JEANNETTE MARTINEZ 14/08/2024
        /* $request = new Request();
        $request->merge(['modulo_id' => 4]);
        $request->request->set('modulo_id', 4);
        $request->merge(['notaventa_id' => $data->id]);
        $request->request->set('notaventa_id', $data->id);
        //$cliente = Cliente::findOrFail($request->cliente_id);
        $clibloq = clienteBloqueado($data->cliente_id,0,$request);
        if(!is_null($clibloq["bloqueo"])){
            $request = new Request();
            $request->merge(['cliente_id' => $data->cliente_id]);
            $request->request->set('cliente_id', $data->cliente_id);
            $respuesta = DataCobranza::llenartabla($request);
    
            return redirect('despachosol/listarnv')->with([
                "mensaje" => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                "tipo_alert" => "alert-error"
            ]);
        } */

        $data->plazoentrega = $newDate = date("d/m/Y", strtotime($data->plazoentrega));
        $detalles = $data->notaventadetalles()->get();
        $clienteselec = $data->cliente()->get();

        $clienteDirec = $data->clientedirec()->get();
        $fecha = date("d/m/Y", strtotime($data->fechahora));
        //$formapagos = FormaPago::orderBy('id')->get();
        //$vendedores = Vendedor::orderBy('id')->get();
        $comunas = Comuna::orderBy('id')->get();

        /* $vendedores1 = Usuario::join('sucursal_usuario', function ($join) {
            $user = Usuario::findOrFail(auth()->id());
            $sucurArray = $user->sucursales->pluck('id')->toArray();
            $join->on('usuario.id', '=', 'sucursal_usuario.usuario_id')
            ->whereIn('sucursal_usuario.sucursal_id', $sucurArray);
                    })
            ->join('persona', 'usuario.id', '=', 'persona.usuario_id')
            ->join('vendedor', function ($join) {
                $join->on('persona.id', '=', 'vendedor.persona_id')
                    ->where('vendedor.sta_activo', '=', 1);
            })
            ->select([
                'vendedor.id',
                'persona.nombre',
                'persona.apellido'
            ])
            ->get(); */

        $empresa = Empresa::findOrFail(1);
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $aux_sta=2;
        $aux_statusPant = 0;
        $invmovmodulo = InvMovModulo::where("cod","=","SOLDESP")->get();
        $array_bodegasmodulo = $invmovmodulo[0]->invmovmodulobodsals->pluck('id')->toArray();
        $user = Usuario::findOrFail(auth()->id());
        $tablas['sucurArray'] = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];
        $tablas['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $tablas['sucurArray'])->get();
        return view('despachosol.crear', compact('data','clienteselec','clienteDirec','detalles','comunas','plazopagos','fecha','empresa','tipoentregas','aux_sta','aux_statusPant','array_bodegasmodulo','tablas'));
    }

    /**
     * Store a newly created resource in storage.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    /**
     * Valida que la suma de lo asignado por lote no supere el stock real de la bodega.
     * El "disponible" que se muestra por lote se calcula sobre el historico del lote
     * (producido - despachado) y puede quedar por encima del stock real de la bodega
     * cuando el lote se movio entre bodegas; sin este control se podia comprometer
     * mas mercaderia de la que la bodega tiene.
     * Retorna null si todo esta correcto, o el mensaje de error.
     */
    private function validarLotesVsStockBodega(Request $request)
    {
        if (empty($request->opdetregprod_id)) {
            return null;
        }
        $porBodega = [];
        foreach ($request->opdetregprod_id as $k => $loteId) {
            $ibp  = $request->opdetregprod_invbp[$k] ?? null;
            $cant = floatval($request->opdetregprod_cant[$k] ?? 0);
            if (!$ibp || $cant <= 0) continue;
            if (!isset($porBodega[$ibp])) $porBodega[$ibp] = 0;
            $porBodega[$ibp] += $cant;
        }
        foreach ($porBodega as $ibp => $totalLotes) {
            $invbodegaproducto = InvBodegaProducto::find($ibp);
            if (!$invbodegaproducto) continue;
            $stock = (float) $invbodegaproducto->stock;
            if ($totalLotes - $stock > 0.01) {
                return 'La cantidad asignada por lotes (' . number_format($totalLotes, 0, ',', '.')
                     . ') supera el stock de la bodega ' . ($invbodegaproducto->invbodega->nombre ?? $ibp)
                     . ' (' . number_format($stock, 0, ',', '.') . '). Revise las cantidades por lote.';
            }
        }
        return null;
    }

    /**
     * Recorta en el SERVIDOR lo que se pide contra stock a lo realmente
     * disponible para ESE item de la nota de venta.
     *
     * El navegador ya lo impide (data-max-stock en la pantalla de crear), pero
     * quien decide es el servidor: un formulario manipulado, una pantalla vieja
     * abierta o dos personas solicitando el mismo material a la vez pasan por
     * encima del tope del navegador.
     *
     * Recorta solo la fila afectada, no rechaza la solicitud completa: el resto
     * de los items se guarda igual y se avisa de lo recortado.
     *
     * NO interviene:
     *  - en las filas con el check "no usar Stock" marcado (staex=1): esas no
     *    mueven inventario y pueden pedir lo que sea, como siempre;
     *  - en las filas que vienen por lote de produccion: esas tienen su propio
     *    control (validarLotesVsStockBodega y el tope por lote), que rechaza en
     *    vez de recortar, y su cantidad es la suma de los lotes de abajo.
     *
     * El tope es el DISPONIBLE para el item, no el stock bruto: lo reservado o
     * lo fabricado para otro item esta en la bodega pero no es de quien solicita.
     *
     * Retorna el listado de avisos (vacio si no hubo nada que recortar).
     */
    /**
     * Al APROBAR la solicitud: lo que se va a sacar no puede pasar del disponible.
     *
     * Hasta aqui la solicitud no ha tocado el inventario -se puede editar-, y es
     * este boton el que hace la salida de bodega. La validacion que ya habia,
     * InvBodegaProducto::validarExistenciaStock(), mira el stock BRUTO: con 15.000
     * en bodega dejaba procesar 1.300 aunque 14.000 estuvieran reservados para
     * otros. Esa funcion NO se toca: la usan 12 sitios de 8 controladores, todos en
     * produccion. Esta comprobacion se suma a la suya.
     *
     * Aqui no se recorta nada, se bloquea: recortar a espaldas del usuario lo que
     * ya reviso y decidio enviar seria peor que decirselo.
     *
     * Devuelve el mensaje de error, o null si puede pasar.
     */
    private function validarDisponibleAlAprobar($despachosol)
    {
        /* El modelo y sus tablas son del Modulo Produccion y no existen en la rama
           de produccion: sin la guarda, el boton se caeria alla. */
        if (!class_exists('\App\Models\StockReserva')
            or !\Illuminate\Support\Facades\Schema::hasTable('stockreserva')
            or !\Illuminate\Support\Facades\Schema::hasTable('prodreasignacion')) {
            return null;
        }

        $aux_usadoPorBp = [];   // lo que esta misma solicitud ya comprometio en cada bodega
        foreach ($despachosol->despachosoldets as $aux_dsd) {
            /* Solo productos que mueven inventario, igual que el bucle de al lado. */
            if (!isset($aux_dsd->notaventadetalle->producto)
                or $aux_dsd->notaventadetalle->producto->tipoprod != 0) {
                continue;
            }
            foreach ($aux_dsd->despachosoldet_invbodegaproductos as $aux_z) {
                if ($aux_z->staex == 1) {
                    continue;   // pedido sin usar stock: no sale de la bodega
                }
                $aux_cant = (float) $aux_z->cant * -1;
                if ($aux_cant <= 0) {
                    continue;
                }
                $aux_bp = $aux_z->invbodegaproducto_id;
                if (!isset($aux_usadoPorBp[$aux_bp])) {
                    $aux_usadoPorBp[$aux_bp] = 0;
                }

                /* Lo que puede tomar ESTE item: lo suyo mas lo que no tiene dueno.
                   Como la solicitud todavia no saco nada, lo que ella tiene
                   asignado sigue contado dentro del stock y por tanto dentro de
                   este disponible: se compara directo, sin sumarlo aparte. */
                $aux_disp = \App\Models\StockReserva::disponibleParaNvdet(
                    $aux_bp, $aux_dsd->notaventadetalle_id
                );

                /* Esta comprobacion SOLO habla de lo comprometido con otros. Si en
                   esta bodega no hay nada apartado, el caso es "no alcanza el stock"
                   y de eso ya decide validarExistenciaStock(), que tiene sus propias
                   excepciones: categorias con stadespsinstock=1 -se despacha sin
                   stock a proposito- y el check de no usar stock. Sin este corte se
                   bloqueaban 24 solicitudes que hoy se procesan sin problema, todas
                   por stock bruto 0 y sin una sola reserva de por medio. */
                $aux_stockBruto   = (float) optional($aux_z->invbodegaproducto)->stock;
                $aux_comprometido = $aux_stockBruto - $aux_disp;
                if ($aux_comprometido <= 0.01) {
                    $aux_usadoPorBp[$aux_bp] += $aux_cant;
                    continue;
                }

                $aux_tope = $aux_disp - $aux_usadoPorBp[$aux_bp];
                if ($aux_tope < 0) {
                    $aux_tope = 0;
                }

                /* Margen de 0,01 para no pelear con los decimales */
                if ($aux_cant - $aux_tope > 0.01) {
                    $aux_prod = optional(optional($aux_dsd->notaventadetalle)->producto);
                    $aux_bod  = optional(optional($aux_z->invbodegaproducto)->invbodega);

                    return 'No se puede procesar la Solicitud de Despacho: no hay stock'
                         . ' disponible suficiente.' . "\n\n"
                         . 'Producto: ' . ($aux_prod->glosa ?: ('id ' . $aux_prod->id)) . "\n"
                         . 'Bodega: ' . ($aux_bod->nombre ?: ('id ' . $aux_bp)) . "\n"
                         . 'Se quiere sacar: ' . number_format($aux_cant, 2, ',', '.') . "\n"
                         . 'Disponible: ' . number_format($aux_tope, 2, ',', '.') . "\n\n"
                         . 'El resto del stock esta comprometido con otras notas de venta'
                         . ' (reservas, reasignaciones o produccion fabricada para otro item).'
                         . ' Edite la solicitud y ajuste la cantidad, o libere lo reservado.';
                }
                $aux_usadoPorBp[$aux_bp] += $aux_cant;
            }
        }
        return null;
    }

    /* Rechaza el guardado ANTES de tocar nada si alguno de los items que vienen en cero
       -y que por tanto se borrarian- ya dejo rastro.

       Tiene que ir antes del bucle: actualizar() NO abre transaccion, cada save() va suelto,
       asi que cortar a mitad del recorrido dejaria guardados los items ya procesados. */
    private function validarItemsQueSeQuitan(Request $request, $id)
    {
        $aux_ids   = $request->NVdet_id;      // en actualizar() esto trae despachosoldet_id
        $aux_cants = $request->cantsoldesp;
        if (!is_array($aux_ids) or !is_array($aux_cants)) {
            return null;
        }
        foreach ($aux_ids as $aux_k => $aux_idDet) {
            if (!isset($aux_cants[$aux_k]) or floatval($aux_cants[$aux_k]) != 0) {
                continue;
            }
            $aux_det = DespachoSolDet::find($aux_idDet);
            if (!$aux_det) {
                continue;
            }
            $aux_rastro = $this->rastroDeDespachoSolDet($aux_det);
            if (count($aux_rastro)) {
                $aux_prodR = optional(optional($aux_det->notaventadetalle)->producto)->glosa;
                return 'No se guardaron los cambios. El item "' . $aux_prodR . '" no se puede'
                    . ' quitar de la Solicitud de Despacho N° ' . $id . ' porque '
                    . implode(' y ', $aux_rastro) . '.' . "\n\n"
                    . (in_array('tiene material tomado en Picking', $aux_rastro)
                        ? 'Para avanzar con esta Nota de Venta: libere primero el Picking de'
                          . ' este item, luego anule la Solicitud de Despacho y genere una'
                          . ' nueva con las cantidades que correspondan.'
                        : 'Para avanzar con esta Nota de Venta anule la Solicitud de Despacho'
                          . ' y genere una nueva con las cantidades que correspondan.');
            }
        }
        /* Segundo caso, distinto del anterior: el item conserva su cantidad pero se deja en
           CERO una bodega concreta (cambio de bodega). Ese camino borra el enlace de
           invmovdet_bodsoldesp -y en duro, esa tabla no tiene deleted_at- y despues la fila
           de despachosoldet_invbodegaproducto, con lo que el movimiento de inventario queda
           sin nada que lo explique.
           Solo se corta cuando hay movimiento: quitar una bodega del reparto ANTES del
           picking es el uso normal y sigue igual. Medido: 158 de 59.967 movimientos de
           picking perdieron su enlace por aqui (0,26%) y el ultimo fue en noviembre de 2024,
           asi que esto no estorba la operacion de hoy. */
        $aux_bps   = $request->invbodegaproducto_id;
        $aux_bpDet = $request->invbodegaproductoNVdet_id;
        $aux_invc  = $request->invcant;
        if (is_array($aux_bps) and is_array($aux_bpDet) and is_array($aux_invc)) {
            foreach ($aux_bps as $aux_k => $aux_bpId) {
                if (!isset($aux_invc[$aux_k]) or floatval($aux_invc[$aux_k]) > 0
                    or !isset($aux_bpDet[$aux_k])) {
                    continue;
                }
                $aux_filaBp = DB::table('despachosoldet_invbodegaproducto')
                                ->where('despachosoldet_id', $aux_bpDet[$aux_k])
                                ->where('invbodegaproducto_id', $aux_bpId)->pluck('id');
                if (!count($aux_filaBp)) {
                    continue;
                }
                if (DB::table('invmovdet_bodsoldesp')
                        ->whereIn('despachosoldet_invbodegaproducto_id', $aux_filaBp)->exists()) {
                    $aux_bod = optional(DB::table('invbodegaproducto as ibp')
                                ->join('invbodega as b', 'b.id', '=', 'ibp.invbodega_id')
                                ->where('ibp.id', $aux_bpId)->first(['b.nomabre']))->nomabre;
                    return 'No se guardaron los cambios. No se puede dejar en cero la bodega "'
                        . $aux_bod . '" de la Solicitud de Despacho N° ' . $id . ' porque ese'
                        . ' item ya movio inventario desde esa bodega.' . "\n\n"
                        . 'Libere primero el Picking de esa bodega; despues podra repartir la'
                        . ' cantidad en las bodegas que corresponda.';
                }
            }
        }

        return null;
    }

    /* Que rastro dejo ya un item de la solicitud. Devuelve la lista de lo que lo ata:
       vacia, el item se puede quitar sin dejar nada colgando.

       Esto existe porque poner la cantidad en cero BORRA el item (ver actualizar()), y ese
       borrado corria aunque el item ya hubiera movido inventario. Medido en esta base: las 8
       filas de despachosoldet_invbodegaproducto que cuelgan de un detalle borrado tienen
       TODAS movimiento de inventario, y ninguna de las limpias dejo basura. El dano salio
       entero de borrar items que ya habian movido algo.

       La misma comprobacion, con sus propias tablas, esta en
       DespachoOrdController@rastroDeDespachoOrdDet(). Si se toca una, revisar la otra. */
    private function rastroDeDespachoSolDet($aux_dsd)
    {
        $aux_rastro = [];

        /* Picking: el material ya salio de su bodega y esta en la bodega de solicitud.
           Es el rastro que manda: estos invmovdet son el documento del movimiento. */
        $aux_idsBp = DB::table('despachosoldet_invbodegaproducto')
                        ->where('despachosoldet_id', $aux_dsd->id)->pluck('id');
        if (count($aux_idsBp) and DB::table('invmovdet_bodsoldesp')
                ->whereIn('despachosoldet_invbodegaproducto_id', $aux_idsBp)->exists()) {
            /* Liberar el Picking NO borra el rastro: agrega el movimiento inverso, asi que
               las dos filas siguen ahi. Por eso se distingue por el SALDO: si el neto no es
               cero el material esta todavia fuera de su bodega y hay que liberarlo antes de
               nada; si es cero ya volvio, pero el rastro sigue y el item tampoco se puede
               borrar. Medido: las 8 filas huerfanas de esta base son todas de saldo cero, o
               sea de gente que libero el Picking y despues quito el item. */
            $aux_neto = DB::table('invmovdet_bodsoldesp as b')
                        ->join('invmovdet as imd', 'imd.id', '=', 'b.invmovdet_id')
                        ->whereIn('b.despachosoldet_invbodegaproducto_id', $aux_idsBp)
                        ->whereNull('imd.deleted_at')->sum('imd.cant');
            $aux_rastro[] = abs((float) $aux_neto) > 0.001
                ? 'tiene material tomado en Picking'
                : 'ya movio inventario en Picking (el material ya fue devuelto)';
        }

        /* La orden de despacho es hija del detalle de la solicitud: si el item ya paso al
           siguiente modulo, borrarlo deja la orden apuntando a un item que no existe.
           Medido: 18 detalles borrados tenian hijos aqui. */
        if (DB::table('despachoorddet')->where('despachosoldet_id', $aux_dsd->id)
                ->whereNull('deleted_at')->exists()) {
            $aux_rastro[] = 'ya tiene Orden de Despacho';
        }

        /* Modulo Produccion: esta tabla no existe en la rama de produccion. */
        if (\Illuminate\Support\Facades\Schema::hasTable('despachosoldet_opdetregprod')
            and DB::table('despachosoldet_opdetregprod')
                    ->where('despachosoldet_id', $aux_dsd->id)->exists()) {
            $aux_rastro[] = 'tiene lotes de produccion asignados';
        }

        return $aux_rastro;
    }

    private function recortarCantPorDisponible(Request $request, $aux_idEsDespachoSolDet = false,
                                               &$aux_errBloqueo = null)
    {
        $aux_avisos  = [];
        $aux_invcant = $request->invcant;
        if (empty($aux_invcant) or !is_array($aux_invcant)) {
            return $aux_avisos;
        }
        /* El modelo y sus tablas son del Modulo Produccion y no existen en la
           rama de produccion: sin esta guarda, el controlador en un entorno sin
           migrar deja de poder crear solicitudes ("Class not found"). Misma
           proteccion que PickingController. */
        if (!class_exists('\App\Models\StockReserva')
            or !\Illuminate\Support\Facades\Schema::hasTable('stockreserva')
            or !\Illuminate\Support\Facades\Schema::hasTable('prodreasignacion')) {
            return $aux_avisos;
        }
        $aux_staex    = $request->staex;
        $aux_bps      = $request->invbodegaproducto_id;
        $aux_nvdets   = $request->invbodegaproductoNVdet_id;
        if (!is_array($aux_bps) or !is_array($aux_nvdets)) {
            return $aux_avisos;
        }

        /* OJO con lo que trae ese campo. En crear, $detalle es el item de la nota
           de venta y su id es un notaventadetalle_id. En EDITAR, $detalle es el
           despachosoldet, asi que el mismo campo trae otro id. A las dos pantallas
           les da igual -solo lo usan para casar fila con fila-, pero aqui si
           importa: disponibleParaNvdet() necesita el item de la NV para saber que
           reservas son de este dueno. Sin traducirlo, a una solicitud dueña de una
           reserva se le recortaria su propio material. */
        $aux_mapaDsd = [];   // despachosoldet_id => notaventadetalle_id
        if ($aux_idEsDespachoSolDet) {
            $aux_ids = array_filter(array_map('intval', $aux_nvdets));
            if (count($aux_ids)) {
                foreach (\DB::table('despachosoldet')
                            ->whereIn('id', array_unique($aux_ids))
                            ->get(['id', 'notaventadetalle_id']) as $aux_f) {
                    $aux_mapaDsd[(int) $aux_f->id] = (int) $aux_f->notaventadetalle_id;
                }
                foreach ($aux_nvdets as $aux_k => $aux_v) {
                    $aux_nvdets[$aux_k] = $aux_mapaDsd[(int) $aux_v] ?? null;
                }
            }
        }

        /* Bodegas que llegan con filas de lote: se dejan en manos de su control */
        $aux_conLote = [];
        if (!empty($request->opdetregprod_invbp) and is_array($request->opdetregprod_invbp)) {
            foreach ($request->opdetregprod_invbp as $aux_ibpLote) {
                if (!empty($aux_ibpLote)) {
                    $aux_conLote[$aux_ibpLote] = true;
                }
            }
        }

        $aux_usadoPorBp      = []; // lo ya comprometido por esta misma peticion
        $aux_recortePorNvdet = [];
        $aux_itemsEnCero     = []; // items que el recorte dejaria sin cantidad
        foreach ($aux_invcant as $b => $aux_cantFila) {
            $aux_cant = floatval($aux_cantFila);
            if ($aux_cant <= 0) {
                continue;
            }
            if (isset($aux_staex[$b]) and $aux_staex[$b] == 1) {
                continue;
            }
            $aux_bp    = $aux_bps[$b] ?? null;
            $aux_nvdet = $aux_nvdets[$b] ?? null;
            if (empty($aux_bp) or empty($aux_nvdet) or isset($aux_conLote[$aux_bp])) {
                continue;
            }
            if (!isset($aux_usadoPorBp[$aux_bp])) {
                $aux_usadoPorBp[$aux_bp] = 0;
            }
            $aux_disp = \App\Models\StockReserva::disponibleParaNvdet($aux_bp, $aux_nvdet);
            $aux_tope = $aux_disp - $aux_usadoPorBp[$aux_bp];
            if ($aux_tope < 0) {
                $aux_tope = 0;
            }
            /* Margen de 0,01 para no pelear con los decimales */
            if ($aux_cant - $aux_tope > 0.01) {
                $aux_invcant[$b] = $aux_tope;
                $aux_recortePorNvdet[$aux_nvdet] =
                    ($aux_recortePorNvdet[$aux_nvdet] ?? 0) + ($aux_cant - $aux_tope);
                $aux_bpObj    = InvBodegaProducto::find($aux_bp);
                $aux_nomBod   = $aux_bpObj->invbodega->nomabre ?? $aux_bp;
                $aux_avisos[] = 'Bodega ' . $aux_nomBod . ': se pidieron '
                              . number_format($aux_cant, 0, ',', '.') . ' y solo hay '
                              . number_format($aux_tope, 0, ',', '.')
                              . ' disponibles para ese item.';
                $aux_cant = $aux_tope;
            }
            $aux_usadoPorBp[$aux_bp] += $aux_cant;
        }

        if (empty($aux_avisos)) {
            return $aux_avisos;
        }

        /* cantsol es, por definicion, la suma de las bodegas del item (lo calcula
           sumbod en el navegador y llega readonly): si se recorto una bodega hay
           que bajarlo, o el registro queda diciendo que se solicito mas de lo que
           se tomo. Si queda en 0 el item no se guarda, que es lo que se busca:
           ese item no avanza. */
        $aux_cantsol = $request->cantsol;
        $aux_nvdetsI = $request->NVdet_id;
        /* OJO: este campo tambien cambia de significado. $aux_recortePorNvdet
           esta indexado por notaventadetalle_id -arriba se tradujo-, pero
           NVdet_id en actualizar() trae despachosoldet_id, asi que sin esta
           traduccion el isset() de abajo NO acertaba nunca y cantsol /
           cantsoldesp se guardaban SIN recortar: el detalle decia 9.000
           mientras sus bodegas sumaban 0, y la NV perdia ese saldo. Medido en
           la solicitud 49197. Peor aun, si un despachosoldet_id coincidiera
           por casualidad con un notaventadetalle_id recortado, se le bajaba la
           cantidad al item equivocado. */
        if ($aux_idEsDespachoSolDet and is_array($aux_nvdetsI) and count($aux_mapaDsd)) {
            foreach ($aux_nvdetsI as $aux_k => $aux_v) {
                $aux_nvdetsI[$aux_k] = $aux_mapaDsd[(int) $aux_v] ?? null;
            }
        }
        if (is_array($aux_cantsol) and is_array($aux_nvdetsI)) {
            foreach ($aux_nvdetsI as $i => $aux_nvdetI) {
                if (!isset($aux_recortePorNvdet[$aux_nvdetI])) {
                    continue;
                }
                $aux_nuevo = floatval($aux_cantsol[$i] ?? 0) - $aux_recortePorNvdet[$aux_nvdetI];
                /* Un recorte que deja el item en CERO no es un ajuste: es un borrado.
                   Mas abajo, actualizar() entiende cantsoldesp = 0 como "este item ya
                   no va" y elimina el despachosoldet -y con el, el unico rastro del
                   item, dejando sus hijos de despachosoldet_invbodegaproducto e
                   invmovdet_bodsoldesp colgando-. Si era el unico item, la solicitud
                   se queda sin detalle y desaparece del listado.
                   Eso no puede pasar por una correccion automatica que el usuario no
                   pidio: se anota para rechazar el guardado completo y no se toca
                   NADA del request. El cero puesto a mano sigue funcionando como
                   siempre, porque esas filas no llegan a este recorte. */
                if ($aux_nuevo <= 0) {
                    $aux_itemsEnCero[] = $aux_nvdetI;
                    continue;
                }
                $aux_cantsol[$i] = $aux_nuevo;
            }

            if (!empty($aux_itemsEnCero)) {
                $aux_nombres = [];
                foreach (\DB::table('notaventadetalle as nvd')
                            ->join('producto as p', 'p.id', '=', 'nvd.producto_id')
                            ->whereIn('nvd.id', array_unique($aux_itemsEnCero))
                            ->get(['nvd.id', 'p.glosa']) as $aux_fn) {
                    $aux_nombres[] = $aux_fn->glosa;
                }
                $aux_errBloqueo = 'No se guardaron los cambios: no hay stock disponible para '
                    . (count($aux_nombres) > 1 ? 'estos items' : 'este item') . ' y la cantidad'
                    . ' quedaria en cero, lo que eliminaria el item de la solicitud.' . "\n\n"
                    . implode("\n", $aux_nombres) . "\n\n"
                    . 'Lo que queda en esas bodegas esta comprometido con otras notas de venta.'
                    . ' Libere lo reservado, elija otra bodega, o anule la solicitud si ya no se'
                    . ' va a despachar.';
                return [];
            }

            $request->merge(['cantsol' => $aux_cantsol]);

            /* cantsoldesp es el campo que SE GUARDA en despachosoldet y el que suma
               vista_sumsoldespdet para descontar el saldo de la nota de venta. El
               navegador lo mantiene igual a cantsol (crear.js), pero es editable:
               se acota, no se iguala, para no subirlo si el vendedor pidio menos.
               Sin esto el detalle decia que se solicitaron N unidades mientras sus
               bodegas sumaban menos, y la NV perdia saldo que nunca se solicito. */
            $aux_cantsoldesp = $request->cantsoldesp;
            if (is_array($aux_cantsoldesp)) {
                foreach ($aux_nvdetsI as $i => $aux_nvdetI) {
                    if (!isset($aux_recortePorNvdet[$aux_nvdetI])) {
                        continue;
                    }
                    $aux_topeItem = floatval($aux_cantsol[$i] ?? 0);
                    if (floatval($aux_cantsoldesp[$i] ?? 0) > $aux_topeItem) {
                        $aux_cantsoldesp[$i] = $aux_topeItem;
                    }
                }
                $request->merge(['cantsoldesp' => $aux_cantsoldesp]);
            }
        }
        $request->merge(['invcant' => $aux_invcant]);

        return $aux_avisos;
    }

    public function guardar(ValidarDespachoSol $request)
    {
        can('guardar-solicitud-despacho');
        /* Tope de servidor: lo que se pide contra stock no puede pasar del
           disponible para ese item. Recorta la fila afectada y sigue. */
        $aux_errBloqueoStock = null;
        $aux_avisosStock = $this->recortarCantPorDisponible($request, false, $aux_errBloqueoStock);
        if (!is_null($aux_errBloqueoStock)) {
            return redirect('despachosol/listarnv')->with([
                'mensaje'    => $aux_errBloqueoStock,
                'tipo_alert' => 'alert-error'
            ]);
        }
        // Trazabilidad de lote: la suma por bodega no puede superar su stock real
        if ($aux_errLote = $this->validarLotesVsStockBodega($request)) {
            return redirect('despachosol/listarnv')->with([
                'mensaje'    => $aux_errLote,
                'tipo_alert' => 'alert-error'
            ]);
        }
        //dd($request);
        $notaventa = NotaVenta::findOrFail($request->notaventa_id);
        if(isset($notaventa->otnotaventa) and $notaventa->otnotaventa->ot->aprobstatus == 0){
            return redirect('despachosol/listarnv')->with([
                'mensaje'=>'Nota Venta tiene OT esperando por ser aprobada. OT: ' . $notaventa->otnotaventa->ot->id,
                'tipo_alert' => 'alert-error'
            ]);
        }

        //BLOQUEO POR DEUDA: DESHABILITADO POR AUTORIZACION DE JEANNETTE MARTINEZ 14/08/2024
        /* $request1 = new Request();
        $request1->merge(['modulo_id' => 4]);
        $request1->request->set('modulo_id', 4);
        $request1->merge(['notaventa_id' => $request->notaventa_id]);
        $request1->request->set('notaventa_id', $request->notaventa_id);
        $request1->merge(['deldesbloqueo' => 1]);
        $request1->request->set('deldesbloqueo', 1);
        $clibloq = clienteBloqueado($notaventa->cliente_id,0,$request1);
        if(!is_null($clibloq["bloqueo"])){
            $request1 = new Request();
            $request1->merge(['cliente_id' => $notaventa->cliente_id]);
            $request1->request->set('cliente_id', $notaventa->cliente_id);
            $respuesta = DataCobranza::llenartabla($request1);

            return redirect('despachosol/listarnv')->with([
                "mensaje" => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                "tipo_alert" => "alert-error"
            ]);
        } */

        $cont_producto = count($request->producto_id);
        if($cont_producto<=0){
            return redirect('despachosol')->with([
                'mensaje'=>'Registro no fue creado. No hay registros en el detalle.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        $notaventacerrada = NotaVentaCerrada::where('notaventa_id',$request->notaventa_id)->get();
        //dd($notaventacerrada);
        if(count($notaventacerrada) == 0){
            $notaventa = NotaVenta::findOrFail($request->notaventa_id);
            //dd('cliente bloquedo');
            foreach ($notaventa->cliente->clientebloqueados as $clientebloqueado) {
                return redirect('despachosol')->with([
                    'id' => 0,
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clientebloqueado->descripcion,
                    'tipo_alert' => 'alert-error'
                ]);
            }
            /*
            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$notaventa->cliente_id)->get();
            if(count($clibloq) > 0){
                return redirect('despachosol')->with([
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clibloq[0]->descripcion ,
                    'tipo_alert' => 'alert-error'
                ]);
            }
            */
            if($notaventa->updated_at == $request->updated_at){
                //dd($request->invbodegaproducto_id);
                $notaventa->updated_at = date("Y-m-d H:i:s");
                $notaventa->save();
                $hoy = date("Y-m-d H:i:s");
                $request->request->add(['fechahora' => $hoy]);
                $request->request->add(['usuario_id' => auth()->id()]);
                $dateInput = explode('/',$request->plazoentrega);
                $request["plazoentrega"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];
                $dateInput = explode('/',$request->fechaestdesp);
                $request["fechaestdesp"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];
                $comuna = Comuna::findOrFail($request->comuna_id);
                $request->request->add(['provincia_id' => $comuna->provincia_id]);
                $request->request->add(['region_id' => $comuna->provincia->region_id]);
                //dd($request);
                /* ------------------------------------------------------------------
                   Validar los lotes ANTES de crear nada.

                   Este metodo no abre transaccion: si se aborta despues de haber
                   guardado la solicitud, lo guardado se queda. Aqui se rechazaba
                   con un DB::rollBack() que no revertia nada y la solicitud
                   quedaba creada SIN sus filas de lote, con el material
                   despachandose sin trazabilidad.

                   Ademas el saldo hay que medirlo antes: consultado despues de
                   guardar el item, cuenta la propia solicitud y da cero.

                   Todo esto solo corre cuando la solicitud trae filas de lote,
                   que es algo que solo existe en el modulo de produccion.
                   ------------------------------------------------------------------ */
                if (!empty($request->opdetregprod_id)) {
                    for ($v = 0; $v < $cont_producto; $v++) {
                        $aux_nvdetV = $request->NVdet_id[$v] ?? null;
                        if (!$aux_nvdetV) {
                            continue;
                        }

                        $aux_porLoteV = [];
                        $aux_totalV   = 0;
                        foreach ($request->opdetregprod_id as $kv => $aux_loteV) {
                            if (($request->opdetregprod_nvdet_id[$kv] ?? null) != $aux_nvdetV) {
                                continue;
                            }
                            $aux_cantV   = floatval($request->opdetregprod_cant[$kv] ?? 0);
                            $aux_totalV += $aux_cantV;
                            /* La fila "sin lote" (id 0) no tiene lote al que ponerle tope */
                            if ($aux_loteV > 0) {
                                $aux_porLoteV[$aux_loteV] = ($aux_porLoteV[$aux_loteV] ?? 0) + $aux_cantV;
                            }
                        }

                        /* Un lote puede venir repartido en varias bodegas y el tope es
                           del lote, no de la fila: el navegador ya lo impide, pero quien
                           decide es el servidor. Dos personas cargando solicitudes del
                           mismo lote a la vez, o un formulario manipulado, pasan por
                           encima del JS. */
                        foreach ($aux_porLoteV as $aux_loteV => $aux_pedV) {
                            $aux_topeV = \App\Models\ProdReasignacion::dispGlobalDeLotePorNvdet(
                                $aux_loteV, $aux_nvdetV
                            );
                            /* null = el lote no vino por reasignacion: lo valida su
                               propio flujo de siempre y aqui no se toca nada. */
                            if ($aux_topeV !== null and $aux_pedV > $aux_topeV + 0.01) {
                                return redirect('despachosol')->with([
                                    'mensaje' => 'Del lote ' . $aux_loteV . ' solo quedan '
                                        . number_format($aux_topeV, 2, ',', '.')
                                        . ' disponibles para esta nota de venta y se están solicitando '
                                        . number_format($aux_pedV, 2, ',', '.')
                                        . '. Revise el reparto entre bodegas.',
                                    'tipo_alert' => 'alert-error',
                                ]);
                            }
                        }

                        /* Y entre TODAS las filas no se puede pedir mas de lo que el
                           item tiene pendiente: cada una respeta su propio tope -el
                           lote, la bodega- pero ninguno mira el total. En un item de
                           200 se podian cargar 120 de un lote y 180 sin lote. */
                        if ($aux_totalV > 0) {
                            $aux_nvdetObjV = NotaVentaDetalle::find($aux_nvdetV);
                            if ($aux_nvdetObjV) {
                                $aux_sumasV = NotaVentaDetalle::sumasDespachoPorItem([$aux_nvdetObjV->id]);
                                $aux_yaSolV = $aux_sumasV['cantsoldesp'][$aux_nvdetObjV->id] ?? 0;
                                $aux_saldoV = (float) $aux_nvdetObjV->cant - (float) $aux_yaSolV;

                                if ($aux_totalV > $aux_saldoV + 0.01) {
                                    return redirect('despachosol')->with([
                                        'mensaje' => 'Al producto ' . $aux_nvdetObjV->producto_id
                                            . ' le quedan ' . number_format($aux_saldoV, 2, ',', '.')
                                            . ' por solicitar y se están pidiendo '
                                            . number_format($aux_totalV, 2, ',', '.')
                                            . ' entre los lotes y el stock sin lote.',
                                        'tipo_alert' => 'alert-error',
                                    ]);
                                }
                            }
                        }
                    }
                }

                $despachosol = DespachoSol::create($request->all());
                $despachosolid = $despachosol->id;
                //$cont_producto = count($request->producto_id);
                if($cont_producto>0){
                    //CONTROLAR EL STOCK AGRUPADO POR invbodegaproducto_id
                    //ESTO ES CUANDO SE REPITE EL CODIGO DE PRODUCTO EN LA MISMA BODEGA
                    $aux_arraystocks = arraystocks($request);
                    //FIN CONTROLAR EL STOCK AGRUPADO POR invbodegaproducto_id
                    for ($i=0; $i < $cont_producto ; $i++){
                        $aux_cantsol = $request->cantsol[$i];
                        if(is_null($request->producto_id[$i])==false && is_null($aux_cantsol)==false && $aux_cantsol > 0){
                            $despachosoldet = new DespachoSolDet();
                            $despachosoldet->despachosol_id = $despachosolid;
                            $despachosoldet->notaventadetalle_id = $request->NVdet_id[$i];
                            $despachosoldet->cantsoldesp = $request->cantsoldesp[$i];
                            if($despachosoldet->save()){
                                if($request->cantext[$i]>0){
                                    NotaVentaDetalleExt::updateOrCreate(
                                        ['notaventadetalle_id' => $despachosoldet->notaventadetalle_id],
                                        [
                                            'cantext' => $request->cantext[$i]
                                        ]
                                    );    
                                }else{
                                    $notaventadetalleext = $despachosoldet->notaventadetalle->notaventadetalleext;
                                    if($notaventadetalleext){
                                        $notaventadetalleext->delete();
                                    }
                                }
                                //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                if($despachosoldet->notaventadetalle->producto->tipoprod == 0){ //tipoprod = 0 TIPO PRODUCTO QUE MUEVE INVENTARIO
                                    $cont_bodegas = count($request->invcant);
                                    if($cont_bodegas>0){
                                        for ($b=0; $b < $cont_bodegas ; $b++){
                                            if($request->invbodegaproducto_producto_id[$b] == $request->producto_id[$i] and $request->invbodegaproductoNVdet_id[$b] == $request->NVdet_id[$i] and ($request->invcant[$b] != 0)){
                                                $despachosoldet_invbodegaproducto = new DespachoSolDet_InvBodegaProducto();
                                                $despachosoldet_invbodegaproducto->despachosoldet_id = $despachosoldet->id;
                                                $despachosoldet_invbodegaproducto->invbodegaproducto_id = $request->invbodegaproducto_id[$b];
                                                $array_request["invbodegaproducto_id"] = $request->invbodegaproducto_id[$b];
                                                //$existencia = InvBodegaProducto::existencia($array_request);
                                                if($request->staex[$b] == 1){
                                                    $despachosoldet_invbodegaproducto->cant = 0;
                                                    $despachosoldet_invbodegaproducto->cantex = $request->invcant[$b] * -1;
                                                    $despachosoldet_invbodegaproducto->staex = $request->staex[$b];
                                                }
                                                else{
                                                    $invbodegaproducto_id = $request->invbodegaproducto_id[$b]; //TOMO EL CODIGO invbodegaproducto_id
                                                    $aux_existencia = $aux_arraystocks[$invbodegaproducto_id]["stock"]; //AQUI ME UBICO EN LA POSICION DONDE ESTA LA BODEGA ESPECIFICA PARA TOMAR EL STOCK ACTUAL
                                                    if($request->invcant[$b] > $aux_existencia) {//$existencia["stock"]["cant"]){
                                                        $despachosoldet_invbodegaproducto->cant = $aux_existencia * -1; //$existencia["stock"]["cant"] * -1;
                                                        $despachosoldet_invbodegaproducto->cantex = ($request->invcant[$b] - $aux_existencia) * -1; // ($request->invcant[$b] - $existencia["stock"]["cant"]) * -1;
                                                    }else{
                                                        $despachosoldet_invbodegaproducto->cant = $request->invcant[$b] * -1;
                                                        $despachosoldet_invbodegaproducto->cantex = 0;
                                                    }
                                                    //ACTUALIZAR SALDO DE STOCK EN ARREGLO QUE CONTIENE LA BODEGA DE CADA PRODUCTO
                                                    $aux_arraystocks[$invbodegaproducto_id]["stock"] = $aux_arraystocks[$invbodegaproducto_id]["stock"] + $despachosoldet_invbodegaproducto->cant;
                                                }
                                                $despachosoldet_invbodegaproducto->save();
                                            }
                                        }
                                    }
                                }


                                /*
                                $notaventadetalle = NotaVentaDetalle::findOrFail($request->NVdet_id[$i]);
                                $notaventadetalle->cantsoldes   p = $request->cantsoldesp[$i];
                                $notaventadetalle->save();
                                */
                                //$despacho_id = $despachosol->id;

                                // Guardar lotes de producción asociados a este despachosoldet (trazabilidad granular)
                                // Los lotes se identifican por opdetregprod_nvdet_id[] que debe coincidir con el NVdet actual
                                if (!empty($request->opdetregprod_id)) {
                                    foreach ($request->opdetregprod_id as $k => $opdetregprod_id_val) {
                                        $nvdetLote = $request->opdetregprod_nvdet_id[$k] ?? null;
                                        if ($nvdetLote == $request->NVdet_id[$i]) {
                                            $cantLote   = floatval($request->opdetregprod_cant[$k]   ?? 0);
                                            $cantKgLote = floatval($request->opdetregprod_cantkg[$k] ?? 0);
                                            /* opdetregprod_id = 0 es la fila "sin lote": material de la
                                               bodega que no viene de produccion (carga manual de
                                               inventario, por ejemplo). Se guarda igual, con el lote en
                                               NULL, para poder devolverle al usuario exactamente lo que
                                               escribio en cada campo cuando edite. Los recorridos que
                                               mueven inventario por lote la ignoran (whereNotNull). */
                                            if ($cantLote > 0) {
                                                DespachoSolDet_OpDetRegProd::create([
                                                    'despachosoldet_id'    => $despachosoldet->id,
                                                    'invbodegaproducto_id' => $request->opdetregprod_invbp[$k] ?? null,
                                                    'opdetregprod_id'      => $opdetregprod_id_val > 0 ? $opdetregprod_id_val : null,
                                                    'cant'                 => $cantLote,
                                                    'cantkg'               => $cantKgLote,
                                                ]);

                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                //SI TIPO DE GUIA ES TRASLADO ENTONCES LA SOLICITUD SE ORIGINA DE UNA GUIA DE PRECIO PREVIEMENTE REALIZADA
                //GUARDO EN LA TABLA despachosoldte PARA USAR LA REFERENCIA EN EL MODULO DE EMITIR GUIAS DE DESPACHO
                //PARA IDENTIFICAR A ESTA GUIA DE TRASLADO QUE ESTA RELACIONADA A UNA GUIA DE PRECIO PREVIA MENTE HECHA
                //LA GUIA DE PRECIO PREVIEMENTE HECHA NO GENERO DESPACHO NI MOVIMIENTO DE INVENTARIO
                //POR ESTA RAZON HAY QUE HACER SOLO LA GUIA DE TRASLADO PARA QUE EL SISTEMA HAGA LA SALIDA DEL INVENTARIO
                if($request->tipoguiadesp == 6){
                    $despachosoldte = new DespachoSolDTE();
                    $despachosoldte->despachosol_id = $despachosolid;
                    $despachosoldte->dte_id = $request->dte_id;
                    $despachosoldte->save();
                }
                /* Si se recorto alguna bodega por falta de disponible, se dice:
                   la solicitud quedo creada, pero no por lo que se pidio. */
                $aux_msgOk = 'Registro creado con exito.';
                if (!empty($aux_avisosStock)) {
                    $aux_msgOk .= ' ATENCION, se ajusto por falta de stock disponible: '
                                . implode(' ', $aux_avisosStock);
                }
                return redirect('despachosol')->with([
                    'mensaje'=>$aux_msgOk,
                    'tipo_alert' => 'alert-success'
                ]);
            }else{
                return redirect('despachosol')->with([
                    'mensaje'=>'Registro no fue creado. Registro Editado por otro usuario. Fecha Hora: '.$notaventa->updated_at,
                    'tipo_alert' => 'alert-error'
                ]);
            }    
        }else{
            //dd($notaventacerrada);
            return redirect('despachosol')->with([
                'mensaje'=>'Registro no fue creado. La nota de venta fue Cerrada. Observ: ' . $notaventacerrada[0]->observacion . ' Fecha: ' . date("d/m/Y h:i:s A", strtotime($notaventacerrada[0]->created_at)),
                'tipo_alert' => 'alert-error'
            ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function editar($id)
    {
        can('editar-solicitud-despacho');
        $data = DespachoSol::findOrFail($id);

        /* Una solicitud ya enviada a Orden de Despacho no se edita: en ese momento
           salio el stock de la bodega y el documento siguiente ya existe, asi que
           cambiarle las cantidades aqui descuadraria el inventario. El listado no
           muestra el boton en ese caso, pero un enlace no es un permiso: quien
           escriba la URL -o la tenga guardada- entraba igual y solo se enteraba al
           guardar. Se avisa al abrir.

           La condicion es is_null, no empty: el campo solo toma dos valores, 1 cuando
           se envia y null cuando vuelve a pendiente -se le asigna null, nunca 0, en
           DespachoSolController:1820, y las 4 consultas del sistema comparan = 1-.
           Medido: 43.448 filas con 1, 5.750 con null, ninguna con 0. Con empty(), un 0
           que apareciera por cualquier via dejaria editar una solicitud ya enviada. */
        if (!is_null($data->aprorddesp)) {
            return redirect('despachosol')->with([
                'mensaje'    => 'La Solicitud de Despacho N° ' . $data->id . ' ya fue enviada a'
                              . ' Orden de Despacho y no se puede editar.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        //dd($data);
        $data->plazoentrega = $newDate = date("d/m/Y", strtotime($data->plazoentrega));
        $data->fechaestdesp = $newDate = date("d/m/Y", strtotime($data->fechaestdesp));
        $detalles = $data->despachosoldets()->get();
        $clienteselec = $data->notaventa->cliente()->get();


        $fecha = date("d/m/Y", strtotime($data->fechahora));
        $comunas = Comuna::orderBy('id')->get();

        /* $request = new Request();
        $request->merge(['modulo_id' => 5]);
        $request->request->set('modulo_id', 5);
        $request->merge(['notaventa_id' => $data->notaventa_id]);
        $request->request->set('notaventa_id', $data->notaventa_id);
        $clibloq = clienteBloqueado($data->notaventa->cliente_id,0,$request);
        if(!is_null($clibloq["bloqueo"])){   
            return redirect('despachosol')->with([
                "mensaje" => "Condición financiera en revisión por " . $clibloq["bloqueo"],
                "tipo_alert" => "alert-error"
            ]);
        } */
        $empresa = Empresa::findOrFail(1);
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $aux_sta=2;
        $aux_statusPant = 0;
        $invmovmodulo = InvMovModulo::where("cod","=","SOLDESP")->get();
        $array_bodegasmodulo = $invmovmodulo[0]->invmovmodulobodsals->pluck('id')->toArray();
        $user = Usuario::findOrFail(auth()->id());
        $tablas['sucurArray'] = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];
        $tablas['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $tablas['sucurArray'])->get();

        //dd($clientedirecs);
        return view('despachosol.editar', compact('data','clienteselec','detalles','comunas','fecha','empresa','tipoentregas','aux_sta','aux_statusPant','invmovmodulo','array_bodegasmodulo','tablas'));
  
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function actualizar(ValidarDespachoSol $request, $id)
    {
        can('guardar-solicitud-despacho');

        /* Lo mismo que en editar(), pero aqui es lo que de verdad protege: la
           pantalla se puede tener abierta de antes, o llegar un POST sin pasar por
           ella. Va primero, antes de tocar cualquier cosa del request. */
        $aux_dsAprob = DespachoSol::findOrFail($id);
        if (!is_null($aux_dsAprob->aprorddesp)) {   // ver el comentario de editar()
            return redirect('despachosol')->with([
                'mensaje'    => 'La Solicitud de Despacho N° ' . $aux_dsAprob->id . ' ya fue enviada a'
                              . ' Orden de Despacho: no se guardaron los cambios.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        /* Mismo tope de servidor que en guardar(): el JS acota el input, pero el
           JS se puede saltar. Recorta solo la fila que se pasa y sigue adelante.
           Lo que esta solicitud ya tenia asignado NO se suma al disponible: la
           solicitud no saca el material de la bodega -eso lo hace el picking-,
           asi que ya esta contado dentro del stock. Y con la guarda de arriba solo
           se llega aqui con solicitudes pendientes de enviar, donde esa premisa se
           cumple siempre. */
        // Un item que ya dejo rastro no se puede quitar: se comprueba antes de escribir nada
        if ($aux_errQuitar = $this->validarItemsQueSeQuitan($request, $id)) {
            return redirect('despachosol')->with([
                'mensaje' => $aux_errQuitar, 'tipo_alert' => 'alert-error'
            ]);
        }
        $aux_errBloqueoStock = null;
        $aux_avisosStock = $this->recortarCantPorDisponible($request, true, $aux_errBloqueoStock);
        if (!is_null($aux_errBloqueoStock)) {
            return redirect('despachosol')->with([
                'mensaje'    => $aux_errBloqueoStock,
                'tipo_alert' => 'alert-error'
            ]);
        }
        // Trazabilidad de lote: la suma por bodega no puede superar su stock real
        if ($aux_errLote = $this->validarLotesVsStockBodega($request)) {
            return redirect('despachosol')->with([
                'mensaje'    => $aux_errLote,
                'tipo_alert' => 'alert-error'
            ]);
        }
        //dd($request);
        $notaventacerrada = NotaVentaCerrada::where('notaventa_id',$request->notaventa_id)->get();
        //dd($notaventacerrada);
        if(count($notaventacerrada) == 0){
            $dateInput = explode('/',$request->plazoentrega);
            $request["plazoentrega"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];
            $dateInput = explode('/',$request->fechaestdesp);
            $request["fechaestdesp"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];
            $despachosol = DespachoSol::findOrFail($id);
            foreach ($despachosol->notaventa->cliente->clientebloqueados as $clientebloqueado) {
                return redirect('despachosol')->with([
                    'id' => 0,
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clientebloqueado->descripcion,
                    'tipo_alert' => 'alert-error'
                ]);
            }
            /* $request1 = new Request();
            $request1->merge(['modulo_id' => 4]);
            $request1->request->set('modulo_id', 4);
            $request1->merge(['notaventa_id' => $despachosol->notaventa_id]);
            $request1->request->set('notaventa_id', $despachosol->notaventa_id);
            $request1->merge(['deldesbloqueo' => 1]);
            $request1->request->set('deldesbloqueo', 1);
            $clibloq = clienteBloqueado($despachosol->notaventa->cliente_id,0,$request1);
            if(!is_null($clibloq["bloqueo"])){
                $request1 = new Request();
                $request1->merge(['cliente_id' => $despachosol->notaventa->cliente_id]);
                $request1->request->set('cliente_id', $despachosol->notaventa->cliente_id);
                $respuesta = DataCobranza::llenartabla($request1);
    
                return redirect('despachosol')->with([
                    "mensaje" => "Condición financiera en revisión por " . $clibloq["bloqueo"],
                    "tipo_alert" => "alert-error"
                ]);
            } */

            /*
            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$despachosol->notaventa->cliente_id)->get();
            if(count($clibloq) > 0){
                return redirect('despachosol')->with([
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clibloq[0]->descripcion ,
                    'tipo_alert' => 'alert-error'
                ]);
            }
            */
            if($despachosol->updated_at == $request->updated_at){
                $despachosol->updated_at = date("Y-m-d H:i:s");
                $despachosol->comunaentrega_id = $request->comunaentrega_id;
                $despachosol->tipoentrega_id = $request->tipoentrega_id;
                $despachosol->plazoentrega = $request->plazoentrega;
                $despachosol->lugarentrega = $request->lugarentrega;
                $despachosol->contacto = $request->contacto;
                $despachosol->contactoemail = $request->contactoemail;
                $despachosol->contactotelf = $request->contactotelf;
                $despachosol->observacion = $request->observacion;
                $despachosol->fechaestdesp = $request->fechaestdesp;
                $despachosol->tipoguiadesp = $request->tipoguiadesp;
                $despachosol->sucursal_id = $request->sucursal_id;
                //dd($request);
                if($despachosol->save()){
                    $aux_arraystocks = arraystocks($request);
                    //dd($aux_arraystocks);
                    $cont_producto = count($request->producto_id);
                    if($cont_producto>0){
                        for ($i=0; $i < $cont_producto ; $i++){
                            $aux_saldoPicking = 0;
                            $despachosoldet = DespachoSolDet::findOrFail($request->NVdet_id[$i]);
                            if(isset($despachosoldet->despachosoldet_invbodegaproductos)){
                                foreach($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                                    foreach ($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps as $invmovdet_bodsoldesp) {
                                        $aux_saldoPicking += $invmovdet_bodsoldesp->invmovdet->cant;
                                    }
                                    if($aux_saldoPicking > 0){
                                        return redirect('despachosol')->with([
                                            'mensaje'=>'Registro no fue actualizado. Hay una cantidad en proceso de picking para este producto: ' . $despachosoldet->notaventadetalle->producto->glosa . ' Cantidad en picking: ' . $aux_saldoPicking,
                                            'tipo_alert' => 'alert-error'
                                        ]);
                                    }
                                }
                            }
                        }
                        for ($i=0; $i < $cont_producto ; $i++){
                            if(is_null($request->producto_id[$i])==false && is_null($request->cant[$i])==false){
                                $despachosoldet = DespachoSolDet::findOrFail($request->NVdet_id[$i]);
                                /* La cantidad que el item tiene HOY, para poder dejarlo como estaba si
                                   mas abajo resulta que no se puede quitar. Sin esto el item quedaba
                                   guardado en CERO y el aviso decia lo contrario: actualizar() no abre
                                   transaccion, asi que lo que ya se guardo no se revierte solo. */
                                $aux_cantPrevia = $despachosoldet->cantsoldesp;
                                $despachosoldet->cantsoldesp = $request->cantsoldesp[$i];
                                if($despachosoldet->save()){ //Si al editar dejo en cero la cantidad solicitada elimino el registro en detalle solicitud
                                    if($request->cantsoldesp[$i]==0){
                                        /* Un item que ya dejo rastro NO se puede quitar poniendolo en cero: sus
                                           hijos quedarian colgando de un padre borrado. Antes se comprobaba el
                                           picking, pero el delete() del padre corria igual porque estaba FUERA de
                                           ese if: se protegia al nieto y se borraba al padre. */
                                        $aux_rastro = $this->rastroDeDespachoSolDet($despachosoldet);
                                        if (count($aux_rastro)) {
                                            /* Red de seguridad: validarItemsQueSeQuitan() ya rechazo esto
                                               antes del bucle. Solo se llega aqui si el rastro aparecio en
                                               el medio (otro usuario trabajando a la vez). Se devuelve la
                                               cantidad que el item tenia ANTES de avisar: si no, quedaria
                                               guardado en cero, que es justo lo que se quiere evitar. */
                                            $despachosoldet->cantsoldesp = $aux_cantPrevia;
                                            $despachosoldet->save();
                                            $aux_prodR = optional(optional($despachosoldet->notaventadetalle)->producto)->glosa;
                                            return redirect('despachosol')->with([
                                                'mensaje' => 'El item "' . $aux_prodR
                                                    . '" NO se quito de la Solicitud de Despacho N° ' . $id
                                                    . ' porque ' . implode(' y ', $aux_rastro) . '.'
                                                    . ' Quedo con su cantidad anterior (' . $aux_cantPrevia . ').' . "\n\n"
                                                    . 'Los cambios de los demas items SI quedaron guardados:'
                                                    . ' revise la solicitud antes de seguir.' . "\n\n"
                                                    . 'Para avanzar con esta Nota de Venta: libere el Picking de este'
                                                    . ' item, anule la Solicitud de Despacho y genere una nueva con las'
                                                    . ' cantidades que correspondan.',
                                                'tipo_alert' => 'alert-error'
                                            ]);
                                        }
                                        $despachosoldet->usuariodel_id = auth()->id();
                                        $despachosoldet->save();
                                        //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                        if($despachosoldet->notaventadetalle->producto->tipoprod == 0){ //tipoprod = 0 TIPO PRODUCTO QUE MUEVE INVENTARIO
                                            // Solo elimina despachosoldet_invbodegaproducto si no tiene movimientos de picking
                                            // asociados en invmovdet_bodsoldesp (hijos). Si tiene hijos, se conservan
                                            // los registros históricos para no violar la FK.
                                            $ids_dsd_ibp = DB::table('despachosoldet_invbodegaproducto')
                                                ->where('despachosoldet_id', $despachosoldet->id)
                                                ->pluck('id');
                                            $tieneHijos = DB::table('invmovdet_bodsoldesp')
                                                ->whereIn('despachosoldet_invbodegaproducto_id', $ids_dsd_ibp)
                                                ->exists();
                                            if(!$tieneHijos){
                                                DB::table('despachosoldet_invbodegaproducto')->where('despachosoldet_id', $despachosoldet->id)->delete();
                                            }
                                            /* ESTO ES POR SI DA ERROR AL ELIMINAR EN DespachoSolDet_InvBodegaProducto Y HAY REGISTROA ASOCIADOS EN InvMovDet_BodSolDesp
                                            $despachosoldet_invbodegaproductos = DespachoSolDet_InvBodegaProducto::where('despachosoldet_id', $despachosoldet->id)->get();
                                            foreach ($despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                                                InvMovDet_BodSolDesp::where('despachosoldet_invbodegaproducto_id', $despachosoldet_invbodegaproducto->id)->delete();
                                                DespachoSolDet_InvBodegaProducto::where('id', $despachosoldet_invbodegaproducto->id)->delete();
                                                //DB::table('despachosoldet_invbodegaproducto')->where('id', $despachosoldet_invbodegaproducto->id)->delete();
                                                //DespachoSolDet_InvBodegaProducto::destroy($despachosoldet_invbodegaproducto->id);
                                            }
                                            */                                            
                                        }
                                        /* Llegar aqui significa que rastroDeDespachoSolDet()
                                           no encontro nada: el item se borra completo, el
                                           nieto primero y el padre despues. */
                                        $despachosoldet->delete();
                                    }else{
                                        if($request->cantext[$i]>0){
                                            NotaVentaDetalleExt::updateOrCreate(
                                                ['notaventadetalle_id' => $despachosoldet->notaventadetalle_id],
                                                [
                                                    'cantext' => $request->cantext[$i]
                                                ]
                                            );    
                                        }else{
                                            $notaventadetalleext = $despachosoldet->notaventadetalle->notaventadetalleext;
                                            if($notaventadetalleext){
                                                $notaventadetalleext->delete();
                                            }
                                        }
                                        //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                        if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                                            $cont_bodegas = count($request->invcant);
                                            if($cont_bodegas>0){
                                                for ($b=0; $b < $cont_bodegas ; $b++){
                                                    if($request->invbodegaproducto_producto_id[$b] == $request->producto_id[$i] and $request->invbodegaproductoNVdet_id[$b] == $request->NVdet_id[$i]){
                                                        if($request->invcant[$b] > 0){
                                                            $array_request["invbodegaproducto_id"] = $request->invbodegaproducto_id[$b];
                                                            //$existencia = InvBodegaProducto::existencia($array_request);
                                                            $invbodegaproducto_id = $request->invbodegaproducto_id[$b]; //TOMO EL CODIGO invbodegaproducto_id
                                                            $aux_existencia = $aux_arraystocks[$invbodegaproducto_id]["stock"];//AQUI ME UBICO EN LA POSICION DONDE ESTA LA BODEGA ESPECIFICA PARA TOMAR EL STOCK ACTUAL
                                                            if($request->invcant[$b] > $aux_existencia) { //$existencia["stock"]["cant"]){
                                                                $aux_cant = $aux_existencia * -1; //$existencia["stock"]["cant"] * -1;
                                                                $aux_cantex = ($request->invcant[$b] - $aux_existencia) * -1; // $existencia["stock"]["cant"]) * -1;
                                                            }else{
                                                                $aux_cant = $request->invcant[$b] * -1;
                                                                $aux_cantex = 0;
                                                            }
                                                            if($request->staex[$b] == 1){
                                                                $aux_cant = 0;
                                                                $aux_cantex = $request->invcant[$b] * -1;
                                                            }
                                                            //ACTUALIZAR SALDO DE STOCK EN ARREGLO QUE CONTIENE LA BODEGA DE CADA PRODUCTO
                                                            $aux_arraystocks[$invbodegaproducto_id]["stock"] = $aux_arraystocks[$invbodegaproducto_id]["stock"] + $aux_cant;
                                                            /*
                                                            DB::table('despachosoldet_invbodegaproducto')->updateOrInsert(
                                                                ['despachosoldet_id' => $request->NVdet_id[$i], 'invbodegaproducto_id' => $request->invbodegaproducto_id[$b]],
                                                                [
                                                                    'cant' => $aux_cant,
                                                                    'cantex' => $aux_cantex
                                                                ]
                                                            );
                                                            */
                                                            DespachoSolDet_InvBodegaProducto::updateOrCreate(
                                                                ['despachosoldet_id' => $request->NVdet_id[$i], 'invbodegaproducto_id' => $request->invbodegaproducto_id[$b]],
                                                                [
                                                                    'cant' => $aux_cant,
                                                                    'cantex' => $aux_cantex,
                                                                    'staex' => is_null($request->staex[$b]) ? 0 : $request->staex[$b]
                                                                ]
                                                            );
                                                        }else{
                                                            //AL CAMBIAR EL PICKING A OTRA BODEGA ELIMINO EL MOVIMIENTO EN InvMovDet_BodSolDesp Y LUEGO EN despachosoldet_invbodegaproductos
                                                            //dd($request->NVdet_id[$i] ."  " . $request->invbodegaproducto_id[$b]);
                                                            $despachosoldet_invbodegaproductos = DespachoSolDet_InvBodegaProducto::where('despachosoldet_id',"=", $request->NVdet_id[$i])
                                                                    ->where('invbodegaproducto_id',"=", $request->invbodegaproducto_id[$b])
                                                                    ->get();
                                                            //dd($despachosoldet_invbodegaproductos);
                                                            foreach ($despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                                                                InvMovDet_BodSolDesp::where('despachosoldet_invbodegaproducto_id', $despachosoldet_invbodegaproducto->id)->delete();
                                                                //DespachoSolDet_InvBodegaProducto::where('id', $despachosoldet_invbodegaproducto->id)->delete();
                                                                //DB::table('despachosoldet_invbodegaproducto')->where('id', $despachosoldet_invbodegaproducto->id)->delete();
                                                                //DespachoSolDet_InvBodegaProducto::destroy($despachosoldet_invbodegaproducto->id);
                                                            }
                                                            DB::table('despachosoldet_invbodegaproducto')
                                                                ->where('despachosoldet_id', $request->NVdet_id[$i])
                                                                ->where('invbodegaproducto_id', $request->invbodegaproducto_id[$b])
                                                                ->delete();
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }

                                    /*
                                    $notaventadetalle = NotaVentaDetalle::findOrFail($despachosoldet->notaventadetalle_id);
                                    $notaventadetalle->cantsoldesp = $request->cantsoldesp[$i];
                                    $notaventadetalle->save();
                                    */
                                    //$despacho_id = $despachosol->id;

                                    // Actualizar lotes de producción para este despachosoldet (trazabilidad granular)
                                    // Se elimina y re-inserta para simplificar (no hay lógica encadenada en esta tabla)
                                    if (!empty($request->opdetregprod_id)) {
                                        $despachosoldet_id_actual = $request->NVdet_id[$i]; // en update, NVdet_id = despachosoldet_id
                                        // Borrar asignaciones previas de lotes para este despachosoldet
                                        DespachoSolDet_OpDetRegProd::where('despachosoldet_id', $despachosoldet_id_actual)->delete();
                                        // Re-insertar desde el formulario
                                        foreach ($request->opdetregprod_id as $k => $opdetregprod_id_val) {
                                            $nvdetLote = $request->opdetregprod_nvdet_id[$k] ?? null;
                                            if ($nvdetLote == $despachosoldet_id_actual) {
                                                $cantLote   = floatval($request->opdetregprod_cant[$k]   ?? 0);
                                                $cantKgLote = floatval($request->opdetregprod_cantkg[$k] ?? 0);
                                                /* Fila "sin lote" (id 0): se guarda con el lote en NULL,
                                                   igual que al crear, para que al volver a editar cada
                                                   campo recupere su propio valor. */
                                                if ($cantLote > 0) {
                                                    DespachoSolDet_OpDetRegProd::create([
                                                        'despachosoldet_id'    => $despachosoldet_id_actual,
                                                        'invbodegaproducto_id' => $request->opdetregprod_invbp[$k] ?? null,
                                                        'opdetregprod_id'      => $opdetregprod_id_val > 0 ? $opdetregprod_id_val : null,
                                                        'cant'                 => $cantLote,
                                                        'cantkg'               => $cantKgLote,
                                                    ]);
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                if($request->tipoguiadesp == "6"){
                    if($despachosol->despachosoldte){
                        $despachosol->despachosoldte->dte_id = $request->dte_id;
                        $despachosol->despachosoldte->save();
                    }else{
                        $despachosoldte = new DespachoSolDTE();
                        $despachosoldte->despachosol_id = $despachosol->id;
                        $despachosoldte->dte_id = $request->dte_id;
                        $despachosoldte->save();
                    }
                }else{
                    if($despachosol->despachosoldte){
                        $despachosol->despachosoldte->delete();
                    }
                }        
                /* Si se recorto alguna bodega por falta de disponible, se dice:
                   callarlo haria pensar que se guardo lo que se escribio.
                   Mismo texto que en guardar(); el metodo devuelve un ARRAY. */
                $aux_msgOk = 'Registro actualizado con exito.';
                if (!empty($aux_avisosStock)) {
                    $aux_msgOk .= ' ATENCION, se ajusto por falta de stock disponible: '
                                . implode(' ', $aux_avisosStock);
                }
                return redirect('despachosol')->with([
                                                            'mensaje'=>$aux_msgOk,
                                                            'tipo_alert' => 'alert-success'
                                                        ]);
            }else{
                return redirect('despachosol')->with([
                                                            'mensaje'=>'Registro modificado por otro usuario. Fecha Hora: '.$despachosol->updated_at,
                                                            'tipo_alert' => 'alert-error'
                                                        ]);
            }
        }else{
            return redirect('despachosol')->with([
                'mensaje'=>'Registro no fue Modificado. La nota de venta fue Cerrada. Observ: ' . $notaventacerrada[0]->observacion . ' Fecha: ' . date("d/m/Y h:i:s A", strtotime($notaventacerrada[0]->created_at)),
                'tipo_alert' => 'alert-error'
            ]);
        }

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function reporte(Request $request){
        $respuesta = reporte1($request);
        return $respuesta;
    }

    public function reportesoldesp(Request $request){
        $respuesta = reportesoldesp1($request);
        return $respuesta;
    }

    public function reportesoldespcerrarNV(Request $request){
        $respuesta = reportesoldespcerrarNV1($request);
        return $respuesta;
    }

    public function listarnvpage(Request $request){
        $datas = consulta($request,1,1);
        return datatables($datas)->toJson();
    }
    public function totalizarlistarnvpage(Request $request){
        $respuesta = array();
        $datas = consulta($request,1,1);
        $aux_kgpend = 0;
        $aux_dinpend = 0;
        //$aux_totaldinero = 0;
        foreach ($datas as $data) {
            $aux_kgpend += $data->totalkilos - $data->totalkgsoldesp;
            $aux_dinpend += $data->subtotal - $data->totalsubtotalsoldesp;
        }
        $respuesta['aux_kgpend'] = $aux_kgpend;
        $respuesta['aux_dinpend'] = $aux_dinpend;
        //$respuesta['aux_totaldinero'] = $aux_totaldinero;
        return $respuesta;
    }


    public function anular(Request $request)
    {
        if ($request->ajax()) {
            $despachosol = DespachoSol::findOrFail($request->id);
            if($request->updated_at != $despachosol->updated_at){
                return response()->json([
                    'id' => 0,
                    'error' => '0',
                    'mensaje' => 'Registro fué modificado por otro usuario.',
                    'tipo_alert' => 'error'
                ]);
            }
            $sql = "SELECT COUNT(*) AS cont
                FROM despachosol INNER JOIN despachoord
                ON despachosol.id=despachoord.despachosol_id
                WHERE despachosol.id = $request->id
                AND despachoord.id NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at))
                AND isnull(despachosol.deleted_at)
                AND ISNULL(despachoord.deleted_at)";
            $cont = DB::select($sql);
            if($cont[0]->cont == 0){
                $despachosolanul = new DespachoSolAnul();
                $despachosolanul->despachosol_id = $request->id;
                $despachosolanul->usuario_id = auth()->id();
                if ($despachosolanul->save()) {
                    /*
                    $despachosoldets = $despachosol->despachosoldets;
                    foreach ($despachosoldets as $despachosoldet){
                        $notaventadetalle = NotaVentaDetalle::findOrFail($despachosoldet->notaventadetalle_id);
                        $notaventadetalle->cantsoldesp = $notaventadetalle->cantsoldesp - $despachosoldet->cantsoldesp;
                        $notaventadetalle->save();
                    }*/
                    //return response()->json(['mensaje' => 'ok']);
                    return response()->json([
                        'error'=>'1',
                        'mensaje'=>'Registro anulado con exito.',
                        'tipo_alert' => 'success'
                    ]);

                } else {
                    //return response()->json(['mensaje' => 'ng']);
                    return response()->json([
                        'error'=>'0',
                        'mensaje'=>'Registro No fue anulado. Error al intentar modificar el registro.',
                        'tipo_alert' => 'error'
                    ]);

                }
            }else{
                //return response()->json(['mensaje' => 'hijo']);
                return response()->json([
                    'error'=>'0',
                    'mensaje'=>'Registro no fue anulado. Solicitud tiene despachos asociados.',
                    'tipo_alert' => 'error'
                ]);
    
            }
        } else {
            abort(404);
        }
    }

    /*DEVOLVER SOLICITUD DESPACHO A SOLICITUDES PENDIENTES POR APROBAR*/
    public function devolversoldesp(Request $request)
    {
        if ($request->ajax()) {
            $sql = "SELECT COUNT(*) as cont
            FROM despachoord
            WHERE despachoord.despachosol_id=$request->id
            AND despachoord.id 
            NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at));";

            $contorddesp = DB::select($sql);
            if($contorddesp[0]->cont > 0){
                return response()->json([
                    'mensaje' => 'Solicitud ya fue procesada en Orden de Despacho'
                ]);
            }

            $despachosol = DespachoSol::findOrFail($request->id);
            if($despachosol->updated_at != $request->updated_at){
                return response()->json([
                    'status' => 0,
                    'mensaje' => 'Registro modificado por otro usuario ' . date("d/m/Y h:i:s A", strtotime($despachosol->updated_at)),
                    'tipo_alert' => 'error'
                ]);
            };

            if($despachosol->despachosolanul){
                return response()->json([
                    'status' => 0,
                    'mensaje' => 'Solicitud de despacho Nro: ' . $despachosol->id . ' fue anulada el ' . date("d/m/Y h:i:s A", strtotime($despachosol->despachosolanul->created_at)),
                    'tipo_alert' => 'error'
                ]);
            };

            if(isset($request->updated_at) and ($despachosol->updated_at != $request->updated_at)){
                return response()->json([
                    'status'=>'0',
                    'mensaje' => 'Registro fue modificado por otro usuario',
                    'tipo_alert' => 'error'
                ]);
            }
            if($despachosol->aprorddesp != 1){
                return response()->json([
                    'mensaje' => 'Registro fue modificado previamente.'
                ]);
            }
            // Validar que el período de inventario esté aperturado antes de crear movimientos
            $annomesHoy = date('Ym');
            if (!InvControl::where('annomes', $annomesHoy)
                    ->where('sucursal_id', $despachosol->notaventa->sucursal_id)
                    ->where('status', 0)
                    ->exists()) {
                return response()->json([
                    'status'     => 0,
                    'tipmen'     => 'error',
                    'mensaje'    => 'El período de inventario ' . $annomesHoy . ' no está aperturado para esta sucursal. Debe aperturar el mes en Inventario antes de registrar movimientos.',
                    'tipo_alert' => 'error'
                ]);
            }
            $invmodulo = InvMovModulo::where("cod","SOLDESP")->get();
            $invmoduloBod = InvMovModulo::findOrFail($invmodulo[0]->id);
            foreach ($despachosol->despachosoldets as $despachoorddet) {
                foreach ($despachoorddet->despachosoldet_invbodegaproductos as $oddetbodprod) {
                    //ESTO DEBE IR EN EL PROYECTO FINAL
                    $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                    $aux_bodegadespacho_id = 0;
                    foreach($invmoduloBod->invmovmodulobodsals as $invmovmodulobodsal){
                        //BUSCAR BODEGA PROD TERMINADO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                        if($invmovmodulobodsal->sucursal_id == $aux_sucursal_id_producto){
                            $aux_bodegadespacho_id = $invmovmodulobodsal->id;
                        }
                    }
                    if($aux_bodegadespacho_id == 0){
                        return response()->json([
                            'status'=>'0',
                            'mensaje'=> "No existe Bodega Picking de salida en modulo invmodulo: " . $invmoduloBod->nombre . ". Debe ser creada. ",
                            'tipo_alert' => 'error'
                        ]);         
                    }
                }
            }
            //dd($invmoduloBod->invmovmodulobodents[0]->id);
            if(count($invmodulo) == 0){
                return response()->json([
                    'mensaje' => 'No existe modulo SOLDESP'
                ]);
            }
            //$despachosol = DespachoSol::findOrFail($request->id);
            $aux_bandera = true;
            foreach ($despachosol->despachosoldets as $despachosoldet) {
                $aux_respuesta = InvBodegaProducto::validarExistenciaStock($despachosoldet->despachosoldet_invbodegaproductos);
                if($aux_respuesta["bandera"] == false){
                    $aux_bandera = $aux_respuesta["bandera"];
                    break;
                }
            }
            $aux_banderacant = true; //VALIDAR QUE EXISTE AL MENOS 1 PRODUCTO CON CANTIDAD
            //dd("entro");
            foreach ($despachosol->despachosoldets as $despachosoldet) {
                foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                    //CONSULTA EL STOCK SOLO CUANDO LA CANT ES DIFERENTE A 0, ES DECIR SOLO CUANDO SE FUE A PICKING
                    if($despachosoldet_invbodegaproducto->cant != 0){
                        $aux_invbodega_id = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega_id;
                        //$aux_cant = $despachosoldet_invbodegaproducto->cant * -1;
                        $aux_cant = 0;
                        foreach ($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps as $invmovdet_bodsoldesp) {
                            $aux_cant += $invmovdet_bodsoldesp->invmovdet->cant;
                        }
                        if($aux_cant > 0){
                            $aux_sucursal_id_producto = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega->sucursal_id; 
                            $aux_bodegadespacho_id = 0;
                            foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                //BUSCAR BODEGA PICKING CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                    $aux_bodegadespacho_id = $invmovmodulobodent->id;
                                }
                            }
                            if($aux_bodegadespacho_id == 0){
                                return response()->json([
                                    "status" => "0",
                                    "title" => "No existe Bodega Picking",
                                    'mensaje' => "" . "Debe crear Bodega Picking para \nProducto Id:" . $despachosoldet_invbodegaproducto->invbodegaproducto->producto_id . "\nNombre:" . $despachosoldet_invbodegaproducto->invbodegaproducto->producto->nombre,
                                    'tipo_alert' => 'error',
                                ]);
                            }
                            $aux_banderacant = true;
                            $aux_producto =$despachosoldet_invbodegaproducto->invbodegaproducto->producto;
                            $invbodegaproducto = InvBodegaProducto::where("producto_id","=",$aux_producto->id)
                            ->where("invbodega_id","=",$aux_bodegadespacho_id)
                            ->select([
                                'id as invbodegaproducto_id',
                                'producto_id',
                                'invbodega_id'
                            ])
                            ->get();
                            $aux_respuesta = InvBodegaProducto::existencia($invbodegaproducto[0]);
                            if($aux_respuesta["stock"]["cant"] < $aux_cant){ //VALIDAR STOCK DE PRODUCTO EN BODEGA
                                //dd($aux_respuesta);
                                //dd($invbodegaproducto);
                                //dd($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps[1]->invmovdet);
                                //dd($aux_respuesta["stock"]["cant"]);
                                return response()->json([
                                    "status" => "0",
                                    'mensaje' => "Producto sin Stock,  ID: " . $aux_producto->id . ", Nombre: " . $aux_producto->nombre . ", Stock: " . $aux_respuesta["stock"]["cant"],
                                    'tipo_alert' => 'error',
                                ]);               
                                break;
                            }
                        }    
                    }
                }
            }
            if($aux_banderacant){
                $invmov_array = array();
                $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                $invmov_array["annomes"] = date("Ym");
                $invmov_array["desc"] = "Entrada por devolucion SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                $invmov_array["obs"] = "Entrada por devolucion SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                $invmov_array["idmovmod"] = $request->id;
                $invmov_array["invmovtipo_id"] = 1;
                $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                $invmov_array["usuario_id"] = auth()->id();
                $arrayinvmov_id = array();
                
                $invmov = InvMov::create($invmov_array);
                array_push($arrayinvmov_id, $invmov->id);
                /* Cuanto queda por devolver de cada lote, compartido entre todas las
                   bodegas del mismo item: un lote repartido en dos bodegas se devuelve
                   una sola vez. Clave: despachosoldet-fila de lote. */
                $aux_loteSaldoEnt = [];
                foreach ($despachosol->despachosoldets as $despachosoldet) {
                    foreach ($despachosoldet->despachosoldet_invbodegaproductos as $oddetbodprod) {
                        $aux_cant = $oddetbodprod->cant * -1;
                        $aux_cant = 0;
                        foreach ($oddetbodprod->invmovdet_bodsoldesps as $invmovdet_bodsoldesp) {
                            $aux_cant += $invmovdet_bodsoldesp->invmovdet->cant;
                        }
    
                        if($aux_cant > 0){
                            // Trazabilidad de lote: si el item requiere fabricacion, en vez de un solo
                            // movimiento agregado, se crea un movimiento de entrada por cada lote que
                            // había quedado asignado en despachosoldet_opdetregprod (mismo criterio que
                            // aproborddesp), enlazado via InvMovDetOpDetRegProd — así el lote vuelve a
                            // aparecer bajo la bodega de origen en despachosol/crearsol, no bajo picking.
                            $lotesAsignados = $despachosoldet->notaventadetalle->requiere_fabricacion == 1
                                ? DespachoSolDet_OpDetRegProd::where('despachosoldet_id', $despachosoldet->id)
                                    ->whereNotNull('opdetregprod_id')   // la fila "sin lote" no se mueve por lote
                                    ->get()
                                : collect();

                            if ($lotesAsignados->isNotEmpty()) {
                                /* Lo que falta devolver de ESTA bodega-producto. Los lotes no
                                   guardan de que bodega salieron (despachosoldet_opdetregprod
                                   solo tiene cantidad), asi que se reparten en orden entre las
                                   bodegas del item y cada una toma hasta cubrir lo suyo. Con una
                                   sola bodega -el caso de siempre- toma todos los lotes
                                   completos y se comporta igual que antes. */
                                $aux_pendBodega = $aux_cant;
                                foreach ($lotesAsignados as $loteAsig) {
                                    if ($aux_pendBodega <= 0.01) {
                                        break;
                                    }
                                    /* Saldo del lote entre bodegas: lo que otra bodega del mismo
                                       item ya devolvio no se vuelve a devolver aqui. Sin esto, un
                                       lote repartido en dos bodegas se devolvia el doble. */
                                    $aux_clvLote = $despachosoldet->id . '-' . $loteAsig->id;
                                    if (!isset($aux_loteSaldoEnt[$aux_clvLote])) {
                                        $aux_loteSaldoEnt[$aux_clvLote] = (float) $loteAsig->cant;
                                    }
                                    $cantLote = min($aux_loteSaldoEnt[$aux_clvLote], $aux_pendBodega);
                                    if ($cantLote <= 0) {
                                        continue;
                                    }
                                    /* Los kilos se devuelven en la misma proporcion que las unidades */
                                    $cantkgLote = ((float) $loteAsig->cant) > 0
                                        ? round(((float) $loteAsig->cantkg) * $cantLote / ((float) $loteAsig->cant), 2)
                                        : (float) $loteAsig->cantkg;
                                    $aux_loteSaldoEnt[$aux_clvLote] -= $cantLote;
                                    $aux_pendBodega                 -= $cantLote;
                                    $array_invmovdetLote = [
                                        "invbodegaproducto_id" => $oddetbodprod->invbodegaproducto_id,
                                        "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                        "invbodega_id"         => $oddetbodprod->invbodegaproducto->invbodega_id,
                                        "sucursal_id"          => $despachosol->notaventa->sucursal_id,
                                        "unidadmedida_id"      => $despachosoldet->notaventadetalle->unidadmedida_id,
                                        "invmovtipo_id"        => 1,
                                        "cant"                 => $cantLote,
                                        "cantgrupo"            => $cantLote,
                                        "cantxgrupo"           => 1,
                                        "peso"                 => $despachosoldet->notaventadetalle->producto->peso,
                                        "cantkg"               => $cantkgLote,
                                        "invmov_id"            => $invmov->id,
                                    ];
                                    $invmovdetLote = InvMovDet::create($array_invmovdetLote);
                                    InvMovDetOpDetRegProd::create([
                                        'invmovdet_id'    => $invmovdetLote->id,
                                        'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                    ]);
                                    InvMovDetNVDet::create([
                                        'invmovdet_id'        => $invmovdetLote->id,
                                        'notaventadetalle_id' => $despachosoldet->notaventadetalle->id,
                                    ]);
                                }
                                /* Lo que salio de esta bodega y NO estaba trazado a ningun lote
                                   (stock libre sin lote pedido en el mismo item junto a los lotes)
                                   se devuelve con el movimiento agregado de abajo. Cuando la bodega
                                   es exactamente la suma de sus lotes -el caso de siempre- esto
                                   queda en 0 y el flujo termina aqui igual que antes. Sin esto, ese
                                   sobrante no volvia nunca al inventario. */
                                $aux_cant = round($aux_pendBodega, 2);
                                if ($aux_cant <= 0.01) {
                                    continue;
                                }
                            }

                            $array_invmovdet = $oddetbodprod->attributesToArray();
                            $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                            $array_invmovdet["invbodega_id"] = $oddetbodprod->invbodegaproducto->invbodega_id;
                            $array_invmovdet["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                            $array_invmovdet["unidadmedida_id"] = $despachosoldet->notaventadetalle->unidadmedida_id;
                            $array_invmovdet["invmovtipo_id"] = 1;
                            $array_invmovdet["cant"] = $aux_cant;
                            $array_invmovdet["cantgrupo"] = $aux_cant;
                            $array_invmovdet["cantxgrupo"] = 1;
                            $array_invmovdet["peso"] = $despachosoldet->notaventadetalle->producto->peso;
                            $array_invmovdet["cantkg"] = ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $aux_cant;
                            $array_invmovdet["invmov_id"] = $invmov->id;
                            $invmovdet = InvMovDet::create($array_invmovdet);

                            //ESTO ES PARA EL MODULO DE PRODUCCION
                            //SI EL CAMPO notaventadetalle->requiere_fabricacion=1 ENTONCES DEBE
                            //CREAR UN REGISTRO EN invmovdetnvdet PARA CONTROLAR EL SALDO DE LO QUE
                            //INGRESO POR PRODUCCION Y LO QUE FUE DEVUELTO POR SOLICITUD DE DESPACHO
                            if($despachosoldet->notaventadetalle->requiere_fabricacion == 1){
                                $array_invmovdetnvdet = array();
                                $array_invmovdetnvdet["invmovdet_id"] = $invmovdet->id;
                                $array_invmovdetnvdet["notaventadetalle_id"] = $despachosoldet->notaventadetalle->id;
                                InvMovDetNVDet::create($array_invmovdetnvdet);
                            }
                        }
                    }
                }
                $invmov_array = array();
                $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                $invmov_array["annomes"] = date("Ym");
                $invmov_array["desc"] = "Salida por devolución SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                $invmov_array["obs"] = "Salida por devolución SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                $invmov_array["idmovmod"] = $request->id;
                $invmov_array["invmovtipo_id"] = 2;
                $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                $invmov_array["usuario_id"] = auth()->id();
                
                $invmov = InvMov::create($invmov_array);
                array_push($arrayinvmov_id, $invmov->id);
                /* Mismo reparto que en la entrada, con su propio acumulador: este
                   recorrido vuelve a pasar por todos los items desde cero. */
                $aux_loteSaldoSal = [];
                foreach ($despachosol->despachosoldets as $despachosoldet) {
                    foreach ($despachosoldet->despachosoldet_invbodegaproductos as $oddetbodprod) {
                        //$aux_cant = $oddetbodprod->cant * -1;
                        $aux_cant = 0;
                        foreach ($oddetbodprod->invmovdet_bodsoldesps as $invmovdet_bodsoldesp) {
                            $aux_cant += $invmovdet_bodsoldesp->invmovdet->cant;
                        }
                        if($aux_cant > 0){
                            //ESTO DEBE IR EN EL PROYECTO FINAL
                            $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                            foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                //BUSCAR BODEGA PICKING CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                    $aux_bodegadespacho_id = $invmovmodulobodent->id;
                                }
                            }      
                            //ESTO DEBE IR EN EL PROYECTO FINAL
                            
                            $invbodegaproducto = InvBodegaProducto::updateOrCreate(
                                ['producto_id' => $oddetbodprod->invbodegaproducto->producto_id,'invbodega_id' => $aux_bodegadespacho_id],
                                [
                                    'producto_id' => $oddetbodprod->invbodegaproducto->producto_id,
                                    'invbodega_id' => $aux_bodegadespacho_id
                                ]
                            );

                            // Trazabilidad de lote: mismo criterio que en el bloque de entrada arriba —
                            // un movimiento de salida por cada lote asignado, enlazado via
                            // InvMovDetOpDetRegProd, para que el lote deje de figurar bajo picking.
                            $lotesAsignados = $despachosoldet->notaventadetalle->requiere_fabricacion == 1
                                ? DespachoSolDet_OpDetRegProd::where('despachosoldet_id', $despachosoldet->id)
                                    ->whereNotNull('opdetregprod_id')   // la fila "sin lote" no se mueve por lote
                                    ->get()
                                : collect();

                            if ($lotesAsignados->isNotEmpty()) {
                                /* Reparto entre bodegas, igual que en la entrada: cada bodega saca
                                   de picking hasta cubrir lo que entro por ella, sin repetir un
                                   lote que ya saco otra bodega del mismo item. */
                                $aux_pendBodega = $aux_cant;
                                foreach ($lotesAsignados as $loteAsig) {
                                    if ($aux_pendBodega <= 0.01) {
                                        break;
                                    }
                                    $aux_clvLote = $despachosoldet->id . '-' . $loteAsig->id;
                                    if (!isset($aux_loteSaldoSal[$aux_clvLote])) {
                                        $aux_loteSaldoSal[$aux_clvLote] = (float) $loteAsig->cant;
                                    }
                                    $cantLote = min($aux_loteSaldoSal[$aux_clvLote], $aux_pendBodega);
                                    if ($cantLote <= 0) {
                                        continue;
                                    }
                                    /* Los kilos salen en la misma proporcion que las unidades */
                                    $cantkgLote = ((float) $loteAsig->cant) > 0
                                        ? round(((float) $loteAsig->cantkg) * $cantLote / ((float) $loteAsig->cant), 2)
                                        : (float) $loteAsig->cantkg;
                                    $aux_loteSaldoSal[$aux_clvLote] -= $cantLote;
                                    $aux_pendBodega                 -= $cantLote;
                                    $array_invmovdetLote = [
                                        "invbodegaproducto_id" => $invbodegaproducto->id,
                                        "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                        "invbodega_id"         => $aux_bodegadespacho_id,
                                        "sucursal_id"          => $invbodegaproducto->invbodega->sucursal_id,
                                        "unidadmedida_id"      => $despachosoldet->notaventadetalle->unidadmedida_id,
                                        "invmovtipo_id"        => 2,
                                        "cant"                 => -$cantLote,
                                        "cantgrupo"            => -$cantLote,
                                        "cantxgrupo"           => 1,
                                        "peso"                 => $despachosoldet->notaventadetalle->producto->peso,
                                        "cantkg"               => -$cantkgLote,
                                        "invmov_id"            => $invmov->id,
                                    ];
                                    $invmovdetLote = InvMovDet::create($array_invmovdetLote);
                                    InvMovDetOpDetRegProd::create([
                                        'invmovdet_id'    => $invmovdetLote->id,
                                        'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                    ]);
                                    InvMovDetNVDet::create([
                                        'invmovdet_id'        => $invmovdetLote->id,
                                        'notaventadetalle_id' => $despachosoldet->notaventadetalle->id,
                                    ]);
                                    InvMovDet_BodSolDesp::create([
                                        'invmovdet_id'                        => $invmovdetLote->id,
                                        'despachosoldet_invbodegaproducto_id' => $oddetbodprod->id,
                                    ]);
                                }
                                /* El sobrante sin lote tambien tiene que salir de picking: si solo
                                   salieran los lotes, picking se quedaria con existencia fantasma.
                                   Con la bodega igual a la suma de sus lotes esto queda en 0. */
                                $aux_cant = round($aux_pendBodega, 2);
                                if ($aux_cant <= 0.01) {
                                    continue;
                                }
                            }

                            $array_invmovdet = $oddetbodprod->attributesToArray();
                            $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto->id;
                            $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                            $array_invmovdet["invbodega_id"] = $aux_bodegadespacho_id;
                            $array_invmovdet["sucursal_id"] = $invbodegaproducto->invbodega->sucursal_id;
                            $array_invmovdet["unidadmedida_id"] = $despachosoldet->notaventadetalle->unidadmedida_id;
                            $array_invmovdet["invmovtipo_id"] = 2;
                            $array_invmovdet["cant"] = $aux_cant * -1 ;
                            $array_invmovdet["cantgrupo"] = $aux_cant * -1;
                            $array_invmovdet["cantxgrupo"] = 1;
                            $array_invmovdet["peso"] = $despachosoldet->notaventadetalle->producto->peso;
                            $array_invmovdet["cantkg"] = ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $aux_cant * -1;
                            $array_invmovdet["invmov_id"] = $invmov->id;
                            $invmovdet = InvMovDet::create($array_invmovdet);
                            $invmovdet_bodsoldesp = InvMovDet_BodSolDesp::create([
                                'invmovdet_id' => $invmovdet->id,
                                'despachosoldet_invbodegaproducto_id' => $oddetbodprod->id
                            ]);
                        }
                    }
                }
                //$despachosol->invmovs()->sync($arrayinvmov_id);
                $despachosol_invmov = DespachoSol_InvMov::create([
                        'despachosol_id' => $despachosol->id,
                        'invmov_id' => $arrayinvmov_id[0]
                    ]);
                $despachosol_invmov = DespachoSol_InvMov::create(
                    [
                        'despachosol_id' => $despachosol->id,
                        'invmov_id' => $arrayinvmov_id[1]
                    ]);

            }
            $despachosol->aprorddesp = null;
            $despachosol->aprorddespfh = null;
            $despachosol->updated_at = date("Y-m-d H:i:s");
            if ($despachosol->save()) {
                event(new DevolverSolDesp($despachosol,$request));
                DespachoSolEnvOrdDesp::delsolenvord($despachosol);
                return response()->json([
                    "status" => "1",
                    'mensaje' => 'Registro procesado con exito',
                    'tipo_alert' => 'success'
                ]);
            } else {
                return response()->json([
                    "status" => "0",
                    'mensaje' => 'Error al guardar en despachosol',
                    'tipo_alert' => 'error'
                ]);
            }
        } else {
            abort(404);
        }
    }

    /*CERRAR O DEVOLVER PARCIALMENTE SOLICITUD DESPACHO A SOLICITUDES PENDIENTES POR APROBAR*/
    /*ASIGNO RESTO AL CAMPO cantsoldesp LO QUE NO SE HA DESPACHADO */
    public function cerrarsoldesp(Request $request)
    {
        if ($request->ajax()) {
            $despachosol = DespachoSol::findOrFail($request->id);
            if($despachosol->updated_at != $request->updated_at){
                return response()->json([
                    'error' => 1,
                    'mensaje' => 'Registro fué modificado por otro usuario. ' . date("d/m/Y h:i:s A", strtotime($despachosol->updated_at)),
                    'tipo_alert' => 'error'
                ]);
            };

            $aux_picking = 0;
            $detalles = $despachosol->despachosoldets()->get();
            $arrayBodegasPickings = InvBodega::llenarArrayBodegasPickingSolDesp($detalles);
            //dd($arrayBodegasPickings);
            foreach ($arrayBodegasPickings as $arrayBodegasPicking) {
                $aux_picking += $arrayBodegasPicking["stock"];
            }
            if($aux_picking > 0){
                return response()->json([
                    'error' => 1,
                    'mensaje' => 'La Solicitud Nro.' . $request->id . ' contiene picking. Antes de cerrar SolDesp, es necesario liberar previamente el picking.',
                    'tipo_alert' => 'error'
                ]);
            }

            if($despachosol->despachosolanul){
                return response()->json([
                    'error' => 1,
                    'mensaje' => 'Solicitud de despacho Nro: ' . $despachosol->id . ' fue anulada el ' . date("d/m/Y h:i:s A", strtotime($despachosol->despachosolanul->created_at)),
                    'tipo_alert' => 'error'
                ]);
            };
            /******************************************************/
            $despachosol = DespachoSol::findOrFail($request->id);
            if($despachosol->aprorddesp != 1){
                return response()->json(['mensaje' => 'Registro fue modificado previamente.']);
            }
            // Validar que el período de inventario esté aperturado antes de crear movimientos
            $annomesHoy = date('Ym');
            if (!InvControl::where('annomes', $annomesHoy)
                    ->where('sucursal_id', $despachosol->notaventa->sucursal_id)
                    ->where('status', 0)
                    ->exists()) {
                return response()->json([
                    'error'      => 1,
                    'tipmen'     => 'error',
                    'mensaje'    => 'El período de inventario ' . $annomesHoy . ' no está aperturado para esta sucursal. Debe aperturar el mes en Inventario antes de registrar movimientos.',
                    'tipo_alert' => 'error'
                ]);
            }
            $invmodulo = InvMovModulo::where("cod","SOLDESP")->get();
            $invmoduloBod = InvMovModulo::findOrFail($invmodulo[0]->id);
            //dd($invmoduloBod->invmovmodulobodents[0]->id);
            if(count($invmodulo) == 0){
                return response()->json([
                    'mensaje' => 'No existe modulo SOLDESP'
                ]);
            }

            //dd($invmoduloBod->invmovmodulobodents[0]->id);
            if(count($invmodulo) == 0){
                return response()->json([
                    'mensaje' => 'No existe modulo SOLDESP'
                ]);
            }

            /*****************PRUEBA PARA DEVOLVER SOLICITUD CUANDO HAY YA ORDENES DE UNA SOLICITUD DE DESPACHO */
            /***** 15/07/2022 */
            /***** ESTO DEBO ACTIVARLO CUANDO PASE POR LO MENOS 1 SEMANA PARA QUE TODAS SOLDESP Y ORDDESP HAYAN SIDO PROCESADAS */
            /*
            $aux_stacrearmovinv = 0;
            foreach ($despachosol->despachosoldets as $despachosoldet) {
                $aux_cant = 0;
                foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                    $aux_cant = 0;
                    foreach ($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps as $invmovdet_bodsoldesp) {
                        $aux_cant += $invmovdet_bodsoldesp->invmovdet->cant;
                    }
                    foreach($despachosoldet->despachoorddets as $despachoorddet){
                        if(!$despachoorddet->despachoord->despachoordanul){ //QUE NO ESTE ANULADO
                            if(!$despachoorddet->despachoord->aprguiadesp){ //SUMA SI NO ESTA APROBADO PARA GUIA DE DESPACHO ES DECIR ENTRA SI EN = A NULL
                                foreach($despachoorddet->despachoorddet_invbodegaproductos as $despachoorddet_invbodegaproducto){
                                    $aux_cant += $despachoorddet_invbodegaproducto->cant;
                                }
                            }
                        }
                    }
                    $invbodegaproducto_idEntrada = $despachosoldet_invbodegaproducto->invbodegaproducto->id;
                    $invbodegaproducto_idSalida = $invmovdet_bodsoldesp->invmovdet->invbodegaproducto_id;
                    $producto_id = $despachosoldet_invbodegaproducto->invbodegaproducto->producto_id;
                    $invbodega_idEntrada = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega_id;
                    $invbodega_idSalida = $invmovdet_bodsoldesp->invmovdet->invbodega_id;
                    $sucursal_id = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega->sucursal_id;
                    $unidadmedida_id = $despachosoldet->notaventadetalle->unidadmedida_id;
                    $peso = $despachosoldet->notaventadetalle->producto->peso;
                    $cantkg = ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $aux_cant;
                    $despachosoldet_invbodegaproducto_id = $despachosoldet_invbodegaproducto->id;
                }
                if($aux_cant > 0){
                    if($aux_stacrearmovinv == 0){
                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = date("Ym");
                        $invmov_array["desc"] = "Entrada a Bodega por devolucion NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["obs"] = "Entrada a Bodega por devolucion NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 1;
                        $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        $arrayinvmov_id = array();
                        
                        $invmovEntDesp = InvMov::create($invmov_array);
                        array_push($arrayinvmov_id, $invmovEntDesp->id);

                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = date("Ym");
                        $invmov_array["desc"] = "Salida por devolución de Bodega NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["obs"] = "Salida por devolución de Bodega NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 2;
                        $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        
                        $invmovSalDesp = InvMov::create($invmov_array);
                        array_push($arrayinvmov_id, $invmovSalDesp->id);

                        $despachosol_invmov = DespachoSol_InvMov::create(
                        [
                            'despachosol_id' => $despachosol->id,
                            'invmov_id' => $arrayinvmov_id[0]
                        ]);
    
                        $despachosol_invmov = DespachoSol_InvMov::create(
                        [
                            'despachosol_id' => $despachosol->id,
                            'invmov_id' => $arrayinvmov_id[1]
                        ]);
                        $aux_stacrearmovinv = 1;
                    }

                    $array_invmovdet = array();
                    $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto_idEntrada;
                    $array_invmovdet["producto_id"] = $producto_id;
                    $array_invmovdet["invbodega_id"] = $invbodega_idEntrada;
                    $array_invmovdet["sucursal_id"] = $sucursal_id;
                    $array_invmovdet["unidadmedida_id"] = $unidadmedida_id;
                    $array_invmovdet["invmovtipo_id"] = 1;
                    $array_invmovdet["cant"] = $aux_cant;
                    $array_invmovdet["cantgrupo"] = $aux_cant;
                    $array_invmovdet["cantxgrupo"] = 1;
                    $array_invmovdet["peso"] = $peso;
                    $array_invmovdet["cantkg"] = $cantkg;
                    $array_invmovdet["invmov_id"] = $invmovEntDesp->id;
                    $invmovdet = InvMovDet::create($array_invmovdet);
                    if(count($despachosoldet->despachoorddets)>0 and isset($despachoorddet_invbodegaproducto_id)){
                        $invmovdet_bodorddesp = InvMovDet_BodOrdDesp::create([
                            'invmovdet_id' => $invmovdet->id,
                            'despachoorddet_invbodegaproducto_id' => $despachoorddet_invbodegaproducto_id
                        ]);
    
                    }

                    $array_invmovdet = array();
                    $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto_idSalida;
                    $array_invmovdet["producto_id"] = $producto_id;
                    $array_invmovdet["invbodega_id"] = $invbodega_idSalida;
                    $array_invmovdet["sucursal_id"] = $sucursal_id;
                    $array_invmovdet["unidadmedida_id"] = $unidadmedida_id;
                    $array_invmovdet["invmovtipo_id"] = 2;
                    $array_invmovdet["cant"] = $aux_cant * -1;
                    $array_invmovdet["cantgrupo"] = $aux_cant * -1;
                    $array_invmovdet["cantxgrupo"] = 1;
                    $array_invmovdet["peso"] = $peso;
                    $array_invmovdet["cantkg"] = $cantkg;
                    $array_invmovdet["invmov_id"] = $invmovSalDesp->id;
                    $invmovdet = InvMovDet::create($array_invmovdet);
                    $invmovdet_bodsoldesp = InvMovDet_BodSolDesp::create([
                        'invmovdet_id' => $invmovdet->id,
                        'despachosoldet_invbodegaproducto_id' => $despachosoldet_invbodegaproducto_id
                    ]);
                }

            }
            */
            /*****************PRUEBA PARA DEVOLVER SOLICITUD CUANDO HAY YA ORDENES DE UNA SOLICITUD DE DESPACHO */
            /***** 15/07/2022 */

            $aux_stacrearmovinv = 0;
            $cantkg  = 0;
            foreach ($despachosol->despachosoldets as $despachosoldet) {
                $aux_cantBodSD = 0;
                $invbodegaproducto_id = 0;
                foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                    if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                        foreach ($despachosoldet_invbodegaproducto->invmovdet_bodsoldesps as $invmovdet_bodsoldesp){
                            $aux_cantBodSD += $invmovdet_bodsoldesp->invmovdet->cant;
                            $invbodegaproducto_idEntrada = $despachosoldet_invbodegaproducto->invbodegaproducto->id;
                            $invbodegaproducto_idSalida = $invmovdet_bodsoldesp->invmovdet->invbodegaproducto_id;
                            $producto_id = $despachosoldet_invbodegaproducto->invbodegaproducto->producto_id;
                            $invbodega_idEntrada = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega_id;
                            $invbodega_idSalida = $invmovdet_bodsoldesp->invmovdet->invbodega_id;
                            $sucursal_id = $despachosoldet_invbodegaproducto->invbodegaproducto->invbodega->sucursal_id;
                            $unidadmedida_id = $despachosoldet->notaventadetalle->unidadmedida_id;
                            $peso = $despachosoldet->notaventadetalle->producto->peso;
                            $cantkg += ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $invmovdet_bodsoldesp->invmovdet->cant;
                            $despachosoldet_invbodegaproducto_id = $despachosoldet_invbodegaproducto->id;
                        }
                    }
                }
                foreach ($despachosoldet->despachoorddets as $despachoorddet){
                    $DespachoOrd = DespachoOrd::findOrFail($despachoorddet->despachoord_id);
                    if(!$DespachoOrd->despachoordanul ){
                        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $despachoorddet_invbodegaproducto){
                            //SI AUN NO HAY MOVIMIENTO DE INVENTARIO RESTA LOS QUE ESTA EN despachoorddet_invbodegaproducto 
                            //ESTO ES POR SI ACASO HAY UNA ORDEN DE DESPACHO SIN GUARDAR EN LA PANTALLA INDEX DE ORDEN DE DESPACHO
                            if(is_null($DespachoOrd->aprguiadesp)){
                                $aux_cantBodSD += $despachoorddet_invbodegaproducto->cant;
                                $cantkg += ($despachoorddet->notaventadetalle->totalkilos / $despachoorddet->notaventadetalle->cant) * $despachoorddet_invbodegaproducto->cant;
                                $DespachoOrd_id = $DespachoOrd->id;
                            }
                        }
                    }
                }
                if($aux_cantBodSD > 0){
                    if($aux_stacrearmovinv == 0){
                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = date("Ym");
                        $invmov_array["desc"] = "Entrada por cerrar SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["obs"] = "Entrada por cerrar SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 1;
                        $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        $arrayinvmov_id = array();
                        
                        $invmovEntDesp = InvMov::create($invmov_array);
                        array_push($arrayinvmov_id, $invmovEntDesp->id);

                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = date("Ym");
                        $invmov_array["desc"] = "Salida por cerrar SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["obs"] = "Salida por cerrar SD NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Solicitud Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 2;
                        $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        
                        $invmovSalDesp = InvMov::create($invmov_array);
                        array_push($arrayinvmov_id, $invmovSalDesp->id);

                        $despachosol_invmov = DespachoSol_InvMov::create(
                        [
                            'despachosol_id' => $despachosol->id,
                            'invmov_id' => $arrayinvmov_id[0]
                        ]);
    
                        $despachosol_invmov = DespachoSol_InvMov::create(
                        [
                            'despachosol_id' => $despachosol->id,
                            'invmov_id' => $arrayinvmov_id[1]
                        ]);
                        $aux_stacrearmovinv = 1;
                    }

                    $array_invmovdet = array();
                    $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto_idEntrada;
                    $array_invmovdet["producto_id"] = $producto_id;
                    $array_invmovdet["invbodega_id"] = $invbodega_idEntrada;
                    $array_invmovdet["sucursal_id"] = $sucursal_id;
                    $array_invmovdet["unidadmedida_id"] = $unidadmedida_id;
                    $array_invmovdet["invmovtipo_id"] = 1;
                    $array_invmovdet["cant"] = $aux_cantBodSD;
                    $array_invmovdet["cantgrupo"] = $aux_cantBodSD;
                    $array_invmovdet["cantxgrupo"] = 1;
                    $array_invmovdet["peso"] = $peso;
                    $array_invmovdet["cantkg"] = $cantkg;
                    $array_invmovdet["invmov_id"] = $invmovEntDesp->id;
                    $invmovdet = InvMovDet::create($array_invmovdet);

                    $array_invmovdet = array();
                    $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto_idSalida;
                    $array_invmovdet["producto_id"] = $producto_id;
                    $array_invmovdet["invbodega_id"] = $invbodega_idSalida;
                    $array_invmovdet["sucursal_id"] = $sucursal_id;
                    $array_invmovdet["unidadmedida_id"] = $unidadmedida_id;
                    $array_invmovdet["invmovtipo_id"] = 2;
                    $array_invmovdet["cant"] = $aux_cantBodSD * -1;
                    $array_invmovdet["cantgrupo"] = $aux_cantBodSD * -1;
                    $array_invmovdet["cantxgrupo"] = 1;
                    $array_invmovdet["peso"] = $peso;
                    $array_invmovdet["cantkg"] = $cantkg * -1;
                    $array_invmovdet["invmov_id"] = $invmovSalDesp->id;
                    $invmovdet = InvMovDet::create($array_invmovdet);
                    $invmovdet_bodsoldesp = InvMovDet_BodSolDesp::create([
                        'invmovdet_id' => $invmovdet->id,
                        'despachosoldet_invbodegaproducto_id' => $despachosoldet_invbodegaproducto_id
                    ]);
                }
            }
            
            /************************************* */
            foreach($despachosol->despachosoldets as $despchosoldet){
                $sql = "SELECT *
                    FROM vista_sumorddespdet
                    WHERE despachosoldet_id=$despchosoldet->id;";
                $vista_sumorddespdet = DB::select($sql);
                if($vista_sumorddespdet){
                    $cantsoldespdev = 0;
                    if($despchosoldet->cantsoldesp > $vista_sumorddespdet['0']->cantdesp){
                        $cantsoldespdev = $despchosoldet->cantsoldesp - $vista_sumorddespdet['0']->cantdesp;
                    }
                }else{
                    $cantsoldespdev = $despchosoldet->cantsoldesp;
                }

                if($cantsoldespdev > 0){
                    $despchosoldet->cantsoldesp = $despchosoldet->cantsoldesp - $cantsoldespdev;
                    $despchosoldet->cantsoldespdev = $cantsoldespdev;
                    $despchosoldet->save();

                    /* El detalle por lote tiene que quedar en lo mismo que
                       cantsoldesp. Si no se ajusta, el lote sigue contando como
                       tomado material que ya volvio a la bodega al liberar el
                       picking, y esas unidades quedan bloqueadas para siempre:
                       la nota de venta a la que se le asigno el lote no las
                       puede volver a pedir y nadie mas tampoco.

                       Se recorta en el mismo orden en que se despacha -primero
                       los lotes, el sobrante sin lote al final-, que es el orden
                       que usan los movimientos de salida hacia la bodega de
                       despacho. Asi lo que queda registrado coincide con lo que
                       de verdad salio.

                       Las filas que quedan en cero no se borran: dejan constancia
                       de lo que se habia pedido de cada lote. */
                    $aux_quedan = (float) $despchosoldet->cantsoldesp;
                    $aux_filasLote = DB::table('despachosoldet_opdetregprod')
                        ->where('despachosoldet_id', $despchosoldet->id)
                        ->orderByRaw('opdetregprod_id IS NULL')
                        ->orderBy('id')
                        ->get();

                    foreach ($aux_filasLote as $aux_fl) {
                        $aux_cantFila = (float) $aux_fl->cant;
                        $aux_deja     = min($aux_cantFila, max($aux_quedan, 0));
                        $aux_quedan  -= $aux_deja;

                        if (abs($aux_deja - $aux_cantFila) > 0.01) {
                            DB::table('despachosoldet_opdetregprod')
                                ->where('id', $aux_fl->id)
                                ->update([
                                    'cant'       => $aux_deja,
                                    'cantkg'     => $aux_cantFila > 0
                                        ? round(((float) $aux_fl->cantkg) * $aux_deja / $aux_cantFila, 2)
                                        : 0,
                                    'updated_at' => date('Y-m-d H:i:s'),
                                ]);
                        }
                    }
                }
            }
            $despachosol->updated_at = date("Y-m-d H:i:s");
            if ($despachosol->save()) {
                event(new CerrarSolDesp($despachosol,$request));
                DespachoSolEnvOrdDesp::delsolenvord($despachosol);
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json([
                    "status" => "0",
                    'mensaje' => 'Error al guardar en despachosol',
                    'tipo_alert' => 'error'
                ]);
            }
        } else {
            abort(404);
        }
    }

    public function aproborddesp(Request $request)
    {
        if ($request->ajax()) {
            $despachosol = DespachoSol::findOrFail($request->id);
            //BLOQUEO POR DEUDA: DESHABILITADO POR AUTORIZACION DE JEANNETTE MARTINEZ 14/08/2024
            /* $request1 = new Request();
            $request1->merge(['modulo_id' => 5]);
            $request1->request->set('modulo_id', 5);
            $request1->merge(['notaventa_id' => $despachosol->notaventa_id]);
            $request1->request->set('notaventa_id', $despachosol->notaventa_id);
            $request1->merge(['deldesbloqueo' => 1]);
            $request1->request->set('deldesbloqueo', 1);
            $bloqcli = clienteBloqueado($despachosol->notaventa->cliente_id,0,$request1);
            if(!is_null($bloqcli["bloqueo"])){
                $request1 = new Request();
                $request1->merge(['cliente_id' => $despachosol->notaventa->cliente_id]);
                $request1->request->set('cliente_id', $despachosol->notaventa->cliente_id);
                $respuesta = DataCobranza::llenartabla($request1);

                return response()->json([
                    'error' => 1,
                    'mensaje' => "Condición financiera en revisión: \n" . $bloqcli["bloqueo"],
                    'tipo_alert' => isset($bloqcli["tipo_alert"]) ? $bloqcli["tipo_alert"] : "error"
                ]);
            } */
    
            if($despachosol == null){
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'Registro fue eliminado previamente.',
                    'tipo_alert' => 'error'
                ]);
            }
            if($request->updated_at != $despachosol->updated_at){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>'Registro fué modificado por otro usuario.',
                    'tipo_alert' => 'error'
                ]);
            }
            if($despachosol->despachosolanul == null){
                //VALIDAR SI LA SOLICITUD DE DESPACHO YA FUE ASIGNADA A UNA ORDEN DE DESPACHO Y QUE NO ESTE ANULADA
                $sql = "SELECT COUNT(*) AS cont
                    FROM despachosol INNER JOIN despachoord
                    ON despachosol.id=despachoord.despachosol_id
                    WHERE despachosol.id = $request->id
                    AND despachoord.id NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at))
                    AND isnull(despachosol.deleted_at)
                    AND ISNULL(despachoord.deleted_at);";
                $cont = DB::select($sql);
                //if($despachosol->despachoords->count() == 0){
                if($cont[0]->cont == 0){
                    $invmodulo = InvMovModulo::where("cod","SOLDESP")->get();
                    $invmoduloBod = InvMovModulo::findOrFail($invmodulo[0]->id);
                    
                    if(count($invmodulo) == 0){
                        return response()->json([
                            'mensaje' => 'No existe modulo SOLDESP'
                        ]);
                    }

                    // VALIDACIÓN CC: bloquear si algún lote tiene rechazo sin desbloquear
                    $ccBloqueados = DB::select("
                        SELECT
                            dsop.opdetregprod_id,
                            SUM(IF(ccm.status = 3 AND desb.id IS NULL, 1, 0))     AS rechazados_bloqueados,
                            GROUP_CONCAT(DISTINCT IF(ccm.status = 3 AND desb.id IS NULL, ccm.id, NULL)
                                         ORDER BY ccm.id SEPARATOR ', ')           AS ids_bloqueados
                        FROM   despachosoldet_opdetregprod dsop
                        JOIN   despachosoldet dsd ON dsd.id = dsop.despachosoldet_id
                                                  AND ISNULL(dsd.deleted_at)
                        LEFT JOIN ccregistmuestra ccm ON ccm.opdetregprod_id = dsop.opdetregprod_id
                                                      AND ISNULL(ccm.deleted_at)
                                                      AND ccm.sta_env = 2
                        LEFT JOIN ccregistmuestra_desbloqueo desb ON desb.ccregistmuestra_id = ccm.id
                        WHERE  dsd.despachosol_id = ?
                          AND  dsop.opdetregprod_id IS NOT NULL
                        GROUP BY dsop.opdetregprod_id
                        HAVING rechazados_bloqueados > 0
                    ", [$despachosol->id]);

                    if (count($ccBloqueados) > 0) {
                        $detalles = [];
                        foreach ($ccBloqueados as $cb) {
                            $detalles[] = 'Reg. Prod. #' . $cb->opdetregprod_id
                                        . ' — Muestra(s) CC: #' . $cb->ids_bloqueados;
                        }
                        return response()->json([
                            'error'      => 1,
                            'mensaje'    => "No se puede crear la Orden de Despacho. Los siguientes lotes tienen rechazo CC sin desbloquear:\n"
                                          . implode("\n", $detalles)
                                          . "\n\nVaya a CC → Muestras y desbloquee las muestras rechazadas antes de proceder.",
                            'tipo_alert' => 'error',
                        ]);
                    }

                    //ANTES DE PROCESAR SOLICITUD VALIDO QUE LOS PRODUCTOS INVOLUCRADOS TENGAS BODEGA DE PICKING CORRESPONDIENTE A LA SUCURSAL DE CADA PRODUCTO
                    //ESTO DEBE IR EL EL PROYECTO FINAL
                    $aux_arraysuc = [];
                    foreach ($despachosol->despachosoldets as $despachosoldet) {
                        //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                        if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                            foreach ($despachosoldet->despachosoldet_invbodegaproductos as $sddetbodprod) {
                                $aux_sucursal_id_producto = $sddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                                $aux_bodega_idPicking = 0;
                                foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                    //BUSCAR BODEGA DESPACHO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                    if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                        $aux_arraysuc[] = $invmovmodulobodent->id;
                                        $aux_bodega_idPicking = $invmovmodulobodent->id;
                                    }
                                }
                                if($aux_bodega_idPicking == 0){
                                    return response()->json([
                                        'mensaje' => 'No existe Bodega Picking en Sucursal: ' . $despachosol->notaventa->sucursal->nombre
                                    ]);
                                }
                            }    
                        }
                    }
                    //ANTES DE PROCESAR SOLICITUD VALIDO QUE LOS PRODUCTOS INVOLUCRADOS TENGAS BODEGA DE PICKING CORRESPONDIENTE A LA SUCURSAL DE CADA PRODUCTO
                    //ESTO DEBE IR EL EL PROYECTO FINAL

                    // Validar que el período de inventario esté aperturado antes de crear movimientos
                    $annomesHoy = date('Ym');
                    if (!InvControl::where('annomes', $annomesHoy)
                            ->where('sucursal_id', $despachosol->notaventa->sucursal_id)
                            ->where('status', 0)
                            ->exists()) {
                        return response()->json([
                            'error'      => 1, // el JS decide por esta clave: sin ella muestra el aviso generico
                            'status'     => 0,
                            'tipmen'     => 'error',
                            'mensaje'    => 'El período de inventario ' . $annomesHoy . ' no está aperturado para esta sucursal. Debe aperturar el mes en Inventario antes de registrar movimientos.',
                            'tipo_alert' => 'error'
                        ]);
                    }

                    //$despachosol = DespachoSol::findOrFail($request->id);
                    $aux_bandera = true;
                    foreach ($despachosol->despachosoldets as $despachosoldet) {
                        //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                        if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                            $aux_respuesta = InvBodegaProducto::validarExistenciaStock($despachosoldet->despachosoldet_invbodegaproductos);
                            if($aux_respuesta["bandera"] == false){
                                $aux_bandera = $aux_respuesta["bandera"];
                                break;
                            }    
                        }
                    }
                    /* Tope por DISPONIBLE, ademas del de stock bruto de arriba.
                       Va antes de abrir la transaccion: si no se puede, no se toca
                       nada del inventario. */
                    if ($aux_errDisp = $this->validarDisponibleAlAprobar($despachosol)) {
                        return response()->json([
                            'error'      => 1,
                            'mensaje'    => $aux_errDisp,
                            'tipo_alert' => 'error',
                        ]);
                    }

                    $aux_banderacant = false; //VALIDAR QUE EXISTE AL MENOS 1 PRODUCTO CON CANTIDAD
                    foreach ($despachosol->despachosoldets as $despachosoldet) {
                        foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                            $aux_cant = $despachosoldet_invbodegaproducto->cant * -1;
                            if($aux_cant > 0){
                                $aux_banderacant = true;
                                break;
                                /*
                                $aux_respuesta = InvBodegaProducto::existencia($despachosoldet_invbodegaproducto);
                                $aux_cantStock = $aux_respuesta['stock']['cant'];
                                if(($aux_cantStock > 0) and ($aux_cantStock <= $aux_cant)){
                                    $aux_banderacant = true;
                                    break;
                                }
                                */
                            }
                        }
                    }

                    if($aux_bandera){
                        DB::beginTransaction();

                        try {
                            if($aux_banderacant){
                                $invmov_array = array();
                                $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                                $invmov_array["annomes"] = $aux_respuesta["annomes"];
                                $invmov_array["desc"] = "Salida de Bodega NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                                $invmov_array["obs"] = "Salida de Bodega por aprobacion NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                                $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Orden Despacho
                                $invmov_array["idmovmod"] = $request->id;
                                $invmov_array["invmovtipo_id"] = 2;
                                $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                                $invmov_array["usuario_id"] = auth()->id();
                                $arrayinvmov_id = array();

                                $invmov = InvMov::create($invmov_array);
                                array_push($arrayinvmov_id, $invmov->id);
                                /* Cuanto queda por sacar de cada lote, compartido entre las
                                   bodegas del mismo item: un lote repartido en dos bodegas sale
                                   una sola vez. */
                                $aux_loteSaldoIdaSal = [];
                                foreach ($despachosol->despachosoldets as $despachosoldet) {
                                    //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                    if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                                        foreach ($despachosoldet->despachosoldet_invbodegaproductos as $oddetbodprod) {
                                            $aux_cant = $oddetbodprod->cant * -1;
                                            $aux_restoSinLote = null; // sobrante de esta bodega que no viene de un lote
                                            if($aux_cant > 0){
                                                // Trazabilidad de lote: si el item requiere fabricacion, en vez de un
                                                // solo movimiento agregado por bodega, se crea un movimiento por cada
                                                // lote asignado (despachosoldet_opdetregprod), enlazado via
                                                // InvMovDetOpDetRegProd, para poder mostrar en despachoord de que
                                                // lote(s) viene el stock y validar CC por lote.
                                                $lotesAsignados = $despachosoldet->notaventadetalle->requiere_fabricacion == 1
                                                    ? DespachoSolDet_OpDetRegProd::where('despachosoldet_id', $despachosoldet->id)
                                                        ->whereNotNull('opdetregprod_id')   // la fila "sin lote" no se mueve por lote
                                                        ->get()
                                                    : collect();

                                                if ($lotesAsignados->isNotEmpty()) {
                                                    /* Lo que falta mover de ESTA bodega-producto. Los
                                                       lotes no guardan de que bodega salieron, asi que
                                                       se reparten en orden entre las bodegas del item.
                                                       Con una sola bodega -el caso de siempre- toma
                                                       todos los lotes completos: identico a antes. */
                                                    $aux_pendBodega = $aux_cant;
                                                    $aux_signoBod   = $oddetbodprod->cant < 0 ? -1 : 1;
                                                    foreach ($lotesAsignados as $loteAsig) {
                                                        if ($aux_pendBodega <= 0.01) {
                                                            break;
                                                        }
                                                        /* Saldo del lote entre bodegas: lo que otra
                                                           bodega del mismo item ya saco no se vuelve a
                                                           sacar aqui. */
                                                        $aux_clvLote = $despachosoldet->id . '-' . $loteAsig->id;
                                                        if (!isset($aux_loteSaldoIdaSal[$aux_clvLote])) {
                                                            $aux_loteSaldoIdaSal[$aux_clvLote] = (float) $loteAsig->cant;
                                                        }
                                                        $cantLote = min($aux_loteSaldoIdaSal[$aux_clvLote], $aux_pendBodega);
                                                        if ($cantLote <= 0) {
                                                            continue;
                                                        }
                                                        /* Los kilos siguen la proporcion de las unidades */
                                                        $cantkgLote = ((float) $loteAsig->cant) > 0
                                                            ? round(((float) $loteAsig->cantkg) * $cantLote / ((float) $loteAsig->cant), 2)
                                                            : (float) $loteAsig->cantkg;
                                                        $aux_loteSaldoIdaSal[$aux_clvLote] -= $cantLote;
                                                        $aux_pendBodega                    -= $cantLote;
                                                        $array_invmovdet = [
                                                            "invbodegaproducto_id" => $oddetbodprod->invbodegaproducto_id,
                                                            "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                                            "invbodega_id"         => $oddetbodprod->invbodegaproducto->invbodega_id,
                                                            "sucursal_id"          => $despachosol->notaventa->sucursal_id,
                                                            "unidadmedida_id"      => $despachosoldet->notaventadetalle->unidadmedida_id,
                                                            "invmovtipo_id"        => 2,
                                                            "cant"                 => -$cantLote,
                                                            "cantgrupo"            => -$cantLote,
                                                            "cantxgrupo"           => 1,
                                                            "peso"                 => $despachosoldet->notaventadetalle->producto->peso,
                                                            "cantkg"               => -$cantkgLote,
                                                            "invmov_id"            => $invmov->id,
                                                        ];
                                                        $invmovdetLote = InvMovDet::create($array_invmovdet);
                                                        InvMovDetOpDetRegProd::create([
                                                            'invmovdet_id'    => $invmovdetLote->id,
                                                            'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                                        ]);
                                                        InvMovDetNVDet::create([
                                                            'invmovdet_id'        => $invmovdetLote->id,
                                                            'notaventadetalle_id' => $despachosoldet->notaventadetalle->id,
                                                        ]);
                                                    }
                                                    /* Lo que se pidio de esta bodega y NO viene de un
                                                       lote (stock libre sin lote pedido en el mismo
                                                       item) sale con el movimiento agregado de abajo.
                                                       Con la bodega igual a la suma de sus lotes -el
                                                       caso de siempre- esto queda en 0 y el flujo
                                                       termina aqui como antes. */
                                                    if ($aux_pendBodega <= 0.01) {
                                                        continue;
                                                    }
                                                    $aux_restoSinLote = round($aux_pendBodega * $aux_signoBod, 2);
                                                }

                                                $array_invmovdet = $oddetbodprod->attributesToArray();
                                                /* Si hubo lotes, el agregado mueve solo el sobrante */
                                                if ($aux_restoSinLote !== null) {
                                                    $array_invmovdet["cant"] = $aux_restoSinLote;
                                                }
                                                $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                                                $array_invmovdet["invbodega_id"] = $oddetbodprod->invbodegaproducto->invbodega_id;
                                                $array_invmovdet["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                                                $array_invmovdet["unidadmedida_id"] = $despachosoldet->notaventadetalle->unidadmedida_id;
                                                $array_invmovdet["invmovtipo_id"] = 2;
                                                $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                                                $array_invmovdet["cantxgrupo"] = 1;
                                                $array_invmovdet["peso"] = $despachosoldet->notaventadetalle->producto->peso;
                                                $array_invmovdet["cantkg"] = ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $array_invmovdet["cant"];
                                                $array_invmovdet["invmov_id"] = $invmov->id;
                                                $invmovdet = InvMovDet::create($array_invmovdet);

                                                //ESTO ES PARA EL MODULO DE PRODUCCION
                                                //SI EL CAMPO notaventadetalle->requiere_fabricacion=1 ENTONCES DEBE
                                                //CREAR UN REGISTRO EN invmovdetnvdet PARA CONTROLAR EL SALDO DE LO QUE
                                                //INGRESO POR PRODUCCION Y LO QUE FUE DEVUELTO POR SOLICITUD DE DESPACHO
                                                if($despachosoldet->notaventadetalle->requiere_fabricacion == 1){
                                                    $array_invmovdetnvdet = array();
                                                    $array_invmovdetnvdet["invmovdet_id"] = $invmovdet->id;
                                                    $array_invmovdetnvdet["notaventadetalle_id"] = $despachosoldet->notaventadetalle->id;
                                                    InvMovDetNVDet::create($array_invmovdetnvdet);
                                                }
                                            }
                                        }
                                    }
                                }
                                $invmov_array = array();
                                $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                                $invmov_array["annomes"] = $aux_respuesta["annomes"];
                                $invmov_array["desc"] = "Entrada a Bodega NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                                $invmov_array["obs"] = "Entrada a Bodega NV:" . $despachosol->notaventa_id . " SD:" . $request->id;
                                $invmov_array["invmovmodulo_id"] = $invmodulo[0]->id; //Modulo Orden Despacho
                                $invmov_array["idmovmod"] = $request->id;
                                $invmov_array["invmovtipo_id"] = 1;
                                $invmov_array["sucursal_id"] = $despachosol->notaventa->sucursal_id;
                                $invmov_array["usuario_id"] = auth()->id();
                                
                                $invmov = InvMov::create($invmov_array);
                                array_push($arrayinvmov_id, $invmov->id);
                                /* Espejo del acumulador de la salida: este recorrido vuelve a
                                   pasar por todos los items desde cero. */
                                $aux_loteSaldoIdaEnt = [];
                                foreach ($despachosol->despachosoldets as $despachosoldet) {
                                    //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                    if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                                        foreach ($despachosoldet->despachosoldet_invbodegaproductos as $oddetbodprod) {
                                            $aux_cant = $oddetbodprod->cant * -1;
                                            $aux_restoSinLote = null; // sobrante de esta bodega que no viene de un lote
                                            if($aux_cant > 0){
                                                $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id;
                                                foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                                    //BUSCAR BODEGA PICKING CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                                    if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                                        $aux_bodega_idPicking = $invmovmodulobodent->id;
                                                    }
                                                }
                                                $invbodegaproducto = InvBodegaProducto::updateOrCreate(
                                                    ['producto_id' => $oddetbodprod->invbodegaproducto->producto_id,'invbodega_id' => $aux_bodega_idPicking],
                                                    [
                                                        'producto_id' => $oddetbodprod->invbodegaproducto->producto_id,
                                                        'invbodega_id' => $aux_bodega_idPicking
                                                    ]
                                                );

                                                // Trazabilidad de lote: mismo criterio que en la salida — un movimiento
                                                // de entrada por cada lote asignado, enlazado via InvMovDetOpDetRegProd.
                                                $lotesAsignados = $despachosoldet->notaventadetalle->requiere_fabricacion == 1
                                                    ? DespachoSolDet_OpDetRegProd::where('despachosoldet_id', $despachosoldet->id)
                                                        ->whereNotNull('opdetregprod_id')   // la fila "sin lote" no se mueve por lote
                                                        ->get()
                                                    : collect();

                                                if ($lotesAsignados->isNotEmpty()) {
                                                    /* Espejo del reparto de la salida: cada bodega
                                                       aporta lo suyo a picking, sin repetir un lote
                                                       que ya aporto otra bodega del mismo item. */
                                                    $aux_pendBodega = $aux_cant;
                                                    $aux_signoBod   = $oddetbodprod->cant < 0 ? -1 : 1;
                                                    foreach ($lotesAsignados as $loteAsig) {
                                                        if ($aux_pendBodega <= 0.01) {
                                                            break;
                                                        }
                                                        $aux_clvLote = $despachosoldet->id . '-' . $loteAsig->id;
                                                        if (!isset($aux_loteSaldoIdaEnt[$aux_clvLote])) {
                                                            $aux_loteSaldoIdaEnt[$aux_clvLote] = (float) $loteAsig->cant;
                                                        }
                                                        $cantLote = min($aux_loteSaldoIdaEnt[$aux_clvLote], $aux_pendBodega);
                                                        if ($cantLote <= 0) {
                                                            continue;
                                                        }
                                                        /* Los kilos siguen la proporcion de las unidades */
                                                        $cantkgLote = ((float) $loteAsig->cant) > 0
                                                            ? round(((float) $loteAsig->cantkg) * $cantLote / ((float) $loteAsig->cant), 2)
                                                            : (float) $loteAsig->cantkg;
                                                        $aux_loteSaldoIdaEnt[$aux_clvLote] -= $cantLote;
                                                        $aux_pendBodega                    -= $cantLote;
                                                        $array_invmovdet = [
                                                            "invbodegaproducto_id" => $invbodegaproducto->id,
                                                            "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                                            "invbodega_id"         => $aux_bodega_idPicking,
                                                            "sucursal_id"          => $invbodegaproducto->invbodega->sucursal_id,
                                                            "unidadmedida_id"      => $despachosoldet->notaventadetalle->unidadmedida_id,
                                                            "invmovtipo_id"        => 1,
                                                            "cant"                 => $cantLote,
                                                            "cantgrupo"            => $cantLote,
                                                            "cantxgrupo"           => 1,
                                                            "peso"                 => $despachosoldet->notaventadetalle->producto->peso,
                                                            "cantkg"               => $cantkgLote,
                                                            "invmov_id"            => $invmov->id,
                                                        ];
                                                        $invmovdetLote = InvMovDet::create($array_invmovdet);
                                                        InvMovDetOpDetRegProd::create([
                                                            'invmovdet_id'    => $invmovdetLote->id,
                                                            'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                                        ]);
                                                        InvMovDetNVDet::create([
                                                            'invmovdet_id'        => $invmovdetLote->id,
                                                            'notaventadetalle_id' => $despachosoldet->notaventadetalle->id,
                                                        ]);
                                                        InvMovDet_BodSolDesp::create([
                                                            'invmovdet_id'                        => $invmovdetLote->id,
                                                            'despachosoldet_invbodegaproducto_id' => $oddetbodprod->id,
                                                        ]);
                                                    }
                                                    /* El sobrante sin lote tambien tiene que entrar a
                                                       picking: si solo entraran los lotes, picking
                                                       quedaria corto y el despacho no cuadraria. */
                                                    if ($aux_pendBodega <= 0.01) {
                                                        continue;
                                                    }
                                                    $aux_restoSinLote = round($aux_pendBodega * $aux_signoBod, 2);
                                                }

                                                $array_invmovdet = $oddetbodprod->attributesToArray();
                                                /* Si hubo lotes, el agregado mueve solo el sobrante. Se
                                                   deja con el signo de la bodega: una linea mas abajo
                                                   lo invierte para la entrada. */
                                                if ($aux_restoSinLote !== null) {
                                                    $array_invmovdet["cant"] = $aux_restoSinLote;
                                                }
                                                $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto->id;
                                                $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                                                $array_invmovdet["invbodega_id"] = $aux_bodega_idPicking;
                                                $array_invmovdet["sucursal_id"] = $invbodegaproducto->invbodega->sucursal_id;
                                                $array_invmovdet["unidadmedida_id"] = $despachosoldet->notaventadetalle->unidadmedida_id;
                                                $array_invmovdet["invmovtipo_id"] = 1;
                                                $array_invmovdet["cant"] = $array_invmovdet["cant"] * -1;
                                                $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                                                $array_invmovdet["cantxgrupo"] = 1;
                                                $array_invmovdet["peso"] = $despachosoldet->notaventadetalle->producto->peso;
                                                $array_invmovdet["cantkg"] = ($despachosoldet->notaventadetalle->totalkilos / $despachosoldet->notaventadetalle->cant) * $array_invmovdet["cant"];
                                                $array_invmovdet["invmov_id"] = $invmov->id;
                                                $invmovdet = InvMovDet::create($array_invmovdet);
                                                $invmovdet_bodsoldesp = InvMovDet_BodSolDesp::create([
                                                    'invmovdet_id' => $invmovdet->id,
                                                    'despachosoldet_invbodegaproducto_id' => $oddetbodprod->id
                                                    ]);
                                            }
                                        }
                                    }
                                }
                                //$despachosol->invmovs()->sync($arrayinvmov_id);
                                $despachosol_invmov = DespachoSol_InvMov::create([
                                        'despachosol_id' => $despachosol->id,
                                        'invmov_id' => $arrayinvmov_id[0]
                                    ]);
                                $despachosol_invmov = DespachoSol_InvMov::create(
                                    [
                                        'despachosol_id' => $despachosol->id,
                                        'invmov_id' => $arrayinvmov_id[1]
                                    ]);
                                $aux_usuariodestino_id = NULL;
                                if($despachosol->notaventa->vendedor->persona->usuario){
                                    $aux_usuariodestino_id = $despachosol->notaventa->vendedor->persona->usuario->id;
                                }

                                $aux_rut = number_format( substr ( $despachosol->notaventa->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $despachosol->notaventa->cliente->rut, strlen($despachosol->notaventa->cliente->rut) -1 , 1 );
                                $aux_telefono = $despachosol->notaventa->cliente->telefono;
                                $aux_razonSocial = $despachosol->notaventa->cliente->razonsocial;
                                $aux_direccion = $despachosol->notaventa->cliente->direccion;
                                $aux_contactonombre = $despachosol->notaventa->cliente->contactonombre;
                                $aux_comunaNombre = $despachosol->notaventa->cliente->comuna->nombre;
                                $aux_sucursalNombre = $despachosol->notaventa->sucursal->nombre;
                                $aux_despachosol_id = str_pad($despachosol->id, 10, "0", STR_PAD_LEFT);
                                $datehoy = date('d/m/Y h:i:s A');
                                $dateSolDesp = date('d/m/Y H:i:s', strtotime($despachosol->fechahora));
                                $fecha_objeto = date_create_from_format('Y-m-d', $despachosol->fechaestdesp);
                                $aux_fechaestdesp = $fecha_objeto->format('d/m/Y'); // Formato d-m-Y
                                $aux_tipoentrega = $despachosol->notaventa->tipoentrega->nombre;
                                $aux_comunaentrega = $despachosol->comunaentrega->nombre;
                                $aux_tipoguiadesp = "";
                                if($despachosol->tipoguiadesp == "1"){
                                    $aux_tipoguiadesp = "Precio";
                                }
                                if($despachosol->tipoguiadesp == "6"){
                                    $aux_tipoguiadesp = "Traslado";
                                }
                                if($despachosol->tipoguiadesp == "20"){
                                    $aux_tipoguiadesp = "Traslado + Precio";
                                }
                                if($despachosol->tipoguiadesp == "30"){
                                    $aux_tipoguiadesp = "Traslado";
                                }
                    
                                
                                
                                $aux_vendedorNombre = $despachosol->notaventa->vendedor->persona->nombre . " " . $despachosol->notaventa->vendedor->persona->apellido;
                                $aux_notaventa_id = str_pad($despachosol->notaventa_id, 10, "0", STR_PAD_LEFT);
                                $aux_cotizacion_id = str_pad($despachosol->notaventa->cotizacion_id, 10, "0", STR_PAD_LEFT);
                                $aux_oc_id = $despachosol->notaventa->oc_id;
                                $aux_logo = asset("assets/lte/dist/img/LOGO-PLASTISERVI.png");
                                $aux_despSoldet = 
                                "
                                <br>
                                <span class='h3'>PASO PREVIO A PREPARACION DE DESPACHO</span>
                                <br>
                                <div id='page_pdf'>
                                    <table id='factura_head'>
                                        <tr>
                                            <td class='logo_factura'>
                                                <div>
                                                    <img src='$aux_logo' style='max-width:100%;width:auto;height:auto;'>
                                                </div>
                                            </td>
                                            <td class='info_empresa'>
                                            </td>
                                            <td class='info_factura'>
                                                <div>
                                                    <span class='h3'>Solicitud Despacho / $aux_sucursalNombre</span>
                                                    <p><strong>Solicitud de Despacho Nro:</strong>$aux_despachosol_id</p>
                                                    <p><strong>Fecha:</strong> $dateSolDesp</p>
                                                    <p><strong>Vendedor:</strong> $aux_vendedorNombre</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                    <div style='width:100% !important;'>
                                        <span class='h3'>Cliente</span>
                                        <table class='info_cliente'>
                                            <tr>
                                                <td><label><strong>Rut:</strong></label></td><td><p id='rutform' name='rutform'><p>$aux_rut</p></td>
                                                <td><label><strong>Teléfono:</strong></label></td><td><p>$aux_telefono</p></td>
                                            </tr>
                                            <tr>
                                                <td><label><strong>Nombre:</strong></label></td><td><p>$aux_razonSocial</p></td>
                                                <td><label><strong>Dirección:</strong></label></td><td><p>$aux_direccion</p></td>
                                            </tr>
                                            <tr>
                                                <td><label><strong>Contacto:</strong></label></td><td><p>$aux_contactonombre</p></td>
                                                <td><label><strong>Comuna:</strong></label></td><td>$aux_comunaNombre<p></p></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <table id='factura_detalle'>
                                        <thead>
                                            <tr>
                                                <th width='50px' style='text-align: center;'>Cod</th>
                                                <th width='300px' style='text-align: left;'>Descripción</th>
                                                <th width='50px' style='text-align: center;'>UN</th>
                                                <th width='50px' style='text-align: center;' title='Cant. Nota de Venta: $aux_notaventa_id'>Cant NV</th>
                                                <!--<th width='50px' style='text-align: center;' title='Cant. Solicitud Despacho Previo'>Prev</th>-->
                                                <th width='50px' style='text-align: center;' title='Cant. Solicitud Despacho: $aux_despachosol_id'>SolDesp</th>
                                                <th width='50px' style='text-align: center;' title='Picking'>Picking</th>
                                            </tr>
                                        </thead>
                                        <tbody id='detalle_productos'>";

                                        foreach ($despachosol->despachosoldets as $despachosoldet) {
                                            /*************************/
                                            //SUMA TOTAL SOLICITADO
                                            /*************************/
                                            /*
                                            $sql = "SELECT cantsoldesp
                                                    FROM vista_sumsoldespdet
                                                    WHERE notaventadetalle_id=$despachosoldet->notaventadetalle_id";
                                            $datasuma = DB::select($sql);
                                            if(empty($datasuma)){
                                                $sumacantsoldesp= 0;
                                            }else{
                                                $sumacantsoldesp= $datasuma[0]->cantsoldesp;
                                            }
                                            */
                                            $aux_producto_id = $despachosoldet->notaventadetalle->producto_id;
                                            $aux_producto_nombre = $despachosoldet->notaventadetalle->producto->glosa;
                                            $aux_cantNV = number_format($despachosoldet->notaventadetalle->cant, 0, ",", ".");
                                            $aux_cantSD = number_format($despachosoldet->cantsoldesp, 0, ",", ".");
                                            $aux_unimed = $despachosoldet->notaventadetalle->unidadmedida->nombre;
                                            $aux_picking = 0;
                                            //PARA PROCESAR SOLO PRODUCTOS QUE MANEJAN INVENTARIO Y QUE MUEVEN LOS ARCHIVOS DE BODEGA
                                            if($despachosoldet->notaventadetalle->producto->tipoprod == 0){
                                                $aux_picking = $despachosoldet->despachosoldet_invbodegaproducto->cant * -1;
                                            }
                                            
                                            /*
                                            $aux_cantSolPrev = $sumacantsoldesp - $aux_cantSD;
                                            $aux_saldoNV = $aux_cantNV - $sumacantsoldesp;
                                            */
                                            $aux_despSoldet .=
                                                "<tr class='headt' style='height:150%;'>
                                                    <td style='text-align: center;'>$aux_producto_id</td>
                                                    <td class='textleft'>$aux_producto_nombre</td>
                                                    <td style='text-align: center;'>$aux_unimed</td>
                                                    <td style='text-align: center;'>$aux_cantNV</td>
                                                    <td style='text-align: center;'>$aux_cantSD</td>
                                                    <td style='text-align: center;'>$aux_picking</td>
                                                </tr>";
                                        }
                                        $aux_obs = "";
                                        if (!is_null($despachosol->observacion)){
                                            $aux_obs = $despachosol->observacion;
                                        }
                                        $aux_despSoldet .=
                                        "</tbody>
                                    </table>
                                    <div class='round2'>
                                        <p class='nota'><strong> <H3>Observaciones: $aux_obs</H3></strong></p>
                                    </div>
                                    <br>
                                    <div style='width:40% !important;'>
                                        <span class='h3'>Informacion</span>
                                        <table id='info_factura'>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%' title='Fecha Estimada de despacho'><span><strong>Fecha EstDesp: </strong></span></td>
                                                <td class='textleft' width='50%' title='Fecha Estimada de despacho'><strong><span>$aux_fechaestdesp</span></strong></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%' title='Tipo de entrega'><span><strong>Tipo entrega: </strong></span></td>
                                                <td class='textleft' width='50%' title='Tipo de entrega'><span>$aux_tipoentrega</span></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%' title='Comuna de entrega'><span><strong>Comuna entrega: </strong></span></td>
                                                <td class='textleft' width='50%' title='Comuna de entrega'><span>$aux_comunaentrega</span></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%' title='Tipo de Guia despacho'><span><strong>Tipo GuiaDesp: </strong></span></td>
                                                <td class='textleft' width='50%' title='Tipo de Guia despacho'><span>$aux_tipoguiadesp</span></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%'><span><strong>Orden de Compra: </strong></span></td>
                                                <td class='textleft' width='50%'><span>$aux_oc_id</span></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%'><span><strong>Cotizacion Nro: </strong></span></td>
                                                <td class='textleft' width='50%'><span>$aux_cotizacion_id</span></td>
                                            </tr>
                                            <tr>
                                                <td colspan='7' class='textleft' width='40%'><span><strong>Nota de Venta Nro: </strong></span></td>
                                                <td class='textleft' width='50%'><span>$aux_notaventa_id</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>";

                            
                                //dd($aux_despSoldet);

                                Event(new Notificacion( //ENVIO ARRAY CON LOS DATOS PARA CREAR LA NOTIFICACION
                                    [
                                        'usuarioorigen_id' => auth()->id(),
                                        'usuariodestino_id' => $aux_usuariodestino_id,
                                        'vendedor_id' => $despachosol->notaventa->vendedor_id,
                                        'status' => 1,
                                        'nombretabla' => 'despachosol',
                                        'mensaje' => 'Nueva Solicitud Despacho Nro:'.$despachosol->id,
                                        'rutadestino' => 'notaventaconsulta',
                                        'tabla_id' => $despachosol->id,
                                        'accion' => 'Nueva Solicitud Despacho',
                                        'mensajetitle' => 'OD:'.$despachosol->id.' NV:'.$despachosol->notaventa_id,
                                        'icono' => 'fa fa-fw fa-male text-primary',
                                        'detalle' => $aux_despSoldet
                                    ]
                                ));

                            }
                            $bitacora = new Bitacora();
                            $bitacora->empresa_id = 1;
                            $bitacora->menu_id = 62;
                            $bitacora->usuario_id = auth()->id();
                            $bitacora->codmov = "ED";
                            $bitacora->desc = "Enviar a Preparacion Orden Despacho - Solicitud Despacho ID: " . $despachosol->id;
                            $bitacora->nombretabla = 'despachosol';
                            $bitacora->tabla_id = $despachosol->id;
                            $bitacora->ip = getRealIP();
                            $bitacora->save();

                            $despachosol->aprorddesp = 1;
                            $despachosol->aprorddespfh = date("Y-m-d H:i:s");
                            $despachosol->save();
                            /* if ($despachosol->save()) {
                                return response()->json([
                                    'mensaje' => 'ok',
                                    'id' => $request->id,
                                    'nfila' => $request->nfila,
                                ]);
                            } else {
                                return response()->json(['mensaje' => 'ng']);
                            } */
                            DB::commit();
                            return response()->json([
                                    'mensaje' => 'ok',
                                    'id' => $request->id,
                                    'nfila' => $request->nfila,
                            ]);
                        } catch (\Exception $e) {
                            DB::rollBack();
                            //return response()->json(['mensaje' => 'ng']);
                            return response()->json([
                                'id' => 0,
                                'error' => $e->getMessage(),
                                'tipo_alert' => "error",
                                'mensaje' => 'Ocurrio un error al intentar guardar la informacion.'
                            ]);
                        }
                    }else{
                        return response()->json([
                            'mensaje' => 'MensajePersonalizado',
                            'menper' => "Producto sin Stock,  ID: " . $aux_respuesta["producto_id"] . ", Nombre: " . $aux_respuesta["producto_nombre"] . ", Stock: " . $aux_respuesta["stock"]
                        ]);
                    }
                }else{
                    $sql = "SELECT despachoord.*
                        FROM despachosol INNER JOIN despachoord
                        ON despachosol.id=despachoord.despachosol_id
                        WHERE despachosol.id = $request->id
                        AND despachoord.id NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at))
                        AND isnull(despachosol.deleted_at)
                        AND ISNULL(despachoord.deleted_at);";
                    $despachoords = DB::select($sql);
                    $arraydespachoord_id = [];
                    $arraydteguiadespnrodoc = [];
                    foreach ($despachoords as $despachoord) {
                        $arraydespachoord_id[] = $despachoord->id;
                        if($despachoord->guiadespacho != "" and $despachoord->guiadespacho != null){
                            $arraydteguiadespnrodoc[] = $despachoord->guiadespacho;
                        }
                    }
                    return response()->json([
                        'id' => 0,
                        'mensaje' => 'Registro tiene Ordenes de despacho activas: ' . implode(",", $arraydespachoord_id) . ($arraydteguiadespnrodoc ? " Guia despacho: "  . implode(",", $arraydteguiadespnrodoc) : "") . ". Previamente deben ser anuladas." ,
                        'tipo_alert' => 'error'
                    ]);
                }
            }else{
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'Registro fue anulado previamente.',
                    'tipo_alert' => 'error'
                ]);
            }
        } else {
            abort(404);
        }

/*
        if ($request->ajax()) {
            $despachosol = DespachoSol::findOrFail($request->id);
            //VALIDAR SI LA SOLICITUD DE DESPACHO YA FUE ASIGNADA A UNA ORDEN DE DESPACHO Y QUE NO ESTE ANULADA
            $sql = "SELECT COUNT(*) AS cont
                FROM despachosol INNER JOIN despachoord
                ON despachosol.id=despachoord.despachosol_id
                WHERE despachosol.id = $request->id
                AND despachoord.id NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at))
                AND isnull(despachosol.deleted_at)
                AND ISNULL(despachoord.deleted_at)";
            $cont = DB::select($sql);
            //if($despachosol->despachoords->count() == 0){
            if($cont[0]->cont == 0){
                $despachosol->aprorddesp = 1;
                $despachosol->aprorddespfh = date("Y-m-d H:i:s");;
                if ($despachosol->save()) {
                    return response()->json(['mensaje' => 'ok']);
                } else {
                    return response()->json(['mensaje' => 'ng']);
                }
            }else{
                return response()->json(['mensaje' => 'hijo']);
            }
        } else {
            abort(404);
        }
        */
    }


    public function exportPdf($id,$stareport = '1')
    {
        if(can('ver-pdf-solicitud-despacho',false)){
            $despachosol = DespachoSol::findOrFail($id);
            $despachosoldets = $despachosol->despachosoldets()->get();
            $empresa = Empresa::orderBy('id')->get();
            $rut = number_format( substr ( $despachosol->notaventa->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $despachosol->notaventa->cliente->rut, strlen($despachosol->notaventa->cliente->rut) -1 , 1 );
            $aux_staacutec = false;
            foreach ($despachosol->despachosoldets as $detalle) {
                if(isset($detalle->notaventadetalle->producto->acuerdotecnico)){
                    $aux_staacutec = true;
                    break;
                }
            }
            $aux_monedaLocal = true;
            $aux_modena_nombre = "";
            $aux_modena_desc = "";
            $aux_modena_simb = "";
            if($empresa[0]['moneda_id'] != $despachosol->notaventa->moneda_id){
                $aux_monedaLocal = false;
                $aux_modena_nombre = $despachosol->notaventa->moneda->nombre;
                $aux_modena_desc = $despachosol->notaventa->moneda->desc;
                $aux_modena_simb = $despachosol->notaventa->moneda->simbolo;
            }
            $datosArray = [
                "monedaLocal" => $aux_monedaLocal,
                "modena_nombre" => $aux_modena_nombre,
                "modena_desc" => $aux_modena_desc,
                "modena_simb" => $aux_modena_simb
            ];    

            if($stareport == '1'){
                /* if(env('APP_DEBUG')){
                    if($aux_staacutec == false){
                        return view('despachosol.reporte', compact('despachosol','despachosoldets','empresa','datosArray'));
                    }else{
                        return view('despachosol.reporteat', compact('despachosol','despachosoldets','empresa','datosArray'));
                    }
                } */
                if($aux_staacutec == false){
                    $pdf = PDF::loadView('despachosol.reporte', compact('despachosol','despachosoldets','empresa','datosArray'));
                }else{
                    $pdf = PDF::loadView('despachosol.reporteat', compact('despachosol','despachosoldets','empresa','datosArray'));
                }
                //return $pdf->download('cotizacion.pdf');
                return $pdf->stream(str_pad($despachosol->notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $despachosol->notaventa->cliente->razonsocial . '.pdf');
            }else{
                if($stareport == '2'){
                    if($aux_staacutec == false){
                        return view('despachosol.listado1', compact('despachosol','despachosoldets','empresa','datosArray'));        
                        $pdf = PDF::loadView('despachosol.listado1', compact('despachosol','despachosoldets','empresa','datosArray'));
                        //return $pdf->download('cotizacion.pdf');
                        return $pdf->stream(str_pad($despachosol->notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $despachosol->notaventa->cliente->razonsocial . '.pdf');    
                    }       
                }
            }
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
    }

    public function vistaprevODPdf($id,$stareport = '1')
    {
        if(can('ver-pdf-vista-previa-orden-despacho',false)){
            $despachosol = DespachoSol::findOrFail($id);
            $despachosoldets = $despachosol->despachosoldets()->get();
            $empresa = Empresa::orderBy('id')->get();
            $rut = number_format( substr ( $despachosol->notaventa->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $despachosol->notaventa->cliente->rut, strlen($despachosol->notaventa->cliente->rut) -1 , 1 );
            if($stareport == '1'){
                if(env('APP_DEBUG')){
                    return view('despachosol.vistaprevod', compact('despachosol','despachosoldets','empresa'));
                }
                $pdf = PDF::loadView('despachosol.vistaprevod', compact('despachosol','despachosoldets','empresa'));
                //return $pdf->download('cotizacion.pdf');
                return $pdf->stream(str_pad($despachosol->notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $despachosol->notaventa->cliente->razonsocial . '.pdf');
            }else{
                if($stareport == '2'){
                    return view('despachosol.listado1', compact('despachosol','despachosoldets','empresa'));        
                    $pdf = PDF::loadView('despachosol.listado1', compact('despachosol','despachosoldets','empresa'));
                    //return $pdf->download('cotizacion.pdf');
                    return $pdf->stream(str_pad($despachosol->notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $despachosol->notaventa->cliente->razonsocial . '.pdf');
                }
            }    
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
    }


    //Reporte previo a la solicitud de Despacho, para saber como esta la nota de venta
    public function pdfSolDespPrev($id,$stareport = '1')
    {
        if(can('ver-pdf-vista-previa-solicitud-despacho',false)){
            $notaventa = NotaVenta::findOrFail($id);
            $notaventaDetalles = $notaventa->notaventadetalles()->get();
            $empresa = Empresa::orderBy('id')->get();
            $rut = number_format( substr ( $notaventa->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $notaventa->cliente->rut, strlen($notaventa->cliente->rut) -1 , 1 );
            //dd($empresa[0]['iva']);
            if(env('APP_DEBUG')){
                return view('despachosol.reportesolprev', compact('notaventa','notaventaDetalles','empresa'));
            }
            $aux_staacutec = false;
            foreach ($notaventa->notaventadetalles as $detalle) {
                if(isset($detalle->cotizaciondetalle->acuerdotecnicotemp) or isset($detalle->producto->acuerdotecnico)){
                    $aux_staacutec = true;
                    break;
                }
            }
            if($aux_staacutec){
                $pdf = PDF::loadView('despachosol.reportesolprev', compact('notaventa','notaventaDetalles','empresa'));
            }else{
                $pdf = PDF::loadView('despachosol.reportesolprevsinesp', compact('notaventa','notaventaDetalles','empresa'));
            }

            //return $pdf->download('cotizacion.pdf');
            return $pdf->stream(str_pad($notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $notaventa->cliente->razonsocial . '.pdf');
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }

    }

    public function pdfpendientesoldesp()
    {
        $request = new Request();
        $request->fechad = $_GET["fechad"];
        $request->fechah = $_GET["fechah"];
        $request->fechaestdesp = $_GET["fechaestdesp"];
        $request->rut = $_GET["rut"];
        $request->vendedor_id = $_GET["vendedor_id"];
        $request->oc_id = $_GET["oc_id"];
        $request->giro_id = $_GET["giro_id"];
        $request->areaproduccion_id = $_GET["areaproduccion_id"];
        $request->tipoentrega_id = $_GET["tipoentrega_id"];
        $request->notaventa_id = $_GET["notaventa_id"];
        $request->aprobstatus = $_GET["aprobstatus"];
        $request->comuna_id = $_GET["comuna_id"];
        $request->id = $_GET["id"];
        $request->producto_id = $_GET["producto_id"];
        $request->filtro = $_GET["filtro"];
        $request->aux_titulo = $_GET["aux_titulo"];
        $request->orden = $_GET["orden"];

        $request->sucursal_id = $_GET["sucursal_id"];
        $request->sololectura = $_GET["sololectura"];
        $request->solenvord = $_GET["solenvord"];

        if(isset($_GET["statusBloqueo"])){
            $request->statusBloqueo = $_GET["statusBloqueo"];
        }
        //$datas = consultasoldesp($request);
        $datas = DespachoSol::consultasoldesp($request);

        $aux_fdesde= $request->fechad;
        if(empty($request->fechad)){
            $aux_fdesde= '  /  /    ';
        }
        $aux_fhasta= $request->fechah;

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());
        $nombreAreaproduccion = "Todos";
        if($request->areaproduccion_id){
            $areaProduccion = AreaProduccion::findOrFail($request->areaproduccion_id);
            $nombreAreaproduccion=$areaProduccion->nombre;
        }
        $nombreGiro = "Todos";
        if($request->giro_id){
            $giro = Giro::findOrFail($request->giro_id);
            $nombreGiro=$giro->nombre;
        }

        $request->nombreVendedor = "Todos";
        if($request->vendedor_id){
            $vendedor = Vendedor::whereIn('vendedor.id', explode (",",$request->vendedor_id))
                        ->join('persona', 'vendedor.persona_id', '=', 'persona.id')
                        ->select([
                            'persona.nombre'
                        ])
                        ->pluck('persona.nombre')->toArray();
            //implode(",", $vendedor);
            $request->nombreVendedor = implode(",", $vendedor);
            //$request->nombreVendedor = $vendedor->persona->nombre;
        }

        //return armarReportehtml($request);
        if($datas){
                if(env('APP_DEBUG')){
                    return view('despachoord.listadosolpend', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request'));
                }
                $pdf = PDF::loadView('despachoord.listadosolpend', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request')); //->setPaper('a4', 'landscape');
                return $pdf->stream("soldespend.pdf");
        }else{
            dd('Ningún dato disponible en esta consulta.');
        } 
    }

    public function pdfnotaventapendiente()
    {
        $request = new Request();
        $request->fechad = $_GET["fechad"];
        $request->fechah = $_GET["fechah"];
        $request->rut = $_GET["rut"];
        $request->vendedor_id = $_GET["vendedor_id"];
        $request->oc_id = $_GET["oc_id"];
        $request->giro_id = $_GET["giro_id"];
        $request->areaproduccion_id = $_GET["areaproduccion_id"];
        $request->tipoentrega_id = $_GET["tipoentrega_id"];
        $request->notaventa_id = $_GET["notaventa_id"];
        $request->aprobstatus = $_GET["aprobstatus"];
        $request->comuna_id = $_GET["comuna_id"];
        $request->plazoentrega = $_GET["plazoentrega"];
        $request->filtro = $_GET["filtro"];
        $request->aux_titulo = $_GET["aux_titulo"];
        $request->numrep = $_GET["numrep"];
        $request->aux_sql = $_GET["aux_sql"];
        $request->aux_orden = $_GET["aux_orden"];
        $request->producto_id = $_GET["producto_id"];
        if(isset($_GET["statusBloqueo"])){
            $request->statusBloqueo = $_GET["statusBloqueo"];
        }
        if(isset($_GET["sucursal_id"])){
            $request->sucursal_id = $_GET["sucursal_id"];
        }

        if(isset($_GET["FlagStock"])){
            $request->FlagStock = $_GET["FlagStock"];
        }
        //dd($request);


        $datas = consulta($request,$request->aux_sql,$request->aux_orden);
        //dd($datas);
        $aux_fdesde= $request->fechad;
        if(empty($request->fechad)){
            $aux_fdesde= '  /  /    ';
        }
        $aux_fhasta= $request->fechah;

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());
        $nombreAreaproduccion = "Todos";
        if($request->areaproduccion_id){
            $areaProduccion = AreaProduccion::findOrFail($request->areaproduccion_id);
            $nombreAreaproduccion=$areaProduccion->nombre;
        }
        $nombreGiro = "Todos";
        if($request->giro_id){
            $giro = Giro::findOrFail($request->giro_id);
            $nombreGiro=$giro->nombre;
        }

        //return armarReportehtml($request);
        if($datas){
            //return view('despachosol.reportenotaventapendiente', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request'));
            if($request->numrep == 1){
                $pdf = PDF::loadView('despachosol.reportenotaventapendiente', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request')); //->setPaper('a4', 'landscape');
                return $pdf->stream("reportenotaventapendiente.pdf");
            }
            if($request->numrep == 2){
                $pdf = PDF::loadView('despachosol.reportependientexclientenv', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request')); //->setPaper('a4', 'landscape');
                return $pdf->stream("soldespend.pdf");
            }
            if($request->numrep == 3){
                $pdf = PDF::loadView('despachosol.reportependientexproductonv', compact('datas','empresa','usuario','aux_fdesde','aux_fhasta','nombreAreaproduccion','nombreGiro','request')); //->setPaper('a4', 'landscape');
                return $pdf->stream("reportependientexproductonv.pdf");
            }

        }else{
            dd('Ningún dato disponible en esta consulta.');
        } 
    }

    public function totalizarindex(){
        $respuesta = array();
        //$datas = consultaindex();
        $datas = DespachoSol::consultaindex();
        $aux_totalkg = 0;
        //$aux_totaldinero = 0;
        foreach ($datas as $data) {
            $aux_totalkg += $data->aux_totalkg;
            //$aux_totaldinero += $data->subtotal;
        }
        $respuesta['aux_totalkg'] = $aux_totalkg;
        //$respuesta['aux_totaldinero'] = $aux_totaldinero;
        return $respuesta;
    }

    public function guardarfechaed(Request $request)
    {
        can('guardar-solicitud-despacho');
        //dd($request);
        $despachosol = DespachoSol::findOrFail($request->id);
        if(count($despachosol->notaventa->notaventacerradas) == 0){
            foreach ($despachosol->notaventa->cliente->clientebloqueados as $clientebloqueado) {
                return [
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clientebloqueado->descripcion ,
                    'tipo_alert' => 'error'
                ];
            }
            /*
            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$despachosol->notaventa->cliente_id)->get();
            if(count($clibloq) > 0){
                return [
                    'mensaje'=>'Registro no fue guardado. Condición financiera en revisión: ' . $clibloq[0]->descripcion ,
                    'tipo_alert' => 'error'
                ];
            }
            */
            if($despachosol->updated_at == $request->updated_at){
                $dateInput = explode('/',$request->aux_fechaestdesp);
                $request["fechaestdesp"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];  
                $despachosol->fechaestdesp = $request->fechaestdesp;
                if($despachosol->save()){
                    return response()->json([
                        'error'=>'0',
                        'mensaje'=>'Registro actualizado con exito.',
                        'fechaestdesp' => $despachosol->fechaestdesp,
                        'updated_at' => date('Y-m-d H:i:s', strtotime($despachosol->updated_at)),
                        'tipo_alert' => 'success'
                    ]);
                }else{
                    return response()->json([
                        'error'=>'1',
                        'mensaje'=>'Registro no fue actualizado.',
                        'tipo_alert' => 'error'
                    ]);
                }
            }else{
                return response()->json([
                    'error'=>'1',
                    'mensaje'=>'Registro modificado por otro usuario. Fecha Hora: '.$despachosol->updated_at,
                    'tipo_alert' => 'error'
                ]);
            }
        }else{
            return response()->json([
                'error'=>'1',
                'mensaje'=>'Registro no fue Modificado. La nota de venta fue Cerrada. Observ: ' . $despachosol->notaventa->id,
                'tipo_alert' => 'error'
            ]);
/*
            return redirect('despachosol')->with([
                'mensaje'=>'Registro no fue Modificado. La nota de venta fue Cerrada. Observ: ' . $notaventacerrada[0]->observacion . ' Fecha: ' . date("d/m/Y h:i:s A", strtotime($notaventacerrada[0]->created_at)),
                'tipo_alert' => 'alert-error'
            ]);*/
        }

    }
    public function consultarSolDesp($request){
        //return consultasoldesp($request);
        return DespachoSol::consultasoldesp($request);
    }

    public function validarregmod(Request $request)
    {
        $despachosol = DespachoSol::findOrFail($request->despachosol_id);
        if($despachosol->updated_at != $request->updated_at){
            return [
                'error' => 1,
                'mensaje' => 'Registro modificado por otro usuario. Fecha Hora: '.$despachosol->updated_at,
                'tipo_alert' => 'error'
            ];
        }
        if(isset($despachosol->notaventa->cliente->clientebloqueado)){
            return [
                'error' => 1,
                'mensaje' => 'Condición financiera en revisión: ' . $despachosol->notaventa->cliente->clientebloqueado->descripcion,
                'tipo_alert' => 'error'
            ];
        }
        /* $despachosol->updated_at = date("Y-m-d H:i:s");
        $despachosol->save(); */
        return [
            'error' => 0,
            'mensaje' => 'Procesado con exito.',
            'tipo_alert' => 'success'
        ];
    }

}


function consulta($request,$aux_sql,$orden){
    //dd($request,$aux_sql,$orden);
    //dd($request);
    if($orden==1){
        $aux_orden = "notaventadetalle.notaventa_id desc";
    }else{
        //$aux_orden = "notaventa.cliente_id,notaventa.comunaentrega_id";
        $aux_orden = "cliente.razonsocial,notaventa.comunaentrega_id";
        
    }
    $user = Usuario::findOrFail(auth()->id());
    if(empty($request->vendedor_id)){
        $sql= 'SELECT COUNT(*) AS contador
            FROM vendedor INNER JOIN persona
            ON vendedor.persona_id=persona.id
            INNER JOIN usuario 
            ON persona.usuario_id=usuario.id
            WHERE usuario.id=' . auth()->id();
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $vendedorcond = "notaventa.vendedor_id=" . $vendedor_id ;
            $clientevendedorArray = ClienteVendedor::where('vendedor_id',$vendedor_id)->pluck('cliente_id')->toArray();
            $sucurArray = $user->sucursales->pluck('id')->toArray();
        }else{
            $vendedorcond = " true ";
            $clientevendedorArray = ClienteVendedor::pluck('cliente_id')->toArray();
        }
    }else{
        if(is_array($request->vendedor_id)){
            $aux_vendedorid = implode ( ',' , $request->vendedor_id);
        }else{
            $aux_vendedorid = $request->vendedor_id;
        }
        $vendedorcond = " notaventa.vendedor_id in ($aux_vendedorid) ";

        //$vendedorcond = "notaventa.vendedor_id='$request->vendedor_id'";
    }
    $user = Usuario::findOrFail(auth()->id());
    $sucurArray = $user->sucursales->pluck('id')->toArray();
    $sucurcadena = implode(",", $sucurArray);
    //dd($sucurcadena);


    if(!isset($request->sucursal_id) or empty($request->sucursal_id)){
        $aux_condsucursal_id = " true ";
    }else{
        if(is_array($request->sucursal_id)){
            $aux_sucursal = implode ( ',' , $request->sucursal_id);
        }else{
            $aux_sucursal = $request->sucursal_id;
        }
        $sucurArray = implode ( ',' , $user->sucursales->pluck('id')->toArray());
        $aux_condsucursal_id = " (notaventa.sucursal_id in ($aux_sucursal) and notaventa.sucursal_id in ($sucurArray))";
    }


    if(empty($request->fechad) or empty($request->fechah)){
        $aux_condFecha = " true";
    }else{
        $fecha = date_create_from_format('d/m/Y', $request->fechad);
        $fechad = date_format($fecha, 'Y-m-d')." 00:00:00";
        $fecha = date_create_from_format('d/m/Y', $request->fechah);
        $fechah = date_format($fecha, 'Y-m-d')." 23:59:59";
        $aux_condFecha = "notaventa.fechahora>='$fechad' and notaventa.fechahora<='$fechah'";
    }
    if(empty($request->rut)){
        $aux_condrut = " true";
    }else{
        $aux_condrut = "cliente.rut='$request->rut'";
    }
    if(empty($request->oc_id)){
        $aux_condoc_id = " true";
    }else{
        $aux_condoc_id = "notaventa.oc_id='$request->oc_id'";
    }
    if(empty($request->giro_id)){
        $aux_condgiro_id = " true";
    }else{
        $aux_condgiro_id = "notaventa.giro_id='$request->giro_id'";
    }
    if(empty($request->areaproduccion_id)){
        $aux_condareaproduccion_id = " true";
    }else{
        $aux_condareaproduccion_id = "categoriaprod.areaproduccion_id='$request->areaproduccion_id'";
    }
    if(empty($request->tipoentrega_id)){
        $aux_condtipoentrega_id = " true";
    }else{
        $aux_condtipoentrega_id = "notaventa.tipoentrega_id='$request->tipoentrega_id'";
    }
    if(empty($request->notaventa_id)){
        $aux_condnotaventa_id = " true";
    }else{
        $aux_condnotaventa_id = "notaventa.id='$request->notaventa_id'";
    }

    if(empty($request->aprobstatus)){
        $aux_aprobstatus = " true";
    }else{
        switch ($request->aprobstatus) {
            case 1:
                $aux_aprobstatus = "notaventa.aprobstatus='0'";
                break;
            case 2:
                $aux_aprobstatus = "notaventa.aprobstatus='$request->aprobstatus'";
                break;    
            case 3:
                $aux_aprobstatus = "(notaventa.aprobstatus='1' or notaventa.aprobstatus='3')";
                break;
            case 4:
                $aux_aprobstatus = "notaventa.aprobstatus='$request->aprobstatus'";
                break;
        }
        
    }
/*
    if(empty($request->comuna_id)){
        $aux_condcomuna_id = " true";
    }else{
        $aux_condcomuna_id = "notaventa.comunaentrega_id='$request->comuna_id'";
    }
*/
    if(empty($request->comuna_id)){
        $aux_condcomuna_id = " true ";
    }else{
        if(is_array($request->comuna_id)){
            $aux_comuna = implode ( ',' , $request->comuna_id);
        }else{
            $aux_comuna = $request->comuna_id;
        }
        $aux_condcomuna_id = " notaventa.comunaentrega_id in ($aux_comuna) ";
    }


    if(empty($request->plazoentrega)){
        $aux_condplazoentrega = " true";
    }else{
        $fecha = date_create_from_format('d/m/Y', $request->plazoentrega);
        $fechad = date_format($fecha, 'Y-m-d');
        $aux_condplazoentrega = "notaventa.plazoentrega='$fechad'";
    }
    //dd($aux_condplazoentrega);

    $aux_condproducto_id = " true";
    if(!empty($request->producto_id)){
        /*
        $aux_condproducto_id = str_replace(".","",$request->producto_id);
        $aux_condproducto_id = str_replace("-","",$aux_condproducto_id);
        $aux_condproducto_id = "notaventadetalle.producto_id='$aux_condproducto_id'";
        */

        $aux_codprod = explode(",", $request->producto_id);
        $aux_codprod = implode ( ',' , $aux_codprod);
        $aux_condproducto_id = "notaventadetalle.producto_id in ($aux_codprod)";
    }

    $aux_condmodulo_id = "";
    if(isset($request->modulo_id)){
        $aux_condmodulo_id = " and clientedesbloqueadomodulo.modulo_id = $request->modulo_id";
    }

    $aux_condFlagStock = "";
    if(isset($request->FlagStock)){
        $aux_condFlagStock = $request->FlagStock;
    }


    //$suma = DespachoSol::findOrFail(2)->despachosoldets->where('notaventadetalle_id',1);
    $arraySucFisxUsu = implode(",", sucFisXUsu($user->persona));
    if($aux_sql==1){
        $sql = "SELECT notaventadetalle.notaventa_id as id,notaventa.fechahora,notaventa.cliente_id,notaventa.comuna_id,notaventa.comunaentrega_id,
        notaventa.oc_id,notaventa.anulada,cliente.rut,cliente.razonsocial,notaventa.aprobstatus,visto,notaventa.oc_file,
        comuna.nombre as comunanombre,sucursal.nombre as sucursal_nombre,
        vista_notaventatotales.cant,
        vista_notaventatotales.precioxkilo,
        vista_notaventatotales.totalkilos,
        vista_notaventatotales.subtotal,
        sum(if(areaproduccion.id=1,notaventadetalle.totalkilos,0)) AS pvckg,
        sum(if(areaproduccion.id=2,notaventadetalle.totalkilos,0)) AS cankg,
        sum(if(areaproduccion.id=1,notaventadetalle.subtotal,0)) AS pvcpesos,
        sum(if(areaproduccion.id=2,notaventadetalle.subtotal,0)) AS canpesos,
        sum(notaventadetalle.subtotal) AS totalps,
        (SELECT sum(kgsoldesp) as kgsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventa_id=notaventa.id) as totalkgsoldesp,
        (SELECT sum(subtotalsoldesp) as subtotalsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventa_id=notaventa.id) as totalsubtotalsoldesp,
        notaventa.inidespacho,notaventa.guiasdespacho,notaventa.findespacho,
        tipoentrega.nombre as tipentnombre,tipoentrega.icono,
        (SELECT CONCAT(dte.nrodocto,';',oc_id,';',oc_folder,'/',oc_file,';',dte.id) as nrodocto
            FROM dteoc INNER JOIN dte
            ON dteoc.dte_id = dte.id AND ISNULL(dteoc.deleted_at) AND ISNULL(dte.deleted_at)
            INNER JOIN dteguiadesp
            ON dteoc.dte_id = dteguiadesp.dte_id AND ISNULL(dteguiadesp.deleted_at)
            WHERE dteoc.oc_id = notaventa.oc_id
            AND dteoc.oc_folder = 'notaventa'
            AND isnull(dteguiadesp.notaventa_id)
            AND dte.cliente_id= notaventa.cliente_id
            AND dteguiadesp.dte_id NOT IN (SELECT dteanul.dte_id 
                                    FROM dteanul 
                                    WHERE dteanul.dte_id = dteguiadesp.dte_id 
                                    and ISNULL(dteanul.deleted_at))
            GROUP BY dteoc.oc_id) as dte_nrodocto,
        if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
        '' as rutanuevasoldesp,
        notaventa.aprobfechahora as notaventa_aprobfechahora,
        cliente.limitecredito,
        IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
        IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
        IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
        IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
        clientedesbloqueado.obs as clientedesbloqueado_obs,
        modulo.stamodapl as modulo_stamodapl,clientedesbloqueadomodulo.modulo_id,
        clientedesbloqueadomodulo_orddesp.modulo_id as modulo_id_orddesp,
        IFNULL(clientedesbloqueadopro.obs,'') AS clientedesbloqueadopro_obs,
        GROUP_CONCAT(
            CONCAT_WS('|', notaventadetalle.producto_id, notaventadetalle.cant, notaventadetalle.preciounit, notaventadetalle.subtotal,if(ISNULL(vista_sumsoldespdet.cantsoldesp),0,vista_sumsoldespdet.cantsoldesp), notaventadetalle.requiere_fabricacion, if(ISNULL(acuerdotecnico.id),0,acuerdotecnico.id),notaventadetalle.totalkilos,notaventadetalle.id)
            SEPARATOR ';'
        ) AS nvdetalle,
        ot.id as ot_id,ot.aprobstatus as ot_aprobstatus
        FROM notaventa INNER JOIN notaventadetalle
        ON notaventa.id=notaventadetalle.notaventa_id and 
        if((SELECT cantsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventadetalle_id=notaventadetalle.id
                ) >= notaventadetalle.cant,false,true)
        LEFT JOIN vista_sumsoldespdet
        ON vista_sumsoldespdet.notaventadetalle_id=notaventadetalle.id
        INNER JOIN producto
        ON notaventadetalle.producto_id=producto.id
        INNER JOIN categoriaprod
        ON categoriaprod.id=producto.categoriaprod_id AND ISNULL(categoriaprod.deleted_at)
        INNER JOIN areaproduccion
        ON areaproduccion.id=categoriaprod.areaproduccion_id
        INNER JOIN cliente
        ON cliente.id=notaventa.cliente_id
        INNER JOIN comuna
        ON comuna.id=notaventa.comunaentrega_id
        INNER JOIN tipoentrega
        ON tipoentrega.id=notaventa.tipoentrega_id
        INNER JOIN vista_notaventatotales
        ON notaventa.id=vista_notaventatotales.id
        INNER JOIN sucursal
        ON notaventa.sucursal_id = sucursal.id AND ISNULL(sucursal.deleted_at)
        LEFT JOIN clientebloqueado
        ON notaventa.cliente_id = clientebloqueado.cliente_id and isnull(clientebloqueado.deleted_at)
        LEFT JOIN vista_datacobranza
        ON vista_datacobranza.cliente_id = notaventa.cliente_id
        LEFT JOIN clientedesbloqueado
        ON clientedesbloqueado.cliente_id = notaventa.cliente_id and clientedesbloqueado.notaventa_id = notaventa.id and not isnull(clientedesbloqueado.notaventa_id) and isnull(clientedesbloqueado.deleted_at)
        LEFT JOIN clientedesbloqueadomodulo
        ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id $aux_condmodulo_id
        LEFT JOIN modulo
        ON modulo.id = clientedesbloqueadomodulo.modulo_id
        LEFT JOIN clientedesbloqueadopro
        ON clientedesbloqueadopro.cliente_id = notaventa.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)
        
        LEFT JOIN clientedesbloqueado as clientedesbloqueado_orddesp
        ON clientedesbloqueado_orddesp.cliente_id = notaventa.cliente_id and clientedesbloqueado_orddesp.notaventa_id = notaventa.id and not isnull(clientedesbloqueado_orddesp.notaventa_id) and isnull(clientedesbloqueado_orddesp.deleted_at)
        LEFT JOIN clientedesbloqueadomodulo as clientedesbloqueadomodulo_orddesp
        ON clientedesbloqueadomodulo_orddesp.clientedesbloqueado_id = clientedesbloqueado_orddesp.id and clientedesbloqueadomodulo_orddesp.modulo_id = 7
        LEFT JOIN otnotaventa
        ON otnotaventa.notaventa_id = notaventa.id and otnotaventa.ot_id not in (SELECT otanul.ot_id from otanul WHERE ISNULL(otanul.deleted_at))
        LEFT JOIN ot
        ON ot.id = otnotaventa.ot_id AND ot.id AND ISNULL(ot.deleted_at)
        LEFT JOIN acuerdotecnico
        ON acuerdotecnico.producto_id = notaventadetalle.producto_id
        WHERE
        categoriaprod.id in (SELECT categoriaprodsuc.categoriaprod_id 
            FROM categoriaprodsuc 
            WHERE categoriaprodsuc.categoriaprod_id = categoriaprod.id
            AND categoriaprodsuc.sucursal_id IN ($arraySucFisxUsu))
        and $vendedorcond
        and $aux_condFecha
        and $aux_condrut
        and $aux_condoc_id
        and $aux_condgiro_id
        and $aux_condareaproduccion_id
        and $aux_condtipoentrega_id
        and $aux_condnotaventa_id
        and $aux_aprobstatus
        and $aux_condcomuna_id
        and $aux_condplazoentrega
        and $aux_condproducto_id
        AND $aux_condsucursal_id
        and notaventa.anulada is null
        and notaventa.findespacho is null
        and notaventa.deleted_at is null and notaventadetalle.deleted_at is null
        and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
        AND notaventa.sucursal_id in ($sucurcadena)
        GROUP BY notaventadetalle.notaventa_id,notaventa.fechahora,notaventa.cliente_id,notaventa.comuna_id,notaventa.comunaentrega_id,
        notaventa.oc_id,notaventa.anulada,cliente.rut,cliente.razonsocial,notaventa.aprobstatus,visto,notaventa.oc_file,
        notaventa.inidespacho,notaventa.guiasdespacho,notaventa.findespacho
        ORDER BY $aux_orden;";
    }
    if($aux_sql==2){
        //if(categoriaprod.unidadmedida_id=3,producto.diamextpg,producto.diamextmm) AS diametro,
        $sql = "SELECT notaventadetalle.producto_id,producto.glosa as nombre,
        producto.diametro,sucursal.nombre as sucursal_nombre,
        claseprod.cla_nombre,producto.long,producto.peso,producto.tipounion,
        cant,cantsoldesp,
        totalkilos,
        subtotal,
        kgsoldesp,subtotalsoldesp,
        sum(cant-if(isnull(cantsoldesp),0,cantsoldesp)) as saldocant,
        sum(totalkilos-if(isnull(kgsoldesp),0,kgsoldesp)) as saldokg,
        sum(subtotal-if(isnull(subtotalsoldesp),0,subtotalsoldesp)) as saldoplata,
        (SELECT CONCAT(dte.nrodocto,';',oc_id,';',oc_folder,'/',oc_file,';',dte.id) as nrodocto
            FROM dteoc INNER JOIN dte
            ON dteoc.dte_id = dte.id AND ISNULL(dteoc.deleted_at) AND ISNULL(dte.deleted_at)
            INNER JOIN dteguiadesp
            ON dteoc.dte_id = dteguiadesp.dte_id AND ISNULL(dteguiadesp.deleted_at)
            WHERE dteoc.oc_id = notaventa.oc_id
            AND dteoc.oc_folder = 'notaventa'
            AND isnull(dteguiadesp.notaventa_id)
            AND dte.cliente_id= notaventa.cliente_id
            AND dteguiadesp.dte_id NOT IN (SELECT dteanul.dte_id 
                                    FROM dteanul 
                                    WHERE dteanul.dte_id = dteguiadesp.dte_id 
                                    and ISNULL(dteanul.deleted_at))
            GROUP BY dteoc.oc_id) as dte_nrodocto,
        if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
        '' as rutanuevasoldesp
        FROM notaventadetalle INNER JOIN notaventa
        ON notaventadetalle.notaventa_id=notaventa.id
        INNER JOIN producto
        ON notaventadetalle.producto_id=producto.id
        INNER JOIN claseprod
        ON producto.claseprod_id=claseprod.id
        INNER JOIN categoriaprod
        ON producto.categoriaprod_id=categoriaprod.id
        INNER JOIN cliente
        ON cliente.id=notaventa.cliente_id
        LEFT JOIN vista_sumsoldespdet
        ON vista_sumsoldespdet.notaventadetalle_id=notaventadetalle.id
        INNER JOIN sucursal
        ON notaventa.sucursal_id = sucursal.id AND ISNULL(sucursal.deleted_at)
        LEFT JOIN clientebloqueado
        ON notaventa.cliente_id = clientebloqueado.cliente_id and isnull(clientebloqueado.deleted_at)
        WHERE 
        categoriaprod.id in (SELECT categoriaprodsuc.categoriaprod_id 
            FROM categoriaprodsuc 
            WHERE categoriaprodsuc.categoriaprod_id = categoriaprod.id
            AND categoriaprodsuc.sucursal_id IN (SELECT vista_sucfisxusu.sucursal_id
                    FROM vista_sucfisxusu
                    WHERE vista_sucfisxusu.usuario_id=$user->id))
        and $vendedorcond
        and $aux_condFecha
        and $aux_condrut
        and $aux_condoc_id
        and $aux_condgiro_id
        and $aux_condareaproduccion_id
        and $aux_condtipoentrega_id
        and $aux_condnotaventa_id
        and $aux_aprobstatus
        and $aux_condcomuna_id
        and $aux_condplazoentrega
        and $aux_condproducto_id
        AND $aux_condsucursal_id
        AND isnull(notaventa.findespacho)
        AND isnull(notaventa.anulada)
        AND isnull(notaventa.deleted_at) AND isnull(notaventadetalle.deleted_at)
        and notaventadetalle.notaventa_id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
        AND notaventa.sucursal_id in ($sucurcadena)
        GROUP BY notaventadetalle.producto_id
        ORDER BY producto.glosa,producto.peso;";
    }
    

    if($aux_sql==3){
        $sql = "SELECT notaventadetalle.notaventa_id as id,notaventa.fechahora,notaventa.cliente_id,notaventa.comuna_id,notaventa.comunaentrega_id,
        notaventa.oc_id,notaventa.anulada,cliente.rut,cliente.razonsocial,aprobstatus,visto,oc_file,
        comuna.nombre as comunanombre,
        vista_notaventatotales.cant,
        vista_notaventatotales.precioxkilo,
        sum(vista_notaventatotales.totalkilos) as totalkilos,
        sum(vista_notaventatotales.subtotal) as subtotal,
        sum(if(areaproduccion.id=1,notaventadetalle.totalkilos,0)) AS pvckg,
        sum(if(areaproduccion.id=2,notaventadetalle.totalkilos,0)) AS cankg,
        sum(if(areaproduccion.id=1,notaventadetalle.subtotal,0)) AS pvcpesos,
        sum(if(areaproduccion.id=2,notaventadetalle.subtotal,0)) AS canpesos,
        sum(notaventadetalle.subtotal) AS totalps,
        sum((SELECT sum(kgsoldesp) as kgsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventa_id=notaventa.id)) as totalkgsoldesp,
        sum((SELECT sum(subtotalsoldesp) as subtotalsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventa_id=notaventa.id)) as totalsubtotalsoldesp,
        notaventa.inidespacho,notaventa.guiasdespacho,notaventa.findespacho,
        tipoentrega.nombre as tipentnombre,tipoentrega.icono,
        if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
        '' as rutanuevasoldesp
        FROM notaventa INNER JOIN notaventadetalle
        ON notaventa.id=notaventadetalle.notaventa_id and 
        if((SELECT cantsoldesp
                FROM vista_sumsoldespdet
                WHERE notaventadetalle_id=notaventadetalle.id
                ) >= notaventadetalle.cant,false,true)
        INNER JOIN producto
        ON notaventadetalle.producto_id=producto.id
        INNER JOIN categoriaprod
        ON categoriaprod.id=producto.categoriaprod_id
        INNER JOIN areaproduccion
        ON areaproduccion.id=categoriaprod.areaproduccion_id
        INNER JOIN cliente
        ON cliente.id=notaventa.cliente_id
        INNER JOIN comuna
        ON comuna.id=notaventa.comunaentrega_id
        INNER JOIN tipoentrega
        ON tipoentrega.id=notaventa.tipoentrega_id
        INNER JOIN vista_notaventatotales
        ON notaventa.id=vista_notaventatotales.id
        LEFT JOIN clientebloqueado
        ON notaventa.cliente_id = clientebloqueado.cliente_id and isnull(clientebloqueado.deleted_at)
        WHERE 
        categoriaprod.id in (SELECT categoriaprodsuc.categoriaprod_id 
            FROM categoriaprodsuc 
            WHERE categoriaprodsuc.categoriaprod_id = categoriaprod.id
            AND categoriaprodsuc.sucursal_id IN (SELECT vista_sucfisxusu.sucursal_id
                    FROM vista_sucfisxusu
                    WHERE vista_sucfisxusu.usuario_id=$user->id))
        and $vendedorcond
        and $aux_condFecha
        and $aux_condrut
        and $aux_condoc_id
        and $aux_condgiro_id
        and $aux_condareaproduccion_id
        and $aux_condtipoentrega_id
        and $aux_condnotaventa_id
        and $aux_aprobstatus
        and $aux_condcomuna_id
        and $aux_condplazoentrega
        and $aux_condproducto_id
        and notaventa.anulada is null
        and notaventa.findespacho is null
        and notaventa.deleted_at is null and notaventadetalle.deleted_at is null
        and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
        AND notaventa.sucursal_id in ($sucurcadena)
        GROUP BY notaventa.cliente_id
        ORDER BY $aux_orden;";
        //dd($sql);
    }
    $aux_permCambiarRF = can('cambiar-estatus-requiere-fabricacion-nota-de-venta',false);
    $datas = DB::select($sql);
    if($aux_sql==1){
        $invmovmodulo = InvMovModulo::where("cod","=","SOLDESP")->get();
        $array_bodegasmodulo = $invmovmodulo[0]->invmovmodulobodsals->pluck('id')->toArray();
        $newDatas = [];
        $aux_totalkgPend = 0;
        $aux_totalDineroPend = 0;

        /* Precarga de los productos con sus bodegas. Antes, dentro del bucle se hacia
           un Producto::findOrFail por cada item de cada nota de venta, y al recorrer
           sus invbodegaproductos cada acceso a ->invbodega y a ->invbodega->sucursal
           disparaba otra consulta: 3.354 consultas para 451 notas de venta. Aqui se
           recogen todos los producto_id de una sola pasada y se cargan con sus
           relaciones en una consulta. La logica del bucle no cambia: lee del mapa lo
           que antes pedia a la base de uno en uno. */
        $aux_productoIdsTodos = [];
        foreach ($datas as $aux_data) {
            foreach (explode(';', $aux_data->nvdetalle) as $aux_detalle) {
                $aux_pid = explode('|', $aux_detalle)[0];
                // solo ids numericos: el detalle puede venir vacio o incompleto
                if (is_numeric($aux_pid)) { $aux_productoIdsTodos[(int) $aux_pid] = true; }
            }
        }
        $aux_mapaProductos = Producto::with('invbodegaproductos.invbodega.sucursal')
                                ->whereIn('id', array_keys($aux_productoIdsTodos))
                                ->get()->keyBy('id');

        /* Precarga del DISPONIBLE por bodega-producto (09/12/2026).
           La columna Stock y las banderas mostraban el stock bruto: una bodega con
           15.300 de los que 14.000 estaban reservados aparecia como 15.300 y la nota
           salia en verde "Stock Total" sin tener material. Ahora sale el disponible,
           que para cada item es lo suyo mas lo que no tiene dueno.

           disponibleParaNvdet() sigue siendo la unica definicion del numero: aqui
           solo se le dejan servidas las piezas de una vez, igual que el mapa de
           productos de arriba. Sin esto serian mas de 5.000 consultas; con esto, 5.

           GUARDA: stockreserva y prodreasignacion NO existen en la base de
           produccion. Si faltan, se sigue mostrando el stock bruto -lo de hoy- en
           vez de caerse, porque de esta misma funcion cuelgan tambien
           dteguiadespnv y los PDF de notas pendientes. */
        $aux_dispActivo = class_exists('\App\Models\StockReserva')
                          && \Illuminate\Support\Facades\Schema::hasTable('stockreserva')
                          && \Illuminate\Support\Facades\Schema::hasTable('prodreasignacion');
        if ($aux_dispActivo) {
            $aux_ibpsDisp   = [];
            $aux_nvdetsDisp = [];
            foreach ($aux_mapaProductos as $aux_prodPre) {
                foreach ($aux_prodPre->invbodegaproductos as $aux_bpPre) {
                    if (in_array($aux_bpPre->invbodega_id, $array_bodegasmodulo)) {
                        $aux_ibpsDisp[] = $aux_bpPre->id;
                    }
                }
            }
            foreach ($datas as $aux_dataPre) {
                foreach (explode(';', $aux_dataPre->nvdetalle) as $aux_detPre) {
                    $aux_campos = array_pad(explode('|', $aux_detPre), 9, 0);
                    if (is_numeric($aux_campos[8]) and $aux_campos[8] > 0) {
                        $aux_nvdetsDisp[] = (int) $aux_campos[8];
                    }
                }
            }
            \App\Models\StockReserva::precargarDisponible($aux_ibpsDisp, $aux_nvdetsDisp);
        }

        foreach ($datas as &$data) {
            //dd($data->nvdetalle);
            $aux_totalkgPend += ($data->totalkilos - $data->totalkgsoldesp);
            $aux_totalDineroPend += ($data->subtotal - $data->totalsubtotalsoldesp);
            // Array para almacenar el resultado final
            $detalleArrayFinal = [];
    
            // Dividir el campo detallenv en registros individuales
            $detalleArray = explode(';', $data->nvdetalle);
            //dd($detalleArray);
    
            // Crear un array con todos los producto_id
            $productoIds = array_map(function ($detalle) {
                return explode('|', $detalle)[0]; // Extraemos solo producto_id
            }, $detalleArray);
    
            // Procesar cada registro de detallenv y agregar el nombre del producto
            //dd($detalleArray);
            $aux_statusstock = 0;
            $aux_statusstockReg = 0;
            $aux_ContProdConStock = 0;
            $aux_ContProdSinStock = 0;
            $aux_ContProdStockParcial = 0;
            $aux_ContProd = 0;
            foreach ($detalleArray as $index => $detalle) {
                //$productoarray = Producto::atributosProducto($productoIds[$index]);
                /* Se lee del mapa precargado. Si el id no estuviera, se llama igual a
                   findOrFail, para que lance la misma excepcion que antes. */
                $producto = isset($aux_mapaProductos[$productoIds[$index]])
                            ? $aux_mapaProductos[$productoIds[$index]]
                            : Producto::findOrFail($productoIds[$index]);
                $productoarray["nombre"] = $producto->glosa;
                //dd($producto->invbodegaproductos);
                //Esta linea me estaba dando error porque a veces no venian los 8 elementos 
                //list($producto_id, $cant, $precio, $subtotal, $cantsoldesp, $requiere_fabricacion, $id, $totalkilos) = explode('|', $detalle);

                // Asegurar que haya al menos 9 elementos, con valores por defecto
                $datos = array_pad(explode('|', $detalle), 9, 0);
                list(
                    $producto_id,
                    $cant,
                    $precio,
                    $subtotal,
                    $cantsoldesp,
                    $requiere_fabricacion,
                    $id,
                    $totalkilos,
                    $notaventadetalle_id
                ) = $datos;

                $bodegas = [];
                $aux_staStock0 = 0; //SIN STOCK
                $aux_staStock1 = 0; //STOCK PARCIAL
                $aux_staStock3 = 0; //STOCK COMPLETO
                $aux_statusstockReg = 0;
                foreach($producto->invbodegaproductos as $invbodegaproducto){
                    if (in_array($invbodegaproducto->invbodega_id,$array_bodegasmodulo) AND ($invbodegaproducto->invbodega->activo == 1)){
                        /* Lo que ESTE item puede tomar de esta bodega: el stock menos
                           lo comprometido con otros -reservas, reasignaciones y lo
                           fabricado para otra nota de venta-, pero sin quitarle lo
                           suyo. Si el modulo de reservas no esta instalado, el stock
                           bruto de siempre. Todas las comparaciones de abajo usan
                           este numero, asi que el texto de la columna y las banderas
                           no pueden decir cosas distintas. */
                        $aux_dispBod = $aux_dispActivo
                            ? \App\Models\StockReserva::disponibleParaNvdet(
                                  $invbodegaproducto->id, $notaventadetalle_id)
                            : (float) $invbodegaproducto->stock;

                        if($aux_dispBod){
                            $bodegas[] = $invbodegaproducto->invbodega->sucursal->abrev . ": " . $aux_dispBod;
                        }
                        if($aux_dispBod > 0){
                            $aux_statusstock = 1;
                        }
                        if($aux_dispBod < ($cant - $cantsoldesp)){
                            $aux_staStock0 = 1;
                        }
                        if(($aux_dispBod > 0) and ($aux_dispBod < $cant - $cantsoldesp)){
                            $aux_staStock1 = 1;
                        }
                        if($aux_dispBod >= ($cant - $cantsoldesp)){
                            $aux_statusstock = 2;
                            $aux_staStock3 = 1;
                        }
                        if(($aux_statusstockReg) == 0 or ($aux_statusstockReg == 1)){
                            if($aux_dispBod and $aux_dispBod > 0){
                                $aux_statusstockReg = 1;
                                //break;
                            }
                            if($aux_dispBod >= ($cant - $cantsoldesp)){
                                $aux_statusstockReg = 2;
                                $aux_staStock3 = 1;
                                //break;
                            }
                        }
                    }
                }
                if($aux_staStock3 == 1){
                    $aux_statusstock = 2; // Stock Completo
                    $aux_ContProdConStock++;
                }else{
                    if($aux_staStock1 == 1){
                        $aux_statusstock = 1; //Stock Parcial
                        $aux_ContProdStockParcial++;
                    }else{
                        if($aux_staStock0 == 1){
                            $aux_statusstock = 0; // Sin Stock
                            $aux_ContProdSinStock++;
                        }
                    }
                }

                /* if($aux_staStock0 == 0){
                    $aux_ContProdSinStock++;
                }
                if(($aux_statusstockReg == 2) and ($aux_staStock0 == 0) and ($aux_staStock1 == 0) and ($aux_staStock3 == 1)){
                    $aux_ContProdConStock++;
                } */

                //dd($bodegas);
                if(count($bodegas) > 0){
                    $bodegasStock = implode(',', $bodegas);
                }else{
                    $bodegasStock = 0;
                }
                
                //$producto_nombre = isset($productos[$producto_id]) ? $productos[$producto_id] : 'Desconocido';
                $detalleFinal = implode('|', [$producto_id, $cant, $precio, $subtotal, $cantsoldesp, $productoarray["nombre"], $requiere_fabricacion, $id, $totalkilos, $bodegasStock, $aux_statusstock, $notaventadetalle_id]);
                $detalleArrayFinal[] = $detalleFinal;
                $aux_ContProd++;
            }
            //dd("Total registros: " . $aux_ContProd . " Con Stock: " . $aux_ContProdConStock . " Stock Parcial: " . $aux_ContProdStockParcial . " Sin Stock: " . $aux_ContProdSinStock);
            if($aux_ContProdSinStock >= $aux_ContProd){
                $aux_statusstockReg = 0; // Sin Stock
            }
            if($aux_ContProdConStock == 0 and $aux_ContProdStockParcial > 0 and $aux_ContProdSinStock < $aux_ContProd){
                $aux_statusstockReg = 1; // Con Stock pero no es suficiente
            }
            if($aux_ContProdConStock > 0 and ($aux_ContProdSinStock > 0 or $aux_ContProdStockParcial > 0)){
                $aux_statusstockReg = 2; // Algunos con Stock
            }
            if($aux_ContProdConStock >= $aux_ContProd){
                $aux_statusstockReg = 3; // Stock Completo
            }
            $data->statusstockreg = $aux_statusstockReg;
            //dd($detalleArrayFinal);
            //dd(implode(';', $detalleArrayFinal));
    
            // Reconstruir el campo detallenv con los nuevos valores
            $data->nvdetalle = implode(';', $detalleArrayFinal);
            $data->permCambiarRF = $aux_permCambiarRF;
            //AQUI SE FILTRA POR EL STOCK
            if(($aux_condFlagStock != "") and ($aux_condFlagStock == $aux_statusstockReg)){
                $newDatas [] = $data;
            }
        }
    }
    if($aux_condFlagStock != ""){
        $datas = $newDatas;
    }
    if(count($datas)>0){
        $datas[0]->aux_totalkgPend = $aux_totalkgPend;
        $datas[0]->aux_totalDineroPend = $aux_totalDineroPend;
    }
    //dd($datas);
    filtrarclientesbloqueados($request,$datas);
    return $datas;
}

function reporte1($request){
    $respuesta = array();
    $respuesta['exito'] = false;
    $respuesta['mensaje'] = "Código no Existe";
    $respuesta['tabla'] = "";
    $respuesta['tabla2'] = "";
    $respuesta['tabla3'] = "";

    if($request->ajax()){
        $datas = consulta($request,1,1);
        $aux_colvistoth = "";
        if(auth()->id()==1 or auth()->id()==2){
            $aux_colvistoth = "<th class='tooltipsC' title='Leido'>Leido</th>";
        }
        $aux_colvistoth = "<th class='tooltipsC' title='Leido'>Leido</th>";

        $respuesta['tabla'] .= "<table id='tabla-data-listar1' name='tabla-data-listar1' class='table display AllDataTables table-hover table-condensed' data-page-length='50'>
        <thead>
            <tr>
                <th class='tooltipsC' title='Nota de Venta PDF'>NV</th>
                <th>Fecha</th>
                <th>Razón Social</th>
                <th>Sucursal</th>
                <th class='tooltipsC' title='Orden de Compra'>OC</th>
                <th class='tooltipsC' title='Precio x Kg'>$ x Kg</th>
                <th>Comuna</th>
                <th style='text-align:right' class='tooltipsC' title='Kg Pendiente'>Kg Pend</th>
                <th style='text-align:right' class='tooltipsC' title='$ Pendiente'>$ Pend</th>
                <!--<th style='text-align:right' class='tooltipsC' title='Precio Promedio x Kg'>Prom</th>-->
                <th class='tooltipsC' title='Solicitud Despacho'>Despacho</th>
            </tr>
        </thead>
        <tbody>";

        $i = 0;
        $aux_Tpvckg = 0;
        $aux_Tpvcpesos= 0;
        $aux_Tcankg = 0;
        $aux_Tcanpesos = 0;
        $aux_totalKG = 0;
        $aux_totalps = 0;
        $aux_prom = 0;
        foreach ($datas as $data) {
            $colorFila = "";
            $aux_data_toggle = "";
            $aux_title = "";

            $rut = number_format( substr ( $data->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $data->rut, strlen($data->rut) -1 , 1 );
            $prompvc = 0;
            $promcan = 0;
            $aux_prom = 0;
            if($data->pvckg!=0){
                $prompvc = $data->pvcpesos / $data->pvckg;
            }
            if($data->cankg!=0){
                $promcan = $data->canpesos / $data->cankg;
            }
            if($data->totalkilos>0){
                $aux_prom = $data->subtotal / $data->totalkilos;
            }

            $Visto       = $data->visto;
            $checkVisto  = 'checked';
            if(empty($data->visto))
                $checkVisto = '';

            $aux_colvistotd = "";
            if(empty($data->visto)){
                $fechavisto = '';
            }else{
                $fechavisto = 'Leido:' . date('d-m-Y h:i:s A', strtotime($data->visto));
            }
            
            $aux_colvistotd = "
            <td class='tooltipsC' style='text-align:center' class='tooltipsC' title='$fechavisto'>
                <div class='checkbox'>
                    <label style='font-size: 1.2em'>";
                    if(!empty($data->anulada)){
                        $aux_colvistotd .= "<input type='checkbox' id='visto$i' name='visto$i' value='$Visto' $checkVisto disabled>";
                    }else{
                        if(auth()->id()==1 or auth()->id()==2){
                            $aux_colvistotd .= "<input type='checkbox' id='visto$i' name='visto$i' value='$Visto' $checkVisto onclick='visto($data->id,$i)'>";
                        }else{
                            $aux_colvistotd .= "<input type='checkbox' id='visto$i' name='visto$i' value='$Visto' $checkVisto disabled>";
                        }
                    }
                    $aux_colvistotd .= "<span class='cr'><i class='cr-icon fa fa-check'></i></span>
                    </label>
                </div>
            </td>";
            if(empty($data->oc_file)){
                $aux_enlaceoc = $data->oc_id;
            }else{
                $aux_enlaceoc = "<a onclick='verpdf2(\"$data->oc_file\",2)'>$data->oc_id</a>";
            }
            if(!is_null($data->dte_nrodocto)){
                $cadena = $data->dte_nrodocto;
                if(strpos($cadena, ';')){
                    $aux_arraynrodocto = explode(";", $cadena);
                    //dd($aux_arraynrodocto);
                    $aux_nroguia = $aux_arraynrodocto[0]; 
                    $aux_ocid = $aux_arraynrodocto[1]; 
                    $aux_folderNamefile = $aux_arraynrodocto[2];
                    $aux_dte_id = $aux_arraynrodocto[3];
                }
                $aux_title = "Orden de Compra $data->oc_id, tiene Guia de despacho generada previamente: $aux_nroguia";
                $colorinfo = "text-red";
                $aux_text =
                    "<br>(<a class='btn-sm tooltipsC' title='$aux_title' style='padding-left: 0px;padding-right: 0px;'>
                        <i class='fa fa-fw fa-question-circle $colorinfo'></i>
                    </a>";
                $aux_text .= 
                "<a class='btn-accion-tabla btn-sm tooltipsC' onclick='genpdfFACDin(\"$aux_dte_id\",0)' data-original-title='Guia despacho:$aux_nroguia' style='color:#bc3c3c'>
                     $aux_nroguia
                </a>,";
                $aux_text .= 
                "<a class='btn-accion-tabla btn-sm tooltipsC' title='Orden de Compra' onclick='verpdf2(\"$aux_folderNamefile\",2)' style='color:#bc3c3c'>
                    $aux_ocid
                </a>)";

                $aux_enlaceoc .= $aux_text;
            }
            $nuevoSolDesp = "<a class='btn-accion-tabla btn-sm tooltipsC' title='Vista Previa SD' onclick='pdfSolDespPrev($data->id,2)'>
                                <i class='fa fa-fw fa-file-pdf-o'></i>                                    
                            </a>";
            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$data->cliente_id)->get();
            if(count($clibloq) > 0){
                $aux_descbloq = $clibloq[0]->descripcion;
                $nuevoSolDesp .= "<a class='btn-accion-tabla tooltipsC' title='Condición financiera en revisión: $aux_descbloq'>
                                    <i class='fa fa-fw fa-lock text-danger'></i>
                                </a>";
            }else{
                $ruta_nuevoSolDesp = route('crearsol_despachosol', ['id' => $data->id]);
                $nuevoSolDesp .= "<a href='$ruta_nuevoSolDesp' class='btn-accion-tabla tooltipsC' title='Hacer solicitud despacho: $data->tipentnombre'>
                    <i class='fa fa-fw $data->icono'></i>
                    </a>";
            }
            if(!empty($data->anulada)){
                $colorFila = 'background-color: #87CEEB;';
                $aux_data_toggle = "tooltip";
                $aux_title = "Anulada Fecha:" . $data->anulada;
                $nuevoSolDesp = "";
            }
            $aux_kgpend = $data->totalkilos - $data->totalkgsoldesp;
            $aux_dinpend = $data->subtotal - $data->totalsubtotalsoldesp;
            $respuesta['tabla'] .= "
            <tr id='fila$i' name='fila$i' style='$colorFila' title='$aux_title' data-toggle='$aux_data_toggle' class='btn-accion-tabla tooltipsC'>
                <td id='id$i' name='id$i'>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Nota de Venta PDF' onclick='genpdfNV($data->id,1)'>
                        $data->id
                    </a>
                </td>
                <td id='fechahora$i' name='fechahora$i' data-order='$data->fechahora'>" . date('d-m-Y', strtotime($data->fechahora)) . "</td>
                <td id='razonsocial$i' name='razonsocial$i'>$data->razonsocial</td>
                <td id='sucursal_nombre$i' name='sucursal_nombre$i'>$data->sucursal_nombre</td>
                <td id='oc_id$i' name='oc_id$i'>$aux_enlaceoc</td>
                <td>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Precio x Kg' onclick='genpdfNV($data->id,2)'>
                        <i class='fa fa-fw fa-file-pdf-o'></i>                                    
                    </a>
                </td>
                <td>$data->comunanombre</td>
                <td class='kgpend' data-order='$aux_kgpend' data-search='$aux_kgpend' style='text-align:right'>".number_format($aux_kgpend, 2, ",", ".") ."</td>
                <td class='dinpend' data-order='$aux_dinpend' data-search='$aux_dinpend' style='text-align:right'>".number_format($aux_dinpend, 0, ",", ".") ."</td>
                <td>
                    $nuevoSolDesp
                </td>
            </tr>";

            if(empty($data->anulada)){
                $aux_Tpvckg += $data->pvckg;
                $aux_Tpvcpesos += $data->pvcpesos;
                $aux_Tcankg += $data->cankg;
                $aux_Tcanpesos += $data->canpesos;
                $aux_totalKG += ($aux_kgpend);
                $aux_totalps += ($aux_dinpend);    
            }


            //dd($data->contacto);
        }

        $aux_promGeneral = 0;
        if($aux_totalKG>0){
            $aux_promGeneral = $aux_totalps / $aux_totalKG;
        }
        $respuesta['tabla'] .= "
        </tbody>
        <tfoot>
            <tr>
                <th colspan='6' style='text-align:right'>Total página</th>
                <th id='totalkg' name='totalkg' style='text-align:right'>0,00</th>
                <th id='totaldinero' name='totaldinero' style='text-align:right'>0,00</th>
                <th style='text-align:right'></th>
            </tr>

            <tr>
                <th colspan='6' style='text-align:right'>TOTAL GENERAL</th>
                <th style='text-align:right'>". number_format($aux_totalKG, 2, ",", ".") ."</th>
                <th style='text-align:right'>". number_format($aux_totalps, 0, ",", ".") ."</th>
                <!--<th style='text-align:right'>". number_format($aux_promGeneral, 2, ",", ".") ."</th>-->
                <th style='text-align:right'></th>
            </tr>
        </tfoot>

        </table>";

        return $respuesta;
    }
}

function reportesoldesp1($request){
    $respuesta = array();
    $respuesta['exito'] = false;
    $respuesta['mensaje'] = "Código no Existe";
    $respuesta['tabla'] = "";

    if($request->ajax()){
        //$datas = consultasoldesp($request);
        $datas = DespachoSol::consultasoldesp($request);
        $respuesta['tabla'] .= "<table id='pendientesoldesp' name='pendientesoldesp' class='table display AllDataTables table-hover table-condensed tablascons' data-page-length='50'>
        <thead>
            <tr>
                <th nombrecampo='despachosol.id' class='tooltipsC' title='Solicitud de Despacho'>SD</th>
                <th nombrecampo='despachosol.fechahora'>Fecha</th>
                <th nombrecampo='despachosol.fechaestdesp' class='tooltipsC' title='Fecha Estimada de Despacho'>Fecha ED</th>
                <th nombrecampo='cliente.razonsocial'>Razón Social</th>
                <th nombrecampo='sucursal.nombre'>Sucursal</th>
                <th nombrecampo='notaventa.oc_id' class='tooltipsC' title='Orden de Compra'>OC</th>
                <th nombrecampo='despachosol.notaventa_id' class='tooltipsC' title='Nota de Venta'>NV</th>
                <th nombrecampo='comuna.nombre'>Comuna</th>
                <th class='tooltipsC' title='Total Kg Pendientes'>Total Kg</th>
                <th class='tooltipsC' title='Total $'>$</th>
                <th class='tooltipsC' title='Vista Previa Orden Despacho'>VP</th>
                <th class='tooltipsC' title='Acción'>Acción</th>
            </tr>
        </thead>
        <tbody>";

        $i = 0;
        $aux_Ttotalkilos = 0;
        $aux_Tsubtotal = 0;
        foreach ($datas as $data) {
            $rut = number_format( substr ( $data->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $data->rut, strlen($data->rut) -1 , 1 );
            if(empty($data->oc_file)){
                $aux_enlaceoc = $data->oc_id;
            }else{
                $aux_enlaceoc = "<a onclick='verpdf2(\"$data->oc_file\",2)' class='tooltipsC' title='Orden de Compra'>$data->oc_id</a>";
            }
            /* EN COMENTARIO, POR EL MOMENTO NO ES NECESARIO MOSTRAR ESTA INFORMACION 
            if(!is_null($data->dte_nrodocto)){
                $cadena = $data->dte_nrodocto;
                if(strpos($cadena, ';')){
                    $aux_arraynrodocto = explode(";", $cadena);
                    //dd($aux_arraynrodocto);
                    $aux_nroguia = $aux_arraynrodocto[0]; 
                    $aux_ocid = $aux_arraynrodocto[1]; 
                    $aux_folderNamefile = $aux_arraynrodocto[2];
                    $aux_dte_id = $aux_arraynrodocto[3];
                }
                $aux_title = "Orden de Compra $data->oc_id, tiene Guia de despacho generada previamente: $aux_nroguia";
                $colorinfo = "text-red";
                $aux_text =
                    "<br>(<a class='btn-sm tooltipsC' title='$aux_title' style='padding-left: 0px;padding-right: 0px;'>
                        <i class='fa fa-fw fa-question-circle $colorinfo'></i>
                    </a>";
                $aux_text .= 
                "<a class='btn-accion-tabla btn-sm tooltipsC' onclick='genpdfFACDin(\"$aux_dte_id\",0)' data-original-title='Guia despacho:$aux_nroguia' style='color:#bc3c3c'>
                     $aux_nroguia
                </a>,";
                $aux_text .= 
                "<a class='btn-accion-tabla btn-sm tooltipsC' title='Orden de Compra' onclick='verpdf2(\"$aux_folderNamefile\",2)' style='color:#bc3c3c'>
                    $aux_ocid
                </a>)";

                $aux_enlaceoc .= $aux_text;
            }
            */
            $ruta_nuevoOrdDesp = route('crearord_despachoord', ['id' => $data->id]);
            //dd($ruta_nuevoSolDesp);

            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$data->cliente_id)->get();
            $nuevoOrdDesp = "";
            if(count($clibloq) > 0){
                $aux_descbloq = $clibloq[0]->descripcion;
                $nuevoOrdDesp = "<a class='btn-accion-tabla tooltipsC' title='Condición financiera en revisión: $aux_descbloq'>
                                    <button type='button' class='btn btn-default btn-xs' disabled>
                                        <i class='fa fa-fw fa-lock text-danger'></i>
                                    </button>
                                </a>";
            }else{
                $ruta_nuevoSolDesp = route('crearsol_despachosol', ['id' => $data->id]);
                if($request->sololectura == "0"){
                    $nuevoOrdDesp = "<a href='$ruta_nuevoOrdDesp' class='btn-accion-tabla tooltipsC' title='Hacer orden despacho: $data->tipentnombre'>
                                        <button type='button' class='btn btn-default btn-xs'>
                                            <i class='fa fa-fw $data->icono'></i>
                                        </button>
                                    </a>";    
                }
            }
            if($request->sololectura == "0"){
                $sql = "SELECT COUNT(*) as cont
                FROM despachoord
                WHERE despachoord.despachosol_id=$data->id
                AND despachoord.id 
                NOT IN (SELECT despachoordanul.despachoord_id FROM despachoordanul WHERE ISNULL(despachoordanul.deleted_at));";
    
                $contorddesp = DB::select($sql);
                if($contorddesp[0]->cont == 0){
                    /*****PARA DEVOLVER SOLDESP: EL DETALLE DEBE SER IGUAL A LA SUMA POR ITEM EN LA TABLA $despachosoldet_invbodegaproducto*/
                    $aux_bancDevSolDesp = true;
                    $despachosol = DespachoSol::findOrFail($data->id);
                    foreach ($despachosol->despachosoldets as $despachosoldet) {
                        $aux_cant = 0;
                        foreach ($despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto) {
                            $aux_cant += $despachosoldet_invbodegaproducto->cant + $despachosoldet_invbodegaproducto->cantex;
                        }
                        if($despachosoldet->cantsoldesp != ($aux_cant * -1)){
                            $nuevoOrdDesp .= "<a href='/despachosol/cerrarsoldesp' fila='$i' id='btnanular$i' name='btnanular$i' class='btn-accion-tabla tooltipsC btncerrarsol' title='Cerrar Solicitud Despacho' data-toggle='tooltip'>
                            <button type='button' class='btn btn-danger btn-xs'><i class='fa fa-fw fa-archive'></i></button>
                            </a>";    
                            $aux_bancDevSolDesp = false;
                            break;
                        }
                    }
                    if($aux_bancDevSolDesp){
                        $nuevoOrdDesp .= "<a href='/despachosol/devolversoldesp' fila='$i' id='btndevsol$i' name='btndevsol$i' class='btn-accion-tabla btn-sm tooltipsC btndevsol' title='Devolver Solicitud Despacho' data-toggle='tooltip' updated_at='$data->updated_at'>
                                            <button type='button' class='btn btn-warning btn-xs'><i class='fa fa-fw fa-reply'></i></button>
                                        </a>";
                    }
    
                }else{
                    $nuevoOrdDesp .= "<a href='/despachosol/cerrarsoldesp' fila='$i' id='btnanular$i' name='btnanular$i' class='btn-accion-tabla tooltipsC btncerrarsol' title='Cerrar Solicitud Despacho' data-toggle='tooltip'>
                                        <button type='button' class='btn btn-danger btn-xs'><i class='fa fa-fw fa-archive'></i></button>
                                    </a>";
                }    
            }
            $aux_totalkilos = $data->totalkilos - $data->totalkilosdesp;
            $aux_subtotal = $data->subtotalsoldesp - $data->subtotaldesp;
            $aux_Ttotalkilos += $aux_totalkilos;
            $aux_Tsubtotal += $aux_subtotal;

            $respuesta['tabla'] .= "
            <tr id='fila$i' name='fila$i' class='btn-accion-tabla tooltipsC'>
                <td id='id$i' name='id$i'>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Solicitud de Despacho' onclick='genpdfSD($data->id,1)'>
                        $data->id
                    </a>
                </td>
                <td id='fechahora$i' name='fechahora$i' data-order='$data->fechahora'>" . 
                    date('d/m/Y', strtotime($data->fechahora)) . 
                "</td>
                <td id='fechaestdespTD$i' name='fechaestdespTD$i' data-order='$data->fechaestdesp'  class='elementosjuntos'>" . 
                    "<a id='fechaestdesp$i' name='fechaestdesp$i' class='editfed'>" .
                        date('d/m/Y', strtotime($data->fechaestdesp)) . 
                    "</a>
                    <input type='text' class='form-control datepickerfed savefed' name='fechaed$i' id='fechaed$i' value='" . date('d/m/Y', strtotime($data->fechaestdesp)) . "' style='display:none; width: 70px; height: 21.6px;padding-left: 0px;padding-right: 0px;' readonly>";
                    if($request->sololectura == "0"){
                        $respuesta['tabla'] .= 
                            "<a name='editfed$i' id='editfed$i' class='tooltipsC editfed' title='Editar Fecha ED' onclick='editfeced($data->id,$i)'>
                                <i class='fa fa-fw fa-pencil-square-o'></i>
                            </a>" .
                            "<a name='savefed$i' id='savefed$i' class='tooltipsC savefed' title='Guardar Fecha ED' onclick='savefeced($data->id,$i)' style='display:none' updated_at='$data->updated_at'>
                                <i class='fa fa-fw fa-save text-red'></i>
                            </a>";
                    }

                $respuesta['tabla'] .= 
                "</td>
                <td id='razonsocial$i' name='razonsocial$i'>$data->razonsocial</td>
                <td id='sucursal_nombre$i' name='sucursal_nombre$i'>$data->sucursal_nombre</td>
                <td id='oc_id$i' name='oc_id$i'>$aux_enlaceoc</td>
                <td>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Nota de Venta' onclick='genpdfNV($data->notaventa_id,1)'>
                        $data->notaventa_id
                    </a>
                </td>
                <td id='comuna$i' name='comuna$i'>$data->comunanombre</td>
                <td class='kgpend' style='text-align:right' data-order='$aux_totalkilos' data-search='$aux_totalkilos'>".
                    number_format($aux_totalkilos, 2, ",", ".") .
                "</td>
                <td class='dinpend' style='text-align:right' data-order='$aux_subtotal' data-search='$aux_subtotal'>".
                    number_format($aux_subtotal, 0, ",", ".") .
                "</td>
                <td>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Vista Previa' onclick='genpdfVPOD($data->id,1)'>
                        <i class='fa fa-fw fa-file-pdf-o'></i>
                    </a>
                </td>
                <td class='elementosjuntos'>
                    $nuevoOrdDesp
                </td>
            </tr>";
            $i++;
            //dd($data->contacto);
        }

        $respuesta['tabla'] .= "
        </tbody>
            <tfoot>
                <tr>
                    <th colspan='8' style='text-align:right'>Total página</th>
                    <th id='totalkg' name='totalkg' style='text-align:right'>0,00</th>
                    <th id='totaldinero' name='totaldinero' style='text-align:right'>0,00</th>
                    <th></th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan='8'  style='text-align:right'>TOTAL GENERAL</th>
                    <th style='text-align:right'>". number_format($aux_Ttotalkilos, 2, ",", ".") ."</th>
                    <th style='text-align:right'>". number_format($aux_Tsubtotal, 0, ",", ".") ."</th>
                    <th></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>";
        return $respuesta;
    }

}

function reportesoldespcerrarNV1($request){
    $respuesta = array();
    $respuesta['exito'] = false;
    $respuesta['mensaje'] = "Código no Existe";
    $respuesta['tabla'] = "";
    $respuesta['tabla2'] = "";
    $respuesta['tabla3'] = "";

    if($request->ajax()){
        $datas = consulta($request,1,1);
        $aux_colvistoth = "";
        if(auth()->id()==1 or auth()->id()==2){
            $aux_colvistoth = "<th class='tooltipsC' title='Leido'>Leido</th>";
        }
        $aux_colvistoth = "<th class='tooltipsC' title='Leido'>Leido</th>";

        $respuesta['tabla'] .= "<table id='tabla-data-listar' name='tabla-data-listar' class='table display AllDataTables table-hover table-condensed tablascons' data-page-length='10'>
        <thead>
            <tr>
                <th>ID</th>
                <th>Fecha</th>
                <th>Razón Social</th>
                <th class='tooltipsC' title='Orden de Compra'>OC</th>
                <th class='tooltipsC' title='Nota de Venta'>NV</th>
                <th class='tooltipsC' title='Precio x Kg'>$ x Kg</th>
                <th>Comuna</th>
            </tr>
        </thead>
        <tbody>";

        $i = 0;
        $aux_Tpvckg = 0;
        $aux_Tpvcpesos= 0;
        $aux_Tcankg = 0;
        $aux_Tcanpesos = 0;
        $aux_totalKG = 0;
        $aux_totalps = 0;
        $aux_prom = 0;
        foreach ($datas as $data) {
            $colorFila = "";
            $aux_data_toggle = "";
            $aux_title = "";
            
            if(empty($data->oc_file)){
                $aux_enlaceoc = $data->oc_id;
            }else{
                $aux_enlaceoc = "<a onclick='verpdf2(\"$data->oc_file\",2)'>$data->oc_id</a>";
            }
            $nuevoSolDesp = "<a class='btn-accion-tabla btn-sm tooltipsC' title='Vista Previa SD' onclick='pdfSolDespPrev($data->id,2)'>
                                <i class='fa fa-fw fa-file-pdf-o'></i>                                    
                            </a>";
            $clibloq = ClienteBloqueado::where("cliente_id" , "=" ,$data->cliente_id)->get();
            if(count($clibloq) > 0){
                $aux_descbloq = $clibloq[0]->descripcion;
                $nuevoSolDesp .= "<a class='btn-accion-tabla tooltipsC' title='Condición financiera en revisión: $aux_descbloq'>
                                    <i class='fa fa-fw fa-lock text-danger'></i>
                                </a>";
            }else{
                $ruta_nuevoSolDesp = route('crearsol_despachosol', ['id' => $data->id]);
                $nuevoSolDesp .= "<a href='$ruta_nuevoSolDesp' class='btn-accion-tabla tooltipsC' title='Hacer solicitud despacho: $data->tipentnombre'>
                    <i class='fa fa-fw $data->icono'></i>
                    </a>";
            }
            if(!empty($data->anulada)){
                $colorFila = 'background-color: #87CEEB;';
                $aux_data_toggle = "tooltip";
                $aux_title = "Anulada Fecha:" . $data->anulada;
                $nuevoSolDesp = "";
            }

            $respuesta['tabla'] .= "
            <tr id='fila$i' name='fila$i' style='$colorFila' title='$aux_title' data-toggle='$aux_data_toggle' class='btn-accion-tabla tooltipsC'>
                <td id='id$i' name='id$i'>
                    <a href='#' class='copiar_notaventaid' onclick='copiar_notaventaid($data->id)'> $data->id </a>
                </td>
                <td id='fechahora$i' name='fechahora$i'>" . date('d-m-Y', strtotime($data->fechahora)) . "</td>
                <td id='razonsocial$i' name='razonsocial$i'>$data->razonsocial</td>
                <td id='oc_id$i' name='oc_id$i'>$aux_enlaceoc</td>
                <td>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Nota de Venta' onclick='genpdfNV($data->id,1)'>
                        <i class='fa fa-fw fa-file-pdf-o'></i>$data->id
                    </a>
                </td>
                <td>
                    <a class='btn-accion-tabla btn-sm tooltipsC' title='Precio x Kg' onclick='genpdfNV($data->id,2)'>
                        <i class='fa fa-fw fa-file-pdf-o'></i>                                    
                    </a>
                </td>
                <td>$data->comunanombre</td>
            </tr>";

            if(empty($data->anulada)){
                $aux_Tpvckg += $data->pvckg;
                $aux_Tpvcpesos += $data->pvcpesos;
                $aux_Tcankg += $data->cankg;
                $aux_Tcanpesos += $data->canpesos;
                $aux_totalKG += ($data->totalkilos - $data->totalkgsoldesp);
                $aux_totalps += ($data->subtotal - $data->totalsubtotalsoldesp);    
            }


            //dd($data->contacto);
        }

        $aux_promGeneral = 0;
        if($aux_totalKG>0){
            $aux_promGeneral = $aux_totalps / $aux_totalKG;
        }
        $respuesta['tabla'] .= "
        </tbody>
        </table>";

        return $respuesta;
    }

}

function arraystocks($request){
    //CONTROLAR EL STOCK AGRUPADO POR invbodegaproducto_id
    //ESTO ES CUANDO SE REPITE EL CODIGO DE PRODUCTO EN LA MISMA BODEGA
    $aux_arraystocks = array();
    foreach ($request->invbodegaproducto_id as $i) {
        $aux_arraystocks[$i] = [
                                "invbodegaproducto_id" => $i,
                                "stock" => 0,
                                "cant" => 0
                            ];
    }
    for($i = 0; $i < count($request->invbodegaproducto_id); $i++){
        $aux_arraystocks[$request->invbodegaproducto_id[$i]]["cant"] += $request->invcant[$i];
    }
    foreach ($aux_arraystocks as $i => $aux_arraystock) {
        $aux_existencia = InvBodegaProducto::existencia($aux_arraystock);
        $aux_arraystocks[$i]["stock"] = $aux_existencia["stock"]["cant"];
    }
    return $aux_arraystocks;
}
                    