$(document).ready(function () {
    Biblioteca.validacionGeneral('form-general');

    $('.datepicker').datepicker({
		language: "es",
        autoclose: true,
        clearBtn : true,
		todayHighlight: true
    }).datepicker("setDate");

    // Inputs de filtro: solo enteros, sin decimales ni negativos
    $(".numerico-entero").numeric({ decimal: false, negative: false });
    // Inputs generales con decimales (los del DataTable los maneja claseformatonumerico en draw)
    $(".numerico").numeric();
    nombreTabla = "#tabla-data-factura";
    $(nombreTabla).append(encabezadoTabla());
    configurarTabla(nombreTabla,"",false)

});
$(document).on('input', '.edit-obs', function() {
    var fila = $(this).attr('fila');
    var prop = $(this).attr('nameobsg');
    var texto = $(this).val();
    
    $('#producto_id' + fila).attr(prop, texto);
    
    // Debug: Ver en consola qué se está actualizando
    /* console.log(
        'Se actualizó producto_id' + fila, 
        'con el texto:', texto
    ); */
});

function claseformatonumerico(clase,numdecimales){
    $(clase).numeric({ negative: false, decimalPlaces: numdecimales });
    $(clase).blur(function(e){
            /* console.log("Blur val(): " + $(this).val());
            console.log("Blur valor: " + $(this).attr('valor'));
            console.log("Blur MASKLA(): " + MASKLA($(this).val(),numdecimales)); */
            //$(this).attr('valor',$(this).val());
            //$(this).val(MASK(0, $(this).val(), '-###,###,###,##0.00',1));
            //$(this).val(MASKLA($(this).val(),numdecimales));
            $(this).val(MASKLA($(this).attr('valor'),numdecimales));
    });
    $(clase).focus(function(e){
        if($(this).attr('valor') != undefined){
            $(this).val($(this).attr('valor'));
        }
    });

    // Evento keydown para .numerico
    $(clase).on("keyup", function(event) {
        // Si el usuario presiona la tecla de coma ","
        if (event.key === ",") {
            // Prevenir la acción solo si aún no hay un punto en el input
            if (!$(this).val().includes(".")) {
                event.preventDefault();
                $(this).val($(this).val() + ".");
            } else {
                event.preventDefault(); // Evita que se escriba la coma si ya hay un punto
            }
        }
        aux_val = $(this).val();
        if($(this).val() == ""){
            aux_val = 0;
        }
        if($(this).val() == 0){
            aux_val = 0;
        }
        $(this).attr('valor',aux_val);
    });


}

function ajaxRequest(data,url,funcion) {
    datatemp = data;
    /*
    if (funcion=='eliminar') {
        console.log(data);
        console.log(url);
        return 0;
    }
    */
	$.ajax({
		url: url,
		type: 'POST',
		data: data,
		success: function (respuesta) {
			
			if(funcion=='procesar'){
				if (respuesta.mensaje == "ok") {
                    //genpdfFAC(respuesta.id,"_U");
                    $("#fila"+datatemp.nfila).remove();
					Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
				} else {
                    swal({
						//title: 'Error',
						text: respuesta.mensaje,
						icon: 'error',
						buttons: {
							confirm: "Aceptar"
						},
					}).then((value) => {
					});
					//Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
				}
			}
            if(funcion=='consultaranularguiafact'){
				if (respuesta.mensaje == "ok") {
					//alert(respuesta.despachoord.guiadespacho);
					$("#guiadespachoanul").val(respuesta.despachoord.guiadespacho);
					//$(".requeridos").keyup();
					quitarvalidacioneach();
                    $("#guiadesp_id").val(datatemp.guiadesp_id);
                    $("#updated_at").val(datatemp.updated_at);
                    $("#statusM").val('2');
                    $(".selectpicker").selectpicker('refresh');
					$("#myModalanularguiafact").modal('show');
				} else {
					Biblioteca.notificaciones('Registro no encontrado.', 'Plastiservi', 'error');
				}
			}

            if (funcion=='anularfac') {
                if (respuesta.id == "1") {
					$("#fila" + datatemp.dte_id).remove();
                }
                //console.log(respuesta);
                Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
            }
            if (funcion=='eliminar') { //Elimino desde aqui porque debo hacer previamente varias validaciones
                if (respuesta.mensaje == "ok") {
                    var ruta = '/guardaranularguia';
                    delete datatemp._method;
                    ajaxRequest(datatemp,ruta,'guardaranularguia');
                } else {
                    Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
                }
            }
            if (funcion=='validarupdated1') {
                if (respuesta.mensaje == "ok") {
                    var ruta = '/guiadespanul/store';
                    ajaxRequest(datatemp,ruta,'guardarguiadespanul');    
                } else {
                    Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
                }
            }
            if (funcion=='guardarguiadespanul') {
                if (respuesta.mensaje == "ok") {
                    var ruta = '/guardaranularguia';
                    ajaxRequest(datatemp,ruta,'guardaranularguia');
                } else {
                    Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
                }
            }
            if(funcion=='guardaranularguia'){
				if (respuesta.mensaje == "ok") {
					$("#fila" + respuesta.nfila).remove();
					$("#myModalanularguiafact").modal('hide');
					Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
				} else {
					Biblioteca.notificaciones('Registro no fue guardado.', 'Plastiservi', 'error');
				}
			}
		},
		error: function () {
		}
	});
}

$("#rut").blur(function(){
	codigo = $("#rut").val();
	aux_sta = $("#aux_sta").val();
	if( !(codigo == null || codigo.length == 0 || /^\s+$/.test(codigo)))
	{
		//totalizar();
		if(!dgv(codigo.substr(0, codigo.length-1))){
			swal({
				title: 'Dígito verificador no es Válido.',
				text: "",
				icon: 'error',
				buttons: {
					confirm: "Aceptar"
				},
			}).then((value) => {
				if (value) {
					//ajaxRequest(form.serialize(),form.attr('action'),'eliminarusuario',form);
					$("#rut").focus();
				}
			});
			//$(this).val('');
		}else{
			var data = {
				rut: $("#rut").val(),
				_token: $('input[name=_token]').val()
			};
			$.ajax({
				url: '/cliente/buscarCli',
				type: 'POST',
				data: data,
				success: function (respuesta) {
					if(respuesta.length>0){
						formato_rut($("#rut"));
					}else{
                        formato_rut($("#rut"));
                        swal({
                            title: 'Cliente no existe.',
                            text: "Aceptar para crear cliente temporal",
                            icon: 'error',
                            buttons: {
                                confirm: "Aceptar",
                                cancel: "Cancelar"
                            },
                        }).then((value) => {
                            if (value) {
                                limpiarclientemp();
                                
                                $("#myModalClienteTemp").modal('show');
                            }else{
                                $("#rut").focus();
                                //$("#rut").val('');
                            }
                        });		
					}
				}
			});
		}
	}
});

$("#btnbuscarcliente").click(function(event){
    $("#rut").val("");
    $("#myModalBusqueda").modal('show');
});

// Función para validar el RUT
function validarRUT(rut) {
    const regex = /^(\d{1,8})-([\dkK])$/;
    if (!regex.test(rut)) {
      return false; // Formato inválido
    }

    const [rutSinDigito, digitoVerificador] = rut.split('-');
    const digitoCalculado = calcularDigitoVerificador(rutSinDigito);

    return digitoVerificador.toUpperCase() === digitoCalculado;
}

  // Función para calcular el dígito verificador
function calcularDigitoVerificador(rut) {
    let suma = 0;
    let multiplicador = 2;

    for (let i = rut.length - 1; i >= 0; i--) {
      suma += parseInt(rut.charAt(i)) * multiplicador;
      multiplicador = multiplicador === 7 ? 2 : multiplicador + 1;
    }

    const resto = suma % 11;
    const digito = 11 - resto;

    if (digito === 10) return 'K';
    if (digito === 11) return '0';
    return digito.toString();
}

  // Evento cuando el campo pierde el foco (blur)
$('#rut1').on('blur', function() {
    let rut = $(this).val().trim();

    // Si el campo está vacío no validar ni mostrar error
    if (rut === '') {
        $('#error-message').hide();
        return;
    }

    // Agregar el guion si no está presente
    if (!rut.includes('-') && rut.length >= 8) {
      rut = rut.slice(0, -1) + '-' + rut.slice(-1);
      $(this).val(rut);
    }

    // Validar el RUT
    if (validarRUT(rut)) {
      $('#error-message').hide(); // Ocultar mensaje de error
    } else {
      $('#error-message').show(); // Mostrar mensaje de error
    }
});

  // Evento cuando el campo recibe el foco (focus)
$('#rut1').on('focus', function() {
    let rut = $(this).val().trim();

    // Eliminar el guion si está presente
    if (rut.includes('-')) {
      rut = rut.replace('-', ''); // Eliminar el guion
      $(this).val(rut);
    }
});

// Evento para validar el ingreso de caracteres
$('#rut1').on('input', function() {
    let rut = $(this).val().trim();

    // Solo permitir números y una "K" al final
    rut = rut.replace(/[^0-9kK]/g, ''); // Eliminar caracteres no válidos

    // Si hay una "K", asegurarse de que esté al final
    const indexK = rut.toLowerCase().indexOf('k');
    if (indexK !== -1 && indexK !== rut.length - 1) {
      // Si la "K" no está al final, eliminarla
      rut = rut.replace(/k/gi, '');
    }

    // Si hay una "K", no permitir más caracteres después de ella
    if (rut.toLowerCase().includes('k')) {
      rut = rut.slice(0, rut.toLowerCase().indexOf('k') + 1);
    }

    // Actualizar el valor del campo
    $(this).val(rut);
});

