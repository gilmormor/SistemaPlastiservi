<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//Route::get('permiso/{nombre}/{slug?}', 'PermisoController@index');
//Route::view('permiso', 'permiso');
//Route::get('admin/sistema/permisos','PermisoController@index')->name('permiso');

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('seguridad/login', 'Seguridad\LoginController@index')->name('login');
Route::post('seguridad/login', 'Seguridad\LoginController@login')->name('login-post');
Route::get('seguridad/logout', 'Seguridad\LoginController@logout')->name('logout');
Route::post('ajax-sesion', 'AjaxController@setSession')->name('ajax')->middleware('auth');



Route::group(['middleware' => ['auth']], function () {
    Route::get('/', 'InicioController@index')->name('inicio');

    /* ASISTENTE IA */
    Route::get('asistente-ia', 'AsistenteIaController@index')->name('asistenteia.index');
    Route::post('asistente-ia/consultar', 'AsistenteIaController@consultar')->name('asistenteia.consultar');
});
Route::group(['prefix' => 'admin', 'namespace' => 'Admin', 'middleware' => ['auth', 'superadmin']], function () {
    Route::get('', 'AdminController@index');
    /*RUTAS DE USUARIOS*/
    Route::get('usuario', 'UsuarioController@index')->name('usuario');
    Route::get('usuariopage', 'UsuarioController@usuariopage')->name('usuariopage_usuario');
    Route::get('usuario/crear', 'UsuarioController@crear')->name('crear_usuario');
    Route::post('usuario', 'UsuarioController@guardar')->name('guardar_usuario');
    Route::get('usuario/{id}/editar', 'UsuarioController@editar')->name('editar_usuario');
    Route::put('usuario/{id}', 'UsuarioController@actualizar')->name('actualizar_usuario');
    Route::delete('usuario/{id}', 'UsuarioController@eliminar')->name('eliminar_usuario');
    Route::post('usuario/{id}/ver', 'UsuarioController@ver')->name('ver_usuario');

    /*RUTAS DEL PERMISO*/
    Route::get('permiso', 'PermisoController@index')->name('permiso');
    Route::get('permisopage', 'PermisoController@permisopage')->name('permisopage_permiso');
    Route::get('permiso/crear', 'PermisoController@crear')->name('crear_permiso');
    Route::post('permiso', 'PermisoController@guardar')->name('guardar_permiso');
    Route::get('permiso/{id}/editar', 'PermisoController@editar')->name('editar_permiso');
    Route::put('permiso/{id}', 'PermisoController@actualizar')->name('actualizar_permiso');
    Route::delete('permiso/{id}', 'PermisoController@eliminar')->name('eliminar_permiso');
    /*RUTAS DEL MENU*/
    Route::get('menu', 'MenuController@index')->name('menu');
    Route::get('menu/crear', 'MenuController@crear')->name('crear_menu');
    Route::post('menu', 'MenuController@guardar')->name('guardar_menu');
    Route::get('menu/{id}/editar', 'MenuController@editar')->name('editar_menu');
    Route::get('menu/{id}/eliminar', 'MenuController@eliminar')->name('eliminar_menu');
    Route::post('menu/guardar-orden', 'MenuController@guardarOrden')->name('guardar_orden');
    Route::put('menu/{id}', 'MenuController@actualizar')->name('actualizar_menu');
    /*RUTAS ROL*/
    Route::get('rol', 'RolController@index')->name('rol');
    Route::get('rolpage', 'RolController@rolpage')->name('rolpage_usuario');
    Route::get('rol/crear', 'RolController@crear')->name('crear_rol');
    Route::post('rol', 'RolController@guardar')->name('guardar_rol');
    Route::get('rol/{id}/editar', 'RolController@editar')->name('editar_rol');
    Route::put('rol/{id}', 'RolController@actualizar')->name('actualizar_rol');
    Route::delete('rol/{id}', 'RolController@eliminar')->name('eliminar_rol');
    /*RUTAS MENU-ROL */
    Route::get('menu-rol/datos', 'MenuRolController@menuRolData')->name('menu_rol_datos');
    Route::get('menu-rol', 'MenuRolController@index')->name('menu_rol');
    Route::post('menu-rol', 'MenuRolController@guardar')->name('guardar_menu_rol');
    /*MENU PERMISOS-ROL*/
    Route::get('permiso-rol', 'PermisoRolController@index')->name('permiso_rol');
    Route::post('permiso-rol', 'PermisoRolController@guardar')->name('guardar_permiso_rol');
    Route::get('permisorolpage', 'PermisoRolController@permisorolpage')->name('permisorolpage_rol');
    Route::post('permiso-rol/encabezadoTabla', 'PermisoRolController@encabezadoTabla')->name('encabezadoTabla_rol');

});
//MIGRACION
Route::get('install',function(){
    Artisan::call('migrate'); 

});
//EJECUTAR PHP ARTISAN STORAGE:LINK
Route::get('storagelink', function () {
    Artisan::call('storage:link');
});
//EJECUTAR INSTALACION DE 
Route::get('composerintervention', function () {
    shell_exec('composer require intervention/image');
});

//COMANDO PARA LLENAR TABLA DATACOBRANZA
Route::get('llenardatacobranza/{clienteid_ini}/{clienteid_fin}',function($clienteid_ini, $clienteid_fin){
    Artisan::call('datacobranza:llenardatacobranza', [
        'clienteid_ini' => $clienteid_ini,
        'clienteid_fin' => $clienteid_fin,
    ]); 

});

//COMANDO PARA ENVIAR CORREO DE FACTURAS POR VENCER 
Route::get('enviaremailfxv',function(){
    Artisan::call('datacobranza:enviaremailfxv');
});


//Route::group(['middleware' => ['auth']], function () {
    /*RUTAS LIBRO*/
    Route::get('libro', 'LibroController@index')->name('libro');
    Route::get('libro/crear', 'LibroController@crear')->name('crear_libro');
    Route::post('libro', 'LibroController@guardar')->name('guardar_libro');
    Route::get('libro/{id}/editar', 'LibroController@editar')->name('editar_libro');
    Route::put('libro/{id}', 'LibroController@actualizar')->name('actualizar_libro');
    Route::delete('libro/{id}', 'LibroController@eliminar')->name('eliminar_libro');
//});
/*RUTAS SUCURSAL*/
Route::get('sucursal', 'SucursalController@index')->name('sucursal');
Route::get('sucursal/crear', 'SucursalController@crear')->name('crear_sucursal');
Route::post('sucursal', 'SucursalController@guardar')->name('guardar_sucursal');
Route::get('sucursal/{id}/editar', 'SucursalController@editar')->name('editar_sucursal');
Route::put('sucursal/{id}', 'SucursalController@actualizar')->name('actualizar_sucursal');
Route::delete('sucursal/{id}', 'SucursalController@eliminar')->name('eliminar_sucursal');
Route::post('sucursal/obtProvincias', 'SucursalController@obtProvincias')->name('obtProvincias');
Route::post('sucursal/obtComunas', 'SucursalController@obtComunas')->name('obtComunas');
Route::post('sucursal/obtsucursalescategoriaprod', 'SucursalController@obtsucursalescategoriaprod')->name('obtsucursalescategoriaprod');
Route::post('sucursal/tablascolsultainv', 'SucursalController@tablasColsultaInv')->name('tablascolsultainv_sucursal');


/*RUTAS EMPRESA*/
Route::get('empresa', 'EmpresaController@index')->name('empresa');
Route::get('empresa/crear', 'EmpresaController@crear')->name('crear_empresa');
Route::post('empresa', 'EmpresaController@guardar')->name('guardar_empresa');
Route::get('empresa/{id}/editar', 'EmpresaController@editar')->name('editar_empresa');
Route::put('empresa/{id}', 'EmpresaController@actualizar')->name('actualizar_empresa');
Route::delete('empresa/{id}', 'EmpresaController@eliminar')->name('eliminar_empresa');

/*RUTAS AREAS*/
Route::get('area', 'AreaController@index')->name('area');
Route::get('area/crear', 'AreaController@crear')->name('crear_area');
Route::post('area', 'AreaController@guardar')->name('guardar_area');
Route::get('area/{id}/editar', 'AreaController@editar')->name('editar_area');
Route::put('area/{id}', 'AreaController@actualizar')->name('actualizar_area');
Route::delete('area/{id}', 'AreaController@eliminar')->name('eliminar_area');

/*RUTAS JEFATURA*/
Route::get('jefatura', 'JefaturaController@index')->name('jefatura');
Route::get('jefatura/crear', 'JefaturaController@crear')->name('crear_jefatura');
Route::post('jefatura', 'JefaturaController@guardar')->name('guardar_jefatura');
Route::get('jefatura/{id}/editar', 'JefaturaController@editar')->name('editar_jefatura');
Route::put('jefatura/{id}', 'JefaturaController@actualizar')->name('actualizar_jefatura');
Route::delete('jefatura/{id}', 'JefaturaController@eliminar')->name('eliminar_jefatura');

/*RUTAS JEFATURAAREASUC*/
Route::get('jefaturaAreaSuc', 'JefaturaAreaSucController@index')->name('jefaturaAreaSuc');
Route::post('jefaturaAreaSuc', 'JefaturaAreaSucController@guardar')->name('guardar_jefaturaAreaSuc');
Route::get('jefaturaAreaSuc/{id}/editar', 'JefaturaAreaSucController@editar')->name('editar_jefaturaAreaSuc');
Route::put('jefaturaAreaSuc/{id}', 'JefaturaAreaSucController@actualizar')->name('actualizar_jefaturaAreaSuc');
Route::post('jefaturaAreaSuc/asignarjefej', 'JefaturaAreaSucController@asignarjefej')->name('asignarjefe_jefaturaAreaSucj');
Route::post('jefaturaAreaSuc/asignarjefe', 'JefaturaAreaSucController@asignarjefe')->name('asignarjefe_jefaturaAreaSuc');

/*RUTAS CATEGORIA PRODUCTO*/
Route::get('categoriaprod', 'CategoriaProdController@index')->name('categoriaprod');
Route::get('categoriaprodpage', 'CategoriaProdController@categoriaprodpage')->name('categoriaprodpage');
Route::get('categoriaprod/crear', 'CategoriaProdController@crear')->name('crear_categoriaprod');
Route::post('categoriaprod', 'CategoriaProdController@guardar')->name('guardar_categoriaprod');
Route::get('categoriaprod/{id}/editar', 'CategoriaProdController@editar')->name('editar_categoriaprod');
Route::put('categoriaprod/{id}', 'CategoriaProdController@actualizar')->name('actualizar_categoriaprod');
Route::delete('categoriaprod/{id}', 'CategoriaProdController@eliminar')->name('eliminar_categoriaprod');
Route::post('categoriaprod/categoriaprodArray', 'CategoriaProdController@categoriaprodArray')->name('categoriaprodArray');



/*RUTAS PRODUCTOS*/
Route::get('producto', 'ProductoController@index')->name('producto');
Route::get('productopage', 'ProductoController@productopage')->name('productopage');
Route::get('producto/crear', 'ProductoController@crear')->name('crear_producto');
Route::post('producto', 'ProductoController@guardar')->name('guardar_producto');
Route::get('producto/{id}/editar', 'ProductoController@editar')->name('editar_producto');
Route::put('producto/{id}', 'ProductoController@actualizar')->name('actualizar_producto');
Route::delete('producto/{id}', 'ProductoController@eliminar')->name('eliminar_producto');
Route::post('producto/obtClaseProd', 'ProductoController@obtClaseProd')->name('obtClaseProd');
Route::post('producto/buscarUnProducto', 'ProductoController@buscarUnProducto')->name('buscarUnProducto');
Route::get('producto/{id}/listar', 'ProductoController@listar')->name('listar_producto');
Route::post('producto/obtGrupoProd', 'ProductoController@obtGrupoProd')->name('obtGrupoProd');
Route::get('producto/{id}/acutecexportPdf', 'ProductoController@AcuTecExportPdf')->name('AcuTecExportPdf_producto');
Route::get('producto/productobuscarpage', 'ProductoController@productobuscarpage')->name('productobuscarpage_producto');
Route::get('productobuscarpage', 'ProductoController@productobuscarpage')->name('productobuscarpage');
Route::get('{id}/productobuscarpage', 'ProductoController@productobuscarpageid')->name('productobuscarpageid');
Route::get('producto/{id}/productobuscarpage', 'ProductoController@productobuscarpageid')->name('productobuscarpageid_producto');
Route::post('producto/buscarUnProductoComp', 'ProductoController@buscarUnProductoComp')->name('buscarUnProductoComp');



/*RUTAS CLIENTES*/
Route::get('cliente', 'ClienteController@index')->name('cliente');
Route::get('clientepage', 'ClienteController@clientepage')->name('clientepage');
Route::get('cliente/crear', 'ClienteController@crear')->name('crear_cliente');
Route::post('cliente', 'ClienteController@guardar')->name('guardar_cliente');
Route::get('cliente/{id}/editar', 'ClienteController@editar')->name('editar_cliente');
Route::put('cliente/{id}', 'ClienteController@actualizar')->name('actualizar_cliente');
Route::delete('cliente/{id}', 'ClienteController@eliminar')->name('eliminar_cliente');
Route::post('cliente/eliminarClienteDirec/{id}', 'ClienteController@eliminarClienteDirec')->name('eliminar_clienteDirec');
Route::post('cliente/buscarCli', 'ClienteController@buscarCli')->name('buscarCli');
Route::post('cliente/buscarCliId', 'ClienteController@buscarCliId')->name('buscarCliId');
Route::post('cliente/buscarClixId', 'ClienteController@buscarClixId')->name('buscarClixId');
Route::post('cliente/buscarClisinsuc', 'ClienteController@buscarClisinsuc')->name('buscarClisinsuc');
Route::post('cliente/guardarclientetemp', 'ClienteController@guardarclientetemp')->name('guardarclientetemp');
Route::post('cliente/buscarCliRut', 'ClienteController@buscarCliRut')->name('buscarCliRut');
Route::post('cliente/buscarClixVenRut', 'ClienteController@buscarClixVenRut')->name('buscarClixVenRut_cliente');
Route::get('clientebuscarpage', 'ClienteController@clientebuscarpage')->name('clientebuscarpage_cliente');
Route::get('cliente/clientebuscarpage', 'ClienteController@clientebuscarpage')->name('clientebuscarpage_cliente');
Route::get('cliente/{id}/clientebuscarpage', 'ClienteController@clientebuscarpageid')->name('clientebuscarpageid_cliente');
Route::get('{id}/clientebuscarpage', 'ClienteController@clientebuscarpageid')->name('clientebuscarpageid');

//Ruta para actualizar el campo giro_id en la tabla clientes
Route::get('cliente/clientegiro', 'ClienteController@clientegiro')->name('clientegiro');
Route::post('cliente/buscarmyCli', 'ClienteController@buscarmyCli')->name('buscarmyCli');
Route::post('cliente/sucursalesXcliente', 'ClienteController@sucursalesXcliente')->name('sucursalesXcliente');


/*RUTAS FORMA DE PAGO*/
Route::get('formapago', 'FormaPagoController@index')->name('formapago');
Route::get('formapagopage', 'FormaPagoController@formapagopage')->name('formapagopage');
Route::get('formapago/crear', 'FormaPagoController@crear')->name('crear_formapago');
Route::post('formapago', 'FormaPagoController@guardar')->name('guardar_formapago');
Route::get('formapago/{id}/editar', 'FormaPagoController@editar')->name('editar_formapago');
Route::put('formapago/{id}', 'FormaPagoController@actualizar')->name('actualizar_formapago');
Route::delete('formapago/{id}', 'FormaPagoController@eliminar')->name('eliminar_formapago');

/*RUTAS PLAZO DE PAGO*/
Route::get('plazopago', 'PlazoPagoController@index')->name('plazopago');
Route::get('plazopago/crear', 'PlazoPagoController@crear')->name('crear_plazopago');
Route::post('plazopago', 'PlazoPagoController@guardar')->name('guardar_plazopago');
Route::get('plazopago/{id}/editar', 'PlazoPagoController@editar')->name('editar_plazopago');
Route::put('plazopago/{id}', 'PlazoPagoController@actualizar')->name('actualizar_plazopago');
Route::delete('plazopago/{id}', 'PlazoPagoController@eliminar')->name('eliminar_plazopago');

/*RUTAS CERTIFICADO*/
Route::get('certificado', 'CertificadoController@index')->name('certificado');
Route::get('certificadopage', 'CertificadoController@certificadopage')->name('certificadopage');
Route::get('certificado/crear', 'CertificadoController@crear')->name('crear_certificado');
Route::post('certificado', 'CertificadoController@guardar')->name('guardar_certificado');
Route::get('certificado/{id}/editar', 'CertificadoController@editar')->name('editar_certificado');
Route::put('certificado/{id}', 'CertificadoController@actualizar')->name('actualizar_certificado');
Route::delete('certificado/{id}', 'CertificadoController@eliminar')->name('eliminar_certificado');

/*RUTAS Materiales de Fabricacion*/
Route::get('matfabr', 'MatFabrController@index')->name('matfabr');
Route::get('matfabr/crear', 'MatFabrController@crear')->name('crear_matfabr');
Route::post('matfabr', 'MatFabrController@guardar')->name('guardar_matfabr');
Route::get('matfabr/{id}/editar', 'MatFabrController@editar')->name('editar_matfabr');
Route::put('matfabr/{id}', 'MatFabrController@actualizar')->name('actualizar_matfabr');
Route::delete('matfabr/{id}', 'MatFabrController@eliminar')->name('eliminar_matfabr');

/*RUTAS Color*/
Route::get('color', 'ColorController@index')->name('color');
Route::get('color/crear', 'ColorController@crear')->name('crear_color');
Route::post('color', 'ColorController@guardar')->name('guardar_color');
Route::get('color/{id}/editar', 'ColorController@editar')->name('editar_color');
Route::put('color/{id}', 'ColorController@actualizar')->name('actualizar_color');
Route::delete('color/{id}', 'ColorController@eliminar')->name('eliminar_color');

/*RUTAS ACUERDOTECTEMP*/
Route::get('acuerdotectemp', 'AcuerdoTecTempController@index')->name('acuerdotectemp');
Route::get('acuerdotectemp/crear', 'AcuerdoTecTempController@crear')->name('crear_acuerdotectemp');
Route::post('acuerdotectemp', 'AcuerdoTecTempController@guardar')->name('guardar_acuerdotectemp');
Route::get('acuerdotectemp/{id}/editar', 'AcuerdoTecTempController@editar')->name('editar_acuerdotectemp');
Route::put('acuerdotectemp/{id}', 'AcuerdoTecTempController@actualizar')->name('actualizar_acuerdotectemp');
Route::delete('acuerdotectemp/{id}', 'AcuerdoTecTempController@eliminar')->name('eliminar_acuerdotectemp');

/*RUTAS UNIDADMEDIDA*/
Route::get('unidadmedida', 'UnidadMedidaController@index')->name('unidadmedida');
Route::get('unidadmedidapage', 'UnidadMedidaController@unidadmedidapage')->name('unidadmedidapage');
Route::get('unidadmedida/crear', 'UnidadMedidaController@crear')->name('crear_unidadmedida');
Route::post('unidadmedida', 'UnidadMedidaController@guardar')->name('guardar_unidadmedida');
Route::get('unidadmedida/{id}/editar', 'UnidadMedidaController@editar')->name('editar_unidadmedida');
Route::put('unidadmedida/{id}', 'UnidadMedidaController@actualizar')->name('actualizar_unidadmedida');
Route::delete('unidadmedida/{id}', 'UnidadMedidaController@eliminar')->name('eliminar_unidadmedida');

/*RUTAS VENDEDORES*/
Route::get('vendedor', 'VendedorController@index')->name('vendedor');
Route::get('vendedor/crear', 'VendedorController@crear')->name('crear_vendedor');
Route::post('vendedor', 'VendedorController@guardar')->name('guardar_vendedor');
Route::get('vendedor/{id}/editar', 'VendedorController@editar')->name('editar_vendedor');
Route::put('vendedor/{id}', 'VendedorController@actualizar')->name('actualizar_vendedor');
Route::delete('vendedor/{id}', 'VendedorController@eliminar')->name('eliminar_vendedor');

/*RUTAS CARGOS*/
Route::get('cargo', 'CargoController@index')->name('cargo');
Route::get('cargo/crear', 'CargoController@crear')->name('crear_cargo');
Route::post('cargo', 'CargoController@guardar')->name('guardar_cargo');
Route::get('cargo/{id}/editar', 'CargoController@editar')->name('editar_cargo');
Route::put('cargo/{id}', 'CargoController@actualizar')->name('actualizar_cargo');
Route::delete('cargo/{id}', 'CargoController@eliminar')->name('eliminar_cargo');

/*RUTAS PERSONA*/
Route::get('persona', 'PersonaController@index')->name('persona');
Route::get('personapage', 'PersonaController@personapage')->name('personapage');
Route::get('persona/crear', 'PersonaController@crear')->name('crear_persona');
Route::post('persona', 'PersonaController@guardar')->name('guardar_persona');
Route::get('persona/{id}/editar', 'PersonaController@editar')->name('editar_persona');
Route::put('persona/{id}', 'PersonaController@actualizar')->name('actualizar_persona');
Route::delete('persona/{id}', 'PersonaController@eliminar')->name('eliminar_persona');

/*RUTAS TIPOENTREGA*/
Route::get('tipoentrega', 'TipoEntregaController@index')->name('tipoentrega');
Route::get('tipoentrega/crear', 'TipoEntregaController@crear')->name('crear_tipoentrega');
Route::post('tipoentrega', 'TipoEntregaController@guardar')->name('guardar_tipoentrega');
Route::get('tipoentrega/{id}/editar', 'TipoEntregaController@editar')->name('editar_tipoentrega');
Route::put('tipoentrega/{id}', 'TipoEntregaController@actualizar')->name('actualizar_tipoentrega');
Route::delete('tipoentrega/{id}', 'TipoEntregaController@eliminar')->name('eliminar_tipoentrega');

/*RUTAS COTIZACION*/
Route::get('cotizacion', 'CotizacionController@index')->name('cotizacion');
Route::get('cotizacionpage', 'CotizacionController@cotizacionpage')->name('cotizacionpage');
Route::get('cotizacion/crear', 'CotizacionController@crear')->name('crear_cotizacion');
Route::post('cotizacion', 'CotizacionController@guardar')->name('guardar_cotizacion');
Route::get('cotizacion/{id}/editar', 'CotizacionController@editar')->name('editar_cotizacion');
Route::put('cotizacion/{id}', 'CotizacionController@actualizar')->name('actualizar_cotizacion');
Route::delete('cotizacion/{id}', 'CotizacionController@eliminar')->name('eliminar_cotizacion');
Route::post('cotizacion/eliminarCotizacionDetalle/{id}', 'CotizacionController@eliminarCotizacionDetalle')->name('eliminar_cotizaciondetalle');
Route::post('cotizacion/aprobarcotvend/{id}', 'CotizacionController@aprobarcotvend')->name('aprobarcotvend');
Route::post('cotizacion/aprobarcotsup/{id}', 'CotizacionController@aprobarcotsup')->name('aprobarcotsup');
Route::post('cotizacion/buscarCotizacion', 'CotizacionController@buscarCotizacion')->name('buscarCotizacion');
Route::get('cotizacion/{id}/exportPdf', 'CotizacionController@exportPdf')->name('exportPdf_cotizacion');
Route::get('cotizacion/{id}/{stareport}/exportPdfM', 'CotizacionController@exportPdfM')->name('exportPdfM_cotizacion');
Route::get('cotizacion/productobuscarpage', 'CotizacionController@productobuscarpage')->name('productobuscarpage_cotizacion');
Route::get('cotizacion/clientebuscarpage', 'CotizacionController@clientebuscarpage')->name('clientebuscarpage_cotizacion');
Route::get('cotizacion/{id}/productobuscarpage', 'CotizacionController@productobuscarpageid')->name('productobuscarpageid_cotizacion');
Route::get('cotizacion/{id}/clientebuscarpage', 'CotizacionController@clientebuscarpageid')->name('clientebuscarpageid_cotizacion');
Route::post('cotizacion/buscardetcot', 'CotizacionController@buscardetcot')->name('buscardetcot');
Route::post('cotizacion/updateobsdet', 'CotizacionController@updateobsdet')->name('updateobsdet');
Route::post('cotizacion/devolveracrecot', 'CotizacionController@devolveracrecot')->name('devolveracrecot_cotizacion');
Route::post('cotizacion/buscarCotGen', 'CotizacionController@buscarCotGen')->name('buscarCotGen');



