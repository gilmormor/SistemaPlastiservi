<?php

namespace App\Http\Controllers;

use App\Models\Seguridad\Usuario;
use App\Services\TrazabilidadLoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pantalla de seguimiento de Órdenes de Producción.
 * Permite al programador ver las OPs generadas, su progreso por etapa
 * y el estado de los registros de producción (temp + aprobados).
 */
class OpSeguimientoController extends Controller
{
    public function index()
    {
        can('listar-registro-produccion');
        return view('op.seguimiento');
    }

    public function page(Request $request)
    {
        /* can(..., false) con respuesta propia en vez del abort(403) generico:
           asi el mensaje es el de esta pantalla y la ruta sigue bien aunque
           algun dia deje de llamarse por ajax (can() solo hace abort cuando
           request()->ajax(); si no, hace redirect()->send(), que NO detiene la
           ejecucion).
           La respuesta se arma con datatables() y no con un json a mano: sin
           draw/recordsTotal/recordsFiltered, DataTables pinta el pie como
           "Mostrando NaN a NaN de NaN". */
        if (can('listar-registro-produccion', false) !== true) {
            return datatables([])->with(['error' => 'No tiene permiso para ver el seguimiento de OP.'])->toJson();
        }

        $user = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();

        /* Sin sucursales, el WHERE quedaba como IN () y MySQL devolvia un error
           de sintaxis: la pantalla se caia con un 500 en vez de salir vacia.
           Pasa de verdad: hay un usuario sin sucursales asignadas. */
        if (empty($sucurArray)) {
            return datatables([])->toJson();
        }

        $sucurcadena = implode(',', $sucurArray);

        // Filtros
        $condOp   = !empty($request->op_id)       ? "op.id = "                        . intval($request->op_id)       : 'true';
        $condOt   = !empty($request->ot_id)       ? "ot.id = "                        . intval($request->ot_id)       : 'true';
        $condNv   = !empty($request->nv_id)       ? "otnotaventa.notaventa_id = "     . intval($request->nv_id)       : 'true';
        $condProd = !empty($request->producto_id) ? "otdet.producto_id = "            . intval($request->producto_id) : 'true';

        // Si se busca por Op, OT o NV, ignorar el rango de fechas —
        // el usuario quiere encontrar un registro específico sin importar cuándo fue creado.
        // Producto NO omite la fecha porque puede haber muchos registros del mismo producto.
        $busquedaEspecifica = !empty($request->op_id) || !empty($request->ot_id)
                           || !empty($request->nv_id);

        /* Cada extremo del rango se aplica POR SEPARADO, no "las dos o ninguna".
           Antes se exigian ambas: si el usuario borraba una con la X del
           datepicker, el filtro entero se caia y la pantalla devolvia todo el
           historico, haciendole creer que su fecha se habia aplicado. Ahora la
           pantalla arranca con la fecha Desde en blanco a proposito -para ver
           todo hacia atras-, asi que poner solo una de las dos es el caso
           normal, no la excepcion.

           date_create_from_format() devuelve false con un valor malformado, y
           date_format(false, ...) revienta: esta ruta es un GET y cualquiera con
           el permiso puede escribir la fecha a mano en la URL. Por eso se
           comprueba el objeto antes de usarlo. */
        $condFechas = [];
        if (!$busquedaEspecifica) {
            if (!empty($request->fechad)) {
                $auxFd = date_create_from_format('d/m/Y', $request->fechad);
                if ($auxFd) {
                    $condFechas[] = "op.created_at >= '" . date_format($auxFd, 'Y-m-d') . " 00:00:00'";
                }
            }
            if (!empty($request->fechah)) {
                $auxFh = date_create_from_format('d/m/Y', $request->fechah);
                if ($auxFh) {
                    $condFechas[] = "op.created_at <= '" . date_format($auxFh, 'Y-m-d') . " 23:59:59'";
                }
            }
        }
        $condFecha = empty($condFechas) ? 'true' : implode(' AND ', $condFechas);

        $sql = "
            SELECT
                op.id                           AS op_id,
                op.created_at                   AS op_fecha,
                op.kgprod                       AS op_kgprod,
                op.cantprod                     AS op_cantprod,
                op.prioridad,
                ot.id                           AS ot_id,
                otdet.id                        AS otdet_id,
                otdet.producto_id,
                -- Usa producto.glosa (campo pre-calculado del merge con rama producción).
                -- IFNULL garantiza compatibilidad si glosa aún está vacío en este entorno.
                IFNULL(producto.glosa, CONCAT('Prod. ', otdet.producto_id))
                                                AS producto_nombre,
                cliente.razonsocial,
                IFNULL(otnotaventa.notaventa_id, '') AS notaventa_id,

                -- Totales de producción aprobada (opdetregprod)
                IFNULL(SUM_PROD.total_kgprod,   0) AS total_kgprod_aprobado,
                IFNULL(SUM_PROD.total_cantprod,  0) AS total_cantprod_aprobado,

                -- Registros pendientes en temp (no enviados a aprobación: aprobstatus 0 o NULL)
                IFNULL(PEND_OP.cnt_noenviados,  0) AS pend_no_enviados,
                -- Registros en espera de aprobación supervisor (aprobstatus = 1)
                IFNULL(PEND_OP.cnt_esperando,   0) AS pend_esperando_sup,
                -- Registros rechazados (aprobstatus = 3)
                IFNULL(PEND_OP.cnt_rechazados,  0) AS pend_rechazados,

                -- Número de etapas de la OP
                COUNT(DISTINCT opdet.id) AS num_etapas,
                -- Etapa completa: (opdet.kgprod + opdet.kgscrap) >= op.kgprod
                -- kgprod + kgscrap = kgent total procesado (material bueno + scrap)
                COUNT(DISTINCT CASE
                    WHEN (opdet.kgprod + opdet.kgscrap) >= op.kgprod AND op.kgprod > 0
                    THEN opdet.id ELSE NULL END)     AS etapas_completadas,
                -- Etapa parcial: procesó algo pero aún no alcanza op.kgprod
                COUNT(DISTINCT CASE
                    WHEN (opdet.kgprod + opdet.kgscrap) > 0
                     AND (opdet.kgprod + opdet.kgscrap) < op.kgprod
                    THEN opdet.id ELSE NULL END)     AS etapas_parciales,

                UNIX_TIMESTAMP(op.updated_at)       AS updatednum_at

            FROM op

            INNER JOIN otdet          ON otdet.id         = op.otdet_id
            INNER JOIN ot             ON ot.id            = otdet.ot_id
            INNER JOIN cliente        ON cliente.id        = ot.cliente_id
            INNER JOIN opdet          ON opdet.op_id       = op.id
            LEFT  JOIN otnotaventa    ON otnotaventa.ot_id = ot.id
                                     AND ISNULL(otnotaventa.deleted_at)
            -- producto.glosa: nombre pre-calculado (rama producción master_20260513-01)
            LEFT  JOIN producto       ON producto.id = otdet.producto_id

            -- Suma de producción aprobada para esta OP
            LEFT JOIN (
                SELECT odrp.opdet_id,
                       SUM(odrp.kgprod)   AS total_kgprod,
                       SUM(odrp.cantprod) AS total_cantprod
                FROM   opdetregprod odrp
                WHERE  ISNULL(odrp.deleted_at)
                GROUP  BY odrp.opdet_id
            ) SUM_PROD ON SUM_PROD.opdet_id = opdet.id

            -- Pendientes en temp para esta OP
            LEFT JOIN (
                SELECT opd2.op_id,
                       SUM(CASE WHEN ISNULL(t.aprobstatus) OR t.aprobstatus = 0 THEN 1 ELSE 0 END) AS cnt_noenviados,
                       SUM(CASE WHEN t.aprobstatus = 1 THEN 1 ELSE 0 END)                          AS cnt_esperando,
                       SUM(CASE WHEN t.aprobstatus = 3 THEN 1 ELSE 0 END)                          AS cnt_rechazados
                FROM   opdetregprodtemp t
                INNER  JOIN opdet opd2 ON opd2.id = t.opdet_id
                WHERE  ISNULL(t.deleted_at)
                  -- En MySQL un != 2 es FALSO cuando el campo es NULL, y todo
                  -- registro nace con NULL hasta que se envia a aprobacion: el
                  -- filtro dejaba fuera justo los que cuenta cnt_noenviados,
                  -- que por eso siempre daba 0. Las otras dos consultas de
                  -- este mismo controlador ya lo hacian asi.
                  AND  (t.aprobstatus IS NULL OR t.aprobstatus != 2)
                GROUP  BY opd2.op_id
            ) PEND_OP ON PEND_OP.op_id = op.id

            WHERE ot.sucursal_id IN ($sucurcadena)
              AND ISNULL(op.deleted_at)
              AND ISNULL(otdet.deleted_at)
              AND ISNULL(ot.deleted_at)
              AND ISNULL(opdet.deleted_at)
              AND $condFecha
              AND $condOp
              AND $condOt
              AND $condNv
              AND $condProd

            GROUP BY op.id, otdet.id, cliente.id, otnotaventa.notaventa_id,
                     producto.glosa
            ORDER BY op.id DESC
        ";

        $datas = DB::select($sql);
        /* Los 4 KPIs de la cabecera se calculan AQUI y no en el navegador.
           El JS los sacaba de tabla.rows(), que con serverSide:true solo ve la
           pagina que se esta mostrando: los numeros contaban 25 filas y no el
           total, asi que "Total OP" mentia en cuanto habia mas de una pagina.
           El servidor si tiene todas las filas -esta consulta no pagina en
           MySQL-, de modo que contarlas aqui no cuesta una consulta mas. */
        $kpi = ['total' => count($datas), 'completas' => 0, 'enproceso' => 0, 'pendientes' => 0];
        foreach ($datas as $d) {
            $auxEtapas    = (int) $d->num_etapas;
            $auxCompletas = (int) $d->etapas_completadas;
            if ($auxEtapas > 0 && $auxCompletas === $auxEtapas) {
                $kpi['completas']++;
            } elseif ($auxCompletas > 0 || (int) $d->etapas_parciales > 0) {
                $kpi['enproceso']++;
            }
            if ((int) $d->pend_no_enviados > 0 || (int) $d->pend_esperando_sup > 0) {
                $kpi['pendientes']++;
            }
        }

        return datatables($datas)->with(['kpi' => $kpi])->toJson();
    }

