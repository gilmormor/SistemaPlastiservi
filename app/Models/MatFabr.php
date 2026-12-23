<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MatFabr extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "matfabr";
    protected $fillable = [
        'nombre',
        'descripcion'
    ];

    public function acuerdotectemps()
    {
        return $this->hasMany(AcuerdoTecTemp::class);
    }
}
