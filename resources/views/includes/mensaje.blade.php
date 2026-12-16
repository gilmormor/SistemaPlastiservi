@if(session("mensaje"))
    @if(session("tipo_alert"))
        <div class="alert {{session("tipo_alert")}} alert-dismissible" data-auto-dismiss="10000" id="divmensaje" name="divmensaje">
    @else 
        <div class="alert alert-success alert-dismissible" data-auto-dismiss="10000" id="divmensaje" name="divmensaje">
    @endif
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-check"></i> Mensaje Sistema!</h4>
        <ul>
            {{-- El mensaje se ESCAPA y despues se restauran solo los <br>.

                 Iba como {!! ... !!}, o sea html crudo, y muchos mensajes
                 llevan dentro texto de la base -nombres de operario, de
                 usuario, de producto- o de un servicio externo (las respuestas
                 del SII). Un nombre con etiquetas dentro se ejecutaba en el
                 navegador de quien recibiera el mensaje.

                 No se escapa a secas porque seis mensajes de produccion
                 -nota de venta con picking activo y cuatro del flujo DTE-
                 se arman con nl2br() y pasarian a mostrar "<br />" literal.
                 Escapando y restaurando el <br> siguen viendose igual, y
                 cualquier otra etiqueta se ve como texto, sin ejecutarse.

                 El segundo argumento de e() es doubleEncode=false: si un
                 mensaje llega con una entidad ya escapada -una respuesta de
                 BES, un nombre con &amp;-, no se vuelve a escapar y se sigue
                 leyendo bien. El < y el > sueltos se escapan igual. --}}
            <li id="mensaje" name="mensaje">{!! str_replace(['&lt;br /&gt;', '&lt;br/&gt;', '&lt;br&gt;'], '<br>', e(session("mensaje"), false)) !!}</li>
        </ul>
    </div>
@endif
@section("scripts")
    <script src="{{autoVer("assets/pages/scripts/include/mensaje.js")}}" type="text/javascript"></script>
@endsection