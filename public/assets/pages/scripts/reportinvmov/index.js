$(document).ready(function () {
    Biblioteca.validacionGeneral('form-general');

    $('.date-pickermes').datepicker({
        language: "es",
        format: "MM yyyy",
        viewMode: "years", 
        minViewMode: "months",
        autoclose: true,
		todayHighlight: true
    }).datepicker("setDate");


    $("#btnconsultarpage").click(function()
    {
        consultarpage(datosInvmov());
    });


    $("#btnpdf1").click(function()
    {
        consultarpdf(datosInvmov());
    });

    //alert(aux_nfila);
    $('.datepicker').datepicker({
		language: "es",
        autoclose: true,
        clearBtn : true,
		todayHighlight: true
    }).datepicker("setDate");
    
    $("#rut").focus(function(){
        eliminarFormatoRut($(this));
    });

    arrayBodegas = [];
    $("#invbodega_id option").each(function(){
        //console.log(this);
        //console.log('Opcion: '+$(this).text()+' Valor: '+ $(this).attr('value')+' Sucursal: '+ $(this).attr('sucursal_id'));
        var objeto =   {
            id: $(this).attr('value'),
            nombre: $(this).text(),
            sucursal_id: $(this).attr('sucursal_id')
        };
        arrayBodegas.push(objeto);
    });
    //Lo agregas al array.
    $("#invbodega_id").empty();
    $(".selectpicker").selectpicker('refresh');
    if($("#sucursal_id").val() > 0){
		llenarbodegas($("#sucursal_id").val())
	}


});



function ajaxRequest(data,url,funcion) {
	$.ajax({
		url: url,
		type: 'POST',
		data: data,
		success: function (respuesta) {
			if(funcion=='aprobarcotvend'){
				if (respuesta.mensaje == "ok") {
					$("#fila"+data['nfila']).remove();
					Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
				} else {
					if (respuesta.mensaje == "sp"){
						Biblioteca.notificaciones('Registro no tiene permiso procesar.', 'Plastiservi', 'error');
					}else{
						Biblioteca.notificaciones('El registro no pudo ser procesado, hay recursos usandolo', 'Plastiservi', 'error');
					}
				}
            }
            if(funcion=='vistonotaventa'){
				if (respuesta.mensaje == "ok") {
					//$("#fila"+data['nfila']).remove();
                    Biblioteca.notificaciones('El registro fue procesado con exito', 'Plastiservi', 'success');
                    
				} else {
					if (respuesta.mensaje == "sp"){
						Biblioteca.notificaciones('Registro no tiene permiso procesar.', 'Plastiservi', 'error');
					}else{
						Biblioteca.notificaciones('El registro no pudo ser procesado, hay recursos usandolo', 'Plastiservi', 'error');
					}
				}
            }
		},
		error: function () {
		}
	});
}

function datosInvmov(){
    var data1 = {
        annomes           : $("#annomes").val(),
        sucursal_id       : $("#sucursal_id").val(),
        fechad            : $("#fechad").val(),
        fechah            : $("#fechah").val(),
        areaproduccion_id : $("#areaproduccion_id").val(),
        producto_idPxP    : $("#producto_idPxP").val(),
        invbodega_id      : $("#invbodega_id").val(),
        buscarxdesc       : $("#buscarxdesc").val(),
        /* || "" porque en un select multiple .val() devuelve null si no hay nada
           marcado, y concatenado en la URL viajaria como el texto "null". */
        invmovmodulo_id   : $("#invmovmodulo_id").val() || "",
        destino           : $("#destino").val() || "",
        _token            : $('input[name=_token]').val()
    };

    var data2 = "?annomes="+data1.annomes +
    "&sucursal_id="+data1.sucursal_id +
    "&fechad="+data1.fechad +
    "&fechah="+data1.fechah +
    "&areaproduccion_id="+data1.areaproduccion_id +
    "&producto_idPxP="+data1.producto_idPxP +
    "&invbodega_id="+data1.invbodega_id +
    "&buscarxdesc="+data1.buscarxdesc +
    "&invmovmodulo_id="+data1.invmovmodulo_id +
    "&destino="+data1.destino

    var data = {
        data1 : data1,
        data2 : data2
    };

    return data;
}

