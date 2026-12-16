<?php

namespace App\Http\Controllers;

use App\Models\EtapaProd;
use App\Models\OpDet;
use App\Models\OpDetRegProd;
use App\Models\OpDetRegProdTemp;
use App\Models\OpDetRegProdTempOrigen;
use App\Models\Seguridad\Usuario;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * REGISTRO DE PRODUCCION POR LOTE — entrada rapida.
 *
 * El flujo normal pide elegir la etapa, buscar el item en un listado y recien
 * ahi registrar. En las reuniones salio que son demasiados pasos para lo que el
 * operario tiene delante: un rollo con su etiqueta pegada.
 *
 * Aqui escribe el numero de lote y el sistema deduce lo demas: a que etapa
 * continua ese material, que item de la OP le corresponde y de que lote viene.
 *
 * IMPORTANTE: este controlador NO registra produccion. Solo resuelve el camino
 * y entrega el control a la pantalla de siempre (OpDetRegProdTempController),
 * que es la que tiene las validaciones de saldo, los lotes de origen, el margen
 * de exceso por maquina, los campos por etapa y el control de edicion
 * concurrente. Duplicar todo eso aqui habria significado mantener dos copias
 * que tarde o temprano dejan de comportarse igual.
 */
class RegProdLoteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Pantalla con el buscador de lote. */
    public function index()
    {
        can('crear-registro-produccion');
        /* Se limpia el lote fijado de una busqueda anterior: si el operario
           vuelve aqui, empieza de cero. */
        session()->forget('regprodlote_lote_id');
        session()->forget('regprodlote_edit');
        session()->forget('regprodlote_op_id');

        /* Lo que el supervisor le rechazo se muestra aqui mismo, para que no
           tenga que ir a buscarlo a otra pantalla. Solo lo suyo. */
        $tablas['rechazados'] = $this->rechazadosPropios();

        /* PRIMERA ETAPA: no hay lote que escribir porque no hay etapa anterior,
           asi que por el buscador de arriba no se puede entrar. Se ofrece una
           caja de consulta con los mismos filtros que listaropdet (sin el de
           Lote, que aqui no tiene sentido). La consulta NO se lanza al entrar:
           el DataTable nace vacio y lo llena el boton Consultar. */
        $tablas['opsiniciar'] = $this->tieneEtapasIniciales();
        $tablas['fechaAct']   = date('d/m/Y');
        $tablas['sucursales'] = Usuario::findOrFail(auth()->id())->sucursales()->orderBy('sucursal.id')->get();
        $tablas['maquinas']   = $this->maquinasEtapasIniciales();

        /* Si todas sus etapas son iniciales no va a recibir nunca un lote, asi
           que el buscador de arriba solo le estorba y se oculta. */
        $tablas['usalote'] = $this->puedeEntrarPorLote();

        return view('regprodlote.index', compact('tablas'));
    }

    /**
     * Registros rechazados por el supervisor que puede corregir ESTE usuario.
     *
     * Tres filtros, y los tres hacen falta: solo los que el creo (usuario_id),
     * solo las etapas a las que tiene acceso y solo sus sucursales. Un operario
     * no tiene por que ver -ni corregir- el rechazo de un companero.
     */
    private function rechazadosPropios()
    {
        $aux_etapas = collect(EtapaProd::etapasProdxPersona())
            ->pluck('etapaprod_id')->unique()->values()->toArray();
        $aux_sucur  = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
        if (!count($aux_etapas) or !count($aux_sucur)) {
            return [];
        }

        return DB::table('opdetregprodtemp as t')
            ->join('opdet as d', 'd.id', '=', 't.opdet_id')
            ->join('etapaprod as e', 'e.id', '=', 't.etapaprod_id')
            ->where('t.usuario_id', auth()->id())
            ->where('t.aprobstatus', 3)
            ->whereNull('t.deleted_at')
            ->whereIn('t.etapaprod_id', $aux_etapas)
            ->whereIn('t.sucursal_id', $aux_sucur)
            ->orderBy('t.id', 'desc')
            ->select(
                't.id', 't.opdet_id', 't.kgprod', 't.kgscrap', 't.aprobobs',
                'd.op_id', 'e.nombre as etapa_nombre'
            )
            ->get();
    }

    /**
     * Abre un registro rechazado para corregirlo.
     *
     * No se enlaza directo al formulario de edicion para que nadie corrija el
     * rechazo de otro cambiando el numero en la URL: aqui se comprueba que el
     * registro sea suyo y siga rechazado antes de dejarlo entrar.
     */
    public function corregir($id)
    {
        can('editar-registro-produccion');

        $temp = OpDetRegProdTemp::find((int) $id);
        if (!$temp || $temp->deleted_at) {
            return $this->volver('El registro ' . $id . ' no existe.');
        }
        if ($temp->usuario_id != auth()->id()) {
            return $this->volver('El registro ' . $temp->id . ' lo creo otro usuario: solo quien lo registro puede corregirlo.');
        }
        if ($temp->aprobstatus != 3) {
            return $this->volver('El registro ' . $temp->id . ' ya no esta rechazado.');
        }

        /* La marca le dice a actualizar() que al guardar debe reenviarlo a
           aprobacion y devolverlo aqui, en vez de dejarlo rechazado en index01. */
        session(['regprodlote_edit' => $temp->id]);
        session()->save();

        /* Mismo formato de URL que el boton Editar del listado: id&timestamp,
           que es el control de edicion concurrente de esa pantalla. */
        return redirect('opdetregprodtemp/' . $temp->id . '&' . strtotime($temp->updated_at) . '/editar');
    }

    /**
     * ¿Tiene sentido pedirle el numero de lote a este usuario?
     *
     * El buscador de lote resuelve "este material viene de la etapa anterior",
     * asi que solo sirve si el usuario tiene alguna etapa que PUEDE recibir de
     * otra. Quien solo tiene etapas iniciales -caso real: un operario con solo
     * Materias primas- nunca va a tener un lote que escribir, y dejarle el campo
     * a la vista le hace buscar un numero que no existe.
     *
     * Se decide por CONFIGURACION y no por los datos de hoy: existe alguna etapa
     * con orden menor en su misma area de produccion. Mirar si hay lotes reales
     * haria aparecer y desaparecer el campo segun el dia.
     */
    private function puedeEntrarPorLote()
    {
        $aux_aps = collect(EtapaProd::etapasProdxPersona())
            ->pluck('areaproduccionsucetapaprod_id')->unique()->values()->toArray();
        if (!count($aux_aps)) {
            return false;
        }

        return DB::table('areaproduccionsucetapaprod as a')
            ->whereIn('a.id', $aux_aps)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('areaproduccionsucetapaprod as a2')
                  ->whereRaw('a2.areaproduccionsuc_id = a.areaproduccionsuc_id')
                  ->whereRaw('a2.orden < a.orden');
            })
            ->exists();
    }

    /**
     * Maquinas del filtro.
     *
     * listaropdet llena este combo con las maquinas de LA etapa en que esta
     * parado el usuario. Aqui no hay una sola etapa: se toman las de todas sus
     * etapas, que es el conjunto entre el que puede querer filtrar. Si no hay
     * ninguna, la vista deshabilita el select para que se vea el motivo.
     */
    private function maquinasEtapasIniciales()
    {
        $aux_etapas = collect(EtapaProd::etapasProdxPersona())
            ->pluck('etapaprod_id')->unique()->values()->toArray();
        if (!count($aux_etapas)) {
            return [];
        }

        return DB::table('maquina as m')
            ->join('maquinaetapaprod as mep', 'mep.maquina_id', '=', 'm.id')
            ->whereIn('mep.etapaprod_id', $aux_etapas)
            ->whereNull('m.deleted_at')
            ->orderBy('m.nombre')
            ->select('m.id', 'm.nombre')
            ->distinct()
            ->get();
    }

    /**
     * ¿Tiene el usuario alguna etapa que sea INICIO de su area?
     *
     * Es el complemento de puedeEntrarPorLote(): si ninguna de sus etapas es la
     * primera de su area, el bloque de consulta de abajo no tiene nada que
     * ofrecerle y no se dibuja. Se decide por configuracion, igual que el otro,
     * para que la pantalla no cambie de forma segun los datos del dia.
     */
    private function tieneEtapasIniciales()
    {
        $aux_aps = collect(EtapaProd::etapasProdxPersona())
            ->pluck('areaproduccionsucetapaprod_id')->unique()->values()->toArray();
        if (!count($aux_aps)) {
            return false;
        }

        return DB::table('areaproduccionsucetapaprod as a')
            ->whereIn('a.id', $aux_aps)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('areaproduccionsucetapaprod as a2')
                  ->whereRaw('a2.areaproduccionsuc_id = a.areaproduccionsuc_id')
                  ->whereRaw('a2.orden < a.orden');
            })
            ->exists();
    }

    /**
     * ORDENES DE PRODUCCION QUE SE PUEDEN REGISTRAR SIN LOTE.
     *
     * La entrada de arriba pide el numero de lote de la etapa anterior y de ahi
     * deduce la etapa siguiente. En la PRIMERA etapa de la OP no hay etapa
     * anterior y por tanto no hay lote: por ese camino no se puede entrar nunca.
     * Aqui se listan esas primeras etapas para que el operario haga clic.
     *
     * Que se incluye:
     *  - solo el item de MENOR orden de cada OP, que es el unico sin etapa
     *    anterior (mismo criterio que OpDetRegProdTempOrigen::opdetAnterior()).
     *  - solo las etapas que el usuario tiene asignadas. Se filtra por
     *    apsucetapaprod_id -no por etapaprod_id- porque esa fila ya incluye el
     *    area y la sucursal, que es exactamente lo que se le asigno en
     *    personaetapaprod.
     *  - solo las que tienen saldo: lo recibido menos lo ya producido y menos lo
     *    que esta en curso sin aprobar. Se incluyen las que ya tienen algun lote
     *    porque la primera etapa tambien se trabaja en varias tandas.
     *
     * DEVUELVE UN QUERY BUILDER, no las filas: lo consume datatables()->query(),
     * que es la unica forma de yajra que manda el LIMIT, el ORDER BY y el WHERE
     * de la busqueda DENTRO de MySQL. Con datatables($array) -lo que hacen las
     * demas pantallas- se trae la consulta entera a PHP en cada pagina.
     *
     * Por el mismo motivo la condicion de saldo va como WHERE con subconsulta
     * correlacionada y no como HAVING: con HAVING, MySQL tiene que resolver
     * todas las filas antes de poder aplicar el LIMIT.
     *
     * Devuelve null cuando el usuario no tiene ninguna etapa asignada.
     */
    private function opsPorIniciarQuery(Request $request = null)
    {
        $aux_aps = collect(EtapaProd::etapasProdxPersona())
            ->pluck('areaproduccionsucetapaprod_id')->unique()->values()->toArray();
        if (!count($aux_aps)) {
            return null;
        }

        /* Lo registrado y todavia sin aprobar. Se usa dos veces -como columna,
           para avisarlo en pantalla, y dentro del saldo-, asi que se escribe una
           vez aqui: MySQL no deja reutilizar un alias del SELECT en el WHERE. */
        $aux_encurso = "(SELECT IFNULL(SUM(t.kgprod + t.kgscrap), 0)
                           FROM opdetregprodtemp t
                          WHERE t.opdet_id = opdet.id
                            AND t.deleted_at IS NULL
                            AND IFNULL(t.aprobstatus, 0) <> 2)";

        /* La nota de venta va como SUBCONSULTA con GROUP_CONCAT y no como join:
           un item de OT puede atender varias NV y un join multiplicaria las
           filas (misma trampa que en opdetregprodtemppage y aprobregprodlote). */
        $aux_nv = "(SELECT GROUP_CONCAT(DISTINCT nvd.notaventa_id ORDER BY nvd.notaventa_id SEPARATOR ', ')
                      FROM otdetnvdet odnv
                      INNER JOIN notaventadetalle nvd ON nvd.id = odnv.notaventadetalle_id
                     WHERE odnv.otdet_id = otdet.id AND odnv.deleted_at IS NULL)";

        $query = DB::table('opdet')
            ->join('areaproduccionsucetapaprod', 'areaproduccionsucetapaprod.id', '=', 'opdet.apsucetapaprod_id')
            ->join('areaproduccionsuc', 'areaproduccionsuc.id', '=', 'areaproduccionsucetapaprod.areaproduccionsuc_id')
            ->join('sucursal', 'sucursal.id', '=', 'areaproduccionsuc.sucursal_id')
            ->join('etapaprod', 'etapaprod.id', '=', 'areaproduccionsucetapaprod.etapaprod_id')
            ->join('op', function ($j) { $j->on('op.id', '=', 'opdet.op_id')->whereNull('op.deleted_at'); })
            ->join('otdet', 'otdet.id', '=', 'op.otdet_id')
            ->join('ot', 'ot.id', '=', 'otdet.ot_id')
            ->join('cliente', 'cliente.id', '=', 'ot.cliente_id')
            ->join('producto', 'producto.id', '=', 'otdet.producto_id')
            ->whereNull('opdet.deleted_at')
            ->whereIn('opdet.apsucetapaprod_id', $aux_aps)
            /* Primera etapa de SU orden de produccion. */
            ->whereRaw("areaproduccionsucetapaprod.orden = (
                          SELECT MIN(a2.orden)
                            FROM opdet d2
                            INNER JOIN areaproduccionsucetapaprod a2 ON a2.id = d2.apsucetapaprod_id
                           WHERE d2.op_id = opdet.op_id AND d2.deleted_at IS NULL)")
            /* Que quede saldo por producir. */
            ->whereRaw("(IFNULL(opdet.kgrec, 0) - opdet.kgprod - $aux_encurso) > 0")
            ->selectRaw("opdet.id AS opdet_id, opdet.op_id, opdet.kg, opdet.kgrec, opdet.kgprod,
                         opdet.created_at,
                         UNIX_TIMESTAMP(opdet.updated_at) AS updatednum_at,
                         etapaprod.nombre AS etapa_nombre,
                         sucursal.nombre AS sucursal_nombre,
                         op.prioridad,
                         ot.id AS ot_id,
                         cliente.rut, cliente.razonsocial,
                         producto.id AS producto_id, producto.nombre AS producto_nombre,
                         $aux_nv AS notaventa_ids,
                         $aux_encurso AS kgencurso,
                         (IFNULL(opdet.kgrec, 0) - opdet.kgprod - $aux_encurso) AS saldo,
                         (SELECT COUNT(*) FROM opdetregprod r WHERE r.opdet_id = opdet.id) AS lotes");

        /* AQUI NO SE ORDENA. El orden lo manda DataTables en cada peticion y
           yajra lo AÑADE detras del que traiga el builder: dejar un ORDER BY
           fijo aqui haria que ordenar por una columna no cambiara nada, porque
           la prioridad seguiria mandando. El orden inicial -prioridad y despues
           OP, el de siempre- se declara en el javascript. */

        if ($request) {
            $this->aplicarFiltros($query, $request);
        }

        return $query;
    }

    /**
     * Filtros de la caja de consulta. Son los mismos de
     * opdetregprodtemp/listaropdet salvo el de Lote, que aqui no existe: la
     * primera etapa no viene de ningun lote.
     *
     * Van como bindings (?) y no concatenados: la consulta se arma con el
     * Query Builder y asi no hay forma de inyectar SQL por el formulario.
     */
    private function aplicarFiltros($query, Request $request)
    {
        /* Rango de fechas sobre la fecha del item de la OP. Se usa created_at,
           que es la que listaropdet muestra en su columna FechaOp.

           OJO: consultaopdet() filtra por opdet.fechahora, y esa columna NO
           EXISTE en opdet (comprobado con DESCRIBE): poner las dos fechas en
           aquella pantalla revienta la consulta. No se toca aqui -es codigo
           compartido-, pero conviene saberlo. */
        if (!empty($request->fechad) && !empty($request->fechah)) {
            $aux_d = date_create_from_format('d/m/Y', $request->fechad);
            $aux_h = date_create_from_format('d/m/Y', $request->fechah);
            if ($aux_d && $aux_h) {
                $query->where('opdet.created_at', '>=', date_format($aux_d, 'Y-m-d') . ' 00:00:00')
                      ->where('opdet.created_at', '<=', date_format($aux_h, 'Y-m-d') . ' 23:59:59');
            }
        }

        if (!empty($request->rut)) {
            $query->where('cliente.rut', $request->rut);
        }

        /* Sucursal: ademas de la elegida se exigen las del usuario. El combo ya
           se llena solo con las suyas, pero el filtro viaja en la peticion y un
           filtro no es un permiso. */
        if (!empty($request->sucursal_id)) {
            $aux_suc = is_array($request->sucursal_id)
                ? $request->sucursal_id : explode(',', $request->sucursal_id);
            $aux_suc = array_filter(array_map('intval', $aux_suc));
            if (count($aux_suc)) {
                $aux_mias = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
                $query->whereIn('ot.sucursal_id', array_intersect($aux_suc, $aux_mias) ?: [0]);
            }
        }

        /* Nota de venta: EXISTS y no join, por lo mismo que el GROUP_CONCAT. */
        if (!empty($request->notaventa_id)) {
            $query->whereRaw("EXISTS (SELECT 1 FROM otdetnvdet odnv2
                                        INNER JOIN notaventadetalle nvd2 ON nvd2.id = odnv2.notaventadetalle_id
                                       WHERE odnv2.otdet_id = otdet.id
                                         AND odnv2.deleted_at IS NULL
                                         AND nvd2.notaventa_id = ?)", [intval($request->notaventa_id)]);
        }

        if (!empty($request->ot_id)) {
            $query->where('ot.id', intval($request->ot_id));
        }

        /* Coincidencia exacta -no LIKE-: pedir la OP 6 no debe traer la 16. */
        if (!empty($request->op_id)) {
            $query->where('opdet.op_id', intval($request->op_id));
        }

        /* El buscador de productos admite varios codigos separados por coma. */
        if (!empty($request->producto_id)) {
            $aux_prod = array_filter(array_map('intval', explode(',', $request->producto_id)));
            if (count($aux_prod)) {
                $query->whereIn('otdet.producto_id', $aux_prod);
            }
        }

        /* Maquina asignada al item en la programacion (opdetmaquina), que es la
           misma que filtra listaropdet. Va como EXISTS porque un item puede
           tener mas de una y un join duplicaria la fila. */
        if (!empty($request->maquina_id)) {
            $aux_maq = is_array($request->maquina_id)
                ? $request->maquina_id : explode(',', $request->maquina_id);
            $aux_maq = array_filter(array_map('intval', $aux_maq));
            if (count($aux_maq)) {
                $query->whereRaw("EXISTS (SELECT 1 FROM opdetmaquina om
                                           WHERE om.opdet_id = opdet.id
                                             AND om.maquina_id IN (" . implode(',', $aux_maq) . "))");
            }
        }

        return $query;
    }

    /**
     * Pagina de la consulta de primeras etapas (AJAX del DataTable).
     *
     * Se usa datatables()->query(), no datatables($array): asi el LIMIT llega a
     * MySQL y PHP recibe solo las filas de la pagina que se esta mostrando.
     *
     * Las columnas que son subconsultas o expresiones (notaventa_ids,
     * producto_nombre junto al cliente, etc.) llevan filterColumn: en el WHERE
     * no se puede usar el alias del SELECT, hay que repetir la expresion. Las
     * que no lo llevan van marcadas searchable:false en el javascript.
     */
    public function opsPorIniciarPage(Request $request)
    {
        can('crear-registro-produccion');

        $query = $this->opsPorIniciarQuery($request);
        if (!$query) {
            /* Sin etapas asignadas no hay nada que listar. Se devuelve la
               respuesta vacia que DataTables espera, no un error. */
            return response()->json([
                'draw' => (int) $request->input('draw', 0),
                'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [],
            ]);
        }

        return datatables()->query($query)
            ->filterColumn('notaventa_ids', function ($q, $keyword) {
                $q->whereRaw("EXISTS (SELECT 1 FROM otdetnvdet odnv3
                                        INNER JOIN notaventadetalle nvd3 ON nvd3.id = odnv3.notaventadetalle_id
                                       WHERE odnv3.otdet_id = otdet.id
                                         AND odnv3.deleted_at IS NULL
                                         AND nvd3.notaventa_id LIKE ?)", ["%{$keyword}%"]);
            })
            ->filterColumn('producto_nombre', function ($q, $keyword) {
                /* La celda muestra codigo, nombre y razon social juntos, asi que
                   buscar por cualquiera de los tres tiene que encontrarla. */
                $q->whereRaw("(producto.nombre LIKE ? OR producto.id LIKE ? OR cliente.razonsocial LIKE ?)",
                    ["%{$keyword}%", "%{$keyword}%", "%{$keyword}%"]);
            })
            ->filterColumn('etapa_nombre', function ($q, $keyword) {
                $q->whereRaw("etapaprod.nombre LIKE ?", ["%{$keyword}%"]);
            })
            ->filterColumn('op_id', function ($q, $keyword) {
                $q->whereRaw("opdet.op_id LIKE ?", ["%{$keyword}%"]);
            })
            ->filterColumn('ot_id', function ($q, $keyword) {
                $q->whereRaw("ot.id LIKE ?", ["%{$keyword}%"]);
            })
            ->toJson();
    }

    /**
     * Abre la PRIMERA etapa de una OP para registrar sin lote de origen.
     *
     * Se entra por el id del item de la OP y no por el de la OP para no tener
     * que resolverlo dos veces, pero aqui se revalida todo igual que en
     * corregir(): que exista, que sea de verdad la primera etapa, que el usuario
     * tenga esa etapa asignada y que quede saldo. Un enlace no es un permiso.
     */
    public function iniciar($opdet_id)
    {
        can('crear-registro-produccion');

        $opdet = OpDet::find((int) $opdet_id);
        if (!$opdet || !$opdet->areaproduccionsucetapaprod || !$opdet->op) {
            return $this->volver('El item de orden de produccion ' . $opdet_id . ' no existe.');
        }

        /* Tiene que ser la primera etapa: si tiene anterior, el material viene de
           un lote y corresponde entrar por el buscador de arriba, que es el que
           amarra la trazabilidad. */
        if (OpDetRegProdTempOrigen::opdetAnterior($opdet) !== null) {
            return $this->volver('El item ' . $opdet->id . ' no es la primera etapa de la OP '
                . $opdet->op_id . ': debe entrar con el numero de lote de la etapa anterior.');
        }

        $aux_etapa_id  = $opdet->areaproduccionsucetapaprod->etapaprod_id;
        $aux_etapa_nom = $opdet->areaproduccionsucetapaprod->etapaprod->nombre ?? '-';

        /* Mismo filtro que opsPorIniciar(): por apsucetapaprod_id, que ya trae
           el area y la sucursal asignadas al usuario. */
        $aux_misAps = collect(EtapaProd::etapasProdxPersona())
            ->pluck('areaproduccionsucetapaprod_id')->unique()->values()->toArray();
        if (!in_array($opdet->apsucetapaprod_id, $aux_misAps)) {
            return $this->volver('No tiene acceso a la etapa ' . $aux_etapa_nom
                . ' de la OP ' . $opdet->op_id . '. Consulte con el administrador.');
        }

        $aux_encurso = (float) DB::table('opdetregprodtemp')
            ->where('opdet_id', $opdet->id)
            ->whereNull('deleted_at')
            ->where(function ($q) { $q->whereNull('aprobstatus')->orWhere('aprobstatus', '<>', 2); })
            ->sum(DB::raw('kgprod + kgscrap'));
        $aux_saldo = (float) $opdet->kgrec - (float) $opdet->kgprod - $aux_encurso;
        if ($aux_saldo <= 0) {
            return $this->volver('La etapa ' . $aux_etapa_nom . ' de la OP ' . $opdet->op_id
                . ' ya no tiene saldo por producir.');
        }

        /* Mismas claves que crearini() en el flujo normal. NO se fija ningun
           lote -no hay etapa anterior de la que venga-, y en su lugar va la marca
           regprodlote_op_id, que es la que le dice al registro que el operario
           entro por esta pantalla: enciende el menu correcto, envia a aprobacion
           al guardar y lo devuelve aqui. */
        session([
            'etapaprod_id'        => $aux_etapa_id,
            'opdet_id'            => $opdet->id,
            'opdet_updatednum_at' => strtotime($opdet->updated_at),
            'regprodlote_op_id'   => $opdet->op_id,
        ]);
        session()->forget('regprodlote_lote_id');
        session()->save();

        return redirect()->route('crear_opdetregprodtemp');
    }

    /**
     * Resuelve el lote y manda a la pantalla de registro.
     *
     * Todo lo que puede salir mal se responde con un mensaje que explique el
     * motivo: el operario tiene que entender por que no puede seguir, no
     * encontrarse una pantalla vacia.
     */
    public function buscar(Request $request)
    {
        can('crear-registro-produccion');

        /* EL CODIGO DE LOTE ES OT-OP-Lote Y SE VALIDA COMPLETO.
           La OT y la OP no son decoracion: son digitos de verificacion. Un
           correlativo suelto se puede teclear mal y el registro se iria al
           lote equivocado sin que nada avise; si las tres partes no cuadran
           entre si, el operario esta mirando otra etiqueta. El formato y la
           comprobacion viven en OpDetRegProd (una sola definicion). */
        $aux_ot_id   = $request->input('ot_id');
        $aux_op_id   = $request->input('op_id');
        $aux_lote_id = $request->input('lote_id');

        /* Un LECTOR DE CODIGO DE BARRAS entrega el codigo completo de corrido
           en el campo que tenga el foco. Si llega asi -en cualquiera de las
           tres cajas-, se reparte entre las tres en vez de rechazarlo. */
        foreach ([$aux_ot_id, $aux_lote_id, $aux_op_id] as $aux_crudo) {
            $aux_partes = OpDetRegProd::partesDeCodigo($aux_crudo);
            if ($aux_partes) {
                $aux_ot_id   = $aux_partes['ot'];
                $aux_op_id   = $aux_partes['op'];
                $aux_lote_id = $aux_partes['lote'];
                break;
            }
        }

        list($lote, $aux_errCodigo) = OpDetRegProd::porCodigo($aux_ot_id, $aux_op_id, $aux_lote_id);
        if ($aux_errCodigo) {
            return $this->volver($aux_errCodigo);
        }
        $aux_lote_id = $lote->id;
        if ($lote->aprobstatus != 2) {
            return $this->volver('El lote ' . $lote->codigo . ' todavía no está aprobado por el supervisor.');
        }

        $opdetOrigen = $lote->opdet;
        if (!$opdetOrigen || !$opdetOrigen->op) {
            return $this->volver('El lote ' . $lote->codigo . ' no tiene una orden de producción válida.');
        }

        /* Etapa en la que continua el material: la siguiente de la OP por el
           campo orden. Mismo criterio que usan la etiqueta de lote y el modulo
           de Etapa Externa. */
        $aux_siguiente = $this->opdetSiguiente($opdetOrigen);
        if (!$aux_siguiente) {
            return $this->volver('El lote ' . $lote->codigo . ' ya está en la última etapa de su orden de producción ('
                . ($opdetOrigen->areaproduccionsucetapaprod->etapaprod->nombre ?? '—') . '): no hay etapa siguiente que registrar.');
        }

        $aux_aps        = $aux_siguiente->areaproduccionsucetapaprod;
        $aux_etapa_id   = $aux_aps->etapaprod_id;
        $aux_etapa_nom  = $aux_aps->etapaprod->nombre ?? '—';

        /* Acceso del usuario a esa etapa. etapasProdxPersona() ya cruza
           personaetapaprod -> persona -> usuario y ademas limita a las
           sucursales del usuario, que es justo lo que hace falta. */
        $aux_misEtapas = collect(EtapaProd::etapasProdxPersona());
        if (!$aux_misEtapas->contains('etapaprod_id', $aux_etapa_id)) {
            return $this->volver('El lote ' . $lote->codigo . ' continúa en ' . $aux_etapa_nom
                . ' y usted no tiene acceso a esa etapa. Consulte con el administrador.');
        }

        /* Que quede material. Un lote se procesa en varias tandas, asi que lo
           unico que se exige es que no este agotado.

           Si no queda saldo se dice POR QUE: lotesDisponibles() ya descarta los
           lotes sin saldo, asi que aqui solo se sabia que el lote "no estaba" y
           el operario no tenia como distinguir un lote agotado de uno que otro
           compañero tiene apartado con un registro sin aprobar. */
        $aux_bloqueo = $this->bloqueoDeLote($lote, $opdetOrigen, $aux_siguiente, $aux_etapa_nom);
        if ($aux_bloqueo !== '') {
            return $this->volver('El lote ' . $lote->codigo . ' ' . $aux_bloqueo);
        }

        $aux_disp = OpDetRegProdTempOrigen::lotesDisponibles($aux_siguiente)
            ->firstWhere('id', $lote->id);
        if (!$aux_disp or (float) $aux_disp['disponible_kg'] <= 0) {
            $aux_motivo = OpDetRegProdTempOrigen::motivoNoDisponible($lote);
            if ($aux_motivo === '') {
                /* Red de seguridad: si llega aqui es que las dos puertas -la de
                   la lista y la del motivo- dejaron de contar igual. */
                $aux_motivo = 'no está disponible para ' . $aux_etapa_nom . '.';
            }
            return $this->volver('El lote ' . $lote->codigo . ' ' . $aux_motivo);
        }

        /* Se deja todo listo y se entrega a la pantalla de registro. Son las
           mismas claves de sesion que usa crearini() en el flujo normal, mas el
           lote fijado para que la pantalla muestre solo ese. */
        session([
            'etapaprod_id'           => $aux_etapa_id,
            'opdet_id'               => $aux_siguiente->id,
            'opdet_updatednum_at'    => strtotime($aux_siguiente->updated_at),
            'regprodlote_lote_id'    => $lote->id,
        ]);
        /* Se suelta la marca de la entrada sin lote: si el operario inicio una
           primera etapa y despues vino por aqui, la que vale es esta. */
        session()->forget('regprodlote_op_id');
        session()->save();

        return redirect()->route('crear_opdetregprodtemp');
    }

    /**
     * Datos del lote para mostrarlos antes de entrar (AJAX). Es la confirmacion
     * visual de que el numero tecleado es el rollo que tiene en la mano.
     */
    public function consultar($id)
    {
        can('crear-registro-produccion');

        $lote = OpDetRegProd::find((int) $id);
        if (!$lote) {
            return response()->json(['ok' => false, 'mensaje' => 'No existe el lote ' . $id . '.']);
        }
        if ($lote->aprobstatus != 2) {
            return response()->json(['ok' => false, 'mensaje' => 'El lote ' . $lote->codigo . ' todavía no está aprobado.']);
        }

        $opdetOrigen = $lote->opdet;
        $aux_siguiente = $opdetOrigen ? $this->opdetSiguiente($opdetOrigen) : null;
        $aux_prod = Producto::atributosProducto($lote->producto_id);

        $aux_etapa_nom = null;
        $aux_acceso    = false;
        if ($aux_siguiente) {
            $aux_etapa_nom = $aux_siguiente->areaproduccionsucetapaprod->etapaprod->nombre ?? '—';
            $aux_acceso = collect(EtapaProd::etapasProdxPersona())
                ->contains('etapaprod_id', $aux_siguiente->areaproduccionsucetapaprod->etapaprod_id);
        }

        /* LOS DIGITOS DE VERIFICACION SE COMPRUEBAN AQUI, no en el navegador.
           Antes se devolvia la OT real para que el js la comparara, y eso
           convertia el chequeo en un tramite: cualquiera podia pedir ids por
           la ruta y quedarse con el codigo completo de lotes que no son de sus
           etapas. Ahora el servidor dice solo si cuadra o no, con el mismo
           porCodigo() que usa buscar() -una sola definicion-. */
        /* LAS TRES PARTES SON OBLIGATORIAS tambien aqui. Dejarlas opcionales
           abria la misma puerta que se queria cerrar: pedir ids por la ruta y
           quedarse con el codigo completo, el producto y los kilos de lotes
           que no son de las etapas del usuario, sin saber ni la OT. */
        list($aux_okLote, $aux_errCod) = OpDetRegProd::porCodigo(
            request('ot_id'), request('op_id'), $lote->id);
        if ($aux_errCod) {
            return response()->json(['ok' => false, 'mensaje' => $aux_errCod]);
        }

        /* CUANTO QUEDA DE VERDAD. La ficha mostraba solo lo que el lote produjo,
           y el operario leia "309,00 kg" dando por hecho que tenia 309 para
           trabajar: se enteraba de que no quedaba nada al volver rebotado de la
           pantalla siguiente, despues de ir a la maquina. Son los mismos
           numeros que usa el rebote -saldoDeLote()-, no una segunda cuenta.

           Solo si el usuario tiene acceso a esa etapa: estos datos incluyen el
           nombre del compañero que tiene el lote apartado, y la pantalla ya
           distingue ese caso. Sin acceso, la ficha queda como estaba. */
        $aux_saldo   = null;
        $aux_detalle = [];
        $aux_bloqueo = '';
        if ($aux_acceso and $aux_siguiente) {
            /* Las mismas guardas que aplica el paso siguiente, para no pintar
               en verde un lote que va a rebotar. */
            $aux_bloqueo = $this->bloqueoDeLote($lote, $opdetOrigen, $aux_siguiente, $aux_etapa_nom);
            if ($aux_bloqueo === '') {
                $aux_saldo = OpDetRegProdTempOrigen::saldoDeLote($lote);
                /* El desglose solo si hay algo apartado: en el caso normal no
                   hay nada que listar y son consultas de mas. */
                if ($aux_saldo['reservado'] > 0) {
                    $aux_detalle = OpDetRegProdTempOrigen::detalleReservas($lote);
                }
            }
        }
        $aux_fmt = function ($n) { return number_format($n, 2, ',', '.'); };

        return response()->json([
            'ok'          => true,
            'lote_id'     => $lote->id,
            /* El codigo completo es el que el propio operario acaba de escribir
               bien, asi que devolverlo no revela nada que no tuviera delante. */
            'codigo'      => $lote->codigo,
            'producto'    => $aux_prod['nombre'] ?? ('Prod. ' . $lote->producto_id),
            'kgprod'      => number_format($lote->kgprod, 2, ',', '.'),
            'etapaorigen' => $opdetOrigen->areaproduccionsucetapaprod->etapaprod->nombre ?? '—',
            'op_id'       => $opdetOrigen->op_id ?? null,
            'etapadest'   => $aux_etapa_nom,
            'acceso'      => $aux_acceso,
            /* null cuando no hay acceso: el js entiende eso como "no mostrar". */
            'consumido'   => $aux_saldo ? $aux_fmt($aux_saldo['consumido'])  : null,
            'apartado'    => $aux_saldo ? $aux_fmt($aux_saldo['reservado'])  : null,
            'disponible'  => $aux_saldo ? $aux_fmt($aux_saldo['disponible']) : null,
            /* Booleanos ya resueltos aqui: el js no tiene que reinterpretar
               "1.234,56" para saber si hay algo que mostrar. */
            'hay_saldo'   => $aux_saldo ? (round($aux_saldo['disponible'], 2) > 0) : null,
            'hay_consumo' => $aux_saldo ? ($aux_saldo['consumido'] > 0) : false,
            'hay_apartado'=> $aux_saldo ? ($aux_saldo['reservado']  > 0) : false,
            'detalle'     => $aux_detalle,
            /* Lo que impide procesarlo al margen del saldo (muestra, o lote de
               otra etapa): el js lo pinta en rojo igual que la falta de saldo. */
            'bloqueo'     => $aux_bloqueo,
        ]);
    }

    /**
     * Lo que impide procesar un lote AL MARGEN del saldo: que sea una muestra, o
     * que no venga de la etapa que alimenta a la siguiente. Devuelve '' si nada
     * lo impide.
     *
     * Lo usan los dos caminos -la ficha que avisa antes de continuar y el que
     * rechaza al continuar- para que no puedan decir cosas distintas: sin esto
     * la ficha pintaba "Disponible 209,00 kg" en verde y el paso siguiente
     * rebotaba al operario, que es justo lo que se queria evitar.
     */
    private function bloqueoDeLote($lote, $opdetOrigen, $aux_siguiente, $aux_etapa_nom)
    {
        if ($lote->es_muestra) {
            return 'es una muestra física y no se procesa.';
        }
        /* Una OP con dos etapas del mismo orden puede hacer que opdetAnterior()
           devuelva una distinta de la del lote: entonces el lote no sale en la
           lista de esa etapa y el motivo que se deduciria no seria el real. */
        $aux_ant = OpDetRegProdTempOrigen::opdetAnterior($aux_siguiente);
        if (!$aux_ant or $aux_ant->id != $opdetOrigen->id) {
            return 'no viene de la etapa que alimenta a ' . $aux_etapa_nom
                 . '. Consulte con el supervisor: puede ser la configuración de las'
                 . ' etapas de esa orden de producción, no la etiqueta.';
        }
        return '';
    }

    /**
     * Item de la OP de la etapa siguiente a la del lote. Devuelve null cuando el
     * lote ya esta en la ultima etapa.
     */
    private function opdetSiguiente(OpDet $opdetOrigen)
    {
        $aux_orden = $opdetOrigen->areaproduccionsucetapaprod->orden;
        $aux_sig   = null;
        $aux_menor = null;

        foreach ($opdetOrigen->op->opdets as $od) {
            $aux_o = $od->areaproduccionsucetapaprod->orden;
            if ($aux_o > $aux_orden && ($aux_menor === null || $aux_o < $aux_menor)) {
                $aux_menor = $aux_o;
                $aux_sig   = $od;
            }
        }
        return $aux_sig;
    }

    private function volver($mensaje)
    {
        return redirect()->route('regprodlote')->with([
            'mensaje'    => $mensaje,
            'tipo_alert' => 'alert-error',
        ]);
    }
}
