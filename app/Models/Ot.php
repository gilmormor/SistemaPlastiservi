<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Seguridad\Usuario;
use App\User;
use Illuminate\Support\Facades\DB;

class Ot extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    use SoftDeletes;
    protected $table = "ot";
    protected $fillable = [
        'fechahora',
        'cliente_id',
        'sucursal_id',
        'obs',
        'fechaestdesp',
        'vendedor_id',
        'kg',
        'kgprod',
        'neto',
        'iva',
        'total',
        'usuario_id',
        'aprobstatus',
        'aprobusu_id',
        'aprobfechahora',
        'obsrechazo',
        'usuariodel_id'
    ];

    //RELACION DE UNO A MUCHOS otdet
    public function otdets()
    {
        return $this->hasMany(OtDet::class,'ot_id');
    }
    //RELACION INVERSA Cliente
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }
    //Relacion inversa a Sucursal
    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }
    //Relacion inversa a Vendedor
    public function vendedor()
    {
        return $this->belongsTo(Vendedor::class);
    }
    //Relacion inversa a Usuario
    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
    //Relacion inversa a User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    //Relacion inversa a Usuario quien aprobo el registro
    public function aprobusu()
    {
        return $this->belongsTo(Usuario::class);
    }
    //RELACION de uno a uno otnotaventa
    public function otnotaventa()
    {
        return $this->hasOne(OtNotaVenta::class);
    }    
    //RELACION de uno a uno otanul
    public function otanul()
    {
        return $this->hasOne(OtAnul::class);
    }

    //RELACION DE UNO A MUCHOS OtOc
    public function otocs()
    {
        return $this->hasMany(OtOc::class,'ot_id');
    }
    
    //RELACION DE UNO A UNO OtOc
    public function otoc()
    {
        return $this->hasOne(OtOc::class,'ot_id');
    }

    public static function reportot($request){
        $user = Usuario::findOrFail(auth()->id());

        $aux_condvendedor_id = " true";
        if(isset($user->persona->vendedor)){
            $aux_vendedor_id = $user->persona->vendedor->id;
            $aux_condvendedor_id = "ot.vendedor_id = $aux_vendedor_id";
        }
    
        if(!isset($request->fechad) or !isset($request->fechah) or empty($request->fechad) or empty($request->fechah)){
            $aux_condFecha = " true";
        }else{
            $fecha = date_create_from_format('d/m/Y', $request->fechad);
            $fechad = date_format($fecha, 'Y-m-d');
            $fecha = date_create_from_format('d/m/Y', $request->fechah);
            $fechah = date_format($fecha, 'Y-m-d');
            $aux_condFecha = "DATE(ot.fechahora)>='$fechad' and DATE(ot.fechahora)<='$fechah'";
        }
        if(!isset($request->rut) or empty($request->rut)){
            $aux_condrut = " true";
        }else{
            $aux_condrut = "cliente.rut='$request->rut'";
        }
        if(!isset($request->oc_id) or empty($request->oc_id)){
            $aux_condoc_id = " true";
        }else{
            $aux_condoc_id = "otoc.oc_id='$request->oc_id'";
            $aux_condFecha = " true";
        }
        if(!isset($request->notaventa_id) or empty($request->notaventa_id)){
            $aux_condnotaventa_id = " true";
        }else{
            $aux_condnotaventa_id = "otnotaventa.notaventa_id='$request->notaventa_id'";
            $aux_condFecha = " true";
        }
    
        if(!isset($request->comuna_id) or empty($request->comuna_id)){
            $aux_condcomuna_id = " true";
        }else{
            $aux_condcomuna_id = "cliente.comunap_id='$request->comuna_id'";
        }
    
        if(!isset($request->dtenotnull) or empty($request->dtenotnull)){
            $aux_conddtenotnull = " true";
        }else{
            $aux_conddtenotnull = "ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))";
        }

        if(!isset($request->arrdte_id) or empty($request->arrdte_id)){
            $aux_conddtenotnull = " true";
        }else{
            $aux_conddtenotnull = "ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))";
        }
        if(!isset($request->arrdte_id) or empty($request->arrdte_id)){
            $aux_conddtedet = " true";
        }else{
            $aux_conddtedet = "dte.id IN ($request->strdte_id)";
        }

        if(!isset($request->ot_id) or empty($request->ot_id)){
            $aux_condot_id = " true";
        }else{
            $aux_condot_id = "ot.id = $request->ot_id";
            $aux_condFecha = " true";
        }

        if(!isset($request->aprobstatus) or empty($request->aprobstatus)){
            $aux_aprobstatus = " true";
        }else{
            switch ($request->aprobstatus) {
                case 0:
                    $aux_aprobstatus = " true";
                    break;
                case 1:
                    $aux_aprobstatus = " isnull(otanul.obs)";
                    break;    
                case 2:
                    $aux_aprobstatus = " not isnull(otanul.obs)";
                    break;
            }
        }
        if(!isset($request->aux_estado) or empty($request->aux_estado) or $request->aux_estado == "") {
            $aux_estado = " true";
        }else{
            $noanul = "";
            if(isset($request->noanul)){
                $noanul = " AND isnull(otanul.ot_id)";
            }
            switch ($request->aux_estado) {
                case 1:
                    $aux_estado = " (ot.aprobstatus = 0 or ot.aprobstatus = 3) $noanul";
                    break;
                case 2:
                    $aux_estado = " ot.aprobstatus = 1 $noanul";
                    break;
                case 3:
                    $aux_estado = " ot.aprobstatus = 2 $noanul";
                    break;
                case 4:
                    $aux_estado = " not isnull(otanul.ot_id)";
                    break;
                /* case 2:
                    $aux_estado = " isnull(otanul.obs)";
                    break; */
            }
        }
        

        //dd($aux_condfoliocontrol_id);
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);
        $aux_condsucurArray = "ot.sucursal_id  in ($sucurcadena)";
        if(!isset($request->sucursal_id) or empty($request->sucursal_id) or ($request->sucursal_id == "")){
            $aux_sucursal_idCond = "true";
        }else{
            $aux_sucursal_idCond = "ot.sucursal_id = $request->sucursal_id";
        }
        $aux_centroeconomico_idCond = " true ";
        /* if(!isset($request->centroeconomico_id) or empty($request->centroeconomico_id) or ($request->centroeconomico_id == "")){
            $aux_centroeconomico_idCond = "true";
        }else{
            $aux_centroeconomico_idCond = "ot.centroeconomico_id = $request->centroeconomico_id";
        } */
        if(!isset($request->vendedor_id) or empty($request->vendedor_id) or ($request->vendedor_id == "")){
            $aux_vendedor_idCond = "true";
        }else{
            $aux_vendedor_idCond = "ot.vendedor_id in ($request->vendedor_id)";
        }

        // Permiso propio para OT: antes se reutilizaba 'ver-facturas-de-todos-los-usuarios',
        // lo que obligaba a dar acceso a facturas para poder ver las OT de otros usuarios.
        // 'ver-ot-de-todos-los-usuarios' se asigna a los mismos roles que ya tenian el de
        // facturas (ver PermisoVerOtTodosUsuariosSeeder), asi que el comportamiento no cambia.
        $aux_verTodasOt = can('ver-ot-de-todos-los-usuarios',false);
        $aux_condFiltrarxUsuario = " true ";
        if(!$aux_verTodasOt){
            $aux_condFiltrarxUsuario = " ot.usuario_id = $user->id ";
        }

        //Incluido el 13/05/2024, para el reporte ReportDTEFacController.
        if(!isset($request->producto_id) or empty($request->producto_id) or ($request->producto_id == "")){
            $aux_producto_idCond = "true";
        }else{
            $aux_producto_idCond = "ot.id in (SELECT otdet.ot_id FROM otdet WHERE otdet.producto_id in ($request->producto_id) and ot.id=otdet.ot_id and isnull(otdet.deleted_at))";
        }

        if(!isset($request->areaproduccion_id) or empty($request->areaproduccion_id) or ($request->areaproduccion_id == "")){
            $aux_areaproduccion_idCond = "true";
        }else{
            $aux_areaproduccion_idCond = "ot.id in 
            (SELECT otdet.ot_id FROM otdet INNER JOIN producto
            ON producto.id = otdet.producto_id
            INNER JOIN categoriaprod
            ON categoriaprod.id = producto.categoriaprod_id
            WHERE categoriaprod.areaproduccion_id in ($request->areaproduccion_id) and ot.id=otdet.ot_id and isnull(otdet.deleted_at))";
        }

        
        if(!isset($request->modulo_id) or empty($request->modulo_id) or ($request->modulo_id == "")){
            $aux_modulo_id = "0";
        }else{
            $aux_modulo_id = $request->modulo_id;
        }

        $aux_condnd = "";
        $aux_condnd = "ot.id NOT IN (SELECT otnotaventa.ot_id FROM otnotaventa WHERE ISNULL(otnotaventa.deleted_at))";
        $aux_condnd = "ot.id IN (SELECT otnotaventa.ot_id FROM otnotaventa WHERE ISNULL(otnotaventa.deleted_at))";

        //AND ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))

        $sql = "SELECT ot.id,ot.fechahora,cliente.razonsocial,cliente.rut,ot.kg,
        IFNULL(otoc.oc_id,notaventa.oc_id) as oc_id,IFNULL(otoc.oc_file,notaventa.oc_file) as oc_file,
        IFNULL(otoc.oc_id,null) as staus_oc,ot.aprobstatus,
        comuna.nombre as comuna_nombre,
        UNIX_TIMESTAMP(ot.updated_at) as updatednum_at,ot.updated_at,
        clientebloqueado.descripcion as clientebloqueado_descripcion,
        if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
        cliente.limitecredito,
        IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
        IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
        IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
        IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
        -- MAX y no el campo suelto: la consulta agrupa por ot.id y, si el
        -- cliente tiene varios desbloqueos, el grupo trae filas con el modulo
        -- y filas en NULL. Sin agregar, MySQL devuelve una cualquiera: podia
        -- entregar NULL aunque el desbloqueo existiera, y la pantalla pintaba
        -- el candado. MAX toma el valor cuando lo hay.
        MAX(modulo.stamodapl) as modulo_stamodapl,MAX(clientedesbloqueadomodulo.modulo_id) as modulo_id,
        IFNULL(clientedesbloqueadopro.obs,'') AS clientedesbloqueadopro_obs,
        -- DISTINCT en el SUM y en el GROUP_CONCAT: los LEFT JOIN de esta consulta
        -- (clientedesbloqueado, acuerdotecnico, otoc, otanul...) pueden devolver
        -- varias filas por cada otdet, multiplicandolo. Ej: un cliente con 3
        -- desbloqueos hacia que cada item apareciera 3 veces en el detalle y que
        -- aux_totalkg quedara inflado 3x. Como no existen dos otdet identicos
        -- dentro de una misma OT (verificado sobre todos los registros), DISTINCT
        -- elimina solo las copias generadas por el fan-out.
        (SELECT IFNULL(SUM(od2.kg),0) FROM otdet od2 WHERE od2.ot_id = ot.id AND ISNULL(od2.deleted_at)) as aux_totalkg,
        '' as obsdev, '' as rutaeditar,
        otnotaventa.notaventa_id,notaventa.cotizacion_id,comuna.nombre as nombre_comuna,
        otanul.obs as otanul_obs,otanul.created_at as otanulcreated_at,
        -- otdet.obs va al final para no desplazar los campos que ya se leian.
        -- IFNULL es imprescindible: CONCAT_WS omite los NULL, y una observacion
        -- vacia dejaria la fila con un campo menos, corriendo todo el parseo.
        -- Se le quitan | y ; porque son los separadores de esta cadena: una
        -- observacion que los trajera partiria el detalle en pedazos.
        GROUP_CONCAT(
            DISTINCT CONCAT_WS('|', otdet.producto_id, otdet.cant, otdet.preciounit, otdet.subtotal,otdet.kg, otdet.kgprod, if(ISNULL(acuerdotecnico.id),0,acuerdotecnico.id),unidadmedida.nombre, otdet.requiere_fabricacion,
                     REPLACE(REPLACE(IFNULL(otdet.obs,''), '|', ' '), ';', ' '))
            SEPARATOR ';'
        ) AS nvdetalle
        FROM ot INNER JOIN otdet
        ON ot.id = otdet.ot_id
        INNER JOIN cliente
        ON cliente.id = ot.cliente_id AND isnull(cliente.deleted_at)
        INNER JOIN comuna
        ON comuna.id = cliente.comunap_id AND isnull(comuna.deleted_at)
        LEFT JOIN clientebloqueado
        ON clientebloqueado.cliente_id = ot.cliente_id AND ISNULL(clientebloqueado.deleted_at)
        LEFT JOIN vista_datacobranza
        ON vista_datacobranza.cliente_id = ot.cliente_id
        LEFT JOIN clientedesbloqueado
        -- Amarrado a la nota de venta de ESTA ot, igual que en nota de venta
        -- (NotaVentaController). El modulo 33 tiene stamodapl = 1, asi que el
        -- desbloqueo vale para una nota de venta y no para el cliente entero:
        -- sin esta condicion se mezclaban los desbloqueos de otras notas de
        -- venta del mismo cliente y el GROUP BY podia quedarse con el que no
        -- correspondia. Va como subconsulta y no por el join a otnotaventa,
        -- que en este SQL se une mas abajo.
        ON clientedesbloqueado.cliente_id = ot.cliente_id and isnull(clientedesbloqueado.deleted_at)
        and not isnull(clientedesbloqueado.notaventa_id)
        and clientedesbloqueado.notaventa_id = (SELECT otnv_desbloq.notaventa_id FROM otnotaventa otnv_desbloq
                                                 WHERE otnv_desbloq.ot_id = ot.id AND ISNULL(otnv_desbloq.deleted_at) LIMIT 1)
        LEFT JOIN clientedesbloqueadomodulo
        ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id and clientedesbloqueadomodulo.modulo_id = $aux_modulo_id
        LEFT JOIN modulo
        ON modulo.id = clientedesbloqueadomodulo.modulo_id
        LEFT JOIN clientedesbloqueadopro
        ON clientedesbloqueadopro.cliente_id = ot.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)
        LEFT JOIN otnotaventa
        ON otnotaventa.ot_id = ot.id
        LEFT JOIN notaventa
        ON notaventa.id = otnotaventa.notaventa_id
        LEFT JOIN otoc
        ON otoc.ot_id = ot.id
        LEFT JOIN otanul
        ON otanul.ot_id = ot.id
        LEFT JOIN acuerdotecnico
        ON acuerdotecnico.producto_id = otdet.producto_id
        INNER JOIN unidadmedida
        ON unidadmedida.id = otdet.unidadmedida_id

        WHERE $aux_sucursal_idCond
        AND $aux_centroeconomico_idCond
        AND $aux_condot_id
        AND $aux_condFecha
        AND $aux_condrut
        AND $aux_condoc_id
        AND $aux_condnotaventa_id
        AND $aux_condsucurArray
        AND $aux_vendedor_idCond
        AND $aux_condFiltrarxUsuario
        AND $aux_producto_idCond
        AND $aux_areaproduccion_idCond
        AND $aux_condcomuna_id
        AND $aux_condvendedor_id
        AND $aux_estado
        AND isnull(ot.deleted_at)
        GROUP BY ot.id;";

        //dd($sql);
        
        //AND ISNULL(dte.statusgen)


        $datas = DB::select($sql);

        foreach ($datas as &$data) {
            //dd($data->nvdetalle);
    
            // Array para almacenar el resultado final
            $detalleArrayFinal = [];
    
            // Dividir el campo detallenv en registros individuales
            $detalleArray = explode(';', $data->nvdetalle);
            //dd($detalleArray);
    
            // Crear un array con todos los producto_id
            $productoIds = array_map(function ($detalle) {
                return explode('|', $detalle)[0]; // Extraemos solo producto_id
            }, $detalleArray);
    
            // Procesar cada registro de detallenv y agregar el nombre del producto
            //dd($detalleArray);
            foreach ($detalleArray as $index => $detalle) {
                //dd($detalle);
                $productoarray = Producto::atributosProducto($productoIds[$index]);
                // La observacion es el ultimo campo. Se usa array_pad porque los
                // registros guardados antes de agregarla vienen con un campo menos.
                $partes = array_pad(explode('|', $detalle), 10, '');
                list($producto_id, $cant, $precio, $subtotal,$kg,$kgprod, $id,$unidadmedida_nombre, $requiere_fabricacion, $obs) = $partes;
                //$producto_nombre = isset($productos[$producto_id]) ? $productos[$producto_id] : 'Desconocido';
                $detalleFinal = implode('|', [$producto_id, $cant, $precio, $subtotal, $kg, $productoarray["nombre"],$kgprod, $id, $unidadmedida_nombre, $requiere_fabricacion, $obs]);
                $detalleArrayFinal[] = $detalleFinal;
            }
            //dd(implode(';', $detalleArrayFinal));
    
            // Reconstruir el campo detallenv con los nuevos valores
            $data->nvdetalle = implode(';', $detalleArrayFinal);
        }

        /*
        $i = 0;
        foreach ($datas as $array) {
            $datas[$i]->rutacrear = route('crear_factura', ['id' => $array->id]);
            $i++;
        }*/
        //dd($datas);
        return $datas;
    }

    public static function reportOtItem($request){
        $user = Usuario::findOrFail(auth()->id());

        $aux_condvendedor_id = " true";
        if(isset($user->persona->vendedor)){
            $aux_vendedor_id = $user->persona->vendedor->id;
            $aux_condvendedor_id = "ot.vendedor_id = $aux_vendedor_id";
        }
    
        if(!isset($request->fechad) or !isset($request->fechah) or empty($request->fechad) or empty($request->fechah)){
            $aux_condFecha = " true";
        }else{
            $fecha = date_create_from_format('d/m/Y', $request->fechad);
            $fechad = date_format($fecha, 'Y-m-d') . " 00:00:00";
            $fecha = date_create_from_format('d/m/Y', $request->fechah);
            $fechah = date_format($fecha, 'Y-m-d') . " 23:59:59";
            $aux_condFecha = "ot.fechahora>='$fechad' and ot.fechahora<='$fechah'";
        }
        //dd($aux_condFecha);
        if(!isset($request->rut) or empty($request->rut)){
            $aux_condrut = " true";
        }else{
            $aux_condrut = "cliente.rut='$request->rut'";
        }
        if(!isset($request->oc_id) or empty($request->oc_id)){
            $aux_condoc_id = " true";
        }else{
            $aux_condoc_id = "(otoc.oc_id='$request->oc_id' or notaventa.oc_id='$request->oc_id')";
            $aux_condFecha = " true";
        }
        if(!isset($request->notaventa_id) or empty($request->notaventa_id)){
            $aux_condnotaventa_id = " true";
        }else{
            $aux_condnotaventa_id = "otnotaventa.notaventa_id='$request->notaventa_id'";
            $aux_condFecha = " true";
        }
    
        if(!isset($request->comuna_id) or empty($request->comuna_id)){
            $aux_condcomuna_id = " true";
        }else{
            $aux_condcomuna_id = "cliente.comunap_id='$request->comuna_id'";
        }
    
        if(!isset($request->dtenotnull) or empty($request->dtenotnull)){
            $aux_conddtenotnull = " true";
        }else{
            $aux_conddtenotnull = "ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))";
        }

        if(!isset($request->arrdte_id) or empty($request->arrdte_id)){
            $aux_conddtenotnull = " true";
        }else{
            $aux_conddtenotnull = "ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))";
        }
        if(!isset($request->arrdte_id) or empty($request->arrdte_id)){
            $aux_conddtedet = " true";
        }else{
            $aux_conddtedet = "dte.id IN ($request->strdte_id)";
        }

        if(!isset($request->ot_id) or empty($request->ot_id)){
            $aux_condot_id = " true";
        }else{
            $aux_condot_id = "ot.id = $request->ot_id";
            $aux_condFecha = " true";
        }

        if(!isset($request->aprobstatus) or empty($request->aprobstatus)){
            $aux_aprobstatus = " true";
        }else{
            switch ($request->aprobstatus) {
                case 0:
                    $aux_aprobstatus = " true";
                    break;
                case 1:
                    $aux_aprobstatus = " isnull(otanul.obs)";
                    break;    
                case 2:
                    $aux_aprobstatus = " not isnull(otanul.obs)";
                    break;
            }
        }
        if(!isset($request->aux_estado) or empty($request->aux_estado) or $request->aux_estado == "") {
            $aux_estado = " true";
        }else{
            $noanul = "";
            if(isset($request->noanul)){
                $noanul = " AND isnull(otanul.ot_id)";
            }
            switch ($request->aux_estado) {
                case 1:
                    $aux_estado = " (ot.aprobstatus = 0 or ot.aprobstatus = 3) $noanul";
                    break;
                case 2:
                    $aux_estado = " ot.aprobstatus = 1 $noanul";
                    break;
                case 3:
                    $aux_estado = " ot.aprobstatus = 2 $noanul";
                    break;
                case 4:
                    $aux_estado = " not isnull(otanul.ot_id)";
                    break;
                /* case 2:
                    $aux_estado = " isnull(otanul.obs)";
                    break; */
            }
        }
        

        //dd($aux_condfoliocontrol_id);
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);
        $aux_condsucurArray = "ot.sucursal_id  in ($sucurcadena)";
        if(!isset($request->sucursal_id) or empty($request->sucursal_id) or ($request->sucursal_id == "")){
            $aux_sucursal_idCond = "true";
        }else{
            $aux_sucursal_idCond = "ot.sucursal_id in ($request->sucursal_id)";
        }
        $aux_centroeconomico_idCond = " true ";
        /* if(!isset($request->centroeconomico_id) or empty($request->centroeconomico_id) or ($request->centroeconomico_id == "")){
            $aux_centroeconomico_idCond = "true";
        }else{
            $aux_centroeconomico_idCond = "ot.centroeconomico_id = $request->centroeconomico_id";
        } */
        if(!isset($request->vendedor_id) or empty($request->vendedor_id) or ($request->vendedor_id == "")){
            $aux_vendedor_idCond = "true";
        }else{
            $aux_vendedor_idCond = "ot.vendedor_id in ($request->vendedor_id)";
        }

        // Mismo permiso propio de OT que en reportot(), para que un rol vea las mismas
        // OT en el reporte y en las pantallas de envio a programacion / programacion.
        $aux_verTodasOt = can('ver-ot-de-todos-los-usuarios',false);
        $aux_condFiltrarxUsuario = " true ";
        if(!$aux_verTodasOt){
            $aux_condFiltrarxUsuario = " ot.usuario_id = $user->id ";
        }

        /* //Incluido el 13/05/2024, para el reporte ReportDTEFacController.
        if(!isset($request->producto_id) or empty($request->producto_id) or ($request->producto_id == "")){
            $aux_producto_idCond = "true";
        }else{
            $aux_producto_idCond = "ot.id in (SELECT otdet.ot_id FROM otdet WHERE otdet.producto_id in ($request->producto_id) and ot.id=otdet.ot_id and isnull(otdet.deleted_at))";
        } */

        if(!isset($request->areaproduccion_id) or empty($request->areaproduccion_id) or ($request->areaproduccion_id == "")){
            $aux_areaproduccion_idCond = "true";
        }else{
            $aux_areaproduccion_idCond = "ot.id in 
            (SELECT otdet.ot_id FROM otdet INNER JOIN producto
            ON producto.id = otdet.producto_id
            INNER JOIN categoriaprod
            ON categoriaprod.id = producto.categoriaprod_id
            WHERE categoriaprod.areaproduccion_id in ($request->areaproduccion_id) and ot.id=otdet.ot_id and isnull(otdet.deleted_at))";
        }

        
        if(!isset($request->modulo_id) or empty($request->modulo_id) or ($request->modulo_id == "")){
            $aux_modulo_id = "0";
        }else{
            $aux_modulo_id = $request->modulo_id;
        }

        if(!isset($request->materiaprima_id) or empty($request->materiaprima_id) or ($request->materiaprima_id == "")){
            $aux_materiaprima_idCond = "true";
        }else{
            $aux_materiaprima_idCond = "acuerdotecnico.at_materiaprima_id in ($request->materiaprima_id)";
        }

        if(!isset($request->producto_id) or empty($request->producto_id) or ($request->producto_id == "")){
            $aux_producto_idCond = "true";
        }else{
            $aux_producto_idCond = "otdet.producto_id in ($request->producto_id)";
        }

        if(!isset($request->at_AnchoIni) or !isset($request->at_AnchoFin) or empty($request->at_AnchoIni) or empty($request->at_AnchoFin)){
            $aux_condAncho = " true";
        }else{
            $at_AnchoIni = $request->at_AnchoIni;
            $at_AnchoFin = $request->at_AnchoFin;
            $aux_condAncho = "acuerdotecnico.at_ancho>='$at_AnchoIni' and acuerdotecnico.at_ancho<='$at_AnchoFin'";
        }
        if(!isset($request->sta_envprog)){
            $aux_sta_envprogCond = "true";
            $aux_filtrootcProgramar = "true";
        }else{
            // Soporta valor simple ("0") o lista separada por comas ("0,1")
            $sta_values = array_map('intval', explode(',', (string)$request->sta_envprog));
            $sta_in = implode(',', $sta_values);
            $aux_sta_envprogCond = "otdet.sta_envprog IN ($sta_in)";
            /* $aux_filtrootcProgramar = "otdet.id not in (
                                                            SELECT otdet_id FROM op WHERE isnull(op.deleted_at) 
                                                            AND op.id not in 
                                                            (
                                                                SELECT opanul.op_id from opanul WHERE isnull(opanul.deleted_at)
                                                            )
                                                        )"; */
            $aux_filtrootcProgramar = "otdet.id not in (
                                                            SELECT otdet_id FROM otdetcerr WHERE isnull(otdetcerr.deleted_at)
                                                        ) 
                                                        AND ot.id not in 
                                                        (
                                                            SELECT otcerr.ot_id from otcerr WHERE isnull(otcerr.deleted_at)
                                                        )
                                                        AND ot.id not in 
                                                        (
                                                                SELECT otanul.ot_id from otanul WHERE isnull(otanul.deleted_at)
                                                        )";

        }

        $aux_sta_fabricacionCond = "true";        
        if(isset($request->sta_fabricacion) and $request->sta_fabricacion == 1){
            $aux_sta_fabricacionCond = " otdet.requiere_fabricacion = 1";
        }

        $aux_condnd = "";
        $aux_condnd = "ot.id NOT IN (SELECT otnotaventa.ot_id FROM otnotaventa WHERE ISNULL(otnotaventa.deleted_at))";
        $aux_condnd = "ot.id IN (SELECT otnotaventa.ot_id FROM otnotaventa WHERE ISNULL(otnotaventa.deleted_at))";

        //AND ot.id NOT IN (SELECT otanul.ot_id FROM otanul WHERE ISNULL(otanul.deleted_at))

        $sql = "SELECT otdet.id,ot.id as ot_id,ot.fechahora,cliente.razonsocial,cliente.rut,ot.cliente_id,
        IFNULL(otoc.oc_id,notaventa.oc_id) as oc_id,IFNULL(otoc.oc_file,notaventa.oc_file) as oc_file,
        IFNULL(otoc.oc_id,null) as staus_oc,ot.aprobstatus,
        comuna.nombre as comuna_nombre,
        UNIX_TIMESTAMP(otdet.updated_at) as updatednum_at,otdet.updated_at,
        UNIX_TIMESTAMP(ot.updated_at) as otupdatednum_at,ot.updated_at,
        clientebloqueado.descripcion as clientebloqueado_descripcion,
        if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
        cliente.limitecredito,
        IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
        IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
        IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
        IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
        modulo.stamodapl as modulo_stamodapl,clientedesbloqueadomodulo.modulo_id,
        IFNULL(clientedesbloqueadopro.obs,'') AS clientedesbloqueadopro_obs,
        IFNULL(clientedesbloqueado.obs,'') AS clientedesbloqueado_obs,
        otdet.producto_id, otdet.cant, otdet.cantprod, otdet.cantenvprog, otdet.kgenvprog, otdet.preciounit, otdet.subtotal,otdet.kg, otdet.kgprod,
        otdet.obs as otdet_obs,otdet.kgprog,
        if(ISNULL(acuerdotecnico.id),0,acuerdotecnico.id) as acuerdotecnico_id,
        acuerdotecnico.at_desc,acuerdotecnico.at_espesor,otdet.espesorprod,
        /* Campos del AT necesarios para calcular el peso unitario en el frontend.
           Replican la lógica de pesounitat() sin necesidad de llamar al backend. */
        IFNULL(acuerdotecnico.at_ancho, 0)           AS at_ancho,
        IFNULL(acuerdotecnico.at_largo, 0)           AS at_largo,
        IFNULL(acuerdotecnico.at_formatofilm, 0)     AS at_formatofilm,
        IFNULL(acuerdotecnico.at_unidadmedida_id, 0) AS at_unidadmedida_id,
        IFNULL(materiaprima.pe, 0)                   AS at_pe,
        /* categoriaprod_id=13 → film (1 capa, doble=1); resto → bolsa (2 capas, doble=2) */
        IFNULL(producto.categoriaprod_id, 0)         AS at_categoriaprod_id,
        unidadmedida.nombre as unidadmedida_nombre,
        '' as obsdev, '' as rutaeditar,
        otnotaventa.notaventa_id,notaventa.cotizacion_id,comuna.nombre as nombre_comuna,
        otanul.obs as otanul_obs,otanul.created_at as otanulcreated_at,
        acuerdotecnico.at_impreso,acuerdotecnico.at_impresofoto,
        acuerdotecnico.at_impresoobs,acuerdotecnico.at_tiposelloobs,acuerdotecnico.at_materiaprimaobs,
        GROUP_CONCAT(
            CONCAT_WS('|', areaproduccionsucetapaprod.id,etapaprod.id, etapaprod.nombre)
            ORDER BY areaproduccionsucetapaprod.orden ASC
            SEPARATOR ';'
        ) AS detetapaprod_array
        FROM ot INNER JOIN otdet
        ON ot.id = otdet.ot_id
        INNER JOIN cliente
        ON cliente.id = ot.cliente_id AND isnull(cliente.deleted_at)
        INNER JOIN comuna
        ON comuna.id = cliente.comunap_id AND isnull(comuna.deleted_at)
        LEFT JOIN clientebloqueado
        ON clientebloqueado.cliente_id = ot.cliente_id AND ISNULL(clientebloqueado.deleted_at)
        LEFT JOIN vista_datacobranza
        ON vista_datacobranza.cliente_id = ot.cliente_id
        LEFT JOIN otnotaventa
        ON otnotaventa.ot_id = ot.id
        LEFT JOIN clientedesbloqueado
        ON clientedesbloqueado.cliente_id = ot.cliente_id and if(isnull(clientedesbloqueado.notaventa_id),true,clientedesbloqueado.notaventa_id = otnotaventa.notaventa_id) and isnull(clientedesbloqueado.deleted_at)
        LEFT JOIN clientedesbloqueadomodulo
        ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id and clientedesbloqueadomodulo.modulo_id = $aux_modulo_id
        LEFT JOIN modulo
        ON modulo.id = clientedesbloqueadomodulo.modulo_id
        LEFT JOIN clientedesbloqueadopro
        ON clientedesbloqueadopro.cliente_id = ot.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)
        LEFT JOIN notaventa
        ON notaventa.id = otnotaventa.notaventa_id
        LEFT JOIN otoc
        ON otoc.ot_id = ot.id
        LEFT JOIN otanul
        ON otanul.ot_id = ot.id
        LEFT JOIN acuerdotecnico
        ON acuerdotecnico.producto_id = otdet.producto_id
        /* JOIN materia prima para obtener la densidad (pe) usada en la fórmula de peso */
        LEFT JOIN materiaprima
        ON materiaprima.id = acuerdotecnico.at_materiaprima_id
        /* JOIN producto para obtener categoriaprod_id (define si es bolsa o film) */
        LEFT JOIN producto
        ON producto.id = otdet.producto_id
        LEFT JOIN acuerdotecnicoapsucetapaprod
        ON acuerdotecnicoapsucetapaprod.acuerdotecnico_id = acuerdotecnico.id
        LEFT JOIN areaproduccionsucetapaprod
        ON areaproduccionsucetapaprod.id = acuerdotecnicoapsucetapaprod.apsucetapaprod_id
        LEFT JOIN etapaprod
        ON etapaprod.id = areaproduccionsucetapaprod.etapaprod_id
        INNER JOIN unidadmedida
        ON unidadmedida.id = otdet.unidadmedida_id
        WHERE $aux_sucursal_idCond
        AND $aux_centroeconomico_idCond
        AND $aux_condot_id
        AND $aux_condFecha
        AND $aux_condrut
        AND $aux_condoc_id
        AND $aux_condnotaventa_id
        AND $aux_condsucurArray
        AND $aux_vendedor_idCond
        AND $aux_condFiltrarxUsuario
        AND $aux_producto_idCond
        AND $aux_areaproduccion_idCond
        AND $aux_condcomuna_id
        AND $aux_condvendedor_id
        AND $aux_estado
        AND $aux_materiaprima_idCond
        AND $aux_condAncho
        AND $aux_sta_envprogCond
        AND isnull(ot.deleted_at)
        AND $aux_filtrootcProgramar
        AND $aux_sta_fabricacionCond
        GROUP BY otdet.id;";

        //dd($sql);
        
        //AND ISNULL(dte.statusgen)


        $datas = DB::select($sql);
        //dd($datas);

        foreach ($datas as &$data) {
            $productoarray = Producto::atributosProducto($data->producto_id);
            $data->producto_nombre = $productoarray["nombre"];
            $data->cla_nombre = $productoarray["cla_nombre"];
            $data->at_sello = $productoarray["cla_nombre"];
            //dd($data);
        }

        //dd($datas);
        return $datas;
    }
    
    
}