function copiar_rut(id,rut){
	$("#myModalBusqueda").modal('hide');
	$("#rut1").val(rut);
	//$("#rut").focus();
	$("#rut1").blur();
}

//Cuando el usuario hace clic en "Consultar", activa `serverSide: true`
$("#btnconsultar").click(function () {
    /* $("#tabla-data-picking").DataTable().destroy();
    $("#tabla-data-picking").empty(); // Limpia la tabla para evitar errores de redibujado */
    //$('#tabla-data-picking').html("");

    //console.log("Ejecutando consulta AJAX...");
    var data = datosot();
    //var newUrl = "/pickingpage/" + data.data2;
    var newUrl = "/otitemprogramacionpage/" + data.data2;
    
    
    configurarTabla("#tabla-data-factura",newUrl,true); // Reinicia DataTable con `serverSide: true`
});

function datosot(){
    var data1 = {
        fechad            : $("#fechad").val(),
        fechah            : $("#fechah").val(),
        rut               : eliminarFormatoRutret($("#rut1").val()),
        ot_id             : $("#ot_id").val(),      
        oc_id             : $("#oc_id").val(),
        at_AnchoIni       : $("#at_AnchoIni").val(),
        at_AnchoFin       : $("#at_AnchoFin").val(),
        notaventa_id      : $("#notaventa_id").val(),
        producto_id       : $("#producto_idPxP").val(),
        sucursal_id       : $("#sucursal_id").val(),
        materiaprima_id   : $("#materiaprima_id").val(),
        sta_envprog       : 0,
        _token            : $('input[name=_token]').val()
    };

    var data2 = "?fechad="+data1.fechad +
    "&fechah="+data1.fechah +
    "&rut="+data1.rut +
    "&ot_id="+data1.ot_id +
    "&oc_id="+data1.oc_id +
    "&at_AnchoIni="+data1.at_AnchoIni +
    "&at_AnchoFin="+data1.at_AnchoFin +
    "&notaventa_id="+data1.notaventa_id +
    "&producto_id="+data1.producto_id +
    "&sucursal_id="+data1.sucursal_id +
    "&materiaprima_id="+data1.materiaprima_id +
    "&sta_envprog="+data1.sta_envprog +
    "&_token="+data1._token;

    var data = {
        data1 : data1,
        data2 : data2
    };
    return data;
}

function encabezadoTabla(){
    /* El orden lo manda el trabajo, no el dato: esta pantalla se usa fila a fila
       -se mira el espesor, la cantidad y los kilos ya programados, se escriben
       los kg a programar, la observacion y la prioridad, y se pulsa guardar-, y
       todo eso estaba al final de 27 columnas y unos 1.570 px: habia que
       desplazarse hasta el final para cada fila. Ahora va primero, detras de la
       OT. Lo informativo queda detras.

       "Kg prod/prog/disp" va pegado a "Kg a prog" porque lo que se programa son
       KILOS, no unidades: el acumulado es el numero contra el que se decide
       cuanto escribir, y tenerlo a diez columnas de distancia obligaba a mirar
       a dos sitios.

       Y las columnas de solo lectura que se leen juntas se juntan de verdad:
       codigo y nombre del producto, OC y NV, cantidad pedida y enviada, y los
       tres kilos. El detalle que ya no tiene columna propia va en el title.
       Al juntarlas hay que mantener el ORDEN de los <th> igual que el de
       'columns' y el de los eq() de createdRow: los tres se corresponden uno a
       uno y basta con que uno se desfase para que la tabla salga corrida. */
    let html = `
            <thead>
                <tr>
                    <th></th>
                    <th title='ID OT'>OT</th>
                    <th>Acción</th>
                    <th title='Espesor acuerdo tecnico / Espesor produccion' style="text-align:right;">Esp<br>AT<br>prod</th>
                    <th title='Cantidad pedida / ya enviada a programar' style="text-align:right;">Cant<br>ped<br>env</th>
                    <th title='Kg pedidos / enviados a programar / ya programados / falta por programar' style="text-align:right;">Kg<br>ped/env<br>prog/falta</th>
                    <th title='Kilos a programar'>Kg a prog</th>
                    <th title='Observacion'>Obs</th>
                    <th title='Prioridad'>Prioridad</th>
                    <th title='Codigo y nombre del producto'>Producto</th>
                    <th title='Fecha'>Fecha</th>
                    <th class="ocultar">RUT</th>
                    <th>Razón Social</th>
                    <th title='Orden de Compra / Nota de Venta'>OC / NV</th>
                    <th title='Unidad de Medida'>Uni Med</th>
                    <th class="ocultar" title='Espesor Produccion'>Espesor Prod</th>
                    <th title='Observacion General'>ObsGen</th>
                    <th class="ocultar">Obs Bloqueo</th>
                    <th class="ocultar">oc_folder</th>
                    <th class="ocultar">oc_file</th>
                    <th class="ocultar">nombrepdf</th>
                    <th class="ocultar">updated_at</th>
                </tr>
            </thead>
            <tfoot>
            </tfoot>
        `;
    return html;
}

var tabla;

var maquinas = JSON.parse($("#maquinas").val());
//console.log(maquinas);


