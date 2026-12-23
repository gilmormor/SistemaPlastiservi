<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvMovDet_BodSolDesp extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "invmovdet_bodsoldesp";
    protected $fillable = [
        'invmovdet_id',
        'despachosoldet_invbodegaproducto_id',
    ];

    //RELACION INVERSA InvMov
    public function invmovdet()
    {
        return $this->belongsTo(InvMovDet::class);
    }

    public function despachosoldet_invbodegaproducto()
    {
        return $this->belongsTo(DespachoSolDet_InvBodegaProducto::class);
    }

}
