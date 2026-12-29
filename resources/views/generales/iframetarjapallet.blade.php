{{-- Soporte para imprimir la TARJA DE PALLET, usado por
     imprimirTarjaPalletLote() de general.js. Requiere solo que la pagina
     incluya general.js.

     Por que un iframe escondido y no un modal con vista previa: la tarja va
     directo a la impresora. Mostrarla en pantalla permitia seleccionar su
     contenido y copiarlo a otro lado, y lo que se quiere es la hoja impresa
     que acompana al pallet, no un documento en el navegador.

     COMO se esconde importa, y mucho. El primer intento fue
     width:0; height:0; visibility:hidden y la impresion salio EN BLANCO en
     marcha blanca. Medido sobre la misma tarja: con tamano cero el navegador
     dibuja la hoja a 413px de ancho -no a los 816 del papel-, y un iframe
     oculto no se pinta, asi que no hay nada que mandar a la impresora.
     Con display:none es peor: varios navegadores directamente no lo imprimen.

     Por eso lleva el tamano real de una hoja carta (816x1056 px a 96 ppp) y se
     saca de la vista por posicion. Con position:fixed y left negativo no
     aparece en pantalla ni agrega barras de desplazamiento (comprobado: la
     pagina no gana scroll horizontal). --}}
<iframe id="ifrTarjaPallet" name="ifrTarjaPallet" src="about:blank"
        style="position:fixed; left:-10000px; top:0; width:816px; height:1056px; border:0;"
        aria-hidden="true" tabindex="-1"></iframe>
