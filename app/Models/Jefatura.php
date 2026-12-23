<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jefatura extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "jefatura";
    protected $fillable = [
                            'nombre',
                            'abrev',
                            'descripcion'
                        ];

    //RELACION MUCHOS A MUCHOS A TRAVES DE jefatura_sucursal_area
    public function sucursalAreas()
    {
        return $this->belongsToMany(SucursalArea::class, 'jefatura_sucursal_area')->withTimestamps();
    }
}
