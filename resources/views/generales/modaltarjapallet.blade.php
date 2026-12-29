{{-- Modal con el PDF de la TARJA DE PALLET, usado por verTarjaPallet() de
     general.js. Requiere solo que la pagina incluya general.js.

     Por que un PDF en un visor y no la hoja HTML impresa desde un iframe
     escondido: eso ultimo salia EN BLANCO. Un iframe sin tamano no deja al
     navegador calcular la hoja, y uno oculto no se pinta. Con el PDF el
     usuario ve la tarja tal como va a salir y manda a imprimir desde el propio
     visor, que es el camino que ya usan las demas impresiones del sistema.

     El visor trae sus botones de imprimir y descargar, asi que aqui solo va el
     de cerrar: no hay dos botones que hagan lo mismo. --}}
<div class="modal fade" id="modalTarjaPallet" tabindex="-1" role="dialog">
    {{-- width y no solo max-width: en Bootstrap 3 .modal-lg trae width:900px
         fijo desde 768px, asi que un max-width solo actuaria en movil. --}}
    <div class="modal-dialog modal-lg" role="document" style="width:90%; max-width:1000px;">
        <div class="modal-content" style="border-radius:6px; overflow:hidden;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-size:14px;">
                    <i class="fa fa-print"></i>&nbsp; Tarja de pallet &mdash; Lote <span id="modalTarjaId"></span>
                </h4>
            </div>
            {{-- 75vh: el visor de PDF necesita alto real. En una pantalla
                 chica igual habra algo de desplazamiento -una carta es mas
                 alta que ancha-, pero con menos quedaria una franja. --}}
            <div class="modal-body" style="padding:0; height:75vh; background:#525659;">
                <iframe id="ifrTarjaPallet" name="ifrTarjaPallet" src="about:blank"
                        style="width:100%; height:100%; border:none; display:block;">
                </iframe>
            </div>
            <div class="modal-footer" style="border-top:1px solid #e8edf3; padding:10px 16px;">
                <span class="pull-left text-muted" style="font-size:12px; line-height:30px;">
                    Use el botón de imprimir del visor.
                </span>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
