<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cargo extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "cargo";
    protected $fillable = [
        'nombre',
        'descripcion'
    ];
    //RELACION UNO A MUCHOS PERSONA
    public function personals()
    {
        return $this->hasMany(Persona::class);
    }
}
