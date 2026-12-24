<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<br>
<br>
<?php 
	use App\Models\Comuna;
	//dd($datas);
?>
<div id="page_pdf">
	<table id="factura_head">
		<tr>
			<td class="logo_factura">
				<div>
					{{-- Upgrade dompdf 3: antes max-width:1200%;width:auto. El porcentaje se resolvia contra el font-size de factura.css (9pt), dando 108 pt; dompdf 3 ya no lo hace y dibujaba el logo a 293 pt. Un ancho fijo da 108 pt en dompdf 0.8.6 (produccion) y en dompdf 3: medido. --}}
					<img src="{{asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png")}}" style="width:144px;height:auto;">
					<p>{{$datosv['empresa'][0]['nombre']}}</p>					
					<p>RUT: {{$datosv['empresa'][0]['rut']}}</p>
				</div>
			</td>
			<td class="info_empresa">
			</td>
			<td class="info_factura">
				<div class="round">
					<span class="h3">Clientes</span>
					<p>Fecha: {{date("d/m/Y h:i:s A")}}</p>
					<p>{{$datosv['bloqueado']}} </p>
					<p>Vendedor: {{$datosv['nomvendedor']}} </p>
					<p>Sucursal: {{$datosv['SucursalNombre']}} </p>
					<p>Giro: {{$datosv['nombreGiro']}} </p>
					<p>Fecha creación: {{$datosv['aux_fdesde']}} Hasta: {{$datosv['aux_fhasta']}}</p>
				</div>
			</td>
		</tr>
	</table>

	<div class="round">
		<table id="factura_detalle">
			<thead>
				<tr>
					{{-- <th class="textleft">ID</th> --}}
					<th class="textleft">RUT</th>
					<th class="textleft">Razón Social</th>
					@if ($request->bloqueado == "1")
						<th class="textleft">Observacion Bloqueo</th>
						<th class="textleft">Fecha Bloqueo</th>
					@else
						<th class="textleft">Dirección</th>
						<th class="textleft">Email</th>
						<th class="textleft">Telefono</th>
						{{-- <th class="textleft">Comuna</th> --}}
					@endif
				</tr>
			</thead>
			<tbody id="detalle_productos">
				@foreach($datas as $data)
					<tr class='btn-accion-tabla tooltipsC'>
						{{-- <td>{{$data->id}}</td> --}}
						<td>{{$data->rut}}</td>
						<td>{{$data->razonsocial}}</td>
						@if ($request->bloqueado == "1")
							<td>{{$data->clientebloqueadodesc}}</td>
							<?php 
								$aux_fechabloq = date('d-m-Y h:i:s A', strtotime($data->clientebloqueado_created_at));
							?>
							<td>{{$aux_fechabloq}}</td>
						@else
							<td>{{$data->direccion}}</td>
							<td>{{$data->email}}</td>
							<td>{{$data->telefono}}</td>
							{{-- <td>{{$data->nombrecomuna}}</td> --}}
						@endif
					</tr>
				@endforeach
			</tbody>				
		</table>
	</div>
</div>
