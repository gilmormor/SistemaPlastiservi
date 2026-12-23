<?php

namespace App\Http\Controllers;

use App\Events\AprobarRechazoNotaVenta;
use App\Events\AvisoRevisionNotaVenta;
use App\Events\Notificacion;
use App\Http\Requests\ValidarCotizacion;
use App\Http\Requests\ValidarNotaVenta;
use App\Models\AcuerdoTecnico;
use App\Models\AcuerdoTecnico_Cliente;
use App\Models\AcuerdoTecnicoCValAtDet;
use App\Models\CategoriaProd;
use App\Models\CentroEconomico;
use App\Models\Certificado;
use App\Models\Cliente;
use App\Models\ClienteDesBloqueado;
use App\Models\ClienteDirec;
use App\Models\ClienteProducto;
use App\Models\ClienteSucursal;
use App\Models\ClienteVendedor;
use App\Models\Color;
use App\Models\Comuna;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\DataCobranza;
use App\Models\Empresa;
use App\Models\FormaPago;
use App\Models\Giro;
use App\Models\GrupoCatProm;
use App\Models\MateriaPrima;
use App\Models\Moneda;
use App\Models\NotaVenta;
use App\Models\NotaVentaCerrada;
use App\Models\NotaVentaDetalle;
use App\Models\Notificaciones;
use App\Models\PlazoPago;
use App\Models\Producto;
use App\Models\ProductoVendedor;
use App\Models\Provincia;
use App\Models\Region;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use App\Models\SucursalClienteDirec;
use App\Models\TipoEntrega;
use App\Models\TipoSello;
use App\Models\UnidadMedida;
use App\Models\Vendedor;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SplFileInfo;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\File;
use PhpParser\Node\Stmt\Foreach_;
use Illuminate\Support\Facades\Storage;

class NotaVentaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    /*
    public function index()
    {
        can('listar-notaventa');
        //session(['aux_aproNV' => '0']) 0=Pantalla Normal CRUD de Nota de Venta
        //session(['aux_aproNV' => '1']) 1=Pantalla Solo para aprobar Nota de Venta para luego emitir Guia de Despacho
        session(['aux_aproNV' => '0']);
        $user = Usuario::findOrFail(auth()->id());
        $sql= 'SELECT COUNT(*) AS contador
        FROM vendedor INNER JOIN persona
        ON vendedor.persona_id=persona.id and vendedor.deleted_at is null
        INNER JOIN usuario 
        ON persona.usuario_id=usuario.id and persona.deleted_at is null
        WHERE usuario.id=' . auth()->id() . ';';
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $aux_condvend = 'notaventa.vendedor_id = ' . $vendedor_id;
            $aux_condvendcot = 'cotizacion.vendedor_id = ' . $vendedor_id;
        }else{
            $aux_condvend = 'true';
            $aux_condvendcot = 'true';
        }

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT notaventa.id,notaventa.fechahora,notaventa.cotizacion_id,razonsocial,aprobstatus,aprobobs,
                    (SELECT COUNT(*) 
                    FROM notaventadetalle 
                    WHERE notaventadetalle.notaventa_id=notaventa.id and 
                    notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal) AS contador
                FROM notaventa inner join cliente
                on notaventa.cliente_id = cliente.id
                where $aux_condvend
                and anulada is null
                and (aprobstatus is null or aprobstatus=0 or aprobstatus=4) 
                and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
                and notaventa.deleted_at is null;";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $datas = DB::select($sql);

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = 'SELECT cotizacion.id,cotizacion.fechahora,razonsocial,aprobstatus,aprobobs,total,
                    clientebloqueado.descripcion as descripbloqueo,
                    (SELECT COUNT(*) 
                    FROM cotizaciondetalle 
                    WHERE cotizaciondetalle.cotizacion_id=cotizacion.id and 
                    cotizaciondetalle.precioxkilo < cotizaciondetalle.precioxkiloreal) AS contador
                FROM cotizacion inner join cliente
                on cotizacion.cliente_id = cliente.id
                LEFT join clientebloqueado
                on cotizacion.cliente_id = clientebloqueado.cliente_id and isnull(clientebloqueado.deleted_at)
                where ' . $aux_condvendcot . ' and (aprobstatus=1 or aprobstatus=3 or aprobstatus=6) and 
                cotizacion.id not in (SELECT cotizacion_id from notaventa WHERE !(cotizacion_id is NULL) and (anulada is null))
                and cotizacion.deleted_at is null;';
        //where usuario_id='.auth()->id();
        //dd($sql);
        $cotizaciones = DB::select($sql);
        $aux_statusPant = 0; //Estatus para validar loq ue se muestra en la pantalla
        
        //dd($cotizaciones);
        //$datas = Cotizacion::where('usuario_id',auth()->id())->get();
        return view('notaventa.index', compact('datas','cotizaciones','aux_statusPant'));
    }
    */
    
    public function index()
    {
        can('listar-notaventa');
        //session(['aux_aproNV' => '0']) 0=Pantalla Normal CRUD de Nota de Venta
        //session(['aux_aproNV' => '1']) 1=Pantalla Solo para aprobar Nota de Venta para luego emitir Guia de Despacho
        session(['aux_aproNV' => '0']);
        $user = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);

        $sql= 'SELECT COUNT(*) AS contador
        FROM vendedor INNER JOIN persona
        ON vendedor.persona_id=persona.id and vendedor.deleted_at is null
        INNER JOIN usuario 
        ON persona.usuario_id=usuario.id and persona.deleted_at is null
        WHERE usuario.id=' . auth()->id() . ';';
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $aux_condvend = 'notaventa.vendedor_id = ' . $vendedor_id;
            $aux_condvendcot = 'cotizacion.vendedor_id = ' . $vendedor_id;
        }else{
            $aux_condvend = 'true';
            $aux_condvendcot = 'true';
        }

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT cotizacion.id,cotizacion.fechahora,razonsocial,aprobstatus,aprobobs,total,
                    clientebloqueado.descripcion as descripbloqueo,
                    (SELECT COUNT(*) 
                    FROM cotizaciondetalle 
                    WHERE cotizaciondetalle.cotizacion_id=cotizacion.id and 
                    cotizaciondetalle.precioxkilo < cotizaciondetalle.precioxkiloreal) AS contador
                FROM cotizacion inner join cliente
                on cotizacion.cliente_id = cliente.id
                LEFT join clientebloqueado
                on cotizacion.cliente_id = clientebloqueado.cliente_id and isnull(clientebloqueado.deleted_at)
                where $aux_condvendcot and (aprobstatus=1 or aprobstatus=3 or aprobstatus=6) and 
                cotizacion.id not in (SELECT cotizacion_id from notaventa WHERE !(cotizacion_id is NULL) and (anulada is null))
                and cotizacion.deleted_at is null
                AND cotizacion.sucursal_id in ($sucurcadena)
                ORDER BY cotizacion.id DESC;";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $cotizaciones = DB::select($sql);
        $aux_statusPant = 0; //Estatus para validar loq ue se muestra en la pantalla
        
        //dd($cotizaciones);
        //$datas = Cotizacion::where('usuario_id',auth()->id())->get();
        return view('notaventa.index', compact('cotizaciones','aux_statusPant'));
    }
    
    public function notaventapage(){
        //session(['aux_aproNV' => '0']) 0=Pantalla Normal CRUD de Nota de Venta
        //session(['aux_aproNV' => '1']) 1=Pantalla Solo para aprobar Nota de Venta para luego emitir Guia de Despacho
        session(['aux_aproNV' => '0']);
        $user = Usuario::findOrFail(auth()->id());
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);

        $sql= 'SELECT COUNT(*) AS contador
        FROM vendedor INNER JOIN persona
        ON vendedor.persona_id=persona.id and vendedor.deleted_at is null
        INNER JOIN usuario 
        ON persona.usuario_id=usuario.id and persona.deleted_at is null
        WHERE usuario.id=' . auth()->id() . ';';
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $aux_condvend = 'notaventa.vendedor_id = ' . $vendedor_id;
            $aux_condvendcot = 'cotizacion.vendedor_id = ' . $vendedor_id;
        }else{
            $aux_condvend = 'true';
            $aux_condvendcot = 'true';
        }
        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT notaventa.id,notaventa.fechahora,notaventa.cliente_id,notaventa.cotizacion_id,
                    razonsocial,aprobstatus,aprobobs,
                    oc_id,oc_file,'' as btnguardar,'' as btnanular,'' as pdfnv,
                    (SELECT COUNT(*) 
                    FROM notaventadetalle 
                    WHERE notaventadetalle.notaventa_id=notaventa.id and 
                    notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal) AS contador,
                    cliente.limitecredito,
                    IFNULL(vista_datacobranza.tfac,0) AS datacobranza_tfac,
                    IFNULL(vista_datacobranza.tdeuda,0) AS datacobranza_tdeuda,
                    IFNULL(vista_datacobranza.tdeudafec,0) AS datacobranza_tdeudafec,
                    IFNULL(vista_datacobranza.nrofacdeu,'') AS datacobranza_nrofacdeu,
                    notaventa.neto as nvneto,notaventa.iva as nviva,notaventa.total as nvtotal,
                    modulo.stamodapl as modulo_stamodapl,clientedesbloqueadomodulo.modulo_id,
                    if(cliente.plazopago_id = 1,'Condición pago: Contado',clientebloqueado.descripcion) as clientebloqueado_desc,
                    IFNULL(clientedesbloqueadopro.obs,'') AS clientedesbloqueadopro_obs,
                    UNIX_TIMESTAMP(notaventa.updated_at) as updatednum_at,notaventa.updated_at
                FROM notaventa inner join cliente
                on notaventa.cliente_id = cliente.id
                LEFT JOIN clientebloqueado
                ON notaventa.cliente_id = clientebloqueado.cliente_id AND ISNULL(clientebloqueado.deleted_at)
                LEFT JOIN vista_datacobranza
                ON vista_datacobranza.cliente_id = notaventa.cliente_id
                LEFT JOIN clientedesbloqueado
                ON clientedesbloqueado.cliente_id = notaventa.cliente_id and clientedesbloqueado.notaventa_id = notaventa.id and not isnull(clientedesbloqueado.notaventa_id) and isnull(clientedesbloqueado.deleted_at)
                LEFT JOIN clientedesbloqueadomodulo
                ON clientedesbloqueadomodulo.clientedesbloqueado_id = clientedesbloqueado.id and clientedesbloqueadomodulo.modulo_id = 3
                LEFT JOIN modulo
                ON modulo.id = clientedesbloqueadomodulo.modulo_id
                LEFT JOIN clientedesbloqueadopro
                ON clientedesbloqueadopro.cliente_id = notaventa.cliente_id  and isnull(clientedesbloqueadopro.deleted_at)
                where $aux_condvend
                and anulada is null
                and (aprobstatus is null or aprobstatus=0 or aprobstatus=4) 
                and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
                and notaventa.deleted_at is null
                AND notaventa.sucursal_id in ($sucurcadena);";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $datas = DB::select($sql);  
        //dd($datas);       
        return datatables($datas)->toJson();  
    }

    public function productobuscarpage(Request $request){
        $datas = Producto::productosxClienteTemp($request);
        return datatables($datas)->toJson();
    }

    public function clientebuscarpage(){
        $datas = Cliente::clientesxUsuarioSQLTemp();
        return datatables($datas)->toJson();
    }
