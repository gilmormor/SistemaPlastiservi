<?php

namespace App\Models;

use App\Models\Seguridad\Usuario;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Persona extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "persona";
    protected $fillable = [
        'rut',
        'nombre',
        'apellido',
        'direccion',
        'telefono',
        'ext',
        'email',
        'cargo_id',
        'sta_editarnvcot', // Status para permitir editar todas las Notas de Venta y cotizaciones sin importar por quien fue creada 0=No, 1=Si
        'usuario_id',
        'activo'
    ];
    //RELACION DE MUCHOS A MUCHOS TABLA INTERMEDIA jefatura_sucursal_area_persona ENTRE JefaturaSucursalArea Y persona
    public function jefaturasucursalareas()
    {
        return $this->belongsToMany(JefaturaSucursalArea::class, 'jefatura_sucursal_area_persona','persona_id')->withTimestamps();
    }
    //RELACION INVERSA CARGO
    public function cargo()
    {
        return $this->belongsTo(Cargo::class);
    }
    //RELACION INVERSA User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    //Relacion uno a uno con Vendedor
    public function vendedor()
    {
        return $this->hasOne(Vendedor::class);
    }
    //RELACION INVERSA User
    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
    //RELACION DE UNO A MUCHOS jefaturasucursalareas
    public function jefaturasucursalarea()
    {
        return $this->hasMany(JefaturaSucursalArea::class);
    }

    //SUCURSAL FISICAMENTE DONDE ESTA LA PERSONA
    //PUEDER SER QUE LA PERSONA ESTE EN MAS DE UNA SUCURSAL DE FORMA FISICA 
    public static function sucursalFisica($usuario_id){
        $user = Usuario::findOrFail($usuario_id);
        $sucurJefAreaFis = [];
        //Antes, cuando faltaba el dato, se devolvia redirect()->...->send(). ->send() NO
        //detiene la ejecucion: manda la redireccion al navegador y el codigo sigue, asi
        //que el llamador recibia un RedirectResponse donde esperaba un array y whereIn()
        //moria con "cleanBindings() must be of the type array, object given" -19 de las
        //22 entradas del log del 01/12/2026-. Ahora se avisa en pantalla y se devuelve
        //[0], una sucursal que no existe: los dos llamadores llevan el resultado a SQL
        //(whereIn() en AreaProduccion e IN ($var) en Dte), asi que la consulta no trae
        //filas pero el SQL sigue siendo valido.
        if(!isset($user->persona)){
            avisoSucFisFaltante('El Usuario ' . $user->usuario . ' no tiene una Persona '
                . 'asignada, por eso esta pantalla no muestra datos. Se debe asignar en '
                . 'Menu: Archivos Maestros->Personas.');
            return [0];
        }
        foreach ($user->persona->jefaturasucursalareas as $jefaturasucursalarea) {
            $sucurJefAreaFis[] = $jefaturasucursalarea->sucursal_area->sucursal_id;
        }
        //La Persona existe pero no tiene jefaturas: este caso NO se detectaba, porque
        //isset() sobre una relacion vacia devuelve true (una Collection vacia no es
        //null), asi que la pantalla salia vacia sin ninguna explicacion.
        if(!count($sucurJefAreaFis)){
            avisoSucFisFaltante('Se debe asignar en Menu: Archivos Maestros->Personas, la '
                . 'Tabla jefaturaSucursalAreas (sucursal y area fisica) a Usuario '
                . $user->usuario . ', por eso esta pantalla no muestra datos.');
            return [0];
        }
        return $sucurJefAreaFis;
    }

    //RELACION MUCHO A MUCHOS CON emailxlote A TRAVES DE emailxlote_persona
    public function emailxlotes()
    {
        return $this->belongsToMany(EmailxLote::class, 'emailxlote_persona')->withTimestamps();
    }

    //RELACION MUCHO A MUCHOS CON USUARIO A TRAVES DE personaetapaprod, pasando por AreaProduccionSuc
    public function etapaprods()
    {
        return $this->belongsToMany(AreaProduccionSucEtapaProd::class, 'personaetapaprod','persona_id','areaproduccionsucetapaprod_id')->withTimestamps();
    }
}
