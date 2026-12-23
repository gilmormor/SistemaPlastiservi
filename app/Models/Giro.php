<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Giro extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "giro";
    protected $fillable = [
        'nombre',
        'descripcion',
        'orden',
        'usuario_id',
        'usuariodel_id'
    ];

    //RELACION DE UNO A VARIOS
    public function clientes()
    {
        return $this->hasMany(Cliente::class);
    }

    //RELACION DE UNO A VARIOS
    public function clientetemps()
    {
        return $this->hasMany(ClienteTemp::class);
    }
}
