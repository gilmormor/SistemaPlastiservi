<?php

namespace App\Http\Controllers;

use App\Models\Ot;
use Illuminate\Http\Request;

class OtAprobarController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('listar-aprobar-ot');
        //$datas = FormaPago::orderBy('id')->get();
        return view('otaprobar.index');
    }

    public function otaprobarpage(Request $request){
        $request->request->set('aux_estado', 2);
        $request->request->set('noanul', 1);
        $request->request->set('modulo_id', 33);
        /* merge() ADEMAS del set(): esta ruta es GET, y en una peticion GET
           Laravel lee la entrada de $request->query, no de $request->request,
           asi que el set() de arriba no llegaba y reportot() recibia el modulo
           en 0. El join del desbloqueo nunca casaba y el candado salia siempre,
           aunque la nota de venta estuviera habilitada. merge() escribe en el
           bag que corresponde al metodo de la peticion. Se deja el set() para
           no cambiar nada de lo que ya funciona.

           Lo mismo le pasaba a aux_estado y a noanul, que tampoco llegaban:
           reportot() dejaba el filtro de estado en " true" y esta pantalla
           listaba TODAS las ot -borradores, aprobadas, rechazadas y anuladas-
           con sus botones de aprobar y rechazar, en vez de solo las que estan
           esperando aprobacion. aux_estado = 2 es ot.aprobstatus = 1, y noanul
           agrega "y que no este anulada"; ojo que noanul SOLO se aplica si
           aux_estado llega, porque se define dentro de ese else. */
        $request->merge(['aux_estado' => 2, 'noanul' => 1, 'modulo_id' => 33]);
        //dd($request);
        $datas = Ot::reportot($request);
        return datatables($datas)->toJson();
    }
    
    public function aprobar(Request $request)
    {
        if ($request->ajax()) {
            //dd($request);
            $ot = Ot::findOrFail($request->id);
            if(strtotime($ot->updated_at) != $request->updatednum_at){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>'Registro no pudo ser Actualizado. Registro Editado por otro usuario. Fecha Hora: '.$ot->updated_at,
                    'tipo_alert' => 'error'
                ]);    
            }

            $request1 = new Request();
            $request1->merge(['modulo_id' => 33]);
            $request1->request->set('modulo_id', 33);
            $request1->merge(['deldesbloqueo' => 0]);
            $request1->request->set('deldesbloqueo', 0);
            if(isset($ot->otnotaventa)){
                $request1->merge(['notaventa_id' => $ot->otnotaventa->notaventa_id]);
                $request1->request->set('notaventa_id', $ot->otnotaventa->notaventa_id);
            }
            $clibloq = clienteBloqueado($ot->cliente_id,0,$request1);
            if(!is_null($clibloq["bloqueo"])){
                /* Se responde JSON y NO redirect: este bloque esta dentro de
                   $request->ajax(), asi que el navegador seguia el redirect,
                   recibia el HTML de /ot y el aviso se perdia sin que el
                   usuario viera nada. El formato -id 0, mensaje, tipo_alert-
                   es el mismo que ya usan los demas errores de este metodo,
                   que ajaxRequestGeneral si muestra. El icono es 'error' y no
                   "alert-error", que no es un icono valido de sweetalert. */
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                    'tipo_alert' => 'error'
                ]);
            }
            $request1->merge(['deldesbloqueo' => 1]);
            $request1->request->set('deldesbloqueo', 1);
            $clibloq = clienteBloqueado($ot->cliente_id,0,$request1);

            //dd($request);

            $ot->aprobstatus = 2;
            $ot->aprobusu_id = auth()->id();
            $ot->aprobfechahora = date("Y-m-d H:i:s");
            $ot->updated_at = date("Y-m-d H:i:s");
            if($ot->save()){
                return response()->json([
                                            'mensaje' => 'Registro guardo con exito.',
                                            'status' => '0',
                                            'id' => $ot->id,
                                            'nfila' => $ot->id,
                                            'dte_id' => $ot->id,
                                        ]);
            } else {
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Ocurrio un error al intenta guardar.",
                    'tipo_alert' => 'error'
                ]);
            }

            
        }
    }

    public function rechazar(Request $request)
    {
        if ($request->ajax()) {
            //dd($request);
            $ot = Ot::findOrFail($request->id);
            if(strtotime($ot->updated_at) != $request->updatednum_at){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>'Registro no pudo ser Actualizado. Registro Editado por otro usuario. Fecha Hora: '.$ot->updated_at,
                    'tipo_alert' => 'error'
                ]);    
            }
            if(!isset($request->obs) or $request->obs == "" or $request->obs == null){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>'El campo observacion es obligatorio.',
                    'tipo_alert' => 'error'
                ]);    
            }

            //dd($request);

            $request1 = new Request();
            $request1->merge(['modulo_id' => 33]);
            $request1->request->set('modulo_id', 33);
            $request1->merge(['deldesbloqueo' => 0]);
            $request1->request->set('deldesbloqueo', 0);
            /* La nota de venta es imprescindible: el modulo 33 tiene
               stamodapl = 1, asi que clienteBloqueado() busca el desbloqueo
               amarrado a UNA nota de venta -where notaventa_id-. Sin este dato
               la consulta salia vacia y el cliente aparecia bloqueado aunque
               estuviera habilitado. aprobar() ya lo hacia; rechazar() no. */
            if(isset($ot->otnotaventa)){
                $request1->merge(['notaventa_id' => $ot->otnotaventa->notaventa_id]);
                $request1->request->set('notaventa_id', $ot->otnotaventa->notaventa_id);
            }
            $clibloq = clienteBloqueado($ot->cliente_id,0,$request1);
            if(!is_null($clibloq["bloqueo"])){
                /* Se responde JSON y NO redirect: este bloque esta dentro de
                   $request->ajax(), asi que el navegador seguia el redirect,
                   recibia el HTML de /ot y el aviso se perdia sin que el
                   usuario viera nada. El formato -id 0, mensaje, tipo_alert-
                   es el mismo que ya usan los demas errores de este metodo,
                   que ajaxRequestGeneral si muestra. El icono es 'error' y no
                   "alert-error", que no es un icono valido de sweetalert. */
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                    'tipo_alert' => 'error'
                ]);
            }
            $request1->merge(['deldesbloqueo' => 1]);
            $request1->request->set('deldesbloqueo', 1);
            $clibloq = clienteBloqueado($ot->cliente_id,0,$request1);

            //dd($request);

            $ot->aprobstatus = 3;
            $ot->obsrechazo = $request->obs;
            $ot->aprobusu_id = auth()->id();
            $ot->aprobfechahora = date("Y-m-d H:i:s");
            $ot->updated_at = date("Y-m-d H:i:s");
            if($ot->save()){
                return response()->json([
                                            'mensaje' => 'Registro guardo con exito.',
                                            'status' => '0',
                                            'id' => $ot->id,
                                            'nfila' => $ot->id,
                                            'dte_id' => $ot->id,
                                        ]);
            } else {
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Ocurrio un error al intenta guardar.",
                    'tipo_alert' => 'error'
                ]);
            }

            
        }
    }
}