function consultarpage(data){
    $.ajax({
        url: '/reportinvmov/totalizarRep/' + data.data2,
        type: 'GET',
        success: function (datos) {
            $("#totalcant").html(MASKLA(datos.aux_totalcant,2));
            //$("#totaldinero").html(MASKLA(datos.aux_totaldinero,0));
        }
    });
        

    $("#tabla-data-invmov").dataTable().fnDestroy();
    //return 0;
    $('#tabla-data-invmov').DataTable({
        'paging'      : true, 
        'lengthChange': true,
        'searching'   : true,
        'ordering'    : true,
        'info'        : true,
        'autoWidth'   : false,
        'processing'  : true,
        'serverSide'  : true,
        'ajax'        : "/reportinvmov/reporte/" + data.data2,
        'order': [[ 0, "asc" ]],
        'columns'     : [
            {data: 'id'},
            {data: 'usuario'},
            {data: 'invmovdet_id'},
            {data: 'invmovmodulo_id'},
            {data: 'fechahora'},
            {data: 'desc'},
            {data: 'producto_id'},
            {data: 'producto_nombre'},
            {data: 'invmovmodulo_nombre'},
            {data: 'destino_txt'},
            {data: 'invbodega_nombre'},
            {data: 'cant'},
            // unidad de medida del detalle (invmovdet.unidadmedida_id)
            {data: 'unidadmedida_nombre'}
        ],
		"language": {
            //"url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
            "url": "https://cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        "createdRow": function ( row, data, index ) {
            /*
            aux_text = 
                "<a class='btn-accion-tabla btn-sm tooltipsC' title='Orden de Despacho' onclick='genpdfOD(" + data.id + ",1)'>"+
                    data.id +
                "</a>";
            $('td', row).eq(0).html(aux_text);
            */
            aux_text = 
			"<a class='btn-accion-tabla btn-sm tooltipsC' title='Movimiento de Inv' onclick='genpdfINVMOV(" + data.id + ",1)'>"+
				data.id +
			"</a>";
			$('td', row).eq(0).html(aux_text);

            $('td', row).eq(0).attr('data-search',data.id);
            $('td', row).eq(2).attr('data-search',data.invmovdet_id);
            aux_text = "";
            switch (data.invmovmodulo_id) {
				case 1:
					aux_text = 
					"<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Entrada Salida de Inv: " + data.idmovmod + "' onclick='genpdfINVENTSAL(" + data.idmovmod + ",1)'>"+
						data.idmovmod +
					"</a>";
					break;
				case 2:
                    if(data.idmovmod !== null){
                        aux_text = 
                        "<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Orden despacho: " + data.idmovmod + "' onclick='genpdfOD(" + data.idmovmod + ",1)'>"+
                            + data.idmovmod +
                        "</a>";
                    }
                    break;    
                case 3:
                    if(data.idmovmod !== null){
                        aux_text = 
                        "<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Orden despacho: " + data.idmovmod + "' onclick='genpdfOD(" + data.idmovmod + ",1)'>"+
                            + data.idmovmod +
                        "</a>";
                    }
                    break;
                case 4:
					aux_text = 
					"<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Inicio o cierre de mes: " + data.id + "' onclick='genpdfINVMOV(" + data.id + ",1)'>"+
						data.id +
					"</a>";
					break;
				case 5:
					aux_text = 
					"<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Solicitud despacho: " + data.idmovmod + "' onclick='genpdfSD(" + data.idmovmod + ",1)'>"+
						+ data.idmovmod +
					"</a>";	
					break;
				case 6:
					aux_text = "<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Rechazo Orden despacho: " + data.idmovmod + "' onclick='genpdfODRec(" + data.idmovmod + ",1)'>" +
						data.idmovmod +
					"</a>";
					break;
				case 7:
                    if(data.idmovmod !== null){
                        aux_text = "<a class='btn-accion-tabla btn-sm tooltipsC' title='PDF Pesaje: " + data.idmovmod + "' onclick='genpdfPESAJE(" + data.idmovmod + ",1)'>" +
                            data.idmovmod +
                        "</a>";
                    }
                    break;
				case 9:
                    if(data.idmovmod !== null){
                        // En el modulo Produccion, invmov.idmovmod guarda el opdetregprod_id,
                        // o sea el lote. El enlace estaba sin onclick y no hacia nada: ahora abre
                        // la etiqueta de ese lote. Se usa la version con permiso de general.js
                        // (valida 'ver-etiqueta-registro-produccion' y avisa si el usuario no lo tiene).
                        // Entrada y salida de una misma aprobacion comparten idmovmod, asi que
                        // las dos filas abren la etiqueta del mismo lote: es lo correcto.
                        aux_text = "<a class='btn-accion-tabla btn-sm tooltipsC' style='cursor:pointer;' title='Etiqueta del lote: " + data.idmovmod + "' onclick='verEtiquetaEtapaConPermiso(" + data.idmovmod + ",\"ver-etiqueta-registro-produccion\")'>" +
                            data.idmovmod +
                        "</a>";
                    }
                    break;
                default:
					//aux_text = "Falta asignar PDF"
			}
			$('td', row).eq(3).html(aux_text);

            $('td', row).eq(4).attr('data-order',data.fechahora);
            aux_fecha = new Date(data.fechahora);
            $('td', row).eq(4).html(fechaddmmaaaa(aux_fecha));

            if(data.acuerdotecnico_id != null){
                aux_text = 
                `<a style="padding-left: 0px;" class="btn-accion-tabla btn-sm tooltipsC" title="Acuerdo Técnico">
                    ${data.producto_id}
                </a>`;
                $('td', row).eq(6).html(aux_text);
                $('td', row).eq(6).attr('onClick', 'genpdfAcuTec(' + data.acuerdotecnico_id + ',null,1,"");');
            }
            
            /* 11 y no 10: la columna Destino se agrego antes de Cant. */
            $('td', row).eq(11).attr('data-order',data.cant);
            $('td', row).eq(11).attr('style','text-align:right');
            aux_text = MASKLA(data.cant,2);
            $('td', row).eq(11).html(aux_text);
            if(data.cant != 0){
                aux_text = MASKLA(data.cantkg,2);
                $('td', row).eq(11).attr('title',aux_text + ' Kg.');
            }else{
                $('td', row).eq(11).attr('title','0 Kg.');
            }
        }
      });
}


