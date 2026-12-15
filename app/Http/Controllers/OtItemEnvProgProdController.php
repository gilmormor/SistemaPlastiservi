<?php

namespace App\Http\Controllers;

use App\Models\MateriaPrima;
use App\Models\Ot;
use App\Models\OtDet;
use App\Models\Producto;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use Illuminate\Http\Request;

class OtItemEnvProgProdController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('listar-envia-item-ot-prog');
        //$datas = FormaPago::orderBy('id')->get();
        $tablas['materiaprimas'] = MateriaPrima::orderBy('id')->get();
        $users = Usuario::findOrFail(auth()->id());
        $sucurArray = $users->sucursales->pluck('id')->toArray();
        $tablas['sucursales'] = Sucursal::orderBy('id')
                        ->whereIn('sucursal.id', $sucurArray)
                        ->get();
        $selecmultprod = 1;
        return view('otitemenvprogprod.index',compact('tablas','selecmultprod'));
    }

    public function otitemenvprogprodpage(Request $request){
        $request->request->set('aux_estado', 3);
        $request->request->set('noanul', 1);
        $request->request->set('modulo_id', 34);
        // Mostrar ítems no enviados (0) y con envío parcial (1)
        $request->request->set('sta_envprog', '0,1');
        $request->request->set('sta_fabricacion', 1);
        /* merge() ADEMAS de los set(): esta ruta es GET, y en una peticion GET
           Laravel lee la entrada de $request->query y no de $request->request,
           asi que ninguno de los cinco parametros llegaba a reportOtItem(). El
           join del desbloqueo quedaba en "modulo_id = 0" y no casaba nunca -el
           candado dependia solo de la deuda, ignorando la habilitacion-, y sin
           aux_estado, sta_envprog ni sta_fabricacion la pantalla listaba los
           items de cualquier ot y no solo los que tocan: de ot aprobada, no
           enviados todavia y que requieren fabricacion. Medido en local: 16
           items contra 1. Se dejan los set() para no cambiar nada de lo que ya
           funciona. */
        $request->merge([
            'aux_estado'       => 3,
            'noanul'           => 1,
            'modulo_id'        => 34,
            'sta_envprog'      => '0,1',
            'sta_fabricacion'  => 1,
        ]);

        $datas = Ot::reportOtItem($request);
        return datatables($datas)->toJson();
    }    

    public function aprobar(Request $request)
    {
        if ($request->ajax()) {
            /* Permiso, no solo ajax: esta ruta cambia lo enviado a programacion
               y puede consumir la habilitacion financiera de la nota de venta.
               Se responde JSON -con el formato que espera esta pantalla- en vez
               de abort(403), que el JS no sabe mostrar. */
            if (!can('listar-envia-item-ot-prog', false)) {
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'No tiene permiso para enviar items a programacion.',
                    'tipo_alert' => 'error'
                ]);
            }
            //dd($request);
            $otdet = OtDet::findOrFail($request->id);
            $ot = Ot::findOrFail($otdet->ot_id);
            //dd($request->updatednum_at);
            /* dd(strtotime($otdet->updated_at));
            dd($otdet); */
            // Nota: no se valida contra ot.updated_at aqui porque al enviar un item a
            // programacion se toca el encabezado de la OT (mas abajo), lo que invalidaba
            // en falso el envio de otros items de la misma OT que seguian en pantalla con
            // el otupdatednum_at anterior. La concurrencia real que interesa en esta
            // pantalla es a nivel de item, por eso se valida solo contra otdet.updated_at.
            if(strtotime($otdet->updated_at) != $request->updatednum_at){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>"Detalle de registro modificado por otro usuario. \nFecha: " . date('d-m-Y h:i:s A', strtotime($otdet->updated_at)),
                    'tipo_alert' => 'error'
                ]);    
            }
            //dd($request);
            $request1 = new Request();
            $request1->merge(['modulo_id' => 34]);
            $request1->request->set('modulo_id', 34);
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
                   recibia el HTML de /ot y el aviso se perdia. El item NO se
                   procesaba -eso ya funcionaba-, pero el usuario no veia nada.
                   Importa sobre todo aqui: la pantalla pinta el boton al cargar
                   y si la habilitacion se quita despues, el boton sigue activo;
                   esta es la unica validacion que queda. Mismo formato que los
                   demas errores del metodo, que es el que ajaxRequestGeneral
                   muestra; el icono es 'error' y no "alert-error", que no es un
                   icono valido de sweetalert. */
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Condición financiera en revisión: " . $clibloq["bloqueo"],
                    'tipo_alert' => 'error'
                ]);
            }
            /* La habilitacion NO se gasta aqui. Cobranza habilita la NOTA DE
               VENTA, no un item: si se consumia en el primer item, los demas
               quedaban bloqueados y habia que pedir la habilitacion otra vez
               por cada uno. Se decide mas abajo, despues de guardar, cuando ya
               se sabe si quedo algo pendiente. */

            // Validar que no se envíe más del saldo pendiente
            $cantPendiente = $otdet->cant - ($otdet->cantenvprog ?? 0);
            if ($request->cantprod > $cantPendiente + 0.001) {
                return response()->json([
                    'id' => 0,
                    'mensaje' => "La cantidad a enviar ({$request->cantprod}) supera el saldo pendiente (" . number_format($cantPendiente, 2) . ").",
                    'tipo_alert' => 'error'
                ]);
            }

            // Acumular en los campos de envío a programación (NO tocar cantprod/kgprod que son de producción real)
            $otdet->cantenvprog = ($otdet->cantenvprog ?? 0) + $request->cantprod;
            $otdet->kgenvprog   = ($otdet->kgenvprog   ?? 0) + $request->kgprod;
            $otdet->espesorprod   = $request->espesorprod;
            $otdet->envprogusu_id = auth()->id();
            $otdet->envprogfecha  = date("Y-m-d H:i:s");

            // Estado: 1=parcial, 2=todo enviado
            if ($otdet->cantenvprog >= $otdet->cant) {
                $otdet->sta_envprog = 2;
            } else {
                $otdet->sta_envprog = 1;
            }

            $ot->updated_at = date("Y-m-d H:i:s");
            if($ot->save() and $otdet->save()){
                /* Ahora si: la habilitacion se gasta SOLO si con este envio ya
                   no queda nada por mandar a programacion de esta nota de
                   venta. Va despues del save() a proposito: antes de guardar,
                   el item que se acaba de enviar contaria como pendiente y la
                   habilitacion no se gastaria nunca. */
                try {
                    if(isset($ot->otnotaventa) and !(new \App\Services\HabilitacionNvService)->quedaPorEnviar($ot->otnotaventa->notaventa_id)){
                        $request1->merge(['deldesbloqueo' => 1]);
                        $request1->request->set('deldesbloqueo', 1);
                        clienteBloqueado($ot->cliente_id,0,$request1);
                    }
                } catch (\Throwable $e) {
                    /* \Throwable y no \Exception: un error fatal de PHP no es
                       una excepcion y dejaba un 500 sobre un envio ya guardado.
                       El envio ya quedo guardado: si falla el consumo de la
                       habilitacion no se le devuelve un error al usuario -lo
                       haria reintentar un envio que ya se hizo-. Se anota y la
                       habilitacion se queda viva; cobranza puede retirarla a
                       mano desde la pantalla donde la creo. */
                    \Log::error('No se pudo consumir la habilitacion de la NV '
                        . $ot->otnotaventa->notaventa_id . ' tras enviar el otdet '
                        . $otdet->id . ': ' . $e->getMessage());
                }
                return response()->json([
                    'mensaje'     => 'Registro guardado con exito.',
                    'status'      => '0',
                    'id'          => $otdet->id,
                    'nfila'       => $otdet->id,
                    'dte_id'      => $otdet->id,
                    'sta_envprog' => $otdet->sta_envprog,
                    'cantenvprog' => $otdet->cantenvprog,
                    'kgenvprog'   => $otdet->kgenvprog,
                    'cant'        => $otdet->cant,
                    'kg'          => $otdet->kg,
                ]);
            } else {
                return response()->json([
                    'id' => 0,
                    'mensaje' => "Ocurrio un error al intentar guardar.",
                    'tipo_alert' => 'error'
                ]);
            }

            
        }
    }

    public function calcularPeso(Request $request){
        //dd($request);
        $producto = Producto::findOrFail($request->producto_id);
        $at = $producto->acuerdotecnico;
        $at->at_peso = 0;
        $at->at_espesor = $request->espesorprod;
        return pesounitat($at);
        /* dd(pesounitat($at));
        dd($at); */
    }

}
