<?php

namespace App\Http\Controllers;

use App\Http\Requests\ValidarOpDetRegProdTemp;
use App\Models\AcuerdoTecnico;
use App\Models\EtapaProd;
use App\Models\EtapaProdCampo;
use App\Models\AreaProduccionSucEtapaProd;
use App\Models\OpDet;
use App\Models\OpDetRegProd;   // para nombrar el lote en los mensajes de error
use App\Models\OpDetRegProdTemp;
use App\Models\OpDetRegProdTempCampoVal;
use App\Models\OpDetRegProdTempMaq;
use App\Models\OpDetRegProdTempOrigen;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OpDetRegProdTempController extends Controller
{
public function etapaprod()
    {
        can('listar-registro-produccion');
        $data = EtapaProd::etapasProdxPersona();
        $aux_contEtapasProd = count($data);
        if($aux_contEtapasProd==0){
            return redirect()->route('inicio')->with('mensaje','No tiene etapas de produccion asignadas, consulte con el administrador del sistema.')->send();
        }
        if($aux_contEtapasProd==1){
            session(['etapaprod_id' => $data[0]->etapaprod_id]);
            return redirect()->route('opdetregprodtemp');
        }else{
            return redirect()->route('opdetregprodtemp_selecetapaprod');
        }
    }

    public function selecetapaprod(){
        can('listar-registro-produccion');
        return view('opdetregprodtemp.selecetapaprod');
    }
    public function selecetapaprodpage(){
        $datas = EtapaProd::etapasProdxPersona();
        return datatables($datas)->toJson();
    }

    public function setId($id)
    {
        session(['etapaprod_id' => $id]);
        return redirect()->route('opdetregprodtemp_index01');
    }

    /**
     * Resuelve etapaprod_id desde sesión o lo reconstruye automáticamente.
     * Si la sesión expiró y el usuario tiene una sola etapa, la guarda de nuevo
     * y retorna el id. Si tiene más de una, retorna null (el caller redirige).
     * Así el F5 es transparente para usuarios con una sola etapa asignada.
     */
    private function resolverEtapaprodId()
    {
        $id = session('etapaprod_id');
        if ($id) {
            return $id;
        }
        $etapas = EtapaProd::etapasProdxPersona();
        if (count($etapas) == 1) {
            session(['etapaprod_id' => $etapas[0]->etapaprod_id]);
            return $etapas[0]->etapaprod_id;
        }
        return null;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('listar-registro-produccion');
        $data = EtapaProd::etapasProdxPersona();
        $aux_contEtapasProd = count($data);
        if($aux_contEtapasProd==0){
            return redirect()->route('inicio')->with('mensaje','No tiene etapas de produccion asignadas, consulte con el administrador del sistema.')->send();
        }
        if($aux_contEtapasProd==1){
            session(['etapaprod_id' => $data[0]->etapaprod_id]);
            return redirect()->route('opdetregprodtemp_index01');
        }else{
            return redirect()->route('opdetregprodtemp_selecetapaprod');
        }

        //$datas = FormaPago::orderBy('id')->get();
        //return view('opdetregprodtemp.index');
    }

    public function index01()
    {
        can('listar-registro-produccion');

        /* Entrar por aqui es entrar por el camino de siempre, asi que se sueltan
           las marcas del registro por lote. Hacen dos cosas si se quedan vivas:
           el menu seguiria encendido en "Registrar Produccion x Lote" -que no es
           por donde entro- y el selector de lotes de origen seguiria fijado en
           un solo lote, el que venia de la etiqueta. */
        session()->forget('regprodlote_lote_id');
        session()->forget('regprodlote_edit');
        session()->forget('regprodlote_op_id');

        $etapaprod_id = $this->resolverEtapaprodId();
        if (!$etapaprod_id) {
            // Sin sesión y más de una etapa: el usuario debe elegir
            $etapas = EtapaProd::etapasProdxPersona();
            if (count($etapas) == 0) {
                return redirect()->route('inicio')->with('mensaje', 'No tiene etapas de producción asignadas, consulte con el administrador del sistema.');
            }
            return redirect()->route('opdetregprodtemp_selecetapaprod');
        }
        $tablas["etapaprod"] = EtapaProd::findOrFail($etapaprod_id);
        return view('opdetregprodtemp.index', compact('tablas'));
    }

    public function opdetregprodtemppage(){
        $user = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);
        // Resuelve etapaprod_id aunque la sesión haya expirado (un usuario con una sola etapa)
        $aux_etapaprod_id = $this->resolverEtapaprodId();
        if (!$aux_etapaprod_id) {
            return datatables([])->toJson();
        }
        //dd($aux_etapaprod_id);

        $aux_statusaprob = "(opdetregprodtemp.aprobstatus in (0,3) or ISNULL(opdetregprodtemp.aprobstatus))";
        
        $sql = "SELECT opdetregprodtemp.id,opdetregprodtemp.es_muestra,ot.id as ot_id,opdetregprodtemp.etapaprod_id,
                opdet.op_id,opdetregprodtemp.opdet_id,
                /* Nota(s) de venta del item de OT, para la columna de
                   trazabilidad NV/OT/OP. Va como SUBCONSULTA con GROUP_CONCAT y
                   no como join: un item de OT puede atender VARIAS notas de
                   venta y un join multiplicaria las filas del listado. */
                (SELECT GROUP_CONCAT(DISTINCT nvd.notaventa_id ORDER BY nvd.notaventa_id SEPARATOR ',')
                   FROM otdetnvdet odnv
                   INNER JOIN notaventadetalle nvd ON nvd.id = odnv.notaventadetalle_id
                  WHERE odnv.otdet_id = otdet.id AND odnv.deleted_at IS NULL) AS notaventa_ids,
                sucursal.nombre AS sucursal_nombre,
                cliente.razonsocial,
                opdet.kg as opdet_kg,opdet.cant as opdet_cant,opdet.cantrec as opdet_cantrec,
                opdet.kgrec as opdet_kgrec,opdet.cantprod as opdet_cantprod,
                opdet.kgprod as opdet_kgprod,opdet.kgscrap as opdet_kgscrap,
                opdetregprodtemp.kgent,opdetregprodtemp.kgprod,opdetregprodtemp.kgscrap,
                opdetregprodtemp.cantent,opdetregprodtemp.cantprod,
                opdetregprodtemp.unidadmedidaent_id,opdetregprodtemp.unidadmedidasal_id,
                (opdet.kgrec - (opdet.kgprod + opdetregprodtemp.kgprod + opdetregprodtemp.kgscrap)) as kgsaldo,
                opdetregprodtemp.aprobstatus,opdetregprodtemp.aprobobs,
                usuario.nombre AS usuario_nombre,operario.nombre AS operario_nombre,
                opdetregprodtemp.updated_at,
                UNIX_TIMESTAMP(opdetregprodtemp.updated_at) as updatednum_at,
                /* rollo_cerrado: 1 = la UM salida cerro una unidad (cantprod>0), 0 = parcial/abierto */
                (CASE WHEN IFNULL(opdetregprodtemp.cantprod,0) > 0 THEN 1 ELSE 0 END) AS rollo_cerrado,
                /* puede_enviar_aprob: no hay anterior sin enviar DENTRO DEL MISMO ROLLO
                   (mismo opdet_id y sin cerrador entre medio). */
                (SELECT COUNT(*) FROM opdetregprodtemp t1
                    WHERE t1.opdet_id = opdetregprodtemp.opdet_id
                      AND t1.id < opdetregprodtemp.id
                      AND (t1.aprobstatus IS NULL OR t1.aprobstatus = 0)
                      AND t1.deleted_at IS NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM opdetregprodtemp c1
                          WHERE c1.opdet_id = opdetregprodtemp.opdet_id
                            AND c1.id >= t1.id
                            AND c1.id < opdetregprodtemp.id
                            AND IFNULL(c1.cantprod,0) > 0
                            AND c1.deleted_at IS NULL
                      )) = 0 AS puede_enviar_aprob,
                /* puede_eliminar: estado != 2 Y no hay posterior del mismo opdet_id
                   (sin scoping de rollo: eliminar un historico rompe acumulados). */
                (CASE WHEN opdetregprodtemp.aprobstatus = 2 THEN 0
                      WHEN (SELECT COUNT(*) FROM opdetregprodtemp t2
                            WHERE t2.opdet_id = opdetregprodtemp.opdet_id
                              AND t2.id > opdetregprodtemp.id
                              AND t2.deleted_at IS NULL) > 0 THEN 0
                      ELSE 1 END) AS puede_eliminar,
                maquina.nombre AS maquina_nombre,
                unidadmedidasal.nombre AS unidadmedidasal_nombre,
                acuerdotecnico.id AS acuerdotecnico_id,acuerdotecnico.at_impresofoto
                from opdetregprodtemp INNER JOIN sucursal
                ON opdetregprodtemp.sucursal_id=sucursal.id
                INNER JOIN producto
                ON opdetregprodtemp.producto_id=producto.id
                INNER JOIN etapaprod
                ON opdetregprodtemp.etapaprod_id=etapaprod.id
                INNER JOIN opdet
                ON opdetregprodtemp.opdet_id=opdet.id
                /* Maquina del registro: la que eligio el operario al registrar la
                   produccion (opdetregprodtempmaq). Antes se mostraba la programada
                   en la OP (opdetmaquina) y el cambio de maquina en planta no se veia.
                   El join a opdetmaquina queda como respaldo para los registros que
                   no tienen maquina propia: etapas sin maquina y registros anteriores
                   a este cambio. */
                LEFT JOIN opdetregprodtempmaq
                ON opdetregprodtempmaq.opdetregprodtemp_id=opdetregprodtemp.id
                LEFT JOIN opdetmaquina
                ON opdetmaquina.opdet_id=opdet.id
                LEFT JOIN maquina
                ON maquina.id=IFNULL(opdetregprodtempmaq.maquina_id, opdetmaquina.maquina_id)
                LEFT JOIN unidadmedida AS unidadmedidasal
                ON unidadmedidasal.id=opdetregprodtemp.unidadmedidasal_id
                INNER JOIN op
                ON opdet.op_id=op.id
                INNER JOIN otdet
                ON op.otdet_id=otdet.id
                INNER JOIN ot
                ON otdet.ot_id=ot.id
                INNER JOIN cliente
                ON ot.cliente_id=cliente.id
                INNER JOIN usuario
                ON opdetregprodtemp.usuario_id=usuario.id
                INNER JOIN operario
                ON opdetregprodtemp.operario_id=operario.id
                LEFT JOIN acuerdotecnico
                ON acuerdotecnico.producto_id=producto.id
                where opdetregprodtemp.sucursal_id IN ($sucurcadena) 
                AND opdetregprodtemp.etapaprod_id=$aux_etapaprod_id
                AND $aux_statusaprob
                AND isnull(opdetregprodtemp.deleted_at)
                ORDER BY opdetregprodtemp.id desc;";
        //dd($sql);
        $datas = DB::select($sql);

        /* Texto de la columna de trazabilidad: "NV35500 OT13 OP12". Se compone
           aqui y no en el SQL para no repetir la subconsulta de las NV. Es el
           campo que lee la columna del DataTable, asi que es TAMBIEN por lo que
           busca el servidor: escribiendo el numero de la nota de venta ahora se
           encuentra la fila (antes esa columna solo exponia ot_id). */
        foreach ($datas as $aux_fila) {
            $aux_fila->traz = ($aux_fila->notaventa_ids ? 'NV' . $aux_fila->notaventa_ids . ' ' : '')
                . 'OT' . $aux_fila->ot_id . ' OP' . $aux_fila->op_id;
        }
        //dd($datas);
        return datatables($datas)->toJson();
    }

    public function listaropdet()
    {
        $etapaprod_id = $this->resolverEtapaprodId();
        if (!$etapaprod_id) {
            $etapas = EtapaProd::etapasProdxPersona();
            if (count($etapas) == 0) {
                return redirect()->route('inicio')->with('mensaje', 'No tiene etapas de producción asignadas, consulte con el administrador del sistema.');
            }
            return redirect()->route('opdetregprodtemp_selecetapaprod');
        }
        $fechaAct = date("d/m/Y");
        $user = Usuario::findOrFail(auth()->id());
        $tablashtml['sucurArray'] = $user->sucursales->pluck('id')->toArray();
        $tablashtml['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $tablashtml['sucurArray'])->get();
        $tablashtml["etapaprod"] = EtapaProd::findOrFail($etapaprod_id);

        // Maquinas del filtro: solo las de la etapa en la que esta parado el usuario.
        // La relacion vive en maquinaetapaprod. En etapas sin maquinas asignadas el
        // select queda vacio, y la vista lo deshabilita para que se note el motivo.
        $tablashtml["maquinas"] = DB::select("
            SELECT m.id, m.nombre
            FROM   maquina m
            INNER  JOIN maquinaetapaprod mep ON mep.maquina_id = m.id
            WHERE  mep.etapaprod_id = ?
              AND  ISNULL(m.deleted_at)
            ORDER  BY m.nombre
        ", [$etapaprod_id]);

        return view('opdetregprodtemp.listaropdet', compact('fechaAct','tablashtml'));
    }
    public function listaropdetpage(Request $request){
        $datas = consultaopdet($request);
        return datatables($datas)->toJson();
    }

    public function crearini($id, $updatednum_at)
    {
        can('crear-registro-produccion');
        session(['opdet_id' => $id]);
        session(['opdet_updatednum_at' => $updatednum_at]);
        /* Entrada por el flujo normal: se borra el lote que hubiera fijado la
           entrada por lote, para que aqui se vean todos los lotes disponibles
           como siempre. */
        session()->forget('regprodlote_lote_id');
        session()->forget('regprodlote_op_id');
        session()->save();
        return redirect()->route('crear_opdetregprodtemp');
        //dd($updated_at);
        return view('opdetregprodtemp.crear');
    }


    /**
     * Maquinas entre las que el operario puede elegir al registrar produccion,
     * mas la que quedo programada en la OP (informativa).
     *
     * Se listan las maquinas de ESTA etapa (maquinaetapaprod) que estan en una
     * sucursal del usuario. La programada se agrega aunque sea de otra sucursal:
     * si no, una maquina mal configurada dejaria al operario sin poder guardar.
     * Las etapas sin maquinas (Mezclado, Distribucion) devuelven lista vacia y el
     * formulario no muestra el bloque.
     */
    private function maquinasParaRegistro(OpDet $opdet)
    {
        $aux_etapaprod_id = $opdet->areaproduccionsucetapaprod->etapaprod_id;

        // Maquina asignada en la programacion (opdetmaquina): puede no existir.
        $aux_prog = DB::table('opdetmaquina')
            ->join('maquina', 'maquina.id', '=', 'opdetmaquina.maquina_id')
            ->where('opdetmaquina.opdet_id', $opdet->id)
            ->select('maquina.id', 'maquina.nombre')
            ->first();

        // La etapa usa maquina si tiene alguna asignada, sin importar la sucursal.
        $aux_usamaquina = DB::table('maquinaetapaprod')
            ->where('etapaprod_id', $aux_etapaprod_id)
            ->exists();

        $aux_sucursales = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
        if (count($aux_sucursales) == 0) {
            $aux_sucursales = [0];   // sin sucursales asignadas: whereIn no puede ir vacio
        }

        $aux_maquinas = DB::table('maquina as m')
            ->join('maquinaetapaprod as mep', 'mep.maquina_id', '=', 'm.id')
            ->where('mep.etapaprod_id', $aux_etapaprod_id)
            ->whereNull('m.deleted_at')
            ->where(function ($q) use ($aux_sucursales, $aux_prog) {
                $q->whereIn('m.sucursal_id', $aux_sucursales);
                if ($aux_prog) {
                    $q->orWhere('m.id', $aux_prog->id);
                }
            })
            /* kgexceso_permitido viaja al formulario: el margen depende de la
               maquina que elija el operario, y la pantalla tiene que saberlo
               para dejarle escribir mas kg sin ir al servidor. */
            ->select('m.id', 'm.nombre', 'm.kgexceso_permitido')
            ->orderBy('m.nombre')
            ->get();

        return [
            'maquinas'     => $aux_maquinas,
            'maquina_prog' => $aux_prog,
            'usamaquina'   => $aux_usamaquina,
        ];
    }

    /**
     * Resuelve la maquina que se guarda en el registro de produccion.
     *
     * Antes se copiaba ciegamente la programada en la OP. Ahora manda la que
     * selecciono el operario, porque la programada puede estar ocupada y terminar
     * produciendo en otra. Se valida contra maquinaetapaprod: el required del
     * formulario no alcanza, puede llegar cualquier maquina_id por POST.
     * En etapas sin maquinas se conserva el comportamiento anterior (copiar la
     * programada si existe), para no romper Mezclado ni Distribucion.
     */
    private function resolverMaquinaRegistro(OpDet $opdet, $maquina_id)
    {
        $aux_etapaprod_id = $opdet->areaproduccionsucetapaprod->etapaprod_id;
        $aux_usamaquina = DB::table('maquinaetapaprod')
            ->where('etapaprod_id', $aux_etapaprod_id)
            ->exists();

        if (!$aux_usamaquina) {
            $aux_prog = DB::table('opdetmaquina')->where('opdet_id', $opdet->id)->first();
            return $aux_prog ? $aux_prog->maquina_id : null;
        }

        if (!$maquina_id) {
            throw new \Exception('Debe seleccionar la maquina en la que se realizo la produccion.');
        }

        $aux_valida = DB::table('maquina as m')
            ->join('maquinaetapaprod as mep', 'mep.maquina_id', '=', 'm.id')
            ->where('mep.etapaprod_id', $aux_etapaprod_id)
            ->where('m.id', (int) $maquina_id)
            ->whereNull('m.deleted_at')
            ->exists();
        if (!$aux_valida) {
            throw new \Exception('La maquina seleccionada no pertenece a esta etapa de produccion.');
        }

        return (int) $maquina_id;
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function crear()
    {
        can('crear-registro-produccion');
        $opdet_id = session('opdet_id');
        $updatednum_at = session('opdet_updatednum_at');
        // Si la sesión expiró (F5 u otro), redirigir con mensaje en vez de dar 404
        if (!$opdet_id) {
            return redirect()->route('opdetregprodtemp_listaropdet')->with([
                'mensaje'    => 'La sesión expiró. Por favor seleccione nuevamente el ítem de producción.',
                'tipo_alert' => 'alert-warning'
            ]);
        }
        $opdet = OpDet::findOrFail($opdet_id);
        //dd($opdet->areaproduccionsucetapaprod->etapaprod->nombre);
        //dd($opdet->op->otdet->producto->categoriaprod->unidadmedida_id);
        if(strtotime($opdet->updated_at) != $updatednum_at){
            return redirect('opdetregprodtemp/listaropdet')->with([
                'mensaje'=>'Registro Editado por otro usuario. Fecha Hora: '.$opdet->updated_at,
                'tipo_alert' => 'alert-error'
            ]);    
        }
        $tablas["operarios"] = consultaOperarios($opdet->areaproduccionsucetapaprod->etapaprod_id);
        $tablas['unidadmedidas'] = UnidadMedida::orderBy('id')
                        ->get();
        $tablas['unidadmedida_id'] = $opdet->op->otdet->producto->categoriaprod->unidadmedida_id;
        // Campos adicionales configurados para esta etapa (puede ser colección vacía)
        $tablas['campos'] = EtapaProdCampo::where('apsucetapaprod_id', $opdet->apsucetapaprod_id)
                        ->orderBy('orden')->get();
        $tablas['campovals'] = collect(); // sin valores previos en crear
        /* Maquinas para el select del formulario. En crear queda en blanco: el
           operario tiene que elegir en cual produjo (ver maquinasParaRegistro). */
        $tablas = array_merge($tablas, $this->maquinasParaRegistro($opdet));
        $tablas['maquina_sel'] = null;
        /* Unidades de medida de ESTA etapa para ESTE producto: la de salida se
           configura por producto en acuerdotecnicoapsucetapaprod y la de entrada
           es la salida de la etapa anterior del mismo producto. */
        $tablas['um'] = AreaProduccionSucEtapaProd::umProducto(
            $opdet->op->otdet->producto_id,
            $opdet->apsucetapaprod_id
        );
        /* Datos del producto que las formulas de los campos por etapa pueden
           nombrar. El espesor es el de PRODUCCION (otdet.espesorprod): con un
           espesor mas fino el mismo kilo rinde mas unidades, asi que el peso
           unitario se recalcula con el, no con el comprometido en el AT. */
        $aux_otdet = $opdet->op->otdet;
        $aux_at    = $aux_otdet->producto->acuerdotecnico ?? null;
        $aux_esp   = ($aux_otdet->espesorprod > 0) ? $aux_otdet->espesorprod : null;
        $tablas['ctxformula'] = [
            'ancho'         => $aux_at->at_ancho ?? 0,
            'largo'         => $aux_at->at_largo ?? 0,
            'espesor'       => $aux_esp ?: ($aux_at->at_espesor ?? 0),
            'pe'            => $aux_at->materiaprima->pe ?? 0,
            'peso_unitario' => $aux_at ? pesounitatesp($aux_at, $aux_esp) : 0,
            // capas de lamina: 2 doblada, 1 lamina. Evita escribirlo a mano
            'doble'         => $aux_at ? factorlaminaat($aux_at) : 2,
        ];
        return view('opdetregprodtemp.crear', compact('opdet','tablas'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    /**
     * Lista los lotes de la etapa anterior con saldo disponible, para que el
     * operario elija manualmente de cuál(es) viene su registro de producción.
     * $excluir_temp_id: al editar, excluye la reserva propia del registro actual.
     */
    public function lotesOrigen($opdet_id, Request $request)
    {
        can('guardar-registro-produccion');
        $opdet = OpDet::findOrFail($opdet_id);
        $excluirTempId = $request->input('excluir_temp_id');
        $tieneEtapaAnterior = OpDetRegProdTempOrigen::opdetAnterior($opdet) !== null;
        $lotes = $tieneEtapaAnterior ? OpDetRegProdTempOrigen::lotesDisponibles($opdet, $excluirTempId) : collect();

        /* Entrada por lote (RegProdLoteController): el operario ya dijo que rollo
           tiene en la mano, asi que se muestra solo ese y no toda la lista. En el
           flujo normal esta clave no existe y se ven todos, como siempre. */
        $aux_lotefijo = session('regprodlote_lote_id');
        if ($aux_lotefijo) {
            $lotes = $lotes->where('id', (int) $aux_lotefijo)->values();
        }
        return response()->json([
            // Primera etapa (sin etapa anterior): no hay de dónde elegir, kgprod/kgscrap
            // se ingresan directo como hoy. Si HAY etapa anterior, la selección de lote
            // es siempre obligatoria (aunque solo haya 1 lote pendiente).
            'requiere_seleccion' => $tieneEtapaAnterior,
            'lotes' => $lotes,
        ]);
    }

    /**
     * Valida y arma el array [opdetregprod_id => ['kg'=>produccion,'scrap'=>scrap]] de
     * la selección manual de lotes enviada por el operario. Solo aplica si la etapa
     * tiene una etapa anterior (si no, retorna null: no hay de dónde elegir, kgprod/
     * kgscrap se usan tal cual los ingresó el operario). Lanza excepción si no cuadra
     * (nunca cae en silencio al comportamiento anterior cuando hay ambigüedad real).
     */
    /**
     * Kg que la maquina elegida puede procesar por encima de lo que tiene el
     * lote. Es 0 salvo en las maquinas configuradas (extrusoras sin cuenta
     * metros, ver la migracion de maquina.kgexceso_permitido): con 0 todas las
     * validaciones se comportan igual que antes de existir este margen.
     */
    private function excesoPermitido($maquina_id)
    {
        if (!$maquina_id) {
            return 0.0;
        }
        $aux_maq = DB::table('maquina')->where('id', (int) $maquina_id)->first();
        return $aux_maq ? (float) $aux_maq->kgexceso_permitido : 0.0;
    }

    private function validarSeleccionLotes(Request $request, OpDet $opdet, $kgprodReq, $kgscrapReq, $excluirTempId = null)
    {
        $aux_opdetAnt = OpDetRegProdTempOrigen::opdetAnterior($opdet);
        if (!$aux_opdetAnt) {
            return null; // primera etapa: sin origen que elegir (futuro módulo MP)
        }

        $lotesDisponibles = OpDetRegProdTempOrigen::lotesDisponibles($opdet, $excluirTempId);

        $seleccion = $request->input('origen_lote_id', []);
        $seleccionKg = $request->input('origen_kg', []);
        $seleccionScrap = $request->input('origen_scrap', []);
        if (!is_array($seleccion) || count($seleccion) === 0) {
            throw new \Exception('Debe seleccionar de qué lote(s) proviene esta producción.');
        }

        /* Margen de la maquina en la que se esta registrando. Se lee del propio
           formulario porque la maquina la elige el operario ahi mismo. */
        $aux_exceso = $this->excesoPermitido($request->input('maquina_id'));

        $disponiblePorLote = [];
        /* Codigo OT-OP-Lote de cada lote, para nombrarlo en los mensajes de
           error igual que lo ve el operario en la tabla. Viene ya resuelto en
           lotesDisponibles(): no se vuelve a calcular aqui. */
        $aux_codigoPorLote = [];
        foreach ($lotesDisponibles as $l) {
            $disponiblePorLote[$l['id']] = $l['disponible_kg'];
            $aux_codigoPorLote[$l['id']] = isset($l['codigo']) ? $l['codigo'] : (string) $l['id'];
        }

        $selecciones = [];
        $totalProd = 0.0;
        $totalScrap = 0.0;
        $totalExceso = 0.0;   // kg producidos sin respaldo en los lotes de origen
        foreach ($seleccion as $idx => $loteId) {
            /* El id viene del formulario: se normaliza antes de usarlo como
               clave y de buscarlo. Un "5.0" o un " 5" no casarian con las
               claves de $disponiblePorLote -que son enteros- pero MySQL si los
               castea, y un array manipulado haria que find() devolviera una
               coleccion y reventara mas abajo. */
            if (is_array($loteId)) {
                throw new \Exception('La selección de lotes no es válida. Vuelva a cargar la pantalla.');
            }
            $loteId = (int) $loteId;

            $kg = isset($seleccionKg[$idx]) ? (float) str_replace(',', '.', $seleccionKg[$idx]) : 0;
            $scrap = isset($seleccionScrap[$idx]) ? (float) str_replace(',', '.', $seleccionScrap[$idx]) : 0;
            if ($kg <= 0 && $scrap <= 0) continue;
            if (!array_key_exists($loteId, $disponiblePorLote)) {
                /* "Ya no está disponible" no le decia al operario que paso ni
                   que hacer: entre que abrio la pantalla y guardo, otro pudo
                   llevarse el lote. Se dice el motivo con la misma definicion
                   que usa el resto del modulo, y con el codigo del lote, no
                   con el id suelto.

                   excluirTempId importa: al EDITAR un registro, sus propias
                   reservas no cuentan como ajenas. */
                /* Acotado a la etapa que alimenta a esta: sin eso, cambiando
                   el id en el formulario se podrian leer por el mensaje de
                   error los kilos y los operarios de CUALQUIER lote del
                   sistema, de otra OT o de otra sucursal. Lo que no sea de
                   aqui recibe el texto generico, que no revela nada. */
                $aux_lote = OpDetRegProd::where('id', $loteId)
                    ->where('opdet_id', $aux_opdetAnt->id)
                    ->first();
                if (!$aux_lote) {
                    throw new \Exception('Uno de los lotes seleccionados ya no está disponible para esta etapa.'
                        . ' Vuelva a cargar la pantalla para ver los lotes que puede tomar.');
                }

                $aux_motivo = OpDetRegProdTempOrigen::motivoNoDisponible($aux_lote, $excluirTempId);
                if ($aux_motivo === '') {
                    /* Sin motivo de saldo: o el lote no es de la etapa que
                       alimenta a esta, o es una muestra. */
                    $aux_motivo = 'ya no está disponible para esta etapa. Vuelva a cargar la pantalla'
                                . ' para ver los lotes que puede tomar.';
                }
                throw new \Exception('El lote ' . $aux_lote->codigo . ' ' . $aux_motivo);
            }
            /* El margen de la maquina se aplica al lote: el operario puede
               asignarle mas de lo que le queda porque esos kilos salieron del
               lote siguiente, que ya estaba en el deposito. Con margen 0 esto
               es exactamente la validacion de siempre. */
            if (($kg + $scrap) - $disponiblePorLote[$loteId] > $aux_exceso + 0.01) {
                $aux_cod = isset($aux_codigoPorLote[$loteId]) ? $aux_codigoPorLote[$loteId] : $loteId;
                throw new \Exception('Los kg (producción + scrap) asignados al lote '.$aux_cod.' superan su saldo disponible'
                    . ($aux_exceso > 0
                        ? ' incluso con el margen de ' . number_format($aux_exceso, 2, ',', '.') . ' kg de esta máquina.'
                        : '.'));
            }
            /* Lo que exceda el saldo del lote NO se le carga a el: ese lote dio
               todo lo que tenia y nada mas. Se le asigna su disponible y la
               diferencia se anota como exceso, que es material que salio del
               lote siguiente -de otra OT, no seleccionable aqui-. Asi el lote
               de origen queda consumido al 100% y no en negativo. */
            $aux_sobra = ($kg + $scrap) - $disponiblePorLote[$loteId];
            if ($aux_sobra > 0.01) {
                $aux_recorte = min($aux_sobra, $kg);   // el exceso se descuenta de produccion
                $kg          = round($kg - $aux_recorte, 2);
                $totalExceso = round($totalExceso + $aux_recorte, 2);
            }

            $selecciones[$loteId] = ['kg' => $kg, 'scrap' => $scrap];
            $totalProd += $kg;
            $totalScrap += $scrap;
        }

        if (count($selecciones) === 0) {
            throw new \Exception('Debe asignar kg de producción o scrap a al menos un lote de origen.');
        }
        /* La suma por lote debe cuadrar con los kg de produccion, salvo por el
           exceso: esos kilos existen y se produjeron, pero no tienen lote de
           origen al que cargarlos. La tolerancia es EXACTAMENTE el exceso
           calculado, no el margen de la maquina: asi un descuadre que no venga
           de este mecanismo sigue siendo un error, como siempre. */
        if (abs(($totalProd + $totalExceso) - (float) $kgprodReq) > 0.01) {
            throw new \Exception('La suma de kg de producción por lote ('.number_format($totalProd + $totalExceso, 2, ',', '.').') no cuadra con Kg Producción ('.number_format((float) $kgprodReq, 2, ',', '.').').');
        }
        if (abs($totalScrap - (float) $kgscrapReq) > 0.01) {
            throw new \Exception('La suma de scrap por lote ('.number_format($totalScrap, 2, ',', '.').') no cuadra con Kg Scrap ('.number_format((float) $kgscrapReq, 2, ',', '.').').');
        }

        /* El exceso viaja con la seleccion para guardarlo en el registro. Se
           devuelve en una clave que no puede chocar con un id de lote. */
        $selecciones['__exceso'] = $totalExceso;
        return $selecciones;
    }

    public function guardar(ValidarOpDetRegProdTemp $request)
    {
        can('guardar-registro-produccion');
        $opdet = OpDet::findOrFail($request->opdet_id);
        if(strtotime($opdet->updated_at) != $request->guardar_updatednum_at){
            return redirect('opdetregprodtemp/listaropdet')->with([
                'mensaje'=>'Registro Editado por otro usuario. Fecha Hora: '.$opdet->updated_at,
                'tipo_alert' => 'alert-error'
            ]);
        }
        $kgprodReq  = (float) $request->kgprod;
        $kgscrapReq = (float) $request->kgscrap;
        $kgentReq   = $kgprodReq + $kgscrapReq;  // kgent = kgprod + kgscrap (invariante)

        // R1: las muestras físicas no consumen saldo de la OP — saltar validación de kg
        if (!$request->input('es_muestra')) {
            $kgProduccion_temp = $opdet->totales_pendientes->total_kgprod + $opdet->totales_pendientes->total_kgscrap;
            $saldokg_temp = $opdet->saldokg - $kgProduccion_temp;
            /* El margen de la maquina tambien se aplica aqui. Son dos topes
               distintos -este es el saldo de la OP y el otro el del lote de
               origen- y en la practica coinciden, asi que relajar solo uno
               dejaria el registro igual de bloqueado. Con margen 0 es la
               validacion de siempre. */
            $aux_excesoOp = $this->excesoPermitido($request->input('maquina_id'));
            if ($saldokg_temp + $aux_excesoOp < $kgentReq) {
                return redirect('opdetregprodtemp/listaropdet')->with([
                    'mensaje'=>'La cantidad de Kg a registrar excede el saldo disponible en la Orden de Producción Detalle. Kg Saldo Disponible: '.number_format($saldokg_temp, 2, ',', '.')
                        . ($aux_excesoOp > 0 ? ' (margen de la máquina: ' . number_format($aux_excesoOp, 2, ',', '.') . ' kg)' : ''),
                    'tipo_alert' => 'alert-error'
                ]);
            }
        }
        /* Las unidades se resuelven en el servidor con la configuracion del
           producto: lo que venga en los hidden del formulario no decide nada. */
        $umReg = AreaProduccionSucEtapaProd::umProducto(
            $opdet->op->otdet->producto_id,
            $opdet->apsucetapaprod_id
        );
        $request->merge([
            'unidadmedidasal_id' => $umReg['sal_id'],
            'unidadmedidaent_id' => $umReg['ent_id'],
            /* Vacia cuando la etapa no pide contar aparte: asi no queda un
               numero sin unidad, que despues no se puede interpretar. */
            'cantunid_unidadmedida_id' => $umReg['cant_id'],
            'cantunid'                 => $umReg['cant_id'] ? $request->input('cantunid') : null,
        ]);
        // kgent = kgprod + kgscrap (invariante). El operario ingresa kgprod y kgscrap.
        $request->merge(['kgent' => $kgentReq]);

        // Trazabilidad entre etapas: si la etapa anterior tiene más de un lote con
        // saldo, la selección de lote es OBLIGATORIA. Se valida ANTES de crear nada:
        // si falta o no cuadra, se rechaza el guardado completo (nunca cae en
        // silencio al comportamiento automático cuando hay ambigüedad real).
        $seleccionLotes = null;
        if (!$request->input('es_muestra')) {
            try {
                $seleccionLotes = $this->validarSeleccionLotes($request, $opdet, $kgprodReq, $kgscrapReq);
            } catch (\Exception $e) {
                return redirect('opdetregprodtemp/listaropdet')->with([
                    'mensaje' => $e->getMessage(),
                    'tipo_alert' => 'alert-error'
                ]);
            }
        }

        /* Maquina real del registro: la elige el operario en el formulario. Se
           resuelve y valida ANTES de abrir la transaccion, igual que la seleccion
           de lotes, para poder devolver el mensaje sin dejar nada a medias. */
        try {
            $aux_maquina_id = $this->resolverMaquinaRegistro($opdet, $request->input('maquina_id'));
        } catch (\Exception $e) {
            return redirect('opdetregprodtemp/listaropdet')->with([
                'mensaje' => $e->getMessage(),
                'tipo_alert' => 'alert-error'
            ]);
        }

        DB::beginTransaction();
        try {
            $opdet->updated_at = date("Y-m-d H:i:s");
            $opdet->save();
            $opdetregprodtemp = OpDetRegProdTemp::create($request->all());

            // Guardar campos adicionales si la etapa tiene alguno configurado.
            // Los valores llegan en $request->campo_val[etapaprod_campo_id] = valor.
            // Se normaliza el separador decimal a "." para evitar problemas al convertir.
            // Si el campo tiene mapea_campo definido, también actualiza el campo estándar
            // del registro (ej: total_unidades → cantprod).
            /* cantunid incluido: una formula puede calcular las unidades en vez de
               que el operario las escriba. */
            $camposEstandarPermitidos = ['cantprod', 'kgprod', 'kgscrap', 'cantunid'];
            if ($request->has('campo_val') && is_array($request->campo_val)) {
                foreach ($request->campo_val as $campoId => $valor) {
                    $valorLimpio = str_replace(',', '.', $valor);
                    OpDetRegProdTempCampoVal::updateOrCreate(
                        ['opdetregprodtemp_id' => $opdetregprodtemp->id,
                         'etapaprod_campo_id'  => (int)$campoId],
                        ['valor' => $valorLimpio]
                    );
                    // Si el campo mapea a un campo estándar, actualizarlo también
                    $campoConfig = EtapaProdCampo::find((int)$campoId);
                    if ($campoConfig && $campoConfig->mapea_campo
                        && in_array($campoConfig->mapea_campo, $camposEstandarPermitidos)) {

                        $aux_destino = $campoConfig->mapea_campo;

                        /* El mapeo se configura por etapa, pero la unidad de salida
                           es por producto: una misma etapa entrega en kilos para un
                           producto y en unidades para otro. Cuando entrega en kilos,
                           cantprod ES kgprod y un campo no puede pisarlo; su valor
                           son unidades, asi que va a cantunid si la etapa pide
                           contarlas, y si no se descarta. */
                        if ($aux_destino === 'cantprod' and $umReg['sal_id'] == 7) {
                            $aux_destino = $umReg['cant_id'] ? 'cantunid' : null;
                        }

                        if ($aux_destino) {
                            $opdetregprodtemp->{$aux_destino} = (float)$valorLimpio;
                        }
                    }
                }
                $opdetregprodtemp->save();
            }

            // Trazabilidad entre etapas: si la etapa tiene etapa anterior, la selección
            // de lote (con su desglose producción/scrap) ya fue validada arriba y es
            // obligatoria. Si es la primera etapa (sin etapa anterior), no hay origen
            // que registrar.
            if ($seleccionLotes !== null) {
                /* El exceso no es un lote: se saca de la seleccion antes de
                   repartir, y se guarda en el propio registro. */
                $aux_kgexceso = $seleccionLotes['__exceso'] ?? 0;
                unset($seleccionLotes['__exceso']);
                if ($aux_kgexceso > 0) {
                    $opdetregprodtemp->kgexceso = $aux_kgexceso;
                    $opdetregprodtemp->save();
                }
                OpDetRegProdTempOrigen::asignarManual($opdetregprodtemp, $seleccionLotes);
            }

            /* Maquina del registro: la que eligio el operario (ya validada arriba).
               Antes se copiaba la programada en opdetmaquina, asi que un cambio de
               maquina en planta no quedaba en ningun lado. En etapas sin maquinas
               resolverMaquinaRegistro devuelve la programada o null, igual que antes. */
            if ($aux_maquina_id) {
                OpDetRegProdTempMaq::create([
                    'opdetregprodtemp_id' => $opdetregprodtemp->id,
                    'maquina_id'          => $aux_maquina_id,
                ]);
            }

            /* ENTRADA POR LOTE (regprodlote): el operario entro escribiendo el
               numero de lote, asi que el registro se envia a aprobacion aqui
               mismo y no tiene que ir a index01 a pulsar "Enviar". El lote lo
               sigue creando el supervisor al aprobar: esto solo adelanta el paso
               intermedio, no aprueba nada.
               Solo aplica a ese camino: entrando por selecetapaprod -> index01 ->
               listaropdet no cambia absolutamente nada. */
            /* Las DOS puertas de la pantalla rapida: con lote (etapa con
               anterior) y sin lote (primera etapa de la OP, que no tiene de
               donde venir). Las dos se comportan igual a partir de aqui. */
            $aux_porlote   = session('regprodlote_lote_id') ?: session('regprodlote_op_id');
            $aux_avisolote = '';
            if ($aux_porlote) {
                /* Misma regla de orden que enviaraprob(): no se envia si quedo un
                   registro anterior del mismo rollo sin enviar. Si lo hay, este se
                   guarda igual pero SIN enviar y se avisa, para no saltarse la
                   regla por la puerta de atras ni perderle el trabajo al operario. */
                $aux_previo = OpDetRegProdTemp::buscarEnMismoRollo(
                    $opdetregprodtemp->opdet_id,
                    $opdetregprodtemp->id,
                    'anterior',
                    function ($q) {
                        $q->where(function ($q2) {
                            $q2->whereNull('aprobstatus')->orWhere('aprobstatus', 0);
                        });
                    }
                );
                if ($aux_previo) {
                    $aux_avisolote = ' Quedo SIN enviar a aprobacion: debe enviar primero el registro id='
                        . $aux_previo->id . ' del mismo rollo, desde Registrar Produccion.';
                } else {
                    $opdetregprodtemp->aprobstatus    = 1;
                    $opdetregprodtemp->aprobusu_id    = auth()->id();
                    $opdetregprodtemp->aprobfechahora = date('Y-m-d H:i:s');
                    $opdetregprodtemp->save();
                    $aux_avisolote = ' Enviado a aprobacion del supervisor.';
                }
            }

            DB::commit();

            /* Por entrada de lote vuelve al buscador, con el campo vacio, para
               encadenar el siguiente rollo sin pasar por el listado. */
            if ($aux_porlote) {
                return redirect()->route('regprodlote')
                    ->with('mensaje', 'Registro de Produccion creado con exito.' . $aux_avisolote);
            }
            return redirect()->route('opdetregprodtemp_index01')->with('mensaje','Registro de Produccion creado con exito');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect('opdetregprodtemp/listaropdet')->with([
                'mensaje'=>"Error: " . $e->getMessage(),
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
    public function editar($cadena)
    {
        can('editar-registro-produccion');
        //dd($cadena);
        // Separamos por el carácter "&"
        list($id, $updatednum_at) = explode("&", $cadena);
        //$data = OpDetRegProdTemp::findOrFail($id);
        $data = OpDetRegProdTemp::withTrashed()->find($id);    
        if (!$data) {
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje' => 'El registro no existe.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        if ($data->deleted_at) {
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje' => 'El registro fue eliminado por otro usuario.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        if(strtotime($data->updated_at) != $updatednum_at){
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje'=>'Registro Editado por otro usuario. Fecha Hora: '.$data->updated_at,
                'tipo_alert' => 'alert-error'
            ]);
        }
        //dd($id);
        /* $opdet_id = session('opdet_id');
        $updatednum_at = session('opdet_updatednum_at'); */
        $opdet = OpDet::findOrFail($data->opdet_id);
        //dd($opdet);
        $tablas["operarios"] = consultaOperarios($data->etapaprod_id);
        $tablas['unidadmedidas'] = UnidadMedida::orderBy('id')
                        ->get();
        $tablas['unidadmedida_id'] = $opdet->op->otdet->producto->categoriaprod->unidadmedida_id;
        // Campos adicionales y valores existentes para este registro
        $tablas['campos'] = EtapaProdCampo::where('apsucetapaprod_id', $opdet->apsucetapaprod_id)
                        ->orderBy('orden')->get();
        $tablas['campovals'] = OpDetRegProdTempCampoVal::where('opdetregprodtemp_id', $data->id)
                        ->pluck('valor', 'etapaprod_campo_id'); // keyed by campo id
        /* Maquinas para el select. Al editar se precarga la que ya quedo guardada
           en opdetregprodtempmaq, no la programada: si no, una edicion de los kilos
           borraria el cambio de maquina que hizo el operario. */
        $tablas = array_merge($tablas, $this->maquinasParaRegistro($opdet));
        $aux_maqtemp = OpDetRegProdTempMaq::where('opdetregprodtemp_id', $data->id)->first();
        $tablas['maquina_sel'] = $aux_maqtemp ? $aux_maqtemp->maquina_id : null;
        /* Unidades de medida de ESTA etapa para ESTE producto: la de salida se
           configura por producto en acuerdotecnicoapsucetapaprod y la de entrada
           es la salida de la etapa anterior del mismo producto. */
        $tablas['um'] = AreaProduccionSucEtapaProd::umProducto(
            $opdet->op->otdet->producto_id,
            $opdet->apsucetapaprod_id
        );
        /* Datos del producto que las formulas de los campos por etapa pueden
           nombrar. El espesor es el de PRODUCCION (otdet.espesorprod): con un
           espesor mas fino el mismo kilo rinde mas unidades, asi que el peso
           unitario se recalcula con el, no con el comprometido en el AT. */
        $aux_otdet = $opdet->op->otdet;
        $aux_at    = $aux_otdet->producto->acuerdotecnico ?? null;
        $aux_esp   = ($aux_otdet->espesorprod > 0) ? $aux_otdet->espesorprod : null;
        $tablas['ctxformula'] = [
            'ancho'         => $aux_at->at_ancho ?? 0,
            'largo'         => $aux_at->at_largo ?? 0,
            'espesor'       => $aux_esp ?: ($aux_at->at_espesor ?? 0),
            'pe'            => $aux_at->materiaprima->pe ?? 0,
            'peso_unitario' => $aux_at ? pesounitatesp($aux_at, $aux_esp) : 0,
            // capas de lamina: 2 doblada, 1 lamina. Evita escribirlo a mano
            'doble'         => $aux_at ? factorlaminaat($aux_at) : 2,
        ];
        return view('opdetregprodtemp.editar', compact('data','opdet','tablas'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function actualizar(ValidarOpDetRegProdTemp $request, $id)
    {
        //$opdetregprodtemp = OpDetRegProdTemp::findOrFail($id);
        //dd($request);
        $opdetregprodtemp = OpDetRegProdTemp::withTrashed()->find($id);    
        if (!$opdetregprodtemp) {
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje'=>'El registro no existe',
                'tipo_alert' => 'alert-error'
            ]);
        }
        if ($opdetregprodtemp->deleted_at) {
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje'=>'El registro fue eliminado por otro usuario.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        if(strtotime($opdetregprodtemp->updated_at) != $request->editar_updatednum_at){
            return redirect('opdetregprodtemp/index01')->with([
                'mensaje'=>'Registro Editado por otro usuario. Fecha Hora: '.$opdetregprodtemp->updated_at,
                'tipo_alert' => 'alert-error'
            ]);
        }
        $opdetPrevio = OpDet::findOrFail($opdetregprodtemp->opdet_id);
        $kgprodReq  = (float) $request->kgprod;
        $kgscrapReq = (float) $request->kgscrap;
        $kgentReq   = $kgprodReq + $kgscrapReq;

        // Selección de lote obligatoria si la etapa tiene etapa anterior (excluye la
        // reserva propia de este temp para que su saldo previo no se descuente 2 veces).
        $seleccionLotes = null;
        if (!$request->input('es_muestra')) {
            try {
                $seleccionLotes = $this->validarSeleccionLotes($request, $opdetPrevio, $kgprodReq, $kgscrapReq, $opdetregprodtemp->id);
            } catch (\Exception $e) {
                return redirect()->route('opdetregprodtemp_index01')->with([
                    'mensaje' => $e->getMessage(),
                    'tipo_alert' => 'alert-error'
                ]);
            }
        }

        /* Misma resolucion de maquina que en guardar: se valida antes de la
           transaccion para devolver el mensaje sin tocar nada. */
        try {
            $aux_maquina_id = $this->resolverMaquinaRegistro($opdetPrevio, $request->input('maquina_id'));
        } catch (\Exception $e) {
            return redirect()->route('opdetregprodtemp_index01')->with([
                'mensaje' => $e->getMessage(),
                'tipo_alert' => 'alert-error'
            ]);
        }

        /* Estado ANTES de tocar nada, para el log de cambios. Se lee aqui y no
           dentro de la transaccion porque despues del update() el "original" ya
           no existe: hay que fotografiarlo primero.

           Se cargan los campos adicionales de la etapa, que son lo que edita el
           operario. NO se cargan los origenes: esos lotes los reasigna el FIFO
           solo en cada edicion, asi que apareceria un cambio en cada guardado
           aunque nadie hubiera tocado nada, y taparia los cambios de verdad.

           La maquina NO va como relacion sino como un dato mas del registro: la
           fila de opdetregprodtempmaq se borra y se recrea en cada edicion, asi
           que comparada como relacion saldria siempre "eliminada" y "nueva" por
           el cambio de id, incluso siendo la misma maquina. Comparada por su
           valor, solo aparece cuando de verdad cambia. */
        $aux_tempOriginal = OpDetRegProdTemp::with(['campovalues'])->find($id);
        if ($aux_tempOriginal) {
            $aux_tempOriginal->maquina_id = OpDetRegProdTempMaq::where('opdetregprodtemp_id', $id)
                ->value('maquina_id');
        }

        DB::beginTransaction();
        try {
            $opdet = OpDet::findOrFail($opdetregprodtemp->opdet_id);
            $opdet->updated_at = date("Y-m-d H:i:s");
            $opdet->save();

            // kgent = kgprod + kgscrap (invariante). El operario ingresa kgprod y kgscrap.
            $request->merge(['kgent' => $kgentReq]);

            /* Las unidades se resuelven en el servidor con la configuracion del
               producto: lo que venga en los hidden del formulario no decide nada. */
            $umReg = AreaProduccionSucEtapaProd::umProducto(
                $opdet->op->otdet->producto_id,
                $opdet->apsucetapaprod_id
            );
            $request->merge([
                'unidadmedidasal_id' => $umReg['sal_id'],
                'unidadmedidaent_id' => $umReg['ent_id'],
                /* Vacia cuando la etapa no pide contar aparte: asi no queda un
                   numero sin unidad, que despues no se puede interpretar. */
                'cantunid_unidadmedida_id' => $umReg['cant_id'],
                'cantunid'                 => $umReg['cant_id'] ? $request->input('cantunid') : null,
            ]);

            /* usuario_id es QUIEN REGISTRO la produccion, y editar no cambia eso.
               El formulario manda un hidden con el usuario actual -lo necesita al
               crear, porque crear y editar comparten la misma vista- y como el
               campo es fillable, update($request->all()) lo pisaba: el registro
               cambiaba de dueno con cada edicion.

               La consecuencia no era cosmetica: en regprodlote cada operario ve
               y corrige SUS registros, asi que un rechazo corregido por un
               companero desaparecia de la lista del operario que lo hizo y
               aparecia en la del que lo corrigio. Y la columna "Usuario" del
               listado mostraba al ultimo editor, no a quien registro.

               Quien edito queda en logcambio, con usuario, IP y fecha, asi que
               no hace falta guardarlo aqui. */
            $request->merge(['usuario_id' => $opdetregprodtemp->usuario_id]);

            $opdetregprodtemp->update($request->all());

            // Actualizar campos adicionales (reemplazar los existentes).
            // Se normaliza el separador decimal a "." para evitar problemas al convertir.
            // Si el campo tiene mapea_campo definido, también actualiza el campo estándar.
            /* cantunid incluido: una formula puede calcular las unidades en vez de
               que el operario las escriba. */
            $camposEstandarPermitidos = ['cantprod', 'kgprod', 'kgscrap', 'cantunid'];
            if ($request->has('campo_val') && is_array($request->campo_val)) {
                foreach ($request->campo_val as $campoId => $valor) {
                    $valorLimpio = str_replace(',', '.', $valor);
                    OpDetRegProdTempCampoVal::updateOrCreate(
                        ['opdetregprodtemp_id' => $opdetregprodtemp->id,
                         'etapaprod_campo_id'  => (int)$campoId],
                        ['valor' => $valorLimpio]
                    );
                    $campoConfig = EtapaProdCampo::find((int)$campoId);
                    if ($campoConfig && $campoConfig->mapea_campo
                        && in_array($campoConfig->mapea_campo, $camposEstandarPermitidos)) {

                        $aux_destino = $campoConfig->mapea_campo;

                        /* El mapeo se configura por etapa, pero la unidad de salida
                           es por producto: una misma etapa entrega en kilos para un
                           producto y en unidades para otro. Cuando entrega en kilos,
                           cantprod ES kgprod y un campo no puede pisarlo; su valor
                           son unidades, asi que va a cantunid si la etapa pide
                           contarlas, y si no se descarta. */
                        if ($aux_destino === 'cantprod' and $umReg['sal_id'] == 7) {
                            $aux_destino = $umReg['cant_id'] ? 'cantunid' : null;
                        }

                        if ($aux_destino) {
                            $opdetregprodtemp->{$aux_destino} = (float)$valorLimpio;
                        }
                    }
                }
                $opdetregprodtemp->save();
            }

            // Trazabilidad entre etapas: reasignar la selección de lotes con los kg
            // actualizados (borra las filas previas del temp y las recrea).
            if ($seleccionLotes !== null) {
                /* El exceso no es un lote: se saca de la seleccion antes de
                   repartir, y se guarda en el propio registro. */
                $aux_kgexceso = $seleccionLotes['__exceso'] ?? 0;
                unset($seleccionLotes['__exceso']);
                if ($aux_kgexceso > 0) {
                    $opdetregprodtemp->kgexceso = $aux_kgexceso;
                    $opdetregprodtemp->save();
                }
                OpDetRegProdTempOrigen::asignarManual($opdetregprodtemp, $seleccionLotes);
            }

            /* Maquina del registro: se reemplaza por la que eligio el operario en
               esta edicion (ya validada arriba), no por la programada. */
            OpDetRegProdTempMaq::where('opdetregprodtemp_id', $opdetregprodtemp->id)->delete();
            if ($aux_maquina_id) {
                OpDetRegProdTempMaq::create([
                    'opdetregprodtemp_id' => $opdetregprodtemp->id,
                    'maquina_id'          => $aux_maquina_id,
                ]);
            }

            /* CORRECCION DE UN RECHAZO ENTRADA POR LOTE: el operario llego aqui
               desde el bloque de rechazados de regprodlote (regprodlote/corregir,
               que dejo la marca en sesion). Al guardar se reenvia a aprobacion,
               porque si no el registro se queda en 3 y el supervisor NO vuelve a
               verlo: su pantalla solo lista los que estan en 1. El operario creeria
               que ya lo mando.
               Editando por el camino de siempre (index01) nada cambia: el registro
               sigue en 3 y se reenvia a mano, como hasta ahora. */
            $aux_corrlote = (session('regprodlote_edit') == $opdetregprodtemp->id);
            if ($aux_corrlote) {
                $opdetregprodtemp->aprobstatus    = 1;
                $opdetregprodtemp->aprobusu_id    = auth()->id();
                $opdetregprodtemp->aprobfechahora = date('Y-m-d H:i:s');
                $opdetregprodtemp->save();
            }

            /* Que cambio en esta edicion: se compara el estado de antes con el
               de ahora y se deja en logcambio, igual que producto, cliente o el
               acuerdo tecnico. Hay que releer el registro con las relaciones
               para que la comparacion vea los campos adicionales y la maquina
               ya actualizados, no los que tenia en memoria.

               Va dentro de la transaccion, como en el resto del proyecto: si
               fallara el log, la edicion se revierte con el. */
            if ($aux_tempOriginal) {
                $aux_tempModificado = OpDetRegProdTemp::with(['campovalues'])
                    ->find($opdetregprodtemp->id);
                if ($aux_tempModificado) {
                    /* La maquina, por valor y no por relacion: ver el comentario
                       de arriba. Es un atributo suelto para la comparacion, este
                       modelo no se guarda. */
                    $aux_tempModificado->maquina_id = OpDetRegProdTempMaq::where(
                        'opdetregprodtemp_id', $opdetregprodtemp->id
                    )->value('maquina_id');

                    guardarLogCambioModelo(
                        $aux_tempModificado,
                        ['campovalues'],
                        $aux_tempOriginal
                    );
                }
            }

            DB::commit();

            if ($aux_corrlote) {
                session()->forget('regprodlote_edit');
                return redirect()->route('regprodlote')
                    ->with('mensaje', 'Registro ' . $opdetregprodtemp->id
                        . ' corregido y reenviado a aprobacion del supervisor.');
            }
            return redirect()->route('opdetregprodtemp_index01')->with('mensaje','Registro de produccion actualizado con exito');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('opdetregprodtemp_index01')->with([
                'mensaje'=>"Error: " . $e->getMessage(),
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
    public function eliminar(Request $request, $id)
    {
        if(can('eliminar-registro-produccion',false)){
            //dd($request);
            if ($request->ajax()) {
                $opdetregprodtemp = OpDetRegProdTemp::withTrashed()->find($request->id);    
                if (!$opdetregprodtemp) {
                    return response()->json([
                        'id' => 0,
                        'mensaje' => 'El registro no existe.',
                        'tipo_alert' => 'error'
                    ]);
                }

                if ($opdetregprodtemp->deleted_at) {
                    return response()->json([
                        'id' => 0,
                        'mensaje' => 'El registro fue eliminado por otro usuario.',
                        'tipo_alert' => 'error'
                    ]);
                }
                
                if(strtotime($opdetregprodtemp->updated_at) != $request->updated_at){
                    return response()->json([
                        'id' => 1,
                        'mensaje' => "Registro no se pudo eliminar, fue modificado por otro usuario.",
                        'tipo_alert' => "error"
                    ]);
                }

                $aux_regAso = false;
                $aux_tabla = [];
                /* if(count($opdetregprodtemp->areaproduccion) > 0){
                    $aux_regAso = true;
                    $aux_tabla[] = "Orden de Produccion";
                } */
                if($aux_regAso){
                    return response()->json([
                        'id' => 1,
                        'mensaje' => "No se puede eliminar, tiene registros asociados a la tabla: " . implode(", ", $aux_tabla) . ".",
                        'tipo_alert' => "error"
                    ]);
                }

                // Regla: no eliminar un registro ya aprobado supervisor (estado 2),
                // porque ya paso a opdetregprod (eso requiere la funcionalidad futura
                // "Anular registro aprobado").
                if ($opdetregprodtemp->aprobstatus == 2) {
                    return response()->json([
                        'id' => 1,
                        'mensaje' => 'No se puede eliminar: el registro ya fue aprobado por supervisor y existe en opdetregprod. Se requiere la funcionalidad de "Anular registro aprobado" (en desarrollo).',
                        'tipo_alert' => 'error'
                    ]);
                }

                // Regla orden DESC para ELIMINAR: no se scopea al rollo. Cualquier posterior
                // del mismo opdet_id bloquea — porque eliminar un registro historico rompe
                // los acumulados (kgprod, cantprod, etc.) del opdet y de rollos ya cerrados.
                // Esto es mas estricto que aprobar/rechazar (que si se scopean al rollo).
                $posterior = OpDetRegProdTemp::where('opdet_id', $opdetregprodtemp->opdet_id)
                    ->where('id', '>', $opdetregprodtemp->id)
                    ->whereNull('deleted_at')
                    ->orderBy('id', 'desc')
                    ->first();
                if ($posterior) {
                    $esParcial = (($opdetregprodtemp->cantprod ?? 0) == 0);
                    $posteriorCerroRollo = (($posterior->cantprod ?? 0) > 0);
                    if ($esParcial && $posteriorCerroRollo) {
                        $msg = 'No se puede eliminar: este registro es parcial (rollo abierto) y existe un registro posterior id='
                            . $posterior->id . ' que ya cerro rollo (UM salida con cierre). Si lo elimina, el rollo posterior quedaria incompleto en kg. Debe eliminar primero los registros posteriores del mismo OpDet.';
                    } else {
                        $msg = 'No se puede eliminar: existe un registro posterior id='
                            . $posterior->id . ' del mismo OpDet. Debe eliminarlo primero (orden descendente).';
                    }
                    return response()->json([
                        'id' => 1,
                        'mensaje' => $msg,
                        'tipo_alert' => 'error'
                    ]);
                }
                DB::beginTransaction();
                try {
                    OpDetRegProdTemp::destroy($request->id);
                    $opdetregprodtemp = OpDetRegProdTemp::withTrashed()->findOrFail($request->id);
                    $opdetregprodtemp->usuariodel_id = auth()->id();
                    $opdetregprodtemp->save();
                    DB::commit();
                    return response()->json(['mensaje' => 'ok']);
                } catch (\Exception $e) {
                    DB::rollBack();
                    return response()->json([
                        'mensaje'=>"Error: " . $e->getMessage(),
                        'tipo_alert' => 'alert-error'
                    ]);
                }
            } else {
                abort(404);
            }
        }else{
            return response()->json(['mensaje' => 'ne']);
        }
    }

    public function enviaraprob(Request $request)
    {
        if ($request->ajax()) {
            $opdetregprodtemp = OpDetRegProdTemp::withTrashed()->find($request->id);    
            if (!$opdetregprodtemp) {
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'El registro no existe.',
                    'tipo_alert' => 'error'
                ]);
            }

            if ($opdetregprodtemp->deleted_at) {
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'El registro fue eliminado por otro usuario.',
                    'tipo_alert' => 'error'
                ]);
            }
            if(strtotime($opdetregprodtemp->updated_at) != $request->updated_at){
                return response()->json([
                    'id' => 0,
                    'mensaje'=>'Registro fué modificado por otro usuario.',
                    'tipo_alert' => 'error'
                ]);
            }

            // Regla orden ASC dentro del mismo rollo (opdet_id): no enviar a aprobacion
            // un registro si existe otro anterior del mismo OpDet y ROLLO ABIERTO (sin
            // cerrador entre medio) aun sin enviar (aprobstatus NULL o 0).
            $previoBloqueante = OpDetRegProdTemp::buscarEnMismoRollo(
                $opdetregprodtemp->opdet_id,
                $opdetregprodtemp->id,
                'anterior',
                function ($q) {
                    $q->where(function ($q2) {
                        $q2->whereNull('aprobstatus')->orWhere('aprobstatus', 0);
                    });
                }
            );
            if ($previoBloqueante) {
                return response()->json([
                    'id' => 0,
                    'mensaje' => 'No se puede enviar a aprobacion. Debe enviar primero el registro anterior id='
                        . $previoBloqueante->id . ' del mismo OpDet y rollo abierto. El envio debe hacerse en orden ascendente.',
                    'tipo_alert' => 'error'
                ]);
            }

            $opdetregprodtemp->aprobstatus = 1;
            $opdetregprodtemp->aprobusu_id = auth()->id();
            $opdetregprodtemp->aprobfechahora = date("Y-m-d H:i:s");

            DB::beginTransaction();
            try {
                $opdetregprodtemp->save();
                DB::commit();
                return response()->json([
                    'mensaje' => 'ok',
                    'id' => $request->id,
                    'nfila' => $request->nfila,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'mensaje'=>"Error: " . $e->getMessage(),
                    'tipo_alert' => 'alert-error'
                ]);
            }

        }
    }
}

function consultaopdet($request){
    $user = Usuario::findOrFail(auth()->id());
    $sucurArray = $user->sucursales->pluck('id')->toArray();
    $sucurcadena = implode(",", $sucurArray);
    $aux_etapaprod_id = session('etapaprod_id');

    if(!isset($request->sucursal_id) or empty($request->sucursal_id)){
        $aux_condsucursal_id = " true ";
    }else{
        if(is_array($request->sucursal_id)){
            $aux_sucursal = implode ( ',' , $request->sucursal_id);
        }else{
            $aux_sucursal = $request->sucursal_id;
        }
        $sucurArray = implode ( ',' , $user->sucursales->pluck('id')->toArray());
        $aux_condsucursal_id = " (ot.sucursal_id in ($aux_sucursal) and ot.sucursal_id in ($sucurArray))";
    }

    if(empty($request->fechad) or empty($request->fechah)){
        $aux_condFecha = " true";
    }else{
        $fecha = date_create_from_format('d/m/Y', $request->fechad);
        $fechad = date_format($fecha, 'Y-m-d')." 00:00:00";
        $fecha = date_create_from_format('d/m/Y', $request->fechah);
        $fechah = date_format($fecha, 'Y-m-d')." 23:59:59";
        $aux_condFecha = "opdet.fechahora>='$fechad' and opdet.fechahora<='$fechah'";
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
    if(empty($request->notaventa_id)){
        $aux_condnotaventa_id = " true";
    }else{
        $aux_condnotaventa_id = "otnotaventa.notaventa_id='$request->notaventa_id'";
    }
    // Filtro por OT: se usa intval() para evitar inyección SQL
    if(empty($request->ot_id)){
        $aux_condot_id = " true";
    }else{
        $aux_condot_id = "ot.id = " . intval($request->ot_id);
    }

    /* Filtro por OP. El campo existe en la pantalla y el javascript lo manda en
       la consulta desde siempre, pero aqui no se leia: escribir el numero de OP
       no filtraba nada. Coincidencia exacta -no LIKE- para que pedir la OP 6 no
       traiga tambien la 16 ni la 60. intval() por la misma razon que en OT: la
       consulta se arma concatenando. */
    if(empty($request->op_id)){
        $aux_condop_id = " true";
    }else{
        $aux_condop_id = "opdet.op_id = " . intval($request->op_id);
    }

    $aux_condproducto_id = " true";
    if(!empty($request->producto_id)){
        /*
        $aux_condproducto_id = str_replace(".","",$request->producto_id);
        $aux_condproducto_id = str_replace("-","",$aux_condproducto_id);
        $aux_condproducto_id = "notaventadetalle.producto_id='$aux_condproducto_id'";
        */

        $aux_codprod = explode(",", $request->producto_id);
        $aux_codprod = implode ( ',' , $aux_codprod);
        $aux_condproducto_id = "otdet.producto_id in ($aux_codprod)";
    }

    $aux_condmodulo_id = "";
    if(isset($request->modulo_id)){
        $aux_condmodulo_id = " and clientedesbloqueadomodulo.modulo_id = $request->modulo_id";
    }

    // Filtro por lote: el operario tiene delante un rollo con su etiqueta y necesita
    // saber en que item debe registrarlo. Busca el opdet que CONSUME ese lote, no el
    // que lo produjo: el de la misma OP cuyo orden es el inmediatamente superior al
    // del opdet de origen. Es la inversa de OpDetRegProdTempOrigen::opdetAnterior().
    $aux_condlote_id = " true";
    if(!empty($request->lote_id)){
        /* Admite el numero de lote o el codigo OT-OP-Lote de la etiqueta.
           Con intval, "2-2-16" se convertia en 2 y se listaba el item
           de otro lote, sin decir nada. */
        $aux_lote = \App\Models\OpDetRegProd::idDeTexto($request->lote_id); // entero: la consulta se arma concatenando
        if($aux_lote > 0){
            $aux_condlote_id = "opdet.id IN (
                SELECT oc.id
                FROM   opdetregprod odrp
                INNER  JOIN opdet oo ON oo.id = odrp.opdet_id
                INNER  JOIN areaproduccionsucetapaprod ao ON ao.id = oo.apsucetapaprod_id
                INNER  JOIN opdet oc ON oc.op_id = oo.op_id AND oc.id <> oo.id AND ISNULL(oc.deleted_at)
                INNER  JOIN areaproduccionsucetapaprod ac ON ac.id = oc.apsucetapaprod_id
                WHERE  odrp.id = $aux_lote
                  AND  ISNULL(odrp.deleted_at)
                  AND  ac.orden = (SELECT MIN(a2.orden)
                                   FROM   opdet o2
                                   INNER  JOIN areaproduccionsucetapaprod a2 ON a2.id = o2.apsucetapaprod_id
                                   WHERE  o2.op_id = oo.op_id AND a2.orden > ao.orden
                                     AND  ISNULL(o2.deleted_at))
            )";
        }
    }

    // Filtro por maquina asignada al item (opdetmaquina, que ya viene en el LEFT JOIN).
    // Admite varias. Se fuerzan a entero para no abrir la puerta a inyeccion, ya que
    // la consulta se arma concatenando.
    $aux_condmaquina_id = " true";
    if(!empty($request->maquina_id)){
        $aux_maquinas = is_array($request->maquina_id)
            ? $request->maquina_id
            : explode(",", $request->maquina_id);
        $aux_maquinas = array_filter(array_map('intval', $aux_maquinas));
        if(count($aux_maquinas) > 0){
            $aux_condmaquina_id = "opdetmaquina.maquina_id in (" . implode(",", $aux_maquinas) . ")";
        }
    }

    $sql = "SELECT opdet.id,op.id AS op_id,ot.id AS ot_id,otdet.id AS otdet_id,
            otnotaventa.notaventa_id,opdet.created_at,etapaprod.nombre AS etapaprod_nombre,cliente.razonsocial ,opdet.obs,maquina.nombre AS maquina_nombre,
            acuerdotecnico.id as acuerdotecnico_id,otdet.producto_id as producto_id,
			opdet.kg,opdet.cant,opdet.cantrec,opdet.kgrec,opdet.cantprod,opdet.kgprod,opdet.kgscrap,opdet.mtslineal,
            opdet.saldokg,
            ot.cliente_id,cliente.limitecredito,
            IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
            IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
            IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
            IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
            clientedesbloqueado.obs as clientedesbloqueado_obs,
            opdet.updated_at,UNIX_TIMESTAMP(opdet.updated_at) as updatednum_at,
            ultimo_prod.latest_opdetregprod_id
            from opdet INNER JOIN op
            ON opdet.op_id=op.id
            INNER JOIN otdet
            ON op.otdet_id=otdet.id
            INNER JOIN ot
            ON otdet.ot_id=ot.id
            INNER JOIN areaproduccionsucetapaprod
            ON areaproduccionsucetapaprod.id = opdet.apsucetapaprod_id
            INNER JOIN cliente
            ON cliente.id = ot.cliente_id
            INNER JOIN etapaprod
            ON etapaprod.id = areaproduccionsucetapaprod.etapaprod_id
            LEFT JOIN otnotaventa
            ON otnotaventa.ot_id = ot.id AND ISNULL(otnotaventa.deleted_at)
            LEFT JOIN opdetmaquina
            ON opdetmaquina.opdet_id = opdet.id
            LEFT JOIN maquina
            ON maquina.id = opdetmaquina.maquina_id
            LEFT JOIN vista_datacobranza
            ON vista_datacobranza.cliente_id = ot.cliente_id

            LEFT JOIN clientedesbloqueado
            ON clientedesbloqueado.cliente_id = ot.cliente_id and clientedesbloqueado.notaventa_id = otnotaventa.notaventa_id and not isnull(clientedesbloqueado.notaventa_id) and isnull(clientedesbloqueado.deleted_at)
            LEFT JOIN clientedesbloqueadomodulo
            ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id $aux_condmodulo_id
            LEFT JOIN modulo
            ON modulo.id = clientedesbloqueadomodulo.modulo_id
            LEFT JOIN clientedesbloqueadopro
            ON clientedesbloqueadopro.cliente_id = ot.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)

            LEFT JOIN (
                SELECT opdet_id, MAX(id) AS latest_opdetregprod_id
                FROM opdetregprod
                WHERE isnull(deleted_at) AND aprobstatus = 2
                GROUP BY opdet_id
            ) AS ultimo_prod ON ultimo_prod.opdet_id = opdet.id

            LEFT JOIN clientedesbloqueado as clientedesbloqueado_orddesp
            ON clientedesbloqueado_orddesp.cliente_id = ot.cliente_id and clientedesbloqueado_orddesp.notaventa_id = otnotaventa.notaventa_id and not isnull(clientedesbloqueado_orddesp.notaventa_id) and isnull(clientedesbloqueado_orddesp.deleted_at)
            LEFT JOIN clientedesbloqueadomodulo as clientedesbloqueadomodulo_orddesp
            ON clientedesbloqueadomodulo_orddesp.clientedesbloqueado_id = clientedesbloqueado_orddesp.id and clientedesbloqueadomodulo_orddesp.modulo_id = 7
            LEFT JOIN acuerdotecnico
            ON acuerdotecnico.producto_id = otdet.producto_id AND ISNULL(acuerdotecnico.deleted_at)
            where ot.sucursal_id IN ($sucurcadena) 
            AND areaproduccionsucetapaprod.etapaprod_id=$aux_etapaprod_id
            AND $aux_condsucursal_id
            AND $aux_condFecha
            AND $aux_condrut
            AND $aux_condnotaventa_id
            AND $aux_condot_id
            AND $aux_condop_id
            AND $aux_condproducto_id
            AND $aux_condmaquina_id
            AND $aux_condlote_id
            AND opdet.kgrec > 0 AND (opdet.saldokg > 0)
            AND opdet.id not in (SELECT opdetcerr.opdet_id from opdetcerr WHERE  isnull(opdetcerr.deleted_at))
            AND isnull(opdet.deleted_at)
            ORDER BY opdet.id desc;";
    //dd($sql);

    $datas = DB::select($sql);
    $resultado = [];
    //dd($datas);
    foreach ($datas as &$data) {
        $acuerdotecnico = AcuerdoTecnico::findOrFail($data->acuerdotecnico_id);
        $data->nombre_producto = $acuerdotecnico->nombre_producto;
        $opdet = OpDet::findOrFail($data->id);
        $pendientes = $opdet->totales_pendientes;
        //dd($data);

        // Sumar a los totales agregados de opdet los pendientes aun no aprobados.
        // total_cantprod/total_kgprod vienen de getTotalesPendientesAttribute (opdetregprodtemp).
        $data->cantprod += $pendientes->total_cantprod;
        $data->kgprod   += $pendientes->total_kgprod;
        $data->kgscrap  += $pendientes->total_kgscrap;
        $data->mtslineal += $pendientes->total_mtslineal;
        $data->saldokg -= ($pendientes->total_kg + $pendientes->total_kgscrap);
        if($data->saldokg > 0)
            $resultado[] = $data;
        //dd($opdet->opdetregprodtemps);
        //$data->operarios = $opdet->operariosAsignados();
    }
    $datas = $resultado;
    filtrarclientesbloqueados($request,$datas);
    return $datas;    
}

function consultaOperarios($etapaprod_id){
    $user = Usuario::findOrFail(auth()->id());
    $sucurArray = $user->sucursales->pluck('id')->toArray();
    $sucurcadena = implode(",", $sucurArray);
    $aux_etapaprod_id = $etapaprod_id;
    $sql = "SELECT operario.id,operario.nombre,sucursal.nombre as sucursal_nombre,
            GROUP_CONCAT(DISTINCT concat(sucursal.nombre, '/' ,areaproduccion.nombre,'/',etapaprod.nombre)) as areaproduccion_nombre
            from operario LEFT JOIN operario_areaproduccionsucep
            ON operario.id = operario_areaproduccionsucep.operario_id
            LEFT JOIN areaproduccionsucetapaprod
            ON operario_areaproduccionsucep.areaproduccionsucep_id = areaproduccionsucetapaprod.id
            LEFT JOIN areaproduccionsuc
            ON areaproduccionsucetapaprod.areaproduccionsuc_id = areaproduccionsuc.id
            LEFT JOIN etapaprod
            ON etapaprod.id = areaproduccionsucetapaprod.etapaprod_id
            LEFT JOIN sucursal
            ON sucursal.id = areaproduccionsuc.sucursal_id
            LEFT JOIN areaproduccion
            ON areaproduccion.id = areaproduccionsuc.areaproduccion_id
            where operario.activo=1
            AND isnull(operario.deleted_at)
            AND sucursal.id in ($sucurcadena)
            AND etapaprod.id = $aux_etapaprod_id
            GROUP BY operario.id;";

    return DB::select($sql);
}