/*RUTAS CONSULTAR COTIZACION*/
Route::get('cotizacionconsulta', 'CotizacionConsultaController@index')->name('cotizacionconsulta');
Route::post('cotizacionconsulta/reporte', 'CotizacionConsultaController@reporte')->name('cotizacionconsulta_reporte');
Route::get('cotizacionconsulta/exportPdf', 'CotizacionConsultaController@exportPdf')->name('exportPdf_cotizacionconsulta');


/*RUTAS APROBAR COTIZACION*/
Route::get('cotizacionaprobar', 'CotizacionAprobarController@index')->name('cotizacionaprobar');
Route::get('cotizacionaprobarpage', 'CotizacionAprobarController@cotizacionaprobarpage')->name('cotizacionaprobarpage');
Route::get('cotizacionaprobar/{id}/editar', 'CotizacionAprobarController@editar')->name('editar_cotizacionaprobar');
Route::get('cotizacionaprobar/productobuscarpage', 'CotizacionAprobarController@productobuscarpage')->name('productobuscarpage_cotizacionaprobar');
Route::get('cotizacionaprobar/clientebuscarpage', 'CotizacionAprobarController@clientebuscarpage')->name('clientebuscarpage_cotizacionaprobar');
Route::get('cotizacionaprobar/{id}/productobuscarpage', 'CotizacionAprobarController@productobuscarpageid')->name('productobuscarpageid_cotizacionaprobar');
Route::get('cotizacionaprobar/{id}/clientebuscarpage', 'CotizacionAprobarController@clientebuscarpageid')->name('clientebuscarpageid_cotizacionaprobar');

/*RUTAS GIRO*/
Route::get('giro', 'GiroController@index')->name('giro');
Route::get('giropage', 'GiroController@giropage')->name('giropage');
Route::get('giro/crear', 'GiroController@crear')->name('crear_giro');
Route::post('giro', 'GiroController@guardar')->name('guardar_giro');
Route::get('giro/{id}/editar', 'GiroController@editar')->name('editar_giro');
Route::put('giro/{id}', 'GiroController@actualizar')->name('actualizar_giro');
Route::delete('giro/{id}', 'GiroController@eliminar')->name('eliminar_giro');

/*RUTAS NOTA DE VENTA*/
Route::get('notaventa', 'NotaVentaController@index')->name('notaventa');
//Route::get('notaventa/paginacion', 'NotaVentaController@paginacion')->name('paginacion_notaventa');
Route::get('notaventapage', 'NotaVentaController@notaventapage')->name('notaventapage');
Route::get('notaventa/crear', 'NotaVentaController@crear')->name('crear_notaventa');
Route::get('notaventa/crearcot/{id}', 'NotaVentaController@crearcot')->name('crearcot_notaventa');
Route::post('notaventa', 'NotaVentaController@guardar')->name('guardar_notaventa');
Route::get('notaventa/{id}/editar', 'NotaVentaController@editar')->name('editar_notaventa');
Route::put('notaventa/{id}', 'NotaVentaController@actualizar')->name('actualizar_notaventa');
Route::delete('notaventa/{id}', 'NotaVentaController@eliminar')->name('eliminar_notaventa');
Route::post('notaventa/eliminarDetalle/{id}', 'NotaVentaController@eliminarDetalle')->name('eliminar_notaventadetalle');
Route::post('notaventa/aprobarcotvend/{id}', 'NotaVentaController@aprobarcotvend')->name('aprobarcotvend');
Route::post('notaventa/aprobarnvsup/{id}', 'NotaVentaController@aprobarnvsup')->name('aprobarnvsup');
Route::get('notaventa/{id}/{stareport}/exportPdf', 'NotaVentaController@exportPdf')->name('exportPdf_notaventa');
Route::post('notaventa/{id}/{stareport}/exportPdfh', 'NotaVentaController@exportPdf')->name('exportPdf_notaventah');

Route::post('notaventa/aprobarnotaventa/{id}', 'NotaVentaController@aprobarnotaventa')->name('aprobar_notaventa');
Route::post('notaventa/anularnotaventa/{id}', 'NotaVentaController@anularnotaventa')->name('anular_notaventa');
Route::get('notaventacerr', 'NotaVentaController@notaventacerr')->name('notaventacerr');
Route::get('notaventacerrpage', 'NotaVentaController@notaventacerrpage')->name('notaventacerrpage');
Route::post('notaventa/visto/{id}', 'NotaVentaController@visto')->name('visto_notaventa');
Route::post('notaventa/inidespacho/{id}', 'NotaVentaController@inidespacho')->name('inidespacho_notaventa');
Route::post('notaventa/buscarguiadespacho/{id}', 'NotaVentaController@buscarguiadespacho')->name('buscarguiadespacho_notaventa');
Route::post('notaventa/actguiadespacho/{id}', 'NotaVentaController@actguiadespacho')->name('actguiadespacho_notaventa');
Route::post('notaventa/findespacho/{id}', 'NotaVentaController@findespacho')->name('findespacho_notaventa');
Route::post('notaventa/buscaroc_id', 'NotaVentaController@buscaroc_id')->name('buscaroc_id_notaventa');
Route::get('notaventa/cerrartodasNV', 'NotaVentaController@cerrartodasNV')->name('cerrartodasNV_notaventa');
Route::post('notaventa/buscarNV', 'NotaVentaController@buscarNV')->name('buscarNV_notaventa');
Route::get('notaventa/cambiarUnidadMedida', 'NotaVentaController@cambiarUnidadMedida')->name('cambiarUnidadMedida');
Route::get('notaventa/productobuscarpage', 'NotaVentaController@productobuscarpage')->name('productobuscarpage_notaventa');
Route::get('notaventa/clientebuscarpage', 'NotaVentaController@clientebuscarpage')->name('clientebuscarpage_notaventa');
Route::get('notaventa/{id}/productobuscarpage', 'NotaVentaController@productobuscarpageid')->name('productobuscarpageid_notaventa');
Route::get('notaventa/{id}/clientebuscarpage', 'NotaVentaController@clientebuscarpageid')->name('clientebuscarpageid_notaventa');
Route::post('notaventa/buscarNVActiva', 'NotaVentaController@buscarNVActiva')->name('buscarNVActiva_notaventa');
Route::post('notaventa/updateRF', 'NotaVentaController@updateRF')->name('updateRF_notaventa');


/*RUTAS CONSULTAR NOTA DE VENTA*/
Route::get('notaventaconsulta', 'NotaVentaConsultaController@index')->name('notaventaconsulta');
Route::post('notaventaconsulta/reporte', 'NotaVentaConsultaController@reporte')->name('notaventaconsulta_reporte');
Route::get('notaventaconsulta/exportPdf', 'NotaVentaConsultaController@exportPdf')->name('exportPdf_notaventaconsulta');
Route::post('notaventaconsulta/reportedet', 'NotaVentaConsultaController@reportedet')->name('notaventaconsulta_reportedet');

/*RUTAS CONSULTAR PRODUCTOS POR NOTA DE VENTA*/
Route::get('prodxnotaventa', 'ProducxNotaVentaController@index')->name('prodxnotaventa');
Route::post('prodxnotaventa/reporte', 'ProducxNotaVentaController@reporte')->name('prodxnotaventa_reporte');
Route::get('prodxnotaventa/exportPdf', 'ProducxNotaVentaController@exportPdf')->name('prodxnotaventa_exportPdf');


/*IMPORTAR DATOS*/
Route::get('import', 'ImportController@import')->name('import');
Route::get('importdirecciones', 'ImportController@importdirecciones')->name('importdirecciones');
Route::get('importclientesucursal', 'ImportController@importclientesucursal')->name('importclientesucursal');
Route::get('pasarDatosDeDirecAClientes', 'ImportController@pasarDatosDeDirecAClientes')->name('pasarDatosDeDirecAClientes');



/*CAMBIAR CLAVE USUARIO*/
Route::get('usuario/cambclave', 'Admin\UsuarioController@cambclave')->name('cambclave_usuario');
Route::put('usuario/actualizarclave', 'Admin\UsuarioController@actualizarclave')->name('actualizarclave_usuario');
Route::get('usuario/datosbasicos', 'Admin\UsuarioController@datosbasicos')->name('datosbasicos_usuario'); //Editar Datos Basicos
Route::put('usuario/actualizarbasicos', 'Admin\UsuarioController@actualizarbasicos')->name('actualizarbasicos_usuario'); //Actualizar Datos Basicos

/*RUTAS CotizacionAutorizarCliente*/
Route::get('CotizacionAprobarCliente', 'CotizacionAprobarClienteController@index')->name('CotizacionAprobarCliente');
Route::get('CotizacionAprobarCliente/{id}/editar', 'CotizacionAprobarClienteController@editar')->name('editar_CotizacionAprobarCliente');
Route::put('CotizacionAprobarCliente/{id}', 'CotizacionAprobarClienteController@actualizar')->name('actualizar_CotizacionAprobarCliente');

Route::get('password/reset', 'Auth\ForgotPasswordController@showLinkRequestForm')->middleware('auth');

/*RUTAS COTIZACIONES EN TRANSITO*/
Route::get('cotizaciontrans', 'CotizacionTransController@index')->name('cotizaciontrans');
Route::get('cotizaciontranspage', 'CotizacionTransController@cotizaciontranspage')->name('cotizaciontranspage');
Route::get('cotizaciontrans/{id}/editar', 'CotizacionTransController@editar')->name('editar_cotizaciontrans');


/*RUTAS CLIENTE TEMPORAL*/
Route::get('clientetemp', 'ClienteTempController@index')->name('clientetemp');
Route::get('clientetemppage', 'ClienteTempController@clientetemppage')->name('clientetemppage');
Route::get('clientetemp/crear', 'ClienteTempController@crear')->name('crear_clientetemp');
Route::post('clientetemp', 'ClienteTempController@guardar')->name('guardar_clientetemp');
Route::get('clientetemp/{id}/editar', 'ClienteTempController@editar')->name('editar_clientetemp');
Route::put('clientetemp/{id}', 'ClienteTempController@actualizar')->name('actualizar_clientetemp');
Route::delete('clientetemp/{id}', 'ClienteTempController@eliminar')->name('eliminar_clientetemp');
Route::post('clientetemp/buscarCliTemp', 'ClienteTempController@buscarCliTemp')->name('buscarCliTemp');


/*RUTAS AREAPRODUCCION*/
Route::get('areaproduccion', 'AreaProduccionController@index')->name('areaproduccion');
Route::get('areaproduccionpage', 'AreaProduccionController@areaproduccionpage')->name('areaproduccionpage');
Route::get('areaproduccionsucetapaprodpage', 'AreaProduccionController@areaproduccionsucetapaprodpage')->name('areaproduccionsucetapaprodpage');
Route::get('areaproduccion/crear', 'AreaProduccionController@crear')->name('crear_areaproduccion');
Route::post('areaproduccion', 'AreaProduccionController@guardar')->name('guardar_areaproduccion');
Route::get('areaproduccion/{id}/editar', 'AreaProduccionController@editar')->name('editar_areaproduccion');
Route::put('areaproduccion/{id}', 'AreaProduccionController@actualizar')->name('actualizar_areaproduccion');
Route::delete('areaproduccion/{id}', 'AreaProduccionController@eliminar')->name('eliminar_areaproduccion');
Route::post('areaproduccion/guardarordenetapaprod', 'AreaProduccionController@guardarordenetapaprod')->name('guardarordenetapaprod_areaproduccion');


/*RUTAS CONSULTAR INDICADOR NOTA DE VENTA POR VENDEDOR*/
Route::get('nvindicadorxvend', 'NVIndicadorxVendController@index')->name('nvindicadorxvend');
Route::post('nvindicadorxvend/reporte', 'NVIndicadorxVendController@reporte')->name('nvindicadorxvend_reporte');
Route::get('nvindicadorxvend/exportPdf', 'NVIndicadorxVendController@exportPdf')->name('nvindicadorxvend_exportPdf');
Route::get('nvindicadorxvend/exportPdfkg', 'NVIndicadorxVendController@exportPdfkg')->name('nvindicadorxvend_exportPdfkg');
Route::get('nvindicadorxvend/exportPdfdn', 'NVIndicadorxVendController@exportPdfdn')->name('nvindicadorxvend_exportPdfdn');
Route::post('nvindicadorxvend/imagengrafico', 'NVIndicadorxVendController@imagengrafico')->name('nvindicadorxvend_imagengrafico');

/*RUTAS CONSULTAR INDICADORES*/
Route::get('indicadores', 'IndicadoresController@index')->name('indicadores');
Route::get('indicadores/comercial', 'IndicadoresController@indexcomercial')->name('indicadores_comercial');
Route::get('indicadores/gestion', 'IndicadoresController@indexgestion')->name('indicadores_gestion');
Route::post('indicadores/reportecomercial', 'IndicadoresController@reportecomercial')->name('indicadores_reportecomercial');
Route::post('indicadores/reportegestion', 'IndicadoresController@reportegestion')->name('indicadores_reportegestion');
//Route::post('indicadores/reporte', 'IndicadoresController@reporte')->name('indicadores_reporte');
Route::get('indicadores/comercialPdf', 'IndicadoresController@comercialPdf')->name('indicadores_comercialPdf');
Route::get('indicadores/gestionPdf', 'IndicadoresController@gestionPdf')->name('indicadores_gestionPdf');
Route::get('indicadores/exportPdfkg', 'IndicadoresController@exportPdfkg')->name('indicadores_exportPdfkg');
Route::get('indicadores/comercialPdfkg', 'IndicadoresController@comercialPdfkg')->name('indicadores_comercialPdfkg');
Route::get('indicadores/gestionPdfkg', 'IndicadoresController@gestionPdfkg')->name('indicadores_gestionPdfkg');
Route::get('indicadores/exportPdfdn', 'IndicadoresController@exportPdfdn')->name('indicadores_exportPdfdn');
Route::post('indicadores/imagengrafico', 'IndicadoresController@imagengrafico')->name('indicadores_imagengrafico');
Route::get('indicadores/repkilosxtipoentrega', 'IndicadoresController@repkilosxtipoentrega')->name('indicadores_repkilosxtipoentrega');
Route::post('indicadores/reportekilostipoentrega', 'IndicadoresController@reportekilostipoentrega')->name('indicadores_reportekilostipoentrega');
Route::get('indicadores/reportekilostipoentregapdf', 'IndicadoresController@reportekilostipoentregapdf')->name('indicadores_reportekilostipoentregapdf');


/*RUTAS APROBAR NotaVenta*/
Route::get('notaventaaprobar', 'NotaventaAprobarController@index')->name('notaventaaprobar');
Route::get('notaventaaprobarpage', 'NotaventaAprobarController@notaventaaprobarpage')->name('notaventaaprobarpage');
Route::get('notaventaaprobar/{id}/editar', 'NotaventaAprobarController@editar')->name('editar_notaventaaprobar');

/*RUTAS DESPACHO TEMPORAL NOTA DE VENTA*/
Route::get('despachotempnotaventa', 'DespachoTempNotaVentaController@index')->name('despachotempnotaventa');
Route::post('despachotempnotaventa/reporte', 'DespachoTempNotaVentaController@reporte')->name('despachotempnotaventa_reporte');
Route::get('despachotempnotaventa/exportPdf', 'DespachoTempNotaVentaController@exportPdf')->name('exportPdf_despachotempnotaventa');
Route::get('despachotempconsulta', 'DespachoTempNotaVentaController@despachotempconsulta')->name('despachotempconsulta');

/*RUTAS NO CONFORMIDADES IMAGEN*/
Route::get('noconformidadimagen', 'NoConformidadController@index')->name('noconformidadimagen');
Route::post('noconformidadimagen/{id}', 'NoConformidadController@actualizar')->name('actualizar_noconformidadimagen');
Route::post('eliminarfotoncimagen/{id}', 'NoConformidadController@eliminarfotonc')->name('eliminarfoto_noconformidadimagen');

/*RUTAS Motivo No Conformidad */
Route::get('motivonc', 'MotivoNCController@index')->name('motivonc');
Route::get('motivonc/crear', 'MotivoNCController@crear')->name('crear_motivonc');
Route::post('motivonc', 'MotivoNCController@guardar')->name('guardar_motivonc');
Route::get('motivonc/{id}/editar', 'MotivoNCController@editar')->name('editar_motivonc');
Route::put('motivonc/{id}', 'MotivoNCController@actualizar')->name('actualizar_motivonc');
Route::delete('motivonc/{id}', 'MotivoNCController@eliminar')->name('eliminar_motivonc');

/*RUTAS Forma deteccion No Conformidad */
Route::get('formadeteccionnc', 'FormaDeteccionNCController@index')->name('formadeteccionnc');
Route::get('formadeteccionnc/crear', 'FormaDeteccionNCController@crear')->name('crear_formadeteccionnc');
Route::post('formadeteccionnc', 'FormaDeteccionNCController@guardar')->name('guardar_formadeteccionnc');
Route::get('formadeteccionnc/{id}/editar', 'FormaDeteccionNCController@editar')->name('editar_formadeteccionnc');
Route::put('formadeteccionnc/{id}', 'FormaDeteccionNCController@actualizar')->name('actualizar_formadeteccionnc');
Route::delete('formadeteccionnc/{id}', 'FormaDeteccionNCController@eliminar')->name('eliminar_formadeteccionnc');

/*RUTAS No Conformidad */
Route::get('noconformidad', 'NoConformidadController@index')->name('noconformidad');
Route::get('noconformidad/crear', 'NoConformidadController@crear')->name('crear_noconformidad');
Route::post('noconformidad', 'NoConformidadController@guardar')->name('guardar_noconformidad');
Route::get('noconformidad/{id}/editar', 'NoConformidadController@editar')->name('editar_noconformidad');
Route::put('noconformidad/{id}', 'NoConformidadController@actualizar')->name('actualizar_noconformidad');
Route::delete('noconformidad/{id}', 'NoConformidadController@eliminar')->name('eliminar_noconformidad');
Route::post('noconformidadup/{id}/{sta_val}/{ininom}', 'NoConformidadController@actualizarImagen')->name('actualizarImagen_noconformidad');
Route::post('noconformidaddel/{id}', 'NoConformidadController@delImagen')->name('delImagen_noconformidad');
Route::post('noconformidadprevImg/{id}/{sta_val}', 'NoConformidadController@prevImagen')->name('prevImagen_noconformidad');
Route::get('noconformidadver/{id}/{sta_val}', 'NoConformidadController@ver')->name('ver_noconformidad');

/*RUTAS Bloquear Cliente */
Route::get('clientebloqueado', 'ClienteBloqueadoController@index')->name('clientebloqueado');
Route::get('clientebloqueadopage', 'ClienteBloqueadoController@clientebloqueadopage')->name('clientebloqueadopage');
Route::get('clientebloqueado/crear', 'ClienteBloqueadoController@crear')->name('crear_clientebloqueado');
Route::post('clientebloqueado', 'ClienteBloqueadoController@guardar')->name('guardar_clientebloqueado');
Route::get('clientebloqueado/{id}/editar', 'ClienteBloqueadoController@editar')->name('editar_clientebloqueado');
Route::put('clientebloqueado/{id}', 'ClienteBloqueadoController@actualizar')->name('actualizar_clientebloqueado');
Route::delete('clientebloqueado/{id}', 'ClienteBloqueadoController@eliminar')->name('eliminar_clientebloqueado');
Route::post('clientebloqueado/buscarclibloq', 'ClienteBloqueadoController@buscarclibloq')->name('buscarclibloq');


/*RUTAS Recepcion No Conformidad */
Route::get('noconformidadrecep', 'NoConformidadRecepController@index')->name('noconformidadrecep');
Route::get('noconformidadrecep/crear', 'NoConformidadRecepController@crear')->name('crear_noconformidadrecep');
Route::post('noconformidadrecep', 'NoConformidadRecepController@guardar')->name('guardar_noconformidadrecep');
Route::get('noconformidadrecep/{id}/{sta_val}/editar', 'NoConformidadRecepController@editar')->name('editar_noconformidadrecep');
Route::put('noconformidadrecep/{id}', 'NoConformidadRecepController@actualizar')->name('actualizar_noconformidadrecep');
Route::delete('noconformidadrecep/{id}', 'NoConformidadRecepController@eliminar')->name('eliminar_noconformidadrecep');

Route::post('noconformidadrecep/buscar/{id}', 'NoConformidadRecepController@buscar')->name('buscar_noconformidadrecep');
Route::post('noconformidadrecep/actai/{id}', 'NoConformidadRecepController@actai')->name('actai_noconformidadrecep');
Route::post('noconformidadrecep/actobsvalai/{id}', 'NoConformidadRecepController@actobsvalai')->name('actobsvalai_noconformidadrecep');
Route::post('noconformidadrecep/cumplimiento/{id}', 'NoConformidadRecepController@cumplimiento')->name('cumplimiento_noconformidadrecep');
Route::post('noconformidadrecep/incumplimiento/{id}', 'NoConformidadRecepController@incumplimiento')->name('incumplimiento_noconformidadrecep');
Route::post('noconformidadrecep/aprobpaso2/{id}', 'NoConformidadRecepController@aprobpaso2')->name('aprobpaso2_noconformidadrecep');
Route::post('noconformidadrecep/paso4/{id}', 'NoConformidadRecepController@paso4')->name('paso4_noconformidadrecep');
Route::post('noconformidadrecep/paso5/{id}', 'NoConformidadRecepController@paso5')->name('paso5_noconformidadrecep');

Route::post('noconformidadrecep/actacausa/{id}', 'NoConformidadRecepController@actacausa')->name('actacausa_noconformidadrecep');
Route::post('noconformidadrecep/actacorr/{id}', 'NoConformidadRecepController@actacorr')->name('actacorr_noconformidadrecep');
Route::post('noconformidadrecep/actfeccomp/{id}', 'NoConformidadRecepController@actfeccomp')->name('actfeccomp_noconformidadrecep');
Route::post('noconformidadrecep/actfechaguardado/{id}', 'NoConformidadRecepController@actfechaguardado')->name('actfechaguardado_noconformidadrecep');
Route::post('noconformidadrecep/actvalai/{id}', 'NoConformidadRecepController@actvalai')->name('actvalai_noconformidadrecep');

/*RUTAS Validar Notificaciones */
Route::get('notificaciones', 'NotificacionesController@notificaciones')->name('notificaciones');
Route::get('notificaciones/vista/{id}', 'NotificacionesController@vista')->name('vista_notificaciones');
Route::post('notificaciones/marcarTodasVista', 'NotificacionesController@marcarTodasVista')->name('marcarTodasVista_notificaciones');




/*RUTAS Validar No Conformidad */
Route::get('ncvalidar', 'NoConformidadValidarController@index')->name('ncvalidar');
Route::get('ncvalidar/{id}/{sta_val}/editar', 'NoConformidadValidarController@editar')->name('editar_ncvalidar');
Route::put('noconformidadvalidar/actvalAI/{id}', 'NoConformidadValidarController@actvalAI')->name('actvalAI_ncvalidar');

/*RUTAS Solicitud de Despacho*/
Route::get('despachosol', 'DespachoSolController@index')->name('despachosol');
Route::get('despachosolpage', 'DespachoSolController@despachosolpage')->name('despachosolpage');
Route::get('despachosol/listarnv', 'DespachoSolController@listarnv')->name('listarnv_despachosol');
Route::get('despachosol/listarnvpage', 'DespachoSolController@listarnvpage')->name('listarnvpage_despachosol');
Route::get('despachosol/totalizarlistarnvpage', 'DespachoSolController@totalizarlistarnvpage')->name('despachosol_totalizarlistarnvpage');

Route::get('despachosol/crear', 'DespachoSolController@crear')->name('crear_despachosol');
Route::get('despachosol/{id}/crearsol', 'DespachoSolController@crearsol')->name('crearsol_despachosol');
Route::post('despachosol', 'DespachoSolController@guardar')->name('guardar_despachosol');
Route::get('despachosol/{id}/editar', 'DespachoSolController@editar')->name('editar_despachosol');
Route::put('despachosol/{id}', 'DespachoSolController@actualizar')->name('actualizar_despachosol');
Route::delete('despachosol/{id}', 'DespachoSolController@eliminar')->name('eliminar_despachosol');
Route::post('despachosol/reporte', 'DespachoSolController@reporte')->name('reporte_despachosol');
Route::post('despachosol/{id}/anular', 'DespachoSolController@anular')->name('anular_despachosol');
Route::get('despachosol/{id}/{stareport}/exportPdf', 'DespachoSolController@exportPdf')->name('exportPdf_despachosol');
Route::post('despachosol/aproborddesp/{id}', 'DespachoSolController@aproborddesp')->name('aproborddesp_despachosol');

