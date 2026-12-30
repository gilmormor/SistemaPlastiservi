<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Puebla permiso, menu, permiso_rol y menu_rol con lo que falta del Módulo Producción,
 * comparando la BD de desarrollo `biblioteca` contra la de producción (generado 2026-07-27).
 * Reemplaza a los 3 .sql equivalentes en database/seeders/sql/ (idéntico contenido, en PHP).
 *
 * Ejecutar: php artisan db:seed --class=ModuloProduccionMenuPermisoSeeder --force
 *
 * Idempotente: cada inserción verifica existencia antes (por slug en permiso,
 * por nombre+url en menu, por rol_id+permiso_id/menu_id en las tablas pivote).
 * No incluye el rol "Produccion SE" (no existe en producción, se decidió no crearlo)
 * ni acuerdotecnicoapsucetapaprod (depende de IDs de acuerdotecnico que no coinciden
 * entre ambientes, requiere remapeo manual por producto_id si se hace en el futuro).
 */
class ModuloProduccionMenuPermisoSeeder extends Seeder
{
    /** @var int Rol Administrador, id confirmado igual en biblioteca y producción */
    const ROL_ADMIN = 1;

    public function run()
    {
        DB::transaction(function () {
            $this->seedPermisos();
            $this->seedMenus();
            $this->vincularAdministrador();
            $this->eliminarMenusObsoletos();
        });

        $this->command->info('Módulo Producción: permisos, menús y vínculos con Administrador poblados correctamente.');
    }

    /**
     * El slug de un permiso NO se inventa: lo deriva del nombre el mantenedor de
     * permisos (public/assets/pages/scripts/admin/permiso/crear.js), que hace
     * nombre.toLowerCase().replace(/ /g,'-'). Un slug escrito a mano que no
     * coincide con esa regla deja la tabla con dos criterios conviviendo y luego
     * nadie encuentra el permiso por su nombre. Paso de verdad: 26 permisos del
     * Modulo Produccion/CC quedaron asi y hubo que corregirlos uno a uno.
     * Por eso esto REVIENTA el seeder en vez de avisar: si no corta, el par malo
     * se inserta igual y el problema viaja a produccion.
     */
    private function slugEsperado($nombre)
    {
        return str_replace(' ', '-', mb_strtolower($nombre, 'UTF-8'));
    }

