<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * POBLAR at_peso Y, CON EL, totalkilos Y peso DE LA NOTA DE VENTA
 *
 * Los productos con acuerdo tecnico no guardaban el peso en la nota de venta:
 * `notaventadetalle.peso` y `.totalkilos` quedaban en 0. Hoy el codigo ya los
 * guarda, pero lo historico sigue en cero, y la pantalla de OT desde nota de
 * venta lee de ahi: el campo Kg sale vacio y hay que teclearlo a mano.
 *
 * Esto ya se podia arreglar con dos comandos, pero habia que acordarse de
 * ejecutarlos -y en el orden correcto, porque el segundo necesita lo que deja
 * el primero-. Puestos aqui corren solos con `php artisan migrate`, que es lo
 * que siempre se ejecuta al desplegar, y Laravel se encarga de que no se
 * repitan.
 *
 * Los dos comandos son idempotentes y solo rellenan lo que esta vacio: no
 * pisan un peso ya guardado, que puede venir de una nota de venta antigua -o
 * facturada- cuyo acuerdo tecnico haya cambiado desde entonces.
 *
 * TARDA: recorre los registros uno a uno. En el ensayo sobre una copia de
 * produccion habia unos 9.000 pendientes.
 */
class PoblarAtpesoYTotalkilosNotaventadetalle extends Migration
{
    public function up()
    {
        /* Cuantos hay antes, para que quede dicho en la salida del deploy. */
        $aux_antes = DB::selectOne("SELECT COUNT(*) AS n FROM notaventadetalle
            WHERE (totalkilos = 0 OR totalkilos IS NULL OR peso = 0 OR peso IS NULL)
              AND deleted_at IS NULL");
        echo "  notaventadetalle sin peso o sin totalkilos: " . $aux_antes->n . PHP_EOL;

        /* El orden importa: recalcular-totalkilos necesita acuerdotecnico.at_peso,
           que es justo lo que puebla el primero. Al reves no actualiza nada. */
        echo "  poblando acuerdotecnico.at_peso..." . PHP_EOL;
        Artisan::call('acuerdotecnico:poblar-atpeso');
        echo Artisan::output();

        echo "  recalculando notaventadetalle..." . PHP_EOL;
        Artisan::call('notaventa:recalcular-totalkilos');
        echo Artisan::output();

        $aux_despues = DB::selectOne("SELECT COUNT(*) AS n FROM notaventadetalle
            WHERE (totalkilos = 0 OR totalkilos IS NULL OR peso = 0 OR peso IS NULL)
              AND deleted_at IS NULL");
        echo "  quedan sin poblar: " . $aux_despues->n
            . " (son los que no tienen acuerdo tecnico, como los de Los Pinos)" . PHP_EOL;
    }

    public function down()
    {
        /* No se revierte: devolver esos campos a cero seria perder el dato
           correcto, y no hay forma de saber cuales estaban en cero antes. */
    }
}
