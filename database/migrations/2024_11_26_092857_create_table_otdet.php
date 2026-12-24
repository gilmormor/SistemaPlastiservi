<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableOtdet extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('otdet', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('ot_id');
            $table->foreign('ot_id','fk_otdet_ot')->references('id')->on('ot')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('producto_id');
            $table->foreign('producto_id','fk_otdet_producto')->references('id')->on('producto')->onDelete('restrict')->onUpdate('restrict');
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('cant',10,2)->comment('Cantidad de producto');
            $table->double('cantprod',10,2)->comment('Cantidad de producto produccion');
            $table->unsignedBigInteger('unidadmedida_id');
            $table->foreign('unidadmedida_id','fk_otdet_unidadmedida')->references('id')->on('unidadmedida')->onDelete('restrict')->onUpdate('restrict');
            $table->double('espesorprod',4,3)->comment('Espesor para producción');
            $table->double('kg',18,2)->comment('Total Kg')->nullable();
            $table->double('kgprod',18,2)->comment('Total Kg a produccion')->nullable();
            $table->double('preciounit',18,2)->comment('Precio Unitario sin IVA');
            $table->double('precioxkilo',10,2)->comment('Precio por Kilo');
            $table->double('precioxkiloreal',10,2)->comment('Precio por Kilo real. Precio fijado en categoria.');
            $table->double('subtotal',18,2)->comment('SubTotal Precio neto (cant x preciounit) sin IVA');
            $table->boolean('requiere_fabricacion')->comment('Status para identificar si el producto requiere fabricacion previa, 1=producto se fabrica contra pedido 0=producto no se envia a proceso de fabricacion.')->default(0);
            $table->string('obs',100)->comment('Observacion')->nullable();
            $table->boolean('sta_envprog')->comment('Estatus enviado a programacion de produccion.')->default(0);
            $table->dateTime('envprogfecha')->comment('Fecha de envio a programacion')->nullable();
            $table->unsignedBigInteger('envprogusu_id')->comment('Usuario que envio a programacion')->nullable();
            $table->foreign('envprogusu_id','fk_otdet_envprogusu')->references('id')->on('usuario')->onDelete('restrict')->onUpdate('restrict');

            $table->unsignedBigInteger('usuariodel_id')->comment('ID Usuario que elimino el registro')->nullable();
            
            $table->engine = 'InnoDB';
            $table->softDeletes();
            $table->timestamps();
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_spanish_ci';
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('otdet');
    }
}