    /**
     * Detalle por etapa de una OP (para el child row del DataTable).
     * Devuelve cada opdet con sus registros individuales de producción:
     *   - opdetregprodtemp: pendientes (aprobstatus NULL/0/1/3; NULL es el
     *     estado con el que nace un registro, antes de enviarlo a aprobacion)
     *   - opdetregprod: aprobados (aprobstatus 2)
     * GET /op/{op_id}/etapas-detalle
     */
    public function etapasDetalle($op_id)
    {
        /* can(..., false) con respuesta propia en vez del abort(403) generico,
           para que el error llegue como json con un mensaje de esta pantalla y
           la ruta aguante que algun dia se abra fuera de un ajax. */
        if (can('listar-registro-produccion', false) !== true) {
            return response()->json(['error' => 'No tiene permiso para ver el detalle de la OP.'], 403);
        }

        $op_id = intval($op_id);

        /* Un permiso no abre TODAS las OP: el listado acota por
           ot.sucursal_id IN (sucursales del usuario), pero este detalle entraba
           solo por el op_id de la URL, asi que bastaba cambiar el numero para
           leer la OP de otra sucursal, con su cliente, sus kilos y sus lotes.
           Se comprueba UNA vez aqui y no en cada una de las tres consultas:
           la pertenencia de la OP es la misma para las tres.
           De paso cubre el IN () vacio: un usuario sin sucursales no entra. */
        $aux_sucursales = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
        if (empty($aux_sucursales)) {
            return response()->json(['error' => 'Su usuario no tiene sucursales asignadas.'], 403);
        }
        $aux_opSuya = DB::table('op')
            ->join('otdet', 'otdet.id', '=', 'op.otdet_id')
            ->join('ot', 'ot.id', '=', 'otdet.ot_id')
            ->where('op.id', $op_id)
            ->whereIn('ot.sucursal_id', $aux_sucursales)
            /* Los mismos deleted_at que el listado, para que no se pueda abrir
               el detalle de una OP borrada que la lista ya no muestra. */
            ->whereNull('op.deleted_at')
            ->whereNull('otdet.deleted_at')
            ->whereNull('ot.deleted_at')
            ->exists();
        if (!$aux_opSuya) {
            return response()->json(['error' => 'Esta OP no pertenece a sus sucursales.'], 403);
        }

        // 1. Resumen por etapa (opdet)
        $etapas = DB::select("
            SELECT
                opdet.id                                AS opdet_id,
                etapaprod.nombre                        AS etapa_nombre,
                areaproduccionsucetapaprod.orden        AS etapa_orden,
                IFNULL(maquina.nombre, '—')             AS maquina_nombre,
                opdet.kgrec                             AS opdet_kgrec,
                opdet.kgprod                            AS opdet_kgprod,
                opdet.kgscrap                           AS opdet_kgscrap,
                opdet.saldokg                           AS opdet_saldokg,
                op.kgprod                               AS op_kgprod,
                IFNULL(PROD.total_kgprod,  0)           AS kgprod_aprobado,
                IFNULL(PROD.total_kgscrap, 0)           AS kgscrap_aprobado,
                IFNULL(PROD.cnt,           0)           AS cnt_aprobados,
                IFNULL(TEMP.cnt_noenviados,0)           AS temp_no_enviados,
                IFNULL(TEMP.cnt_esperando, 0)           AS temp_esperando_sup,
                IFNULL(TEMP.cnt_rechazados,0)           AS temp_rechazados
            FROM opdet
            INNER JOIN op ON op.id = opdet.op_id
            INNER JOIN areaproduccionsucetapaprod
                   ON areaproduccionsucetapaprod.id = opdet.apsucetapaprod_id
            INNER JOIN etapaprod
                   ON etapaprod.id = areaproduccionsucetapaprod.etapaprod_id
            LEFT  JOIN opdetmaquina ON opdetmaquina.opdet_id = opdet.id
            LEFT  JOIN maquina      ON maquina.id = opdetmaquina.maquina_id
            LEFT  JOIN (
                SELECT opdet_id,
                       SUM(kgprod)  AS total_kgprod,
                       SUM(kgscrap) AS total_kgscrap,
                       COUNT(*)     AS cnt
                FROM   opdetregprod WHERE ISNULL(deleted_at) GROUP BY opdet_id
            ) PROD ON PROD.opdet_id = opdet.id
            LEFT  JOIN (
                SELECT opdet_id,
                       SUM(CASE WHEN ISNULL(aprobstatus) OR aprobstatus=0 THEN 1 ELSE 0 END) AS cnt_noenviados,
                       SUM(CASE WHEN aprobstatus=1 THEN 1 ELSE 0 END)                        AS cnt_esperando,
                       SUM(CASE WHEN aprobstatus=3 THEN 1 ELSE 0 END)                        AS cnt_rechazados
                FROM   opdetregprodtemp
                WHERE  ISNULL(deleted_at) AND (aprobstatus IS NULL OR aprobstatus != 2)
                GROUP  BY opdet_id
            ) TEMP ON TEMP.opdet_id = opdet.id
            WHERE opdet.op_id = $op_id AND ISNULL(opdet.deleted_at)
            ORDER BY areaproduccionsucetapaprod.orden ASC
        ");

        // 2. Registros individuales en temp (pendientes: aprobstatus 0/NULL/1/3)
        $temps = DB::select("
            SELECT
                t.id,
                t.opdet_id,
                t.aprobstatus,
                t.kgprod,
                t.kgscrap,
                t.kgent,
                t.cantprod,
                t.aprobobs,
                t.created_at,
                IFNULL(operario.nombre, '—') AS operario_nombre,
                IFNULL(usuario.nombre, '—')  AS usuario_nombre
            FROM opdetregprodtemp t
            INNER JOIN opdet od ON od.id = t.opdet_id
            LEFT  JOIN operario ON operario.id = t.operario_id
            LEFT  JOIN usuario  ON usuario.id  = t.usuario_id
            WHERE od.op_id = $op_id
              AND ISNULL(t.deleted_at)
              AND (t.aprobstatus IS NULL OR t.aprobstatus != 2)
            ORDER BY t.opdet_id ASC, t.id ASC
        ");

        // 3. Registros aprobados en opdetregprod.
        // Se obtiene invmov_id (última etapa) y nvdet_id (para trazabilidad despacho).
        // Un mismo lote puede quedar vinculado a VARIOS movimientos de inventario a lo
        // largo de su vida (entrada a bodega al aprobar + movimientos de picking/despacho
        // posteriores que también se ligan al opdetregprod_id para trazabilidad). Por eso
        // se preagrega en una subconsulta (GROUP BY opdetregprod_id) para que el lote
        // aparezca UNA sola vez, con todos sus invmov_id listados uno al lado del otro
        // en invmov_ids — en vez de que el LEFT JOIN duplique la fila del lote por cada
        // movimiento vinculado.
        $aprobados = DB::select("
            SELECT
                r.id,
                r.opdet_id,
                r.kgprod,
                r.kgscrap,
                r.kgent,
                r.cantprod,
                r.created_at,
                IFNULL(operario.nombre, '—') AS operario_nombre,
                IFNULL(usuario.nombre, '—')  AS usuario_nombre,
                MOVS.invmov_id                AS invmov_id,
                MOVS.invmov_ids                AS invmov_ids,
                MOVS.nvdet_id                  AS nvdet_id
            FROM opdetregprod r
            INNER JOIN opdet od ON od.id = r.opdet_id
            LEFT  JOIN operario ON operario.id = r.operario_id
            LEFT  JOIN usuario  ON usuario.id  = r.usuario_id
            LEFT JOIN (
                SELECT iodr.opdetregprod_id,
                       MIN(imd.invmov_id)                                             AS invmov_id,
                       GROUP_CONCAT(DISTINCT imd.invmov_id ORDER BY imd.invmov_id SEPARATOR ', ') AS invmov_ids,
                       MAX(iodr.notaventadetalle_id)                                  AS nvdet_id
                FROM   invmovdet_opdetregprod iodr
                INNER  JOIN invmovdet imd ON imd.id = iodr.invmovdet_id
                GROUP  BY iodr.opdetregprod_id
            ) MOVS ON MOVS.opdetregprod_id = r.id
            WHERE od.op_id = $op_id
              AND ISNULL(r.deleted_at)
            ORDER BY r.opdet_id ASC, r.id ASC
        ");

        // Marcar qué registros pertenecen a la ÚLTIMA etapa de la OP (mayor
        // etapa_orden). Ya no basta con "tiene invmov_id": las etapas intermedias
        // también generan movimientos de entrada/salida por la trazabilidad de
        // lotes entre etapas, así que invmov_id por sí solo no distingue última
        // etapa de una intermedia.
        $opdetIdsUltimaEtapa = [];
        if (!empty($etapas)) {
            $maxOrden = max(array_column($etapas, 'etapa_orden'));
            foreach ($etapas as $etapa) {
                if ($etapa->etapa_orden == $maxOrden) {
                    $opdetIdsUltimaEtapa[$etapa->opdet_id] = true;
                }
            }
        }

        // Enriquecer registros de última etapa con árbol de trazabilidad de despacho
        // (Sol → Ord → Guía → Factura → NC/ND). Solo aplica a la última etapa: los
        // lotes de etapas intermedias no se despachan directamente a cliente.
        foreach ($aprobados as &$aprobado) {
            $aprobado->es_ultima_etapa = isset($opdetIdsUltimaEtapa[$aprobado->opdet_id]);
            $aprobado->traza_despacho = ($aprobado->es_ultima_etapa && $aprobado->invmov_id)
                ? TrazabilidadLoteService::trazaDespacho($aprobado->id)
                : null;
        }
        unset($aprobado);

        // Trazabilidad entre etapas (opdetregprod_origen): para cada registro aprobado,
        // de qué lotes de la etapa anterior vino (origenes) y qué registros de la
        // etapa siguiente consumieron de él (destinos). Consultas masivas indexadas.
        $aprobIds = array_map(function ($a) { return $a->id; }, $aprobados);
        $origXReg = [];
        $destXReg = [];
        if (!empty($aprobIds)) {
            $idsStr = implode(',', array_map('intval', $aprobIds));

            // Orígenes: el padre es opdetregprod_origen_id (lote de la etapa anterior)
            $rowsOrig = DB::select("
                SELECT o.opdetregprod_id        AS reg_id,
                       o.opdetregprod_origen_id AS lote_id,
                       -- Codigo OT-OP-Lote del lote padre, armado por el SQL del
                       -- modelo: una sola definicion para toda la aplicacion.
                       " . \App\Models\OpDetRegProd::sqlCodigo('otd.ot_id', 'od.op_id', 'rp.id') . " AS lote_codigo,
                       o.kg, o.cant,
                       ep.nombre                AS etapa_nombre
                FROM   opdetregprod_origen o
                INNER  JOIN opdetregprod rp ON rp.id = o.opdetregprod_origen_id
                LEFT   JOIN etapaprod    ep ON ep.id = rp.etapaprod_id
                LEFT   JOIN opdet        od ON od.id = rp.opdet_id
                LEFT   JOIN op              ON op.id = od.op_id
                LEFT   JOIN otdet       otd ON otd.id = op.otdet_id
                WHERE  o.opdetregprod_id IN ($idsStr)
                ORDER  BY o.opdetregprod_origen_id
            ");
            foreach ($rowsOrig as $row) {
                $origXReg[$row->reg_id][] = $row;
            }

            // Destinos: el hijo es opdetregprod_id (registro de la etapa siguiente)
            $rowsDest = DB::select("
                SELECT o.opdetregprod_origen_id AS reg_id,
                       o.opdetregprod_id        AS hijo_id,
                       -- Codigo del lote HIJO. Sin esto, la misma fila decia
                       -- \"Viene de: Lote 2-2-13\" y \"Alimenta a: Lote-15\": dos
                       -- formas del mismo identificador, una al lado de la otra.
                       " . \App\Models\OpDetRegProd::sqlCodigo('otd.ot_id', 'od.op_id', 'rh.id') . " AS hijo_codigo,
                       o.kg, o.cant,
                       ep.nombre                AS etapa_nombre
                FROM   opdetregprod_origen o
                INNER  JOIN opdetregprod rh ON rh.id = o.opdetregprod_id
                LEFT   JOIN etapaprod    ep ON ep.id = rh.etapaprod_id
                LEFT   JOIN opdet        od ON od.id = rh.opdet_id
                LEFT   JOIN op              ON op.id = od.op_id
                LEFT   JOIN otdet       otd ON otd.id = op.otdet_id
                WHERE  o.opdetregprod_origen_id IN ($idsStr)
                  AND  ISNULL(rh.deleted_at)
                ORDER  BY o.opdetregprod_id
            ");
            foreach ($rowsDest as $row) {
                $destXReg[$row->reg_id][] = $row;
            }
        }
        foreach ($aprobados as &$aprobado) {
            $aprobado->origenes = $origXReg[$aprobado->id] ?? [];
            $aprobado->destinos = $destXReg[$aprobado->id] ?? [];
        }
        unset($aprobado);

        // Indexar registros por opdet_id para adjuntarlos en el response
        $tempsXOpdet = [];
        foreach ($temps as $t) {
            $tempsXOpdet[$t->opdet_id][] = $t;
        }
        $aprobXOpdet = [];
        foreach ($aprobados as $a) {
            $aprobXOpdet[$a->opdet_id][] = $a;
        }

        // Adjuntar registros a cada etapa
        foreach ($etapas as &$etapa) {
            $etapa->registros_temp      = $tempsXOpdet[$etapa->opdet_id] ?? [];
            $etapa->registros_aprobados = $aprobXOpdet[$etapa->opdet_id] ?? [];
        }

        return response()->json($etapas);
    }
}
