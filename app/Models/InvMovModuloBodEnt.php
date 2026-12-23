<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvMovModuloBodEnt extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "invmovmodulobodent";
    protected $fillable = [
        'invmovmodulo_id',
        'invbodega_id'
    ];

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function invmovmodulo()
    {
        return $this->belongsTo(CategoriaProd::class,'invmovmodulo_id');
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function invbodega()
    {
        return $this->belongsTo(InvBodega::class,'invbodega_id');
    }
}