function configurarTabla(nombreTabla,url,serverSide) {
    // Si ya hay una tabla inicializada, la destruimos
    if ($.fn.DataTable.isDataTable(nombreTabla)) {
        $(nombreTabla).DataTable().destroy();
        $(nombreTabla).empty(); // Limpia la tabla para evitar errores de redibujado
    }

    //Asegura que la tabla tiene el encabezado correcto
    if ($(nombreTabla + " thead").length === 0) {
        $(nombreTabla).append(encabezadoTabla());
    }

    // Configura DataTable con `serverSide` dinámico
    tabla = $(nombreTabla).DataTable({
        'paging'      : true,
        // scrollX/scrollY dan el encabezado fijo, pero parten la tabla en dos: una
        // para el encabezado y otra para el cuerpo. Para que no se desalineen, el
        // ancho de cada columna se declara UNA sola vez en columnDefs (abajo) y
        // DataTables lo aplica a ambas. No poner anchos a mano en los <th> ni en los
        // inputs: competirian con estos y volveria el desfase.
        'scrollX'     : true,
        'scrollY'     : 'calc(100vh - 320px)',
        'scrollCollapse': true,
        'lengthChange': true,
        'searching'   : true,
        'ordering'    : true,
        'info'        : true,
        'autoWidth'   : false,
        // Ancho de cada columna, la unica fuente: DataTables lo replica en la tabla
        // del encabezado y en la del cuerpo, que es lo que las mantiene cuadradas.
        // Las ocultas (11 RUT, 15 EspProd y 17 a 21) no llevan ancho: .ocultar las colapsa.
        'columnDefs'  : [
            { targets: 0 , width: '25px' },
            { targets: 1 , width: '50px' },
            { targets: 2 , width: '90px' },
            { targets: 3 , width: '52px' },   // medido: el contenido pide 52
            { targets: 4 , width: '85px' },
            { targets: 5 , width: '153px' },  // medido: la cifra mas larga pide 153
            { targets: 6 , width: '90px' },
            { targets: 7 , width: '125px' },
            { targets: 8 , width: '100px' },
            { targets: 9 , width: '150px' },  // Producto
            { targets: 10, width: '70px' },   // Fecha
            { targets: 12, width: '140px' },  // Razon Social
            { targets: 13, width: '85px' },   // OC / NV
            { targets: 14, width: '50px' },
            { targets: 16, width: '85px' },
        ],
        'processing'  : true,
        'serverSide'  : serverSide, // Se define dinámicamente
        'ajax'        : url, // Se define dinámicamente
        'order'       : [[ 1, "desc" ]],
        'columns'     : [
            {
                className: 'dt-control',
                orderable: false,
                data: null,
                defaultContent: '<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-right text-aqua" title="Mostrar Detalle"></i>'
            },
            {data: 'ot_id'}, // 1
            {data: 'otdet_obs'}, // 2  Accion        -> lo pinta createdRow
            {data: 'at_espesor'}, // 3  Espesor/EspProd
            /* Las columnas juntadas llevan render: el 'data' es uno solo, asi que
               sin esto buscar por el otro valor -la NV, el nombre del producto, los
               kg programados- deja de encontrar, y el orden se haria por texto. El
               display lo sobreescribe createdRow; aqui solo importan filter y sort. */
            {data: 'cant', render: function (d, type, row) { // 4  Cant ped/env
                if (type === 'sort') { return parseFloat(row.cant) || 0; }
                if (type === 'filter') { return (row.cant || '') + ' ' + (row.cantenvprog || ''); }
                return d;
            }},
            {data: 'kg', render: function (d, type, row) { // 5  Kg ped/env/prog/falta
                /* Ordena por lo PEDIDO, que es la primera cifra de la celda.
                   El filtro incluye las cuatro, el saldo calculado incluido:
                   el 'data' es uno solo y sin esto buscar por cualquiera de
                   las otras dejaria de encontrar. */
                if (type === 'sort') { return parseFloat(row.kg) || 0; }
                if (type === 'filter') {
                    var aux_falta = (parseFloat(row.kgenvprog) || 0) - (parseFloat(row.kgprog) || 0);
                    if (aux_falta < 0) { aux_falta = 0; }
                    return (row.kg || '') + ' ' + (row.kgenvprog || '') + ' '
                         + (row.kgprog || '') + ' ' + aux_falta + ' ' + (row.kgprod || '');
                }
                return d;
            }},
            {data: 'otdet_obs'}, // 6  Kg a programar-> input, lo pinta createdRow
            {data: 'otdet_obs'}, // 7  Obs           -> textarea, lo pinta createdRow
            {data: 'otdet_obs'}, // 8  Prioridad     -> select, lo pinta createdRow
            {data: 'producto_id', render: function (d, type, row) { // 9  Producto
                if (type === 'filter') { return (row.producto_id || '') + ' ' + (row.producto_nombre || ''); }
                return d;
            }},
            {data: 'fechahora'}, // 10
            {data: 'rut',className:"ocultar"}, // 11
            {data: 'razonsocial'}, // 12
            {data: 'oc_id', render: function (d, type, row) { // 13  OC / NV
                if (type === 'filter') { return (row.oc_id || '') + ' ' + (row.notaventa_id || ''); }
                return d;
            }},
            {data: 'unidadmedida_nombre'}, // 14
            {data: 'espesorprod',className:"ocultar"}, // 15
            {data: 'otdet_obs'}, // 16  ObsGen
            {data: 'clientebloqueado_descripcion',className:"ocultar"}, // 17
            {data: 'oc_file',className:"ocultar"}, // 18 — oc_folder
            {data: 'oc_file',className:"ocultar"}, // 19 — oc_file
            {data: null, defaultContent:'', className:"ocultar"}, // 20 — nombrepdf
            {data: 'updated_at',className:"ocultar"}, // 21
/*             {defaultContent : 
                "<a href='/ot/enviaraprobarinventsal' class='btn-accion-tabla btn-sm btnaprobar' title='Aprobar'>" +
                    "<span class='glyphicon glyphicon-floppy-save' style='bottom: 0px;top: 2px;'></span>"+
                "</a>"+
                "<a href='ot' class='btn-accion-tabla btnEditar' title='Editar este registro'>" + 
                    "<i class='fa fa-fw fa-pencil'></i>" + 
                "</a>"+
                "<a href='ot' class='btn-accion-tabla btnEliminar' title='Eliminar este registro'>"+
                    "<i class='fa fa-fw fa-trash text-danger'></i>"+
                "</a>"
            }
 */        ],
        "language": {
            //"url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
            "url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        "createdRow": function ( row, data, index ) {
            /* Los eq() siguen el ORDEN de la tabla:
               0 detalle | 1 OT | 2 Accion | 3 Espesor/EspProd | 4 Cant ped/env |
               5 Kg ped/env/prog/falta | 6 Kg a programar | 7 Obs | 8 Prioridad |
               9 Producto | 10 Fecha | 11 RUT(ocu) | 12 Razon Social | 13 OC/NV |
               14 UniMed | 15 EspProd(ocu) | 16 ObsGen | 17-21 ocultas
               Los <th> de encabezadoTabla(), el array 'columns' y estos eq() se
               corresponden uno a uno: si uno se desfasa, la tabla sale corrida. */
            $(row).attr('id','fila' + data.id);
            $(row).attr('name','fila' + data.id);
            $(row).attr('updated_at', data.updated_at);
            $('td', row).eq(0).attr("id","aux_detalle" + data.id);
            $('td', row).eq(0).attr("name","aux_detalle" + data.id);
            $('td', row).eq(0).attr("etapaprod",data.detetapaprod_array);

            // 1 - OT
            aux_text =
                `<a id="otdet_id${data.id}" name="otdet_id${data.id}" class="btn-accion-tabla btn-sm" title="Ver OT: ${data.ot_id}" onclick='genpdf(${data.ot_id},"","ver-pdf-ot","/ot/exportPdf/${data.ot_id}")'>
                    ${data.ot_id}-${data.id}
                </a>`;
            $('td', row).eq(1).html(aux_text);

            /* Los kilos se calculan ANTES de pintar: la celda de la columna 5 y
               el input de la 6 los necesitan, y el candado de la 2 necesita
               saber si el cliente esta bloqueado. */
            var aux_kgenvprog = parseFloat(data.kgenvprog) || 0;
            var aux_kgdisponible = aux_kgenvprog - parseFloat(data.kgprog || 0);
            aux_kgdisponible = (aux_kgdisponible < 0) ? 0 : aux_kgdisponible;

            aux_clienteBloqueado = validarClienteBloqueadoxModulo(data);
            aux_displaybtnac = ``;
            aux_displaybtnbl = ``;
            if(aux_clienteBloqueado == ""){
                aux_displaybtnac = ``;
                aux_displaybtnbl = `style="display:none;"`;
            }else{
                aux_displaybtnac = `style="display:none;"`;
                aux_displaybtnbl = ``;
            }

            // 2 - Accion
            aux_text =
                `<div class="tools11">
                    <a ${aux_displaybtnbl} class="btn-accion-tabla botonbloq${data.id}" title="Condición financiera en revisión: ${aux_clienteBloqueado}" onclick="llenartablaDataCobranza(${data.id},${data.cliente_id},0,0)">
                        <i class="fa fa-fw fa-lock text-danger fa-lg"></i>
                    </a>
                    <a ${aux_displaybtnac} id="bntaprobnv${data.id}" name="bntaprobnv${data.id}" class="btn-accion-tabla btn-sm action-buttons botonac${data.id}" onclick="procesarRegOt(${data.id},${data.updatednum_at},${data.otupdatednum_at})" title="Enviar a Producción">
                        <i class="fa fa-fw fa-save fa-lg"></i>
                    </a>
                    <a id="bntcerrarprog${data.id}" name="bntcerrarprog${data.id}" class="btn-accion-tabla btn-sm action-buttons botonac${data.id}" onclick="cerrarOpDet(${data.id},${data.updatednum_at},${data.otupdatednum_at})" title="Cerrar programación">
                        <i class="fa fa-fw fa-close text-danger fa-lg"></i>
                    </a>
                </div>`;
            $('td', row).eq(2).html(aux_text);

            /* 3 y 4 - Espesor y cantidad van aqui, entre Accion y los kilos:
               son los datos que se miran para decidir cuanto se programa. */
            aux_text = MASKLA(data.at_espesor,3);
            aux_textespprod = MASKLA(data.espesorprod,3);
            /* Las dos cifras van una por linea y SIN la barra: separadas en
               dos lineas la barra ya no separa nada, y se llevaba 3 px. Medido
               con los CSS del proyecto: el titulo "Espesor/EspProd" pedia 67 px
               y el contenido solo 52, asi que mandaba el titulo; abreviado a
               "Esp/AT/prod" en tres lineas baja a 43 y manda el contenido. La
               columna pasa de 68 px a 52. El title del <th> conserva el nombre
               completo de cada cifra. */
            $('td', row).eq(3).attr('style','text-align:right; white-space:nowrap; line-height:1.2;');
            $('td', row).eq(3).attr('title','Espesor acuerdo tecnico: ' + aux_text
                + ' | Espesor produccion: ' + aux_textespprod);
            $('td', row).eq(3).html(aux_text + '<br>' + aux_textespprod);

            /* 4 - Cantidad pedida / ya enviada a programar, en una celda.
               Van UNA POR LINEA: juntas con " / " la celda medía 17 caracteres
               (100.000 / 100.000) y no cabia; apiladas ocupa lo que mide una
               sola cifra. El encabezado tambien va apilado (ped encima de env)
               para que se vea que cifra es cada una. */
            aux_text = MASKLA(data.cant,0) + '<br>' + MASKLA(parseFloat(data.cantenvprog) || 0, 0);
            $('td', row).eq(4).attr('style','text-align:right; white-space:nowrap; line-height:1.2;');
            $('td', row).eq(4).attr('title','Cantidad pedida: ' + MASKLA(data.cant,0)
                + ' | Ya enviada a programar: ' + MASKLA(parseFloat(data.cantenvprog) || 0, 0));
            $('td', row).eq(4).html(aux_text);

            /* 5 - Los kilos en una celda, pegados al campo de la 6: lo que se
               programa son KILOS, y el saldo es el numero contra el que se
               decide cuanto escribir.

               Son CUATRO cifras y se leen como una cadena: de lo PEDIDO se
               ENVIO tanto, de eso se PROGRAMO tanto, y FALTA tanto. Antes eran
               tres (kgprod / kgprog / kgenvprog) y la tercera, que es lo
               enviado, iba rotulada "disp": "837,00 / 781,20 / 781,20" se leia
               como si quedaran 781,20 por programar cuando quedaban 0. El saldo
               no aparecia en ninguna columna, aunque es justo lo que la pantalla
               precarga en el campo "Kg a prog".

               Cada cifra conserva su id y su atributo valor en un span, porque
               el js los lee por id: $("#kgprog"+id).attr("valor") se usa para
               validar cuanto se puede programar y para armar lo que se envia al
               servidor. */
            var aux_estilofalta = (aux_kgdisponible > 0)
                ? 'font-weight:bold; color:#c0691a;'   // queda saldo: que salte
                : 'color:#1a6b1a;';                    // sin saldo: todo programado
            aux_text =
                `<span id="kgped${data.id}" valor="${data.kg}">${MASKLA(data.kg,2)}</span>`
                + ` / <span id="kgenvprog${data.id}" valor="${aux_kgenvprog}">${MASKLA(aux_kgenvprog, 2)}</span>`
                /* Salto de linea: las cuatro cifras seguidas median 39
                   caracteres (586.872,00 / 5.643,00 / 0,00 / 5.643,00) y no
                   cabian. Arriba quedan las dos que vienen de la OT -pedido y
                   enviado- y abajo las dos que se deciden en esta pantalla
                   -programado y lo que falta-. */
                + `<br><span id="kgprog${data.id}" name="kgprog${data.id}" valor="${data.kgprog}">${MASKLA(data.kgprog,2)}</span>`
                + ` / <span id="kgfalta${data.id}" valor="${aux_kgdisponible}" style="${aux_estilofalta}">${MASKLA(aux_kgdisponible,2)}</span>`
                /* kgprodOrig ya no se muestra, pero el span se conserva con su
                   id y su valor: no lo lee nadie hoy, y quitarlo no ahorra nada
                   mientras que reponerlo si haria falta costaria encontrarlo. */
                + `<span id="kgprodOrig${data.id}" name="kgprodOrig${data.id}" valor="${data.kgprod}" style="display:none;">${MASKLA(data.kgprod,2)}</span>`;
            $('td', row).eq(5).attr('style','text-align:right; white-space:nowrap; line-height:1.2;');
            /* Lo que queda por enviar a programacion se mide en UNIDADES, no en
               kilos, porque asi lo decide el servidor: OtItemEnvProgProdController
               cierra el envio con "if (cantenvprog >= cant) sta_envprog = 2".

               La diferencia entre los kg pedidos y los enviados NO es un
               faltante: los pedidos se calculan con el espesor del acuerdo
               tecnico y los enviados con el espesor de produccion, que suele ser
               menor para ahorrar materia prima. En la OT 13, 837,00 contra
               781,20 es exactamente 0,056/0,060. Poner esa resta como
               "pendiente" hace creer que falta material por enviar cuando no
               falta nada. */
            var aux_unidpend = (parseFloat(data.cant) || 0) - (parseFloat(data.cantenvprog) || 0);
            if (aux_unidpend < 0) { aux_unidpend = 0; }
            $('td', row).eq(5).attr('title','Kg pedidos en la OT (espesor acuerdo tecnico '
                    + MASKLA(data.at_espesor,3) + '): ' + MASKLA(data.kg,2)
                + ' | Enviados a programar (espesor produccion '
                    + MASKLA(data.espesorprod,3) + '): ' + MASKLA(aux_kgenvprog,2)
                + ' | Ya programados: ' + MASKLA(data.kgprog,2)
                + ' | FALTA por programar: ' + MASKLA(aux_kgdisponible,2)
                + ' | Kg de produccion: ' + MASKLA(data.kgprod,2)
                + ' | Pendiente de enviar a programacion: ' + MASKLA(aux_unidpend,0) + ' unid');
            $('td', row).eq(5).html(aux_text);

            // 6 - Input kg a programar (limitado a kgenvprog - kgprog)
            aux_kgprod = aux_kgdisponible;
            aux_text =
                `<input type="text" name="kgprod[]" id="kgprod${data.id}" class="form-control numerico requerido${data.id}" value="${MASKLA(aux_kgprod,2)}" valor="${aux_kgprod}" valorOriginal="${data.kgprod}" kgenvprog="${aux_kgenvprog}" item="${data.id}" style="width:100%;text-align:right;" maxlength="15"/>`;
            $('td', row).eq(6).html(aux_text);

            // 7 - Textarea Observación
            aux_text =
                `<textarea name="obs[]" id="obs${data.id}" class="form-control" value="" item="${data.id}" style="width:100%;" placeholder="Observación" maxlength="100"></textarea>`;
            $('td', row).eq(7).html(aux_text);

            // 8 - Select Prioridad
            aux_text = `<select class="form-control requerido${data.id}" name="prioridad${data.id}" id="prioridad${data.id}" data-width="100%" data-size="5">`;
            aux_text += `<option value="">...</option>`;
            for (let i = 1; i < 4; i++) {
                aux_text += `<option value="${i}">${i}</option>`;
            }
            aux_text += `</select>`;
            $('td', row).eq(8).html(aux_text);

            // 10 - Fecha
            $('td', row).eq(10).attr('data-order',data.fechahora);
            aux_fecha = new Date(data.fechahora);
            $('td', row).eq(10).html(fechaddmmaaaa(aux_fecha));

            /* 13 - OC y NV en la misma celda. Antes eran dos columnas de 65 y 55
               px; se leen siempre juntas y cada valor cabe en una linea. */
            aux_text = "";
            if(data.oc_file != "" && data.oc_file != null){
                if(data.notaventa_id != "" && data.notaventa_id != null){
                    aux_text =
                    `<a style='padding-left: 0px;' class='btn-accion-tabla btn-sm' title='Orden de Compra' onclick='verpdf2("${data.notaventa_id}.pdf",2)'>${data.oc_id}</a>
                     <br>
                     <a class="btn-accion-tabla btn-sm" title="Ver NV: ${data.notaventa_id}" onclick='genpdfNV(${data.notaventa_id},1)'>${data.notaventa_id}</a>`;
                }else{
                    aux_text =
                    `<a style='padding-left: 0px;' class='btn-accion-tabla btn-sm' title='Orden de Compra' onclick='verpdf3("${data.oc_file}",2,"oc")'>${data.oc_id}</a>`;
                }
            }else{
                /* Sin archivo de OC antes no habia enlaces, pero la NV se seguia
                   viendo en su propia columna: al juntarlas hay que pintarla
                   igual, o desapareceria de la pantalla. */
                aux_text = (data.oc_id ? data.oc_id : '');
                if(data.notaventa_id != "" && data.notaventa_id != null){
                    aux_text += `<br><a class="btn-accion-tabla btn-sm" title="Ver NV: ${data.notaventa_id}" onclick='genpdfNV(${data.notaventa_id},1)'>${data.notaventa_id}</a>`;
                }
            }
            $('td', row).eq(13).html(aux_text);

            // 9 - Codigo y nombre del producto en la misma celda
            aux_text = data.producto_id;
            if(data.acuerdotecnico_id != 0){
                aux_text =
                `<a style="padding-left: 0px; display: inline-block;" class="btn-accion-tabla btn-sm tooltipsC" title="Acuerdo Técnico" onclick='genpdfAcuTec(${data.acuerdotecnico_id},${data.cliente_id},"")'>${data.producto_id}</a>`;
            }
            if(data.at_impresofoto != "" && data.at_impresofoto != null){
                aux_text +=
                    `<a style="display: inline-block;" class="btn-accion-tabla btn-sm tooltipsC" title="Ver Imagen" onclick='verpdf2(\"at/${data.at_impresofoto}\",2,"","ver-arte-acuerdo-tecnico")'>
                        <i class="fa fa-fw fa-photo"></i>
                    </a>`;
            }
            aux_text += `<div style="white-space:normal; line-height:1.1;">${data.producto_nombre ? data.producto_nombre : ''}</div>`;
            aux_obsext = "";
            if(data.at_materiaprimaobs){
                aux_obsext = data.at_materiaprimaobs;
            }
            aux_obssell = "";
            if(data.at_tiposelloobs){
                aux_obssell = data.at_tiposelloobs;
            }
            aux_obsimp = "";
            if(data.at_impresoobs){
                aux_obsimp = data.at_impresoobs;
            }

            /* El id producto_id{id} y los aux_obs* se conservan en la celda: los
               lee el modal de etapas con $("#producto_id"+id).attr("aux_obsext").
               Se quita el white-space:nowrap de antes, porque ahora la celda
               lleva tambien el nombre del producto y necesita partirse. */
            $('td', row).eq(9).attr('style','font-size: 12px;');
            $('td', row).eq(9).attr('name',"producto_id"+data.id);
            $('td', row).eq(9).attr('id',"producto_id"+data.id);
            $('td', row).eq(9).attr('file'+data.id,data.id);
            $('td', row).eq(9).attr('aux_obsext',aux_obsext);
            $('td', row).eq(9).attr('aux_obsimp',aux_obsimp);
            $('td', row).eq(9).attr('aux_obssell',aux_obssell);
            $('td', row).eq(9).html(aux_text);

            // 14 - Unidad de medida
            $('td', row).eq(14).attr('style','text-align:center');

            // 15 - Espesor produccion (oculta)
            aux_text = MASKLA(data.espesorprod,3);
            $('td', row).eq(15).attr('style','text-align:right');
            $('td', row).eq(15).html(aux_text);

            // 21 - updated_at (oculta)
            $('td', row).eq(21).addClass('updated_at');
            $('td', row).eq(21).attr('id','updated_at' + data.id);
            $('td', row).eq(21).attr('name','updated_at' + data.id);

            activarLimpiezaCampoRequerido(data.id);


        }
    });
    // Aplicar el plugin numeric a los inputs dinámicos después de cada redibujado de la tabla
    tabla.on('draw', function() {
        //$('.selectpicker').selectpicker();
        $('.selectpicker').selectpicker({
            container: 'body' // Hace que el dropdown no se esconda dentro del DataTable
        });
        claseformatonumerico(".numerico",2);
        claseformatonumerico(".numerico3d",3);
    });

    // Add event listener for opening and closing details

    
};

