<?php

namespace App\Http\Controllers;

use App\Models\AreaProduccion;
use App\Models\CategoriaGrupoValMes;
use App\Models\CategoriaProd;
use App\Models\ClienteVendedor;
use App\Models\Comuna;
use App\Models\Dte;
use App\Models\Empresa;
use App\Models\Giro;
use App\Models\InvBodega;
use App\Models\InvMov;
use App\Models\NotaVentaDetalle;
use App\Models\Producto;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use App\Models\TipoEntrega;
use App\Models\Vendedor;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf
use Illuminate\Support\Facades\DB;

class ReportPendXprodController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('reporte-pendiente-por-producto');
        $giros = Giro::orderBy('id')->get();
        $tipoentregas = TipoEntrega::orderBy('id')->get();
        $comunas = Comuna::orderBy('id')->get();
        $fechaAct = date("d/m/Y");
        $tablashtml['comunas'] = Comuna::selectcomunas();
        $tablashtml['vendedores'] = Vendedor::vendedores();
        $tablashtml['vendedores'] = $tablashtml['vendedores']['vendedores'];
        //dd($tablashtml['vendedores']);
        foreach ($tablashtml['vendedores'] as $vendedor){
            //dd($vendedor);
        }
        $tablashtml['categoriaprod'] = CategoriaProd::categoriasxUsuario();
        /* La columna Stock no se muestra a los vendedores (ni en pantalla, ni en el
           PDF, ni en el Excel). El camino es usuario -> persona -> vendedor, con la
           FK en persona.usuario_id, y no se filtra vendedor.sta_activo: si la
           persona esta registrada como vendedor se le oculta igual, activo o no.
           Se resuelve con un count propio y no con Vendedor::vendedor_id() porque
           ese metodo, cuando el usuario no es vendedor, trae ademas el pluck de
           todos los cliente_id, que aca no se necesita. */
        $esvendedor = DB::select('SELECT COUNT(*) AS contador
                FROM vendedor INNER JOIN persona
                ON vendedor.persona_id = persona.id AND ISNULL(persona.deleted_at)
                INNER JOIN usuario
                ON persona.usuario_id = usuario.id AND ISNULL(usuario.deleted_at)
                WHERE ISNULL(vendedor.deleted_at) AND usuario.id = ?', [auth()->id()]);
        $tablashtml['ocultarstock'] = ($esvendedor[0]->contador > 0) ? 1 : 0;
        $user = Usuario::findOrFail(auth()->id());
        $tablashtml['sucurArray'] = $user->sucursales->pluck('id')->toArray(); //$clientesArray['sucurArray'];
        $tablashtml['sucursales'] = Sucursal::orderBy('id')->whereIn('sucursal.id', $tablashtml['sucurArray'])->get();
        //dd(count($tablashtml['sucursales']));
        $areaproduccions = AreaProduccion::areaproduccionxusuario();
        //dd($areaproduccions);
        //$areaproduccions = AreaProduccion::orderBy('id')->get();

        $selecmultprod = 1;
        return view('reportpendxprod.index', compact('giros','areaproduccions','tipoentregas','comunas','fechaAct','tablashtml'));

    }
    public function reportpendxprodpage(Request $request){
        return Producto::pendxprod($request);
    }

    public function exportPdf(Request $request)
    {
        $datas = Dte::reportdtefac($request);
        //dd($datas);

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());
        if(!isset($request->sucursal_id) or empty($request->sucursal_id) or ($request->sucursal_id == "")){
            $request->merge(['sucursal_nombre' => "Todos"]);
        }else{
            $sucursal = Sucursal::findOrFail($request->sucursal_id);
            $aux_sucursalNombre = $sucursal->nombre;
            $request->merge(['sucursal_nombre' => $sucursal->nombre]);
        }
        if($datas){
            
            if(env('APP_DEBUG')){
                return view('reportdtefac.listado', compact('datas','empresa','usuario','request'));
            }
            
            //return view('notaventaconsulta.listado', compact('notaventas','empresa','usuario','aux_fdesde','aux_fhasta','nomvendedor','nombreAreaproduccion','nombreGiro','nombreTipoEntrega'));
            
            //$pdf = PDF::loadView('reportinvstockvend.listado', compact('datas','empresa','usuario','request'))->setPaper('a4', 'landscape');
            $pdf = PDF::loadView('reportdtefac.listado', compact('datas','empresa','usuario','request'));
            //$pdf = PDF::loadView('reportdtefac.listado', compact('datas','empresa','usuario','request'))->setPaper('a4', 'landscape');

            return $pdf->stream("reportdtefac.pdf");
        }else{
            dd('Ningún dato disponible en esta consulta.');
        } 
    }    
}