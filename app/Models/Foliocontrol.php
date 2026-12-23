<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Foliocontrol extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "foliocontrol";
    protected $fillable = [
        'doc',
        'desc',
        'ultfoliouti',
        'ultfoliohab',
        'activo',
        'bloqueo',
        'signo',
        'maxitemxdoc',
        'folmindisp',
        'usuario_id',
        'usuariodel_id'
    ];
}