$("#tabla-data-factura").on('click', 'td.dt-control', function (e) {
    let tr = e.target.closest('tr');
    let row = tabla.row(tr);

    if (row.child.isShown()) {
        // This row is already open - close it
        d = row.data();
        //$("#producto_id" + d.id).attr(aux_obsext)
    
        row.child.hide();
        $(this).html('<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-right text-aqua" title="Mostrar Detalle"></i>');
    }
    else {
        // Open this row
        row.child(format(row.data())).show();
        $(this).html('<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-bottom text-aqua" title="Mostrar Detalle"></i>');
    }
});

// Formatting function for row details - modify as you need
function format(d) {
    // Descomponer el campo nvdetalle
    //console.log(d.nvdetalle);
    //console.log(d);
    let tablaHtml = `
    <div style="display: flex; align-items: flex-start;"> <!-- Contenedor Flex (flecha al principio) -->
        <div style="margin-left: 20px;">&#8627;</div> <!-- Flecha desplazada un poco a la derecha -->
            <table id='etapaprod${d.id}' name='etapaprod${d.id}' class='table display AllDataTables table-hover table-condensed tablascons'>
                <thead>
                    <tr>
                    <th>Cod</th>
                    <th>Etapa Produccion</th>
                    <th>Maquina</th>
                    <th>Observacion</th>
                    </tr>
                </thead>
                <tbody>`;
                if (d.detetapaprod_array && d.detetapaprod_array.trim() !== "") {
                    d.detetapaprod_array.split(";").forEach(registro => {
                        const [apsucetapaprod_id, etapaprod_id, etapaprod_nombre] = registro.split("|");
                        let aux_idep = `${d.id}-${apsucetapaprod_id}`;
                        let aux_contmaq = 0;
                        // Generar el select con las extrusoras en la columna 14 (otdet_obs)
                        var aux_text = `<select class="form-control requerido${d.id}" onchange="recibirChange(this)" data-nombre="${etapaprod_nombre} ${etapaprod_id}" name="maquina_id${aux_idep}" id="maquina_id${aux_idep}" data-width="100%" data-size="5">`;
                        aux_text += `<option value="0">...</option>`;
                        maquinas.forEach(function (maquina) {
                            if(maquina.etapaprod_id == etapaprod_id){
                                aux_contmaq++;
                                aux_text += `<option value="${maquina.id}">${maquina.nombre}</option>`;
                            }
                            
                        });
                        aux_text += `</select>`;
                        if(aux_contmaq == 0){
                            aux_text = `<span class="text-danger">No hay máquinas asignadas</span>`;
                        }
                        tablaHtml += `
                            <tr>
                                <td id="epid${aux_idep}" name="epid${aux_idep}" apsucetapaprod_id="${apsucetapaprod_id}">${apsucetapaprod_id}</td>
                                <td id="epnombre${aux_idep}" name="epnombre${aux_idep}">${etapaprod_nombre}</td>
                                <td>${aux_text}</td>
                                <td><textarea id="epobs${aux_idep}" name="epobs${aux_idep}" class="form-control edit-obs" style="width: 220px;min-width:220px;" placeholder="Observación" maxlength="100" fila="${d.id}" nameobsg="aux_obsext">${aux_obsext}</textarea></td>
                            </tr>`;
                        //$('.selectpicker').selectpicker();
                    });
                } else {
                    // ❌ No hay etapas → tabla vacía (el botón agregará filas)
                    tablaHtml += `
                        <tr id="fila-vacia-${d.id}">
                            <td colspan="4" class="text-center text-muted">Sin etapas de producción</td>
                        </tr>`;
                }
    aux_updated_at = $("#fila" + d.id).attr('updated_at');
    aux_botoneditarep = ``;
    if($("#aux_et").val() == 1){
        // Se pasa también d.id (otdet_id) para que al guardar se sepa qué fila actualizar
        aux_botoneditarep = `
                <button type="button" class="btn btn-sm btn-primary mt-2"
                    onclick="editaretapasprod(${d.acuerdotecnico_id}, ${d.id})" title="Editar etapas de producción">
                    + Editar etapas
                </button>
            `;
    }
    tablaHtml += `
                </tbody>
            </table>
                ${aux_botoneditarep}
        </div>
    </div>`;
    activarLimpiezaCampoRequerido(d.id);
    return tablaHtml;

    aux_obsext = $("#producto_id"+d.id).attr('aux_obsext');
    aux_obsimp = $("#producto_id"+d.id).attr('aux_obsimp');
    aux_obssell = $("#producto_id"+d.id).attr('aux_obssell');


    tableHtml =
    `
            <div style="display: flex; align-items: flex-start;"> <!-- Contenedor Flex (flecha al principio) -->
                <div style="margin-left: 20px;">&#8627;</div> <!-- Flecha desplazada un poco a la derecha -->
                </div>
            </div>
            <div class="col-xs-12 col-md-9 col-sm-12">
                <div class="col-xs-12 col-md-12 col-sm-12">
                    <label>Cod Prod: 
                        <a style="padding-left: 0px; display: inline-block;" class="btn-accion-tabla btn-sm tooltipsC" title="Acuerdo Técnico" onclick='genpdfAcuTec(${d.acuerdotecnico_id},${d.cliente_id},"")'>
                            ${d.producto_id}
                        </a>
                        <span style="font-weight: normal;">${d.producto_nombre}</span></label>
                    </label>
                </div>
            </div>
            <div class="col-xs-12 col-md-9 col-sm-12">
                <div class="col-xs-12 col-md-2 col-sm-2 text-right">
                    <label>Obs Extrusión:</label>
                </div>
                <div class="col-xs-12 col-md-10 col-sm-10">
                    <textarea name="obsext${d.id}" id="obsext${d.id}" class="form-control edit-obs" style="width: 250px;" placeholder="Observación" maxlength="100" fila="${d.id}" nameobsg="aux_obsext">${aux_obsext}</textarea>
                </div>
            </div>`
        if($("#impresora" + d.id).val() != "X"){
            tableHtml +=
            `
            <div class="col-xs-12 col-md-9 col-sm-12">
                <div class="col-xs-12 col-md-2 col-sm-2 text-right">
                    <label>Obs Impresion:</label>
                </div>
                <div class="col-xs-12 col-md-10 col-sm-10">
                    <textarea name="obsimp${d.id}" id="obsimp${d.id}" class="form-control edit-obs" style="width: 250px;" placeholder="Observación" maxlength="100" fila="${d.id}" nameobsg="aux_obsimp">${aux_obsimp}</textarea>
                </div>
            </div>
            `

        }
        if($("#selladora" + d.id).val() != "X"){
            tableHtml +=
            `
            <div class="col-xs-12 col-md-9 col-sm-12">
                <div class="col-xs-12 col-md-2 col-sm-2 text-right">
                    <label>Obs Sellado:</label>
                </div>
                <div class="col-xs-12 col-md-10 col-sm-10">
                    <textarea name="obssell${d.id}" id="obssell${d.id}" class="form-control edit-obs" style="width: 250px;" placeholder="Observación" maxlength="100" fila="${d.id}" nameobsg="aux_obssell">${aux_obssell}</textarea>
                </div>
            </div>`;
        }

    //console.log(tableHtml);
    // Devolver la tabla HTML
    return tableHtml;
    
}

