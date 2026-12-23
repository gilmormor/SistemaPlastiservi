<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DteFac extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "dtefac";
    protected $fillable = [
        'dte_id',
        'hep',
        'notped',
        'formapago_id',
        'fchvenc',
        'staverfacdesp'
    ];

    //RELACION INVERSA Dte
    public function dte()
    {
        return $this->belongsTo(Dte::class);
    }

    //RELACION INVERSA formapago
    public function formapago()
    {
        return $this->belongsTo(FormaPago::class);
    }
    
}
