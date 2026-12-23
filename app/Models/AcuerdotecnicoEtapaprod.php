<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcuerdotecnicoEtapaprod extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "acuerdotecnicoetapaprod";
    protected $fillable = [
        'acuerdotecnico_id',
        'etapaprod_id',
        'obs'
    ];    

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function acuerdotecnico()
    {
        return $this->belongsTo(AcuerdoTecnico::class,'acuerdotecnico_id');
    }

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function etapaprod()
    {
        return $this->belongsTo(EtapaProd::class,'etapaprod_id');
    }

}
