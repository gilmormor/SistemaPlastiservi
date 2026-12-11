/* ====================================================================
   PANTALLAS DE PLANTA EN EL TELEFONO.

   Marca los campos de SOLO LECTURA para que el CSS los ponga a dos por fila
   y compactos (ver tabla-ficha-movil.css). Sin esto, el formulario de
   registro obligaba a bajar casi dos pantallas antes del primer campo que el
   operario puede escribir.

   Solo pone una clase: no toca valores, ni nombres, ni el envio del
   formulario. Un campo de solo lectura sigue enviandose igual.
   ==================================================================== */

$(document).ready(function () {

    /* Se marca el contenedor, no el campo: lo que se recoloca es el bloque
       rotulo + campo. Solo los form-group con UN unico control visible, para
       no descuadrar los que agrupan varios (un campo con su boton al lado,
       por ejemplo). */
    $('.form-group').each(function () {
        var $g = $(this);
        var $controles = $g.find('input:not([type=hidden]), select, textarea');
        if ($controles.length !== 1) { return; }

        var $c = $controles.first();
        var aux_soloLectura = $c.prop('readonly') || $c.prop('disabled');
        if (!aux_soloLectura) { return; }

        /* Los campos dentro de una tabla ya los coloca .tabla-ficha-movil. */
        if ($g.closest('table').length) { return; }

        $g.addClass('campo-contexto-movil');
    });

    /* Las filas de dos columnas flotan; sin esto, lo que viene despues se
       monta encima. Se cierra la flotacion al salir del grupo de contexto. */
    $('.campo-contexto-movil').each(function () {
        var $sig = $(this).next();
        if (!$sig.hasClass('campo-contexto-movil') && $sig.length) {
            $sig.css('clear', 'both');
        }
    });
});
