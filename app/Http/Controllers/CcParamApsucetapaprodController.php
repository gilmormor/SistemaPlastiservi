<?php

namespace App\Http\Controllers;

use App\Models\CcParam;
use App\Models\CcParamApsucetapaprod;
use App\Models\AreaProduccionSucEtapaProd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CcParamApsucetapaprodController extends Controller
{
    /* El mismo trait que el resto de CC: una sola definicion de "las sucursales
       del usuario", y devuelve [0] en vez de una lista vacia. */
    use \App\Http\Controllers\Traits\SucursalesUsuario;

    public function __construct()
    {
        /* El grupo ['middleware' => ['auth']] de routes/web.php esta comentado,
           asi que estas cinco rutas quedan sin el. Hoy no se cuela nadie porque
           can() va primero y sin sesion no hay rol, pero eso depende del orden
           de las lineas: si algun dia la guarda de sucursal quedara antes,
           sucursalesDelUsuario() haria Usuario::findOrFail(null). Mejor exigir
           la sesion aqui y no depender de ese orden. */
        $this->middleware('auth');
    }

    /**
     * El motivo por el que no se puede tocar esta etapa, o null si se puede.
     *
     * La sucursal no esta en la etapa: cuelga de
     * areaproduccionsucetapaprod.areaproduccionsuc_id -> areaproduccionsuc.sucursal_id.
     * Los cinco metodos entran por el id y solo comprobaban el permiso, asi
     * que quien administra los parametros de CC de una sucursal podia configurar
     * los de otra con solo cambiar el numero. Son parametros contra los que CC
     * mide la produccion: cambiarlos cambia que lotes se aprueban.
     *
     * Ojo: areaproduccionsucetapaprod NO tiene deleted_at (comprobado con
     * DESCRIBE), por eso aqui no se filtra por esa columna.
     */
    private function motivoEtapa($apsucetapaprod_id)
    {
        $aux_suc = DB::table('areaproduccionsucetapaprod as apse')
            ->join('areaproduccionsuc as aps', 'aps.id', '=', 'apse.areaproduccionsuc_id')
            ->where('apse.id', $apsucetapaprod_id)
            ->whereNull('aps.deleted_at')
            ->value('aps.sucursal_id');

        if ($aux_suc === null) {
            return 'No se encontro la etapa indicada.';
        }
        if (!in_array((int) $aux_suc, $this->sucursalesDelUsuario(), true)) {
            return 'Esta etapa no pertenece a sus sucursales.';
        }
        return null;
    }

    /**
     * Igual, pero entrando por el id del parametro ya configurado.
     */
    private function motivoParametro($id)
    {
        $aux_etapa = CcParamApsucetapaprod::withTrashed()->where('id', $id)->value('apsucetapaprod_id');
        if ($aux_etapa === null) {
            return null;   // no existe: que lo resuelva el findOrFail del metodo
        }
        return $this->motivoEtapa($aux_etapa);
    }

    /**
     * Lista los parámetros CC configurados para una etapa (apsucetapaprod_id).
     * Devuelve JSON para el modal AJAX.
     */
    public function listar($apsucetapaprod_id)
    {
        /* can(..., false): la forma con redirect no corta cuando la peticion
           no es ajax, y eso lo decide el cliente con el header X-Requested-With. */
        if (can('listar-param-cc-por-etapa', false) !== true) {
            return response()->json(['params' => [], 'mensaje' => 'No tiene permiso para ver los parametros.']);
        }
        $aux_motivo = $this->motivoEtapa($apsucetapaprod_id);
        if ($aux_motivo !== null) {
            return response()->json(['params' => [], 'mensaje' => $aux_motivo]);
        }
        $params = DB::select("
            SELECT
                cap.id,
                cap.ccparam_id,
                cp.etiqueta,
                cp.nombre,
                cp.tipo,
                cp.unidad,
                cp.decimales,
                cap.valor_min,
                cap.valor_max,
                cap.at_campo,
                cap.requerido,
                cap.orden
            FROM   ccparam_apsucetapaprod cap
            INNER  JOIN ccparam cp ON cp.id = cap.ccparam_id
            WHERE  cap.apsucetapaprod_id = ?
              AND  ISNULL(cap.deleted_at)
              AND  ISNULL(cp.deleted_at)
            ORDER  BY cap.orden ASC, cap.id ASC
        ", [$apsucetapaprod_id]);

        return response()->json(['params' => $params]);
    }

    /**
     * Crea un nuevo parámetro CC para una etapa.
     */
    public function guardar(Request $request)
    {
        /* can(..., false): ver motivoEtapa(). Este metodo escribe. */
        if (can('guardar-param-cc-por-etapa', false) !== true) {
            return response()->json(['id' => 0, 'mensaje' => 'No tiene permiso para esta accion.', 'tipo_alert' => 'error']);
        }

        $request->validate([
            'apsucetapaprod_id' => 'required|integer|exists:areaproduccionsucetapaprod,id',
            'ccparam_id'        => 'required|integer|exists:ccparam,id',
            'orden'             => 'required|integer|min:0',
            'requerido'         => 'required|boolean',
            'valor_min'         => 'nullable|numeric',
            'valor_max'         => 'nullable|numeric',
            'at_campo'          => 'nullable|in:at_espesor,at_ancho,at_largo,at_fuelle',
        ]);

        /* La sucursal de la etapa, antes de crear nada: el exists de la
           validacion da por buena cualquier etapa, venga de donde venga. */
        $aux_motivo = $this->motivoEtapa($request->apsucetapaprod_id);
        if ($aux_motivo !== null) {
            return response()->json(['id' => 0, 'mensaje' => $aux_motivo, 'tipo_alert' => 'error']);
        }

        // Evitar duplicado: mismo parámetro en la misma etapa
        $existe = CcParamApsucetapaprod::where('apsucetapaprod_id', $request->apsucetapaprod_id)
            ->where('ccparam_id', $request->ccparam_id)
            ->whereNull('deleted_at')
            ->first();

        if ($existe) {
            return response()->json([
                'id'         => 0,
                'mensaje'    => 'Este parámetro ya está configurado para esta etapa.',
                'tipo_alert' => 'error'
            ]);
        }

        $cap = CcParamApsucetapaprod::create([
            'apsucetapaprod_id' => $request->apsucetapaprod_id,
            'ccparam_id'        => $request->ccparam_id,
            'valor_min'         => $request->valor_min,
            'valor_max'         => $request->valor_max,
            // Cuando el rango sale del acuerdo tecnico, el min/max fijo no se usa.
            'at_campo'          => $request->at_campo ?: null,
            'requerido'         => $request->requerido,
            'orden'             => $request->orden,
        ]);

        return response()->json([
            'id'         => $cap->id,
            'mensaje'    => 'Parámetro CC guardado con éxito.',
            'tipo_alert' => 'success'
        ]);
    }

    /**
     * Actualiza un parámetro CC de etapa.
     */
    public function actualizar(Request $request, $id)
    {
        /* can(..., false): ver motivoEtapa(). Este metodo escribe. */
        if (can('actualizar-param-cc-por-etapa', false) !== true) {
            return response()->json(['id' => 0, 'mensaje' => 'No tiene permiso para esta accion.', 'tipo_alert' => 'error']);
        }
        $aux_motivo = $this->motivoParametro($id);
        if ($aux_motivo !== null) {
            return response()->json(['id' => 0, 'mensaje' => $aux_motivo, 'tipo_alert' => 'error']);
        }

        $request->validate([
            'valor_min' => 'nullable|numeric',
            'valor_max' => 'nullable|numeric',
            'at_campo'  => 'nullable|in:at_espesor,at_ancho,at_largo,at_fuelle',
            'requerido' => 'required|boolean',
            'orden'     => 'required|integer|min:0',
        ]);

        $cap = CcParamApsucetapaprod::findOrFail($id);
        $cap->update([
            'valor_min' => $request->valor_min,
            'valor_max' => $request->valor_max,
            'at_campo'  => $request->at_campo ?: null,
            'requerido' => $request->requerido,
            'orden'     => $request->orden,
        ]);

        return response()->json([
            'id'         => $cap->id,
            'mensaje'    => 'Parámetro CC actualizado con éxito.',
            'tipo_alert' => 'success'
        ]);
    }

    /**
     * Elimina (soft delete) un parámetro CC de etapa.
     */
    public function eliminar(Request $request, $id)
    {
        if (can('eliminar-param-cc-por-etapa', false)) {
            /* La sucursal de la etapa a la que pertenece el parametro. */
            $aux_motivo = $this->motivoParametro($id);
            if ($aux_motivo !== null) {
                /* 'ne' es lo que el JS traduce a "No tiene permisos", que aqui
                   seria falso: el permiso lo tiene, la etapa no es suya. Se
                   manda tambien el motivo para que lo muestre tal cual. */
                return response()->json(['mensaje' => 'ne', 'motivo' => $aux_motivo]);
            }
            if ($request->ajax()) {
                $cap = CcParamApsucetapaprod::findOrFail($id);
                if (CcParamApsucetapaprod::destroy($id)) {
                    $cap = CcParamApsucetapaprod::withTrashed()->findOrFail($id);
                    $cap->usuariodel_id = auth()->id();
                    $cap->save();
                    return response()->json(['mensaje' => 'ok']);
                }
                return response()->json(['mensaje' => 'ng']);
            }
            abort(404);
        }
        return response()->json(['mensaje' => 'ne']);
    }

    /**
     * Devuelve el listado de parámetros CC disponibles (no asignados aún a la etapa).
     * Usado para el select del modal.
     */
    public function listarDisponibles($apsucetapaprod_id)
    {
        /* can(..., false): la forma con redirect no corta cuando la peticion
           no es ajax, y eso lo decide el cliente con el header X-Requested-With. */
        if (can('listar-param-cc-por-etapa', false) !== true) {
            return response()->json(['params' => [], 'mensaje' => 'No tiene permiso para ver los parametros.']);
        }
        $aux_motivo = $this->motivoEtapa($apsucetapaprod_id);
        if ($aux_motivo !== null) {
            return response()->json(['params' => [], 'mensaje' => $aux_motivo]);
        }
        $params = DB::select("
            SELECT cp.id, cp.etiqueta, cp.nombre, cp.tipo, cp.unidad
            FROM   ccparam cp
            WHERE  ISNULL(cp.deleted_at)
            ORDER  BY cp.orden ASC, cp.etiqueta ASC
        ");
        return response()->json(['params' => $params]);
    }
}
