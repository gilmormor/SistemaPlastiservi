<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProduccionMezclado extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "produccionmezclado";
    protected $fillable = [
        'produccion_id',
        'bin_id',
        'cant',
        'kg',
    ];
    //RELACION INVERSA Produccion
    public function produccion()
    {
        return $this->belongsTo(Produccion::class);
    }
    //RELACION INVERSA Bin
    public function bin()
    {
        return $this->belongsTo(Bin::class);
    }

}
