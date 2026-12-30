$(document).ready(function () {
	//Biblioteca.validacionGeneral('form-general');
	var screen = $('#loading-screen');
    configureLoadingScreen(screen);
	
	$('#tabla-data-productos').DataTable( {
        "language": {
			"decimal": ",",
			"emptyTable": "No hay información",
			"info": "Mostrando _START_ a _END_ de _TOTAL_ Registros",
			"infoEmpty": "Mostrando 0 to 0 of 0 Entradas",
			"infoFiltered": "(Filtrado de _MAX_ total registros)",
			"infoPostFix": "",
			"thousands": ".",
			"lengthMenu": "Mostrar _MENU_ registros",
			"loadingRecords": "Cargando...",
			"processing": "Procesando...",
			"search": "Buscar:",
			"zeroRecords": "Sin resultados encontrados",
			"paginate": {
				"first": "Primero",
				"last": "Ultimo",
				"next": "Siguiente",
				"previous": "Anterior"
			}

		},
		stateSave: false
	} );


	$('#tabla-data-productos tfoot th').each( function () {
        var title = $(this).text();
        $(this).html( '<input type="text" placeholder="Buscar '+title+'" />' );
    } );
 
    // DataTable
    var table = $('#tabla-data-productos').DataTable();
 
    // Apply the search
    table.columns().every( function () {
        var that = this;
 
        $( 'input', this.footer() ).on( 'keyup change clear', function () {
            if ( that.search() !== this.value ) {
                that
                    .search( this.value )
                    .draw();
            }
        } );
	} );
	
	$('#myModalpdf').on('show.bs.modal', function () {
		$('#myModalpdf .modal-body').css('height',$( window ).height()*0.75);
		});

	$('#myModalverpdf').on('show.bs.modal', function () {
		$('#myModalpdf .modal-body').css('height',$( window ).height()*0.75);
	});

	//*******************************************************************
	// Validar campos numericos de pantalla agregar_conveniosofitasa.php
    $('.numerico').numeric('.');
	$('.numerico4d').numeric('.');
    $('.numericoblanco').numeric('.');
    //*******************************************************************

	$(".numerico").blur(function(e){
		if($(this).attr('valor') != undefined){
			let aux_valorStr = $(this).val();
			let aux_valor = parseFloat(aux_valorStr) || 0;
			$(this).attr('valor',aux_valor == 0 ? '' : aux_valor);
			//$(this).val(MASK(0, $(this).val(), '-###,###,###,##0.00',1));
			if(aux_valor == 0){
				$(this).val('');
			}else{
				$(this).val(MASKLA($(this).val(),2));
			}
		}
	});
	$(".numerico").focus(function(e){
		if($(this).attr('valor') != undefined){
			$(this).val($(this).attr('valor'));
		}
	});

	$(".numerico4d").blur(function(e){
		if($(this).attr('valor') != undefined){
			$(this).attr('valor',$(this).val());
			$(this).val(MASK(0, $(this).val(), '-###,###,##0.0000',1));
		}
	});
	$(".numerico4d").focus(function(e){
		if($(this).attr('valor') != undefined){
			$(this).val($(this).attr('valor'));
		}
	});
	$(".numericoblanco").blur(function(e){
		if($(this).attr('valor') != undefined){
			$(this).attr('valor',$(this).val());
		}
	});
	
	$(".numericoblanco").focus(function(e){
		if($(this).attr('valor') != undefined){
			$(this).val($(this).attr('valor'));
		}
	});

	$("#espesor1M").blur(function(e){
		$("#espesorM").val($("#espesor1M").val());
	});
	$("#largoM").blur(function(e){
		$("#longM").val($("#largoM").attr('valor'));
	});
	
	$("#at_espesor").on("input", function () {
        // Reemplazar comas por puntos solo si no hay un punto ya presente
        if (!$(this).val().includes(".")) {
            $(this).val($(this).val().replace(/,/g, "."));
        }
		let valor = parseFloat($(this).val());
        
        // Si el valor es mayor a 1, se ajusta automáticamente a 1
        if (valor > 1) {
            $(this).val("1");
        }
		// Limitar la longitud a 5 caracteres
        if ($(this).val().length > 5) {
            $(this).val($(this).val().substring(0, 5));
        }
    });

    $("#at_espesor").on("keydown", function (event) {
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
    });

/*
 	$(".numerico").on({
		"focus": function (event) {
			$(event.target).select();
		},
		"keyup": function (event) {
		$(event.target).val(function (index, value ) {
			return value.replace(/\D/g, "")
				.replace(/([0-9])([0-9]{2})$/, '$1,$2')
				.replace(/\B(?=(\d{3})+(?!\d)\.?)/g, ".");
		});
		}
	});
*/

	$( ".modal" ).draggable({opacity: 0.80, handle: ".modal-header"});

	$('#tabla-data-grupocatprom tbody tr').on('mouseover', function() {
		var prod_ids = $(this).attr('producto_ids').split(',');
		prod_ids.forEach(function(prod_id) {
			$('.prod_id' + prod_id).addClass('highlight');
		});
	}).on('mouseout', function() {
		var prod_ids = $(this).attr('producto_ids').split(',');
		prod_ids.forEach(function(prod_id) {
			$('.prod_id' + prod_id).removeClass('highlight');
		});
	});
	//initValidarTexto();
	initValidarTextoXML();
});


function validacion(campo,tipo)
{
	var a=0;
	//columnas = $('#'+campo).parent().parent().attr("class");
	columnas = $('#'+campo).parent().attr("classorig");
	switch (tipo) 
	{ 
		case "texto": 
			codigo = document.getElementById(campo).value;
			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback check'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().children('span').hide();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
				return true;
			}

		break
		case "textootro": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			codigo = document.getElementById(campo).value;
			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback check'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().parent().children('span').hide();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
				return true;
			}

		break
		case "numerico": 
			//console.log($('#'+campo).prop('min'));
			codigo = document.getElementById(campo).value;
			cajatexto = document.getElementById(campo).value;
			var caract = new RegExp(/^[+]?([0-9]+(?:[\.][0-9]*)?|\.[0-9]+)$/);

			if( codigo == null || codigo==0 || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				if(caract.test(cajatexto) == false){
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
					$('#'+campo).parent().children('span').text("Solo permite valores numericos").show();
					$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
					$('#'+campo).focus();
					return false;
				}else
				{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
					$('#'+campo).parent().children('span').hide();
					$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
					return true;	
				}
			}
			case "numericootro": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			codigo = document.getElementById(campo).value;
			cajatexto = document.getElementById(campo).value;
			var caract = new RegExp(/^[0-9]+$/);

			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().parent().children('span').hide();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
				return true;

				/*
				if(caract.test(cajatexto) == false)
				{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().parent().attr("class", columnas+" has-error has-feedback");
					$('#'+campo).parent().parent().children('span').text("Solo permite valores numericos").show();
					$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
					$('#'+campo).focus();
					return false;
				}else
				{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().parent().parent().attr("class", columnas+" has-success has-feedback");
					$('#'+campo).parent().parent().children('span').hide();
					$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
					return true;				
				}
				*/
			}

		break 
		case "combobox": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			codigo = document.getElementById(campo).value;
			//alert($('#'+campo + ' option:selected').text());
			//alert(campo);
			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback check'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-success has-feedback");
				//$('#'+campo).parent().parent().children('span').hide();
				$('#'+campo).parent().parent().children('span').text("").show();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
				return true;
			}

		break
		case "comboboxmult": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			codigo = document.getElementById(campo).value;
			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback check'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().parent().children('span').hide();
				$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
				return true;
			}

		break 
		case "email": 
			cajatexto = document.getElementById(campo).value;
			var caract = new RegExp(/^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/);
			if( cajatexto == null || cajatexto.length == 0 || /^\s+$/.test(cajatexto) )
			{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
				$('#'+campo).focus();
				return false;
			}
			else
			{
				if(caract.test(cajatexto) == false)
				{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
					$('#'+campo).parent().children('span').text("Correo no valido").show();
					$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback'></span>");
					$('#'+campo).focus();
					return false;
				}else
				{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
					$('#'+campo).parent().children('span').hide();
					$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
					return true;				
				}
			} 
		break 
		case "number": 
			codigo = document.getElementById(campo).value;
			if( codigo == null || codigo.length == 0 || /^\s+$/.test(codigo) ) {
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
				$('#'+campo).parent().children('span').text("Campo obligatorio").show();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-remove form-control-feedback check'></span>");
				$('#'+campo).focus();
				return false;
			}else{
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().children('span').hide();
				$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");

				aux_respuesta = true;
				aux_valor = parseInt($('#'+campo).val(), 10);
				aux_min = parseInt($('#'+campo).attr("min1"), 10);
				aux_max = parseInt($('#'+campo).attr("max1"), 10);
				$("#glypcn"+campo).remove();
				$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
				$('#'+campo).parent().children('span').hide();
				if(aux_min !== undefined && aux_min !== null && aux_min !== ""){
					if(aux_valor < aux_min){
						$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
						$('#'+campo + "-error").parent().children('span').hide();
						$('#'+campo).parent().children('span').text("Por favor, escribe un valor mayor o igual a " + aux_min +  ".").show();
						$('#'+campo).focus();
						aux_respuesta = false;
					}else{
						$("#glypcn"+campo).remove();
						$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
						$('#'+campo).parent().children('span').hide();
						aux_respuesta = true;				
					}
				}
				if(aux_max !== undefined && aux_max !== null && aux_max !== ""){
					if(aux_valor > aux_max){
						$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
						$('#'+campo + "-error").parent().children('span').hide();
						$('#'+campo).parent().children('span').text("Por favor, escribe un valor menor o igual a " + aux_max +  ".").show();
						$('#'+campo).focus();
						aux_respuesta = false;
					}else{
						$("#glypcn"+campo).remove();
						$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
						$('#'+campo).parent().children('span').hide();
						aux_respuesta = true;				
					}
				}
				return aux_respuesta;


			}
/*
			aux_respuesta = true;
			aux_valor = parseInt($('#'+campo).val(), 10);
			aux_min = parseInt($('#'+campo).attr("min1"), 10);
			aux_max = parseInt($('#'+campo).attr("max1"), 10);
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
			$('#'+campo).parent().children('span').hide();
			if(aux_min !== undefined && aux_min !== null && aux_min !== ""){
				if(aux_valor < aux_min){
					$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
					$('#'+campo + "-error").parent().children('span').hide();
					$('#'+campo).parent().children('span').text("Por favor, escribe un valor mayor o igual a " + aux_min +  ".").show();
					$('#'+campo).focus();
					aux_respuesta = false;
				}else{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
					$('#'+campo).parent().children('span').hide();
					aux_respuesta = true;				
				}
			}
			if(aux_max !== undefined && aux_max !== null && aux_max !== ""){
				if(aux_valor > aux_max){
					$('#'+campo).parent().attr("class", columnas+" has-error has-feedback");
					$('#'+campo + "-error").parent().children('span').hide();
					$('#'+campo).parent().children('span').text("Por favor, escribe un valor menor o igual a " + aux_max +  ".").show();
					$('#'+campo).focus();
					aux_respuesta = false;
				}else{
					$("#glypcn"+campo).remove();
					$('#'+campo).parent().attr("class", columnas+" has-success has-feedback");
					$('#'+campo).parent().children('span').hide();
					aux_respuesta = true;				
				}
			}
			return aux_respuesta;
			*/
		break 
		default: 
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().attr("class", columnas+"");
			$('#'+campo).parent().children('span').hide();
			//$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon glyphicon-ok form-control-feedback'></span>");
			return true;				

	}
}

function quitarValidacion(campo,tipo)
{
	var a=0;
	//columnas = $('#'+campo).parent().parent().attr("class");
	columnas = $('#'+campo).parent().attr("classorig");
	switch (tipo) 
	{ 
		case "texto": 
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().attr("class", columnas);
			$('#'+campo).parent().children('span').hide();
			//$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
			return true;
		break 
		case "textootro": 
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().parent().attr("class", columnas);
			$('#'+campo).parent().parent().children('span').hide();
			$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
			return true;
		break 
		case "numerico": 
			codigo = document.getElementById(campo).value;
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().parent().attr("class", columnas);
			$('#'+campo).parent().children('span').hide();
			$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
			return true;

		break 
		case "numericootro": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			codigo = document.getElementById(campo).value;
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().parent().parent().attr("class", columnas);
			$('#'+campo).parent().parent().children('span').hide();
			$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
			return true;

		break 
		case "combobox": 
			columnas = $('#'+campo).parent().parent().attr("classorig");
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().parent().attr("class", columnas);
			$('#'+campo).parent().parent().children('span').hide();
			/*
			$('#'+campo).parent().parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
			*/
			return true;

		break 
		case "email": 
			$("#glypcn"+campo).remove();
			$('#'+campo).parent().parent().attr("class", columnas);
			$('#'+campo).parent().children('span').hide();
			$('#'+campo).parent().append("<span id='glypcn"+campo+"' class='glyphicon'></span>");
		break 
		default: 
		
	}
}


function quitarvalidacioneach(){
	$(".requeridos").each(function() {
		quitarValidacion($(this).prop('name'),$(this).attr('tipoval'));
	});
	blanquearcamposrequeridos();
}

function blanquearcamposrequeridos(){
	$(".requeridos").each(function() {
		$(this).val('');
	});
	$(".selectpicker").selectpicker('refresh');
}

function dgv(T,elemento)    //digito verificador
{
	var M=0,S=1;
	for(;T;T=Math.floor(T/10))
	S=(S+T%10*(9-M++%6))%11;
	//return S?S-1:'k';

	aux_digver=(S?S-1:'K');
	//var str = $("#rut").val(); 
    // Determinar qué valor usar para la validación
    var str;
    if (elemento) {
        if (typeof elemento === 'string') {
            // Si es un string, usarlo directamente
            str = elemento;
        } else if (elemento.val && typeof elemento.val === 'function') {
            // Si es un objeto jQuery con método val()
            str = elemento.val();
        } else if (elemento.value !== undefined) {
            // Si es un elemento DOM
            str = elemento.value;
        } else {
            // Fallback al elemento #rut
            str = $("#rut").val();
        }
    } else {
        // Si no se proporcionó elemento, usar el valor por defecto de #rut
        str = $("#rut").val();
    }
	aux_ultdig=(str.charAt(str.length - 1));
	if(aux_digver==aux_ultdig){
		return true;
	}
	return false;
 }


function formato_rut(rut)
{
	var sRut1 = rut.val();      //contador de para saber cuando insertar el . o la -
    var nPos = 0; //Guarda el rut invertido con los puntos y el guión agregado
    var sInvertido = ""; //Guarda el resultado final del rut como debe ser
    var sRut = "";
    for(var i = sRut1.length - 1; i >= 0; i-- )
    {
        sInvertido += sRut1.charAt(i);
        if (i == sRut1.length - 1 )
            sInvertido += "-";
        else if (nPos == 3)
        {
            sInvertido += ".";
            nPos = 0;
        }
        nPos++;
    }
    for(var j = sInvertido.length - 1; j>= 0; j-- )
    {
        if (sInvertido.charAt(sInvertido.length - 1) != ".")
            sRut += sInvertido.charAt(j);
        else if (j != sInvertido.length - 1 )
            sRut += sInvertido.charAt(j);
    }
	//Pasamos al campo el valor formateado
	//rut.value = sRut.toUpperCase();
	rut.val(sRut.toUpperCase());
}

function eliminarFormatoRut(rut){
    var rut1 = rut.val();
	var rutR = "";
    for(i=0; i<=rut1.length ; i++){
        if(!isNaN(rut1[i]) || rut1[i]=="K"){
            rutR = rutR + rut1[i]
        }
    }
    rut.val(rutR);
}


function llevarMayus(valor){
    //return valor.toUpperCase();
    valor.value = valor.value.toUpperCase();

}

function eliminarFormatoRutret(rut){
    var rut1 = rut;
	var rutR = "";
    for(i=0; i<=rut1.length ; i++){
        if(!isNaN(rut1[i]) || rut1[i]=="K"){
            rutR = rutR + rut1[i]
        }
	}
	return rutR;
}

//Llevar de milimetros a pulgadas 
function mmAPg(aux_valor){
	switch (aux_valor) {
		case "16":
			return '5/8"';
			break;
		case "20":
			return '1/2"';
			break;
		case "21.20":
			return '1/2"';
			break;
		case "25":
			return '3/8"';
			break;
		case "26.60":
			return '3/4"';
			break;
		case "32":
			return '1"';
			break;
		case "33.30":
			return '1"';
			break;
		case "40":
			return '1 1/4"';
			break;
		case "42":
			return '1 1/4"';
			break;
		case "48":
			return '1 1/2"';
			break;
		case "50":
			return '1 1/2"';
			break;
		case "60.20":
			return '2"';
			break;
		case "63":
			return '2"';
			break;
		case "72.80":
			return '2 1/2"';
			break;
		case "75":
			return '2 1/2"';
			break;
		case "88.70":
			return '3"';
			break;
		case "90":
			return '3"';
			break;
		case "110":
			return '4"';
			break;
		case "114.10":
			return '4"';
			break;
		case "125":
			return '4 1/2"';
			break;
		case "140":
			return '5"';
			break;
		case "160":
			return '6"';
			break;
		case "168":
			return '6"';
			break;
		case "180":
			return '7"';
			break;
		case "200":
			return '8"';
			break;
		case "218.70":
			return '8"';
			break;
		case "250":
			return '8"';
			break;
	default:
		return '';
	}
}

//FUNCIONES DE COTIZACION Y NOTA DE VENTA
function totalizarItem(aux_estprec){
	//console.log($("#unidadmedida_idM").val());
	if($("#unidadmedida_idM").val() == 7){
		$("#pesoM").val(1);
	}else{
		$("#pesoM").val($("#pesoM").attr('valorini'));
	}

	aux_precioini = $("#precioM").val();
	//console.log(aux_precioini);
	$("#precioM").attr("valor",$("#precioM").val());
	if($("#unidadmedida_idM").val() == 7){
		$("#pesoM").val(1);
	}
	if($("#pesoM").val()==0){
		aux_peso = 1;
	}else{
		aux_peso = $("#pesoM").val();
	}
	aux_tk = $("#cantM").val() * aux_peso;
	if(aux_estprec==1)
	{
		precioneto = $("#precionetoM").val();
		precio = $("#precioxkilorealM").val();
		//$("#precionetoM").val(Math.round(precioneto));
		$("#precioM").val(precio);
	}else{
		aux_staAT = $("#acuerdotecnico_id").val();
		aux_tipoProd = $("#tipoprodM").attr('valor');
		aux_UM = $("#unidadmedida_idM").val();
		if(aux_staAT > 0 || aux_tipoProd == 1){
			if(aux_UM != 7){
				$("#precioM").attr("valor",$("#precioM").val());
				aux_total = ($("#cantM").val() * $("#precionetoM").val()) * ($("#descuentoM").val());
				aux_total = Math.round(aux_total);
				//$("#subtotalM").val(MASK(0, aux_total.toFixed(2), '-#,###,###,##0.00',1));
				$("#subtotalM").val(MASKLA(aux_total.toFixed(2), 0));
				$("#subtotalM").attr('valor',aux_total.toFixed(2));
				if($("#pesoM").val()>0){
					/* $("#totalkilosM").prop("disabled", true);
					$("#totalkilosM").prop("readonly", true); */
					if($("#totalkilosM").attr("sta_modif") == 0){
						//$("#totalkilosM").val(MASK(0, aux_tk.toFixed(4), '-##,###,##0.00',1));
						$("#totalkilosM").val(MASKLA(aux_tk.toFixed(4), 0));
						$("#totalkilosM").attr('valor',aux_tk.toFixed(4));	
					}
				}
				if($("#totalkilosM").attr("sta_modif") == 1){
					if($("#totalkilosM").attr("valor") > 0 && $("#cantM").val() > 0){
						aux_peso = $("#totalkilosM").attr("valor") / $("#cantM").val();
						$("#pesoM").val(aux_peso);
						//console.log(aux_peso);
					}
				}
				if(aux_tipoProd == 1 && aux_peso == 0){
					/* $("#totalkilosM").removeAttr("disabled");
					$("#totalkilosM").removeAttr("readonly"); */
					$("#totalkilosM").val(0);
					$("#totalkilosM").attr('valor',0);
				}
				if($("#totalkilosM").attr("valor") > 0){
					aux_precioM = $("#subtotalM").attr("valor") / $("#totalkilosM").attr("valor");
					aux_precioM = Math.round(aux_precioM);
					//aux_precioM = aux_precioM.toFixed(2);
					if($("#precioM").attr("sta_modif") == 1){
						aux_subtotalM = $("#precioM").val() * $("#totalkilosM").attr("valor");
						aux_subtotalM = Math.round(aux_subtotalM);

						/* aux_subtotalM = aux_precioini * $("#totalkilosM").attr("valor")
						aux_subtotalM = Math.round(aux_subtotalM); */
						//$("#subtotalM").val(aux_subtotalM);
						$("#subtotalM").val(MASKLA(aux_subtotalM.toFixed(2), 0));
						$("#subtotalM").attr("valor",aux_subtotalM);
						aux_precionetoM = aux_subtotalM / $("#cantM").val();
						aux_precionetoM = aux_precionetoM.toFixed(2);
						$("#precionetoM").val(aux_precionetoM);
						$("#precionetoM").attr("valor",aux_precionetoM);
						/* $("#precioM").val(aux_precioini);
						$("#precioM").attr("valor",aux_precioini); */
					}else{
						aux_subtotalM = $("#cantM").val() * $("#precionetoM").val();
						//aux_subtotalM = aux_precioini * $("#totalkilosM").attr("valor")
						aux_subtotalM = Math.round(aux_subtotalM);
						//$("#subtotalM").val(aux_subtotalM);
						$("#subtotalM").val(MASKLA(aux_subtotalM.toFixed(2), 0));
						$("#subtotalM").attr("valor",aux_subtotalM);
						/* aux_precionetoM = aux_subtotalM / $("#cantM").val();
						aux_precionetoM = aux_precionetoM.toFixed(2);
						$("#precionetoM").val(aux_precionetoM);
						$("#precionetoM").attr("valor",aux_precionetoM); */
						aux_preciokg = aux_subtotalM / $("#totalkilosM").attr("valor");
						$("#precioM").val(aux_preciokg.toFixed(2));
						$("#precioM").attr("valor",aux_preciokg.toFixed(2));
					}
	
				}
				/* $("#precioM").attr("valor",aux_precioM);
				$("#precioM").val(aux_precioM); */
	
				return 0;
			}
		}
	
		precioneto = $("#precioM").val() * aux_peso;
		//$("#precionetoM").val(Math.round(precioneto));
		$("#descuentoM").val('1');
		$(".selectpickercot").selectpicker('refresh');
	}
		if($("#precionetoM").prop("disabled")){
			$("#precionetoM").val(precioneto);
		}else{
			$("#precionetoM").val(Math.round(precioneto));
		}	
	//alert(aux_peso);
	//console.log(aux_peso);
	if($("#pesoM").val()>0){	
		//$("#totalkilosM").val(MASK(0, aux_tk.toFixed(4), '-##,###,##0.00',1));
		$("#totalkilosM").val(MASKLA(aux_tk.toFixed(4), 0));
		$("#totalkilosM").attr('valor',aux_tk.toFixed(4));
	}else{
		//if($("#unidadmedida_idM option:selected").attr('value') == 7){
		if($("#unidadmedida_idM").val() == 7){
			aux_cant = MASK(0, $("#cantM").val(), '-#,###,###,##0.00',1);
			//$("#totalkilosM").val(aux_cant);
			$("#totalkilosM").val(MASKLA(aux_cant.toFixed(4), 0));
			$("#totalkilosM").attr('valor',$("#cantM").val());
		}else{
			if ($("#producto_idM").attr("acuerdotecnico_id") == 0){
				$("#totalkilosM").val("0,00");
				$("#totalkilosM").attr('valor','0.00');	
			}
		}
	}
	//aux_total = ($("#cantM").val() * aux_peso * $("#precioM").val()) * ($("#descuentoM").val());
	aux_total = ($("#cantM").val() * $("#precionetoM").val()) * ($("#descuentoM").val());
	aux_total = Math.round(aux_total);
	//$("#subtotalM").val(MASK(0, aux_total.toFixed(2), '-#,###,###,##0.00',1));
	$("#subtotalM").val(MASKLA(aux_total.toFixed(2), 0));
	$("#subtotalM").attr('valor',aux_total.toFixed(2));
	aux_precdesc = $("#precioM").val() * $("#descuentoM").val();
//	$("#precioM").val(MASK(0, aux_precdesc, '-##,###,##0.00',1));

	if($("#pesoM").val()>0 && $("#precioM").attr('preciokgini')>0){
		aux_preciounitarioini = Math.round($("#precioM").attr('preciokgini') * $("#pesoM").val());
		//console.log(aux_preciounitarioini);
		if(aux_preciounitarioini == $("#precionetoM").val()){
			aux_precdesc = $("#precioM").attr('preciokgini');
		}
	}

	$("#precioM").val(aux_precdesc);
	$("#precioM").attr('valor',aux_precdesc);
	//EN COMENTARIO DESDE EL 12/12/2023, PARA EVITAR QUE CAMBIE EL VALOR DE precionetoM
	aux_precioUnit = aux_precdesc * aux_peso;
	//$("#precionetoM").val(MASK(0, Math.round(aux_precioUnit), '-##,###,##0.00',1));
		if($("#precionetoM").prop("disabled")){
		$("#precionetoM").val(aux_precioUnit);
		$("#precionetoM").attr('valor',aux_precioUnit);
	}else{
		$("#precionetoM").val(Math.round(aux_precioUnit));
		$("#precionetoM").attr('valor',Math.round(aux_precioUnit));		
	}	
}

function insertarModificar(){
	if($("#aux_sta").val()=="1"){
		insertarTabla();
		//Si el producto es compuesto, insertar sus componentes, encomentario porque inicialmente se queria que se insertaran los componentes al agregar el producto padre
		/* aux_cantProdPadre = $("#cantM").val();
		aux_datosproducto.productocomps.forEach(function (item, index) {
			// Acceder al objeto producto
			if (item.producto) {
				limpiarInputOT();
				$("#producto_idM").val(item.producto.id);
				llenarPantallaProductoNew(item.producto)
				aux_cant = item.cant * aux_cantProdPadre;
				$("#cantM").val(aux_cant);
				$("#precionetoM").val(item.precioneto);
				$("#totalkilosM").val(aux_cant * item.peso);
				$("#precionetoM").blur();
				insertarTabla();
			}
		}); */
	}else{
		modificarTabla($("#aux_numfila").val());
	}
	$("#myModal").modal('hide');
}

