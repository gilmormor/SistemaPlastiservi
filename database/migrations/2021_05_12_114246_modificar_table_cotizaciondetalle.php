<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModificarTableCotizaciondetalle extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cotizaciondetalle', function (Blueprint $table) {
            $table->string('producto_nombre',100)->comment('Nombre producto.')->nullable()->after('subtotal');
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('ancho',10,2)->comment('Ancho')->nullable()->after('producto_nombre');
            $table->double('largo',10,2)->comment('Largo')->nullable()->after('ancho');
            $table->double('espesor',10,4)->comment('espesor')->nullable()->after('largo');
            $table->string('diametro',25)->comment('Diametro')->nullable()->after('espesor');
            $table->unsignedBigInteger('categoriaprod_id')->nullable()->after('diametro');
            $table->foreign('categoriaprod_id','fk_cotizaciondetalle_categoriaprod')->references('id')->on('categoriaprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('claseprod_id')->nullable()->after('categoriaprod_id');
            $table->foreign('claseprod_id','fk_cotizaciondetalle_claseprod')->references('id')->on('claseprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('grupoprod_id')->nullable()->after('claseprod_id');
            $table->foreign('grupoprod_id','fk_cotizaciondetalle_grupoprod')->references('id')->on('grupoprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('color_id')->comment("Color")->nullable()->after('grupoprod_id');
            $table->foreign('color_id','fk_cotizaciondetalle_color')->references('id')->on('color')->onDelete('restrict')->onUpdate('restrict');
            $table->string('obs')->comment('Observaciones')->nullable()->after('color_id');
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
            //
        });
    }
}
