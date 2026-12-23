<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtOc extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "otoc";
    protected $fillable = [
        'ot_id',
        'oc_id'
    ];

    //RELACION INVERSA OT
    public function ot()
    {
        return $this->belongsTo(Ot::class);
    }

}
