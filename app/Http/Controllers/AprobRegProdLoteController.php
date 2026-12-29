<?php

namespace App\Http\Controllers;

use App\Models\OpDetRegProd;
use App\Models\EtapaProd;
use App\Models\Producto;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * APROBAR REGISTRO DE PRODUCCION — todas las etapas en una sola pantalla.
 *
 * La pantalla de siempre (opdetregprodtempaprobsup) obliga a elegir una etapa
 * antes de ver nada, asi que el supervisor no sabe cuantos registros tiene
 * pendientes hasta que entra etapa por etapa. Aqui los ve todos juntos y
 * filtra por lo que necesite.
 *
 * NO duplica la aprobacion: aprobar y rechazar siguen yendo a
 * opdetregprodtempaprobsup/aprob/{id}, que es donde vive el control de orden,
 * la bodega destino, el movimiento de inventario y la trazabilidad. Lo mismo
 * con la consulta de bodegas y la etiqueta. Si manana cambia una regla, cambia
 * en un solo sitio.
 *
 * ALCANCE: solo las etapas que el usuario tiene asignadas en personaetapaprod
 * y solo sus sucursales, igual que la pantalla de siempre. El combo se llena
 * con esas etapas Y la consulta las vuelve a exigir en el WHERE: el filtro
 * viaja en la peticion y un filtro no es un permiso.
 */
class AprobRegProdLoteController extends Controller
{
    /**
     * Etapas que el usuario tiene asignadas, sin repetir.
     *
     * etapasProdxPersona() devuelve una fila por etapa Y sucursal, asi que la
     * misma etapa aparece tantas veces como sucursales tenga el usuario.
     */
    private function etapasDelUsuario()
    {
        $aux_res = [];
        foreach (EtapaProd::etapasProdxPersona() as $aux_e) {
            $aux_res[$aux_e->etapaprod_id] = $aux_e->etapaprod_nombre;
        }
        return $aux_res;
    }

    public function index()
    {
        can('listar-registro-produccion-aprobar-lote');

        $aux_etapas = $this->etapasDelUsuario();
        if (count($aux_etapas) == 0) {
            return redirect()->route('inicio')
                ->with('mensaje', 'No tiene etapas de produccion asignadas, consulte con el administrador del sistema.')
                ->send();
        }

        $user       = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();

        $tablas['etapas']    = $aux_etapas;
        /* Solo las sucursales del usuario: las demas no tienen nada que hacer
           en el combo porque la consulta tampoco las devolveria. */
        $tablas['sucursales'] = Sucursal::whereIn('id', $sucurArray)->orderBy('nombre')->get();

        /* Operarios que de verdad tienen registros pendientes en esas etapas y
           sucursales: un combo con todos los operarios de la planta obliga a
           buscar entre nombres que no van a devolver nada. */
        $tablas['operarios'] = DB::select(
            "SELECT DISTINCT o.id, o.nombre
               FROM operario o
               INNER JOIN opdetregprodtemp t ON t.operario_id = o.id
              WHERE t.aprobstatus = 1
                AND t.deleted_at IS NULL
                AND t.etapaprod_id IN (" . implode(',', array_keys($aux_etapas)) . ")
                AND t.sucursal_id  IN (" . implode(',', $sucurArray) . ")
              ORDER BY o.nombre"
        );

        return view('aprobregprodlote.index', compact('tablas'));
    }

    /**
     * Los datos de la tabla Y los totales de la cabecera, en UNA respuesta.
     *
     * Los totales se calculan del mismo resultado que ya esta en memoria. Antes
     * los pedia la pantalla por su cuenta, y eso volvia a ejecutar la consulta
     * entera -media docena de tablas- para contar tres numeros.
     */
    public function page(Request $request)
    {
        can('listar-registro-produccion-aprobar-lote');

        $datas = $this->consultaSql($request);

        $aux_kg         = 0;
        $aux_bloqueados = 0;
        foreach ($datas as $aux_d) {
            $aux_kg += (float) $aux_d->kgprod;
            if (!$aux_d->puede_aprobar) { $aux_bloqueados++; }
        }

        return datatables()->collection(collect($datas))
            ->with('totales', [
                'total'      => count($datas),
                'kgprod'     => round($aux_kg, 2),
                'bloqueados' => $aux_bloqueados,
            ])
            ->toJson();
    }