function modificarTabla(i){
	$("#aux_sta").val('0');
	//alert($("#tipoprodM").attr('valor'));
	aux_botonAcuTec = '';
	if($("#tipoprodM").attr('valor') == 1) {
		//alert("1: " + $("#producto_idM").val() + ", 2: " + $("#producto_id" + $("#aux_numfila").val()).val());
		aux_botonAcuTec = ' <a class="btn-accion-tabla tooltipsC" title="Editar Acuerdo tecnico" onclick="crearEditarAcuTec('+ i +')">'+
		'<i id="icoat' + i + '" class="fa fa-cog text-red girarimagen"></i> </a>';
	}else{
		$("#acuerdotecnico"+i).val("null");
		$("#tipoprod"+i).val("");
	}
	if($("#producto_idM").val() != $("#producto_id" + $("#aux_numfila").val()).val()){
		let aux_productoId = $("#producto_idM").val();
		let aux_acuerdotecnicoId = $("#acuerdotecnico_id").val();
		let aux_clienteId = $("#cliente_id").val();
		if(aux_acuerdotecnicoId > 0){
			aux_productoId = `<a class="btn-accion-tabla btn-sm tooltipsC" title="" onclick="genpdfAcuTec(${aux_acuerdotecnicoId},${aux_clienteId},1)" data-original-title="Acuerdo Técnico PDF" aria-describedby="tooltip895039">
								${aux_productoId}
							</a>`;
		}
		$("#producto_idTDT"+i).html(aux_productoId + aux_botonAcuTec);
	}

	$("#producto_id"+i).val($("#producto_idM").val());
	$("#producto_idValor"+i).html($("#producto_idM").val());
	
	$("#codintprodTD"+i).html($("#codintprodM").val());
	$("#codintprod"+i).val($("#codintprodM").val());
	$("#cantTD"+i).html($("#cantM").val());
	$("#cant"+i).val($("#cantM").val());
	$("#nombreProdTD"+i).html($("#nombreprodM").val());
	$("#cla_nombreTD"+i).html($("#cla_nombreM").val());
	$("#diamextmmTD"+i).html($("#diamextmmM").val());
	$("#diamextmm"+i).val($("#diamextmmM").val());
/*
	$("#longTD"+i).html($("#longM").val());
	$("#long"+i).val($("#longM").val());
*/
	$("#longTD"+i).html($("#largoM").attr('valor'));
	$("#long"+i).val($("#largoM").attr('valor'));
	$("#ancho"+i).val($("#anchoM").attr('valor'));
	$("#largo"+i).val($("#largoM").attr('valor'));
	$("#espesorTD"+i).html($("#espesor1M").attr('valor'));
	$("#espesor"+i).val($("#espesor1M").attr('valor'));
	$("#obs"+i).val($("#obsM").val());
	$("#pesoTD"+i).html($("#pesoM").val());
	$("#peso"+i).val($("#pesoM").val());
	$("#tipounionTD"+i).html($("#tipounionM").val());
	$("#tipounion"+i).val($("#tipounionM").val());
	$("#descuentoTD"+i).html($("#descuentoM option:selected").html());
	$("#descuento"+i).val($("#descuentoM option:selected").attr('porc'));
	$("#descuentoval"+i).val($("#descuentoM option:selected").attr('value'));
	$("#preciounitTD"+i).html(MASKLA($("#precionetoM").attr('valor'),3) + precioUnitSinCostoInsumos(aux_datosproducto)); //$("#preciounitTD"+i).html(MASK(0, $("#precionetoM").attr('valor'), '-##,###,##0.00',1));
	$("#preciounit"+i).val($("#precionetoM").attr('valor'));
	aux_precioxkilo = $("#precioM").attr("valor");
	if($("#pesoM").val()==0)
	{
		aux_precioxkilo = 0; //$("#precioM").attr("valor");
		if($("#precioM").val()>0){
			aux_precioxkilo = $("#precioM").attr("valor");
		}

	}
	if($("#unidadmedida_idM option:selected").attr('value') == 7){
		aux_precioxkilo = $("#precioM").attr("valor");
	}else{

	}
	$("#precioxkiloTD"+i).html(MASKLA(aux_precioxkilo,0)); //$("#precioxkiloTD"+i).html(MASK(0, aux_precioxkilo, '-##,###,##0.00',1)); //$("#precioxkiloTD"+i).html(MASK(0, $("#precioM").val(), '-##,###,##0.00',1));
	$("#precioxkilo"+i).val(aux_precioxkilo);
	$("#totalkilosTD"+i).html(MASKLA($("#totalkilosM").attr('valor'),2)); //$("#totalkilosTD"+i).html(MASK(0, $("#totalkilosM").attr('valor'), '-##,###,##0.00',1));
	$("#totalkilos"+i).val($("#totalkilosM").attr('valor'));
	$("#totalkilos"+i).attr("valor",$("#totalkilosM").attr('valor'));
	$("#subtotalCFTD"+i).html(MASKLA($("#subtotalM").attr('valor'),0)); //$("#subtotalCFTD"+i).html(MASK(0, $("#subtotalM").attr('valor'), '-#,###,###,##0.00',1));
	$("#subtotal"+i).val($("#subtotalM").attr('valor'));
	$("#subtotal"+i).attr("valor",$("#subtotalM").attr('valor'));
	$("#subtotalSFTD"+i).html($("#subtotalM").attr('valor'));

	$("#unidadmedida_id"+i).val($("#unidadmedida_idM option:selected").attr('value'));
	$("#unidadmedida_nombreTD"+i).html($("#unidadmedida_idM option:selected").html());

	if($("#invmovtipo_idM")){
		$("#invbodega_idTXT"+i).html($("#invbodega_idM option:selected").html());
		$("#invbodega_idTD"+i).val($("#invbodega_idM").val());	
		$("#invmovtipo_idTXT"+i).html($("#invmovtipo_idM option:selected").html());
		$("#invmovtipo_idTD"+i).val($("#invmovtipo_idM").val());
		$("#cant"+i).attr('valor',$("#cantM").val());
		totalizarcantkg();
	}

	totalizar();
}

$("#btnGuardarM").click(function(event)
{
	event.preventDefault();
	//alert('entro');
	if(verificar())
	{
		//alert($("#aux_sta").val());
		
		aux_precioxkilo = parseFloat($("#precioM").attr('valor')); //parseFloat($("#precioM").val());
		aux_precioxkiloreal = parseFloat($("#precioxkilorealM").val());
		if(aux_precioxkilo<aux_precioxkiloreal){
			swal({
				title: 'Precio menor al valor en tabla. Desea continuar?',
				text: "",
				icon: 'warning',
				buttons: {
					cancel: "Cancelar",
					confirm: "Aceptar"
				},
			}).then((value) => {
				if (value) {
					
					insertarModificar();
				}
			});
		}else{
			insertarModificar();
		}

	}else{
		alertify.error("Falta incluir informacion");
	}
});

function totalizar(){
	total_neto = 0;
	total_kg = 0;
	total_cant = 0;
	$("#tabla-data tr .subtotal").each(function() {
		valor = $(this).html() ;
		valorNum = parseFloat(valor);
		total_neto += valorNum;
	});
	$("#tabla-data tr .subtotalkg").each(function() {
		//valor = $(this).html() ;
		valor = $(this).attr("valor");
		valor = valor.replace(/,/g, ""); //Elimina comas al valor con formato
		//alert(valor);
		valorNum = parseFloat(valor);
		total_kg += valorNum;
	});
	$("#tabla-data tr .subtotalcant").each(function() {
		//valor = $(this).html() ;
		valor = $(this).attr("valor");
		valor = valor.replace(/,/g, ""); //Elimina comas al valor con formato
		//alert(valor);
		valorNum = parseFloat(valor);
		if(isNaN(valorNum)){
			valorNum = 0;
		}
		total_cant += valorNum;
	});

	aux_totalkgform = MASKLA(total_kg,2); //MASK(0, total_kg, '-##,###,##0.00',1)
	aux_totalcantform = MASKLA(total_cant,2); //MASK(0, total_kg, '-##,###,##0.00',1)
	let aux_foliocontrol_id = "";
	aux_p = $("#foliocontrol_id").val();
	if($("#foliocontrol_id").val() === 'undefined' || $("#foliocontrol_id").val() == null){
		aux_foliocontrol_id = 1;
	}else{
		aux_foliocontrol_id = $("#foliocontrol_id").val();
	}
	if($("#dtefoliocontrol_id").val() == 5 || $("#dtefoliocontrol_id").val() == 6){
		if($("#tdfoliocontrol_id").val() == 7){
			aux_foliocontrol_id = 7;	
		}
	}
	if(aux_foliocontrol_id == 7){
		aux_porciva = 0;
		aux_iva = 0;
	}else{
		aux_porciva = $("#aux_iva").val();
		aux_porciva = parseFloat(aux_porciva);
		aux_iva = Math.round(total_neto * (aux_porciva/100));	
	}
	aux_total = total_neto + aux_iva;
	aux_netoform = MASKLA(total_neto,0); //MASK(0, total_neto, '-#,###,###,##0.00',1)
	aux_ivaform = MASKLA(aux_iva,0); //MASK(0, aux_iva, '-#,###,###,##0.00',1)
	aux_tdtotalform = MASKLA(aux_total,0); //MASK(0, aux_total, '-#,###,###,##0.00',1)
	
	//$("#tdneto").html(total_neto.toFixed(2));
	$("#Tcant").html(aux_totalcantform);
	$("#totalkg").html(aux_totalkgform);
	$("#tdneto").html(aux_netoform);
	$("#tdneto").attr("valor",total_neto);
	$("#tdiva").html(aux_ivaform);
	$("#tdtotal").attr("valor",aux_total);
	$("#tdtotal").html(aux_tdtotalform);

	$("#neto").val(total_neto);
	$("#iva").val(aux_iva);
	if(aux_total == 0){
		$("#total").val("");
		//$("tfoot").hide();
		$("#foottotal").hide();
		
	}else{
		$("#total").val(aux_total);
		//$("tfoot").show();
		$("#foottotal").show();
	}
	llenartablagrupocatprom();
}

function totalizardespacho(){
	total_neto = 0;
	total_kg = 0;

	$("#tabla-data tr .subtotal").each(function() {
		valor = $(this).html() ;
		//alert(valor);
		valorNum = parseFloat(valor);
		total_neto += valorNum;
	});
	
	$("#tabla-data tr .subtotalkg").each(function() {
		//valor = $(this).html() ;
		valor = $(this).attr("valor") ;
		valor = valor.replace(/,/g, ""); //Elimina comas al valor con formato
		//alert(valor);
		valorNum = parseFloat(valor);
		total_kg += valorNum;
	});
	//alert(total_neto);
	aux_totalkgform = MASKLA(total_kg,2); //MASK(0, total_kg, '-##,###,##0.00',1);
	//alert(aux_totalkgform);
	//alert(aux_totalkgform);
	aux_porciva = $("#aux_iva").val()
	aux_porciva = parseFloat(aux_porciva);
	aux_iva = Math.round(total_neto * (aux_porciva/100));
	aux_total = total_neto + aux_iva;
	aux_netoform = MASKLA(total_neto,0); //MASK(0, total_neto, '-#,###,###,##0.00',1);
	aux_ivaform = MASKLA(aux_iva,0); //MASK(0, aux_iva, '-#,###,###,##0.00',1);
	aux_tdtotalform = MASKLA(aux_total,0); //MASK(0, aux_total, '-#,###,###,##0.00',1);
	
	//$("#tdneto").html(total_neto.toFixed(2));
	$("#totalkg").html(aux_totalkgform);
	$("#tdneto").html(aux_netoform);
	$("#tdneto").attr("valor",total_neto);
	$("#tdiva").html(aux_ivaform);
	$("#tdtotal").attr("valor",aux_total);
	$("#tdtotal").html(aux_tdtotalform);

	$("#neto").val(total_neto);
	$("#iva").val(aux_iva);
	if(aux_total == 0){
		$("#total").val("");
	}else{
		$("#total").val(aux_total);
	}
}


$('.region_id').on('change', function () {
	llenarProvincia(this,0);
});

//VALIDACION DE CAMPOS
function limpiarInputOT(){
	$("#precioxkilorealM").val('');
	$("#producto_idM").val('');
	$("#codintprodM").val('');
	$("#nombreprodM").val('');
	$("#stockM").val('');
	$("#cantM").val('');
	$("#descuentoM").val('1');
	$("#totalkilosM").val('');
	$("#totalkilosM").attr('valor','0.00');
	$("#subtotalM").val('');
	$("#subtotalM").attr('valor','0.00');
	$("#cla_nombreM").val('');
	$("#diamextmmM").val('');
	$("#espesorM").val('');
	$("#longM").val('');
	$("#pesoM").val('');
	$("#tipounionM").val('');
	$("#precionetoM").val('');
	$("#precionetoM").attr('valor','0.00');
	$("#precioM").val('');
	$("#precioM").attr('valor','0.00');
	$("#anchoM").val('');
	$("#anchoM").attr('valor','');
	$("#largoM").val('');
	$("#largoM").attr('valor','');
	$("#espesor1M").val('');
	$("#espesor1M").attr('valor','');
	$("#obsM").val('');
	$("#stakilos").val('0');
	$("#tipoprodM").val('');
	$("#categoriaprod_id").val('');
	$("#acuerdotecnico_id").val('');
	
	if($("#invbodega_idM")){
		$("#invbodega_idM").empty();
	}
	if($("#invmovtipo_idM")){
		$("#invmovtipo_idM").val("");
	}
	$("#precioM").attr("sta_modif",0);
	$("#precionetoM").attr("sta_modif",0);

    $(".selectpickercot").selectpicker('refresh');
}

function verificar()
{
	var v1=0,v2=0,v3=0,v4=0,v5=0,v6=0,v7=0,v8=0,v9=0,v10=0,v11=0,v12=0,v13,v14=0;
	
	v7=validacion('unidadmedida_idM','combobox');
	v6=validacion('precionetoM','numerico');
	if($("#stakilos").val() == "1"){
		v5=validacion('totalkilosM','numerico');
		v4=validacion('precioM','numerico');	
	}
	v3=validacion('descuentoM','combobox');
	v2=validacion('cantM','numerico');
	v1=validacion('producto_idM','textootro');
	/* console.log("producto_idM: " + v1)
	console.log("cantM: " + v2)
	console.log("descuentoM: " + v3)
	console.log("precioM: " + v4)
	console.log("totalkilosM: " + v5)
	console.log("precionetoM: " + v6)
	console.log("unidadmedida_idM: " + v7) */

	if (v1===false || v2===false || v3===false || v4===false || v5===false || v6===false || v7===false || v8===false || v9===false || v10===false || v11===false || v12===false || v13===false || v14===false)
	{
		//$("#exito").hide();
		//$("#error").show();
		return false;
	}else{
		//$("#error").hide();
		//$("#exito").show();
		return true;
	}
}

function quitarverificar(){
	
	//quitarValidacion('producto_idM','texto');
	/*
	$(".requeridos").each(function() {
		quitarValidacion($(this).prop('name'),$(this).attr('tipoval'));
	});
*/
	quitarValidacion('descuentoM','combobox');
	quitarValidacion('cantM','texto');
	quitarValidacion('precioM','texto');
	quitarValidacion('precionetoM','texto');
	quitarValidacion('producto_idM','textootro');
	quitarValidacion('unidadmedida_idM','combobox');

	if($("#invbodega_idM")){
		quitarValidacion('invbodega_idM','combobox');
	}
	if($("#invmovtipo_idM")){
		quitarValidacion('invmovtipo_idM','combobox');
	}
}

function editarRegistro(i,aux_acuerdotecnicoId = 0){
	//alert($("#direccion"+i).val());
	//event.preventDefault();
	$("#producto_idM").prop("disabled", false);
	$("#btnbuscarproducto").prop("disabled", false);
	//console.log(aux_acuerdotecnicoId);
	if(aux_acuerdotecnicoId > 0){
		$("#producto_idM").attr("disabled", "disabled");
		$("#btnbuscarproducto").attr("disabled", "disabled");
		$("#totalkilosM").prop("disabled", true);
		$("#totalkilosM").prop("readonly", true);
	}
    limpiarInputOT();
	quitarverificar();
	$("#aux_sta").val('0');

	$("#aux_numfila").val(i);

	$("#producto_idM").val($("#producto_id"+i).val());
	//$("#producto_idM").blur();

	$("#precioxkilorealM").attr('valor',$("#precioxkiloreal"+i).val());
	$("#precioxkilorealM").val(MASK(0, $("#precioxkiloreal"+i).val(), '-##,###,##0.00',1));
	$("#codintprodM").val($.trim($("#codintprodTD"+i).html()));
	$("#nombreprodM").val($.trim($("#nombreProdTD"+i).html()));

	$("#cantM").val($("#cant"+i).val());
	$("#descuentoM").val($.trim($("#descuentoval"+i).val()));
	$("#precionetoM").attr('valor',$("#preciounit"+i).val());
	$("#precionetoM").val($("#preciounit"+i).val());
	//$("#precionetoM").val(MASK(0, $("#preciounit"+i).val(), '-##,###,##0.00',1));
	$("#precioM").attr('valor',$("#precioxkilo"+i).val());
	$("#precioM").val($("#precioxkilo"+i).val());
	//$("#precioM").val(MASK(0, $("#precioxkilo"+i).val(), '-##,###,##0.00',1));
	$("#totalkilosM").attr('valor',$("#totalkilos"+i).val());
	//$("#totalkilosM").val(MASK(0, $("#totalkilos"+i).val(), '-#,###,###,##0.00',1));
	aux_totalkilos = $("#totalkilos"+i).val();
	//$("#totalkilosM").val(MASKLA(aux_totalkilos.toFixed(4), 0));
	$("#totalkilosM").val(MASKLA(aux_totalkilos, 0));
	
	$("#subtotalM").attr('valor',$("#subtotal"+i).val());
	//$("#subtotalM").val(MASK(0, $("#subtotal"+i).val(), '-#,###,###,##0.00',1));
	$("#subtotalM").val(MASKLA($("#subtotal"+i).val(), 0));
	$("#cla_nombreM").val($.trim( $("#cla_nombreTD"+i).html() ));
	$("#tipounionM").val($("#tipounion"+i).val());
	$("#diamextmmM").val($("#diamextmm"+i).val());
	$("#espesorM").val($("#espesor"+i).val());
	$("#espesor1M").val($("#espesor"+i).val());
	$("#espesor1M").attr('valor',$("#espesor"+i).val());
	$("#longM").val($("#long"+i).val());
	$("#pesoM").val($("#peso"+i).val());
	$("#unidadmedida_idM").val($("#unidadmedida_id"+i).val());

	$("#anchoM").val($("#ancho"+i).val());
	$("#anchoM").attr('valor',$("#ancho"+i).val());
	$("#largoM").val($("#long"+i).val());
	$("#largoM").attr('valor',$("#long"+i).val());
	$("#obsM").val($("#obs"+i).val());
	$("#tipoprodM").val($("#tipoprod"+i).val());
	$("#tipoprodM").attr('valor',$("#tipoprod"+i).val())

	$("#invmovtipo_idM").val($("#invmovtipo_idTD"+i).val());
	aux_cliente_id = null;
	if($("#cliente_id").val()){
		aux_cliente_id = $("#cliente_id").val();
	}
	var data = {
		id: $("#producto_idM").val(),
		cliente_id : aux_cliente_id,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/producto/buscarUnProductoComp',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			if(respuesta['cont']>0){
				aux_datosproducto = respuesta;
				mostrardatosadUniMed(respuesta);
				$("#acuerdotecnico_id").val(respuesta['acuerdotecnico_id'])
				if($("#invbodega_idM")){
					llenarselectbodega(respuesta);
					//console.log(respuesta);
					llenarcampostockM(respuesta);
					$("#invbodega_idM").val($("#invbodega_idTD"+i).val());
					$("#invbodega_idM").selectpicker('refresh');
					$("#stakilos").val(respuesta['stakilos']);
				}
				$("#producto_idM").attr("acuerdotecnico_id",respuesta.acuerdotecnico_id ? respuesta.acuerdotecnico_id : 0);
				if(respuesta.acuerdotecnico_id != null){
					//console.log(respuesta["acuerdotecnico"]["at_unidadmedida_id"]);
					$("#unidadmedida_idM").val(respuesta["acuerdotecnico"]["at_unidadmedida_id"]);
					$("#at_unidadmedida_idM").val(respuesta["acuerdotecnico"]["at_unidadmedida_id"]);
					$(".selectpicker").selectpicker('refresh');
					$("#unidadmedida_idM").attr("disabled",true);
					$("#unidadmedida_idM").attr("readonly");
					if(respuesta["acuerdotecnico"]["at_peso"] > 0){
						$("#pesoM").val(respuesta["acuerdotecnico"]["at_peso"]);
					}
					
					$("#totalkilosM").prop("disabled", true);
					$("#totalkilosM").prop("readonly", true);
				}else{
					$("#unidadmedida_idM").attr("disabled",false);
					$("#unidadmedida_idM").attr("readonly",false);	
					$("#totalkilosM").prop("disabled", true);	
					$("#totalkilosM").prop("readonly", true);	
				}
				aux_peso = respuesta['peso'];
				aux_peso = aux_peso.toFixed(3);
				// Si tiene acuerdo técnico, valorini debe reflejar el at_peso realmente
				// mostrado en pesoM (arriba), no producto.peso — si no, totalizarItem()
				// restaura pesoM desde valorini y lo deja en 0 al perder foco precioM/precionetoM.
				if(respuesta.acuerdotecnico != null && respuesta.acuerdotecnico.at_peso > 0){
					aux_peso = respuesta.acuerdotecnico.at_peso;
				}
				$("#pesoM").attr('valorini',aux_peso);
				var acuerdotecnico = JSON.parse($("#acuerdotecnico" + i).val());
				//console.log(acuerdotecnico);
				if(acuerdotecnico != 0){
					$("#unidadmedida_idM").attr("disabled",true);
					$("#unidadmedida_idM").attr("readonly",true);
				}

				$(".selectpicker").selectpicker('refresh');
				activarCajasPreciokgUni();
			}
		}
	});

	$(".selectpicker").selectpicker('refresh');
    $("#myModal").modal('show');
}
function llenarComuna(obj,i){
	var data = {
        provincia_id: $(obj).val(),
        _token: $('input[name=_token]').val()
    };
    $.ajax({
        url: '/sucursal/obtComunas',
        type: 'POST',
        data: data,
        success: function (comuna) {
            $("#comuna_idM").empty();
            //$(".comuna_id").append("<option value=''>Seleccione...</option>");
            $.each(comuna, function(index,value){
                $("#comuna_idM").append("<option value='" + index + "'>" + value + "</option>")
            });
			$(".selectpicker").selectpicker('refresh');
			if(i>0){
				$("#comuna_idM").val($("#comuna_id"+i).val());
			}
			$(".selectpicker").selectpicker('refresh');
        }
    });
}
//FIN FUNCIONES DE COTIZACION Y NOTA DE VENTA


$(document).on("click", ".btngenpdfCot1", function(){
    fila = $(this).closest("tr");
	form = $(this);        
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfCOT(id,1);
});
function genpdfCOT(id,stareport,aux_venmodant = ""){ //GENERAR PDF COTIZACION
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	$('#contpdf').attr('src', '/cotizacion/'+id+'/'+stareport+'/exportPdfM');
	$("#myModalpdf").modal('show')
}


function genpdfNV(id,stareport,aux_venmodant = ""){ //GENERAR PDF NOTA DE VENTA
	$("#venmodant").val(""); //Ventana Modal Anterior
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	$('#contpdf').attr('src', '/notaventa/'+id+'/'+stareport+'/exportPdf');
	$("#myModalpdf").modal('show')
}

function genpdfGDI(id,stareport){ //GENERAR PDF GUIA DESPACHO INTERNA
	let queryString = '?timestamp=' + new Date().getTime();
	$('#contpdf').attr('src', '/guiadespint/'+id+'/'+stareport+'/exportPdf' + queryString);
	$("#myModalpdf").modal('show')
}

$(document).on("click", ".btngenpdfNV1", function(){
    fila = $(this).closest("tr");
	form = $(this);
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfNV(id,1);
});

$(document).on("click", ".btngenpdfNV2", function(){	
    fila = $(this).closest("tr");	        
	form = $(this);
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfNV(id,2);
});

$(document).on("click", ".btngenpdfINVMOV", function(){
    fila = $(this).closest("tr");
	form = $(this);
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfINVMOV(id,1);
});

$(document).on("click", ".btngenpdfINVENTSAL", function(){
    fila = $(this).closest("tr");
	form = $(this);
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfINVENTSAL(id,1);
});

$(document).on("click", ".btngenpdfPESAJE", function(){
    fila = $(this).closest("tr");
	form = $(this);
	if(form.attr('col')){
		id = fila.find('td:eq('+form.attr('col')+')').text();
	}else{
		id = fila.find('td:eq(0)').text();
	}
	genpdfPESAJE(id,1);
});

//San Bernardo //function genpdfSD(id,stareport){ //GENERAR PDF Solicitud de Despacho
function genpdfSD(id,stareport,aux_venmodant = ""){ //GENERAR PDF Solicitud de Despacho
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	$('#contpdf').attr('src', '/despachosol/'+id+'/'+stareport+'/exportPdf');
	$("#myModalpdf").modal('show')
}
function genpdfVPOD(id,stareport){ //GENERAR PDF Vista Previa Orden Despacho
	$('#contpdf').attr('src', '/despachosol/'+id+'/'+stareport+'/vistaprevODPdf');
	$("#myModalpdf").modal('show')
}


function genpdfOD(id,stareport,aux_venmodant = ""){ //GENERAR PDF Orden de Despacho
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}

	if($("#myModalTablaOD")){
		$("#myModalTablaOD").modal('hide');
	}
	$('#contpdf').attr('src', '/despachoord/'+id+'/'+stareport+'/exportPdf');
	$("#myModalpdf").modal('show')
}

function pdfSolDespPrev(id,stareport){ //GENERAR PDF Solicitud despacho previo
	$('#contpdf').attr('src', '/despachosol/'+id+'/'+stareport+'/pdfSolDespPrev');
	$("#myModalpdf").modal('show')
}

function genpdfODRec(id,stareport,aux_venmodant = ""){ //GENERAR PDF Orden de Despacho Rechazo
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}

	if($("#myModalTablaOD")){
		$("#myModalTablaOD").modal('hide');
	}
	$('#contpdf').attr('src', '/despachoordrec/'+id+'/'+stareport+'/exportPdf');
	$("#myModalpdf").modal('show')
}

function genpdfINVMOV(id,stareport){ //GENERAR PDF MOVIMIENTO DE INVENTARIO INVMOV
	var data = "?id=" + id +
    "&stareport="+stareport
	$('#contpdf').attr('src', '/invmov/exportPdf/' + data);
	$("#myModalpdf").modal('show')
}

function genpdfINVENTSAL(id,stareport){ //GENERAR PDF INVENTARIO ENTRADA SALIDA
	var data = "?id=" + id +
    "&stareport="+stareport
	$('#contpdf').attr('src', '/inventsal/exportPdf/' + data);
	//console.log($('#contpdf'));
	$("#myModalpdf").modal('show')
}

function genpdfPESAJE(id,stareport){ //GENERAR PDF PESAJE
	var data = "?id=" + id +
    "&stareport="+stareport
	$('#contpdf').attr('src', '/pesaje/exportPdf/' + data);
	//console.log($('#contpdf'));
	$("#myModalpdf").modal('show')
}
function genpdfCC(id, aux_venmodant, aux_slug) { // GENERAR PDF Muestra Control de Calidad
    aux_venmodant = aux_venmodant || "";
    aux_slug      = aux_slug      || "ver-pdf-muestra-cc";
    var data = {
        slug:   aux_slug,
        _token: $('meta[name="csrf-token"]').attr('content') || $('input[name=_token]').first().val()
    };
    $.ajax({
        url:  '/generales_valpermiso',
        type: 'POST',
        data: data,
        success: function (respuesta) {
            if (respuesta.resp) {
                $("#venmodant").val("");
                // Se ignora si ese modal no existe en la pantalla (mismo criterio que
                // verEtiquetaEtapaConPermiso): asi no queda un #venmodant imposible de restaurar.
                if (aux_venmodant !== "" && $("#" + aux_venmodant).length) {
                    $("#" + aux_venmodant).modal('hide');
                    $("#venmodant").val(aux_venmodant);
                }
                var queryString = '?timestamp=' + new Date().getTime();
                $('#contpdf').attr('src', '/ccregistmuestra/' + id + '/exportPdf' + queryString);
                $("#myModalpdf").modal('show');
            } else {
                swal({
                    title: respuesta.mensaje,
                    text:  respuesta.mensaje2,
                    icon:  'error',
                    buttons: { confirm: "Cerrar" }
                });
            }
        }
    });
}

