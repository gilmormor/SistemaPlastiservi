<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Corrige los slug de permiso que no siguen el estandar del sistema.
 *
 * EL ESTANDAR: el slug se deriva del nombre, no se inventa. Lo genera el
 * mantenedor de permisos en
 * public/assets/pages/scripts/admin/permiso/crear.js:
 *
 *     slug = nombre.toLowerCase().replace(/ /g, '-')
 *
 * Es decir: minusculas y los espacios cambiados por guiones. Nada mas: no quita
 * acentos ni signos. Por eso los nombres se escriben SIN tilde.
 *
 * QUE PASO: 26 permisos del Modulo Produccion / Control de Calidad se crearon
 * con un slug escrito a mano que no sale del nombre ('Ver Tarja de Pallet' con
 * slug 'ver-tarja-regprod', por ejemplo). Quedaron dos criterios conviviendo en
 * la misma tabla y el permiso no se encuentra por su nombre.
 *
 * QUE NO TOCA, Y POR QUE: los cinco permisos de 'Usu Aprob Modulo'
 * (listar-usuaprobmodulo y sus hermanos) tambien se salen del estandar, pero YA
 * ESTAN EN PRODUCCION y hay roles colgando de ellos. Cambiarles el slug alli
 * dejaria sin acceso a quien lo tenga, porque can() busca por slug. Se quedan
 * como estan: el estandar aplica de aqui en adelante.
 *
 * SEGURO DE EJECUTAR VARIAS VECES: cada par se aplica solo si el slug viejo
 * todavia existe y el nuevo no. Si ya se corrigio, no hace nada.
 *
 * LOS VINCULOS NO SE PIERDEN: permiso_rol apunta al id del permiso, no al slug,
 * asi que un UPDATE del slug conserva los roles que ya lo tenian asignado.
 *
 * Ejecutar: php artisan db:seed --class=CorregirSlugPermisoSeeder --force
 */
class CorregirSlugPermisoSeeder extends Seeder
{
    /**
     * slug viejo => [slug nuevo, nombre esperado].
     *
     * El nombre se deja escrito aqui para poder avisar si en esta base el
     * permiso se llama de otra forma: en ese caso el slug correcto seria otro y
     * corregirlo a ciegas lo dejaria mal de nuevo.
     */
    private $pares = [
        // Parametros de Control de Calidad
        'listar-ccparam'                    => ['listar-parametros-cc', 'Listar Parametros CC'],
        'actualizar-ccparam'                => ['actualizar-parametros-cc', 'Actualizar Parametros CC'],
        'listar-ccparam-apsucetapaprod'     => ['listar-param-cc-por-etapa', 'Listar Param CC por Etapa'],
        'guardar-ccparam-apsucetapaprod'    => ['guardar-param-cc-por-etapa', 'Guardar Param CC por Etapa'],
        'actualizar-ccparam-apsucetapaprod' => ['actualizar-param-cc-por-etapa', 'Actualizar Param CC por Etapa'],
        'eliminar-ccparam-apsucetapaprod'   => ['eliminar-param-cc-por-etapa', 'Eliminar Param CC por Etapa'],
        // Muestras de Control de Calidad
        'listar-ccregistmuestra'            => ['listar-muestras-cc', 'Listar Muestras CC'],
        'crear-ccregistmuestra'             => ['crear-muestra-cc', 'Crear Muestra CC'],
        'ver-ccregistmuestra'               => ['ver-muestra-cc', 'Ver Muestra CC'],
        'liberar-ccregistmuestra'           => ['liberar-muestra-cc', 'Liberar Muestra CC'],
        'anular-ccregistmuestra'            => ['anular-muestra-cc', 'Anular Muestra CC'],
        'supervisar-ccregistmuestra'        => ['supervisar-cc-muestras', 'Supervisar CC Muestras'],
        'listar-cc-muestra-desbloqueo'      => ['listar-cc-desbloqueo-muestras', 'Listar CC Desbloqueo Muestras'],
        'guardar-cc-muestra-desbloqueo'     => ['guardar-cc-desbloqueo-muestras', 'Guardar CC Desbloqueo Muestras'],
        'reporte-cc-lote'                   => ['reporte-cc-por-lote', 'Reporte CC por Lote'],
        // Etiquetas y tarja del registro de produccion
        'ver-etiqueta-regprod'              => ['ver-etiqueta-registro-produccion', 'Ver Etiqueta Registro Produccion'],
        'ver-tarja-regprod'                 => ['ver-tarja-de-pallet', 'Ver Tarja de Pallet'],
        // Aprobar registro de produccion por lote
        'listar-registro-produccion-aprobar-lote' => ['listar-aprobar-reg-prod-x-lote', 'Listar Aprobar Reg Prod x Lote'],
        // Proceso intermedio (etapa externa)
        'listar-etapa-externa'              => ['listar-proceso-intermedio', 'Listar Proceso Intermedio'],
        'crear-etapa-externa'               => ['crear-proceso-intermedio', 'Crear Proceso Intermedio'],
        // Reserva de stock
        'listar-stock-reserva'              => ['listar-reserva-de-stock', 'Listar Reserva de Stock'],
        'crear-stock-reserva'               => ['crear-reserva-de-stock', 'Crear Reserva de Stock'],
        'liberar-stock-reserva'             => ['liberar-reserva-de-stock', 'Liberar Reserva de Stock'],
        // Reasignacion de produccion
        'listar-prod-reasignacion'          => ['listar-reasignacion-produccion', 'Listar Reasignacion Produccion'],
        'crear-prod-reasignacion'           => ['crear-reasignacion-produccion', 'Crear Reasignacion Produccion'],
        // Reporte de saldo por producir
        'reporte-saldo-producir'            => ['reporte-saldo-por-producir', 'Reporte Saldo por Producir'],
    ];

