<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Cuando el cliente esta bloqueado por deuda o por limite de credito, cobranza
 * habilita una NOTA DE VENTA concreta (clientedesbloqueado) y marca los modulos
 * donde se permite seguir procesando. Esa habilitacion es un comodin de un solo
 * uso por modulo: en cuanto el modulo la usa, se borra.
 *
 * El problema que resuelve este servicio: la habilitacion se concede a la nota
 * de venta entera, pero los modulos de produccion la consumian en el PRIMER
 * item. Una nota de venta con tres items quedaba bloqueada tras procesar uno, y
 * cobranza tenia que habilitarla otra vez por cada item restante.
 *
 * Aqui vive la respuesta a "queda algo por hacer en esta nota de venta?", una
 * sola vez, para que los dos modulos que la consumen no tengan cada uno su
 * propia version del mismo calculo.
 *
 * Decidido con el usuario el 15/12/2026: un item que todavia no llego al modulo
 * cuenta como pendiente. La habilitacion se conserva hasta que pase el ultimo.
 */
class HabilitacionNvService
{
    /**
     * Queda algo por ENVIAR a programacion (modulo 34)?
     */
    public function quedaPorEnviar($notaventa_id)
    {
        if (empty($notaventa_id)) {
            return true; // no se gasta lo que no se puede verificar
        }

        /* Items ya en una OT que no terminaron de enviarse. Se mira su
           sta_envprog, la misma definicion que usa el listado de la pantalla. */
        $aux = DB::selectOne("
            SELECT COUNT(*) AS pendientes
              FROM otdet od
             INNER JOIN ot              ON ot.id  = od.ot_id     AND ot.deleted_at IS NULL
             INNER JOIN otnotaventa onv ON onv.ot_id = ot.id     AND onv.deleted_at IS NULL
             WHERE onv.notaventa_id        = ?
               AND od.requiere_fabricacion = 1
               AND (od.sta_envprog IS NULL OR od.sta_envprog <> 2)
               AND od.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM otanul an
                                WHERE an.ot_id = ot.id AND an.deleted_at IS NULL)
        ", [$notaventa_id]);
        if ($aux && $aux->pendientes > 0) {
            return true;
        }

        return $this->hayLineaSinOt($notaventa_id);
    }

    /**
     * Queda algo por PROGRAMAR o por cerrar (modulo 35)?
     *
     * Un item sigue pendiente mientras no este cerrado (otdetcerr), que es
     * justo cuando deja de aparecer en la pantalla de programacion. Cuenta
     * tambien lo que todavia no se envio: la habilitacion dura hasta que se
     * programa y se cierra lo ultimo de la nota de venta.
     */
    public function quedaPorProgramar($notaventa_id)
    {
        if (empty($notaventa_id)) {
            return true;
        }

        $aux = DB::selectOne("
            SELECT COUNT(*) AS pendientes
              FROM otdet od
             INNER JOIN ot              ON ot.id  = od.ot_id     AND ot.deleted_at IS NULL
             INNER JOIN otnotaventa onv ON onv.ot_id = ot.id     AND onv.deleted_at IS NULL
             WHERE onv.notaventa_id        = ?
               AND od.requiere_fabricacion = 1
               -- requiere_fabricacion lo exige tambien el modulo 34 antes de
               -- escribir sta_envprog, asi que aqui no deja fuera nada que la
               -- pantalla de programacion muestre (medido: 0 items). Si alguna
               -- vez se quita ese filtro en el modulo 34, revisar esta linea.
               AND od.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM otdetcerr oc
                                WHERE oc.otdet_id = od.id AND oc.deleted_at IS NULL)
               AND NOT EXISTS (SELECT 1 FROM otcerr oc2
                                WHERE oc2.ot_id = ot.id AND oc2.deleted_at IS NULL)
               AND NOT EXISTS (SELECT 1 FROM otanul an
                                WHERE an.ot_id = ot.id AND an.deleted_at IS NULL)
        ", [$notaventa_id]);
        if ($aux && $aux->pendientes > 0) {
            return true;
        }

        return $this->hayLineaSinOt($notaventa_id);
    }

    /**
     * Lineas de la nota de venta que requieren fabricacion, todavia no tienen
     * OT y conservan saldo por fabricar.
     *
     * El saldo NO se compara contra notaventadetalle.cant: la OT no se crea con
     * esa cantidad sino con el saldo (cant + cantext - lo ya solicitado a
     * despacho, ver otnv/form.blade.php), y una linea del todo solicitada ni
     * siquiera entra en la OT. Comparar contra cant dejaba la habilitacion viva
     * para siempre en toda linea con solicitud previa -69.476 de 80.493 lineas
     * de la base-, es decir el candado financiero no volvia a cerrarse.
     *
     * Lo solicitado se lee de vista_sumsoldespdet, que es de donde lo lee la
     * propia OT: una sola definicion del numero. El enlace linea a linea sale
     * de otdetnvdet, la tabla puente que escribe OtNvController.
     */
    private function hayLineaSinOt($notaventa_id)
    {
        $aux = DB::selectOne("
            SELECT COUNT(*) AS pendientes
              FROM notaventadetalle nvd
              LEFT  JOIN notaventadetalleext ext ON ext.notaventadetalle_id = nvd.id
              LEFT  JOIN vista_sumsoldespdet vsd ON vsd.notaventadetalle_id = nvd.id
             WHERE nvd.notaventa_id         = ?
               AND nvd.requiere_fabricacion = 1
               AND nvd.deleted_at IS NULL
               AND (nvd.cant + COALESCE(ext.cantext,0) - COALESCE(vsd.cantsoldesp,0)) > 0.001
               AND NOT EXISTS (
                     SELECT 1
                       FROM otdetnvdet odn
                      INNER JOIN otdet od2 ON od2.id = odn.otdet_id AND od2.deleted_at IS NULL
                      INNER JOIN ot ot2    ON ot2.id = od2.ot_id    AND ot2.deleted_at IS NULL
                      WHERE odn.notaventadetalle_id = nvd.id
                        AND odn.deleted_at IS NULL
                        AND NOT EXISTS (SELECT 1 FROM otanul an2
                                         WHERE an2.ot_id = ot2.id AND an2.deleted_at IS NULL))
        ", [$notaventa_id]);

        return $aux && $aux->pendientes > 0;
    }
}