// Ver etiqueta de etapa de producción (Reg. Prod.) en modal, con validación de permiso
// aux_venmodant: id de un modal anterior a ocultar mientras se ve la etiqueta (se
// restaura automáticamente al cerrar). Se ignora si no se pasa o si ese modal no existe.
function verEtiquetaEtapaConPermiso(opdetregprod_id, aux_slug, aux_venmodant) {
    aux_slug = aux_slug || "ver-etiqueta-registro-produccion";
    aux_venmodant = aux_venmodant || "";
    var csrf = $('meta[name="csrf-token"]').attr('content') || $('input[name=_token]').first().val();
    $.ajax({
        url:  '/generales_valpermiso',
        type: 'POST',
        data: { slug: aux_slug, _token: csrf },
        success: function (respuesta) {
            if (respuesta.resp) {
                /* #venmodant vive en generales/modalpdf.blade.php, no en el
                   parcial de la etiqueta: una pantalla puede traer la etiqueta
                   sin traer ese campo. Si faltara, el modal padre se ocultaria
                   y no volveria nunca, asi que se crea al vuelo -lo mismo que
                   ya hace la tarja con #venmodanttarja-. */
                if ($("#venmodant").length === 0) {
                    $('body').append('<input type="hidden" id="venmodant" value="">');
                }
                $("#venmodant").val("");
                if (aux_venmodant !== "" && $("#" + aux_venmodant).length) {
                    $("#" + aux_venmodant).modal('hide');
                    $("#venmodant").val(aux_venmodant);
                }
                $('#modalEtiquetaId').text('#' + opdetregprod_id);
                $('#ifrEtiquetaEtapa').attr('src', '/opdetregprodtempaprobsup/etiqueta-etapa/' + opdetregprod_id);
                /* Oculto mientras carga: si el lote anterior llevaba tarja, el
                   boton no puede quedar visible con SU id mientras se dibuja la
                   etiqueta del siguiente. Lo vuelve a mostrar
                   etiquetaEtapaCargada() si corresponde. */
                $('#btnTarjaPallet').removeData('lote').hide();
                $('#modalEtiquetaEtapa').modal('show');
            } else {
                swal({
                    title: respuesta.mensaje,
                    text:  respuesta.mensaje2,
                    icon:  'error',
                    buttons: { confirm: "Cerrar" }
                });
            }
        }
    });
}

// Imprimir etiqueta de etapa desde el iframe del modal (disponible globalmente)
if (typeof imprimirEtiquetaEtapa === 'undefined') {
    function imprimirEtiquetaEtapa() {
        var iframe = document.getElementById('ifrEtiquetaEtapa');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }
}

/* ------------------------------------------------- tarja de pallet (carta) */

/* Ver la tarja de pallet de un lote en su propio modal, con validacion de
   permiso. Mismo patron que verEtiquetaEtapaConPermiso(), pero con modal
   propio: la tarja es hoja carta y no cabe en el de la etiqueta, que mide
   440px porque contiene una etiqueta termica.

   aux_venmodant: id de un modal anterior a ocultar mientras se ve la tarja; se
   restaura al cerrar. Se guarda en #venmodanttarja y NO en #venmodant, que ya
   lo ocupa el modal de la etiqueta: si la tarja se abre desde la etiqueta, los
   dos niveles tienen que poder volver cada uno al suyo. */
function verTarjaPalletConPermiso(opdetregprod_id, aux_venmodant) {
    if (!opdetregprod_id) { return; }
    /* Si la pagina no incluyo el modal de la tarja, NO se oculta nada: el
       modal('show') sobre una seleccion vacia no hace nada, el modal padre
       quedaria escondido para siempre -nadie dispara su hidden.bs.modal- y la
       pantalla se queda en blanco con el fondo oscuro encima. Hoy solo lo usan
       vistas que si lo incluyen, pero hay 18 que incluyen el de la etiqueta y
       no este. */
    if ($('#modalTarjaPallet').length === 0) {
        swal({
            title: 'No se puede mostrar la tarja',
            text:  'Esta pantalla no tiene habilitada la vista de tarja de pallet.',
            icon:  'error',
            buttons: { confirm: 'Cerrar' }
        });
        return;
    }
    aux_venmodant = aux_venmodant || "";
    var csrf = $('meta[name="csrf-token"]').attr('content') || $('input[name=_token]').first().val();
    $.ajax({
        url:  '/generales_valpermiso',
        type: 'POST',
        data: { slug: 'ver-tarja-de-pallet', _token: csrf },
        success: function (respuesta) {
            if (respuesta.resp) {
                /* El campo oculto puede no existir en la pagina: se crea al vuelo
                   para no obligar a cada vista a declararlo. */
                if ($("#venmodanttarja").length === 0) {
                    $('body').append('<input type="hidden" id="venmodanttarja" value="">');
                }
                $("#venmodanttarja").val("");
                if (aux_venmodant !== "" && $("#" + aux_venmodant).length) {
                    /* Se marca que la etiqueta se cierra SOLO para dejar ver la
                       tarja: sin la marca, su hidden.bs.modal creeria que el
                       usuario la cerro, borraria el iframe y restauraria el
                       modal de mas abajo; al cerrar la tarja la etiqueta ya no
                       estaria, ni su contenido.
                       Se pone AQUI y no antes de pedir el permiso: si el permiso
                       se deniega o el ajax falla, la etiqueta se queda abierta y
                       marcada, y su cierre siguiente se tragaria la limpieza y
                       la restauracion del modal de mas abajo. */
                    if (aux_venmodant === 'modalEtiquetaEtapa') {
                        $('#modalEtiquetaEtapa').data('abriendotarja', 1);
                    }
                    $("#" + aux_venmodant).modal('hide');
                    $("#venmodanttarja").val(aux_venmodant);
                }
                /* El titulo NO lleva el id del registro: el usuario reconoce el
                   lote por su codigo OT-OP-Lote (2-2-11), no por el correlativo
                   interno. Se deja vacio y lo rellena tarjaPalletCargada() con el
                   <meta> de la hoja en cuanto el iframe termina de cargar. */
                $('#modalTarjaId').text('');
                $('#ifrTarjaPallet').attr('src', '/opdetregprodtempaprobsup/tarja-pallet/' + opdetregprod_id);
                $('#modalTarjaPallet').modal('show');
            } else {
                swal({
                    title: respuesta.mensaje,
                    text:  respuesta.mensaje2,
                    icon:  'error',
                    buttons: { confirm: "Cerrar" }
                });
            }
        },
        /* Sin esto el boton queda mudo ante un 500 o un corte de red: no pasa
           nada y el usuario vuelve a pulsar sin saber por que. */
        error: function () {
            swal({
                title: 'No se pudo abrir la tarja',
                text:  'Hubo un problema de conexión. Intente nuevamente.',
                icon:  'error',
                buttons: { confirm: 'Cerrar' }
            });
        }
    });
}

/* Se ejecuta cada vez que el iframe de la etiqueta termina de cargar. La
   propia etiqueta trae en un <meta> si su lote lleva tarja y si el usuario
   puede verla; de ahi sale el boton del pie. Hacerlo asi -y no con un
   parametro de quien abre el modal- es lo que hace que el boton aparezca en
   CUALQUIER pantalla que muestre la etiqueta: hay cuatro que asignan el src
   del iframe directamente, sin pasar por verEtiquetaEtapaConPermiso(). */
function etiquetaEtapaCargada() {
    var $btn = $('#btnTarjaPallet');
    /* Sin el modal de la tarja el boton no lleva a ninguna parte. */
    if ($btn.length === 0 || $('#modalTarjaPallet').length === 0) { return; }
    var aux_tarja = 0, aux_lote = '';
    try {
        var doc = this.contentDocument || (this.contentWindow && this.contentWindow.document);
        if (doc) {
            var m1 = doc.querySelector('meta[name="imprime-tarja"]');
            var m2 = doc.querySelector('meta[name="lote-id"]');
            aux_tarja = (m1 && m1.getAttribute('content') == '1') ? 1 : 0;
            aux_lote  = m2 ? m2.getAttribute('content') : '';
        }
    } catch (e) {
        /* La etiqueta se sirve del mismo origen, asi que esto no deberia pasar;
           si pasara, el boton no aparece y la etiqueta sigue funcionando igual. */
        aux_tarja = 0;
    }
    if (aux_tarja && aux_lote) {
        $btn.data('lote', aux_lote).show();
    } else {
        $btn.removeData('lote').hide();
    }
}

/* El enganche va DIRECTO sobre el iframe y no delegado en document: el evento
   'load' no burbujea, asi que $(document).on('load', '#ifr...') no se
   dispararia nunca. */
$(function () {
    var aux_ifr = document.getElementById('ifrEtiquetaEtapa');
    if (aux_ifr) {
        $(aux_ifr).off('load.tarja').on('load.tarja', etiquetaEtapaCargada);
    }
    /* Mismo enganche para la tarja: su titulo necesita el codigo de lote, que
       solo conoce la hoja servida dentro del iframe. */
    var aux_ifrt = document.getElementById('ifrTarjaPallet');
    if (aux_ifrt) {
        $(aux_ifrt).off('load.tarja').on('load.tarja', tarjaPalletCargada);
    }
});

/* Se ejecuta cada vez que el iframe de la tarja termina de cargar: toma el
   codigo OT-OP-Lote del <meta> de la hoja y lo pone en el titulo del modal.
   Si la hoja es la de "no disponible" (sin permiso o lote de otra sucursal) no
   trae el meta y el titulo se queda sin numero, que es lo correcto. */
function tarjaPalletCargada() {
    var aux_cod = '';
    try {
        var doc = this.contentDocument || (this.contentWindow && this.contentWindow.document);
        if (doc) {
            var m = doc.querySelector('meta[name="lote-codigo"]');
            aux_cod = m ? m.getAttribute('content') : '';
        }
    } catch (e) { aux_cod = ''; }
    $('#modalTarjaId').text(aux_cod);
}

/* El boton "Ver tarja" del pie del modal de la etiqueta. Oculta la etiqueta y
   abre la tarja; al cerrar la tarja vuelve la etiqueta, sin perder el modal que
   hubiera debajo de ella. */
function verTarjaPalletDesdeEtiqueta() {
    var aux_lote = $('#btnTarjaPallet').data('lote');
    if (!aux_lote) { return; }
    verTarjaPalletConPermiso(aux_lote, 'modalEtiquetaEtapa');
}

/* Alias corto para los listados que ya saben que el lote emite tarja. */
function abrirTarjaPallet(opdetregprod_id, aux_venmodant) {
    verTarjaPalletConPermiso(opdetregprod_id, aux_venmodant);
}

/* Imprimir la tarja desde el iframe del modal. El permiso lo volvio a comprobar
   el servidor al servir la hoja: un modal abierto no es un permiso. */
function imprimirTarjaPallet() {
    var iframe = document.getElementById('ifrTarjaPallet');
    if (iframe && iframe.contentWindow) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }
}

/* Al cerrar el modal de la tarja: limpiar el iframe y restaurar el modal que
   estaba abierto antes (la etiqueta, el detalle de CC, el que sea). */
$(document).on('hidden.bs.modal', '#modalTarjaPallet', function () {
    $('#ifrTarjaPallet').attr('src', 'about:blank');
    /* Sin esto, la siguiente tarja se abre mostrando el codigo de la anterior
       durante el instante que tarda en cargar el iframe. */
    $('#modalTarjaId').text('');
    var aux_ant = $("#venmodanttarja").val();
    if (aux_ant) {
        $("#venmodanttarja").val("");
        $("#" + aux_ant).modal('show');
    }
});

// Al cerrar el modal de etiqueta: limpiar el iframe y restaurar el modal anterior
// (si verEtiquetaEtapaConPermiso guardó uno en #venmodant al abrirlo).
$(document).on('hidden.bs.modal', '#modalEtiquetaEtapa', function () {
    /* Cierre temporal para mostrar la tarja: no se limpia nada y no se restaura
       el modal de abajo. La etiqueta vuelve sola cuando se cierre la tarja. */
    if ($(this).data('abriendotarja')) {
        $(this).removeData('abriendotarja');
        return;
    }
    $('#ifrEtiquetaEtapa').attr('src', 'about:blank');
    /* El boton de tarja se oculta al cerrar: si el siguiente lote que se abre no
       emite tarja, no puede quedar visible el del anterior. */
    $('#btnTarjaPallet').removeData('lote').hide();
    var aux_venmodant = $("#venmodant").val();
    if (aux_venmodant != "") {
        $("#venmodant").val("");
        $("#" + aux_venmodant).modal('show');
    }
});

function genpdfGD(id,nombre,aux_venmodant = "",aux_slug = "ver-pdf-guia-despacho"){ //GENERAR PDF Guia Despacho
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/generales_valpermiso',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			//console.log(respuesta);
			if(respuesta.resp){
				$("#venmodant").val("");
				if(aux_venmodant!=""){
					$("#" + aux_venmodant).modal('hide');
					$("#venmodant").val(aux_venmodant);
				}
				let id_str = id.toString();
				id_str = id_str.padStart(8, "0");
				let queryString = '?timestamp=' + new Date().getTime();
				$('#contpdf').attr('src', '/storage/facturacion/dte/procesados/DTE_T52FE'+id_str+nombre+'.pdf' + queryString);
				$("#myModalpdf").modal('show');
			}else{
				swal({
					title: respuesta.mensaje,
					text:  respuesta.mensaje2,
					icon: 'error',
					buttons: {
						confirm: "Cerrar",
					},
				}).then((value) => {
				});
			}
		}
	});
}

function genpdfFAC(id,nombre,aux_venmodant = "",aux_slug = "ver-pdf-factura"){ //GENERAR PDF Factura
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/generales_valpermiso',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			//console.log(respuesta);
			if(respuesta.resp){
				$("#venmodant").val("");
				if(aux_venmodant!=""){
					$("#" + aux_venmodant).modal('hide');
					$("#venmodant").val(aux_venmodant);
				}
				//let id_str = id.toString();
				//id_str = id_str.padStart(8, "0");
				//console.log(id);
				let queryString = '?timestamp=' + new Date().getTime();
				$('#contpdf').attr('src', '/storage/facturacion/dte/procesados/'+id+nombre+'.pdf' + queryString);
				$("#myModalpdf").modal('show');			
			}else{
				swal({
					title: respuesta.mensaje,
					text:  respuesta.mensaje2,
					icon: 'error',
					buttons: {
						confirm: "Cerrar",
					},
				}).then((value) => {
				});
			}
		}
	});
}

function genpdfNC(id,nombre,aux_venmodant = ""){ //GENERAR PDF Factura
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	let id_str = id.toString();
	id_str = id_str.padStart(8, "0");
	let queryString = '?timestamp=' + new Date().getTime();
	$('#contpdf').attr('src', '/storage/facturacion/dte/procesados/DTE_T61FE'+id_str+nombre+'.pdf' + queryString);
	$("#myModalpdf").modal('show');
}

function genpdfND(id,nombre,aux_venmodant = ""){ //GENERAR PDF Factura
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	let id_str = id.toString();
	id_str = id_str.padStart(8, "0");
	let queryString = '?timestamp=' + new Date().getTime();
	$('#contpdf').attr('src', '/storage/facturacion/dte/procesados/DTE_T56FE'+id_str+nombre+'.pdf' + queryString);
	$("#myModalpdf").modal('show');
}


$("#myModalpdf").on("hidden.bs.modal", function () {
	$('#contpdf').attr('src', 'about:blank');
});
$("#precionetoM").blur(function(event){
	if($("#pesoM").val()==0){
		if($("#unidadmedida_idM option:selected").attr('value') == 7){
			aux_preciokilo = $("#precionetoM").val();
		}
	}else{
		if($("#precionetoM").attr("sta_modif") == 1){
			aux_preciokilo = $("#precionetoM").val()/$("#pesoM").val();
			$("#precioM").val(aux_preciokilo.toFixed(2));
			$("#precioM").attr('valor',aux_preciokilo.toFixed(2));		
		}
	}
	totalizarItem(0);
});

//FUNCIONES VER DOCUMENTO ADJUNTO ODEN DE COMPRA
function verpdf2(nameFile,stareport,aux_venmodant = "",aux_slug = "ver-pdf-orden-de-compra"){ 
	if(nameFile==""){
		swal({
			title: 'Archivo Orden de Compra no se Adjuntó a la Nota de Venta.',
			text: "",
			icon: 'error',
			buttons: {
				confirm: "Cerrar",
			},
		}).then((value) => {
		});
	}else{
		var data = {
			slug: aux_slug,
			_token: $('input[name=_token]').val()
		};
		$.ajax({
			url: '/generales_valpermiso',
			type: 'POST',
			data: data,
			success: function (respuesta) {
				//console.log(respuesta);
				if(respuesta.resp){
					// Genera una cadena de consulta única utilizando la marca de tiempo actual
					let queryString = '?timestamp=' + new Date().getTime();
					// Concatena la cadena queryString de consulta al atributo src del iframe
					let aux_nameFile = "";
					let aux_folder = "";
					if(nameFile.includes("/")){
						aux_folder = nameFile.split("/")[0];
						aux_nameFile = nameFile.split("/")[1];
					}else{
						aux_nameFile = nameFile;
						aux_folder = "notaventa";	
					}
					$('#contpdf').attr('src', '/storage/imagenes/' + aux_folder + '/'+aux_nameFile + queryString);
					if((aux_nameFile.indexOf(".pdf") > -1) || (aux_nameFile.indexOf(".PDF") > -1) || (aux_nameFile.indexOf(".jpg") > -1) || (aux_nameFile.indexOf(".bmp") > -1) || (aux_nameFile.indexOf(".png") > -1) || (aux_nameFile.indexOf(".jpeg") > -1)){
						$("#venmodant").val("");
						if(aux_venmodant!=""){
							$("#" + aux_venmodant).modal('hide');
							$("#venmodant").val(aux_venmodant);
						}
						$("#myModalpdf").modal('show');
					}	
				}else{
					swal({
						title: respuesta.mensaje,
						text:  respuesta.mensaje2,
						icon: 'error',
						buttons: {
							confirm: "Cerrar",
						},
					}).then((value) => {
					});
				}
			}
		});
	}
	

}

//FUNCIONES VER DOCUMENTO ADJUNTO ODEN DE COMPRA
function verpdf3(nameFile,stareport,ruta,aux_venmodant = ""){ 
	if(nameFile==""){
		swal({
			title: 'Archivo Orden de Compra no se Adjuntó a la Nota de Venta.',
			text: "",
			icon: 'error',
			buttons: {
				confirm: "Cerrar",
			},
		}).then((value) => {
		});
	}else{
		var data = {
			slug: 'ver-pdf-orden-de-compra',
			_token: $('input[name=_token]').val()
		};
		$.ajax({
			url: '/generales_valpermiso',
			type: 'POST',
			data: data,
			success: function (respuesta) {
				//console.log(respuesta);
				if(respuesta.resp){
					// Genera una cadena de consulta única utilizando la marca de tiempo actual
					let queryString = '?timestamp=' + new Date().getTime();
					// Concatena la cadena queryString de consulta al atributo src del iframe
					if(ruta == ""){
						$('#contpdf').attr('src', '/storage/imagenes/notaventa/'+nameFile + queryString);
					}else{
						$('#contpdf').attr('src', '/storage/imagenes/' + ruta + '/'+nameFile + queryString);
					}
					if((nameFile.indexOf(".pdf") > -1) || (nameFile.indexOf(".PDF") > -1) || (nameFile.indexOf(".jpg") > -1) || (nameFile.indexOf(".bmp") > -1) || (nameFile.indexOf(".png") > -1)){
						$("#venmodant").val("");
						if(aux_venmodant!=""){
							$("#" + aux_venmodant).modal('hide');
							$("#venmodant").val(aux_venmodant);
						}
						$("#myModalpdf").modal('show');
					}	
				}else{
					swal({
						title: respuesta.mensaje,
						text:  respuesta.mensaje2,
						icon: 'error',
						buttons: {
							confirm: "Cerrar",
						},
					}).then((value) => {
					});
				}
			}
		});
	}
	

}

$('#myModalpdf').on('hidden.bs.modal', function (event) {
	aux_venmodant = $("#venmodant").val();
	if(aux_venmodant != ""){
		$("#" + aux_venmodant).modal('show');
	}
})

//

//FUNCIONES VER DOCUMENTO ADJUNTO RECHAZO ORDEN DESPACHO
function verdocadj(nameFile,carpera){
	if(nameFile==""){
		swal({
			title: 'Archivo no fue Adjuntado.',
			text: "",
			icon: 'error',
			buttons: {
				confirm: "Cerrar",
			},
		}).then((value) => {
		});
	}else{
		let queryString = '?timestamp=' + new Date().getTime();
		$('#contpdf').attr('src', '/storage/imagenes/' + carpera + '/'+nameFile + queryString);
		if((nameFile.indexOf(".pdf") > -1) || (nameFile.indexOf(".PDF") > -1) || (nameFile.indexOf(".jpg") > -1) || (nameFile.indexOf(".bmp") > -1) || (nameFile.indexOf(".png") > -1)){
			$("#myModalpdf").modal('show');
		}
	}
	

}

function listarorddespxNV(id,producto_id = null){
	var data = {
        id: id,
		producto_id : producto_id,
        _token: $('input[name=_token]').val()
    };
    $.ajax({
        url: '/despachoord/listarorddespxnv',
        type: 'POST',
        data: data,
        success: function (respuesta) {
			$("#tablalistarorddesp").html(respuesta.tabla);
			//$("#tablaconsulta").html(datos['tabla']);
			configurarTabla('#tabladespachoorddet');
			configurarTabla('#tablatrazabilidaddespachosol');
			aux_clic = `Nota de Venta: <a class="btn-accion-tabla btn-sm tooltipsC" onclick="genpdfNV(${id},1,'myModalTablaOD')" title="" data-original-title="Nota de venta ${id}">
                            ${id}
                        </a>`;
			$("#titulomyModalTablaOD").html(aux_clic);
			$("#myModalTablaOD").modal('show');
        }
    });
}

function configurarTablageneral(aux_tabla){
	$(aux_tabla).DataTable({
		'paging'      : true, 
		'lengthChange': true,
		'searching'   : true,
		'ordering'    : true,
		'info'        : true,
		'autoWidth'   : false,
		"order"       : [[ 0, "desc" ]],
		"language": {
			//"url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
			"url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
		}
	});    
}
let aux_datosproducto
$("#producto_idM").blur(function(){
	aux_datosproducto = null;
	codigo = $("#producto_idM").val();
	limpiarInputOT();
	$("#producto_idM").val(codigo);
	aux_sta = $("#aux_sta").val();
	if( !(codigo == null || codigo.length == 0 || /^\s+$/.test(codigo)))
	{
		//totalizar();
		aux_actionform = $("#form-general").attr("action");
		aux_mostrarTodo = 1; // BUSCO TODOS LOS PRODUCTOS
		if(typeof aux_actionform !== 'undefined' && aux_actionform.includes("notaventa")){
			aux_mostrarTodo = 0; // BUSCO SOLO LOS PRODUCTOS tipoprod = 0
		}
		aux_cliente_id = null;
		if($("#cliente_id").val()){
			aux_cliente_id = $("#cliente_id").val();
		}	
		var data = {
			id: $("#producto_idM").val(),
			cliente_id : aux_cliente_id,
			mostrarTodo : aux_mostrarTodo,
			_token: $('input[name=_token]').val()
		};
		$.ajax({
			url: '/producto/buscarUnProductoComp',
			type: 'POST',
			data: data,
			success: function (respuesta) {
				//console.log(respuesta);
				if(respuesta['cont']>0){
					$("#producto_idM").attr("acuerdotecnico_id",respuesta.acuerdotecnico_id ? respuesta.acuerdotecnico_id : 0);
					if(respuesta['estado'] == 0){
						// Si la pantalla permite inactivos (ej: inventsal), muestra advertencia y deja continuar
						if(typeof permitirProductoInactivo !== 'undefined' && permitirProductoInactivo){
							swal({
								title: 'Advertencia',
								text: "Producto existe pero está Inactivo. Puede continuar el registro.",
								icon: 'warning',
								buttons: { confirm: "Aceptar" },
							});
							aux_datosproducto = respuesta;
							llenarPantallaProductoNew(respuesta);
							return 0;
						}
						// En el resto del sistema bloquea el ingreso (comportamiento original)
						swal({
							title: 'Producto inactivo.',
							text: "Producto existe pero está Inactivo.",
							icon: 'error',
							buttons: {
								confirm: "Aceptar"
							},
						}).then((value) => {
							if (value) {
								//ajaxRequest(form.serialize(),form.attr('action'),'eliminarusuario',form);
								$("#producto_idM").focus();
							}
						});
						return 0;
					}
					//console.log(respuesta['nombre']);
					//console.log(respuesta);
					aux_datosproducto = respuesta;
					llenarPantallaProductoNew(respuesta);
					/* return 0;
					$("#nombreprodM").val(respuesta['nombre']);
					$("#codintprodM").val(respuesta['codintprod']);
					$("#cla_nombreM").val(respuesta['cla_nombre']);
					$("#diamextmmM").val(respuesta['diametro']);
					if(respuesta['espesor'] == 0){
						$("#espesorM").val('');
						$("#espesor1M").val('');
						$("#espesor1M").attr('valor','');
					}else{
						$("#espesorM").val(respuesta['espesor']);
						$("#espesor1M").val(respuesta['espesor']);
						$("#espesor1M").attr('valor',respuesta['espesor']);
					}
					$("#longM").val(respuesta['long']);
					if(respuesta['long'] == 0){
						$("#largoM").val('');
						$("#largoM").attr('valor','');
					}else{
						$("#largoM").val(respuesta['long']);
						$("#largoM").attr('valor',respuesta['long']);	
					}
					aux_peso = respuesta['peso'];
					aux_peso = aux_peso.toFixed(3);
					$("#pesoM").val(aux_peso);
					$("#pesoM").attr('valorini',aux_peso);
					$("#tipounionM").val(respuesta['tipounion']);
					$("#precioM").val(respuesta['precio']);
					$("#precioM").attr('valor',respuesta['precio']);
					$("#precioM").attr('preciokgini',respuesta['precio']);
					$("#precioxkilorealM").val(respuesta['precio']);
					$("#precioxkilorealM").attr('valor',respuesta['precio']);
					$("#precionetoM").val(respuesta['precioneto']);
					$("#precionetoM").attr('valor',respuesta['precioneto']);
					//alert(respuesta['precio']);

					$("#anchoM").val('');
					$("#anchoM").attr('valor','');
					if(respuesta['at_ancho'] != null){
						$("#anchoM").val(respuesta['at_ancho']);
						$("#anchoM").attr('valor',respuesta['at_ancho']);	
						$("#diamextmmM").val(respuesta['at_ancho']);
						$("#diamextmmM").attr('valor',respuesta['at_ancho']);	
					}
					if(respuesta['at_largo'] != null){
						$("#longM").val(respuesta['at_largo']);
						$("#longM").attr('valor',respuesta['at_largo']);	
						$("#largoM").val(respuesta['at_largo']);
						$("#largoM").attr('valor',respuesta['at_largo']);
					}
					if(respuesta['at_espesor'] != null){
						$("#espesorM").val(respuesta['at_espesor']);
						$("#espesorM").attr('valor',respuesta['at_espesor']);	
						$("#espesor1M").val(respuesta['at_espesor']);
						$("#espesor1M").attr('valor',respuesta['at_espesor']);
					}
					$("#obsM").val('');
					$("#tipoprodM").attr('valor',respuesta['tipoprod']);
					$("#stakilos").val(respuesta['stakilos']);
					$("#categoriaprod_id").val(respuesta['categoriaprod_id']);
					$("#acuerdotecnico_id").val(respuesta['acuerdotecnico_id']);
					aux_peso = respuesta['peso'];
					aux_peso = aux_peso.toFixed(3);
					if(respuesta.acuerdotecnico != null){
						if(respuesta["acuerdotecnico"]["at_peso"] > 0){
							$("#pesoM").val(respuesta["acuerdotecnico"]["at_peso"]);
						}
						$("#unidadmedida_idM").val(respuesta.acuerdotecnico.at_unidadmedida_id);
						$("#at_unidadmedida_idM").val(respuesta.acuerdotecnico.at_unidadmedida_id);	
					}else{
						$("#pesoM").val(aux_peso);
						$("#unidadmedida_idM").val(respuesta['unidadmedidafact_id']);
						$("#at_unidadmedida_idM").val(respuesta['at_unidadmedida_id']);	
					}

					if($("#pesoM").val()>0){
						$("#totalkilosM").prop("disabled", true);
						$("#totalkilosM").prop("readonly", true);
					}else
					activarCajasPreciokgUni();
					mostrardatosadUniMed(respuesta);
					llenarselectbodega(respuesta);

					llenarcampostockM(respuesta);

					$(".selectpicker").selectpicker('refresh');					
					//$("#cantM").change();
					quitarverificar();
					$("#producto_idM").keyup();
					$("#cantM").focus();
					totalizarItem(1);
					if($("#precionetoM").attr("valor")>0){
						$("#precionetoM").blur();
					} */
				}else{
					swal({
						title: 'Producto no existe.',
						text: "Presione F2 para buscar",
						icon: 'error',
						buttons: {
							confirm: "Aceptar"
						},
					}).then((value) => {
						if (value) {
							//ajaxRequest(form.serialize(),form.attr('action'),'eliminarusuario',form);
							$("#producto_idM").focus();
						}
					});
				}
			}
		});
	}
});

