<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailxLotePersona extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "emailxlote_persona";
    protected $fillable = [
        'emailxlote_id',
        'persona_id'
    ];

    
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function emailxlote()
    {
        return $this->belongsTo(EmailxLote::class);
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function persona()
    {
        return $this->belongsTo(Persona::class);
    }
}
