<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DteNcNd extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "dtencnd";
    protected $fillable = [
        'dte_id',
        'codref'
    ];

    //RELACION de uno a uno dtefac
    public function dtefac()
    {
        return $this->hasOne(DteFac::class);
    }
    
    //RELACION INVERSA Dte
    public function dte()
    {
        return $this->belongsTo(Dte::class);
    }
}
