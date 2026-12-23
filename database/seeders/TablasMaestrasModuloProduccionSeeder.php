<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * TABLAS MAESTRAS DEL MODULO PRODUCCION
 *
 * Deja la configuracion con la que el modulo puede arrancar: etapas, el orden de
 * las etapas por area, maquinas, operarios, quien puede registrar en cada etapa,
 * los campos adicionales, los parametros de CC y las bodegas de produccion.
 *
 * Generado desde la base de desarrollo, que es la configuracion que de verdad se
 * usa. El volcado anterior venia de una copia vieja y traia tres diferencias que
 * habrian llegado a produccion: la etapa 6 se llamaba "x", creaba tres etapas de
 * prueba -Corte, Rebobinado y Etiquetado- con todo lo que colgaba de ellas, y
 * daba por existentes las bodegas de produccion sin crearlas.
 *
 * COMO TRATA LAS REFERENCIAS
 *
 * - Las tablas del modulo llegan VACIAS (las crean las migraciones), asi que sus
 *   ids fijos son seguros y la configuracion queda igual que en desarrollo.
 * - invbodega NO llega vacia: en produccion ya tiene bodegas y esos ids son otra
 *   cosa. Las bodegas de produccion se buscan POR NOMBRE y sucursal, se crean si
 *   faltan, y la relacion con la etapa usa el id que resulte.
 * - Lo que viene de fuera del modulo -persona, sucursal, areaproduccionsuc,
 *   unidadmedida- se comprueba antes: si no existe, la fila se SALTA con aviso.
 *   El seeder anterior se cortaba a la mitad ante el primer fallo y dejaba la
 *   configuracion incompleta sin que saltara nada evidente.
 *
 * Idempotente: no repite lo que ya este cargado. Se puede correr otra vez.
 */
class TablasMaestrasModuloProduccionSeeder extends Seeder
{
    /** Bodegas de produccion que el modulo necesita, buscadas por nombre. */
    const BODEGAS = [
        ['nombre' => 'Prod Materia Prima', 'nomabre' => 'MatPr', 'desc' => 'Prod Materia Prima', 'sucursal_id' => 1, 'activo' => 1, 'tipo' => 5, 'orden' => 1, 'usuario_id' => 1],
        ['nombre' => 'Prod Mezclado', 'nomabre' => 'Mezcl', 'desc' => 'Prod Mezclado', 'sucursal_id' => 1, 'activo' => 1, 'tipo' => 5, 'orden' => 2, 'usuario_id' => 1],
        ['nombre' => 'Prod Extrusion', 'nomabre' => 'Extru', 'desc' => 'Prod Extrusion', 'sucursal_id' => 1, 'activo' => 1, 'tipo' => 5, 'orden' => 3, 'usuario_id' => 1],
        ['nombre' => 'Prod Impresion', 'nomabre' => 'Impr', 'desc' => 'Prod Impresion', 'sucursal_id' => 1, 'activo' => 1, 'tipo' => 5, 'orden' => 4, 'usuario_id' => 1],
        ['nombre' => 'Prod Sellado', 'nomabre' => 'Sella', 'desc' => 'Prod Sellado', 'sucursal_id' => 1, 'activo' => 1, 'tipo' => 5, 'orden' => 5, 'usuario_id' => 1],
    ];

    /** Relacion etapa -> bodega, por nombre de bodega y no por id. */
    const RELACION_BODEGA = [
        ['id' => 19, 'apsucetapaprod_id' => 11, 'bodega_nombre' => 'Bodega', 'bodega_sucursal' => 1],
        ['id' => 21, 'apsucetapaprod_id' => 6, 'bodega_nombre' => 'Prod Materia Prima', 'bodega_sucursal' => 1],
        ['id' => 24, 'apsucetapaprod_id' => 9, 'bodega_nombre' => 'Prod Impresion', 'bodega_sucursal' => 1],
        ['id' => 25, 'apsucetapaprod_id' => 10, 'bodega_nombre' => 'Prod Sellado', 'bodega_sucursal' => 1],
        ['id' => 27, 'apsucetapaprod_id' => 8, 'bodega_nombre' => 'Prod Extrusion', 'bodega_sucursal' => 1],
        ['id' => 28, 'apsucetapaprod_id' => 7, 'bodega_nombre' => 'Prod Mezclado', 'bodega_sucursal' => 1],
    ];

    private $avisos = [];
    private $insertadas = 0;
    private $saltadas = 0;

