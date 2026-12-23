<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoriaProdGrupo extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "categoriaprodgrupo";
    protected $fillable = [
        'nombre',
        'desc',
        'comisionventas'
    ];

    //RELACION UNO A MUCHOS CategoriaProd
    public function categoriaprods()
    {
        return $this->hasMany(CategoriaProd::class);
    }
}