    /**
     * Lo ultimo que se aprobo, con su numero de lote.
     *
     * Al aprobar, el numero de lote solo aparece en el aviso del momento: si se
     * cierra, la unica forma de recuperarlo era saber la OP y entrar a la
     * trazabilidad. Aqui queda a la vista, en la misma pantalla donde se
     * aprueba, con el enlace para volver a abrir la etiqueta.
     *
     * Muestra lo aprobado en SUS etapas y sucursales -no solo lo suyo- con la
     * columna de quien aprobo: en un turno compartido tambien hace falta saber
     * si un lote ya lo tomo otro supervisor. El alcance es el mismo de la
     * pantalla, asi que no se ve nada que no se pudiera ver ya.
     */
    public function ultimos(Request $request)
    {
        can('listar-registro-produccion-aprobar-lote');

        $user       = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $aux_etapas = array_keys($this->etapasDelUsuario());

        if (count($aux_etapas) == 0 || count($sucurArray) == 0) {
            return response()->json(['data' => []]);
        }

        /* La fecha es created_at del lote -el momento en que se creo al
           aprobar- y NO aprobfechahora: ese campo se arrastra del registro
           temporal y puede venir de dias antes. El lote 73 se creo el 27/11
           16:55 y su aprobfechahora dice 23/11 15:42.

           El nombre de quien aprobo sale de usuario y no de persona: un mismo
           usuario puede tener MAS DE UNA persona -el 99 tiene dos- y el join
           duplicaba la fila del lote, una por cada nombre. */
        $datas = DB::select(
            /* El codigo de lote lo arma el SQL del modelo, no una concatenacion
               escrita aqui: asi hay UNA sola definicion de como se forma
               OT-OP-Lote, la misma que usa la etiqueta y el buscador. */
            "SELECT odrp.id AS lote_id,
                    " . OpDetRegProd::sqlCodigo('otd.ot_id', 'opdet.op_id', 'odrp.id') . " AS lote_codigo,
                    DATE_FORMAT(odrp.created_at, '%d/%m/%Y %H:%i') AS fecha_txt,
                    odrp.producto_id, odrp.kgprod, odrp.cantprod,
                    odrp.opdet_id, opdet.op_id,
                    ep.nombre AS etapaprod_nombre,
                    oper.nombre AS operario_nombre,
                    usu.nombre AS aprobo_nombre,
                    odrp.aprobusu_id,
                    /* Si la etapa emite tarja de pallet. Es configuracion de la
                       etapa por area, no el nombre de la etapa: ver
                       areaproduccionsucetapaprod.imprime_tarja.
                       El permiso se exige abajo, fuera del SQL: quien ve este
                       listado no siempre puede ver la tarja, y dibujarle el
                       icono para decirle que no al pulsarlo es el mismo criterio
                       que ya sigue el boton del modal de la etiqueta. */
                    COALESCE(apsuc.imprime_tarja, 0) AS imprime_tarja
               FROM opdetregprod odrp
               INNER JOIN etapaprod ep  ON ep.id = odrp.etapaprod_id
               INNER JOIN opdet         ON opdet.id = odrp.opdet_id
               LEFT  JOIN areaproduccionsucetapaprod apsuc ON apsuc.id = opdet.apsucetapaprod_id
               LEFT  JOIN op            ON op.id  = opdet.op_id
               LEFT  JOIN otdet otd     ON otd.id = op.otdet_id
               LEFT  JOIN operario oper ON oper.id = odrp.operario_id
               LEFT  JOIN usuario usu   ON usu.id = odrp.aprobusu_id
              WHERE odrp.deleted_at IS NULL
                AND odrp.etapaprod_id IN (" . implode(',', $aux_etapas) . ")
                AND odrp.sucursal_id  IN (" . implode(',', $sucurArray) . ")
              ORDER BY odrp.id DESC
              LIMIT 15"
        );

        /* Mismo recordatorio de nombres que en el listado: el producto se
           repite entre lotes y no hay por que consultarlo dos veces. */
        $aux_nombres = [];
        /* Una sola vez y fuera del bucle: el permiso es del usuario, no de la
           fila, y can() consulta la base en cada llamada. */
        $aux_puedeTarja = (can('ver-tarja-regprod', false) === true);
        foreach ($datas as &$d) {
            if (!array_key_exists($d->producto_id, $aux_nombres)) {
                $aux_nombres[$d->producto_id] = Producto::atributosProducto($d->producto_id)["nombre"];
            }
            $d->producto_nombre = $aux_nombres[$d->producto_id];
            $d->es_mio          = ($d->aprobusu_id == $user->id) ? 1 : 0;
            /* Sin el permiso no se dibuja el icono de la tarja. */
            $d->imprime_tarja   = ($aux_puedeTarja && $d->imprime_tarja) ? 1 : 0;
        }

        return response()->json(['data' => $datas]);
    }

