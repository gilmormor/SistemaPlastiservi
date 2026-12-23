<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DespachoSolDev extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "despachosoldev";
    protected $fillable = 
    [
        'despachosol_id',
        'usuario_id',
        'obs',
        'status'
    ];

    //Relacion inversa a DespachoSol
    public function despachosol()
    {
        return $this->belongsTo(DespachoSol::class);
    }
}
