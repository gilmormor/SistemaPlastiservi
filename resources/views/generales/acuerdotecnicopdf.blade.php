<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<script src="{{asset("assets/$theme/bower_components/bootstrap/dist/js/bootstrap.min.js")}}"></script>

<!--<img class="anulada" src="img/anulado.png" alt="Anulada">-->
<?php 
	//$at = $producto->acuerdotecnico;
	//dd($acuerdotecnico->producto);
?>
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
					<span class="h3">Acuerdo Tecnico {{$aux_tituloreporte}}</span>
					<p><strong>Categoria: </strong>{{$categoria_nombre}}</p>
					@if ($acuerdotecnico->producto)
						<p><strong>Cod Prod: </strong>{{$acuerdotecnico->producto->id}}</p>	
					@else
						<p><strong>Cod Prod: </strong>Sin Asignar</p>
					@endif
					<p><strong>Cod AT: </strong>{{$acuerdotecnico->id}}</p>
					<p><strong>Fecha: </strong>{{date('d/m/Y h:i:s A')}}</p>
				</div>
			</td>
		</tr>
	</table>
	@if (isset($cliente->telefono))
		<table id="factura_cliente">
			<tr>
				<td class="info_cliente">
					<div>
						<span class="h3" style="margin-bottom: 0px;">Cliente</span>
						<table class="datos_cliente" style="padding-top: 0px;">
							<tr class="headtarial">
								<td style="width:10% !important;"><strong>Rut:</strong> </td><td style="width:50%">{{number_format( substr ( $cliente->rut, 0 , -1 ) , 0, "", ".") . '-' . substr ( $cliente->rut, strlen($cliente->rut) -1 , 1 )}}</td>
								<td style="width:10% !important;"><strong>Teléfono:</strong> </td><td style="width:30%">{{$cliente->telefono}}</td>
							</tr>
							<tr class="headtarial">
								<td style="width:10% !important;"><strong>Nombre:</strong> </td><td style="width:50%">{{$cliente->razonsocial}}</td>
								<td style="width:10% !important;"><strong>Dirección:</strong> </td><td style="width:30%">{{$cliente->direccion}}</td>
							</tr>
							<tr class="headtarial">
								<td style="width:10% !important;"><strong>Contacto:</strong> </td><td style="width:50%">{{$cliente->contactonombre}}</td>
								<td style="width:10% !important;"><strong>Comuna:</strong> </td><td style="width:30%">{{$cliente->comuna->nombre}}</td>
							</tr>
						</table>
					</div>
				</td>
			</tr>
		</table>	
	@endif
	<table id="factura_cliente">
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Descripción</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 40% !important;"><strong>Fecha Creacion: </strong>{{date('d/m/Y h:i:s A', strtotime($acuerdotecnico->created_at))}}</td>
						</tr>
						<tr class="headtarial">
							<td style="width: 16% !important;"><strong>Producto: </strong>
								@if ($acuerdotecnico->cotizaciondetalle)
									{{$acuerdotecnico->cotizaciondetalle->producto->categoriaprod->nombre}}
								@else
									{{$acuerdotecnico->producto->categoriaprod->nombre}}
								@endif
							</td>
							{{-- @if ($acuerdotecnico->cotizaciondetalle)
								<td style="width: 25% !important;"><p>{{$acuerdotecnico->cotizaciondetalle->producto->categoriaprod->nombre}}</p></td>
							@else
								<td style="width: 25% !important;"><p>{{$acuerdotecnico->producto->categoriaprod->nombre}}</p></td>
							@endif --}}
							<td style="width: 70% !important;"><strong>Descripción: </strong> {{$acuerdotecnico->at_desc}}</td>
							<td style="width: 25% !important;"><strong>Unid Medida: </strong>{{$acuerdotecnico->unidadmedida->nombre}}</td>
						</tr>
						<tr class="headtarial">
							<td style="width: 20% !important;"><strong>Ent. Muestra: </strong>{{$acuerdotecnico->at_entmuestra == '1' ? 'Si' : 'No' }}</td>
							<td style="width: 30% !important;"><strong>Tipo Sello: </strong>{{$acuerdotecnico->claseprod->cla_nombre . ($acuerdotecnico->at_tiposelloobs ? ", " . $acuerdotecnico->at_tiposelloobs : "")}}</td>
							@if ($acuerdotecnico->at_formatofilm > 0)
								<td style="width: 16% !important;"><strong>Formato: </strong>{{number_format($acuerdotecnico->at_formatofilm, 2, ',', '.')}} Kg.</td>
							@endif
						</tr>
						<tr class="headtarial">
							<td colspan="3" style="width: 50% !important;"><strong>Nombre completo: </strong>{{$acuerdotecnico->producto ? $acuerdotecnico->producto->atributosProducto($acuerdotecnico->producto_id)["nombre"] : $acuerdotecnico->at_desc . " (At Temporal)"}}</td>
						</tr>
					</table>
				</div>
			</td>

		</tr>
		@foreach ($tablas['cvalats'] as $cvalat)
			<?php
				$aux_contador = 0;
				foreach ($acuerdotecnico->acuerdotecnicocvalatdets as $atvalatdet){
					if ($atvalatdet->cvalatdet->cvalat_id == $cvalat->id){
						$aux_contador++;
					}
				}
			?>
			@if ($aux_contador > 0)
				<tr>
					<td class="info_cliente">
						<div>
							<span class="h3" style="margin-bottom: 0px;">{{$cvalat->nombre}}</span>
							<div class="datos_cliente" style="margin-bottom: 10px;">
								@foreach ($acuerdotecnico->acuerdotecnicocvalatdets as $atvalatdet)
									@if ($atvalatdet->cvalatdet->cvalat_id == $cvalat->id)
										<span style="margin-right: 30px;">
											<strong>{{$atvalatdet->cvalatdet->nombre}}:</strong> {{$atvalatdet->valor == 1 ? "Si" : "No"}}
										</span>									
									@endif
								@endforeach
							</div>
						</div>
					</td>
				</tr>				
			@endif
		@endforeach

		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Caracteristicas Extrusión</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 16% !important;"><strong>Materia Prima:</strong></td>
							<td style="width: 20% !important;"><p>{{$acuerdotecnico->materiaprima->nombre}}</td>
							<td style="width: 6% !important;"><strong>Color:</strong> {{$acuerdotecnico->color->nombre}}</td>
							<td style="width: 6% !important;"><strong>Pigmento:</strong> {{$acuerdotecnico->at_pigmentacion}}</td>
							<td style="width: 4% !important;"><strong>Nro Pantone:</strong> {{$acuerdotecnico->at_npantone}}</td>
						</tr>
						<tr class="headtarial">
							<td><strong>Translucidez: </strong></td>
							<td>
								<p>
								@if ($acuerdotecnico->at_translucidez == '1')
									No translucido
								@endif
								@if ($acuerdotecnico->at_translucidez == '2')
									Opaco semi translucido
								@endif
								@if ($acuerdotecnico->at_translucidez == '3')
									Alta Transparencia
								@endif
								</p>
							</td>
							<td><strong>Observación:</strong></td>
							<td><p>{{$acuerdotecnico->at_materiaprimaobs}}</p></td>
							<td><strong>Uso Previsto:</strong> {{$acuerdotecnico->at_usoprevisto}}</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Aditivos</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 15% !important;"><strong>UV: </strong> {{$acuerdotecnico->at_uv == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 35% !important;"><strong>Obs: </strong>{{$acuerdotecnico->at_uvobs}}</td>

							<td style="width: 15% !important;"><strong>Antiblock: </strong>{{$acuerdotecnico->at_antiblock == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 35% !important;"><strong>Obs:</strong>{{$acuerdotecnico->at_antiblockobs}}</td>
						</tr>
						<tr class="headtarial">
							<td style="width: 15% !important;"><strong>Antideslizante: </strong>{{$acuerdotecnico->at_antideslizante == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 35% !important;"><strong>Obs: </strong>{{$acuerdotecnico->at_antideslizanteobs}}</td>

							<td style="width: 15% !important;"><strong>Aditivo Otro:</strong> {{$acuerdotecnico->at_aditivootro == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 35% !important;"><strong>Obs: </strong>{{$acuerdotecnico->at_aditivootroobs}}</td>
						</tr>
						<tr class="headtarial">
							<td style="width: 15% !important;"><strong>Antiestatico: </strong>{{$acuerdotecnico->at_antiestatico == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 35% !important;"><strong>Obs: </strong>{{$acuerdotecnico->at_antiestaticoobs}}</td>

							<td style="width: 15% !important;"></td>
							<td style="width: 35% !important;"></td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Dimensiones</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 5% !important;"><strong>Dimensiones</strong></td>
							<td style="width: 5% !important;text-align:center;"><strong>Medida</strong></td>
							<td style="width: 5% !important;"><strong>Desv</strong></td>
							<td style="width: 5% !important;"><strong>Dimensiones</strong></td>
							<td style="width: 5% !important;text-align:center;"><strong>Medida</strong></td>
							<td style="width: 5% !important;"><strong>Desv</strong></td>
						</tr>
						<tr class="headtarial">
							<td style="width: 5% !important;"><strong>Ancho</strong></td>
							<td style="width: 5% !important;text-align:center;">{{$acuerdotecnico->at_ancho}} {{$acuerdotecnico->at_ancho ? $acuerdotecnico->anchounidadmedida->nombre : ""}}</td>
							<td style="width: 5% !important;"><p>{{$acuerdotecnico->at_anchodesv}}</p></td>
							<td style="width: 5% !important;"><strong>Fuelle</strong></td>
							<td style="width: 5% !important;text-align:center;">{{$acuerdotecnico->at_fuelle}}  {{$acuerdotecnico->at_fuelle ? $acuerdotecnico->fuelleunidadmedida->nombre : ""}}</td>
							<td style="width: 5% !important;"><p>{{$acuerdotecnico->at_fuelledesv}}</p></td>

						</tr>
						<tr class="headtarial">
							<td style="width: 5% !important;"><strong>Largo</strong></td>
							<td style="width: 5% !important;text-align:center;">{{$acuerdotecnico->at_largo}} {{$acuerdotecnico->at_largo ? $acuerdotecnico->largounidadmedida->nombre : ""}}</td>
							<td style="width: 5% !important;"><p>{{$acuerdotecnico->at_largodesv}}</p></td>
							<td style="width: 5% !important;"><strong>Espesor</strong></td>
							<td style="width: 5% !important;text-align:center;">{{number_format($acuerdotecnico->at_espesor, 3, ',', '.')}} {{$acuerdotecnico->at_espesor ? $acuerdotecnico->espesorunidadmedida->nombre : ""}}</td>
							<td style="width: 5% !important;"><p>{{$acuerdotecnico->at_espesordesv}}</p></td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Impresión</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 15% !important;"><strong>Impreso:</strong> {{$acuerdotecnico->at_impreso == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 50% !important;"><strong>Observación:</strong> {{$acuerdotecnico->at_impresoobs}}</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Forma de Embalaje</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						@if ($acuerdotecnico->at_embalajeplastservi == 1)
							<tr class="headtarial">
								<td style="width: 50% !important;"><strong>Embalaje Plastiservi</td>
							</tr>
						@else
							<tr class="headtarial">
								<td style="width: 50% !important;"><strong>Unid x empaque:</strong> {{$acuerdotecnico->at_feunidxpaq}}</td>
								<td style="width: 50% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_feunidxpaqobs}}</td>
							</tr>
							<tr class="headtarial">
								<td style="width: 50% !important;"><strong>Unid x contenedor:</strong> {{$acuerdotecnico->at_feunidxcont}}</td>
								<td style="width: 50% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_feunidxcontobs}}</td>
							</tr>
							<tr class="headtarial">
								<td style="width: 50% !important;"><strong>Color contenedor:</strong> {{$acuerdotecnico->at_fecolorcont}}</td>
								<td style="width: 50% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_fecolorcontobs}}</td>
							</tr>
							<tr class="headtarial">
								<td style="width: 50% !important;"><strong>Unid x palet:</strong> {{$acuerdotecnico->at_feunitxpalet}}</td>
								<td style="width: 50% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_feunitxpaletobs}}</td>
							</tr>							
						@endif
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Etiquetado</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 30% !important;"><strong>Etiqueta Plastiservi:</strong> {{$acuerdotecnico->at_etiqplastiservi == '1' ? 'Si' : 'No'}}</td>
							<td style="width: 45% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_etiqplastiserviobs}}</td>
							<td style="width: 30% !important;"><strong>Etiqueta otro:</strong> {{$acuerdotecnico->at_etiqotro}}</td>
							<td style="width: 45% !important;"><strong>Obs:</strong> {{$acuerdotecnico->at_etiqotroobs}}</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		
		<tr>
			<td class="info_cliente">
				<div>
					<span class="h3" style="margin-bottom: 0px;">Certificados</span>
					<table class="datos_cliente" style="padding-top: 0px;">
						<tr class="headtarial">
							<td style="width: 40% !important;">
								<strong>Certificados:</strong> {{$tablas['certificados']}}
							</td>
							<td style="width: 40% !important;">
								<strong>Otro:</strong> {{$acuerdotecnico->at_otrocertificado}}
							</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		@if (isset($cliente->telefono))
			<!-- FIRMA -->
			<tr style="page-break-inside: avoid;">
				<td style="text-align: center;padding-top: 70px;">
					<div style="border-top: 1px solid #000; width: 250px; margin: 0 auto;"></div>
					<div style="margin-top: 6px; font-size: 12px;">Firma</div>
				</td>
			</tr>
		@endif
	</table>
</div>