Route::post('despachosol/reportesoldesp', 'DespachoSolController@reportesoldesp')->name('reportesoldesp_despachosol');
Route::post('despachosol/reportesoldespcerrarNV', 'DespachoSolController@reportesoldespcerrarNV')->name('reportesoldespcerrarNV_despachosol');
Route::get('despachosol/{id}/{stareport}/pdfSolDespPrev', 'DespachoSolController@pdfSolDespPrev')->name('pdfSolDespPrev_despachosol');
Route::post('despachosol/devolversoldesp', 'DespachoSolController@devolversoldesp')->name('devolversoldesp_despachosol');
Route::post('despachosol/cerrarsoldesp', 'DespachoSolController@cerrarsoldesp')->name('cerrarsoldesp_despachosol');
Route::get('despachosol/{id}/{stareport}/vistaprevODPdf', 'DespachoSolController@vistaprevODPdf')->name('vistaprevODPdf_despachosol');
Route::get('despachosol/reporteindex', 'DespachoSolController@reporteindex')->name('reporteindex_despachosol');
Route::get('despachosol/pdfpendientesoldesp', 'DespachoSolController@pdfpendientesoldesp')->name('despachosol_pdfpendientesoldesp');
Route::get('despachosol/pdfnotaventapendiente', 'DespachoSolController@pdfnotaventapendiente')->name('despachosol_pdfnotaventapendiente');
Route::get('despachosol/totalizarindex', 'DespachoSolController@totalizarindex')->name('despachosol_totalizarindex');
Route::post('despachosol/guardarfechaed', 'DespachoSolController@guardarfechaed')->name('guardarfechaed_despachosol');
Route::get('despachosol/listardespachosolpage', 'DespachoSolController@listardespachosolpage')->name('despachosol_listardespachosolpage');
Route::post('despachosol/validarregmod', 'DespachoSolController@validarregmod')->name('validarregmod_despachosol');

/*RUTAS REPORTE SOLICITUD DESPACHO*/
Route::get('reportsoldesp', 'ReportSolDespController@index')->name('reportsoldesp');
Route::post('reportsoldesp/reporte', 'ReportSolDespController@reporte')->name('reportsoldesp_reporte');
Route::get('reportsoldesp/exportPdf', 'ReportSolDespController@exportPdf')->name('reportsoldesp_exportPdf');

/*RUTAS REPORTE ORDEN DESPACHO*/
Route::get('reportorddesp', 'ReportOrdDespController@index')->name('reportorddesp');
Route::get('reportorddesp/reporte', 'ReportOrdDespController@reporte')->name('reportorddesp_reporte');
Route::post('reportorddesp/reporteanterior', 'ReportOrdDespController@reporteanterior')->name('reportorddesp_reporteanterior');
Route::get('reportorddesp/exportPdf', 'ReportOrdDespController@exportPdf')->name('reportorddesp_exportPdf');
Route::get('reportorddesp/totalizarRep', 'ReportOrdDespController@totalizarRep')->name('reportorddesp_totalizarRep');

/*RUTAS REPORTE ORDEN DESPACHO GUIA FACTURA*/
Route::get('reportorddespguiafact', 'ReportOrdDespGuiaFactController@index')->name('reportorddespguiafact');
Route::get('reportorddespguiafact2', 'ReportOrdDespGuiaFactController@index2')->name('reportorddespguiafact2');
Route::post('reportorddespguiafact/reporte', 'ReportOrdDespGuiaFactController@reporte')->name('reportorddespguiafact_reporte');
Route::get('reportorddespguiafact/exportPdf', 'ReportOrdDespGuiaFactController@exportPdf')->name('reportorddespguiafact_exportPdf');
Route::get('reportorddespguiafact/indexupdateguiafact', 'ReportOrdDespGuiaFactController@indexupdateguiafact')->name('indexupdateguiafact');

Route::get('updateguiafact', 'UpdateGuiaFactController@index')->name('updateguiafact');

/*RUTAS REPORTE ORDEN DESPACHO CERRADAS*/
Route::get('reportorddespcerrada', 'ReportOrdDespCerradaController@index')->name('reportorddespcerrada');
Route::post('reportorddespcerrada/reporte', 'ReportOrdDespCerradaController@reporte')->name('reportorddespcerrada_reporte');
Route::get('reportorddespcerrada/exportPdf', 'ReportOrdDespCerradaController@exportPdf')->name('reportorddespcerrada_exportPdf');

/*RUTAS REPORTE Nota de Venta Pendientes*/
Route::get('reportnvpendientes', 'ReportNVPendientesController@index')->name('reportnvpendientes');
Route::post('reportnvpendientes/reporte', 'ReportNVPendientesController@reporte')->name('reportnvpendientes_reporte');
Route::get('reportnvpendientes/exportPdf', 'ReportNVPendientesController@exportPdf')->name('reportnvpendientes_exportPdf');


/*
Route::get('notaventaconsulta', 'NotaVentaConsultaController@index')->name('notaventaconsulta');
Route::post('notaventaconsulta/reporte', 'NotaVentaConsultaController@reporte')->name('notaventaconsulta_reporte');
*/

/*RUTAS Orden de Despacho*/
Route::get('despachoord', 'DespachoOrdController@index')->name('despachoord');
//Route::get('despachoord', 'DespachoOrdController@listards')->name('listards_despachoord');
Route::get('despachoordpage', 'DespachoOrdController@despachoordpage')->name('despachoordpage');
Route::get('despachoord/crear', 'DespachoOrdController@crear')->name('crear_despachoord');
Route::get('despachoord/crearord/{id}', 'DespachoOrdController@crearord')->name('crearord_despachoord');
Route::post('despachoord', 'DespachoOrdController@guardar')->name('guardar_despachoord');
Route::get('despachoord/{id}/editar', 'DespachoOrdController@editar')->name('editar_despachoord');
Route::put('despachoord/{id}', 'DespachoOrdController@actualizar')->name('actualizar_despachoord');
Route::delete('despachoord/{id}', 'DespachoOrdController@eliminar')->name('eliminar_despachoord');
Route::post('despachoord/reporte', 'DespachoOrdController@reporte')->name('reporte_despachoord');
Route::post('despachoord/{id}/anular', 'DespachoOrdController@anular')->name('anular_despachoord');
Route::get('despachoord/{id}/{stareport}/exportPdf', 'DespachoOrdController@exportPdf')->name('exportPdf_despachoord');
Route::get('despachoord/indexguia', 'DespachoOrdController@indexguia')->name('indexguia_despachoord');
Route::get('despachoord/indexfact', 'DespachoOrdController@indexfact')->name('indexfact_despachoord');
Route::get('despachoord/indexcerrada', 'DespachoOrdController@indexcerrada')->name('indexcerrada_despachoord');
Route::post('despachoord/guardarguiadesp', 'DespachoOrdController@guardarguiadesp')->name('guardarguiadesp_despachoord');
Route::post('despachoord/guardarfactdesp', 'DespachoOrdController@guardarfactdesp')->name('guardarfactdesp_despachoord');
Route::post('despachoord/consultarod', 'DespachoOrdController@consultarod')->name('consultarod_despachoord');
Route::post('despachoord/aproborddesp/{id}', 'DespachoOrdController@aproborddesp')->name('aproborddesp_despachoord');
Route::post('despachoord/listarorddespxnv', 'DespachoOrdController@listarorddespxnv')->name('listarorddespxnv_despachoord');
Route::post('despachoord/buscarguiadesp', 'DespachoOrdController@buscarguiadesp')->name('buscarguiadesp_notaventa');
Route::get('despachoord/totalizarindex', 'DespachoOrdController@totalizarindex')->name('despachoord_totalizarindex');
Route::get('despachoord/listarsoldesp', 'DespachoOrdController@listarsoldesp')->name('listarsoldesp_despachoord');
Route::get('despachoordguia', 'DespachoOrdGuiaController@index')->name('despachoordguia');
Route::get('despachoordguiapage', 'DespachoOrdGuiaController@despachoordguiapage')->name('despachoordguiapage');
Route::get('despachoordguia/totalizarindex', 'DespachoOrdGuiaController@totalizarindex')->name('despachoordguia_totalizarindex');
Route::post('despachoordguia/bloquearhacerguia', 'DespachoOrdGuiaController@bloquearhacerguia')->name('despachoordguia_bloquearhacerguia');
Route::get('despachoord/listarsoldespsolenvord', 'DespachoOrdController@listarsoldespsolenvord')->name('listarsoldespsolenvord_despachoord');
Route::post('despachoord/delsolenvord', 'DespachoOrdController@delsolenvord')->name('delsolenvord_despachoord');

Route::get('despachoord/productobuscarpage', 'DespachoOrdController@productobuscarpage')->name('productobuscarpage');
Route::get('despachoord/clientebuscarpage', 'DespachoOrdController@clientebuscarpage')->name('clientebuscarpage');
Route::get('despachoord/{id}/productobuscarpage', 'DespachoOrdController@productobuscarpageid')->name('productobuscarpageid');
Route::get('despachoord/{id}/clientebuscarpage', 'DespachoOrdController@clientebuscarpageid')->name('clientebuscarpageid');



Route::get('despachoordfact', 'DespachoOrdFactController@index')->name('despachoordfact');
Route::get('despachoordfactpage', 'DespachoOrdFactController@despachoordfactpage')->name('despachoordfactpage');
Route::get('despachoordfact/totalizarindex', 'DespachoOrdFactController@totalizarindex')->name('despachoordfact_totalizarindex');

/*RUTAS DESPACHOOBS*/
Route::get('despachoobs', 'DespachoObsController@index')->name('despachoobs');
Route::get('despachoobs/crear', 'DespachoObsController@crear')->name('crear_despachoobs');
Route::post('despachoobs', 'DespachoObsController@guardar')->name('guardar_despachoobs');
Route::get('despachoobs/{id}/editar', 'DespachoObsController@editar')->name('editar_despachoobs');
Route::put('despachoobs/{id}', 'DespachoObsController@actualizar')->name('actualizar_despachoobs');
Route::delete('despachoobs/{id}', 'DespachoObsController@eliminar')->name('eliminar_despachoobs');



/*RUTAS Anular Guia Despacho*/
Route::post('guardaranularguia', 'DespachoOrdAnulGuiaFactController@guardaranularguia')->name('guardaranularguia');

/*RUTAS NOTA DE VENTA DEVOLVER A VENDEDOR - DEVOLVER NOTA DE VENTA A VENDEDOR*/
Route::get('notaventadevolvend', 'NotaVentaDevolVendController@index')->name('notaventadevolvend');
Route::get('notaventadevolvervenpage', 'NotaVentaDevolVendController@notaventadevolvervenpage')->name('notaventadevolvervenpage');
Route::post('notaventadevolvend/actualizarreg', 'NotaVentaDevolVendController@actualizarreg')->name('actualizarreg_notaventadevolvend');

/*RUTAS NOTA DE VENTA ANULAR */
Route::get('notaventaanular', 'NotaVentaAnularController@index')->name('notaventaanular');
Route::get('notaventaanularpage', 'NotaVentaAnularController@notaventaanularpage')->name('notaventaanularpage');
Route::post('notaventaanular/actualizanular', 'NotaVentaAnularController@actualizanular')->name('actualizanular_notaventaanularpage');

/*RUTAS Carrera Nota Venta */
Route::get('notaventacerrada', 'NotaVentaCerradaController@index')->name('notaventacerrada');
Route::get('notaventacerradapage', 'NotaVentaCerradaController@notaventacerradapage')->name('notaventacerradapage');
Route::get('notaventacerrada/crear', 'NotaVentaCerradaController@crear')->name('crear_notaventacerrada');
Route::post('notaventacerrada', 'NotaVentaCerradaController@guardar')->name('guardar_notaventacerrada');
Route::get('notaventacerrada/{id}/editar', 'NotaVentaCerradaController@editar')->name('editar_notaventacerrada');
Route::put('notaventacerrada/{id}', 'NotaVentaCerradaController@actualizar')->name('actualizar_notaventacerrada');
Route::delete('notaventacerrada/{id}', 'NotaVentaCerradaController@eliminar')->name('eliminar_notaventacerrada');


/*RUTAS ESTADISTICA VENTA*/
Route::get('estadisticaventa', 'EstadisticaVentaController@index')->name('estadisticaventa');
Route::post('estadisticaventa/reporte', 'EstadisticaVentaController@reporte')->name('estadisticaventa_reporte');
Route::get('estadisticaventa/exportPdf', 'EstadisticaVentaController@exportPdf')->name('estadisticaventa_exportPdf');
Route::post('estadisticaventa/grafico', 'EstadisticaVentaController@grafico')->name('estadisticaventa_grafico');

/*RUTAS ESTADISTICA VENTA GUIAS INTERNAS*/
Route::get('estadisticaventagi', 'EstadisticaVentaGIController@index')->name('estadisticaventagi');
Route::get('estadisticaventagipage', 'EstadisticaVentaGIController@estadisticaventagipage')->name('estadisticaventagipage');
Route::get('estadisticaventagi/crear', 'EstadisticaVentaGIController@crear')->name('crear_estadisticaventagi');
Route::post('estadisticaventagi', 'EstadisticaVentaGIController@guardar')->name('guardar_estadisticaventagi');
Route::get('estadisticaventagi/{id}/editar', 'EstadisticaVentaGIController@editar')->name('editar_estadisticaventagi');
Route::put('estadisticaventagi/{id}', 'EstadisticaVentaGIController@actualizar')->name('actualizar_estadisticaventagi');
Route::delete('estadisticaventagi/{id}', 'EstadisticaVentaGIController@eliminar')->name('eliminar_estadisticaventagi');
Route::post('estadisticaventagi/reporte', 'EstadisticaVentaGIController@reporte')->name('estadisticaventagi_reporte');


/*RUTAS REPORTE Pendientes por producto*/
Route::get('reportpendientexprod', 'ReportPendienteXProdController@index')->name('reportpendientexprod');
Route::post('reportpendientexprod/reporte', 'ReportPendienteXProdController@reporte')->name('reportpendientexprod_reporte');
//Route::get('reportpendientexprod/exportPdf', 'ReportPendienteXProdController@exportPdf')->name('reportpendientexprod_exportPdf');
Route::get('reportpendientexprod/exportPdf', 'ReportPendienteXProdController@exportPdf')->name('reportpendientexprod_exportPdf');

/*RUTAS REPORTE CLIENTES*/
Route::get('reportclientes', 'ReportClientesController@index')->name('reportclientes');
Route::post('reportclientes/reporte', 'ReportClientesController@reporte')->name('reportclientes_reporte');
Route::get('reportclientes/exportPdf', 'ReportClientesController@exportPdf')->name('reportclientes_exportPdf');


/*RUTAS CATEGORIAGRUPOVALMES*/
Route::get('categoriagrupovalmes', 'CategoriaGrupoValMesController@index')->name('categoriagrupovalmes');
Route::get('categoriagrupovalmespage/{mesanno}', 'CategoriaGrupoValMesController@categoriagrupovalmespage')->name('categoriagrupovalmespage');
Route::get('categoriagrupovalmes/crear', 'CategoriaGrupoValMesController@crear')->name('crear_categoriagrupovalmes');
Route::post('categoriagrupovalmes', 'CategoriaGrupoValMesController@guardar')->name('guardar_categoriagrupovalmes');
Route::get('categoriagrupovalmes/{id}/editar', 'CategoriaGrupoValMesController@editar')->name('editar_categoriagrupovalmes');
Route::put('categoriagrupovalmes/{id}', 'CategoriaGrupoValMesController@actualizar')->name('actualizar_categoriagrupovalmes');
Route::delete('categoriagrupovalmes/{id}', 'CategoriaGrupoValMesController@eliminar')->name('eliminar_categoriagrupovalmes');
Route::post('categoriagrupovalmesfilcat', 'CategoriaGrupoValMesController@categoriagrupovalmesfilcat')->name('categoriagrupovalmesfilcat');
Route::post('categoriagrupovalmesfilgrupos', 'CategoriaGrupoValMesController@categoriagrupovalmesfilgrupos')->name('categoriagrupovalmesfilgrupos');


Route::get('reportprodpendsoldesp', 'ReportProdPendSolDespController@index')->name('reportprodpendsoldesp');
Route::post('reportprodpendsoldesp/reporte', 'ReportProdPendSolDespController@reporte')->name('reportprodpendsoldesp_reporte');
Route::get('reportprodpendsoldesp/exportpdf', 'ReportProdPendSolDespController@exportPdf')->name('reportprodpendsoldesp_exportpdf');


/*RUTAS GUIA DESPACHO INTERNA*/
Route::get('guiadespint', 'GuiaDespIntController@index')->name('guiadespint');
Route::get('guiadespintpage', 'GuiaDespIntController@guiadespintpage')->name('guiadespintpage');
Route::get('guiadespint/crear', 'GuiaDespIntController@crear')->name('crear_guiadespint');
Route::post('guiadespint', 'GuiaDespIntController@guardar')->name('guardar_guiadespint');
Route::get('guiadespint/{id}/editar', 'GuiaDespIntController@editar')->name('editar_guiadespint');
Route::put('guiadespint/{id}', 'GuiaDespIntController@actualizar')->name('actualizar_guiadespint');
Route::delete('guiadespint/{id}', 'GuiaDespIntController@eliminar')->name('eliminar_guiadespint');
Route::get('guiadespint/{id}/{stareport}/exportPdf', 'GuiaDespIntController@exportPdf')->name('exportPdf_guiadespint');


/*RUTAS Clientes Internos*/
Route::get('clienteinterno', 'ClienteInternoController@index')->name('clienteinterno');
Route::get('clienteinternopage', 'ClienteInternoController@clienteinternopage')->name('clienteinternopage');
Route::get('clienteinterno/crear', 'ClienteInternoController@crear')->name('crear_clienteinterno');
Route::post('clienteinterno', 'ClienteInternoController@guardar')->name('guardar_clienteinterno');
Route::get('clienteinterno/{id}/editar', 'ClienteInternoController@editar')->name('editar_clienteinterno');
Route::put('clienteinterno/{id}', 'ClienteInternoController@actualizar')->name('actualizar_clienteinterno');
Route::delete('clienteinterno/{id}', 'ClienteInternoController@eliminar')->name('eliminar_clienteinterno');
Route::post('clienteinterno/buscarCli', 'ClienteInternoController@buscarCli')->name('buscarCli');

/*RUTAS MATERIA PRIMA*/
Route::get('materiaprima', 'MateriaPrimaController@index')->name('materiaprima');
Route::get('materiaprimapage', 'MateriaPrimaController@materiaprimapage')->name('materiaprimapage');
Route::get('materiaprima/crear', 'MateriaPrimaController@crear')->name('crear_materiaprima');
Route::post('materiaprima', 'MateriaPrimaController@guardar')->name('guardar_materiaprima');
Route::get('materiaprima/{id}/editar', 'MateriaPrimaController@editar')->name('editar_materiaprima');
Route::put('materiaprima/{id}', 'MateriaPrimaController@actualizar')->name('actualizar_materiaprima');
Route::delete('materiaprima/{id}', 'MateriaPrimaController@eliminar')->name('eliminar_materiaprima');


/*RUTAS NOTAS DE VENTA EN TRANSITO*/
Route::get('notaventatrans', 'NotaVentaTransController@index')->name('notaventatrans');
Route::get('notaventatranspage', 'NotaVentaTransController@notaventatranspage')->name('NotaVentaTranspage');


/*RUTAS Rechazo ORDEN DE DEPACHO*/
Route::get('despachoordrec', 'DespachoOrdRecController@index')->name('despachoordrec');
Route::get('despachoordrec/indexapr', 'DespachoOrdRecController@indexapr')->name('indexapr_despachoordrec');
Route::get('despachoordrecpage', 'DespachoOrdRecController@despachoordrecpage')->name('despachoordrecpage');
/* Ruta duplicada: la misma URI se registra mas abajo apuntando a
   DespachoOrdRecAprController@despachoordrecpageapr, que es la que gana (Laravel
   registra una sola ruta por URI+metodo, la ultima sobrescribe a la anterior).
   Se comenta para dejar explicito cual es la ruta vigente.
Route::get('despachoordrecpageapr', 'DespachoOrdRecController@despachoordrecpageapr')->name('despachoordrecpageapr');
*/
Route::get('despachoordrec/crear', 'DespachoOrdRecController@crear')->name('crear_despachoordrec');
Route::post('despachoordrec', 'DespachoOrdRecController@guardar')->name('guardar_despachoordrec');
Route::get('despachoordrec/{id}/editar', 'DespachoOrdRecController@editar')->name('editar_despachoordrec');
Route::put('despachoordrec/{id}', 'DespachoOrdRecController@actualizar')->name('actualizar_despachoordrec');
Route::delete('despachoordrec/{id}', 'DespachoOrdRecController@eliminar')->name('eliminar_despachoordrec');
//Route::get('despachoordrec/consultadespordfact', 'DespachoOrdRecController@consultadespordfact')->name('consultadespordfact_despachoordrec');
Route::get('despachoordrec/reporte', 'DespachoOrdRecController@reporte')->name('reporte_despachoordrec');
Route::get('despachoordrec/crearrec/{id}', 'DespachoOrdRecController@crearrec')->name('crearrec_despachoordrec');
Route::post('despachoordrec/{id}/anular', 'DespachoOrdRecController@anular')->name('anular_despachoordrec');
Route::get('despachoordrec/{id}/{stareport}/exportPdf', 'DespachoOrdRecController@exportPdf')->name('exportPdf_despachoordrec');
Route::post('despachoordrec/valNCCerrada', 'DespachoOrdRecController@valNCCerrada')->name('valNCCerrada_despachoordrec');
Route::post('despachoordrec/enviaraprorecod', 'DespachoOrdRecController@enviaraprorecod')->name('enviaraprorecod_despachoordrec');
Route::post('despachoordrec/aprorecod', 'DespachoOrdRecController@aprorecod')->name('aprorecod_despachoordrec');
Route::get('consultadespordfact', 'DespachoOrdRecController@consultadespordfact')->name('consultadespordfact');

/*RUTAS Aprobar Rechazo Orden Despacho*/
Route::get('despachoordrecapr', 'DespachoOrdRecAprController@index')->name('despachoordrecapr');
Route::get('despachoordrecpageapr', 'DespachoOrdRecAprController@despachoordrecpageapr')->name('despachoordrecpageapr');


/*RUTAS Motivo Rechazo Orden Despacho*/
Route::get('despachoordrecmotivo', 'DespachoOrdRecMotivoController@index')->name('despachoordrecmotivo');
Route::get('despachoordrecmotivopage', 'DespachoOrdRecMotivoController@despachoordrecmotivopage')->name('despachoordrecmotivopage');
Route::get('despachoordrecmotivo/crear', 'DespachoOrdRecMotivoController@crear')->name('crear_despachoordrecmotivo');
Route::post('despachoordrecmotivo', 'DespachoOrdRecMotivoController@guardar')->name('guardar_despachoordrecmotivo');
Route::get('despachoordrecmotivo/{id}/editar', 'DespachoOrdRecMotivoController@editar')->name('editar_despachoordrecmotivo');
Route::put('despachoordrecmotivo/{id}', 'DespachoOrdRecMotivoController@actualizar')->name('actualizar_despachoordrecmotivo');
Route::delete('despachoordrecmotivo/{id}', 'DespachoOrdRecMotivoController@eliminar')->name('eliminar_despachoordrecmotivo');

/*RUTAS REPORTE RECHAZO ORDEN DESPACHO*/
Route::get('reportorddesprec', 'ReportOrdDespRecController@index')->name('reportorddesprec');
Route::get('reportorddesprec/reporte', 'ReportOrdDespRecController@reporte')->name('reportorddesprec_reporte');
Route::get('reportorddesprec/exportPdf', 'ReportOrdDespRecController@exportPdf')->name('reportorddesprec_exportPdf');
Route::get('reportorddesprec/totalizarRep', 'ReportOrdDespRecController@totalizarRep')->name('reportorddesprec_totalizarRep');

/*RUTAS REPORTE MOVIMIENTO SOLICITUD DESPACHO*/
Route::get('reportmovsoldesp', 'ReportMovSolDespController@index')->name('reportmovsoldesp');
Route::post('reportmovsoldesp/reporte', 'ReportMovSolDespController@reporte')->name('reportmovsoldesp_reporte');
Route::get('reportmovsoldesp/exportPdf', 'ReportMovSolDespController@exportPdf')->name('reportmovsoldesp_exportPdf');

/*RUTAS INVBODEGA*/
Route::get('invbodega', 'InvBodegaController@index')->name('invbodega');
Route::get('invbodegapage', 'InvBodegaController@invbodegapage')->name('invbodegapage');
Route::get('invbodega/crear', 'InvBodegaController@crear')->name('crear_invbodega');
Route::post('invbodega', 'InvBodegaController@guardar')->name('guardar_invbodega');
Route::get('invbodega/{id}/editar', 'InvBodegaController@editar')->name('editar_invbodega');
Route::put('invbodega/{id}', 'InvBodegaController@actualizar')->name('actualizar_invbodega');
Route::delete('invbodega/{id}', 'InvBodegaController@eliminar')->name('eliminar_invbodega');
Route::post('invbodega/obtbodegasxsucursal', 'InvBodegaController@obtbodegasxsucursal')->name('obtbodegasxsucursal');
Route::post('invbodega/buscarTipoBodegaOrdDesp', 'InvBodegaController@buscarTipoBodegaOrdDesp')->name('buscarTipoBodegaOrdDesp');


