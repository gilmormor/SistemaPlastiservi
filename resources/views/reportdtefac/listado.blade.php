<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">
<?php 
	use App\Models\dtedte;
	//dd($datas);
?>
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
					<span class="h3">Facturas</span>
					<p>Fecha: {{date("d/m/Y h:i:s A")}}</p>
					<p>Sucursal: {{$request->sucursal_nombre}}</p>
					<p>Estatus: {{$request->aprobstatusdesc}}</p>
					<p>Desde: {{$request->fechad}} Hasta: {{$request->fechah}}</p>
					<p>Tipo Fact: {{$request->tipofactTitulo}}</p>
				</div>
			</td>
		</tr>
	</table>

	<div class="round">
		<table id="factura_detalle" style="table-layout:fixed;width: 100%;">
				<thead>
					<tr>
						<th style='text-align:center;width: 5% !important;'>DTE</th>
						<th style='text-align:center;width: 6% !important;'>Fecha Emisión</th>
						<th style='text-align:center;width: 7% !important;'>RUT</th>
						<th style='text-align:left;width: 25% !important;'>Razón Social</th>
						<th style='text-align:right;width: 7% !important;'>Monto</th>
						<th style='text-align:center;width: 6% !important;'>OC</th>
					</tr>
				</thead>
				<tbody id="detalle_productos">
					<?php 
						$aux_mnttotal = 0;
					?>
					@foreach($datas as $data)
						<tr class='btn-accion-tabla tooltipsC'>
							<td style='text-align:center;width: 5% !important;'>{{$data->nrodocto}}</td>
							<td style='text-align:center;width: 6% !important;'>{{date("d/m/Y", strtotime($data->fechahora))}}</td>
							<td style='text-align:center;width: 7% !important;'>{{$data->rut}}</td>
							<td style='text-align:left;width: 25% !important;'>{{$data->razonsocial}}</td>
							<td style='text-align:right;width: 7% !important;'>{{number_format($data->mnttotal, 0, ",", ".")}}&nbsp;&nbsp;</td>
							<td style='text-align:center;width: 6% !important;'>{{$data->oc_id}}</td>
						</tr>
						<?php 
							$aux_mnttotal += $data->mnttotal;
						?>
					@endforeach
				</tbody>
				<tfoot id="detalle_totales">
					<tr>
						<th colspan='4' style='text-align:right'>TOTAL:&nbsp;&nbsp;&nbsp;&nbsp;</th>
						<th style='text-align:right'>{{number_format($aux_mnttotal, 0, ",", ".")}}&nbsp;&nbsp;</th>
					</tr>
				</tfoot>
		</table>
	</div>
</div>