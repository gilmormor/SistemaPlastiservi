<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DespachoOrdAnulGuiaFact extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "despachoordanulguiafact";
    protected $fillable = [
        'despachoord_id',
        'guiadespacho',
        'guiadespachofec',
        'numfactura',
        'fechafactura',
        'numfacturafec',
        'observacion',
        'usuario_id',
        'usuariodel_id'
    ];

    //RELACION INVERSA despachoord
    public function despachoord()
    {
        return $this->belongsTo(DespachoOrd::class);
    }
}
