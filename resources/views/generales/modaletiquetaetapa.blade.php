{{-- EN EL TELEFONO. El dialogo tenia 440px fijos: mas que la pantalla de un
     telefono, asi que los botones Cerrar e Imprimir quedaban cortados por la
     derecha. Con max-width el dialogo se ajusta, y en escritorio sigue
     midiendo 440px EXACTOS: alli no cambia nada. La etiqueta de dentro del
     iframe la encoge etiqueta-movil.js, porque su medida es fisica. --}}
<style>
    @media (max-width: 767px) {
        .modal-etiqueta-pie .btn {
            display: block;
            width: 100%;
            margin: 0 0 6px 0;
        }
    }
</style>

{{-- Modal etiqueta de etapa (Reg. Prod.), usado por verEtiquetaEtapaConPermiso() en general.js.
     Requiere solo que la página incluya general.js. --}}
<div class="modal fade modal-etiqueta" id="modalEtiquetaEtapa" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width:440px; max-width:calc(100% - 20px);">
        <div class="modal-content" style="border-radius:6px; overflow:hidden;">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-size:14px;">
                    <i class="fa fa-tag"></i>&nbsp; Etiqueta de etapa &mdash; Reg. <span id="modalEtiquetaId"></span>
                </h4>
            </div>
            <div class="modal-body" style="padding:0; height:340px; overflow:auto;">
                {{-- display:block: un iframe es inline por defecto y el navegador le
                     reserva debajo el hueco del descender de la linea (unos 4px). Con
                     el iframe midiendo lo mismo que su caja -340px- esos pocos pixeles
                     de mas bastaban para que apareciera una barra de scroll vertical
                     que no llevaba a ninguna parte: no hay nada mas abajo. --}}
                <iframe id="ifrEtiquetaEtapa" name="ifrEtiquetaEtapa" src="about:blank"
                        style="width:100%; height:340px; border:none; display:block;"
                        sandbox="allow-scripts allow-same-origin allow-popups allow-modals">
                </iframe>
            </div>
            <div class="modal-footer modal-etiqueta-pie" style="border-top:1px solid #e8edf3; padding:10px 16px;">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cerrar
                </button>
                {{-- Tarja de pallet: sale OCULTO. Lo muestra etiquetaEtapaCargada()
                     de general.js al terminar de cargar la etiqueta, leyendo el
                     <meta imprime-tarja> que la propia hoja trae. Asi el boton
                     aparece en cualquier pantalla que muestre la etiqueta, sin
                     que cada una tenga que saber si el lote lleva tarja. --}}
                <button type="button" class="btn btn-success btn-sm" id="btnTarjaPallet"
                        style="display:none;" onclick="imprimirTarjaPallet()">
                    <i class="fa fa-print"></i> Imprimir tarja
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="imprimirEtiquetaEtapa()">
                    <i class="fa fa-print"></i> Imprimir etiqueta
                </button>
            </div>
        </div>
    </div>
</div>

{{-- El iframe de la TARJA viaja con el modal de la etiqueta: el boton
     "Imprimir tarja" del pie de arriba lo usa, y asi toda pantalla que ya
     mostraba la etiqueta puede imprimir la tarja sin tocarla una por una. Si
     el lote no es de una etapa que emita tarja, el boton no se muestra. --}}
@include('generales.iframetarjapallet')
