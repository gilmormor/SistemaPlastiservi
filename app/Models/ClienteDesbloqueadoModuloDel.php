<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClienteDesbloqueadoModuloDel extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    //
    protected $table = "clientedesbloqueadomodulodel";
    protected $fillable = [
            'clientedesbloqueado_id',
            'clientedesbloqueadomodulo_id',
            'modulo_id',
            'cliente_id',
            'notaventa_id',
            'usuario_id'
        ];
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function clientedesbloqueado()
    {
        return $this->belongsTo(ClienteDesBloqueado::class);
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function modulo()
    {
        return $this->belongsTo(Modulo::class);
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }
    //RELACION INVERSA PARA BUSCAR EL PADRE
    public function notaventa()
    {
        return $this->belongsTo(NotaVenta::class);
    }
}
