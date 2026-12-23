<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportDirecciones extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "importdirecciones";
    protected $fillable = 
    [
        'rut',
        'direccion',
        'comuna_id',
        'formadepago_id',
        'formadepago',
        'plazodepago_id',
        'plazodepago',
        'nombrecontacto',
        'emailcontacto',
        'telefonocontacto',
        'nombrecontactofinanzas',
        'emailContactofinanzas',
        'telefonocontactofinanzas',
        'nombrefantasia',
        'mostrarguiasfacturas',
        'observaciones',
        'usuariodel_id' 
    ];
}