/*RUTAS INVENTARIO TIPO MOVIMIENTO*/
Route::get('invmovtipo', 'InvMovTipoController@index')->name('invmovtipo');
Route::get('invmovtipopage', 'InvMovTipoController@invmovtipopage')->name('invmovtipopage');
Route::get('invmovtipo/crear', 'InvMovTipoController@crear')->name('crear_invmovtipo');
Route::post('invmovtipo', 'InvMovTipoController@guardar')->name('guardar_invmovtipo');
Route::get('invmovtipo/{id}/editar', 'InvMovTipoController@editar')->name('editar_invmovtipo');
Route::put('invmovtipo/{id}', 'InvMovTipoController@actualizar')->name('actualizar_invmovtipo');
Route::delete('invmovtipo/{id}', 'InvMovTipoController@eliminar')->name('eliminar_invmovtipo');

/*RUTAS Entradas y Salidas de Inventario*/
Route::get('inventsal', 'InvEntSalController@index')->name('inventsal');
Route::get('inventsalpage', 'InvEntSalController@inventsalpage')->name('inventsalpage');
Route::get('inventsal/crear', 'InvEntSalController@crear')->name('crear_inventsal');
Route::post('inventsal', 'InvEntSalController@guardar')->name('guardar_inventsal');
Route::get('inventsal/{id}/editar', 'InvEntSalController@editar')->name('editar_inventsal');
Route::put('inventsal/{id}', 'InvEntSalController@actualizar')->name('actualizar_inventsal');
Route::delete('inventsal/{id}', 'InvEntSalController@eliminar')->name('eliminar_inventsal');
Route::post('inventsal/enviaraprobarinventsal/{id}', 'InvEntSalController@enviaraprobarinventsal')->name('enviaraprobarinventsal_inventsal');
Route::post('inventsal/aprobinventsal/{id}', 'InvEntSalController@aprobinventsal')->name('aprobinventsal_inventsal');
Route::get('inventsal/exportPdf', 'InvEntSalController@exportPdf')->name('exportPdf_inventsal');
Route::get('inventsal/producto/productobuscarpage', 'ProductoController@productobuscarpage')->name('productobuscarpage_producto_inventsal');
Route::get('inventsal/{id}/producto/productobuscarpage', 'ProductoController@productobuscarpageid')->name('productobuscarpageid_producto_inventsal');
Route::get('inventsal/{id}/productobuscarpage', 'InvEntSalController@productobuscarpage')->name('productobuscarpage_inventsal');


/*RUTAS InvBodegaProductoController*/
Route::post('invbodegaproducto/consexistencia', 'InvBodegaProductoController@consexistencia')->name('consexistencia_invbodegaproducto');

/*RUTAS INVCONTROL*/
Route::get('invcontrol', 'InvControlController@index')->name('invcontrol');
Route::get('invcontrolpage', 'InvControlController@invcontrolpage')->name('invcontrolpage');
Route::post('invcontrol/procesarcierreini', 'InvControlController@procesarcierreini')->name('procesarcierreini_invcontrol');
Route::post('invcontrol/actualizarstock', 'InvControlController@actualizarstock')->name('actualizarstock_invcontrol');

/*RUTAS REPORTE MOVIMIENTO DE INVENTARIO*/
Route::get('reportinvmov', 'ReportInvMovController@index')->name('reportinvmov');
Route::get('reportinvmov/reporte', 'ReportInvMovController@reporte')->name('reportinvmov_reporte');
Route::get('reportinvmov/exportPdf', 'ReportInvMovController@exportPdf')->name('reportinvmov_exportPdf');
Route::get('reportinvmov/totalizarRep', 'ReportInvMovController@totalizarRep')->name('reportinvmov_totalizarRep');

/*RUTAS INV STOCK*/
Route::get('reportinvstock', 'ReportInvStockController@index')->name('reportinvstock');
Route::get('reportinvstockpage', 'ReportInvStockController@reportinvstockpage')->name('reportinvstockpage');
Route::get('reportinvstock/reporte', 'ReportInvStockController@reporte')->name('reportinvstock_reporte');
Route::get('reportinvstock/exportPdf', 'ReportInvStockController@exportPdf')->name('reportinvstock_exportPdf');
Route::get('reportinvstock/totalizarindex', 'ReportInvStockController@totalizarindex')->name('reportinvstock_totalizarindex');


/*RUTAS Movimiento Inventario INVMOV*/
Route::get('invmov', 'InvMovController@index')->name('invmov');
Route::get('invmovpage', 'InvMovController@invmovpage')->name('invmovpage');
Route::get('invmov/exportPdf', 'InvMovController@exportPdf')->name('exportPdf_invmov');


/*RUTAS Entradas y Salidas de Inventario Aprobar y pasar al inventario InvMov*/
Route::get('inventsalaprobar', 'InvEntSalAprobarController@index')->name('inventsalaprobar');
Route::get('inventsalaprobarpage', 'InvEntSalAprobarController@inventsalaprobarpage')->name('inventsalaprobarpage');
Route::post('inventsalaprobar', 'InvEntSalAprobarController@guardar')->name('guardar_inventsalaprobar');
Route::post('inventsalaprobar/aprobar/{id}', 'InvEntSalAprobarController@aprobar')->name('inventsalaprobar_aprobar');

/*RUTAS Restriccion Usuarios Aprobadores por Modulo*/
Route::get('usuaprobmodulo', 'UsuAprobModuloController@index')->name('usuaprobmodulo');
Route::get('usuaprobmodulopage', 'UsuAprobModuloController@usuaprobmodulopage')->name('usuaprobmodulopage');
Route::get('usuaprobmodulo/crear', 'UsuAprobModuloController@crear')->name('crear_usuaprobmodulo');
Route::post('usuaprobmodulo', 'UsuAprobModuloController@guardar')->name('guardar_usuaprobmodulo');
Route::get('usuaprobmodulo/{id}/editar', 'UsuAprobModuloController@editar')->name('editar_usuaprobmodulo');
Route::put('usuaprobmodulo/{id}', 'UsuAprobModuloController@actualizar')->name('actualizar_usuaprobmodulo');
Route::delete('usuaprobmodulo/{id}', 'UsuAprobModuloController@eliminar')->name('eliminar_usuaprobmodulo');

/*RUTAS Generales*/
Route::post('generales_valpermiso', 'GeneralesController@generales_valpermiso')->name('generales_valpermiso');

/*RUTAS INV STOCK VENDEDORES*/
Route::get('reportinvstockvend', 'ReportInvStockVendController@index')->name('reportinvstockvend');
Route::get('reportinvstockvendpage', 'ReportInvStockVendController@reportinvstockvendpage')->name('reportinvstockvendpage');
Route::get('reportinvstockvend/reporte', 'ReportInvStockVendController@reporte')->name('reportinvstockvend_reporte');
Route::get('reportinvstockvend/exportPdf', 'ReportInvStockVendController@exportPdf')->name('reportinvstockvend_exportPdf');


/*RUTAS INVMOVMODULO*/
Route::get('invmovmodulo', 'InvMovModuloController@index')->name('invmovmodulo');
Route::get('invmovmodulopage', 'InvMovModuloController@invmovmodulopage')->name('invmovmodulopage');
Route::get('invmovmodulo/crear', 'InvMovModuloController@crear')->name('crear_invmovmodulo');
Route::post('invmovmodulo', 'InvMovModuloController@guardar')->name('guardar_invmovmodulo');
Route::get('invmovmodulo/{id}/editar', 'InvMovModuloController@editar')->name('editar_invmovmodulo');
Route::put('invmovmodulo/{id}', 'InvMovModuloController@actualizar')->name('actualizar_invmovmodulo');
Route::delete('invmovmodulo/{id}', 'InvMovModuloController@eliminar')->name('eliminar_invmovmodulo');
/*RUTAS APROBAR ACUERDO TECNICO COTIZACION */
Route::get('cotizacionaprobaracutec', 'CotizacionAprobarAcuTecController@index')->name('cotizacionaprobaracutec');
Route::get('cotizacionaprobaracutecpage', 'CotizacionAprobarAcuTecController@cotizacionaprobaracutecpage')->name('cotizacionaprobaracutecpage');
Route::get('cotizacionaprobaracutec/{id}/editar', 'CotizacionAprobarAcuTecController@editar')->name('editar_cotizacionaprobaracutec');
Route::get('cotizacionaprobaracutec/{id}/productobuscarpage', 'CotizacionAprobarAcuTecController@productobuscarpageid')->name('productobuscarpageid');
Route::get('cotizacionaprobaracutec/{id}/clientebuscarpage', 'CotizacionAprobarAcuTecController@clientebuscarpageid')->name('clientebuscarpageid');

/*RUTAS GUIA DESPACHO*/
Route::get('guiadesp', 'GuiaDespController@index')->name('guiadesp');
Route::get('guiadesppage', 'GuiaDespController@guiadesppage')->name('guiadesppage');
Route::get('guiadesp/totalizarindex', 'GuiaDespController@totalizarindex')->name('guiadesp_totalizarindex');
Route::get('guiadesp/{id}/crear', 'GuiaDespController@crear')->name('crear_guiadesp');
Route::post('guiadesp', 'GuiaDespController@guardar')->name('guardar_guiadesp');
Route::get('guiadesp/{id}/editar', 'GuiaDespController@editar')->name('editar_guiadesp');
Route::put('guiadesp/{id}', 'GuiaDespController@actualizar')->name('actualizar_guiadesp');
Route::delete('guiadesp/{id}', 'GuiaDespController@eliminar')->name('eliminar_guiadesp');
Route::get('guiadesp/listarorddesp', 'GuiaDespController@listarorddesp')->name('guiadesp_listarorddesp');
Route::get('guiadesp/listarorddesppage', 'GuiaDespController@listarorddesppage')->name('guiadesp_listarorddesppage');
Route::get('guiadesp/totalizarindex', 'GuiaDespController@totalizarindex')->name('guiadesp_listarorddesp_totalizarindex');
Route::post('guiadesp/guardarguiadesp', 'GuiaDespController@guardarguiadesp')->name('guiadesp_guardarguiadesp');
Route::get('guiadesp/productobuscarpage', 'GuiaDespController@productobuscarpage')->name('guiadesp_productobuscarpage');
Route::get('guiadesp/clientebuscarpage', 'GuiaDespController@clientebuscarpage')->name('guiadesp_clientebuscarpage');
Route::get('guiadesp/{id}/productobuscarpage', 'GuiaDespController@productobuscarpageid')->name('guiadesp_productobuscarpageid');
Route::get('guiadesp/{id}/clientebuscarpage', 'GuiaDespController@clientebuscarpageid')->name('guiadesp_clientebuscarpageid');
Route::post('guiadesp/dteguiadesp', 'GuiaDespController@dteguiadesp')->name('guiadesp_dteguiadesp');
Route::get('guiadesp/{id}/{stareport}/exportPdf', 'GuiaDespController@exportPdf')->name('exportPdf_guiadesp');
Route::post('guiadesp/validarupdated', 'GuiaDespController@validarupdated')->name('validarupdated');
Route::post('guiadesp/consultarguiadesp', 'GuiaDespController@consultarGuiaDesp')->name('consultarGuiaDesp_guiadesp');

/*RUTAS LISTAR ORDEN DESPACHO*/
Route::get('listarorddesp', 'ListarorddespController@index')->name('listarorddesp');
Route::get('listarorddesppage', 'ListarorddespController@listarorddesppage')->name('listarorddesppage');
Route::get('listarorddesp/totalizarindex', 'ListarorddespController@totalizarindex')->name('listarorddesp_totalizarindex');
Route::post('listarorddesp/guardarguiadesp', 'ListarorddespController@guardarguiadesp')->name('guardarguiadesp_listarorddesp');


/*RUTAS INV STOCK BODEGA DE PRODUCTO TERMINADO MAS PIKING*/
Route::get('reportinvstockbp', 'ReportInvStockBPController@index')->name('reportinvstockbp');
Route::get('reportinvstockbppage', 'ReportInvStockBPController@reportinvstockbppage')->name('reportinvstockbppage');
Route::get('reportinvstockbp/reporte', 'ReportInvStockBPController@reporte')->name('reportinvstockbp_reporte');
Route::get('reportinvstockbp/exportPdf', 'ReportInvStockBPController@exportPdf')->name('reportinvstockbp_exportPdf');
Route::get('reportinvstockbp/totalizarindex', 'ReportInvStockBPController@totalizarindex')->name('reportinvstockbp_totalizarindex');

/*RUTAS Reporte Solicitudes de despacho pendientes*/
Route::get('reportsoldesppendiente', 'ReportSolDespPendienteController@index')->name('reportsoldesppendiente');
Route::post('reportsoldesppendiente/reporte', 'ReportSolDespPendienteController@reporte')->name('reporte_reportsoldesppendiente');

/*RUTAS PesajeCarro*/
Route::get('pesajecarro', 'PesajeCarroController@index')->name('pesajecarro');
Route::get('pesajecarropage', 'PesajeCarroController@pesajecarropage')->name('pesajecarropage');
Route::get('pesajecarro/crear', 'PesajeCarroController@crear')->name('crear_pesajecarro');
Route::post('pesajecarro', 'PesajeCarroController@guardar')->name('guardar_pesajecarro');
Route::get('pesajecarro/{id}/editar', 'PesajeCarroController@editar')->name('editar_pesajecarro');
Route::put('pesajecarro/{id}', 'PesajeCarroController@actualizar')->name('actualizar_pesajecarro');
Route::delete('pesajecarro/{id}', 'PesajeCarroController@eliminar')->name('eliminar_pesajecarro');
Route::post('pesajecarro/listar', 'PesajeCarroController@listar')->name('listar');

/*RUTAS Turno*/
Route::get('turno', 'TurnoController@index')->name('turno');
Route::get('turnopage', 'TurnoController@turnopage')->name('turnopage');
Route::get('turno/crear', 'TurnoController@crear')->name('crear_turno');
Route::post('turno', 'TurnoController@guardar')->name('guardar_turno');
Route::get('turno/{id}/editar', 'TurnoController@editar')->name('editar_turno');
Route::put('turno/{id}', 'TurnoController@actualizar')->name('actualizar_turno');
Route::delete('turno/{id}', 'TurnoController@eliminar')->name('eliminar_turno');

/*RUTAS Pesaje*/
Route::get('pesaje', 'PesajeController@index')->name('pesaje');
Route::get('pesajepage', 'PesajeController@pesajepage')->name('pesajepage');
Route::get('pesaje/crear', 'PesajeController@crear')->name('crear_pesaje');
Route::post('pesaje', 'PesajeController@guardar')->name('guardar_pesaje');
Route::get('pesaje/{id}/editar', 'PesajeController@editar')->name('editar_pesaje');
Route::put('pesaje/{id}', 'PesajeController@actualizar')->name('actualizar_pesaje');
Route::delete('pesaje/{id}', 'PesajeController@eliminar')->name('eliminar_pesaje');
Route::post('pesaje/enviaraprobarpesaje/{id}', 'PesajeController@enviaraprobarpesaje')->name('enviaraprobarpesaje_pesaje');
Route::post('pesaje/aprobpesaje/{id}', 'PesajeController@aprobpesaje')->name('aprobpesaje_pesaje');
Route::get('pesaje/exportPdf', 'PesajeController@exportPdf')->name('exportPdf_pesaje');
Route::get('pesaje/{id}/productobuscarpage', 'ProductoController@productobuscarpage')->name('productobuscarpageid_pesaje');

/*RUTAS Pesaje Aprobar y pasar al inventario InvMov*/
Route::get('pesajeaprobar', 'PesajeAprobarController@index')->name('pesajeaprobar');
Route::get('pesajeaprobarpage', 'PesajeAprobarController@pesajeaprobarpage')->name('pesajeaprobarpage');

Route::get('picking', 'PickingController@index')->name('picking');
Route::get('pickingpage', 'PickingController@pickingpage')->name('pickingpage');
Route::post('picking/actualizar', 'PickingController@actualizar')->name('actualizar_picking');
Route::get('picking/crearord/{id}', 'PickingController@crearord')->name('crearord_picking');
Route::post('picking/reportesoldesp', 'PickingController@reportesoldesp')->name('reportesoldesp_picking');
Route::post('picking', 'PickingController@guardar')->name('guardar_picking');
Route::post('picking/enviardespord', 'PickingController@enviardespord')->name('enviardespord_picking');
Route::post('picking/validareditarpicking', 'PickingController@validareditarpicking')->name('validareditarpicking_picking');

/*RUTAS Turno*/
Route::get('areaproduccionsuclinea', 'AreaProduccionSucLineaController@index')->name('areaproduccionsuclinea');
Route::get('areaproduccionsuclineapage', 'AreaProduccionSucLineaController@areaproduccionsuclineapage')->name('areaproduccionsuclineapage');
Route::get('areaproduccionsuclinea/crear', 'AreaProduccionSucLineaController@crear')->name('crear_areaproduccionsuclinea');
Route::post('areaproduccionsuclinea', 'AreaProduccionSucLineaController@guardar')->name('guardar_areaproduccionsuclinea');
Route::get('areaproduccionsuclinea/{id}/editar', 'AreaProduccionSucLineaController@editar')->name('editar_areaproduccionsuclinea');
Route::put('areaproduccionsuclinea/{id}', 'AreaProduccionSucLineaController@actualizar')->name('actualizar_areaproduccionsuclinea');
Route::delete('areaproduccionsuclinea/{id}', 'AreaProduccionSucLineaController@eliminar')->name('eliminar_areaproduccionsuclinea');
Route::post('areaproduccionsuclinea/listarlineasProduccionSuc', 'AreaProduccionSucLineaController@listarlineasProduccionSuc')->name('listarlineasProduccionSuc_areaproduccionsuclinea');

/*RUTAS INV MOVER EL STOCK DE BODEGA PESAJE A BODEGA PRODUCTO TERMINADO*/
Route::get('invbodpesajeabodprodterm', 'InvBodPesajeaBodProdTermController@index')->name('invbodpesajeabodprodterm');
Route::get('invbodpesajeabodprodtermpage', 'InvBodPesajeaBodProdTermController@invbodpesajeabodprodtermpage')->name('invbodpesajeabodprodtermpage');
Route::get('invbodpesajeabodprodterm/reporte', 'InvBodPesajeaBodProdTermController@reporte')->name('invbodpesajeabodprodterm_reporte');
Route::get('invbodpesajeabodprodterm/exportPdf', 'InvBodPesajeaBodProdTermController@exportPdf')->name('invbodpesajeabodprodterm_exportPdf');
Route::get('invbodpesajeabodprodterm/totalizarindex', 'InvBodPesajeaBodProdTermController@totalizarindex')->name('invbodpesajeabodprodterm_totalizarindex');
Route::post('invbodpesajeabodprodterm', 'InvBodPesajeaBodProdTermController@guardar')->name('guardar_invbodpesajeabodprodterm');

/*RUTAS REPORTE SOLICITUD DESPACHO PENDIENTE DESPACHO*/
Route::get('reportdespachosolpendiente', 'ReportDespachoSolPendienteController@index')->name('reportdespachosolpendiente');
/*RUTAS ASIGNAR PRODUCTO A CLIENTE*/
Route::get('clienteproducto', 'ClienteProductoController@index')->name('clienteproducto');
Route::get('clienteproductopage', 'ClienteProductoController@clienteproductopage')->name('clienteproductopage');
Route::get('clienteproducto/{id}/editar', 'ClienteProductoController@editar')->name('editar_clienteproducto');
Route::put('clienteproducto/{id}', 'ClienteProductoController@actualizar')->name('actualizar_clienteproducto');
Route::get('clienteproducto/{id}/productobuscarpage', 'ProductoController@productobuscarpage')->name('productobuscarpage');


/*RUTAS CENTRO ECONOMICO*/
Route::get('centroeconomico', 'CentroEconomicoController@index')->name('centroeconomico');
Route::get('centroeconomicopage', 'CentroEconomicoController@centroeconomicopage')->name('centroeconomicopage');
Route::get('centroeconomico/crear', 'CentroEconomicoController@crear')->name('crear_centroeconomico');
Route::post('centroeconomico', 'CentroEconomicoController@guardar')->name('guardar_centroeconomico');
Route::get('centroeconomico/{id}/editar', 'CentroEconomicoController@editar')->name('editar_centroeconomico');
Route::put('centroeconomico/{id}', 'CentroEconomicoController@actualizar')->name('actualizar_centroeconomico');
Route::delete('centroeconomico/{id}', 'CentroEconomicoController@eliminar')->name('eliminar_centroeconomico');

/*RUTAS FOLIO CONTROL*/
Route::get('foliocontrol', 'FoliocontrolController@index')->name('foliocontrol');
Route::get('foliocontrolpage', 'FoliocontrolController@foliocontrolpage')->name('foliocontrolpage');
Route::get('foliocontrol/crear', 'FoliocontrolController@crear')->name('crear_foliocontrol');
Route::post('foliocontrol', 'FoliocontrolController@guardar')->name('guardar_foliocontrol');
Route::get('foliocontrol/{id}/editar', 'FoliocontrolController@editar')->name('editar_foliocontrol');
Route::put('foliocontrol/{id}', 'FoliocontrolController@actualizar')->name('actualizar_foliocontrol');
Route::delete('foliocontrol/{id}', 'FoliocontrolController@eliminar')->name('eliminar_foliocontrol');

/*RUTAS REPORTE GUIA DESPACHO*/
Route::get('reportguiadesp', 'ReportGuiaDespController@index')->name('reportguiadesp');
Route::get('reportguiadesp/reportguiadesppage', 'ReportGuiaDespController@reportguiadesppage')->name('reportguiadesppage');
Route::get('reportguiadesp/reporte', 'ReportGuiaDespController@reporte')->name('reportguiadesp_reporte');
Route::get('reportguiadesp/exportPdf', 'ReportGuiaDespController@exportPdf')->name('reportguiadesp_exportPdf');
Route::get('reportguiadesp/totalizarindex', 'ReportGuiaDespController@totalizarindex')->name('reportguiadesp_totalizarindex');

/*RUTAS PRUEBA SOAP*/
Route::get('soap', 'SoapController@index')->name('soap');
Route::get('soap/Reimprimir_DoctoDTE', 'SoapController@Reimprimir_DoctoDTE')->name('Reimprimir_DoctoDTE_soap');

Route::get('guiadespanul', 'GuiaDespAnulController@index')->name('guiadespanul');
Route::get('guiadespanulpage', 'GuiaDespAnulController@guiadespanulpage')->name('guiadespanulpage');
Route::get('guiadespanul/totalizarindex', 'GuiaDespAnulController@totalizarindex')->name('guiadespanul_totalizarindex');
Route::get('guiadespanul/{id}/crear', 'GuiaDespAnulController@crear')->name('crear_guiadespanul');
Route::post('guiadespanul', 'GuiaDespAnulController@guardar')->name('guardar_guiadespanul');
Route::get('guiadespanul/{id}/editar', 'GuiaDespAnulController@editar')->name('editar_guiadespanul');
Route::put('guiadespanul/{id}', 'GuiaDespAnulController@actualizar')->name('actualizar_guiadespanul');
Route::delete('guiadespanul/{id}', 'GuiaDespAnulController@eliminar')->name('eliminar_guiadespanul');
Route::post('guiadespanul/store', 'GuiaDespAnulController@store')->name('store_guiadespanul');


/*RUTAS FACTURA*/
Route::get('factura', 'FacturaController@index')->name('factura');
Route::get('facturapage', 'FacturaController@facturapage')->name('facturapage');
Route::get('factura/totalizarindex', 'FacturaController@totalizarindex')->name('factura_totalizarindex');
Route::get('factura/crear', 'FacturaController@crear')->name('crear_factura');
Route::post('factura', 'FacturaController@guardar')->name('guardar_factura');
Route::get('factura/{id}/editar', 'FacturaController@editar')->name('editar_factura');
Route::put('factura/{id}', 'FacturaController@actualizar')->name('actualizar_factura');
Route::delete('factura/{id}', 'FacturaController@eliminar')->name('eliminar_factura');
Route::get('factura/listarguiadesp', 'FacturaController@listarguiadesp')->name('factura_listarguiadesp');
Route::get('factura/listarguiadesppage', 'FacturaController@listarguiadesppage')->name('factura_listarguiadesppage');
Route::post('factura/guardarfactura', 'FacturaController@guardarfactura')->name('factura_guardarfactura');
Route::get('factura/productobuscarpage', 'FacturaController@productobuscarpage')->name('factura_productobuscarpage');
Route::get('factura/clientebuscarpage', 'FacturaController@clientebuscarpage')->name('factura_clientebuscarpage');
Route::get('factura/{id}/productobuscarpage', 'FacturaController@productobuscarpageid')->name('factura_productobuscarpageid');
Route::get('factura/{id}/clientebuscarpage', 'FacturaController@clientebuscarpageid')->name('factura_clientebuscarpageid');
Route::post('factura/dtefactura', 'FacturaController@dtefactura')->name('factura_dtefactura');
Route::get('factura/{id}/{stareport}/exportPdf', 'FacturaController@exportPdf')->name('exportPdf_factura');
Route::post('factura/validarupdated', 'FacturaController@validarupdated')->name('validarupdated');


