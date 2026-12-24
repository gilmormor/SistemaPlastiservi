<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableEstadisticaventagi extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('estadisticaventagi', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sucursal_id')->comment("Id de Sucursal");
            $table->foreign('sucursal_id','fk_estadisticaventagi_sucursal')->references('id')->on('sucursal')->onDelete('restrict')->onUpdate('restrict');
            $table->integer('tipofact')->comment('Tipo de factura: 1=Factura eProPlas, 2=Guia externa.');
            $table->date('fechadocumento')->comment('Fecha Documento.');
            $table->string('tipodocumento',5)->comment('Tipo Documento');
            $table->string('numerodocumento',10)->comment('Número Documento');
            $table->integer('item')->comment('item dentro del detalle de la factura.')->nullable();
            $table->string('rut',12);
            $table->string('razonsocial',50)->comment('Razon Social');
            $table->string('producto',4)->comment('Codigo producto')->nullable();
            $table->string('descripcion',100)->comment('Descripcion Producto');
            // Upgrade Laravel 11: float($col,$total,$places) cambio de firma a float($col,$precision=53).
            // Los argumentos 2 y 3 se ignoran y MySQL crea un float de 4 bytes: medido, guardar
            // 12345678.91 lo devolvia como 12345700. Se usa double, que en Laravel 6 produce el
            // MISMO double(total,places) que hay hoy en la base y en Laravel 11 un double de 8 bytes.
            $table->double('ancho',7,2)->comment('Ancho')->nullable();
            $table->double('largo',7,2)->comment('Largo')->nullable();
            $table->double('espesor',7,3)->comment('Espesor')->nullable();
            $table->string('espesorc',6)->comment('Espesor caracter')->nullable();
            $table->string('medidas',20)->comment('Medidas');
            $table->string('materiaprima',4)->comment('Codigo materia prima.')->nullable();
            $table->string('matprimdesc',20)->comment('Descripcion materia prima.')->nullable();
            $table->string('descr_prod_mp',20)->comment('Descripcion Producto materia prima.')->nullable();
            $table->double('unidades',12,2)->comment('Unidades o cantidad');
            $table->double('subtotal',12,2)->comment('Subtotal');
            $table->double('kilos',12,2)->comment('Subtotal');
            $table->unsignedBigInteger('unidadmedida_id');
            $table->foreign('unidadmedida_id','fk_estadisticaventagi_unidadmedida')->references('id')->on('unidadmedida')->onDelete('restrict')->onUpdate('restrict');
            $table->double('factorconversion',12,2)->comment('Factor de conversion');
            $table->double('diferenciakilos',12,2)->comment('Diferencia Kilos');
            $table->double('conversionkilos',12,2)->comment('Conversion Kilos');
            $table->double('precioxkilo',12,2)->comment('Precio x kilo');
            $table->double('valorcosto',12,2)->comment('Valor Costo');
            $table->double('diferenciaprecio',12,2)->comment('Diferencia Precio');
            $table->double('diferenciaval',12,2)->comment('Diferencia Valorizada');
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
        Schema::dropIfExists('estadisticaventagi');
    }
}
