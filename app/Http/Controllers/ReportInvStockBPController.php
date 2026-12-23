<?php

namespace App\Http\Controllers;

use App\Models\AreaProduccion;
use App\Models\CategoriaProd;
use App\Models\Empresa;
use App\Models\InvBodega;
use App\Models\InvMov;
use App\Models\Producto;
use App\Models\Seguridad\Usuario;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf

class ReportInvStockBPController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('reporte-stock-bodegapicking');
        $users = Usuario::findOrFail(auth()->id());
        $sucurArray = $users->sucursales->pluck('id')->toArray();
        $tablashtml['sucursales'] = Sucursal::orderBy('id')
                        ->whereIn('sucursal.id', $sucurArray)
                        ->get();
        $tablashtml['invbodegas'] = InvBodega::orderBy('id')
                                    ->where("tipo","=",2)
                                    ->get();
        $tablashtml['areaproduccions'] =  AreaProduccion::areaproduccionxusuario();
        $tablashtml['categoriaprod'] = CategoriaProd::categoriasxUsuario();
        $selecmultprod = 1;
        return view('reportinvstockbp.index', compact('tablashtml','selecmultprod'));

    }
    public function reportinvstockbppage(Request $request){
        //dd($request);
        can('reporte-stock-bodegapicking');
        $datas = InvMov::stocksql($request,"producto.id");
        return datatables($datas)->toJson();
/*
        return datatables()
        ->eloquent(InvMov::stock($request,"producto.id"))
        ->toJson();*/
    }

    public function exportPdf(Request $request)
    {
        can('reporte-stock-bodegapicking');
        /* $datas = InvMov::stock($request,"producto.id");
        $datas = $datas->get(); */
        $datas = InvMov::stocksql($request,"producto.id");

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());

        $nombreAreaproduccion = "Todos";
        if($request->areaproduccion_id){
            $areaProduccion = AreaProduccion::findOrFail($request->areaproduccion_id);
            $nombreAreaproduccion=$areaProduccion->nombre;
        }
        if(!isset($request->sucursal_id) or empty($request->sucursal_id) or ($request->sucursal_id == "")){
            $request->merge(['sucursal_nombre' => "Todos"]);
        }else{
            $sucursal = Sucursal::findOrFail($request->sucursal_id);
            $aux_sucursalNombre = $sucursal->nombre;
            $request->merge(['sucursal_nombre' => $sucursal->nombre]);
        }
        if($datas){
            
            if(env('APP_DEBUG')){
                return view('reportinvstockbp.listado', compact('datas','empresa','usuario','request'));
            }
            
            //return view('notaventaconsulta.listado', compact('notaventas','empresa','usuario','aux_fdesde','aux_fhasta','nomvendedor','nombreAreaproduccion','nombreGiro','nombreTipoEntrega'));
            
            //$pdf = PDF::loadView('reportinvstockvend.listado', compact('datas','empresa','usuario','request'))->setPaper('a4', 'landscape');
            $pdf = PDF::loadView('reportinvstockbp.listado', compact('datas','empresa','usuario','request'));
            //return $pdf->download('cotizacion.pdf');
            //return $pdf->stream(str_pad($notaventa->id, 5, "0", STR_PAD_LEFT) .' - '. $notaventa->cliente->razonsocial . '.pdf');
            return $pdf->stream("ReporteStockBodegaPicking.pdf");
        }else{
            dd('Ningún dato disponible en esta consulta.');
        } 
    }

    public function totalizarindex(Request $request){
        $respuesta = array();
        //$datas = InvMov::stock($request,"producto.id")->get();
        $datas = InvMov::stocksql($request,"producto.id");
        $aux_totalstockBodProdTerm = 0;
        $aux_totalstockPiking = 0;
        $aux_totalstock = 0;
        $aux_totalkg = 0;
        foreach ($datas as $data) {
            //dd($data);
            //$aux_totalkg += $data->stockkg;
            if($data->peso <= 0){
                $aux_totalkg += $data->stockkg;
            }else{
                $aux_totalkg += $data->stock * $data->peso;
            }
            $aux_totalstockBodProdTerm += $data->stockBodProdTerm;
            $aux_totalstockPiking += $data->stockPiking;
            $aux_totalstock += $data->stock;
        }
        $respuesta['aux_totalkg'] = $aux_totalkg;
        $respuesta['totales'] = [
            'stockBodProdTerm' => $aux_totalstockBodProdTerm,
            'stockPiking' => $aux_totalstockPiking,
            'stock' => $aux_totalstock,
        ];
        return $respuesta;
    }

}