function validardatoscant(){
	validacion('producto_idM','textootro');
	//validacion('cantM','texto');
	validacion('precioM','texto');
	validacion('precionetoM','texto');
	validacion('unidadmedida_idM','combobox');

}

//AL HACER CLIC EN BOTON INCLUIR NUEVO PRODUCTO. COTIZACION NOTA DE VENTA ETC
$("#botonNewProd").click(function(event)
{
	$("#VerTodosProd").prop("checked",false);
	$("#lblVerTodosProd").prop("title","Clic para Ver todos los productos");
	$("#producto_idM").prop("disabled",false);
	$("#btnbuscarproducto").prop("disabled",false);
	clientedirec_id = $("#clientedirec_id").val();
	aux_rut = $("#rut").val();
	aux_sucursal = $("#sucursal_id option:selected").attr('value');
	if(aux_rut==""){
		mensaje('Debes Incluir RUT del cliente','','error');
		return 0;
	}else{
		if(aux_sucursal==""){
			mensaje('Debes Seleccionar una sucursal','','error');
			return 0;
		}else{
			//$("#tabla-data-productos").dataTable().fnDestroy();
			$('#tabla-data-productos tbody').html("");
			limpiarInputOT();
			quitarverificar();
			$("#aux_sta").val('1');
			$("#myModal").modal('show');
			$("#direccionM").focus();
		}
	}
});

//AL HACER CLIC EN BOTON INCLUIR NUEVO PRODUCTO. COTIZACION NOTA DE VENTA ETC, PRODUCTOS POR CLIENTE
$("#botonNewProdxCli").click(function(event)
{
	/*
	data = datos();
	$('#tabla-data-productos').DataTable().ajax.url( "productobuscarpage/" + data.data2 ).load();
*/
	clientedirec_id = $("#clientedirec_id").val();
	aux_rut = $("#rut").val();
	if(aux_rut==""){
		mensaje('Debes Incluir RUT del cliente','','error');
		return 0;
	}else{
		limpiarInputOT();
		quitarverificar();
		$("#aux_sta").val('1');
		$("#myModal").modal('show');
		$("#direccionM").focus();	
	}
});


function mostrardatosadUniMed(respuesta){
	if(respuesta['mostdatosad'] == 0){
		$(".mostdatosad1").css({'display':'none'});
		$(".mostdatosad0").css({'display':'block'});
	}else{
		$(".mostdatosad0").css({'display':'none'});
		$(".mostdatosad1").css({'display':'block'});
	}
	
	if(respuesta['mostunimed'] == 0){
		$("#mostunimed1").css({'display':'none'});
		$("#mostunimed0").css({'display':'block'});
	}else{
		$("#mostunimed0").css({'display':'none'});
		$("#mostunimed1").css({'display':'block'});
	}
	$("#unidadmedida_textoM").val(respuesta['unidadmedidanombre']);	
	$(".selectpicker").selectpicker('refresh');
}

$("#selectmultprod").click(function(event){

	//var cells = [];
	/*
	var rows = $("#tabla-data-productos").dataTable().fnGetData();
	for(var i=0;i<rows.length;i++)
	{
		//console.log(rows[i]);
		//console.log($(rows[i]).children());
		//$(rows[i]).children("td").each(function () {
		$(rows[i]).each(function () {
				console.log($(this).text());
		});
	}
	*/
});


function llenarlistaprod(i,producto_id){
	$("#divprodselec").show();
	aux_array = $("#productos").val();
	$("#productos").html("");
	for(var i = 0; i < aux_array.length; i++){
		$("#productos").append("<option value='" + aux_array[i] + "' selected>" + aux_array[i] + "</option>")
	}
	if(aux_array.indexOf(producto_id.toString()) == -1){
		$("#productos").append("<option value='" + producto_id + "' selected>" + producto_id + "</option>")
	}
	aux_array = $("#productos").val();
	aux_array = aux_array.sort((a,b) => parseInt(a) > parseInt(b) ? 1 : -1);
	$("#productos").html("");
	for(var i = 0; i < aux_array.length; i++){
		$("#productos").append("<option value='" + aux_array[i] + "' selected>" + aux_array[i] + "</option>")
	}
}

//ACEPTAR LOS PRODUCTOS SELECCIONADOS Y ASIGNAR EL VALOR AL CAMPO DE BUSQUEDA
$("#aceptarmbp").click(function(){
	$("#producto_idPxP").val($("#productos").val());
});

function addRemoveItemArray ( arr, item ) {
    var i = arr.indexOf( item.toString() );
    if(i !== -1){
		arr.splice( i, 1 );
	}else{
		arr.push(item);
	}
	return arr;
};



// formatea un numero según una mascara dada ej: "-$###,###,##0.00"
//
// elm   = elemento html <input> donde colocar el resultado
// n     = numero a formatear
// mask  = mascara ej: "-$###,###,##0.00"
// force = formatea el numero aun si n es igual a 0
//
// La función devuelve el numero formateado

function MASK(form, n, mask, format) {
	if (format == "undefined") format = false;
	if (format || NUM(n)) {
		dec = 0, point = 0;
		x = mask.indexOf(".")+1;
		if (x) { dec = mask.length - x; }

		if (dec) {
			n = NUM(n, dec)+"";
			x = n.indexOf(".")+1;
			if (x) { point = n.length - x; } else { n += "."; }
		} else {
			n = NUM(n, 0)+"";
		} 
		for (var x = point; x < dec ; x++) {
			n += "0";
		}
		x = n.length, y = mask.length, XMASK = "";
		while ( x || y ) {
			if ( x ) {
				while ( y && "#0.".indexOf(mask.charAt(y-1)) == -1 ) {
				if ( n.charAt(x-1) != "-")
					XMASK = mask.charAt(y-1) + XMASK;
				y--;
				}
				XMASK = n.charAt(x-1) + XMASK, x--;
			} else if ( y && "$0".indexOf(mask.charAt(y-1))+1 ) {
				XMASK = mask.charAt(y-1) + XMASK;
			}
			if ( y ) { y-- }
		}
	} else {
		XMASK="";
	}
	/*
	if (form) { 
		form.value = XMASK;
		if (NUM(n)<0) {
		form.style.color="#FF0000";
		} else {
		form.style.color="#000000";
		}
	}
	*/
	return XMASK;
}

  
// Convierte una cadena alfanumérica a numérica (incluyendo formulas aritméticas)
//
// s   = cadena a ser convertida a numérica
// dec = numero de decimales a redondear
//
// La función devuelve el numero redondeado

function NUM(s, dec) {
	for (var s = s+"", num = "", x = 0 ; x < s.length ; x++) {
		c = s.charAt(x);
		if (".-+/*".indexOf(c)+1 || c != " " && !isNaN(c)) { num+=c; }
	}
	if (isNaN(num)) { num = eval(num); }
	if (num == "")  { num=0; } else { num = parseFloat(num); }
	if (dec != undefined) {
		r=.5; if (num<0) r=-r;
		e=Math.pow(10, (dec>0) ? dec : 0 );
		return parseInt(num*e+r) / e;
	} else {
		return num;
	}
}

function mesanno(annomes){
    mes = annomes.substr(4,2);
    switch (mes) {
        case "01":
            mes = "Enero";
            break;
        case "02":
            mes = "Febrero";
            break;
        case "03":
            mes = "Marzo";
            break;
        case "04":
            mes = "Abril";
            break;
        case "05":
            mes = "Mayo";
            break;
        case "06":
            mes = "Junio";
            break;
        case "07":
            mes = "Julio";
            break;
        case "08":
            mes = "Agosto";
            break;
        case "09":
            mes = "Septiembre";
            break;
        case "10":
            mes = "Octubre";
            break;
        case "11":
            mes = "Noviembre";
            break;
        case "12":
            mes = "Diciembre";
            break;
    }
    resultado = mes + " " + annomes.substr(0,4);
    return resultado;
}

function annomes(mesanno){
    arraymesanno = mesanno.split(' ');
    switch (arraymesanno[0]) {
        case "Enero":
            mes = "01";
            break;
        case "Febrero":
            mes = "02";
            break;
        case "Marzo":
            mes = "03";
            break;
        case "Abril":
            mes = "04";
            break;
        case "Mayo":
            mes = "05";
            break;
        case "Junio":
            mes = "06";
            break;
        case "Julio":
            mes = "07";
            break;
        case "Agosto":
            mes = "08";
            break;
        case "Septiembre":
            mes = "09";
            break;
        case "Octubre":
            mes = "10";
            break;
        case "Noviembre":
            mes = "11";
            break;
        case "Diciembre":
            mes = "12";
            break;
    }
    resultado = arraymesanno[1] + mes;
    return resultado;
}


$("#unidadmedida_idM").change(function(){
	$("#totalkilosM").val("0,00");
	$("#totalkilosM").attr('valor','0.00');
	activarCajasPreciokgUni();
	totalizarItem(0);
});

function MASKLA(num,dec){
	//num = round(aux_cerodec,dec);
	//aux_num = new Intl.NumberFormat("de-DE").format(num);
	let aux_num = new Intl.NumberFormat("de-DE", {
		minimumFractionDigits: dec,
		maximumFractionDigits: dec
	  }).format(num);
	if(dec>0){
		aux_repcero = '0'.repeat(dec);
		if(aux_num.indexOf(",") == -1){
			aux_num = aux_num + ","+aux_repcero;
		}else{
			aux_num = aux_num + aux_repcero;
			aux_pos = aux_num.indexOf(",");
			aux_num = aux_num.substr(0,(aux_pos+1+dec));
		}	
	}
	return aux_num;
}

$(".selectpicker").selectpicker({
	noneSelectedText : "Seleccione...", // by this default "Nothing selected" -->will change to Please Select
	selectAllText : "Seleccionar todo",
	deselectAllText : "Borrar todo",
	noneResultsText: "No se encontraron resultados para {0}", // Texto cuando no hay coincidencias
	});

function fechaddmmaaaa(f){
	dia = f.getDate();
	d = dia.toString();
	d = d.padStart(2, 0);
	mes = f.getMonth();
	m = f.toLocaleString('es', { month: '2-digit' }); //mes.toString();
	m = m.padStart(2, 0);
	fecha = d + "/" + m + "/" + f.getFullYear();
	
	return fecha; 
}

function totalizarcantkg(){
	total_cant = 0;
	total_kg = 0;
	$("#tabla-data tr .subtotalcant").each(function() {
		valor = $(this).attr("valor"); //$(this).html() ;
		valorNum = parseFloat(valor);
		total_cant += valorNum;
	});
	$("#tabla-data tr .subtotalkg").each(function() {
		valor = $(this).attr("valor");
		valorNum = parseFloat(valor);
		total_kg += valorNum;
	});
	aux_totalkgform = MASKLA(total_kg,2); //MASK(0, total_kg, '-##,###,##0.00',1)
	aux_total_cant = MASKLA(total_cant,2); //MASK(0, total_neto, '-#,###,###,##0.00',1)
	aux_total = total_cant;
	//$("#tdneto").html(total_neto.toFixed(2));
	$("#tdtotalkg").html("<b>" + aux_totalkgform + "</b>");
	$("#tdtotalcant").html("<b>" + aux_total_cant + "</b>");

	if(aux_total == 0){
		$("#total").val("");
	}else{
		$("#total").val(aux_total_cant);
	}
}

$("#btnGuardarInvM").click(function(event)
{
	event.preventDefault();

	if(verificarlote())
	{
		//$("#invmovtipo_idM").val()
		aux_tipomov = $("#invmovtipo_idM option:selected").attr('tipomov');
		if($("#invbodega_idM").val() == "0"){
			swal({
				title: 'Bodega: ' + $("#invbodega_idM option:selected").attr("bodega_nombre"),
				text: "No permite movimiento de entrada o salida de inventario.",
				icon: 'info',
				buttons: {
					cancel: "Cerrar"
				},
			});
			return 0;
		}
		if(aux_tipomov < 0){
			var data = {
				producto_id : $("#producto_idM").val(),
				invbodega_id : $("#invbodega_idM").val(),
				tipo : 1,
				_token: $('input[name=_token]').val()
			};
			$.ajax({
				url: '/invbodegaproducto/consexistencia',
				type: 'POST',
				data: data,
				success: function (respuesta) {
					aux_stock = 0
					if(respuesta.cont>0){
						aux_stock = respuesta.stock.cant;
					}
					aux_cantM = $("#cantM").val();
					if(aux_stock >= aux_cantM){
						insertarModificar();
					}else{
						swal({
							title: 'Producto no tiene Stock suficiente.',
							text: "Bodega: " + $("#invbodega_idM option:selected").html() + "\nStock: " + aux_stock,
							icon: 'info',
							buttons: {
								confirm: "Aceptar"
							},
						}).then((value) => {
							if (value) {
								$("#cantM").focus();
							}
						});
	
					}
				}
			});
		}else{
			insertarModificar();
		}
	}else{
		alertify.error("Falta incluir informacion");
	}
});

function verificarlote(){
	aux_valido = true;
	$(".requeridos").each(function() {
		if($(this).prop('name')){
			//alert($(this).prop('name'));
			if(validacion($(this).prop('name'),$(this).attr('tipoval')) == false){
				aux_valido = false;
			}
		}
	});
	return aux_valido;

}

function llenarselectbodega(respuesta){
	if($("#invbodega_idM")){
		$("#invbodega_idM").empty();
		$.each(respuesta['bodegas'], function(id,value){
			//console.log(respuesta['bodegas'][id]);
			$("#invbodega_idM").append(`<option value="${respuesta['bodegas'][id].id}">${respuesta['bodegas'][id].nombre} ${respuesta['bodegas'][id].sucursal_nombre} / Stock: ${respuesta['bodegas'][id].stock}</option>`);
		});
		$.each(respuesta['bodegasPicking'], function(id,value){
			//console.log(respuesta['bodegas'][id]);
			$("#invbodega_idM").append(`<option value="0" bodega_nombre="${respuesta['bodegasPicking'][id]['invbodega'].nombre}">${respuesta['bodegasPicking'][id]['invbodega'].nombre} ${respuesta['bodegasPicking'][id]['invbodega']['sucursal'].nombre} / Stock: ${respuesta['bodegasPicking'][id].stock}</option>`);
		});
		$("#invbodega_idM").selectpicker('refresh');
	}	
}

// Handler de inputs de lotes de producción (lote-cant-input).
// Valida que el valor sea numérico y no exceda cant_disponible (data-max).
// Suma todos los lotes de la misma bodega y actualiza el input de bodega (readonly),
// luego llama a sumbod() para que el formulario actualice totales normalmente.
$(document).on('input', '.lote-cant-input', function() {
    var $input    = $(this);
    var ibpId     = $input.data('ibp');
    var nfila     = $input.data('nfila');
    var max       = parseFloat($input.data('max'))          || 0;
    var cantKgTot = parseFloat($input.data('cantkg-total')) || 0;

    // Eliminar caracteres no numéricos (permitir solo dígitos y punto)
    var raw = $input.val().replace(/[^0-9.]/g, '');
    var val = parseFloat(raw) || 0;

    // Capear al disponible del lote EN ESTA BODEGA
    if (val > max) { val = max; }
    if (val < 0)   { val = 0;  }

    /* Y capear al disponible GLOBAL del lote.
       Un mismo lote puede aparecer en varias bodegas -parte en Bodega y parte en
       Picking, por ejemplo- y cada fila traia su propio data-max con el
       disponible completo: entre las dos se podia cargar 400 cuando del lote solo
       quedaban 300. El tope de verdad es del lote, no de la fila, asi que se
       suma lo que ya tienen las OTRAS filas del mismo lote.
       Asi se puede repartir como se quiera -300 en una, o 200 y 100- pero nunca
       pasar del total. Si el input no trae data-max-lote (pantallas que aun no lo
       informan) no se aplica y todo sigue como antes. */
    var maxLote = parseFloat($input.data('max-lote'));
    var loteId  = $input.data('lote');
    if (!isNaN(maxLote) && loteId) {
        var otrasFilasLote = 0;
        $('.lote-cant-input[data-lote="' + loteId + '"]').not($input).each(function() {
            otrasFilasLote += parseFloat($(this).val()) || 0;
        });
        var margenLote = maxLote - otrasFilasLote;
        if (margenLote < 0) { margenLote = 0; }
        if (val > margenLote) { val = Math.round(margenLote * 100) / 100; }
    }

    // Capear tambien al STOCK REAL de la bodega: la suma de los lotes de una misma
    // bodega no puede superar lo que la bodega efectivamente tiene. El "disponible"
    // por lote se calcula sobre el historico del lote (producido - despachado) y
    // puede quedar por encima del stock real cuando el lote se movio entre bodegas,
    // asi que sin este tope se podia asignar mas de lo que hay.
    var stockBod = parseFloat($input.data('stock-bodega'));
    if (!isNaN(stockBod)) {
        var otrosLotes = 0;
        $('.lote-cant-input[data-ibp="' + ibpId + '"]').not($input).each(function() {
            otrosLotes += parseFloat($(this).val()) || 0;
        });
        var margen = stockBod - otrosLotes;
        if (margen < 0) { margen = 0; }
        if (val > margen) { val = Math.round(margen * 100) / 100; }
    }

    /* Tope por el SALDO DEL ITEM: entre todas las bodegas y todos los lotes no
       se puede pedir mas de lo que esa linea de la nota de venta tiene
       pendiente. Los topes de arriba miran cada parte -el disponible del lote,
       el stock de la bodega- pero ninguno el total: en un item de 200 se podian
       cargar 120 de un lote y 180 sin lote.
       El input que no trae data-max-item no se ve afectado. */
    var maxItem = parseFloat($input.data('max-item'));
    if (!isNaN(maxItem)) {
        var otrasDelItem = 0;
        $('.lote-cant-input[data-nfila="' + nfila + '"]').not($input).each(function() {
            otrasDelItem += parseFloat($(this).val()) || 0;
        });
        var margenItem = maxItem - otrasDelItem;
        if (margenItem < 0) { margenItem = 0; }
        if (val > margenItem) { val = Math.round(margenItem * 100) / 100; }
    }

    $input.val(raw === '' ? '' : val);

    // Calcular kg proporcional al valor asignado
    var kgAsignar = (max > 0) ? (val / max) * cantKgTot : 0;
    $input.next('input[type=hidden]').val(kgAsignar.toFixed(2));

    // Sumar todos los lotes de esta bodega → actualizar input bodega readonly
    var totalLotes = 0;
    $('.lote-cant-input[data-ibp="' + ibpId + '"]').each(function() {
        totalLotes += parseFloat($(this).val()) || 0;
    });
    var $bodInput = $('input.invcant[id$="-' + ibpId + '"]');
    $bodInput.val(totalLotes > 0 ? totalLotes : '');
    // Actualizar label visible en formedit (cantorddespF muestra <label> en vez de input)
    $('#cantorddespF' + ibpId + ' label').text(totalLotes > 0 ? totalLotes : 0);

    // Llamar sumbod() para actualizar cantsolTotal y subtotales del ítem
    if (nfila) {
        var y = nfila + '-' + ibpId;
        sumbod(nfila, y, 'SD', 1);
    }
});

// ── RECHAZO/DEVOLUCION de orden de despacho con trazabilidad de lote ──────────
// (vista despachoordrec/form). Solo actua cuando el item tiene lotes; si no los
// tiene, estos elementos no existen en el DOM y la pantalla funciona como siempre.
//
// Flujo: el operario marca UNA bodega destino (radio .bodrec-destino) e ingresa
// cuanto devuelve de cada lote (.lote-rec-input). La suma de los lotes se vuelca
// automaticamente en el input de esa bodega (que queda readonly) y las demas
// bodegas se dejan en blanco, evitando repartos ambiguos o duplicados.

// Vuelca la suma de los lotes de una fila en la bodega marcada como destino
function volcarLotesRecEnBodega(nfila) {
    var total = 0;
    $('.lote-rec-input[data-nfila="' + nfila + '"]').each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    var $destino = $('.bodrec-destino[data-nfila="' + nfila + '"]:checked');

    // Limpiar todas las bodegas de la fila
    $('.bodrec-cant[data-nfila="' + nfila + '"]').val('');

    if ($destino.length) {
        var ibpId = $destino.data('ibp');
        var $bod  = $('.bodrec-cant[data-nfila="' + nfila + '"][data-ibp="' + ibpId + '"]');
        $bod.val(total > 0 ? total : '');
        // Reutiliza la funcion existente para que los totales se actualicen igual que siempre
        if (typeof sumbodrec === 'function') {
            sumbodrec(nfila, nfila + '-' + ibpId);
        }
    }
}

// Cantidad devuelta por lote: valida y calcula kg proporcionales
$(document).on('input', '.lote-rec-input', function() {
    var $input    = $(this);
    var max       = parseFloat($input.data('max'))          || 0;
    var cantKgTot = parseFloat($input.data('cantkg-total')) || 0;

    // Solo digitos y punto decimal
    var raw = $input.val().replace(/[^0-9.]/g, '');
    var val = parseFloat(raw) || 0;

    // Capear a lo realmente despachado de ese lote
    if (val > max) { val = max; }
    if (val < 0)   { val = 0;  }
    $input.val(raw === '' ? '' : val);

    // Kg proporcionales al valor devuelto
    var kgAsignar = (max > 0) ? (val / max) * cantKgTot : 0;
    $input.next('input[type=hidden]').val(kgAsignar.toFixed(2));

    volcarLotesRecEnBodega($input.data('nfila'));
});

// Cambio de bodega destino: mueve el total a la bodega recien marcada
$(document).on('change', '.bodrec-destino', function() {
    volcarLotesRecEnBodega($(this).data('nfila'));
});

function sumbod(i,y,aux_orig,requiere_fabricacion = 0){
	//console.log("sumbod",i,y,aux_orig,requiere_fabricacion);
	aux_stockcant = parseFloat($("#stockcantTD" + y).html());
	if(aux_orig == "OD"){
		if($("#invcant" + y).attr("stadespsinstock") == "0"){
			if ($("#invcant" + y).val() > aux_stockcant){
				$("#invcant" + y).val(aux_stockcant);
			}
		}
		// CC Fase 8: cap adicional por lotes CC rechazados bloqueados
		var ccMax = parseFloat($("#invcant" + y).attr("data-cc-max"));
		if (!isNaN(ccMax) && parseFloat($("#invcant" + y).val()) > ccMax) {
			$("#invcant" + y).val(ccMax > 0 ? ccMax : "");
		}
	}
	if(aux_orig == "SD"){
		if(requiere_fabricacion == 1){
			if ($("#invcant" + y).val() > aux_stockcant){
				$("#invcant" + y).val(aux_stockcant);
			}
		}
	}

	/* Tope por lo que ESTA nota de venta puede tomar de la bodega.
	   El stock de una bodega incluye material reservado para otro cliente o ya
	   entregado a otra nota de venta: esta ahi, pero no es de quien esta
	   pickeando. Lo suyo -su reserva, la produccion que le asignaron- si cuenta,
	   por eso el tope no es el stock libre a secas.
	   La pantalla lo informa con data-max-tomar. El input que no lo trae -todas
	   las demas- no se ve afectado: el calculo de abajo sigue igual que siempre. */
	var aux_maxTomar = parseFloat($("#invcant" + y).attr("data-max-tomar"));
	if (!isNaN(aux_maxTomar) && (parseFloat($("#invcant" + y).val()) || 0) > aux_maxTomar) {
		$("#invcant" + y).val(aux_maxTomar > 0 ? aux_maxTomar : "");
	}
	totalSolDe = 0;
	totalSolDeStock = 0;
	$("#tabla-bod tr .bod" + i).each(function() {
		//SUMAR STOCK DISPONIBLE PARA EL APARTADO EN BODEGA SOLICITUD DE DESPACHO
		//SUMAR TOTAL UTILIZADO DE APARTADO DE BODEDA SOLICITUD DE DESPACHO
		if($(this).attr("nomabrbod") == "SolDe"){
			if($(this).val() == ""){
				valor = "0";
			}else{
				valor = $(this).val();
			}
			valorNum = parseFloat(valor);
			totalSolDe += valorNum;	
			if($(this).attr("stockvalororig") == ""){
				valor = "0";
			}else{
				valor = $(this).attr("stockvalororig");
			}
			valorNum = parseFloat(valor);
			totalSolDeStock += valorNum;	
		}
	});
	//console.log(totalSolDe);
	total = 0;
	$("#tabla-bod tr .bod" + i).each(function() {
		if($(this).val() == ""){
			valor = "0";
		}else{
			valor = $(this).val() ;
		}
		valorNum = parseFloat(valor);
		total += valorNum;
		//console.log("total",total);
		/*
		aux_saldo = parseFloat($("#saldocantOrigF" + i).html());
		if(total > aux_saldo){
			dif = aux_saldo - (total - valor);
			$(this).val(dif);			
			total = aux_saldo;
		}
		*/
	});
	if($("#invcant" + y).attr("nomabrbod") == "SolDe"){
		aux_saldo = parseFloat($("#saldocantOrigF" + i).html());
	}else{
		aux_saldo = parseFloat($("#saldocantOrigF" + i).html());
		aux_saldo = aux_saldo - totalSolDeStock + totalSolDe;
	}
	if(total > aux_saldo){
		if($("#invcant" + y).val() == ""){
			valor = "0";
		}else{
			valor = $("#invcant" + y).val() ;
		}
		dif = aux_saldo - (total - valor);
		if(dif <=0 ){
			$("#invcant" + y).val("");	
		}else{
			$("#invcant" + y).val(dif);
		}
		//console.log(dif);
		total = aux_saldo;
	}
	if(total < 0){
		total = 0;
	}

	aux_invcant = $("#invcant" + y).val();
	aux_invcant = parseFloat(aux_invcant);
	if(aux_invcant <= 0){
		$("#invcant" + y).val("")
	}
	$("#cantord" + i).val(total);
	$("#cantsol" + i).val(total);
	actSaldo(i);
}

