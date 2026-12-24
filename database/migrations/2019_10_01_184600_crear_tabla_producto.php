<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use PhpParser\Comment;

class CrearTablaProducto extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('producto', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->string('nombre',100);
            $table->string('descripcion',200)->nullable();
            $table->string('codintprod',12)->nullable()->comment('Código interno de producto usado por la empresa');
            $table->string('codbarra',45)->nullable()->comment('Código de barras');
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('diamextmm',8,2)->comment('Diametro Ext milimetros')->nullable();
            $table->string('diamextpg')->comment('Diametro Ext pulgadas')->nullable();
            $table->double('espesor',8,2)->comment('Espesor milimetros')->nullable();
            $table->double('long',8,2)->comment('Longitud Mts')->nullable();
            $table->double('peso',8,2)->comment('Peso en Kilos')->nullable();
            $table->string('tipounion',5)->Comment('Tipo de Union')->nullable();
            $table->double('precioneto',10,2)->comment('Precio Neto');
            $table->unsignedBigInteger('categoriaprod_id');
            $table->foreign('categoriaprod_id','fk_producto_categoriaprod')->references('id')->on('categoriaprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('claseprod_id');
            $table->foreign('claseprod_id','fk_producto_claseprod')->references('id')->on('claseprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('grupoprod_id');
            $table->foreign('grupoprod_id','fk_producto_grupoprod')->references('id')->on('grupoprod')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('color_id')->comment("Color")->nullable();
            $table->foreign('color_id','fk_producto_color')->references('id')->on('color')->onDelete('restrict')->onUpdate('restrict');
            $table->unsignedBigInteger('usuariodel_id')->comment('ID Usuario que elimino el registro')->nullable();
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
        Schema::dropIfExists('producto');
    }
}
