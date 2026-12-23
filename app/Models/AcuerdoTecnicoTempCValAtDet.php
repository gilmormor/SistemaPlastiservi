<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcuerdoTecnicoTempCValAtDet extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "acuerdotecnicotempcvalatdet";
    protected $fillable = [
        'acuerdotecnicotemp_id',
        'cvalatdet_id',
        'valor'
    ];

    //RELACION INVERSA ACUERDOTECNICO TEMPORAL
    public function acuerdotecnicotemp()
    {
        return $this->belongsTo(AcuerdoTecnicoTemp::class, 'acuerdotecnicotemp_id');
    }

    //RELACION INVERSA CODIGODET
    public function cvalatdet()
    {
        return $this->belongsTo(CValAtDet::class, 'cvalatdet_id');
    }
}