function sumbodrec(i,y){
	total = 0;
	$("#tabla-bodrec tr .bodrec" + i).each(function() {
		if($(this).val() == ""){
			valor = "0";
		}else{
			valor = $(this).val() ;
		}
		valorNum = parseFloat(valor);
		total += valorNum;
		/*
		aux_saldo = parseFloat($("#saldocantOrigF" + i).html());
		if(total > aux_saldo){
			dif = aux_saldo - (total - valor);
			$(this).val(dif);			
			total = aux_saldo;
		}
		*/
	});
	//console.log(total);
	//aux_saldo = parseFloat($("#saldocantOrigF" + i).html());
	aux_saldo = parseFloat($("#cantTD" + i).html()) - parseFloat($("#cantorddespF" + i).html());
	//console.log(aux_saldo);
	//console.log(aux_saldo);
	if(total > aux_saldo){
		//console.log("entro");
		if($("#invcant" + y).val() == ""){
			valor = "0";
		}else{
			valor = $("#invcant" + y).val() ;
		}
		dif = aux_saldo - (total - valor);
		$("#invcant" + y).val(dif);
		//console.log(dif);
		total = aux_saldo;
	}

	$("#cantord" + i).val(total);
	actSaldo(i);
}

function crearEditarAcuTec(i){
	$("#at_certificados").val("");
	$('.scrollg').animate({

		scrollTop: 0

	}, 2000);

	$("#at_claseprod_id").empty();
    $("#at_claseprod_id").append("<option value=''>Seleccione...</option>");
    //alert($(this).val());
	var palabraEnVariable = $("#nombreProdTD"  + i).attr("categoriaprod_nombre");
	var palabraBuscada = "Film Stretch";
	//console.log(palabraEnVariable + " - " + palabraBuscada);
	// Convertir ambas palabras a minúsculas antes de comparar
	if (palabraEnVariable.toLowerCase().includes(palabraBuscada.toLowerCase())) {
		// Agregar una clase al elemento
		$("#at_formatofilm").addClass("valorrequerido");
		$("#div_at_formatofilm").css('display','block');
		$("#at_formatofilm").val("");
	} else {
		// Eliminar una clase del elemento
		$("#at_formatofilm").removeClass("valorrequerido");
		$("#div_at_formatofilm").css('display','none');
		$("#at_formatofilm").val("0");
	}
    var data = {
        categoriaprod_id: $("#producto_idTDT" + i).attr("categoriaprod_id"),
        _token: $('input[name=_token]').val()
    };
    $.ajax({
        url: '/producto/obtClaseProd',
        type: 'POST',
        data: data,
        success: function (claseprod) {
            for (i = 0; i < claseprod.length; i++) {
                $("#at_claseprod_id").append("<option value='" + claseprod[i].id + "'>" + claseprod[i].cla_nombre + "</option>");
            }
			if(acuerdotecnico){
				$("#at_claseprod_id").val(acuerdotecnico["at_claseprod_id"]);
			}
			$(".selectpicker").selectpicker('refresh');
            /*
            $.each(claseprod, function(index,value){
                $(".claseprod_id").append("<option value='" + index + "'>" + value + "</option>")
            });
            */
        }
    });


	$(".selectpicker").selectpicker('refresh');
	$("#aux_numfilaAT").val(i);
	$(".form_acutec").each(function(){
		$(this).val("");
		//alert($(this).attr('name'));
		if($(this).attr('name') == "at_certificados"){
			$(this).val([]);
		}
	});
	if (palabraEnVariable.toLowerCase().includes(palabraBuscada.toLowerCase())) {
		$("#at_formatofilm").val("");
	} else {
		$("#at_formatofilm").val("0");
	}

	var acuerdotecnicoValAt = JSON.parse($("#acuerdotecnico" + i).val());
	$.ajax({
		url: '/acuerdotecnico/obtenerCamposValidacion',
		type: 'GET',
		data: { codigo_id: 2 },
		success: function(data) {
			var html = '';
			var html1 = '';
			data.forEach(function(item) {
				//console.log(item.cvalatdets);
				html1 += `                        
						<div class="row">
							<div class="box box-primary">
								<div class="box-header with-border">
									<h3 class="box-title">${item.nombre}</h3>
								</div>
								<div class="box-body">
									<div class="row">`;
				item.cvalatdets.forEach(function(cvalatdet) {
					//console.log(cvalatdet.nombre);
					aux_valorBlanco = "";
					aux_valorSi = "";
					aux_valorNo = "";

					for (const property in acuerdotecnicoValAt) {
						//console.log(acuerdotecnicoValAt);
						if((property == `at_cvalatdet${cvalatdet.id}`)){
							if(acuerdotecnicoValAt[property] == ""){
								aux_valorBlanco = "selected";
							}
							if(acuerdotecnicoValAt[property] == "1"){
								aux_valorSi = "selected";
							}
							if(acuerdotecnicoValAt[property] == "0"){
								aux_valorNo = "selected";
							}
						}
					}

					html1 += `                        
							<div class="col-xs-12 col-sm-4" classorig="col-xs-12 col-sm-4">
								<label for="codigodet_${cvalatdet.id}" class="control-label requerido" data-toggle='tooltip' title="${cvalatdet.nombre}">${cvalatdet.nombre}</label>
								<select name="at_cvalatdet${cvalatdet.id}" id="at_cvalatdet${cvalatdet.id}" 
									class="selectpicker form-control entmuestra form_acutec valorrequerido" tipoval="combobox">
									<option value="" ${aux_valorBlanco}>Seleccione...</option>
									<option value="1" ${aux_valorSi}>Si</option>
									<option value="0" ${aux_valorNo}>No</option>
								</select>
							</div>`;
				});

				html1 += `
				
							</div>
						</div>
					</div>
				</div>`;

				$('#div_valat').html(html1);
				/* aux_valorBlanco = "";
				aux_valorSi = "";
				aux_valorNo = "";

				for (const property in acuerdotecnicoValAt) {
					if((property == `at_cvalatdet${item.id}`)){
						if(acuerdotecnicoValAt[property] == ""){
							aux_valorBlanco = "selected";
						}
						if(acuerdotecnicoValAt[property] == "1"){
							aux_valorSi = "selected";
						}
						if(acuerdotecnicoValAt[property] == "0"){
							aux_valorNo = "selected";
						}
					}
				}
				html += `
					<div class="col-xs-12 col-sm-4" classorig="col-xs-12 col-sm-4">
						<label for="codigodet_${item.id}" class="control-label requerido" data-toggle='tooltip' title="${item.nombre}">${item.nombre} - ${item.cvalat_id}</label>
						<select name="at_cvalatdet${item.id}" id="at_cvalatdet${item.id}" 
							class="selectpicker form-control entmuestra form_acutec valorrequerido" tipoval="combobox">
							<option value="" ${aux_valorBlanco}>Seleccione...</option>
							<option value="1" ${aux_valorSi}>Si</option>
							<option value="0" ${aux_valorNo}>No</option>
						</select>
					</div>
				`; */
			});
			/* $('#div_valat').html(html); */

			$(".selectpicker").selectpicker('refresh');
			activarClasesDin();
		}
	});

	var acuerdotecnico = JSON.parse($("#acuerdotecnico" + i).val());
	//console.log(acuerdotecnico);
	for (const property in acuerdotecnico) {
		if((property != 'id') && (property != 'updated_at')){ //Para evitar que cambie el valor del campo id o updated_at del formulario aprobar cotizacion
			if( property == 'at_certificados'){
				let str = acuerdotecnico[property];
				let arr = str.split(','); 
				$("#" + property).val(arr);
			}else{
				$("#" + property).val(acuerdotecnico[property]);
			}	
		}else{
			if(property == 'id'){
				$("#at_id").val(acuerdotecnico[property]);
			}
		}
	}
	$("#at_anchoum_id").val(1);
	$("#at_largoum_id").val(1);
	$("#at_fuelleum_id").val(1);
	$("#at_espesorum_id").val(2);
	$(".valorrequerido").each(function(){
		quitarValidacion($(this).prop('name'),$(this).attr('tipoval'));
	});
	$("#lbltitAT1").html("Acuerdo Tecnico: " + $("#nombreProdTD" + i).html())
	//$("#lbltitAT2").html("Acuerdo Tecnico: " + $("#nombreProdTD" + i).html())
	if($("#tipoprod"+i).val() == 1){		 
		aux_tituloAT = "<FONT SIZE=3 style='color:red;'>Nuevo</font> Acuerdo Tecnico: " + $("#nombreProdTD" + i).attr("categoriaprod_nombre");
		$("#lbltitAT1").html(aux_tituloAT);
		//$("#lbltitAT2").html(aux_tituloAT);
	}
	$("#at_tiposello_id").val(1);
	$("#at_unidadmedida_id").val($("#unidadmedida_id" + i).val())
	$("#at_unidadmedida_nombre").val($("#at_unidadmedida_id option:selected").html())
	// Solo en ateditar/{id}/editar (permitirEditarUmAT=true) se deja editable el select real;
	// en el resto de pantallas (ej. cotizacion/crear) se mantiene bloqueado como siempre.
	if(typeof permitirEditarUmAT !== 'undefined' && permitirEditarUmAT){
		$("#div_at_unidadmedida_nombre").hide();
		$("#div_at_unidadmedida_id").show();
	}else{
		$("#div_at_unidadmedida_nombre").show();
		$("#div_at_unidadmedida_id").hide();
	}
	$(".selectpicker").selectpicker('refresh');
	embalajePlastiservi();
    $("#myModalAcuerdoTecnico").modal('show');
}

function activarClasesDin(){
	$(".valorrequerido").keyup(function(){
		//alert($(this).parent().attr('class'));
		//console.log($(this).prop('min'));
		validacion($(this).prop('name'),$(this).attr('tipoval'));
	});

	$(".valorrequerido").change(function(){
		//alert($(this).parent().attr('class'));
		validacion($(this).prop('name'),$(this).attr('tipoval'));
	});	
}

/*
function genpdfAcuTec(id){ //GENERAR PDF Acuerdo Tecnico
	if($("#contpdf")){
		$("#contpdf").modal('hide');
	}
	$('#contpdf').attr('src', '/producto/'+id+'/acutecexportPdf');
	$("#myModalpdf").modal('show')
}
*/

$("#btnbuscarproductogen").click(function(event){
    //$(this).val("");
    $(".input-sm").val('');
    aux_id = $("#producto_idPxP").val();
    if( aux_id == null || aux_id.length == 0 || /^\s+$/.test(aux_id) ){
        $("#divprodselec").hide();
        $("#productos").html("");
    }else{
        arraynew = aux_id.split(',')
        $("#productos").html("");
        for(var i = 0; i < arraynew.length; i++){
            $("#productos").append("<option value='" + arraynew[i] + "' selected>" + arraynew[i] + "</option>")
        }
        $("#divprodselec").show();
    }
    $("#myModalBuscarProd").modal('show');
});


function redirigirARuta(ruta){
	setTimeout(function(){
		// *** REDIRECCIONA A UNA RUTA*** 
		var loc = window.location;
		window.location = loc.protocol+"//"+loc.hostname+"/"+ruta;
		// ******************************
	}, 2500,ruta);
}

function llenarselectGD(i,dte_id,nrodocto){
	let strdte_id = $("#selectguiadesp").val();
	strdte_id = strdte_id.trim();
	let arrdte_id = strdte_id.split(','); 
	if(strdte_id == ""){
		arrdte_id.pop();
	}
	let str = dte_id.toString();
	indice = arrdte_id.indexOf(str);
	if(indice != -1){
		arrdte_id.splice(indice, 1);
	}else{
		arrdte_id.push(dte_id);
	}
	//arrdte_id.toString();
	arrdte_id = arrdte_id.sort((a,b) => parseInt(a) > parseInt(b) ? 1 : -1);

	$("#selectguiadesp").val(arrdte_id.toString());
	for (i = 0; i < arrdte_id.length; i++) {
		aux_text = 
		`<a class='btn-accion-tabla btn-sm tooltipsC' title="Guia Despacho: ${data.nrodocto}" onclick="genpdfFACDin('${dte_id}',0)">
			${data.nrodocto}
		</a>`;

	}

	let aux_selectguiadesp = $("#selectguiadesp").val();
	aux_selectguiadesp = aux_selectguiadesp.trim();
	if(aux_selectguiadesp == ""){
		$("#btnaceptarGD").attr('disabled', true);
	}else{
		$("#btnaceptarGD").attr('disabled', false);
	}
}


function delguiadespfactdet(nrodocto,id,dte_id){ //Borrar guias de despacho del detalle de facturar Guias despacho
	swal({
		title: '¿ Seguro desea eliminar ?',
		text: "Se eliminaran todos los item asociados a la guia: " + nrodocto,
			icon: 'warning',
		buttons: {
			cancel: "Cancelar",
			confirm: "Aceptar"
		},
	}).then((value) => {
		if (value) {
			$("." + nrodocto).remove();
			llenarselectGD(0,dte_id,nrodocto)		

			totalizar();
			//SI EL NETO TOTAL DE FACTURA EN MENOR O IGUAL A CERO BORRO TODOS LOS DATOS
			//SI EL NETO ES MAYOR A CERO ENTONCES VOELVO A EJECUTAR EL BOTON QUE AGREGA PRODUCTOS A LA FACTURA
			if($("#tdneto").attr("valor") <= 0){
				//**ELIMINAR VALORES EN FACTURA: VENDEDOR, CENTRO ECONOMICO,  HEP, notped */
				$("#fchvenc").val("");
				$("#vendedor_id").val("");
				$("#centroeconomico_id").val("");
				$("#hep").val("");
				$("#notped").val("");
				$("#obs").val("");
				$("#lblocnv_id").html("OC");
				$("#ocnv_id").val("");
				$("#ocnv_id").attr("disabled", true);
				$("#oc_id").attr("disabled", true);
				$("#notaventa_id").val("");
				$('#group_oc_file').hide()
				$('.select2').trigger('change');
				//** */
			}else{
				$("#btnaceptarGD").click();
			}
			/*
			if($("#ocnv_id")){
				$("#btnaceptarGD").click();
			}
			*/
		}
	});
}

function sumarDias(fecha, dias){
	fecha.setDate(fecha.getDate() + dias);
	return fecha;
}


$("#VerAcuTec").change(function(){
	cargardatospantprod();
});

$("#VerTodosProd").change(function(){
	primerfiltrobuscarprod();
});

function cargardatospantprod(){
	$('#DivchVerAcuTec').show()
	$(this).val("");
	$(".input-sm").val('');
	data = datos();
	let aux_tipoprod = "0";
	if($("#tipoprod").val()){ //0=PRODUCTO NORMAL, 1=PRODUCTO TRANSACCIONAL PARA HACER ACUERDO TECNICO, 2=PRODUCTO PARA HACER FACTURA DIRECTA
        aux_tipoprod = $("#tipoprod").val();
    }
	$("#lbltipoprod").html("Productos");
	$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");

	if($("#VerAcuTec").prop("checked")){
		aux_tipoprod = "1";
		$("#VerTodosProd").prop("checked",false);
		$("#lbltipoprod").html("Productos Base para crear Acuerdo Técnico");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos existentes");		
	}
	if($("#VerTodosProd").prop("checked")){
		aux_tipoprod = "0";
		$("#VerAcuTec").prop("checked",false);
		$("#lbltipoprod").html("Productos");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");		
	}
	if(data.data1.sucursal_id){
		let posicion1 = data.data1.sucursal_id.indexOf('1');//Para visualizar el status de Productos base para acuerdo tecnico Santa Ester
		let posicion3 = data.data1.sucursal_id.indexOf('3');//Para visualizar el status de Productos base para acuerdo tecnico Puerto Montt
		if(posicion1 >= 0 || posicion3 >= 0){
			$("#staprodxcli").css({'display':'block'});
		}
	}
	if(typeof aux_staprodxcli !== 'undefined' && aux_staprodxcli){
		$("#staprodxcli").css({'display':'block'});
		$("#DivVerTodosProd").css({'display':'none'});
		$("#DivchVerAcuTec").css({'display':'none'});
		if(aux_DivVerTodosProd){
			$("#DivVerTodosProd").css({'display':'block'});
		}
		if(aux_DivchVerAcuTec){
			$("#DivchVerAcuTec").css({'display':'block'});
		}
	}
	//console.log(aux_tipoprod);
	$('#tabla-data-productos').DataTable().ajax.url( "productobuscarpage/" + data.data2 + "&producto_id=&tipoprod=" + aux_tipoprod ).load();
}

function primerfiltrobuscarprod(){
	//$('#DivchVerAcuTec').show()
	$(this).val("");
	$(".input-sm").val('');
	data = datos();
	aux_tipoprod = "0";

	$("#lblTitVerTosdosProd").html("Productos X Cliente");
	$("#lblVerTodosProd").attr("data-original-title","Clic para ver todos los productos");

	if($("#VerTodosProd").prop("checked")){
		aux_tipoprod = "";
		$("#VerAcuTec").prop("checked",false);
		$("#lbltipoprod").html("Productos");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");
	
		$("#lblTitVerTosdosProd").html("Todos los productos");
		$("#lblVerTodosProd").attr("data-original-title","Clic para Ver Productos X Cliente");

		var data1 = {
			cliente_id  : "",
			sucursal_id : $("#sucursal_id").val(),
			_token      : $('input[name=_token]').val()
		};
	
		var data2 = "?cliente_id="+data1.cliente_id +
		"&sucursal_id="+data1.sucursal_id
	
		var data = {
			data1 : data1,
			data2 : data2
		};
	}
	$('#tabla-data-productos').DataTable().ajax.url( "productobuscarpage/" + data.data2 + "&producto_id=&tipoprod=" + aux_tipoprod ).load();
}

function genpdfAcuTecTemp(id,cliente_id,aux_venmodant = ""){ //GENERAR PDF Acuerdo Tecnico Temporar y final
	//console.log(id);
	//console.log(cliente_id);
	let data = "?id="+id +
    "&cliente_id="+cliente_id

	$("#venmodant").val(""); //Ventana Modal Anterior
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	$('#contpdf').attr('src', '/acuerdotecnicotemp/exportPdf/' + data);

	$("#myModalpdf").modal('show')
	//$("#modal-bodymymodadpdf").attr("style","height: 75%");
}

function genpdfAcuTec(id,cliente_id,sta_formamostrar,aux_venmodant = ""){ //GENERAR PDF Acuerdo Tecnico Temporar y final
	//console.log(id);
	//console.log(cliente_id);
	let data = "?id="+id +
    "&cliente_id="+cliente_id +
    "&sta_formamostrar="+sta_formamostrar //1 mostrar como PDF o 2 mostrar como html

	$("#venmodant").val(""); //Ventana Modal Anterior
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	$('#contpdf').attr('src', '/acuerdotecnico/exportPdf/' + data);

	$("#myModalpdf").modal('show')
	//$("#modal-bodymymodadpdf").attr("style","height: 75%");
}


$("#totalkilosM").blur(function(e){
	if($(this).attr('valor') != undefined){
		$(this).attr('valor',$(this).val());
	}
});

//FUNCION PARA TOTALIZAR NOTA DE CREDITO Y DEBITO
function totalizarNc(){
	totalizar();
	validarlistcodrefNc();
}

//FUNCTION PARA VALIDAR LO QUE SE MUESTRA EN EL SELECT CODREF
function validarlistcodrefNc(){
	$('#codref option').remove();
	$("#codref").append("<option value='' selected>Seleccione...</option>");
	let foliocontrol_id = $("foliocontrol_id").val();
	let tdfoliocontrol_id = $("#tdfoliocontrol_id").val();
	if($("#tdtotaloriginal").attr("valor") == $("#tdtotalmodificado").attr("valor")){
		let aux_bandera = false;
		let dtefoliocontrol_id = $("#dtefoliocontrol_id").val();
		let foliocontrol_id = $("#foliocontrol_id").val();
		/*
		if((dtefoliocontrol_id == 5 && foliocontrol_id == 1) || (dtefoliocontrol_id == 5 && foliocontrol_id == 6)){
			aux_bandera = true;
		}else{

		}
		*/
		$("#codref").append("<option value='1'>Anula Documento de Referencia</option>");
	}
	if(tdfoliocontrol_id == 1 || tdfoliocontrol_id == 7){
		$("#codref").append("<option value='2'>Corrige Texto Documento Referencia</option>");
		$("#codref").append("<option value='3'>Corrige montos</option>");
		$("#codref").append("<option value='4'>Devolucion o diferencia mercadería</option>");
	}
	$(".selectpicker").selectpicker('refresh');
}

//FUNCION PARA TOTALIZAR NOTA DE CREDITO Y DEBITO
function totalizarNd(){
	totalizar();
	validarlistcodrefNd();
}

//FUNCTION PARA VALIDAR LO QUE SE MUESTRA EN EL SELECT CODREF
function validarlistcodrefNd(){
	$('#codref option').remove();
	$("#codref").append("<option value='' selected>Seleccione...</option>");
	if($("#tdfoliocontrol_id").val() == 1 || $("#tdfoliocontrol_id").val() == 7){
		$("#codref").append("<option value='3'>Corrige montos</option>");
		$("#codref").append("<option value='4'>Diferencia mercadería</option>");
	}else{
		$("#codref").append("<option value='1'>Anula Documento de Referencia</option>");
	}
	//$("#codref").val("");
	//$('.select2').trigger('change');
	//$(".selectpicker").selectpicker('refresh');
}

async function buscarDatosProd(producto_id){
	codigo = producto_id.val();
	if( !(codigo == null || codigo.length == 0 || /^\s+$/.test(codigo)))
	{
		aux_cliente_id = null;
		if($("#cliente_id").val()){
			aux_cliente_id = $("#cliente_id").val();
		}	
		var data = {
			id: codigo,
			cliente_id : aux_cliente_id,
			_token: $('input[name=_token]').val()
		};
		return resul = await $.ajax({
			url: '/producto/buscarUnProducto',
			type: 'POST',
			data: data,
			success: function (respuesta) {
				//console.log(respuesta);
				if(respuesta['cont']>0){
					if(respuesta['estado'] == 0){
						// Si la pantalla permite inactivos (ej: inventsal), muestra advertencia y deja continuar
						if(typeof permitirProductoInactivo !== 'undefined' && permitirProductoInactivo){
							swal({
								title: 'Advertencia',
								text: "Producto existe pero está Inactivo. Puede continuar el registro.",
								icon: 'warning',
								buttons: { confirm: "Aceptar" },
							});
						} else {
							// En el resto del sistema bloquea el ingreso (comportamiento original)
							respuesta = [];
							swal({
								title: 'Producto inactivo.',
								text: "Producto existe pero está Inactivo.",
								icon: 'error',
								buttons: {
									confirm: "Aceptar"
								},
							}).then((value) => {
								if (value) {
									producto_id.val("");
									producto_id.attr("producto_id","");
									producto_id.focus();
									//$("#producto_idM").focus();
								}
							});
						}
					}
				}else{
					producto_id.val("");
					swal({
						title: `Código producto ${codigo} no existe.`,
						text: "Presione F2 para buscar",
						icon: 'error',
						buttons: {
							confirm: "Aceptar"
						},
					}).then((value) => {
						if (value) {
							producto_id.focus();
						}
					});
				}
				return respuesta;
			}
		});
		//console.log(resul);
	}else{
		return [];
	}
}

$("#foliocontrol_id").change(function(){
	totalizar();
});

function buscarProdKeyUp(obj,event){
	//console.log(obj)
	if(event.which==113){
		//console.log(obj);
		$(obj).val("");
		//console.log($(obj).parent().parent().attr("item"));
		cargardatospantprod();
		$("#itemAct").val($(obj).parent().parent().attr("item")); //Crear input Item actual
		$("#myModalBuscarProd").modal('show');
	}
}

function buscarProd(item){
	//console.log($(obj).parent().parent().attr("item"));
	cargardatospantprod();
	$("#itemAct").val(item); //Crear input Item actual
	$("#myModalBuscarProd").modal('show');
}

