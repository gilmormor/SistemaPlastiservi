{{-- Modal de la TARJA DE PALLET (hoja carta), usado por verTarjaPalletConPermiso()
     de general.js. Requiere solo que la pagina incluya general.js.

     Por que un modal propio y no el de la etiqueta: aquel mide 440px de ancho
     porque contiene una etiqueta termica de 10,4 cm. Una hoja carta ahi dentro
     sale ilegible. Este es modal-lg y el iframe ocupa el alto util de la
     pantalla, para que la vista previa se lea de verdad.

     En el telefono el dialogo se ajusta al ancho disponible y los botones del
     pie pasan a ocupar la linea completa, como en el modal de la etiqueta. --}}
<style>
    @media (max-width: 767px) {
        .modal-tarja-pie .btn {
            display: block;
            width: 100%;
            margin: 0 0 6px 0;
        }
        /* En pantalla chica la hoja no cabe a lo ancho; el iframe trae su
           propio scroll horizontal y no se recorta nada. */
        .modal-tarja-cuerpo { height: 60vh !important; }
    }
</style>

<div class="modal fade modal-tarja" id="modalTarjaPallet" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document" style="max-width:calc(100% - 20px);">
        <div class="modal-content" style="border-radius:6px; overflow:hidden;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-size:14px;">
                    <i class="fa fa-file-text-o"></i>&nbsp; Registro Control de Entrega y Recepci&oacute;n Producto &mdash; Lote <span id="modalTarjaId"></span>
                </h4>
            </div>
            <div class="modal-body modal-tarja-cuerpo" style="padding:0; height:70vh; overflow:auto; background:#525659;">
                {{-- display:block por lo mismo que en el modal de la etiqueta: un
                     iframe es inline y el navegador le reserva debajo el hueco
                     del descender de la linea, que saca una barra de scroll que
                     no lleva a ninguna parte. --}}
                <iframe id="ifrTarjaPallet" name="ifrTarjaPallet" src="about:blank"
                        style="width:100%; height:100%; border:none; display:block; background:#fff;"
                        sandbox="allow-scripts allow-same-origin allow-popups allow-modals">
                </iframe>
            </div>
            <div class="modal-footer modal-tarja-pie" style="border-top:1px solid #e8edf3; padding:10px 16px;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
                <button type="button" class="btn btn-success btn-sm" onclick="imprimirTarjaPallet()">
                    <i class="fa fa-print"></i> Imprimir tarja
                </button>
            </div>
        </div>
    </div>
</div>
