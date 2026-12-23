<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataCobranzaDet extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "datacobranzadet";
    protected $fillable = [
        'datacobranza_id',
        'cliente_id',
        'dte_id',
        'tipodoc',
        'nrofav',
        'fecfact',
        'fecvenc',
        'mnttot',
        'deuda',
        'stavencida'
    ];

    //RELACION INVERSA DataCobranza
    public function datacobranza()
    {
        return $this->belongsTo(DataCobranza::class);
    }

    //RELACION INVERSA Cliente
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    //RELACION INVERSA DTE
    public function dte()
    {
        return $this->belongsTo(Dte::class);
    }
    
}