//FUNCTION CON ASYNC, YA QUE ME INTERESA ESPERAR LA RESPUESTA DE LA BUSQUEDA
async function llenarDatosProd(vlrcodigo){
	let item = vlrcodigo.attr("item");
	//console.log(item);
	//if($("#vlrcodigo" + item).val() != $("#producto_id" + item).val()){
	if($("#vlrcodigo" + item).val() != $("#vlrcodigo" + item).attr("producto_id")){
		arrayDatosProducto = await buscarDatosProd(vlrcodigo);
		//console.log(arrayDatosProducto);
		$("#producto_id" + item).val("");
		$("#nmbitem" + item).val("");
		$("#prcitem" + item).val("0");
		if(arrayDatosProducto['cont'] > 0){
			$("#lblproducto_id" + item).html(arrayDatosProducto["id"]);
			$("#vlrcodigo" + item).val(arrayDatosProducto["id"]);
			$("#producto_id" + item).val(arrayDatosProducto["id"]);
			vlrcodigo.attr("producto_id",arrayDatosProducto["id"]);
			$("#nombreProdTD" + item).html(arrayDatosProducto["nombre"]);
			$("#nmbitem" + item).val(arrayDatosProducto["nombre"]);
			//$("#prcitem" + item).val(arrayDatosProducto["precio"]);
			$("#prcitem" + item).val("");
			//console.log(arrayDatosProducto["acuerdotecnico"]);
			//console.log(arrayDatosProducto);
			if(arrayDatosProducto["acuerdotecnico"] != null){
				//console.log(arrayDatosProducto["acuerdotecnico"].at_ancho);
				at_ancho = arrayDatosProducto["acuerdotecnico"].at_ancho;
				at_largo = arrayDatosProducto["acuerdotecnico"].at_largo;
				at_espesor = arrayDatosProducto["acuerdotecnico"].at_espesor;
				at_ancho = (at_ancho === null || at_ancho === undefined || at_ancho === "") ? "0.00" : at_ancho;
				at_largo = (at_largo === null || at_largo === undefined || at_largo === "") ? "0.00" : at_largo;
				at_espesor = (at_espesor === null || at_espesor === undefined || at_espesor === "") ? "0.00" : MASKLA(at_espesor,3);
				//$aux_nombreprod = $aux_nombreprod . " " . $at_ancho . "x" . $at_largo . "x" . $at_espesor;

				aux_formatofilm = arrayDatosProducto["acuerdotecnico"].at_formatofilm > 0 ? " " + MASKLA(arrayDatosProducto["acuerdotecnico"].at_formatofilm,2)  + "Kg." : "";
				aux_color = (arrayDatosProducto["at_color_nombre"] === null || arrayDatosProducto["at_color_nombre"] === undefined || arrayDatosProducto["at_color_nombre"] === "") ? "" : " " + arrayDatosProducto["at_color_nombre"];
				aux_at_complementonomprod = arrayDatosProducto["acuerdotecnico"].at_complementonomprod === null ? "" : " " + arrayDatosProducto["acuerdotecnico"].at_complementonomprod;
				aux_atribAcuTec = arrayDatosProducto["at_materiaprima_nombre"] + aux_color + aux_at_complementonomprod + aux_formatofilm;
				//CONCATENAR TODO LOS CAMPOS NECESARIOS PARA QUE SE FORME EL NOMBRE DEL RODUCTO EN LA GUIA
				aux_nombreprod = arrayDatosProducto["categoriaprod_nombre"] + " " + aux_atribAcuTec + " " + at_ancho + "x" + at_largo + "x" + at_espesor;
				$("#vlrcodigo" + item).attr("at_peso",arrayDatosProducto["acuerdotecnico"].at_peso);
				$("#unmditem" + item).val(arrayDatosProducto["at_unidadmedida_id"]);
				if ($("#unidadmedidainp_id" + item).length > 0){
					$("#unidadmedidainp_id" + item).val(arrayDatosProducto["at_unidadmedida_id"]);
				}
			}else{
				//console.log("Sin Acuerdo");
				//console.log(arrayDatosProducto);
				aux_cla_nombre = arrayDatosProducto["cla_descripcion"];
				aux_cla_nombre = (aux_cla_nombre == "N/A" || aux_cla_nombre == null) ? "" : " " + aux_cla_nombre; // str_replace("N/A","",arrayDatosProducto["cla_descripcion"]);
				aux_diametro = arrayDatosProducto["diametro"];
				aux_diametro = (aux_diametro === null || aux_diametro === undefined || aux_diametro === "" || aux_diametro === "0") ? "" : " D:" + arrayDatosProducto["diametro"];
				aux_long = arrayDatosProducto["long"]  ? " L:" + arrayDatosProducto["long"] : "";
				aux_tipounion = "";
				if(!(arrayDatosProducto["tipounion"] === "S/C" || arrayDatosProducto["tipounion"] === "S/U")){
					aux_tipounion = " " + arrayDatosProducto["tipounion"];
				}
				$("#vlrcodigo" + item).attr("at_peso",arrayDatosProducto["peso"]);
				$("#unmditem" + item).val(arrayDatosProducto["unidadmedidafact_id"]);
				if ($("#unidadmedidainp_id" + item).length > 0){
					$("#unidadmedidainp_id" + item).val(arrayDatosProducto["unidadmedidafact_id"]);
				}
				aux_nombreprod = arrayDatosProducto["nombre"] + aux_diametro + aux_long + aux_cla_nombre + aux_tipounion;

			}
			//$("#nmbitem" + item).val(aux_nombreprod);
			$("#nmbitem" + item).val(arrayDatosProducto["nombre"]);
			/*
			if(arrayDatosProducto["acuerdotecnico"]){
				$at_ancho = arrayDatosProducto["acuerdotecnico"].at_ancho;
				$at_largo = $producto->acuerdotecnico->at_largo;
				$at_espesor = $producto->acuerdotecnico->at_espesor;
				$at_ancho = empty($at_ancho) ? "0.00" : $at_ancho;
				$at_largo = empty($at_largo) ? "0.00" : $at_largo;
				$at_espesor = empty($at_espesor) ? "0.00" : $at_espesor;
				//$aux_nombreprod = $aux_nombreprod . " " . $at_ancho . "x" . $at_largo . "x" . $at_espesor;

				$AcuTec = $producto->acuerdotecnico;
				$aux_formatofilm = $AcuTec->at_formatofilm > 0 ? " " . number_format($AcuTec->at_formatofilm, 2, ',', '.') . "Kg." : "";
				$aux_color =  empty($AcuTec->color->descripcion) ? "" : " " . $AcuTec->color->descripcion;
				$aux_at_complementonomprod = empty($AcuTec->at_complementonomprod) ? "" : " " . $AcuTec->at_complementonomprod;
				$aux_atribAcuTec = $AcuTec->materiaprima->descfact . $aux_color . $aux_at_complementonomprod . $aux_formatofilm;
				//CONCATENAR TODO LOS CAMPOS NECESARIOS PARA QUE SE FORME EL NOMBRE DEL RODUCTO EN LA GUIA
				$aux_nombreprod = nl2br($producto->categoriaprod->nombre . " " . $aux_atribAcuTec . " " . $at_ancho . "x" . $at_largo . "x" . number_format($AcuTec->at_espesor, 3, ',', '.'));
			}else{
				//CUANDO LA CLASE TRAE N/A=NO APLICA CAMBIO ESTO POR EMPTY ""
				$aux_cla_nombre =str_replace("N/A","",$producto->claseprod->cla_descripcion);
				$aux_diametro = $producto->diametro > 0 ? " D:" . $producto->diametro : "";
				$aux_long = $producto->long ? " L:" . $producto->long : "";
				$aux_tipounion = "";
				if(!($producto->tipounion === "S/C" or $producto->tipounion === "S/U")){
					$aux_tipounion = $producto->tipounion;
				}                                        
				$aux_nombreprod = $aux_nombreprod . $aux_diametro . $aux_long . " " . $aux_cla_nombre. " " . $aux_tipounion;
			}
			*/

			
		}
		calsubtotalitem($("#vlrcodigo" + item));	
	}
}

function validarItemVacios(){
	//VALIDAR QUE LOS ITEM DE PRODUCTOS NO QUEDEN EN BLANCO
	//$(".itemrequerido").change(function(){
		//console.log("entro");
		$('.itemrequerido').each(function(){
			let id = $(this).attr("id");
			let valor = $(this).val();
			$("#itemcompletos").val("");
			if( (valor == null || valor.length == 0 || /^\s+$/.test(valor)) || valor == ""){
				//$("#itemcompletos").val("");
				let item = $(this).parent().parent().attr("item");
				$("#lblitemcompletos").html($(this).attr("title") + " item: " + $("#nroitem" + item).html());
				//$(this).focus();
				return false;
			}else{
				$("#itemcompletos").val("1");
			}
			//console.log('id: ' + id + '  Valor: ' + valor);
		});	
	//});
}

function volverGenDTE(dte_id,aux_slug = "subir-dte-sii"){
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/generales_valpermiso',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			//console.log(respuesta);
			if(respuesta.resp){
				var data = {
					dte_id : dte_id,
					updated_at : $("#updated_at" + dte_id).html(),
					_token: $('input[name=_token]').val()
				};
				var ruta = '/dteguiadesp/volverGenDTE';
				//var ruta = '/guiadesp/dteguiadesp';
				swal({
					title: '¿ Generar DTE ?',
					text: "Esta acción no se puede deshacer!",
					icon: 'warning',
					buttons: {
						cancel: "Cancelar",
						confirm: "Aceptar"
					},
				}).then((value) => {
					if (value) {
						ajaxRequestGeneral(data,ruta,'volverGenDTE');
					}
				});
			
			}else{
				swal({
					title: respuesta.mensaje,
					text:  respuesta.mensaje2,
					icon: 'error',
					buttons: {
						confirm: "Cerrar",
					},
				}).then((value) => {
				});
			}
		}
	});
}

function ajaxRequestGeneral(datatemp,url,funcion) {
	$.ajax({
		url: url,
		type: 'POST',
		data: datatemp,
		success: function (respuesta) {
			if(funcion=='volverGenDTE'){
				swal({
					title: respuesta.titulo,
					text: respuesta.mensaje,
					icon: respuesta.tipo_alert,
					buttons: {
						confirm: "Aceptar"
					},
				}).then((value) => {
					if(respuesta.stasubsii == 1){
						aux_text = $("#accion" + datatemp.dte_id).attr("stasubcob");
						$("#accion" + datatemp.dte_id).html(aux_text);	
					}
					if(respuesta.stasubcob == 1){
						aux_text = $("#accion" + datatemp.dte_id).attr("bntaproord");
						$("#accion" + datatemp.dte_id).html(aux_text);
					}
					$("#fila" + datatemp.dte_id).attr("updated_at",respuesta.updated_at);
				});
			}
			if(funcion=='procesarDTE'){
				if (respuesta.id != 0) {
					if(datatemp.nombreobjeto != ""){
						// Obtén el elemento <a> que disparó el evento
						let element = $(`#${datatemp.nombreobjeto}`);

						// Encuentra la tabla que contiene este elemento
						let table = $(element).closest('table').DataTable();

						// Ahora puedes usar la instancia de la tabla
						let row = table.row("#fila" + respuesta.dte_id);

						if (row && row.child && row.child.isShown()) {
							row.child.hide();
						}
					}
                    $("#fila"+respuesta.dte_id).remove();
					/* aux_text =
							`<a id="bntaproord${respuesta.dte_id}" name="bntaproord${respuesta.dte_id}" class="btn-accion-tabla btn-sm tooltipsC" onclick="procesarDTE(${respuesta.dte_id})" title="Enviar a procesados">
								<span class="glyphicon glyphicon-floppy-save" style="bottom: 0px;top: 2px;"></span>
							</a>`;
					$("#accion" + respuesta.dte_id).html(aux_text); */
					// Si la respuesta incluye op_id (viene de programación de producción),
					// mostrar el número de OP generada para que el programador lo comunique al operario.
					var msgExito = 'El registro fue procesado con exito';
					if (respuesta.op_id) {
						msgExito = 'Enviado a Producción. OP generada: #' + respuesta.op_id;
					}
					Biblioteca.notificaciones(msgExito, 'Plastiservi', 'success');
				} else {
					// Reemplaza \n con <br> para el salto de línea
					//console.log(respuesta.mensaje);
                    swal({
						title: respuesta.title,
						text: respuesta.mensaje,
						icon: respuesta.tipo_alert,
						buttons: {
							confirm: "Aceptar"
						},
					}).then((value) => {
					});
					//Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
				}
			}
			if(funcion=='anulardte'){
				if (respuesta.id == 1) {
                    //genpdfND(respuesta.nrodocto,"_U");
                    $("#fila"+datatemp.nfila).remove();
					Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
				} else {
                    swal({
						title: respuesta.title,
						text: respuesta.mensaje,
						icon: 'error',
						buttons: {
							confirm: "Cerrar"
						},
					});
					//Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
				}
			}
			if(funcion=='liberarguiadesp'){
				if (respuesta.id == 1) {
                    //genpdfND(respuesta.nrodocto,"_U");
                    $("#fila"+datatemp.nfila).remove();
					Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
				} else {
                    swal({
						title: respuesta.title,
						text: respuesta.mensaje,
						icon: 'error',
						buttons: {
							confirm: "Cerrar"
						},
					});
					//Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
				}
				
			}
			if(funcion=='volverSubirDteSisCob'){
				swal({
					title: respuesta.titulo,
					text: respuesta.mensaje,
					icon: respuesta.tipo_alert,
					buttons: {
						confirm: "Aceptar"
					},
				}).then((value) => {
					if(respuesta.stasubcob == 1){
						aux_text = $("#accion" + datatemp.dte_id).attr("stasubsii");
						$("#accion" + datatemp.dte_id).html(aux_text);	
					}
					if(respuesta.stasubsii == 1){
						aux_text = $("#accion" + datatemp.dte_id).attr("bntaproord");
						$("#accion" + datatemp.dte_id).html(aux_text);
					}
					$("#fila" + datatemp.dte_id).attr("updated_at",respuesta.updated_at);
				});
			}
			if(funcion == "datacobranza/llenartabla"){
				aux_mensaje = "Condición financiera en revisión";
				aux_tipoaler = "error";
				if(respuesta.bloqueo == 0){
					$(".botonac" + datatemp.id).fadeIn("slow");
					$(".botonbloq" + datatemp.id).hide();
					aux_mensaje = "Cliente Habilitado"
					aux_tipoaler = "success";
				}
				Biblioteca.notificaciones(aux_mensaje, 'Plastiservi', aux_tipoaler);
			}
			if(funcion == "XMLDownLoad"){
				var blob = respuesta;
				var a = document.createElement('a');
				a.href = window.URL.createObjectURL(blob);
				a.download = nameFile;
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
			}
			if(funcion=='devolverValor'){
				//console.log("Valor en ajax: " + respuesta);
				return respuesta;
			}
			if(funcion=='ProcesarAlgo'){
				//console.log("Valor en ajax: " + respuesta.mensaje);
				//return respuesta;
				Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
				return respuesta;
			}

		},
		error: function (xhr) {
			//console.log(xhr);
			if(xhr.status == 422){
				var errores = xhr.responseJSON.errors;
				var mensaje = "";
				$.each(errores, function (key, value) {
					mensaje += value + "\n";
				});
				swal({
					title: 'Error',
					text: mensaje,
					icon: 'error',
					buttons: {
						confirm: "Cerrar"
					},
				});
			}else{
				swal({
					title: 'Error',
					text: 'Ocurrió un error al procesar la solicitud.',
					icon: 'error',
					buttons: {
						confirm: "Cerrar"
					},
				});
			}
		}
	});
}

function anulardte(id){
    var data = {
        dte_id : id,
        nfila  : id,
        updated_at : $("#updated_at" + id).html(),
        _token: $('input[name=_token]').val()
    };
    var ruta = '/dtefactura/anular';
    //var ruta = '/guiadesp/dteguiadesp';
    swal({
        title: '¿ Anular DTE ?',
        text: "Esta acción no se puede deshacer!",
        icon: 'warning',
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
    }).then((value) => {
        if (value) {
            ajaxRequestGeneral(data,ruta,'anulardte');
        }
    });
}

function procesarDTE(id,aux_modulo_id){
    var data = {
        dte_id : id,
        nfila  : id,
		modulo_id : aux_modulo_id,
        updated_at : $("#fila" + id).attr("updated_at"),
        _token: $('input[name=_token]').val()
    };
    var ruta = '/dtefactura/procesar';
    //var ruta = '/guiadesp/dteguiadesp';
    swal({
        title: '¿ Procesar DTE ?',
        text: "Esta acción no se puede deshacer!",
        icon: 'warning',
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
    }).then((value) => {
        if (value) {
            ajaxRequestGeneral(data,ruta,'procesarDTE');
        }
    });

}

//funcion rellena con ceros a la izquierda
function zfill(number, width) {
    var numberOutput = Math.abs(number); /* Valor absoluto del número */
    var length = number.toString().length; /* Largo del número */ 
    var zero = "0"; /* String de cero */  
    
    if (width <= length) {
        if (number < 0) {
             return ("-" + numberOutput.toString()); 
        } else {
             return numberOutput.toString(); 
        }
    } else {
        if (number < 0) {
            return ("-" + (zero.repeat(width - length)) + numberOutput.toString()); 
        } else {
            return ((zero.repeat(width - length)) + numberOutput.toString()); 
        }
    }
}

function validarRut(rut) {
	// Eliminar cualquier caracter que no sea número o K
	rut = rut.replace(/[^0-9kK]/g, '');
	
	// Verificar que el rut tenga 9 dígitos
	if (rut.length !== 9) {
	  return false;
	}
	
	// Extraer el dígito verificador del rut
	var dv = rut.charAt(8);
	
	// Verificar que el dígito verificador sea numérico o K
	if (!/^[0-9kK]{1}$/.test(dv)) {
	  return false;
	}
	
	// Verificar que los 8 primeros dígitos sean numéricos
	var rutNumerico = parseInt(rut.substring(0, 8));
	if (isNaN(rutNumerico)) {
	  return false;
	}
	
	// Calcular el dígito verificador esperado
	var suma = 0;
	var factor = 2;
	for (var i = 7; i >= 0; i--) {
	  suma += parseInt(rut.charAt(i)) * factor;
	  factor = factor === 7 ? 2 : factor + 1;
	}
	var dvEsperado = 11 - (suma % 11);
	if (dvEsperado === 11) {
	  dvEsperado = 0;
	} else if (dvEsperado === 10) {
	  dvEsperado = 'K';
	}
	
	// Comparar el dígito verificador calculado con el dígito verificador del rut
	return dv.toString().toLowerCase() === dvEsperado.toString().toLowerCase();
}

function validarInputRut(event) {
	// Obtener el input del usuario
	var rutInput = event.target.value;
	
	// Eliminar cualquier caracter que no sea número o K
	rutInput = rutInput.replace(/[^0-9kK]/g, '');
	
	// Si el input tiene más de 9 caracteres, recortarlo a 9
	if (rutInput.length > 9) {
	  rutInput = rutInput.substring(0, 9);
	}
	
	// Asignar el input validado al input del usuario
	event.target.value = rutInput;
}


function activarCajasPreciokgUni(){
	$(".selectpicker").selectpicker('refresh');
	$("#precioM").prop("disabled", false);
	$("#precionetoM").prop("disabled", false);
	$("#precioM").attr('staAT',0);
	$("#unidadmedida_idM").prop("disabled", false);
	$("#totalkilosM").prop("disabled", true);	
	$("#totalkilosM").prop("readonly", true);	
	/*
	$("#acuerdotecnico_id").val(respuesta['acuerdotecnico_id']);
	$("#tipoprodM").val(respuesta['tipoprod'])
	*/
	aux_staAT = $("#acuerdotecnico_id").val();
	aux_tipoProd = $("#tipoprodM").attr('valor');
	if(aux_staAT > 0 || aux_tipoProd == 1){
		if(aux_staAT > 0){
			$("#unidadmedida_idM").prop("disabled", true);
			//console.log($("#at_unidadmedida_idM").val());
			$("#unidadmedida_idM").val($("#at_unidadmedida_idM").val())
			$("#totalkilosM").prop("disabled", true);
			$("#totalkilosM").prop("readonly", true);
		}else{
			$("#unidadmedida_idM").prop("disabled", false);
		}
		aux_UM = $("#unidadmedida_idM").val(); 
		$("#precioM").attr('staAT',1);
		if(aux_UM == 7){
			if($("#pesoM").val() == 0){
				$("#precionetoM").prop("disabled", true);
			}
			$("#totalkilosM").prop("disabled", true);	
			$("#totalkilosM").prop("readonly", true);	
		}else{
			$("#precionetoM").prop("disabled", false);
			/* $("#totalkilosM").prop("disabled", false);
			$("#totalkilosM").prop("readonly", false);
			if(aux_tipoProd != 1){
				$("#totalkilosM").prop("disabled", true);	
				$("#totalkilosM").prop("readonly", true);	
			} */
		}
	}
}

function ordentablaGen(aux_tabla){
    var tabla = aux_tabla; //$('#tablacotizacion').DataTable();
    var ordenActual = tabla.order(); //obtengo el array del orden actual de la tabla
	aux_orden = "";
    if(ordenActual == undefined){
        aux_orden = "0,'1','asc'";
    }else{
        var encabezado = tabla.column(ordenActual[0][0]).header(); //en la posicion [0][0] esta el num de columna
        var nombreCampo = encabezado.getAttribute('nombrecampo'); //a traves del atributo nombrecampo que asigne en php al crear la tabla en los encabezados
        if(ordenActual[0][2]){
            ordenActual[0][2] = nombreCampo;
        }else{
            ordenActual[0].push(nombreCampo); //inserto a array el nombre de campo por el cual quiero ordenar en la consulta SQL en php
        }
		aux_orden = ordenActual[0];
        //$("#orden").val(ordenActual[0]); //Actualizo el valor del elemento orden para que lo envie a php    
    }
	return aux_orden;
}

function descXMLfac1(nombreArchivo){ //GENERAR PDF Factura
	/*
	var data = {
        nombreArchivo : nombreArchivo,
		_token: $('input[name=_token]').val()
    };
	$.ajax({
		url: '/dtefactura/descargar-xml',
		type: 'POST',
		data: data,
		success: function() {
			// La descarga se inicia automáticamente.
		},
		error: function() {
			console.log("Error al descargar el archivo XML.");
		}
	});
	*/
	/*
	let queryString = '?timestamp=' + new Date().getTime();
	$('#contpdf').attr('src', '/storage/facturacion/dte/procesados/DTE_T33FE00000303.xml' + queryString);
	$("#myModalpdf").modal('show');
	*/
	/*
	var loc = window.location;
	window.location = loc.protocol+"//"+loc.hostname+"/storage/facturacion/dte/procesados/DTE_T33FE00000303.xml";
	*/
	/*
	var urlDescarga = 'dtefactura/descargar-xml?nombreArchivo=' + nombreArchivo; // Ajusta la URL según tu configuración
    var a = document.createElement('a');
    a.href = urlDescarga;
    a.download = nombreArchivo;
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
	*/

	var form = document.getElementById('descargaForm');
	var nombreArchivoInput = document.getElementById('nombreArchivo');
	nombreArchivoInput.value = nombreArchivo;
	
	form.submit();

}

function descXML(nombreArchivo) {
    var urlDescarga = '/dtefactura/descargar-xml'; // Ajusta la URL según tu configuración
	var data = {
        nombreArchivo : nombreArchivo,
		_token: $('input[name=_token]').val()
    };

    $.ajax({
        type: 'POST',
        url: urlDescarga,
        data: data,
		xhrFields: {
            responseType: 'blob' // Establece responseType como blob
        },
        success: function(data, textStatus, jqXHR) {
            var blob = data;
            var a = document.createElement('a');
            a.href = window.URL.createObjectURL(blob);
            a.download = nombreArchivo;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        },
        error: function(jqXHR, textStatus, errorThrown) {
			if(errorThrown == "Not Found"){
					errorThrown = 'Archivo no existe!';
			}
			swal({
				title: "Error al descargar el archivo",
				text: "Archivo no existe!",
				icon: 'info',
				buttons: {
					confirm: "Aceptar"
				},
			});
            console.log('Error al descargar el archivo: ' + errorThrown);
        }
    });
}


//FUNCION DESCARGAR ARCHIVO TXT XML
function descArcTXT(nameFile,aux_venmodant = ""){ 
	if(nameFile==""){
		swal({
			title: 'Falta nombre de archivo.',
			text: "",
			icon: 'error',
			buttons: {
				confirm: "Cerrar",
			},
		}).then((value) => {
		});
	}else{
		var data = {
			slug: 'descargar-xml',
			_token: $('input[name=_token]').val()
		};
		$.ajax({
			url: '/generales_valpermiso',
			type: 'POST',
			data: data,
			success: function (respuesta) {
				//console.log(respuesta);
				if(respuesta.resp){
					var urlDescarga = '/dtefactura/descargar-xml'; // Ajusta la URL según tu configuración
					var data = {
						nombreArchivo : nameFile,
						_token: $('input[name=_token]').val()
					};
					$.ajax({
						type: 'POST',
						url: urlDescarga,
						data: data,
						xhrFields: {
							responseType: 'blob' // Establece responseType como blob
						},
						success: function(data, textStatus, jqXHR) {
							var blob = data;
							var a = document.createElement('a');
							a.href = window.URL.createObjectURL(blob);
							a.download = nameFile;
							document.body.appendChild(a);
							a.click();
							document.body.removeChild(a);
						},
						error: function(jqXHR, textStatus, errorThrown) {
							if(errorThrown == "Not Found"){
									errorThrown = 'Archivo no existe!';
							}
							swal({
								title: "Error al descargar el archivo",
								text: "Archivo no existe!",
								icon: 'info',
								buttons: {
									confirm: "Aceptar"
								},
							});
							console.log('Error al descargar el archivo: ' + errorThrown);
						}
					});
				}else{
					swal({
						title: respuesta.mensaje,
						text:  respuesta.mensaje2,
						icon: 'error',
						buttons: {
							confirm: "Cerrar",
						},
					}).then((value) => {
					});
				}
			}
		});
	}
}

function llenarcampostockM(respuesta){
	// Requerimiento comercial: en #stockM se debe mostrar el pendiente por producir (stock - pendiente por
	// despachar), NUNCA el stock real, ni siquiera un instante mientras responde el AJAX. Por eso el stock de
	// "bodegas" solo se guarda en una variable auxiliar y se usa como respaldo si pendientePorProducirXProducto
	// falla o no tiene valor para este producto/sucursal (ej: producto muy nuevo, aún sin caché).
	var aux_stockRespaldo = null;
	if ($('#sucursal_id').length) {
		tuObjeto = respuesta["bodegas"];
		for (var clave in tuObjeto) {
			if (tuObjeto.hasOwnProperty(clave)) {
				var objetoInterior = tuObjeto[clave];
				// Haces algo con el objetoInterior
				//console.log(objetoInterior.id, objetoInterior.nombre, objetoInterior.desc);
				if(objetoInterior.sucursal_id == $('#sucursal_id').val()){
					aux_stockRespaldo = 0;
					if(objetoInterior.stock >= 0){
						aux_stockRespaldo = objetoInterior.stock;
					}
				}
			}
		}
	}

	if ($('#stockM').length && $('#sucursal_id').length && $('#sucursal_id').val() && respuesta && respuesta['id']) {
		$.ajax({
			url: '/producto/pendientePorProducirXProducto',
			type: 'POST',
			data: {
				producto_id: respuesta['id'],
				sucursal_id: $('#sucursal_id').val(),
				_token: $('input[name=_token]').val()
			},
			success: function (resp) {
				if(resp && resp.mensaje == 'ok' && resp.difcantpend !== null){
					$("#stockM").val(resp.difcantpend);
				}else if(aux_stockRespaldo !== null){
					$("#stockM").val(aux_stockRespaldo);
				}
			},
			error: function(){
				if(aux_stockRespaldo !== null){
					$("#stockM").val(aux_stockRespaldo);
				}
			}
		});
	}else if ($('#stockM').length && aux_stockRespaldo !== null){
		// Pantalla sin #sucursal_id o sin producto válido: se mantiene el comportamiento original (mostrar el stock)
		$("#stockM").val(aux_stockRespaldo);
	}
}

function formDataToObject(formData) {
    var object = {};
    formData.forEach(function(value, key){
        object[key] = value;
    });
    return object;
}

function indtrasladoObj(indtraslado){
	data = {
		desc : "Venta",
		letra : "V"
	}
	if(indtraslado == 6){
		data = {
			desc : "Traslado",
			letra : "T"
		}
	}
	return data;
}

function fechaactual(){
	// Obtén la fecha actual
	var fechaActual = new Date();

	// Obtiene el día, mes y año
	var dia = fechaActual.getDate();
	var mes = fechaActual.getMonth() + 1; // Los meses comienzan desde cero, por lo que se suma 1
	var anio = fechaActual.getFullYear();

	// Formatea el día y el mes para asegurarse de que tengan dos dígitos
	dia = (dia < 10) ? '0' + dia : dia;
	mes = (mes < 10) ? '0' + mes : mes;

	// Crea la cadena de fecha en el formato deseado
	var fechaFormateada = dia + '/' + mes + '/' + anio;
	return fechaFormateada;
}

