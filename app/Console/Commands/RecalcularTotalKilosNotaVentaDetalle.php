<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalcularTotalKilosNotaVentaDetalle extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notaventa:recalcular-totalkilos';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pobla peso y totalkilos en notaventadetalle donde estan vacios, usando acuerdotecnico.at_peso. Idempotente: se puede ejecutar las veces que sea necesario.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        /* Los productos con acuerdo tecnico no guardaban el peso en la nota de
           venta: peso y totalkilos quedaban en 0. Hoy el codigo ya los graba,
           pero lo historico sigue vacio y la pantalla de OT desde nota de venta
           lee de ahi, asi que el campo Kg sale sin valor.

           Se resuelve con DOS SENTENCIAS SQL y no recorriendo modelos: en el
           hosting el memory_limit del CLI es de 32 MB y cargar los registros uno
           a uno reventaba a mitad -en la marcha blanca del 01/12/2026 habia
           23.217 pendientes-. Asi tambien tarda segundos en vez de minutos.

           El JOIN a acuerdotecnico equivale al hasOne del modelo: no hay ningun
           producto con mas de un acuerdo tecnico activo.

           NO se toca updated_at a proposito: esto rellena un dato derivado que
           faltaba, no es una edicion del usuario, y no tiene por que alterar el
           control de edicion concurrente de 23.000 filas. */

        $aux_sinKilos = DB::selectOne("SELECT COUNT(*) AS n FROM notaventadetalle
            WHERE (totalkilos = 0 OR totalkilos IS NULL) AND deleted_at IS NULL")->n;
        $aux_sinPeso = DB::selectOne("SELECT COUNT(*) AS n FROM notaventadetalle
            WHERE (peso = 0 OR peso IS NULL) AND deleted_at IS NULL")->n;

        /* 1) Los kilos. Si la linea YA trae su peso unitario se usa ESE y no el
              del acuerdo tecnico: si no, peso y totalkilos se contradirian
              -peso por cantidad daria otra cosa-, que es peor que dejarlo vacio.
              El at_peso solo manda cuando no hay peso. */
        $aux_kilos = DB::update("
            UPDATE notaventadetalle d
              INNER JOIN acuerdotecnico a
                 ON a.producto_id = d.producto_id
                AND a.deleted_at IS NULL
                AND a.at_peso > 0
               SET d.totalkilos = d.cant * IF(d.peso > 0, d.peso, a.at_peso)
             WHERE d.deleted_at IS NULL
               AND (d.totalkilos = 0 OR d.totalkilos IS NULL)");

        /* 2) El peso unitario, solo donde falta. Un peso ya guardado puede venir
              de una nota de venta antigua, incluso facturada, y el at_peso de hoy
              puede ser otro: pisarlo cambiaria los kilos de documentos emitidos.

              Si la linea YA tiene kilos, su peso unitario es kilos / cantidad y
              NO el at_peso de hoy. Ponerle el del acuerdo tecnico dejaba peso y
              totalkilos contradiciendose: en la prueba sobre datos reales eso
              creaba 209 lineas donde cantidad x peso no daba el total. El
              at_peso solo manda cuando la linea no tiene kilos de los que
              deducirlo. */
        $aux_pesos = DB::update("
            UPDATE notaventadetalle d
              INNER JOIN acuerdotecnico a
                 ON a.producto_id = d.producto_id
                AND a.deleted_at IS NULL
                AND a.at_peso > 0
               SET d.peso = ROUND(IF(d.totalkilos > 0 AND d.cant > 0, d.totalkilos / d.cant, a.at_peso), 10)
             WHERE d.deleted_at IS NULL
               AND (d.peso = 0 OR d.peso IS NULL)");

        /* 3) Recortar a 10 decimales los pesos que ya esten guardados con mas.
              notaventadetalle.peso es un double SIN escala, asi que se traga
              todos los decimales que salgan de dividir kilos entre cantidad
              -se vieron valores de 16-, mientras que acuerdotecnico.at_peso es
              double(15,10). Se iguala a esa precision, que es la del dato de
              origen. Solo recorta: no cambia el valor significativo, y MySQL no
              cuenta como modificadas las filas que quedan igual. */
        $aux_redondeados = DB::update("
            UPDATE notaventadetalle
               SET peso = ROUND(peso, 10)
             WHERE deleted_at IS NULL
               AND peso > 0
               AND peso <> ROUND(peso, 10)");

        $aux_quedan = DB::selectOne("SELECT COUNT(*) AS n FROM notaventadetalle
            WHERE (totalkilos = 0 OR totalkilos IS NULL OR peso = 0 OR peso IS NULL)
              AND deleted_at IS NULL")->n;

        $this->info("Antes: $aux_sinKilos sin totalkilos, $aux_sinPeso sin peso");
        $this->info("Poblados: $aux_kilos totalkilos, $aux_pesos peso");
        $this->info("Pesos recortados a 10 decimales: $aux_redondeados");
        $this->info("Quedan sin poblar: $aux_quedan (sin acuerdo tecnico o con at_peso en 0)");
    }
}
