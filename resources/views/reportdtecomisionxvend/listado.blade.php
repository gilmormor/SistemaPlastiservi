<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<br>
<br>
<?php 
	use App\Models\Producto;
	use App\Models\Vendedor;
?>
<div id="page_pdf">
	<?php
		$aux_vendedor_id = "";
		$count = 0;
	?>

	@foreach($datas as $data)
		@if ($data->vendedor_id != $aux_vendedor_id)
			@if ($count > 0)
						<tfoot id="detalle_totales">
							<tr class="headt">
								<th colspan="6" style='text-align:right'>TOTAL</th>
								<th class="textright">{{number_format($aux_totalmontoitem, 0, ",", ".")}}</th>
								<th class="textright"></th>
								<th class="textright">{{number_format($aux_totalcomision, 0, ",", ".")}}&nbsp;&nbsp;</th>
							</tr>
						</tfoot>
					</table>
				</div>
				<br>
			@endif
			<?php
				$aux_totalmontoitem = 0;
				$aux_totalcomision = 0;
				$vendedor = Vendedor::findOrFail($data->vendedor_id);
			?>
			@if ($count > 0)
				<div style="page-break-before: always;">
				</div>
			@endif
		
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
							<span class="h3">Comisión Ventas</span>
							<p>Fecha: {{date("d/m/Y h:i:s A")}}</p>
							<p>Sucursal: {{$request->sucursal_nombre}}</p>
							<p>Desde: {{$request->fechad}} Hasta: {{$request->fechah}}</p>
						</div>
					</td>
				</tr>
			</table>
		
			<div class="round">
				<table id="reporte_detalle">
				<thead>
					<tr>
						<!--<th colspan="2" style='text-align:left'>Rut: {{number_format( substr ( $data->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $data->rut, strlen($data->rut) -1 , 1 )}}</th> -->
						<th colspan="1" style='text-align:left'>ID: {{$data->vendedor_id}}</th>
						<th colspan="7" style='text-align:left'>Nombre: {{$vendedor->persona->nombre . " " . $vendedor->persona->apellido}}</th>
					</tr>
					<tr>
						<th style='text-align:center;width: 40px !important'>Doc</th>
						<th style='text-align:center;width: 30px !important'>Tipo</th>
						<th style='width: 60px !important'>Fecha</th>
						<th style='width: 60px !important'>RUT</th>
						<th style='text-align:left;width: 200px !important'>Razon Social</th>
						<th style='text-align:left;width: 150px !important'>Producto</th>
						<th style='text-align:right;width: 70px !important'>Monto</th>
						<th style='text-align:right;width: 40px !important'>%</th>
						<th style='text-align:right;width: 70px !important'>Comisión&nbsp;&nbsp;</th>
					</tr>
				</thead>
		@endif
				<tbody id="detalle_productos">
					<tr class='btn-accion-tabla tooltipsC'>
						<td style='text-align:center'>{{$data->nrodocto}}</td>
						<td style='text-align:center'>{{$data->foliocontrol_doc}}</td>
						<td style='text-align:center'>{{date('d/m/Y', strtotime($data->fechahora))}}</td>
						<td style='text-align:center'>{{$data->rut}}</td>
						<td style='text-align:left;font-size: 10px;'>{{substr($data->razonsocial, 0, 28)}}</td>
						<td style='text-align:left;font-size: 10px;'>{{$data->nmbitem}}</td>
						<td style='text-align:right'>{{number_format($data->montoitem, 0, ",", ".")}}</td>
						<td style='text-align:right'>{{number_format($data->porc_comision, 2, ",", ".")}}</td>
						<td style='text-align:right'>{{number_format(round($data->comision, 0), 0, ",", ".")}}&nbsp;&nbsp;</td>
					</tr>
					<?php 
						$aux_vendedor_id = $datas[0]->vendedor_id;
					?>
			
				</tbody>
				<?php
					$aux_totalmontoitem += round($data->montoitem, 0);
					$aux_totalcomision += $data->comision;
					$aux_vendedor_id = $data->vendedor_id;
					$count++;
				?>
	@endforeach
			<tfoot id="detalle_totales">
				<tr class="headt">
					<th colspan="6" style='text-align:right'>TOTAL</th>
					<th class="textright">{{number_format($aux_totalmontoitem, 0, ",", ".")}}</th>
					<th class="textright"></th>
					<th class="textright">{{number_format($aux_totalcomision, 0, ",", ".")}}&nbsp;&nbsp;</th>
				</tr>
			</tfoot>
		</table>
	</div>
</div>
