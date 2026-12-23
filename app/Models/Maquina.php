<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Maquina extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "maquina";
    protected $fillable = [
        'sucursal_id',
        'maquinagrupo_id',
        'nombre',
        // kg que esta maquina puede procesar de mas (extrusoras sin cuenta metros)
        'kgexceso_permitido',
        'desc',
        'usuario_id',
        'usuariodel_id'
    ];

    //Relacion inversa a Sucursal
    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }
    //Relacion inversa a MaquinaGrupo
    public function maquinagrupo()
    {
        return $this->belongsTo(MaquinaGrupo::class);
    }

    //RELACION MUCHO A MUCHOS CON etapaprod A TRAVES DE maquinaetapaprod
    public function etapaprods()
    {
        return $this->belongsToMany(EtapaProd::class, 'maquinaetapaprod','maquina_id','etapaprod_id')->withTimestamps();
    }

    
}