function agregarFila(idTabla) {
    const tbody = document.querySelector(`#etapaprod${idTabla} tbody`);
    if (!tbody) return;

    // Si existe alguna fila 'nueva' sin guardar, no permitir agregar otra
    const existeSinGuardar = tbody.querySelector('tr[data-new]:not([data-guardado])');
    if (existeSinGuardar) {
        swal({
            text: "Debe guardar la última etapa antes de agregar una nueva.",
            icon: 'error',
            buttons: { confirm: "Aceptar" }
        }).then(() => {});
        return;
    }

    // quitar mensaje "sin etapas" si existe
    const filaVacia = document.querySelector(`#fila-vacia-${idTabla}`);
    if (filaVacia) filaVacia.remove();

    // id único para la fila nueva
    let aux_idep = `${idTabla}-new${Date.now()}`;

    //ajaxRequest(datatemp,ruta,'etapasfaltantesprod');

    let nuevaFila = `
        <tr id="fila-${aux_idep}" data-new="true">
            <td>
                <input type="text" id="epid${aux_idep}" name="epid${aux_idep}" 
                       class="form-control" placeholder="Cod etapa">
            </td>
            <td id="epnombre${aux_idep}" name="epnombre${aux_idep}"></td>
            <td></td>
            <td>
                <textarea id="epobs${aux_idep}" name="epobs${aux_idep}" 
                          class="form-control edit-obs" style="width: 250px;" 
                          placeholder="Observación" maxlength="100" 
                          fila="${idTabla}" nameobsg="aux_obsext"></textarea>
            </td>
            <td>
                <button type="button" class="btn btn-success btn-sm" onclick="guardarFila('${aux_idep}')">💾 Guardar</button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="cancelarFila('${aux_idep}', ${idTabla})">✖ Cancelar</button>
            </td>
        </tr>
    `;
    tbody.insertAdjacentHTML("beforeend", nuevaFila);
}

// -- guardarFila(aux_idep) (valida y marca la fila como guardada)
function guardarFila(aux_idep) {
    const inputId = document.querySelector(`#epid${aux_idep}`);
    const textareaObs = document.querySelector(`#epobs${aux_idep}`);
    const fila = document.querySelector(`#fila-${aux_idep}`);
    if (!fila) {
        swal({ text: "Fila no encontrada.", icon: 'error', buttons: { confirm: "Aceptar" } }).then(()=>{});
        return;
    }

    if (!inputId || !inputId.value.trim()) {
        swal({
            text: "Debe ingresar el código de la etapa (Columna 1).",
            icon: 'error',
            buttons: { confirm: "Aceptar" }
        }).then(() => { if (inputId) inputId.focus(); });
        return;
    }

    // Aquí puedes enviar la data al servidor vía AJAX/fetch. Ejemplo comentado:
    // fetch('/ruta/guardar-etapa', { method: 'POST', body: JSON.stringify({ etapaprod_id: inputId.value, observacion: textareaObs.value, ... }) })
    //   .then(res => res.json()).then(resp => { /* comprobar éxito */ })

    // --- Simulamos guardado exitoso en frontend ---
    // 1) transformar el input en texto en la celda de código
    const celdaCod = inputId.closest('td');
    const codigo = inputId.value.trim();
    celdaCod.innerHTML = codigo;

    // 2) marcar observación como readonly
    if (textareaObs) {
        textareaObs.setAttribute('readonly', 'true');
        textareaObs.classList.add('text-muted');
    }

    // 3) marcar fila como guardada y quitar data-new (opcional)
    fila.dataset.guardado = "true";
    fila.removeAttribute('data-new');

    // 4) deshabilitar botones de acción
    const btnGuardar = fila.querySelector('button.btn-success');
    const btnCancelar = fila.querySelector('button.btn-secondary');
    if (btnGuardar) btnGuardar.disabled = true;
    if (btnCancelar) btnCancelar.disabled = true;

    // 5) si tienes un catálogo para autocompletar nombre de etapa, aquí podrías buscar y llenar epnombre...
    // por ejemplo: document.querySelector(`#epnombre${aux_idep}`).innerText = buscarNombrePorId(codigo) || "";

    swal({
        text: "Etapa guardada correctamente ✅",
        icon: 'success',
        buttons: { confirm: "Aceptar" }
    }).then(() => {});
}

