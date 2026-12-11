/* ====================================================================
   LA ETIQUETA, VISTA DESDE EL TELEFONO.

   Una etiqueta tiene una medida FISICA: 10,4 cm de ancho, porque sale de
   una impresora termica de etiquetas. Eso en un telefono son unos 393 px y
   el modal mide menos, asi que la etiqueta se cortaba por la derecha: el QR
   salia partido y el codigo de lote ni se veia.

   La medida NO se toca -cambiarla imprimiria etiquetas de otro tamaño, que
   es peor que no verlas-. Lo que se hace es ENCOGER LA VISTA: si la etiqueta
   no cabe en la pantalla, se escala entera hasta que quepa, con sus
   proporciones. Se ve pequeña pero completa.

   Al imprimir, la escala se quita (ver la regla @media print de abajo), asi
   que el papel sale exactamente igual que antes. En una pantalla donde la
   etiqueta ya cabe, este script no hace nada.

   Lo usan las tres etiquetas y la planilla del proceso externo: una sola
   definicion para todas.
   ==================================================================== */

(function () {

    /* Que la impresion NUNCA herede la escala de la pantalla. Va aqui y no en
       cada etiqueta para no tener la misma regla escrita en cuatro sitios. */
    var aux_estilo = document.createElement('style');
    aux_estilo.textContent =
        '@media print {' +
        '  .etiqueta { transform: none !important; }' +
        '  .etiqueta-caja { height: auto !important; overflow: visible !important; }' +
        '}';
    document.head.appendChild(aux_estilo);


    /* ----------------------------------------------------------------
       EL TITULO DEL MODAL QUE CONTIENE ESTA ETIQUETA.

       Decia "Reg. #15": un numero suelto, que es justo lo que se quiso
       quitar al pasar al codigo OT-OP-Lote. Lo escriben CINCO javascript
       distintos, y uno de ellos es general.js, que tambien corre en
       produccion. En vez de tocar los cinco, lo pone la propia etiqueta:
       ella conoce su codigo -lo trae del servidor en el meta lote-codigo- y
       es la unica que no puede equivocarse.

       Si la etiqueta se abre sola, en su pestaña, no hay nada que rotular y
       no pasa nada. El try protege el caso de un iframe de otro origen, donde
       el navegador no deja mirar la pagina de arriba.
       ---------------------------------------------------------------- */
    function rotularModal() {
        try {
            if (!window.parent || window.parent === window) { return; }

            var aux_meta = document.querySelector('meta[name="lote-codigo"]');
            var aux_codigo = aux_meta ? aux_meta.getAttribute('content') : '';
            if (!aux_codigo) { return; }

            var aux_span = window.parent.document.getElementById('modalEtiquetaId');
            if (aux_span) { aux_span.textContent = aux_codigo; }
        } catch (e) {
            /* Otro origen: se deja el titulo como estaba. */
        }
    }

    function ajustar() {
        var aux_etiquetas = document.querySelectorAll('.etiqueta');

        for (var i = 0; i < aux_etiquetas.length; i++) {
            var et = aux_etiquetas[i];

            /* Se mide SIN escala: si no, en el segundo pase se mediria el
               tamaño ya encogido y la etiqueta se iria achicando sola. */
            et.style.transform = '';

            /* La caja recorta el hueco que deja la etiqueta. Hace falta porque
               transform no cambia el espacio que el elemento ocupa: sin ella
               quedaria una barra de scroll horizontal y un hueco en blanco
               debajo del tamaño original. */
            var caja = et.parentNode;
            if (!caja || caja.className !== 'etiqueta-caja') {
                caja = document.createElement('div');
                caja.className = 'etiqueta-caja';
                et.parentNode.insertBefore(caja, et);
                caja.appendChild(et);
            }
            caja.style.height = '';

            var aux_disponible = document.documentElement.clientWidth;
            var aux_ancho = et.offsetWidth;

            if (aux_ancho > 0 && aux_ancho > aux_disponible) {
                var aux_escala = aux_disponible / aux_ancho;
                et.style.transformOrigin = 'top left';
                et.style.transform = 'scale(' + aux_escala + ')';
                caja.style.overflow = 'hidden';
                caja.style.height = Math.ceil(et.offsetHeight * aux_escala) + 'px';
            } else {
                /* Cabe: se deja tal cual, que es el caso del escritorio. */
                caja.style.overflow = '';
                caja.style.height = '';
            }
        }
    }

    function arrancar() { ajustar(); rotularModal(); }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', arrancar);
    } else {
        arrancar();
    }

    /* Al girar el telefono cambia el ancho y hay que recalcular. */
    window.addEventListener('resize', ajustar);
})();