    public function run()
    {
        $this->command->info('Tablas maestras del Modulo Produccion');

        /* ---------------------------------------------------------- etapaprod */
        $this->cargar('etapaprod', [], [
            ['id' => 1, 'nombre' => 'Materias primas', 'desc' => 'Programacion', 'usuario_id' => 1],
            ['id' => 2, 'nombre' => 'Mezclado', 'desc' => 'Mezclas', 'usuario_id' => 1],
            ['id' => 3, 'nombre' => 'Extrusion', 'desc' => 'Mezclado', 'usuario_id' => 1],
            ['id' => 4, 'nombre' => 'Impresion', 'desc' => 'Extrusion', 'usuario_id' => 1],
            ['id' => 5, 'nombre' => 'Sellado', 'desc' => 'Sellado', 'usuario_id' => 1],
            ['id' => 6, 'nombre' => 'Distribucion de inventario Producion', 'desc' => 'Distribucion de inventario Producion', 'usuario_id' => 1],
        ]);
        /* ---------------------------------------------------------- maquinagrupo */
        $this->cargar('maquinagrupo', [], [
            ['id' => 1, 'nombre' => 'Extrusora', 'desc' => 'Extrusora', 'usuario_id' => 1],
            ['id' => 2, 'nombre' => 'Impresora', 'desc' => 'Impresora', 'usuario_id' => 1],
            ['id' => 3, 'nombre' => 'Selladora', 'desc' => 'Selladora', 'usuario_id' => 1],
        ]);
        /* ---------------------------------------------------------- atributo */
        $this->cargar('atributo', [], [
            ['id' => 1, 'nombre' => 'Ancho', 'desc' => 'Ancho', 'usuario_id' => 1],
            ['id' => 2, 'nombre' => 'Largo', 'desc' => 'Largo', 'usuario_id' => 1],
        ]);
        /* ---------------------------------------------------------- operario */
        $this->cargar('operario', [], [
            ['id' => 1, 'nombre' => 'Pato', 'desc' => 'Pato', 'activo' => 0, 'usuario_id' => 1],
            ['id' => 2, 'nombre' => 'Luis Zúñiga', 'desc' => 'Luis Zúñiga', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 3, 'nombre' => 'Carlos Marileo', 'desc' => 'Carlos Marileo', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 4, 'nombre' => 'Gonzalo Campos', 'desc' => 'Prepadador de Mezclas', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 5, 'nombre' => 'Operario Mezclado', 'desc' => 'Operario Mezclado', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 6, 'nombre' => 'Hugo Fuentes', 'desc' => 'Hugo Fuentes', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 7, 'nombre' => 'Erwin', 'desc' => 'Erwin', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 8, 'nombre' => 'Mauricio Saldivia', 'desc' => 'Mauricio Saldivia', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 9, 'nombre' => 'Edison Contreras', 'desc' => 'Edison Contreras', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 10, 'nombre' => 'Luciano', 'desc' => 'Luciano', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 11, 'nombre' => 'Bernardo Robledo', 'desc' => 'Bernardo Robledo', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 12, 'nombre' => 'Rodrigo Huenchul', 'desc' => 'Rodrigo Huenchul', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 13, 'nombre' => 'Victor Moreira', 'desc' => 'Victor Moreira', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 14, 'nombre' => 'Carlos Painen', 'desc' => 'Carlos Painen', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 15, 'nombre' => 'Luis Espindola', 'desc' => 'Luis Espindola', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 16, 'nombre' => 'Richard Cornejo', 'desc' => 'Richard Cornejo', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 17, 'nombre' => 'Juan Pino', 'desc' => 'Juan Pino', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 18, 'nombre' => 'Roberto Gonzalez', 'desc' => 'Roberto Gonzalez', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 19, 'nombre' => 'Pablo Alvial', 'desc' => 'Pablo Alvial', 'activo' => 1, 'usuario_id' => 1],
            ['id' => 20, 'nombre' => 'Rocio Ortiz', 'desc' => 'Rocio Ortiz', 'activo' => 1, 'usuario_id' => 1],
        ]);
        /* ---------------------------------------------------------- maquina */
        $this->cargar('maquina', ['sucursal_id' => 'sucursal', 'maquinagrupo_id' => 'maquinagrupo'], [
            ['id' => 1, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E01', 'desc' => 'E01', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 2, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E02', 'desc' => 'E02', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 3, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E03', 'desc' => 'E03', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 4, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E04', 'desc' => 'E04', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 5, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E05', 'desc' => 'E05', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 6, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E06', 'desc' => 'E06', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 7, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E07', 'desc' => 'E07', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 8, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E08', 'desc' => 'E08', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 9, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E09', 'desc' => 'E09', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 10, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E10', 'desc' => 'E10', 'kgexceso_permitido' => 50.00, 'usuario_id' => 1],
            ['id' => 11, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E11', 'desc' => 'E11', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 12, 'sucursal_id' => 1, 'maquinagrupo_id' => 2, 'nombre' => 'I01', 'desc' => 'I01', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 13, 'sucursal_id' => 1, 'maquinagrupo_id' => 2, 'nombre' => 'I02', 'desc' => 'I02', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 14, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S01', 'desc' => 'S01', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 15, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S02', 'desc' => 'S02', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 16, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S03', 'desc' => 'S03', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 17, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S04', 'desc' => 'S04', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 18, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E12', 'desc' => 'E12', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 19, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E13', 'desc' => 'E13', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 20, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E14', 'desc' => 'E14', 'kgexceso_permitido' => 30.00, 'usuario_id' => 1],
            ['id' => 21, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E15', 'desc' => 'E15', 'kgexceso_permitido' => 30.00, 'usuario_id' => 1],
            ['id' => 22, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E16', 'desc' => 'E16', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 23, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E17', 'desc' => 'E17', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 24, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E18', 'desc' => 'E18', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 25, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E19', 'desc' => 'E19', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 26, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E20', 'desc' => 'E20', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 27, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E21', 'desc' => 'E21', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 28, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E22', 'desc' => 'E22', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 29, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E23', 'desc' => 'E23', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 30, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E24', 'desc' => 'E24', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 31, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'E25', 'desc' => 'E25', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 32, 'sucursal_id' => 1, 'maquinagrupo_id' => 2, 'nombre' => 'I03', 'desc' => 'I03', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 33, 'sucursal_id' => 1, 'maquinagrupo_id' => 2, 'nombre' => 'I04', 'desc' => 'I04', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 34, 'sucursal_id' => 1, 'maquinagrupo_id' => 1, 'nombre' => 'I05', 'desc' => 'I05', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 35, 'sucursal_id' => 1, 'maquinagrupo_id' => 2, 'nombre' => 'I06', 'desc' => 'I06', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 36, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S05', 'desc' => 'S05', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 37, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S06', 'desc' => 'S06', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 38, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S07', 'desc' => 'S07', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 39, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S08', 'desc' => 'S08', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 40, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S09', 'desc' => 'S09', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 41, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S10', 'desc' => 'S10', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 42, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S11', 'desc' => 'S11', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 43, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S12', 'desc' => 'S12', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 44, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S13', 'desc' => 'S13', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 45, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S14', 'desc' => 'S14', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 46, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S15', 'desc' => 'S15', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 47, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S16', 'desc' => 'S16', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 48, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S17', 'desc' => 'S17', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 49, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S18', 'desc' => 'S18', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 50, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S19', 'desc' => 'S19', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 51, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S20', 'desc' => 'S20', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 52, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S21', 'desc' => 'S21', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 53, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S22', 'desc' => 'S22', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 54, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S23', 'desc' => 'S23', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
            ['id' => 55, 'sucursal_id' => 1, 'maquinagrupo_id' => 3, 'nombre' => 'S24', 'desc' => 'S24', 'kgexceso_permitido' => 0.00, 'usuario_id' => 1],
        ]);
        /* ---------------------------------------------------------- areaproduccionsucetapaprod */
        $this->cargar('areaproduccionsucetapaprod', ['areaproduccionsuc_id' => 'areaproduccionsuc', 'unidadmedida_id' => 'unidadmedida'], [
            ['id' => 1, 'areaproduccionsuc_id' => 1, 'etapaprod_id' => 1, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 1],
            ['id' => 2, 'areaproduccionsuc_id' => 1, 'etapaprod_id' => 2, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 2],
            ['id' => 3, 'areaproduccionsuc_id' => 1, 'etapaprod_id' => 3, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 3],
            ['id' => 4, 'areaproduccionsuc_id' => 1, 'etapaprod_id' => 4, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 4],
            ['id' => 5, 'areaproduccionsuc_id' => 1, 'etapaprod_id' => 5, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 5],
            ['id' => 6, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 1, 'unidadmedida_id' => 7, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 1, 'orden' => 1],
            ['id' => 7, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 2, 'unidadmedida_id' => 7, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 2],
            ['id' => 8, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 3, 'unidadmedida_id' => 7, 'requiere_kg' => 1, 'requiere_cc' => 1, 'usa_matprima' => 0, 'orden' => 3],
            ['id' => 9, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 4, 'unidadmedida_id' => 5, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 6],
            ['id' => 10, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 5, 'unidadmedida_id' => 5, 'requiere_kg' => 1, 'requiere_cc' => 1, 'usa_matprima' => 0, 'orden' => 8],
            ['id' => 11, 'areaproduccionsuc_id' => 4, 'etapaprod_id' => 6, 'unidadmedida_id' => 7, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 9],
            ['id' => 12, 'areaproduccionsuc_id' => 11, 'etapaprod_id' => 1, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 1],
            ['id' => 13, 'areaproduccionsuc_id' => 11, 'etapaprod_id' => 2, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 2],
            ['id' => 14, 'areaproduccionsuc_id' => 11, 'etapaprod_id' => 3, 'unidadmedida_id' => null, 'requiere_kg' => 1, 'requiere_cc' => 0, 'usa_matprima' => 0, 'orden' => 3],
        ]);
        /* ---------------------------------------------------------- maquinaetapaprod */
        $this->cargar('maquinaetapaprod', [], [
            ['id' => 4, 'maquina_id' => 5, 'etapaprod_id' => 3],
            ['id' => 5, 'maquina_id' => 6, 'etapaprod_id' => 3],
            ['id' => 6, 'maquina_id' => 7, 'etapaprod_id' => 3],
            ['id' => 7, 'maquina_id' => 8, 'etapaprod_id' => 3],
            ['id' => 8, 'maquina_id' => 9, 'etapaprod_id' => 3],
            ['id' => 9, 'maquina_id' => 10, 'etapaprod_id' => 3],
            ['id' => 10, 'maquina_id' => 11, 'etapaprod_id' => 3],
            ['id' => 18, 'maquina_id' => 14, 'etapaprod_id' => 5],
            ['id' => 19, 'maquina_id' => 15, 'etapaprod_id' => 5],
            ['id' => 20, 'maquina_id' => 16, 'etapaprod_id' => 5],
            ['id' => 21, 'maquina_id' => 12, 'etapaprod_id' => 4],
            ['id' => 22, 'maquina_id' => 4, 'etapaprod_id' => 3],
            ['id' => 24, 'maquina_id' => 13, 'etapaprod_id' => 4],
            ['id' => 25, 'maquina_id' => 17, 'etapaprod_id' => 5],
            ['id' => 27, 'maquina_id' => 18, 'etapaprod_id' => 3],
            ['id' => 28, 'maquina_id' => 1, 'etapaprod_id' => 3],
            ['id' => 29, 'maquina_id' => 2, 'etapaprod_id' => 3],
            ['id' => 30, 'maquina_id' => 3, 'etapaprod_id' => 3],
            ['id' => 31, 'maquina_id' => 19, 'etapaprod_id' => 3],
            ['id' => 32, 'maquina_id' => 20, 'etapaprod_id' => 3],
            ['id' => 33, 'maquina_id' => 21, 'etapaprod_id' => 3],
            ['id' => 34, 'maquina_id' => 22, 'etapaprod_id' => 3],
            ['id' => 35, 'maquina_id' => 23, 'etapaprod_id' => 3],
            ['id' => 36, 'maquina_id' => 24, 'etapaprod_id' => 3],
            ['id' => 37, 'maquina_id' => 25, 'etapaprod_id' => 3],
            ['id' => 38, 'maquina_id' => 26, 'etapaprod_id' => 3],
            ['id' => 39, 'maquina_id' => 27, 'etapaprod_id' => 3],
            ['id' => 40, 'maquina_id' => 28, 'etapaprod_id' => 3],
            ['id' => 41, 'maquina_id' => 29, 'etapaprod_id' => 3],
            ['id' => 42, 'maquina_id' => 30, 'etapaprod_id' => 3],
            ['id' => 43, 'maquina_id' => 31, 'etapaprod_id' => 3],
            ['id' => 44, 'maquina_id' => 32, 'etapaprod_id' => 4],
            ['id' => 45, 'maquina_id' => 33, 'etapaprod_id' => 4],
            ['id' => 47, 'maquina_id' => 35, 'etapaprod_id' => 4],
            ['id' => 48, 'maquina_id' => 36, 'etapaprod_id' => 5],
            ['id' => 49, 'maquina_id' => 37, 'etapaprod_id' => 5],
            ['id' => 50, 'maquina_id' => 38, 'etapaprod_id' => 5],
            ['id' => 51, 'maquina_id' => 39, 'etapaprod_id' => 5],
            ['id' => 52, 'maquina_id' => 40, 'etapaprod_id' => 5],
            ['id' => 53, 'maquina_id' => 41, 'etapaprod_id' => 5],
            ['id' => 54, 'maquina_id' => 42, 'etapaprod_id' => 5],
            ['id' => 55, 'maquina_id' => 43, 'etapaprod_id' => 5],
            ['id' => 56, 'maquina_id' => 44, 'etapaprod_id' => 5],
            ['id' => 57, 'maquina_id' => 45, 'etapaprod_id' => 5],
            ['id' => 58, 'maquina_id' => 46, 'etapaprod_id' => 5],
            ['id' => 59, 'maquina_id' => 47, 'etapaprod_id' => 5],
            ['id' => 60, 'maquina_id' => 48, 'etapaprod_id' => 5],
            ['id' => 61, 'maquina_id' => 49, 'etapaprod_id' => 5],
            ['id' => 62, 'maquina_id' => 50, 'etapaprod_id' => 5],
            ['id' => 63, 'maquina_id' => 51, 'etapaprod_id' => 5],
            ['id' => 64, 'maquina_id' => 52, 'etapaprod_id' => 5],
            ['id' => 65, 'maquina_id' => 53, 'etapaprod_id' => 5],
            ['id' => 66, 'maquina_id' => 54, 'etapaprod_id' => 5],
            ['id' => 67, 'maquina_id' => 55, 'etapaprod_id' => 5],
            ['id' => 68, 'maquina_id' => 34, 'etapaprod_id' => 4],
        ]);
        /* ---------------------------------------------------------- operario_areaproduccionsucep */
        $this->cargar('operario_areaproduccionsucep', [], [
            ['id' => 2, 'operario_id' => 4, 'areaproduccionsucep_id' => 6],
            ['id' => 5, 'operario_id' => 5, 'areaproduccionsucep_id' => 7],
            ['id' => 6, 'operario_id' => 1, 'areaproduccionsucep_id' => 6],
            ['id' => 7, 'operario_id' => 1, 'areaproduccionsucep_id' => 8],
            ['id' => 8, 'operario_id' => 1, 'areaproduccionsucep_id' => 10],
            ['id' => 9, 'operario_id' => 6, 'areaproduccionsucep_id' => 8],
            ['id' => 10, 'operario_id' => 7, 'areaproduccionsucep_id' => 9],
            ['id' => 12, 'operario_id' => 9, 'areaproduccionsucep_id' => 8],
            ['id' => 15, 'operario_id' => 1, 'areaproduccionsucep_id' => 11],
            ['id' => 16, 'operario_id' => 10, 'areaproduccionsucep_id' => 11],
            ['id' => 17, 'operario_id' => 2, 'areaproduccionsucep_id' => 8],
            ['id' => 18, 'operario_id' => 3, 'areaproduccionsucep_id' => 8],
            ['id' => 19, 'operario_id' => 8, 'areaproduccionsucep_id' => 8],
            ['id' => 20, 'operario_id' => 11, 'areaproduccionsucep_id' => 8],
            ['id' => 21, 'operario_id' => 12, 'areaproduccionsucep_id' => 8],
            ['id' => 22, 'operario_id' => 13, 'areaproduccionsucep_id' => 8],
            ['id' => 23, 'operario_id' => 14, 'areaproduccionsucep_id' => 8],
            ['id' => 24, 'operario_id' => 15, 'areaproduccionsucep_id' => 8],
            ['id' => 25, 'operario_id' => 16, 'areaproduccionsucep_id' => 8],
            ['id' => 26, 'operario_id' => 17, 'areaproduccionsucep_id' => 8],
            ['id' => 27, 'operario_id' => 18, 'areaproduccionsucep_id' => 8],
            ['id' => 28, 'operario_id' => 19, 'areaproduccionsucep_id' => 10],
            ['id' => 29, 'operario_id' => 20, 'areaproduccionsucep_id' => 10],
        ]);
        /* ---------------------------------------------------------- personaetapaprod */
        $this->cargar('personaetapaprod', ['persona_id' => 'persona'], [
            ['id' => 5, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 6],
            ['id' => 6, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 7, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 9, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 9],
            ['id' => 10, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 11, 'persona_id' => 41, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 12, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 6],
            ['id' => 14, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 16, 'persona_id' => 75, 'areaproduccionsucetapaprod_id' => 6],
            ['id' => 18, 'persona_id' => 76, 'areaproduccionsucetapaprod_id' => 9],
            ['id' => 19, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 9],
            ['id' => 20, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 21, 'persona_id' => 77, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 22, 'persona_id' => 78, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 23, 'persona_id' => 79, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 27, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 6],
            ['id' => 28, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 29, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 31, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 9],
            ['id' => 32, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 33, 'persona_id' => 58, 'areaproduccionsucetapaprod_id' => 11],
            ['id' => 36, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 11],
            ['id' => 37, 'persona_id' => 99, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 38, 'persona_id' => 98, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 41, 'persona_id' => 103, 'areaproduccionsucetapaprod_id' => 11],
            ['id' => 43, 'persona_id' => 25, 'areaproduccionsucetapaprod_id' => 11],
            ['id' => 44, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 6],
            ['id' => 45, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 7],
            ['id' => 46, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 47, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 9],
            ['id' => 48, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 49, 'persona_id' => 55, 'areaproduccionsucetapaprod_id' => 11],
            ['id' => 50, 'persona_id' => 21, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 51, 'persona_id' => 104, 'areaproduccionsucetapaprod_id' => 8],
            ['id' => 52, 'persona_id' => 105, 'areaproduccionsucetapaprod_id' => 10],
            ['id' => 53, 'persona_id' => 73, 'areaproduccionsucetapaprod_id' => 9],
        ]);
        /* ---------------------------------------------------------- etapaprod_campo */
        $this->cargar('etapaprod_campo', [], [
            ['id' => 1, 'apsucetapaprod_id' => 10, 'nombre' => 'peso_neto_pallet', 'etiqueta' => 'Peso Neto Pallet', 'tipo' => 'number', 'formula' => null, 'unidad' => 'kg', 'decimales' => 2, 'requerido' => 1, 'orden' => 1, 'mapea_campo' => null],
            ['id' => 2, 'apsucetapaprod_id' => 10, 'nombre' => 'peso_scrap', 'etiqueta' => 'Peso Scrap', 'tipo' => 'number', 'formula' => null, 'unidad' => 'kg', 'decimales' => 2, 'requerido' => 0, 'orden' => 2, 'mapea_campo' => null],
            ['id' => 3, 'apsucetapaprod_id' => 10, 'nombre' => 'cantidad_sacos', 'etiqueta' => 'Cantidad Sacos', 'tipo' => 'number', 'formula' => null, 'unidad' => 'un', 'decimales' => 0, 'requerido' => 1, 'orden' => 3, 'mapea_campo' => null],
            ['id' => 4, 'apsucetapaprod_id' => 10, 'nombre' => 'unidades_por_saco', 'etiqueta' => 'Unidades por Saco', 'tipo' => 'number', 'formula' => null, 'unidad' => 'un', 'decimales' => 0, 'requerido' => 1, 'orden' => 4, 'mapea_campo' => null],
            ['id' => 5, 'apsucetapaprod_id' => 10, 'nombre' => 'total_unidades', 'etiqueta' => 'Total Unidades', 'tipo' => 'calculated', 'formula' => 'cantidad_sacos * unidades_por_saco', 'unidad' => 'un', 'decimales' => 0, 'requerido' => 0, 'orden' => 5, 'mapea_campo' => 'cantprod'],
            ['id' => 14, 'apsucetapaprod_id' => 6, 'nombre' => 'lote', 'etiqueta' => 'Lote', 'tipo' => 'text', 'formula' => null, 'unidad' => null, 'decimales' => 2, 'requerido' => 1, 'orden' => 1, 'mapea_campo' => null],
            ['id' => 21, 'apsucetapaprod_id' => 10, 'nombre' => 'unidades_teoricas', 'etiqueta' => 'Unidades Teoricas (segun medidas)', 'tipo' => 'calculated', 'formula' => 'kgprod / (ancho * largo * espesor * pe / 1000 * doble)', 'unidad' => 'un', 'decimales' => 0, 'requerido' => 0, 'orden' => 6, 'mapea_campo' => null],
        ]);
        /* ---------------------------------------------------------- ccparam */
        $this->cargar('ccparam', [], [
            ['id' => 1, 'nombre' => 'Espesor', 'etiqueta' => 'Espesor', 'tipo' => 'number', 'unidad' => 'Mc', 'decimales' => 2, 'orden' => 1],
            ['id' => 2, 'nombre' => 'largo', 'etiqueta' => 'Largo', 'tipo' => 'number', 'unidad' => 'cm', 'decimales' => 2, 'orden' => 2],
            ['id' => 3, 'nombre' => 'ancho', 'etiqueta' => 'Ancho', 'tipo' => 'number', 'unidad' => 'cm', 'decimales' => 2, 'orden' => 3],
            ['id' => 4, 'nombre' => 'Simetria', 'etiqueta' => 'Simetria', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 4],
            ['id' => 5, 'nombre' => 'estiramiento', 'etiqueta' => 'Estiramiento', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 5],
            ['id' => 6, 'nombre' => 'bloqueo', 'etiqueta' => 'Bloqueo', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 6],
            ['id' => 7, 'nombre' => 'resistencia_sello', 'etiqueta' => 'Resistencia Sello', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 7],
            ['id' => 8, 'nombre' => 'calidad_impresion', 'etiqueta' => 'Calidad Impresion', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 8],
            ['id' => 9, 'nombre' => 'particulas_extranas', 'etiqueta' => 'Partículas Extrañas', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 9],
            ['id' => 10, 'nombre' => 'pigmentacion', 'etiqueta' => 'Pigmentación', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 10],
            ['id' => 11, 'nombre' => 'tratado', 'etiqueta' => 'Tratado', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 11],
            ['id' => 12, 'nombre' => 'aromas_extranos', 'etiqueta' => 'Aromas Extraños', 'tipo' => 'boolean', 'unidad' => null, 'decimales' => 2, 'orden' => 12],
        ]);
        /* ---------------------------------------------------------- ccparam_apsucetapaprod */
        $this->cargar('ccparam_apsucetapaprod', [], [
            ['id' => 17, 'apsucetapaprod_id' => 8, 'ccparam_id' => 1, 'valor_min' => null, 'valor_max' => null, 'at_campo' => 'at_espesor', 'requerido' => 1, 'orden' => 1],
            ['id' => 18, 'apsucetapaprod_id' => 10, 'ccparam_id' => 2, 'valor_min' => null, 'valor_max' => null, 'at_campo' => 'at_largo', 'requerido' => 1, 'orden' => 1],
            ['id' => 19, 'apsucetapaprod_id' => 10, 'ccparam_id' => 3, 'valor_min' => null, 'valor_max' => null, 'at_campo' => 'at_ancho', 'requerido' => 1, 'orden' => 2],
            ['id' => 20, 'apsucetapaprod_id' => 8, 'ccparam_id' => 3, 'valor_min' => null, 'valor_max' => null, 'at_campo' => 'at_ancho', 'requerido' => 1, 'orden' => 2],
            ['id' => 21, 'apsucetapaprod_id' => 8, 'ccparam_id' => 5, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 3],
            ['id' => 22, 'apsucetapaprod_id' => 8, 'ccparam_id' => 10, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 4],
            ['id' => 23, 'apsucetapaprod_id' => 8, 'ccparam_id' => 6, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 5],
            ['id' => 24, 'apsucetapaprod_id' => 8, 'ccparam_id' => 4, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 6],
            ['id' => 25, 'apsucetapaprod_id' => 8, 'ccparam_id' => 11, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 7],
            ['id' => 26, 'apsucetapaprod_id' => 8, 'ccparam_id' => 9, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 8],
            ['id' => 27, 'apsucetapaprod_id' => 8, 'ccparam_id' => 12, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 9],
            ['id' => 28, 'apsucetapaprod_id' => 10, 'ccparam_id' => 6, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 3],
            ['id' => 29, 'apsucetapaprod_id' => 10, 'ccparam_id' => 7, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 4],
            ['id' => 30, 'apsucetapaprod_id' => 10, 'ccparam_id' => 8, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 5],
            ['id' => 31, 'apsucetapaprod_id' => 10, 'ccparam_id' => 5, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 6],
            ['id' => 32, 'apsucetapaprod_id' => 10, 'ccparam_id' => 4, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 7],
            ['id' => 33, 'apsucetapaprod_id' => 10, 'ccparam_id' => 9, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 8],
            ['id' => 34, 'apsucetapaprod_id' => 10, 'ccparam_id' => 12, 'valor_min' => null, 'valor_max' => null, 'at_campo' => null, 'requerido' => 1, 'orden' => 9],
        ]);

        $this->bodegas();

        $this->command->info(sprintf('  %d fila(s) cargadas, %d saltada(s)', $this->insertadas, $this->saltadas));
        foreach ($this->avisos as $a) {
            $this->command->warn('  ' . $a);
        }
        if (count($this->avisos)) {
            $this->command->warn('  Revise los avisos: esa configuracion habra que completarla a mano.');
        }
    }

    /**
     * Carga una tabla fila a fila.
     *
     * Va de una en una y no con un INSERT masivo a proposito: asi una fila que
     * no se puede cargar -porque le falta algo de fuera del modulo- no arrastra
     * al resto, que es lo que pasaba antes.
     */
    private function cargar($tabla, array $fks, array $filas)
    {
        $aux_ok = 0;
        foreach ($filas as $fila) {
            if (DB::table($tabla)->where('id', $fila['id'])->exists()) {
                continue;   // ya estaba: idempotente
            }

            $aux_falta = null;
            foreach ($fks as $campo => $tablaRef) {
                if (!is_null($fila[$campo]) && !DB::table($tablaRef)->where('id', $fila[$campo])->exists()) {
                    $aux_falta = $tablaRef . ' ' . $fila[$campo];
                    break;
                }
            }
            if ($aux_falta) {
                $this->avisos[] = $tabla . ': se salta la fila ' . $fila['id'] . ' porque no existe ' . $aux_falta;
                $this->saltadas++;
                continue;
            }

            $fila['created_at'] = now();
            $fila['updated_at'] = now();
            DB::table($tabla)->insert($fila);
            $aux_ok++;
            $this->insertadas++;
        }
        $this->command->line(sprintf('  %-32s %d de %d', $tabla, $aux_ok, count($filas)));
    }

    /**
     * Bodegas de produccion y su relacion con cada etapa.
     *
     * Por nombre, no por id: en produccion los ids 26..32 que tiene desarrollo
     * son otras bodegas. Si ya existe una con ese nombre en esa sucursal se
     * reutiliza, y si no se crea.
     */
    private function bodegas()
    {
        $aux_mapa = [];
        $aux_nuevas = 0;

        foreach (self::BODEGAS as $b) {
            $aux_id = DB::table('invbodega')
                ->where('nombre', $b['nombre'])
                ->where('sucursal_id', $b['sucursal_id'])
                ->whereNull('deleted_at')
                ->value('id');

            if (!$aux_id) {
                $aux_id = DB::table('invbodega')->insertGetId(array_merge($b, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
                $aux_nuevas++;
                $this->insertadas++;
            }
            $aux_mapa[$b['nombre']] = $aux_id;
        }
        $this->command->line(sprintf('  %-32s %d nueva(s), %d en total',
            'invbodega (produccion)', $aux_nuevas, count(self::BODEGAS)));

        $aux_rel = 0;
        foreach (self::RELACION_BODEGA as $r) {
            $aux_bodega = isset($aux_mapa[$r['bodega_nombre']])
                ? $aux_mapa[$r['bodega_nombre']]
                : DB::table('invbodega')
                    ->where('nombre', $r['bodega_nombre'])
                    ->where('sucursal_id', $r['bodega_sucursal'])
                    ->whereNull('deleted_at')
                    ->value('id');

            if (!$aux_bodega) {
                /* Una bodega que NO es de produccion y que alla no existe: no se
                   inventa, porque es parte del inventario del cliente. */
                $this->avisos[] = 'apsucetapaprod_bodega: falta la bodega "' . $r['bodega_nombre']
                    . '" en la sucursal ' . $r['bodega_sucursal'] . ', queda sin asignar';
                $this->saltadas++;
                continue;
            }
            if (!DB::table('areaproduccionsucetapaprod')->where('id', $r['apsucetapaprod_id'])->exists()) {
                $this->avisos[] = 'apsucetapaprod_bodega: no existe la etapa por area ' . $r['apsucetapaprod_id'];
                $this->saltadas++;
                continue;
            }
            $existe = DB::table('apsucetapaprod_bodega')
                ->where('apsucetapaprod_id', $r['apsucetapaprod_id'])
                ->where('invbodega_id', $aux_bodega)
                ->exists();
            if ($existe) {
                continue;
            }
            DB::table('apsucetapaprod_bodega')->insert([
                'apsucetapaprod_id' => $r['apsucetapaprod_id'],
                'invbodega_id'      => $aux_bodega,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
            $aux_rel++;
            $this->insertadas++;
        }
        $this->command->line(sprintf('  %-32s %d de %d', 'apsucetapaprod_bodega', $aux_rel, count(self::RELACION_BODEGA)));
    }
}
