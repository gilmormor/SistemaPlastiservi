<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcuerdoTecCertificado extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "acuerdotectemp_certificado";
    protected $fillable = ['acuerdotecnicotemp_id','certificado_id','usuariodel_id'];

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function acuerdotectemp()
    {
        return $this->belongsTo(AcuerdoTecTemp::class,'acuerdotecnicotemp_id');
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function certificado()
    {
        return $this->belongsTo(Certificado::class,'certificado_id');
    }
}
