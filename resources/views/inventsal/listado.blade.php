<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<br>
<br>
<div id="page_pdf">
	<table id="factura_head" style="width: 100%;border-collapse: collapse;">
		<tr>
			<td class="logo_factura" style="width: 150px;">
				<div>
					{{-- Upgrade dompdf 3: antes max-width:1400%;width:auto. El porcentaje se resolvia contra el font-size de factura.css (9pt), dando 126 pt; dompdf 3 ya no lo hace y dibujaba el logo a 293 pt. Un ancho fijo da 126 pt en dompdf 0.8.6 (produccion) y en dompdf 3: medido. --}}
					<img src="{{asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png")}}" style="width:168px;height:auto;">
					<!--<p>{{$empresa[0]['nombre']}}</p>-->
					<p>RUT: {{$empresa[0]['rut']}}</p>
					<p>{{$datas->sucursal->direccion}}</p>
					<p>Teléfono: {{$datas->sucursal->telefono1}}</p>
					<!--<p>Email: {{$datas->sucursal->email}}</p>-->
				</div>
			</td>
			<td class="info_empresa" style="width: 40px;">
			</td>
			<td class="info_factura" style="width: 100px;">
				<div class="round" style="padding-bottom: 3px;">
					<span class="h3">Entrada Salida Inventario</span>
					<p>Nro: <strong> {{ str_pad($datas->id, 10, "0", STR_PAD_LEFT) }}</strong></p>
					<p>Creado: {{date('d/m/Y h:i:s A', strtotime($datas->created_at))}}</p>
					<p>Fecha Inv: {{date('d/m/Y', strtotime($datas->fechahora))}}</p>
					<p>Usuario creador: {{$datas->usuario->nombre}}</p>					
					<p>Estado: 
						@switch($datas->staaprob)
							@case(0)
								Sin aprobar
								@break
							@case(1)
								Enviado para aprobacion
								@break
							@case(2)
								Aprobado, Mov paso a Inv.
								@break
							@case(3)
								Rechazado
								@break
							@default
						@endswitch
					</p>
					@if ($datas->usuarioaprob_id)
						<p>Aprobado por: {{$datas->usuarioaprob->nombre}}</p>	
						<p>Fecha Aprob: {{date('d/m/Y h:i:s A', strtotime($datas->fechahoraaprob))}}</p>
					@endif

				</div>
			</td>
		</tr>
	</table>
	<table id="factura_cliente">
		<tr>
			<td class="info_cliente">
				<div class="round" style="padding-bottom: 3px;">
					<span class="h3" style="margin-bottom: 0px;">Datos</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<!--<tr class="headt">-->
						<tr class="headt">
							<td style="width:10%">Descripción: </td><td style="width:100%">{{$datas->desc}}</td>
						</tr>
						<tr class="headt">
							<td style="width:10%">Mes: </td>
							@if (empty($datas->annomes))
								<td style="width:50%">Mes-Año sin aprobar</td>
							@else
								<td style="width:50%">{{substr($datas->annomes,4,2) . "-" . substr($datas->annomes,0,4)}}</td>
							@endif
						</tr>
						<tr class="headt">
							<td style="width:10%">Módulo: </td><td style="width:50%">{{$datas->invmovmodulo->nombre}}</td>
						</tr>
					</table>
				</div>
			</td>

		</tr>
	</table>
	<div class="round" style="padding-bottom: 0px;">
		<table id="factura_detalle">
			<thead>
				<tr>
					<th width="30px">Cod</th>
					<th width="200px" class="textleft">Nombre Producto</th>
					<th width="100px" class="textleft">Categoria</th>
					<th width="60px" class="textleft">Bodega</th>
					{{-- <th class="textleft" width="60px">Clase<br>Sello</th>
					<th class="textleft">Diam<br>Ancho</th>
					<th class="textcenter">Largo</th>
					<th class="textcenter">TU/Esp</th> --}}
					<th class="textcenter" width="30px">UniMed</th>
					<th class="textcenter" width="30px">Cant</th>
					<th class="textcenter" width="30px">Kg</th>
				</tr>
			</thead>
			<tbody id="detalle_productos">
				<?php
					$aux_totalcant = 0;
					$aux_totalcantkg = 0;
				?>
				@foreach($datas->inventsaldets as $inventsaldet)
					<?php 
						$aux_totalcant += $inventsaldet->cant;
						$aux_totalcantkg += $inventsaldet->cantkg;
						/* $aux_ancho = $inventsaldet->invbodegaproducto->producto->diametro;
						$aux_largo = $inventsaldet->invbodegaproducto->producto->long . "Mts";
						$aux_espesor = $inventsaldet->invbodegaproducto->producto->tipounion;
						$aux_cla_sello_nombre = $inventsaldet->invbodegaproducto->producto->claseprod->cla_nombre;
						$aux_producto_nombre = $inventsaldet->invbodegaproducto->producto->nombre;
						//$aux_categoria_nombre = $inventsaldet->invbodegaproducto->producto->categoriaprod->nombre;
						$aux_atribAcuTec = "";
						$aux_staAT = false;
						if ($inventsaldet->invbodegaproducto->producto->acuerdotecnico != null){
							$AcuTec = $inventsaldet->invbodegaproducto->producto->acuerdotecnico;
							$aux_producto_nombre = nl2br($AcuTec->producto->categoriaprod->nombre . ", " . $AcuTec->at_desc);
							$aux_ancho = $AcuTec->at_ancho . " " . ($AcuTec->at_ancho ? $AcuTec->anchounidadmedida->nombre : "");
							$aux_largo = $AcuTec->at_largo . " " . ($AcuTec->at_largo ? $AcuTec->largounidadmedida->nombre : "");
							$aux_espesor = number_format($AcuTec->at_espesor, 3, ',', '.');
							$aux_cla_sello_nombre = $AcuTec->claseprod->cla_nombre;
							$aux_atribAcuTec = $AcuTec->color->nombre . " " . $AcuTec->materiaprima->nombre . " " . $AcuTec->at_impresoobs;
							$aux_staAT = true;
						} */
						$aux_producto_nombre = $inventsaldet->producto->atributosProducto($inventsaldet->producto_id)['nombre'];
					?>
					<tr class="headt" style="height:150%;">
						<td class="textcenter">{{$inventsaldet->invbodegaproducto->producto_id}}</td>
						<td class="textleft">{{$aux_producto_nombre}}
							{{-- @if ($aux_staAT)
								<br><span class="small-text">{{$aux_atribAcuTec}}</span>
							@endif --}}
						</td>
						<td class="textleft">{{$inventsaldet->invbodegaproducto->producto->categoriaprod->nombre}}</td>
						<td class="textleft">{{$inventsaldet->invbodegaproducto->invbodega->nombre}} / {{$inventsaldet->invbodegaproducto->invbodega->sucursal->abrev}}</td>
						{{-- <td class="textcenter">{{$aux_cla_sello_nombre}}</td>
						<td class="textcenter">{{$aux_ancho}}</td>
						<td class="textcenter">{{$aux_largo}}</td>
						<td class="textcenter">{{$aux_espesor}}</td> --}}
						<td class="textcenter">{{$inventsaldet->unidadmedida->nombre}}</td>
						<td class="textcenter">{{number_format($inventsaldet->cant, 0, ",", ".")}}</td>
						<td class="textcenter">{{number_format($inventsaldet->cantkg, 0, ",", ".")}}</td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
	<div class="round" style="padding-bottom: 0px;padding-top: 8px;margin-bottom: 3px;">
		<table id="factura_detalle">
			<tr>
				<td colspan="5" class="textright" width="75%"><span><strong>TOTAL</strong></span></td>
				<td class="textcenter" width="10%"><span><strong>{{number_format($aux_totalcant, 0, ",", ".")}}</strong></span></td>
				<td class="textcenter" width="10%"><span><strong>{{number_format($aux_totalcantkg, 0, ",", ".")}}</strong></span></td>
			</tr>
		</table>
	</div>
</div>
