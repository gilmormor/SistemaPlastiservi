<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvMovDetNVDet extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "invmovdetnvdet";
    protected $fillable = [
        'invmovdet_id',
        'notaventadetalle_id',
    ];

    //RELACION INVERSA InvMovDet
    public function invmovdet()
    {
        return $this->belongsTo(InvMovDet::class);
    }

    public function notaventadetalle()
    {
        return $this->belongsTo(NotaVentaDetalle::class);
    }
}
