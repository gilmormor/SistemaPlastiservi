<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCantenvprogKgenvprogTableOtdet extends Migration
{
    /**
     * Columnas usadas por OtItemEnvProgProdController.php (fix del envío parcial
     * de OtItem a Programación) y Ot.php, pero cuya migración nunca se había
     * creado — solo existían en la BD de desarrollo `biblioteca`, no en el repo.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('otdet', function (Blueprint $table) {
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('cantenvprog', 18, 2)
                ->comment('Cantidad total enviada al módulo de programación')
                ->default(0)
                ->after('cantprog');
            $table->double('kgenvprog', 18, 2)
                ->comment('Kg totales enviados al módulo de programación')
                ->default(0)
                ->after('cantenvprog');
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('otdet', function (Blueprint $table) {
            $table->dropColumn(['cantenvprog', 'kgenvprog']);
        });
    }
}
