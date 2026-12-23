<?php

namespace App\Models;

use App\Models\Seguridad\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransVeh extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;

    protected $table = 'transveh';
    protected $fillable = [
        'patente', 
        'usuario_id', 
        'usuariodel_id'
    ];
    // Relación con el usuario que lo creó
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