/*RUTAS DTE GUIA DESPACHO*/
Route::get('dteguiadesp', 'DteGuiaDespController@index')->name('dteguiadesp');
Route::get('dteguiadesppage', 'DteGuiaDespController@dteguiadesppage')->name('dteguiadesppage');
Route::get('dteguiadesp/totalizarindex', 'DteGuiaDespController@totalizarindex')->name('dteguiadesp_totalizarindex');
//Route::get('dteguiadesp/{id}/crear', 'DteGuiaDespController@crear')->name('crear_dteguiadesp');
Route::get('dteguiadesp/{id}/{updated_at}/crear', 'DteGuiaDespController@crear')->name('crear_dteguiadesp');
Route::post('dteguiadesp', 'DteGuiaDespController@guardar')->name('guardar_dteguiadesp');
Route::post('dteguiadesp/diagnosticar', 'DteGuiaDespController@diagnosticar')->name('diagnosticar_dteguiadesp');
Route::get('dteguiadesp/{id}/editar', 'DteGuiaDespController@editar')->name('editar_dteguiadesp');
Route::put('dteguiadesp/{id}', 'DteGuiaDespController@actualizar')->name('actualizar_dteguiadesp');
Route::delete('dteguiadesp/{id}', 'DteGuiaDespController@eliminar')->name('eliminar_dteguiadesp');
Route::get('dteguiadesp/listarorddesp', 'DteGuiaDespController@listarorddesp')->name('dteguiadesp_listarorddesp');
Route::get('dteguiadesp/listarorddesppage', 'DteGuiaDespController@listarorddesppage')->name('dteguiadesp_listarorddesppage');
//Route::get('dteguiadesp/totalizarindex', 'DteGuiaDespController@totalizarindex')->name('dteguiadesp_listarorddesp_totalizarindex');
Route::post('dteguiadesp/guardardteguiadesp', 'DteGuiaDespController@guardardteguiadesp')->name('dteguiadesp_guardardteguiadesp');
Route::get('dteguiadesp/productobuscarpage', 'DteGuiaDespController@productobuscarpage')->name('dteguiadesp_productobuscarpage');
Route::get('dteguiadesp/clientebuscarpage', 'DteGuiaDespController@clientebuscarpage')->name('dteguiadesp_clientebuscarpage');
Route::get('dteguiadesp/{id}/productobuscarpage', 'DteGuiaDespController@productobuscarpageid')->name('dteguiadesp_productobuscarpageid');
Route::get('dteguiadesp/{id}/clientebuscarpage', 'DteGuiaDespController@clientebuscarpageid')->name('dteguiadesp_clientebuscarpageid');
Route::post('dteguiadesp/dtedteguiadesp', 'DteGuiaDespController@dtedteguiadesp')->name('dteguiadesp_dtedteguiadesp');
Route::get('dteguiadesp/{id}/{stareport}/exportPdf', 'DteGuiaDespController@exportPdf')->name('exportPdf_dteguiadesp');
Route::post('dteguiadesp/validarupdated', 'DteGuiaDespController@validarupdated')->name('validarupdated');
Route::post('dteguiadesp/consultardteguiadesp', 'DteGuiaDespController@consultarDteGuiaDesp')->name('consultarDteGuiaDesp_dteguiadesp');
Route::post('dteguiadesp/guiadespanul', 'DteGuiaDespController@guiadespanul')->name('guiadespanul_dteguiadesp');
Route::post('dteguiadesp/volverGenDTE', 'DteGuiaDespController@volverGenDTE')->name('volverGenDTE_dteguiadesp');
Route::post('dteguiadesp/procesar', 'DteGuiaDespController@procesar')->name('procesar_dteguiadesp');
Route::post('dteguiadesp/guiadespanulsininv', 'DteGuiaDespController@guiadespanulsininv')->name('guiadespanulsininv_dteguiadesp');

/*RUTAS REPORTE DTE GUIA DESPACHO*/
Route::get('reportdteguiadesp', 'ReportDTEGuiaDespController@index')->name('reportdteguiadesp');
Route::get('reportdteguiadesp/reportdteguiadesppage', 'ReportDTEGuiaDespController@reportdteguiadesppage')->name('reportdteguiadesppage');
Route::get('reportdteguiadesp/reporte', 'ReportDTEGuiaDespController@reporte')->name('reportdteguiadesp_reporte');
Route::get('reportdteguiadesp/exportPdf', 'ReportDTEGuiaDespController@exportPdf')->name('reportdteguiadesp_exportPdf');
Route::get('reportdteguiadesp/totalizarindex', 'ReportDTEGuiaDespController@totalizarindex')->name('reportdteguiadesp_totalizarindex');
Route::get('reportdteguiadesp/listardtedet', 'ReportDTEGuiaDespController@listardtedet')->name('reportdteguiadesp_listardtedet');


/*RUTAS FACTURA*/
Route::get('dtefactura', 'DteFacturaController@index')->name('dtefactura');
Route::get('dtefacturapage', 'DteFacturaController@dtefacturapage')->name('dtefacturapage');
Route::get('dtefactura/totalizarindex', 'DteFacturaController@totalizarindex')->name('dtefactura_totalizarindex');
Route::get('dtefactura/crear', 'DteFacturaController@crear')->name('crear_dtefactura');
Route::post('dtefactura', 'DteFacturaController@guardar')->name('guardar_dtefactura');
Route::post('dtefactura/diagnosticar', 'DteFacturaController@diagnosticar')->name('diagnosticar_dtefactura');
Route::get('dtefactura/{id}/editar', 'DteFacturaController@editar')->name('editar_dtefactura');
Route::put('dtefactura/{id}', 'DteFacturaController@actualizar')->name('actualizar_dtefactura');
Route::delete('dtefactura/{id}', 'DteFacturaController@eliminar')->name('eliminar_dtefactura');
Route::get('dtefactura/listarguiadesp', 'DteFacturaController@listarguiadesp')->name('dtefactura_listarguiadesp');
Route::get('dtefactura/listarguiadesppage', 'DteFacturaController@listarguiadesppage')->name('dtefactura_listarguiadesppage');
Route::post('dtefactura/procesar', 'DteFacturaController@procesar')->name('dtefactura_procesar');
Route::get('dtefactura/productobuscarpage', 'DteFacturaController@productobuscarpage')->name('dtefactura_productobuscarpage');
Route::get('dtefactura/clientebuscarpage', 'DteFacturaController@clientebuscarpage')->name('dtefactura_clientebuscarpage');
Route::get('dtefactura/{id}/productobuscarpage', 'DteFacturaController@productobuscarpageid')->name('dtefactura_productobuscarpageid');
Route::get('dtefactura/{id}/clientebuscarpage', 'DteFacturaController@clientebuscarpageid')->name('dtefactura_clientebuscarpageid');
Route::post('dtefactura/dtedtefactura', 'DteFacturaController@dtedtefactura')->name('dtefactura_dtedtefactura');
Route::get('dtefactura/{id}/{stareport}/exportPdf', 'DteFacturaController@exportPdf')->name('exportPdf_dtefactura');
Route::post('dtefactura/validarupdated', 'DteFacturaController@validarupdated')->name('validarupdated');
Route::post('dtefactura/listardtedet', 'DteFacturaController@listardtedet')->name('dtefactura_listardtedet');
Route::post('dtefactura/anular', 'DteFacturaController@anular')->name('dtefactura_anular');
Route::post('dtefactura/buscarfactura', 'DteFacturaController@buscarfactura')->name('dtefactura_buscarfactura');
Route::post('dtefactura/estadoDTE', 'DteFacturaController@estadoDTE')->name('dtefactura_estadoDTE');
Route::post('dtefactura/staverfacdesp', 'DteFacturaController@staverfacdesp')->name('dtefactura_staverfacdesp');
Route::post('dtefactura/devolverguiadesp', 'DteFacturaController@devolverguiadesp')->name('dtefactura_devolverguiadesp');
Route::post('dtefactura/descargar-xml', 'DteFacturaController@descargarXml')->name('dtefactura_descargarXml');
Route::post('dtefactura/volverSubirDteSisCob', 'DteFacturaController@volverSubirDteSisCob')->name('volverSubirDteSisCob_dtefactura');
Route::get('dtefactura/{id}/{cedible}/Pdfdin', 'DteFacturaController@Pdfdin')->name('Pdfdin_dtefactura');
Route::post('dtefactura/XMLDownLoad', 'DteFacturaController@XMLDownLoad')->name('XMLDownLoad_dtefactura');


/*RUTAS REPORTE DTE FACTURA*/
Route::get('reportdtefac', 'ReportDTEFacController@index')->name('reportdtefac');
Route::get('reportdtefac/reportdtefacpage', 'ReportDTEFacController@reportdtefacpage')->name('reportdtefacpage');
Route::get('reportdtefac/reporte', 'ReportDTEFacController@reporte')->name('reportdtefac_reporte');
Route::get('reportdtefac/exportPdf', 'ReportDTEFacController@exportPdf')->name('reportdtefac_exportPdf');
Route::get('reportdtefac/totalizarindex', 'ReportDTEFacController@totalizarindex')->name('reportdtefac_totalizarindex');
Route::get('reportdtefac/listardtedet', 'ReportDTEFacController@listardtedet')->name('reportdtefac_listardtedet');


/*RUTAS ACUERDO TECNICO*/
Route::post('acuerdotecnico/buscaratxcampos', 'AcuerdoTecnicoController@buscaratxcampos')->name('acuerdotecnico_buscaratxcampos');
Route::get('acuerdotecnico/exportPdf', 'AcuerdoTecnicoController@exportPdf')->name('acuerdotecnico_exportPdf');
Route::get('acuerdotecnico/obtenerCamposValidacion', 'AcuerdoTecnicoController@obtenerCamposValidacion')->name('acuerdotecnico_obtenerCamposValidacion');

/*RUTAS ACUERDO TECNICO TEMPORAL*/
Route::get('acuerdotecnicotemp/exportPdf', 'AcuerdoTecnicoTempController@exportPdf')->name('acuerdotecnicotemp_exportPdf');


/*RUTAS DTE GUIA DESPACHO ANULAR*/
Route::get('dteguiadespanular', 'DteGuiaDespAnularController@index')->name('dteguiadespanular');
Route::get('dteguiadespanularpage', 'DteGuiaDespAnularController@dteguiadespanularpage')->name('dteguiadespanularpage');
Route::get('dteguiadespanular/totalizarindex', 'DteGuiaDespAnularController@totalizarindex')->name('dteguiadespanular_totalizarindex');
//Route::get('dteguiadespanular/{id}/crear', 'DteGuiaDespAnularController@crear')->name('crear_dteguiadespanular');
Route::get('dteguiadespanular/listarguiadesp', 'DteGuiaDespAnularController@listarguiadesp')->name('dteguiadespanular_listarguiadesp');
Route::get('dteguiadespanular/listarguiadesppage', 'DteGuiaDespAnularController@listarguiadesppage')->name('dteguiadespanular_listarguiadesppage');
Route::post('dteguiadespanular/dteguiadespanular', 'DteGuiaDespAnularController@dteguiadespanular')->name('dteguiadespanular_dteguiadespanular');

/*RUTAS NOTA CREDITO FACTURA*/
Route::get('dtencfactura', 'DteNCFacturaController@index')->name('dtencfactura');
Route::get('dtencfacturapage', 'DteNCFacturaController@dtencfacturapage')->name('dtencfacturapage');
Route::get('dtencfactura/totalizarindex', 'DteNCFacturaController@totalizarindex')->name('dtencfactura_totalizarindex');
Route::get('dtencfactura/crear', 'DteNCFacturaController@crear')->name('crear_dtencfactura');
Route::post('dtencfactura', 'DteNCFacturaController@guardar')->name('guardar_dtencfactura');
Route::get('dtencfactura/{id}/editar', 'DteNCFacturaController@editar')->name('editar_dtencfactura');
Route::put('dtencfactura/{id}', 'DteNCFacturaController@actualizar')->name('actualizar_dtencfactura');
Route::delete('dtencfactura/{id}', 'DteNCFacturaController@eliminar')->name('eliminar_dtencfactura');
Route::get('dtencfactura/listarguiadesp', 'DteNCFacturaController@listarguiadesp')->name('dtencfactura_listarguiadesp');
Route::get('dtencfactura/listarguiadesppage', 'DteNCFacturaController@listarguiadesppage')->name('dtencfactura_listarguiadesppage');
Route::post('dtencfactura/procesar', 'DteNCFacturaController@procesar')->name('dtencfactura_procesar');
Route::post('dtencfactura/consdte_dtedet', 'DteNCFacturaController@consdte_dtedet')->name('dtencfactura_consdte_dtedet');
Route::post('dtencfactura/anular', 'DteNCFacturaController@anular')->name('dtencfactura_anular');

/*RUTAS NOTA DEBITO FACTURA*/
Route::get('dtendfactura', 'DteNDFacturaController@index')->name('dtendfactura');
Route::get('dtendfacturapage', 'DteNDFacturaController@dtendfacturapage')->name('dtendfacturapage');
Route::get('dtendfactura/totalizarindex', 'DteNDFacturaController@totalizarindex')->name('dtendfactura_totalizarindex');
Route::get('dtendfactura/crear', 'DteNDFacturaController@crear')->name('crear_dtendfactura');
Route::post('dtendfactura', 'DteNDFacturaController@guardar')->name('guardar_dtendfactura');
Route::get('dtendfactura/{id}/editar', 'DteNDFacturaController@editar')->name('editar_dtendfactura');
Route::put('dtendfactura/{id}', 'DteNDFacturaController@actualizar')->name('actualizar_dtendfactura');
Route::delete('dtendfactura/{id}', 'DteNDFacturaController@eliminar')->name('eliminar_dtendfactura');
Route::get('dtendfactura/listarguiadesp', 'DteNDFacturaController@listarguiadesp')->name('dtendfactura_listarguiadesp');
Route::get('dtendfactura/listarguiadesppage', 'DteNDFacturaController@listarguiadesppage')->name('dtendfactura_listarguiadesppage');
Route::post('dtendfactura/procesar', 'DteNDFacturaController@procesar')->name('dtendfactura_procesar');
Route::post('dtendfactura/consdte_dtedet', 'DteNDFacturaController@consdte_dtedet')->name('dtendfactura_consdte_dtedet');
Route::post('dtendfactura/anular', 'DteNDFacturaController@anular')->name('dtendfactura_anular');


/*RUTAS REPORTE DTE NOTA CREDITO*/
Route::get('reportdtenc', 'ReportDTENcController@index')->name('reportdtenc');
Route::get('reportdtenc/reportdtencpage', 'ReportDTENcController@reportdtencpage')->name('reportdtencpage');
Route::get('reportdtenc/reporte', 'ReportDTENcController@reporte')->name('reportdtenc_reporte');
Route::get('reportdtenc/exportPdf', 'ReportDTENcController@exportPdf')->name('reportdtenc_exportPdf');
Route::get('reportdtenc/totalizarindex', 'ReportDTENcController@totalizarindex')->name('reportdtenc_totalizarindex');

/*RUTAS REPORTE DTE NOTA DEBITO*/
Route::get('reportdtend', 'ReportDTENdController@index')->name('reportdtend');
Route::get('reportdtend/reportdtendpage', 'ReportDTENdController@reportdtendpage')->name('reportdtendpage');
Route::get('reportdtend/reporte', 'ReportDTENdController@reporte')->name('reportdtend_reporte');
Route::get('reportdtend/exportPdf', 'ReportDTENdController@exportPdf')->name('reportdtend_exportPdf');
Route::get('reportdtend/totalizarindex', 'ReportDTENdController@totalizarindex')->name('reportdtend_totalizarindex');

/*RUTAS FACTURA DIRECTA*/
Route::get('dtefacturadir', 'DteFacturaDirController@index')->name('dtefacturadir');
Route::get('dtefacturadirpage', 'DteFacturaDirController@dtefacturadirpage')->name('dtefacturadirpage');
Route::get('dtefacturadir/totalizarindex', 'DteFacturaDirController@totalizarindex')->name('dtefacturadir_totalizarindex');
Route::get('dtefacturadir/crear', 'DteFacturaDirController@crear')->name('crear_dtefacturadir');
Route::post('dtefacturadir', 'DteFacturaDirController@guardar')->name('guardar_dtefacturadir');
Route::post('dtefacturadir/diagnosticar', 'DteFacturaDirController@diagnosticar')->name('diagnosticar_dtefacturadir');
Route::get('dtefacturadir/{id}/editar', 'DteFacturaDirController@editar')->name('editar_dtefacturadir');
Route::put('dtefacturadir/{id}', 'DteFacturaDirController@actualizar')->name('actualizar_dtefacturadir');
Route::delete('dtefacturadir/{id}', 'DteFacturaDirController@eliminar')->name('eliminar_dtefacturadir');
Route::get('dtefacturadir/listarguiadesp', 'DteFacturaDirController@listarguiadesp')->name('dtefacturadir_listarguiadesp');
Route::get('dtefacturadir/listarguiadesppage', 'DteFacturaDirController@listarguiadesppage')->name('dtefacturadir_listarguiadesppage');
Route::post('dtefacturadir/procesar', 'DteFacturaDirController@procesar')->name('dtefacturadir_procesar');
//Route::get('dtefacturadir/productobuscarpage', 'DteFacturaDirController@productobuscarpage')->name('dtefacturadir_productobuscarpage');
Route::get('dtefacturadir/clientebuscarpage', 'DteFacturaDirController@clientebuscarpage')->name('dtefacturadir_clientebuscarpage');
//Route::get('dtefacturadir/{id}/productobuscarpage', 'DteFacturaDirController@productobuscarpageid')->name('dtefacturadir_productobuscarpageid');
Route::get('dtefacturadir/{id}/clientebuscarpage', 'DteFacturaDirController@clientebuscarpageid')->name('dtefacturadir_clientebuscarpageid');
Route::post('dtefacturadir/dtedtefacturadir', 'DteFacturaDirController@dtedtefacturadir')->name('dtefacturadir_dtedtefacturadir');
Route::get('dtefacturadir/{id}/{stareport}/exportPdf', 'DteFacturaDirController@exportPdf')->name('exportPdf_dtefacturadir');
Route::post('dtefacturadir/validarupdated', 'DteFacturaDirController@validarupdated')->name('validarupdated');
Route::post('dtefacturadir/listardtedet', 'DteFacturaDirController@listardtedet')->name('dtefacturadir_listardtedet');
Route::post('dtefacturadir/buscarfactura', 'DteFacturaDirController@buscarfactura')->name('dtefacturadir_buscarfactura');

/*RUTAS FACTURA EXENTA*/
Route::get('dtefacturaexenta', 'DteFacturaExentaController@index')->name('dtefacturaexenta');
Route::get('dtefacturaexentapage', 'DteFacturaExentaController@dtefacturaexentapage')->name('dtefacturaexentapage');
Route::get('dtefacturaexenta/totalizarindex', 'DteFacturaExentaController@totalizarindex')->name('dtefacturaexenta_totalizarindex');
Route::get('dtefacturaexenta/crear', 'DteFacturaExentaController@crear')->name('crear_dtefacturaexenta');
Route::post('dtefacturaexenta', 'DteFacturaExentaController@guardar')->name('guardar_dtefacturaexenta');
Route::post('dtefacturaexenta/diagnosticar', 'DteFacturaExentaController@diagnosticar')->name('diagnosticar_dtefacturaexenta');
Route::get('dtefacturaexenta/{id}/editar', 'DteFacturaExentaController@editar')->name('editar_dtefacturaexenta');
Route::put('dtefacturaexenta/{id}', 'DteFacturaExentaController@actualizar')->name('actualizar_dtefacturaexenta');
Route::delete('dtefacturaexenta/{id}', 'DteFacturaExentaController@eliminar')->name('eliminar_dtefacturaexenta');
Route::get('dtefacturaexenta/listarguiadesp', 'DteFacturaExentaController@listarguiadesp')->name('dtefacturaexenta_listarguiadesp');
Route::get('dtefacturaexenta/listarguiadesppage', 'DteFacturaExentaController@listarguiadesppage')->name('dtefacturaexenta_listarguiadesppage');
Route::post('dtefacturaexenta/procesar', 'DteFacturaExentaController@procesar')->name('dtefacturaexenta_procesar');
//Route::get('dtefacturaexenta/productobuscarpage', 'DteFacturaExentaController@productobuscarpage')->name('dtefacturaexenta_productobuscarpage');
Route::get('dtefacturaexenta/clientebuscarpage', 'DteFacturaExentaController@clientebuscarpage')->name('dtefacturaexenta_clientebuscarpage');
//Route::get('dtefacturaexenta/{id}/productobuscarpage', 'DteFacturaExentaController@productobuscarpageid')->name('dtefacturaexenta_productobuscarpageid');
Route::get('dtefacturaexenta/{id}/clientebuscarpage', 'DteFacturaExentaController@clientebuscarpageid')->name('dtefacturaexenta_clientebuscarpageid');
Route::post('dtefacturaexenta/dtedtefacturaexenta', 'DteFacturaExentaController@dtedtefacturaexenta')->name('dtefacturaexenta_dtedtefacturaexenta');
Route::get('dtefacturaexenta/{id}/{stareport}/exportPdf', 'DteFacturaExentaController@exportPdf')->name('exportPdf_dtefacturaexenta');
Route::post('dtefacturaexenta/validarupdated', 'DteFacturaExentaController@validarupdated')->name('validarupdated');
Route::post('dtefacturaexenta/listardtedet', 'DteFacturaExentaController@listardtedet')->name('dtefacturaexenta_listardtedet');
Route::post('dtefacturaexenta/buscarfactura', 'DteFacturaExentaController@buscarfactura')->name('dtefacturaexenta_buscarfactura');

/*RUTAS GUIA DIRECTA*/
Route::get('dteguiadespdir', 'DteGuiaDespDirController@index')->name('dteguiadespdir');
Route::get('dteguiadespdirpage', 'DteGuiaDespDirController@dteguiadespdirpage')->name('dteguiadespdirpage');
Route::get('dteguiadespdir/totalizarindex', 'DteGuiaDespDirController@totalizarindex')->name('dteguiadespdir_totalizarindex');
Route::get('dteguiadespdir/crear', 'DteGuiaDespDirController@crear')->name('crear_dteguiadespdir');
Route::post('dteguiadespdir', 'DteGuiaDespDirController@guardar')->name('guardar_dteguiadespdir');
// Prueba el guardado con folio ficticio y rollback; el boton que la usa solo aparece en local
Route::post('dteguiadespdir/diagnosticar', 'DteGuiaDespDirController@diagnosticar')->name('diagnosticar_dteguiadespdir');
Route::get('dteguiadespdir/{id}/editar', 'DteGuiaDespDirController@editar')->name('editar_dteguiadespdir');
Route::put('dteguiadespdir/{id}', 'DteGuiaDespDirController@actualizar')->name('actualizar_dteguiadespdir');
Route::delete('dteguiadespdir/{id}', 'DteGuiaDespDirController@eliminar')->name('eliminar_dteguiadespdir');
Route::get('dteguiadespdir/listarguiadesp', 'DteGuiaDespDirController@listarguiadesp')->name('dteguiadespdir_listarguiadesp');
Route::get('dteguiadespdir/listarguiadesppage', 'DteGuiaDespDirController@listarguiadesppage')->name('dteguiadespdir_listarguiadesppage');
Route::post('dteguiadespdir/procesar', 'DteGuiaDespDirController@procesar')->name('dteguiadespdir_procesar');
//Route::get('dteguiadespdir/productobuscarpage', 'DteGuiaDespDirController@productobuscarpage')->name('dteguiadespdir_productobuscarpage');
Route::get('dteguiadespdir/clientebuscarpage', 'DteGuiaDespDirController@clientebuscarpage')->name('dteguiadespdir_clientebuscarpage');
//Route::get('dteguiadespdir/{id}/productobuscarpage', 'DteGuiaDespDirController@productobuscarpageid')->name('dteguiadespdir_productobuscarpageid');
Route::get('dteguiadespdir/{id}/clientebuscarpage', 'DteGuiaDespDirController@clientebuscarpageid')->name('dteguiadespdir_clientebuscarpageid');
Route::post('dteguiadespdir/dtedteguiadespdir', 'DteGuiaDespDirController@dtedteguiadespdir')->name('dteguiadespdir_dtedteguiadespdir');
Route::get('dteguiadespdir/{id}/{stareport}/exportPdf', 'DteGuiaDespDirController@exportPdf')->name('exportPdf_dteguiadespdir');
Route::post('dteguiadespdir/validarupdated', 'DteGuiaDespDirController@validarupdated')->name('validarupdated');
Route::post('dteguiadespdir/listardtedet', 'DteGuiaDespDirController@listardtedet')->name('dteguiadespdir_listardtedet');
Route::post('dteguiadespdir/buscarfactura', 'DteGuiaDespDirController@buscarfactura')->name('dteguiadespdir_buscarfactura');


