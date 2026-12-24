<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApetapaprodIdTableOpdet extends Migration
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
            $table->double('kg',18,2)->comment('Kg programados para producir.')->default(0)->after('obs');
            $table->double('cant',18,2)->comment('Cantidad programados, si corresponde.')->default(0)->after('kg');
            $table->double('saldokg',18,2)->comment('Saldo Kg por producir.')->default(0)->after('cant');
            $table->dateTime('fechafin')->comment('Estatus y Fecha hora fin de proceso de la orden de produccion.')->nullable()->after('saldokg');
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
            $table->dropColumn('kg');
            $table->dropColumn('cant');
            $table->dropColumn('saldokg');
            $table->dropColumn('fechafin');
        });
    }
}
