<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacturaDet extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "facturadet";
    protected $fillable = [
        'factura_id',
        'producto_id',
        'nrolindet',
        'vlrcodigo',
        'nmbitem',
        'dscitem',
        'qtyitem',
        'unmditem',
        'unidadmedida_id',
        'prcitem',
        'montoitem',
        'obsdet',
        'itemkg',
        'usuariodel_id'
    ];

    //RELACION INVERSA Factura
    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }
}
