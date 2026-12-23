<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Crea el rol "Etapas de Produccion", un usuario por cada etapa de producción,
 * su persona y la asignación persona-etapa (personaetapaprod).
 *
 * Ejecutar: php artisan db:seed --class=UsuariosEtapasProduccionSeeder --force
 *
 * Idempotente: nada se reemplaza. Si el rol, el usuario, la persona o la asignación
 * ya existen, esa parte se omite y se informa por consola. Pensado para correrlo en
 * marcha blanca y, más adelante, en producción, donde varios de estos usuarios
 * posiblemente ya existan.
 *
 * La clave de los usuarios nuevos se copia del hash del usuario PLANTILLA_CLAVE
 * ('mezclas'): así los usuarios de etapa comparten la misma clave y este archivo
 * no contiene ninguna contraseña. Si ese usuario no existe, el seeder se detiene
 * sin crear nada.
 */
class UsuariosEtapasProduccionSeeder extends Seeder
{
    /** Sucursal y área donde viven estas etapas. Ajustar si cambia el ambiente. */
    const SUCURSAL = 'Santa Ester';
    const AREA     = 'Bolsas';

    /** Usuario del que se copia el hash de la clave para los usuarios nuevos. */
    const PLANTILLA_CLAVE = 'mezclas';

    /** Cargo de las personas nuevas. Se busca por nombre: el id cambia entre ambientes. */
    const CARGO_NOMBRE = 'Jefe Produccion';

    /**
     * Menus que debe ver el rol, buscados por nombre + url (los ids NO coinciden
     * entre ambientes). Sin esto el usuario entra y no ve nada.
     */
    const MENUS = [
        ['New', '#'],
        ['Produccion', '#'],
        ['Registrar Produccion x Lote', 'regprodlote'],
    ];

    /** Permisos del rol, buscados por slug. */
    const PERMISOS = [
        'listar-registro-produccion',
        'crear-registro-produccion',
        'editar-registro-produccion',
        'guardar-registro-produccion',
        'eliminar-registro-produccion',
    ];

    /**
     * Un usuario por etapa: usuario => [nombre, apellido, etapa].
     * El nombre de la etapa debe coincidir con etapaprod.nombre.
     */
    const USUARIOS = [
        'gcampos'     => ['Gonzalo',   'Campos', 'Materias primas'],
        'mezclas'     => ['Mezclas',   'Etapa',  'Mezclado'],
        'extrusion'   => ['Extrusion', 'Etapa',  'Extrusion'],
        'impresion'   => ['Impresion', 'Etapa',  'Impresion'],
        'sellado'     => ['Sellado',   'Etapa',  'Sellado'],
        'ltorricelli' => ['Luciano',   'Torricelli', 'Distribucion de inventario Producion'],
    ];