/*RUTAS PERMITIR VER FACTURA EN DESPACHO*/
Route::get('reportverfacdesp', 'ReportVerFacDespController@index')->name('reportverfacdesp');
Route::get('reportverfacdesppage', 'ReportVerFacDespController@reportverfacdesppage')->name('reportverfacdesppage');

/*RUTAS REPORTE ESTADO CLIENTE*/
Route::get('reportdteestadocli', 'ReportDTEEstadoCliController@index')->name('reportdteestadocli');
Route::get('reportdteestadocli/reportdteestadoclipage', 'ReportDTEEstadoCliController@reportdteestadoclipage')->name('reportdteestadoclipage');
Route::get('reportdteestadocli/reporte', 'ReportDTEEstadoCliController@reporte')->name('reportdteestadocli_reporte');
Route::get('reportdteestadocli/exportPdf', 'ReportDTEEstadoCliController@exportPdf')->name('reportdteestadocli_exportPdf');
Route::get('reportdteestadocli/totalizarindex', 'ReportDTEEstadoCliController@totalizarindex')->name('reportdteestadocli_totalizarindex');

/*RUTAS REPORTE VENTAS POR VENDEDOR*/
Route::get('reportdteventasxvend', 'ReportDTEVentasxVendController@index')->name('reportdteventasxvend');
Route::get('reportdteventasxvend/reportdteventasxvendpage', 'ReportDTEVentasxVendController@reportdteventasxvendpage')->name('reportdteventasxvendpage');
Route::get('reportdteventasxvend/reporte', 'ReportDTEVentasxVendController@reporte')->name('reportdteventasxvend_reporte');
Route::get('reportdteventasxvend/exportPdf', 'ReportDTEVentasxVendController@exportPdf')->name('reportdteventasxvend_exportPdf');
Route::get('reportdteventasxvend/totalizarindex', 'ReportDTEVentasxVendController@totalizarindex')->name('reportdteventasxvend_totalizarindex');

/*RUTAS REPORTE COMISION POR VENDEDOR*/
Route::get('reportdtecomisionxvend', 'ReportDTEComisionxVendController@index')->name('reportdtecomisionxvend');
Route::get('reportdtecomisionxvend/reportdtecomisionxvendpage', 'ReportDTEComisionxVendController@reportdtecomisionxvendpage')->name('reportdtecomisionxvendpage');
Route::get('reportdtecomisionxvend/reporte', 'ReportDTEComisionxVendController@reporte')->name('reportdtecomisionxvend_reporte');
Route::get('reportdtecomisionxvend/exportPdf', 'ReportDTEComisionxVendController@exportPdf')->name('reportdtecomisionxvend_exportPdf');
Route::get('reportdtecomisionxvend/totalizarindex', 'ReportDTEComisionxVendController@totalizarindex')->name('reportdtecomisionxvend_totalizarindex');

/*RUTAS INV STOCK BODEGA DE PRODUCTO TERMINADO MAS PIKING MAS PENDIENTE POR PRODUCTO*/
Route::get('reportinvstockbppendxprod', 'ReportInvStockBPPendxProdController@index')->name('reportinvstockbppendxprod');
Route::get('reportinvstockbppendxprodpage', 'ReportInvStockBPPendxProdController@reportinvstockbppendxprodpage')->name('reportinvstockbppendxprodpage');
Route::get('reportinvstockbppendxprod/reporte', 'ReportInvStockBPPendxProdController@reporte')->name('reportinvstockbppendxprod_reporte');
Route::get('reportinvstockbppendxprod/exportPdf', 'ReportInvStockBPPendxProdController@exportPdf')->name('reportinvstockbppendxprod_exportPdf');
Route::get('reportinvstockbppendxprod/totalizarindex', 'ReportInvStockBPPendxProdController@totalizarindex')->name('reportinvstockbppendxprod_totalizarindex');
//Pendiente por producir de un producto por sucursal (informativo, sin permiso de reporte): usado por calcprecioprodsn (#stockM)
Route::post('producto/pendientePorProducirXProducto', 'ReportInvStockBPPendxProdController@pendientePorProducirXProducto')->name('producto_pendientePorProducirXProducto');

/*RUTAS REPORTE STOCK + PENDIENTE X PRODUCTO VENDEDOR (copia de reportinvstockbppendxprod)*/
Route::get('reportinvstockbppendxprodvend', 'ReportInvStockBPPendxProdVendController@index')->name('reportinvstockbppendxprodvend');
Route::get('reportinvstockbppendxprodvend/reporte', 'ReportInvStockBPPendxProdVendController@reporte')->name('reportinvstockbppendxprodvend_reporte');
Route::get('reportinvstockbppendxprodvend/exportPdf', 'ReportInvStockBPPendxProdVendController@exportPdf')->name('reportinvstockbppendxprodvend_exportPdf');

/*RUTAS REPORTE PESAJE*/
Route::get('reportpesaje', 'ReportPesajeController@index')->name('reportpesaje');
Route::get('reportpesajepage', 'ReportPesajeController@reportpesajepage')->name('reportpesajepage');
Route::get('reportpesaje/reporte', 'ReportPesajeController@reporte')->name('reportpesaje_reporte');
Route::get('reportpesaje/exportPdf', 'ReportPesajeController@exportPdf')->name('reportpesaje_exportPdf');
Route::get('reportpesaje/totalizarindex', 'ReportPesajeController@totalizarindex')->name('reportpesaje_totalizarindex');

/*RUTAS CATEGORIAPROD GRUPO*/
Route::get('categoriaprodgrupo', 'CategoriaProdGrupoController@index')->name('categoriaprodgrupo');
Route::get('categoriaprodgrupopage', 'CategoriaProdGrupoController@categoriaprodgrupopage')->name('categoriaprodgrupopage');
Route::get('categoriaprodgrupo/crear', 'CategoriaProdGrupoController@crear')->name('crear_categoriaprodgrupo');
Route::post('categoriaprodgrupo', 'CategoriaProdGrupoController@guardar')->name('guardar_categoriaprodgrupo');
Route::get('categoriaprodgrupo/{id}/editar', 'CategoriaProdGrupoController@editar')->name('editar_categoriaprodgrupo');
Route::put('categoriaprodgrupo/{id}', 'CategoriaProdGrupoController@actualizar')->name('actualizar_categoriaprodgrupo');
Route::delete('categoriaprodgrupo/{id}', 'CategoriaProdGrupoController@eliminar')->name('eliminar_categoriaprodgrupo');

/*RUTAS REPORTE PESAJE GRUPO*/
Route::get('reportpesajegrupo', 'ReportPesajeGrupoController@index')->name('reportpesajegrupo');
Route::get('reportpesajegrupopage', 'ReportPesajeGrupoController@reportpesajegrupopage')->name('reportpesajegrupopage');
Route::get('reportpesajegrupo/reporte', 'ReportPesajeGrupoController@reporte')->name('reportpesajegrupo_reporte');
Route::get('reportpesajegrupo/exportPdf', 'ReportPesajeGrupoController@exportPdf')->name('reportpesajegrupo_exportPdf');
Route::get('reportpesajegrupo/totalizarindex', 'ReportPesajeGrupoController@totalizarindex')->name('reportpesajegrupo_totalizarindex');

/*RUTAS REPORTPRODUCTO*/
Route::get('reportproducto', 'ReportProductoController@index')->name('reportproducto');
Route::get('reportproductopage', 'ReportProductoController@reportproductopage')->name('reportproductopage');
Route::get('reportproducto/reporte', 'ReportProductoController@reporte')->name('reportproducto_reporte');
Route::get('reportproducto/exportPdf', 'ReportProductoController@exportPdf')->name('reportproducto_exportPdf');
Route::get('reportproducto/totalizarindex', 'ReportProductoController@totalizarindex')->name('reportproducto_totalizarindex');

/*RUTAS REPORTE LIBRO VENTAS*/
Route::get('reportdtelibroventas', 'ReportDTELibroVentasController@index')->name('reportdtelibroventas');
Route::get('reportdtelibroventas/reportdtelibroventaspage', 'ReportDTELibroVentasController@reportdtelibroventaspage')->name('reportdtelibroventaspage');
Route::get('reportdtelibroventas/reporte', 'ReportDTELibroVentasController@reporte')->name('reportdtelibroventas_reporte');
Route::get('reportdtelibroventas/exportPdf', 'ReportDTELibroVentasController@exportPdf')->name('reportdtelibroventas_exportPdf');
Route::get('reportdtelibroventas/totalizarindex', 'ReportDTELibroVentasController@totalizarindex')->name('reportdtelibroventas_totalizarindex');

/*RUTAS DTE GUIA DESPACHO CON ORIGEN NOTA DE VENTA*/
Route::get('dteguiadespnv', 'DteGuiaDespNVController@index')->name('dteguiadespnv');
Route::get('dteguiadespnvpage', 'DteGuiaDespNVController@dteguiadespnvpage')->name('dteguiadespnvpage');
Route::get('dteguiadespnv/totalizarindex', 'DteGuiaDespNVController@totalizarindex')->name('dteguiadespnv_totalizarindex');
//Route::get('dteguiadespnv/crear', 'DteGuiaDespNVController@crear')->name('crear_dteguiadespnv');
Route::get('dteguiadespnv/{id}/crear', 'DteGuiaDespNVController@crear')->name('crear_dteguiadespnv');
Route::post('dteguiadespnv', 'DteGuiaDespNVController@guardar')->name('guardar_dteguiadespnv');
Route::post('dteguiadespnv/diagnosticar', 'DteGuiaDespNVController@diagnosticar')->name('diagnosticar_dteguiadespnv');
Route::get('dteguiadespnv/{id}/editar', 'DteGuiaDespNVController@editar')->name('editar_dteguiadespnv');
Route::put('dteguiadespnv/{id}', 'DteGuiaDespNVController@actualizar')->name('actualizar_dteguiadespnv');
Route::delete('dteguiadespnv/{id}', 'DteGuiaDespNVController@eliminar')->name('eliminar_dteguiadespnv');
Route::get('dteguiadespnv/listarnv', 'DteGuiaDespNVController@listarnv')->name('listarnv_dteguiadespnv');
Route::get('dteguiadespnv/listarnvpage', 'DespachoSolController@listarnvpage')->name('listarnvpage_dteguiadespnv'); //ESTOY USANDO DespachoSolController
Route::get('dteguiadespnv/totalizarlistarnvpage', 'DespachoSolController@totalizarlistarnvpage')->name('dteguiadespnv_totalizarlistarnvpage'); //ESTOY USANDO DespachoSolController

/*RUTAS REPORTE LIBRO VENTAS DTE*/
Route::get('reportdtelibroventasdte', 'ReportDTELibroVentasDTEController@index')->name('reportdtelibroventasdte');
Route::get('reportdtelibroventasdte/reportdtelibroventasdtepage', 'ReportDTELibroVentasDTEController@reportdtelibroventasdtepage')->name('reportdtelibroventasdtepage');
Route::get('reportdtelibroventasdte/reporte', 'ReportDTELibroVentasDTEController@reporte')->name('reportdtelibroventasdte_reporte');
Route::get('reportdtelibroventasdte/exportPdf', 'ReportDTELibroVentasDTEController@exportPdf')->name('reportdtelibroventasdte_exportPdf');
Route::get('reportdtelibroventasdte/totalizarindex', 'ReportDTELibroVentasDTEController@totalizarindex')->name('reportdtelibroventasdte_totalizarindex');

/*RUTAS FACTURA DIRECTA ANTIGUA: INCLUIR FACTURAS ANTIGUAS PARA PROCESAR NOTA DE CREDITO O DEBITO*/
Route::get('dtefacturadirantigua', 'DteFacturaDirAntiguaController@index')->name('dtefacturadirantigua');
Route::get('dtefacturadirantiguapage', 'DteFacturaDirAntiguaController@dtefacturadirantiguapage')->name('dtefacturadirantiguapage');
Route::get('dtefacturadirantigua/totalizarindex', 'DteFacturaDirAntiguaController@totalizarindex')->name('dtefacturadirantigua_totalizarindex');
Route::get('dtefacturadirantigua/crear', 'DteFacturaDirAntiguaController@crear')->name('crear_dtefacturadirantigua');
Route::post('dtefacturadirantigua', 'DteFacturaDirAntiguaController@guardar')->name('guardar_dtefacturadirantigua');
Route::post('dtefacturadirantigua/procesar', 'DteFacturaDirAntiguaController@procesar')->name('dtefacturadirantigua_procesar');
Route::post('dtefacturadirantigua/dtedtefacturadirantigua', 'DteFacturaDirAntiguaController@dtedtefacturadirantigua')->name('dtefacturadirantigua_dtedtefacturadir');

//RUTA ANULAR FACTURA 
Route::get('dtefacturaanular', 'DteFacturaAnularController@index')->name('dtefacturaanular');
Route::get('dtefacturaanular/dtefacturaanularpage', 'DteFacturaAnularController@dtefacturaanularpage')->name('dtefacturaanularpage');
Route::get('dtefacturaanular/reporte', 'DteFacturaAnularController@reporte')->name('dtefacturaanular_reporte');
Route::get('dtefacturaanular/exportPdf', 'DteFacturaAnularController@exportPdf')->name('dtefacturaanular_exportPdf');
Route::get('dtefacturaanular/totalizarindex', 'DteFacturaAnularController@totalizarindex')->name('dtefacturaanular_totalizarindex');

/*RUTAS REPORTE ESTADISTICA VENTAS DTE*/
Route::get('reportdteestadisticaventa', 'ReportDTEEstadisticaVentasController@index')->name('reportdteestadisticaventa');
Route::get('reportdteestadisticaventa/reportdteestadisticaventapage', 'ReportDTEEstadisticaVentasController@reportdteestadisticaventapage')->name('reportdteestadisticaventapage');
Route::get('reportdteestadisticaventa/reporte', 'ReportDTEEstadisticaVentasController@reporte')->name('reportdteestadisticaventa_reporte');
Route::get('reportdteestadisticaventa/exportPdf', 'ReportDTEEstadisticaVentasController@exportPdf')->name('reportdteestadisticaventa_exportPdf');
Route::get('reportdteestadisticaventa/totalizarindex', 'ReportDTEEstadisticaVentasController@totalizarindex')->name('reportdteestadisticaventa_totalizarindex');

/*RUTAS GUIA DIRECTA DIRECTA ANTIGUA*/
Route::get('dteguiadespdirantigua', 'DteGuiaDespDirAntiguaController@index')->name('dteguiadespdirantigua');
Route::get('dteguiadespdirantiguapage', 'DteGuiaDespDirAntiguaController@dteguiadespdirantiguapage')->name('dteguiadespdirantiguapage');
Route::get('dteguiadespdirantigua/totalizarindex', 'DteGuiaDespDirAntiguaController@totalizarindex')->name('dteguiadespdirantigua_totalizarindex');
Route::get('dteguiadespdirantigua/crear', 'DteGuiaDespDirAntiguaController@crear')->name('crear_dteguiadespdirantigua');
Route::post('dteguiadespdirantigua', 'DteGuiaDespDirAntiguaController@guardar')->name('guardar_dteguiadespdirantigua');
Route::get('dteguiadespdirantigua/{id}/editar', 'DteGuiaDespDirAntiguaController@editar')->name('editar_dteguiadespdirantigua');
Route::put('dteguiadespdirantigua/{id}', 'DteGuiaDespDirAntiguaController@actualizar')->name('actualizar_dteguiadespdirantigua');
Route::delete('dteguiadespdirantigua/{id}', 'DteGuiaDespDirAntiguaController@eliminar')->name('eliminar_dteguiadespdirantigua');
Route::get('dteguiadespdirantigua/listarguiadesp', 'DteGuiaDespDirAntiguaController@listarguiadesp')->name('dteguiadespdirantigua_listarguiadesp');
Route::get('dteguiadespdirantigua/listarguiadesppage', 'DteGuiaDespDirAntiguaController@listarguiadesppage')->name('listarguiadesppage_dteguiadespdirantigua');
Route::post('dteguiadespdirantigua/procesar', 'DteGuiaDespDirAntiguaController@procesar')->name('procesar_dteguiadespdirantigua');
Route::post('dteguiadespdirantigua/buscarnrodocto', 'DteGuiaDespDirAntiguaController@buscarnrodocto')->name('buscarnrodocto_dteguiadespdirantigua');

//RUTA LIBERAR GUIA DESPACHO USADA
Route::get('dteguiadespusadaliberar', 'DteGuiaDespUsadaLiberarController@index')->name('dteguiadespusadaliberar');
Route::get('dteguiadespusadaliberar/dteguiadespusadaliberarpage', 'DteGuiaDespUsadaLiberarController@dteguiadespusadaliberarpage')->name('dteguiadespusadaliberarpage');
Route::get('dteguiadespusadaliberar/reporte', 'DteGuiaDespUsadaLiberarController@reporte')->name('dteguiadespusadaliberar_reporte');
Route::get('dteguiadespusadaliberar/exportPdf', 'DteGuiaDespUsadaLiberarController@exportPdf')->name('dteguiadespusadaliberar_exportPdf');
Route::get('dteguiadespusadaliberar/totalizarindex', 'DteGuiaDespUsadaLiberarController@totalizarindex')->name('dteguiadespusadaliberar_totalizarindex');
Route::post('dteguiadespusadaliberar/liberarguiadesp', 'DteGuiaDespUsadaLiberarController@liberarguiadesp')->name('dteguiadespusadaliberar_liberarguiadesp');

/*RUTAS REPORTE Pendiente por Producto New*/
Route::get('reportpendxprod', 'ReportPendXprodController@index')->name('reportpendxprod');
Route::get('reportpendxprod/reportpendxprodpage', 'ReportPendXprodController@reportpendxprodpage')->name('reportpendxprodpage');
Route::get('reportpendxprod/reporte', 'ReportPendXprodController@reporte')->name('reportpendxprod_reporte');
Route::get('reportpendxprod/exportPdf', 'ReportPendXprodController@exportPdf')->name('reportpendxprod_exportPdf');
Route::get('reportpendxprod/totalizarindex', 'ReportPendXprodController@totalizarindex')->name('reportpendxprod_totalizarindex');
/*RUTAS DTE FACTURA EDITAR*/
Route::get('dtefacturaeditar', 'DteFacturaEditarController@index')->name('dtefacturaeditar');
Route::get('dtefacturaeditar/dtefacturaeditarpage', 'DteFacturaEditarController@dtefacturaeditarpage')->name('dtefacturaeditarpage');
Route::get('dtefacturaeditar/reporte', 'DteFacturaEditarController@reporte')->name('dtefacturaeditar_reporte');
Route::get('dtefacturaeditar/exportPdf', 'DteFacturaEditarController@exportPdf')->name('dtefacturaeditar_exportPdf');
Route::get('dtefacturaeditar/totalizarindex', 'DteFacturaEditarController@totalizarindex')->name('dtefacturaeditar_totalizarindex');
Route::get('dtefacturaeditar/{id}/editar', 'DteFacturaEditarController@editar')->name('editar_dtefacturaeditar');
Route::put('dtefacturaeditar/{id}', 'DteFacturaEditarController@actualizar')->name('actualizar_dtefacturaeditar');

/*RUTAS PERMISO GUIA DIRECTA*/
Route::get('permisoguiadirecta', 'PermisoGuiaDirectaController@index')->name('permisoguiadirecta');

/*RUTAS ANULAR GUIA DIRECTA*/
Route::get('dteguiadespdiranular', 'DteGuiaDespDirAnularController@index')->name('dteguiadespdiranular');
Route::get('dteguiadespdiranularpage', 'DteGuiaDespDirAnularController@dteguiadespdiranularpage')->name('dteguiadespdiranularpage');
Route::get('dteguiadespdiranular/totalizarindex', 'DteGuiaDespDirAnularController@totalizarindex')->name('dteguiadespdir_totalizarindex');

/*RUTAS CODIGO*/
Route::get('codigo', 'CodigoController@index')->name('codigo');
Route::get('codigopage', 'CodigoController@codigopage')->name('codigopage');
Route::get('codigo/crear', 'CodigoController@crear')->name('crear_codigo');
Route::post('codigo', 'CodigoController@guardar')->name('guardar_codigo');
Route::get('codigo/{id}/editar', 'CodigoController@editar')->name('editar_codigo');
Route::put('codigo/{id}', 'CodigoController@actualizar')->name('actualizar_codigo');
Route::delete('codigo/{id}', 'CodigoController@eliminar')->name('eliminar_codigo');

/*RUTAS PERMISO GUIA DIRECTA*/
Route::get('permisoguiadirectase', 'PermisoGuiaDirectaSEController@index')->name('permisoguiadirectase');

/*RUTAS CIUDAD*/
Route::get('ciudad', 'CiudadController@index')->name('ciudad');
Route::get('ciudadpage', 'CiudadController@ciudadpage')->name('ciudadpage');
Route::get('ciudad/crear', 'CiudadController@crear')->name('crear_ciudad');
Route::post('ciudad', 'CiudadController@guardar')->name('guardar_ciudad');
Route::get('ciudad/{id}/editar', 'CiudadController@editar')->name('editar_ciudad');
Route::put('ciudad/{id}', 'CiudadController@actualizar')->name('actualizar_ciudad');
Route::delete('ciudad/{id}', 'CiudadController@eliminar')->name('eliminar_ciudad');

/*RUTAS COMUNA*/
Route::get('comuna', 'ComunaController@index')->name('comuna');
Route::get('comunapage', 'ComunaController@comunapage')->name('comunapage');
Route::get('comuna/crear', 'ComunaController@crear')->name('crear_comuna');
Route::post('comuna', 'ComunaController@guardar')->name('guardar_comuna');
Route::get('comuna/{id}/editar', 'ComunaController@editar')->name('editar_comuna');
Route::put('comuna/{id}', 'ComunaController@actualizar')->name('actualizar_comuna');
Route::delete('comuna/{id}', 'ComunaController@eliminar')->name('eliminar_comuna');

/*RUTAS CATEGORIAPRODUCTO GIRO*/
Route::get('categoriaprod_giro', 'CategoriaProd_GiroController@index')->name('categoriaprod_giro');
Route::get('categoriaprod_giropage', 'CategoriaProd_GiroController@categoriaprod_giropage')->name('categoriaprod_giropage');
Route::get('categoriaprod_giro/{id}/editar', 'CategoriaProd_GiroController@editar')->name('editar_categoriaprod_giro');
Route::put('categoriaprod_giro/{id}', 'CategoriaProd_GiroController@actualizar')->name('actualizar_categoriaprod_giro');
Route::post('categoriaprod_giro/categoriaprod_giroArray', 'CategoriaProd_GiroController@categoriaprod_giroArray')->name('categoriaprod_giroArray');

/*RUTAS REPORTE CATEGORIAPROD_GIRO*/
Route::get('reportcategoriaprod_giro', 'ReportCategoriaProd_GiroController@index')->name('reportcategoriaprod_giro');
Route::get('reportcategoriaprod_giro/reportcategoriaprod_giropage', 'ReportCategoriaProd_GiroController@reportcategoriaprod_giropage')->name('reportcategoriaprod_giropage');

