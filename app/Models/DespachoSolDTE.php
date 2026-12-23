<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DespachoSolDTE extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "despachosoldte";
    protected $fillable = [
        'despachosol_id',
        'dte_id'
    ];

    //Relacion inversa a despachosol
    public function despachosol()
    {
        return $this->belongsTo(DespachoSol::class);
    }
    //RELACION INVERSA DTE
    public function dte()
    {
        return $this->belongsTo(Dte::class);
    }
}
