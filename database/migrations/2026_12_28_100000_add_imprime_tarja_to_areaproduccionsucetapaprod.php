<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bandera "imprime tarja" en la configuracion de etapa por area.
 *
 * La tarja es la hoja carta que acompana al pallet y lleva los campos
 * adicionales del registro (peso neto, sacos, unidades...). Hoy solo la
 * necesita Sellado, pero NO se amarra la etapa en el codigo: se enciende
 * aqui, igual que requiere_kg / requiere_cc / usa_matprima, que viven en
 * esta misma tabla. El dia que otra etapa necesite tarja se marca la
 * casilla en el mantenedor y no hay que tocar una linea.
 *
 * Por que no basta con "tiene campos adicionales guardados": Materias
 * primas tambien guarda un campo (el lote de la MP) y no corresponde
 * emitirle una hoja carta con un solo dato.
 *
 * Por defecto 0: ninguna etapa cambia de comportamiento al migrar.
 */
class AddImprimeTarjaToAreaproduccionsucetapaprod extends Migration
{
    public function up()
    {
        Schema::table('areaproduccionsucetapaprod', function (Blueprint $table) {
            $table->boolean('imprime_tarja')->default(0)->after('usa_matprima');
        });
    }

    public function down()
    {
        Schema::table('areaproduccionsucetapaprod', function (Blueprint $table) {
            $table->dropColumn('imprime_tarja');
        });
    }
}
