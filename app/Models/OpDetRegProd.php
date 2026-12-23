<?php

namespace App\Models;

use App\Models\Seguridad\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpDetRegProd extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "opdetregprod";
    /**
     * Campos de cantidad/UM — semantica (identica a opdetregprodtemp):
     *   cantent              Cantidad entrada al proceso (en unidadmedidaent_id)
     *   unidadmedidaent_id   UM de entrada (tipicamente kg)
     *   kgent                Kg entrada al proceso (input de la etapa anterior / MP)
     *   kgprod               Kg producidos (salida real) = kgent - kgscrap
     *   kgscrap              Kg descartados en este registro
     *   cantprod             Cantidad producida (en unidadmedidasal_id)
     *   unidadmedidasal_id   UM de salida (rollo, bolsa, pieza, kg, etc.)
     *
     * Invariante: kgent = kgprod + kgscrap
     *
     * Los triggers vtrg_kgregprod_after_* de esta tabla suman cantprod/kgprod/kgscrap
     * a los totales agregados de opdet (opdet.cantprod, opdet.kgprod, opdet.kgscrap).
     */
    protected $fillable = [
        'opdetregprodtemp_id',
        'opdet_id',
        'etapaprod_id',
        'producto_id',
        'sucursal_id',
        'cantent',
        'unidadmedidaent_id',
        'kgent',
        'kgprod',
        'kgscrap',
        // kg sin respaldo en los lotes de origen; van dentro de kgprod
        'kgexceso',
        'cantprod',
        // unidades que representan los kilos, cuando la etapa entrega en kilos
        'cantunid',
        'cantunid_unidadmedida_id',
        'unidadmedidasal_id',
        'mtslineal',
        'es_muestra',
        'obs',
        'operario_id',
        'aprobstatus',
        'aprobusu_id',
        'aprobfechahora',
        'aprobobs',
        'usuario_id',
        'usuariodel_id',
    ];
    //RELACION INVERSA opdet
    public function opdet()
    {
        return $this->belongsTo(OpDet::class);
    }
    //RELACION INVERSA Usuario
    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
    /**
     * Operario que hizo el registro.
     *
     * Igual que en OpDetRegProdTemp: a la maquina se entra con un usuario
     * compartido por turno, asi que quien responde del lote es el operario.
     * withTrashed porque Operario usa SoftDeletes y un operario dado de baja
     * dejaria el nombre vacio en registros ya hechos.
     */
    public function operario()
    {
        return $this->belongsTo(Operario::class)->withTrashed();
    }

    //RELACION UM entrada
    public function unidadmedidaent()
    {
        return $this->belongsTo(UnidadMedida::class, 'unidadmedidaent_id');
    }
    //RELACION UM salida
    public function unidadmedidasal()
    {
        return $this->belongsTo(UnidadMedida::class, 'unidadmedidasal_id');
    }

    // Valores de campos adicionales del registro aprobado
    public function campovalues()
    {
        return $this->hasMany(OpDetRegProdCampoVal::class, 'opdetregprod_id');
    }

    // Muestras de Control de Calidad asociadas a este registro de producción
    public function ccregistmuestras()
    {
        return $this->hasMany(CcRegistMuestra::class, 'opdetregprod_id');
    }

    // Trazabilidad entre etapas: lotes de la etapa ANTERIOR de los que vino este registro
    public function origenes()
    {
        return $this->hasMany(OpDetRegProdOrigen::class, 'opdetregprod_id');
    }

    // Trazabilidad entre etapas: registros de la etapa SIGUIENTE que consumieron de este lote
    public function destinos()
    {
        return $this->hasMany(OpDetRegProdOrigen::class, 'opdetregprod_origen_id');
    }


    /* ------------------------------------------------------------------
       CODIGO DE LOTE: OT-OP-Lote. UNA SOLA DEFINICION.

       El "numero de lote" es el id de esta tabla: un correlativo que por si
       solo no dice de donde viene el material. Pedido en reunion: que el
       codigo sea OT-OP-Lote, para que se lea su origen y para que la OT y la
       OP funcionen como DIGITOS DE VERIFICACION cuando el operario lo escribe
       (si se equivoca en el numero de lote, las tres partes no cuadran).

       NO hay columna nueva ni dato guardado: el codigo se DERIVA de la cadena
       opdetregprod -> opdet -> op -> otdet. Guardarlo seria una segunda
       definicion del mismo numero, que es como empiezan las diferencias.

       Tres formas de usarlo, todas apoyadas en armarCodigo():
         - Eloquent:        $lote->codigo
         - Consultas SQL:   OpDetRegProd::sqlCodigo('otd.ot_id','od.op_id','rp.id')
         - Solo el id:      OpDetRegProd::codigoDeId(14)   (o codigosDeIds([...]))
       ------------------------------------------------------------------ */

    /* El separador en un solo sitio: cambiarlo aqui lo cambia en todo el sistema. */
    const SEP_LOTE = '-';

    /* El formato, en un solo sitio. Todo lo demas pasa por aqui. */
    public static function armarCodigo($aux_ot, $aux_op, $aux_lote)
    {
        /* Sin OT ni OP no se puede armar el codigo: se devuelve el numero de
           lote a secas en vez de un "--14" que no significa nada. Pasa con los
           lotes de una OP sin OT (produccion para stock). */
        if (!$aux_ot or !$aux_op) {
            return (string) $aux_lote;
        }
        return $aux_ot . self::SEP_LOTE . $aux_op . self::SEP_LOTE . $aux_lote;
    }

    /* La MISMA expresion para las consultas que arman el listado en SQL. Asi un
       DataTable no escribe su propio CONCAT y no se desvia del formato.
       Los parametros son nombres de columna ya resueltos por el llamador. */
    public static function sqlCodigo($aux_ot = 'otd.ot_id', $aux_op = 'od.op_id', $aux_lote = 'rp.id')
    {
        /* Solo nombres de columna, con la forma tabla.columna o columna. Esto no
           admite nada que venga de una peticion: el dia que una pantalla le pase
           un alias de un $request -el ordenamiento de un DataTable, por ejemplo-
           seria inyeccion directa en el selectRaw. Mejor que reviente aqui. */
        foreach ([$aux_ot, $aux_op, $aux_lote] as $aux_col) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', (string) $aux_col)) {
                throw new \InvalidArgumentException(
                    'sqlCodigo() solo acepta nombres de columna, recibio: ' . $aux_col);
            }
        }
        /* El 0 cuenta igual que el NULL, para no separarse de armarCodigo(): si
           una via dijera "1-0-14" y la otra "14", serian dos definiciones del
           mismo numero. */
        return "IF(" . $aux_ot . " IS NULL OR " . $aux_op . " IS NULL"
             . " OR " . $aux_ot . " = 0 OR " . $aux_op . " = 0, CAST(" . $aux_lote . " AS CHAR),"
             . " CONCAT(" . $aux_ot . ", '" . self::SEP_LOTE . "', " . $aux_op . ", '" . self::SEP_LOTE . "', " . $aux_lote . "))";
    }

    /* Accessor: $lote->codigo. Resuelve con UNA consulta por lote distinto (la
       cache solo evita repetirla). Una pantalla que pinte muchos lotes debe
       llamar antes a codigosDeIds() con todos los ids, o hara una consulta por
       fila. */
    public function getCodigoAttribute()
    {
        return self::codigoDeId($this->id);
    }

    /* Cache por peticion: una pantalla que pinta el mismo lote en varias filas
       no vuelve a preguntar. Se llena de una vez con codigosDeIds(). */
    protected static $aux_codigos = [];

    /* El codigo de un lote por su id. */
    public static function codigoDeId($aux_id)
    {
        $aux_id = (int) $aux_id;
        if (!$aux_id) { return ''; }
        if (!array_key_exists($aux_id, self::$aux_codigos)) {
            self::codigosDeIds([$aux_id]);
        }
        return isset(self::$aux_codigos[$aux_id]) ? self::$aux_codigos[$aux_id] : (string) $aux_id;
    }

    /* PRECARGA: los codigos de muchos lotes en UNA consulta. Una pantalla que
       pregunta lo mismo miles de veces se precarga, no se reescribe. */
    public static function codigosDeIds(array $aux_ids)
    {
        $aux_faltan = [];
        foreach ($aux_ids as $aux_i) {
            $aux_i = (int) $aux_i;
            if ($aux_i and !array_key_exists($aux_i, self::$aux_codigos)) { $aux_faltan[$aux_i] = $aux_i; }
        }
        if (count($aux_faltan)) {
            $aux_filas = \DB::table('opdetregprod as rp')
                ->leftJoin('opdet as od', 'od.id', '=', 'rp.opdet_id')
                ->leftJoin('op', 'op.id', '=', 'od.op_id')
                ->leftJoin('otdet as otd', 'otd.id', '=', 'op.otdet_id')
                ->whereIn('rp.id', array_values($aux_faltan))
                ->get(['rp.id', 'od.op_id', 'otd.ot_id']);
            foreach ($aux_filas as $aux_f) {
                self::$aux_codigos[(int) $aux_f->id] = self::armarCodigo($aux_f->ot_id, $aux_f->op_id, $aux_f->id);
            }
            /* Los que no aparecieron (borrados o inexistentes) se marcan igual,
               para no volver a consultarlos fila tras fila. */
            foreach ($aux_faltan as $aux_i) {
                if (!array_key_exists($aux_i, self::$aux_codigos)) { self::$aux_codigos[$aux_i] = (string) $aux_i; }
            }
        }
        $aux_res = [];
        foreach ($aux_ids as $aux_i) {
            $aux_i = (int) $aux_i;
            if ($aux_i) { $aux_res[$aux_i] = self::$aux_codigos[$aux_i]; }
        }
        return $aux_res;
    }

    /* La OT y la OP a las que pertenece un lote, para pintarlas o compararlas. */
    public static function otOpDeLote($aux_id)
    {
        $aux_f = \DB::table('opdetregprod as rp')
            ->leftJoin('opdet as od', 'od.id', '=', 'rp.opdet_id')
            ->leftJoin('op', 'op.id', '=', 'od.op_id')
            ->leftJoin('otdet as otd', 'otd.id', '=', 'op.otdet_id')
            ->where('rp.id', (int) $aux_id)
            ->first(['rp.id', 'od.op_id', 'otd.ot_id']);
        if (!$aux_f) { return null; }
        return ['ot' => $aux_f->ot_id, 'op' => $aux_f->op_id, 'lote' => (int) $aux_f->id];
    }

    /* Parte un codigo escrito o LEIDO CON LECTOR DE CODIGO DE BARRAS.
       El lector entrega todo de corrido en el primer campo, asi que hay que
       saber repartirlo. Tolera espacios y los separadores mas probables
       (guion, barra, punto), que es lo que un lector mal configurado puede
       entregar. Devuelve ['ot','op','lote'] o null si no son tres numeros. */
    public static function partesDeCodigo($aux_texto)
    {
        $aux_t = trim((string) $aux_texto);
        if ($aux_t === '') { return null; }
        $aux_p = preg_split('/[\s\-\/\.\_]+/', $aux_t);
        $aux_p = array_values(array_filter($aux_p, function ($aux_x) { return $aux_x !== ''; }));
        if (count($aux_p) != 3) { return null; }
        foreach ($aux_p as $aux_x) {
            if (!preg_match('/^\d+$/', $aux_x)) { return null; }
        }
        return ['ot' => (int) $aux_p[0], 'op' => (int) $aux_p[1], 'lote' => (int) $aux_p[2]];
    }

    /* VALIDACION CRUZADA. Devuelve [$lote, $error]: el lote solo si las tres
       partes corresponden de verdad entre si. Que la OT o la OP no cuadren no
       es un detalle cosmetico: significa que el operario esta mirando otra
       etiqueta, y el registro iria al lote equivocado. */
    /**
     * Busca un lote por lo que el usuario escribio, venga como numero o como
     * codigo OT-OP-Lote.
     *
     * EXISTE PARA NO TRUNCAR. Pasarle "2-2-16" a find() o a un WHERE id=... no
     * da error: MySQL lo convierte a 2 -solo deja un Warning 1292 que nadie
     * ve- y devuelve OTRO LOTE, de otro producto y otro cliente. Medido en la
     * base: WHERE id='2-2-16' devuelve el lote 2. Desde ahi se imprimen
     * planillas y etiquetas de paquete del material equivocado, y en
     * reasignacion se mueve produccion de un dueño a otro, todo sin un solo
     * mensaje de error.
     *
     * Por eso: si lo escrito lleva separadores se exigen las TRES partes y se
     * validan cruzadas (porCodigo); si es un numero limpio, se busca por id; y
     * cualquier otra cosa se rechaza. Nunca se castea a secas.
     *
     * Devuelve [$lote, $error]: uno de los dos siempre es null.
     */
    public static function porTexto($aux_texto, $aux_exigirCodigo = false)
    {
        $aux_texto = trim((string) $aux_texto);
        if ($aux_texto === '') {
            return [null, 'Escriba el codigo de lote.'];
        }

        /* Un numero limpio.
           En las PANTALLAS DE BUSQUEDA no vale ($aux_exigirCodigo): el lote se
           pide entero, OT-OP-Lote, para que las tres partes se comprueben entre
           si. Es el motivo de que el codigo exista: un numero suelto no dice de
           donde viene y nadie puede notar que se equivoco de lote.
           Si vale cuando el id lo manda el SISTEMA -un campo oculto, un enlace,
           un flujo que ya resolvio el lote-, que es donde no hay nada que
           verificar porque nadie lo escribio. */
        if (preg_match('/^\d+$/', $aux_texto)) {
            if ($aux_exigirCodigo) {
                return [null, 'Escriba el codigo completo del lote: OT' . self::SEP_LOTE
                            . 'OP' . self::SEP_LOTE . 'Lote (por ejemplo 1' . self::SEP_LOTE
                            . '1' . self::SEP_LOTE . '3). El numero solo no basta.'];
            }
            $aux_lote = self::find((int) $aux_texto);
            return $aux_lote ? [$aux_lote, null] : [null, 'No existe el lote ' . $aux_texto . '.'];
        }

        /* Con separadores: tienen que estar las tres partes y tienen que
           cuadrar entre si. Es la misma puerta que usa el registro por lote. */
        $aux_partes = self::partesDeCodigo($aux_texto);
        if ($aux_partes === null) {
            return [null, 'El codigo "' . $aux_texto . '" no tiene la forma OT' . self::SEP_LOTE
                        . 'OP' . self::SEP_LOTE . 'Lote.'];
        }
        return self::porCodigo($aux_partes['ot'], $aux_partes['op'], $aux_partes['lote']);
    }

    /**
     * El id que corresponde a lo que el usuario escribio en un FILTRO.
     *
     * Los filtros de las consultas hacen (int) sobre lo escrito, y ese (int)
     * de "2-2-16" es 2: el reporte saldria con el lote 2 y el usuario creeria
     * que esta viendo el 16. Aqui se resuelve con la misma puerta que el
     * resto (porTexto) y:
     *   - si lo escrito corresponde a un lote, devuelve su id;
     *   - si no corresponde a ninguno -una OT que no cuadra, basura-, devuelve
     *     0, que no casa con ninguna fila: el filtro sale vacio.
     * Vacio es la respuesta honesta; devolver las filas de OTRO lote no.
     */
    public static function idDeTexto($aux_texto, $aux_exigirCodigo = false)
    {
        list($aux_lote, $aux_error) = self::porTexto($aux_texto, $aux_exigirCodigo);
        return $aux_lote ? (int) $aux_lote->id : 0;
    }

    public static function porCodigo($aux_ot, $aux_op, $aux_lote)
    {
        /* CADA PARTE TIENE QUE SER UN NUMERO, y se comprueba ANTES de convertir.
           Un (int) directo TRUNCA en silencio: (int)"2-14" es 2 y (int)"14a" es 14.
           El operario que quiere el lote 214 y teclea "2-14" en la caja del lote
           se quedaria con el lote 2; si ese lote es de la misma OT y OP -lo
           normal, misma orden-, los digitos de verificacion CUADRAN y el registro
           se va al lote equivocado sin un solo aviso. Es justo el fallo que todo
           esto viene a evitar. */
        foreach ([$aux_ot, $aux_op, $aux_lote] as $aux_parte) {
            if (!preg_match('/^\s*\d+\s*$/', (string) $aux_parte)) {
                return [null, 'El codigo de lote solo lleva numeros, en tres partes: OT'
                              . self::SEP_LOTE . 'OP' . self::SEP_LOTE . 'Lote.'
                              . ' Revise lo que escribio.'];
            }
        }
        $aux_ot = (int) $aux_ot; $aux_op = (int) $aux_op; $aux_lote = (int) $aux_lote;
        if (!$aux_ot or !$aux_op or !$aux_lote) {
            return [null, 'Escriba las tres partes del codigo de lote: OT' . self::SEP_LOTE
                          . 'OP' . self::SEP_LOTE . 'Lote.'];
        }
        $aux_reg = self::find($aux_lote);
        if (!$aux_reg) {
            return [null, 'No existe el lote ' . $aux_lote . '.'];
        }
        $aux_real = self::otOpDeLote($aux_lote);
        if (!$aux_real or !$aux_real['ot'] or !$aux_real['op']) {
            return [null, 'El lote ' . $aux_lote . ' no tiene OT y OP asociadas, no se puede verificar.'];
        }
        /* Se nombra la parte que no cuadra, pero NO se dice cual es la correcta:
           el codigo tiene que venir de la etiqueta, no de adivinar en pantalla. */
        if ((int) $aux_real['ot'] != $aux_ot and (int) $aux_real['op'] != $aux_op) {
            return [null, 'El codigo no corresponde: la OT y la OP no son las del lote '
                          . $aux_lote . '. Revise la etiqueta.'];
        }
        if ((int) $aux_real['ot'] != $aux_ot) {
            return [null, 'El codigo no corresponde: la OT no es la del lote ' . $aux_lote
                          . '. Revise la etiqueta.'];
        }
        if ((int) $aux_real['op'] != $aux_op) {
            return [null, 'El codigo no corresponde: la OP no es la del lote ' . $aux_lote
                          . '. Revise la etiqueta.'];
        }
        return [$aux_reg, null];
    }

    /* Maquina en la que se produjo este lote. La elige el operario al registrar
       (puede no ser la programada en la OP) y pasa de opdetregprodtempmaq a
       opdetregprodmaq al aprobar. La etiqueta del lote la lee de aqui. */
    public function opdetregprodmaq()
    {
        return $this->hasOne(OpDetRegProdMaq::class, 'opdetregprod_id');
    }
}
