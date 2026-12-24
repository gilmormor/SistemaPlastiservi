<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSaldocantTableOpdet extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('opdet', function (Blueprint $table) {
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('cantrec',18,2)->comment('Cantidad recibida de la etapa de produccion anterior.')->default(0)->after('cant');
            $table->double('kgrec',18,2)->comment('Kilos recibidos de la etapa de produccion anterior.')->default(0)->after('cantrec');
            $table->double('cantprod',18,2)->comment('Cantidad producido.')->default(0)->after('kgrec');
            $table->double('kgprod',18,2)->comment('Kilos producidos.')->default(0)->after('cantprod');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('opdet', function (Blueprint $table) {
            $table->dropColumn('cantrec');
            $table->dropColumn('kgrec');
            $table->dropColumn('cantprod');
            $table->dropColumn('kgprod');
        });
    }
}