    /**
     * Rechazos que siguen sin corregir, en las etapas del usuario.
     *
     * Es la otra cara de lo que ve el operario en regprodlote: alli cada uno ve
     * SOLO lo suyo -se filtra por usuario_id- porque nadie tiene que corregir el
     * rechazo de un companero. Pero entonces nadie ve el conjunto, y un rechazo
     * que el operario no mira se queda ahi sin que nadie lo note.
     *
     * Aqui se filtra por etapa y sucursal, NO por usuario: el supervisor ve lo
     * que rechazo el y lo que rechazaron otros en sus etapas. Es de solo
     * lectura; corregir sigue siendo del operario, que es quien registro.
     *
     * El motivo se muestra entero porque lleva dentro quien rechazo y cuando:
     * aprobusu_id no servia para eso hasta hoy -lo escribia el envio a
     * aprobacion, no el rechazo-, asi que para los registros anteriores el texto
     * es la unica constancia.
     */
    public function rechazados(Request $request)
    {
        can('listar-registro-produccion-aprobar-lote');

        $user       = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $aux_etapas = array_keys($this->etapasDelUsuario());

        if (count($aux_etapas) == 0 || count($sucurArray) == 0) {
            return response()->json(['data' => [], 'total' => 0]);
        }

        $aux_where = "t.aprobstatus = 3
                      AND t.deleted_at IS NULL
                      AND t.etapaprod_id IN (" . implode(',', $aux_etapas) . ")
                      AND t.sucursal_id  IN (" . implode(',', $sucurArray) . ")";

        /* Cuantos hay en total, para avisar si la lista viene recortada. */
        $aux_total = DB::select("SELECT COUNT(*) AS n FROM opdetregprodtemp t WHERE " . $aux_where);
        $aux_total = (int) $aux_total[0]->n;

        $datas = DB::select(
            "SELECT t.id, t.producto_id, t.kgprod, t.kgscrap, t.aprobobs,
                    DATE_FORMAT(t.updated_at, '%d/%m/%Y %H:%i') AS fecha_txt,
                    DATEDIFF(NOW(), t.updated_at) AS dias,
                    d.op_id, t.opdet_id,
                    ep.nombre AS etapaprod_nombre,
                    oper.nombre AS operario_nombre,
                    usu.nombre AS registro_nombre
               FROM opdetregprodtemp t
               INNER JOIN opdet d        ON d.id = t.opdet_id
               INNER JOIN etapaprod ep   ON ep.id = t.etapaprod_id
               LEFT  JOIN operario oper  ON oper.id = t.operario_id
               LEFT  JOIN usuario usu    ON usu.id = t.usuario_id
              WHERE " . $aux_where . "
              ORDER BY t.updated_at DESC
              LIMIT 50"
        );

        $aux_nombres = [];
        foreach ($datas as &$d) {
            if (!array_key_exists($d->producto_id, $aux_nombres)) {
                $aux_nombres[$d->producto_id] = Producto::atributosProducto($d->producto_id)["nombre"];
            }
            $d->producto_nombre = $aux_nombres[$d->producto_id];
        }

        return response()->json(['data' => $datas, 'total' => $aux_total]);
    }

    /**
     * Normaliza una fecha escrita como dd/mm/aaaa a aaaa-mm-dd.
     * El date-picker entrega dd/mm/aaaa y MySQL no compara eso contra un
     * datetime: sin esto el filtro de fechas no devuelve lo que debe.
     */
    private function fechaSql($aux_txt)
    {
        $aux_txt = trim((string) $aux_txt);
        if ($aux_txt === '') {
            return null;
        }
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $aux_txt, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        return $aux_txt;   // ya viene aaaa-mm-dd
    }

    /**
     * Lista de ids separados por coma -> array de enteros.
     * El campo de producto del estandar admite "2069,2070".
     */
    private function idsDe($aux_txt)
    {
        $aux_res = [];
        foreach (explode(',', (string) $aux_txt) as $aux_p) {
            $aux_p = trim($aux_p);
            if ($aux_p !== '' && ctype_digit($aux_p)) {
                $aux_res[] = (int) $aux_p;
            }
        }
        return $aux_res;
    }

