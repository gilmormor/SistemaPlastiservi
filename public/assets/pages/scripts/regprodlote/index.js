/* ====================================================================
   REGISTRAR PRODUCCION POR LOTE — buscador.

   El operario escribe el CODIGO DE LOTE de la etiqueta del rollo -OT-OP-Lote-
   y, antes de continuar, ve a que producto y a que etapa corresponde. Es la
   confirmacion de que tomo el rollo correcto: equivocarse de rollo significa
   registrar produccion contra otra orden.

   Las tres partes se validan JUNTAS. La OT y la OP son digitos de
   verificacion: si el operario teclea mal el numero de lote, lo mas probable
   es que exista otro lote con ese numero y que el registro se vaya a la orden
   equivocada sin que nada avise. Con las tres partes, un numero mal tecleado
   no cuadra y se rechaza.

   La validacion de verdad esta en el servidor (RegProdLoteController); esto
   solo adelanta el dato para no hacerle perder el viaje.
   ==================================================================== */

/* Codigo cuya ficha esta a la vista, ya armado como "ot-op-lote". Sirve para
   dos cosas: saber si el Enter que llega es el de "ver" o el de "continuar", y
   borrar la ficha en cuanto el codigo deja de coincidir, para que no queden en
   pantalla los datos de un rollo y el numero de otro. */
var RPL_LOTE_VISTO = null;

/* El separador con el que se arma y se parte el codigo. Lo dibuja la vista
   desde la constante del modelo; si algun dia cambia, cambia ahi. */
var RPL_SEP = '-';

$(document).ready(function () {

    /* Mientras escribe NO se consulta nada. Dos cosas si:
       1) Si en una caja llega el CODIGO COMPLETO -pegado o leido con lector de
          codigo de barras, que entrega todo de corrido en el campo con el
          foco-, se reparte entre las tres cajas en vez de quedar inservible.
       2) Se retira la ficha si el codigo ya no es el que se consulto: dejarla
          puesta seria peor que no mostrarla, porque el operario estaria viendo
          un rollo y el campo otro. */
    $('.rpl-parte').on('input', function () {
        if (repartirSiEsCodigoCompleto($(this))) { return; }
        if (propagarSeparador($(this))) { return; }
        if (codigoEscrito() !== RPL_LOTE_VISTO) {
            ocultarFicha();
        }
    });

    /* La consulta sale al salir de cualquiera de las cajas, solo cuando las
       tres estan completas. 'change' solo dispara si el valor cambio, asi que
       entrar y salir sin tocar nada no repite la consulta. */
    $('.rpl-parte').on('change', function () {
        if (repartirSiEsCodigoCompleto($(this))) { return; }
        consultarLote();
    });

    /* Enter: el primero muestra la ficha, el segundo continua.
       Antes enviaba siempre, y asi el operario nunca llegaba a ver la ficha
       -que existe justo para confirmar que es el rollo correcto-. Sigue siendo
       la misma tecla repetida, de modo que no hay que soltar el rollo.
       Si la consulta devolvio un error, el segundo Enter tampoco envia: el
       mensaje ya esta a la vista y entrar solo serviria para que el servidor
       repita el rechazo. Para forzar queda el boton Continuar.
       Un lector de codigo de barras manda Enter al terminar: para entonces ya
       se repartio el codigo, asi que este Enter hace de "ver la ficha". */
    $('.rpl-parte').on('keypress', function (e) {
        if (e.which !== 13) { return; }
        e.preventDefault();

        var aux_cod = codigoEscrito();
        if (aux_cod !== null && aux_cod === RPL_LOTE_VISTO && $('#rpl-ficha').is(':visible')) {
            $('#form-lote').submit();
            return;
        }
        consultarLote();
    });

});

/* Las tres partes tal como estan escritas, o null si falta alguna. */
function partesEscritas() {
    var aux_ot   = $.trim($('#ot_id').val());
    var aux_op   = $.trim($('#op_id').val());
    var aux_lote = $.trim($('#lote_id').val());
    if (aux_ot === '' || aux_op === '' || aux_lote === '') { return null; }
    return { ot: aux_ot, op: aux_op, lote: aux_lote };
}

/* El codigo completo como texto, o null si falta alguna parte. */
function codigoEscrito() {
    var aux_p = partesEscritas();
    if (aux_p === null) { return null; }
    return aux_p.ot + RPL_SEP + aux_p.op + RPL_SEP + aux_p.lote;
}

/* Si en una caja llego el codigo completo de corrido, lo reparte entre las
   tres y devuelve true. Es el caso del lector de codigo de barras y del
   copiar-pegar. Se aceptan los separadores mas probables, porque un lector mal
   configurado puede entregar otro. */