function ajustarcolumnaexcel(worksheet,columna){
    const columnB = worksheet.getColumn(columna);
    let maxLengthB = 0;
    columnB.eachCell({ includeEmpty: true }, (cell) => {
        const length = cell.value ? cell.value.toString().length : 0;
        if (length > maxLengthB) {
        maxLengthB = length;
        }
    });
    columnB.width = maxLengthB < 10 ? 10 : maxLengthB;
}

function getColumnLetter(columnIndex) {
    let columnLetter = '';
    while (columnIndex > 0) {
      const remainder = (columnIndex - 1) % 26;
      columnLetter = String.fromCharCode(65 + remainder) + columnLetter;
      columnIndex = Math.floor((columnIndex - 1) / 26);
    }
    return columnLetter;
}

function descripElementoSelectMult(id){
	var selectedOptions = $("#" + id +" option:selected")
	.map(function(){ return $(this).text().trim(); })
		.get();
	var seleccionados;
	if(selectedOptions.length === 0) {
		seleccionados = "Todos";
	} else {
		seleccionados = selectedOptions.join(", ");
	}
	return seleccionados;
}

function volverSubirDteSisCob(dte_id,aux_slug = "subir-dte-sistema-cobranza"){
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/generales_valpermiso',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			//console.log(respuesta);
			if(respuesta.resp){
				var data = {
					dte_id : dte_id,
					updated_at : $("#fila" + dte_id).attr('updated_at'),
					_token: $('input[name=_token]').val()
				};
				var ruta = '/dtefactura/volverSubirDteSisCob';
				//var ruta = '/guiadesp/dteguiadesp';
				swal({
					title: '¿ Subir DTE a Sistema Cobranza?',
					text: "Esta acción no se puede deshacer!",
					icon: 'warning',
					buttons: {
						cancel: "Cancelar",
						confirm: "Aceptar"
					},
				}).then((value) => {
					if (value) {
						ajaxRequestGeneral(data,ruta,'volverSubirDteSisCob');
					}
				});			
			}else{
				swal({
					title: respuesta.mensaje,
					text:  respuesta.mensaje2,
					icon: 'error',
					buttons: {
						confirm: "Cerrar",
					},
				}).then((value) => {
				});
			}
		}
	});

}


function llenartablagrupocatprom(){
	$("#divgrupocatprom").hide();
	$("#tabla-data-grupocatprom tr .grupocatprom_nombre").each(function() {
		fila = $(this).attr('fila');
		aux_fila = Number(fila);
		
		$("#grupocatprom_nombre" + aux_fila).attr("title","");
		$("#grupocatprom_kg" + aux_fila).html(0);
		$("#grupocatprom_dinero" + aux_fila).html(0);
		$("#grupocatprom_prom" + aux_fila).html(0);
		$("#grupocatprom_kg" + aux_fila).attr("valor",0);
		$("#grupocatprom_dinero" + aux_fila).attr("valor",0);
		$("#grupocatprom_prom" + aux_fila).attr("valor",0);

		$("#filagrupocatprom" + aux_fila).hide();
	});
	
	
	$("#tabla-data tr .filaproducto_id").each(function() {
		fila = $(this).attr('fila') ;
		producto_id = $("#producto_id" + fila).val();
		categoriaprod_id = $("#producto_idTDT" + fila).attr('categoriaprod_id');
		subtotalM = $("#subtotalSFTD" + fila).html();
		totalkilosM  = $("#totalkilos" + fila).val();
		$("#tabla-data-grupocatprom tr .grupocatprom_nombre").each(function() {
			fila = $(this).attr('fila');
			aux_fila = Number(fila);
			aux_grupocatprom_nombretitle = $("#grupocatprom_nombre" + aux_fila).attr("title");
			aux_grupocatprom_kg = Number($("#grupocatprom_kg" + aux_fila).attr("valor"));
			aux_grupocatprom_dinero = Number($("#grupocatprom_dinero" + aux_fila).attr("valor"));
			aux_grupocatprom_prom = Number($("#grupocatprom_prom" + aux_fila).attr("valor"));
			txt_caterodiaprod = $("#grupocatprom_nombre" + aux_fila).attr("categoriaprod_ids");
			array_categoriaprod = txt_caterodiaprod.split(',');
			const index = array_categoriaprod.indexOf(categoriaprod_id);
			if ((index !== -1) && (totalkilosM > 0)) {
				aux_grupocatprom_nombretitle += (aux_grupocatprom_nombretitle == "" ? "" : ",") + producto_id;
				aux_grupocatprom_kg += Number(totalkilosM);
				aux_grupocatprom_dinero += Number(subtotalM);
				aux_grupocatprom_prom = (Number(aux_grupocatprom_dinero) / Number(aux_grupocatprom_kg));
			}
			$("#grupocatprom_nombre" + aux_fila).attr("title", aux_grupocatprom_nombretitle);
			$("#filagrupocatprom" + aux_fila).attr("producto_ids", aux_grupocatprom_nombretitle);
			$("#grupocatprom_kg" + aux_fila).attr("valor",aux_grupocatprom_kg);
			$("#grupocatprom_dinero" + aux_fila).attr("valor",aux_grupocatprom_dinero);
			$("#grupocatprom_prom" + aux_fila).attr("valor",aux_grupocatprom_prom);
	
			$("#grupocatprom_kg" + aux_fila).html(MASKLA(aux_grupocatprom_kg,2));
			$("#grupocatprom_dinero" + aux_fila).html(MASKLA(aux_grupocatprom_dinero,0));
			$("#grupocatprom_prom" + aux_fila).html(MASKLA(aux_grupocatprom_prom.toFixed(2),2));
			if(aux_grupocatprom_dinero > 0){
				$("#divgrupocatprom").show();
				$("#filagrupocatprom" + aux_fila).show();
			}
		});
	});
}

function validarClienteBloqueado(data){
	aux_clienteBloqueado = "";
	if((data.clientebloqueado_desc != "" && data.clientebloqueado_desc != null) || ($("#stabloxdeusiscob").val() == "1" && ((data.datacobranza_tdeudafec > 0) || (data.datacobranza_tdeuda > data.limitecredito)))){
		aux_clienteBloqueado = "";
		if((data.clientebloqueado_desc != "" && data.clientebloqueado_desc != null)){
			aux_clienteBloqueado = data.clientebloqueado_desc;
		}
		if($("#stabloxdeusiscob").val() == "1")
		{
			if(data.datacobranza_tdeuda > data.limitecredito){
				aux_clienteBloqueado += "Excede cupo de Crédito ";
			}
			if(data.datacobranza_tdeudafec > 0){
				aux_clienteBloqueado += "Factura(s) Vencida(s)";
			}
		}
	}
	return aux_clienteBloqueado;
}

function llenartablaDataCobranza(id,cliente_id,notaventa_id,aux_consSisCobRemota){
	data = {
		id           : id,
		cliente_id   : cliente_id,
		notaventa_id : notaventa_id,
		sta_consultaSisCobRemota : aux_consSisCobRemota,
		_token       : $('input[name=_token]').val()
	};
	ruta= "/datacobranza/llenartabla";
	ajaxRequestGeneral(data,ruta,'datacobranza/llenartabla');
}

function validarClienteBloqueadoxModulo(data){
	aux_clienteBloqueado = "";
	if(data.clientedesbloqueadopro_obs == ""){
		aux_nvtotal = (typeof data.nvtotal !== 'undefined' && data.nvtotal != null) ? data.nvtotal : 0;
		aux_deuda = data.datacobranza_tdeuda + aux_nvtotal;
		aux_notaventapenddesp_subtotal = 0;
		if (typeof data.notaventapenddesp_subtotal !== 'undefined' && data.notaventapenddesp_subtotal != null) {
			// Existe y no es null/undefined
			aux_notaventapenddesp_subtotal = data.notaventapenddesp_subtotal;
			aux_deuda += aux_notaventapenddesp_subtotal;
		}
		if((data.modulo_id === null) && ($("#stabloxdeusiscob").val() == "1" && ((data.datacobranza_tdeudafec > 0) || (aux_deuda > data.limitecredito)  || data.clientebloqueado_desc !== null))){
			aux_clienteBloqueado = "";
			if((data.modulo_id === null)){
				if(data.clientebloqueado_desc !== null){
					aux_clienteBloqueado = data.clientebloqueado_desc;
				}
			}
			if($("#stabloxdeusiscob").val() == "1")
			{
				if(aux_deuda > data.limitecredito){
					aux_clienteBloqueado += " Excede cupo de Crédito. ";
					if(aux_notaventapenddesp_subtotal > 0){
						aux_clienteBloqueado += " Nota Venta pendientes de despacho #" + data.notaventapenddesp_notaventa_ids + ".";
					}
				}
				if(data.datacobranza_tdeudafec > 0){
					aux_clienteBloqueado += " Factura(s) Vencida(s)";
				}
			}
		}
	}
	return aux_clienteBloqueado;
}


function imgToBase64(src, callback) {
    var outputFormat = src.substr(-3) === 'png' ? 'image/png' : 'image/jpeg';
    var img = new Image();
    img.crossOrigin = 'Anonymous';
    img.onload = function() {
        var canvas = document.createElement('CANVAS');
        var ctx = canvas.getContext('2d');
        var dataURL;
        canvas.height = this.naturalHeight;
        canvas.width = this.naturalWidth;
        ctx.drawImage(this, 0, 0);
        dataURL = canvas.toDataURL(outputFormat);
        //callback(dataURL);
    };
    img.src = src;
    if (img.complete || img.complete === undefined) {
        img.src = "data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==";
        img.src = src;
    }
    return img;
}

// Mapa de caracteres acentuados a no acentuados
const mapaAcentos = {
	'á': 'a', 'é': 'e', 'í': 'i', 'ó': 'o', 'ú': 'u',
	'Á': 'A', 'É': 'E', 'Í': 'I', 'Ó': 'O', 'Ú': 'U',
	'ä': 'a', 'ë': 'e', 'ï': 'i', 'ö': 'o', 'ü': 'u',
	'Ä': 'A', 'Ë': 'E', 'Ï': 'I', 'Ö': 'O', 'Ü': 'U',
	'à': 'a', 'è': 'e', 'ì': 'i', 'ò': 'o', 'ù': 'u', 
	'â': 'a', 'ª': 'a', 'À': 'A', 'Â': 'A',
	'ê': 'e', 'È': 'E', 'Ê': 'E',
	'î': 'i', 'Ì': 'I', 'Î': 'I',
	'ô': 'o', 'Ò': 'O', 'Ô': 'O',
	'û': 'u', 'Ù': 'U', 'Û': 'U'
};

$('.delacento').on('input', function() {
	const input = $(this);
	const start = input[0].selectionStart;
	const end = input[0].selectionEnd;
	let texto = input.val();
	let textoLimpio = texto.split('').map(char => mapaAcentos[char] || char).join('');

	input.val(textoLimpio);

	// Ajustar la posición del cursor
	if (texto !== textoLimpio) {
		input[0].setSelectionRange(start, end);
    }
});
function formato_rutVar(rut)
{
	var sRut1 = rut;      //contador de para saber cuando insertar el . o la -
    var nPos = 0; //Guarda el rut invertido con los puntos y el guión agregado
    var sInvertido = ""; //Guarda el resultado final del rut como debe ser
    var sRut = "";
    for(var i = sRut1.length - 1; i >= 0; i-- )
    {
        sInvertido += sRut1.charAt(i);
        if (i == sRut1.length - 1 )
            sInvertido += "-";
        else if (nPos == 3)
        {
            sInvertido += ".";
            nPos = 0;
        }
        nPos++;
    }
    for(var j = sInvertido.length - 1; j>= 0; j-- )
    {
        if (sInvertido.charAt(sInvertido.length - 1) != ".")
            sRut += sInvertido.charAt(j);
        else if (j != sInvertido.length - 1 )
            sRut += sInvertido.charAt(j);
    }
	//Pasamos al campo el valor formateado
	//rut.value = sRut.toUpperCase();
	return sRut.toUpperCase();
}

function fechaaaaammdd(fecha){
	// Divide la fecha en partes
    const partes = fecha.split('/');
    if (partes.length !== 3) {
        throw new Error('Formato de fecha incorrecto. Debe ser dd/mm/aaaa.');
    }

    const [dia, mes, anio] = partes;
    
    // Retorna la fecha en el nuevo formato
    return `${anio}/${mes}/${dia}`;
}

function genpdfVPODPicking(id){ //GENERAR PDF Vista Previa Orden Despacho
	$('#contpdf').attr('src', '/despachoord/crearord/2-'+id);
	$("#myModalpdf").modal('show')
}

function llenarlistaprodSelecMult(i,producto_id,checkbox){
	const $input = $('#producto_idsm');
	let codigos = $input.val() ? $input.val().split(',') : [];

	if (checkbox.checked) {
		// Añadir el código si no está ya en la lista
		if ($.inArray(String(producto_id), codigos) === -1) {
			codigos.push(producto_id);
			// Ordenar los códigos en orden numérico ascendente
			codigos.sort((a, b) => a - b);

			// Agregar el producto a la matriz

			aux_anchoM = '';
			$("#anchoM").attr('valor','');
			if($("#producto_idbm" + producto_id).attr("at_ancho")  != null){
				aux_anchoM = $("#producto_idbm" + producto_id).attr("at_ancho");
			}
	
			
            productosSeleccionados.push({
                producto_id: producto_id,
                nombre: $("#producto_idbm" + producto_id).attr("nombre"),
                cla_nombre: $("#producto_idbm" + producto_id).attr("cla_nombre"),
                diametro: $("#producto_idbm" + producto_id).attr("diametro"),
				espesor: $("#producto_idbm" + producto_id).attr("espesor"),
				long1: $("#producto_idbm" + producto_id).attr("long1"),
				long: $("#producto_idbm" + producto_id).attr("long"),
				peso: $("#producto_idbm" + producto_id).attr("peso"),
				producto_peso: $("#producto_idbm" + producto_id).attr("producto_peso"),
				tipounion: $("#producto_idbm" + producto_id).attr("tipounion"),
				precio: $("#producto_idbm" + producto_id).attr("precio"),
				precioneto: $("#producto_idbm" + producto_id).attr("precioneto"),
				unidadmedidafact_id: $("#producto_idbm" + producto_id).attr("unidadmedidafact_id"),
				ancho: $("#producto_idbm" + producto_id).attr("long"),
				diamextmm: $("#producto_idbm" + producto_id).attr("diametro"),
				tipoprod: $("#producto_idbm" + producto_id).attr("tipoprod"),
				stakilos: $("#producto_idbm" + producto_id).attr("stakilos"),
				categoriaprod_id: $("#producto_idbm" + producto_id).attr("categoriaprod_id"),
				acuerdotecnico_id: $("#producto_idbm" + producto_id).attr("acuerdotecnico_id"),
				at_unidadmedida_id: $("#producto_idbm" + producto_id).attr("at_unidadmedida_id"),
				at_ancho: aux_anchoM,
				diamextmm: aux_anchoM,
				prod_unidadmedida_nombre : $("#producto_idbm" + producto_id).attr("prod_unidadmedida_nombre"),
				at_unidadmedida_nombre : $("#producto_idbm" + producto_id).attr("at_unidadmedida_nombre"),
				productocomp_data : $("#producto_idbm" + producto_id).attr("productocomp_data") ?? null,
				productoinsumos_data : $("#producto_idbm" + producto_id).attr("productoinsumos_data") ?? null,
				// Otros datos pueden ser añadidos aquí
            });
		}
	} else {
		// Eliminar el código si está en la lista
		codigos = $.grep(codigos, function(value) {
			return value != String(producto_id);
		});
		// Eliminar el producto de la matriz
        productosSeleccionados = $.grep(productosSeleccionados, function(producto) {
            return producto.producto_id != producto_id;
        });
	}
	// Actualizar el input con la lista actualizada de códigos
	$input.val(codigos.join(','));

	if(codigos.length === 0){
		$('#aceptarmbpsm').prop('disabled', true);  // Deshabilitar botón
	}else{
		$('#aceptarmbpsm').prop('disabled', false);  // Habilitar botón
	}
}


function obtenerValoresSelect(aux_nombreselect){
	var valores = $('#' + aux_nombreselect + ' option').map(function() {
		return $(this).val();
	}).get();
	return valores;
}


function buscarEnArray(id,cadena) {
    const array_id = cadena.split(',');

    // Verificar si el producto_id está en el array de productos
    return $.inArray(String(id,cadena), array_id) !== -1;
}

function verificarloteClase(aux_clase){
	aux_valido = true;
	$(aux_clase).each(function() {
		if($(this).prop('name')){
			//alert($(this).prop('name'));
			if(validacion($(this).prop('name'),$(this).attr('tipoval')) == false){
				aux_valido = false;
			}
		}
	});
	return aux_valido;

}

$("#VerTodosProdms").change(function(){
	primerfiltrobuscarprodms();
});

function primerfiltrobuscarprodms(){
	//$('#DivchVerAcuTec').show()
	$(this).val("");
	$(".input-sm").val('');
	data = datos();
	aux_tipoprod = "0";

	$("#lblTitVerTosdosProdms").html("Productos X Cliente");
	$("#lblVerTodosProdms").attr("data-original-title","Ver Productos X Cliente");

	if($("#VerTodosProdms").prop("checked")){
		aux_tipoprod = "";
		$("#VerAcuTec").prop("checked",false);
		$("#lbltipoprod").html("Productos");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");
	
		$("#lblTitVerTosdosProdms").html("Todos los productos");
		$("#lblVerTodosProdms").attr("data-original-title","Ver Productos X Cliente");

		var data1 = {
			cliente_id  : "",
			sucursal_id : $("#sucursal_id").val(),
			_token      : $('input[name=_token]').val()
		};
	
		var data2 = "?cliente_id="+data1.cliente_id +
		"&sucursal_id="+data1.sucursal_id
	
		var data = {
			data1 : data1,
			data2 : data2
		};
	}
	$('#tabla-data-productos-selectmult').DataTable().ajax.url( "productobuscarpage/" + data.data2 + "&producto_id=&tipoprod=" + aux_tipoprod ).load();
}

function cargardatospantprodms(){
	//$('#DivchVerAcuTec').show()
	$(this).val("");
	$(".input-sm").val('');
	data = datos();
	/* let aux_tipoprod = "0";
	if($("#tipoprod").val()){ //0=PRODUCTO NORMAL, 1=PRODUCTO TRANSACCIONAL PARA HACER ACUERDO TECNICO, 2=PRODUCTO PARA HACER FACTURA DIRECTA
        aux_tipoprod = $("#tipoprod").val();
    }
	$("#lbltipoprod").html("Productos");
	$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");

	if($("#VerAcuTec").prop("checked")){
		aux_tipoprod = "1";
		$("#VerTodosProd").prop("checked",false);
		$("#lbltipoprod").html("Productos Base para crear Acuerdo Técnico");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos existentes");		
	}
	if($("#VerTodosProd").prop("checked")){
		aux_tipoprod = "0";
		$("#VerAcuTec").prop("checked",false);
		$("#lbltipoprod").html("Productos");
		$("#lblVerAcuTec").attr("data-original-title","Ver Productos Base para crear Acuerdo Técnico");		
	} */
	if(data.data1.sucursal_id){
		let posicion1 = data.data1.sucursal_id.indexOf('1');//Para visualizar el status de Productos base para acuerdo tecnico Santa Ester
		let posicion3 = data.data1.sucursal_id.indexOf('3');//Para visualizar el status de Productos base para acuerdo tecnico Puerto Montt
		if(posicion1 >= 0 || posicion3 >= 0){
			$("#staprodxclims").css({'display':'block'});
		}
	}
	if(typeof aux_staprodxcli !== 'undefined' && aux_staprodxcli){
		$("#staprodxclims").css({'display':'block'});
		$("#DivVerTodosProdms").css({'display':'none'});
		//$("#DivchVerAcuTec").css({'display':'none'});
		if(aux_DivVerTodosProd){
			$("#DivVerTodosProdms").css({'display':'block'});
		}
		/* if(aux_DivchVerAcuTec){
			$("#DivchVerAcuTec").css({'display':'block'});
		} */
	}
	//console.log(aux_tipoprod);
	//$('#tabla-data-productos').DataTable().ajax.url( "productobuscarpage/" + data.data2 + "&producto_id=&tipoprod=" + aux_tipoprod ).load();
}

function genpdfFACDin(id,cedible,aux_venmodant = "",aux_slug = "ver-pdf-factura"){ //GENERAR PDF Solicitud de Despacho
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$("#venmodant").val("");
	if(aux_venmodant!=""){
		$("#" + aux_venmodant).modal('hide');
		$("#venmodant").val(aux_venmodant);
	}
	let queryString = '?timestamp=' + new Date().getTime();
	$('#contpdf').attr('src', '/dtefactura/'+id+'/'+cedible+'/Pdfdin' + queryString);
	$("#myModalpdf").modal('show');

}

