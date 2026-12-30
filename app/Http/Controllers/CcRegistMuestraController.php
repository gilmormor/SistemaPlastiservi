<?php

namespace App\Http\Controllers;

use App\Models\CcParamApsucetapaprod;
use App\Models\CcRegistMuestra;
use App\Models\CcRegistMuestraAnul;
use App\Models\CcRegistMuestraDet;
use App\Models\CcRegistMuestraDesbloqueo;
use App\Models\CcTolerancia;
use App\Models\Empresa;
use App\Models\MateriaPrima;
use App\Models\EtapaProd;
use App\Models\OpDetRegProd;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CcRegistMuestraController extends Controller
{
    use \App\Http\Controllers\Traits\SucursalesUsuario;

    /**
     * ¿El lote de esta muestra es de una sucursal del usuario?
     *
     * Las muestras no guardan sucursal propia: cuelga del lote, en
     * opdetregprod.sucursal_id, que es el campo con el que los dos listados de
     * esta pantalla ya llaman a condicionSucursal(). Se usa el mismo para que
     * lo que se ve en el listado sea exactamente lo que se puede abrir.
     */
    private function loteEsDeMisSucursales($opdetregprod_id)
    {
        return $this->motivoLote($opdetregprod_id) === null;
    }

    /**
     * El motivo por el que no se puede usar el lote, o null si se puede.
     * Separa "no existe" de "no es suyo": decirle a alguien que un lote no es de
     * su sucursal cuando en realidad no existe lo manda a buscar donde no es.
     */
    private function motivoLote($opdetregprod_id)
    {
        $aux_suc = OpDetRegProd::withTrashed()->where('id', $opdetregprod_id)->value('sucursal_id');
        if ($aux_suc === null) {
            return 'No se encontro el lote indicado.';
        }
        if (!in_array((int) $aux_suc, $this->sucursalesDelUsuario(), true)) {
            return 'Este lote no pertenece a sus sucursales.';
        }
        return null;
    }

    /**
     * La sucursal de una muestra que entra por su propio id.
     * findOrFail aparte del que haga el metodo: hay que resolver el lote antes
     * de cargar nada, y un id inexistente debe seguir dando 404, no un aviso.
     */
    private function muestraEsDeMisSucursales($id)
    {
        $aux_lote = CcRegistMuestra::withTrashed()->where('id', $id)->value('opdetregprod_id');
        if ($aux_lote === null) {
            return true;   // no existe: que siga y lo resuelva el findOrFail del metodo
        }
        return $this->loteEsDeMisSucursales($aux_lote);
    }

    /**
     * Aviso para los metodos que devuelven una vista (modales e iframes), donde
     * un redirect no se ve y un json saldria como texto crudo.
     */
    private function avisoSinAcceso($mensaje)
    {
        /* 403 y no 200: asi un log distingue el bloqueo de una pantalla normal.
           El contenido sigue siendo HTML porque estos metodos se ven dentro de
           un modal o un iframe, donde un json saldria como texto crudo. */
        return response(
            '<html><head><meta charset="utf-8"></head>'
            . '<body style="font-family:Arial,sans-serif;padding:16px;color:#9c2b21;">'
            . '<strong>' . e($mensaje) . '</strong>'
            . '</body></html>',
            403
        );
    }

    /**
     * Listado principal de muestras CC registradas.
     */
    public function index()
    {
        /* can(..., false): no se depende de request()->ajax(), que lo decide
           el cliente con el header X-Requested-With. */
        if (can('listar-muestras-cc', false) !== true) {
            return redirect()->route('inicio')
                ->with('mensaje', 'No tiene permiso para entrar en este modulo.');
        }
        return view('ccregistmuestra.index');
    }

    /**
     * DataTable AJAX del listado de muestras CC.
     */
    public function ccregistmuestrapage()
    {
        /* can(..., false): no se depende de request()->ajax(), que lo decide
           el cliente con el header X-Requested-With. */
        if (can('listar-muestras-cc', false) !== true) {
            return datatables([])->with(['error' => 'No tiene permiso para ver este listado.'])->toJson();
        }
        /* La sucursal se acota SIEMPRE a las del usuario: un filtro no es un
           permiso, y esta pantalla ni siquiera ofrece elegirla, asi que sin
           esto cualquiera veria los lotes de todas las sucursales. */
        list($aux_sqlSuc, $aux_paramsSuc) = $this->condicionSucursal('odrp.sucursal_id');
        $datas = DB::select("
            SELECT
                ccm.id,
                ccm.created_at,
                ccm.updated_at,
                ccm.fechahora,
                ccm.status,
                ccm.sta_env,
                ccm.sta_env_obs,
                ccm.observacion,
                odrp.id          AS opdetregprod_id,
                " . OpDetRegProd::sqlCodigo('ot.id', 'op.id', 'odrp.id') . " AS lote_codigo,
                odrp.kgprod,
                odrp.cantprod,
                um.nombre        AS unidadmedidasal_nombre,
                ep.nombre        AS etapaprod_nombre,
                prod.glosa       AS producto_nombre,
                op.id            AS op_id,
                ot.id            AS ot_id,
                CONCAT('OT ', ot.id, ' / OP ', op.id) AS op_ot,
                IF(anul.id IS NOT NULL, 1, 0)          AS anulado,
                anul.motivo                            AS motivo_anulacion,
                usuarioanul.nombre                     AS usuario_anulacion,
                anul.created_at                        AS fechahora_anulacion,
                IF(desb.id IS NOT NULL, 1, 0)          AS desbloqueado,
                desb.observacion                       AS desbloqueo_obs,
                usuariodesb.nombre                     AS desbloqueo_usuario,
                desb.created_at                        AS desbloqueo_fecha,
                usuarioreg.nombre        AS usuario_nombre,
                usuariolid.nombre        AS usuario_env_nombre,
                nv.id                    AS notaventa_id,
                odrp.producto_id,
                at.id                    AS acuerdotecnico_id,
                at.at_impresofoto
            FROM  ccregistmuestra ccm
            INNER JOIN opdetregprod   odrp  ON odrp.id  = ccm.opdetregprod_id
            INNER JOIN etapaprod      ep    ON ep.id    = odrp.etapaprod_id
            INNER JOIN producto       prod  ON prod.id  = odrp.producto_id
            INNER JOIN opdet                ON opdet.id = odrp.opdet_id
            INNER JOIN op                   ON op.id    = opdet.op_id
            INNER JOIN otdet                ON otdet.id = op.otdet_id
            INNER JOIN ot                   ON ot.id    = otdet.ot_id
            INNER JOIN usuario usuarioreg   ON usuarioreg.id = ccm.usuario_id
            LEFT  JOIN unidadmedida um      ON um.id    = odrp.unidadmedidasal_id
            LEFT  JOIN usuario usuariolid   ON usuariolid.id = ccm.usuariostaenv_id
            LEFT  JOIN otnotaventa otnv     ON otnv.ot_id = ot.id AND otnv.deleted_at IS NULL
            LEFT  JOIN notaventa   nv       ON nv.id = otnv.notaventa_id AND nv.deleted_at IS NULL
            LEFT  JOIN acuerdotecnico at    ON at.producto_id = odrp.producto_id
            LEFT  JOIN ccregistmuestraanul       anul        ON anul.ccregistmuestra_id = ccm.id
                                                           AND  anul.deleted_at IS NULL
            LEFT  JOIN usuario                   usuarioanul ON usuarioanul.id = anul.usuario_id
            LEFT  JOIN ccregistmuestra_desbloqueo desb        ON desb.ccregistmuestra_id = ccm.id
            LEFT  JOIN usuario                   usuariodesb ON usuariodesb.id = desb.usuario_id
            WHERE  ccm.deleted_at IS NULL
              AND  {$aux_sqlSuc}
              AND  ccm.sta_env IN (0, 3)
              AND  anul.id IS NULL
            ORDER  BY ccm.id DESC
        ", $aux_paramsSuc);
        return datatables()->collection(collect($datas))->toJson();
    }

    /**
     * Pantalla de búsqueda de registros opdetregprod para tomar una muestra CC.
     * Muestra tabla vacía hasta que el usuario consulte.
     */
    public function listaropdetregprod()
    {
        /* can(..., false): no se depende de request()->ajax(), que lo decide
           el cliente con el header X-Requested-With. */
        if (can('listar-muestras-cc', false) !== true) {
            return redirect()->route('inicio')
                ->with('mensaje', 'No tiene permiso para entrar en este modulo.');
        }
        // Solo las etapas medibles, igual que el listado: ofrecer en el filtro
        // una etapa que nunca va a devolver filas confunde.
        $etapaprods = EtapaProd::conParamsCc()->orderBy('nombre')->get();
        // Máquinas con su etapa (via maquinaetapaprod) para el dropdown de filtro
        $maquinas = DB::select("
            SELECT m.id, m.nombre, ep.nombre AS etapaprod_nombre
            FROM   maquina m
            LEFT   JOIN maquinaetapaprod mep ON mep.maquina_id = m.id
            LEFT   JOIN etapaprod ep          ON ep.id = mep.etapaprod_id
            WHERE  ISNULL(m.deleted_at)
            ORDER  BY ep.nombre, m.nombre
        ");
        return view('ccregistmuestra.listaropdetregprod', compact('etapaprods', 'maquinas'));
    }

    /**
     * Formulario para crear una nueva muestra CC a partir de un opdetregprod.
     */
    public function crear($opdetregprod_id)
    {
        /* can(..., false): responde una vista, asi que la forma con redirect no
           cortaba la ejecucion. */
        if (can('crear-muestra-cc', false) !== true) {
            return redirect()->route('listaropdetregprod_ccregistmuestra')
                ->with('mensaje', 'No tiene permiso para crear muestras.');
        }

        /* Aqui el id que llega es el del lote, no el de la muestra. */
        $aux_motivo = $this->motivoLote($opdetregprod_id);
        if ($aux_motivo !== null) {
            return redirect()->route('listaropdetregprod_ccregistmuestra')
                ->with('mensaje', $aux_motivo);
        }

        $reg = DB::select("
            SELECT
                odrp.id, odrp.kgprod, odrp.cantprod, odrp.kgscrap, odrp.created_at,
                odrp.producto_id,
                ep.nombre        AS etapaprod_nombre,
                prod.glosa       AS producto_nombre,
                -- glosa es el nombre comercial completo del producto (medidas, material,
                -- tipo de sello); nombre solo trae la familia, por ejemplo BOLSA. Está
                -- poblada en todo el catálogo, igual se deja respaldo a nombre en la vista.
                prod.glosa       AS producto_glosa,
                op.id            AS op_id,
                ot.id            AS ot_id,
                opdet.apsucetapaprod_id,
                um.nombre        AS unidadmedidasal_nombre,
                -- Cliente de la OT y acuerdo técnico del producto: permiten abrir el
                -- PDF del acuerdo desde el código de producto y mostrar a quién se le
                -- fabrica. Ambos LEFT JOIN: una OT libre puede no tener cliente, y un
                -- producto puede no tener acuerdo técnico.
                ot.cliente_id,
                cli.razonsocial  AS cliente_nombre,
                at.id            AS acuerdotecnico_id,
                -- Cliché: la imagen del arte impreso del producto. Control de Calidad
                -- la necesita al tomar la muestra para verificar que lo impreso en el
                -- material coincide con lo que declara el acuerdo técnico.
                at.at_impreso,
                at.at_impresofoto
            FROM  opdetregprod odrp
            INNER JOIN etapaprod  ep    ON ep.id   = odrp.etapaprod_id
            INNER JOIN producto   prod  ON prod.id = odrp.producto_id
            INNER JOIN opdet            ON opdet.id = odrp.opdet_id
            INNER JOIN op               ON op.id    = opdet.op_id
            INNER JOIN otdet            ON otdet.id = op.otdet_id
            INNER JOIN ot               ON ot.id    = otdet.ot_id
            LEFT  JOIN cliente cli      ON cli.id   = ot.cliente_id
            LEFT  JOIN acuerdotecnico at ON at.producto_id = odrp.producto_id
                                        AND ISNULL(at.deleted_at)
            LEFT  JOIN unidadmedida um  ON um.id    = odrp.unidadmedidasal_id
            WHERE odrp.id = ? AND odrp.aprobstatus = 2 AND ISNULL(odrp.deleted_at)
            LIMIT 1
        ", [$opdetregprod_id]);

        if (empty($reg)) {
            return redirect()->route('listaropdetregprod_ccregistmuestra')
                ->with('mensaje', 'Registro de producción no encontrado o no aprobado.');
        }
        $reg = $reg[0];

        // Parámetros CC configurados para la etapa
        $params = CcParamApsucetapaprod::where('apsucetapaprod_id', $reg->apsucetapaprod_id)
            ->whereNull('deleted_at')
            ->with('ccparam')
            ->orderBy('orden')
            ->get();

        // Acuerdo técnico del producto del lote: de ahí salen el valor objetivo y la
        // tolerancia de los parámetros configurados con at_campo.
        $at = CcTolerancia::atDeProducto($reg->producto_id);

        // Espesor con el que realmente se fabrica este ítem: producción baja el espesor
        // respecto de lo comprometido con el cliente, y CC mide contra el fabricado.
        $espesorProd = CcTolerancia::espesorProdDeLote($reg->id);

        // Rango efectivo de cada parámetro, para mostrarlo en pantalla y validar en el JS.
        $rangos = [];
        foreach ($params as $p) {
            $rangos[$p->id] = !empty($p->at_campo)
                ? CcTolerancia::rango($at, $p->at_campo, $espesorProd)
                : null;
        }

        // Prepara el JSON de params para el JS (evita closure multilínea en @json Blade L6)
        $ccParamsJson = json_encode($params->map(function ($p) use ($rangos) {
            $r = $rangos[$p->id];
            return [
                'id'        => $p->id,
                'tipo'      => $p->ccparam->tipo,
                // Si el rango viene del AT manda ese; si no, el rango fijo de la etapa.
                'valor_min' => $r ? $r['min'] : $p->valor_min,
                'valor_max' => $r ? $r['max'] : $p->valor_max,
                'objetivo'  => $r ? $r['objetivo'] : null,
                'tol_texto' => $r ? $r['texto'] : null,
            ];
        })->values()->all());

        return view('ccregistmuestra.crear', compact('reg', 'params', 'ccParamsJson', 'rangos', 'espesorProd'));
    }

    /**
     * Guarda la muestra CC y sus detalles.
     */
    public function guardar(Request $request)
    {
        /* can(..., false): la forma con redirect no detiene la ejecucion en una
           peticion que no es ajax, y esta lo es (formulario normal). */
        if (can('crear-muestra-cc', false) !== true) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'No tiene permiso para esta accion.');
        }

        /* La sucursal del lote, antes de los validate: crear/{id} ya no abre el
           formulario de un lote ajeno, pero el POST llega con opdetregprod_id en
           el cuerpo y el exists:opdetregprod,id lo daba por bueno viniera de
           donde viniera. En la rama sin_parametros la muestra nace con
           sta_env = 2 (autoaprobada), que es justo lo que destraba el despacho. */
        $aux_motivo = $this->motivoLote($request->input('opdetregprod_id'));
        if ($aux_motivo !== null) {
            return redirect()->route('ccregistmuestra')->with('mensaje', $aux_motivo);
        }

        // R2: Muestra sin parámetros — se registra que no se pudo tomar la muestra
        if ($request->input('sin_parametros') == '1') {
            $request->validate([
                'opdetregprod_id' => 'required|integer|exists:opdetregprod,id',
                'observacion'     => 'required|string|min:1|max:500',
            ], [
                'observacion.required' => 'El motivo es obligatorio al registrar sin parámetros.',
            ]);

            DB::beginTransaction();
            try {
                $muestra = CcRegistMuestra::create([
                    'opdetregprod_id'  => $request->opdetregprod_id,
                    'fechahora'        => now()->format('Y-m-d H:i:s'),
                    'usuario_id'       => auth()->id(),
                    'status'           => 5,   // Sin parámetros
                    'observacion'      => $request->observacion,
                    'sta_env'          => 2,   // Auto-aprobado: sin medición no requiere revisión
                    'fechahora_env'    => now()->format('Y-m-d H:i:s'),
                    'usuariostaenv_id' => auth()->id(),
                ]);
                DB::commit();
                return redirect()->route('ver_ccregistmuestra', ['id' => $muestra->id])
                    ->with('mensaje', 'Registrada como "Sin parámetros". No bloqueará el despacho.');
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->withInput()->with('mensaje', 'Error al guardar: ' . $e->getMessage());
            }
        }

        $forzarStatus2 = $request->input('forzar_status_2') == '1';

        $request->validate([
            'opdetregprod_id' => 'required|integer|exists:opdetregprod,id',
            'observacion'     => $forzarStatus2 ? 'required|string|min:1|max:500' : 'nullable|string|max:500',
        ], [
            'observacion.required' => 'La observación es obligatoria al aprobar con observaciones.',
        ]);

        DB::beginTransaction();
        try {
            $muestra = CcRegistMuestra::create([
                'opdetregprod_id' => $request->opdetregprod_id,
                'fechahora'       => now()->format('Y-m-d H:i:s'),
                'usuario_id'      => auth()->id(),
                'status'          => 1,
                'observacion'     => $request->observacion,
                'sta_env'         => 0,
            ]);

            $peorResultado = 1;
            $valores = $request->input('valor_param', []);

            // Acuerdo técnico del producto del lote, para los parámetros que se
            // validan contra el AT en vez de contra un rango fijo.
            $lote = OpDetRegProd::find($request->opdetregprod_id);
            $at   = $lote ? CcTolerancia::atDeProducto($lote->producto_id) : null;
            $espesorProd = CcTolerancia::espesorProdDeLote($request->opdetregprod_id);

            foreach ($valores as $ccparam_ap_id => $valor) {
                $param = CcParamApsucetapaprod::with('ccparam')->find($ccparam_ap_id);
                if (!$param) continue;

                $eval = CcRegistMuestraDet::evaluar($valor, $param, $at, $espesorProd);
                if ($eval['resultado'] > $peorResultado) $peorResultado = $eval['resultado'];

                CcRegistMuestraDet::create([
                    'ccregistmuestra_id'        => $muestra->id,
                    'ccparam_apsucetapaprod_id' => $ccparam_ap_id,
                    'valor'                     => $valor,
                    'resultado'                 => $eval['resultado'],
                    // Se congela el rango usado: si mañana cambia el AT, esta muestra
                    // debe seguir mostrando contra qué se validó.
                    'valor_objetivo'            => $eval['objetivo'],
                    'tolerancia'                => $eval['tolerancia'],
                    'rango_min'                 => $eval['min'],
                    'rango_max'                 => $eval['max'],
                ]);
            }

            // Si el operario marcó "Aprobado c/obs", el status es 2 sea cual sea el
            // cálculo. El check existe justamente para el caso en que algún parámetro
            // no cumple pero CC lo da por tolerable: la observación es obligatoria y
            // queda el usuario que registró. Mismo criterio que actualizar().
            $muestra->status = $forzarStatus2 ? 2 : $peorResultado;
            $muestra->save();

            DB::commit();
            return redirect()->route('ccregistmuestra', ['id' => $muestra->id])
                ->with('mensaje', 'Muestra CC registrada con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('mensaje', 'Error al guardar: ' . $e->getMessage());
        }
    }

    /**
     * Ver el detalle de una muestra CC.
     */
    public function ver($id)
    {
        /* can(..., false) y no can(): la forma con redirect hace
           redirect()->...->send(), que NO detiene la ejecucion cuando la
           peticion no es ajax. Este metodo responde una vista, asi que caia en
           esa rama y seguia ejecutandose detras del 302, con la guarda de
           sucursal como unica barrera. */
        if (can('ver-muestra-cc', false) !== true) {
            return $this->avisoSinAcceso('No tiene permiso para ver esta muestra.');
        }

        /* La sucursal del lote: el id viaja en la URL y sin esto se abria la
           muestra de otra sucursal con solo cambiar el numero. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return $this->avisoSinAcceso('Esta muestra no pertenece a sus sucursales.');
        }
        $muestra = CcRegistMuestra::with(['dets.ccparamApsucetapaprod.ccparam', 'usuario', 'usuarioStaenv', 'anulacion'])->findOrFail($id);
        $opdetregprod = DB::select("
            SELECT odrp.id, odrp.kgprod, odrp.cantprod, odrp.created_at,
                   ep.nombre AS etapaprod_nombre, prod.glosa AS producto_nombre,
                   op.id AS op_id, ot.id AS ot_id,
                   um.nombre AS unidadmedidasal_nombre
            FROM opdetregprod odrp
            INNER JOIN etapaprod ep   ON ep.id   = odrp.etapaprod_id
            INNER JOIN producto prod  ON prod.id = odrp.producto_id
            INNER JOIN opdet          ON opdet.id = odrp.opdet_id
            INNER JOIN op             ON op.id    = opdet.op_id
            INNER JOIN otdet          ON otdet.id = op.otdet_id
            INNER JOIN ot             ON ot.id    = otdet.ot_id
            LEFT  JOIN unidadmedida um ON um.id   = odrp.unidadmedidasal_id
            WHERE odrp.id = ? LIMIT 1
        ", [$muestra->opdetregprod_id]);
        $reg = !empty($opdetregprod) ? $opdetregprod[0] : null;
        return view('ccregistmuestra.ver', compact('muestra', 'reg'));
    }

    /**
     * Etiqueta compacta de muestra CC (térmica 10.4 x 5.08 cm).
     * Sin tabla de parámetros — QR apunta a la muestra CC en el sistema.
     */
    public function etiquetaCompacta($id)
    {
        /* can(..., false) y no can(): la forma con redirect hace
           redirect()->...->send(), que NO detiene la ejecucion cuando la
           peticion no es ajax. Este metodo responde una vista, asi que caia en
           esa rama y seguia ejecutandose detras del 302, con la guarda de
           sucursal como unica barrera. */
        if (can('ver-muestra-cc', false) !== true) {
            return $this->avisoSinAcceso('No tiene permiso para ver esta muestra.');
        }

        /* La sucursal del lote: el id viaja en la URL y sin esto se abria la
           muestra de otra sucursal con solo cambiar el numero. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return $this->avisoSinAcceso('Esta muestra no pertenece a sus sucursales.');
        }
        $muestra = CcRegistMuestra::with(['usuario'])->findOrFail($id);
        $reg = $this->_getDatosReg($muestra->opdetregprod_id);

        $productoNombre = $reg ? $reg->producto_nombre : '—';
        $etapaNombre    = $reg ? $reg->etapaprod_nombre : '—';
        $usuarioCC      = $muestra->usuario->nombre ?? '—';
        $op_id          = $reg ? $reg->op_id : '—';
        $ot_id          = $reg ? $reg->ot_id : '—';

        // Aptitud para contacto con alimentos, desde la materia prima del acuerdo tecnico.
        $aptoAlimento = MateriaPrima::textoAptoAlimentoPorProducto($reg ? $reg->producto_id : null);

        return view('ccregistmuestra.etiqueta-compacta',
            compact('muestra', 'productoNombre', 'etapaNombre', 'usuarioCC', 'op_id', 'ot_id',
                    'aptoAlimento'));
    }

    /**
     * Etiqueta completa de muestra CC (papel, incluye tabla de parámetros medidos).
     */
    public function etiquetaCompleta($id)
    {
        /* can(..., false) y no can(): la forma con redirect hace
           redirect()->...->send(), que NO detiene la ejecucion cuando la
           peticion no es ajax. Este metodo responde una vista, asi que caia en
           esa rama y seguia ejecutandose detras del 302, con la guarda de
           sucursal como unica barrera. */
        if (can('ver-muestra-cc', false) !== true) {
            return $this->avisoSinAcceso('No tiene permiso para ver esta muestra.');
        }

        /* La sucursal del lote: el id viaja en la URL y sin esto se abria la
           muestra de otra sucursal con solo cambiar el numero. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return $this->avisoSinAcceso('Esta muestra no pertenece a sus sucursales.');
        }
        $muestra = CcRegistMuestra::with(['dets.ccparamApsucetapaprod.ccparam', 'usuario'])->findOrFail($id);
        $reg = $this->_getDatosReg($muestra->opdetregprod_id);

        $productoNombre = $reg ? $reg->producto_nombre : '—';
        $etapaNombre    = $reg ? $reg->etapaprod_nombre : '—';
        $usuarioCC      = $muestra->usuario->nombre ?? '—';
        $op_id          = $reg ? $reg->op_id : '—';
        $ot_id          = $reg ? $reg->ot_id : '—';
        $kgprod         = $reg ? $reg->kgprod : 0;
        $cantprod       = $reg ? $reg->cantprod : null;
        $unidadmedida   = $reg ? ($reg->unidadmedidasal_nombre ?? '') : '';

        // Aptitud para contacto con alimentos, desde la materia prima del acuerdo tecnico.
        $aptoAlimento = MateriaPrima::textoAptoAlimentoPorProducto($reg ? $reg->producto_id : null);

        return view('ccregistmuestra.etiqueta-completa',
            compact('muestra', 'productoNombre', 'etapaNombre', 'usuarioCC',
                    'op_id', 'ot_id', 'kgprod', 'cantprod', 'unidadmedida', 'aptoAlimento'));
    }

    /**
     * Helper privado: obtiene datos del registro de producción asociado.
     */
    private function _getDatosReg($opdetregprod_id)
    {
        $rows = DB::select("
            SELECT odrp.id, odrp.kgprod, odrp.cantprod,
                   odrp.producto_id,
                   ep.nombre   AS etapaprod_nombre,
                   prod.glosa  AS producto_nombre,
                   op.id       AS op_id,
                   ot.id       AS ot_id,
                   um.nombre   AS unidadmedidasal_nombre
            FROM opdetregprod odrp
            INNER JOIN etapaprod ep   ON ep.id   = odrp.etapaprod_id
            INNER JOIN producto prod  ON prod.id = odrp.producto_id
            INNER JOIN opdet          ON opdet.id = odrp.opdet_id
            INNER JOIN op             ON op.id    = opdet.op_id
            INNER JOIN otdet          ON otdet.id = op.otdet_id
            INNER JOIN ot             ON ot.id    = otdet.ot_id
            LEFT  JOIN unidadmedida um ON um.id   = odrp.unidadmedidasal_id
            WHERE odrp.id = ? LIMIT 1
        ", [$opdetregprod_id]);
        return !empty($rows) ? $rows[0] : null;
    }

    /**
     * Aprueba una muestra CC (sta_env=1). Responde JSON para llamada AJAX desde el listado.
     */
    public function aprobar(Request $request, $id)
    {
        /* can(..., false) tambien aqui: can() solo aborta cuando
           request()->ajax() es verdadero, y eso lo decide el cliente con el
           header X-Requested-With. Comprobado: un POST hecho a mano sin ese
           header cae en el redirect()->send(), que no detiene el metodo, y la
           guarda de sucursal lo deja pasar si el lote si es suyo. Por $.post
           llega como ajax, pero no se puede depender de eso para escribir. */
        if (can('ver-muestra-cc', false) !== true) {
            return response()->json(['ok' => false, 'msg' => 'No tiene permiso para esta accion.']);
        }

        /* La sucursal del lote, antes de modificar nada: este metodo escribe. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return response()->json(['ok' => false, 'msg' => 'Esta muestra no pertenece a sus sucursales.']);
        }
        $muestra = CcRegistMuestra::whereNull('deleted_at')->findOrFail($id);
        // Bloquear solo si ya fue aprobada por el supervisor (sta_env=2) o está en tránsito (sta_env=1)
        if ($muestra->sta_env == 2 || $muestra->sta_env == 1) {
            return response()->json(['ok' => false, 'msg' => 'La muestra ya fue enviada al supervisor o ya fue procesada.']);
        }
        // Optimistic locking: evitar sobreescritura si otro usuario modificó el registro
        if ($request->has('updated_at') && $muestra->updated_at->timestamp != (int) $request->updated_at) {
            return response()->json(['ok' => false, 'msg' => 'La muestra #' . $id . ' fue modificada por otro usuario. Recargue el listado.']);
        }
        $muestra->sta_env          = 1;
        $muestra->fechahora_env    = now()->format('Y-m-d H:i:s');
        $muestra->usuariostaenv_id = auth()->id();
        $muestra->save();
        return response()->json(['ok' => true, 'msg' => 'Muestra #' . $id . ' enviada al supervisor correctamente.']);
    }

    /**
     * Formulario de edición de una muestra CC (solo si sta_env=0 y no anulada).
     */
    public function editar(Request $request, $id)
    {
        /* can(..., false): la forma con redirect no detiene la ejecucion en una
           peticion que no es ajax, y esta lo es (formulario normal). */
        if (can('ver-muestra-cc', false) !== true) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'No tiene permiso para esta accion.');
        }

        /* La sucursal del lote: el id viaja en la URL (ver loteEsDeMisSucursales). */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'Esta muestra no pertenece a sus sucursales.');
        }
        $muestra = CcRegistMuestra::with(['dets.ccparamApsucetapaprod.ccparam'])
            ->whereNull('deleted_at')->findOrFail($id);
        // Solo bloquear edición cuando ya fue aprobada por el supervisor (sta_env=2)
        if ($muestra->sta_env == 2) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'No se puede editar una muestra aprobada por el supervisor.');
        }
        // Optimistic locking: detectar si otro usuario modificó el registro antes de abrir el form
        if ($request->has('updated_at') && $muestra->updated_at->timestamp != (int) $request->updated_at) {
            return redirect()->route('ccregistmuestra')->with([
                'mensaje'    => 'La muestra #' . $id . ' fue modificada por otro usuario. Vuelva a recargar el listado.',
                'tipo_alert' => 'alert-error',
            ]);
        }
        // JSON de params para recálculo en tiempo real en el JS
        $ccParamsJson = json_encode($muestra->dets->map(function ($det) {
            $cap = $det->ccparamApsucetapaprod;
            $cp  = $cap ? $cap->ccparam : null;
            // Si la muestra se validó contra el AT, el rango congelado manda sobre
            // el rango fijo de la etapa.
            $desdeAt = $det->rango_min !== null || $det->rango_max !== null;
            return [
                'det_id'    => $det->id,
                'tipo'      => $cp ? $cp->tipo : 'text',
                'valor_min' => $desdeAt ? $det->rango_min : ($cap ? $cap->valor_min : null),
                'valor_max' => $desdeAt ? $det->rango_max : ($cap ? $cap->valor_max : null),
                'objetivo'  => $det->valor_objetivo,
            ];
        })->values()->all());
        return view('ccregistmuestra.editar', compact('muestra', 'ccParamsJson'));
    }

    /**
     * Guarda los cambios de una muestra CC editada.
     */
    public function actualizar(Request $request, $id)
    {
        /* can(..., false): la forma con redirect no detiene la ejecucion en una
           peticion que no es ajax, y esta lo es (formulario normal). */
        if (can('ver-muestra-cc', false) !== true) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'No tiene permiso para esta accion.');
        }

        /* La sucursal del lote: el id viaja en la URL (ver loteEsDeMisSucursales). */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'Esta muestra no pertenece a sus sucursales.');
        }
        $muestra = CcRegistMuestra::with(['dets.ccparamApsucetapaprod.ccparam'])
            ->whereNull('deleted_at')->findOrFail($id);
        // Solo bloquear actualización cuando ya fue aprobada por el supervisor (sta_env=2)
        if ($muestra->sta_env == 2) {
            return back()->with('mensaje', 'No se puede editar una muestra aprobada por el supervisor.');
        }
        // Optimistic locking: detectar modificación concurrente comparando timestamps numéricos
        if ($muestra->updated_at->timestamp != (int) $request->updated_at) {
            return redirect()->route('ccregistmuestra')->with([
                'mensaje'    => 'La muestra #' . $id . ' fue modificada por otro usuario. Vuelva a cargar el formulario.',
                'tipo_alert' => 'alert-error',
            ]);
        }
        // "Aprobado con observaciones" es una decisión de quien registra, no un
        // resultado del cálculo: evaluar() solo devuelve 1 (OK) o 3 (fuera de rango).
        // Sin leer este campo, al editar se perdía el status 2 de la muestra.
        $forzarStatus2 = $request->input('forzar_status_2') == '1';
        $request->validate([
            'observacion' => $forzarStatus2 ? 'required|string|min:1|max:500' : 'nullable|string|max:500',
        ], [
            'observacion.required' => 'La observación es obligatoria al aprobar con observaciones.',
        ]);
        DB::beginTransaction();
        try {
            $muestra->observacion = $request->observacion;
            $peorResultado = 1;
            $valores = $request->input('valor_param', []);
            // Mismo AT que al crear: al editar se vuelve a evaluar con el acuerdo
            // técnico vigente del producto del lote.
            $lote = OpDetRegProd::find($muestra->opdetregprod_id);
            $at   = $lote ? CcTolerancia::atDeProducto($lote->producto_id) : null;
            $espesorProd = CcTolerancia::espesorProdDeLote($muestra->opdetregprod_id);

            foreach ($valores as $det_id => $valor) {
                $det = CcRegistMuestraDet::with(['ccparamApsucetapaprod.ccparam'])->find($det_id);
                if (!$det || $det->ccregistmuestra_id != $id) continue;
                $eval = CcRegistMuestraDet::evaluar($valor, $det->ccparamApsucetapaprod, $at, $espesorProd);
                if ($eval['resultado'] > $peorResultado) $peorResultado = $eval['resultado'];
                $det->valor          = $valor;
                $det->resultado      = $eval['resultado'];
                $det->valor_objetivo = $eval['objetivo'];
                $det->tolerancia     = $eval['tolerancia'];
                $det->rango_min      = $eval['min'];
                $det->rango_max      = $eval['max'];
                $det->save();
            }
            // Si se marcó "Aprobado c/obs" manda el 2 sobre el cálculo, igual que en
            // guardar(). De aquí sale además el estado del check al reabrir la
            // muestra: la vista lo deduce de status == 2.
            $muestra->status     = $forzarStatus2 ? 2 : $peorResultado;
            $muestra->updated_at = now(); // fuerza actualización aunque no haya otros cambios
            $muestra->save();
            DB::commit();
            return redirect()->route('ccregistmuestra')
                ->with('mensaje', 'Muestra actualizada correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('mensaje', 'Error al actualizar: ' . $e->getMessage());
        }
    }

    /**
     * Anula una muestra CC. Responde JSON (AJAX desde listado) o redirect (desde ver.blade).
     */
    public function anular(Request $request, $id)
    {
        /* can(..., false) tambien aqui: can() solo aborta cuando
           request()->ajax() es verdadero, y eso lo decide el cliente con el
           header X-Requested-With. Comprobado: un POST hecho a mano sin ese
           header cae en el redirect()->send(), que no detiene el metodo, y la
           guarda de sucursal lo deja pasar si el lote si es suyo. Por $.post
           llega como ajax, pero no se puede depender de eso para escribir. */
        if (can('ver-muestra-cc', false) !== true) {
            return response()->json(['ok' => false, 'msg' => 'No tiene permiso para esta accion.']);
        }

        /* La sucursal del lote, antes de modificar nada: este metodo escribe. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return response()->json(['ok' => false, 'msg' => 'Esta muestra no pertenece a sus sucursales.']);
        }
        $muestra = CcRegistMuestra::with('anulacion')->findOrFail($id);
        if ($muestra->anulacion) {
            $msg = 'La muestra ya fue anulada.';
            return $request->ajax()
                ? response()->json(['ok' => false, 'msg' => $msg])
                : back()->with('mensaje', $msg);
        }
        $request->validate(['motivo' => 'required|string|max:500']);
        DB::beginTransaction();
        try {
            CcRegistMuestraAnul::create([
                'ccregistmuestra_id' => $id,
                'motivo'             => $request->motivo,
                'usuario_id'         => auth()->id(),
            ]);
            // Registrar quién anuló sin eliminar el registro (anulación ≠ borrado)
            $muestra->usuariodel_id = auth()->id();
            $muestra->save();
            DB::commit();
            $msg = 'Muestra #' . $id . ' anulada correctamente.';
            return $request->ajax()
                ? response()->json(['ok' => true, 'msg' => $msg])
                : redirect()->route('ccregistmuestra')->with('mensaje', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            $msg = 'Error al anular: ' . $e->getMessage();
            return $request->ajax()
                ? response()->json(['ok' => false, 'msg' => $msg])
                : back()->with('mensaje', $msg);
        }
    }

    /**
     * Ver todas las muestras CC de un opdetregprod.
     */
    public function verxopdetregprod($opdetregprod_id)
    {
        /* can(..., false) y no can(): la forma con redirect hace
           redirect()->...->send(), que NO detiene la ejecucion cuando la
           peticion no es ajax. Este metodo responde una vista, asi que caia en
           esa rama y seguia ejecutandose detras del 302, con la guarda de
           sucursal como unica barrera. */
        if (can('ver-muestra-cc', false) !== true) {
            return $this->avisoSinAcceso('No tiene permiso para ver esta muestra.');
        }

        /* Tambien entra por el id del lote. Devuelve una vista: aviso en HTML,
           con el motivo concreto (no existe / no es suyo). */
        $aux_motivo = $this->motivoLote($opdetregprod_id);
        if ($aux_motivo !== null) {
            return $this->avisoSinAcceso($aux_motivo);
        }
        $muestras = CcRegistMuestra::where('opdetregprod_id', $opdetregprod_id)
            ->whereNull('deleted_at')
            ->with(['dets', 'usuario'])
            ->orderBy('id', 'desc')
            ->get();
        $reg_arr = DB::select("
            SELECT odrp.id, odrp.kgprod, odrp.cantprod,
                   ep.nombre AS etapaprod_nombre, prod.glosa AS producto_nombre,
                   op.id AS op_id, ot.id AS ot_id,
                   um.nombre AS unidadmedidasal_nombre
            FROM opdetregprod odrp
            INNER JOIN etapaprod ep   ON ep.id   = odrp.etapaprod_id
            INNER JOIN producto prod  ON prod.id = odrp.producto_id
            INNER JOIN opdet          ON opdet.id = odrp.opdet_id
            INNER JOIN op             ON op.id    = opdet.op_id
            INNER JOIN otdet          ON otdet.id = op.otdet_id
            INNER JOIN ot             ON ot.id    = otdet.ot_id
            LEFT  JOIN unidadmedida um ON um.id   = odrp.unidadmedidasal_id
            WHERE odrp.id = ? LIMIT 1
        ", [$opdetregprod_id]);
        $reg = !empty($reg_arr) ? $reg_arr[0] : null;
        return view('ccregistmuestra.verxopdetregprod', compact('muestras', 'reg'));
    }

    /**
     * Normaliza una fecha escrita como dd/mm/aaaa a aaaa-mm-dd.
     * El date-picker entrega dd/mm/aaaa y MySQL no compara eso contra una fecha.
     * Antes se llamaba a fecha_db(), que no existe en ninguna parte: elegir una
     * fecha en el calendario reventaba la pantalla.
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
     * DataTable AJAX de registros opdetregprod filtrados.
     * Se llama solo cuando el usuario hace clic en "Consultar".
     */
    public function listaropdetregprodpage(Request $request)
    {
        /* can(..., false): no se depende de request()->ajax(), que lo decide
           el cliente con el header X-Requested-With. */
        if (can('listar-muestras-cc', false) !== true) {
            return datatables([])->with(['error' => 'No tiene permiso para ver este listado.'])->toJson();
        }

        $fechad           = $request->input('fechad', '');
        $fechah           = $request->input('fechah', '');
        $etapaprod_id     = $request->input('etapaprod_id', '');
        $op_id            = $request->input('op_id', '');
        $ot_id            = $request->input('ot_id', '');
        $con_muestra      = $request->input('con_muestra', ''); // '0'=sin muestra, '1'=con muestra, ''=todos
        $opdetregprod_id  = $request->input('opdetregprod_id', '');
        $maquina_id       = $request->input('maquina_id', '');
        $rut              = $request->input('rut', '');

        /* Solo las etapas que tienen parametros CC configurados. Una etapa sin
           parametros no se puede medir: su pantalla de registro solo muestra el
           aviso de "configure los parametros", asi que no tiene sentido listarla.
           Se entra por opdet.apsucetapaprod_id, que es la misma llave con la que
           crear() busca los parametros. EXISTS y no un JOIN: un apsucetapaprod
           tiene varios parametros y el join multiplicaria las filas. */
        /* La sucursal se acota SIEMPRE a las del usuario: un filtro no es un
           permiso, y esta pantalla ni siquiera ofrece elegirla, asi que sin
           esto cualquiera veria los lotes de todas las sucursales. */
        list($aux_sqlSuc, $aux_paramsSuc) = $this->condicionSucursal('odrp.sucursal_id');
        $where = "WHERE ISNULL(odrp.deleted_at) AND odrp.aprobstatus = 2
                    AND {$aux_sqlSuc}
                    AND EXISTS (SELECT 1 FROM ccparam_apsucetapaprod cpa
                                 WHERE cpa.apsucetapaprod_id = opdet.apsucetapaprod_id
                                   AND cpa.deleted_at IS NULL)";
        $params = $aux_paramsSuc;

        if ($opdetregprod_id) {
            $where .= " AND odrp.id = ?";
            /* Acepta el numero o el codigo OT-OP-Lote. Un codigo que no cuadra
               sale vacio, nunca con las filas de otro lote. */
            $params[] = OpDetRegProd::idDeTexto($opdetregprod_id, true);
        }
        if ($fechad) {
            $where .= " AND DATE(odrp.created_at) >= ?";
            $params[] = $this->fechaSql($fechad);
        }
        if ($fechah) {
            $where .= " AND DATE(odrp.created_at) <= ?";
            $params[] = $this->fechaSql($fechah);
        }
        if ($etapaprod_id) {
            $where .= " AND odrp.etapaprod_id = ?";
            $params[] = $etapaprod_id;
        }
        if ($op_id) {
            $where .= " AND op.id = ?";
            $params[] = $op_id;
        }
        if ($ot_id) {
            $where .= " AND ot.id = ?";
            $params[] = $ot_id;
        }
        if ($maquina_id) {
            $where .= " AND odm.maquina_id = ?";
            $params[] = $maquina_id;
        }
        if ($rut) {
            $where .= " AND cli.rut = ?";
            $params[] = $rut;
        }

        $havingClause = '';
        if ($con_muestra === '0') {
            $havingClause = 'HAVING cant_muestras = 0';
        } elseif ($con_muestra === '1') {
            $havingClause = 'HAVING cant_muestras > 0';
        }

        $sql = "
            SELECT
                odrp.id,
                " . OpDetRegProd::sqlCodigo('ot.id', 'op.id', 'odrp.id') . " AS lote_codigo,
                odrp.es_muestra,
                odrp.created_at,
                odrp.kgprod,
                odrp.cantprod,
                odrp.kgscrap,
                um.nombre        AS unidadmedidasal_nombre,
                ep.nombre        AS etapaprod_nombre,
                prod.glosa       AS producto_nombre,
                op.id            AS op_id,
                ot.id            AS ot_id,
                GROUP_CONCAT(DISTINCT maq.nombre ORDER BY maq.nombre SEPARATOR ', ') AS maquina_nombre,
                COUNT(ccm.id)    AS cant_muestras,
                MAX(ccm.status)  AS peor_status_cc
            FROM  opdetregprod odrp
            INNER JOIN etapaprod  ep    ON ep.id   = odrp.etapaprod_id
            INNER JOIN producto   prod  ON prod.id = odrp.producto_id
            INNER JOIN opdet            ON opdet.id = odrp.opdet_id
            INNER JOIN op               ON op.id    = opdet.op_id
            INNER JOIN otdet            ON otdet.id = op.otdet_id
            INNER JOIN ot               ON ot.id    = otdet.ot_id
            LEFT  JOIN unidadmedida um  ON um.id    = odrp.unidadmedidasal_id
            LEFT  JOIN otnotaventa otnv ON otnv.ot_id = ot.id
            LEFT  JOIN notaventa  nv   ON nv.id     = otnv.notaventa_id
            LEFT  JOIN cliente    cli  ON cli.id    = nv.cliente_id
            LEFT  JOIN opdetmaquina odm ON odm.opdet_id = opdet.id
            LEFT  JOIN maquina    maq  ON maq.id = odm.maquina_id AND ISNULL(maq.deleted_at)
            LEFT  JOIN ccregistmuestra ccm
                   ON ccm.opdetregprod_id = odrp.id AND ISNULL(ccm.deleted_at)
            {$where}
            GROUP  BY odrp.id, odrp.es_muestra, odrp.created_at, odrp.kgprod, odrp.cantprod,
                      odrp.kgscrap, um.nombre, ep.nombre, prod.nombre, op.id, ot.id
            {$havingClause}
            ORDER  BY odrp.id DESC
            LIMIT 500
        ";

        $datas = DB::select($sql, $params);
        return datatables($datas)->toJson();
    }

    /**
     * Desbloquea una muestra CC rechazada (status=3) para permitir su despacho.
     * Guarda quién desbloqueó, cuándo y por qué en ccregistmuestra_desbloqueo.
     * Responde JSON para llamada AJAX desde el listado.
     */
    public function desbloquear(Request $request, $id)
    {
        /* can(..., false) tambien aqui: can() solo aborta cuando
           request()->ajax() es verdadero, y eso lo decide el cliente con el
           header X-Requested-With. Comprobado: un POST hecho a mano sin ese
           header cae en el redirect()->send(), que no detiene el metodo, y la
           guarda de sucursal lo deja pasar si el lote si es suyo. Por $.post
           llega como ajax, pero no se puede depender de eso para escribir. */
        if (can('ver-muestra-cc', false) !== true) {
            return response()->json(['ok' => false, 'msg' => 'No tiene permiso para esta accion.']);
        }

        /* La sucursal del lote, antes de modificar nada: este metodo escribe. */
        if (!$this->muestraEsDeMisSucursales($id)) {
            return response()->json(['ok' => false, 'msg' => 'Esta muestra no pertenece a sus sucursales.']);
        }
        $muestra = CcRegistMuestra::findOrFail($id);

        if ($muestra->status != 3) {
            return response()->json(['ok' => false, 'msg' => 'Solo se pueden desbloquear muestras con status Rechazado.']);
        }
        if ($muestra->desbloqueo) {
            return response()->json(['ok' => false, 'msg' => 'La muestra #' . $id . ' ya fue desbloqueada.']);
        }

        $request->validate(['observacion' => 'required|string|max:500']);

        CcRegistMuestraDesbloqueo::create([
            'ccregistmuestra_id' => $id,
            'observacion'        => $request->observacion,
            'usuario_id'         => auth()->id(),
        ]);

        return response()->json(['ok' => true, 'msg' => 'Muestra #' . $id . ' desbloqueada correctamente.']);
    }


    /**
     * Genera PDF de la muestra CC. Slug de permiso: ver-pdf-muestra-cc.
     */
    public function exportPdf($id)
    {
        if (can('ver-pdf-muestra-cc', false)) {
            $muestra = CcRegistMuestra::with([
                'dets.ccparamApsucetapaprod.ccparam',
                'usuario',
                'usuarioStaenv',
                'anulacion.usuario',
                'desbloqueo.usuario',
            ])->findOrFail($id);

            /* Un permiso no abre TODAS las muestras: este PDF lleva rut y razon
               social del cliente, producto, OT y OP, y se pedia solo por el id
               de la URL. Los dos listados de esta pantalla si acotan con
               condicionSucursal('odrp.sucursal_id'); el PDF no lo hacia, asi que
               bastaba cambiar el numero para sacar la muestra de otra sucursal.
               Se usa el mismo trait y el mismo campo que los listados, para que
               lo que se ve en pantalla se pueda seguir imprimiendo y no haya dos
               definiciones de "mis sucursales". */
            $aux_sucMuestra = OpDetRegProd::withTrashed()
                                ->where('id', $muestra->opdetregprod_id)
                                ->value('sucursal_id');
            if (!in_array((int) $aux_sucMuestra, $this->sucursalesDelUsuario(), true)) {
                $pdf = PDF::loadView('generales.pdfmensajesinsucursal');
                return $pdf->stream('mensajesinsucursal.pdf');
            }

            $opdetregprod = DB::select("
                SELECT odrp.id, odrp.kgprod, odrp.cantprod, odrp.created_at,
                       ep.nombre AS etapaprod_nombre, prod.glosa AS producto_nombre,
                       op.id AS op_id, ot.id AS ot_id,
                       um.nombre AS unidadmedidasal_nombre,
                       cli.rut AS cliente_rut, cli.razonsocial AS cliente_razonsocial
                FROM opdetregprod odrp
                INNER JOIN etapaprod ep   ON ep.id   = odrp.etapaprod_id
                INNER JOIN producto prod  ON prod.id = odrp.producto_id
                INNER JOIN opdet          ON opdet.id = odrp.opdet_id
                INNER JOIN op             ON op.id    = opdet.op_id
                INNER JOIN otdet          ON otdet.id = op.otdet_id
                INNER JOIN ot             ON ot.id    = otdet.ot_id
                LEFT  JOIN unidadmedida um  ON um.id  = odrp.unidadmedidasal_id
                LEFT  JOIN otnotaventa otnv ON otnv.ot_id = ot.id
                LEFT  JOIN notaventa nv     ON nv.id  = otnv.notaventa_id
                LEFT  JOIN cliente cli      ON cli.id = nv.cliente_id
                WHERE odrp.id = ? LIMIT 1
            ", [$muestra->opdetregprod_id]);
            $reg     = !empty($opdetregprod) ? $opdetregprod[0] : null;
            $empresa = Empresa::orderBy('id')->get();

            $pdf = PDF::loadView('ccregistmuestra.reporte', compact('muestra', 'reg', 'empresa'));
            return $pdf->stream('muestra-cc-' . str_pad($id, 6, '0', STR_PAD_LEFT) . '.pdf');
        } else {
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream('sinacceso.pdf');
        }
    }
}
