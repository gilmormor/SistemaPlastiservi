<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaVentaDetalleExt extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "notaventadetalleext";
    protected $fillable = [
        'notaventadetalle_id',
        'cantext',
    ];
    
    //RELACION INVERSA NotaVenta
    public function notaventadetalle()
    {
        return $this->belongsTo(NotaVentaDetalle::class);
    }    
}
