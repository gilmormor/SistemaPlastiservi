<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<br>
<br>
<div id="page_pdf">
	<table id="factura_head">
		<tr>
			<td class="logo_factura">
				<div>
					{{-- Upgrade dompdf 3: antes max-width:1200%;width:auto. El porcentaje se resolvia contra el font-size de factura.css (9pt), dando 108 pt; dompdf 3 ya no lo hace y dibujaba el logo a 293 pt. Un ancho fijo da 108 pt en dompdf 0.8.6 (produccion) y en dompdf 3: medido. --}}
					<img src="{{asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png")}}" style="width:144px;height:auto;">
					<p>{{$empresa[0]['nombre']}}</p>					
					<p>RUT: {{$empresa[0]['rut']}}</p>
				</div>
			</td>
			<td class="info_empresa">
			</td>
			<td class="info_factura">
				<div class="round">
					<span class="h3">Movimiento Inventario</span>
					<p>Fecha: {{date("d/m/Y h:i:s A")}}</p>
					<p>Mes Stock: {{$request->annomes}}</p>
				</div>
			</td>
		</tr>
	</table>

	<div class="round">
		<table id="factura_detalle">
			<thead>
				<tr>
					<th style='text-align:left;white-space:nowrap'>Id</th>
					<th style='text-align:left;white-space:nowrap'>IdDet</th>
					<th style='text-align:left;white-space:nowrap'>Fecha</th>
					<th style='text-align:left'>Descripcion</th>
					<th style='text-align:center;white-space:nowrap'>CodProd</th>
					<th style='text-align:left'>Producto</th>
					<th style='text-align:left'>Modulo</th>
					{{-- Nota de venta a la que pertenece el movimiento, o Stock --}}
					<th style='text-align:left;white-space:nowrap'>Destino</th>
					<th style='text-align:left'>Bodega</th>
					<th style='text-align:right;white-space:nowrap'>Cant</th>
					{{-- Unidad de medida del detalle del movimiento --}}
					<th style='text-align:left;white-space:nowrap'>UM</th>
				</tr>
			</thead>
			<tbody id="detalle_productos">
				<?php 
					$aux_total = 0;
				?>
				@foreach($datas as $data)
					<tr class='btn-accion-tabla tooltipsC'>
						<td style='text-align:left;white-space:nowrap'>{{$data->id}}</td>
						<td style='text-align:left;white-space:nowrap'>{{$data->invmovdet_id}}</td>
						<td style='text-align:left;white-space:nowrap'>{{date('d/m/Y', strtotime($data->fechahora))}}</td>
						<td>{{$data->desc}}</td>
						<td style='text-align:center;white-space:nowrap'>{{$data->producto_id}}</td>
						<td style='text-align:left'>{{$data->producto_nombre}}</td>
						<td style='text-align:left'>{{$data->invmovmodulo_nombre}}</td>
						<td style='text-align:left;white-space:nowrap'>{{$data->destino_txt ?? 'Stock'}}</td>
						<td style='text-align:left'>{{$data->invbodega_nombre}}</td>
						<td style='text-align:right;white-space:nowrap'>{{$data->cant}}&nbsp;&nbsp;</td>
						<td style='text-align:left;white-space:nowrap'>{{$data->unidadmedida_nombre}}</td>
					</tr>
					<?php 
						$aux_total += $data->cant;
					?>

				@endforeach
			</tbody>
			<tfoot id="detalle_totales">
				<tr>
					{{-- 9 y no 8: la columna Destino se agrego antes de Cant --}}
					<th colspan='9' style='text-align:right'>TOTAL</th>
					<th style='text-align:right'>{{number_format($aux_total, 0, ",", ".")}}&nbsp;&nbsp;</th>
					{{-- celda vacia que empareja el pie con la nueva columna UM --}}
					<th></th>
				</tr>
			</tfoot>
		</table>
	</div>
</div>