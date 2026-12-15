<?php

namespace App\Http\Controllers;

use App\Models\OpDetRegProd;
use App\Models\Producto;
use App\Services\TrazabilidadLoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reporte de trazabilidad por documento: partiendo de un N° de Factura, N° de
 * Guía, Código de Producto (+ rango de fechas) o N° de Lote, reconstruye la
 * cadena completa: Nota de Venta → OT → OP → lotes de producción (etapa por
 * etapa, hacia atrás) → Solicitud → Orden de Despacho → Guía → Factura → NC/ND
 * (hacia adelante). Los filtros son combinables (AND).
 */
class TrazabilidadDocumentoController extends Controller
{
    public function index()
    {
        can('listar-registro-produccion');
        return view('trazabilidaddocumento.index');
    }

    public function buscar(Request $request)
    {
        can('listar-registro-produccion');

        $sets = [];
        $usoAlgunFiltro = false;

        if (!empty($request->nrofactura)) {
            $usoAlgunFiltro = true;
            $factura = DB::table('dte')
                ->where('nrodocto', $request->nrofactura)
                ->where('foliocontrol_id', 1)
                ->whereNull('deleted_at')
                ->first();
            $sets[] = $factura ? $this->lotesDesdeFacturaId($factura->id) : [];
        }

        if (!empty($request->nroguia)) {
            $usoAlgunFiltro = true;
            $guia = DB::table('dte')
                ->where('nrodocto', $request->nroguia)
                ->where('foliocontrol_id', 2)
                ->whereNull('deleted_at')
                ->first();
            $sets[] = $guia ? $this->lotesDesdeGuiaId($guia->id) : [];
        }

        if (!empty($request->producto_id) && !empty($request->fechad) && !empty($request->fechah)) {
            $usoAlgunFiltro = true;
            $fd = date_format(date_create_from_format('d/m/Y', $request->fechad), 'Y-m-d') . ' 00:00:00';
            $fh = date_format(date_create_from_format('d/m/Y', $request->fechah), 'Y-m-d') . ' 23:59:59';
            $rows = DB::select("
                SELECT id FROM opdetregprod
                WHERE producto_id = ? AND es_muestra = 0 AND ISNULL(deleted_at)
                  AND aprobfechahora BETWEEN ? AND ?
            ", [$request->producto_id, $fd, $fh]);
            $sets[] = array_map(function ($r) { return (int) $r->id; }, $rows);
        }

        if (!empty($request->notaventa_id)) {
            $usoAlgunFiltro = true;
            $sets[] = $this->lotesDesdeNotaVenta($request->notaventa_id);
        }

        if (!empty($request->ot_id)) {
            $usoAlgunFiltro = true;
            $sets[] = $this->lotesDesdeOt($request->ot_id);
        }

        if (!empty($request->op_id)) {
            $usoAlgunFiltro = true;
            $sets[] = $this->lotesDesdeOp($request->op_id);
        }

        if (!empty($request->lote_id)) {
            $usoAlgunFiltro = true;
            list($aux_loteFiltro, $aux_errLote) = \App\Models\OpDetRegProd::porTexto($request->lote_id, true);
            if (!$aux_loteFiltro) {
                return response()->json(['error' => $aux_errLote], 422);
            }
            $sets[] = [(int) $aux_loteFiltro->id];
        }

        if (!$usoAlgunFiltro) {
            return response()->json(['error' => 'Debe indicar al menos un filtro de búsqueda.'], 422);
        }

        // Intersección (AND) de todos los filtros llenados
        $ids = array_shift($sets);
        foreach ($sets as $s) {
            $ids = array_intersect($ids, $s);
        }
        $ids = array_values(array_unique($ids));

        /* Busqueda por Nota de Venta: la NV es el punto de partida de la cadena,
           no un lote mas. Mostrar una tarjeta por cada lote producido para ella
           repetia la misma cadena vista desde distintos puntos -la NV 35489
           devolvia 11 tarjetas para una sola cadena de produccion-. Se dejan
           solo los lotes raiz y de ahi se despliega la ramificacion hacia
           abajo, que ya contiene a todos los demas. */
        /* Lo mismo vale para OT y OP: igual que la nota de venta, son el punto de
           partida de la cadena y no un lote mas. En una OT sin nota de venta la
           OT ES el origen de todo el proceso productivo. */
        if (!empty($request->notaventa_id) || !empty($request->ot_id) || !empty($request->op_id)) {
            $ids = $this->soloRaices($ids);
        }

        $items = [];
        foreach ($ids as $id) {
            $item = $this->armarItem($id);
            if ($item) $items[] = $item;
        }

        // Estado de la NV: si no tiene OT creada no habra produccion ni lotes, y
        // la busqueda saldria vacia sin explicar el motivo. Se informa el estado
        // para distinguir "la NV no existe" de "existe pero aun no tiene OT".
        $nvInfo = null;
        if (!empty($request->notaventa_id)) {
            $nvInfo = $this->estadoNotaVenta($request->notaventa_id);
        }

        /* Lo mismo entrando por OT o por OP. Antes el aviso solo existia para la
           nota de venta, asi que buscar por una OT con la OP ya creada pero sin
           produccion registrada mostraba "Sin resultados" y nada mas: esta
           pantalla traza desde los lotes hacia arriba y sin lote no dibuja la
           cadena, aunque NV -> OT -> OP exista entera. */
        $otInfo = null;
        if (!empty($request->ot_id)) {
            $otInfo = $this->estadoOt($request->ot_id);
        }
        $opInfo = null;
        if (!empty($request->op_id)) {
            $opInfo = $this->estadoOp($request->op_id);
        }

        /* Cadena NV -> OT -> OP de las OP que NO tienen ningun lote.
           Se arma SIEMPRE, haya tarjetas o no: antes solo se armaba cuando la
           busqueda salia vacia, asi que una nota de venta con dos OP -una
           produciendo y otra sin empezar- mostraba la primera y escondia la
           segunda, que es justo la que interesa ver para saber que queda
           pendiente. La OP que ya tiene lote no se repite aqui: sale como
           tarjeta y la cadena va dentro de ella (lo filtra cadenasSinLotes). */
        $cadenas = [];
        if ($nvInfo && !empty($nvInfo['existe'])) {
            $cadenas = $this->cadenasSinLotes($nvInfo['ots'], $nvInfo['notaventa_id']);
        } elseif ($otInfo && !empty($otInfo['existe'])) {
            $cadenas = $this->cadenasSinLotes([[
                'id'        => $otInfo['ot_id'],
                'aprobada'  => $otInfo['aprobada'],
                'rechazada' => $otInfo['rechazada'],
                'anulada'   => $otInfo['anulada'],
                'ops_det'   => $otInfo['ops_det'],
            ]], $otInfo['notaventa_id']);
        } elseif ($opInfo && !empty($opInfo['existe'])) {
            $estadoOt = $this->estadoOt($opInfo['ot_id']);
            $cadenas = $this->cadenasSinLotes([[
                'id'        => $estadoOt['ot_id'],
                'aprobada'  => $estadoOt['aprobada'],
                'rechazada' => $estadoOt['rechazada'],
                'anulada'   => $estadoOt['anulada'],
                'ops_det'   => $estadoOt['ops_det'],
            ]], $estadoOt['notaventa_id'], $opInfo['op_id']);
        }

        return response()->json([
            'items'   => $items,
            'nv_info' => $nvInfo,
            'ot_info' => $otInfo,
            'op_info' => $opInfo,
            'cadenas' => $cadenas,
        ]);
    }

    /**
     * Deja solo los lotes RAIZ del conjunto: los que no provienen de otro lote
     * de la misma lista. El resto ya aparece dentro de la ramificacion hacia
     * abajo de alguno de ellos, asi que mostrarlos aparte solo repetia la
     * cadena una vez por cada eslabon.
     *
     * Un lote cuyo origen esta FUERA del conjunto (material que vino de otra
     * nota de venta, por ejemplo) sigue contando como raiz: no es una
     * repeticion, es un punto de entrada propio y debe verse.
     */
    private function soloRaices(array $ids)
    {
        if (count($ids) < 2) {
            return $ids;
        }

        // intval en cada id: la lista se concatena en el IN de la consulta
        $aux_in = implode(',', array_map('intval', $ids));

        $aux_hijos = DB::select("
            SELECT DISTINCT opdetregprod_id
            FROM   opdetregprod_origen
            WHERE  opdetregprod_id        IN ($aux_in)
              AND  opdetregprod_origen_id IN ($aux_in)
        ");
        $aux_hijos_ids = array_map(function ($h) {
            return (int) $h->opdetregprod_id;
        }, $aux_hijos);

        $aux_raices = array_values(array_diff($ids, $aux_hijos_ids));

        /* Si no quedara ninguna raiz -una cadena circular por datos
           inconsistentes- se devuelve el conjunto completo: es preferible ver
           de mas que dejar la pantalla vacia sin explicacion. */
        return count($aux_raices) ? $aux_raices : $ids;
    }

    /**
     * Estado de una Nota de Venta respecto a produccion: si existe, si tiene OT
     * creada y en que estado esta cada una. Permite explicar por que una NV no
     * arroja lotes (no existe / no tiene OT / la OT esta pendiente de aprobar).
     */
    private function estadoNotaVenta($notaventa_id)
    {
        $nv = DB::table('notaventa')->where('id', $notaventa_id)->whereNull('deleted_at')->first();
        if (!$nv) {
            return ['existe' => false, 'notaventa_id' => $notaventa_id, 'ots' => []];
        }

        $ots = DB::select("
            SELECT ot.id,
                   ot.aprobstatus,
                   (SELECT COUNT(*) FROM otanul WHERE otanul.ot_id = ot.id AND ISNULL(otanul.deleted_at)) AS anulada,
                   (SELECT COUNT(*) FROM otdet od
                     INNER JOIN op ON op.otdet_id = od.id AND ISNULL(op.deleted_at)
                     WHERE od.ot_id = ot.id AND ISNULL(od.deleted_at))                                    AS ops
            FROM   otnotaventa otnv
            INNER  JOIN ot ON ot.id = otnv.ot_id AND ISNULL(ot.deleted_at)
            WHERE  otnv.notaventa_id = ?
              AND  ISNULL(otnv.deleted_at)
            ORDER  BY ot.id
        ", [$notaventa_id]);

        return [
            'existe'       => true,
            'notaventa_id' => (int) $notaventa_id,
            'ots'          => array_map(function ($o) {
                // aprobstatus segun OtAprobarController: 2 = aprobada, 3 = rechazada.
                // Cualquier otro valor (1 / null) es una OT que aun no se reviso.
                $st = (int) $o->aprobstatus;
                return [
                    'id'        => (int) $o->id,
                    'aprobada'  => ($st === 2),
                    'rechazada' => ($st === 3),
                    'anulada'   => ((int) $o->anulada > 0),
                    'con_op'    => ((int) $o->ops > 0),
                    /* Las OP con su avance: sin el id, el aviso de "tiene OP
                       pero aun no hay produccion" no podria nombrarla. */
                    'ops_det'   => $this->opsDeOt($o->id),
                ];
            }, $ots),
        ];
    }

    /**
     * OP de una OT con su avance: cuantas etapas tiene cada una y en cuantas se
     * registro produccion (lotes aprobados y, aparte, registros en curso).
     *
     * Hace falta porque esta pantalla traza desde los LOTES hacia arriba: una OP
     * recien programada no tiene ningun opdetregprod, asi que la busqueda sale
     * vacia aunque la cadena NV -> OT -> OP exista entera. Con esto el aviso
     * puede decir en que punto se corta en vez de un "sin resultados" a secas.
     */
    private function opsDeOt($ot_id)
    {
        $rows = DB::select("
            SELECT op.id, op.otdet_id, op.cantprod, op.kgprod, od.producto_id,
                   (SELECT COUNT(*) FROM opdet d
                     WHERE d.op_id = op.id AND ISNULL(d.deleted_at))                      AS etapas,
                   (SELECT COUNT(DISTINCT d.id) FROM opdet d
                     INNER JOIN opdetregprod r ON r.opdet_id = d.id
                                               AND r.es_muestra = 0 AND ISNULL(r.deleted_at)
                     WHERE d.op_id = op.id AND ISNULL(d.deleted_at))                      AS etapas_con_lote,
                   (SELECT COUNT(DISTINCT d.id) FROM opdet d
                     INNER JOIN opdetregprodtemp t ON t.opdet_id = d.id AND ISNULL(t.deleted_at)
                     WHERE d.op_id = op.id AND ISNULL(d.deleted_at))                      AS etapas_en_curso
            FROM   otdet od
            INNER  JOIN op ON op.otdet_id = od.id AND ISNULL(op.deleted_at)
            WHERE  od.ot_id = ? AND ISNULL(od.deleted_at)
            ORDER  BY op.id
        ", [$ot_id]);

        return array_map(function ($r) {
            return [
                'id'              => (int) $r->id,
                'otdet_id'        => (int) $r->otdet_id,
                'producto_id'     => (int) $r->producto_id,
                'cantprod'        => (float) $r->cantprod,
                'kgprod'          => (float) $r->kgprod,
                'etapas'          => (int) $r->etapas,
                'etapas_con_lote' => (int) $r->etapas_con_lote,
                'etapas_en_curso' => (int) $r->etapas_en_curso,
            ];
        }, $rows);
    }

    /**
     * Etapas de una OP con su estado, para dibujar la cadena cuando todavia no
     * hay ningun lote. Cada opdet es una etapa de la ruta productiva.
     */
    private function etapasDeOp($op_id)
    {
        $rows = DB::select("
            SELECT d.id, d.kg, d.cant, d.kgprod, d.kgrec,
                   ep.nombre AS etapa_nombre, apse.orden,
                   (SELECT COUNT(*) FROM opdetregprod r
                     WHERE r.opdet_id = d.id AND r.es_muestra = 0 AND ISNULL(r.deleted_at))  AS lotes,
                   (SELECT COUNT(*) FROM opdetregprodtemp t
                     WHERE t.opdet_id = d.id AND ISNULL(t.deleted_at))                        AS en_curso
            FROM   opdet d
            LEFT   JOIN areaproduccionsucetapaprod apse ON apse.id = d.apsucetapaprod_id
            LEFT   JOIN etapaprod ep ON ep.id = apse.etapaprod_id
            WHERE  d.op_id = ? AND ISNULL(d.deleted_at)
            ORDER  BY apse.orden, d.id
        ", [$op_id]);

        return array_map(function ($r) {
            return [
                'opdet_id'     => (int) $r->id,
                'etapa_nombre' => $r->etapa_nombre ?: '—',
                'orden'        => $r->orden !== null ? (int) $r->orden : null,
                'kg'           => (float) $r->kg,
                'cant'         => (float) $r->cant,
                'kgprod'       => (float) $r->kgprod,
                'lotes'        => (int) $r->lotes,
                'en_curso'     => (int) $r->en_curso,
            ];
        }, $rows);
    }

    /**
     * Cadenas NV -> OT -> OP para dibujarlas cuando la busqueda no devuelve
     * ningun lote. La pantalla traza desde los lotes hacia arriba, asi que una
     * OP recien programada no pintaba NADA: ni la OT ni la OP, aunque existan y
     * se puedan abrir. Esto arma la misma cabecera de chips que renderItem()
     * usa en las tarjetas normales, sin lotes debajo.
     *
     * Una OT sin OP tambien entra, con la cadena cortada en la OT.
     */
    private function cadenasSinLotes(array $ots, $notaventa_id = null, $solo_op_id = null)
    {
        $cadenas = [];
        foreach ($ots as $ot) {
            $ops = isset($ot['ops_det']) ? $ot['ops_det'] : [];

            if (!count($ops)) {
                $cadenas[] = [
                    'notaventa_id' => $notaventa_id,
                    'ot_id'        => $ot['id'],
                    'ot_aprobada'  => $ot['aprobada'],
                    'ot_rechazada' => $ot['rechazada'],
                    'ot_anulada'   => $ot['anulada'],
                    'op_id'        => null,
                    'etapas_det'   => [],
                ];
                continue;
            }

            foreach ($ops as $op) {
                // Buscando por OP concreta se muestra solo esa, no las hermanas.
                if ($solo_op_id !== null && $op['id'] != $solo_op_id) { continue; }

                /* La OP que YA tiene algun lote no entra aqui: sale como tarjeta
                   y la cadena va dentro de ella, asi que repetirla seria la misma
                   cabecera dos veces. Lo que queda son las OP sin ningun lote,
                   que es lo que esta lista existe para mostrar. Cuando no hay
                   tarjetas esto no cambia nada: ninguna OP tiene lotes. */
                if (!empty($op['etapas_con_lote'])) { continue; }

                $prod = Producto::atributosProducto($op['producto_id']);
                $cadenas[] = [
                    'notaventa_id'    => $notaventa_id,
                    'ot_id'           => $ot['id'],
                    'ot_aprobada'     => $ot['aprobada'],
                    'ot_rechazada'    => $ot['rechazada'],
                    'ot_anulada'      => $ot['anulada'],
                    'op_id'           => $op['id'],
                    'producto_id'     => $op['producto_id'],
                    'producto_nombre' => isset($prod['nombre']) ? $prod['nombre'] : ('Prod. ' . $op['producto_id']),
                    'kgprod'          => $op['kgprod'],
                    'cantprod'        => $op['cantprod'],
                    'etapas'          => $op['etapas'],
                    'etapas_con_lote' => $op['etapas_con_lote'],
                    'etapas_en_curso' => $op['etapas_en_curso'],
                    'etapas_det'      => $this->etapasDeOp($op['id']),
                ];
            }
        }
        return $cadenas;
    }

    /**
     * Estado de una OT: mismo papel que estadoNotaVenta() pero entrando por la
     * OT. Hasta ahora el aviso solo se calculaba para la nota de venta, asi que
     * buscar por OT u OP sin lotes devolvia "Sin resultados" sin ninguna pista.
     */
    private function estadoOt($ot_id)
    {
        $ot = DB::selectOne("
            SELECT ot.id, ot.aprobstatus,
                   (SELECT COUNT(*) FROM otanul WHERE otanul.ot_id = ot.id AND ISNULL(otanul.deleted_at)) AS anulada,
                   (SELECT otnv.notaventa_id FROM otnotaventa otnv
                     WHERE otnv.ot_id = ot.id AND ISNULL(otnv.deleted_at) LIMIT 1)                         AS notaventa_id
            FROM   ot WHERE ot.id = ? AND ISNULL(ot.deleted_at)
        ", [$ot_id]);

        if (!$ot) {
            return ['existe' => false, 'ot_id' => (int) $ot_id, 'ops_det' => []];
        }

        $st = (int) $ot->aprobstatus;
        return [
            'existe'       => true,
            'ot_id'        => (int) $ot->id,
            'notaventa_id' => $ot->notaventa_id ? (int) $ot->notaventa_id : null,
            'aprobada'     => ($st === 2),
            'rechazada'    => ($st === 3),
            'anulada'      => ((int) $ot->anulada > 0),
            'ops_det'      => $this->opsDeOt($ot->id),
        ];
    }

    /**
     * Estado de una OP: a que OT y nota de venta pertenece y cuanto lleva
     * producido. Misma razon que estadoOt().
     */
    private function estadoOp($op_id)
    {
        $op = DB::selectOne("
            SELECT op.id, od.ot_id,
                   (SELECT otnv.notaventa_id FROM otnotaventa otnv
                     WHERE otnv.ot_id = od.ot_id AND ISNULL(otnv.deleted_at) LIMIT 1) AS notaventa_id
            FROM   op
            INNER  JOIN otdet od ON od.id = op.otdet_id AND ISNULL(od.deleted_at)
            WHERE  op.id = ? AND ISNULL(op.deleted_at)
        ", [$op_id]);

        if (!$op) {
            return ['existe' => false, 'op_id' => (int) $op_id];
        }

        /* Se reutiliza opsDeOt() y se queda con la OP pedida: asi el calculo del
           avance vive en un solo sitio. */
        $det = null;
        foreach ($this->opsDeOt($op->ot_id) as $o) {
            if ($o['id'] == $op->id) { $det = $o; break; }
        }

        return [
            'existe'       => true,
            'op_id'        => (int) $op->id,
            'ot_id'        => (int) $op->ot_id,
            'notaventa_id' => $op->notaventa_id ? (int) $op->notaventa_id : null,
            'detalle'      => $det,
        ];
    }

    /**
     * Nota de Venta → notaventadetalle → despachosoldet →
     * despachosoldet_opdetregprod → opdetregprod_id.
     *
     * Devuelve los lotes de TODOS los items de la NV que ya fueron asignados a
     * alguna solicitud de despacho. Se suman ademas los lotes producidos para
     * esa NV que aun no se despachan (via otnotaventa → ot → otdet → op), para
     * que la busqueda por NV muestre la trazabilidad completa aunque el despacho
     * todavia no exista.
     */
    private function lotesDesdeNotaVenta($notaventa_id)
    {
        // 1) Lotes ya comprometidos en solicitudes de despacho de esta NV
        $despachados = DB::select("
            SELECT DISTINCT dsop.opdetregprod_id
            FROM   despachosol ds
            INNER  JOIN despachosoldet dsd ON dsd.despachosol_id = ds.id
            INNER  JOIN despachosoldet_opdetregprod dsop ON dsop.despachosoldet_id = dsd.id
            WHERE  ds.notaventa_id = ?
              AND  ISNULL(ds.deleted_at)
              AND  ISNULL(dsd.deleted_at)
              AND  dsop.opdetregprod_id IS NOT NULL
        ", [$notaventa_id]);

        // 2) Lotes producidos para esta NV (aunque no esten despachados aun)
        $producidos = DB::select("
            SELECT DISTINCT odrp.id
            FROM   otnotaventa otnv
            INNER  JOIN otdet od   ON od.ot_id = otnv.ot_id AND ISNULL(od.deleted_at)
            INNER  JOIN op         ON op.otdet_id = od.id   AND ISNULL(op.deleted_at)
            INNER  JOIN opdet      ON opdet.op_id = op.id   AND ISNULL(opdet.deleted_at)
            INNER  JOIN opdetregprod odrp ON odrp.opdet_id = opdet.id
                                          AND odrp.es_muestra = 0
                                          AND ISNULL(odrp.deleted_at)
            WHERE  otnv.notaventa_id = ?
              AND  ISNULL(otnv.deleted_at)
        ", [$notaventa_id]);

        $ids = array_map(function ($r) { return (int) $r->opdetregprod_id; }, $despachados);
        foreach ($producidos as $r) {
            $ids[] = (int) $r->id;
        }
        return array_values(array_unique($ids));
    }

    /**
     * Orden de Trabajo → otdet → op → opdet → opdetregprod.
     *
     * Es la entrada natural para las OT que no vienen de una nota de venta
     * (produccion para stock): ahi la OT es el origen de todo el proceso, y por
     * NV no se las puede encontrar.
     *
     * Trae los lotes de todas las etapas; de ellos la busqueda se queda despues
     * con los raiz y despliega la ramificacion hacia abajo (ver soloRaices).
     */
    private function lotesDesdeOt($ot_id)
    {
        $rows = DB::select("
            SELECT DISTINCT odrp.id
            FROM   otdet od
            INNER  JOIN op         ON op.otdet_id = od.id   AND ISNULL(op.deleted_at)
            INNER  JOIN opdet      ON opdet.op_id = op.id   AND ISNULL(opdet.deleted_at)
            INNER  JOIN opdetregprod odrp ON odrp.opdet_id = opdet.id
                                          AND odrp.es_muestra = 0
                                          AND ISNULL(odrp.deleted_at)
            WHERE  od.ot_id = ?
              AND  ISNULL(od.deleted_at)
        ", [intval($ot_id)]);

        return array_map(function ($r) { return (int) $r->id; }, $rows);
    }

    /**
     * Orden de Produccion → opdet → opdetregprod.
     * Mas acotado que la OT: una OT puede tener varias OP.
     */
    private function lotesDesdeOp($op_id)
    {
        $rows = DB::select("
            SELECT DISTINCT odrp.id
            FROM   opdet
            INNER  JOIN opdetregprod odrp ON odrp.opdet_id = opdet.id
                                          AND odrp.es_muestra = 0
                                          AND ISNULL(odrp.deleted_at)
            WHERE  opdet.op_id = ?
              AND  ISNULL(opdet.deleted_at)
        ", [intval($op_id)]);

        return array_map(function ($r) { return (int) $r->id; }, $rows);
    }

    /**
     * Guía (dte.id) → despachoord → despachoorddet → despachosoldet →
     * despachosoldet_opdetregprod → opdetregprod_id (lotes finales despachados
     * en esa guía, uno o más por cada ítem/producto).
     */
    private function lotesDesdeGuiaId($guia_dte_id)
    {
        $rows = DB::select("
            SELECT DISTINCT dsop.opdetregprod_id
            FROM   dteguiadesp dtg
            INNER  JOIN despachoorddet dod ON dod.despachoord_id = dtg.despachoord_id
            INNER  JOIN despachosoldet dsd ON dsd.id = dod.despachosoldet_id
            INNER  JOIN despachosoldet_opdetregprod dsop ON dsop.despachosoldet_id = dsd.id
            WHERE  dtg.dte_id = ?
              AND  ISNULL(dod.deleted_at)
              AND  ISNULL(dsd.deleted_at)
              AND  dsop.opdetregprod_id IS NOT NULL
        ", [$guia_dte_id]);
        return array_map(function ($r) { return (int) $r->opdetregprod_id; }, $rows);
    }

    /**
     * Factura (dte.id) → dtedte (guías vinculadas) → lotesDesdeGuiaId de cada una.
     * Una factura puede tener más de una guía asociada.
     */
    private function lotesDesdeFacturaId($factura_dte_id)
    {
        $guias = DB::select("
            SELECT dter_id FROM dtedte WHERE dte_id = ? AND ISNULL(deleted_at)
        ", [$factura_dte_id]);

        $ids = [];
        foreach ($guias as $g) {
            $ids = array_merge($ids, $this->lotesDesdeGuiaId($g->dter_id));
        }
        return array_values(array_unique($ids));
    }

    /**
     * Arma el item completo para un lote: contexto (NV/OT/OP/producto/etapa),
     * cadena hacia atrás (origenes, recursiva) y cadena hacia adelante (despacho,
     * vacía si el lote aún no fue despachado — no necesariamente es un error,
     * puede ser un lote de etapa intermedia).
     */
    private function armarItem($opdetregprod_id)
    {
        $lote = OpDetRegProd::find($opdetregprod_id);
        if (!$lote || !$lote->opdet) return null;

        $opdet = $lote->opdet;
        $op    = $opdet->op;
        $otdet = $op->otdet;
        $ot    = $otdet->ot;

        $notaventa_id = null;
        if ($otdet->otdetnvdet && $otdet->otdetnvdet->notaventadetalle) {
            $notaventa_id = $otdet->otdetnvdet->notaventadetalle->notaventa_id;
        }

        $productoData = Producto::atributosProducto($lote->producto_id);

        return [
            'lote_id'         => $lote->id,
            /* Codigo OT-OP-Lote, armado por el modelo: el front no tiene
               que saber como se forma. */
            'lote_codigo'         => $lote->codigo,
            'producto_id'     => $lote->producto_id,
            'producto_nombre' => $productoData['nombre'] ?? ('Prod. ' . $lote->producto_id),
            'kgprod'          => $lote->kgprod,
            'cantprod'        => $lote->cantprod,
            'etapa_nombre'    => optional(optional($opdet->areaproduccionsucetapaprod)->etapaprod)->nombre,
            'aprobfechahora'  => $lote->aprobfechahora,
            'notaventa_id'    => $notaventa_id,
            'ot_id'           => $ot->id,
            // Estado de la OT, para mostrarlo junto a su chip en la cadena.
            // aprobstatus segun OtAprobarController: 2 = aprobada, 3 = rechazada;
            // cualquier otro valor es una OT que aun no se reviso.
            'ot_aprobada'     => ((int) $ot->aprobstatus === 2),
            'ot_rechazada'    => ((int) $ot->aprobstatus === 3),
            'ot_anulada'      => DB::table('otanul')->where('ot_id', $ot->id)->whereNull('deleted_at')->exists(),
            'op_id'           => $op->id,
            'origenes'        => TrazabilidadLoteService::origenesLote($lote->id),
            'destinos'        => TrazabilidadLoteService::destinosLote($lote->id),
            'despacho'        => TrazabilidadLoteService::trazaDespacho($lote->id),
        ];
    }
}