function XMLDownLoad(id){ //GENERAR PDF Solicitud de Despacho	
	var urlDescarga = '/dtefactura/XMLDownLoad'; // Ajusta la URL según tu configuración
	var data = {
		id : id,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		type: 'POST',
		url: urlDescarga,
		data: data,
		xhrFields: {
			responseType: 'blob' // Establece responseType como blob
		},
		success: function(data, textStatus, jqXHR) {
			// Obtener nombre de archivo desde la cabecera 'Content-Disposition'
			var disposition = jqXHR.getResponseHeader('Content-Disposition');
			let filename = 'archivo.xml'; // valor por defecto
			if (disposition && disposition.indexOf('filename=') !== -1) {
				filename = disposition.split('filename=')[1].replace(/['"]/g, '').trim();
			}

			var blob = data;
			var a = document.createElement('a');
			a.href = window.URL.createObjectURL(blob);
			//a.download = nameFile;
			a.download = filename;
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
			window.URL.revokeObjectURL(a.href); // Limpia la memoria
		},
		error: function(jqXHR, textStatus, errorThrown) {
			if(errorThrown == "Not Found"){
					errorThrown = 'Archivo no existe!';
			}
			swal({
				title: "Error al descargar el archivo",
				text: "Archivo no existe!",
				icon: 'info',
				buttons: {
					confirm: "Aceptar"
				},
			});
			console.log('Error al descargar el archivo: ' + errorThrown);
		}
	});
}

function procesarReg1(id,aux_modulo_id,ruta,updatednum_at,mensaje){
    var data = {
        id : id,
        nfila  : id,
		modulo_id : aux_modulo_id,
        updatednum_at : updatednum_at,
        _token: $('input[name=_token]').val()
    };
    swal({
        title: `¿ ${mensaje} ?`,
        text: "Esta acción no se puede deshacer!",
        icon: 'warning',
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
    }).then((value) => {
        if (value) {
            ajaxRequestGeneral(data,ruta,'procesarDTE');
        }
    });

}

function genpdf(id,aux_venmodant = "",aux_slug = "",rutareporte){ //GENERAR PDF Guia Despacho
	var data = {
		slug: aux_slug,
		_token: $('input[name=_token]').val()
	};
	$.ajax({
		url: '/generales_valpermiso',
		type: 'POST',
		data: data,
		success: function (respuesta) {
			//console.log(respuesta);
			if(respuesta.resp){
				$("#venmodant").val("");
				if(aux_venmodant!=""){
					$("#" + aux_venmodant).modal('hide');
					$("#venmodant").val(aux_venmodant);
				}
				let id_str = id.toString();
				id_str = id_str.padStart(8, "0");
				$('#contpdf').attr('src', rutareporte);
				$("#myModalpdf").modal('show')
			

			}else{
				swal({
					title: respuesta.mensaje,
					text:  respuesta.mensaje2,
					icon: 'error',
					buttons: {
						confirm: "Cerrar",
					},
				}).then((value) => {
				});
			}
		}
	});
}

/* function initValidarTexto() {
    const regex = /^[a-zA-Z0-9 .\-()°]*$/;

    // Delegación de eventos con jQuery (funciona en inputs creados dinámicamente también)
    $(document).on("input", ".validar-texto", function () {
        let valor = $(this).val();
        if (!regex.test(valor)) {
            // Reemplaza todo lo que no cumpla la regla
            $(this).val(valor.replace(/[^a-zA-Z0-9 .\-()°]/g, ""));
        }
    });
}
 */
// Función genérica para validar inputs con clase .validar-texto
/* function initValidarTexto() {
    const regex = /^[a-zA-Z0-9 .\-()°]*$/;

    // Delegación de eventos con jQuery (para inputs dinámicos también)
    $(document).on("input", ".validar-texto", function () {
        let valor = $(this).val();
        if (!regex.test(valor)) {
            // Reemplaza todo lo que no cumpla la regla
            $(this).val(valor.replace(/[^a-zA-Z0-9 .\-()°]/g, ""));
        }
    });

    // Bloquear la tecla Enter
    $(document).on("keydown", ".validar-texto", function (e) {
        if (e.key === "Enter" || e.keyCode === 13) {
            e.preventDefault(); // evita el salto de línea
            return false;
        }
    });
} */

function initValidarTextoXML() {
    // Regex para permitir solo caracteres válidos según XML 1.0:
    // - Letras, números, espacio y símbolos comunes
    // - Se excluyen caracteres de control no permitidos en XML
    // - También se bloquean los 5 caracteres reservados XML (<, >, &, ", ')
    const regex = /^[\u0020-\uD7FF\uE000-\uFFFD]*$/;

    $(document).on("input", ".validar-texto-xml", function () {
        let valor = $(this).val();

        // Eliminar caracteres inválidos para XML y los reservados especiales
        valor = valor.replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\uFFFE\uFFFF]/g, ""); // inválidos
        valor = valor.replace(/[<>&"']/g, ""); // reservados

        $(this).val(valor);
    });

    // Bloquear la tecla Enter (no se permite salto de línea en inputs XML-safe)
    $(document).on("keydown", ".validar-texto-xml", function (e) {
        if (e.key === "Enter" || e.keyCode === 13) {
            e.preventDefault();
            return false;
        }
    });
}

function crearTablaListaAT(respuesta){
	// Contenedor donde quieres insertar la tabla (crea uno en tu HTML o usa body)
	$("#tablamostrarat").empty(); // Limpia antes de crear la tabla

	// Crear tabla
	let tabla = $("<table></table>").attr("id", "miTabla").addClass("table display AllDataTables table-condensed table-hover");

	// Crear fila de encabezado
	let thead = $("<thead></thead>");
	let filaHeader = $("<tr></tr>");

	filaHeader.append("<th>Cod Producto</th>");
	filaHeader.append("<th>Nombre</th>");
	filaHeader.append("<th>Cliché</th>");

	thead.append(filaHeader);
	tabla.append(thead);

	// Crear cuerpo de la tabla
	let tbody = $("<tbody></tbody>");
	let aux_productoId = '';			
	$.each(respuesta, function(index, item) {
		let fila = $("<tr></tr>");
		aux_productoId = `<a class="btn-accion-tabla btn-sm tooltipsC" title="" onclick="genpdfAcuTec(${item.id},null,1,'myMostrarAtCliche','ver-arte-acuerdo-tecnico')" data-original-title="Acuerdo Técnico PDF" aria-describedby="tooltip895039">
										${item.producto_id}
									</a>`
		if(item.at_impresofoto == null || item.at_impresofoto == ''){
			aux_cliche = "No";
		}else{
			aux_cliche = 
					`<a style="padding-left: 0px;" class="btn-accion-tabla btn-sm tooltipsC" title="Cliche" onclick="verpdf2('at/${item.at_impresofoto}',2,'myMostrarAtCliche','ver-arte-acuerdo-tecnico')"> 
						<i class="fa fa-fw fa-photo"></i>
					</a>`;
		}
		fila.append("<td>" + aux_productoId + "</td>");
		var complemento = item.at_complementonomprod ? ", " + item.at_complementonomprod : "";
		fila.append(`<td>${item.producto_nombre}<br>
						<small class="text-muted">${item.at_desc}${complemento}</small>
					</td>`);
		fila.append("<td>" + aux_cliche + "</td>");
		tbody.append(fila);
	});

	tabla.append(tbody);

	// Insertar la tabla en el contenedor
	$("#tablamostrarat").append(tabla);
	$("#miTabla").DataTable({
		'paging'      : true, 
		'lengthChange': true,
		'searching'   : true,
		'ordering'    : true,
		'info'        : true,
		'autoWidth'   : false,
		"language": {
			//"url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
			"url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
		}
	});
}
function embalajePlastiservi(){
	let aux_val = $("#at_embalajeplastservi").val();
	if(aux_val == "1" || aux_val == ""){
		$(".embalaje").prop("disabled", true);
		$(".embalaje").val("")
	}else{
		$(".embalaje").prop("disabled", false);
	}
}

function desvEspesor(aux_valor,aux_desc){
	aux_desv = "";
	if(aux_valor > 0){
		if(aux_desc == "Baja" || aux_desc == "Mezcla" || aux_desc == "PP"){
			switch(true) {
				case aux_valor >= 0.010 && aux_valor <= 0.040:
					aux_desv = "±2 µ";
					break;
				case aux_valor >= 0.041 && aux_valor <= 0.080:
					aux_desv = "±3 µ";
					break;
				case aux_valor >= 0.081 && aux_valor <= 0.090:
					aux_desv = "±4 µ";
					break;
				case aux_valor >= 0.091 && aux_valor <= 0.140:
					aux_desv = "±5 µ";
					break;
				//case aux_valor >= 0.141 && aux_valor <= 0.200:
				case aux_valor >= 0.141:
					aux_desv = "±7 µ";
					break;
			}		
		}else{
			switch(true) {
				case aux_valor >= 0.010 && aux_valor <= 0.013:
					aux_desv = "±1 µ";
					break;
				case aux_valor >= 0.014 && aux_valor <= 0.018:
					aux_desv = "±2 µ";
					break;
				case aux_valor >= 0.019 && aux_valor <= 0.030:
					aux_desv = "±3 µ";
					break;
				case aux_valor >= 0.031 && aux_valor <= 0.050:
					aux_desv = "±4 µ";
					break;
				case aux_valor >= 0.051:
					aux_desv = "±5 µ";
					break;
				}
		}
	}
	return aux_desv;

}

function desvAnchoLargo(aux_valor){
	aux_desv = "";
	if(aux_valor > 0){
		switch(true) {
			case aux_valor <= 50:
				aux_desv = "±1 CM";
				break;
			case aux_valor > 50 && aux_valor <= 150:
				aux_desv = "±2 CM";
				break;
			// Tramo 151 a 300 y tramo 301 en adelante: antes todo lo mayor a 150
			// caia en ±3 CM. Se agrega el cuarto tramo (±4 CM) que faltaba respecto
			// de la tabla de tolerancias de Control de Calidad.
			case aux_valor > 150 && aux_valor <= 300:
				aux_desv = "±3 CM";
				break;
			default:
				aux_desv = "±4 CM";
				break;
		}
	}
	return aux_desv;
}

$("#btnbuscarproductogenNew").click(function(event){
    //$(this).val("");
    $(".input-sm").val('');
    aux_id = $("#producto_idPxP").val();
    if( aux_id == null || aux_id.length == 0 || /^\s+$/.test(aux_id) ){
        $("#divprodselec").hide();
        $("#productos").html("");
    }else{
        arraynew = aux_id.split(',')
        $("#productos").html("");
        for(var i = 0; i < arraynew.length; i++){
            $("#productos").append("<option value='" + arraynew[i] + "' selected>" + arraynew[i] + "</option>")
        }
        $("#divprodselec").show();
    }
	if (!tablaProductoInicializada) {
		configTablaProd(); // ← AQUÍ recién se inicializa
		tablaProductoInicializada = true;
	}
    $("#myModalBuscarProd").modal('show');
});
let aux_nomCamProductoNew = "";
function buscarproductoGenNew(obj){
    $(".input-sm").val('');
    aux_id = $($(obj).attr("nomCampProducto")).val();
	aux_nomCamProductoNew = $(obj).attr("nomCampProducto");
    if( aux_id == null || aux_id.length == 0 || /^\s+$/.test(aux_id) ){
        $("#divprodselec").hide();
        $("#productos").html("");
    }else{
        arraynew = aux_id.split(',')
        $("#productos").html("");
        for(var i = 0; i < arraynew.length; i++){
            $("#productos").append("<option value='" + arraynew[i] + "' selected>" + arraynew[i] + "</option>")
        }
        $("#divprodselec").show();
    }
	if (!tablaProductoInicializada) {
		configTablaProd(); // ← AQUÍ recién se inicializa
		tablaProductoInicializada = true;
	}
    $("#myModalBuscarProd").modal('show');

}

function llenarPantallaProductoNew(respuesta){
	//console.log(respuesta);
	$("#nombreprodM").val(respuesta['nombre']);
	$("#codintprodM").val(respuesta['codintprod']);
	$("#cla_nombreM").val(respuesta['cla_nombre']);
	$("#diamextmmM").val(respuesta['diametro']);
	if(respuesta['espesor'] == 0){
		$("#espesorM").val('');
		$("#espesor1M").val('');
		$("#espesor1M").attr('valor','');
	}else{
		$("#espesorM").val(respuesta['espesor']);
		$("#espesor1M").val(respuesta['espesor']);
		$("#espesor1M").attr('valor',respuesta['espesor']);
	}
	$("#longM").val(respuesta['long']);
	if(respuesta['long'] == 0){
		$("#largoM").val('');
		$("#largoM").attr('valor','');
	}else{
		$("#largoM").val(respuesta['long']);
		$("#largoM").attr('valor',respuesta['long']);	
	}
	aux_peso = respuesta['peso'];
	aux_peso = aux_peso.toFixed(3);
	// Si el producto tiene acuerdo técnico, el peso unitario real es el del acuerdo (at_peso),
	// no el peso genérico del producto.
	if(respuesta.acuerdotecnico != null && respuesta.acuerdotecnico.at_peso > 0){
		aux_peso = respuesta.acuerdotecnico.at_peso;
	}
	$("#pesoM").val(aux_peso);
	$("#pesoM").attr('valorini',aux_peso);
	$("#tipounionM").val(respuesta['tipounion']);
	$("#precioM").val(respuesta['precio']);
	$("#precioM").attr('valor',respuesta['precio']);
	$("#precioM").attr('preciokgini',respuesta['precio']);
	$("#precioxkilorealM").val(respuesta['precio']);
	$("#precioxkilorealM").attr('valor',respuesta['precio']);
	$("#precionetoM").val(respuesta['precioneto']);
	$("#precionetoM").attr('valor',respuesta['precioneto']);
	//alert(respuesta['precio']);

	$("#unidadmedida_idM").val(respuesta['unidadmedidafact_id']);
	$("#anchoM").val('');
	$("#anchoM").attr('valor','');
	if(respuesta['at_ancho'] != null){
		$("#anchoM").val(respuesta['at_ancho']);
		$("#anchoM").attr('valor',respuesta['at_ancho']);	
		$("#diamextmmM").val(respuesta['at_ancho']);
		$("#diamextmmM").attr('valor',respuesta['at_ancho']);	
	}
	if(respuesta['at_largo'] != null){
		$("#longM").val(respuesta['at_largo']);
		$("#longM").attr('valor',respuesta['at_largo']);	
		$("#largoM").val(respuesta['at_largo']);
		$("#largoM").attr('valor',respuesta['at_largo']);
	}
	if(respuesta['at_espesor'] != null){
		$("#espesorM").val(respuesta['at_espesor']);
		$("#espesorM").attr('valor',respuesta['at_espesor']);	
		$("#espesor1M").val(respuesta['at_espesor']);
		$("#espesor1M").attr('valor',respuesta['at_espesor']);
	}
	/*
	if(respuesta['at_tiposello_desc'] != null){
		$("#cla_nombreM").val(respuesta['at_tiposello_desc']);
		$("#cla_nombreM").attr('valor',respuesta['at_tiposello_desc']);	
	}
	*/
	$("#obsM").val('');
	$("#tipoprodM").attr('valor',respuesta['tipoprod']);
	$("#stakilos").val(respuesta['stakilos']);
	$("#categoriaprod_id").val(respuesta['categoriaprod_id']);
	$("#acuerdotecnico_id").val(respuesta['acuerdotecnico_id']);
	$("#at_unidadmedida_idM").val(respuesta['at_unidadmedida_id']);
	activarCajasPreciokgUni();
	mostrardatosadUniMed(respuesta);
	llenarselectbodega(respuesta);

	llenarcampostockM(respuesta);

	$(".selectpicker").selectpicker('refresh');					
	//$("#cantM").change();
	quitarverificar();
	$("#producto_idM").keyup();
	$("#cantM").focus();
	totalizarItem(1);
	if($("#precionetoM").attr("valor")>0){
		$("#precionetoM").blur();
	}
}

function precioUnitSinCompEmbalaje(aux_datosproducto){
	//console.log(aux_datosproducto);
	aux_totalpreciocomp = 0;
	let tooltipComp = "";

	/* console.log("Componente ID:", comp.productocomp_id);
	console.log("Cantidad:", comp.cant);
	console.log("Precio Neto:", comp.precioneto); */
	//console.log("Producto:", aux_datosproducto.productocomps);
	aux_datosproducto.productocomps.forEach(comp => {
		tooltipComp += 
			`${comp.cant} ${comp.producto.nombre} $ ${comp.precioneto}<br>`;

		aux_totalpreciocomp += comp.cant * comp.precioneto;
	});
	// Eliminar el último &#13;&#10; del final
	tooltipComp = tooltipComp.replace(/<br>$/, '');
	
	htmlPrecio = "";
	if(aux_totalpreciocomp == 0){
		aux_totalpreciocomp = "";
	}else{
		/* aux_totalpreciocomp = $("#precionetoM").attr("valor") - aux_totalpreciocomp;
		aux_totalpreciocomp = (aux_totalpreciocomp > 0 ? " (" + MASKLA(aux_totalpreciocomp,3) + ")" : ""); */
		let diferencia = $("#precionetoM").attr("valor") - aux_totalpreciocomp;
		// data-original-title="Acuerdo Técnico PDF"
		if (diferencia > 0) {
			htmlPrecio += `<a class="btn-accion-tabla btn-xs tooltipsC" title="PreUnit sin Comp: ${MASKLA(diferencia, 3)}<br>${tooltipComp}">
								(${MASKLA(diferencia, 3)})
							</a>`;
			/* htmlPrecio += ' <span class="precio-comp-tooltip text-primary" ' +
				'data-toggle="tooltip" ' +
				'title="' + tooltipComp + '">' +
				'(' + MASKLA(diferencia, 3) + ')' +
				'</span>'; */
		}
	}
	return htmlPrecio;
}

function convertirCadenaAProductoInsumos(cadena) {
    if (!cadena) {
        return [];
    }
    const items = cadena.split('|').filter(item => item.trim() !== '');
    return items.map(item => {
        const campos = item.split(';');
        return {
            insumo_id      : campos[0],
            nombre         : campos[1] || '',
            cant           : parseFloat(campos[2]) || 0,
            costounitario  : parseFloat(campos[3]) || 0,
            unidadesproducto: parseFloat(campos[4]) || 0,
        };
    });
}

function convertirCadenaAProductocomps(cadena) {
    // Si la cadena está vacía o es null, retornar objeto con productocomps vacío
    if (!cadena) {
        return {
            productocomps: []
        };
    }
    
    // Separar por | para obtener cada componente
    const items = cadena.split('|').filter(item => item.trim() !== '');
    
    // Transformar cada item al formato que espera la función
    const productocomp = items.map(item => {
        // Separar por ; para obtener los campos
        const campos = item.split(';');
        
        return {
            productocomp_id: campos[0], // Guardamos por si acaso
            cant: parseFloat(campos[2]) || 0, // Convertir a número
            precioneto: parseFloat(campos[3]) || 0, // Convertir a número
            producto: {
                nombre: campos[1] || 'Sin nombre' // El nombre va dentro de producto
            }
        };
    });
    
    console.log("Productocomps convertidos:", productocomp);
    
    // Devolver el objeto con la propiedad productocomps
    return {
        productocomps: productocomp
    };
}
let aux_nomCamInsumoNew = "";
function buscarInsumoGenNew(obj){
    $(".input-sm").val('');
    aux_id = $($(obj).attr("nomcampinsumo")).val();
	aux_nomCamInsumoNew = $(obj).attr("nomcampinsumo");
    if( aux_id == null || aux_id.length == 0 || /^\s+$/.test(aux_id) ){
        $("#divprodselec").hide();
        $("#productos").html("");
    }else{
        arraynew = aux_id.split(',')
        $("#productos").html("");
        for(var i = 0; i < arraynew.length; i++){
            $("#productos").append("<option value='" + arraynew[i] + "' selected>" + arraynew[i] + "</option>")
        }
        $("#divprodselec").show();
    }
	if (!tablaInsumoInicializada) {
		configTablaInsumo(); // ← AQUÍ recién se inicializa
		tablaInsumoInicializada = true;
	}
    $("#myModalBuscarInsumo").modal('show');

}


function precioUnitSinCostoInsumos(aux_datosproducto){
	//console.log(aux_datosproducto);
	aux_totalcostoinsumo = 0;
	let tooltipComp = "";

	/* console.log("Componente ID:", comp.productocomp_id);
	console.log("Cantidad:", comp.cant);
	console.log("Precio Neto:", comp.precioneto); */
	//console.log("Producto:", aux_datosproducto.productocomps);
	(aux_datosproducto.productoinsumos || []).forEach(insumo => {
		aux_costototal = (insumo.costounitario/insumo.unidadesproducto) * insumo.cant;
		tooltipComp += 
			`${MASKLA(insumo.cant, 2)} ${insumo.nombre} $ ${MASKLA(aux_costototal, 2)}<br>`;

		aux_totalcostoinsumo += aux_costototal;
	});
	// Eliminar el último &#13;&#10; del final
	//tooltipComp = tooltipComp.replace(/<br>$/, '');
	
	htmlPrecio = "";
	//console.log(tooltipComp);
	if(aux_totalcostoinsumo == 0){
		aux_totalcostoinsumo = "";
	}else{
		/* aux_totalcostoinsumo = $("#precionetoM").attr("valor") - aux_totalcostoinsumo;
		aux_totalcostoinsumo = (aux_totalcostoinsumo > 0 ? " (" + MASKLA(aux_totalcostoinsumo,3) + ")" : ""); */
		let aux_precionetoM = $("#precionetoM").attr("valor");
		let diferencia = $("#precionetoM").attr("valor") - aux_totalcostoinsumo;
		// data-original-title="Acuerdo Técnico PDF"
		//if (diferencia > 0) {
			aux_title = `PreUnit: ${aux_precionetoM}<br>${tooltipComp}PreUnit - Insumos: ${MASKLA(diferencia, 3)}`;
			aux_title = aux_title.replace(/<br>$/, '');
			htmlPrecio += `<a class="btn-accion-tabla btn-xs tooltipsC" title="${aux_title}">
								(${MASKLA(diferencia, 3)})
							</a>`;
			/* htmlPrecio += ' <span class="precio-comp-tooltip text-primary" ' +
				'data-toggle="tooltip" ' +
				'title="' + tooltipComp + '">' +
				'(' + MASKLA(diferencia, 3) + ')' +
				'</span>'; */
		//}
	}
	return htmlPrecio;
}


$(document).on('changed.bs.select', '#categoriaprod_id', function () {

    let clases = {};

    $('#categoriaprod_id option:selected').each(function () {

        let json = $(this).attr('claseprods');

        if (json) {

            let arr = JSON.parse(json);

            $.each(arr, function (i, item) {
                clases[item.id] = item.nombre;
            });

        }

    });

    let $claseprod_id = $('#claseprod_id');

    $claseprod_id.empty();

    $.each(clases, function (id, nombre) {

        $claseprod_id.append(
            '<option value="'+id+'">'+nombre+'</option>'
        );

    });

    $claseprod_id.selectpicker('refresh');

});

// genpdfOD ya está definida arriba (línea 1540, idéntica) — se omite la duplicada que traía esta rama

/* aux_maxlen es el tope de caracteres de la observacion, y va como PARAMETRO
   porque las rutas que usan esta caja guardan en columnas de distinto tamano:
   el rechazo de OT en ot.obsrechazo, varchar(40), y las anulaciones en
   otanul.obs, varchar(100). Un tope fijo le quitaria a unas lo que le sobra a
   otras. Sin ese argumento la caja se comporta igual que antes, sin tope. */
function procesarReg(id, aux_modulo_id, ruta, updatednum_at, mensaje, staobs, mensajeError = '', nombreobjeto = '', aux_maxlen = 0) {
    var data = {
        id: id,
        nfila: id,
        modulo_id: aux_modulo_id,
        updatednum_at: updatednum_at,
		nombreobjeto: nombreobjeto,
        _token: $('input[name=_token]').val()
    };

    // Crear una caja de texto para la observación y un contenedor para el mensaje de error
    swal({
        title: `¿${mensaje}?`,
        text: "Esta acción no se puede deshacer!",
        content: createCustomContent(mensajeError,staobs,aux_maxlen), // Función para añadir la caja de texto y mensaje
        buttons: {
            cancel: "Cancelar",
            confirm: "Aceptar"
        },
        icon: 'warning',
        onOpen: () => {
            // Enfocar automáticamente en el input
            const inputField = document.getElementById('observacion');
            if (inputField) {
                inputField.focus();
            }
        },
    }).then((value) => {
        if (value) {
            // Obtener el valor de la caja de texto de observaciones
            if(staobs == 1){
                /* Los saltos de linea pasan a espacio: la caja es de varias
                   lineas para poder leer lo que se escribe, pero en 40 o 100
                   caracteres no caben parrafos y un salto dentro de la
                   observacion descuadra los listados y el PDF. */
                var observacion = document.getElementById('observacion').value
                    .replace(/\s*[\r\n]+\s*/g, ' ').trim();
                if (!observacion ) {
					//console.log($("#" + nombreobjeto).attr('id'));
                    // Mostrar mensaje de error si el campo está vacío
                    procesarReg(id, aux_modulo_id, ruta, updatednum_at, mensaje,1,"El campo no puede quedar en blanco",nombreobjeto,aux_maxlen);
        
                    /* document.getElementById('error-message').textContent = "El campo no puede quedar en blanco";
                    return swal({
                        title: "Error",
                        text: "El campo de observación no puede quedar en blanco",
                        icon: "error",
                        buttons: {
                            confirm: "Aceptar"
                        }
                    }).then((value) => {
                        procesarReg(id, aux_modulo_id, ruta, updatednum_at, mensaje,"El campo no puede quedar en blanco")
                    }); */
                } else {
                    // Limpiar el mensaje de error y enviar la solicitud AJAX
                    document.getElementById('error-message').textContent = "";
                    data.obs = observacion; // Añadir la observación a los datos
                    //console.log(data);
                    ajaxRequestGeneral(data, ruta, 'procesarDTE');
                }
            }else{
                ajaxRequestGeneral(data, ruta, 'procesarDTE');
            }
        }
    });
	const inputField = document.getElementById('observacion');
	if (inputField) {
		inputField.focus();
	}


}

// Función para crear el contenido personalizado
function createCustomContent(mensajeError,staobs,aux_maxlen) {
	if(staobs == 1){
		var container = document.createElement('div');

		/* Caja de varias lineas: era un input de una sola y no se alcanzaba
		   a leer lo que se escribia. El valor se lee igual con .value, asi
		   que la validacion de obligatorio no cambia. */
		var input = document.createElement('textarea');
		input.id = 'observacion';
		input.rows = 2;
		input.placeholder = 'Ingrese su observación aquí';
		input.style.width = '100%';
		input.style.marginBottom = '4px';
		input.style.resize = 'vertical';

		/* El tope lo pone quien llama, segun la columna donde se guarda. */
		aux_maxlen = parseInt(aux_maxlen, 10) || 0;
		if (aux_maxlen > 0) {
			input.maxLength = aux_maxlen;
		}

		// Contador, para no descubrir el tope al chocar con el
		var contador = document.createElement('div');
		contador.id = 'observacion-contador';
		contador.style.fontSize = '11px';
		contador.style.textAlign = 'right';
		contador.style.marginBottom = '6px';
		contador.style.color = '#888';
		var pintarContador = function () {
			var aux_n = input.value.length;
			if (aux_maxlen > 0) {
				contador.textContent = aux_n + ' / ' + aux_maxlen;
				/* Se avisa al acercarse, no solo al llegar. */
				contador.style.color = (aux_n >= aux_maxlen) ? '#dd4b39'
					: ((aux_n >= aux_maxlen - 10) ? '#f0ad4e' : '#888');
			} else {
				contador.textContent = aux_n + ' caracteres';
			}
		};
		pintarContador();
		input.addEventListener('input', pintarContador);
	
		// Crear el contenedor para el mensaje de error
		var errorMessage = document.createElement('div');
		errorMessage.id = 'error-message';
		errorMessage.style.color = 'red';
		errorMessage.style.fontSize = '12px';
		errorMessage.textContent = mensajeError; // Mostrar el mensaje inicial si existe
	
		// Añadir elementos al contenedor
		container.appendChild(input);
		container.appendChild(contador);
		container.appendChild(errorMessage);
		const inputField = document.getElementById('observacion');
		if (inputField) {
			inputField.focus();
		}
	
	
		return container;
	
	}
}

$("#precioM").change(function(){
	$("#precioM").attr("sta_modif",1);
	$("#precionetoM").attr("sta_modif",0);
});
$("#precionetoM").change(function(){
	$("#precioM").attr("sta_modif",0);
	$("#precionetoM").attr("sta_modif",1);
});
$("#totalkilosM").change(function(){
	$("#totalkilosM").attr("sta_modif",1);
	totalizarItem(0);
});

$("#totalkilosM").blur(function(){
	if($("#totalkilosM").attr("sta_modif") == 1){
		totalizarItem(0);
	}
});

/* ─────────────────────────────────────────────────────────────────────────────
 * Utilidades de cálculo de peso — Módulo de Producción
 * Disponibles globalmente para cualquier JS del proyecto.
 * ───────────────────────────────────────────────────────────────────────────── */

/**
 * guardarValorPrev — memoriza el valor numérico del input al entrar (focus).
 *
 * Se llama con onfocus="guardarValorPrev(this)" en cualquier input que use
 * los helpers calcularPeso / calcularCant. Permite detectar si el usuario
 * realmente modificó el valor antes de ejecutar el recálculo en el blur,
 * evitando cálculos innecesarios al navegar con Tab sin tocar el campo.
 *
 * Uso:  <input ... onfocus="guardarValorPrev(this)" onblur="calcularPeso(this)">
 */
function guardarValorPrev(input) {
    // Guarda el valor numérico actual (atributo 'valor') como referencia
    $(input).data('prev-valor', $(input).attr('valor'));
}

/**
 * pesoUnitario — calcula el peso por unidad a partir de los parámetros del
 * Acuerdo Técnico (AT) almacenados en atributos data-* del input #espesorprod{id}.
 *
 * Replica la lógica de pesounitat() definida en app/Helpers/biblioteca.php.
 * Al ser JS puro no requiere ninguna llamada AJAX al backend.
 *
 * Convención de data-* esperados en el input #espesorprod{id}
 * (se inyectan en createdRow del DataTable de cada módulo):
 *   data-ancho       → acuerdotecnico.at_ancho
 *   data-largo       → acuerdotecnico.at_largo
 *   data-pe          → materiaprima.pe  (densidad del material)
 *   data-formatofilm → acuerdotecnico.at_formatofilm
 *   data-um-id       → acuerdotecnico.at_unidadmedida_id
 *   data-doble       → 2 = bolsa (2 capas) | 1 = film (categoriaprod_id = 13)
 *
 * Fórmula principal:
 *   peso_unit = ancho × largo × espesor × pe / 1000 × doble
 *
 * Casos especiales (mismo orden que el PHP):
 *   1. at_formatofilm > 0       → devuelve at_formatofilm directamente
 *   2. at_unidadmedida_id = 7  → peso unitario = 1 (UM especial)
 *   3. espesor = 0              → devuelve 0 (sin espesor no hay fórmula)
 *
 * Nota: el backend fuerza at_peso = 0 antes de llamar pesounitat(), por eso
 * aquí se omite ese campo y se aplica siempre la fórmula dimensional.
 *
 * @param  {string|number} id  — sufijo numérico del input (#espesorprod{id})
 * @return {number}            — peso unitario calculado
 */
function pesoUnitario(id) {
    var $esp        = $("#espesorprod" + id);
    var espesor     = parseFloat($esp.attr('valor'))       || 0;
    var formatofilm = parseFloat($esp.data('formatofilm')) || 0;
    var umId        = parseInt($esp.data('um-id'))         || 0;
    var ancho       = parseFloat($esp.data('ancho'))       || 0;
    var largo       = parseFloat($esp.data('largo'))       || 0;
    var pe          = parseFloat($esp.data('pe'))          || 0;
    var doble       = parseInt($esp.data('doble'))         || 2;

    if (formatofilm > 0) return formatofilm;   // caso: formato film fijo (sin fórmula)
    if (umId === 7)      return 1;             // caso: UM especial, 1 kg por unidad
    if (espesor === 0)   return 0;             // sin espesor no se puede calcular
    return (ancho * largo * espesor * pe / 1000) * doble;
}

function updateRF(notaventadetalle_id, chkRF){
	swal({
		title: '¿ Seguro desea cambiar el estado de requiere fabricación ?',
		//text: "Se eliminaran todos los item asociados a la guia: ",
		icon: 'warning',
		buttons: {
			cancel: "Cancelar",
			confirm: "Aceptar"
		},
	}).then((value) => {
		if (value) {
			//console.log('NVDet: ' + notaventadetalle_id, "checked: " + chkRF.checked);
			var data = {
				notaventadetalle_id: notaventadetalle_id,
				rf : (chkRF.checked ? 1 : 0),
				_token: $('input[name=_token]').val()
			};
			//respuesta= ajaxRequestGeneral(data,'/notaventa/updateRF', "ProcesarAlgo");
			// ajaxRequestGeneral es async y no retorna la respuesta: se usa $.ajax directo
			$.ajax({
				url: '/notaventa/updateRF',
				type: 'POST',
				data: data,
				success: function(respuesta) {
					Biblioteca.notificaciones(respuesta.mensaje, 'Plastiservi', respuesta.tipo_alert);
					if (respuesta.id == 0) {
						// Si falló, revertir el checkbox al estado anterior
						chkRF.checked = !chkRF.checked;
					}
				},
				error: function() {
					Biblioteca.notificaciones('Error de conexión.', 'Plastiservi', 'error');
					chkRF.checked = !chkRF.checked;
				}
			});
		}else{
			chkRF.checked = !chkRF.checked;
		}
	});
}

// genpdfFACDin ya está definida arriba (línea 4727, funcionalmente idéntica) — se omite la duplicada que traía esta rama