    private function consultaSql(Request $request)
    {
        $user       = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $aux_etapas = array_keys($this->etapasDelUsuario());

        if (count($aux_etapas) == 0 || count($sucurArray) == 0) {
            return [];
        }

        /* ------------------------------------------------------------------
           El alcance NO sale del formulario: son las etapas asignadas al
           usuario y sus sucursales. Lo que elija en el combo solo puede
           reducir esa lista, nunca ampliarla.
           ------------------------------------------------------------------ */
        $aux_etapasPide = $this->idsDe(is_array($request->etapaprod_id)
            ? implode(',', $request->etapaprod_id)
            : $request->etapaprod_id);

        if (count($aux_etapasPide)) {
            $aux_etapasUsar = array_values(array_intersect($aux_etapas, $aux_etapasPide));
            if (count($aux_etapasUsar) == 0) {
                return [];   // pidio solo etapas que no son suyas
            }
        } else {
            $aux_etapasUsar = $aux_etapas;
        }

        $where  = [
            "opdetregprodtemp.aprobstatus = 1",
            "opdetregprodtemp.deleted_at IS NULL",
            "opdetregprodtemp.etapaprod_id IN (" . implode(',', $aux_etapasUsar) . ")",
            "opdetregprodtemp.sucursal_id IN (" . implode(',', $sucurArray) . ")",
        ];
        $params = [];

        if ($request->sucursal_id && in_array((int) $request->sucursal_id, $sucurArray)) {
            $where[]  = "opdetregprodtemp.sucursal_id = ?";
            $params[] = (int) $request->sucursal_id;
        }
        if ($request->operario_id) {
            $where[]  = "opdetregprodtemp.operario_id = ?";
            $params[] = (int) $request->operario_id;
        }
        if ($request->ot_id) {
            $where[]  = "ot.id = ?";
            $params[] = (int) $request->ot_id;
        }
        if ($request->op_id) {
            $where[]  = "op.id = ?";
            $params[] = (int) $request->op_id;
        }
        if ($request->maquina_id) {
            $where[]  = "IFNULL(opdetregprodtempmaq.maquina_id, opdetmaquina.maquina_id) = ?";
            $params[] = (int) $request->maquina_id;
        }
        $aux_prods = $this->idsDe($request->producto_idPxP);
        if (count($aux_prods)) {
            $where[] = "producto.id IN (" . implode(',', $aux_prods) . ")";
        }
        /* La nota de venta cuelga del otdet por una tabla puente: un mismo
           item de OT puede atender varias notas de venta, asi que se pregunta
           con EXISTS y no con un join, que multiplicaria las filas. */
        if ($request->notaventa_id) {
            $where[]  = "EXISTS (SELECT 1 FROM otdetnvdet ond
                                   INNER JOIN notaventadetalle nvd ON nvd.id = ond.notaventadetalle_id
                                  WHERE ond.otdet_id = otdet.id
                                    AND ond.deleted_at IS NULL
                                    AND nvd.notaventa_id = ?)";
            $params[] = (int) $request->notaventa_id;
        }
        if ($aux_fd = $this->fechaSql($request->fecha_desde)) {
            $where[]  = "opdetregprodtemp.created_at >= ?";
            $params[] = $aux_fd . ' 00:00:00';
        }
        if ($aux_fh = $this->fechaSql($request->fecha_hasta)) {
            $where[]  = "opdetregprodtemp.created_at <= ?";
            $params[] = $aux_fh . ' 23:59:59';
        }

