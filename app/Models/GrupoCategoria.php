<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GrupoCategoria extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "grupocategoria";
    protected $fillable = ['gruc_nombre','gruc_descripcion','usuariodel_id'];

    //RELACION DE UNO A VARIOS
    public function categoriaprods()
    {
        return $this->hasMany(CategoriaProd::class);
    }

}
