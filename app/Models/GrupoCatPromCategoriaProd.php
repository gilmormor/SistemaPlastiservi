<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GrupoCatPromCategoriaProd extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = "grupocatPromcategoriaprod";
    protected $fillable = [
        'grupocatprom_id',
        'categoriaprod_id'
    ];

    //RELACION INVERSA A GrupoCatProm
    public function grupocatprom()
    {
        return $this->belongsTo(GrupoCatProm::class);
    }
    //RELACION INVERSA A CategoriaProd
    public function categoriaprod()
    {
        return $this->belongsTo(CategoriaProd::class);
    }

}
