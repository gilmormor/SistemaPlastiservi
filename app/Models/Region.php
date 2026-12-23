<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Region extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "region";
    protected $fillable = ['nombre','ordinal','orden','usuariodel_id'];

    public function provincia()
    {
        return $this->hasMany(Provincia::class);
    }
    //Relacion de uno a Muchos con Cliente
    public function clientes()
    {
        return $this->hasMany(Cliente::class,'regionp_id','region_id');
    }

}
