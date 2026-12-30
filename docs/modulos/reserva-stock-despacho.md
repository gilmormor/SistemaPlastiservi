# Reserva de stock, reasignación de producción y despacho mixto

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Reserva de stock, reasignación de producción y despacho mixto (nov. 2026)

Tres piezas que resuelven lo mismo desde ángulos distintos: **el stock de una bodega no es lo que se puede vender**.

| Ruta | Descripción |
|------|-------------|
| `stockreserva` | Apartar stock para un cliente o una NV **sin mover nada** (reserva blanda; el picking es la dura) |
| `prodreasignacion` | Entregar la producción de una NV a otra. Parcial: de 600 se pueden dar 400 |
| `reportsaldoproducir` | Explica el número que ve el vendedor en la NV. Permiso `reporte-saldo-por-producir` (id 630), menú 244 |

### Tres números distintos, no confundirlos

- **Stock** — lo que hay en la bodega.
- **Libre** (`StockReserva::libreEnBodegaProducto`) — lo que no tiene dueño: stock − reservas − producción entregada y no retirada. Responde *"¿puedo reservar aquí?"*.
- **Puede tomar** (`StockReserva::disponibleParaNvdet`) — lo que **ese ítem** puede sacar: stock − comprometido con **otros**. Lo propio (su reserva, el lote que le asignaron) sí lo puede retirar.

> **Ojo al sumar el libre de varias bodegas:** `libreEnBodegaProducto` descuenta el pendiente de entrega completo en **cada** bodega donde el lote tenga existencia. Para decidir una reserva es prudente, pero sumarlo cuenta el mismo compromiso dos veces. `ReportSaldoProducirController` lo calcula aparte, pesando cada lote una vez.

### La producción fabricada para una NV es de ese ítem (corregido 07/12/2026)

**Ninguno de los tres números descuenta lo fabricado contra otra nota de venta.**
`libreEnBodegaProducto()` y `disponibleParaNvdet()` restan reservas
(`stockreserva`) y reasignaciones (`ProdReasignacion`), pero **no** la producción
atada por `invmovdet_opdetregprod.notaventadetalle_id` / `invmovdetnvdet`.

Caso real reproducido en pantalla: lote 12, **300 unidades del producto 4565**
fabricadas para el ítem **80908** de la NV **36046**. Otro cliente, con la NV
**35727**, las vio como disponibles en `despachosol`, hizo la solicitud y **las pasó
a Picking** — `invmovdet` **733326** (−300 de Bodega) y **733327** (+300 a Picking)—
**sin ninguna fila en `invmovdetnvdet` ni en `invmovdet_opdetregprod`**: el material
salió y además **perdió el rastro del lote 12**.

Los cuatro pasos del circuito fallan por la misma raíz, y por eso se arreglan juntos:

| Paso | Qué lo deja pasar |
|---|---|
| la pantalla muestra 300 | `disponibleParaNvdet()` no descuenta la producción ajena |
| deja teclear hasta 300 | sin lotes el campo no es readonly |
| **`guardar()` no valida** | `validarLotesVsStockBodega()` **solo actúa si vienen lotes** |
| el picking no bloquea | su bloqueo duro pregunta a `disponibleParaNvdet()` |

- **El cálculo ya existe resuelto** en `ReportInvStockController::comprometido()`
  (producción con dueño + reservas + reasignaciones, menos las salidas por
  `invmovdet_bodsoldesp`, acotado con `min(..., stock)`). **No escribir una segunda
  versión**: hay que extraerlo a un solo sitio y que el reporte lo consuma.
- **La restricción tiene que ser blanda:** `prodreasignacion` traslada el material a
  otra NV o a otro cliente y `stockreserva/{id}/liberar` suelta una reserva. **Restar
  en `libreEnBodegaProducto()` rompe `StockReservaController@guardar`** y cierra esa
  puerta: el descuento va en `disponibleParaNvdet()`.
- **Señal de doble descuento:** si al **dueño** del lote le baja su propio disponible,
  se está restando dos veces (el mismo material puede estar ya contado por una
  reserva, una reasignación, lo despachado o su copia en Picking).
**Lo corregido el 07/12/2026, en dos piezas independientes:**

**Pieza 0 — `despachosol/form.blade.php`: el stock real es el techo.** Se añadió
`min(lo calculado, invbodegaproducto.stock)` en el camino **con** fabricación, que es
el `min()` que ese mismo archivo ya hacía en el camino **sin** fabricación. Además el
stock real se reparte entre los lotes en FIFO y el lote que se queda sin respaldo en
bodega se oculta: **acotar solo el total no bastaba**, porque el campo de la bodega es
readonly y su valor es la suma de las filas de abajo. Medido: de ofrecer 300 con la
bodega en 0 pasó a ofrecer 0, y con 300 reales sigue ofreciendo 300.
**No se tocó `formedit.blade.php`**: allí el mismo `min` haría desaparecer lo que la
solicitud ya tiene tomado (el material ya salió de la bodega), y hay que sumarle antes
lo ya pedido por esa misma solicitud. Pendiente, con su propia prueba.

**Pieza 1 — `StockReserva::comprometidoPorProduccionAjena()`**, restado **solo en
`disponibleParaNvdet()`**. No se resta en `libreEnBodegaProducto()` a propósito: esa es
la que valida `StockReservaController@guardar`, y restarla allí impediría apartar el
material para otro cliente, que es una de las vías para liberarlo.
Medido con 300 en bodega: el **dueño sigue viendo 300**, el **ajeno ve 0** y el libre
sigue en 300. Barrido sobre las **453** bodegas-producto con stock de la base: **453
sin cambio** y **ningún dueño pierde lo suyo**.

**Trampa que costó una vuelta:** la consulta de "salidas sin dueño" (el paso 2 de
`ReportInvStockController::comprometido()`) debe mirar **solo movimientos negativos**.
`invmovdet_bodsoldesp` registra **las dos patas** del traspaso, y en la bodega de
destino la fila es **positiva**: sumándola, el comprometido se infla y **el propio
dueño se queda sin su material** (caso medido: bp 41022, el movimiento 733327 de +300
sin dueño dejaba al ítem 80908 con 0 de sus 300). Una entrada sin dueño es material de
nadie y no compromete nada.

## Dónde se puede tomar material de otro dueño (y dónde no)

Lo corrigió el usuario el 07/12/2026, y hay que tenerlo claro antes de "tapar huecos"
donde no los hay: **solo puede robar material la pantalla donde se ELIGE de qué bodega
y cuánto**. Las demás ejecutan lo ya decidido.

| Pantalla | ¿Se elige de bodega? | Estado |
|---|---|---|
| `despachosol/form` (crear solicitud) | sí | acotado al disponible + recorte de servidor |
| `despachosol/formedit` (editar) | sí | acotado (07/12/2026), sumando lo que esa misma solicitud ya tiene tomado |
| `despachoord/form` (crear orden) | sí, la fila sin picking | acotado al disponible (07/12/2026) |
| `despachoord/formedit` (editar) | sí | acotado (07/12/2026), sumando lo que esa misma orden ya tiene asignado |
| `picking/form` | sí | único bloqueo duro de servidor (`PickingController@...`) + `data-max-tomar` |
| `despachoordrec/form` | entra material, no sale | no aplica |
| `otnv/form`, `otnv/formedit` | **no**: el input está comentado, solo informa | no aplica (muestra bruto) |
| `dteguiadesp/.../crear` | **no**: la guía es idéntica a la orden | no aplica |
| `dtefactura/crear` desde guía | **no toca inventario** | no aplica |

