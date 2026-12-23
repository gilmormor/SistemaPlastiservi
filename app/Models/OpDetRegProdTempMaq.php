<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpDetRegProdTempMaq extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "opdetregprodtempmaq";
    protected $fillable = [
        'opdetregprodtemp_id',
        'maquina_id'
    ];
    //RELACION INVERSA OpDetRegProdTemp
    public function opdetregprodtemp()
    {
        return $this->belongsTo(OpDetRegProdTemp::class);
    }

}
