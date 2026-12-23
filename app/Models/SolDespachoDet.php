<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SolDespachoDet extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "soldespachodet";
    protected $fillable = [
        'soldespacho_id',
        'notaventadetalle_id',
        'obs',
        'cantsoldesp',
        'cantsoldespdev',
        'cantdesp',
        'usuariodel_id'
    ];

    //RELACION INVERSA SolDespacho
    public function soldespacho()
    {
        return $this->belongsTo(SolDespacho::class);
    }
    //RELACION INVERSA NotaVentaDetalle
    public function notaventadetalle()
    {
        return $this->belongsTo(NotaVentaDetalle::class);
    }
    
}