La guía **sí descuenta el stock** (es la que hace la salida), pero toma
`despachoorddet_invbodegaproducto`: lo que descuenta ya viene validado por la orden.
Sus `validarExistenciaStock()` y `existencia()` solo sirven para avisar "Sin Stock".
En `DteFacturaController` el bloque de inventario entra solo con
`!is_null($request->id)` y `pantalla_origen == 1` -el camino de la **factura directa**,
la que sustituye a la guía- y también toma lo de la orden; su propio comentario lo dice:
*"SI NO TIENE ID DE ORDEN DE DESPACHO ESO QUIERE DECIR QUE NO SE DEBE HACER NADA CON EL
INVENTARIO"*.

Queda fuera de este mapa lo que mueve inventario por su cuenta y sin dueño de por medio
(`InvEntSalController`, `InvBodPesajeaBodProdTermController`, ajustes y traslados): ahí
la decisión es del operador, no un robo entre notas de venta.

### Las dos pantallas de edición: lo que NO se puede hacer igual que en crear

Al editar, el techo es **el stock de la bodega MAS lo que ese mismo documento ya tiene
tomado ahí**: ese material está fuera del stock por su culpa y vuelve si se baja la
cantidad. Sin sumarlo, abrir el editar hace desaparecer lo que el propio documento había
apartado.

Dos trampas medidas el 07/12/2026:

- **`cantex` no suma al techo.** En la solicitud, `cant` es lo que salió del stock y
  `cantex` lo pedido con el check "no usar Stock", que por definición no salió. El input
  sí precarga `cant + cantex` (ahí se muestra el total pedido), pero el techo solo puede
  usar `cant`.
- **Un cero borra datos.** En `despachoord/formedit` el input solo se precarga dentro de
  `@if ($aux_stock > 0 or $stadespsinstock == 1)`: si el techo deja el stock en 0, la
  cantidad que la orden tenía no se dibuja y se pierde al guardar. Por eso el resultado
  nunca baja de lo ya asignado, y en la solicitud el reparto por lotes tiene como piso lo
  guardado de ese lote en esa bodega, sin ocultar ningún lote.

Comprobado sobre los documentos desde septiembre: **4.743 filas de orden y 5.044 de
solicitud, ninguna pierde lo que tiene asignado** y ninguna cambia el número que mostraba.

- Decisión pendiente del usuario: si **otro ítem del mismo cliente** puede tomar lo
  fabricado para su hermano. Hoy **no** puede: el descuento es estricto por
  `notaventadetalle_id` — se traslada con `prodreasignacion`.

### Doble descuento del lote: `cant_lote` ya resta lo que salió (07/12/2026)

`cant_lote` es el **neto** de los movimientos del lote en esa bodega, así que lo que ya
salió por el picking **ya está restado ahí**. Restar además su asignación en
`despachosoldet_opdetregprod` descontaba dos veces el mismo material.

Caso medido: el lote 12 tenía 200 unidades en bodega y una solicitud anterior de 100 ya
despachada. La pantalla mostraba el lote con **100** y las otras 100 aparecían como una
fila de material **sin lote**, porque el disponible del ítem (200, correcto) menos los
lotes (100) dejaba 100 sueltos.

`cant_despachada` ahora cuenta solo las asignaciones **cuyo picking todavía no se
ejecutó**, las que siguen dentro de la bodega. Aplicado en `form.blade.php` y
`formedit.blade.php` de la solicitud.

**Dato que cuesta encontrar:** la salida de la bodega de ORIGEN no se registra en
`invmovdet_bodsoldesp`; ahí solo quedan las patas de la bodega de **picking** (la entrada
y su posterior salida). Por eso el picking se detecta por la existencia de esas filas y
no por la bodega del movimiento. La salida de origen sí cuelga de `invmovdetnvdet` y
`invmovdet_opdetregprod`, que es lo que suma `cant_lote`.

### La bodega de Picking solo cuando tiene algo (07/12/2026)

En la orden de despacho, la bodega de Picking (`invbodega.tipo = 1`, la que se ve como
"SolDe") se dibujaba siempre, aunque no hubiera picking para ese ítem: una fila con 0 al
lado de las bodegas reales.

- **No basta con que exista la clave** en `$arrayBodegasPicking`:
  `llenarArrayBodegasPickingSolDesp()` la crea para CADA bodega de la solicitud aunque el
  picking no se haya hecho, con `stock = 0`. Lo que decide es que ese stock sea > 0.
- **Al editar** no se puede ocultar sin más: una fila puede tener **cantidad asignada** y
  stock 0 (orden ya despachada). Se oculta solo si no tiene ni stock ni cantidad.

### La precarga que borraba cantidades en la orden en edición (07/12/2026)

`despachoord/formedit.blade.php` envuelve la precarga del input en
`@if ($aux_stock > 0 or $stadespsinstock == 1)`. En una orden ya despachada el picking
está consumido, `$aux_stock` vale 0 y la cantidad **no se dibujaba**: el input es el único
que la envía, así que abrir a editar y guardar la perdía. Ahora la precarga entra también
cuando la orden ya tiene cantidad asignada en esa bodega.

Medido sobre las **47.792 órdenes no anuladas**: de **73.514** filas de bodega con
cantidad asignada, **65.638 (89 %)** llegaban con `value=0` — 46.944 de picking y 18.694
de bodegas normales. No es daño ya ocurrido, es alcance potencial: ver el punto siguiente.

### Pendiente de decidir: la pantalla de editar órdenes está huérfana

`Route::get('despachoord/{id}/editar')` funciona y `editar()` solo comprueba el permiso
-no bloquea una orden ya despachada o facturada-, pero **ningún listado en uso ofrece el
botón**. El único que enlaza a `editar_despachoord` es
`resources/views/despachoord/index_sin_datatable_servidor.blade.blade.php`, una vista
vieja fuera de uso: el controlador devuelve `despachoord.index`, que no tiene el enlace.

Por eso el fallo de la precarga pasó inadvertido pese a afectar al 89 % de las filas: a
esa pantalla solo se llega escribiendo la URL.

**Hay que decidir una de las dos:** o se le pone el botón en el listado actual -y
entonces hace falta revisar qué debería bloquear `editar()` para una orden ya despachada
o con guía emitida-, o se borra la vista vieja para que nadie la reviva. Mientras no se
decida, la ruta sigue abierta a quien escriba la URL.

### Despacho mixto: lote + stock sin lote en el mismo ítem

`despachosoldet_opdetregprod` guarda **de qué bodega** sale cada fila y admite **`opdetregprod_id` NULL** (migración `2026_11_26_120000`). La fila nula es material cargado a mano en el inventario, que no viene de producción: se despacha sin trazabilidad de lote porque no la tiene.

- En `despachosol/form` y `formedit` aparece como una fila más, **"Sin lote"**, dentro de la tabla de lotes. El campo de la bodega sigue siendo la suma de las filas de abajo.
- **Los arrays del formulario se alinean por posición** (`opdetregprod_id[]`, `invbp[]`, `nvdet_id[]`, `cant[]`, `cantkg[]`). Si una fila no emite los cinco, la cantidad tecleada se le asigna a otro lote.
- **Al leer esa tabla hay que filtrar `whereNotNull('opdetregprod_id')`** en todo lo que trate las filas como lotes: mover inventario, copiar a la OD, validar CC. `verificarCadenaDespacho(int)` revienta con NULL.
- **Si un ítem no tiene ningún lote** (pidió solo stock libre), no filtrar las bodegas por lote: `whereIn` sobre una lista vacía no devuelve ninguna y el ítem no se podría despachar.

### Las cuatro vías que ofrecen una bodega a un ítem en fabricación

Un ítem con `requiere_fabricacion = 1` solo muestra bodegas si alguna vía encuentra material suyo; si no, dice *"En proceso de fabricacion"*. Las tres primeras son consultas de `invmovdet` (lo fabricado para su NV, lo que ya pasó por una solicitud, y lo reasignado desde otra NV u OT).