function consultarpdf(data){
    $.ajax({
        url: '/notaventaconsulta/exportPdf',
        type: 'GET',
        data: data,
        success: function (datos) {
            $("#midiv").html(datos);
            /*
            if(datos['tabla'].length>0){
                $("#tablaconsulta").html(datos['tabla']);
            }
            */
        }
    });
}


$("#btnbuscarproducto").click(function(event){
    $(this).val("");
    $(".input-sm").val('');
    if (!tablaProductoInicializada) {
        configTablaProd(); // ← AQUÍ recién se inicializa
        tablaProductoInicializada = true;
    }
    /* data = datosInvmov();
    $('#tabla-data-productos').DataTable().ajax.url( "producto/productobuscarpage/" + data.data2 + "&producto_id=" ).load(); */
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
    $('#myModalBuscarProd').modal('show');
});

function copiar_codprod(id,codintprod){
    $("#myModalBuscarProd").modal('hide');
    aux_id = $("#producto_idPxP").val();
    if( aux_id == null || aux_id.length == 0 || /^\s+$/.test(aux_id) ){
        $("#producto_idPxP").val(id);
    }else{
        $("#producto_idPxP").val(aux_id + "," + id);
    }
	//$("#producto_idM").blur();
	$("#producto_idPxP").focus();
}

$("#btnpdf").click(function(event){
    data = datosInvmov();
    //alert(cadena);
    $('#contpdf').attr('src', '/reportinvmov/exportPdf/'+data.data2);
    //$('#contpdf').attr('src', '/notaventa/'+id+'/'+stareport+'/exportPdf');
	$("#myModalpdf").modal('show')
});

$("#sucursal_id").change(function(){
	id = $(this).val();
	llenarbodegas(id)
});