    private function insertarSiNoExistePermiso($nombre, $slug)
    {
        $esperado = $this->slugEsperado($nombre);
        if ($slug !== $esperado) {
            throw new \Exception(
                "Permiso '$nombre': el slug '$slug' no sigue el estandar. Deberia ser '$esperado'."
            );
        }

        if (DB::table('permiso')->where('slug', $slug)->exists()) {
            return;
        }

        /* Tambien por NOMBRE, no solo por slug: en una base sembrada antes de la
           correccion de slugs el permiso existe con el nombre bueno y el slug
           viejo ('Listar Proceso Intermedio' / 'listar-etapa-externa'). Mirando
           solo el slug nuevo, este seeder insertaria un SEGUNDO permiso con el
           mismo nombre; despues CorregirSlugPermisoSeeder veria el slug nuevo
           ocupado y no tocaria el original, que es el que tiene los roles. El
           resultado: dos permisos iguales en la pantalla de roles y los usuarios
           sin acceso, en silencio. Por eso aqui se avisa y no se inserta. */
        $porNombre = DB::table('permiso')->where('nombre', $nombre)->first();
        if ($porNombre) {
            $this->command->warn(
                "  '$nombre' ya existe con slug '{$porNombre->slug}' (se esperaba '$slug'): "
                . "no se inserta. Ejecutar CorregirSlugPermisoSeeder."
            );
            return;
        }
        DB::table('permiso')->insert([
            'nombre' => $nombre,
            'slug' => $slug,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }

    private function seedPermisos()
    {
        $permisos = [
            ['Listar OT', 'listar-ot'],
            ['Crear OT', 'crear-ot'],
            ['Editar OT', 'editar-ot'],
            ['Guardar OT', 'guardar-ot'],
            ['Eliminar OT', 'eliminar-ot'],
            ['Listar OTNV', 'listar-otnv'],
            ['Crear OTNV', 'crear-otnv'],
            ['Editar OTNV', 'editar-otnv'],
            ['Guardar OTNV', 'guardar-otnv'],
            ['Eliminar OTNV', 'eliminar-otnv'],
            ['Ver pdf ot', 'ver-pdf-ot'],
            ['Listar Reporte OT', 'listar-reporte-ot'],
            ['Listar Aprobar OT', 'listar-aprobar-ot'],
            ['Listar Envia Item OT Prog', 'listar-envia-item-ot-prog'],
            ['Listar Programacion Item OT', 'listar-programacion-item-ot'],
            ['Listar Maquina Grupo', 'listar-maquina-grupo'],
            ['Crear Maquina Grupo', 'crear-maquina-grupo'],
            ['Editar Maquina Grupo', 'editar-maquina-grupo'],
            ['Guardar Maquina Grupo', 'guardar-maquina-grupo'],
            ['Eliminar Maquina Grupo', 'eliminar-maquina-grupo'],
            ['Listar Maquina', 'listar-maquina'],
            ['Crear Maquina', 'crear-maquina'],
            ['Editar Maquina', 'editar-maquina'],
            ['Guardar Maquina', 'guardar-maquina'],
            ['Eliminar Maquina', 'eliminar-maquina'],
            ['Listar Atributo', 'listar-atributo'],
            ['Crear Atributo', 'crear-atributo'],
            ['Editar Atributo', 'editar-atributo'],
            ['Guardar Atributo', 'guardar-atributo'],
            ['Eliminar Atributo', 'eliminar-atributo'],
            ['Listar Operario', 'listar-operario'],
            ['Crear Operario', 'crear-operario'],
            ['Editar Operario', 'editar-operario'],
            ['Guardar Operario', 'guardar-operario'],
            ['Eliminar Operario', 'eliminar-operario'],
            ['Listar Area Produccion Suc Etapa Prod', 'listar-area-produccion-suc-etapa-prod'],
            ['Listar Etapa de Produccion', 'listar-etapa-de-produccion'],
            ['Crear Etapa de Produccion', 'crear-etapa-de-produccion'],
            ['Editar Etapa de Produccion', 'editar-etapa-de-produccion'],
            ['Guardar Etapa de Produccion', 'guardar-etapa-de-produccion'],
            ['Eliminar Etapa de Produccion', 'eliminar-etapa-de-produccion'],
            ['Editar Area Produccion Suc Fase', 'editar-area-produccion-suc-fase'],
            ['Editar Area Produccion Suc Etapa Prod', 'editar-area-produccion-suc-etapa-prod'],
            ['Guardar Area Produccion Suc Etapa Prod', 'guardar-area-produccion-suc-etapa-prod'],
            ['Listar Acuerdo Tecnico Etapa de Produccion', 'listar-acuerdo-tecnico-etapa-de-produccion'],
            ['Editar Acuerdo Tecnico Etapa de Produccion', 'editar-acuerdo-tecnico-etapa-de-produccion'],
            ['Guardar Acuerdo Tecnico Etapa de Produccion', 'guardar-acuerdo-tecnico-etapa-de-produccion'],
            ['Editar etapas productivas en Programar produccion', 'editar-etapas-productivas-en-programar-produccion'],
            ['Listar Registro Produccion', 'listar-registro-produccion'],
            ['Crear Registro Produccion', 'crear-registro-produccion'],
            ['Editar Registro Produccion', 'editar-registro-produccion'],
            ['Guardar Registro Produccion', 'guardar-registro-produccion'],
            ['Eliminar Registro Produccion', 'eliminar-registro-produccion'],
            ['Listar Persona EtapaProd', 'listar-persona-etapaprod'],
            ['Editar Persona EtapaProd', 'editar-persona-etapaprod'],
            ['Guardar Persona EtapaProd', 'guardar-persona-etapaprod'],
            ['Listar EtapasProd x Persona', 'listar-etapasprod-x-persona'],
            ['Listar invbodegatipo', 'listar-invbodegatipo'],
            ['Crear invbodegatipo', 'crear-invbodegatipo'],
            ['Editar invbodegatipo', 'editar-invbodegatipo'],
            ['Guardar invbodegatipo', 'guardar-invbodegatipo'],
            ['Eliminar invbodegatipo', 'eliminar-invbodegatipo'],
            ['Listar Registro Produccion Aprobar Supervidor', 'listar-registro-produccion-aprobar-supervidor'],
            ['Ver pdf OP', 'ver-pdf-op'],
            ['Cambiar estatus Requiere Fabricacion Nota de venta', 'cambiar-estatus-requiere-fabricacion-nota-de-venta'],
            ['Listar  ccparam', 'listar--ccparam'],
            ['Crear ccparam', 'crear-ccparam'],
            ['Editar ccparam', 'editar-ccparam'],
            ['Guardar ccparam', 'guardar-ccparam'],
            ['Eliminar ccparam', 'eliminar-ccparam'],
            ['Listar Parametros CC', 'listar-parametros-cc'],
            ['Actualizar Parametros CC', 'actualizar-parametros-cc'],
            ['Listar Param CC por Etapa', 'listar-param-cc-por-etapa'],
            ['Guardar Param CC por Etapa', 'guardar-param-cc-por-etapa'],
            ['Actualizar Param CC por Etapa', 'actualizar-param-cc-por-etapa'],
            ['Eliminar Param CC por Etapa', 'eliminar-param-cc-por-etapa'],
            ['Ver PDF Muestra CC', 'ver-pdf-muestra-cc'],
            /* Sin tilde a proposito: el slug se deriva del nombre tal cual
               (minusculas y espacios por guiones) y en toda la tabla permiso no
               hay un solo slug acentuado. Con tilde en el nombre saldria
               'ver-etiqueta-registro-produccion' con tilde y se saldria del estandar. */
            ['Ver Etiqueta Registro Produccion', 'ver-etiqueta-registro-produccion'],
            // Tarja de pallet: permiso aparte del de la etiqueta. Son dos
            // documentos distintos y no todos los que ven la etiqueta en
            // despacho o inventario tienen por que imprimir la tarja.
            ['Ver Tarja de Pallet', 'ver-tarja-de-pallet'],
            ['Supervisar CC Muestras', 'supervisar-cc-muestras'],
            ['Listar CC Desbloqueo Muestras', 'listar-cc-desbloqueo-muestras'],
            ['Guardar CC Desbloqueo Muestras', 'guardar-cc-desbloqueo-muestras'],
            ['Listar Reporte CC Muestra', 'listar-reporte-cc-muestra'],
            ['Reporte CC por Lote', 'reporte-cc-por-lote'],
            // Estos ya existían en el ambiente de referencia usado para generar este
            // seeder (con id distinto al de biblioteca), pero en otros ambientes
            // (ej. "marchablanca") no existen para nada. Se agregan aquí también
            // para que se creen si faltan, no solo para vincularlos a Administrador.
            ['Listar Muestras CC', 'listar-muestras-cc'],
            ['Crear Muestra CC', 'crear-muestra-cc'],
            ['Ver Muestra CC', 'ver-muestra-cc'],
            ['Liberar Muestra CC', 'liberar-muestra-cc'],
            ['Anular Muestra CC', 'anular-muestra-cc'],
            ['Trazabilidad Documento', 'trazabilidad-documento'],
        ];

        foreach ($permisos as [$nombre, $slug]) {
            $this->insertarSiNoExistePermiso($nombre, $slug);
        }
    }

    private function insertarSiNoExisteMenu($menu_id, $nombre, $url, $orden, $icono)
    {
        /* Lo que identifica un menu es su URL, NO su nombre: el nombre es una
           etiqueta y cada base puede tenerla distinta. Buscando por nombre + url
           este seeder duplicaba menus que ya existian con otro texto:

             'Habilitar  Cliente'      ya era  clientedesbloqueado
             'Desbloquear Cliente'     se inserto de nuevo con la misma url

           Pasaba con clientebloqueado, clientedesbloqueado, clientedesbloqueadopro
           y reportinvstockvend. El usuario veia la opcion dos veces en el menu, y
           la copia nueva no tenia los roles de la original.

           Excepcion: los menus CONTENEDORES tienen url '#' y hay muchos, asi que
           para esos no alcanza la url -encontraria cualquiera- y hay que comparar
           tambien el nombre y de quien cuelgan. */
        if ($url === '#') {
            $existente = DB::table('menu')
                ->where('nombre', $nombre)
                ->where('url', $url)
                ->where('menu_id', $menu_id)
                ->first();
        } else {
            $existente = DB::table('menu')->where('url', $url)->first();
        }

        if ($existente) {
            return $existente->id;
        }
        return DB::table('menu')->insertGetId([
            'menu_id' => $menu_id,
            'nombre' => $nombre,
            'url' => $url,
            'orden' => $orden,
            'icono' => $icono,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }

    private function seedMenus()
    {
        // Filas independientes: hijas de menús ya existentes (58 Clientes, 107 Inventario),
        // y una raíz nueva (Tipo Bodega, menu_id=0)
        $this->insertarSiNoExisteMenu(58, 'Bloquear Cliente', 'clientebloqueado', 3, 'fa-lock');
        $this->insertarSiNoExisteMenu(107, 'Inv Stock Vend', 'reportinvstockvend', 5, 'fa-map-o');
        $this->insertarSiNoExisteMenu(58, 'Desbloquear Cliente', 'clientedesbloqueado', 7, 'fa-unlock');
        $this->insertarSiNoExisteMenu(58, 'Desbloquear Cliente Pro', 'clientedesbloqueadopro', 8, 'fa-unlock text-blue');
        $this->insertarSiNoExisteMenu(0, 'Tipo Bodega', 'invbodegatipo', 1, 'fa-square-o');

        // Nivel 1: Produccion (padre=185, "New", ya existe igual en ambos ambientes)
        $idProduccion = $this->insertarSiNoExisteMenu(185, 'Produccion', '#', 3, 'fa-industry');

        // Nivel 2: hijos directos de Produccion
        $nivel2 = [
            ['Orden Trabajo NV', 'otnv', 7, 'fa-cog'],
            ['Programacion', 'otitemprogramacion', 12, 'fa-calendar'],
            ['Cargar Materia Prima', '#', 16, 'fa-dropbox'],
            ['Extrusión', '#', 14, 'fa-cogs'],
            ['Orden Trabajo', 'ot', 6, 'fa-cog text-aqua'],
            ['Orden Trabajo Rep', 'reportot', 8, 'fa-file-pdf-o'],
            ['Aprobar OT', 'otaprobar', 9, 'fa-thumbs-o-up'],
            ['Envia Item OT a Prog.', 'otitemenvprogprod', 10, 'fa-industry'],
            ['Operario', 'operario', 5, 'fa-odnoklassniki'],
            ['Etapa Prod x Area Produc', 'areaproduccionsucetapaprod', 2, 'fa-sort-amount-asc'],
            ['Etapas de Produccion', 'etapaprod', 1, 'fa-list-ol'],
            ['AT Etapas Produccion', 'acuerdotecnicoetapaprod', 3, 'fa-list-ol'],
            ['Persona Etapa Produccion', 'personaetapaprod', 4, 'fa-user'],
            ['Aprobar Registro Produccion', 'opdetregprodtempaprobsup', 14, 'fa-thumbs-o-up'],
            ['Trazabilidad OP', 'op/seguimiento', 15, 'fa-share-alt'],
            ['Consulta Lote', 'reportcclote', 18, 'fa fa-search'],
            ['Trazabilidad Documento', 'trazabilidaddocumento', 20, 'fa-search'],
        ];
        foreach ($nivel2 as [$nombre, $url, $orden, $icono]) {
            $this->insertarSiNoExisteMenu($idProduccion, $nombre, $url, $orden, $icono);
        }

        // Nivel 2 (padres intermedios, también hijos de Produccion)
        $idMaquinas = $this->insertarSiNoExisteMenu($idProduccion, 'Maquinas', '#', 11, 'fa-stack-exchange');
        $idRegProd = $this->insertarSiNoExisteMenu($idProduccion, 'Registro de Produccion', 'opdetregprodtemp', 13, 'fa-industry');
        $idCC = $this->insertarSiNoExisteMenu($idProduccion, 'Control de Calidad', '#', 17, 'fa-certificate');

        // Nivel 3: hijos de Maquinas
        $this->insertarSiNoExisteMenu($idMaquinas, 'Maquina Grupo', 'maquinagrupo', 1, 'fa-trello');
        $this->insertarSiNoExisteMenu($idMaquinas, 'Maquina', 'maquina', 2, 'fa-simplybuilt');
        $this->insertarSiNoExisteMenu($idMaquinas, 'Atributos', 'atributo', 3, 'fa-stack-overflow');

        // Nivel 3: hijos de Registro de Produccion
        // Nota: 'Mezclado','Extrusion.','Impresion','Sellado' (set/2..set/5) se eliminaron
        // (ver eliminarMenusObsoletos) por estar mal configurados; solo se deja 'Mezclas'.
        $this->insertarSiNoExisteMenu($idRegProd, 'Mezclas', 'opdetregprodtemp/set/1', 1, 'fa-magic');

        // Nivel 3: hijos de Control de Calidad
        $this->insertarSiNoExisteMenu($idCC, '🔬 Reg Muestra', 'ccregistmuestra', 1, 'fa fa-flask');
        $this->insertarSiNoExisteMenu($idCC, 'Supervisar Muestra CC', 'ccmuestrasuper', 2, 'fa fa-check-square-o');
        $this->insertarSiNoExisteMenu($idCC, 'Desbloquear CC Muestra', 'ccdesbloqueo', 3, 'fa fa-unlock text-blue');
        $this->insertarSiNoExisteMenu($idCC, 'CC Muestra', 'reportccmuestra', 4, 'fa-file-pdf-o');
        $this->insertarSiNoExisteMenu($idCC, 'Cobertura CC', 'reportcoberturacc', 5, 'fa fa-shield');
        // Parametros de medicion que usa CC para evaluar las muestras. Sus permisos
        // (listar/crear/editar/guardar/eliminar-ccparam) ya se crean mas arriba.
        $this->insertarSiNoExisteMenu($idCC, 'Parametros Control de calidad', 'ccparam', 6, 'fa-eyedropper');
    }

    /**
     * Vincula al rol Administrador los permisos y menús del Módulo Producción que en
     * biblioteca (origen) ya estaban vinculados a Administrador. Incluye tanto los que
     * insertó seedPermisos()/seedMenus() como algunos que ya existían en destino con
     * otro id (creados por una migración anterior sin vincularlos a ningún rol).
     */
    private function vincularAdministrador()
    {
        $slugsPermisos = [
            'listar-ot', 'crear-ot', 'editar-ot', 'guardar-ot', 'eliminar-ot',
            'listar-otnv', 'crear-otnv', 'editar-otnv', 'guardar-otnv', 'eliminar-otnv',
            'ver-pdf-ot', 'listar-reporte-ot', 'listar-aprobar-ot', 'listar-envia-item-ot-prog',
            'listar-programacion-item-ot', 'listar-maquina-grupo', 'crear-maquina-grupo',
            'editar-maquina-grupo', 'guardar-maquina-grupo', 'eliminar-maquina-grupo',
            'listar-maquina', 'crear-maquina', 'editar-maquina', 'guardar-maquina', 'eliminar-maquina',
            'listar-atributo', 'crear-atributo', 'editar-atributo', 'guardar-atributo', 'eliminar-atributo',
            'listar-operario', 'crear-operario', 'editar-operario', 'guardar-operario', 'eliminar-operario',
            'listar-area-produccion-suc-etapa-prod', 'listar-etapa-de-produccion', 'crear-etapa-de-produccion',
            'editar-etapa-de-produccion', 'guardar-etapa-de-produccion', 'eliminar-etapa-de-produccion',
            'editar-area-produccion-suc-fase', 'editar-area-produccion-suc-etapa-prod',
            'guardar-area-produccion-suc-etapa-prod', 'listar-acuerdo-tecnico-etapa-de-produccion',
            'editar-acuerdo-tecnico-etapa-de-produccion', 'guardar-acuerdo-tecnico-etapa-de-produccion',
            'editar-etapas-productivas-en-programar-produccion', 'listar-registro-produccion',
            'crear-registro-produccion', 'editar-registro-produccion', 'guardar-registro-produccion',
            'eliminar-registro-produccion', 'listar-persona-etapaprod', 'editar-persona-etapaprod',
            'guardar-persona-etapaprod', 'listar-etapasprod-x-persona', 'listar-invbodegatipo',
            'crear-invbodegatipo', 'editar-invbodegatipo', 'guardar-invbodegatipo', 'eliminar-invbodegatipo',
            'listar-registro-produccion-aprobar-supervidor', 'ver-pdf-op',
            'cambiar-estatus-requiere-fabricacion-nota-de-venta', 'listar--ccparam', 'crear-ccparam',
            'editar-ccparam', 'guardar-ccparam', 'eliminar-ccparam', 'listar-parametros-cc', 'actualizar-parametros-cc',
            'listar-param-cc-por-etapa', 'guardar-param-cc-por-etapa', 'actualizar-param-cc-por-etapa',
            'eliminar-param-cc-por-etapa', 'ver-pdf-muestra-cc', 'ver-etiqueta-registro-produccion',
            'ver-tarja-de-pallet',
            'supervisar-cc-muestras', 'listar-cc-desbloqueo-muestras', 'guardar-cc-desbloqueo-muestras',
            'listar-reporte-cc-muestra', 'reporte-cc-por-lote',
            // Faltaba: se creaba en seedPermisos() pero no se vinculaba a ningun rol,
            // mientras el menu si estaba vinculado. La opcion salia en el menu del
            // administrador y al pulsarla can() la denegaba. Detectado 2026-12-22.
            'trazabilidad-documento',
            // Estos ya existían en producción con un id distinto al de biblioteca
            // (creados por una migración anterior que solo insertaba el permiso,
            // sin vincularlo a ningún rol). Detectado 2026-07-29 al probar en producción.
            'listar-muestras-cc', 'crear-muestra-cc', 'ver-muestra-cc',
            'liberar-muestra-cc', 'anular-muestra-cc', 'reporte-cobertura-cc',
        ];

        foreach ($slugsPermisos as $slug) {
            $permiso = DB::table('permiso')->where('slug', $slug)->first();
            if (!$permiso) {
                continue;
            }
            $existe = DB::table('permiso_rol')
                ->where('rol_id', self::ROL_ADMIN)
                ->where('permiso_id', $permiso->id)
                ->exists();
            if (!$existe) {
                DB::table('permiso_rol')->insert([
                    'rol_id' => self::ROL_ADMIN,
                    'permiso_id' => $permiso->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            }
        }

        $menusNuevos = [
            ['Bloquear Cliente', 'clientebloqueado'],
            ['Inv Stock Vend', 'reportinvstockvend'],
            ['Desbloquear Cliente', 'clientedesbloqueado'],
            ['Desbloquear Cliente Pro', 'clientedesbloqueadopro'],
            ['Tipo Bodega', 'invbodegatipo'],
            ['Produccion', '#'],
            ['Orden Trabajo NV', 'otnv'],
            ['Programacion', 'otitemprogramacion'],
            ['Cargar Materia Prima', '#'],
            ['Extrusión', '#'],
            ['Orden Trabajo', 'ot'],
            ['Orden Trabajo Rep', 'reportot'],
            ['Aprobar OT', 'otaprobar'],
            ['Envia Item OT a Prog.', 'otitemenvprogprod'],
            ['Operario', 'operario'],
            ['Etapa Prod x Area Produc', 'areaproduccionsucetapaprod'],
            ['Etapas de Produccion', 'etapaprod'],
            ['AT Etapas Produccion', 'acuerdotecnicoetapaprod'],
            ['Persona Etapa Produccion', 'personaetapaprod'],
            ['Aprobar Registro Produccion', 'opdetregprodtempaprobsup'],
            ['Trazabilidad OP', 'op/seguimiento'],
            ['Maquinas', '#'],
            ['Registro de Produccion', 'opdetregprodtemp'],
            ['Control de Calidad', '#'],
            ['Maquina Grupo', 'maquinagrupo'],
            ['Maquina', 'maquina'],
            ['Atributos', 'atributo'],
            ['Mezclas', 'opdetregprodtemp/set/1'],
            ['🔬 Reg Muestra', 'ccregistmuestra'],
            ['Supervisar Muestra CC', 'ccmuestrasuper'],
            ['Desbloquear CC Muestra', 'ccdesbloqueo'],
            ['CC Muestra', 'reportccmuestra'],
            ['Cobertura CC', 'reportcoberturacc'],
            ['Consulta Lote', 'reportcclote'],
            ['Trazabilidad Documento', 'trazabilidaddocumento'],
            ['Parametros Control de calidad', 'ccparam'],
        ];

        foreach ($menusNuevos as [$nombre, $url]) {
            $menu = DB::table('menu')->where('nombre', $nombre)->where('url', $url)->first();
            if (!$menu) {
                continue;
            }
            $existe = DB::table('menu_rol')
                ->where('rol_id', self::ROL_ADMIN)
                ->where('menu_id', $menu->id)
                ->exists();
            if (!$existe) {
                DB::table('menu_rol')->insert([
                    'rol_id' => self::ROL_ADMIN,
                    'menu_id' => $menu->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            }
        }
    }

    /**
     * Elimina menús mal configurados que no deben existir en ningún ambiente:
     * 'Mezclado','Extrusion.','Impresion','Sellado' bajo 'Registro de Produccion'
     * (opdetregprodtemp/set/2..5). Detectado 2026-08-05, se decidió eliminarlos
     * tanto en desarrollo como al poblar producción. Idempotente: no falla si ya
     * no existen (por ejemplo, si ya se eliminaron manualmente en desarrollo).
     */
    private function eliminarMenusObsoletos()
    {
        $urlsObsoletas = [
            'opdetregprodtemp/set/2',
            'opdetregprodtemp/set/3',
            'opdetregprodtemp/set/4',
            'opdetregprodtemp/set/5',
        ];

        $idsMenu = DB::table('menu')->whereIn('url', $urlsObsoletas)->pluck('id');
        if ($idsMenu->isEmpty()) {
            return;
        }

        DB::table('menu_rol')->whereIn('menu_id', $idsMenu)->delete();
        DB::table('menu')->whereIn('id', $idsMenu)->delete();
    }
}