function repartirSiEsCodigoCompleto($campo) {
    var aux_val = $.trim($campo.val());
    if (aux_val === '') { return false; }
    var aux_p = aux_val.split(/[\s\-\/\._]+/).filter(function (x) { return x !== ''; });
    if (aux_p.length !== 3) { return false; }
    for (var i = 0; i < 3; i++) {
        if (!/^\d+$/.test(aux_p[i])) { return false; }
    }
    $('#ot_id').val(aux_p[0]);
    $('#op_id').val(aux_p[1]);
    $('#lote_id').val(aux_p[2]);
    ocultarFicha();
    consultarLote();
    return true;
}

/* Mueve a la caja siguiente lo que venga despues de un separador, y repite en
   cascada. Es lo que hace que el operario pueda teclear "2-2-14" de corrido y
   que un LECTOR funcione desde cualquiera de las tres cajas, no solo desde la
   primera: el lector escribe en la que tenga el foco, y el foco lo mueve esto.

   Antes esto se hacia en el keydown, consumiendo el separador. Eso tenia dos
   fallos: en la ultima caja no hay "siguiente", asi que el foco se quedaba ahi
   y el lector dejaba "2214" de una pieza; y como el separador nunca llegaba al
   valor, el reparto del servidor tampoco podia rescatarlo -los separadores que
   el nunca vio-. */
function propagarSeparador($campo) {
    var aux_val = $campo.val();
    if (!/[\s\-\/\._]/.test(aux_val)) { return false; }

    var aux_p = aux_val.split(/[\s\-\/\._]+/);
    var $todas = $('.rpl-parte');
    var aux_idx = $todas.index($campo);
    var $sig = $todas.eq(aux_idx + 1);

    /* En la ultima caja no hay a donde pasar el resto: se deja tal como esta y
       el servidor lo rechaza con su mensaje. Inventar un reparto aqui seria
       adivinar que quiso decir el operario. */
    if (!$sig.length) { return false; }

    $campo.val(aux_p[0]);
    /* El resto se reinyecta con el separador para que la caja siguiente vuelva
       a aplicar esta misma regla: asi "2-2-14" se reparte entero. */
    var aux_resto = aux_p.slice(1).join(RPL_SEP);
    $sig.val(aux_resto).focus();
    ocultarFicha();
    /* Dispara el input de la caja siguiente para continuar la cascada. */
    $sig.trigger('input');
    return true;
}

function ocultarFicha() {
    $('#rpl-ficha').hide();
    $('#rpl-error').hide();
    RPL_LOTE_VISTO = null;
}

function consultarLote() {
    /* Con el codigo incompleto no hay nada que consultar: se limpia y se sale.
       Preguntar por el lote solo, sin la OT y la OP, mostraria una ficha que
       todavia no se ha verificado. */
    var aux_p = partesEscritas();
    if (aux_p === null) {
        ocultarFicha();
        return;
    }

    $.ajax({
        /* Se mandan las TRES partes: la comprobacion cruzada la hace el
           servidor con el mismo porCodigo() que usa al continuar. Antes el
           servidor devolvia la OT real para compararla aqui, y eso dejaba el
           codigo completo de cualquier lote al alcance de quien pidiera ids. */
        url: RPL_RUTA_CONSULTA + '/' + aux_p.lote,
        data: { ot_id: aux_p.ot, op_id: aux_p.op },
        type: 'GET',
        success: function (resp) {
            if (!resp.ok) {
                $('#rpl-ficha').hide();
                $('#rpl-error').text(resp.mensaje).show();
                RPL_LOTE_VISTO = null;   // con error, Enter no continua
                return;
            }

            /* Si el codigo no cuadra, el servidor ya respondio ok:false con su
               mensaje en el bloque de arriba: aqui no hay nada que comparar. */
            $('#rpl-error').hide();
            RPL_LOTE_VISTO = codigoEscrito();
            /* El lote se nombra con su codigo completo, el mismo que lleva la
               etiqueta: asi el operario compara lo que ve con lo que tiene en
               la mano, sin traducir numeros. */
            $('#rpl-lote').text(resp.codigo);
            $('#rpl-producto').text(resp.producto);
            $('#rpl-kg').text(resp.kgprod + ' kg');
            $('#rpl-origen').text(resp.etapaorigen + (resp.op_id ? ' — OP-' + resp.op_id : ''));

            /* Si no tiene acceso a la etapa siguiente se avisa aqui mismo, en
               vez de dejar que pulse Continuar para que el servidor lo rechace. */
            if (!resp.etapadest) {
                $('#rpl-destino').html('<span class="text-red">Última etapa: no hay etapa siguiente</span>');
            } else if (!resp.acceso) {
                $('#rpl-destino').html('<span class="text-red">' + resp.etapadest +
                                       ' — usted no tiene acceso a esta etapa</span>');
            } else {
                $('#rpl-destino').html('<strong class="text-green">' + resp.etapadest + '</strong>');
            }
            $('#rpl-ficha').show();
        },
        error: function () {
            ocultarFicha();
        }
    });
}
