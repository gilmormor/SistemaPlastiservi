<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Operario extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "operario";
    protected $fillable = [
        'nombre',
        'desc',
        'activo',
        'usuario_id',
        'usuariodel_id'
    ];

    //RELACION MUCHO A MUCHOS CON areaproduccionsuc A TRAVES DE operario_areaproduccionsucep
    public function areaproduccionsuceps()
    {
        return $this->belongsToMany(AreaProduccionSucEtapaProd::class, 'operario_areaproduccionsucep','operario_id','areaproduccionsucep_id')->withTimestamps();
    }
    
    
}
