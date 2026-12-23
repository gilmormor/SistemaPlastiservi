<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DespachoOrdRecDet_OpDetRegProd extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "despachoordrecdet_opdetregprod";
    protected $fillable = [
        'despachoordrecdet_id',
        'opdetregprod_id',
        'cant',
        'cantkg',
    ];

    // Relación inversa: pertenece a un ítem de rechazo de orden de despacho
    public function despachoordrecdet()
    {
        return $this->belongsTo(DespachoOrdRecDet::class);
    }

    // Relación inversa: pertenece a un registro de producción aprobado (lote)
    public function opdetregprod()
    {
        return $this->belongsTo(OpDetRegProd::class);
    }
}
