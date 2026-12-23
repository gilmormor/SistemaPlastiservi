<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpDetMaquina extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "opdetmaquina";
    protected $fillable = [
        'opdet_id',
        'maquina_id'
    ];

    //RELACION INVERSA otdet
    public function otdet()
    {
        return $this->belongsTo(OtDet::class);
    }

    //RELACION INVERSA otdet
    public function maquina()
    {
        return $this->belongsTo(Maquina::class);
    }

}
