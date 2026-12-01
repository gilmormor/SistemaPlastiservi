<?php

namespace App\Console\Commands;

use App\Models\NotaVentaDetalle;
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
    protected $description = 'Recalcula totalkilos en notaventadetalle donde vale 0, usando acuerdotecnico.at_peso. Idempotente: se puede ejecutar las veces que sea necesario.';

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
        /* Misma logica que la migracion 2025_02_05_111144_add_at_peso_to_acuerdotecnico_table,
           extraida a un comando para poder re-ejecutarla despues del merge de ramas,
           ya que produccion sigue generando registros con totalkilos = 0.

           Tambien se pobla PESO -el peso unitario- y no solo totalkilos: la pantalla
           de OT lo necesita, y aunque sabe deducirlo dividiendo totalkilos entre la
           cantidad, el dato queda mejor guardado que calculado. Por eso la seleccion
           incluye los que ya tienen kilos pero no peso. */
        $sql = "SELECT id
        FROM notaventadetalle
        WHERE (totalkilos = 0 OR totalkilos IS NULL OR peso = 0 OR peso IS NULL)
        AND isnull(notaventadetalle.deleted_at)";
        $nvdets = DB::select($sql);

        $actualizados = 0;
        $omitidos = 0;
        $aux_kilos = 0;
        $aux_pesos = 0;
        foreach ($nvdets as $nvdet) {
            $nvdetr = NotaVentaDetalle::findOrFail($nvdet->id);
            if(isset($nvdetr->producto) and isset($nvdetr->producto->acuerdotecnico) and $nvdetr->producto->acuerdotecnico->at_peso > 0){
                $aux_atpeso = $nvdetr->producto->acuerdotecnico->at_peso;
                $aux_cambio = false;

                /* Si la linea YA trae su peso unitario, los kilos se calculan con ese
                   y no con el del acuerdo tecnico: si no, quedarian peso y totalkilos
                   contradiciendose -peso x cantidad daria otra cosa-, que es peor que
                   dejar el campo vacio. El at_peso solo manda cuando no hay peso. */
                $aux_peso = $nvdetr->peso > 0 ? $nvdetr->peso : $aux_atpeso;

                /* Solo se rellena lo que esta vacio. Un peso ya guardado puede venir
                   de una nota de venta antigua, incluso facturada, y el at_peso de hoy
                   puede ser otro: pisarlo cambiaria los kilos de documentos ya
                   emitidos. */
                if (!$nvdetr->totalkilos) {
                    $nvdetr->totalkilos = $nvdetr->cant * $aux_peso;
                    $aux_kilos++;
                    $aux_cambio = true;
                }
                if (!$nvdetr->peso) {
                    $nvdetr->peso = $aux_atpeso;
                    $aux_pesos++;
                    $aux_cambio = true;
                }

                if ($aux_cambio) {
                    $nvdetr->save();
                    $actualizados++;
                }
            }else{
                // Sin producto, sin acuerdo técnico o at_peso en 0: no se puede calcular
                $omitidos++;
            }
        }

        $this->info("Registros encontrados sin totalkilos o sin peso: " . count($nvdets));
        $this->info("Actualizados: $actualizados  (totalkilos: $aux_kilos, peso: $aux_pesos)");
        $this->info("Omitidos (sin AT o at_peso=0): $omitidos");
    }
}
