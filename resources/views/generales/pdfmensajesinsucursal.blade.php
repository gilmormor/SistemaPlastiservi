{{-- Mensaje para el PDF de un documento que NO pertenece a las sucursales del
     usuario. Es una vista aparte y no un parametro de
     generales/pdfmensajesinacceso.blade.php a proposito: esa la usan 15
     controladores, 12 de ellos en la rama de produccion, y no vale la pena
     tocar codigo compartido de produccion para cambiar un texto.
     El caso es distinto del de "no tiene permiso": aqui el usuario SI tiene el
     permiso, lo que no tiene es esa sucursal. --}}
<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">

<br>
<br>

<span class="h3">Este documento no pertenece a sus sucursales.</span>