/*RUTAS REPORTE Notas de Venta Agrupadas por Cliente*/
Route::get('reportnvagruxcliente', 'ReportNVAgruxClienteController@index')->name('reportnvagruxcliente');
Route::get('reportnvagruxcliente/reportnvagruxclientepage', 'ReportNVAgruxClienteController@reportnvagruxclientepage')->name('reportnvagruxclientepage');
Route::get('reportnvagruxcliente/reporte', 'ReportNVAgruxClienteController@reporte')->name('reportnvagruxcliente_reporte');
Route::get('reportnvagruxcliente/exportPdf', 'ReportNVAgruxClienteController@exportPdf')->name('reportnvagruxcliente_exportPdf');
Route::get('reportnvagruxcliente/totalizarindex', 'ReportNVAgruxClienteController@totalizarindex')->name('reportnvagruxcliente_totalizarindex');
Route::get('reportnvagruxcliente/totalizarRep', 'ReportNVAgruxClienteController@totalizarRep')->name('reportnvagruxcliente_totalizarRep');
/*RUTAS ClienteDesBloqueado Cliente */
/*RUTAS Bloquear Cliente */
Route::get('clientedesbloqueado', 'ClienteDesBloqueadoController@index')->name('clientedesbloqueado');
Route::get('clientedesbloqueadopage', 'ClienteDesBloqueadoController@clientedesbloqueadopage')->name('clientedesbloqueadopage');
Route::get('clientedesbloqueado/crear/{id}', 'ClienteDesBloqueadoController@crear')->name('crear_clientedesbloqueado');
Route::post('clientedesbloqueado', 'ClienteDesBloqueadoController@guardar')->name('guardar_clientedesbloqueado');
Route::get('clientedesbloqueado/{id}/editar', 'ClienteDesBloqueadoController@editar')->name('editar_clientedesbloqueado');
Route::put('clientedesbloqueado/{id}', 'ClienteDesBloqueadoController@actualizar')->name('actualizar_clientedesbloqueado');
Route::delete('clientedesbloqueado/{id}', 'ClienteDesBloqueadoController@eliminar')->name('eliminar_clientedesbloqueado');
Route::post('clientedesbloqueado/buscarclibloq', 'ClienteDesBloqueadoController@buscarclibloq')->name('buscarclibloq');

/*RUTAS REPORTE DEUDA CLIENTE SISTEMA COBRANZA*/
Route::get('reportdeudaclientesiscob', 'ReportDeudaClienteSisCobController@index')->name('reportdeudaclientesiscob');
Route::get('reportdeudaclientesiscob/reportdeudaclientesiscobpage', 'ReportDeudaClienteSisCobController@reportdeudaclientesiscobpage')->name('reportdeudaclientesiscobpage');
Route::get('reportdeudaclientesiscob/reporte', 'ReportDeudaClienteSisCobController@reporte')->name('reportdeudaclientesiscob_reporte');
Route::get('reportdeudaclientesiscob/exportPdf', 'ReportDeudaClienteSisCobController@exportPdf')->name('reportdeudaclientesiscob_exportPdf');
Route::get('reportdeudaclientesiscob/totalizarindex', 'ReportDeudaClienteSisCobController@totalizarindex')->name('reportdeudaclientesiscob_totalizarindex');
Route::get('reportdeudaclientesiscob/listardtedet', 'ReportDeudaClienteSisCobController@listardtedet')->name('reportdeudaclientesiscob_listardtedet');
Route::post('reportdeudaclientesiscob/consulta', 'ReportDeudaClienteSisCobController@consulta')->name('reportdeudaclientesiscob_consulta');
Route::post('reportdeudaclientesiscob/enviarcorreo', 'ReportDeudaClienteSisCobController@enviarcorreo')->name('reportdeudaclientesiscob_enviarcorreo');



/*RUTAS REPORTE GUIA DESPACHO DETALLE*/
Route::get('reportdteguiadespdet', 'ReportDTEGuiaDespDetController@index')->name('reportdteguiadespdet');
Route::get('reportdteguiadespdet/reportdteguiadespdetpage', 'ReportDTEGuiaDespDetController@reportdteguiadespdetpage')->name('reportdteguiadespdetpage');
Route::get('reportdteguiadespdet/reporte', 'ReportDTEGuiaDespDetController@reporte')->name('reportdteguiadespdet_reporte');
Route::get('reportdteguiadespdet/exportPdf', 'ReportDTEGuiaDespDetController@exportPdf')->name('reportdteguiadespdet_exportPdf');
Route::get('reportdteguiadespdet/totalizarindex', 'ReportDTEGuiaDespDetController@totalizarindex')->name('reportdteguiadespdet_totalizarindex');

/*RUTAS GRUPO CAT PROM: GRUPO CATEGORIA PROMEDIAR PRECIO*/
Route::get('grupocatprom', 'GrupoCatPromController@index')->name('grupocatprom');
Route::get('grupocatprompage', 'GrupoCatPromController@grupocatprompage')->name('grupocatprompage');
Route::get('grupocatprom/crear', 'GrupoCatPromController@crear')->name('crear_grupocatprom');
Route::post('grupocatprom', 'GrupoCatPromController@guardar')->name('guardar_grupocatprom');
Route::get('grupocatprom/{id}/editar', 'GrupoCatPromController@editar')->name('editar_grupocatprom');
Route::put('grupocatprom/{id}', 'GrupoCatPromController@actualizar')->name('actualizar_grupocatprom');
Route::delete('grupocatprom/{id}', 'GrupoCatPromController@eliminar')->name('eliminar_grupocatprom');
Route::post('grupocatprom/arraygrupocatprom', 'GrupoCatPromController@arraygrupocatprom')->name('arraygrupocatprom_grupocatprom');

/*RUTAS REPORTE GUIA DESPACHO DETALLE*/
Route::get('reportgrupocatprom', 'ReportGrupoCatPromController@index')->name('reportgrupocatprom');
Route::get('reportgrupocatprom/reportgrupocatprompage', 'ReportGrupoCatPromController@reportgrupocatprompage')->name('reportgrupocatprompage');
Route::get('reportgrupocatprom/reporte', 'ReportGrupoCatPromController@reporte')->name('reportgrupocatprom_reporte');
Route::get('reportgrupocatprom/exportPdf', 'ReportGrupoCatPromController@exportPdf')->name('reportgrupocatprom_exportPdf');
Route::get('reportgrupocatprom/totalizarindex', 'ReportGrupoCatPromController@totalizarindex')->name('reportgrupocatprom_totalizarindex');
/*RUTAS DATACOBRANZA */
Route::post('datacobranza/llenartabla', 'DataCobranzaController@llenartabla')->name('llenartabla_DataCobranza');


/*RUTAS MODULO*/
Route::get('modulo', 'ModuloController@index')->name('modulo');
Route::get('modulopage', 'ModuloController@modulopage')->name('modulopage');
Route::get('modulo/crear', 'ModuloController@crear')->name('crear_modulo');
Route::post('modulo', 'ModuloController@guardar')->name('guardar_modulo');
Route::get('modulo/{id}/editar', 'ModuloController@editar')->name('editar_modulo');
Route::put('modulo/{id}', 'ModuloController@actualizar')->name('actualizar_modulo');
Route::delete('modulo/{id}', 'ModuloController@eliminar')->name('eliminar_modulo');

/*RUTAS CLIENTEDESBLOQUEADOPRO*/
Route::get('clientedesbloqueadopro', 'ClienteDesbloqueadoProController@index')->name('clientedesbloqueadopro');
Route::get('clientedesbloqueadopropage', 'ClienteDesbloqueadoProController@clientedesbloqueadopropage')->name('clientedesbloqueadopropage');
Route::get('clientedesbloqueadopro/crear', 'ClienteDesbloqueadoProController@crear')->name('crear_clientedesbloqueadopro');
Route::post('clientedesbloqueadopro', 'ClienteDesbloqueadoProController@guardar')->name('guardar_clientedesbloqueadopro');
Route::get('clientedesbloqueadopro/{id}/editar', 'ClienteDesbloqueadoProController@editar')->name('editar_clientedesbloqueadopro');
Route::put('clientedesbloqueadopro/{id}', 'ClienteDesbloqueadoProController@actualizar')->name('actualizar_clientedesbloqueadopro');
Route::delete('clientedesbloqueadopro/{id}', 'ClienteDesbloqueadoProController@eliminar')->name('eliminar_clientedesbloqueadopro');
Route::post('clientedesbloqueadopro/buscarclidesbloq', 'ClienteDesbloqueadoProController@buscarclidesbloq')->name('buscarclidesbloq_clientedesbloqueadopro');

/*RUTAS EMAILXLOTE*/
Route::get('emailxlote', 'EmailxLoteController@index')->name('emailxlote');
Route::get('emailxlotepage', 'EmailxLoteController@emailxlotepage')->name('emailxlotepage');
Route::get('emailxlote/crear', 'EmailxLoteController@crear')->name('crear_emailxlote');
Route::post('emailxlote', 'EmailxLoteController@guardar')->name('guardar_emailxlote');
Route::get('emailxlote/{id}/editar', 'EmailxLoteController@editar')->name('editar_emailxlote');
Route::put('emailxlote/{id}', 'EmailxLoteController@actualizar')->name('actualizar_emailxlote');
Route::delete('emailxlote/{id}', 'EmailxLoteController@eliminar')->name('eliminar_emailxlote');

Route::get('notaventa/llenarclienteproducto', 'NotaVentaController@llenarclienteproducto')->name('llenarclienteproducto_notaventa');

/*RUTAS CValAt Campos adicionales para validar acuerdo tecnico*/
Route::get('cvalat', 'CValAtController@index')->name('cvalat');
Route::get('cvalatpage', 'CValAtController@cvalatpage')->name('cvalatpage');
Route::get('cvalat/crear', 'CValAtController@crear')->name('crear_cvalat');
Route::post('cvalat', 'CValAtController@guardar')->name('guardar_cvalat');
Route::get('cvalat/{id}/editar', 'CValAtController@editar')->name('editar_cvalat');
Route::put('cvalat/{id}', 'CValAtController@actualizar')->name('actualizar_cvalat');
Route::delete('cvalat/{id}', 'CValAtController@eliminar')->name('eliminar_cvalat');

/*RUTAS ACUERDO TECNICO FIRMADO */
Route::get('cotizacionatfirmado', 'CotizacionAtFirmadoController@index')->name('cotizacionatfirmado');
Route::get('cotizacionatfirmadopage', 'CotizacionAtFirmadoController@cotizacionatfirmadopage')->name('cotizacionatfirmadopage');
Route::get('cotizacionatfirmado/{id}/editar', 'CotizacionAtFirmadoController@editar')->name('editar_cotizacionatfirmado');
Route::get('cotizacionatfirmado/{id}/productobuscarpage', 'CotizacionAtFirmadoController@productobuscarpageid')->name('productobuscarpageid');
Route::get('cotizacionatfirmado/{id}/clientebuscarpage', 'CotizacionAtFirmadoController@clientebuscarpageid')->name('clientebuscarpageid');
Route::put('cotizacionatfirmado/{id}', 'CotizacionAtFirmadoController@actualizar')->name('actualizar_cotizacionatfirmado');
Route::post('cotizacionatfirmado/enviarrev/{id}', 'CotizacionAtFirmadoController@enviarrev')->name('enviarrev_cotizacionatfirmado');
Route::post('cotizacionatfirmado/devolver/{id}', 'CotizacionAtFirmadoController@devolver')->name('devolver_cotizacionatfirmado');

/*RUTAS EDITAR AT PRODUCTO*/
Route::get('ateditar', 'ATEditarController@index')->name('ateditar');
Route::get('ateditarpage', 'ATEditarController@ateditarpage')->name('ateditarpage');
Route::get('ateditar/reporte', 'ATEditarController@reporte')->name('ateditar_reporte');
Route::get('ateditar/exportPdf', 'ATEditarController@exportPdf')->name('ateditar_exportPdf');
Route::get('ateditar/{id}/editar', 'ATEditarController@editar')->name('editar_ateditar');
Route::put('ateditar/{id}', 'ATEditarController@actualizar')->name('actualizar_ateditar');

/*RUTAS EDITAR At FIRMADO*/
Route::get('atfirmadosubir', 'ATFirmadoSubirController@index')->name('atfirmadosubir');
Route::get('atfirmadosubirpage', 'ATFirmadoSubirController@atfirmadosubirpage')->name('atfirmadosubirpage');
Route::get('atfirmadosubir/reporte', 'ATFirmadoSubirController@reporte')->name('atfirmadosubir_reporte');
Route::get('atfirmadosubir/exportPdf', 'ATFirmadoSubirController@exportPdf')->name('atfirmadosubir_exportPdf');
Route::get('atfirmadosubir/{id}/editar', 'ATFirmadoSubirController@editar')->name('editar_atfirmadosubir');
Route::put('atfirmadosubir/{id}', 'ATFirmadoSubirController@actualizar')->name('actualizar_atfirmadosubir');

Route::get('migration', 'MigrationController@index')->name('migration');
Route::post('migration', 'MigrationController@guardar')->name('guardar_migration');

/*RUTAS TipoCosto*/
Route::get('tipocosto', 'TipoCostoController@index')->name('tipocosto');
Route::get('tipocostopage', 'TipoCostoController@tipocostopage')->name('tipocostopage');
Route::get('tipocosto/crear', 'TipoCostoController@crear')->name('crear_tipocosto');
Route::post('tipocosto', 'TipoCostoController@guardar')->name('guardar_tipocosto');
Route::get('tipocosto/{id}/editar', 'TipoCostoController@editar')->name('editar_tipocosto');
Route::put('tipocosto/{id}', 'TipoCostoController@actualizar')->name('actualizar_tipocosto');
Route::delete('tipocosto/{id}', 'TipoCostoController@eliminar')->name('eliminar_tipocosto');

/*RUTAS Insumo*/
Route::get('tipotraslado', 'TipoTrasladoController@index')->name('tipotraslado');
Route::get('tipoTrasladoPage', 'TipoTrasladoController@tipoTrasladoPage')->name('tipoTrasladoPage');
Route::get('tipotraslado/crear', 'TipoTrasladoController@crear')->name('crear_tipotraslado');
Route::post('tipotraslado', 'TipoTrasladoController@guardar')->name('guardar_tipotraslado');
Route::get('tipotraslado/{id}/editar', 'TipoTrasladoController@editar')->name('editar_tipotraslado');
Route::put('tipotraslado/{id}', 'TipoTrasladoController@actualizar')->name('actualizar_tipotraslado');
Route::delete('tipotraslado/{id}', 'TipoTrasladoController@eliminar')->name('eliminar_tipotraslado');

Route::get('insumo', 'InsumoController@index')->name('insumo');
Route::get('insumopage', 'InsumoController@insumopage')->name('insumopage');
Route::get('insumo/crear', 'InsumoController@crear')->name('crear_insumo');
Route::post('insumo', 'InsumoController@guardar')->name('guardar_insumo');
Route::get('insumo/{id}/editar', 'InsumoController@editar')->name('editar_insumo');
Route::put('insumo/{id}', 'InsumoController@actualizar')->name('actualizar_insumo');
Route::delete('insumo/{id}', 'InsumoController@eliminar')->name('eliminar_insumo');
Route::post('insumo/buscarUnInsumo', 'InsumoController@buscarUnInsumo')->name('buscarUnInsumo');
Route::get('insumobuscarpage', 'InsumoController@insumobuscarpage')->name('insumobuscarpage');


/*RUTAS DTE ND NC EDITAR*/
Route::get('dtendnceditar', 'DteNdNcEditarController@index')->name('dtendnceditar');
Route::get('dtendnceditar/dtendnceditarpage', 'DteNdNcEditarController@dtendnceditarpage')->name('dtendnceditarpage');
Route::get('dtendnceditar/{id}/editar', 'DteNdNcEditarController@editar')->name('editar_dtendnceditar');
Route::put('dtendnceditar/{id}', 'DteNdNcEditarController@actualizar')->name('actualizar_dtendnceditar');

/*RUTAS OT*/
Route::get('ot', 'OtController@index')->name('ot');
Route::get('otpage', 'OtController@otpage')->name('otpage');
Route::get('ot/listarnv', 'OtController@listarnv')->name('listarnv_ot');
Route::get('ot/totalizarindex', 'OtController@totalizarindex')->name('ot_totalizarindex');
Route::get('ot/crear', 'OtController@crear')->name('crear_ot');
Route::post('ot', 'OtController@guardar')->name('guardar_ot');
Route::get('ot/{id}/{updatednum_at}/editar', 'OtController@editar')->name('editar_ot');
Route::put('ot/{id}', 'OtController@actualizar')->name('actualizar_ot');
Route::delete('ot/{id}', 'OtController@eliminar')->name('eliminar_ot');

Route::post('ot/aprobot/{id}', 'OtController@aprobot')->name('aprobot_ot');
Route::post('ot/{id}/anular', 'OtController@anular')->name('anular_ot');
Route::post('ot/procesar', 'OtController@procesar')->name('procesar_ot');
Route::post('ot/anular', 'OtController@anular')->name('anular_ot');
Route::get('ot/exportPdf/{id}', 'OtController@exportPdf')->name('exportPdf_ot');


/*RUTAS OTNV*/
Route::get('otnv', 'OtNVController@index')->name('otnv');
Route::get('otnv/otnvpage', 'OtNVController@otnvpage')->name('otnvpage');
Route::get('otnv/listarnv', 'OtNVController@listarnv')->name('listarnv_otnv');
Route::get('otnv/totalizarindex', 'OtNVController@totalizarindex')->name('otnv_totalizarindex');
Route::get('otnv/crear', 'OtNVController@crear')->name('crear_otnv');
Route::post('otnv', 'OtNVController@guardar')->name('guardar_otnv');
Route::get('otnv/{id}/{updatednum_at}/editar', 'OtNVController@editar')->name('editar_otnv');
Route::put('otnv/{id}', 'OtNVController@actualizar')->name('actualizar_otnv');
Route::delete('otnv/{id}', 'OtNVController@eliminar')->name('eliminar_otnv');

Route::get('otnv/listarnvpage', 'OtNVController@listarnvpage')->name('listarnvpage_otnv');
Route::get('otnv/totalizarlistarnvpage', 'OtNVController@totalizarlistarnvpage')->name('otnv_totalizarlistarnvpage');
Route::get('otnv/{id}/{updatednum_at}/crearot', 'OtNVController@crearot')->name('crear_otnv');
Route::post('otnv/aprobotnv/{id}', 'OtNVController@aprobot')->name('aprobot_otnv');
Route::post('otnv/procesar', 'OtNVController@procesar')->name('procesar_otnv');
Route::post('otnv/anular', 'OtNVController@anular')->name('anular_otnv');

/*RUTAS REPORTE OT*/
Route::get('reportot', 'ReportOtController@index')->name('reportot');
Route::get('reportot/reportotpage', 'ReportOtController@reportotpage')->name('reportotpage');
Route::get('reportot/reporte', 'ReportOtController@reporte')->name('reportot_reporte');
Route::get('reportot/exportPdf', 'ReportOtController@exportPdf')->name('reportot_exportPdf');
Route::get('reportot/totalizarindex', 'ReportOtController@totalizarindex')->name('reportot_totalizarindex');
Route::get('reportot/listardtedet', 'ReportOtController@listardtedet')->name('reportot_listardtedet');

/*RUTAS OT*/
Route::get('otaprobar', 'OtAprobarController@index')->name('otaprobar');
Route::get('otaprobar/otaprobarpage', 'OtAprobarController@otaprobarpage')->name('otaprobarpage');
Route::post('otaprobar/aprobar', 'OtAprobarController@aprobar')->name('aprobar_otaprobar');
Route::post('otaprobar/rechazar', 'OtAprobarController@rechazar')->name('rechazar_otaprobar');

/*RUTAS APROBAR ITEM OT*/
Route::get('otitemenvprogprod', 'OtItemEnvProgProdController@index')->name('otitemenvprogprod');
Route::get('otitemenvprogprodpage', 'OtItemEnvProgProdController@otitemenvprogprodpage')->name('otitemenvprogprodpage');
Route::post('otitemenvprogprod/aprobar', 'OtItemEnvProgProdController@aprobar')->name('aprobar_otitemenvprogprod');
Route::post('otitemenvprogprod/rechazar', 'OtItemEnvProgProdController@rechazar')->name('rechazar_otitemenvprogprod');
Route::post('otitemenvprogprod/calcularPeso', 'OtItemEnvProgProdController@calcularPeso')->name('calcularPeso_otitemenvprogprod');


/*RUTAS PROGRAMAR ITEM OT*/
Route::get('otitemprogramacion', 'OtItemProgramacionController@index')->name('otitemprogramacion');
Route::get('otitemprogramacionpage', 'OtItemProgramacionController@otitemprogramacionpage')->name('otitemprogramacionpage');
Route::post('otitemprogramacion/aprobar', 'OtItemProgramacionController@aprobar')->name('aprobar_otitemprogramacion');
Route::post('otitemprogramacion/rechazar', 'OtItemProgramacionController@rechazar')->name('rechazar_otitemprogramacion');
Route::post('otitemprogramacion/cerraropdet', 'OtItemProgramacionController@cerraropdet')->name('cerraropdet_otitemprogramacion');

// Seguimiento de Órdenes de Producción (para el programador)
Route::get('op/seguimiento',                  'OpSeguimientoController@index')->name('op_seguimiento');
Route::get('op/seguimientopage',              'OpSeguimientoController@page')->name('op_seguimiento_page');

Route::get('trazabilidaddocumento',           'TrazabilidadDocumentoController@index')->name('trazabilidaddocumento');
Route::get('trazabilidaddocumento/buscar',    'TrazabilidadDocumentoController@buscar')->name('trazabilidaddocumento_buscar');
Route::get('op/{op_id}/etapas-detalle',       'OpSeguimientoController@etapasDetalle')->name('op_etapas_detalle');

/*RUTAS MAQUINAGRUPO*/
Route::get('maquinagrupo', 'MaquinaGrupoController@index')->name('maquinagrupo');
Route::get('maquinagrupopage', 'MaquinaGrupoController@maquinagrupopage')->name('maquinagrupopage');
Route::get('maquinagrupo/crear', 'MaquinaGrupoController@crear')->name('crear_maquinagrupo');
Route::post('maquinagrupo', 'MaquinaGrupoController@guardar')->name('guardar_maquinagrupo');
Route::get('maquinagrupo/{id}/editar', 'MaquinaGrupoController@editar')->name('editar_maquinagrupo');
Route::put('maquinagrupo/{id}', 'MaquinaGrupoController@actualizar')->name('actualizar_maquinagrupo');
Route::delete('maquinagrupo/{id}', 'MaquinaGrupoController@eliminar')->name('eliminar_maquinagrupo');

/*RUTAS MAQUINA*/
Route::get('maquina', 'MaquinaController@index')->name('maquina');
Route::get('maquinapage', 'MaquinaController@maquinapage')->name('maquinapage');
Route::get('maquina/crear', 'MaquinaController@crear')->name('crear_maquina');
Route::post('maquina', 'MaquinaController@guardar')->name('guardar_maquina');
Route::get('maquina/{id}/editar', 'MaquinaController@editar')->name('editar_maquina');
Route::put('maquina/{id}', 'MaquinaController@actualizar')->name('actualizar_maquina');
Route::delete('maquina/{id}', 'MaquinaController@eliminar')->name('eliminar_maquina');

/*RUTAS ATRIBUTO*/
Route::get('atributo', 'AtributoController@index')->name('atributo');
Route::get('atributopage', 'AtributoController@atributopage')->name('atributopage');
Route::get('atributo/crear', 'AtributoController@crear')->name('crear_atributo');
Route::post('atributo', 'AtributoController@guardar')->name('guardar_atributo');
Route::get('atributo/{id}/editar', 'AtributoController@editar')->name('editar_atributo');
Route::put('atributo/{id}', 'AtributoController@actualizar')->name('actualizar_atributo');
Route::delete('atributo/{id}', 'AtributoController@eliminar')->name('eliminar_atributo');

/*RUTAS OPERARIO*/
Route::get('operario', 'OperarioController@index')->name('operario');
Route::get('operariopage', 'OperarioController@operariopage')->name('operariopage');
Route::get('operario/crear', 'OperarioController@crear')->name('crear_operario');
Route::post('operario', 'OperarioController@guardar')->name('guardar_operario');
Route::get('operario/{id}/editar', 'OperarioController@editar')->name('editar_operario');
Route::put('operario/{id}', 'OperarioController@actualizar')->name('actualizar_operario');
Route::delete('operario/{id}', 'OperarioController@eliminar')->name('eliminar_operario');


/*RUTAS ETAPAS DE PRODUCCION*/
Route::get('etapaprod', 'EtapaProdController@index')->name('etapaprod');
Route::get('etapaprodpage', 'EtapaProdController@etapaprodpage')->name('etapaprodpage');
Route::get('etapaprod/crear', 'EtapaProdController@crear')->name('crear_etapaprod');
Route::post('etapaprod', 'EtapaProdController@guardar')->name('guardar_etapaprod');
Route::get('etapaprod/{id}/editar', 'EtapaProdController@editar')->name('editar_etapaprod');
Route::put('etapaprod/{id}', 'EtapaProdController@actualizar')->name('actualizar_etapaprod');
Route::delete('etapaprod/{id}', 'EtapaProdController@eliminar')->name('eliminar_etapaprod');

