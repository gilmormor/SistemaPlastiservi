<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCostototalDocinsumodet extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('docinsumodet', function (Blueprint $table) {
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('canttotal',12,4)->comment('Cantidad total insumos')->after('cant');
            $table->double('unidadesproducto',12,2)->comment('Costo total')->after('canttotal');
            $table->double('costototal',12,2)->comment('Costo total')->after('costounitario');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('docinsumodet', function (Blueprint $table) {
            $table->dropColumn('canttotal');
            $table->dropColumn('unidadesproducto');
            $table->dropColumn('costototal');
        });
    }
}