// -- cancelarFila(aux_idep, idTabla) (quita la fila nueva)
function cancelarFila(aux_idep, idTabla) {
    const fila = document.querySelector(`#fila-${aux_idep}`);
    if (fila) fila.remove();

    const tbody = document.querySelector(`#etapaprod${idTabla} tbody`);
    if (tbody && tbody.querySelectorAll('tr').length === 0) {
        // volver a mostrar el mensaje "Sin etapas"
        tbody.insertAdjacentHTML('beforeend', `<tr id="fila-vacia-${idTabla}"><td colspan="5" class="text-center text-muted">Sin etapas de producción</td></tr>`);
    }
}

// Aplicar el plugin numeric a los inputs dinámicos después de cada redibujado de la tabla
/* tabla.on('draw', function() {
    claseformatonumerico(".numerico",2);
    claseformatonumerico(".numerico3d",4);
    $('#tabla-data-factura th, #tabla-data-factura td').css('font-size', '12px');

});
 */
/* 

// Add event listener for opening and closing details
tabla.on('click', 'td.dt-control', function (e) {
    let tr = e.target.closest('tr');
    let row = table.row(tr);

    if (row.child.isShown()) {
        // This row is already open - close it
        row.child.hide();
        $(this).html('<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-right text-aqua" title="Mostrar Detalle"></i>');
    }
    else {
        // Open this row
        row.child(format(row.data())).show();
        $(this).html('<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-bottom text-aqua" title="Mostrar Detalle"></i>');
    }
}); */


function copiar_codprod(id,codintprod){
	//$("#myModalBuscarProd").modal('hide');
	//$("#myModal").modal('show');
	$('#myModalBuscarProd').modal('hide');
	let itemAct = $("#itemAct").val();
	//$("#producto_id" + itemAct).val(id);
	$("#vlrcodigo" + itemAct).val(id);
	//$("#vlrcodigo" + itemAct).blur();
	$("#qtyitem" + itemAct).focus();
	$("#qtyitem" + itemAct).select();
	llenarDatosProd($("#vlrcodigo" + itemAct));// buscarDatosProd($("#vlrcodigo" + itemAct));
	//console.log(arrayDatosProducto);
	//$("#cantM").focus();
}

function procesarRegOt(id,updatednum_at,otupdatednum_at) {
	let filaId = id; // O dinámico según el contexto
	let row = tabla.row('#fila' + filaId);

	if (!row.child.isShown()) {
		row.child(format(row.data())).show();

		// Opcional: cambia también el ícono de la celda td.dt-control si quieres
		$('#fila' + filaId).find('td.dt-control').html(
			'<i class="btn-accion-tabla btn-sm glyphicon glyphicon-triangle-bottom text-aqua" title="Mostrar Detalle"></i>'
		);
	}
    // Validar que la tabla de etapas de produccion tenga al menos un registro real.
    // Se excluye fila-vacia-{id} que es el placeholder "Sin etapas de producción".
    if ($('#etapaprod' + id + ' tbody tr').not('#fila-vacia-' + id).length === 0) {
        swal({
            title: `Falta incluir Informacion!`,
            text: "Debe asignar etapas de produccion.",
            buttons: {
                cancel: "Cancelar"
            },
            icon: 'warning',
        });
        return 0;
    }

    if(validarCamposRequeridos(id)){
        aux_apetapaprod = recogerEtapas(id);
        //return recogerEtapas(id);
        $("#aux_detalle" + id).on('click');
        var data = {
            otdet_id: id,
            nfila: id,
            modulo_id: 34,
            updatednum_at: updatednum_at,
            otupdatednum_at: otupdatednum_at,
            nombreobjeto: "bntaprobnv" + id,
            obs         : $("#obs" + id).val(),
            kgprod      : $("#kgprod" + id).attr("valor"),
            kgprodOriginal : $("#kgprod" + id).attr("valorOriginal"),
            kgprog      : $("#kgprog" + id).attr("valor"),
            statusCerrar_otDet : 0,
            /* extrusora : $("#extrusora" + id).val(),
            impresora : $("#impresora" + id).val(),
            selladora : $("#selladora" + id).val(),
            obsext: $("#producto_id" + id).attr("aux_obsext"),
            obsimp: $("#producto_id" + id).attr("aux_obsimp"),
            obssell: $("#producto_id" + id).attr("aux_obssell"), */
            prioridad : $("#prioridad" + id).val(),
            EtapasProduccion : aux_apetapaprod,
            _token: $('input[name=_token]').val()
        };
        //return recogerEtapas(data);
        ruta = '/otitemprogramacion/aprobar';
        mensaje = 'Aprobar';
        staobs = 0;
        //validarCampos(id);
        divPadre = $("#kgprod" + id);
        divPadre.removeClass("error");
        if(data.kgprod == 0){
            divPadre.addClass("error");
            swal({
                title: `Falta incluir Informacion!`,
                text: "Kg debe ser mayor a 0.",
                buttons: { cancel: "Cancelar" },
                icon: 'warning',
            });
            return 0;
        }
        /* Kilos por encima de lo enviado a programacion: AVISA, pero NO corta.
           Produccion puede necesitar programar mas kilos de los que llegaron
           desde "Enviar item OT a Programacion": los kg enviados se calculan
           con el ESPESOR DE PRODUCCION, menor que el del acuerdo tecnico, asi
           que el saldo en 0 no significa que ya no quede nada que programar
           (otdet 16: pedidos 837,00 / enviados 781,20 / programados 781,20).
           Antes esto cortaba con un error y el item se quedaba a la vista sin
           poder programarse nunca mas. El item se cierra A MANO, con el boton
           de cerrar programacion de su propia fila. El aviso se lanza mas
           abajo, junto al resto de los modales. */
        var aux_kgenvprog  = parseFloat($("#kgprod" + id).attr("kgenvprog") || 0);
        var aux_kgprogAcum = parseFloat($("#kgprog" + id).attr("valor") || 0);
        var aux_kgDisponible = aux_kgenvprog - aux_kgprogAcum;
        var aux_excedeEnviado = (data.kgprod > aux_kgDisponible + 0.001);

        /* if(validarDatos("extrusora" + id) == 0){
            return 0;
        }
        if(validarDatos("impresora" + id) == 0){
            return 0;
        }
        if(validarDatos("selladora" + id) == 0){
            return 0;
        } */
        // Crear una caja de texto para la observación y un contenedor para el mensaje de error

        data.kgprog = parseFloat(data.kgprog);
        data.kgprod = parseFloat(data.kgprod);
        data.kgprodOriginal = parseFloat(data.kgprodOriginal);
        //console.log(((data.kgprog + data.kgprod) >= data.kgprodOriginal));
        /* if((data.kgprog + data.kgprod) >= data.kgprodOriginal){
            swal({
                title: `¿Cerrar OtDet ${id} !?`,
                text: `Valor de Kilos Programados + Kilos Producción es mayor o igual a Kilos Producción Original.`,
                buttons: {
                    cancel: "Cancelar",
                    confirm: "Aceptar"
                },
                icon: 'warning',
            }).then((value) => {
                if (value) {
                    // Obtener el valor de la caja de texto de observaciones
                    //ajaxRequestGeneral(data, ruta, 'procesarDTE');
                }
            });
        }
        swal({
            title: `¿${mensaje}?`,
            text: "Esta acción no se puede deshacer!",
            buttons: {
                cancel: "Cancelar",
                confirm: "Aceptar"
            },
            icon: 'warning',
        }).then((value) => {
            if (value) {
                // Obtener el valor de la caja de texto de observaciones
                ajaxRequestGeneral(data, ruta, 'procesarDTE');
            }
        }); */
        /* Aviso de que se esta programando por encima de lo enviado. Sustituye
           al modal "¿Cerrar OtDet?" que se disparaba aqui cuando
           kgprog + kgprod >= kgprodOriginal y que, al Aceptar, mandaba
           statusCerrar_otDet = 1 y CERRABA EL ITEM SOLO. El cierre es manual,
           con el boton de cerrar programacion de la fila, asi que ese modal
           invitaba a cerrar justo el caso que debe quedar abierto.
           statusCerrar_otDet se queda en 0: el unico que lo manda en 1 es
           cerrarOpDet(), que es el boton de cerrar. */
        let promesa;

        if (aux_excedeEnviado) {
            promesa = swal({
                title: `Supera los kg enviados a programacion`,
                text: `Va a programar ${MASKLA(data.kgprod,2)} kg y el saldo enviado es ${MASKLA(aux_kgDisponible,2)} kg.\nKg enviados a prog.: ${MASKLA(aux_kgenvprog,2)} — Kg ya programados: ${MASKLA(aux_kgprogAcum,2)}\n¿Continuar?`,
                buttons: {
                    cancel: "Cancelar",
                    confirm: "Continuar"
                },
                icon: 'warning',
            });
        } else {
            // Sin exceso no hay nada que avisar: promesa ya resuelta en "si".
            promesa = Promise.resolve(true);
        }

        promesa.then((value) => {
            /* Cancelar el aviso ABORTA: antes el primer modal se cancelaba y
               el flujo seguia igual al "¿Aprobar?", asi que cancelar no
               servia de nada. */
            if (!value) { return; }
            return swal({
                title: `¿${mensaje}?`,
                text: "Esta acción no se puede deshacer!",
                buttons: {
                    cancel: "Cancelar",
                    confirm: "Aceptar"
                },
                icon: 'warning',
            }).then((valueAprob) => {
                if (valueAprob) {
                    ajaxRequestGeneral(data, ruta, 'procesarDTE');
                }
            });
        });
    }else{
        swal({
            title: `Falta incluir Informacion!`,
            text: "Debe completar los campos requeridos.",
            buttons: {
                cancel: "Cancelar"
            },
            icon: 'warning',
        });
        //return 0;
    }


}