/*RUTAS FASES POR AREA PRODUCTIVA POR SUCURSAL*/
Route::get('areaproduccionsucetapaprod', 'AreaProduccionSucEtapaProdController@index')->name('areaproduccionsucetapaprod');
Route::get('areaproduccionsucetapaprodpage', 'AreaProduccionSucEtapaProdController@areaproduccionsucetapaprodpage')->name('areaproduccionsucetapaprodpage');
Route::post('areaproduccionsucetapaprod/guardar', 'AreaProduccionSucEtapaProdController@guardar')->name('guardar_areaproduccionsucetapaprod');
Route::get('areaproduccionsucetapaprod/{id}/editar', 'AreaProduccionSucEtapaProdController@editar')->name('editar_areaproduccionsucetapaprod');
Route::put('areaproduccionsucetapaprod/{id}', 'AreaProduccionSucEtapaProdController@actualizar')->name('actualizar_areaproduccionsucetapaprod');
Route::get('areaproduccionsucetapaprod/sucetapaprodpage', 'AreaProduccionSucEtapaProdController@sucetapaprodpage')->name('sucetapaprodpage');
Route::post('areaproduccionsucetapaprod/guardarordenetapaprod', 'AreaProduccionSucEtapaProdController@guardarordenetapaprod')->name('guardarordenetapaprod_areaproduccionsucetapaprod');
// Bodegas de inventario por etapa de producción
Route::get('areaproduccionsucetapaprod/{id}/bodegas', 'AreaProduccionSucEtapaProdController@listarBodegas')->name('listar_bodegas_apsucetapaprod');
Route::post('areaproduccionsucetapaprod/{id}/bodegas', 'AreaProduccionSucEtapaProdController@guardarBodega')->name('guardar_bodega_apsucetapaprod');
Route::delete('areaproduccionsucetapaprod/bodega/{id}', 'AreaProduccionSucEtapaProdController@eliminarBodega')->name('eliminar_bodega_apsucetapaprod');

/*RUTAS ACUERDO TECNICO ETAPAS DE PRODUCCION*/
Route::get('acuerdotecnicoetapaprod', 'AcuerdoTecnicoEtapaProdController@index')->name('acuerdotecnicoetapaprod');
Route::get('acuerdotecnicoetapaprodpage', 'AcuerdoTecnicoEtapaProdController@acuerdotecnicoetapaprodpage')->name('acuerdotecnicoetapaprodpage');
Route::get('acuerdotecnicoetapaprod/{id}/editar', 'AcuerdoTecnicoEtapaProdController@editar')->name('editar_acuerdotecnicoetapaprod');
Route::put('acuerdotecnicoetapaprod/{id}', 'AcuerdoTecnicoEtapaProdController@actualizar')->name('actualizar_acuerdotecnicoetapaprod');
// Endpoints AJAX usados por el modal de edición de etapas en otitemprogramacion
Route::get('acuerdotecnicoetapaprod/{id}/modal-data', 'AcuerdoTecnicoEtapaProdController@modalData')->name('acuerdotecnicoetapaprod_modal_data');
Route::post('acuerdotecnicoetapaprod/{id}/actualizar-ajax', 'AcuerdoTecnicoEtapaProdController@actualizarAjax')->name('acuerdotecnicoetapabrod_actualizar_ajax');

// CRUD AJAX para campos adicionales por etapa de producción (EtapaProdCampo)
Route::get('etapaprodcampo/{apsucetapaprod_id}/listar', 'EtapaProdCampoController@listar')->name('etapaprodcampo_listar');

/*RUTAS CONTROL DE CALIDAD — Catálogo de parámetros CC*/
Route::get('ccparam_apsucetapaprod/{apsucetapaprod_id}/listar',     'CcParamApsucetapaprodController@listar')->name('ccparam_apsucetapaprod_listar');
Route::get('ccparam_apsucetapaprod/{apsucetapaprod_id}/disponibles','CcParamApsucetapaprodController@listarDisponibles')->name('ccparam_apsucetapaprod_disponibles');
Route::post('ccparam_apsucetapaprod',                               'CcParamApsucetapaprodController@guardar')->name('ccparam_apsucetapaprod_guardar');
Route::put('ccparam_apsucetapaprod/{id}',                           'CcParamApsucetapaprodController@actualizar')->name('ccparam_apsucetapaprod_actualizar');
Route::delete('ccparam_apsucetapaprod/{id}',                        'CcParamApsucetapaprodController@eliminar')->name('ccparam_apsucetapaprod_eliminar');

Route::get('ccparam',              'CcParamController@index')->name('ccparam');
Route::get('ccparampage',          'CcParamController@ccparampage')->name('ccparampage');
Route::get('ccparam/crear',        'CcParamController@crear')->name('crear_ccparam');
Route::post('ccparam',             'CcParamController@guardar')->name('guardar_ccparam');
Route::get('ccparam/{id}/editar',  'CcParamController@editar')->name('editar_ccparam');
Route::put('ccparam/{id}',         'CcParamController@actualizar')->name('actualizar_ccparam');
Route::delete('ccparam/{id}',      'CcParamController@eliminar')->name('eliminar_ccparam');

/*RUTAS CONTROL DE CALIDAD — REGISTRO DE MUESTRAS*/
Route::get('ccregistmuestra',                              'CcRegistMuestraController@index')->name('ccregistmuestra');
Route::get('ccregistmuestrapage',                          'CcRegistMuestraController@ccregistmuestrapage')->name('ccregistmuestrapage');
Route::get('ccregistmuestra/listaropdetregprod',           'CcRegistMuestraController@listaropdetregprod')->name('listaropdetregprod_ccregistmuestra');
Route::get('listaropdetregprodpage_ccregistmuestra',       'CcRegistMuestraController@listaropdetregprodpage')->name('listaropdetregprodpage_ccregistmuestra');
Route::get('ccregistmuestra/crear/{opdetregprod_id}',      'CcRegistMuestraController@crear')->name('crear_ccregistmuestra');
// Rutas del supervisor CC — controlador separado, prefijo independiente para evitar conflictos de menú
Route::get('ccmuestrasuper',                               'CcRegistMuestraSupervisarController@index')->name('supervisar_ccregistmuestra');
Route::get('ccmuestrasuperpage',                           'CcRegistMuestraSupervisarController@page')->name('supervisarpage_ccregistmuestra');
Route::post('ccregistmuestra',                             'CcRegistMuestraController@guardar')->name('guardar_ccregistmuestra');
Route::get('ccregistmuestra/{id}/ver',                     'CcRegistMuestraController@ver')->name('ver_ccregistmuestra');
Route::get('ccregistmuestra/{id}/etiqueta-compacta',       'CcRegistMuestraController@etiquetaCompacta')->name('etiqueta_compacta_ccregistmuestra');
Route::get('ccregistmuestra/{id}/etiqueta-completa',       'CcRegistMuestraController@etiquetaCompleta')->name('etiqueta_completa_ccregistmuestra');
Route::get('ccregistmuestra/verxopdetregprod/{id}',        'CcRegistMuestraController@verxopdetregprod')->name('verxopdetregprod_ccregistmuestra');
Route::post('ccregistmuestra/{id}/aprobar',                'CcRegistMuestraController@aprobar')->name('aprobar_ccregistmuestra');
Route::get('ccregistmuestra/{id}/editar',                  'CcRegistMuestraController@editar')->name('editar_ccregistmuestra');
Route::put('ccregistmuestra/{id}',                         'CcRegistMuestraController@actualizar')->name('actualizar_ccregistmuestra');
Route::post('ccregistmuestra/{id}/anular',                 'CcRegistMuestraController@anular')->name('anular_ccregistmuestra');
Route::post('ccregistmuestra/{id}/desbloquear',            'CcRegistMuestraController@desbloquear')->name('desbloquear_ccregistmuestra');
Route::get('ccregistmuestra/{id}/exportPdf',               'CcRegistMuestraController@exportPdf')->name('exportPdf_ccregistmuestra');
Route::post('ccmuestrasuper/{id}/actuar',                  'CcRegistMuestraSupervisarController@actuar')->name('supervisarActuar_ccregistmuestra');

// CC — Desbloqueo de muestras rechazadas
Route::get('ccdesbloqueo',                   'CcDesbloqueoController@index')->name('ccdesbloqueo');
Route::get('ccdesbloqueopage',               'CcDesbloqueoController@page')->name('ccdesbloqueopage');
Route::post('ccdesbloqueo/{id}/desbloquear', 'CcDesbloqueoController@desbloquear')->name('desbloquear_ccdesbloqueo');

/*RUTAS REPORTE MUESTRAS CC*/
Route::get('reportccmuestra',                'ReportccMuestraController@index')->name('reportccmuestra');
Route::get('reportccmuestrapage',            'ReportccMuestraController@page')->name('reportccmuestrapage');
Route::get('reportccmuestra/exportPdf',      'ReportccMuestraController@exportPdf')->name('reportccmuestra_exportPdf');
Route::get('reportccmuestra/totalizarindex', 'ReportccMuestraController@totalizarindex')->name('reportccmuestra_totalizarindex');

/*RUTAS REPORTE COBERTURA CC*/
Route::get('reportcoberturacc',                'ReportCoberturaccController@index')->name('reportcoberturacc');
Route::get('reportcoberturacc/page',           'ReportCoberturaccController@page')->name('reportcoberturacc_page');
Route::get('reportcoberturacc/exportPdf',      'ReportCoberturaccController@exportPdf')->name('reportcoberturacc_exportPdf');
Route::get('reportcoberturacc/totalizarindex', 'ReportCoberturaccController@totalizarindex')->name('reportcoberturacc_totalizarindex');

/*RUTAS REPORTE CC POR LOTE*/
Route::get('reportcclote',           'ReportCcLoteController@index')->name('reportcclote');
Route::get('reportcclote/consultar', 'ReportCcLoteController@consultar')->name('reportcclote_consultar');
Route::get('reportcclote/exportPdf', 'ReportCcLoteController@exportPdf')->name('reportcclote_exportPdf');

Route::post('etapaprodcampo',                           'EtapaProdCampoController@guardar')->name('etapaprodcampo_guardar');
Route::put('etapaprodcampo/{id}',                       'EtapaProdCampoController@actualizar')->name('etapaprodcampo_actualizar');
Route::delete('etapaprodcampo/{id}',                    'EtapaProdCampoController@eliminar')->name('etapaprodcampo_eliminar');

/*RUTAS PRODUCCION MOVIMIENTO ANTES DE PRODUCCION FINAL*/
Route::get('opdetregprodtemp/etapaprod', 'OpDetRegProdTempController@etapaprod')->name('opdetregprodtemp_etapaprod');

Route::get('opdetregprodtemp/selecetapaprod', 'OpDetRegProdTempController@selecetapaprod')->name('opdetregprodtemp_selecetapaprod');
Route::get('selecetapaprodpage', 'OpDetRegProdTempController@selecetapaprodpage')->name('selecetapaprodpage');
Route::get('opdetregprodtemp/set/{id}', 'OpDetRegProdTempController@setId')->name('opdetregprodtemp_set');
Route::get('opdetregprodtemp', 'OpDetRegProdTempController@index')->name('opdetregprodtemp');
Route::get('opdetregprodtemp/index01', 'OpDetRegProdTempController@index01')->name('opdetregprodtemp_index01');
Route::get('opdetregprodtemppage', 'OpDetRegProdTempController@opdetregprodtemppage')->name('opdetregprodtemppage');
Route::get('opdetregprodtemp/crearini/{id}/{updated_at}', 'OpDetRegProdTempController@crearini')->name('crearini_opdetregprodtemp');
Route::get('opdetregprodtemp/crear', 'OpDetRegProdTempController@crear')->name('crear_opdetregprodtemp');
Route::post('opdetregprodtemp', 'OpDetRegProdTempController@guardar')->name('guardar_opdetregprodtemp');
Route::get('opdetregprodtemp/{id}/editar', 'OpDetRegProdTempController@editar')->name('editar_opdetregprodtemp');
Route::put('opdetregprodtemp/{id}', 'OpDetRegProdTempController@actualizar')->name('actualizar_opdetregprodtemp');
Route::delete('opdetregprodtemp/opdetregprodtemp/{id}', 'OpDetRegProdTempController@eliminar')->name('eliminar_opdetregprodtemp');
Route::get('opdetregprodtemp/listaropdet', 'OpDetRegProdTempController@listaropdet')->name('opdetregprodtemp_listaropdet');
Route::get('opdetregprodtemp/listaropdetpage', 'OpDetRegProdTempController@listaropdetpage')->name('opdetregprodtemp_listaropdetpage');
Route::post('opdetregprodtemp/enviaraprob/{id}', 'OpDetRegProdTempController@enviaraprob')->name('opdetregprodtemp_enviaraprob');
Route::get('opdetregprodtemp/lotesorigen/{opdet_id}', 'OpDetRegProdTempController@lotesOrigen')->name('opdetregprodtemp_lotesorigen');

/*RUTAS PERSONA ETAPAS DE PRODUCCION*/
Route::get('personaetapaprod', 'PersonaEtapaProdController@index')->name('personaetapaprod');
Route::get('personaetapaprodpage', 'PersonaEtapaProdController@personaetapaprodpage')->name('personaetapaprodpage');
Route::get('personaetapaprod/{id}/editar', 'PersonaEtapaProdController@editar')->name('editar_personaetapaprod');
Route::put('personaetapaprod/{id}', 'PersonaEtapaProdController@actualizar')->name('actualizar_personaetapaprod');

/*RUTAS REGISTRO DE PRODUCCION*/
Route::get('etapasprodxpersona', 'EtapasProdxPersonaController@index')->name('etapasprodxpersona');
Route::get('etapasprodxpersonapage', 'EtapasProdxPersonaController@etapasprodxpersonapage')->name('etapasprodxpersonapage');

Route::get('op/exportPdf/{id}', 'OpController@exportPdf')->name('exportPdf_op');

Route::get('opdetregprodtempaprobsup/selecetapaprod', 'OpDetRegProdTempAprobSupController@selecetapaprod')->name('opdetregprodtempaprobsup_selecetapaprod');
Route::get('opdetregprodtempaprobsup/selecetapaprodpage', 'OpDetRegProdTempAprobSupController@selecetapaprodpage')->name('opdetregprodtempaprobsup_selecetapaprodpage');
Route::get('opdetregprodtempaprobsup/set/{id}', 'OpDetRegProdTempAprobSupController@setId')->name('opdetregprodtempaprobsup_set');
Route::get('opdetregprodtempaprobsup', 'OpDetRegProdTempAprobSupController@index')->name('opdetregprodtempaprobsup');
Route::get('opdetregprodtempaprobsup/index01', 'OpDetRegProdTempAprobSupController@index01')->name('opdetregprodtempaprobsup_index01');
Route::get('opdetregprodtempaprobsuppage', 'OpDetRegProdTempAprobSupController@opdetregprodtempaprobsuppage')->name('opdetregprodtempaprobsuppage');
Route::get('opdetregprodtempaprobsup/crearini/{id}/{updated_at}', 'OpDetRegProdTempAprobSupController@crearini')->name('crearini_opdetregprodtempaprobsup');
Route::get('opdetregprodtempaprobsup/crear', 'OpDetRegProdTempAprobSupController@crear')->name('crear_opdetregprodtempaprobsup');
Route::post('opdetregprodtempaprobsup', 'OpDetRegProdTempAprobSupController@guardar')->name('guardar_opdetregprodtempaprobsup');
Route::get('opdetregprodtempaprobsup/{id}/editar', 'OpDetRegProdTempAprobSupController@editar')->name('editar_opdetregprodtempaprobsup');
Route::put('opdetregprodtempaprobsup/{id}', 'OpDetRegProdTempAprobSupController@actualizar')->name('actualizar_opdetregprodtempaprobsup');
Route::delete('opdetregprodtempaprobsup/{id}', 'OpDetRegProdTempAprobSupController@eliminar')->name('eliminar_opdetregprodtempaprobsup');
Route::get('opdetregprodtempaprobsup/listaropdet', 'OpDetRegProdTempAprobSupController@listaropdet')->name('opdetregprodtempaprobsup_listaropdet');
Route::get('opdetregprodtempaprobsup/listaropdetpage', 'OpDetRegProdTempAprobSupController@listaropdetpage')->name('opdetregprodtempaprobsup_listaropdetpage');
Route::post('opdetregprodtempaprobsup/aprob/{id}', 'OpDetRegProdTempAprobSupController@aprob')->name('opdetregprodtempaprobsup_aprob');
Route::get('opdetregprodtempaprobsup/{id}/bodegas', 'OpDetRegProdTempAprobSupController@getBodegasParaTemp')->name('opdetregprodtempaprobsup_bodegas');
Route::get('opdetregprodtempaprobsup/etiqueta-bodega/{opdetregprod_id}', 'OpDetRegProdTempAprobSupController@etiquetaBodega')->name('opdetregprodtempaprobsup_etiqueta_bodega');
Route::get('opdetregprodtempaprobsup/etiqueta-etapa/{opdetregprod_id}', 'OpDetRegProdTempAprobSupController@etiquetaEtapa')->name('opdetregprodtempaprobsup_etiqueta_etapa');
/* Tarja de pallet (hoja carta) de un registro aprobado. Solo la emiten las
   etapas con areaproduccionsucetapaprod.imprime_tarja encendido. */
Route::get('opdetregprodtempaprobsup/tarja-pallet/{opdetregprod_id}', 'OpDetRegProdTempAprobSupController@tarjaPallet')->name('opdetregprodtempaprobsup_tarja_pallet');

// Dentro de tu grupo de rutas autenticadas
Route::group(['middleware' => ['auth']], function () {
    // ... tus rutas existentes ...
    
    // Rutas para búsqueda de datos de transporte
    Route::post('buscar-transportista', 'TransController@buscarTransportista')->name('buscar.transportista');
    Route::post('buscar-chofer', 'TransController@buscarChofer')->name('buscar.chofer');
    Route::post('validar-patente', 'TransController@validarPatente')->name('validar.patente');
});

Route::post('trans/buscarTransportista', 'TransController@buscarTransportista')->name('buscarTransportista');
Route::post('trans/buscarChofer', 'TransController@buscarChofer')->name('buscarChofer');
Route::post('trans/buscarPatente', 'TransController@buscarPatente')->name('buscarPatente');

/* ====================================================================
   ETAPA EXTERNA — planilla y etiquetas del proceso que se ejecuta fuera
   del sistema entre una etapa de produccion y la siguiente.
   Modulo independiente: se ancla solo en el lote (opdetregprod) y no
   interviene en el flujo de registro de produccion.
   ==================================================================== */
Route::get('etapaexterna', 'EtapaExternaController@index')->name('etapaexterna');
Route::get('etapaexterna/lote/{id}', 'EtapaExternaController@buscarLote')->name('etapaexterna_lote');
Route::post('etapaexterna/planilla', 'EtapaExternaController@guardarPlanilla')->name('etapaexterna_guardar_planilla');
Route::post('etapaexterna/etiqueta', 'EtapaExternaController@guardarEtiqueta')->name('etapaexterna_guardar_etiqueta');
Route::get('etapaexterna/planilla/{id}/imprimir', 'EtapaExternaController@imprimirPlanilla')->name('etapaexterna_imprimir_planilla');
Route::get('etapaexterna/etiqueta/{id}/imprimir', 'EtapaExternaController@imprimirEtiqueta')->name('etapaexterna_imprimir_etiqueta');
Route::get('etapaexterna/listado', 'EtapaExternaController@listado')->name('etapaexterna_listado');
Route::get('etapaexterna/listadopage', 'EtapaExternaController@listadopage')->name('etapaexterna_listadopage');

/* ====================================================================
   REGISTRO DE PRODUCCION POR LOTE — entrada rapida.
   El operario escribe el numero de lote y el sistema deduce la etapa y el
   item de la OP. Solo resuelve el camino: el registro lo sigue haciendo
   opdetregprodtemp, con todas sus validaciones.
   ==================================================================== */
/* ====================================================================
   RESERVA DE STOCK - apartar stock sin moverlo.
   El picking ya reserva, pero exige una nota de venta con el item cargado.
   Esto cubre lo que entro por OT libre o por carga de inventario y se quiere
   guardar para un cliente antes de que exista la venta.
   ==================================================================== */
/* ====================================================================
   REASIGNAR PRODUCCION - un lote fabricado para una nota de venta se entrega
   a otro cliente o a otra NV. Nada se borra: el vinculo con la NV que lo
   origino queda intacto y se registra el hecho nuevo.
   ==================================================================== */
/* ====================================================================
   SALDO POR PRODUCIR - explica el numero que ve el vendedor en la nota de
   venta: stock vendible - pendiente por despachar - reservado. Negativo =
   sobrevendido. No es para vendedores: tiene su propio permiso.
   ==================================================================== */
Route::get('reportsaldoproducir', 'ReportSaldoProducirController@index')->name('reportsaldoproducir');
Route::get('reportsaldoproducirpage', 'ReportSaldoProducirController@listadopage')->name('reportsaldoproducirpage');
Route::get('reportsaldoproducir/detalle/{producto_id}', 'ReportSaldoProducirController@detalle')->name('reportsaldoproducir_detalle');

Route::get('prodreasignacion', 'ProdReasignacionController@index')->name('prodreasignacion');
Route::get('prodreasignacionpage', 'ProdReasignacionController@listadopage')->name('prodreasignacionpage');
Route::get('prodreasignacion/consultar/{id}', 'ProdReasignacionController@consultar')->name('prodreasignacion_consultar');
Route::get('prodreasignacion/destinos/{producto_id}', 'ProdReasignacionController@destinos')->name('prodreasignacion_destinos');
Route::get('prodreasignacion/solicitudes/{id}', 'ProdReasignacionController@solicitudes')->name('prodreasignacion_solicitudes');
Route::post('prodreasignacion', 'ProdReasignacionController@guardar')->name('prodreasignacion_guardar');
Route::post('prodreasignacion/{id}/anular', 'ProdReasignacionController@anular')->name('prodreasignacion_anular');

Route::get('stockreserva', 'StockReservaController@index')->name('stockreserva');
Route::get('stockreservapage', 'StockReservaController@listadopage')->name('stockreservapage');
Route::get('stockreserva/stockproducto/{producto_id}', 'StockReservaController@stockProducto')->name('stockreserva_stockproducto');
Route::post('stockreserva', 'StockReservaController@guardar')->name('stockreserva_guardar');
Route::post('stockreserva/{id}/liberar', 'StockReservaController@liberar')->name('stockreserva_liberar');
// Trazabilidad: como se consumio una reserva, movimiento por movimiento
Route::get('stockreserva/{id}/traza', 'StockReservaController@traza')->name('stockreserva_traza');

Route::get('regprodlote', 'RegProdLoteController@index')->name('regprodlote');
Route::get('regprodlote/consultar/{id}', 'RegProdLoteController@consultar')->name('regprodlote_consultar');
Route::post('regprodlote/buscar', 'RegProdLoteController@buscar')->name('regprodlote_buscar');
// Corregir un registro rechazado por el supervisor (valida que sea del propio usuario)
Route::get('regprodlote/corregir/{id}', 'RegProdLoteController@corregir')->name('regprodlote_corregir');
/* Primera etapa de una OP: no hay lote de origen que escribir, asi que se entra
   por el item de la OP. El metodo revalida etapa, acceso y saldo. */
Route::get('regprodlote/iniciar/{opdet_id}', 'RegProdLoteController@iniciar')->name('regprodlote_iniciar');
/* Pagina del DataTable de primeras etapas. Va con datatables()->query(), asi que
   el LIMIT, el ORDER BY y la busqueda se resuelven DENTRO de MySQL: solo se
   traen a PHP las filas de la pagina que se esta mostrando. */
Route::get('regprodlote/opspagina', 'RegProdLoteController@opsPorIniciarPage')->name('regprodlote_opspagina');

/* ---------------------------------------------------------------------------
   APROBAR REGISTRO DE PRODUCCION x LOTE — todas las etapas del usuario en una
   sola pantalla, con filtros. Solo consulta: aprobar y rechazar siguen yendo a
   opdetregprodtempaprobsup/aprob/{id}, que es donde vive esa logica.
   --------------------------------------------------------------------------- */
Route::get('aprobregprodlote', 'AprobRegProdLoteController@index')->name('aprobregprodlote');
Route::get('aprobregprodlotepage', 'AprobRegProdLoteController@page')->name('aprobregprodlotepage');
// Lo ultimo aprobado, con su numero de lote: al cerrar el aviso ese numero se perdia
Route::get('aprobregprodlote/ultimos', 'AprobRegProdLoteController@ultimos')->name('aprobregprodlote_ultimos');
// Rechazos sin corregir de SUS etapas: regprodlote solo le muestra a cada operario los suyos
Route::get('aprobregprodlote/rechazados', 'AprobRegProdLoteController@rechazados')->name('aprobregprodlote_rechazados');
