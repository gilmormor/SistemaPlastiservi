<?php

namespace App\Http\Controllers;

use App\Services\DocInsumoDetService;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\ValidarDTE;
use App\Http\Requests\ValidarDTEFac;
use App\Models\AreaProduccion;
use App\Models\CentroEconomico;
use App\Models\Cliente;
use App\Models\ClienteDesBloqueado;
use App\Models\ClienteVendedor;
use App\Models\Comuna;
use App\Models\DataCobranza;
use App\Models\DespachoOrd;
use App\Models\DespachoOrdAnulGuiaFact;
use App\Models\DespachoOrdDet_OpDetRegProd;
use App\Models\Dte;
use App\Models\DteAnul;
use App\Models\DteDet;
use App\Models\DteDet_DespachoOrdDet;
use App\Models\DteDev;
use App\Models\DteDte;
use App\Models\DteFac;
use App\Models\DteGuiaUsada;
use App\Models\DteOC;
use App\Models\Empresa;
use App\Models\Foliocontrol;
use App\Models\Giro;
use App\Models\InvBodegaProducto;
use App\Models\InvMov;
use App\Models\InvMovDet;
use App\Models\InvMovDet_BodOrdDesp;
use App\Models\InvMovDet_BodSolDesp;
use App\Models\InvMovDetOpDetRegProd;
use App\Models\InvMovModulo;
use App\Models\Modulo;
use App\Models\NotaVenta;
use App\Models\NotaVentaCerrada;
use App\Models\NotaVentaDetalle;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use App\Models\TipoEntrega;
use App\Models\Vendedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf

class DteFacturaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('listar-dte-factura-gd');
        return view('dtefactura.index');
    }

    public function dtefacturapage($dte_id = ""){
        $datas = consultaindex($dte_id);
        return datatables($datas)->toJson();
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function crear()
    {
        can('crear-dte-factura-gd');
        $vendedor = Vendedor::vendedores("A");
        $tablas['vendedores'] = $vendedor['vendedores'];
        $tablas['foliocontrol'] = Foliocontrol::orderBy('id')->get();
        $tablas['empresa'] = Empresa::findOrFail(1);
        $users = Usuario::findOrFail(auth()->id());
        $sucurArray = $users->sucursales->pluck('id')->toArray();
        $tablas['sucursales'] = Sucursal::orderBy('id')
                        ->whereIn('sucursal.id', $sucurArray)
                        ->get();


        $tablas['centroeconomicos'] = CentroEconomico::orderBy('id')->get();
        return view('dtefactura.crear',compact('tablas'));

    }



    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function guardar(ValidarDTEFac $request)
    {        
        can('guardar-dte-factura-gd');
        $aux_arrayselgd = explode(",", $request->selectguiadesp);
        if($request->notaventa_id){
            $notaventa = NotaVenta::findOrFail($request->notaventa_id);
            if(!empty($notaventa->oc_id)){
                if(empty($request->ocnv_id) or $request->ocnv_id == null or $request->ocnv_id == ""){
                    return redirect('dtefactura')->with([
                        'mensaje'=>'Orden de compra no puede quedar en blanco!',
                        'tipo_alert' => 'alert-error'
                    ]);
                }
            }    
        }
        //dd($request);
        //BUSCO SI HUBO MODIFICACION EN LAS GUIAS DE DESPACHO 
        //SI LA FECHA UPDATE_AT ES DIFERENTE A LA QUE VIENE DE LAS GUIAS SELECCIONADAS DETIENE LA EJECUCION Y RETORNA AL INDEX dtefactura
        foreach ($aux_arrayselgd as $valor) {
            $indice = array_search($valor,$request->dte_idGD,false);
            $dteguiadesp = Dte::findOrFail($valor);
            if($request->updated_atGD[$indice] != $dteguiadesp->updated_at){
                return redirect('dtefactura')->with([
                    'mensaje'=>'No se actualizaron los datos, registro fue modificado por otro usuario!',
                    'tipo_alert' => 'alert-error'
                ]);
            }
            $dteguiadesp->updated_at = date("Y-m-d H:i:s");
            $dteguiadesp->save();
        }
        $cont_producto = count($request->producto_id);
        if($cont_producto <=0 ){
            return redirect('dtefactura')->with([
                'mensaje'=>'No hay items, no se guardó.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        $foliocontrol = Foliocontrol::findOrFail(1);
        if($cont_producto > $foliocontrol->maxitemxdoc ){
            return redirect('dtefactura')->with([
                'mensaje' => 'Total items documento: ' . $cont_producto . '. Maximo items permitido por documento: ' . $foliocontrol->maxitemxdoc,
                'tipo_alert' => 'alert-error'
            ]);
        }

        $cliente = Cliente::findOrFail($request->cliente_id);
        foreach ($cliente->clientebloqueados as $clientebloqueado) {
            return redirect('dtefactura')->with([
                'id' => 0,
                'mensaje'=>'No es posible hacer Factura, Condición financiera en revisión: ' . $clientebloqueado->descripcion,
                'tipo_alert' => 'alert-error'
            ]);
        }
        $dte = new Dte();
        $dtefac = new DteFac();
        //$dtefac->dte_id = $dte_id;
        $dtefac->hep = $request->hep;
        $dtefac->notped = $request->notped;
        $dtefac->formapago_id = $cliente->formapago_id;
        $dtefac->fchvenc =  date('Y-m-d', strtotime(date('Y-m-d') ."+ " . $cliente->plazopago->dias . " days"));
        $dte->dtefac = $dtefac;
        //$dtefac->save();

        $Tmntneto = 0;
        $Tiva = 0;
        $Tmnttotal = 0;
        $Tkgtotal = 0;
        //$dtedtes = [];
        $dteguiausadas = [];
        $aux_nrolindet = 0;
        if(isset($request->oc_id) and !is_null($request->oc_id)){
            $dteoc = new DteOC();
            $dteoc->dte_id = "";
            $dteoc->oc_id = $request->oc_id;
            $dteoc->oc_folder = "oc";
            $dteoc->oc_file = $request->oc_file;
            $dte->dteocs[] = $dteoc;
            //$dteoc->save();
        }
        foreach ($aux_arrayselgd as $dter_id){
            $dtedte = new DteDte();
            $dtedte->dte_id = ""; //$dte_id;
            $dtedte->dter_id = $dter_id;
            $dtedte->dtefac_id = ""; //$dte_id; 
            $dte->dtedtes[] = $dtedte;
            //$dtedte->save();

            $dteguiadesp = Dte::findOrFail($dter_id); //BUSCO LA GUIA ORIGEN
            //DEBE EXISTIR EL REGISTRO EN DTEOC Y EL CAMPO OC_ID DEBE SER DIFERENTE DE NULL
            //PARA LLENAR EL OBJETO $dteoc Y LUEGO ASIGNAR A LA FACTURA LA OC
            if(isset($dteguiadesp->dteoc->oc_id)  and $dteguiadesp->dteoc->oc_id){
                $aux_encontrado = false;
                //PARA NO DUPLICAR LAS OC EN LA TABLA dteoc 
                //PORQUE PUEDEN VENIR DE GUIAS DESP PARCIALIZADAS ENTONCES ME VA A REPETIR ESA GUIA EN dteoc
                //PUEDEN VENIR 3 GUIAS CON LA MISMA ORDEN DE COMPRA
                foreach ($dte->dteocs as $dteoc) {
                    if($dteoc->oc_id == $dteguiadesp->dteoc->oc_id){
                        $aux_encontrado = true;
                        break;
                    }
                }
                if($aux_encontrado == false){
                    $dteoc = new DteOC();
                    $dteoc->dte_id = "";
                    $dteoc->oc_id = $dteguiadesp->dteoc->oc_id;
                    $dteoc->oc_folder = $dteguiadesp->dteoc->oc_folder;
                    $dteoc->oc_file = $dteguiadesp->dteoc->oc_file;
                    $dte->dteocs[] = $dteoc;    
                }
                //$dteoc->save();
            }
    
            foreach($dteguiadesp->dtedets as $dtedetguia){ //RECORRO EL DETALLE DE LA GUIA ORIGEN
                $aux_nrolindet++;
                $dtedet = new DteDet();
                $dtedet->dte_id = ""; //$dte_id;
                $dtedet->dtedet_id = $dtedetguia->id;
                $dtedet->producto_id = $dtedetguia->producto_id;
                $dtedet->nrolindet = $aux_nrolindet;
                $dtedet->vlrcodigo = $dtedetguia->vlrcodigo;
                $dtedet->nmbitem = $dtedetguia->nmbitem;
                $dtedet->dscitem = $dtedetguia->dscitem;
                $dtedet->qtyitem = $dtedetguia->qtyitem;
                $dtedet->unmditem = $dtedetguia->unmditem;
                $dtedet->unidadmedida_id = $dtedetguia->unidadmedida_id;
                $dtedet->prcitem = $dtedetguia->prcitem;
                $dtedet->montoitem = $dtedetguia->montoitem;
                $dtedet->obsdet = $dtedetguia->obsdet;
                $dtedet->itemkg = $dtedetguia->itemkg;
                if($dtedetguia->dtedet_despachoorddet){
                    $dtedet->despachoorddet_id = $dtedetguia->dtedet_despachoorddet->despachoorddet_id;
                    $dtedet->notaventadetalle_id = $dtedetguia->dtedet_despachoorddet->notaventadetalle_id;    
                }
                $dte->dtedets[] = $dtedet;
                //$dtedet->save();

                $Tmntneto += $dtedetguia->montoitem;
                $Tkgtotal += $dtedetguia->itemkg;
                /*
                $dtedet_id = $dtedet->id;
                $dtedet_despachoorddet = new DteDet_DespachoOrdDet();
                $dtedet_despachoorddet->dtedet_id = $dtedet_id;
                $dtedet_despachoorddet->despachoorddet_id = $dtedetguia->dtedet_despachoorddet->despachoorddet_id;
                $dtedet_despachoorddet->notaventadetalle_id = $dtedetguia->dtedet_despachoorddet->notaventadetalle_id;
                $dtedet_despachoorddet->save();
                */
            }
            $dteguiausada = new DteGuiaUsada();
            $dteguiausada->dte_id = $dteguiadesp->id;
            $dteguiausada->usuario_id = auth()->id();
            $dte->dteguiausadas[] = $dteguiausada;
            //$dteguiausada->save();
        }
        //POR EL MOMENTO SOLO MODIFICA EL NUMERO DE OC CUANDO ES UN SOLO NUMERO DE OC
        //LUEGO MODIFICARE EL SISTEMA PARA QUE MUESTRE LAS OC INVOLUCRADAS EN UN GRID PARA QUE MODIFIQUEN LAS OC CORRESPONDIENTES.
        if(count($dte->dteocs) == 1 and isset($request->ocnv_id) and !is_null($request->ocnv_id) and $request->ocnv_id != ""){
            $dte->dteocs[0]->oc_id = $request->ocnv_id;
        }
        if($Tmntneto <= 0){
            return redirect('dtefactura')->with([
                'mensaje'=> "Neto total de factura debe ser mayor a cero" ,
                'tipo_alert' => 'alert-error'
            ]);
        }
        $empresa = Empresa::findOrFail(1);
        $centroeconomico = CentroEconomico::findOrFail($request->centroeconomico_id);
        if($request->foliocontrol_id == 1){
            $Tiva = round(($empresa->iva/100) * $Tmntneto);
            $Tmnttotal = round((($empresa->iva/100) + 1) * $Tmntneto);
            $dte->tasaiva = $dteguiadesp->tasaiva;
            $dte->iva = $Tiva;
            $dte->mnttotal = $Tmnttotal;        
        }
        if($request->foliocontrol_id == 7){
            $dte->tasaiva = 0;
            $dte->iva = 0;
            $dte->mnttotal = $Tmntneto;
        }

        $hoy = date("Y-m-d H:i:s");
        $dte->foliocontrol_id = $request->foliocontrol_id;
        $dte->nrodocto = "";
        $dte->fchemis = date('Y-m-d');
        $dte->fchemisgen = $hoy;
        $dte->fechahora = $hoy;
        $dte->sucursal_id = $centroeconomico->sucursal_id;
        $dte->cliente_id = $cliente->id;
        $dte->comuna_id = $cliente->comunap_id;
        $dte->ciudad_id = $cliente->ciudad_id;
        $dte->vendedor_id = $request->vendedor_id;
        $dte->obs = $request->obs;
        $dte->tipodespacho = 2;
        $dte->indtraslado =  1;
        $dte->mntneto = $Tmntneto;
        $dte->kgtotal = $Tkgtotal;
        $dte->centroeconomico_id = $request->centroeconomico_id;
        $dte->usuario_id = $request->usuario_id;

        //VALIDAR BLOQUEO CLIENTE DESPUES DE QUE SE OBTIENE EL FOLIO
        $arraynotaventa_id = [];
        foreach ($request->notaventadetalle_id as $notaventadetalle_id) {
            if($notaventadetalle_id != "null"){
                $notaventadet = NotaVentaDetalle::findOrFail($notaventadetalle_id);
                if (!in_array($notaventadet->notaventa_id, $arraynotaventa_id)) {
                    $arraynotaventa_id[] = $notaventadet->notaventa_id;
                }    
            }
        }
        $request1 = new Request();
        $request1->merge(['modulo_id' => 11]);
        $request1->request->set('modulo_id', 11);
        $request1->merge(['deldesbloqueo' => 1]);
        $request1->request->set('deldesbloqueo', 1);
        foreach ($arraynotaventa_id as $notaventa_id) {
            $request1->merge(['notaventa_id' => $notaventa_id]);
            $request1->request->set('notaventa_id', $notaventa_id);
            $clibloq = clienteBloqueado($request->cliente_id,0,$request1);
            //NO PUEDO BLOQUEAR PORQUE YA TENGO EL FOLIO
            /* if(!is_null($clibloq["bloqueo"])){   
                return redirect('dtefactura')->with([
                    "mensaje" => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                    "tipo_alert" => "alert-error"
                ]);
            } */
        }
        $modulo = Modulo::get();
        $request1 = new Request();
        $request1->merge(['modulo_id' => 29]);
        $request1->request->set('modulo_id', 29);
        $request1->merge(['deldesbloqueo' => 1]);
        $request1->request->set('deldesbloqueo', 1);
        $clibloq = clienteBloqueado($request->cliente_id,0,$request1);
        
        //*******AQUI ELIMINO TODOS LOS DESBLOQUEOS HACIA ATRAS
        $modulos = Modulo::where("stamodapl",1)->get();
        foreach ($modulos as $modulo) {
            foreach ($arraynotaventa_id as $notaventa_id) {
                $request1 = new Request();
                $request1->merge(['modulo_id' => $modulo->id]);
                $request1->request->set('modulo_id', $modulo->id);
                $request1->merge(['deldesbloqueo' => 1]);
                $request1->request->set('deldesbloqueo', 1);
                $request1->merge(['notaventa_id' => $notaventa_id]);
                $request1->request->set('notaventa_id', $notaventa_id);
                $clibloq = clienteBloqueado($request->cliente_id,0,$request1);    
            }
        }
        //*******FIN: AQUI ELIMINO TODOS LOS DESBLOQUEOS HACIA ATRAS
        //dd($modulos);

        //HASTA AQUI LA VALIDACION 

        $respuesta = Dte::dteSolicitarFolio($dte);
        //$respuesta = Dte::generardteprueba($dte);
        /* $respuesta = [
            'id' => 1,
            'aux_folio' => 723,
        ]; */
        $foliocontrol = Foliocontrol::findOrFail($dte->foliocontrol_id);
        if($respuesta["id"] == 1){
            $dispatcher = DteDet::getEventDispatcher();
            DteDet::unsetEventDispatcher();
            $dtedetCreados = [];
            DB::beginTransaction();
            try {
                $dte->fchemisgen = date("Y-m-d H:i:s");
                $dte->nrodocto = $respuesta["aux_folio"];
                $dteNew = Dte::create($dte->toArray());
                foreach ($dte->dtedets as $dtedet) {
                    $dtedet->dte_id = $dteNew->id;
                    if($dtedet->despachoorddet_id){
                        $despachoorddet_id = $dtedet->despachoorddet_id;
                        $notaventadetalle_id = $dtedet->notaventadetalle_id;
                    }
                    $aux_dtedet = $dtedet->toArray();
                    if($dtedet->despachoorddet_id){
                        unset($aux_dtedet["despachoorddet_id"]); //ELIMINO PARA EVITAR EL ERROR AL INSERTAR A DteDet
                        unset($aux_dtedet["notaventadetalle_id"]); //ELIMINO PARA EVITAR EL ERROR AL INSERTAR A DteDet
                    }

                    $dtedetNew = DteDet::create($aux_dtedet);
                    $dtedetCreados[] = $dtedetNew;
                    $dtedet_id = $dtedetNew->id;
                    if($dtedet->despachoorddet_id){
                        $dtedet_despachoorddet = new DteDet_DespachoOrdDet();
                        $dtedet_despachoorddet->dtedet_id = $dtedet_id;
                        $dtedet_despachoorddet->despachoorddet_id = $despachoorddet_id;
                        $dtedet_despachoorddet->notaventadetalle_id = $notaventadetalle_id;
                        $dtedet_despachoorddet->save();
                    }
                }

                $dtefac->dte_id = $dteNew->id;
                $dtefac->save();

                foreach ($dte->dtedtes as $dtedte) {
                    $dtedteNew = new DteDte();
                    $dtedteNew->dte_id = $dteNew->id;
                    $dtedteNew->dter_id = $dtedte->dter_id;
                    $dtedteNew->dtefac_id = $dteNew->id; 
                    $dtedteNew->save();
                    //RECORRO TODAS LAS GUIAS DE DESPACHO INVOLUCRADAS 
                    if($dtedte->dter->foliocontrol_id == 2 and $dtedte->dteguiadesp->despachoord_id){ //ASEGURO QUE EL DTE SEA GUIA DE DESPACHO foliocontrol_id==2 Y LA GUIA DESP TENGA ORDEN DE DESPACHO
                        //FUNCION QUE ASIGNA A CADA ORDEN DE DESPACHO EL NUMERO, FECHA Y FECHAHORA DE EMISION DE FACTURA 
                        DespachoOrd::guardarfactdesp($dtedteNew);
                    }
                }

                foreach ($dte->dteguiausadas as $dteguiausada) {
                    $dteguiausadaNew = new DteGuiaUsada();
                    $dteguiausadaNew->dte_id = $dteguiausada->dte_id;
                    $dteguiausadaNew->usuario_id = auth()->id();
                    $dteguiausadaNew->save();    
                }

                if(isset($request->ocnv_id) and $request->notaventa_id){
                    //En comentario para evitar que cambie la OC de la NV 22/04/2025
                    //Esto ha traido problemas ya que cuando en facturacion cambian el numero de OC de la NV, se cambia la OC de NV Original y eso acarrea dudas en la Nota de Venta
                    /* $notaventa = NotaVenta::findOrFail($request->notaventa_id);
                    $notaventa->oc_id = $request->ocnv_id;
                    $notaventa->save(); */
                }
                /*
                if($dteguiadesp->dteoc){
                    $dteoc->dte_id = $dteNew->id;
                    $dteoc->save();
                }else{
                    if(isset($request->oc_id) and !is_null($request->oc_id)){
                        if(isset($dteoc)){
                            if ($foto = Dte::setFoto($request->oc_file,$dteNew->id,$request,"DTE",$dteoc->oc_folder)){ //2 ultimos parametros son origen de orden de compra FC Factura y la carpeta donde se guarda la OC
                                $dteoc->dte_id = $dteNew->id;
                                $dteoc->oc_file = $foto;
                                $dteoc->save();
                            }
                        }
                    }    
                }
                */
                //SI LAS OC VIENEN DE LA GUIA DESPACHO, SIEMPRE Y CUANDO LAS GUIAS TENGAS OC
                foreach ($dte->dteocs as $dteoc) {
                    $dteoc->dte_id = $dteNew->id;
                    $dteoc->save();
                }
                //SI LA OC VIENE DIRECTAMENTE DE LA FACTURA, ES DECIR LA(S) GUIA(S) NO TIENE(N) OC, Y SE CARGO LA OC EN LA FACTURA
                if(isset($request->oc_id) and !is_null($request->oc_id)){
                    $dteoc->dte_id = "";
                    $dteoc->oc_id = $request->oc_id;
                    $dteoc->oc_folder = "oc";
                    if ($foto = Dte::setFoto($request->oc_file,$dteNew->id,$request,"DTE",$dteoc->oc_folder)){ //2 ultimos parametros son origen de orden de compra FC Factura y la carpeta donde se guarda la OC
                        $dteoc->dte_id = $dteNew->id;
                        $dteoc->oc_file = $foto;
                        $dteoc->save();
                    }
                }
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                DteDet::setEventDispatcher($dispatcher);
                Log::error('DteFactura guardar error: ' . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]);
                return redirect()->back()->with([
                    'mensaje' => 'Error al guardar factura: ' . $e->getMessage(),
                    'tipo_alert' => 'alert-error'
                ])->withInput();
            }
            DteDet::setEventDispatcher($dispatcher);
            foreach ($dtedetCreados as $det) {
                DocInsumoDetService::syncFromDetalle($det, 'DTE');
            }
            $foliocontrol->bloqueo = 0;
            $foliocontrol->ultfoliouti = $dteNew->nrodocto;
            $foliocontrol->save();

            $aux_foliosdisp = $foliocontrol->ultfoliohab - $foliocontrol->ultfoliouti;
            $dte = Dte::findOrFail($dteNew->id);
            $respuesta = Dte::subirDteSii($dte);
            /* if($respuesta["id"] == 1){
                Dte::guardarPdfXmlSii($dte->nrodocto,$foliocontrol,$respuesta["Carga_TXTDTE"]);
            } */
            Dte::subirSisCobranza($dte);
            if($aux_foliosdisp <= $foliocontrol->folmindisp){
                $aux_mensaje = "Factura creada con exito. Quedan $aux_foliosdisp folios disponibles!";
                $aux_tipo_alert = 'alert-error';
            }else{
                $aux_mensaje = 'Factura creada con exito.';
                $aux_tipo_alert = 'alert-success';
            }
            /* if($dteNew->cliente->clientedesbloqueado){
                $clientedesbloqueado_id = $dteNew->cliente->clientedesbloqueado->id;
                if (ClienteDesBloqueado::destroy($clientedesbloqueado_id)) {
                    //Despues de eliminar actualizo el campo usuariodel_id=usuario que elimino el registro
                    $clientedesbloqueado = ClienteDesBloqueado::withTrashed()->findOrFail($clientedesbloqueado_id);
                    $clientedesbloqueado->usuariodel_id = auth()->id();
                    $clientedesbloqueado->save();
                }
            } */

            return redirect('dtefactura')->with([
                'mensaje'=> $aux_mensaje,
                'tipo_alert' => $aux_tipo_alert
            ]);
        }else{
            /* $foliocontrol->bloqueo = 0;
            $foliocontrol->save(); */
            return redirect('dtefactura')->with([
                'mensaje'=>$respuesta["mensaje"] ,
                'tipo_alert' => 'alert-error'
            ]);
        }
    }

    public function diagnosticar(Request $request)
    {
        can('guardar-dte-factura-gd');

        $pasos = [];
        DB::beginTransaction();
        try {
            // Paso 1: Guías seleccionadas
            $aux_arrayselgd = explode(",", $request->selectguiadesp ?? '');
            $aux_arrayselgd = array_filter($aux_arrayselgd);
            $pasos[] = ['paso' => 'Guías de Despacho seleccionadas', 'ok' => count($aux_arrayselgd) > 0, 'detalle' => 'IDs: ' . implode(', ', $aux_arrayselgd)];
            if (count($aux_arrayselgd) === 0) {
                DB::rollBack();
                return response()->json(['ok' => false, 'resultado' => 'Diagnóstico fallido', 'nota' => 'Sin guías seleccionadas.', 'pasos' => $pasos]);
            }

            // Paso 2: updated_at de cada guía
            foreach ($aux_arrayselgd as $valor) {
                $indice = array_search($valor, $request->dte_idGD ?? [], false);
                $dteguiadesp = Dte::findOrFail($valor);
                $updatedOk = ($request->updated_atGD[$indice] == $dteguiadesp->updated_at);
                $pasos[] = ['paso' => "updated_at guía ID=$valor", 'ok' => $updatedOk, 'detalle' => "Request: {$request->updated_atGD[$indice]} | BD: {$dteguiadesp->updated_at}"];
                if (!$updatedOk) {
                    DB::rollBack();
                    return response()->json(['ok' => false, 'resultado' => 'Diagnóstico fallido', 'nota' => 'Registro modificado por otro usuario.', 'pasos' => $pasos]);
                }
            }

            // Paso 3: Items y foliocontrol
            $cont_producto = count($request->producto_id ?? []);
            $foliocontrol  = Foliocontrol::findOrFail(1);
            $overMax = $cont_producto > $foliocontrol->maxitemxdoc;
            $pasos[] = ['paso' => 'Items y foliocontrol', 'ok' => $cont_producto > 0 && !$overMax, 'detalle' => "Items=$cont_producto, max={$foliocontrol->maxitemxdoc}, foliocontrol_id=1"];
            if ($cont_producto <= 0 || $overMax) {
                DB::rollBack();
                return response()->json(['ok' => false, 'resultado' => 'Diagnóstico fallido', 'nota' => '', 'pasos' => $pasos]);
            }

            // Paso 4: Tipo documento
            $tipoOk = ($request->foliocontrol_id == 1);
            $pasos[] = ['paso' => 'Tipo documento', 'ok' => $tipoOk, 'detalle' => "foliocontrol_id enviado: {$request->foliocontrol_id} — debe ser 1 (Factura)"];
            if (!$tipoOk) {
                DB::rollBack();
                return response()->json(['ok' => false, 'resultado' => 'Diagnóstico fallido', 'nota' => '', 'pasos' => $pasos]);
            }

            // Paso 5: Cliente
            $cliente = Cliente::findOrFail($request->cliente_id);
            $pasos[] = ['paso' => 'Cliente', 'ok' => true, 'detalle' => "ID={$cliente->id}, {$cliente->razonsocial}"];

            // Paso 6: Acumular totales desde guías
            $empresa     = Empresa::findOrFail(1);
            $centroeconomico = CentroEconomico::findOrFail($request->centroeconomico_id);
            $Tmntneto    = 0;
            $Tkgtotal    = 0;
            $aux_nrolindet = 0;
            $dtedtes_info = [];
            $dteocs_ids   = [];

            foreach ($aux_arrayselgd as $dter_id) {
                $dteguia = Dte::findOrFail($dter_id);
                foreach ($dteguia->dtedets as $dtedetguia) {
                    $aux_nrolindet++;
                    $Tmntneto += $dtedetguia->montoitem;
                    $Tkgtotal += $dtedetguia->itemkg;
                }
                $dtedtes_info[] = $dter_id;
                if (isset($dteguia->dteoc->oc_id) && $dteguia->dteoc->oc_id && !in_array($dteguia->dteoc->oc_id, $dteocs_ids)) {
                    $dteocs_ids[] = $dteguia->dteoc->oc_id;
                }
            }
            $Tiva      = round(($empresa->iva / 100) * $Tmntneto);
            $Tmnttotal = round((($empresa->iva / 100) + 1) * $Tmntneto);
            $pasos[] = ['paso' => 'Totales desde guías', 'ok' => $Tmntneto > 0, 'detalle' => "Neto=$Tmntneto, IVA=$Tiva, Total=$Tmnttotal, Items=$aux_nrolindet"];
            if ($Tmntneto <= 0) {
                DB::rollBack();
                return response()->json(['ok' => false, 'resultado' => 'Diagnóstico fallido', 'nota' => '', 'pasos' => $pasos]);
            }

            // Paso 7: Mock folio
            $pasos[] = ['paso' => 'Solicitar folio (simulado)', 'ok' => true, 'detalle' => 'Folio ficticio 9999 — no consume folios reales'];

            // Paso 8: Crear DTE
            $hoy = date("Y-m-d H:i:s");
            $dteNew = Dte::create([
                'foliocontrol_id'    => 1,
                'nrodocto'           => 9999,
                'fchemis'            => date('Y-m-d'),
                'fchemisgen'         => $hoy,
                'fechahora'          => $hoy,
                'sucursal_id'        => $centroeconomico->sucursal_id,
                'cliente_id'         => $cliente->id,
                'comuna_id'          => $cliente->comunap_id,
                'ciudad_id'          => $cliente->ciudad_id,
                'vendedor_id'        => $request->vendedor_id,
                'obs'                => $request->obs,
                'tipodespacho'       => 2,
                'indtraslado'        => 1,
                'mntneto'            => $Tmntneto,
                'tasaiva'            => $empresa->iva,
                'iva'                => $Tiva,
                'mnttotal'           => $Tmnttotal,
                'kgtotal'            => $Tkgtotal,
                'centroeconomico_id' => $request->centroeconomico_id,
                'usuario_id'         => $request->usuario_id,
            ]);
            $pasos[] = ['paso' => 'Crear DTE', 'ok' => true, 'detalle' => "DTE ID={$dteNew->id} (ficticio, rollback al final)"];

            // Paso 9: DteDet desde guías
            $aux_nrolindet = 0;
            foreach ($aux_arrayselgd as $dter_id) {
                $dteguia = Dte::findOrFail($dter_id);
                foreach ($dteguia->dtedets as $dtedetguia) {
                    $aux_nrolindet++;
                    $dtedetNew = DteDet::create([
                        'dte_id'          => $dteNew->id,
                        'dtedet_id'       => $dtedetguia->id,
                        'producto_id'     => $dtedetguia->producto_id,
                        'nrolindet'       => $aux_nrolindet,
                        'vlrcodigo'       => $dtedetguia->vlrcodigo,
                        'nmbitem'         => $dtedetguia->nmbitem,
                        'dscitem'         => $dtedetguia->dscitem,
                        'qtyitem'         => $dtedetguia->qtyitem,
                        'unmditem'        => $dtedetguia->unmditem,
                        'unidadmedida_id' => $dtedetguia->unidadmedida_id,
                        'prcitem'         => $dtedetguia->prcitem,
                        'montoitem'       => $dtedetguia->montoitem,
                        'obsdet'          => $dtedetguia->obsdet,
                        'itemkg'          => $dtedetguia->itemkg,
                    ]);
                    if ($dtedetguia->dtedet_despachoorddet) {
                        DteDet_DespachoOrdDet::create([
                            'dtedet_id'           => $dtedetNew->id,
                            'despachoorddet_id'   => $dtedetguia->dtedet_despachoorddet->despachoorddet_id,
                            'notaventadetalle_id' => $dtedetguia->dtedet_despachoorddet->notaventadetalle_id,
                        ]);
                    }
                }
            }
            $pasos[] = ['paso' => 'Crear DteDet', 'ok' => true, 'detalle' => "$aux_nrolindet item(s) procesados desde " . count($aux_arrayselgd) . " guía(s)"];

            // Paso 10: DteFac
            $dtefac = DteFac::create([
                'dte_id'       => $dteNew->id,
                'hep'          => $request->hep,
                'notped'       => $request->notped,
                'formapago_id' => $cliente->formapago_id,
                'fchvenc'      => date('Y-m-d', strtotime(date('Y-m-d') . "+ " . $cliente->plazopago->dias . " days")),
            ]);
            $pasos[] = ['paso' => 'Crear DteFac', 'ok' => true, 'detalle' => "ID={$dtefac->id}"];

            // Paso 11: DteDte (relación guía→factura)
            foreach ($aux_arrayselgd as $dter_id) {
                DteDte::create([
                    'dte_id'    => $dteNew->id,
                    'dter_id'   => $dter_id,
                    'dtefac_id' => $dteNew->id,
                ]);
            }
            $pasos[] = ['paso' => 'Crear DteDte', 'ok' => true, 'detalle' => count($aux_arrayselgd) . " relación(es) guía→factura"];

            // Paso 12: DteGuiaUsada
            foreach ($aux_arrayselgd as $dter_id) {
                DteGuiaUsada::create([
                    'dte_id'    => $dter_id,
                    'usuario_id' => auth()->id(),
                ]);
            }
            $pasos[] = ['paso' => 'Crear DteGuiaUsada', 'ok' => true, 'detalle' => count($aux_arrayselgd) . " registro(s)"];

        } catch (\Exception $e) {
            DB::rollBack();
            $pasos[] = ['paso' => 'Excepción', 'ok' => false, 'detalle' => $e->getMessage()];
            return response()->json([
                'ok'        => false,
                'resultado' => 'Error en diagnóstico',
                'nota'      => 'Se hizo rollback. No se guardó nada.',
                'pasos'     => $pasos,
            ]);
        }

        DB::rollBack();
        return response()->json([
            'ok'        => true,
            'resultado' => 'Diagnóstico exitoso',
            'nota'      => 'Todos los pasos OK. Rollback aplicado — no se guardó nada ni se consumieron folios reales.',
            'pasos'     => $pasos,
        ]);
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

    public function totalizarindex(){
        $respuesta = array();
        $datas = consultaindex();
        $kgtotal = 0;
        //$aux_totaldinero = 0;
        foreach ($datas as $data) {
            $kgtotal += $data->kgtotal;
            //$aux_totaldinero += $data->subtotal;
        }
        $respuesta['kgtotal'] = $kgtotal;
        //$respuesta['aux_totaldinero'] = $aux_totaldinero;
        return $respuesta;
    }

    public function listarguiadesp()
    {
        can('listar-orden-despacho');
        $clientesArray = Cliente::clientesxUsuario();
        $clientes = $clientesArray['clientes'];
        $vendedor_id = $clientesArray['vendedor_id'];
        $sucurArray = $clientesArray['sucurArray'];

        $giros = Giro::orderBy('id')->get();
        $areaproduccions = AreaProduccion::orderBy('id')->get();
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $fechaAct = date("d/m/Y");
        $tablashtml['comunas'] = Comuna::selectcomunas();
        $tablashtml['vendedores'] = Vendedor::selectvendedores();
        $tablashtml['sucursales'] = Sucursal::orderBy('id')
                                    ->whereIn('sucursal.id', $sucurArray)
                                    ->get();
        $tablashtml['centroeconomicos'] = CentroEconomico::orderBy('id')->get();
        return view('dtefactura.listarguiadesp', compact('giros','areaproduccions','tipoentregas','fechaAct','tablashtml'));
    }

    public function listarguiadesppage(Request $request){
        $request->merge(['aux_condindtraslado' => "indtraslado != 6"]);
        $datas = Dte::consultalistarguiadesppage($request);
        //dd($datas);
        return datatables($datas)->toJson();
    }

    public function listardtedet(Request $request){
        $datas = Dte::consultadtedet($request);
        return $datas;
    }

    public function procesar(Request $request)
    {
        if ($request->ajax()) {
            $request->merge(['deldesbloqueo' => 1]);
            $request->request->set('deldesbloqueo', 1);
            return Dte::procesarDTE($request);
        }
    }

    public function estadoDTE(Request $request)
    {
        $empresa = Empresa::findOrFail(1);
        $soap = new SoapController();
        $dte = Dte::findOrFail($request->dte_id);
        $Estado_DTE = $soap->Estado_DTE($empresa->rut,$dte->foliocontrol->tipodocto,$dte->nrodocto);
        //$Estado_DTE = $soap->Estado_DTE($empresa->rut,"200",$dte->nrodocto);
        $mensaje = "";
        if($Estado_DTE->Estatus == 3){
            $mensaje = $Estado_DTE->MsgEstatus . " Nro: " . $dte->nrodocto;
        }else{
            $mensaje =  $Estado_DTE->DescEstado . " Nro: " . $dte->nrodocto;
        }
        return response()->json([
            'id' => 0,
            'mensaje' => $Estado_DTE->DescEstado . " Nro: " . $dte->nrodocto,
            'tipo_alert' => 'error'
        ]);    
    
    }

    public function anular(Request $request)
    {
        $request->request->add(['obs' => "Factura anulada."]);
        $request->request->add(['motanul_id' => 5]);
        $request->request->add(['moddevgiadesp_id' => "FC"]);
        return Dte::anulardte($request);

        //PROCESO DE ANULAR DTE SIN HABER ASIGNADO O GENERADO UN NUMERO DE DTE (DOCUMENTO TRIBUTARIO LELECTRONICO)
        //dd($request);
        $dte = Dte::findOrFail($request->dte_id);
        if($request->updated_at != $dte->updated_at){
            return response()->json([
                'id' => 0,
                'mensaje'=>'Registro no puede editado, fué modificado por otro usuario.',
                'tipo_alert' => 'error'
            ]);
        }
        $dte->updated_at = date("Y-m-d H:i:s"); //ACTUALIZO LA FECHA PARA EVITAR QUE OTRO USUARIO HAGA ALGO SOBRE EL REGISTRO MODIFICADO

        //INSERTO UN REGISTRO EN DTE ANULADAS
        $dteanul = new DteAnul();
        $dteanul->dte_id = $request->dte_id;
        if(isset($request->obs)){
            $dteanul->obs = $request->obs;
            $dteanul->motanul_id = $request->motanul_id;
            $dteanul->moddevgiadesp_id = $request->moddevgiadesp_id;

        }else{
            $dteanul->obs = "Factura anulada.";
            $dteanul->motanul_id = 5;
            $dteanul->moddevgiadesp_id = "FC";    
        }
        $dteanul->usuario_id = auth()->id();

        //SI ES FACTURA ELIMINO LOS REGISTROS EN DTEGUIAUSADA
        if($dteanul->moddevgiadesp_id == "FC"){
            foreach ($dte->dtedtes as $dtedte) {
                //DteDte::destroy($dtedte->id); //ELIMINO LAS GUIAS ASOCIADAS A LA FACTURA
                DteGuiaUsada::destroy($dtedte->dter->dteguiausada->id); //ELIMINO LAS GUIAS USADAS POR LA FACTURA
            }    
        }
        if($dte->save() and $dteanul->save()){
            return response()->json([
                'id' => 1,
                'mensaje'=>'Registro procesado con exito.',
                'tipo_alert' => 'success'
            ]);
        }else{
            return response()->json([
                'id' => 0,
                'mensaje'=>'Ocurrio un error al intentan Guardar el registro.',
                'tipo_alert' => 'error'
            ]);
        }
    }

    public function buscarfactura(Request $request)
    {  
        if($request->ajax()){
            $respuesta = array();
            $sql = "SELECT dte.id as dte_id,dte.fchemis,dte.fechahora,dte.centroeconomico_id,dte.vendedor_id,
            dte.obs,dte.indtraslado,dte.updated_at,dtefac.hep,dtefac.formapago_id,dtefac.fchvenc,
            cliente.id as cliente_id,cliente.rut,cliente.razonsocial,
            cliente.telefono,cliente.email,cliente.direccion,cliente.contactonombre,
            cliente.formapago_id,cliente.plazopago_id,cliente.giro_id,cliente.giro,cliente.regionp_id,
            cliente.provinciap_id,cliente.comunap_id,
            clientebloqueado.descripcion,comuna.nombre as comuna_nombre,provincia.nombre as provincia_nombre,
            formapago.descripcion as formapago_desc,plazopago.dias as plazopago_dias
            FROM dte INNER JOIN cliente
            ON dte.cliente_id  = cliente.id AND ISNULL(dte.deleted_at) AND ISNULL(cliente.deleted_at)
            INNER JOIN dtefac
            on dte.id = dtefac.dte_id
            LEFT JOIN clientebloqueado
            ON dte.cliente_id = clientebloqueado.cliente_id AND ISNULL(clientebloqueado.deleted_at)
            left join comuna
            ON cliente.comunap_id=comuna.id and isnull(comuna.deleted_at)
            left join provincia
            ON cliente.provinciap_id=provincia.id and isnull(provincia.deleted_at)
            INNER JOIN formapago
            ON  cliente.formapago_id = formapago.id and isnull(formapago.deleted_at)
            INNER JOIN plazopago
            ON  cliente.plazopago_id = plazopago.id and isnull(plazopago.deleted_at)
            WHERE dte.foliocontrol_id=1 
            AND dte.nrodocto = $request->nrodocto
            AND dte.id NOT IN (SELECT dteanul.dte_id FROM dteanul WHERE ISNULL(dteanul.deleted_at))
            AND dte.statusgen = 1
            ORDER BY dte.id desc;";
            $dte = DB::select($sql);
            $respuesta['dte'] = $dte;
            //dd($dte[0]->id);
            if(count($dte) > 0){
                $sql = "SELECT dtedet.id,dtedet.dte_id,dtedet.nrolindet,dtedet.producto_id,dtedet.nmbitem,
                dtedet.qtyitem,dtedet.unmditem,dtedet.unidadmedida_id,dtedet.prcitem,dtedet.montoitem,dtedet.obsdet,
                dtedet.itemkg
                FROM dtedet
                WHERE dtedet.dte_id = " . $dte[0]->dte_id .
                " ORDER BY dtedet.nrolindet;";


                $dtedetfact = DB::select($sql);
                $respuesta['dtedetfact'] = $dtedetfact;
                $dtefact = Dte::findOrFail($dte[0]->dte_id);
                $dtefactdets = $dtefact->dtedets;
                foreach ($dtefact->dtedtefacasosiadas as $dtedtefacasosiada) {
                    //BUSCO TODOS LOS DTE RELACIONADOS A LA FACTURA EXCLUYENDO LA FACTURA ORIGINAL
                    if($dtedtefacasosiada->dte_id != $dtefact->id){ //EXCLUYO LA MISMA FACTURA
                        //ME UBICO EN EL DTE RELACIONADO
                        $dteNCND = Dte::findOrFail($dtedtefacasosiada->dte_id);
                        if(is_null($dteNCND->dteanul)){
                            $operador = 1;
                            if($dteNCND->foliocontrol_id == 5){
                                $operador = -1;
                            }
                            foreach ($dteNCND->dtedets as $dteNCNDdet) {
                                for ($i=0; $i < count($dtefactdets); $i++) { 
                                    if($dteNCNDdet->producto_id == $dtefactdets[$i]->producto_id){
                                        $dtefactdets[$i]->qtyitem += ($dteNCNDdet->qtyitem * $operador);
                                        $dtefactdets[$i]->montoitem += ($dteNCNDdet->montoitem * $operador);
                                        if($dtefactdets[$i]->montoitem <= 0){ //SI EL REGISTRO QUEDO EN CERO 0 LO ELIMINO DE LO QUE ENVIO
                                            unset($dtefactdets[$i]);
                                        }else{
                                            if($dtefactdets[$i]->qtyitem <= 0){
                                                $dtefactdets[$i]->qtyitem = 1;
                                                $dtefactdets[$i]->prcitem = $dtefactdets[$i]->montoitem;
                                            }    
                                        }
                                    }
                                }
                                //dd($i);
                            }
                        }
                    }
                }
                $respuesta['dtefacdet'] = $dtefactdets->toArray();
            }
            return $respuesta;
        }        
    }

    public function staverfacdesp(Request $request){
        //dd($request);
        if($request->ajax()){
            $dte = Dte::findOrFail($request->dte_id);
            if($request->updated_at != $dte->updated_at){
                return response()->json([
                    'error' => 1,
                    'mensaje'=>'No se actualizaron los datos, registro fue modificado por otro usuario!',
                    'tipo_alert' => 'error'
                ]);
            }
            if($request->dtefac_updated_at != $dte->dtefac->updated_at){
                return response()->json([
                    'error' => 1,
                    'mensaje'=>'No se actualizaron los datos, registro fue modificado por otro usuario!',
                    'tipo_alert' => 'error'
                ]);
            }
            $staverfacdesp = 0;
            if($request->staverfacdesp =="true"){
                $staverfacdesp = 1;
            }
            $dte->dtefac->staverfacdesp = $staverfacdesp;
            if($dte->dtefac->save()){
                return response()->json([
                    'error' => 0,
                    'mensaje'=>'Registro guardado con exito!',
                    'dtefac_updated_at' => date("Y-m-d H:i:s", strtotime($dte->dtefac->updated_at)),
                    'tipo_alert' => 'success'
                ]);
            }else{
                return response()->json([
                    'error' => 1,
                    'mensaje'=>'Error al guardar!',
                    'tipo_alert' => 'error'
                ]);
            }
        }
    }

    public function devolverguiadesp(Request $request){
        if ($request->ajax()) {
            $dte = Dte::findOrFail($request->dte_id);
            if($request->updated_at != $dte->updated_at){
                return response()->json([
                    'status' => 0,
                    'id' => 0,
                    'error' => '0',
                    'title' => '',
                    'mensaje' => 'Registro fué modificado por otro usuario.',
                    'tipo_alert' => 'error'
                ]);
            }
            //SI NO TIENE ID DE ORDEN DE DESPACHO ESO QUIERE DECIR QUE NO SE DEBE HACER NADA CON EL INVENTARIO
            //LA GUIA DESPACHO ES GUIA DIRECTA
            if(!is_null($request->id)){
                $despachoord = DespachoOrd::findOrFail($request->id);
                if($request->despordupdated_at != $despachoord->updated_at){
                    return response()->json([
                        'status' => 0,
                        'id' => 0,
                        'error' => '0',
                        'title' => '',
                        'mensaje' => 'Registro fué modificado por otro usuario.',
                        'tipo_alert' => 'error'
                    ]);
                }
                $annomes = date("Ym");
                if($request->pantalla_origen == 1){
                    $invmodulo = InvMovModulo::where("cod","ORDDESP")->get();
                    if(count($invmodulo) == 0){
                        return response()->json([
                            'status'=>'0',
                            'id' => 0,
                            'error' => '0',
                            'title' => '',    
                            'mensaje'=> "No existe modulo ORDDESP",
                            'tipo_alert' => 'error'
                        ]);
                    }
                    $invmoduloBod = InvMovModulo::findOrFail($invmodulo[0]->id);
                    $aux_DespachoBodegaId = $invmoduloBod->invmovmodulobodents[0]->id; //Id Bodega Despacho (La bodega despacho debe ser unica)
                    validarSiExisteBodega($despachoord,$invmoduloBod);
    
                    foreach ($despachoord->despachoorddets as $despachoorddet) {
                        //ESTO DEBE IR EN EL PROYECTO FINAL
                        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                            $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                            $aux_bodegadespacho_id = 0;
                            foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                //BUSCAR BODEGA DESPACHO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                    $aux_bodegadespacho_id = $invmovmodulobodent->id;
                                    $requestProd = new Request();
                                    $requestProd["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                                    $requestProd["invbodega_id"] = $aux_bodegadespacho_id;
                                    $requestProd["tipo"] = 2;
                                    $arrayExistencia = InvBodegaProducto::existencia($requestProd);
                                    $existencia = $arrayExistencia["stock"]["cant"];
                                    $existencia += $oddetbodprod->cant;
                                    //$aux_respuesta = InvBodegaProducto::validarExistenciaStock($despachoorddet->despachoorddet_invbodegaproductos,$aux_bodegadespacho_id);
                                    if($existencia < 0){
                                        //$aux_bandera = $aux_respuesta["bandera"];
                                        return response()->json([
                                            'status'=>'0',
                                            'id' => 0,
                                            'error' => '0',
                                            'title' => '',                    
                                            'mensaje'=> "Sin Stock Sucursal: " . $invmovmodulobodent->sucursal->nombre . ", Bodega: " . $oddetbodprod->invbodegaproducto->invbodega->nombre . ". Id: " . $requestProd["producto_id"] . ", Nombre: " . $oddetbodprod->invbodegaproducto->producto->nombre . ", Stock: " . $arrayExistencia["stock"]["cant"] . " Mov: " . $oddetbodprod->cant,
                                            'tipo_alert' => 'error'
                                        ]);
                                    }    
                                }
                            }
                            if($aux_bodegadespacho_id == 0){
                                return response()->json([
                                    'status'=>'0',
                                    'id' => 0,
                                    'error' => '0',
                                    'title' => '',            
                                    'mensaje'=> "No existe Bodega Despacho de Salida en modulo invmodulo: " . $invmoduloBod->nombre . ". Debe ser creada. ",
                                    'tipo_alert' => 'error'
                                ]);         
                            }
                            if ($oddetbodprod->invbodegaproducto->invbodega->tipo == 1){ //Si = 1 Bodega de Picking
                                /***VALIDO QUE EXISTA AL MENOS UNA BODEGA CON CANT MAYOR A CERO.
                                 * Mas abajo, al registrar la entrada a Picking, se toma la PRIMERA
                                 * bodega con (cant * -1) > 0 y se corta con break; por lo tanto aqui
                                 * basta con que exista una. Antes se exigia que TODAS cumplieran, lo
                                 * que bloqueaba la devolucion cuando alguna bodega del item ya tenia
                                 * cant = 0 por haber liberado su picking (su valor pasa a cantex),
                                 * aun habiendo otra bodega perfectamente valida para el enlace. */
                                $aux_existeBodConCant = false;
                                foreach($oddetbodprod->despachoorddet->despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                                    if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                                        $aux_existeBodConCant = true;
                                        break;
                                    }
                                }
                                if(!$aux_existeBodConCant){
                                    return response()->json([
                                        'status'=>'0',
                                        'id' => 0,
                                        'error' => '0',
                                        'title' => '',
                                        'mensaje'=> "Ninguna bodega del item tiene cantidad pendiente en la solicitud (cant <= 0 en todas). despachosoldet_id: " . $oddetbodprod->despachoorddet->despachosoldet_id,
                                        'tipo_alert' => 'error'
                                    ]);
                                }
                            }
                        }
                        //ESTO DEBE IR EN EL PROYECTO FINAL
                    }
                    $invmov_array = array();
                    $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                    $invmov_array["annomes"] = $annomes;
                    $invmov_array["desc"] = "Salida por anular aprobación de OD / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                    $invmov_array["obs"] = "Salida por anular aprobación de OD / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                    $invmov_array["invmovmodulo_id"] = $invmoduloBod->id; //Orden de Despacho
                    $invmov_array["idmovmod"] = $request->id;
                    $invmov_array["invmovtipo_id"] = 2;
                    $invmov_array["sucursal_id"] = $despachoord->notaventa->sucursal_id;
                    $invmov_array["usuario_id"] = auth()->id();
                    $arrayinvmov_id = array();
                    
                    $invmov = InvMov::create($invmov_array);
                    array_push($arrayinvmov_id, $invmov->id);
                    foreach ($despachoord->despachoorddets as $despachoorddet) {
                        // Trazabilidad de lote: si este ítem quedó vinculado a lotes de
                        // producción (despachoorddet_opdetregprod, poblada al aprobar la guía),
                        // se revierte por lote en vez de un movimiento agregado sin trazabilidad.
                        $lotesAsignados = DespachoOrdDet_OpDetRegProd::where('despachoorddet_id', $despachoorddet->id)->get();

                        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                            //ESTO DEBE IR EN EL PROYECTO FINAL
                            $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id;
                            foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                                //BUSCAR BODEGA DESPACHO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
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

                            $aux_restoSinLote = null; // sobrante de esta bodega que no viene de un lote
                            if ($lotesAsignados->isNotEmpty()) {
                                /* Un acumulador por recorrido: cuanto queda por revertir de cada lote.
                                   La clave lleva el id del item, asi vale entre las bodegas de un mismo
                                   item sin mezclarse con los demas. */
                                if (!isset($aux_loteSaldoAnulSal)) { $aux_loteSaldoAnulSal = []; }
                                /* Lo que falta revertir de ESTA bodega, en positivo. Acota los lotes a lo
                                   que la bodega realmente movio y evita revertir dos veces un lote que
                                   esta repartido en varias bodegas del mismo item. */
                                $aux_pendBodega = abs((float) $oddetbodprod->cant);
                                $aux_signoBod   = $oddetbodprod->cant < 0 ? -1 : 1;
                                foreach ($lotesAsignados as $loteAsig) {
                                    if ($aux_pendBodega <= 0.01) {
                                        break;
                                    }
                                    $aux_clvLote = $despachoorddet->id . '-' . $loteAsig->id;
                                    if (!isset($aux_loteSaldoAnulSal[$aux_clvLote])) {
                                        $aux_loteSaldoAnulSal[$aux_clvLote] = (float) $loteAsig->cant;
                                    }
                                    $aux_tomaLote = min($aux_loteSaldoAnulSal[$aux_clvLote], $aux_pendBodega);
                                    if ($aux_tomaLote <= 0) {
                                        continue;
                                    }
                                    /* Los kilos siguen la proporcion de las unidades revertidas */
                                    $aux_kgLote = ((float) $loteAsig->cant) > 0
                                        ? round(((float) $loteAsig->cantkg) * $aux_tomaLote / ((float) $loteAsig->cant), 2)
                                        : (float) $loteAsig->cantkg;
                                    $aux_loteSaldoAnulSal[$aux_clvLote] -= $aux_tomaLote;
                                    $aux_pendBodega     -= $aux_tomaLote;
                                    $cantLote   = $aux_tomaLote * $aux_signoBod;
                                    $cantkgLote = $aux_kgLote   * $aux_signoBod;
                                    if ($cantLote == 0) {
                                        continue;
                                    }
                                    $invmovdetLote = InvMovDet::create([
                                        "invbodegaproducto_id" => $invbodegaproducto->id,
                                        "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                        "invbodega_id"         => $aux_bodegadespacho_id,
                                        "sucursal_id"          => $invbodegaproducto->invbodega->sucursal_id,
                                        "unidadmedida_id"      => $despachoorddet->notaventadetalle->unidadmedida_id,
                                        "invmovtipo_id"        => 2,
                                        "cant"                 => $cantLote,
                                        "cantgrupo"            => $cantLote,
                                        "cantxgrupo"           => 1,
                                        "peso"                 => $despachoorddet->notaventadetalle->producto->peso,
                                        "cantkg"               => $cantkgLote,
                                        "invmov_id"            => $invmov->id,
                                    ]);
                                    InvMovDetOpDetRegProd::create([
                                        'invmovdet_id'    => $invmovdetLote->id,
                                        'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                    ]);
                                    InvMovDet_BodOrdDesp::create([
                                        'invmovdet_id'                        => $invmovdetLote->id,
                                        'despachoorddet_invbodegaproducto_id' => $oddetbodprod->id,
                                    ]);
                                }
                            /* El sobrante sin lote tambien tiene que revertirse, con el movimiento
                               agregado de abajo. Con la bodega igual a la suma de sus lotes -el caso de
                               siempre- esto queda en 0 y el flujo termina aqui igual que antes. */
                            if ($aux_pendBodega <= 0.01) {
                                continue;
                            }
                            $aux_restoSinLote = round($aux_pendBodega * $aux_signoBod, 2);
                            }

                            $array_invmovdet = $oddetbodprod->attributesToArray();
                            /* Si hubo lotes, el agregado revierte solo el sobrante sin lote */
                            if ($aux_restoSinLote !== null) {
                                $array_invmovdet["cant"] = $aux_restoSinLote;
                            }
                            $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto->id;
                            $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                            $array_invmovdet["invbodega_id"] = $aux_bodegadespacho_id;
                            $array_invmovdet["sucursal_id"] = $invbodegaproducto->invbodega->sucursal_id;
                            $array_invmovdet["unidadmedida_id"] = $despachoorddet->notaventadetalle->unidadmedida_id;
                            $array_invmovdet["invmovtipo_id"] = 2;
                            $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                            $array_invmovdet["cantxgrupo"] = 1;
                            $array_invmovdet["peso"] = $despachoorddet->notaventadetalle->producto->peso;
                            $array_invmovdet["cantkg"] = ($despachoorddet->notaventadetalle->totalkilos / $despachoorddet->notaventadetalle->cant) * $array_invmovdet["cant"];
                            $array_invmovdet["invmov_id"] = $invmov->id;
                            $invmovdet = InvMovDet::create($array_invmovdet);
                            $invmovdet_bodorddesp = InvMovDet_BodOrdDesp ::create([
                                'invmovdet_id' => $invmovdet->id,
                                'despachoorddet_invbodegaproducto_id' => $oddetbodprod->id
                            ]);

                        }
                    }
                    $invmov_array = array();
                    $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                    $invmov_array["annomes"] = $annomes;
                    //DGD: DEVOLVER DESDE GUIA DE DESPACHO
                    $invmov_array["desc"] = "Entrada por anular aprobacion de OD DGD/ NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                    $invmov_array["obs"] = "Entrada por anular aprobacion de OD DGD/ NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                    $invmov_array["invmovmodulo_id"] = $invmoduloBod->id; //Orden de Despacho
                    $invmov_array["idmovmod"] = $request->id;
                    $invmov_array["invmovtipo_id"] = 1;
                    $invmov_array["sucursal_id"] = $despachoord->notaventa->sucursal_id;
                    $invmov_array["usuario_id"] = auth()->id();
                    
                    $invmov = InvMov::create($invmov_array);
                    array_push($arrayinvmov_id, $invmov->id);
                    foreach ($despachoord->despachoorddets as $despachoorddet) {
                        $lotesAsignados = DespachoOrdDet_OpDetRegProd::where('despachoorddet_id', $despachoorddet->id)->get();

                        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                            $aux_restoSinLote = null; // sobrante de esta bodega que no viene de un lote
                            if ($lotesAsignados->isNotEmpty()) {
                                /* Un acumulador por recorrido: cuanto queda por revertir de cada lote.
                                   La clave lleva el id del item, asi vale entre las bodegas de un mismo
                                   item sin mezclarse con los demas. */
                                if (!isset($aux_loteSaldoAnulEnt)) { $aux_loteSaldoAnulEnt = []; }
                                /* Lo que falta revertir de ESTA bodega, en positivo. Acota los lotes a lo
                                   que la bodega realmente movio y evita revertir dos veces un lote que
                                   esta repartido en varias bodegas del mismo item. */
                                $aux_pendBodega = abs((float) $oddetbodprod->cant);
                                $aux_signoBod   = $oddetbodprod->cant < 0 ? -1 : 1;
                                foreach ($lotesAsignados as $loteAsig) {
                                    if ($aux_pendBodega <= 0.01) {
                                        break;
                                    }
                                    $aux_clvLote = $despachoorddet->id . '-' . $loteAsig->id;
                                    if (!isset($aux_loteSaldoAnulEnt[$aux_clvLote])) {
                                        $aux_loteSaldoAnulEnt[$aux_clvLote] = (float) $loteAsig->cant;
                                    }
                                    $aux_tomaLote = min($aux_loteSaldoAnulEnt[$aux_clvLote], $aux_pendBodega);
                                    if ($aux_tomaLote <= 0) {
                                        continue;
                                    }
                                    /* Los kilos siguen la proporcion de las unidades revertidas */
                                    $aux_kgLote = ((float) $loteAsig->cant) > 0
                                        ? round(((float) $loteAsig->cantkg) * $aux_tomaLote / ((float) $loteAsig->cant), 2)
                                        : (float) $loteAsig->cantkg;
                                    $aux_loteSaldoAnulEnt[$aux_clvLote] -= $aux_tomaLote;
                                    $aux_pendBodega     -= $aux_tomaLote;
                                    $cantLote   = $aux_tomaLote * $aux_signoBod * -1;
                                    $cantkgLote = $aux_kgLote   * $aux_signoBod * -1;
                                    if ($cantLote == 0) {
                                        continue;
                                    }
                                    $invmovdetLote = InvMovDet::create([
                                        "invbodegaproducto_id" => $oddetbodprod->invbodegaproducto_id,
                                        "producto_id"          => $oddetbodprod->invbodegaproducto->producto_id,
                                        "invbodega_id"         => $oddetbodprod->invbodegaproducto->invbodega_id,
                                        "sucursal_id"          => $oddetbodprod->invbodegaproducto->invbodega->sucursal_id,
                                        "unidadmedida_id"      => $despachoorddet->notaventadetalle->unidadmedida_id,
                                        "invmovtipo_id"        => 1,
                                        "cant"                 => $cantLote,
                                        "cantgrupo"            => $cantLote,
                                        "cantxgrupo"           => 1,
                                        "peso"                 => $despachoorddet->notaventadetalle->producto->peso,
                                        "cantkg"               => $cantkgLote,
                                        "invmov_id"            => $invmov->id,
                                    ]);
                                    InvMovDetOpDetRegProd::create([
                                        'invmovdet_id'    => $invmovdetLote->id,
                                        'opdetregprod_id' => $loteAsig->opdetregprod_id,
                                    ]);
                                    if ($oddetbodprod->invbodegaproducto->invbodega->tipo == 1){ //Si = 1 Bodega de Picking
                                        foreach($oddetbodprod->despachoorddet->despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                                            if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                                                InvMovDet_BodSolDesp::create([
                                                    'invmovdet_id' => $invmovdetLote->id,
                                                    'despachosoldet_invbodegaproducto_id' => $despachosoldet_invbodegaproducto->id
                                                ]);
                                                break;
                                            }
                                        }
                                    }
                                }
                            /* El sobrante sin lote tambien tiene que revertirse, con el movimiento
                               agregado de abajo. Con la bodega igual a la suma de sus lotes -el caso de
                               siempre- esto queda en 0 y el flujo termina aqui igual que antes. */
                            if ($aux_pendBodega <= 0.01) {
                                continue;
                            }
                            $aux_restoSinLote = round($aux_pendBodega * $aux_signoBod, 2);
                            }

                            $array_invmovdet = $oddetbodprod->attributesToArray();
                            /* Si hubo lotes, el agregado revierte solo el sobrante sin lote */
                            if ($aux_restoSinLote !== null) {
                                $array_invmovdet["cant"] = $aux_restoSinLote;
                            }
                            $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                            $array_invmovdet["invbodega_id"] = $oddetbodprod->invbodegaproducto->invbodega_id;
                            $array_invmovdet["sucursal_id"] = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id;
                            $array_invmovdet["unidadmedida_id"] = $despachoorddet->notaventadetalle->unidadmedida_id;
                            $array_invmovdet["invmovtipo_id"] = 1;
                            $array_invmovdet["cant"] = $array_invmovdet["cant"] * -1;
                            $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                            $array_invmovdet["cantxgrupo"] = 1;
                            $array_invmovdet["peso"] = $despachoorddet->notaventadetalle->producto->peso;
                            $array_invmovdet["cantkg"] = ($despachoorddet->notaventadetalle->totalkilos / $despachoorddet->notaventadetalle->cant) * $array_invmovdet["cant"];
                            $array_invmovdet["invmov_id"] = $invmov->id;
                            $invmovdet = InvMovDet::create($array_invmovdet);
                            /*
                            $invmovdet_bodorddesp = InvMovDet_BodOrdDesp ::create([
                                'invmovdet_id' => $invmovdet->id,
                                'despachoorddet_invbodegaproducto_id' => $oddetbodprod->id
                            ]);
                            */
                            if ($oddetbodprod->invbodegaproducto->invbodega->tipo == 1){ //Si = 1 Bodega de Picking
                                /***BUSCO LA BODEGA QUE TIENE PICKING */
                                /***ENTRADA A PICKING POR ANULAR GUIA DESPACHO */
                                foreach($oddetbodprod->despachoorddet->despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                                    if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                                        $invmovdet_bodorddesp = InvMovDet_BodSolDesp ::create([
                                            'invmovdet_id' => $invmovdet->id,
                                            'despachosoldet_invbodegaproducto_id' => $despachosoldet_invbodegaproducto->id
                                        ]);
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }else{
                    $invmoduloGiaD = InvMovModulo::where("cod","GUIADESP")->get();
                    if(count($invmoduloGiaD) == 0){
                        return response()->json([
                            'status'=>'0',
                            'id' => 0,
                            'error' => '0',
                            'title' => '',    
                            'mensaje'=> "No existe modulo GUIADESP",
                            'tipo_alert' => 'error'
                        ]);
                    }
                    $invmoduloBGiaD = InvMovModulo::findOrFail($invmoduloGiaD[0]->id);
                    foreach ($despachoord->despachoorddets as $despachoorddet) {
                        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                            //ESTO DEBE IR EN EL PROYECTO FINAL
                            $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                            $aux_bodegadespacho_id = 0;
                            foreach($invmoduloBGiaD->invmovmodulobodents as $invmovmodulobodent){
                                //BUSCAR BODEGA PROD TERMINADO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                                if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                                    $aux_bodegadespacho_id = $invmovmodulobodent->id;
                                }
                            }
                            if($aux_bodegadespacho_id == 0){
                                return response()->json([
                                    'status'=>'0',
                                    'id' => 0,
                                    'error' => '0',
                                    'title' => '',            
                                    'mensaje'=> "No existe Bodega Despacho de Entrada en modulo invmodulo: " . $invmoduloBGiaD->nombre . ". Debe ser creada. ",
                                    'tipo_alert' => 'error'
                                ]);         
                            }
                        }
                    }
                    //dd($invmoduloBGiaD->invmovmodulobodents);
                    //$invmoduloBod =   InvMovModulo::findOrFail($invmoduloGiaD[0]->id);
    
                    if($request->statusM == '1'){
                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = $annomes;
                        $invmov_array["desc"] = "Entrada por anulacion desde asignar Fac / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                        $invmov_array["obs"] = "Entrada por anulacion desde asignar Fac / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmoduloBGiaD->id; //Modulo Guia Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 1;
                        $invmov_array["sucursal_id"] = $despachoord->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        
                        $invmov = InvMov::create($invmov_array);
                        foreach ($despachoord->despachoorddets as $despachoorddet) {
                            foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                                //ESTO DEBE IR EN EL PROYECTO FINAL
                                $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
                                foreach($invmoduloBGiaD->invmovmodulobodents as $invmovmodulobodent){
                                    //BUSCAR BODEGA PROD TERMINADO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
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
                                $array_invmovdet = $oddetbodprod->attributesToArray();
                                $array_invmovdet["invbodegaproducto_id"] = $invbodegaproducto->id;
                                $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                                $array_invmovdet["invbodega_id"] = $aux_bodegadespacho_id;
                                $array_invmovdet["sucursal_id"] = $invbodegaproducto->invbodega->sucursal_id;
                                $array_invmovdet["unidadmedida_id"] = $despachoorddet->notaventadetalle->unidadmedida_id;
                                $array_invmovdet["invmovtipo_id"] = 1;
                                $array_invmovdet["cant"] = $array_invmovdet["cant"] * -1;
                                $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                                $array_invmovdet["cantxgrupo"] = 1;
                                $array_invmovdet["peso"] = $despachoorddet->notaventadetalle->producto->peso;
                                $array_invmovdet["cantkg"] = ($despachoorddet->notaventadetalle->totalkilos / $despachoorddet->notaventadetalle->cant) * $array_invmovdet["cant"];
                                $array_invmovdet["invmov_id"] = $invmov->id;
                                $invmovdet = InvMovDet::create($array_invmovdet);
                                $invmovdet_bodorddesp = InvMovDet_BodOrdDesp ::create([
                                    'invmovdet_id' => $invmovdet->id,
                                    'despachoorddet_invbodegaproducto_id' => $oddetbodprod->id
                                ]);
                            }
                        } 
                    }else{
                        $invmov_array = array();
                        $invmov_array["fechahora"] = date("Y-m-d H:i:s");
                        $invmov_array["annomes"] = $annomes;
                        $invmov_array["desc"] = "Entrada por anulacion desde asignar Fact / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                        $invmov_array["obs"] = "Entrada por anulacion desde asignar Fact / NV:" . $despachoord->notaventa_id . " SD:" . $despachoord->despachosol_id . " OD:" . $request->id;
                        $invmov_array["invmovmodulo_id"] = $invmoduloBGiaD->id; //Modulo Guia Despacho
                        $invmov_array["idmovmod"] = $request->id;
                        $invmov_array["invmovtipo_id"] = 1;
                        $invmov_array["sucursal_id"] = $despachoord->notaventa->sucursal_id;
                        $invmov_array["usuario_id"] = auth()->id();
                        $invmov = InvMov::create($invmov_array);
                        foreach ($despachoord->despachoorddets as $despachoorddet) {
                            foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
                                $array_invmovdet = $oddetbodprod->attributesToArray();
                                $array_invmovdet["producto_id"] = $oddetbodprod->invbodegaproducto->producto_id;
                                $array_invmovdet["invbodega_id"] = $oddetbodprod->invbodegaproducto->invbodega_id;
                                $array_invmovdet["sucursal_id"] = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id;
                                $array_invmovdet["unidadmedida_id"] = $despachoorddet->notaventadetalle->unidadmedida_id;
                                $array_invmovdet["invmovtipo_id"] = 1;
                                $array_invmovdet["cant"] = $array_invmovdet["cant"] * -1;
                                $array_invmovdet["cantgrupo"] = $array_invmovdet["cant"];
                                $array_invmovdet["cantxgrupo"] = 1;
                                $array_invmovdet["peso"] = $despachoorddet->notaventadetalle->producto->peso;
                                $array_invmovdet["cantkg"] = ($despachoorddet->notaventadetalle->totalkilos / $despachoorddet->notaventadetalle->cant) * $array_invmovdet["cant"];
                                $array_invmovdet["invmov_id"] = $invmov->id;
                                $invmovdet = InvMovDet::create($array_invmovdet);
                                /*
                                $invmovdet_bodorddesp = InvMovDet_BodOrdDesp ::create([
                                    'invmovdet_id' => $invmovdet->id,
                                    'despachoorddet_invbodegaproducto_id' => $oddetbodprod->id
                                ]);
                                */
                                if ($oddetbodprod->invbodegaproducto->invbodega->tipo == 1){ //Si = 1 Bodega de Picking
                                    /***BUSCO LA BODEGA QUE TIENE PICKING */
                                    /***ENTRADA A PICKING POR ANULAR GUIA DESPACHO */
                                    foreach($oddetbodprod->despachoorddet->despachosoldet->despachosoldet_invbodegaproductos as $despachosoldet_invbodegaproducto){
                                        if(($despachosoldet_invbodegaproducto->cant * -1) > 0){
                                            $invmovdet_bodorddesp = InvMovDet_BodSolDesp ::create([
                                                'invmovdet_id' => $invmovdet->id,
                                                'despachosoldet_invbodegaproducto_id' => $despachosoldet_invbodegaproducto->id
                                            ]);
                                            break;
                                        }
                                    }
                                }
                            }
                        } 
                    }
                }
                $despachoordanulguiafact = new DespachoOrdAnulGuiaFact();
                $despachoordanulguiafact->despachoord_id = $request->id;
                $despachoordanulguiafact->guiadespacho = $despachoord->guiadespacho;
                $despachoordanulguiafact->guiadespachofec = $despachoord->guiadespachofec;
                $despachoordanulguiafact->numfactura = $despachoord->numfactura;
                $despachoordanulguiafact->fechafactura = $despachoord->fechafactura;
                $despachoordanulguiafact->numfacturafec = $despachoord->numfacturafec;
                $despachoordanulguiafact->observacion = $request->observacion;
                $despachoordanulguiafact->usuario_id = auth()->id();
                $despachoordanulguiafact->status = $request->statusM;
                $despachoordanulguiafact->save();

                $dtedev = new DteDev();
                $dtedev->dte_id = $request->dte_id;
                $dtedev->obs = $request->observacion;
                $dtedev->usuario_id = auth()->id();
                $dtedev->save();
                /* En comentario porque el que elimina la guia de despacho es al momento de anular la guia
                $despachoord->guiadespacho = NULL;
                $despachoord->guiadespachofec = NULL;
                */
                if($request->statusM == '2'){ //Si status es = 1 solo borra la guia de despacho si es = 2 borra guia y factura
                    $despachoord->guiadespacho = NULL;
                    $despachoord->guiadespachofec = NULL;
                    $despachoord->numfactura = NULL;
                    $despachoord->fechafactura = NULL;
                    $despachoord->numfacturafec = NULL;
                    $despachoord->aprguiadesp = NULL;
                }
                if (!$despachoord->save()) {
                    $respuesta = [
                        'status'=>'0',
                        'error' => '0',
                        'title' => '',
                        'mensaje'=> "Error al eliminar Guia de despacho de Orden de despacho",
                        'id' => $request->id,
                        'nfila' => $request->nfila,
                        'tipo_alert' => 'error'
                    ];
                    return response()->json($respuesta);
                }
            }
            $dte = Dte::findOrFail($request->dte_id);
            $dte->statusgen = NULL;
            $dte->aprobstatus = NULL;
            $dte->aprobusu_id = NULL;
            $dte->aprobfechahora = NULL;
            if($dte->save()){
                $respuesta = [
                    'status'=>'1',
                    'error' => '0',
                    'title' => '',            
                    'mensaje'=> "Registro procesado con exito",
                    'tipo_alert' => 'success',
                    'id' => $request->id,
                    'nfila' => $request->nfila,
                ];
            } else {
                $respuesta = [
                    'status'=>'0',
                    'error' => '0',
                    'title' => '',
                    'mensaje'=> "Error al actualizar DTE Guia despacho",
                    'id' => $request->id,
                    'nfila' => $request->nfila,
                    'tipo_alert' => 'error'
                ];
            }
            return response()->json($respuesta);
        } else {
            abort(404);
        }
    }

    public function descargarXml(Request $request)
    {
        can('descargar-xml');
        //dd($request);
        /*
        dd($nombre_archivo);
        $rutaArchivo = public_path("/storagefacturacion/dte/procesados/$nombre_archivo"); // Reemplaza con la ubicación real de tus archivos
        
        return response()->download($rutaArchivo, $nombre_archivo, ['Content-Type' => 'application/xml']);
        */
        $nombreArchivo = $request->input('nombreArchivo');
        $rutaArchivo = public_path("storage/facturacion/dte/procesados/$nombreArchivo"); // Reemplaza con la ubicación real de tus archivos
        //dd($rutaArchivo);
        /*
        if (file_exists($rutaArchivo)) {
            $headers = [
                'Content-Type' => 'application/xml',
            ];

            return response()->download($rutaArchivo, $nombreArchivo, $headers);
        } else {
            return response('El archivo no existe', 404);
        }
        */
        if (file_exists($rutaArchivo)) {
            $contenido = file_get_contents($rutaArchivo);
            return response($contenido, 200)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', 'attachment; filename=' . $nombreArchivo);
        } else {
            return response('El archivo no existe', 404);
        }

    }

    public function volverSubirDteSisCob(Request $request){
        $dte = Dte::findOrFail($request->dte_id);
        $respuesta = Dte::subirSisCobranza($dte,1);
        return $respuesta;
    }

    public function Pdfdin($id,$cedible)
    {
        if($id == "null" or $id == null or $id == "" or $id == 0){
            return response('Id no valido.', 500);
        }
        $dte = Dte::findOrFail($id);
        $aux_permiso = 'ver-pdf-factura';
        if($dte->foliocontrol->tipodocto == 52){
            $aux_permiso = 'ver-pdf-guia-despacho';
        }
        if(can($aux_permiso,false)){
            $repuesta = Dte::consultarpdfdteBes($dte);
            if($repuesta["id"] == 0){
                return response($repuesta["mensaje"], 500);
            }
            $aux_cedible = "";
            if($cedible == 0){
                $base64 = $repuesta["consulta_TXTDTE"]->PDF;
            }else{
                $base64 = $repuesta["consulta_TXTDTE"]->PDFCedible;
                $aux_cedible = "_cedible";
            }
            if (strpos($base64, '%PDF') === 0) {
                $nombreArchPDF =  $dte->foliocontrol->nombrepdf . str_pad($dte->nrodocto, 8, "0", STR_PAD_LEFT). $aux_cedible . ".pdf";
                $pdfContent = $base64;
                return response($pdfContent)
                    ->header('Content-Type', 'application/pdf')
                    ->header('Content-Disposition', 'inline; filename="'.$nombreArchPDF.'"');
            } else {
                return response('Contenido no válido de PDF', 500);
            }
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
    }
    public function XMLDownLoad(Request $request)
    {
        if(can('descargar-xml',false)){
            $dte = Dte::findOrFail($request->id);
            $repuesta = Dte::consultarpdfdteBes($dte);
            $aux_xml = $repuesta["consulta_TXTDTE"]->XML;
            $nombreArchXML =  $dte->foliocontrol->nombrepdf . str_pad($dte->nrodocto, 8, "0", STR_PAD_LEFT). ".xml";
            return response($aux_xml, 200)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', 'attachment; filename=' . $nombreArchXML);
            return [
                "nomarc" => $nombreArchXML,
                "xml" => response($aux_xml, 200)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', 'attachment; filename=' . $nombreArchXML)
            ];
        }else{
            //return false;
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
    }
}


function consultaindex($dte_id){
    $user = Usuario::findOrFail(auth()->id());
    $sucurArray = $user->sucursales->pluck('id')->toArray();
    $sucurcadena = implode(",", $sucurArray);

    if(empty($dte_id)){
        $aux_conddte_id = " true";
    }else{
        $aux_conddte_id = "dte.id = $dte_id";
    }


    $sql = "SELECT dte.id,dte.nrodocto as nrodocto_factura,dte.fechahora,cliente.rut,cliente.razonsocial,
    dte.cliente_id,dte.stasubsii,dte.stasubcob,
    comuna.nombre as nombre_comuna,
    clientebloqueado.descripcion as clientebloqueado_descripcion,
    GROUP_CONCAT(DISTINCT dtedte.dter_id) AS dter_id,
    GROUP_CONCAT(DISTINCT notaventa.cotizacion_id) AS cotizacion_id,
    GROUP_CONCAT(DISTINCT notaventa.oc_id) AS oc_id,
    GROUP_CONCAT(DISTINCT notaventa.oc_file) AS oc_file,
    GROUP_CONCAT(DISTINCT dteguiadesp.notaventa_id) AS notaventa_id,
    GROUP_CONCAT(DISTINCT despachoord.despachosol_id) AS despachosol_id,
    GROUP_CONCAT(DISTINCT dteguiadesp.despachoord_id) AS despachoord_id,
    (SELECT GROUP_CONCAT(DISTINCT dte1.nrodocto) 
    FROM dte AS dte1 INNER JOIN dtedte AS dtedte1
    ON dte1.id = dtedte1.dter_id AND ISNULL(dte1.deleted_at) and isnull(dtedte1.deleted_at)
    WHERE dtedte1.dte_id = dte.id
    GROUP BY dtedte1.dte_id) AS nrodocto_guiadesp,
    (SELECT GROUP_CONCAT(DISTINCT dte1.id) 
    FROM dte AS dte1 INNER JOIN dtedte AS dtedte1
    ON dte1.id = dtedte1.dter_id AND ISNULL(dte1.deleted_at) and isnull(dtedte1.deleted_at)
    WHERE dtedte1.dte_id = dte.id
    GROUP BY dtedte1.dte_id) AS dte_id_guiadesp,
    foliocontrol.tipodocto,foliocontrol.nombrepdf,
    dteoc.oc_id as dteoc_oc_id,dteoc.oc_folder as dteoc_oc_folder,dteoc.oc_file as dteoc_oc_file,
    dte.updated_at,
    if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
    cliente.limitecredito,
    IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
    IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
    IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
    IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
    modulo.stamodapl as modulo_stamodapl,clientedesbloqueadomodulo.modulo_id,
    IFNULL(clientedesbloqueadopro.obs,'') AS clientedesbloqueadopro_obs
    FROM dte INNER JOIN dtedte
    ON dte.id = dtedte.dte_id AND ISNULL(dte.deleted_at) and isnull(dtedte.deleted_at)
    INNER JOIN dteguiadesp
    ON dtedte.dter_id = dteguiadesp.dte_id
    LEFT JOIN despachoord
    ON despachoord.id = dteguiadesp.despachoord_id
    LEFT JOIN notaventa
    ON notaventa.id = despachoord.notaventa_id
    INNER JOIN cliente
    ON dte.cliente_id  = cliente.id AND ISNULL(cliente.deleted_at)
    INNER JOIN comuna
    ON comuna.id = cliente.comunap_id
    LEFT JOIN clientebloqueado
    ON dte.cliente_id = clientebloqueado.cliente_id AND ISNULL(clientebloqueado.deleted_at)
    INNER JOIN foliocontrol
    ON  foliocontrol.id = dte.foliocontrol_id AND ISNULL(foliocontrol.deleted_at)
    LEFT JOIN dteoc
    ON dteoc.dte_id = dte.id AND ISNULL(dte.deleted_at) AND ISNULL(dteoc.deleted_at)
    LEFT JOIN vista_datacobranza
    ON vista_datacobranza.cliente_id = notaventa.cliente_id
    LEFT JOIN clientedesbloqueado
    ON clientedesbloqueado.cliente_id = notaventa.cliente_id and isnull(clientedesbloqueado.notaventa_id) and isnull(clientedesbloqueado.deleted_at)
    LEFT JOIN clientedesbloqueadomodulo
    ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id and clientedesbloqueadomodulo.modulo_id = 12
    LEFT JOIN modulo
    ON modulo.id = clientedesbloqueadomodulo.modulo_id
    LEFT JOIN clientedesbloqueadopro
    ON clientedesbloqueadopro.cliente_id = dte.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)
    WHERE (dte.foliocontrol_id=1)
    AND dte.id NOT IN (SELECT dteanul.dte_id FROM dteanul WHERE ISNULL(dteanul.deleted_at))
    AND dte.sucursal_id IN ($sucurcadena)
    AND ISNULL(dte.statusgen)
    AND $aux_conddte_id
    GROUP BY dte.id
    ORDER BY dte.id desc;";

    return DB::select($sql);
}


function dtefactura($id,$Folio,$tipoArch){
    $aux_dte = consultaindex($id);
    $Folio = str_pad($Folio, 10, "0", STR_PAD_LEFT);
    $dte = Dte::findOrFail($id);
    $rutrecep = $dte->cliente->rut;
    $rutrecep = number_format( substr ( $rutrecep, 0 , -1 ) , 0, "", "") . '-' . substr ( $rutrecep, strlen($rutrecep) -1 , 1 );

    $empresa = Empresa::findOrFail(1);
    $RznSoc = strtoupper(sanear_string(substr(trim($empresa->razonsocial),0,100)));
    $GiroEmis = strtoupper(sanear_string(substr(trim($empresa->giro),0,80)));
    $Acteco = substr(trim($empresa->acteco),0,6);
    $DirOrigen = strtoupper(sanear_string(substr(trim($empresa->sucursal->direccion),0,60)));
    $CmnaOrigen = strtoupper(sanear_string(substr(trim($empresa->sucursal->comuna->nombre),0,20)));
    $CiudadOrigen = strtoupper(sanear_string(substr(trim($empresa->sucursal->comuna->provincia->nombre),0,20)));
    $contacto = strtoupper(sanear_string(substr(trim($dte->cliente->contactonombre . " Telf:" . $dte->cliente->contactotelef),0,80)));
    $CorreoRecep = strtoupper(substr(trim($dte->cliente->contactoemail),0,80));
    $RznSocRecep = strtoupper(sanear_string(substr(trim($dte->cliente->razonsocial),0,100)));
    $GiroRecep = strtoupper(sanear_string(substr(trim($dte->cliente->giro),0,42)));
    $DirRecep = strtoupper(sanear_string(substr(trim($dte->cliente->direccion),0,70)));
    $CmnaRecep = strtoupper(sanear_string(substr(trim($dte->cliente->comuna->nombre),0,20)));
    $CiudadRecep = strtoupper(sanear_string(substr(trim($dte->cliente->provincia->nombre),0,20)));
    $formapago_desc = $dte->dtefac->formapago->descripcion;
    $FchVenc = $dte->dtefac->fchvenc;
    if($dte->dtefac->formapago_id == 2 or $dte->dtefac->formapago_id == 3){
        $formapago_desc .= " " . $dte->cliente->plazopago->descripcion;
    }
    $FolioRef = substr(trim($dte->oc_id),0,20);
    $contenido = "";
/*
    if($tipoArch == "TXT"){
        $fchemisDMY = date("d-m-Y_His",strtotime($dte->fchemis));
        $fchemis = date("d-m-Y",strtotime($dte->fchemis)); // date("Y-m-d");
        $contenido = "ENC|33||$Folio|$fchemis||$dte->tipodespacho|$dte->indtraslado|||||||||||$fchemis|" . 
        "$empresa->rut|$RznSoc|$GiroEmis|||$DirOrigen|$CmnaOrigen|$CiudadOrigen|||$rutrecep||" . 
        "$RznSocRecep|$GiroRecep|$contacto|$CorreoRecep|$DirRecep|$CmnaRecep|$CiudadRecep||||||||||" .
        "$dte->mntneto|||$dte->tasaiva|$dte->iva||||||$dte->mnttotal||$dte->mnttotal|\r\n" . 
        "ACT|$Acteco|\r\n";
        foreach ($dte->dtedets as $dtedet) {
            $contenido .= "DET|$dtedet->nrolindet||$dtedet->nmbitem|$dtedet->dscitem||||$dtedet->qtyitem|||$dtedet->unmditem|$dtedet->prcitem|||||||||$dtedet->montoitem|\r\n" . 
                        "ITEM|INTERNO|$dtedet->vlrcodigo|\r\n";
        }
        $TpoDocRef = (empty($dte->dteguiadesp->despachoord_id) ? "" : "OD:" . $dte->dteguiadesp->despachoord_id . " ") . (empty($dte->dteguiadesp->ot) ? "" : "OT:" . $dte->ot . " ")  . (empty($dte->obs) ? "" : $dte->obs . " ") . (empty($dte->lugarentrega) ? "" : $dte->lugarentrega . " ")  . (empty($dte->comunaentrega_id) ? "" : $dte->comunaentrega->nombre . " ");
        $TpoDocRef = substr(trim($TpoDocRef),0,90);
        $contenido .= "REF|1|801||$dte->oc_id||$fchemis||$TpoDocRef|";
    
    }
    */

    if($tipoArch == "XML"){
        $FchEmis = $dte->fchemis;
        //$FchEmis = date("d-m-Y",strtotime($dte->fchemis));
        /*$contenido = "<![CDATA[<?xml version=\"1.0\" encoding=\"ISO-8859-1\" standalone=\"yes\"?>" .*/
        //"<DTE version=\"1.0\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xmlns:xsd=\"http://www.w3.org/2001/XMLSchema\" xmlns=\"http://www.sii.cl/SiiDte\">" .
        /*$contenido = "<?xml version=\"1.0\" encoding=\"ISO-8859-1\" standalone=\"yes\"?>" .
        "<DTE version=\"1.0\">" .
        */
        $contenido = "<?xml version=\"1.0\" encoding=\"ISO-8859-1\" standalone=\"yes\"?>" .
        "<DTE version=\"1.0\">" .
        "<Documento ID=\"R" .$empresa->rut . "T52F" . $Folio . "\">" .
        "<Encabezado>" .
        "<IdDoc>" .
        "<TipoDTE>33</TipoDTE>" .
        "<Folio>$Folio</Folio>" .
        "<FchEmis>$FchEmis</FchEmis>" .
        "<TipoDespacho>$dte->tipodespacho</TipoDespacho>" .
        "<TpoImpresion>N</TpoImpresion>" .
        "<TermPagoGlosa>$formapago_desc</TermPagoGlosa>" .
        "<FchVenc>$FchVenc</FchVenc>" .
        "</IdDoc>" .
        "<Emisor>" .
        "<RUTEmisor>$empresa->rut</RUTEmisor>" .
        "<RznSoc>$RznSoc</RznSoc>" .
        "<GiroEmis>$GiroEmis</GiroEmis>" .
        "<Acteco>$Acteco</Acteco>" .
        "<DirOrigen>$DirOrigen</DirOrigen>" .
        "<CmnaOrigen>$CmnaOrigen</CmnaOrigen>" .
        "<CiudadOrigen>$CiudadOrigen</CiudadOrigen>" .
        "</Emisor>" .
        "<Receptor>" .
        "<RUTRecep>$rutrecep</RUTRecep>" .
        "<RznSocRecep>$RznSocRecep</RznSocRecep>" .
        "<GiroRecep>$GiroRecep</GiroRecep>" .
        "<Contacto>$contacto</Contacto>" .
        "<CorreoRecep>$CorreoRecep</CorreoRecep>" .
        "<DirRecep>$DirRecep</DirRecep>" .
        "<CmnaRecep>$CmnaRecep</CmnaRecep>" .
        "<CiudadRecep>$CiudadRecep</CiudadRecep>" .
        "</Receptor>" .
        "<Totales>" .
        "<MntNeto>$dte->mntneto</MntNeto>" .
        "<TasaIVA>$dte->tasaiva</TasaIVA>" .
        "<IVA>$dte->iva</IVA>" .
        "<MntTotal>$dte->mnttotal</MntTotal>" .
        "</Totales>" .
        "</Encabezado>";
    
        $aux_totalqtyitem = 0;
    
        foreach ($dte->dtedets as $dtedet) {
            $VlrCodigo = substr(trim($dtedet->vlrcodigo),0,35);
            $NmbItem = strtoupper(sanear_string(substr(trim($dtedet->nmbitem),0,500)));
            $DscItem = strtoupper(sanear_string(trim($dtedet->dscitem)));
            $UnmdItem = substr(trim($dtedet->unmditem),0,4);
            $contenido .= "<Detalle>" .
            "<NroLinDet>$dtedet->nrolindet</NroLinDet>" .
            "<CdgItem>" .
            "<TpoCodigo>INTERNO</TpoCodigo>" .
            "<VlrCodigo>" . $VlrCodigo . "</VlrCodigo>" .
            "</CdgItem>" .
            "<NmbItem>" . $VlrCodigo . "</NmbItem>" .
            "<DscItem>" . $NmbItem . "</DscItem>" .
            "<QtyItem>" . $dtedet->qtyitem . "</QtyItem>" .
            "<UnmdItem>" . $UnmdItem . "</UnmdItem>" .
            "<PrcItem>$dtedet->prcitem</PrcItem>" .
            "<MontoItem>$dtedet->montoitem</MontoItem>" .
            "</Detalle>";
            $aux_totalqtyitem += $dtedet->qtyitem;
        }
    
        $TpoDocRef = (empty($dte->dteguiadesp->despachoord_id) ? "" : "OD:" . $dte->dteguiadesp->despachoord_id . " ") . (empty($dte->ot) ? "" : "OT:" . $dte->ot . " ")  . (empty($dte->obs) ? "" : $dte->obs . " ") . (empty($dte->lugarentrega) ? "" : $dte->lugarentrega . " ")  . (empty($dte->comunaentrega_id) ? "" : $dte->comunaentrega->nombre . " ");
        $TpoDocRef = strtoupper(sanear_string(substr(trim($TpoDocRef),0,90)));

        //dd($aux_dte[0]->oc_id);


    
        $contenido .= "<Referencia>" .
        "<NroLinRef>1</NroLinRef>" .
        "<TpoDocRef>TPR</TpoDocRef>" .
        "<FolioRef>00001000</FolioRef>" .
        "<FchRef>$FchEmis</FchRef>" .
        "<RazonRef>TOTAL UNIDADES:$aux_totalqtyitem</RazonRef>" .
        "</Referencia>" .
        "<Referencia>" .
        "<NroLinRef>2</NroLinRef>" .
        "<TpoDocRef>SRD</TpoDocRef>" .
        "<FolioRef>00001000</FolioRef>" .
        "<FchRef>$FchEmis</FchRef>" .
        "<RazonRef>DESPACHO: $DirRecep</RazonRef>" .
        "</Referencia>";

        $array_ocs = explode(",", $aux_dte[0]->oc_id);
        $i = 2;
        $aux_RazonRef = strtoupper(sanear_string(($dte->dtefac->hep ? ("Hep: " . $dte->dtefac->hep) : "") . ($dte->obs ? (" " . $dte->obs) : "")));
        $aux_RazonRefImp = false;
        foreach ($array_ocs as $oc_id) {
            if(!is_null($oc_id) and !empty($oc_id)){
                $i++;
                $contenido .= "<Referencia>" .
                "<NroLinRef>$i</NroLinRef>" .
                "<TpoDocRef>801</TpoDocRef>" .
                "<FolioRef>$oc_id</FolioRef>" .
                "<FchRef>$FchEmis</FchRef>";
                if($aux_RazonRefImp == false){
                    $aux_RazonRefImp = true;
                    $contenido .= "<RazonRef>$aux_RazonRef</RazonRef>";
                }
                $contenido .= "</Referencia>";    
            }
        }

        $array_dter_id = explode(",", $aux_dte[0]->dter_id);
        foreach ($array_dter_id as $dter_id) {
            if(!is_null($dter_id) and !empty($dter_id)){
                $i++;
                $dtedg = Dte::findOrFail($dter_id);
                $contenido .= "<Referencia>" .
                "<NroLinRef>$i</NroLinRef>" .
                "<TpoDocRef>52</TpoDocRef>" .
                "<FolioRef>$dtedg->nrodocto</FolioRef>" .
                "<FchRef>$dtedg->fchemis</FchRef>";
                if($aux_RazonRefImp == false){
                    $aux_RazonRefImp = true;
                    $contenido .= "<RazonRef>$aux_RazonRef</RazonRef>";
                }
                $contenido .= "</Referencia>";
            }
        }
        $contenido .= "</Documento>" .
        "</DTE>";
    }
    /*
    echo $contenido;
    dd('e');
    */
    return $contenido;
}

function updatenumfact($dte,$request){
    /*
    foreach ($dte->dtedtes as $dtedte) { //RECORRO TODAS LAS GUIAS DE DESPACHO INVOLUCRADAS 
        if($dtedte->dter->foliocontrol_id == 2){ //ASEGURO QUE EL DTE SEA GUIA DE DESPACHO foliocontrol_id==2
        //FUNCION QUE ASIGNA A CADA ORDEN DE DESPACHO EL NUMERO, FECHA Y FECHAHORA DE EMISION DE FACTURA 
        $respuesta = DespachoOrd::guardarfactdesp($dtedte); 
        }
    }
    */
    $dte->statusgen = 1;
    $dte->aprobstatus = 1;
    $dte->aprobusu_id = auth()->id();
    $dte->aprobfechahora = date("Y-m-d H:i:s");
    if ($dte->save()) {
        return response()->json([
                                'mensaje' => 'ok',
                                'status' => '0',
                                'id' => $request->id,
                                'nfila' => $request->nfila,
                                'nrodocto' => $dte->nrodocto
                                ]);
    } else {
        return response()->json(['mensaje' => 'ng']);
    }
}
/*
function updatenumfact($despachoord,$dte,$foliocontrol,$request){
    $foliocontrol->ultfoliouti = $dte->nrodocto;
    $foliocontrol->bloqueo = 0;
    
    $despachoord->guiadespacho = $dte->nrodocto;
    $despachoord->guiadespachofec = ($dte->fchemis . " 00:00:00");
    if ($despachoord->save() and $dte->save() and $foliocontrol->save()) {
        //dteguiadesp($dte->id);
        Event(new GuardarGuiaDespacho($despachoord));
        return response()->json([
                                'mensaje' => 'ok',
                                'despachoord' => $despachoord,
                                'guiadespachofec' => date("Y-m-d", strtotime($despachoord->guiadespachofec)),
                                'status' => '0',
                                'id' => $request->id,
                                'nfila' => $request->nfila,
                                'nrodocto' => $dte->nrodocto
                                ]);
    } else {
        return response()->json(['mensaje' => 'ng']);
    }
}
*/

function validarSiExisteBodega($despachoord,$invmoduloBod){
    //ANTES DE PROCESAR LA ORDEN VALIDO QUE LOS PRODUCTOS INVOLUCRADOS TENGAN BODEGA DE DESPACHO CORRESPONDIENTE A LA SUCURSAL DE CADA PRODUCTO
    //ESTO DEBE IR EN EL PROYECTO FINAL
    foreach ($despachoord->despachoorddets as $despachoorddet) {
        foreach ($despachoorddet->despachoorddet_invbodegaproductos as $oddetbodprod) {
            $aux_sucursal_id_producto = $oddetbodprod->invbodegaproducto->invbodega->sucursal_id; 
            $aux_bodegadespacho_id = 0;
            foreach($invmoduloBod->invmovmodulobodents as $invmovmodulobodent){
                //BUSCAR BODEGA DESPACHO CORRESPONDIENTE AL PRODUCTO QUE SE ESTA PROCESANDO DEPENDIENDO DE LA SUCURSAL QUE CORRESPONDE EL PRODUCTO
                if($invmovmodulobodent->sucursal_id == $aux_sucursal_id_producto){
                    $aux_bodegadespacho_id = $invmovmodulobodent->id;
                }
            }
            if($aux_bodegadespacho_id == 0){
                return response()->json([
                    'status'=>'0',
                    'id' => 0,
                    'error' => '0',
                    'title' => '',
                    'mensaje'=> 'No existe Bodega Despacho en Sucursal: ' . $despachoord->notaventa->sucursal->nombre,
                    'tipo_alert' => 'error'
                ]);
            }
        }
    }
    //ANTES DE PROCESAR LA ORDEN VALIDO QUE LOS PRODUCTOS INVOLUCRADOS TENGAN BODEGA DE DESPACHO CORRESPONDIENTE A LA SUCURSAL DE CADA PRODUCTO
    //ESTO DEBE IR EN EL PROYECTO FINAL
}