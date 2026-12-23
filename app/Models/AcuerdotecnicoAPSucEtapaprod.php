<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcuerdotecnicoAPSucEtapaprod extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "acuerdotecnicoapsucetapaprod";
    protected $fillable = [
        'acuerdotecnico_id',
        'apsucetapaprod_id',
        'obs'
    ];

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function acuerdotecnico()
    {
        return $this->belongsTo(AcuerdoTecnico::class,'acuerdotecnico_id');
    }
}
