<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductoComp extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "productocomp";
    protected $fillable = [
        'producto_id',
        'productocomp_id',
        'cant',
        'obs',
        'usuario_id',
        'usuariodel_id'
    ];

    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function productocomp()
    {
        return $this->belongsTo(Producto::class,"productocomp_id");
    }
}