La **cuarta vía** es el **stock reservado a su nombre** (`StockReserva::bodegasReservadasParaNvdet`). Hace falta porque un producto que se fabrica a medida pero cuyo stock entró por inventario —ajustes, entradas manuales— **no tiene ningún lote**, y sin lote no hay nada que reasignarle: quedaba bloqueado aunque hubiera material en bodega apartado para él.

- **Solo entra cuando las otras tres vuelven vacías**, y **solo lo reservado**: el stock libre no se ofrece. Crear la reserva es un acto deliberado y esa es la decisión que habilita despachar algo que se fabrica a medida.
- La fila **"Sin lote"** exigía `count($lotesRow)` —nació como complemento de una bodega con lotes—. Se le añadió la excepción `es_reserva`; **no quitar esa condición a secas**: haría aparecer la fila en cualquier bodega de producción con los lotes agotados.
- En **`formedit`** entran además las **bodegas que la solicitud ya usa**, con tope en lo ya pedido. Sin eso, anular la reserva después de crear la solicitud hacía desaparecer la bodega y al Actualizar se perdía todo: quedaba cantidad sin bodega ni trazabilidad.
- El tope lo aplica **la pantalla, no el servidor**. Validarlo en `guardar()` exigiría saber de qué vía salió cada fila, y una regla adivinada rompe el caso legítimo de pedir solo el stock libre de una bodega que sí tiene lotes.
- Una reserva con el **ítem NV equivocado** (en `stockreserva` se escribe el id del *detalle*, y es fácil poner el de la NV) solo funciona si además lleva `cliente_id`.

### La regla que se repite en todo el circuito

Ocho recorridos movían **solo los lotes y se saltaban el resto** (`continue`). Con un ítem mixto el sobrante salía de la bodega y no entraba en ningún lado: se perdía del inventario. Corregido en los dos sentidos de solicitud, orden de despacho, anulación de guía, anulación de factura y liberación de picking. **Si se añade un recorrido nuevo por lote, aplicar el mismo patrón:** repartir entre los lotes y mover el sobrante al final.

Además, un lote repartido en dos bodegas se movía **dos veces**: cada bodega recorría todos los lotes del ítem.

### Picking

- El campo frena en lo que esa NV **puede tomar** (no en el libre a secas: eso dejaría a un cliente sin poder sacar el lote que se le entregó). Atributo `data-max-tomar` → `sumbod()` en `general.js`; sin el atributo, nada cambia.
- Lo valida también el servidor, **antes de escribir ningún movimiento**: `PickingController@guardar` **no abre transacción**, abortar a mitad deja movimientos hechos.
- **Al liberar:** lo que viene de un lote vuelve a su **bodega de origen**; lo que no, a **Pesaje** (tipo 6), que es la norma de producción. Decidido así el 2026-11-26: el material se tomó de una bodega concreta y volver ahí es deshacer el movimiento tal cual fue.

### Al cerrar una solicitud despachada a medias

`cerrarsoldesp` ajusta `cantsoldesp` **y** el detalle por lote, recortando en el mismo orden en que se despacha (lotes primero, sobrante al final). Sin ese ajuste el lote seguía contando como tomado material ya devuelto, y esas unidades quedaban bloqueadas para siempre.

### Estado derivado, no guardado

Las reasignaciones no marcan "consumida": se deduce de `entregado − tomado`. La solicitud de despacho va y vuelve (se devuelve a edición, se anula, se modifica) y un estado grabado a mano se desincroniza en la primera vuelta. Mismo criterio que `destinosLote()` en Etapa Externa.

### Buscar el producto: nunca por cada tecla

En `stockreserva` el campo `#producto_idPxP` escuchaba `input` y consultaba el servidor **por cada dígito** (escribir `2069` = cuatro consultas, y la respuesta más lenta podía pisar la del código final). Ahora consulta en `change` (al salir del campo) y con **Enter**.

**Al quitar `input` queda al descubierto algo que aplica a las ~50 pantallas con ese campo:** al aceptar en el modal de búsqueda, `general.js` escribe el código con `.val()`, que **no dispara ningún evento**. Si una pantalla depende de un handler para consultar, hay que escuchar también el click de `#aceptarmbp` — agregando el oyente desde el js de esa pantalla, **sin tocar `general.js`**.

---

## El reporte de stock no mostraba las reservas (09/12/2026)

`reportinvstock` tiene dos columnas nuevas de esta rama, **Comprom.** y **Libre**, que
salen de `ReportInvStockController::comprometido()`. Esa función **no existe en la rama
de producción** (allí el controlador tiene 99 líneas y solo `index`, `reportinvstockpage`,
`exportPdf` y `totalizarindex`), igual que `StockReserva` y `ProdReasignacion`. Lo que sí
llega a producción con el merge son `index.blade.php`, `listado.blade.php` e `index.js`.

Suma cuatro fuentes de compromiso, en este orden: **1)** entradas con dueño, **2)** las
salidas que el paso 1 no ve, **3)** las reservas a mano de `stockreserva`, **4)** lo
entregado por una reasignación.

### Una guarda del paso 2 se saltaba los pasos 3 y 4

Entre el paso 1 y el 2 había un `if (!count($aux_filas)) return [];`. Está ahí por un
motivo real: el paso 2 arma `... IN ($aux_lista)` con los ids del paso 1, y con la lista
vacía queda `IN ()`, que en MySQL es **error de sintaxis** — tumbaría la grilla, los
totales y el PDF a la vez, porque los tres llaman a `agregarComprometido()`.