    public function run()
    {
        $ahora = Carbon::now();

        // El cargo se busca por nombre: su id no es el mismo en cada ambiente.
        $cargoId = DB::table('cargo')->where('nombre', self::CARGO_NOMBRE)->value('id');
        if (!$cargoId) {
            $this->command->error("No existe el cargo '" . self::CARGO_NOMBRE . "'. No se pueden crear personas.");
            return;
        }

        // 1. El rol. OJO: rol.nombre es UNIQUE, asi que hay que mirar tambien los
        //    borrados logicamente; si se filtrara por deleted_at, el insert chocaria
        //    con el indice unico y el seeder abortaria sin crear nada.
        $rol = DB::table('rol')->where('nombre', 'Etapas de Produccion')->first();

        if (!$rol) {
            $rolId = DB::table('rol')->insertGetId([
                'nombre' => 'Etapas de Produccion',
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $this->command->info("Rol 'Etapas de Produccion' creado (id $rolId).");
        } elseif (!is_null($rol->deleted_at)) {
            // Existia pero estaba borrado: se reactiva en vez de insertar otro.
            $rolId = $rol->id;
            DB::table('rol')->where('id', $rolId)
              ->update(['deleted_at' => null, 'usuariodel_id' => null, 'updated_at' => $ahora]);
            $this->command->info("Rol 'Etapas de Produccion' estaba borrado y se reactivó (id $rolId).");
        } else {
            $rolId = $rol->id;
            $this->command->line("Rol 'Etapas de Produccion' ya existía (id $rolId).");
        }

        // 1b. Los menus y permisos del rol. Sin esto el usuario inicia sesion pero
        //     no ve el menu de Produccion ni puede registrar: el rol queda vacio.
        foreach (self::MENUS as $m) {
            list($nombreMenu, $urlMenu) = $m;
            $menuId = DB::table('menu')->where('nombre', $nombreMenu)->where('url', $urlMenu)->value('id');
            if (!$menuId) {
                $this->command->error("  ! no existe el menú '$nombreMenu' ($urlMenu): el rol queda sin ese menú.");
                continue;
            }
            $ya = DB::table('menu_rol')->whereNull('deleted_at')
                    ->where('rol_id', $rolId)->where('menu_id', $menuId)->exists();
            if (!$ya) {
                DB::table('menu_rol')->insert([
                    'rol_id' => $rolId, 'menu_id' => $menuId,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("  + menú '$nombreMenu' asignado al rol.");
            }
        }

        foreach (self::PERMISOS as $slug) {
            $permisoId = DB::table('permiso')->where('slug', $slug)->value('id');
            if (!$permisoId) {
                $this->command->error("  ! no existe el permiso '$slug': el rol queda sin ese permiso.");
                continue;
            }
            $ya = DB::table('permiso_rol')->whereNull('deleted_at')
                    ->where('rol_id', $rolId)->where('permiso_id', $permisoId)->exists();
            if (!$ya) {
                DB::table('permiso_rol')->insert([
                    'rol_id' => $rolId, 'permiso_id' => $permisoId,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("  + permiso '$slug' asignado al rol.");
            }
        }

        // 2. El hash de la clave, copiado del usuario plantilla.
        //    ANTES DE EJECUTAR EN PRODUCCION: comprobar quien es ese usuario alli.
        //    Si fuera la cuenta de una persona real, los usuarios nuevos nacerian con
        //    SU clave, y quien reciba la de cualquiera tendria la de esa persona.
        $plantilla = DB::table('usuario')->whereNull('deleted_at')
                       ->where('usuario', self::PLANTILLA_CLAVE)->first();
        $hash = $plantilla ? $plantilla->password : null;
        if ($plantilla) {
            $this->command->warn(
                "Los usuarios nuevos nacerán con la clave de '" . self::PLANTILLA_CLAVE .
                "' ({$plantilla->nombre}). Si no es una cuenta de etapa, cancele y revise."
            );
        }

        // La sucursal, una sola vez: dentro del bucle eran seis consultas iguales.
        $sucursalId = DB::table('sucursal')->whereNull('deleted_at')
                        ->where('nombre', self::SUCURSAL)->value('id');
        if (!$sucursalId) {
            $this->command->error("No existe la sucursal '" . self::SUCURSAL . "': los usuarios nuevos quedaran sin sucursal y no veran nada en las pantallas de CC.");
        }

        foreach (self::USUARIOS as $login => $datos) {
            list($nombre, $apellido, $etapa) = $datos;

            // 3. El usuario. Si ya existe, no se toca (puede ser una persona real).
            $usuarioId = DB::table('usuario')->whereNull('deleted_at')
                           ->where('usuario', $login)->value('id');
            $usuarioEsNuevo = !$usuarioId; // para no tocar la sucursal de uno que ya existia

            if (!$usuarioId) {
                if (!$hash) {
                    // Sin plantilla no hay clave que copiar: no se inventa ninguna.
                    $this->command->error(
                        "No existe el usuario '" . self::PLANTILLA_CLAVE . "': no se puede crear '$login'. " .
                        "Cree ese usuario primero y vuelva a ejecutar el seeder."
                    );
                    continue;
                }
                $usuarioId = DB::table('usuario')->insertGetId([
                    'usuario' => $login,
                    'password' => $hash,
                    'nombre' => trim("$nombre $apellido"),
                    'email' => $login . '@plastiservi.cl',
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("Usuario '$login' creado (id $usuarioId), con la clave de '" . self::PLANTILLA_CLAVE . "'.");
            } else {
                $this->command->line("Usuario '$login' ya existía (id $usuarioId).");
            }

            // 4. El rol del usuario.
            $tieneRol = DB::table('usuario_rol')->whereNull('deleted_at')
                          ->where('usuario_id', $usuarioId)->where('rol_id', $rolId)->exists();
            if (!$tieneRol) {
                DB::table('usuario_rol')->insert([
                    'usuario_id' => $usuarioId, 'rol_id' => $rolId,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("  + rol 'Etapas de Produccion' asignado a '$login'.");
            }

            // 4b. La sucursal del usuario. Sin ella las pantallas de CC no le
            // muestran nada: desde 2026-12-22 acotan SIEMPRE lo que listan a las
            // sucursales del usuario. Los seis usuarios de etapa nacieron sin
            // ninguna asignada y hubo que ponérsela a mano.
            // Solo al usuario que acaba de nacer: a uno que ya existia no se le
            // toca, por lo mismo que el paso 3 no lo toca (puede ser una persona
            // real), y porque sucursal_usuario la lee TODO el ERP, no solo CC:
            // anadirsela le abriria Santa Ester en todos los modulos. Si le falta,
            // se avisa y lo decide quien ejecuta el seeder.
            if ($sucursalId) {
                $tieneSuc = DB::table('sucursal_usuario')->whereNull('deleted_at')
                              ->where('usuario_id', $usuarioId)
                              ->where('sucursal_id', $sucursalId)->exists();
                if ($tieneSuc) {
                    // ya la tiene: nada que hacer
                } elseif ($usuarioEsNuevo) {
                    DB::table('sucursal_usuario')->insert([
                        'usuario_id' => $usuarioId, 'sucursal_id' => $sucursalId,
                        'created_at' => $ahora, 'updated_at' => $ahora,
                    ]);
                    $this->command->info("  + sucursal '" . self::SUCURSAL . "' asignada a '$login'.");
                } else {
                    $this->command->warn("  ! '$login' ya existía y NO tiene la sucursal '" . self::SUCURSAL . "'. No se le toca: asignarla a mano si corresponde, o no vera nada en las pantallas de CC.");
                }
            }

            // 5. La persona. Sin ella el usuario entra, pero el sistema no sabe qué etapa es la suya.
            // Un usuario con varias personas activas es la trampa conocida del proyecto:
            // elegir una al azar manda la etapa a la persona equivocada. Mejor no tocar.
            $personas = DB::table('persona')->whereNull('deleted_at')
                          ->where('usuario_id', $usuarioId)->orderBy('id')->pluck('id');
            if (count($personas) > 1) {
                $this->command->error("  ! '$login' tiene " . count($personas) . " personas activas (" . implode(', ', $personas->all()) . "). Se omite: dejar una sola y volver a ejecutar.");
                continue;
            }
            $personaId = count($personas) ? $personas[0] : null;
            if (!$personaId) {
                $personaId = DB::table('persona')->insertGetId([
                    'rut' => substr('ET-' . strtoupper($login), 0, 14), // la columna admite 14
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'direccion' => '.', 'telefono' => '.', 'ext' => '.',
                    'email' => $login . '@plastiservi.cl',
                    'cargo_id' => $cargoId,
                    'sta_editarnvcot' => 0,
                    'usuario_id' => $usuarioId,
                    'activo' => 1,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("  + persona '$nombre $apellido' creada (id $personaId).");
            }

            // 6. La etapa de esa persona, en la sucursal y el área configuradas arriba.
            $candidatas = DB::table('areaproduccionsucetapaprod as a')
                ->join('etapaprod as e', 'e.id', '=', 'a.etapaprod_id')
                ->join('areaproduccionsuc as asuc', 'asuc.id', '=', 'a.areaproduccionsuc_id')
                ->join('areaproduccion as ap', 'ap.id', '=', 'asuc.areaproduccion_id')
                ->join('sucursal as s', 's.id', '=', 'asuc.sucursal_id')
                ->whereNull('e.deleted_at')
                ->whereNull('ap.deleted_at')
                ->whereNull('s.deleted_at')
                ->where('e.nombre', $etapa)
                ->where('ap.nombre', self::AREA)
                ->where('s.nombre', self::SUCURSAL)
                ->orderBy('a.id')
                ->pluck('a.id');

            // Si hubiera mas de una coincidencia, elegir una al azar mandaria al
            // usuario a la etapa equivocada sin aviso: mejor detenerse.
            if (count($candidatas) > 1) {
                $this->command->error("  ! la etapa '$etapa' aparece " . count($candidatas) . " veces en " . self::SUCURSAL . " / " . self::AREA . ". Se omite '$login': revisar.");
                continue;
            }
            $apsucetapaId = count($candidatas) ? $candidatas[0] : null;

            if (!$apsucetapaId) {
                $this->command->error("  ! no existe la etapa '$etapa' en " . self::SUCURSAL . " / " . self::AREA . ": '$login' queda sin asignar.");
                continue;
            }

            $yaAsignada = DB::table('personaetapaprod')
                ->where('persona_id', $personaId)
                ->where('areaproduccionsucetapaprod_id', $apsucetapaId)->exists();
            if (!$yaAsignada) {
                DB::table('personaetapaprod')->insert([
                    'persona_id' => $personaId,
                    'areaproduccionsucetapaprod_id' => $apsucetapaId,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $this->command->info("  + etapa '$etapa' asignada a '$login'.");
            } else {
                $this->command->line("  = '$login' ya tenía la etapa '$etapa'.");
            }
        }

        // 7. Aviso: usuarios con más de una persona (multiplican filas en las consultas).
        $duplicados = DB::table('usuario as u')
            ->join('persona as p', function ($j) { $j->on('p.usuario_id', '=', 'u.id')->whereNull('p.deleted_at'); })
            ->whereNull('u.deleted_at')
            ->groupBy('u.id', 'u.usuario')
            ->havingRaw('COUNT(*) > 1')
            ->select('u.usuario', DB::raw('COUNT(*) as personas'))
            ->get();

        foreach ($duplicados as $d) {
            $this->command->warn("Atención: el usuario '{$d->usuario}' tiene {$d->personas} personas asociadas. Revisar.");
        }

        $this->command->info('Listo.');
    }
}