function llenarbodegas(sucursal_id){
    $("#invbodega_id").empty();
    for (let i = 0; i < arrayBodegas.length; i++) {
        if(sucursal_id == arrayBodegas[i].sucursal_id){
            $("#invbodega_id").append(`<option value="${arrayBodegas[i].id}" sucursal_id="${arrayBodegas[i].sucursal_id}">${arrayBodegas[i].nombre}</option>`)
        }
    }
    $(".selectpicker").selectpicker('refresh');
/*San Bernardo, busqueda en tiempo real, lo cambie
//Ahora lleno un array en php y luego lo recorro en JS
    tablascolsultainv($("#sucursal_id").val());
*/
}

//Esta funcion ya no la estoy usando porque lleno una array en php y luego recorro para llenar el select
function tablascolsultainv(id){
    $("#invbodega_id").empty();
    if((id == "" || id == "0" || id == "x") == false){
        var data = {
            id: id,
            _token: $('input[name=_token]').val()
        };
        //console.log(data);
        
        $.ajax({
            url: '/sucursal/tablascolsultainv',
            type: 'POST',
            data: data,
            success: function (respuesta) {
                $.each(respuesta.invbodegas, function(index,value){
                    $("#invbodega_id").append("<option value='" + value.id + "'>" + value.nombre + "</option>")
                });
                $(".selectpicker").selectpicker('refresh');
            }
        });    
    }else{
        $(".selectpicker").selectpicker('refresh');
    }
}

function exportarExcel() {
    data = datosInvmov();
    data.data1.sta_excel = 1; // Indicar que se desea exportar a Excel
    $.ajax({
        url: '/reportinvmov/reporte/' + data.data2, // ajusta la URL de la solicitud al endpoint correcto
        type: 'GET',
        //data: data.data1,
        dataType: 'json',
        success: function(data) {
            //console.log(data);
        // Crear una matriz para los datos de Excel
            var datosExcel = [];

            // Destino: la nota de venta a la que pertenece el movimiento, o Stock
            datosExcel.push(["ID","Usuario","ID Detalle","ID Origen","FechaHora","Descripción","Obs","ID Producto","Nombre Producto","Módulo Origen","Destino","Bodega","Cantidad","Cant Kg","UniMed"]);

            // Agregar los datos de la tabla al arreglo
            data.data.forEach(function(registro) {
                //datosExcel.push(encabezadosExcel);
                aux_origen = registro.id;
                switch (registro.invmovmodulo_id) {
                    case 1:
                        aux_origen = registro.idmovmod;
                        break;
                    case 2:
                        if(registro.idmovmod !== null){
                            aux_origen = registro.idmovmod;
                        }
                        break;
                    case 3:
                        if(registro.idmovmod !== null){
                            aux_origen = registro.idmovmod;
                        }
                        break;
                    case 4:
                        aux_origen = registro.id;
                        break;
                    case 5:
                        aux_origen = registro.idmovmod;
                        break;
                    case 6:
                        aux_origen = registro.idmovmod;
                        break;
                    case 7:
                        if(registro.idmovmod !== null){
                            aux_origen = registro.idmovmod;
                        }
                        break;
                    default:
                        //aux_text = "Falta asignar PDF"
                }
                var filaExcel = [
                    registro.id,
                    registro.usuario,
                    registro.invmovdet_id,
                    aux_origen,
                    registro.fechahora,
                    registro.desc,
                    registro.obs,
                    registro.producto_id,
                    registro.producto_nombre,
                    registro.invmovmodulo_nombre,
                    registro.destino_txt,
                    registro.invbodega_nombre,
                    registro.cant,
                    registro.cantkg,
                    registro.unidadmedida_nombre
                ];
                datosExcel.push(filaExcel);
            });

            // Crear el libro de Excel
            var libro = XLSX.utils.book_new();
            var hoja = XLSX.utils.aoa_to_sheet(datosExcel);
            XLSX.utils.book_append_sheet(libro, hoja, 'Datos');

            // Generar el archivo Excel y descargarlo
            XLSX.writeFile(libro, 'reportinvmov.xlsx');
            },
            error: function(xhr, status, error) {
            console.log(error);
        }
    });
}