<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Seguridad\Usuario;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use App\Models\CcValidacion;
use Illuminate\Support\Facades\DB;

class ReportCcLoteController extends Controller
{
    /* El mismo trait que las pantallas de CC: una sola definicion de "las
       sucursales del usuario", y devuelve [0] en vez de una lista vacia. */
    use \App\Http\Controllers\Traits\SucursalesUsuario;

    /**
     * Accesos que dan derecho a consultar un lote.
     *
     * consultar() no puede exigir 'reporte-cc-por-lote' a secas: la consumen
     * DOS pantallas, el reporte y el modal de la solicitud de despacho. Medido
     * en la base local: 14 usuarios manejan solicitudes de despacho y solo 5
     * tienen el permiso del reporte, asi que exigirlo dejaria a 12 sin el modal.
     * Por eso vale cualquiera de los dos accesos, pero alguno hace falta: antes
     * bastaba con tener sesion.
     */
    private function puedeConsultarLote()
    {
        foreach (['reporte-cc-por-lote', 'crear-solicitud-despacho',
                  'editar-solicitud-despacho', 'listar-solicitud-despacho'] as $aux_slug) {
            if (can($aux_slug, false) === true) {
                return true;
            }
        }
        return false;
    }

    public function index()
    {
        /* can(..., false): devuelve una vista, asi que la forma con redirect no
           cortaba y la pantalla se renderizaba detras del 302. */
        if (can('reporte-cc-por-lote', false) !== true) {
            return redirect()->route('inicio')
                ->with('mensaje', 'No tiene permiso para el reporte de CC por lote.');
        }
        return view('reportcclote.index');
    }

    // Endpoint usado tanto por el modal AJAX de despachosol como por la página standalone.
    // Pide uno de los accesos de puedeConsultarLote(), no solo tener sesion: la
    // respuesta trae producto, OT, OP y toda la cadena de CC del lote, y el id
    // viaja en la URL, asi que antes se recorria cambiando el numero.
    public function consultar(Request $request)
    {
        if (!$this->puedeConsultarLote()) {
            return response('<div class="alert alert-danger">No tiene permiso para consultar lotes.</div>', 403);
        }

        $aux_tecleado = $request->input('tecleado') == 1;
        list($aux_lote, $aux_errLote) = \App\Models\OpDetRegProd::porTexto($request->opdetregprod_id, $aux_tecleado);
        if (!$aux_lote) {
            return response('<div class="alert alert-warning">' . e($aux_errLote) . '</div>', 422);
        }
        $loteId = $aux_lote->id;

        $data = $this->obtenerDatos($loteId);

        if (isset($data['error'])) {
            return response('<div class="alert alert-danger">' . e($data['error']) . '</div>',
                            isset($data['http']) ? $data['http'] : 404);
        }

        return view('reportcclote.detalle', $data);
    }

    public function exportPdf(Request $request)
    {
        /* can(..., false) y no can(): la forma con redirect no detiene la
           ejecucion en una peticion que no es ajax, y esta devuelve un PDF.
           Comprobado: con la forma anterior el PDF se generaba igual detras del
           302 y el navegador se quedaba con el documento. */
        if (can('reporte-cc-por-lote', false) !== true) {
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream('sinacceso.pdf');
        }
        $loteId = \App\Models\OpDetRegProd::idDeTexto($request->opdetregprod_id);
        if (!$loteId) {
            abort(422, 'ID de lote requerido.');
        }

        $data    = $this->obtenerDatos($loteId);
        if (isset($data['error'])) {
            /* Esta respuesta se carga en el iframe del visor de PDF, donde la
               pagina de error de Laravel sale descuadrada. Para el caso de
               sucursal se devuelve el mismo PDF de aviso que usa el PDF de la
               muestra CC, para no tener dos formas de decir lo mismo. */
            if (isset($data['http']) && $data['http'] == 403) {
                $pdf = PDF::loadView('generales.pdfmensajesinsucursal');
                return $pdf->stream('mensajesinsucursal.pdf');
            }
            abort(404, $data['error']);
        }

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());

        if (env('APP_DEBUG') && request()->has('html')) {
            return view('reportcclote.listado', array_merge($data, compact('empresa', 'usuario')));
        }