El problema es que ese `return` se llevaba por delante los pasos 3 y 4. Resultado: **las
reservas solo se veían si la bodega filtrada tenía, además, producción con dueño**, que es
justo lo contrario de lo que dice el comentario del paso 3 ("una bodega-producto puede
tener reservas sin haber pasado nunca por producción").

Caso medido: producto 737, bodega 3 (Cañería, **sucursal 2**), dos reservas vivas por
14.000. Las dos únicas entradas con dueño de la base están en bodegas de la **sucursal 1**,
así que al filtrar la sucursal 2 el paso 1 no devolvía nada y se mostraba Comprom. 0 /
Libre 15.300 en vez de 14.000 / 1.300. Con sucursal 1+2+3 sí aparecía, lo que delataba el
camino.

**Arreglo:** no se quita la guarda, se **condiciona el paso 2** (`if (count($aux_ibps))`)
y se sigue a los pasos 3 y 4, que ya estaban escritos para crear la clave cuando no existe.

> **Trampa general:** una guarda puesta para proteger **un** paso, si es un `return`, se
> lleva también los que vienen detrás. Al añadir un paso al final de una función hay que
> mirar de qué se sale antes.

### Las reservas no conocían los filtros de la pantalla

Segundo hueco, encontrado al revisar el primero. Los pasos 1 y 2 aplican los tres filtros
del reporte (sucursal, tipo de bodega, bodega) sobre `invmovdet`. Los pasos 3 y 4 **no**:
`StockReserva::reservadoPorBodegaProducto()` y `ProdReasignacion::ibpsConReasignacionVigente()`
leen de toda la base, porque el modelo no sabe qué tiene puesto la pantalla.

- **Por bodega-producto no se nota:** solo se usan las claves de las filas que se muestran.
- **Agrupado por producto sí:** `agregarComprometido()` suma todas las bodegas de ese
  producto, así que cargaba una reserva de una bodega que el reporte no estaba mostrando.

Medido con una reserva de prueba (transacción con `ROLLBACK`): producto 2144, reserva de 50
en la bodega-producto 15835 (**sucursal 1**), consultando la **sucursal 3** agrupado por
producto. Antes del arreglo la reserva contaminaba la fila de la otra sucursal; después,
sucursal 3 → Comprom. 0, sucursal 1 → Comprom. 50.

**Arreglo:** `ibpsConFiltroBodega()`, un helper que recibe los ids de bodega-producto que
traen reserva o reasignación y devuelve los que pasan las **mismas tres condiciones** de
los pasos 1 y 2, con un join `invbodegaproducto` + `invbodega`. Se consulta solo por esos
ids (son pocos), no por las 40.820 filas de `invbodegaproducto`. Hizo falta una segunda
variante del filtro de bodega (`$aux_condBodIbp`) porque la original está escrita con el
alias `imd` de `invmovdet`, tabla por la que los pasos 3 y 4 no pasan.

> **Trampa general:** un método de modelo que lee "lo vigente" lee de **toda la base**. Si
> la pantalla tiene filtros, hay que acotarlo con los mismos, y **no escribir una segunda
> definición del cálculo**: `comprometido()` es la única.

### Verificación (base `plxprod_modprod_nube_07-12-2026`)

| Filtro | Resultado |
|---|---|
| suc 2, por bodega-producto | ibp 6: stock 15.300 / comprom **14.000** / libre **1.300**; solo 1 de 327 filas cambia |
| suc 2, agrupado por producto | stock 20.600 / comprom 14.000 / libre 6.600 |
| suc 2 + bodega 5 (otra bodega) | comprom 0 |
| suc 1 | solo ibp 41021 y 41022 (200); el ibp 6 ya no se cuela |
| suc 1,2,3 agrupado | 14.200 = 14.000 + 200 |
| sin sucursal | 0 filas (el reporte no muestra nada, así que no hay incoherencia) |
| `totalizarindex()` del 737 | stock 20.600, comprom 14.000, libre 6.600 — la misma cifra que la grilla y el PDF |

El stock **sigue en 15.300**: lo reservado se descuenta del *libre*, nunca del stock.
Coste: 10–23 ms, 8 consultas.

### Pendientes anotados aquí, sin tocar

- **`routes/web.php:914`** apunta a `ReportInvStockController@reporte`, **método que no
  existe** ni en esta rama ni en producción. Ya estaba roto.
- El **paso 4 hace una consulta por cada clave** (`cantReasignadaEnBodegaProducto()`), y
  el completado de `prod` otra por cada clave con `prod` null. Hoy son 2-3 claves, pero
  `comprometido()` corre **3 veces por ciclo de pantalla** (grilla + totales + PDF).
  Conviene agruparlo en una sola consulta antes de que el módulo lleve meses operando.
- Unificar `comprometidoPorProduccionAjena()` (modelo) con `comprometido()` (este
  controlador): dos formas de contar lo mismo.

---

## Pendientes Solicitud Despacho: la columna Stock y las banderas (09/12/2026)

`despachosol/listarnv` mostraba el **stock bruto** por bodega (`LP: 15300`) y decidía con él
la bandera de color de cada NV. Una bodega con 15.300 de los que 14.000 estaban reservados
salía como 15.300 y la nota en **verde "Stock Total"** sin tener material que tomar.

Todo sale de la función global `consulta($request, $aux_sql, $orden)` de
`DespachoSolController` (fuera de la clase; el namespace del archivo evita que choque con
las otras cuatro `consulta()` del proyecto). El bucle usaba `$invbodegaproducto->stock` en
**siete** sitios: el texto, el semáforo por ítem, los tres contadores y la bandera por NV.
Como todo cuelga de la misma variable, basta cambiar de dónde sale el número.

### Lo que decidió el usuario

- **Cada NV ve lo suyo:** el número es `disponibleParaNvdet()`, no "stock − todo lo
  comprometido". La NV dueña de una reserva sigue viendo su material; las demás no.
- La columna muestra **solo el disponible**, sin el bruto entre paréntesis.

### El problema: 1.720 pares (bodega, ítem) por carga

La pantalla devuelve **499 NV** y **no pagina en MySQL**. Calcular el disponible par por par
costaba, medido: **38.874 consultas y 69 s** para 7.749 pares.

**Solución: `StockReserva::precargarDisponible($ibps, $nvdets)`.** No calcula nada por su
cuenta —`disponibleParaNvdet()` sigue siendo la única definición—, solo le deja servidas las
piezas que pedía de una en una: el stock de cada bodega, las reservas vigentes con su dueño,
el cliente de cada ítem, y **dos atajos**: en qué bodegas puede haber reasignación y en
cuáles hay movimientos con dueño. En las demás esas dos fuentes valen cero con seguridad, y
donde puede haber algo se llama a la función de siempre, que decide.

`disponibleParaNvdet()` responde desde el mapa si la bodega está precargada, y si no, sigue
por el camino de siempre, intacto. **Medido: 0 diferencias en 7.749 pares**, 38.874
consultas → **5**, 69 s → 0,7 s.

### Trampa de MySQL 5.7 que costó 5,5 segundos

La consulta del atajo "bodegas con movimientos con dueño" se escribió primero así:

```sql
FROM invmovdet imd WHERE imd.id IN (SELECT ... UNION SELECT ...)
```

**5,5 s.** La misma consulta como `INNER JOIN` contra una derivada: **0,08 s**, mismo
resultado. MySQL 5.7 reevalúa la subconsulta del `IN`; la derivada la materializa una vez.
En la precarga completa eso fue la diferencia entre **6.400 ms y 68 ms**.

### Verificación (base `plxprod_modprod_nube_07-12-2026`)

Comparando contra el mismo código con las reservas borradas en una transacción con `ROLLBACK`:

| | Antes | Ahora |
|---|---|---|
| `LP: 15300` en la pantalla | 31 | **0** |
| `LP: 1300` | 0 | **30** |
| `LP: 5300` (el ítem dueño de la reserva) | 0 | **1** |
| NV que cambian de bandera | — | **8 de 499** (4 verde→amarillo, 4 azul→amarillo) |
| Tiempo | 3.920 ms | 4.336-5.953 ms |
| Consultas | 18 | 25-29 |
| Valores que superen el stock de su bodega | — | **0** |

El ítem **80923** (dueño de la reserva de 4.000) ve **5.300**; los otros 13 ítems del
producto 737 ven **1.300**. Eso es "cada NV ve lo suyo" funcionando.

### Lo que hay que saber antes de desplegar

- **`stockreserva` y `prodreasignacion` NO existen en la BD de producción.** Por eso el
  cálculo va tras una guarda (`class_exists` + `Schema::hasTable` de las dos tablas): si
  faltan, se muestra el stock bruto de hoy en vez de caerse. De esta misma función cuelgan
  **7 puntos de entrada**: `dteguiadespnv/listarnvpage` (reutiliza el método y no dibuja
  bandera), `totalizarlistarnvpage` (4 pantallas, dos del Módulo Producción) y **3 PDF de
  notas pendientes**, que reciben el filtro `FlagStock`.
- **El bucle es idéntico en la rama de producción**, así que esto llega a la pantalla diaria
  de despacho el día del merge. Avisar a despacho: una NV verde puede pasar a amarilla y el
  filtro "Stock Total" devolverá menos notas.
- **Incoherencia conocida:** este cálculo sí cuenta la producción fabricada para otra NV, así
  que esta pantalla queda **más estricta** que la solicitud y el picking, que son las que de
  verdad toman material. Es el hueco del 07/12 y sigue abierto.
- Hueco preexistente **que no se tocó**: 21 NV donde ninguna de las cuatro reglas finales
  dispara y la bandera se queda con el valor del último ítem.

### Pendiente: el campo "Ítem NV" de la pantalla de reservas

`resources/views/stockreserva/index.blade.php:105` es un **input de texto libre** con
placeholder "id". No valida nada. En la prueba del 09/12 se guardó ahí `36053`, que es el
**número de la nota de venta**, no el id del detalle (`80923`), y la reserva quedó apuntando
a un ítem de otra NV y de otro producto. Debería ser un buscador que liste los ítems de la
nota de venta y solo deje elegir los del producto reservado, rechazándolo también en el
servidor.

---

## El tope del input al EDITAR una solicitud (10/12/2026)

`despachosol/{id}/editar` dejaba escribir más de lo disponible: solo actuaba el tope de
`sumbod()`, que acota a la cantidad del ítem. Con 1.300 disponibles y un ítem de 2.500, al
escribir 9.000 quedaba 2.500.

Tres cosas faltaban, y una cuarta estaba mal:

1. **El input no llevaba `data-max-stock`.** El atributo solo se había puesto en la pantalla
   de crear. El JS (`aplicarTopeStockSD`, en `despachosol/crear.js`) **ya se carga** en la
   pantalla de editar, así que bastó con añadir los `data-*` al input.
2. **El servidor no recortaba al editar.** `recortarCantPorDisponible()` se llamaba solo en
   `guardar()`, no en `actualizar()`. Ahora en las dos, con el mismo aviso en el mensaje de
   éxito (el método devuelve un **array**, se concatena con `implode`).
3. **`$aux_nvdet_id` estaba declarada dentro del `if (requiere_fabricacion == 1)`** y se usa
   también en la rama de los productos que no se fabrican: `Undefined variable` al editar una
   solicitud como la 49197. Declarada ahora **antes de la bifurcación**, junto a
   `$stockProdRows`, que ya estaba resuelto así.
4. **El campo `invbodegaproductoNVdet_id` no significa lo mismo en las dos pantallas.** En
   crear, `$detalle` es el ítem de la nota de venta y ese campo trae un `notaventadetalle_id`.
   En **editar**, `$detalle` es el **despachosoldet**, así que trae otro id. A las dos vistas
   les da igual —solo lo usan para casar fila con fila— pero `recortarCantPorDisponible()` lo
   usa como ítem de NV para saber **de quién** son las reservas. Por eso lleva ahora un
   parámetro y traduce los ids en la edición.

   **Medido con un despachosoldet de prueba (transacción con `ROLLBACK`)** sobre el ítem 80923,
   dueño de la reserva de 4.000: pidiendo 5.000, **con** traducción quedan 5.000 (su
   disponible es 5.300); **sin** traducción quedaba 1.300, es decir, se le quitaba su propia
   reserva.

### El tope NO suma lo que la solicitud ya tiene asignado

Primera versión del tope: `disponible + lo ya asignado en esta bodega`. **Mal.** La solicitud
**no saca el material de la bodega** —eso lo hace el picking, que lo mueve a su propia
bodega—, así que lo asignado sigue contado dentro de `invbodegaproducto.stock` y por tanto ya
está dentro del disponible. Sumarlo lo contaba dos veces: en la solicitud 49197 daba un tope
de **2.600** mientras la pantalla mostraba **1.300**.

Comprobado con los datos: el stock de la bodega 6 sigue en 15.300 con la solicitud creada, y
los únicos movimientos de inventario de esa solicitud son sobre la **bodega 8** (picking).

**El tope del input es exactamente lo que muestra la columna de al lado.**

### Verificación

| Caso | Resultado |
|---|---|
| HTML de la 49197 | `data-max-stock="1300"` (antes, ningún atributo) |
| Servidor, pide 9.000 | queda **1.300**, con aviso en el mensaje |
| Servidor, pide 1.301 | queda 1.300 |
| Servidor, pide 1.300 | pasa intacto |
| Dueño de la reserva pide 5.000 | quedan **5.000** (sin traducir, 1.300) |
| Regresión: crear y editar, 50 cada una | 100 vistas, **0 excepciones** |

### Dos cosas que aparecieron de paso (preexistentes, sin tocar)

- **`DespachoSolController` y `DespachoOrdController` declaran cada uno una función global
  `consulta()` en el mismo namespace.** Los dos no pueden cargarse en la misma petición:
  `Cannot redeclare App\Http\Controllers\consulta()`. Hoy no pasa porque cada petición usa
  un controlador, pero si alguno llamara al otro, la pantalla moriría con un error fatal.
- **`compact(): Undefined variable: plazopagos`** en `DespachoSolController.php:275`, una vez
  por nota de venta, también en la rama de producción. La variable no llega a la vista de
  crear; hoy no se nota porque nadie la usa allí.

> **Cómo medir esto bien:** un `set_error_handler` que devuelve `true` **silencia los avisos**,
> y `Undefined variable` es un aviso. Así se escapó el punto 3 pese a haber medido 5.044 filas.
> Para buscar este tipo de fallo hay que registrar los avisos, no taparlos.

---

## Aprobar la solicitud (enviarla a Orden de Despacho) validaba contra el bruto (10/12/2026)

El botón de guardar del listado `despachosol` (`aproborddesp`) es el que **de verdad saca el
material de la bodega**: hasta ahí la solicitud se puede editar y el inventario no se toca.
Validaba con `InvBodegaProducto::validarExistenciaStock()`, que mira el **stock bruto**: con
15.000 en bodega dejaba procesar 1.300 aunque 14.000 estuvieran reservados para otros.

**`validarExistenciaStock()` NO se toca.** La usan **12 sitios en 8 controladores**
(`DespachoOrd`, `DespachoOrdAnulGuiaFact`, `DespachoOrdRec`, `DespachoSol`, `DteFactura`,
`DteGuiaDesp`, `GuiaDesp`, `InvEntSal`), todos en producción. Se le **suma** una comprobación
nueva, `validarDisponibleAlAprobar()`, con la guarda de tablas de siempre.

**Aquí se bloquea, no se recorta.** En la pantalla de edición recortar está bien: el usuario
está escribiendo. Aquí ya revisó y decidió enviar; recortarle a sus espaldas sería peor que
decírselo. El mensaje dice producto, bodega, cuánto quiere sacar, cuánto hay disponible y qué
hacer.

### El corte que evitó romper 24 solicitudes

Primera versión: bloquear siempre que `lo que sale > disponible`. **Medido sobre las 165
solicitudes pendientes: bloqueaba 25.** Mirando los casos, 24 eran productos **sin ninguna
reserva**, con stock bruto 0 — es decir, el caso "no alcanza el stock", que ya gobierna
`validarExistenciaStock()` **con sus excepciones**: categorías con `stadespsinstock = 1` (se
despacha sin stock a propósito) y el check de no usar stock.

Por eso la comprobación nueva **solo habla de lo comprometido con otros**: si
`stock bruto − disponible <= 0`, no hay nada apartado y no se entromete.

**Tras el corte: 164 pasan, 1 bloqueada** — justo la del caso real.

### Verificación (SD 49197, producto 737: stock 15.000, reservado 14.000)

| Caso | Resultado |
|---|---|
| 1.300 con 1.000 disponibles | **bloquea** |
| ajustada a 1.000 | deja pasar |
| 1.001 | **bloquea** |
| 1.300 con el check "no usar Stock" | deja pasar (no sale de la bodega) |
| Las 165 solicitudes pendientes | 164 pasan, 1 bloqueada |

### Pendiente de decidir

`DespachoOrdController@aproborddesp` hace lo propio para la **orden** de despacho y no se
tocó. Cuando la solicitud se aprueba, el material ya se movió a la bodega de Picking, así que
el momento y el número a mirar son otros. Hay que estudiarlo aparte antes de replicar nada.

---

## Tres arreglos del 10/12/2026 (tarde): el techo al editar, el recorte y las guardas

### 1. `cantsol` / `cantsoldesp` no se recortaban al EDITAR

`recortarCantPorDisponible()` indexa `$aux_recortePorNvdet` por **notaventadetalle_id**, pero el
segundo bucle —el que baja `cantsol` y `cantsoldesp`— recorría `$request->NVdet_id`, que **en
`actualizar()` trae `despachosoldet_id`**. El `isset()` no acertaba nunca.

Medido en la solicitud 49197: pidiendo 9.000, `invcant` se recortaba pero `cantsol` y
`cantsoldesp` se guardaban en 9.000 — el detalle diría que se solicitaron 9.000 con sus bodegas
sumando 0, y la nota de venta perdería ese saldo. Peor: si un `despachosoldet_id` coincidiera con
un `notaventadetalle_id` recortado, se bajaba la cantidad del ítem equivocado.

Arreglado traduciendo también ese campo con el mismo mapa. Verificado: al editar los tres campos
se recortan juntos; por el camino de crear nada cambia (el dueño de la reserva sigue viendo sus
4.000).

**La lección, otra vez la misma:** `invbodegaproductoNVdet_id` y `NVdet_id` cambian de
significado entre crear y editar. Cada vez que se use uno de los dos para algo más que casar
fila con fila, hay que traducirlo.

### 2. El techo del editar: sumar lo asignado, pero solo si de verdad salió

El código sumaba al techo lo que la solicitud ya tiene asignado en la bodega, con el argumento de
que "ese material salió del stock por su culpa". Cierto a veces nada más.

**Medido sobre las 106 filas de bodega de solicitudes editables: 49 no han movido nada** (ahí
sumar lo cuenta dos veces, porque sigue dentro de `invbodegaproducto.stock`) **y 57 ya sacaron el
material y no lo devolvieron** (ahí sumar es correcto). Ni sumar siempre ni no sumar nunca.

Ahora se mira el movimiento real, con `invmovdet_bodsoldesp`, que liga cada movimiento a la fila
exacta de `despachosoldet_invbodegaproducto` —así no hay que adivinar cuando un mismo producto
aparece dos veces en la misma bodega—, sumando salidas y devoluciones: si el material volvió, el
neto es 0 y no se suma nada. Una sola consulta por solicitud.

`invmovdet_bodsoldesp` **sí existe en la rama de producción** (comprobado en sus migraciones), así
que esta consulta no añade ninguna dependencia nueva.

### 3. Una sola guarda por modelo, en vez de 20 sueltas en las vistas

Las vistas de solicitud y el reporte de stock llaman a `StockReserva` y `ProdReasignacion` sin
guarda propia (20 sitios, commiteados desde noviembre). Poner 20 guardas entretejidas en dos
vistas de 1.600 líneas era el camino arriesgado.

**Lo que de verdad falta en producción no son las clases, son las tablas:** los dos modelos son
archivos nuevos y viajan en el merge, así que `class_exists()` pasa a ser true allá. Por eso la
guarda va **dentro de los modelos**, una vez: `tablasListas()` con el resultado en una estática
—`hasTable()` consulta el catálogo y estos métodos se llaman miles de veces por pantalla— y cada
método público devuelve su neutro. 21 métodos.

`disponibleParaNvdet()` y `libreEnBodegaProducto()` **no devuelven 0** sin tablas: devuelven el
**stock bruto**, que es como se comporta producción hoy. Con 0 las pantallas de despacho se
quedarían sin stock.

### Cómo se verificó: un simulacro sin tocar la base

Forzando por reflexión la estática a "las tablas no existen" se reproduce producción sin migrar,
sin renombrar ni borrar nada:

| Prueba | Resultado |
|---|---|
| Tipo de retorno real vs. neutro, en los 18 métodos | **0 incompatibilidades** |
| Editar solicitud, 40 casos sin fabricación | 40 vistas, 0 fallos |
| Crear solicitud, 40 notas de venta sin fabricación | 40 vistas, 0 fallos |
| Reporte de stock: grilla y totales | OK |
| `despachosol/listarnv`, `dteguiadespnv/listarnv` | OK |
| Consultas a tablas que no existen en producción | **ninguna** |

**El simulacro pagó solo:** cazó un `TypeError` que yo mismo acababa de introducir
—`ibpsConReasignacionVigente()` devuelve `pluck()->toArray()`, un array, y le había puesto
`collect()` como neutro, con lo que `ReportInvStockController::ibpsConFiltroBodega(array ...)`
reventaba. Y una `Support\Collection` donde el camino normal devuelve `Eloquent\Collection`.
**Un valor neutro tiene que ser del mismo tipo que el real, no solo "vacío".**

Las consultas crudas de las vistas contra `invmovdet_opdetregprod`, `despachosoldet_opdetregprod`
y `prodreasignacion` quedan dentro de `requiere_fabricacion == 1`, columna que **no existe en
producción** (0 migraciones allá). Comprobado midiendo: con productos sin fabricación no se
ejecuta ninguna.

### Editar una solicitud ya enviada a Orden de Despacho (10/12/2026)

`editar()` abria la pantalla de cualquier solicitud, incluidas las que ya tienen
`aprorddesp = 1`. El listado no muestra el boton en ese caso, pero **un enlace no es un
permiso**: quien escribiera la URL entraba igual, llenaba la pantalla y solo se enteraba al
guardar, con un mensaje que hablaba de otra cosa (concurrencia).

Ahora `editar()` avisa al abrir y `actualizar()` repite la comprobacion antes de tocar nada del
request —la pantalla se puede tener abierta de antes, o llegar un POST sin pasar por ella—.
La condicion es `is_null`, no `empty`: el campo solo toma **dos** valores, `1` al enviar y
`null` al volver a pendiente —se asigna `null`, nunca `0`, y las 4 consultas del sistema comparan
`= 1`—. Medido: **43.448 filas con 1, 5.750 con null, ninguna con 0**. Con `empty()`, un `0` que
apareciera por cualquier via dejaria editar una solicitud ya enviada.

Verificado: 15 de 15 solicitudes aprobadas redirigen al listado con el mensaje, 15 de 15
pendientes siguen abriendo normal. En el guardado, con transaccion y `ROLLBACK`: la aprobada
sale con el mensaje nuevo y `updated_at` intacto; la pendiente lo atraviesa y llega a las
validaciones de siempre.

**Esto tambien sostiene una premisa del recorte:** `recortarCantPorDisponible()` no suma al
disponible lo que la solicitud ya tiene asignado, porque mientras no se envie no ha salido de la
bodega. Con esta guarda, a `actualizar()` solo llegan solicitudes pendientes, donde eso se
cumple siempre.

### El ROLLBACK que no revirtio nada (10/12/2026)

Para comprobar que la guarda de `aprorddesp` dejaba pasar las solicitudes **pendientes**, se llamo
`actualizar()` sobre la 49198 con un `$request` vacio, dentro de `beginTransaction()` /
`rollBack()`.

**El rollback no revirtio nada: `actualizar()` abre y confirma su propia transaccion.** Cuando
llego el `rollBack()` el guardado ya estaba hecho. Y como el request iba vacio, el controlador
entendio que el documento se habia quedado sin items y **borro el detalle** (`despachosoldet`
95479: `cantsoldesp` a 0 y `deleted_at` puesto). La solicitud desaparecio del listado, porque la
consulta cruza con `despachosoldet` y sin detalle no existe para esa pantalla.

Lo demas quedo intacto —ni un movimiento de inventario, la fila de bodega del item sin tocar— asi
que se restauro con un `UPDATE` devolviendo `cantsoldesp = 300` (coherente con la fila de bodega,
-300, y con los movimientos de -300 y +300 de esa manana) y `deleted_at = NULL`. Verificado: la
solicitud vuelve al listado y el item cuadra con la suma de sus bodegas.

**Dos reglas, no una:**
1. Una transaccion externa **no aisla** codigo que gestiona la suya. Hay que mirar si el metodo
   probado hace `commit`.
2. **No invocar metodos de escritura de controladores contra la base del usuario.** Un `$request`
   de prueba nunca trae todo el formulario, y lo que no viene se borra. Para validar una guarda
   basta el camino de lectura (`editar()`), que no escribe: ahi se probaron 15 aprobadas y 15
   pendientes sin tocar un solo dato.

---

## Un recorte automatico no puede borrar un item (10/12/2026)

`actualizar()` entiende `cantsoldesp = 0` como "este item ya no va" y **elimina el
despachosoldet** (linea ~1102). Eso existia para que el usuario pudiera quitar un item
poniendolo a cero. El recorte por disponible lo convirtio en una trampa: con el disponible en 0,
**guardar sin tocar nada** bajaba la cantidad a 0 y el item desaparecia.

Caso real: solicitud 49198, un solo item (producto 737, 300 unidades). El stock de la bodega es
14.000 y hay 14.000 reservados para otros, asi que el disponible para ese item es **0**. Al
guardar, el recorte lo dejaba en 0 y el codigo borraba el `despachosoldet` 95479. Como era su
unico item, la solicitud se quedaba **sin detalle** y desaparecia del listado —la consulta cruza
con `despachosoldet`—. Paso dos veces: una por un script de prueba y otra con el usuario
guardando desde la pantalla.

**Capa 1 (hecha):** si el recorte dejaria un item en cero, no se recorta: se **rechaza el
guardado completo** con un mensaje que nombra el producto, y **no se toca nada** del `$request`.
Un ajuste automatico puede bajar una cantidad; no puede eliminar un item que el usuario no pidio
eliminar. El cero escrito a mano sigue funcionando igual, porque esas filas no entran al recorte.

| Caso | Resultado |
|---|---|
| Editar la 49198 sin tocar nada (disponible 0) | **rechaza**, request intacto en 300 |
| Pedir 9.000 con 4.000 disponibles | recorta a 4.000 con aviso |
| Pedir 100 con 4.000 disponibles | no se toca |
| Cero puesto a mano | pasa como siempre |

### Lo que falta (capas 2 y 3)

La cadena que hay que respetar al borrar un item, confirmada con datos:

```
despachosoldet 95479
  -> despachosoldet_invbodegaproducto 82552   (cant -300, bodega 6)
       -> invmovdet_bodsoldesp 129234, 129237
            -> invmovdet 733354 (+300 entrada a bodega)
               invmovdet 733360 (-300 salida por devolucion)
```

Esos `invmovdet` son **el rastro de lo que ese item movio en inventario**. Borrar el
`despachosoldet` deja toda esa cadena apuntando a un padre que no existe.

El codigo ya lo intenta a medias: comprueba `invmovdet_bodsoldesp` y, si hay movimientos, **no**
borra las filas de `despachosoldet_invbodegaproducto`… pero borra el `despachosoldet` igual
(el `$despachosoldet->delete()` esta fuera de ese `if`). Se protege al nieto y se elimina al
padre.

**Medido en esta base: 9 filas de `despachosoldet_invbodegaproducto` vigentes colgando de
detalles ya borrados.** Ocho son de julio, agosto, octubre y noviembre: el problema es anterior
a estos cambios.

Las tres tablas que cuelgan de `despachosoldet` (FK declaradas): `despachoorddet`,
`despachosoldet_invbodegaproducto` y `despachosoldet_opdetregprod`.

## El camino de "cambio de bodega" borraba la evidencia (10/12/2026)

Aparte del borrado del item, hay un segundo camino: el item conserva su cantidad y se deja en
**cero una bodega** concreta. Ese `else` (`DespachoSolController` y `DespachoOrdController`,
rama `invcant <= 0`) borra el enlace de `invmovdet_bodsoldesp` **en duro** -esa tabla no tiene
`deleted_at` y su modelo no usa SoftDeletes- y despues la fila de
`despachosoldet_invbodegaproducto`. El movimiento de inventario sobrevive sin nada que lo
explique. En la Orden de Despacho ese camino no tiene ni la comprobacion de hijos que si tiene
el otro.

Por eso el recuento de "enlaces huerfanos" da cero: el camino borra tambien la evidencia. Lo
que si se puede medir es el reverso, los movimientos sin enlace:

| Movimientos de picking en bodegas de solicitud (`invbodega.tipo=1`, modulo 5) | 59.967 |
|---|---|
| Con su enlace | 59.809 |
| **Sin enlace** | **158 (0,26%)** |
| Ultimo caso | **noviembre de 2024** |

Ese dato es el que decide el arreglo: se corta **solo cuando hay movimiento**. Quitar una bodega
del reparto antes del picking es el uso corriente y queda igual. Comprobado: dejar en cero una
bodega con movimiento rechaza el guardado; sin movimiento, pasa.

### Donde va la comprobacion

En `validarItemsQueSeQuitan()` / `validarItemsQueSeQuitanOrd()`, **antes del bucle**, porque
ninguno de los dos `actualizar()` abre transaccion: cada `save()` va suelto y cortar a mitad
del recorrido dejaria guardados los items ya procesados. Dentro del bucle queda una segunda
guarda como red, sin `rollBack` -no hay nada que revertir-.

### Falsos positivos: ninguno

Simulando "guardar sin tocar nada" en las 20 solicitudes vigentes y editables: **19 pasan, 1 se
rechaza** (la 49017, cuyo disponible es 0 y antes habria perdido su item). Y la validacion al
aprobar sigue dejando pasar las 20.

---

## La reserva que nunca se consumia (10/12/2026)

Reportado por el usuario: una reserva de 3.000 unid del producto 737 para el cliente 1026 seguia
descontando despues de que el cliente retirara el material. Ingreso 7.500 de stock y el libre
subio de 0 a 4.500 en lugar de 7.500.

**Causa:** el modulo definia el disponible restando reservas y **nunca definio cuando una reserva
deja de contar**. `stockreserva` tiene una columna `consumida_at` desde el 24/11 con un comentario
que dice que ahi se cierra la reserva: **7 lecturas en el codigo, 0 escrituras**. Nadie la escribe.
`ProdReasignacion::cerrarSiDespachada()` es el mismo intento por evento, escrito el 25/11, y
`grep` lo confirma: **no se llama desde ningun sitio**. Cerrar por evento se queda sin conectar.

Resultado: **doble descuento**. El material sale de la bodega (baja `invbodegaproducto.stock`) y
ademas sigue restando como reserva. Se resta dos veces el mismo material.

### La solucion: estado derivado

`StockReserva::saldosDeReservas($ibps)` deriva lo consumido de los movimientos de inventario y
no guarda nada. Asi una anulacion de guia o un rechazo de orden se corrigen solos, porque el
movimiento inverso ya entra en el neto. Es la regla "Estado derivado, no guardado".

Se eligio esta via, y no una columna `cant_usada` ni un cierre por evento, porque **no toca
ningun controlador que este en produccion**: todo vive en `StockReserva.php`, que no existe en la
rama de produccion. Un cierre por evento habria obligado a tocar `DespachoOrdController`,
`DespachoSolController` y `PickingController`.

### La trampa: las tablas puente no ven la salida

**La salida de la bodega de origen NO tiene fila en `invmovdet_bodsoldesp` ni en
`invmovdet_bodorddesp`.** Medido: el `invmovdet` 733368 (−3.500, el del caso) no esta en ninguna
de las dos. Calcular el consumo entrando por ahi -que es lo natural- da **cero** y el error pasa
por arreglado.

La via completa es `invmov.invmovmodulo_id` + `idmovmod`, y hay que contar **cuatro** modulos, no
dos:

| Modulo | Nombre | `idmovmod` apunta a | Neto sobre el ibp 6 |
|---|---|---|---|
| 5 | Solicitud de Despacho | `despachosol.id` | −691.018 |
| 8 | **Picking** | `despachosol.id` | **−202.630** |
| 2 | Orden Despacho | `despachoord.id` | −244.050 |
| 6 | **Rechazo Orden Despacho** | **`despachoordrec.id`** | **+2.900** |

El modulo 3 (Guia de Despacho) saca de la bodega *Despacho*, no de la reservada: no cuenta.
Quedarse en los modulos 2 y 5 habria perdido el picking entero y las reposiciones por rechazo.

### Reglas de imputacion

- **Por cliente** (decision del usuario, 10/12/2026): la reserva se consume con cualquier salida
  de ese producto, desde esa bodega, hacia una NV de ese cliente. La mayoria de las reservas
  reales no tienen `notaventadetalle_id` (3 de 4), asi que imputar solo por item no serviria.
  Contrapartida asumida: si el cliente tiene dos ventas del mismo producto, la primera que
  despache consume la reserva.
- **Solo salidas posteriores a la reserva.** Sin ese corte una reserva nueva naceria consumida
  por el historial del cliente.
- **FIFO** entre varias reservas del mismo cliente en la misma bodega, y `min(salida, cant)` para
  que una salida mayor no genere saldo negativo.
- Se suma el **neto con signo**: las devoluciones rebajan el consumo solas (verificado con los
  +300/−300 de la SD 49198).

### Las cuatro puertas cambian juntas

`reservadoPorBodegaProducto()`, `libreEnBodegaProducto()`, `disponibleParaNvdet()` y la
**precarga** (`precargarDisponible`, que alimenta `disponibleDesdePrecarga`). Arreglar una sola
deja otra pantalla mostrando el numero viejo. El listado de reservas
(`StockReservaController@listadopage`) muestra ahora una columna **Saldo** y el estado
"Usada en parte"; sin eso la pantalla seguia diciendo 3.000 reservadas.

### Medido antes y despues

| Numero | Antes | Despues |
|---|---|---|
| Libre del ibp 6 | 4.500 | **7.500** |
| Reservado del ibp 6 | 13.500 | 10.500 |
| Disponible para el item de otro cliente (80943) | 4.500 | 7.500 |
| Disponible para el dueno de la otra reserva (80923) | 8.500 | 11.500 |
| Total comprometido del reporte de stock | 13.500 | 10.500 |

| Prueba | Resultado |
|---|---|
| Precarga vs via directa, 1.800 pares reales | **0 diferencias** |
| Consultas de la precarga | **7** (eran 5; el saldo cuesta 2) |
| Editar solicitud, 20 vigentes | 20 vistas, 0 fallos |
| Crear solicitud, 10 NV | 10 ok, 0 fallos |
| Reporte de stock (en produccion) | OK |
| Listado de reservas | reserva 5: consumido 3.000, saldo 0, "Cumplida" |

En esta base solo hay reservas sobre **un** `invbodegaproducto` y **cero** filas en
`prodreasignacion`, asi que el cambio no puede alterar ninguna otra fila del reporte.

### Lo que queda abierto

- `ProdReasignacion::cerrarSiDespachada()` sigue siendo codigo muerto y es una **segunda
  definicion del consumo**: o se le da parcialidad y se la llama, o se borra.
- `consumida_at` queda como marca de presentacion, no como fuente de verdad. Nada la escribe
  todavia.
- El reparto FIFO entre varias reservas del mismo cliente sobre la misma bodega esta razonado
  pero **no medido**: en esta base no hay dos reservas vivas de un mismo cliente en el mismo ibp.

### Trazabilidad del consumo (10/12/2026)

Lupa en el listado de reservas -solo en las que ya se usaron- que abre un modal con los
movimientos que explican el consumo: fecha, modulo, documento, NV, bodega, movimiento e
imputado, con el total al pie.

`StockReserva::trazaDeConsumo($reserva)` **no recalcula nada**: lee el reparto que ya hizo
`saldosDeReservas()`, que ahora trae el detalle de cada `invmovdet` en lugar de un `SUM` por
fecha y guarda en cada reserva las lineas que la explican. Asi el total del modal es por
construccion la suma de lo que se ve; con dos consultas parecidas, un dia la traza diria una
cosa y el saldo otra.

Detalles de presentacion que son parte de la explicacion:
- Lo que de una linea quedo **fuera** de la reserva se dice en la misma celda: es lo que explica
  que una salida de 3.500 consuma 3.000.
- Las **devoluciones** (cantidad positiva) se listan en gris y no imputan: ya estan restadas en
  el neto.
- El reparto se hace en orden cronologico y solo sobre las salidas, de modo que la suma de la
  columna Imputado es exactamente el consumido. Verificado en las 3 reservas vivas.

Ruta `stockreserva/{id}/traza`, con el permiso `listar-reserva-de-stock` y el mismo filtro de
sucursales del listado (un enlace no es un permiso). La columna Saldo corrio los indices del
`createdRow` en `stockreserva/index.js`: el bloque "Para" pisaba el saldo hasta corregirlos.

Nada de esto existe en la rama de produccion.

#### Enlaces del modal de trazabilidad (11/12/2026)

El modal abre los documentos con las funciones que ya existen en `general.js`, las mismas de las
demas pantallas: `genpdfSD`, `genpdfOD`, `genpdfNV` y `genpdfAcuTec`. A todas se les pasa
`"srModalTraza"` como ventana anterior: **patron de modal anidado** -general.js oculta ese modal
al abrir el PDF y lo vuelve a mostrar en el `hidden.bs.modal` de `#myModalpdf`-.

Para que funcione hay que incluir `@include('generales.modalpdf')` en la vista: trae
`#myModalpdf`, `#contpdf` y el hidden `#venmodant`. Comprobado que `general.js` se carga
**despues** del modal, que es lo que permite que su `$('#myModalpdf').on('hidden.bs.modal')`
-no delegado- se enganche.

- El **codigo de producto** de la cabecera abre el Acuerdo Tecnico, igual que en
  `ccregistmuestra/crear.blade.php`. `AcuerdoTecnico` tiene `producto_id` y **no** `cliente_id`
  (el cliente se le pasa al PDF). Si el producto no tiene AT se muestra el codigo sin enlace:
  solo 2.141 productos lo tienen, y el 737 del caso no es uno de ellos.
- La columna Documentos trae **SD y OD** por separado. Cuando el movimiento es de la orden, la
  solicitud sale de `despachoord.despachosol_id`; por eso la consulta devuelve `sd` y `od`
  ademas del `idmovmod` original.

#### El aviso que mentia al no poder quitar un item (11/12/2026)

La red de seguridad del bucle de `actualizar()` comprobaba el rastro **despues** del
`save()`, asi que el item ya estaba guardado en **cero** cuando se devolvia *"No se
guardaron los cambios"*. `actualizar()` no abre transaccion: lo guardado no se revierte
solo. El item quedaba en cero mientras sus filas de bodega seguian con cantidad.

- Ahora se guarda la cantidad anterior (`$aux_cantPrevia` / `$aux_cantPreviaOrd`) antes
  de asignar la nueva, y se **devuelve** antes de avisar.
- El mensaje dice lo que de verdad paso: el item quedo con su cantidad anterior y **los
  cambios de los demas items si se guardaron**. Un aviso falso es peor que el fallo,
  porque el usuario no revisa lo que cree intacto.
- La prevalidacion de antes del bucle no se toco, y su *"No se guardaron los cambios"*
  si es cierto: corre antes de cualquier `save()`. A la red de seguridad solo se llega
  si el rastro aparece en el medio, con otro usuario trabajando a la vez.
- Verificado por el camino de lectura, un proceso por controlador (las dos `consulta()`
  globales no conviven): el rastro del det 95479 y del 94115 es el de siempre, la
  prevalidacion rechaza con el 95479 en cero y permite sin tocar nada, el det de orden
  91368 rechaza, y **ninguna de las pruebas escribio una sola fila**.
