<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reserva de stock: apartar sin mover.
 *
 * Es el paso anterior al picking. El picking saca el stock de la bodega de venta
 * y por eso deja de estar disponible; la reserva no mueve nada, solo declara que
 * ese stock tiene dueno. Sirve para lo que el picking no puede hacer: apartar
 * antes de que exista la nota de venta.
 *
 * Toda la logica de "que esta vigente" vive aqui y en ningun otro lado. Si la
 * regla cambia -por ejemplo, que una reserva vencida siga contando unos dias-
 * se cambia en un solo sitio y el reporte de stock, la pantalla de reservas y
 * cualquier validacion futura siguen de acuerdo.
 */
class StockReserva extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;

    protected $table = "stockreserva";

    protected $fillable = [
        'invbodegaproducto_id',
        'opdetregprod_id',
        'cliente_id',
        'notaventadetalle_id',
        'cant',
        'cantkg',
        'fechavence',
        'motivo',
        'usuario_id',
    ];

    // Upgrade Laravel 10: $dates desaparece; su equivalente es $casts con 'datetime'
    protected $casts = ['fechavence' => 'datetime', 'anulada_at' => 'datetime', 'consumida_at' => 'datetime', 'deleted_at' => 'datetime'];

    /**
     * Precarga para resolver MUCHOS pares (bodega-producto, item) de golpe.
     *
     * disponibleParaNvdet() es la definicion del numero y sigue siendolo: esto no
     * calcula nada por su cuenta, solo le deja servidas las piezas que ella pedia
     * de una en una. Sin esto, una pantalla que pregunta por 1.720 pares -la de
     * Pendientes Solicitud Despacho- hacia mas de 5.000 consultas; con esto hace
     * cuatro, mas las pocas de las bodegas que de verdad tienen algo comprometido.
     *
     * Las dos ultimas listas son ATAJOS, no calculos: dicen en que bodegas puede
     * haber reasignacion o produccion con dueno. En las demas, esas dos fuentes
     * valen cero con seguridad, asi que no hace falta preguntarlo. Donde si puede
     * haber algo se llama a la funcion de siempre, que decide.
     *
     * Es estado por peticion: limpiarPrecarga() lo deja como estaba.
     */
    protected static $aux_pre = null;


    /* --------------------------------------------------------------------
       UNA SOLA GUARDA PARA TODO EL MODELO

       Este modelo es del Modulo Produccion. Cuando la rama se combine con
       produccion los dos archivos de modelo SI viajan en el merge -son
       nuevos-, asi que class_exists() pasara a ser true alla; lo unico que
       puede faltar son LAS TABLAS, si el codigo sube antes de correr las
       migraciones. Las vistas de solicitud de despacho y el reporte de stock
       llaman a estos metodos sin guarda propia: poniendola aqui, una sola
       vez, esas pantallas siguen funcionando con el comportamiento de
       siempre en vez de caerse con "Base table or view not found".

       hasTable() consulta el catalogo, asi que la respuesta se guarda: estos
       metodos se llaman miles de veces en una sola pantalla. */
    protected static $aux_tablasOk = null;
    protected static $aux_saldos = []; // [lista de ibps => saldos por reserva]

    protected static function tablasListas()
    {
        if (self::$aux_tablasOk === null) {
            self::$aux_tablasOk = Schema::hasTable('stockreserva')
                               && Schema::hasTable('prodreasignacion');
        }
        return self::$aux_tablasOk;
    }

    public static function precargarDisponible(array $aux_ibps, array $aux_nvdets = [])
    {
        if (!self::tablasListas()) { return; }
        $aux_ibps = array_values(array_unique(array_map('intval', $aux_ibps)));
        if (!count($aux_ibps)) {
            self::$aux_pre = null;
            return;
        }
        $aux_lista = implode(',', $aux_ibps);

        /* 1) El stock de cada bodega-producto (lo que hacia el find() de dentro). */
        $aux_stock = [];
        foreach (DB::select("SELECT id, stock FROM invbodegaproducto WHERE id IN ($aux_lista)") as $f) {
            $aux_stock[(int) $f->id] = (float) $f->stock;
        }

        /* 2) Las reservas vigentes de esas bodegas, con su dueno. No se suman aqui:
              cuanto es "ajeno" depende de quien pregunte, y eso lo decide la
              funcion de siempre con las mismas condiciones. */
        $aux_res = [];
        /* Lo que se guarda es el SALDO, no la cantidad original: una reserva que el
           cliente ya retiro no descuenta. Es una sola consulta para toda la
           pantalla -la misma idea que llevo esta precarga de 38.874 consultas a 5-,
           y deja el consumido definido en un solo sitio (saldosDeReservas). */
        $aux_saldosP = self::saldosDeReservas($aux_ibps);
        foreach (self::vigentes()->whereIn('invbodegaproducto_id', $aux_ibps)
                     ->get(['id', 'invbodegaproducto_id', 'notaventadetalle_id', 'cliente_id', 'cant']) as $f) {
            $aux_res[(int) $f->invbodegaproducto_id][] = [
                'cant'    => isset($aux_saldosP[(int) $f->id])
                                ? $aux_saldosP[(int) $f->id]['saldo'] : (float) $f->cant,
                'nvdet'   => $f->notaventadetalle_id === null ? null : (int) $f->notaventadetalle_id,
                'cliente' => $f->cliente_id === null ? null : (int) $f->cliente_id,
            ];
        }

        /* 3) El cliente de cada item, para reconocer las reservas hechas a su
              nombre cuando todavia no existia la nota de venta. */
        $aux_cli = [];
        $aux_nvdets = array_values(array_filter(array_map('intval', $aux_nvdets)));
        if (count($aux_nvdets)) {
            $aux_lnv = implode(',', array_unique($aux_nvdets));
            foreach (DB::select("SELECT nvd.id, nv.cliente_id
                                 FROM notaventadetalle nvd
                                 INNER JOIN notaventa nv ON nv.id = nvd.notaventa_id
                                 WHERE nvd.id IN ($aux_lnv)") as $f) {
                $aux_cli[(int) $f->id] = $f->cliente_id === null ? null : (int) $f->cliente_id;
            }
        }

        /* 4) Atajo: en que bodegas de la lista puede haber reasignacion vigente. */
        $aux_conRea = [];
        foreach (\App\Models\ProdReasignacion::ibpsConReasignacionVigente() as $aux_x) {
            if (in_array((int) $aux_x, $aux_ibps, true)) { $aux_conRea[(int) $aux_x] = true; }
        }

        /* 5) Atajo: en que bodegas hay algun movimiento con dueno. Si no hay
              ninguno, comprometidoPorProduccionAjena() devuelve 0 -ella misma
              tiene ese atajo- y no hace falta ni llamarla. */
        /* Se entra por las tablas de trazabilidad, que son pequenas, y de ahi se
           sube a la bodega por la clave de invmovdet. Al reves -recorrer
           invmovdet filtrando por la lista de bodegas, con dos EXISTS- costaba
           4,2 segundos: son 733.279 movimientos y la lista puede traer miles de
           bodegas. Y es un JOIN contra una derivada, no un IN (subconsulta): con IN,
           MySQL 5.7 la reevalua y la misma consulta tarda 5,5 s en vez de 0,08 s.
           El resultado es el mismo: las bodegas
           que tienen algun movimiento con dueno. No se filtra por $aux_lista
           porque esta lista es corta de por si; la interseccion se hace abajo. */
        $aux_conDueno = [];
        $aux_enLista  = array_flip($aux_ibps);
        foreach (DB::select("SELECT DISTINCT imd.invbodegaproducto_id AS ibp
                             FROM invmovdet imd
                             INNER JOIN (
                                     SELECT n.invmovdet_id AS id FROM invmovdetnvdet n
                                     UNION
                                     SELECT l.invmovdet_id FROM invmovdet_opdetregprod l
                                      WHERE l.notaventadetalle_id IS NOT NULL
                                  ) v ON v.id = imd.id
                             WHERE ISNULL(imd.deleted_at)") as $f) {
            if (isset($aux_enLista[(int) $f->ibp])) {
                $aux_conDueno[(int) $f->ibp] = true;
            }
        }

        self::$aux_pre = [
            'stock'    => $aux_stock,
            'reservas' => $aux_res,
            'cliente'  => $aux_cli,
            'conRea'   => $aux_conRea,
            'conDueno' => $aux_conDueno,
        ];
    }

    /** Deja el modelo como si nunca se hubiera precargado. */
    public static function limpiarPrecarga()
    {
        self::$aux_pre = null;
    }


    public function invbodegaproducto()
    {
        return $this->belongsTo(InvBodegaProducto::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function notaventadetalle()
    {
        return $this->belongsTo(NotaVentaDetalle::class);
    }

    public function opdetregprod()
    {
        return $this->belongsTo(OpDetRegProd::class);
    }

    /**
     * Cuanto de cada reserva ya se uso, y cuanto le queda.
     *
     * Una reserva no puede quedar abierta para siempre: cuando el cliente retira lo
     * que tenia apartado, eso deja de descontar. Si no, se resta dos veces el mismo
     * material -el stock ya bajo cuando salio de la bodega- y el libre nunca vuelve
     * a subir. Caso medido: la reserva 5 (3.000 unid del producto 737 para el
     * cliente 1026) seguia descontando despues de que la OD 51458 sacara 3.500 de
     * esa misma bodega; el libre daba 4.500 en lugar de 7.500.
     *
     * NO se guarda nada: el consumido se deriva de los movimientos de inventario,
     * igual que "consumido = entregado - tomado" en el resto del modulo. Asi una
     * anulacion de guia o un rechazo de orden se corrigen solos, porque el
     * movimiento inverso ya entra en el neto. La tabla tiene una columna
     * consumida_at desde el 24/11 que NUNCA se escribio -7 lecturas, 0 escrituras-,
     * y ProdReasignacion::cerrarSiDespachada() es el mismo intento por evento que
     * tampoco se llego a llamar nunca: cerrar por evento se queda sin conectar.
     *
     * Devuelve [id_reserva => ['cant','consumido','saldo']].
     */
    public static function saldosDeReservas(array $aux_ibps)
    {
        if (!self::tablasListas() or !count($aux_ibps)) { return []; }

        $aux_ibps = array_values(array_unique(array_map('intval', $aux_ibps)));
        $aux_clave = implode(',', $aux_ibps);
        if (isset(self::$aux_saldos[$aux_clave])) { return self::$aux_saldos[$aux_clave]; }

        /* 1) Las reservas vigentes de esas bodegas, mas antiguas primero: cuando un
              cliente tiene varias sobre la misma bodega, la salida va absorbiendo
              por orden de llegada (FIFO), igual que el reparto por lotes. */
        $aux_res = self::vigentes()->whereIn('stockreserva.invbodegaproducto_id', $aux_ibps)
                    ->orderBy('stockreserva.created_at')->orderBy('stockreserva.id')
                    ->get(['stockreserva.id', 'stockreserva.invbodegaproducto_id',
                           'stockreserva.cliente_id', 'stockreserva.notaventadetalle_id',
                           'stockreserva.cant', 'stockreserva.created_at']);
        if (!count($aux_res)) {
            self::$aux_saldos[$aux_clave] = [];
            return [];
        }

        /* El dueno de la reserva es su cliente. Si la fila no lo trae, se toma el de
           su item de nota de venta: es la misma jerarquia con la que
           disponibleParaNvdet() decide si una reserva es "suya" o "ajena", para no
           escribir una segunda definicion de a quien pertenece el material. */
        $aux_sinCli = [];
        foreach ($aux_res as $aux_r) {
            if (!$aux_r->cliente_id and $aux_r->notaventadetalle_id) {
                $aux_sinCli[] = (int) $aux_r->notaventadetalle_id;
            }
        }
        $aux_cliDeNvdet = [];
        if (count($aux_sinCli)) {
            foreach (DB::table('notaventadetalle as nvd')
                        ->join('notaventa as nv', 'nv.id', '=', 'nvd.notaventa_id')
                        ->whereIn('nvd.id', array_unique($aux_sinCli))
                        ->get(['nvd.id', 'nv.cliente_id']) as $aux_f) {
                $aux_cliDeNvdet[(int) $aux_f->id] = (int) $aux_f->cliente_id;
            }
        }

        /* 2) Lo que salio de esas bodegas por el circuito de despacho, por cliente.
              Se entra por invmov.invmovmodulo_id + idmovmod y NO por las tablas
              puente: medido, la salida de la bodega de origen no tiene fila ni en
              invmovdet_bodsoldesp ni en invmovdet_bodorddesp -el invmovdet 733368,
              -3.500 del caso, no esta en ninguna de las dos-, asi que por ahi el
              consumo daria cero y el error pasaria por arreglado.

              Cuatro modulos tocan la bodega de venta, y hay que contarlos todos:
                5 Solicitud de Despacho y 8 Picking -> idmovmod = despachosol_id
                2 Orden Despacho                    -> idmovmod = despachoord_id
                6 Rechazo Orden Despacho            -> idmovmod = despachoordrec_id
              El 3 (Guia de Despacho) saca de la bodega Despacho, no de la reservada.
              Se suma el NETO, con signo: las devoluciones entran como positivo y
              rebajan el consumo por si solas. */
        $aux_lista = implode(',', $aux_ibps);
        /* Se trae el DETALLE de cada movimiento y no un SUM por fecha: con el detalle,
           la misma pasada produce el numero y la trazabilidad que lo explica
           (trazaDeConsumo), de modo que la pantalla no puede mostrar unas lineas y un
           total que no coincida con ellas. */
        $aux_sql = "SELECT imd.id AS invmovdet_id, imd.invbodegaproducto_id AS ibp,
                           nv.cliente_id AS cliente, imd.created_at AS cuando,
                           imd.cant AS neto, nv.id AS nv, im.invmovmodulo_id AS modulo,
                           mm.nombre AS modulo_nombre, im.idmovmod AS documento,
                           bod.nombre AS bodega, im.`desc` AS detalle,
                           /* La solicitud y la orden por separado, para poder abrir el PDF
                              de cada una: cuando el movimiento es de la orden, la solicitud
                              se saca de despachoord.despachosol_id. */
                           COALESCE(s.id, o.despachosol_id, o2.despachosol_id) AS sd,
                           COALESCE(o.id, o2.id) AS od
                      FROM invmovdet imd
                     INNER JOIN invmov im ON im.id = imd.invmov_id
                           AND ISNULL(im.deleted_at) AND ISNULL(im.staanul)
                      LEFT JOIN despachosol    s  ON im.invmovmodulo_id IN (5,8) AND s.id  = im.idmovmod
                      LEFT JOIN despachoord    o  ON im.invmovmodulo_id = 2      AND o.id  = im.idmovmod
                      LEFT JOIN despachoordrec rc ON im.invmovmodulo_id = 6      AND rc.id = im.idmovmod
                      LEFT JOIN despachoord    o2 ON o2.id = rc.despachoord_id
                     INNER JOIN notaventa nv
                            ON nv.id = COALESCE(s.notaventa_id, o.notaventa_id, o2.notaventa_id)
                     INNER JOIN invmovmodulo mm ON mm.id = im.invmovmodulo_id
                     INNER JOIN invbodega bod ON bod.id = imd.invbodega_id
                     WHERE imd.invbodegaproducto_id IN ($aux_lista)
                       AND ISNULL(imd.deleted_at)
                       AND im.invmovmodulo_id IN (2,5,6,8)
                     ORDER BY imd.created_at, imd.id";
        $aux_mov = [];
        foreach (DB::select($aux_sql) as $aux_f) {
            $aux_mov[(int) $aux_f->ibp . '-' . (int) $aux_f->cliente][] = [
                'invmovdet_id'  => (int) $aux_f->invmovdet_id,
                'cuando'        => $aux_f->cuando,
                'neto'          => (float) $aux_f->neto,
                'nv'            => (int) $aux_f->nv,
                'modulo'        => (int) $aux_f->modulo,
                'modulo_nombre' => $aux_f->modulo_nombre,
                'documento'     => (int) $aux_f->documento,
                'sd'            => $aux_f->sd ? (int) $aux_f->sd : null,
                'od'            => $aux_f->od ? (int) $aux_f->od : null,
                'bodega'        => $aux_f->bodega,
                'detalle'       => $aux_f->detalle,
            ];
        }

        /* 3) Imputar. Solo cuentan las salidas POSTERIORES a la reserva: sin ese
              corte una reserva nueva naceria consumida por el historial del cliente,
              que ya venia comprando el mismo producto. */
        $aux_usado = [];   // lo que las reservas anteriores del mismo par ya absorbieron
        $aux_out   = [];
        foreach ($aux_res as $aux_r) {
            $aux_cli = $aux_r->cliente_id
                        ? (int) $aux_r->cliente_id
                        : ($aux_cliDeNvdet[(int) $aux_r->notaventadetalle_id] ?? 0);
            $aux_cant = (float) $aux_r->cant;
            $aux_par  = (int) $aux_r->invbodegaproducto_id . '-' . $aux_cli;

            $aux_salida = 0;
            $aux_lineas = [];
            if ($aux_cli and isset($aux_mov[$aux_par])) {
                foreach ($aux_mov[$aux_par] as $aux_m) {
                    if ($aux_m['cuando'] >= (string) $aux_r->created_at) {
                        $aux_salida += $aux_m['neto'];
                        $aux_lineas[] = $aux_m;
                    }
                }
            }
            $aux_salida = $aux_salida < 0 ? ($aux_salida * -1) : 0;  // solo lo que salio

            $aux_yaTomado = $aux_usado[$aux_par] ?? 0;
            $aux_libreImputar = $aux_salida - $aux_yaTomado;
            if ($aux_libreImputar < 0) { $aux_libreImputar = 0; }

            /* Acotado a lo reservado: una salida mayor no genera saldo negativo ni
               se lleva por delante la reserva siguiente mas de lo que le toca. */
            $aux_consumido = min($aux_libreImputar, $aux_cant);
            $aux_usado[$aux_par] = $aux_yaTomado + $aux_consumido;

            /* Reparto del consumido entre las lineas, en orden cronologico, solo sobre
               las salidas: asi lo que la pantalla muestra suma EXACTAMENTE el
               consumido de arriba. Las devoluciones (cant positiva) se listan como
               tales y no imputan: ya estan restadas en el neto. Si una salida es
               mayor que lo que le toca a esta reserva -3.500 contra 3.000
               reservadas-, la linea se muestra completa y se marca cuanto quedo
               fuera, que es lo que explica por que el saldo llego a cero. */
            $aux_porRepartir = $aux_consumido;
            foreach ($aux_lineas as $aux_k2 => $aux_l) {
                $aux_imp = 0;
                if ($aux_l['neto'] < 0 and $aux_porRepartir > 0) {
                    $aux_imp = min($aux_l['neto'] * -1, $aux_porRepartir);
                    $aux_porRepartir -= $aux_imp;
                }
                $aux_lineas[$aux_k2]['imputado'] = round($aux_imp, 2);
                $aux_lineas[$aux_k2]['fuera']    = $aux_l['neto'] < 0
                    ? round(($aux_l['neto'] * -1) - $aux_imp, 2) : 0;
            }

            $aux_out[(int) $aux_r->id] = [
                'cant'      => round($aux_cant, 2),
                'consumido' => round($aux_consumido, 2),
                'saldo'     => round(max($aux_cant - $aux_consumido, 0), 2),
                'lineas'    => $aux_lineas,
            ];
        }

        self::$aux_saldos[$aux_clave] = $aux_out;
        return $aux_out;
    }

    /**
     * Como se consumio una reserva: las lineas de inventario que lo explican.
     *
     * No vuelve a calcular nada: lee el reparto que ya hizo saldosDeReservas(), para
     * que el total de la pantalla sea por construccion la suma de lo que se ve. Si
     * esto tuviera su propia consulta, un dia la traza diria una cosa y el saldo otra.
     */
    public static function trazaDeConsumo($aux_reserva)
    {
        $aux_id  = is_object($aux_reserva) ? (int) $aux_reserva->id : (int) $aux_reserva;
        $aux_fila = is_object($aux_reserva)
                    ? $aux_reserva
                    : DB::table('stockreserva')->where('id', $aux_id)->first();
        if (!$aux_fila) { return null; }

        $aux_t = self::saldosDeReservas([(int) $aux_fila->invbodegaproducto_id]);
        if (!isset($aux_t[$aux_id])) { return null; }

        return [
            'cant'      => $aux_t[$aux_id]['cant'],
            'consumido' => $aux_t[$aux_id]['consumido'],
            'saldo'     => $aux_t[$aux_id]['saldo'],
            'desde'     => (string) $aux_fila->created_at,
            'lineas'    => $aux_t[$aux_id]['lineas'],
        ];
    }

    /**
     * Lo que a UNA reserva le queda por usar. Unica puerta para preguntarlo.
     */
    public static function saldoDeReserva($aux_reserva)
    {
        $aux_id  = is_object($aux_reserva) ? (int) $aux_reserva->id : (int) $aux_reserva;
        $aux_ibp = is_object($aux_reserva)
                    ? (int) $aux_reserva->invbodegaproducto_id
                    : (int) DB::table('stockreserva')->where('id', $aux_id)->value('invbodegaproducto_id');
        $aux_t = self::saldosDeReservas([$aux_ibp]);
        return isset($aux_t[$aux_id]) ? $aux_t[$aux_id]['saldo'] : 0;
    }

    /**
     * Reservas que hoy descuentan stock.
     *
     * Vigente = ni liberada a mano, ni ya cumplida (paso a picking/despacho), ni
     * vencida. Las tres condiciones tienen que estar: una reserva vencida que
     * siguiera descontando es como no tener vencimiento, y una ya consumida
     * descontaria dos veces, porque el stock ya se movio.
     */
    public function scopeVigentes($query)
    {
        /* Columnas calificadas con la tabla: este scope se usa tambien en
           consultas con join -el calculo de #stockM une con invbodegaproducto e
           invbodega, que tienen su propio deleted_at- y sin el prefijo MySQL lo
           rechaza por ambiguo. */
        return $query->whereNull('stockreserva.deleted_at')
            ->whereNull('stockreserva.anulada_at')
            ->whereNull('stockreserva.consumida_at')
            ->whereDate('stockreserva.fechavence', '>=', date('Y-m-d'));
    }

    /**
     * Cuanto hay reservado hoy, por bodega-producto.
     *
     * Devuelve [invbodegaproducto_id => ['cant' => n, 'cantkg' => n]]. Se puede
     * acotar a una lista de bodega-producto para no traer toda la tabla cuando
     * el que pregunta solo mira unas pocas filas (el reporte de stock).
     */
    public static function reservadoPorBodegaProducto($aux_ibps = null)
    {
        if (!self::tablasListas()) { return []; }
        /* Se suma el SALDO de cada reserva, no su cantidad original: lo que el
           cliente ya retiro dejo de estar reservado -el stock ya bajo- y seguir
           restandolo seria contar dos veces el mismo material. Por eso se traen
           las filas y se suman en PHP en lugar de un SUM(cant) en SQL: el
           consumido lo define saldosDeReservas() y esta es su unica fuente. */
        $q = self::vigentes()->select('stockreserva.id', 'stockreserva.invbodegaproducto_id',
                                      'stockreserva.cant', 'stockreserva.cantkg');
        if (is_array($aux_ibps) and count($aux_ibps)) {
            $q->whereIn('stockreserva.invbodegaproducto_id', $aux_ibps);
        }
        $aux_filas = $q->get();
        if (!count($aux_filas)) { return []; }

        $aux_saldos = self::saldosDeReservas($aux_filas->pluck('invbodegaproducto_id')->all());

        $aux_res = [];
        foreach ($aux_filas as $fila) {
            $aux_ibpF  = (int) $fila->invbodegaproducto_id;
            $aux_cantF = (float) $fila->cant;
            $aux_sal   = isset($aux_saldos[(int) $fila->id])
                            ? $aux_saldos[(int) $fila->id]['saldo'] : $aux_cantF;
            if (!isset($aux_res[$aux_ibpF])) {
                $aux_res[$aux_ibpF] = ['cant' => 0, 'cantkg' => 0];
            }
            $aux_res[$aux_ibpF]['cant'] += $aux_sal;
            /* Los kilos se reducen en la misma proporcion que las unidades: no hay
               un consumido en kilos y no se puede inventar uno. */
            $aux_res[$aux_ibpF]['cantkg'] += $aux_cantF > 0
                ? ((float) $fila->cantkg * ($aux_sal / $aux_cantF))
                : (float) $fila->cantkg;
        }
        foreach ($aux_res as $aux_k => $aux_v) {
            $aux_res[$aux_k]['cant']   = round($aux_v['cant'], 2);
            $aux_res[$aux_k]['cantkg'] = round($aux_v['cantkg'], 2);
        }
        return $aux_res;
    }

    /**
     * Cuanto queda LIBRE para reservar en una bodega-producto.
     *
     * Libre = stock de la bodega - lo ya reservado vigente - los lotes ya
     * reasignados a otro cliente o nota de venta. Es la cifra contra la que se
     * valida una reserva nueva: nadie puede apartar lo que otro ya aparto, venga
     * ese compromiso de una reserva o de una reasignacion de produccion.
     *
     * El stock sale de invbodegaproducto.stock, que es el saldo que mantiene el
     * propio modulo de inventario; no se recalcula aqui para no tener dos
     * verdades distintas del mismo numero.
     *
     * $aux_excluir permite ignorar una reserva concreta, que es lo que hace falta
     * al EDITAR una existente: si no, se validaria contra si misma.
     */
    public static function libreEnBodegaProducto($invbodegaproducto_id, $aux_excluir = null)
    {
        /* Sin tablas: el libre es el stock, que es como se comporta produccion hoy */
        if (!self::tablasListas()) {
            $aux_ibpSG = InvBodegaProducto::find($invbodegaproducto_id);
            return $aux_ibpSG ? round((float) $aux_ibpSG->stock, 2) : 0;
        }
        $ibp = InvBodegaProducto::find($invbodegaproducto_id);
        if (!$ibp) {
            return 0;
        }

        $q = self::vigentes()->where('stockreserva.invbodegaproducto_id', $invbodegaproducto_id);
        if ($aux_excluir) {
            $q->where('stockreserva.id', '<>', $aux_excluir);
        }
        /* El saldo, no la cantidad original (ver saldosDeReservas): lo ya retirado
           por el cliente dejo de descontar. Medido en el caso del producto 737:
           con cant daba 4.500 de libre y con saldo da 7.500, que es el real. */
        $aux_saldosL   = self::saldosDeReservas([$invbodegaproducto_id]);
        $aux_reservado = 0;
        foreach ($q->get(['stockreserva.id', 'stockreserva.cant']) as $aux_fL) {
            $aux_reservado += isset($aux_saldosL[(int) $aux_fL->id])
                                ? $aux_saldosL[(int) $aux_fL->id]['saldo']
                                : (float) $aux_fL->cant;
        }

        /* Lo que de los lotes de esta bodega-producto YA se entrego a otro cliente
           o a otra nota de venta tampoco esta libre: ese material tiene dueno
           aunque no exista una reserva sobre el. Sin esto, el mismo lote se podria
           reasignar a una NV y reservar para otro cliente, y el sistema diria que
           es de los dos.

           Se suma la CANTIDAD reasignada y no el movimiento del lote, porque una
           reasignacion puede ser parcial: de 600 se pueden haber entregado 400 y
           las otras 200 siguen libres. */
        $aux_reasignado = \App\Models\ProdReasignacion::cantReasignadaEnBodegaProducto($invbodegaproducto_id);

        /* Nunca negativo: si el stock bajo por debajo de lo comprometido -se
           despacho sin liberar la reserva- lo que queda para reservar es cero,
           no un numero negativo. */
        return max((float) $ibp->stock - $aux_reservado - max($aux_reasignado, 0), 0);
    }

    /**
     * Cuanto puede tomar ESTE item de nota de venta de una bodega-producto.
     *
     * No es lo mismo que el stock libre. El libre es lo que no tiene dueno, y
     * sirve para saber si se puede reservar. Pero a la hora de despachar, un item
     * puede tomar ademas LO SUYO: su propia reserva y lo que le entregaron por
     * una reasignacion de produccion.
     *
     * Si ABR COMERCIAL tiene 200 reservados, para cualquier otro esos 200 no
     * existen, pero para ABR COMERCIAL son justamente lo que vino a buscar.
     *
     * Por eso se calcula al reves: del stock se descuenta lo comprometido con
     * OTROS, y lo que queda es lo que este item puede tomar.
     *
     *   NV 35504 (le entregaron 400, tomo 100):  500 - 200 de ABR      = 300
     *   una NV de ABR COMERCIAL:                 500 - 300 de la 35504 = 200
     *   cualquier otra:                          500 - 200 - 300       = 0
     */
    public static function disponibleParaNvdet($invbodegaproducto_id, $notaventadetalle_id = null)
    {
        /* Sin tablas no hay nada comprometido que descontar: el disponible ES el
           stock bruto. Devolver 0 aqui dejaria las pantallas de despacho sin stock. */
        if (!self::tablasListas()) {
            $aux_ibpSG = InvBodegaProducto::find($invbodegaproducto_id);
            return $aux_ibpSG ? round((float) $aux_ibpSG->stock, 2) : 0;
        }
        /* Si alguien precargo esta bodega-producto, se responde desde el mapa. La
           formula es la misma de abajo, pieza por pieza; lo unico que cambia es de
           donde salen los datos. Sin precarga, el camino de siempre, intacto. */
        if (is_array(self::$aux_pre)
            and array_key_exists((int) $invbodegaproducto_id, self::$aux_pre['stock'])) {
            return self::disponibleDesdePrecarga((int) $invbodegaproducto_id, $notaventadetalle_id);
        }

        $ibp = InvBodegaProducto::find($invbodegaproducto_id);
        if (!$ibp) {
            return 0;
        }
        $aux_stock = (float) $ibp->stock;

        /* Cliente de este item, para reconocer las reservas hechas a su nombre
           cuando todavia no existia la nota de venta. */
        $aux_cliente_id = null;
        if ($notaventadetalle_id) {
            $aux_cliente_id = DB::table('notaventadetalle as nvd')
                ->join('notaventa as nv', 'nv.id', '=', 'nvd.notaventa_id')
                ->where('nvd.id', (int) $notaventadetalle_id)
                ->value('nv.cliente_id');
        }

        /* Reservas de OTROS: ni de este item ni de su cliente. */
        $q = self::vigentes()->where('stockreserva.invbodegaproducto_id', $invbodegaproducto_id);
        if ($notaventadetalle_id) {
            $q->where(function ($q2) use ($notaventadetalle_id, $aux_cliente_id) {
                $q2->where(function ($q3) use ($notaventadetalle_id) {
                    $q3->whereNull('stockreserva.notaventadetalle_id')
                       ->orWhere('stockreserva.notaventadetalle_id', '<>', (int) $notaventadetalle_id);
                });
                if ($aux_cliente_id) {
                    $q2->where(function ($q4) use ($aux_cliente_id) {
                        $q4->whereNull('stockreserva.cliente_id')
                           ->orWhere('stockreserva.cliente_id', '<>', $aux_cliente_id);
                    });
                }
            });
        }
        /* Tambien aqui el saldo y no la cantidad: una reserva ajena que el otro
           cliente ya retiro no le quita disponible a este item. Las tres puertas
           -esta, libreEnBodegaProducto() y reservadoPorBodegaProducto()- tienen que
           cambiar juntas; arreglar una sola deja la otra pantalla mintiendo. */
        $aux_saldosD  = self::saldosDeReservas([$invbodegaproducto_id]);
        $aux_resAjena = 0;
        foreach ($q->get(['stockreserva.id', 'stockreserva.cant']) as $aux_fD) {
            $aux_resAjena += isset($aux_saldosD[(int) $aux_fD->id])
                                ? $aux_saldosD[(int) $aux_fD->id]['saldo']
                                : (float) $aux_fD->cant;
        }

        /* Produccion entregada a OTROS items por reasignacion, y todavia no
           tomada por el circuito de despacho. */
        $aux_reaAjena = \App\Models\ProdReasignacion::cantReasignadaEnBodegaProducto(
            $invbodegaproducto_id, $notaventadetalle_id
        );

        /* Produccion fabricada para OTRO item de nota de venta. No se resta en
           libreEnBodegaProducto() a proposito: esa es la que valida
           StockReservaController@guardar, y restarla alli impediria apartar
           este material para otro cliente, que es una de las vias para
           liberarlo. */
        $aux_prodAjena = self::comprometidoPorProduccionAjena(
            $invbodegaproducto_id, $notaventadetalle_id
        );

        return round(max($aux_stock - $aux_resAjena - $aux_reaAjena - $aux_prodAjena, 0), 2);
    }

    /**
     * disponibleParaNvdet() leyendo de la precarga. Misma formula, mismas reglas.
     *
     * Las reservas se recorren en PHP con las mismas dos condiciones del where de
     * arriba -no es de este item y no es de su cliente-, porque cuanto es "ajeno"
     * depende de quien pregunta y no se puede dejar sumado de antemano.
     */
    protected static function disponibleDesdePrecarga($aux_ibp, $notaventadetalle_id = null)
    {
        $aux_stock = (float) self::$aux_pre['stock'][$aux_ibp];
        $aux_nvdet = $notaventadetalle_id ? (int) $notaventadetalle_id : null;

        $aux_cliente_id = ($aux_nvdet !== null and isset(self::$aux_pre['cliente'][$aux_nvdet]))
                        ? self::$aux_pre['cliente'][$aux_nvdet]
                        : null;

        /* Reservas de OTROS. Sin item que preguntar, cuentan todas. */
        $aux_resAjena = 0.0;
        $aux_lista = isset(self::$aux_pre['reservas'][$aux_ibp])
                   ? self::$aux_pre['reservas'][$aux_ibp] : [];
        foreach ($aux_lista as $aux_r) {
            if ($aux_nvdet !== null) {
                $aux_esDelItem = ($aux_r['nvdet'] !== null and $aux_r['nvdet'] === $aux_nvdet);
                $aux_esDelCli  = ($aux_cliente_id !== null and $aux_r['cliente'] !== null
                                  and $aux_r['cliente'] === $aux_cliente_id);
                if ($aux_esDelItem or $aux_esDelCli) {
                    continue;   // es suya, no se le descuenta
                }
            }
            $aux_resAjena += $aux_r['cant'];
        }

        /* Las otras dos fuentes solo se preguntan donde puede haber algo. */
        $aux_reaAjena = isset(self::$aux_pre['conRea'][$aux_ibp])
            ? \App\Models\ProdReasignacion::cantReasignadaEnBodegaProducto($aux_ibp, $notaventadetalle_id)
            : 0;

        $aux_prodAjena = isset(self::$aux_pre['conDueno'][$aux_ibp])
            ? self::comprometidoPorProduccionAjena($aux_ibp, $notaventadetalle_id)
            : 0;

        return round(max($aux_stock - $aux_resAjena - $aux_reaAjena - $aux_prodAjena, 0), 2);
    }

    /**
     * Cuanto del stock de esta bodega-producto esta comprometido con la
     * produccion fabricada para OTRA nota de venta.
     *
     * Un lote que se fabrico contra un item de nota de venta es de ese item.
     * Para cualquier otro -otro cliente, u otra NV del mismo cliente- ese
     * material no existe: si lo quiere, produccion tiene que traspasarselo en
     * Reasignar Produccion, que es la via que deja rastro de la decision.
     *
     * Sin esto, el lote se lo llevaba cualquiera. Medido el 07/12/2026: las 300
     * unidades del lote 12, fabricadas para el item 80908 de la NV 36046, se las
     * llevo la NV 35727 hasta Picking y encima sin enlace al lote.
     *
     * La receta es la misma de ReportInvStockController::comprometido(), que ya
     * resolvia este calculo para el reporte de stock. No se reutiliza todavia
     * porque ese controlador SI existe en la rama de produccion y aqui no se
     * toca nada de alla; lo que corresponde es unificarlos despues, para no
     * dejar dos definiciones del mismo numero.
     *
     * Lo que NO se cuenta aqui, para no descontar dos veces el mismo material:
     *  - los lotes con una reasignacion vigente, que ya los cuenta
     *    ProdReasignacion::cantReasignadaEnBodegaProducto();
     *  - lo que es de este mismo item.
     * Y se restan las salidas SIN dueno, que la suma de entradas no ve: una
     * salida hecha por otro item no cuelga de ninguna de las dos tablas de
     * trazabilidad, asi que sin esto el comprometido se queda inflado con
     * material que ya salio de la bodega.
     */
    public static function comprometidoPorProduccionAjena($invbodegaproducto_id, $notaventadetalle_id = null)
    {
        if (!self::tablasListas()) { return 0; }
        $aux_ibp   = (int) $invbodegaproducto_id;
        $aux_nvdet = (int) $notaventadetalle_id;

        /* La pantalla de la solicitud pregunta por el mismo par (bodega, item)
           varias veces -la celda de stock, el tope por lote, el total-, y cada
           pregunta son dos consultas contra invmovdet. Se responde una sola vez
           por peticion. */
        static $aux_cache = [];
        $aux_clave = $aux_ibp . '-' . $aux_nvdet;
        if (array_key_exists($aux_clave, $aux_cache)) {
            return $aux_cache[$aux_clave];
        }

        /* Movimientos con dueno. Se resuelve a una lista de ids y NO se suma
           sobre el UNION: un mismo invmovdet puede estar en las dos tablas y
           las filas no salen iguales -una trae el lote y la otra no-, asi que
           sumando sobre el UNION se contaria dos veces. */
        $aux_ajenos = "
            SELECT DISTINCT v.invmovdet_id
            FROM (
                /* Acotado por la bodega: antes el UNION materializaba las dos
                   tablas completas (invmovdetnvdet e invmovdet_opdetregprod) y
                   MySQL lo reevaluaba por cada fila de invmovdet de la bodega. */
                SELECT n.invmovdet_id, n.notaventadetalle_id, NULL AS opdetregprod_id
                  FROM invmovdetnvdet n
                 INNER JOIN invmovdet i1 ON i1.id = n.invmovdet_id
                                        AND i1.invbodegaproducto_id = $aux_ibp
                UNION
                SELECT l.invmovdet_id, l.notaventadetalle_id, l.opdetregprod_id
                  FROM invmovdet_opdetregprod l
                 INNER JOIN invmovdet i2 ON i2.id = l.invmovdet_id
                                        AND i2.invbodegaproducto_id = $aux_ibp
                 WHERE l.notaventadetalle_id IS NOT NULL
            ) v
            WHERE v.notaventadetalle_id <> $aux_nvdet
              /* Un lote ya reasignado lo cuenta la otra funcion. */
              AND (v.opdetregprod_id IS NULL OR NOT EXISTS (
                    SELECT 1 FROM prodreasignacion r
                     WHERE r.opdetregprod_id = v.opdetregprod_id
                       AND ISNULL(r.deleted_at) AND ISNULL(r.anulada_at)))
              /* Si el movimiento tambien es de este item, es suyo y no ajeno. */
              AND NOT EXISTS (
                    SELECT 1 FROM invmovdetnvdet n2
                     WHERE n2.invmovdet_id = v.invmovdet_id
                       AND n2.notaventadetalle_id = $aux_nvdet)
              AND NOT EXISTS (
                    SELECT 1 FROM invmovdet_opdetregprod l2
                     WHERE l2.invmovdet_id = v.invmovdet_id
                       AND l2.notaventadetalle_id = $aux_nvdet)";

        $aux_entradas = DB::select("
            SELECT IFNULL(SUM(imd.cant), 0) AS cant
            FROM   invmovdet imd
            INNER  JOIN invmov im ON im.id = imd.invmov_id
                                 AND ISNULL(im.deleted_at) AND ISNULL(im.staanul)
            WHERE  imd.invbodegaproducto_id = $aux_ibp
              AND  ISNULL(imd.deleted_at)
              AND  imd.id IN ($aux_ajenos)");

        /* ATAJO: sin entradas con dueno no hay nada comprometido y la consulta de
           abajo -la mas cara de las dos, 1 segundo en una bodega de alta rotacion
           porque recorre todos los invmovdet de la bodega- no cambia el resultado:
           las salidas solo SUMAN NEGATIVO y el total se acota con max(...,0).
           Hoy una sola bodega-producto de toda la base tiene movimientos con
           dueno, asi que esto evita el coste en todas las demas. */
        if ((float) ($aux_entradas[0]->cant ?? 0) <= 0) {
            $aux_cache[$aux_clave] = 0.0;

            return $aux_cache[$aux_clave];
        }

        /* Salidas que la suma de arriba no ve, porque no tienen dueno.

           SOLO los movimientos NEGATIVOS. invmovdet_bodsoldesp registra las dos
           patas del traspaso -la salida de la bodega y la entrada a Picking-, y
           en la bodega de destino la fila es POSITIVA: sumandola, el comprometido
           se inflaba y el propio dueno se quedaba sin su material. Medido: en la
           bodega-producto 41022 el movimiento 733327 (+300 sin dueno) le dejaba
           el disponible del item 80908 en 0 cuando le correspondian 300.
           Una entrada sin dueno es material de nadie: no compromete nada. */
        $aux_salidas = DB::select("
            SELECT IFNULL(SUM(imd.cant), 0) AS cant
            FROM   invmovdet imd
            INNER  JOIN invmovdet_bodsoldesp b ON b.invmovdet_id = imd.id
            INNER  JOIN despachosoldet_invbodegaproducto z
                        ON z.id = b.despachosoldet_invbodegaproducto_id AND ISNULL(z.deleted_at)
            INNER  JOIN despachosoldet dsd ON dsd.id = z.despachosoldet_id AND ISNULL(dsd.deleted_at)
            INNER  JOIN despachosol ds     ON ds.id  = dsd.despachosol_id  AND ISNULL(ds.deleted_at)
            INNER  JOIN invmov im ON im.id = imd.invmov_id
                                 AND ISNULL(im.deleted_at) AND ISNULL(im.staanul)
            WHERE  imd.invbodegaproducto_id = $aux_ibp
              AND  ISNULL(imd.deleted_at)
              AND  imd.cant < 0
              /* NOT EXISTS por id en vez de NOT IN sobre un UNION de las dos
                 tablas completas: asi se resuelve con el indice invmovdet_id. */
              AND  NOT EXISTS (
                     SELECT 1 FROM invmovdetnvdet n3
                      WHERE n3.invmovdet_id = imd.id)
              AND  NOT EXISTS (
                     SELECT 1 FROM invmovdet_opdetregprod l3
                      WHERE l3.invmovdet_id = imd.id
                        AND l3.notaventadetalle_id IS NOT NULL)");

        $aux_total = (float) ($aux_entradas[0]->cant ?? 0) + (float) ($aux_salidas[0]->cant ?? 0);

        /* Nunca negativo -un lote de OT libre entra sin dueno y sale con dueno,
           y ese saldo en negativo se comeria las reservas- ni mas que lo que hay
           fisicamente en la bodega. */
        $aux_ibpObj = InvBodegaProducto::find($aux_ibp);
        $aux_stock  = $aux_ibpObj ? (float) $aux_ibpObj->stock : 0;

        $aux_cache[$aux_clave] = round(min(max($aux_total, 0), max($aux_stock, 0)), 2);

        return $aux_cache[$aux_clave];
    }

    /**
     * Lo reservado que debe RESTARSE del saldo por producir.
     *
     * No todas las reservas restan. Una reserva resta solo si su compromiso NO
     * esta ya contado en el pendiente por despachar, o se castigaria dos veces
     * la misma necesidad:
     *
     *   sin nota de venta (para un cliente a secas)   -> RESTA
     *       nadie mas la esta contando
     *   con nota de venta que sigue pendiente         -> NO resta
     *       esa necesidad ya esta dentro del pendiente; la reserva solo aparta
     *       stock para cubrirla
     *   con nota de venta despachada o cerrada        -> RESTA
     *       salio del pendiente pero el stock sigue apartado
     *
     * El criterio de "sigue pendiente" es el mismo que usa el calculo del
     * pendiente por despachar: aprobada (aprobstatus 1 o 3), no anulada, sin
     * despacho terminado, no cerrada, y con cantidad sin despachar.
     */
    public static function reservadoQueResta($producto_id, $sucursal_id)
    {
        if (!self::tablasListas()) { return 0; }
        return (float) self::vigentes()
            ->join('invbodegaproducto as ibp', 'ibp.id', '=', 'stockreserva.invbodegaproducto_id')
            ->join('invbodega as b', 'b.id', '=', 'ibp.invbodega_id')
            ->where('ibp.producto_id', (int) $producto_id)
            ->where('b.sucursal_id', (int) $sucursal_id)
            ->where(function ($q) {
                /* Las que no apuntan a ningun item siempre restan. */
                $q->whereNull('stockreserva.notaventadetalle_id')
                  /* Y las que apuntan a uno que YA NO cuenta como pendiente. */
                  ->orWhereRaw("NOT EXISTS (
                        SELECT 1
                          FROM notaventadetalle nvd
                          INNER JOIN notaventa nv ON nv.id = nvd.notaventa_id
                          LEFT JOIN vista_sumorddespxnvdetid od ON od.notaventadetalle_id = nvd.id
                         WHERE nvd.id = stockreserva.notaventadetalle_id
                           AND ISNULL(nvd.deleted_at) AND ISNULL(nv.deleted_at)
                           AND ISNULL(nv.anulada) AND ISNULL(nv.findespacho)
                           AND nv.aprobstatus IN (1,3)
                           AND nvd.notaventa_id NOT IN (SELECT notaventa_id FROM notaventacerrada
                                                         WHERE ISNULL(deleted_at))
                           AND nvd.cant > IFNULL(od.cantdesp, 0)
                    )");
            })
            ->sum('stockreserva.cant');
    }

    /**
     * Texto de para quien es la reserva, para mostrar en pantalla.
     */
    public function getDestinoAttribute()
    {
        $aux_txt = [];
        if ($this->cliente_id and $this->cliente) {
            $aux_txt[] = $this->cliente->razonsocial;
        }
        if ($this->notaventadetalle_id and $this->notaventadetalle) {
            $aux_txt[] = 'NV ' . $this->notaventadetalle->notaventa_id;
        }
        return count($aux_txt) ? implode(' — ', $aux_txt) : '—';
    }

    /**
     * Estado para mostrar: el orden de las comprobaciones importa, porque una
     * reserva liberada y ademas vencida se informa como liberada, que es lo que
     * de verdad le paso.
     */
    public function getEstadoAttribute()
    {
        if ($this->anulada_at) {
            return 'Liberada';
        }
        if ($this->consumida_at) {
            return 'Cumplida';
        }
        if ($this->fechavence < date('Y-m-d')) {
            return 'Vencida';
        }
        return 'Vigente';
    }

    /**
     * Que hay en bodega para un item que todavia no tiene produccion asignada.
     *
     * Solo para informar. Un item que requiere fabricacion no puede despachar
     * este material: se fabrica a medida y nadie ha verificado que el stock de
     * bodega cumpla sus especificaciones. Una reserva a nombre del cliente dice
     * "guardalo para el", no "esto le sirve". La via para despacharlo es que
     * produccion le reasigne un lote, y ahi si hay alguien mirando material
     * identificado.
     *
     * Pero esconderlo tampoco ayuda: la pantalla decia "En proceso de
     * fabricacion" y quien hace la solicitud no tenia como saber que habia 300
     * unidades y cual era la salida.
     *
     * Devuelve [total, reservado_suyo, libre] sobre las bodegas de venta de la
     * sucursal. Con varias bodegas los numeros son aproximados por arriba -el
     * disponible por bodega descuenta el mismo lote repartido en cada una-,
     * suficiente para un aviso que no decide nada.
     */
    public static function loQuePodriaTomar($notaventadetalle_id, $sucursal_id)
    {
        if (!self::tablasListas()) { return ['total' => 0, 'reservado_suyo' => 0, 'libre' => 0]; }
        $aux_nvdet = DB::table('notaventadetalle as nvd')
            ->join('notaventa as nv', 'nv.id', '=', 'nvd.notaventa_id')
            ->where('nvd.id', (int) $notaventadetalle_id)
            ->select('nvd.producto_id', 'nv.cliente_id')
            ->first();

        $aux_vacio = ['total' => 0, 'reservado_suyo' => 0, 'libre' => 0];
        if (!$aux_nvdet) {
            return $aux_vacio;
        }

        $aux_ibps = DB::table('invbodegaproducto as ibp')
            ->join('invbodega as b', 'b.id', '=', 'ibp.invbodega_id')
            ->where('ibp.producto_id', $aux_nvdet->producto_id)
            ->where('b.tipo', 2)                 // solo bodegas de venta
            ->where('b.sucursal_id', (int) $sucursal_id)
            ->where('b.activo', 1)
            ->whereNull('ibp.deleted_at')
            ->whereNull('b.deleted_at')
            ->pluck('ibp.id');

        if (!count($aux_ibps)) {
            return $aux_vacio;
        }

        $aux_total = 0;
        foreach ($aux_ibps as $aux_ibp) {
            $aux_total += (float) self::disponibleParaNvdet($aux_ibp, $notaventadetalle_id);
        }

        /* Lo apartado a su nombre: por su propia nota de venta, o por su cliente
           cuando la reserva se hizo antes de que la venta existiera. */
        $aux_suyo = (float) self::vigentes()
            ->whereIn('stockreserva.invbodegaproducto_id', $aux_ibps)
            ->where(function ($q) use ($notaventadetalle_id, $aux_nvdet) {
                $q->where('stockreserva.notaventadetalle_id', (int) $notaventadetalle_id);
                if ($aux_nvdet->cliente_id) {
                    $q->orWhere('stockreserva.cliente_id', $aux_nvdet->cliente_id);
                }
            })
            ->sum('stockreserva.cant');

        $aux_suyo = min($aux_suyo, $aux_total);

        return [
            'total'          => round($aux_total, 2),
            'reservado_suyo' => round($aux_suyo, 2),
            'libre'          => round(max($aux_total - $aux_suyo, 0), 2),
        ];
    }

    /**
     * Bodegas con stock reservado a nombre de este item o de su cliente.
     *
     * Sirve para que un item que requiere fabricacion pueda despachar material
     * apartado para el. Hace falta porque un producto cuyo stock entro por
     * inventario -ajustes, entradas manuales- no tiene ningun lote de
     * produccion, y sin lote no hay nada que reasignarle: quedaba bloqueado
     * para siempre aunque el material estuviera en bodega y apartado a su
     * nombre.
     *
     * Solo lo RESERVADO. El stock libre no entra: crear la reserva es un acto
     * deliberado -alguien eligio producto, cliente y cantidad- y esa es la
     * decision que habilita el despacho de un producto que se fabrica a
     * medida. Sin reserva, la pantalla sigue diciendo "En proceso de
     * fabricacion".
     *
     * Devuelve filas con la misma forma que las de $stockProdRows, mas la
     * marca es_reserva para que la pantalla sepa de donde salieron.
     */
    public static function bodegasReservadasParaNvdet($notaventadetalle_id)
    {
        if (!self::tablasListas()) { return []; }
        $aux_nvdet = DB::table('notaventadetalle as nvd')
            ->join('notaventa as nv', 'nv.id', '=', 'nvd.notaventa_id')
            ->where('nvd.id', (int) $notaventadetalle_id)
            ->select('nvd.producto_id', 'nv.cliente_id', 'nv.sucursal_id')
            ->first();

        if (!$aux_nvdet) {
            return [];
        }

        $aux_filas = self::vigentes()
            ->join('invbodegaproducto as ibp', 'ibp.id', '=', 'stockreserva.invbodegaproducto_id')
            ->join('invbodega as ib', 'ib.id', '=', 'ibp.invbodega_id')
            ->where('ibp.producto_id', $aux_nvdet->producto_id)
            ->where('ib.tipo', 2)                       // solo bodegas de venta
            ->where('ib.activo', 1)
            ->where('ib.sucursal_id', $aux_nvdet->sucursal_id)
            ->where(function ($q) use ($notaventadetalle_id, $aux_nvdet) {
                $q->where('stockreserva.notaventadetalle_id', (int) $notaventadetalle_id);
                if ($aux_nvdet->cliente_id) {
                    $q->orWhere('stockreserva.cliente_id', $aux_nvdet->cliente_id);
                }
            })
            ->groupBy('ibp.id', 'ib.id', 'ib.sucursal_id')
            ->select(
                'ib.id as invbodega_id',
                'ibp.id as invbodegaproducto_id',
                'ib.nombre as bodega_nombre',
                'ib.nomabre as bodega_nomabre',
                'ib.sucursal_id as bodega_sucursal_id',
                DB::raw('SUM(stockreserva.cant) as cant_prod'),
                'ibp.stock as stock_bodega'
            )->get();

        $aux_res = [];
        foreach ($aux_filas as $aux_f) {
            /* Lo reservado no puede superar lo que hay: una reserva vieja sobre
               stock ya despachado no habilita material que no existe. */
            $aux_f->cant_prod  = round(min((float) $aux_f->cant_prod, (float) $aux_f->stock_bodega), 2);
            $aux_f->es_reserva = true;
            if ($aux_f->cant_prod > 0) {
                $aux_res[] = $aux_f;
            }
        }

        return $aux_res;
    }
}
