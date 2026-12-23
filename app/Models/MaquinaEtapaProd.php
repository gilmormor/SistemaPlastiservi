<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaquinaEtapaProd extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "maquinaetapaprod";
    protected $fillable = [
        'maquina_id',
        'etapaprod_id',
    ];

    //RELACION INVERSA A Maquina
    public function maquina()
    {
        return $this->belongsTo(Maquina::class);
    }
    //RELACION INVERSA A EtapaProd
    public function etapaprod()
    {
        return $this->belongsTo(EtapaProd::class);
    }

}
