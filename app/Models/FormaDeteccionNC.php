<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FormaDeteccionNC extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "formadeteccionnc";
    protected $fillable = [
        'descripcion',
        'usuariodel_id'
    ];

    //RELACION DE UNO A MUCHOS noconformidad
    public function noconformidades()
    {
        return $this->hasMany(NoConformidad::class);
    }
}