    public function run()
    {
        $corregidos = 0;
        $yaEstaban  = 0;
        $noExisten  = 0;
        $avisos     = [];

        DB::transaction(function () use (&$corregidos, &$yaEstaban, &$noExisten, &$avisos) {
            foreach ($this->pares as $viejo => $datos) {
                list($nuevo, $nombreEsperado) = $datos;

                /* whereNull('deleted_at') en las tres consultas: la tabla permiso
                   usa borrado logico. Un permiso borrado con el slug nuevo
                   bloquearia la correccion como si estuviera ocupado, y uno
                   borrado con el slug viejo se renombraria para nada. */
                $permiso = DB::table('permiso')->whereNull('deleted_at')
                             ->where('slug', $viejo)->first();

                if (!$permiso) {
                    /* O ya se corrigio en una pasada anterior, o esta base nunca
                       tuvo ese permiso (no todas las bases tienen CC). */
                    if (DB::table('permiso')->whereNull('deleted_at')
                          ->where('slug', $nuevo)->exists()) {
                        $yaEstaban++;
                    } else {
                        $noExisten++;
                    }
                    continue;
                }

                /* El slug nuevo ya ocupado por OTRO permiso: no se pisa. Pasaria
                   si alguien creo el permiso a mano con el nombre correcto
                   mientras el viejo seguia ahi; hay que mirarlo a mano porque
                   habria que decidir cual de los dos se queda y mover sus roles. */
                $ocupado = DB::table('permiso')->whereNull('deleted_at')
                             ->where('slug', $nuevo)
                             ->where('id', '<>', $permiso->id)->first();
                if ($ocupado) {
                    $avisos[] = "'$nuevo' ya lo usa el permiso id {$ocupado->id} ({$ocupado->nombre}); "
                              . "el viejo '$viejo' (id {$permiso->id}) se deja sin tocar, revisar a mano";
                    continue;
                }

                /* El nombre manda sobre el slug. Si en esta base el permiso se
                   llama distinto, el slug correcto seria otro: se avisa en vez
                   de imponer el de aqui. */
                if ($permiso->nombre !== $nombreEsperado) {
                    $avisos[] = "id {$permiso->id} se llama '{$permiso->nombre}' y no '$nombreEsperado'; "
                              . "se corrige igual a '$nuevo', revisar si el nombre es el bueno";
                }

                DB::table('permiso')->where('id', $permiso->id)->update([
                    /* El nombre tambien se normaliza: el de la base puede traer
                       la tilde que obligaba a un slug acentuado. */
                    'nombre'     => $nombreEsperado,
                    'slug'       => $nuevo,
                    'updated_at' => now(),
                ]);
                $corregidos++;
            }
        });

        $this->command->info("Slugs de permiso corregidos: $corregidos");
        $this->command->line("  ya estaban bien: $yaEstaban");
        $this->command->line("  no existen en esta base: $noExisten");
        foreach ($avisos as $a) {
            $this->command->warn('  ' . $a);
        }

        $this->verificar();
    }

    /**
     * Deja a la vista lo que quede fuera del estandar DESPUES de corregir, para
     * no tener que ir a mirarlo a la base. Los cinco de 'usuaprobmodulo' salen
     * aqui y es lo esperado: estan en produccion y no se tocan.
     */
    private function verificar()
    {
        $fuera = DB::table('permiso')
            ->whereNull('deleted_at')
            ->whereRaw("BINARY slug <> BINARY LOWER(REPLACE(nombre,' ','-'))")
            ->orderBy('id')
            ->get(['id', 'nombre', 'slug']);

        if ($fuera->isEmpty()) {
            $this->command->info('  no queda ningun permiso fuera del estandar');
            return;
        }

        $this->command->line('  siguen fuera del estandar (' . $fuera->count() . '):');
        foreach ($fuera as $p) {
            $this->command->line("    id {$p->id}  {$p->nombre}  ->  {$p->slug}");
        }
    }
}
