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
                    if(isset($ot->otnotaventa) and !$this->quedaItemPorEnviar($ot->otnotaventa->notaventa_id)){
                        $request1->merge(['deldesbloqueo' => 1]);
                        $request1->request->set('deldesbloqueo', 1);
                        clienteBloqueado($ot->cliente_id,0,$request1);
                    }
                } catch (\Exception $e) {
                    /* El envio ya quedo guardado: si falla el consumo de la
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

    /**
     * Queda algo por enviar a programacion en esta nota de venta?
     *
     * Dos cosas cuentan como pendiente:
     *
     *   a) Un item que YA esta en una OT viva y no anulada y todavia no se
     *      envio del todo (sta_envprog <> 2). Se mira el estado del propio
     *      otdet, que es la misma definicion que usa el listado de esta
     *      pantalla: no se reconstruye el numero por otro camino.
     *
     *   b) Una linea de la nota de venta que requiere fabricacion, todavia no
     *      tiene OT, y le queda saldo por fabricar. Decidido con el usuario el
     *      15/12/2026: la habilitacion se conserva hasta que ese item se cree,
     *      se apruebe y se envie.
     *
     * El saldo NO se compara contra notaventadetalle.cant: la OT no se crea con
     * esa cantidad sino con el saldo (cant + cantext - lo ya solicitado a
     * despacho, ver otnv/form.blade.php). Comparar contra cant dejaba la
     * habilitacion viva para siempre en toda linea que ya tuviera solicitud de
     * despacho -69.476 de 80.493 lineas de la base-, es decir el candado
     * financiero no volvia a cerrarse nunca. Lo solicitado se lee de
     * vista_sumsoldespdet, que es de donde lo lee la propia OT: una sola
     * definicion del numero.
     *
     * El enlace linea a linea sale de otdetnvdet, la tabla puente que escribe
     * OtNvController al crear la OT.
     */
    private function quedaItemPorEnviar($notaventa_id)
    {
        if (empty($notaventa_id)) {
            /* Sin nota de venta no se puede comprobar nada: se conserva la
               habilitacion. Fallar hacia el lado que NO gasta el comodin. */
            return true;
        }

        /* a) items ya en una OT, sin terminar de enviar */
        $aux_enot = \DB::selectOne("
            SELECT COUNT(*) AS pendientes
              FROM otdet od
             INNER JOIN ot          ON ot.id  = od.ot_id      AND ot.deleted_at IS NULL
             INNER JOIN otnotaventa onv ON onv.ot_id = ot.id  AND onv.deleted_at IS NULL
             WHERE onv.notaventa_id        = ?
               AND od.requiere_fabricacion = 1
               AND (od.sta_envprog IS NULL OR od.sta_envprog <> 2)
               AND od.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM otanul an
                                WHERE an.ot_id = ot.id AND an.deleted_at IS NULL)
        ", [$notaventa_id]);
        if ($aux_enot && $aux_enot->pendientes > 0) {
            return true;
        }

        /* b) lineas que requieren fabricacion, sin OT todavia y con saldo */
        $aux_sinot = \DB::selectOne("
            SELECT COUNT(*) AS pendientes
              FROM notaventadetalle nvd
              LEFT  JOIN notaventadetalleext ext ON ext.notaventadetalle_id = nvd.id
              LEFT  JOIN vista_sumsoldespdet vsd ON vsd.notaventadetalle_id = nvd.id
             WHERE nvd.notaventa_id         = ?
               AND nvd.requiere_fabricacion = 1
               AND nvd.deleted_at IS NULL
               AND (nvd.cant + COALESCE(ext.cantext,0) - COALESCE(vsd.cantsoldesp,0)) > 0.001
               AND NOT EXISTS (
                     SELECT 1
                       FROM otdetnvdet odn
                      INNER JOIN otdet od2       ON od2.id   = odn.otdet_id AND od2.deleted_at IS NULL
                      INNER JOIN ot ot2          ON ot2.id   = od2.ot_id    AND ot2.deleted_at IS NULL
                      WHERE odn.notaventadetalle_id = nvd.id
                        AND odn.deleted_at IS NULL
                        AND NOT EXISTS (SELECT 1 FROM otanul an2
                                         WHERE an2.ot_id = ot2.id AND an2.deleted_at IS NULL))
        ", [$notaventa_id]);

        return $aux_sinot && $aux_sinot->pendientes > 0;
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
