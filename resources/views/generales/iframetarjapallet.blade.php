{{-- Soporte para imprimir la TARJA DE PALLET, usado por
     imprimirTarjaPalletLote() de general.js. Requiere solo que la pagina incluya general.js.

     Por que un iframe fuera de pantalla y no un modal con vista previa: la
     tarja va directo a la impresora. Mostrarla en pantalla permitia
     seleccionar su contenido y copiarlo a otro lado, y lo que se quiere es la
     hoja impresa que acompana al pallet, no un documento en el navegador.

     No se usa display:none a proposito: varios navegadores no imprimen un
     iframe que no esta renderizado. Se deja renderizado pero sin tamano y
     fuera del flujo, que si imprime. --}}
<iframe id="ifrTarjaPallet" name="ifrTarjaPallet" src="about:blank"
        style="position:fixed; right:0; bottom:0; width:0; height:0; border:0; visibility:hidden;"
        aria-hidden="true" tabindex="-1"></iframe>
