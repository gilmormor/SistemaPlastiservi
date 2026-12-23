<?php

namespace App\Models;

use App\Models\Seguridad\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpDetRegProdTemp extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "opdetregprodtemp";
    /**
     * Campos de cantidad/UM — semantica:
     *   cantent              Cantidad entrada al proceso (en unidadmedidaent_id)
     *   unidadmedidaent_id   UM de entrada (tipicamente kg)
     *   kgent                Kg entrada al proceso (input de la etapa anterior / MP)
     *   kgprod               Kg producidos (salida real) = kgent - kgscrap
     *   kgscrap              Kg descartados en este registro
     *   cantprod             Cantidad producida (en unidadmedidasal_id).
     *                        0 mientras la UM salida (rollo/bolsa/pieza) no se cierra.
     *   unidadmedidasal_id   UM de salida (rollo, bolsa, pieza, kg, etc.)
     *
     * Invariante: kgent = kgprod + kgscrap
     */
    protected $fillable = [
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
     * No es lo mismo que el usuario: a una maquina se entra con un usuario
     * compartido por turno -"extrusion", "mezclas"- y quien responde del
     * registro es el operario que se identifica dentro. Para decir quien tiene
     * un lote apartado hace falta el operario, no el usuario.
     */
    public function operario()
    {
        /* withTrashed: Operario usa SoftDeletes, asi que sin esto un operario
           dado de baja dejaria el nombre vacio y el texto caeria al usuario
           -el compartido del turno-, que es justo lo que se quiere evitar. El
           historial tiene que seguir diciendo quien hizo el registro. Ademas
           las otras dos pantallas que lo nombran (aprobacion del supervisor y
           etapa externa) leen por SQL crudo y si lo muestran: sin esto darian
           respuestas distintas para el mismo registro. */
        return $this->belongsTo(Operario::class)->withTrashed();
    }

    // Valores de campos adicionales ingresados en este registro temporal
    public function campovalues()
    {
        return $this->hasMany(OpDetRegProdTempCampoVal::class, 'opdetregprodtemp_id');
    }

    // Trazabilidad entre etapas: lotes de la etapa anterior reservados por este temp (FIFO)
    public function origenes()
    {
        return $this->hasMany(OpDetRegProdTempOrigen::class, 'opdetregprodtemp_id');
    }

    /**
     * Maquina con la que el operario registro esta produccion.
     *
     * La tabla se venia manejando suelta -se borra y se recrea al editar-, sin
     * relacion en el modelo. Hace falta una para que el log de cambios pueda
     * comparar la maquina antes y despues: guardarLogCambioModelo() lee las
     * relaciones cargadas del modelo. Es hasMany y no hasOne porque la tabla
     * admite varias filas por registro, aunque hoy se escriba una sola.
     */
    public function maquinas()
    {
        return $this->hasMany(OpDetRegProdTempMaq::class, 'opdetregprodtemp_id');
    }

    /**
     * Busca el primer registro bloqueante DENTRO DEL MISMO ROLLO del opdet_id dado.
     *
     * Concepto de "mismo rollo": un rollo es la secuencia de registros que termina cuando
     * aparece uno con cantprod>0 (cerrador). Dos registros estan en el mismo rollo cuando
     * no existe un cerrador entre ellos. El filtro NOT EXISTS implementa exactamente eso.
     *
     * NOTA: Se asume opdet_id => maquina_id 1:1 (hoy hay una sola fila por opdet_id en
     * opdetmaquina). Cuando un opdet pueda tener varias maquinas, habra que agregar
     * maquina_id como campo propio en opdetregprodtemp y filtrar por el.
     *
     * @param int    $opdet_id    opdet_id comun
     * @param int    $id_actual   id del registro en cuestion
     * @param string $direccion   'anterior' o 'posterior'
     * @param \Closure $filtroEstado Aplicar filtros adicionales (ej. aprobstatus)
     * @return OpDetRegProdTemp|null
     */
    public static function buscarEnMismoRollo($opdet_id, $id_actual, $direccion, \Closure $filtroEstado)
    {
        $q = self::where('opdet_id', $opdet_id)->whereNull('deleted_at');
        if ($direccion === 'anterior') {
            $q->where('id', '<', $id_actual);
            // Mismo rollo que $id_actual: no hay cerrador con id >= M.id Y id < $id_actual.
            $q->whereRaw(
                "NOT EXISTS (SELECT 1 FROM opdetregprodtemp C
                    WHERE C.opdet_id = ?
                      AND C.id >= opdetregprodtemp.id
                      AND C.id < ?
                      AND IFNULL(C.cantprod,0) > 0
                      AND C.deleted_at IS NULL)",
                [$opdet_id, $id_actual]
            );
            $q->orderBy('id', 'asc');
        } else { // 'posterior'
            $q->where('id', '>', $id_actual);
            // Mismo rollo: no hay cerrador con id >= $id_actual Y id < M.id.
            $q->whereRaw(
                "NOT EXISTS (SELECT 1 FROM opdetregprodtemp C
                    WHERE C.opdet_id = ?
                      AND C.id >= ?
                      AND C.id < opdetregprodtemp.id
                      AND IFNULL(C.cantprod,0) > 0
                      AND C.deleted_at IS NULL)",
                [$opdet_id, $id_actual]
            );
            $q->orderBy('id', 'desc');
        }
        $filtroEstado($q);
        return $q->first();
    }
}
