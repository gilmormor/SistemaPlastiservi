<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Op;
use App\Models\Seguridad\Usuario;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade as PDF;

class OpController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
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
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function exportPdf($id)
    {
        if(can('ver-pdf-ot',false)){
            $op = Op::findOrFail($id);

            /* Un permiso no abre TODAS las OP: el PDF lleva cliente, razon
               social, producto y kilos, y se pedia solo por el id de la URL.
               La pantalla de seguimiento ya acota por sucursal, pero su boton
               de PDF salia por esta ruta sin volver a comprobarlo, asi que
               bastaba cambiar el numero para sacar el PDF de otra sucursal.
               La sucursal de una OP cuelga de su OT: op -> otdet -> ot. */
            $aux_sucursales = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
            $aux_sucOp = optional(optional($op->otdet)->ot)->sucursal_id;

            /* Sin OT no se puede decir de quien es la OP, y tampoco se puede
               armar el PDF: la vista op.reporte desreferencia
               $op->otdet->ot->cliente y antes de esta guarda reventaba con un
               500. Se distingue del caso de sucursal ajena porque la relacion
               ot() de OtDet excluye las OT anuladas (whereDoesntHave('otanul'))
               y ambos modelos borran en logico: a un usuario legitimo de la
               sucursal correcta le saldria "no pertenece a sus sucursales",
               que es mentira y lo manda a buscar donde no es. */
            if ($aux_sucOp === null) {
                $pdf = PDF::loadView('generales.pdfmensajesinacceso');
                return $pdf->stream("mensajesinacceso.pdf");
            }

            if (!in_array((int) $aux_sucOp, array_map('intval', $aux_sucursales), true)) {
                $pdf = PDF::loadView('generales.pdfmensajesinsucursal');
                return $pdf->stream("mensajesinsucursal.pdf");
            }

            //dd($op);
            $opdets = $op->opdets()->get();
            //dd($opdets);
            $empresa = Empresa::orderBy('id')->get();
            $aux_rut = $op->otdet->ot->cliente->rut;
            $rut = number_format( substr ( $aux_rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $aux_rut, strlen($aux_rut) -1 , 1 );
            //dd($empresa[0]['iva']);
            $pdf = PDF::loadView('op.reporte', compact('op','opdets','empresa'));
            //return $pdf->download('cotizacion.pdf');
            return $pdf->stream(str_pad($op->id, 5, "0", STR_PAD_LEFT) .' - '. $op->otdet->ot->cliente->razonsocial . '.pdf');
        }else{
            //return false;            
            $pdf = PDF::loadView('generales.pdfmensajesinacceso');
            return $pdf->stream("mensajesinacceso.pdf");
        }
    }
}
