<!--<link rel="stylesheet" href="{{asset("assets/$theme/bower_components/bootstrap/dist/css/bootstrap.min.css")}}">-->
<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<script src="{{asset("assets/$theme/bower_components/bootstrap/dist/js/bootstrap.min.js")}}"></script>

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<br>
<br>
<div id="page_pdf">
	<table id="factura_head">
		<tr>
			<td class="logo_factura">
				<div>
					{{-- Upgrade dompdf 3: antes max-width:1400%;width:auto. El porcentaje se resolvia contra el font-size de factura.css (9pt), dando 126 pt; dompdf 3 ya no lo hace y dibujaba el logo a 293 pt. Un ancho fijo da 126 pt en dompdf 0.8.6 (produccion) y en dompdf 3: medido. --}}
					<img src="{{asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png")}}" style="width:168px;height:auto;">
					<p>RUT: {{$empresa[0]['rut']}}</p>
				</div>
			</td>
			<td class="info_empresa">
			</td>
			<td class="info_factura">
				<div>
					<span class="h3">OT / {{$ot->sucursal->nombre}}</span>
					<p>Nro: <strong> {{ str_pad($ot->id, 10, "0", STR_PAD_LEFT) }}</strong>
						@if ($ot->despachosolanul)
							<small class="btn btn-danger btn-xs">Anulado</small>
						@endif
					</p>
					<p>Fecha Act: {{date('d/m/Y h:i:s A')}}</p>
					<p>Fecha Elab: {{date('d/m/Y h:i:s A', strtotime($ot->fechahora))}}</p>
					<p>Usuario: {{$ot->usuario->nombre}}</p>
				</div>
			</td>
		</tr>
	</table>
	<table id="factura_cliente">
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3">Cliente</span>
					<table class="datos_cliente">
						<tr class="headt">
							<td style="width:10%"><label>Rut:</label></td><td style="width:50%"><p id="rutform" name="rutform">{{number_format( substr ( $ot->cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $ot->cliente->rut, strlen($ot->cliente->rut) -1 , 1 )}}</p></td>
							<td style="width:10%"><label>Teléfono:</label></td><td style="width:30%"><p>{{$ot->cliente->telefono}}</p></td>
						</tr>
						<tr class="headt">
							<td style="width:10%"><label>Nombre:</label></td><td style="width:50%"><p>{{$ot->cliente->razonsocial}}</p></td>
							<td style="width:10%"><label>Dirección:</label></td><td style="width:30%"><p>{{$ot->cliente->direccion}}</p></td>
						</tr>
						<tr class="headt">
							<td style="width:10%"><label>Contacto:</label></td><td style="width:50%"><p>{{$ot->cliente->contactonombre}}</p></td>
							<td style="width:10%"><label>Comuna:</label></td><td style="width:30%"><p>{{$ot->cliente->comuna->nombre}}</p></td>
						</tr>
					</table>
				</div>
			</td>

		</tr>
	</table>
	{{-- Anchos en % (no en px) y table-layout:fixed para que la tabla respete el
	     100% del contenedor, igual que #factura_cliente. Con anchos en px la
	     suma de columnas superaba el ancho util de la hoja y la ultima columna
	     (Total Neto) se desbordaba. Los % suman exactamente 100. --}}
	<table id="factura_detalle" style="table-layout:fixed; width:100%;">
		<thead>
			<tr>
				<th style="width:8%;">Cod</th>
				<th style="width:10%;">Cant.</th>
				<th style="width:6%;" class="textcenter">UN</th>
				<th style="width:40%;" class="textleft">Descripción</th>
				<th style="width:6%;" title="Requiere Fabricación">ReqFab</th>
				<th style="width:10%;" class="textright">Total Kg</th>
				<th style="width:10%;" class="textright">P/Unit</th>
				<th style="width:10%;" class="textright">Total Neto</th>
			</tr>
		</thead>
		<tbody id="detalle_productos">
			<?php
				$totalkg = 0;
			?>
			@foreach($ot->otdets as $otdet)
				<?php
					//$aux_promPonderadoPrecioxkilo += ($ot->notaventadetalle->precioxkilo * (($ot->notaventadetalle->totalkilos * 100) / $aux_sumtotalkilos)) / 100 ;
					$totalkg += $otdet->kg;
					$atributoProd = $otdet->producto->atributosProducto($otdet->producto_id);
					$aux_producto_nombre = $atributoProd["nombre"];
				?>
				<tr class="headt" style="height:150%;">
					<td class="textcenter">{{$otdet->producto_id}}</td>
					<td class="textcenter">{{number_format($otdet->cant, 0, ",", ".")}}</td>
					<td class="textcenter">{{$otdet->unidadmedida->nombre}}</td>
					{{-- word-wrap: con table-layout:fixed una descripcion larga sin
					     espacios desbordaria la celda en vez de cortarse. --}}
					<td class="textleft" style="word-wrap:break-word; overflow-wrap:break-word;">{{$aux_producto_nombre}}
						@if ($otdet->obs)
							<br><span class="small-text">{{$otdet->obs}}</span>
						@endif
					</td>
					<td class="textcenter">{{$otdet->requiere_fabricacion == 1 ? "Sí" : "No"}}</td>
					<td class="textright">{{number_format($otdet->kg, 2, ",", ".")}}</td>
					<td class="textright">{{number_format($otdet->preciounit, 2, ",", ".")}}</td>
					<td class="textright">{{number_format($otdet->subtotal, 0, ",", ".")}}</td>
				</tr>
			@endforeach
		</tbody>
		<tfoot>
			<tr>
				<td colspan="5" class="textright"><span><strong>Total</strong></span></td>
				<td class="textright"><span><strong>{{number_format($totalkg, 2, ",", ".")}}</strong></span></td>
				<td class="textright"><span><strong>NETO</strong></span></td>
				<td class="textright"><span><strong>{{number_format($ot->neto, 0, ",", ".")}}</strong></span></td>
			</tr>
			<tr>
				{{-- Una OT libre (produccion para stock) no viene de una nota de venta,
				     asi que no hay piva que leer: ahi se usa el IVA de la empresa.
				     Sin este isset el PDF reventaba con "Trying to get property
				     'notaventa' of non-object". Las demas lineas del reporte que leen
				     otnotaventa ya estaban protegidas; esta se habia quedado fuera. --}}
				<td colspan="7" class="textright"><span><strong>IVA {{isset($ot->otnotaventa) ? $ot->otnotaventa->notaventa->piva : ($empresa[0]['iva'] ?? 0)}}%</strong></span></td>
				<td class="textright"><span><strong>{{number_format($ot->iva, 0, ",", ".")}}</strong></span></td>
			</tr>
			<tr>
				<td colspan="7" class="textright"><span><strong>TOTAL</strong></span></td>
				<td class="textright"><span><strong>{{number_format($ot->total, 0, ",", ".")}}</strong></span></td>
			</tr>
		</tfoot>
	</table>
	{{-- <div>
		<table id="factura_detalle">
			<tr class="headt">
				<td colspan="3" class="textright" width="90%"><span><strong>NETO</strong></span></td>
				<td class="textright" width="10%"><span><strong>{{number_format($neto, $datosArray["monedaLocal"] ? 0 : 3, ",", ".")}}</strong></span></td>
			</tr>
			<tr class="headt">
				<td colspan="3" class="textright" width="90%"><span><strong>IVA {{$ot->piva}}%</strong></span></td>
				<td class="textright" width="10%"><span><strong>{{number_format(($neto * $ot->piva)/100, $datosArray["monedaLocal"] ? 0 : 3, ",", ".")}}</strong></span></td>
			</tr>
			<tr class="headt">
				<td colspan="3" class="textright" width="90%"><span><strong>TOTAL</strong></span></td>
				<td class="textright" width="10%"><span><strong>{{number_format($neto * ($ot->piva+100)/100, $datosArray["monedaLocal"] ? 0 : 3, ",", ".")}}</strong></span></td>
			</tr>
		</table>
	</div> --}}
	<div>
		@if (!is_null($ot->obs))
			<p class="nota"><strong> <H2>Observaciones: {{$ot->obs}}</H2></strong></p>			
		@endif
	</div>
	<br>
	<div class="round1">
		<span class="h3">Información</span>
		<table id="factura_detalle">
			<tr>
				<td colspan="3" class="textleft" width="40%"><span><strong>Fec Estimada Desp: </strong></span></td>
				<td class="textleft" width="50%"><span>{{date('d/m/Y', strtotime($ot->fechaestdesp))}}</span></td>
			</tr>
			<tr>
				<td colspan="3" class="textleft" width="40%"><span><strong>Orden de Compra: </strong></span></td>
				<td class="textleft" width="50%"><span>{{isset($ot->otoc) ? $ot->otoc->oc_id : (isset($ot->otnotaventa) ? $ot->otnotaventa->notaventa->oc_id : "")}}</span></td>
			</tr>
			<tr>
				<td colspan="3" class="textleft" width="40%"><span><strong>No. Cotización: </strong></span></td>
				<td class="textleft" width="50%"><span>{{str_pad(isset($ot->otnotaventa) ? $ot->otnotaventa->notaventa->cotizacion_id : 0, 10, "0", STR_PAD_LEFT)}}</span></td>
			</tr>
			<tr>
				<td colspan="3" class="textleft" width="40%"><span><strong>Nota de Venta: </strong></span></td>
				<td class="textleft" width="50%"><span>{{ str_pad(isset($ot->otnotaventa) ? $ot->otnotaventa->notaventa_id : 0, 10, "0", STR_PAD_LEFT) }}</span></td>
			</tr>
		</table>
	</div>
</div>