        $pdf = PDF::loadView('reportcclote.listado', array_merge($data, compact('empresa', 'usuario')))
                  ->setPaper('a4', 'portrait');
        return $pdf->stream('CC_Lote_' . $loteId . '.pdf');
    }

    private function obtenerDatos(int $loteId): array
    {
        // Datos del lote ingresado
        $lote = DB::selectOne("
            SELECT
                odrp.id, odrp.opdet_id, odrp.producto_id, odrp.sucursal_id, odrp.etapaprod_id,
                prod.nombre      AS producto_nombre,
                prod.codintprod  AS producto_codigo,
                op.id            AS op_id,
                ot.id            AS ot_id
            FROM opdetregprod odrp
            INNER JOIN producto prod ON prod.id  = odrp.producto_id
            INNER JOIN opdet         ON opdet.id = odrp.opdet_id
            INNER JOIN op            ON op.id    = opdet.op_id
            INNER JOIN otdet         ON otdet.id = op.otdet_id
            INNER JOIN ot            ON ot.id    = otdet.ot_id
            WHERE odrp.id = ?
        ", [$loteId]);

        if (!$lote) {
            return ['error' => "No se encontró el lote #$loteId."];
        }

        /* La sucursal se comprueba aqui y no en cada entrada: obtenerDatos() es
           el unico punto por el que pasan consultar() y exportPdf(), asi que no
           hay forma de anadir una entrada nueva y olvidarse del filtro. */
        if (!in_array((int) $lote->sucursal_id, $this->sucursalesDelUsuario(), true)) {
            return ['error' => 'Este lote no pertenece a sus sucursales.', 'http' => 403];
        }

        // BFS bidireccional centralizado en CcValidacion::bfsLotesCadena()
        $todosLoteIds = CcValidacion::bfsLotesCadena($loteId);

        // Etapas configuradas para este producto y sucursal (vía acuerdo técnico)
        $etapasConfig = DB::select("
            SELECT
                apse.id             AS apsucetapaprod_id,
                apse.etapaprod_id,
                ep.nombre           AS etapaprod_nombre,
                apse.orden,
                apse.requiere_cc
            FROM acuerdotecnicoapsucetapaprod atap
            INNER JOIN acuerdotecnico            at2  ON at2.id   = atap.acuerdotecnico_id
            INNER JOIN areaproduccionsucetapaprod apse ON apse.id  = atap.apsucetapaprod_id
            INNER JOIN areaproduccionsuc          apsu ON apsu.id  = apse.areaproduccionsuc_id
            INNER JOIN etapaprod                  ep   ON ep.id    = apse.etapaprod_id
            WHERE at2.producto_id = ?
              AND apsu.sucursal_id = ?
            ORDER BY apse.orden
        ", [$lote->producto_id, $lote->sucursal_id]);

        // Lotes reales encontrados por BFS
        $ph          = implode(',', $todosLoteIds);
        $lotesReales = DB::select("
            SELECT
                odrp.id,
                odrp.etapaprod_id,
                odrp.cantprod,
                odrp.kgprod,
                odrp.aprobstatus,
                odrp.created_at,
                oper.nombre AS operario_nombre,
                maq.nombre  AS maquina_nombre,
                um.nombre   AS unidadmedida_nombre,
                /* Si la etapa del lote emite tarja de pallet. Sale de la
                   configuracion de la etapa por area, no del nombre de la
                   etapa: ver areaproduccionsucetapaprod.imprime_tarja. */
                COALESCE(apsuc.imprime_tarja, 0) AS imprime_tarja
            FROM opdetregprod odrp
            LEFT JOIN opdet        od   ON od.id    = odrp.opdet_id
            LEFT JOIN areaproduccionsucetapaprod apsuc ON apsuc.id = od.apsucetapaprod_id
            LEFT JOIN operario     oper ON oper.id  = odrp.operario_id
            LEFT JOIN unidadmedida um   ON um.id    = odrp.unidadmedidasal_id
            LEFT JOIN opdetmaquina odm  ON odm.opdet_id = odrp.opdet_id
            LEFT JOIN maquina      maq  ON maq.id   = odm.maquina_id
            WHERE odrp.id IN ($ph)
              AND odrp.deleted_at IS NULL
            ORDER BY odrp.etapaprod_id, odrp.id
        ");

        // Muestras CC de todos los lotes reales
        $ccPorLote = [];
        if (!empty($lotesReales)) {
            $loteIds = array_column($lotesReales, 'id');
            $ph      = implode(',', $loteIds);
            $ccRows  = DB::select("
                SELECT
                    ccm.opdetregprod_id,
                    ccm.id,
                    ccm.fechahora,
                    ccm.status,
                    ccm.sta_env,
                    ccm.observacion,
                    usuarioreg.nombre AS usuario_nombre,
                    IF(anul.id IS NOT NULL, 1, 0) AS anulado,
                    IF(desb.id IS NOT NULL, 1, 0) AS desbloqueado
                FROM ccregistmuestra ccm
                LEFT JOIN usuario                     usuarioreg ON usuarioreg.id = ccm.usuario_id
                LEFT JOIN ccregistmuestraanul         anul       ON anul.ccregistmuestra_id = ccm.id
                LEFT JOIN ccregistmuestra_desbloqueo  desb       ON desb.ccregistmuestra_id = ccm.id
                WHERE ccm.opdetregprod_id IN ($ph)
                  AND ccm.deleted_at IS NULL
                ORDER BY ccm.id
            ");
            foreach ($ccRows as $ccRow) {
                $ccPorLote[$ccRow->opdetregprod_id][] = $ccRow;
            }
        }

        // Agrupar lotes reales por etapa
        $lotesPorEtapa = [];
        foreach ($lotesReales as $lr) {
            $lotesPorEtapa[$lr->etapaprod_id][] = $lr;
        }

        // Construir filas: etapas configuradas + lotes reales + muestras CC
        $filas         = [];
        $sinAcuerdo    = empty($etapasConfig);

        if ($sinAcuerdo) {
            // Producto sin acuerdo técnico: mostrar solo los lotes reales existentes
            foreach ($lotesReales as $lr) {
                $etapaYaAgregada = false;
                foreach ($filas as &$f) {
                    if ($f['etapaprod_id'] == $lr->etapaprod_id) {
                        $f['lotes'][] = $this->buildLoteRow($lr, $ccPorLote, $loteId, false);
                        $etapaYaAgregada = true;
                        break;
                    }
                }
                unset($f);
                if (!$etapaYaAgregada) {
                    $filas[] = [
                        'etapaprod_id'     => $lr->etapaprod_id,
                        'etapaprod_nombre' => '—',
                        'orden'            => 0,
                        'requiere_cc'      => 0,
                        'lotes'            => [$this->buildLoteRow($lr, $ccPorLote, $loteId, false)],
                        'sin_registro'     => false,
                    ];
                }
            }
        } else {
            foreach ($etapasConfig as $etapa) {
                $lotesEtapa  = $lotesPorEtapa[$etapa->etapaprod_id] ?? [];
                $fila = [
                    'etapaprod_id'     => $etapa->etapaprod_id,
                    'etapaprod_nombre' => $etapa->etapaprod_nombre,
                    'orden'            => $etapa->orden,
                    'requiere_cc'      => $etapa->requiere_cc,
                    'lotes'            => [],
                    'sin_registro'     => empty($lotesEtapa),
                ];
                foreach ($lotesEtapa as $lr) {
                    $fila['lotes'][] = $this->buildLoteRow($lr, $ccPorLote, $loteId, (bool)$etapa->requiere_cc);
                }
                $filas[] = $fila;
            }
        }

        return compact('lote', 'filas', 'loteId', 'sinAcuerdo');
    }

    private function buildLoteRow($lr, array $ccPorLote, int $loteId, bool $requiereCc): array
    {
        $muestras          = $ccPorLote[$lr->id] ?? [];
        $tieneValida       = false;
        $tieneRechazado    = false;
        $tieneDesbloqueado = false;
        foreach ($muestras as $m) {
            if ($m->anulado) continue;
            // status: 1=aprobado, 2=aprobado c/obs, 5=sin parámetros (auto-aprobado)
            if (in_array($m->status, [1, 2, 5]) && $m->sta_env == 2) $tieneValida = true;
            if ($m->status == 3) {
                // Un rechazo desbloqueado no es un rechazo a efectos del despacho:
                // la consulta ya traía el campo pero no se estaba usando, y el modal
                // mostraba "Rechazado CC" aunque el lote tuviera su desbloqueo.
                // Mismo criterio que CcValidacion::verificarCadenaDespacho().
                if ($m->desbloqueado) $tieneDesbloqueado = true;
                else                  $tieneRechazado    = true;
            }
        }

        if (!$requiereCc)            $ccStatus = 'no_requiere';
        elseif ($tieneRechazado)     $ccStatus = 'rechazado';
        elseif ($tieneDesbloqueado)  $ccStatus = 'desbloqueado';
        elseif ($tieneValida)        $ccStatus = 'ok';
        elseif (!empty($muestras))   $ccStatus = 'pendiente_sup';
        else                         $ccStatus = 'sin_muestra';

        return [
            'id'                  => $lr->id,
            'cantprod'            => $lr->cantprod,
            'kgprod'              => $lr->kgprod,
            'aprobstatus'         => $lr->aprobstatus,
            'created_at'          => $lr->created_at,
            'operario'            => $lr->operario_nombre,
            'maquina'             => $lr->maquina_nombre,
            'unidadmedida'        => $lr->unidadmedida_nombre,
            'muestras'            => $muestras,
            'cc_status'           => $ccStatus,
            'es_lote_consultado'  => ($lr->id == $loteId),
            /* Decide si la fila muestra el icono de tarja junto al de etiqueta.
               Exige tambien el permiso: quien ve este reporte no siempre puede
               ver la tarja, y dibujarle el icono para decirle que no al
               pulsarlo es el mismo criterio que sigue el boton de la etiqueta. */
            'imprime_tarja'       => (($lr->imprime_tarja ?? 0) && can('ver-tarja-de-pallet', false) === true) ? 1 : 0,
        ];
    }
}