/* mensajeError: solo lo usa la propia funcion al re-abrirse cuando el motivo
   quedo en blanco, para pintar el aviso DENTRO del mismo modal en vez de abrir
   un segundo swal encima (mismo patron que procesarReg en general.js). Las
   llamadas de la tabla siguen pasando tres parametros, sin cambio. */
function cerrarOpDet(id,updatednum_at,otupdatednum_at,mensajeError = '') {
	let filaId = id; // O dinámico según el contexto
	let row = tabla.row('#fila' + filaId);

    aux_apetapaprod = recogerEtapas(id);
    //return recogerEtapas(id);
    $("#aux_detalle" + id).on('click');
    var data = {
        otdet_id: id,
        nfila: id,
        modulo_id: 34,
        updatednum_at: updatednum_at,
        otupdatednum_at: otupdatednum_at,
        nombreobjeto: "bntaprobnv" + id,
        obs         : $("#obs" + id).val(),
        kgprod      : $("#kgprod" + id).attr("valor"),
        kgprodOriginal : $("#kgprod" + id).attr("valorOriginal"),
        kgprog      : $("#kgprog" + id).attr("valor"),
        statusCerrar_otDet : 1,
        _token: $('input[name=_token]').val()
    };
    //return recogerEtapas(data);
    ruta = '/otitemprogramacion/cerraropdet';
    mensaje = 'Cerrar OtDet';

    /* El motivo se guarda en otdetcerr.obs, que es varchar(100). El tope viaja
       como parametro y NO escrito a mano dentro de general.js: ese archivo lo
       comparten todas las pantallas y cada una guarda en una columna distinta. */
    var aux_maxlen = 100;

    /* return swal({
        title: `¿${mensaje}?`,
        text: "Esta acción no se puede deshacer!",
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
        icon: 'warning',
    }).then((value) => {
        if (value) {
            ajaxRequestGeneral(data, ruta, 'procesarDTE');
        }
    }); */

    var aux_prom = swal({
        title: `¿${mensaje}?`,
        text: "Esta acción no se puede deshacer!",
        icon: 'warning',
        /* Caja de varias lineas con contador, en vez del input de una sola
           linea de antes: no se alcanzaba a leer el motivo escrito y el tope
           de la columna se descubria al chocar con el. Se reutiliza la funcion
           que ya usa procesarReg; general.js NO se modifica. */
        content: createCustomContent(mensajeError, 1, aux_maxlen),
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
    }).then((value) => {
        /* Con un elemento DOM como content, swal devuelve true/null y no el
           texto: el motivo se lee del textarea, igual que en procesarReg. */
        if (!value) return;

        /* Los saltos de linea pasan a espacio: en 100 caracteres no cabe un
           parrafo y un salto dentro de la observacion descuadra los listados. */
        var observacion = document.getElementById('observacion').value
            .replace(/\s*[\r\n]+\s*/g, ' ').trim()
            /* Cinturon: maxlength frena al teclear y al pegar, pero no a un
               valor puesto por codigo. La columna es varchar(100) y con MySQL
               en modo estricto un texto mas largo aborta el guardado. */
            .substring(0, aux_maxlen);

        if (!observacion) {
            /* Se vuelve a abrir el mismo modal con el aviso dentro, en lugar de
               un segundo swal encima. La validacion de obligatorio no se relaja:
               sin motivo no se cierra. */
            cerrarOpDet(id, updatednum_at, otupdatednum_at, "El campo no puede quedar en blanco");
            return;
        }

        data.obs = observacion;
        ajaxRequestGeneral(data, ruta, 'procesarDTE');
    });

    /* El foco va aqui y no en una opcion del swal: 'onOpen' pertenece a
       sweetalert2 y esta pantalla carga sweetalert v2 (assets/js/sweetalert.min.js),
       que lo ignora y deja el cursor en el boton Aceptar. Con el input de antes
       la libreria enfocaba el campo sola; con un content propio ya no, asi que
       se repone al siguiente ciclo, cuando el modal ya esta en el documento. */
    setTimeout(function () {
        var aux_campo = document.getElementById('observacion');
        if (aux_campo) {
            aux_campo.focus();
        }
    }, 0);

    return aux_prom;
}

function recibirChange(aux_this) {
    //console.log(aux_this);
    //console.log(aux_this.id);
    validarDatos(aux_this.id);
}

function validarDatos(id){
    //divPadre = $("#" + id).closest("div");
    divPadre = $("#" + id);
    divPadre.removeClass("error");
    if($("#" + id).val() == 0){
        divPadre.addClass("error");
        swal({
            title: `Falta incluir Informacion!`,
            text: $("#"+ id).attr("data-nombre") + " debe ser mayor a 0.",
            buttons: {
                cancel: "Cancelar"
            },
            icon: 'warning',
        });
        return 0;
    }
    return 1;
}

function validarCamposRequeridos(id) {
	let esValido = true;

	if ($('#etapaprod' + id).length === 0) {
		swal({
			title: `Falta incluir Información`,
			text: "Mariquito.",
			icon: 'warning',
			buttons: { cancel: "Cancelar" }
		});
		return false;
	}

	$('.requerido' + id).each(function () {
		let $el = $(this);
		let valor = $.trim($el.val());
		let tipo = $el.prop('tagName').toLowerCase();

		// Limpia errores previos
		$el.removeClass('error-input');
		$el.closest('.bootstrap-select').removeClass('has-error');
		$el.next('.error-msg').remove();

		let campoInvalido = (
			valor === '' || valor === '0,00' || valor === '0.00' || valor === '0' ||
			(tipo === 'select' && $el.prop('selectedIndex') === 0)
		);

		if (campoInvalido) {
			esValido = false;

			// Aplica estilo visible al componente visual (selectpicker o normal)
			if ($el.hasClass('selectpicker')) {
				$el.closest('.bootstrap-select').addClass('has-error');
				if ($el.closest('.bootstrap-select').next('.error-msg').length === 0) {
					$el.closest('.bootstrap-select').after('<span class="error-msg">Este campo es obligatorio</span>');
				}
			} else {
				$el.addClass('error-input');
				$el.after('<span class="error-msg">Este campo es obligatorio</span>');
			}
		}
	});

	return esValido;
}

function activarLimpiezaCampoRequerido(idFila) {
	// Selecciona solo campos de esa fila
	$(document).on('input change', '.requerido' + idFila, function () {
		let $el = $(this);
		let valor = $.trim($el.val());
		let tipo = $el.prop('tagName').toLowerCase();

		let campoValido = (
			valor !== '' && valor !== '0' && valor !== '0.00' && valor !== '0,00' &&
			(tipo !== 'select' || $el.prop('selectedIndex') !== 0)
		);

		if (campoValido) {
			$el.removeClass('error-input');
			$el.next('.error-msg').remove();

			//if ($el.hasClass('selectpicker')) {
				$el.closest('.bootstrap-select').removeClass('has-error');
				$el.closest('.bootstrap-select').next('.error-msg').remove();
			//}
		}
	});
}

function recogerEtapas(idFila) {
    // idFila = 120 en tu ejemplo → #etapaprod120
    const etapas = $("#etapaprod" + idFila + " tbody tr").map(function () {
        const $tr = $(this);

        // 1) Código y nombre están en las dos primeras celdas
        const apsucetapaprod_id     = $.trim($tr.find("td:eq(0)").text());   // «1», «2», «3»…
        //const apsucetapaprod_id     = $.trim($tr.find("td:eq(0)").attr("apsucetapaprod_id"));   // «1», «2», «3»…
        const nombre  = $.trim($tr.find("td:eq(1)").text());   // «Programacion», «Mezclas»…

        // 2) Si hay <select>, tomamos su valor; si no existe vale 0
        const $select = $tr.find("select");
        const maquina_id = $select.length ? $select.val() : 0;

        // 3) Observación (puede venir vacía)
        const observacion = $.trim($tr.find("textarea").val() || "");
        return { apsucetapaprod_id, nombre, maquina_id, observacion };
    }).get();   // -> array de objetos plano
    return etapas;
}

// Variables de estado del modal (accesibles desde el handler del botón Guardar)
var _etapasAtId    = null; // acuerdotecnico_id activo en el modal
var _etapasOtdetId = null; // otdet_id que originó la apertura (para refrescar la fila)

