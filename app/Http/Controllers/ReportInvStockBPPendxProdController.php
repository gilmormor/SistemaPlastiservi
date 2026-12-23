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
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Upgrade dompdf 2: la fachada se movio a Facade\Pdf

class ReportInvStockBPPendxProdController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        can('reporte-stock-+-pendiente');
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
        return view('reportinvstockbppendxprod.index', compact('tablashtml','selecmultprod'));

    }
    //Pendiente por producir de UN producto en UNA sucursal:
    //  difcantpend = stock vendible - pendiente por despachar - reservado
    //Negativo = sobreventa: hay mas comprometido que stock y hay que producir. Se
    //muestra tal cual, porque es justo lo que el vendedor necesita saber.
    //Reutiliza la misma consulta del reporte (pendientexProducto + stocksql) para que el valor coincida siempre con él.
    //Sin permiso del reporte: es informativo para vendedores (se muestra en #stockM de calcprecioprodsn).
    //Lee de la caché producto_pendientexproducir_cache (actualizada cada 5 min por el comando
    //producto:actualizar-cache-pendientexproducir vía scheduler). Antes se calculaba en vivo con
    //Producto::pendientexProducto + InvMov::stocksql, pero esas consultas tardan ~12 segundos por
    //producto (la vista vista_sumorddespxnvdetid se materializa completa sin importar el filtro),
    //lo cual hacía muy lenta la carga de productos en cotización/nota de venta.
    public function pendientePorProducirXProducto(Request $request){
        $respuesta = ['mensaje' => 'error', 'difcantpend' => null];
        if(empty($request->producto_id) or empty($request->sucursal_id)){
            return $respuesta;
        }
        $aux_cache = DB::table('producto_pendientexproducir_cache')
            ->where('producto_id', $request->producto_id)
            ->where('sucursal_id', $request->sucursal_id)
            ->first();
        if($aux_cache){
            /* A lo que trae la cache se le descuenta el stock RESERVADO para otro
               cliente u otra nota de venta (modulo Reserva de Stock).

               Se resta aqui, al LEER, y no en el comando que llena la cache: esa
               se refresca cada 5 minutos, pero una reserva se hace en cualquier
               momento y el vendedor no puede estar cinco minutos viendo
               disponible algo que ya tiene dueno. La consulta es barata: la tabla
               de reservas es chica y se filtra por producto y sucursal.

               El resultado PUEDE QUEDAR NEGATIVO, y debe quedar: un negativo le
               dice al vendedor que ese producto esta sobrevendido y que hay que
               producir. Por eso no se acota a cero. */
            /* Solo las reservas cuyo compromiso NO este ya contado en el
               pendiente por despachar. Una reserva hecha contra un item de nota
               de venta que sigue pendiente ya esta dentro de esa cifra, y
               restarla otra vez castigaria dos veces la misma necesidad.
               La regla vive en el modelo para que esta pantalla y el reporte
               Saldo por Producir no puedan quedar en desacuerdo. */
            $aux_reservado = \App\Models\StockReserva::reservadoQueResta(
                $request->producto_id, $request->sucursal_id
            );

            $respuesta['mensaje']     = 'ok';
            $respuesta['difcantpend'] = round($aux_cache->difcantpend - $aux_reservado, 2);
            /* Se devuelven por separado para poder explicarlo en pantalla si
               alguna vez hace falta ("600 - 200 reservados"). */
            $respuesta['reservado']   = $aux_reservado;
            $respuesta['sinreserva']  = (float) $aux_cache->difcantpend;
        }
        //Si aún no hay caché para este producto/sucursal (ej: producto muy nuevo), no se responde valor
        //y el frontend conserva el stock actual; se completará en el próximo ciclo del comando (máx. 5 min).
        return $respuesta;
    }

    public function reportinvstockbppendxprodpage(Request $request){
        //dd($request);
        can('reporte-stock-+-pendiente');
        $request->request->add(['groupby' => " group by notaventadetalle.producto_id "]);
        $request->request->add(['orderby' => " order by notaventadetalle.producto_id "]);
        $request->request->add(['FiltarxVendedor' => false]);
        $pendientexprods = Producto::pendientexProducto($request,2,1);
        //dd($pendientexprods);
        $datas1 = [];
        $datas = InvMov::stocksql($request,"producto.id");
        $InvStocks = [];
        foreach ($datas as $data) {
            $InvStocks[$data->producto_id] = $data;
        }

        $arrego_producto_id = [];
        foreach ($pendientexprods as &$pendientexprod) {
            $arrego_producto_id[] = $pendientexprod->producto_id;
            $pendientexprod->largo = $pendientexprod->long;
            //$producto = Producto::findOrFail($pendientexprod->producto_id);
            //$pendientexprod->producto_nombre = $pendientexprod->nombre;
            //$pendientexprod->categoria_nombre = $producto->categoriaprod->nombre;
            $pendientexprod->stock = 0;
            $pendientexprod->stockBodProdTerm = 0;
            $pendientexprod->stockPiking = 0;
            $pendientexprod->stockkg = 0;
            $pendientexprod->cantpend = $pendientexprod->cant - $pendientexprod->cantdesp;
            $pendientexprod->difcantpend = $pendientexprod->cantpend * -1;
            $pendientexprod->acuerdotecnico_id = null;
            $pendientexprod->at_ancho = null;
            $pendientexprod->at_largo = null;
            $pendientexprod->at_espesor = null;

            if(isset($InvStocks[$pendientexprod->producto_id])){
                $pendientexprod->stock = $InvStocks[$pendientexprod->producto_id]->stock;
                $pendientexprod->stockPiking = $InvStocks[$pendientexprod->producto_id]->stockPiking;
                $pendientexprod->difcantpend = $pendientexprod->stock - $pendientexprod->cantpend;
            }
            $datas1[$pendientexprod->producto_id] = $pendientexprod;

            //$arrego_pendientexprod[$pendientexprod->producto_id] = $pendientexprod;
        }
        foreach ($InvStocks as &$InvStock) {
            if(!isset($datas1[$InvStock->producto_id])){
                $InvStock->difcantpend = $InvStock->stock;
                $datas1[$InvStock->producto_id] = $InvStock;
            }
        }

        //dd($arrego_pendientexprod);
        $producto_id = implode(",", $arrego_producto_id);
        //$request->request->add(['producto_id' => $producto_id]);
        //dd($producto_id);
        //dd($arrego_pendientexprod);

        //$request->request->add(['MostrarStockCero' => true]);
        //dd($InvStock);

        //dd($arrego_pendientexprod);
        /* foreach ($datas as &$data) {
            if(isset($arrego_pendientexprod[$data->producto_id])){ //SIE EL ELEMENTO EXISTE EL ARREGLO ENTRA.
                $data->cantpend = $arrego_pendientexprod[$data->producto_id]->cant - $arrego_pendientexprod[$data->producto_id]->cantdesp;
                $data->difcantpend = $data->stock - $data->cantpend; //DIFERENCIA ENTRE STOCK Y CANTPEND=CANTIDAD PENDIENTE    
            }else{
                $data->difcantpend = $data->stock;
            }
            if($data->difcantpend != 0){
                $datas1[] = $data;
            }
        } */
        //dd($datas1);
        return datatables($datas1)->toJson();
    }

    public function exportPdf(Request $request)
    {
        can('reporte-stock-+-pendiente');
        //dd($request->aux_orden);
        $request->request->add(['groupby' => " group by notaventadetalle.producto_id "]);
        $request->request->add(['orderby' => " order by notaventadetalle.producto_id "]);
        $request->request->add(['FiltarxVendedor' => false]);
        $pendientexprods = Producto::pendientexProducto($request,2,1);
        //dd($pendientexprods);
        $datas1 = [];
        $datas = InvMov::stocksql($request,"producto.id");
        $InvStocks = [];
        foreach ($datas as $data) {
            $InvStocks[$data->producto_id] = $data;
        }

        $arrego_producto_id = [];
        foreach ($pendientexprods as &$pendientexprod) {
            $arrego_producto_id[] = $pendientexprod->producto_id;
            $pendientexprod->largo = $pendientexprod->long;
            //$producto = Producto::findOrFail($pendientexprod->producto_id);
            //$pendientexprod->producto_nombre = $pendientexprod->nombre;
            //$pendientexprod->categoria_nombre = $producto->categoriaprod->nombre;
            $pendientexprod->stock = 0;
            $pendientexprod->stockBodProdTerm = 0;
            $pendientexprod->stockPiking = 0;
            $pendientexprod->stockkg = 0;
            $pendientexprod->cantpend = $pendientexprod->cant - $pendientexprod->cantdesp;
            $pendientexprod->difcantpend = $pendientexprod->cantpend * -1;
            $pendientexprod->acuerdotecnico_id = null;
            $pendientexprod->at_ancho = null;
            $pendientexprod->at_largo = null;
            $pendientexprod->at_espesor = null;

            if(isset($InvStocks[$pendientexprod->producto_id])){
                $pendientexprod->stock = $InvStocks[$pendientexprod->producto_id]->stock;
                $pendientexprod->stockPiking = $InvStocks[$pendientexprod->producto_id]->stockPiking;
                $pendientexprod->difcantpend = $pendientexprod->stock - $pendientexprod->cantpend;
            }
            $datas1[$pendientexprod->producto_id] = $pendientexprod;

            //$arrego_pendientexprod[$pendientexprod->producto_id] = $pendientexprod;
        }
        foreach ($InvStocks as &$InvStock) {
            if(!isset($datas1[$InvStock->producto_id])){
                $InvStock->difcantpend = $InvStock->stock;
                $datas1[$InvStock->producto_id] = $InvStock;
            }
        }

        $empresa = Empresa::orderBy('id')->get();
        $usuario = Usuario::findOrFail(auth()->id());

        $nombreAreaproduccion = "Todos";
        if($request->areaproduccion_id){
            $areaProduccion = AreaProduccion::findOrFail($request->areaproduccion_id);
            $nombreAreaproduccion=$areaProduccion->nombre;
        }
        $datas = $datas1;
        if($datas){
            //usort($datas, 'compararProductoId');
            $arrayOrden = explode(',', $request->aux_orden);    
            usort($datas, ordenarArrayxCampo($arrayOrden[0], $arrayOrden[1]));
            $sucursal = Sucursal::findOrFail($request->sucursal_id);
            $request->request->add(['sucursal_nombre' => $sucursal->nombre]);
            if(env('APP_DEBUG')){
                return view('reportinvstockbppendxprod.listado', compact('datas','empresa','usuario','request'));
            }
            
            //return view('notaventaconsulta.listado', compact('notaventas','empresa','usuario','aux_fdesde','aux_fhasta','nomvendedor','nombreAreaproduccion','nombreGiro','nombreTipoEntrega'));
            
            //$pdf = PDF::loadView('reportinvstockvend.listado', compact('datas','empresa','usuario','request'))->setPaper('a4', 'landscape');
            $pdf = PDF::loadView('reportinvstockbppendxprod.listado', compact('datas','empresa','usuario','request'));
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
        $aux_totalkg = 0;
        foreach ($datas as $data) {
            //$aux_totalkg += $data->stockkg;
            $aux_totalkg += $data->stock * $data->peso;
        }
        $respuesta['aux_totalkg'] = $aux_totalkg;
        return $respuesta;
    }
}