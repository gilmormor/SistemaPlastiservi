<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpDetRegProdMaq extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "opdetregprodmaq";
    public $timestamps = false;
    protected $fillable = [
        'opdetregprod_id',
        'maquina_id'
    ];
    //RELACION INVERSA OpDetRegProd
    public function opdetregprod()
    {
        return $this->belongsTo(OpDetRegProd::class);
    }
}
