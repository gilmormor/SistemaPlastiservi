<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permiso extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    // Upgrade Laravel 8: el helper factory() desaparecio; Permiso::factory()
    // lo reemplaza y necesita este trait (lo usa TablaPermisoSeeder).
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    use SoftDeletes;
    protected $table = 'permiso';
    protected $fillable = ['nombre','slug'];
    protected $guarded = ['id'];

    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'permiso_rol', 'permiso_id', 'rol_id')->withTimestamps();
    }
}