/*San Bernardo
    public function productobuscarpageid(Request $request){
        $datas = Producto::productosxClienteTemp($request);
*///Fin San Bernardo
    public function productobuscarpageid(Request $request){
        $datas = Producto::productosxCliente($request);
        return datatables($datas)->toJson();
    }

    public function clientebuscarpageid($id){
        /*San Bernardo
        $datas = Cliente::clientesxUsuarioSQLTemp();
        return datatables($datas)->toJson();
    }
    *///Fin San Bernardo

        $datas = Cliente::clientesxUsuarioSQL();
        return datatables($datas)->toJson();
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function crear()
    {
        can('crear-notaventa');
        /*
        $user = Usuario::findOrFail(auth()->id());
        //$vendedor_id=$user->persona->vendedor->id;
        $sql= 'SELECT COUNT(*) AS contador
            FROM vendedor INNER JOIN persona
            ON vendedor.persona_id=persona.id
            INNER JOIN usuario 
            ON persona.usuario_id=usuario.id
            WHERE usuario.id=' . auth()->id();
        $counts = DB::select($sql);
        $vendedor_id = '0';
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $clientevendedorArray = ClienteVendedor::where('vendedor_id',$vendedor_id)->pluck('cliente_id')->toArray();
        }else{
            $clientevendedorArray = ClienteVendedor::pluck('cliente_id')->toArray();
        }
        // Filtro solos los clientes que esten asignados a la sucursal y asignado al vendedor logueado
        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $clientes = Cliente::select(['cliente.id','cliente.rut','cliente.razonsocial','cliente.direccion','cliente.telefono'])
        ->whereIn('cliente.id' , ClienteSucursal::select(['cliente_sucursal.cliente_id'])
                                ->whereIn('cliente_sucursal.sucursal_id', $sucurArray)
        ->pluck('cliente_sucursal.cliente_id')->toArray())
        ->whereIn('cliente.id',$clientevendedorArray)
        ->get();
        */

        $user = Usuario::findOrFail(auth()->id());
        if(isset($user->persona->vendedor->id)){
            $vendedor_id = $user->persona->vendedor->id;
        }else{
            $vendedor_id = "0";
        }
        $sucurArray = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];


        $fecha = date("d/m/Y");
        $formapagos = FormaPago::orderBy('id')->get();
        $plazopagos = PlazoPago::orderBy('id')->get();
        $vendedores = Vendedor::orderBy('id')->where('sta_activo',1)->get();
        $comunas = Comuna::orderBy('id')->get();
        //$productos = Producto::productosxUsuario();

        $empresa = Empresa::findOrFail(1);
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $giros = Giro::orderBy('id')->get();
        $aux_sta=1;
        $aux_statusPant='0';
        $vendedores1 = Usuario::join('sucursal_usuario', function ($join) {
            $user = Usuario::findOrFail(auth()->id());
            $sucurArray = $user->sucursales->pluck('id')->toArray();
            $join->on('usuario.id', '=', 'sucursal_usuario.usuario_id')
            ->whereIn('sucursal_usuario.sucursal_id', $sucurArray);
                    })
            ->join('persona', 'usuario.id', '=', 'persona.usuario_id')
            ->join('vendedor', function ($join) {
                $join->on('persona.id', '=', 'vendedor.persona_id')
                    ->where('vendedor.sta_activo', '=', 1);
            })
            ->select([
                'vendedor.id',
                'persona.nombre',
                'persona.apellido'
            ])
            ->groupBy('vendedor.id')
            ->get();
        $tablas = array();
        $tablas['unidadmedidaAT'] = UnidadMedida::orderBy('id')->get();
        $tablas['unidadmedida'] = UnidadMedida::orderBy('id')->where('mostrarfact',1)->get();
        $tablas['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $sucurArray)->get();

        $tablas['formapagos'] = FormaPago::orderBy('id')->get();
        $tablas['plazopagos'] = PlazoPago::orderBy('id')->get();
        $tablas['comunas'] = Comuna::orderBy('id')->get();
        $tablas['provincias'] = Provincia::orderBy('id')->get();
        $tablas['regiones'] = Region::orderBy('id')->get();
        $tablas['tipoentregas'] = TipoEntrega::orderBy('id')->get();
        $tablas['giros'] = Giro::orderBy('id')->get();
        $tablas['empresa'] = Empresa::findOrFail(1);
        $tablas['materiPrima'] = MateriaPrima::orderBy('id')->get();
        $tablas['color'] = Color::orderBy('id')->get();
        $tablas['certificado'] = Certificado::orderBy('id')->get();
        $tablas['tipoSello'] = TipoSello::orderBy('id')->get();
        $tablas['moneda'] = Moneda::orderBy('id')->get();
        session(['editaracutec' => '0']);
        session(['aux_aproNV' => '0']);
        $tablas['grupocatproms'] = GrupoCatProm::arraygrupocatprom();
        $tablas['centroeconomicos'] = CentroEconomico::orderBy('id')->where("mostrarnv", 1)->get();
        //dd($vendedor_id);
        return view('notaventa.crear',compact('formapagos','plazopagos','vendedores','vendedores1','fecha','comunas','empresa','tipoentregas','vendedor_id','giros','sucurArray','aux_sta','aux_statusPant','tablas'));
    }

    public function crearcot($id)
    {
        can('crear-notaventa');
        $data = Cotizacion::findOrFail($id);
        if(count($data->notaventa) > 0){
            return redirect('notaventa')->with([
                'mensaje'=>"Cotizacion $id fue usada en Nota de Venta " . $data->notaventa[0]->id,
                'tipo_alert' => 'alert-error'
            ]);    
        }
        /* $request = new Request();
        $request->merge(['cotizacion_id' => $id]);
        $request->request->set('cotizacion_id', $id);
        $request->merge(['modulo_id' => 27]);
        $request->request->set('modulo_id', 27);
        $bloqcli = clienteBloqueado($data->cliente_id,0,$request);
        if($bloqcli["bloqueo"]){
            return redirect('notaventa')->with([
                'error' => 1,
                'mensaje' => "Condición financiera en revisión: \n" . $bloqcli["bloqueo"],
                'tipo_alert' => "alert-error"
            ]);
        } */

        $data->plazoentrega = $newDate = date("d/m/Y", strtotime($data->plazoentrega));;
        //$detalles = $data->cotizaciondetalles()->get();
        $detalles = $data->cotizaciondetalles;
        /*$detalles = $data->cotizaciondetalles()
                    ->whereColumn('cotizaciondetalle.cantusada', '<', 'cotizaciondetalle.cant')
                    ->get();*/
        $vendedor_id=$data->vendedor_id;
        $clienteselec = $data->cliente()->get();
        //dd($clienteselec);

        $user = Usuario::findOrFail(auth()->id());
        if(isset($user->persona->vendedor->id)){
            $vendedor_id = $user->persona->vendedor->id;
        }else{
            $vendedor_id = "0";
        }
        $sucurArray = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];


        //Aqui si estoy filtrando solo las categorias de asignadas al usuario logueado
        //******************* */
        $clientedirecs = Cliente::where('rut', $clienteselec[0]->rut)
                    ->join('clientedirec', 'cliente.id', '=', 'clientedirec.cliente_id')
                    ->join('cliente_sucursal', 'cliente.id', '=', 'cliente_sucursal.cliente_id')
                    ->whereIn('cliente_sucursal.sucursal_id', $sucurArray)
                    ->select([
                                'cliente.id as cliente_id',
                                'cliente.razonsocial',
                                'cliente.telefono',
                                'cliente.email',
                                'cliente.direccion',
                                'cliente.vendedor_id',
                                'cliente.regionp_id',
                                'cliente.provinciap_id',
                                'cliente.comunap_id',
                                'cliente.contactonombre',
                                'clientedirec.id',
                                'clientedirec.direcciondetalle'
                            ])->get();
        //dd($clientedirecs);
        //Cliente::valBloqCliSisCob($clientedirecs,$request,1);

        $clienteDirec = $data->clientedirec()->get();
        $fecha = date("d/m/Y", strtotime($data->fechahora));
        $formapagos = FormaPago::orderBy('id')->get();
        $plazopagos = PlazoPago::orderBy('id')->get();
        $vendedores = Vendedor::orderBy('id')->get();
        $comunas = Comuna::orderBy('id')->get();
        //$productos = Producto::productosxUsuario();
        $empresa = Empresa::findOrFail(1);
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $giros = Giro::orderBy('id')->get();
        $vendedores1 = Usuario::join('sucursal_usuario', function ($join) {
            $user = Usuario::findOrFail(auth()->id());
            $sucurArray = $user->sucursales->pluck('id')->toArray();
            $join->on('usuario.id', '=', 'sucursal_usuario.usuario_id')
            ->whereIn('sucursal_usuario.sucursal_id', $sucurArray);
                    })
            ->join('persona', 'usuario.id', '=', 'persona.usuario_id')
            ->join('vendedor', function ($join) {
                $join->on('persona.id', '=', 'vendedor.persona_id')
                    ->where('vendedor.sta_activo', '=', 1);
            })
            ->select([
                'vendedor.id',
                'persona.nombre',
                'persona.apellido'
            ])
            ->get();

        $aux_sta=3;
        session(['aux_aproNV' => '1']);
        
        $aux_statusPant = 0;

        $tablas = array();
        $tablas['unidadmedida'] = UnidadMedida::orderBy('id')->where('mostrarfact',1)->get();
        $tablas['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $sucurArray)->get();
        $tablas['formapagos'] = FormaPago::orderBy('id')->get();
        $tablas['plazopagos'] = PlazoPago::orderBy('id')->get();
        $tablas['comunas'] = Comuna::orderBy('id')->get();
        $tablas['provincias'] = Provincia::orderBy('id')->get();
        $tablas['regiones'] = Region::orderBy('id')->get();
        $tablas['tipoentregas'] = TipoEntrega::orderBy('id')->get();
        $tablas['giros'] = Giro::orderBy('id')->get();
        $tablas['empresa'] = Empresa::findOrFail(1);
        $tablas['unidadmedidaAT'] = UnidadMedida::orderBy('id')->get();
        $tablas['materiPrima'] = MateriaPrima::orderBy('id')->get();
        $tablas['color'] = Color::orderBy('id')->get();
        $tablas['certificado'] = Certificado::orderBy('id')->get();
        $tablas['tipoSello'] = TipoSello::orderBy('id')->get();
        $tablas['moneda'] = Moneda::orderBy('id')->get();
        $tablas['grupocatproms'] = GrupoCatProm::arraygrupocatprom();

        $tablas['limitecredito'] = $data->cliente->limitecredito;
        $tablas['centroeconomicos'] = CentroEconomico::orderBy('id')->where("mostrarnv", 1)->get();
        session(['editaracutec' => '0']);
        $data->contactotelf = $data->cliente->contactotelef;
        $data->contactoemail = $data->cliente->contactoemail;
        $tablas['crearcot'] = 1;

        //dd($aux_aproNV);
        return view('notaventa.crearcot', compact('data','clienteselec','clientedirecs','clienteDirec','clientedirecs','detalles','comunas','formapagos','plazopagos','vendedores','vendedores1','fecha','empresa','tipoentregas','giros','sucurArray','aux_sta','aux_statusPant','tablas','vendedor_id'));

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function guardar(ValidarNotaVenta $request)
    {
        can('guardar-notaventa');
        /* if(empty($request->cotizacion_id)){
            $request->merge(['modulo_id' => 2]);
            $request->merge(['deldesbloqueo' => 1]);
            //$cliente = Cliente::findOrFail($request->cliente_id);
            $clibloq = clienteBloqueado($request->cliente_id,0,$request);
            if(!is_null($clibloq["bloqueo"])){
                return redirect('notaventa')->with([
                    "mensaje" => "Condición financiera en revisión: " . $clibloq["bloqueo"] . "Permiso x Cliente",
                    "tipo_alert" => "alert-error"
                ]);
            }    
        } */
        $cont_producto = count($request->producto_id);
        if($cont_producto <=0 ){
            return redirect('notaventa')->with([
                'mensaje'=>'Nota de Venta sin items, no se guardó.',
                'tipo_alert' => 'alert-error'
            ]);
        }
        if(!empty($request->cotizacion_id)){
            $cotizacion = Cotizacion::findOrFail($request->cotizacion_id);
            if(empty($cotizacion->aprobstatus) or strpos("136",(string)$cotizacion->aprobstatus) === false){
                //SI POR ALGUNA RAZON CAMBIAN EL VALOR DE $cotizacion->aprobstatus EN EL MOMENTO QUE SE ESTAR CREANDO LA NOTA DE VENTA
                return redirect('notaventa')->with([
                    'mensaje'=>'Nota de venta no fue guardada, ya que cambio el estatus de aprobación de la Cotización',
                    'tipo_alert' => 'alert-error'
                ]);
            }
            /* $request1 = new Request();
            $request1->merge(['cotizacion_id' => $request->cotizacion_id]);
            $request1->request->set('cotizacion_id', $request->cotizacion_id);
            $request1->merge(['modulo_id' => 27]);
            $request1->request->set('modulo_id', 27);
            $request1->merge(['deldesbloqueo' => 1]);
            $request1->request->set('deldesbloqueo', 1);
            $bloqcli = clienteBloqueado($cotizacion->cliente_id,0,$request1);
            if($bloqcli["bloqueo"]){
                return redirect('notaventa')->with([
                    'error' => 1,
                    'mensaje' => "Condición financiera en revisión: \n" . $bloqcli["bloqueo"]  . " Permiso por Nro. Cotizacion",
                    'tipo_alert' => "alert-error"
                ]);
            } */
    
        }
        $hoy = date("Y-m-d H:i:s");
        $request->request->add(['fechahora' => $hoy]);
        $dateInput = explode('/',$request->plazoentrega);
        $request["plazoentrega"] = $dateInput[2].'-'.$dateInput[1].'-'.$dateInput[0];
        $comuna = Comuna::findOrFail($request->comuna_id);
        $request->request->add(['provincia_id' => $comuna->provincia_id]);
        $request->request->add(['region_id' => $comuna->provincia->region_id]);
        //dd($request);
        $notaventa = NotaVenta::create($request->all());
        $notaventaid = $notaventa->id;
        if ($foto = NotaVenta::setFotonotaventa($request->oc_file,$notaventaid,$request)){
            $request->request->add(['oc_file' => $foto]);
            $data = NotaVenta::findOrFail($notaventaid);
            $data->oc_file = $foto;
            $data->save();
        }

        //$notaventaid = 1;
        //SI ESTA VACIO EL NUMERO DE COTIZACION SE CREA EL DETALLE DE LA NOTA DE VENTA DE LA TABLA DEL LADO DEL CLIENTE
        //SI NO ESTA VACIO EL NUMERO DE COTIZACION SE LLENA EL DETALLE DE LA NOTA DE VENTA DE LA TABLA DETALLE COTIZACION
        if(empty($request->cotizacion_id)){
            if($cont_producto>0){
                for ($i=0; $i < $cont_producto ; $i++){
                    if(is_null($request->producto_id[$i])==false && is_null($request->cant[$i])==false){
                        $producto = Producto::findOrFail($request->producto_id[$i]);
                        $notaventadetalle = new NotaVentaDetalle();
                        $notaventadetalle->notaventa_id = $notaventaid;
                        $notaventadetalle->producto_id = $request->producto_id[$i];
                        //$notaventadetalle->cotizaciondetalle_id = $request->cotizaciondetalle_id[$i];                    
                        $notaventadetalle->cant = $request->cant[$i];
                        $notaventadetalle->cantgrupo = $request->cant[$i];
                        $notaventadetalle->cantxgrupo = 1;
                        $notaventadetalle->unidadmedida_id = $request->unidadmedida_id[$i];
                        $notaventadetalle->descuento = $request->descuento[$i];
                        $notaventadetalle->preciounit = $request->preciounit[$i];
                        $notaventadetalle->peso = $request->peso[$i];
                        $notaventadetalle->precioxkilo = $request->precioxkilo[$i];
                        $notaventadetalle->precioxkiloreal = $request->precioxkiloreal[$i];
                        $notaventadetalle->totalkilos = $request->totalkilos[$i];
                        $notaventadetalle->subtotal = $request->subtotal[$i];
    
                        $notaventadetalle->producto_nombre = $producto->nombre;
                        $notaventadetalle->ancho = $request->ancho[$i];
                        $notaventadetalle->largo = $request->long[$i];
                        $notaventadetalle->espesor = $request->espesor[$i];
                        $notaventadetalle->diametro = $producto->diametro;
                        $notaventadetalle->categoriaprod_id = $producto->categoriaprod_id;
                        $notaventadetalle->claseprod_id = $producto->claseprod_id;
                        $notaventadetalle->grupoprod_id = $producto->grupoprod_id;
                        $notaventadetalle->color_id = $producto->color_id;
                        $notaventadetalle->obs = $request->obs[$i];
                        $notaventadetalle->requiere_fabricacion = $producto->categoriaprod->requiere_fabricacion;
                        $notaventadetalle->save();
                        $idDireccion = $notaventadetalle->id;    
                    }
                }
            }
        }else{
            $cotizacion = Cotizacion::findOrFail($request->cotizacion_id);
            $cotizaciondetalles = $cotizacion->cotizaciondetalles;
            foreach ($cotizaciondetalles as $cotizaciondetalle) {
                //dd($cotizaciondetalle->acuerdotecnicotemp);
                $array_cotizaciondetalle = $cotizaciondetalle->attributesToArray();
                if(isset($cotizaciondetalle->producto->acuerdotecnico->at_peso)){
                    $aux_peso = $cotizaciondetalle->producto->acuerdotecnico->at_peso;
                }else{
                    if(isset($cotizaciondetalle->acuerdotecnicotempunoauno)){
                        $aux_peso = $cotizaciondetalle->acuerdotecnicotempunoauno->at_peso;
                    }else{
                        $aux_peso = $cotizaciondetalle->producto->peso;
                    }
                }
                $array_cotizaciondetalle["peso"] = $aux_peso;
                $array_cotizaciondetalle["notaventa_id"] = $notaventaid;
                $array_cotizaciondetalle["cotizaciondetalle_id"] = $array_cotizaciondetalle["id"];
                $array_cotizaciondetalle["requiere_fabricacion"] = $cotizaciondetalle->producto->categoriaprod->requiere_fabricacion;
                unset($array_cotizaciondetalle["id"],$array_cotizaciondetalle["usuariodel_id"],$array_cotizaciondetalle["deleted_at"],$array_cotizaciondetalle["created_at"],$array_cotizaciondetalle["updated_at"]);
                //dd($array_cotizaciondetalle);
                /*
                if($cotizaciondetalle->acuerdotecnicotemp){
                    //SI EXISTE ACUERDO TECNICO SE CREA EL PRODUCTO
                    //dd($cotizaciondetalle->acuerdotecnicotemp->attributesToArray());
                    $array_acuerdotecnicotemp = $cotizaciondetalle->acuerdotecnicotemp->attributesToArray();
                    $producto = Producto::findOrFail($cotizaciondetalle->producto_id);
                    $array_producto = $producto->attributesToArray();
                    $array_producto["nombre"] = $array_acuerdotecnicotemp["at_desc"];
                    $array_producto["descripcion"] = $array_acuerdotecnicotemp["at_desc"];
                    $array_producto["precioneto"] = $cotizaciondetalle->precioxkilo;
                    $array_producto["tipoprod"] = 0;
                    $productonew = Producto::create($array_producto);
                    //CREAR RELACION CON VENDEDOR ASOCIADO AL PRODUCTO PARA LUEGO FILTRAR LOS PRODUCTOS POR VENDEDOR
                    //$productonew->vendedores()->sync($request->vendedor_id);
                    $ProductoVendedor = ProductoVendedor::updateOrCreate(
                        ['producto_id' => $productonew->id,'vendedor_id' => $request->vendedor_id],
                        [
                            'producto_id' => $productonew->id,
                            'vendedor_id' => $request->vendedor_id
                        ]
                    );
                    //CREAR RELACION DE PRODUCTO CON CLIENTE PARA LUEGO FILTRAR LOS PRODUCTOS DE CADA CLIENTE
                    $ClienteProducto = ClienteProducto::updateOrCreate(
                        ['cliente_id' => $notaventa->cliente_id,'producto_id' => $productonew->id],
                        [
                            'cliente_id' => $notaventa->cliente_id,
                            'producto_id' => $productonew->id
                        ]
                    );

                    $array_acuerdotecnicotemp["producto_id"] = $productonew->id;
                    $acuerdotecnico = AcuerdoTecnico::create($array_acuerdotecnicotemp);
                    //SE RELACIONA EL ACUERDO TECNICO CON EL CLIENTE
                    //SOLO EXISTE 1 ACUERDO TECNICO, PERO PUEDEN HABER VARIOS ACUERDO TECNICO POR CADA CLIENTE QUE COMPARTEN EL MISMO ACUERDO TECNICO 
                    //COMO POR EJEMPLO: LA FORMA DE EMPAQUE, ES EL MISNMO PRODUCTO PERO CAMBIA LA FORMA DE EMPAQUETAR.
                    $acuerdotecnico_cliente = AcuerdoTecnico_Cliente::create([
                        "acuerdotecnico_id" => $acuerdotecnico->id,
                        "cliente_id" => $notaventa->cliente_id,
                    ]);

                    $array_cotizaciondetalle["producto_id"] = $productonew->id;
                }
                */
                $notaventadetalle = NotaVentaDetalle::create($array_cotizaciondetalle);
                /*
                if($cotizaciondetalle->acuerdotecnicotemp){
                    $acuerdotecnico->at_notaventadetalle_id = $notaventadetalle->id;
                    $acuerdotecnico->save();
                }*/
            }    
        }

        $notaventa = NotaVenta::findOrFail($notaventaid);
        if(count($notaventa->notaventadetalles) > 0){
            return redirect('notaventa')->with([
                'mensaje'=>'Nota de Venta creada con exito.',
                'tipo_alert' => 'alert-success'
            ]);

        }else{
            $notaventa->neto = 0;
            $notaventa->piva = 0;
            $notaventa->iva = 0;
            $notaventa->total = 0;
            $notaventa->save();

            // Redirigir a la edición de la nota de venta
            return redirect()->route('editar_notaventa', ['id' => $notaventa->id])
                            ->with([
                                'mensaje' => 'Debe ingresar productos en la Nota de Venta.',
                                'tipo_alert' => 'alert-warning'
                            ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function editar($id)
    {
        can('editar-notaventa');
        $data = NotaVenta::findOrFail($id);
        if(isset($data->clientedesbloqueado)){
            return redirect('notaventa')->with([
                'error' => 1,
                'mensaje' => "Registro no puede ser modificado, NV habilitada. Para poder modificar cobranza debe eliminar la habilitacion a la NV $id",
                'tipo_alert' => "alert-error"
            ]);
        }
        /*
        foreach($data->notaventadetalles as $detalle){
            dd($detalle->producto->acuerdotecnico);
        }
        */
        //$detalles = $data->notaventadetalles()->get();
        $detalles = $data->notaventadetalles;
        $data->plazoentrega = $newDate = date("d/m/Y", strtotime($data->plazoentrega));
        $vendedor_id=$data->vendedor_id;
        $clienteselec = $data->cliente()->get();
        //session(['aux_aprocot' => '0']);
        //dd($clienteselec[0]->rut);

        $user = Usuario::findOrFail(auth()->id());
        if(isset($user->persona->vendedor->id)){
            $vendedor_id = $user->persona->vendedor->id;
        }else{
            $vendedor_id = "0";
        }
        $sucurArray = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];


        //dd($sucurArray);
        //Aqui si estoy filtrando solo las categorias de asignadas al usuario logueado
        //******************* */
        $clientedirecs = Cliente::where('rut', $clienteselec[0]->rut)
        ->join('clientedirec', 'cliente.id', '=', 'clientedirec.cliente_id')
        ->join('cliente_sucursal', 'cliente.id', '=', 'cliente_sucursal.cliente_id')
        ->whereIn('cliente_sucursal.sucursal_id', $sucurArray)
        ->select([
                    'cliente.id as cliente_id',
                    'cliente.razonsocial',
                    'cliente.telefono',
                    'cliente.email',
                    'cliente.regionp_id',
                    'cliente.provinciap_id',
                    'cliente.comunap_id',
                    'cliente.contactonombre',
                    'cliente.direccion',
                    'clientedirec.id',
                    'clientedirec.direcciondetalle'
                ])->get();
        //dd($clientedirecs);
        $clienteDirec = $data->clientedirec()->get();
        $fecha = date("d/m/Y", strtotime($data->fechahora));
        $formapagos = FormaPago::orderBy('id')->get();
        $plazopagos = PlazoPago::orderBy('id')->get();
        $vendedores = Vendedor::orderBy('id')->get();
        $comunas = Comuna::orderBy('id')->get();
        //$productos = Producto::productosxUsuario(); 

        $vendedores1 = Usuario::join('sucursal_usuario', function ($join) {
            $user = Usuario::findOrFail(auth()->id());
            $sucurArray = $user->sucursales->pluck('id')->toArray();
            $join->on('usuario.id', '=', 'sucursal_usuario.usuario_id')
            ->whereIn('sucursal_usuario.sucursal_id', $sucurArray);
                    })
            ->join('persona', 'usuario.id', '=', 'persona.usuario_id')
            ->join('vendedor', function ($join) {
                $join->on('persona.id', '=', 'vendedor.persona_id')
                    ->where('vendedor.sta_activo', '=', 1);
            })
            ->select([
                'vendedor.id',
                'persona.nombre',
                'persona.apellido'
            ])
            ->groupBy('vendedor.id')
            ->get();

        $empresa = Empresa::findOrFail(1);
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $giros = Giro::orderBy('id')->get();
        $aux_sta=2;
        $aux_statusPant = 0;
        $tablas = array();
        $tablas['unidadmedida'] = UnidadMedida::orderBy('id')->where('mostrarfact',1)->get();
        $tablas['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $sucurArray)->get();

        // San Bernardo return view('notaventa.editar', compact('data','detalles','clienteselec','clienteDirec','clientedirecs','comunas','formapagos','plazopagos','vendedores','vendedores1','fecha','empresa','tipoentregas','giros','sucurArray','aux_sta','aux_cont','aux_statusPant','vendedor_id','tablas'));
        $tablas['unidadmedidaAT'] = UnidadMedida::orderBy('id')->get();
        $tablas['materiPrima'] = MateriaPrima::orderBy('id')->get();
        $tablas['color'] = Color::orderBy('id')->get();
        $tablas['certificado'] = Certificado::orderBy('id')->get();
        $tablas['tipoSello'] = TipoSello::orderBy('id')->get();
        $tablas['moneda'] = Moneda::orderBy('id')->get();
        $tablas['grupocatproms'] = GrupoCatProm::arraygrupocatprom();
        $tablas['centroeconomicos'] = CentroEconomico::orderBy('id')->where("mostrarnv", 1)->get();
        $tablas['usuario'] = Usuario::findOrFail(auth()->id());

        return view('notaventa.editar', compact('data','detalles','clienteselec','clienteDirec','clientedirecs','comunas','formapagos','plazopagos','vendedores','vendedores1','fecha','empresa','tipoentregas','giros','sucurArray','aux_sta','aux_statusPant','vendedor_id','tablas'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function actualizar(ValidarNotaVenta $request, $id)
    //public function actualizar(Request $request, $id)
    {
        can('guardar-notaventa');
        //dd($request);
        $cont_cotdet = count($request->NVdet_id);
        if($cont_cotdet <=0 ){
            return redirect('notaventa')->with([
                'mensaje'=>'Nota de Venta sin items, no se actualizó.',
                'tipo_alert' => 'alert-error'
            ]);
        }

        $notaventa = NotaVenta::findOrFail($id);
        if(isset($notaventa->clientedesbloqueado)){
            return redirect('notaventa')->with([
                'error' => 1,
                'mensaje' => "Registro no puede ser modificado, NV habilitada. Para poder modificar cobranza debe eliminar la habilitación a la NV $id.",
                'tipo_alert' => "alert-error"
            ]);
        }
        $aux_oc_fileold = $notaventa->oc_file;
        if($notaventa->updated_at == $request->updated_at){
            $notaventa->updated_at = date("Y-m-d H:i:s");
            $request->request->add(['fechahora' => $notaventa->fechahora]);
            $aux_plazoentrega= DateTime::createFromFormat('d/m/Y', $request->plazoentrega)->format('Y-m-d');
            $request->request->add(['plazoentrega' => $aux_plazoentrega]);
            //dd($request->plazoentrega);
            $notaventaid = $id;
    
            $notaventa->update($request->all());
            $aux_imagen = null;
            if(empty($request->oc_file) and empty($request->imagen)){
                $aux_imagen = $notaventa->oc_file;
            }
            if(!empty($request->oc_file) and !empty($aux_oc_fileold)){
                $aux_imagen = $aux_oc_fileold; //Si la imagen cambia el nombre del archivo anterior para que sea eliminado
            }
            if ($foto = NotaVenta::setFotonotaventa($request->oc_file,$notaventaid,$request,$aux_imagen)){
                $foto = $foto == "null" ? null : $foto;
                $request->request->add(['oc_file' => $foto]);
                $data = NotaVenta::findOrFail($notaventaid);
                $data->oc_file = $foto;
                $data->save();
            }
    
            $auxNVDet=NotaVentaDetalle::where('notaventa_id',$id)->whereNotIn('id', $request->NVdet_id)->pluck('id')->toArray(); //->destroy();
            for ($i=0; $i < count($auxNVDet) ; $i++){
                NotaVentaDetalle::destroy($auxNVDet[$i]);
            }
            if($cont_cotdet>0){
                for ($i=0; $i < count($request->NVdet_id) ; $i++){
                    $idcotizaciondet = $request->NVdet_id[$i]; 
                    $producto = Producto::findOrFail($request->producto_id[$i]);
                    if(isset($producto->acuerdotecnico)){
                        $aux_peso = $producto->acuerdotecnico->at_peso;
                    }else{
                        $aux_peso = $producto->peso;
                    }
                    if( $request->NVdet_id[$i] == '0' ){
                        $notaventadetalle = new NotaVentaDetalle();
                        $notaventadetalle->notaventa_id = $notaventaid;
                        $notaventadetalle->producto_id = $request->producto_id[$i];
                        //$notaventadetalle->cotizaciondetalle_id = $request->cotizaciondetalle_id[$i];
                        $notaventadetalle->cant = $request->cant[$i];
                        $notaventadetalle->cantgrupo = $request->cant[$i];
                        $notaventadetalle->cantxgrupo = 1;
                        $notaventadetalle->unidadmedida_id = $request->unidadmedida_id[$i];
                        $notaventadetalle->descuento = $request->descuento[$i];
                        $notaventadetalle->preciounit = $request->preciounit[$i];
                        $notaventadetalle->peso = $request->peso[$i];
                        $notaventadetalle->precioxkilo = $request->precioxkilo[$i];
                        $notaventadetalle->precioxkiloreal = $request->precioxkiloreal[$i];
                        $notaventadetalle->totalkilos = $request->totalkilos[$i];
                        $notaventadetalle->subtotal = $request->subtotal[$i];
                        
                        $notaventadetalle->producto_nombre = $producto->nombre;
                        $notaventadetalle->ancho = $request->ancho[$i];
                        $notaventadetalle->largo = $request->long[$i];
                        $notaventadetalle->espesor = $request->espesor[$i];    
                        $notaventadetalle->diametro = $producto->diametro;
                        $notaventadetalle->categoriaprod_id = $producto->categoriaprod_id;
                        $notaventadetalle->claseprod_id = $producto->claseprod_id;
                        $notaventadetalle->grupoprod_id = $producto->grupoprod_id;
                        $notaventadetalle->color_id = $producto->color_id; 
                        $notaventadetalle->obs = $request->obs[$i];   
                        $notaventadetalle->save();
                        $idcotizaciondet = $notaventadetalle->id;
                        //dd($idDireccion);
                    }else{
                        //dd($idDireccion);
                        $notaventadetalle = NotaVentaDetalle::findOrFail($request->NVdet_id[$i]);
                        $notaventadetalle->update(
                            [
                                'producto_id' => $request->producto_id[$i],
                                'cotizaciondetalle_id' => $request->cotizaciondetalle_id[$i],
                                'cant' => $request->cant[$i],
                                'cantgrupo' => $request->cant[$i],
                                'cantxgrupo' => 1,
                                'unidadmedida_id' => $request->unidadmedida_id[$i],
                                'descuento' => $request->descuento[$i],
                                'preciounit' => $request->preciounit[$i],
                                'peso' => $request->peso[$i],
                                'precioxkilo' => $request->precioxkilo[$i],
                                'precioxkiloreal' => $request->precioxkiloreal[$i],
                                'totalkilos' => $request->totalkilos[$i],
                                'subtotal' => $request->subtotal[$i],
                                'producto_nombre' => $producto->nombre,
                                'espesor' => $request->espesor[$i],
                                'ancho' => $request->ancho[$i],
                                'largo' => $request->long[$i],
                                'diametro' => $producto->diametro,
                                'categoriaprod_id' => $producto->categoriaprod_id,
                                'claseprod_id' => $producto->claseprod_id,
                                'grupoprod_id' => $producto->grupoprod_id,
                                'color_id' => $producto->color_id,
                                'obs' => $request->obs[$i],
                            ]
                        );
                        /* DB::table('notaventadetalle')->updateOrInsert(
                            ['id' => $request->NVdet_id[$i], 'notaventa_id' => $id],
                            [
                                'producto_id' => $request->producto_id[$i],
                                'cotizaciondetalle_id' => $request->cotizaciondetalle_id[$i],
                                'cant' => $request->cant[$i],
                                'cantgrupo' => $request->cant[$i],
                                'cantxgrupo' => 1,
                                'unidadmedida_id' => $request->unidadmedida_id[$i],
                                'descuento' => $request->descuento[$i],
                                'preciounit' => $request->preciounit[$i],
                                'peso' => $request->peso[$i],
                                'precioxkilo' => $request->precioxkilo[$i],
                                'precioxkiloreal' => $request->precioxkiloreal[$i],
                                'totalkilos' => $request->totalkilos[$i],
                                'subtotal' => $request->subtotal[$i],
                                'producto_nombre' => $producto->nombre,
                                'espesor' => $request->espesor[$i],
                                'ancho' => $request->ancho[$i],
                                'largo' => $request->long[$i],
                                'diametro' => $producto->diametro,
                                'categoriaprod_id' => $producto->categoriaprod_id,
                                'claseprod_id' => $producto->claseprod_id,
                                'grupoprod_id' => $producto->grupoprod_id,
                                'color_id' => $producto->color_id,
                                'obs' => $request->obs[$i],
                            ]
                        ); */
                    }
                }
            }

            $notaventa = NotaVenta::findOrFail($id);
            if(count($notaventa->notaventadetalles) > 0){
                return redirect('notaventa')->with([
                    'mensaje'=>'Nota de Venta Actualizada con exito.',
                    'tipo_alert' => 'alert-success'
                ]);        
            }else{
                $notaventa->neto = 0;
                $notaventa->piva = 0;
                $notaventa->iva = 0;
                $notaventa->total = 0;
                $notaventa->save();
    
                // Redirigir a la edición de la nota de venta
                return redirect()->route('editar_notaventa', ['id' => $notaventa->id])
                                ->with([
                                    'mensaje' => 'Debe ingresar productos en la Nota de Venta.',
                                    'tipo_alert' => 'alert-warning'
                                ]);
            }
        }else{
            return redirect('notaventa')->with([
                'mensaje'=>'Registro modificado por otro usuario. Fecha Hora: '.$notaventa->updated_at,
                'tipo_alert' => 'alert-error'
            ]);
        }
        
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function eliminar(Request $request,$id)
    {
        can('eliminar-notaventa');
        //dd($request);
        if ($request->ajax()) {
            //dd($id);
            if (Cotizacion::destroy($id)) {
                //Despues de eliminar actualizo el campo usuariodel_id=usuario que elimino el registro
                $cotizacion = Cotizacion::withTrashed()->findOrFail($id);
                $cotizacion->usuariodel_id = auth()->id();
                $cotizacion->save();
                //Eliminar detalle de cotizacion
                CotizacionDetalle::where('cotizacion_id', $id)->update(['usuariodel_id' => auth()->id()]);
                CotizacionDetalle::where('cotizacion_id', '=', $id)->delete();
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }
    }

    public function eliminarDetalle(Request $request)
    {
        //can('eliminar-cotizacionDetalle');
        if ($request->ajax()) {
            if (NotaVentaDetalle::destroy($request->id)) {
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }
    }

    public function buscarCli(Request $request){
        if($request->ajax()){
            $clientedirecs = Cliente::where('rut', $request->rut)
                    ->join('clientedirec', 'cliente.id', '=', 'clientedirec.cliente_id')
                    ->select([
                                'cliente.razonsocial',
                                'cliente.telefono',
                                'cliente.email',
                                'cliente.direccionprinc',
                                'cliente.vendedor_id',
                                'clientedirec.id',
                                'clientedirec.direccion',
                                'clientedirec.comuna_id'
                            ]);
            //dd($clientedirecs->get());
            return response()->json($clientedirecs->get());
        }
    }

    public function aprobarnotaventa(Request $request)
    {
        //dd($request);
        can('guardar-notaventa');
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            //dd(strtotime($notaventa->updated_at) . " : " . $request->updatednum_at);
            if(strtotime($notaventa->updated_at) != $request->updatednum_at){
                return response()->json([
                    'error' => 1,
                    'mensaje' => "Nota de venta fue modificada por otro usuario.",
                    'tipo_alert' => "alert-error"
                ]);
            }
            
            //dd($request);
            if(count($notaventa->notaventadetalles) <= 0){
                $notaventa->neto = 0;
                $notaventa->piva = 0;
                $notaventa->iva = 0;
                $notaventa->total = 0;
                $notaventa->save();
                return response()->json(['mensaje' => 'Nota de venta Nro:' . $request->id . ' no tiene productos asociados.']);
            }
            /* if($notaventa->total > $notaventa->cliente->limitecredito){
                return response()->json([
                    'error' => 1,
                    'mensaje' => "El monto total de la Nota de Venta supera el límite de crédito del cliente.",
                    'tipo_alert' => "alert-error"
                ]);
            } */
    

            $request->merge(['notaventa_id' => $request->id]);
            $request->request->set('notaventa_id', $request->id);
            $request->merge(['modulo_id' => 3]);
            $request->request->set('modulo_id', 3);
            $request->merge(['deldesbloqueo' => 1]);
            $request->request->set('deldesbloqueo', 1);
            $request->merge(['staconsNVPendDesp' => 0]);
            $bloqcli = clienteBloqueado($notaventa->cliente_id,0,$request);
            //dd($bloqcli);
            if($bloqcli["bloqueo"]){
                return response()->json([
                    'error' => 1,
                    'mensaje' => "Condición financiera en revisión: \n" . $bloqcli["bloqueo"],
                    'tipo_alert' => isset($bloqcli["tipo_alert"]) ? $bloqcli["tipo_alert"] : "error"
                ]);
            }

            $notaventa->aprobstatus = $request->aprobstatus;    
            if($request->aprobstatus=='1'){
                $notaventa->aprobusu_id = auth()->id();
                $notaventa->aprobfechahora = date("Y-m-d H:i:s");
                $notaventa->aprobobs = 'Aprobado por el vendedor';
            }
            $aux_staAcueTec = false;
            foreach ($notaventa->notaventadetalles as $notaventadetalle) {
                if($notaventadetalle->producto->tipoprod == 1){
                    $aux_staAcueTec = true;
                };
                if($notaventadetalle->producto->acuerdotecnico){
                    $aux_staAcueTec = true;
                };
            }
            /*
            if($notaventa->sucursal->staaprobnv=="1"){ //SE VERIFICA SI EL ESTATUS QUE ESTA EN SUCURSAL SE DEBE VALIDAR SIEMPRE LA NOTA DE VENTA
                //LAS SUCURSALES QUE EL ESTATUS ES 1 DEBEN SER APROBADAS POR SUPERVISOR 
                //ESTO PARA VALIDAR LA LAS ORDEN DE COMPRA ANTES DE QUE LA NOTA DE VENTA 
                $notaventa->aprobstatus = 2;
            }
            */
            if($aux_staAcueTec){
                //SI algun producto es tipoprod es = 1 o si el producto tiene acuerdo tecnico la nota de venta pasara a aprobacion
                $notaventa->aprobstatus = 2;
            }
            if ($notaventa->save()) {
                Event(new AvisoRevisionNotaVenta($notaventa)); //NOTIFICACION PARA LOS USUARIO QUE TIENEN ACCESO AL MENU DE APROBAR NOTA DE VENTA, EN ESTE CASO LUISA MARTINEZ, SI HAY MAS USUARIO QUE TIENEN ACCESO A ESTA PANTALLA EL SISTEMA ENVIA LA NOTIFICACION Y EL CORREO.
                if($notaventa->sucursal->staaprobnv == "2"){ //SI ES 2 EL ESTATUS SE ENVIA LA NOTIFICACION 
                    //ESTA NOTIFICACION ES SOLO PARA LOS PINOS Y 
                    $sql = "SELECT COUNT(*) as cont
                    FROM notaventadetalle 
                    WHERE notaventadetalle.notaventa_id=$notaventa->id 
                    and notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal
                    and isnull(notaventadetalle.deleted_at);";
                    //where usuario_id='.auth()->id();
                    //dd($sql);
                    $datas = DB::select($sql);
                    if($datas[0]->cont > 0){
                        //Notificaciones cuando el precio esta por debajo de lo establecido en tabla de productos
                        //Notificacion para Cristian
                        $notificacion = [
                            'usuarioorigen_id' => auth()->id(),
                            'usuariodestino_id' => 2,
                            'vendedor_id' => $notaventa->vendedor_id,
                            'status' => 1,
                            'nombretabla' => 'notaventa',
                            'mensaje' => 'Precio menor NV: '. $notaventa->id,
                            'mensajetitle' => 'Prec menor al valor tabla: Requiere Aprobación',
                            'nombrepantalla' => 'notaventa.index',
                            'rutaorigen' => 'notaventa',
                            'rutadestino' => 'notaventaaprobar',
                            'tabla_id' => $notaventa->id,
                            'accion' => 'Prec menor al valor tabla: Requiere Aprobación',
                            'detalle' => 'Nota Venta: ' .$notaventa->id. ' Prec menor al valor tabla: Requiere Aprobación',
                            'icono' => 'fa fa-fw fa-thumbs-o-down text-red',
                        ];
                        event(new Notificacion($notificacion));
                        //Notificacion para el usuario que aprobo la Nota Venta
                        $notificacion = [
                            'usuarioorigen_id' => auth()->id(),
                            'usuariodestino_id' => auth()->id(),
                            'vendedor_id' => $notaventa->vendedor_id,
                            'status' => 1,
                            'nombretabla' => 'notaventa',
                            'mensaje' => 'Precio menor NV: '. $notaventa->id,
                            'mensajetitle' => 'Prec menor al valor tabla: Requiere Aprobación',
                            'nombrepantalla' => 'notaventa.index',
                            'rutaorigen' => 'notaventa',
                            'rutadestino' => 'notaventaconsulta',
                            'tabla_id' => $notaventa->id,
                            'accion' => 'Prec menor al valor tabla: Requiere Aprobación',
                            'detalle' => 'Nota Venta: ' .$notaventa->id. ' Prec menor al valor tabla: Requiere Aprobación',
                            'icono' => 'fa fa-fw fa-thumbs-o-down text-red',
                        ];
                        event(new Notificacion($notificacion));
                    }
                }

                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }

    }

    public function aprobarnvsup(Request $request)
    {
        //dd($request);
        can('guardar-notaventa');
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            /* if(isset($request->modulo_id)){ //EN COMENTARIO PORQUE SE ENRREDA LA NOTA DE VENTA
                $request1 = new Request();
                $request1->merge(['modulo_id' => $request->modulo_id]);
                $request1->request->set('modulo_id', $request->modulo_id);
                $request1->merge(['notaventa_id' => $notaventa->id]);
                $request1->request->set('notaventa_id', $notaventa->id);
                $request1->merge(['deldesbloqueo' => 1]);
                $request1->request->set('deldesbloqueo', 1);
                $bloqcli = clienteBloqueado($notaventa->id->cliente_id,0,$request1);
                if(!is_null($bloqcli["bloqueo"])){
                    $request1 = new Request();
                    $request1->merge(['cliente_id' => $notaventa->id->cliente_id]);
                    $request1->request->set('cliente_id', $notaventa->id->cliente_id);
                    $respuesta = DataCobranza::llenartabla($request1);

                    return response()->json([
                        'id' => 0,
                        'mensaje' => "Condición financiera en revisión: \n" . $bloqcli["bloqueo"],
                        'tipo_alert' => isset($bloqcli["tipo_alert"]) ? $bloqcli["tipo_alert"] : "error"
                    ]);
                }    
            } */
            $notaventa->aprobstatus = $request->valor;
            $notaventa->aprobusu_id = auth()->id();
            $notaventa->aprobfechahora = date("Y-m-d H:i:s");
            $notaventa->aprobobs = $request->obs;
            if($notaventa->aprobstatus == 3){
                $aux_cont = 0;
                foreach ($notaventa->notaventadetalles as $notaventadetalle) {
                    $aux_cont++;
                    if(!isset($notaventadetalle->producto->acuerdotecnico) and $notaventadetalle->producto->tipoprod == 1 and isset($notaventadetalle->cotizaciondetalle->acuerdotecnicotempunoauno)){
                        $array_acuerdotecnicotemp = $notaventadetalle->cotizaciondetalle->acuerdotecnicotempunoauno->attributesToArray();
                        //BUSCAR ACUERDO TECNICO
                        $at = AcuerdoTecnico::buscaratxcampos($array_acuerdotecnicotemp);
                        if(count($at) > 0){
                            //SI EXISTE DEVUELVO EL ACUERDO TECNICO A LA VISTA
                            if($at[0]->at_impreso != 1){ //SI EL ACUERDO TECNICO ENCONTRADO NO ESTA IMPRESO ENTONCES DEVUELVO EL MENSAJE DE QUE YA EXISTE
                                return response()->json([
                                    'id' => 0,
                                    'mensaje' => 'Acuerdo tecnico ya existe. Item ' . $aux_cont,
                                    'at' => $at[0],
                                    'at_temp' => $array_acuerdotecnicotemp,
                                    'item'=> $aux_cont
                                ]);
                            }
                        }
                    }
                }
            }
            //dd("entro");
            DB::beginTransaction();
            try {
                $notaventa->save();
                if($notaventa->aprobstatus == 3){
                    foreach ($notaventa->notaventadetalles as $notaventadetalle) {
                        if(!isset($notaventadetalle->producto->acuerdotecnico) and $notaventadetalle->producto->tipoprod == 1 and isset($notaventadetalle->cotizaciondetalle->acuerdotecnicotempunoauno)){
                            //SI EXISTE ACUERDO TECNICO SE CREA EL PRODUCTO
                            //dd($cotizaciondetalle->acuerdotecnicotemp->attributesToArray());
                            $array_acuerdotecnicotemp = $notaventadetalle->cotizaciondetalle->acuerdotecnicotempunoauno->attributesToArray();
                            $producto = Producto::findOrFail($notaventadetalle->producto_id);
                            $array_producto = $producto->attributesToArray();
                            $array_producto["nombre"] = $array_acuerdotecnicotemp["at_desc"];
                            $array_producto["descripcion"] = $array_acuerdotecnicotemp["at_desc"];
                            $array_producto["claseprod_id"] = $array_acuerdotecnicotemp["at_claseprod_id"];
                            $array_producto["precioneto"] = $notaventadetalle->precioxkilo;
                            $array_producto["tipoprod"] = 0;
                            $array_producto["usuario_id"] = auth()->id();
                            $array_producto["sku"] = "xyz9999";
                            $array_producto["glosaaut"] = 1;                            
                            $productonew = Producto::create($array_producto);
                            //dd($notaventa->vendedor_id);
                            //CREAR RELACION CON VENDEDOR ASOCIADO AL PRODUCTO PARA LUEGO FILTRAR LOS PRODUCTOS POR VENDEDOR
                            //$productonew->vendedores()->sync($request->vendedor_id);
                            $ProductoVendedor = ProductoVendedor::updateOrCreate(
                                ['producto_id' => $productonew->id,'vendedor_id' => $notaventa->vendedor_id],
                                [
                                    'producto_id' => $productonew->id,
                                    'vendedor_id' => $notaventa->vendedor_id
                                ]
                            );
                            //CREAR RELACION DE PRODUCTO CON CLIENTE PARA LUEGO FILTRAR LOS PRODUCTOS DE CADA CLIENTE
                            $ClienteProducto = ClienteProducto::updateOrCreate(
                                ['cliente_id' => $notaventa->cliente_id,'producto_id' => $productonew->id],
                                [
                                    'cliente_id' => $notaventa->cliente_id,
                                    'producto_id' => $productonew->id
                                ]
                            );
                            $array_acuerdotecnicotemp["producto_id"] = $productonew->id;
                            $array_acuerdotecnicotemp["at_notaventadetalle_id"] = $notaventadetalle->id;
                            $acuerdotecnicotemp = $notaventadetalle->cotizaciondetalle->acuerdotecnicotemp;
                            $acuerdotecnico = AcuerdoTecnico::create($array_acuerdotecnicotemp);
                            foreach ($acuerdotecnicotemp->acuerdotecnicotempcvalatdets as $attempcvalatdet) {
                                AcuerdoTecnicoCValAtDet::create([
                                    'acuerdotecnico_id' => $acuerdotecnico->id,
                                    'cvalatdet_id' => $attempcvalatdet->cvalatdet_id,
                                    'valor' => $attempcvalatdet->valor
                                ]);
                            }
                            //SI EL ACUERDOTECNICOTEMP TIENE ARCHIVO ADJUNTO LO COPIO AL ACUERDOTECNICO DEFINITIVO Y COPIO EL ARCHIVO
                            if($array_acuerdotecnicotemp["at_impreso"] == 1 and $array_acuerdotecnicotemp["at_impresofoto"] != null){
                                $fileOrigen = 'imagenes/attemp/' . $array_acuerdotecnicotemp["at_impresofoto"];
                                $extension = File::extension($fileOrigen);
                                $fileDestino = 'at' . $acuerdotecnico->id . '.' . $extension;
                                $newName = 'imagenes/at/' . $fileDestino;
                                Storage::disk('public')->copy($fileOrigen, $newName);
                                $acuerdotecnico->at_impresofoto = $fileDestino;
                                $acuerdotecnico->save();
                            }
                            $productonew->sku = $productonew->id;
                            
                            $productonew->glosa = $productonew->atributosProducto($notaventadetalle->producto_id,$notaventadetalle->cotizaciondetalle_id)['nombre'];
                            $productonew->save();

                            //COPIO AL ACUERDOTECNICO DEFINITIVO el At FirmadoY COPIO EL ARCHIVO
                            if($array_acuerdotecnicotemp["at_firmado"] != null){
                                $fileOrigen = 'imagenes/atfirmtemp/' . $array_acuerdotecnicotemp["at_firmado"];
                                $extension = File::extension($fileOrigen);
                                $fileDestino = 'atfirm' . $acuerdotecnico->id . '.' . $extension;
                                $newName = 'imagenes/atfirm/' . $fileDestino;
                                Storage::disk('public')->copy($fileOrigen, $newName);
                                $acuerdotecnico->at_firmado = $fileDestino;
                                $acuerdotecnico->save();
                            }

                            //dd($array_acuerdotecnicotemp);
                            //SE RELACIONA EL ACUERDO TECNICO CON EL CLIENTE
                            //SOLO EXISTE 1 ACUERDO TECNICO, PERO PUEDEN HABER VARIOS ACUERDO TECNICO POR CADA CLIENTE QUE COMPARTEN EL MISMO ACUERDO TECNICO 
                            //COMO POR EJEMPLO: LA FORMA DE EMPAQUE, ES EL MISNMO PRODUCTO PERO CAMBIA LA FORMA DE EMPAQUETAR.
                            $acuerdotecnico_cliente = AcuerdoTecnico_Cliente::create([
                                "acuerdotecnico_id" => $acuerdotecnico->id,
                                "cliente_id" => $notaventa->cliente_id,
                            ]);
                            NotaVentaDetalle::findOrFail($notaventadetalle->id)->update([
                                'producto_id' => $productonew->id
                            ]);
                        }else{
                            //CUANDO EL PRODUCTO YA EXISTE Y TIENE ACUERDO TECNICO LO INSERTO EN LA TABLA cliente_producto
                            if(isset($notaventadetalle->producto->acuerdotecnico) and $notaventadetalle->producto->tipoprod == 0){
                                //CREAR RELACION DE PRODUCTO CON CLIENTE PARA LUEGO FILTRAR LOS PRODUCTOS DE CADA CLIENTE
                                $ClienteProducto = ClienteProducto::updateOrCreate(
                                    ['cliente_id' => $notaventa->cliente_id,'producto_id' => $notaventadetalle->producto_id],
                                    [
                                        'cliente_id' => $notaventa->cliente_id,
                                        'producto_id' => $notaventadetalle->producto_id
                                    ]
                                );

                            }
                        }
                    }
                }
                //dd("romper");
                //dd("se volo el correo");
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'id' => 2,
                    'mensaje'=> 'Error: ' . $e->getMessage()
                ]);
            }
            Event(new AprobarRechazoNotaVenta($notaventa)); //NOTIFICACION A VENDEDOR SOBRE APROBACION O RECHAZO DE NOTA DE VENTA
            return response()->json([
                'id' => 1,
                'mensaje' => 'El registro fue actualizado correctamente'
            ]);
        } else {
            abort(404);
        }

    }

    public function exportPdf($id,$stareport = '1')
    {
        if(can('ver-pdf-nota-de-venta',false)){
            $notaventa = NotaVenta::findOrFail($id);
            $notaventaDetalles = $notaventa->notaventadetalles()->get();
            $empresa = Empresa::orderBy('id')->get();
            $rut = number_format( substr ( $notaventa->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $notaventa->cliente->rut, strlen($notaventa->cliente->rut) -1 , 1 );
            //dd($empresa[0]['iva']);
            $aux_staacutec = false;
            foreach ($notaventa->notaventadetalles as $detalle) {
                if(isset($detalle->cotizaciondetalle->acuerdotecnicotemp) or isset($detalle->producto->acuerdotecnico)){
                    $aux_staacutec = true;
                    break;
                }
            }
            $aux_monedaLocal = true;
            $aux_modena_nombre = "";
            $aux_modena_desc = "";
            $aux_modena_simb = "";
            if($empresa[0]['moneda_id'] != $notaventa->moneda_id){
                $aux_monedaLocal = false;
                $aux_modena_nombre = $notaventa->moneda->nombre;
                $aux_modena_desc = $notaventa->moneda->desc;
                $aux_modena_simb = $notaventa->moneda->simbolo;
            }
            $datosArray = [
                "monedaLocal" => $aux_monedaLocal,
                "modena_nombre" => $aux_modena_nombre,
                "modena_desc" => $aux_modena_desc,
                "modena_simb" => $aux_modena_simb
            ];
            if($stareport == '1'){
                /* if(env('APP_DEBUG')){
                    return view('notaventa.listado', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                }
                /* if($aux_staacutec){
                    $pdf = PDF::loadView('notaventa.listado', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                }else{
                    $pdf = PDF::loadView('notaventa.listadosinesp', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                } */
                $pdf = PDF::loadView('notaventa.listado', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                //return $pdf->download('cotizacion.pdf');
                return $pdf->stream(str_pad($notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $notaventa->cliente->razonsocial . '.pdf');
        
            }else{
                if($stareport == '2'){
                    if(env('APP_DEBUG')){
                        return view('notaventa.listado1', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                    }
                    /* if($aux_staacutec){
                        $pdf = PDF::loadView('notaventa.listado1', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                    }else{
                        $pdf = PDF::loadView('notaventa.listado1sinesp', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                    } */
                    $pdf = PDF::loadView('notaventa.listado1', compact('notaventa','notaventaDetalles','empresa','datosArray'));
                    //return $pdf->download('cotizacion.pdf');
                    return $pdf->stream(str_pad($notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $notaventa->cliente->razonsocial . '.pdf');
        
                }
            }    
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
        
        
    }

    public function anularnotaventa(Request $request)
    {
        //dd($request);
        can('guardar-notaventa');
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            $notaventa->anulada = date("Y-m-d H:i:s");
            $sta_save = false;
            if($notaventa->cotizacion_id>0){
                $cotizacion = Cotizacion::findOrFail($notaventa->cotizacion_id);
                $cotizacion->aprobstatus = 0;
                $cotizacion->aprobobs = "Cotizacion liberada por anulacion de Nota de Venta $request->id";
                //SI SE ANULA LA NV ELIMINO LA cotizacion_id DE LA NV
                //PERO TAMBIEN ASIGNO EL CODIGO DE PRODUCTO QUE VIENE DE LA NOTA DE VENTA AL DETALLE DE LA COTIZACION
                //SI LOS PRODUCTOS DE LA NOTA DE VENTA INICIALMENTE ERAN PROD BASE 
                //Y FUERON CREADOS EL PRODUCTO OFICIAL, ASIGNO EL NUEVO CODIGO DE PRODUCTO A LA COTIZACION
                //Y TAMBIEN ASIGNO NULO AL $cotizaciondetalle->acuerdotecnicotemp_id
                $notaventa->cotizacion_id = null;
                foreach ($notaventa->notaventadetalles as $notaventadetalle) {
                    $cotizaciondetalle = CotizacionDetalle::findOrFail($notaventadetalle->cotizaciondetalle_id);
                    $cotizaciondetalle->producto_id = $notaventadetalle->producto_id;
                    if($notaventadetalle->producto->acuerdotecnico){
                        if($cotizaciondetalle->acuerdotecnicotemp_id){
                            $cotizaciondetalle->acuerdotecnicotemp_id = null;
                        }
                    }
                    $cotizaciondetalle->save();
                }
                if ($notaventa->save() and $cotizacion->save()) {
                    $sta_save = true;
                }
            }else{
                if ($notaventa->save()) {
                    $sta_save = true;
                }
            }
            if ($sta_save) {
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }    

        } else {
            abort(404);
        }

    }

    public function notaventacerr()
    {
        can('listar-nota-venta-cerrada');
        //session(['aux_aproNV' => '0']) 0=Pantalla Normal CRUD de Nota de Venta
        //session(['aux_aproNV' => '1']) 1=Pantalla Solo para aprobar Nota de Venta para luego emitir Guia de Despacho
        /*
        session(['aux_aproNV' => '0']);
        $user = Usuario::findOrFail(auth()->id());

        $sql= 'SELECT COUNT(*) AS contador
        FROM vendedor INNER JOIN persona
        ON vendedor.persona_id=persona.id and vendedor.deleted_at is null
        INNER JOIN usuario 
        ON persona.usuario_id=usuario.id and persona.deleted_at is null
        WHERE usuario.id=' . auth()->id() . ';';
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $aux_condvend = 'notaventa.vendedor_id = ' . $vendedor_id;
            $aux_condvendcot = 'cotizacion.vendedor_id = ' . $vendedor_id;
        }else{
            $aux_condvend = 'true';
            $aux_condvendcot = 'true';
        }

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT notaventa.id,notaventa.fechahora,notaventa.cotizacion_id,razonsocial,aprobstatus,aprobobs,oc_id,oc_file,
                    (SELECT COUNT(*) 
                    FROM notaventadetalle 
                    WHERE notaventadetalle.notaventa_id=notaventa.id and 
                    notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal) AS contador
                FROM notaventa inner join cliente
                on notaventa.cliente_id = cliente.id
                where $aux_condvend
                and isnull(anulada)
                and (aprobstatus=1 or aprobstatus=3)
                and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
                and isnull(notaventa.deleted_at);";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $datas = DB::select($sql);

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT cotizacion.id,cotizacion.fechahora,razonsocial,aprobstatus,aprobobs,total, 
                    (SELECT COUNT(*) 
                    FROM cotizaciondetalle 
                    WHERE cotizaciondetalle.cotizacion_id=cotizacion.id and 
                    cotizaciondetalle.precioxkilo < cotizaciondetalle.precioxkiloreal) AS contador
                FROM cotizacion inner join cliente
                on cotizacion.cliente_id = cliente.id
                where $aux_condvendcot and (aprobstatus=1 or aprobstatus=3) and 
                cotizacion.id not in (SELECT cotizacion_id from notaventa WHERE !(cotizacion_id is NULL) and (anulada is null))
                and cotizacion.deleted_at is null;";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $cotizaciones = DB::select($sql);
        $aux_statusPant = 1; //Estatus para validar loq ue se muestra en la pantalla
        */
        //dd($cotizaciones);
        //$datas = Cotizacion::where('usuario_id',auth()->id())->get();
        //return view('notaventacerrada.index', compact('datas','cotizaciones','aux_statusPant'));
        return view('notaventacerrada.index', compact('cotizaciones'));
    }

    public function notaventacerrpage(){
        session(['aux_aproNV' => '0']);
        $user = Usuario::findOrFail(auth()->id());

        $sucurArray = $user->sucursales->pluck('id')->toArray();
        $sucurcadena = implode(",", $sucurArray);


        $sql= 'SELECT COUNT(*) AS contador
        FROM vendedor INNER JOIN persona
        ON vendedor.persona_id=persona.id and vendedor.deleted_at is null
        INNER JOIN usuario 
        ON persona.usuario_id=usuario.id and persona.deleted_at is null
        WHERE usuario.id=' . auth()->id() . ';';
        $counts = DB::select($sql);
        if($counts[0]->contador>0){
            $vendedor_id=$user->persona->vendedor->id;
            $aux_condvend = 'notaventa.vendedor_id = ' . $vendedor_id;
            $aux_condvendcot = 'cotizacion.vendedor_id = ' . $vendedor_id;
        }else{
            $aux_condvend = 'true';
            $aux_condvendcot = 'true';
        }

        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT notaventa.id,DATE_FORMAT(notaventa.fechahora,'%d/%m/%Y %h:%i %p') as fechahora,
                    notaventa.cotizacion_id,razonsocial,aprobstatus,aprobobs,oc_id,oc_file,
                    (SELECT COUNT(*) 
                    FROM notaventadetalle 
                    WHERE notaventadetalle.notaventa_id=notaventa.id and 
                    notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal) AS contador
                FROM notaventa inner join cliente
                on notaventa.cliente_id = cliente.id
                where $aux_condvend
                and isnull(anulada)
                and (aprobstatus=1 or aprobstatus=3)
                and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
                and isnull(notaventa.deleted_at)
                and notaventa.sucursal_id IN ($sucurcadena);";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $datas = DB::select($sql);
        /*
        //Se consultan los registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4
        $sql = "SELECT cotizacion.id,cotizacion.fechahora,razonsocial,aprobstatus,aprobobs,total, 
                    (SELECT COUNT(*) 
                    FROM cotizaciondetalle 
                    WHERE cotizaciondetalle.cotizacion_id=cotizacion.id and 
                    cotizaciondetalle.precioxkilo < cotizaciondetalle.precioxkiloreal) AS contador
                FROM cotizacion inner join cliente
                on cotizacion.cliente_id = cliente.id
                where $aux_condvendcot and (aprobstatus=1 or aprobstatus=3) and 
                cotizacion.id not in (SELECT cotizacion_id from notaventa WHERE !(cotizacion_id is NULL) and (anulada is null))
                and cotizacion.deleted_at is null;";
        //where usuario_id='.auth()->id();
        //dd($sql);
        $cotizaciones = DB::select($sql);
        */
        
        return datatables($datas)->toJson();  
    }

    public function visto(Request $request)
    {
        //dd($request);
        can('guardar-notaventa');
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            if(empty($notaventa->visto)){
                $notaventa->visto = date("Y-m-d H:i:s");
            }else{
                $notaventa->visto = NULL;                
            }
            if ($notaventa->save()) {
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }

    }

    public function inidespacho(Request $request)
    {
        //dd($request);
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            if(empty($notaventa->inidespacho)){
                $notaventa->inidespacho = date("Y-m-d H:i:s");
            }else{
                $notaventa->inidespacho = NULL;                
            }
            if ($notaventa->save()) {
                return response()->json(['mensaje' => 'ok',
                                         'inidespacho' => $notaventa->inidespacho
                                         ]
                                        );
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }

    }

    public function buscarguiadespacho(Request $request)
    {
        //dd($request);
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            return response()->json(['mensaje' => 'ok',
                                         'guiasdespacho' => $notaventa->guiasdespacho
                                        ]
                                        );
        }
    }

    public function actguiadespacho(Request $request)
    {
        //dd($request);
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            $notaventa->guiasdespacho = $request->guiasdespacho;
            if ($notaventa->save()) {
                return response()->json(['mensaje' => 'ok']);
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }

    }

    public function findespacho(Request $request)
    {
        //dd($request);
        if ($request->ajax()) {
            $notaventa = NotaVenta::findOrFail($request->id);
            if(empty($notaventa->findespacho)){
                $notaventa->findespacho = date("Y-m-d H:i:s");
            }
            if(empty($notaventa->guiasdespacho)){
                return response()->json(['mensaje' => 'empty']);
            }
            if ($notaventa->save()) {
                return response()->json(['mensaje' => 'ok',
                                         'findespacho' => $notaventa->findespacho
                                         ]
                                        );
            } else {
                return response()->json(['mensaje' => 'ng']);
            }
        } else {
            abort(404);
        }

    }

    public function buscaroc_id(Request $request)
    {
        if ($request->ajax()) {
            $notaventa = NotaVenta::where('oc_id' ,'=',$request->oc_id)
                        ->where('oc_id' ,'=',$request->oc_id)->get();

            $sql = "SELECT notaventa.*
                FROM notaventa INNER JOIN cliente
                ON notaventa.cliente_id = cliente.id and isnull(notaventa.deleted_at)  and isnull(cliente.deleted_at)
                WHERE notaventa.oc_id = '$request->oc_id' and cliente.rut = '$request->cliente_rut'
                AND isnull(notaventa.anulada);";
            $datas = DB::select($sql);
            //dd($datas);
            if(count($datas) > 0){
                return response()->json(['mensaje' => 'ok',
                'Mensaje' => 'Encontrado',
                'notaventa_id' => $datas[0]->id,
                'mismocliente' => 1,
               ]);
            }else{
                if(count($notaventa)>0){
                    $cliente = Cliente::findOrFail($notaventa[0]->cliente_id);
                    return response()->json(['mensaje' => 'ok',
                    'Mensaje' => 'Encontrado',
                    'notaventa_id' => $notaventa[0]->id,
                    'cliente_nombre' => $cliente->razonsocial,
                    'mismocliente' => 0,
                    ]);
                }else{
                    return response()->json(['mensaje' => 'no',
                    'Mensaje' => 'Orden de compra no existe.'
                   ]);        
                }
            }
        }
    }

    public function cerrartodasNV(){
        $sql = "SELECT *
            FROM notaventa 
            WHERE notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
            and isnull(notaventa.deleted_at);";
        $datas = DB::select($sql);
        foreach ($datas as $data){
            $notaventacerrada = new NotaVentaCerrada();
            $notaventacerrada->notaventa_id = $data->id;
            $notaventacerrada->observacion = 'Cierre 2020';
            $notaventacerrada->motcierre_id = 1;                    
            $notaventacerrada->usuario_id = 1;
            $notaventacerrada->save();
        }
    }

    public function buscarNV(Request $request){
        $sql = "SELECT COUNT(*) as cont
            FROM notaventa
            where id = $request->id
            and !isnull(anulada)
            and isnull(notaventa.deleted_at);";
        $datas = DB::select($sql);
        if($datas[0]->cont > 0){
            return response()->json(['mensaje' => 'anulada']);
        }
        $sql = "SELECT COUNT(*) as cont
            FROM notaventa
            where id = $request->id
            and isnull(Anulada)
            and id in (SELECT notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
            and isnull(notaventa.deleted_at);";
        $datas = DB::select($sql);
        if($datas[0]->cont > 0){
            return response()->json(['mensaje' => 'Cerrada']);
        }

        if($request->ajax()){
            $sql = "SELECT COUNT(*) as cont
                FROM notaventa
                where id = $request->id
                and isnull(anulada)
                and notaventa.id not in (select notaventa_id from notaventacerrada where isnull(notaventacerrada.deleted_at))
                and isnull(notaventa.deleted_at);";
            $datas = DB::select($sql);
            //dd($datas[0]->cont);
            if($datas[0]->cont > 0){
                return response()->json(['mensaje' => 'ok']);
            }else{
                return response()->json(['mensaje' => 'no']);
            }
        }
    }

    public function buscarNVActiva(Request $request){
        //dd($request);
        $aux_notaventa_id = trim($request->id); // elimina espacios en blanco alrededor
        $sql = "SELECT notaventa.*,SUM(notaventadetalle.cant - (SELECT cantsoldesp
                    FROM vista_sumsoldespdet
                    WHERE notaventadetalle_id=notaventadetalle.id)) AS pendDesp,
                sum(notaventadetalle.cant) as sumcant,
                notaventacerrada.observacion as notaventacerrada_observacion
                FROM notaventa inner join notaventadetalle
                ON notaventa.id = notaventadetalle.notaventa_id and isnull(notaventadetalle.deleted_at)
                LEFT JOIN notaventacerrada
                ON notaventa.id = notaventacerrada.notaventa_id and isnull(notaventacerrada.deleted_at)
                WHERE notaventadetalle.notaventa_id ='$aux_notaventa_id'
                and isnull(notaventa.deleted_at)
                GROUP BY notaventadetalle.notaventa_id;";
        $datas = DB::select($sql);
        //dd($datas[0]->sumcant);
        if(count($datas) > 0){
            $cliente = Cliente::findOrFail($datas[0]->cliente_id);
            $aux_cantdesp = NotaVenta::consultatotcantod($aux_notaventa_id);
            if($request->sta_conspicking == 1){
                $pickingactivo = NotaVenta::pickingactivo($aux_notaventa_id);
                if($pickingactivo["pickingactivo"]){
                    return [
                        "id" => 0,
                        "men_cod" => 4,
                        "title" => "Nota venta tiene picking activo.",
                        "mensaje" => "Solicitud despacho Nro. " . $pickingactivo["despachosol_id"] . "\nCod Prod: " . $pickingactivo["producto_id"] . "\nCant: " . $pickingactivo["pickingcant"],
                        "tipo_alert" => 'warning'
                    ];
            };

            }
            if(($aux_cantdesp >= $datas[0]->sumcant) and isset($request->sta_cerrarNV) and $request->sta_cerrarNV == 1){
            //if(($datas[0]->pendDesp <= 0) and ($datas[0]->pendDesp !== null)){
                return [
                    "id" => 0,
                    "men_cod" => 2,
                    "title" => "Nota venta despachada en su totalidad. ",
                    "mensaje" => "",
                    "tipo_alert" => 'warning'
                ];

    
            }else{
                if($datas[0]->notaventacerrada_observacion != null){
                    return [
                        "id" => 0,
                        "men_cod" => 0,
                        "title" => "Nota venta cerrada. Obs: " . $datas[0]->notaventacerrada_observacion . ".",
                        "mensaje" => "",
                        "tipo_alert" => 'warning'
                    ];    
    
                }
                return [
                    "id" => 1,
                    "men_cod" => 1,
                    "title" => "",
                    "cliente_id" => $cliente->id,
                    "rut" => $cliente->rut,
                    "razonsocial" => $cliente->razonsocial,
                    "mensaje" => "",
                    "tipo_alert" => ''
                ];    
            }

        }else{
            return [
                "id" => 0,
                "men_cod" => 3,
                "title" => "Nota venta no existe. ",
                "mensaje" => "",
                "tipo_alert" => 'error'
            ];
        }


    }

    public function actualizarFileOC(Request $request){
        if ($foto = NotaVenta::setFotonotaventa($request->oc_file,$request->id,$request)){
            $request->request->add(['oc_file' => $foto]);
            $data = NotaVenta::findOrFail($request->id);
            $data->oc_file = $foto;
            if($data->save()){
                return response()->json(['mensaje' => 'ok']); 
            }
        }
    }

    public function cambiarUnidadMedida(){
        $datas = Producto::orderBy('id')->get();
        foreach ($datas as $data) {
            $producto = Producto::findOrFail($data->id);
            if ($data->categoriaprod->unidadmedida_id==3){
                $producto->diametro = $data->diamextpg;
            }else{
                if($data->diamextmm == 0){
                    $producto->diametro = $data->diamextpg;
                }else{
                    $producto->diametro = $data->diamextmm . "mm";
                }
            }
            $producto->save();
        }
        $datas = CotizacionDetalle::orderBy('id')->get();
        foreach ($datas as $data) {
            $cotizaciondetalle = CotizacionDetalle::findOrFail($data->id);
            $cotizaciondetalle->unidadmedida_id = $data->producto->categoriaprod->unidadmedidafact_id;
            $cotizaciondetalle->producto_nombre = $data->producto->nombre;
            $cotizaciondetalle->espesor = $data->producto->espesor;
            $cotizaciondetalle->largo = $data->producto->long;
            $cotizaciondetalle->diametro = $data->producto->diametro;
            $cotizaciondetalle->categoriaprod_id = $data->producto->categoriaprod_id;
            $cotizaciondetalle->claseprod_id = $data->producto->claseprod_id;
            $cotizaciondetalle->grupoprod_id = $data->producto->grupoprod_id;
            $cotizaciondetalle->color_id = $data->producto->color_id;
            $cotizaciondetalle->save();
        }
        $datas = NotaVentaDetalle::orderBy('id')->get();
        foreach ($datas as $data) {
            $notaventadetalle = NotaVentaDetalle::findOrFail($data->id);
            $notaventadetalle->unidadmedida_id = $data->producto->categoriaprod->unidadmedidafact_id;
            $notaventadetalle->producto_nombre = $data->producto->nombre;
            $notaventadetalle->espesor = $data->producto->espesor;
            $notaventadetalle->largo = $data->producto->long;
            $notaventadetalle->diametro = $data->producto->diametro;
            $notaventadetalle->categoriaprod_id = $data->producto->categoriaprod_id;
            $notaventadetalle->claseprod_id = $data->producto->claseprod_id;
            $notaventadetalle->grupoprod_id = $data->producto->grupoprod_id;
            $notaventadetalle->color_id = $data->producto->color_id;
            $notaventadetalle->save();
        }
    }

    public function llenarclienteproducto(){
        $sql = "SELECT producto.id AS producto_id,notaventa.cliente_id
                    FROM producto INNER JOIN acuerdotecnico
                    ON producto.id = acuerdotecnico.producto_id
                    INNER JOIN notaventadetalle
                    ON notaventadetalle.producto_id = producto.id
                    INNER JOIN notaventa
                    ON notaventa.id = notaventadetalle.notaventa_id
                    WHERE notaventa.cliente_id NOT IN (SELECT cliente_producto.cliente_id FROM cliente_producto WHERE cliente_producto.producto_id = producto.id)
                    AND (notaventa.aprobstatus='1' or notaventa.aprobstatus='3')
                    AND producto.tipoprod = 0
                    GROUP BY producto.id,notaventa.cliente_id;";
        $datas = DB::select($sql);
        foreach ($datas as $data) {
            $ClienteProducto = ClienteProducto::updateOrCreate(
                ['cliente_id' => $data->cliente_id,'producto_id' => $data->producto_id],
                [
                    'cliente_id' => $data->cliente_id,
                    'producto_id' => $data->producto_id
                ]
            );

        }
    }

    public function updateRF(Request $request){
        //dd($request);
        if(can('cambiar-estatus-requiere-fabricacion-nota-de-venta',false)){
            DB::beginTransaction();
            try {
                $notaventadetalle = NotaVentaDetalle::findOrFail($request->notaventadetalle_id);
                $notaventadetalle->requiere_fabricacion = $request->rf;
                //dd($notaventadetalle);
                $notaventadetalle->save();
                //throw new \Exception("Prueba de rollback"); // ← quitar después de probar
                DB::commit();
                return [
                    "id" => 1,
                    "title" => "",
                    "mensaje" => "Estatus actualizado correctamente",
                    "tipo_alert" => 'success'
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                return [
                    "id" => 0,
                    "title" => "",
                    "mensaje" => "Error: " . $e->getMessage(),
                    "tipo_alert" => 'error'
                ];
            }
        }else{
            return [
                "id" => 0,
                "title" => "",
                "mensaje" => "No tienes permisos para realizar esta acción",
                "tipo_alert" => 'error'
             ];
        }
    }
}

function consultaNVaprobadas($id){
    $aux_condid = "true";
    if($id!=""){
        $aux_condid = "notaventa.id=$id";
    }
    //Consultar registros que estan sin aprobar por vendedor null o 0 y los rechazados por el supervisor rechazado por el supervisor=4

    $sql = "SELECT notaventa.id,notaventa.fechahora,notaventa.cotizacion_id,razonsocial,aprobstatus,aprobobs,oc_id,oc_file,
                (SELECT COUNT(*) 
                FROM notaventadetalle 
                WHERE notaventadetalle.notaventa_id=notaventa.id and 
                notaventadetalle.precioxkilo < notaventadetalle.precioxkiloreal) AS contador
            FROM notaventa inner join cliente
            on notaventa.cliente_id = cliente.id
            where $aux_condid
            and isnull(notaventa.findespacho)
            and isnull(anulada)
            and (aprobstatus=1 or aprobstatus=3)
            and notaventa.id not in (SELECT notaventa_id 
                                    FROM despachosol 
                                    where isnull(despachosol.deleted_at) and despachosol.id 
                                    not in (SELECT despachosolanul.despachosol_id 
                                            from despachosolanul 
                                            where isnull(despachosolanul.deleted_at)
                                           )
                                    )
            and isnull(notaventa.deleted_at)
            order by notaventa.id desc;";
        //dd($sql);
    $datas = DB::select($sql);
    return $datas;

}