        /* La consulta es la misma de opdetregprodtempaprobsuppage(): mismos
           joins, mismos campos y las mismas subconsultas de puede_aprobar y
           puede_rechazar, que son las reglas de orden dentro del rollo. Se
           agregan la etapa -ahora se ven varias a la vez- y la nota de venta. */
        $sql = "SELECT opdetregprodtemp.id,opdetregprodtemp.es_muestra,otdet.id as otdet_id,opdet.op_id,opdetregprodtemp.opdet_id,
                opdetregprodtemp.sucursal_id,
                sucursal.nombre AS sucursal_nombre,
                etapaprod.id AS etapaprod_id, etapaprod.nombre AS etapaprod_nombre,
                cliente.id AS cliente_id, cliente.razonsocial,ot.id as ot_id,producto.id as producto_id,
                opdet.kg as opdet_kg,opdet.cant as opdet_cant,opdet.cantrec as opdet_cantrec,
                opdet.kgrec as opdet_kgrec,opdet.cantprod as opdet_cantprod,
                opdet.kgprod as opdet_kgprod,opdet.kgscrap as opdet_kgscrap,
                opdetregprodtemp.kgent,opdetregprodtemp.kgprod,opdetregprodtemp.kgscrap,
                opdetregprodtemp.cantent,opdetregprodtemp.cantprod,
                opdetregprodtemp.unidadmedidaent_id,opdetregprodtemp.unidadmedidasal_id,
                (opdet.kgrec - (opdet.kgprod + opdetregprodtemp.kgprod + opdetregprodtemp.kgscrap)) as kgsaldo,
                opdetregprodtemp.created_at AS fecharegistro,
                DATE_FORMAT(opdetregprodtemp.created_at, '%d/%m/%Y %H:%i') AS fecharegistro_txt,
                opdetregprodtemp.updated_at,
                UNIX_TIMESTAMP(opdetregprodtemp.updated_at) as updatednum_at,
                (CASE WHEN IFNULL(opdetregprodtemp.cantprod,0) > 0 THEN 1 ELSE 0 END) AS rollo_cerrado,
                operario.nombre AS operario_nombre,
                /* Notas de venta que atiende este item de OT. Un otdet puede
                   atender varias, por eso va concatenado y no como join. */
                (SELECT GROUP_CONCAT(DISTINCT nvd2.notaventa_id ORDER BY nvd2.notaventa_id SEPARATOR ',')
                   FROM otdetnvdet ond2
                   INNER JOIN notaventadetalle nvd2 ON nvd2.id = ond2.notaventadetalle_id
                  WHERE ond2.otdet_id = otdet.id AND ond2.deleted_at IS NULL) AS notaventa_ids,
                /* puede_aprobar: no existe anterior pendiente (0 o 1) DENTRO DEL MISMO ROLLO
                   (mismo opdet_id y sin registro cerrador entre medio). */
                (SELECT COUNT(*) FROM opdetregprodtemp t1
                    WHERE t1.opdet_id = opdetregprodtemp.opdet_id
                      AND t1.id < opdetregprodtemp.id
                      AND t1.aprobstatus IN (0,1)
                      AND t1.deleted_at IS NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM opdetregprodtemp c1
                          WHERE c1.opdet_id = opdetregprodtemp.opdet_id
                            AND c1.id >= t1.id
                            AND c1.id < opdetregprodtemp.id
                            AND IFNULL(c1.cantprod,0) > 0
                            AND c1.deleted_at IS NULL
                      )) = 0 AS puede_aprobar,
                /* puede_rechazar: no existe posterior no-rechazado DENTRO DEL MISMO ROLLO. */
                (SELECT COUNT(*) FROM opdetregprodtemp t2
                    WHERE t2.opdet_id = opdetregprodtemp.opdet_id
                      AND t2.id > opdetregprodtemp.id
                      AND (t2.aprobstatus IS NULL OR t2.aprobstatus NOT IN (3,4))
                      AND t2.deleted_at IS NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM opdetregprodtemp c2
                          WHERE c2.opdet_id = opdetregprodtemp.opdet_id
                            AND c2.id >= opdetregprodtemp.id
                            AND c2.id < t2.id
                            AND IFNULL(c2.cantprod,0) > 0
                            AND c2.deleted_at IS NULL
                      )) = 0 AS puede_rechazar,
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
                INNER JOIN operario
                ON opdetregprodtemp.operario_id=operario.id
                LEFT JOIN acuerdotecnico
                ON acuerdotecnico.producto_id=producto.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY opdetregprodtemp.id DESC";

        $datas = DB::select($sql, $params);

        /* El nombre del producto se arma con sus atributos. Se recuerda por
           codigo: en esta pantalla se juntan todas las etapas y el mismo
           producto se repite, asi no se consulta dos veces lo mismo. */
        $aux_nombres = [];
        foreach ($datas as &$data) {
            if (!array_key_exists($data->producto_id, $aux_nombres)) {
                $aux_nombres[$data->producto_id] = Producto::atributosProducto($data->producto_id)["nombre"];
            }
            $data->producto_nombre = $aux_nombres[$data->producto_id];
        }

        return $datas;
    }
}