/**
 * editaretapasprod — abre el modal de asignación de etapas.
 *
 * Hace GET a /acuerdotecnicoetapaprod/{id}/modal-data, que devuelve:
 *   - etapaprods: todas las etapas disponibles para el producto
 *   - seleccionadas: IDs de las ya asignadas (para pre-marcar los checkboxes)
 *
 * @param {number} acuerdotecnico_id  - ID del acuerdo técnico del producto
 * @param {number} otdet_id           - ID del otdet que inició la acción (para refrescar su fila)
 */
function editaretapasprod(acuerdotecnico_id, otdet_id) {
    _etapasAtId    = acuerdotecnico_id;
    _etapasOtdetId = otdet_id;

    // Limpiar contenido previo y mostrar cargando
    $('#modalEtapasProdBody').html('<p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Cargando etapas...</p>');
    $('#modalEtapasProdInfo').text('');
    $('#modalEtapasProd').modal('show');

    $.ajax({
        url  : '/acuerdotecnicoetapaprod/' + acuerdotecnico_id + '/modal-data',
        type : 'GET',
        success: function (resp) {
            // Info del producto en el encabezado del modal
            $('#modalEtapasProdInfo').html(
                '<strong>Producto:</strong> ' + resp.nombre_producto +
                ' &nbsp;|&nbsp; <strong>ID Prod:</strong> ' + resp.producto_id +
                ' &nbsp;|&nbsp; <strong>AT:</strong> ' + resp.at_id
            );

            if (resp.etapaprods.length === 0) {
                $('#modalEtapasProdBody').html(
                    '<p class="text-warning">No hay etapas de producción configuradas para este producto.</p>'
                );
                return;
            }

            // Una fila por etapa: casilla para incluirla y combo con la unidad en
            // que el producto sale de ella. La unidad es propia del producto: de
            // Sellado uno puede salir en metros y otro en rollos, aunque los dos
            // entren en kilos. La unidad de entrada no se pide: es la de salida de
            // la etapa anterior.
            /* Guardado para la regla de abajo: contar aparte solo se pide
               cuando la etapa entrega en kilos. */
            _unidadKgId = resp.unidad_kg_id;

            var htmlBody = '<p class="text-muted">Marque las etapas por las que pasa el producto e indique en qué unidad sale de cada una.</p>' +
                           '<table class="table table-condensed table-hover">' +
                           '<thead><tr>' +
                           '<th style="width:40px;"></th>' +
                           '<th>Etapa</th>' +
                           '<th>Sucursal</th>' +
                           '<th style="width:170px;">Unidad de salida <span class="text-danger">*</span></th>' +
                           '<th style="width:190px;">Contar también en' +
                               ' <i class="fa fa-question-circle text-muted"' +
                               ' title="Solo cuando la etapa entrega en kilos: anota cuántas unidades hay en esos kilos. Déjelo vacío si no hace falta."></i>' +
                           '</th>' +
                           '</tr></thead><tbody>';

            resp.etapaprods.forEach(function (e) {
                var id       = e.areaproduccionsucetapaprod_id;
                var marcada  = (resp.seleccionadas.indexOf(id) !== -1);
                // si ya tiene unidad configurada se respeta; si no, se sugiere la de la etapa
                var unidad   = e.unidadmedidasal_id || e.unidad_etapa_id || '';
                // la unidad en que se cuenta no se sugiere: o esta configurada o no se pide
                var unidadCant = e.unidadmedidacant_id || '';

                htmlBody += '<tr>' +
                    '<td><input type="checkbox" class="chkEtapaProd" value="' + id + '"' +
                        (marcada ? ' checked' : '') + '></td>' +
                    '<td>' + e.etapaprod_nombre + '</td>' +
                    '<td>' + e.sucursal_nombre + '</td>' +
                    '<td><select class="form-control input-sm selUnidadEtapa" data-etapa="' + id + '">' +
                        '<option value="">Seleccione...</option>';

                resp.unidades.forEach(function (um) {
                    htmlBody += '<option value="' + um.id + '"' +
                                (String(um.id) === String(unidad) ? ' selected' : '') + '>' +
                                um.nombre + '</option>';
                });

                htmlBody += '</select></td>';

                /* Segundo combo: en que unidad contar. Arranca vacio porque
                   la mayoria de las etapas no lo necesitan. */
                htmlBody += '<td><select class="form-control input-sm selUnidadCant" data-etapa="' + id + '">' +
                            '<option value="">— No se pide —</option>';

                resp.unidades.forEach(function (um) {
                    htmlBody += '<option value="' + um.id + '"' +
                                (String(um.id) === String(unidadCant) ? ' selected' : '') + '>' +
                                um.nombre + '</option>';
                });

                htmlBody += '</select></td></tr>';
            });

            htmlBody += '</tbody></table>';

            $('#modalEtapasProdBody').html(htmlBody);

            // dejar cada fila con el combo habilitado o no segun su unidad de salida
            $('.selUnidadEtapa').each(function () {
                aplicarReglaContarEn($(this).data('etapa'));
            });

        },
        error: function () {
            $('#modalEtapasProdBody').html(
                '<p class="text-danger">Error al cargar las etapas. Intente nuevamente.</p>'
            );
        }
    });
}

/* Id de la unidad Kgs, que llega con los datos del modal. */
var _unidadKgId = null;

/**
 * Habilita o no el combo "Contar también en" de una etapa.
 *
 * Solo se pide cuando la etapa entrega en kilos: si entrega en unidades, la
 * cantidad de salida YA son las unidades y no hay nada que contar aparte.
 * Al deshabilitarlo se limpia, para no dejar configurado algo que no se usa.
 */
function aplicarReglaContarEn(etapa_id) {
    var salida = $('.selUnidadEtapa[data-etapa="' + etapa_id + '"]').val();
    var $cant  = $('.selUnidadCant[data-etapa="' + etapa_id + '"]');

    if (!$cant.length) { return; }

    var esKg = (_unidadKgId !== null && String(salida) === String(_unidadKgId));

    if (esKg) {
        $cant.prop('disabled', false).attr('title', '');
    } else {
        $cant.val('').prop('disabled', true)
             .attr('title', 'Solo se pide cuando la etapa entrega en kilos.');
    }
}

/* La unidad de salida se puede cambiar despues de dibujado el modal, asi que
   la regla se vuelve a aplicar en cada cambio. */
$(document).on('change', '.selUnidadEtapa', function () {
    aplicarReglaContarEn($(this).data('etapa'));
});
/**
 * Handler del botón "Guardar etapas" del modal.
 *
 * Recoge los checkboxes marcados, hace POST a /actualizar-ajax,
 * y en éxito actualiza en memoria el detetapaprod_array de TODAS las filas
 * del DataTable que compartan el mismo acuerdotecnico_id (puede haber varias OTs
 * del mismo producto). Si la fila tiene el detalle expandido, lo re-renderiza.
 */
$('#btnGuardarEtapas').click(function () {
    // Recoger las etapas marcadas y la unidad de salida elegida en cada una
    var ids = [];
    var unidades = {};
    var cantidades = {};   // unidad en que contar, por etapa; vacia = no se pide
    var sinUnidad = 0;

    $('.chkEtapaProd:checked').each(function () {
        var id = $(this).val();
        var um = $('.selUnidadEtapa[data-etapa="' + id + '"]').val();
        var $cant = $('.selUnidadCant[data-etapa="' + id + '"]');
        ids.push(id);
        unidades[id] = um;
        /* Un combo deshabilitado -la etapa no entrega en kilos- no manda
           valor: asi no queda configurado algo que no se va a pedir. */
        cantidades[id] = $cant.prop('disabled') ? '' : ($cant.val() || '');
        if (!um) { sinUnidad++; }
    });

    // La unidad es obligatoria: sin ella no se puede saber que ingresa a la
    // bodega de la etapa ni que se descuenta de la anterior.
    if (sinUnidad > 0) {
        Biblioteca.notificaciones('Indique la unidad de salida en las ' + sinUnidad + ' etapa(s) marcadas que no la tienen.', 'Plastiservi', 'error');
        return;
    }

    // Deshabilitar el botón mientras se guarda para evitar doble clic
    var $btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

    $.ajax({
        url  : '/acuerdotecnicoetapaprod/' + _etapasAtId + '/actualizar-ajax',
        type : 'POST',
        data : { apsucetapaprod_id: ids, unidadmedidasal_id: unidades,
                 unidadmedidacant_id: cantidades, _token: $('input[name=_token]').val() },
        success: function (resp) {
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar etapas');

            if (resp.resp !== 1) {
                Biblioteca.notificaciones(resp.mensaje, 'Plastiservi', 'error');
                return;
            }

            $('#modalEtapasProd').modal('hide');
            Biblioteca.notificaciones(resp.mensaje, 'Plastiservi', 'success');

            // Actualizar en memoria TODAS las filas con el mismo acuerdotecnico_id.
            // Puede haber múltiples ítems de OTs distintas para el mismo producto.
            tabla.rows().every(function () {
                var rowData = this.data();
                if (rowData.acuerdotecnico_id != _etapasAtId) return;

                // rowData es referencia al objeto interno de DataTables: modificarlo
                // directamente actualiza el dato sin re-renderizar la fila (que destruiría
                // elementos personalizados como prioridad{id} y bntcerrarprog{id}).
                rowData.detetapaprod_array = resp.detetapaprod_array;

                // Si el detalle está expandido → re-renderizarlo con los datos nuevos
                if (this.child.isShown()) {
                    this.child(format(rowData)).show();
                }
            });
        },
        error: function () {
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar etapas');
            Biblioteca.notificaciones('Error de conexión al guardar.', 'Plastiservi', 'error');
        }
    });
});
