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
					<span class="h3">Stock Productos</span>
					<p>Fecha: {{date("d-m-Y h:i:s A")}}</p>
					<p>Sucursal: {{$request->sucursal_nombre}}</p>
					<p>Mes Stock: {{$request->mesanno}}</p>
				</div>
			</td>
		</tr>
	</table>

	<div class="round">
		<table id="factura_detalle">
				<thead>
					<tr>
					<th style='text-align:center' class='width10'>Cod</th>
					<th style='text-align:left' class='width90'>Producto</th>
					<th style='text-align:left' class='width90'>Categoria</th>
					<th style='text-align:center' class='width40'>Clase<br>Sello</th>
					<th style='text-align:center' class='width30'>Diam<br>Ancho</th>
					<th style='text-align:center' class='width10'>L</th>
					<th style='text-align:center' class='width30'>Peso<br>Esp</th>
					<th style='text-align:center' class='width10'>TU</th>
					<th style='text-align:left' class='width60'>Bodega</th>
					<th style='text-align:center' class='width40'>Ini</th>
					<th style='text-align:center' class='width40'>Ent</th>
					<th style='text-align:center' class='width40'>Sal</th>
					<th style='text-align:center' class='width40'>Stock</th>
					<th style='text-align:center' class='width50'>Kg</th>
					{{-- Mismas columnas que en pantalla: Comprometido = stock que ya tiene
					     dueño (fabricado o asignado a un ítem de NV); Libre = lo que queda. --}}
					<th style='text-align:center' class='width40'>Comp</th>
					<th style='text-align:center' class='width40'>Libre</th>
					</tr>
				</thead>
				<tbody id="detalle_productos">
					<?php 
						$aux_totalstock = 0;
						$aux_totalstockkg = 0;
						$aux_totalcomp = 0;
						$aux_totallibre = 0;
					?>
					@foreach($datas as $data)
						<tr class='btn-accion-tabla tooltipsC'>
							<td style='text-align:center'>{{$data->producto_id}}</td>
							<td>{{$data->producto_nombre}}</td>
							<td>{{$data->categoria_nombre}}</td>
							<td style='text-align:center'>{{$data->cla_nombre}}</td>
							@if ($data->acuerdotecnico_id)
								<td style='text-align:center'>{{number_format($data->diametro, 0, ",", ".")}}</td>
								<td style='text-align:center'>{{number_format($data->largo, 0, ",", ".")}}</td>
								<td style='text-align:center'>{{number_format($data->peso, 3, ",", ".")}}</td>
							@else
								<td style='text-align:center'>{{$data->diametro}}</td>
								<td style='text-align:center'>{{$data->largo}}</td>
								<td style='text-align:center'>{{number_format($data->peso, 3, ",", ".")}}</td>
							@endif
							<td style='text-align:center'>{{$data->tipounion}}</td>
							<td>{{$data->invbodega_nombre}}</td>
							<td style='text-align:center'>{{$data->stockini}}</td>
							<td style='text-align:center'>{{$data->mov_in}}</td>
							<td style='text-align:center'>{{$data->mov_out}}</td>
							<td style='text-align:right'>{{$data->stock}}</td>
							<td style='text-align:right'>{{number_format($data->stock * $data->peso, 2, ",", ".")}}</td>
							<td style='text-align:right'>{{number_format($data->comprometido ?? 0, 0, ",", ".")}}</td>
							<td style='text-align:right'>{{number_format($data->libre ?? $data->stock, 0, ",", ".")}}</td>
						</tr>
						<?php 
							$aux_totalstock += $data->stock;
							$aux_totalstockkg += $data->stock * $data->peso;
							$aux_totalcomp += $data->comprometido ?? 0;
							$aux_totallibre += $data->libre ?? $data->stock;
						?>
					@endforeach
				</tbody>
				<tfoot id="detalle_totales">
					<tr class="headt">
						<th colspan="12" style='text-align:right'>TOTAL</th>
						<th class="textright">{{number_format($aux_totalstock, 0, ",", ".")}}</th>
						<th class="textright">{{number_format($aux_totalstockkg, 2, ",", ".")}}</th>
						<th class="textright">{{number_format($aux_totalcomp, 0, ",", ".")}}</th>
						<th class="textright">{{number_format($aux_totallibre, 0, ",", ".")}}</th>
					</tr>
				</tfoot>
		</table>
	</div>
</div>