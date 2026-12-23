<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Area extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "area";
    protected $fillable = [
                            'nombre',
                            'abrev',
                            'descripcion',
                            'usuariodel_id'
                        ];
                        
    //RELACION DE UNO A MUCHOS sucursal_area
    public function sucursalareas()
    {
        return $this->hasMany(SucursalArea::class);
    }
}
