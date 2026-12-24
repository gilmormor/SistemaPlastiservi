<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB; // Upgrade L11: hace falta para el ALTER TABLE de abajo
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModificarPesoCotizaciondetalle extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cotizaciondetalle', function (Blueprint $table) {
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            // Upgrade Laravel 11: aqui no se puede usar ->change().
            //   - Con float($col,$t,$p), Laravel 11 ignora $t y $p (la firma pasó a
            //     float($col,$precision=53)) y crea un float de 4 bytes; ademas change() ya no usa
            //     doctrine/dbal y PIERDE lo que no se repita: medido, la columna quedaba NOT NULL
            //     y sin comentario.
            //   - Con double(...)->change(), Laravel 6 falla: doctrine/dbal no conoce el tipo
            //     'double' (unknownColumnType). Romperia esta migracion en la rama de produccion.
            // Se usa ALTER TABLE, que se comporta IGUAL en Laravel 6 y en 11, el mismo patron que
            // ya usa 2026_10_28_100000_dtetrans_chofer_patente_nullable.php
            DB::statement("ALTER TABLE `cotizaciondetalle` MODIFY `peso` DOUBLE NULL COMMENT 'Peso Producto'");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('cotizaciondetalle', function (Blueprint $table) {
            // Upgrade Laravel 11: aqui no se puede usar ->change().
            //   - Con float($col,$t,$p), Laravel 11 ignora $t y $p (la firma pasó a
            //     float($col,$precision=53)) y crea un float de 4 bytes; ademas change() ya no usa
            //     doctrine/dbal y PIERDE lo que no se repita: medido, la columna quedaba NOT NULL
            //     y sin comentario.
            //   - Con double(...)->change(), Laravel 6 falla: doctrine/dbal no conoce el tipo
            //     'double' (unknownColumnType). Romperia esta migracion en la rama de produccion.
            // Se usa ALTER TABLE, que se comporta IGUAL en Laravel 6 y en 11, el mismo patron que
            // ya usa 2026_10_28_100000_dtetrans_chofer_patente_nullable.php
            DB::statement("ALTER TABLE `cotizaciondetalle` MODIFY `peso` DOUBLE(8,3) NULL COMMENT 'Peso Producto'"); // Revertir cambios
        });
    }
}
