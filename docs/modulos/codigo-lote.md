# Código de lote `OT-OP-Lote`

> Pedido en reunión: *"el lote con un correlativo no dice nada, es un número suelto"*.
> Arrancado el 11/12/2026.

## El punto de partida

**No existe ninguna columna `lote` en la base.** El número de lote **es** el `id` de
`opdetregprod`, el registro de producción aprobado. De ahí que no dijera nada: literalmente
es un correlativo de tabla.

La cadena hasta la OT sí existe y es firme:

```
opdetregprod.opdet_id -> opdet.op_id -> op.otdet_id -> otdet.ot_id
```

| Lote | OP | OT | Código |
|---|---|---|---|
| 14 | 2 | 2 | `2-2-14` |
| 1 | 1 | 1 | `1-1-1` |

## Las dos razones del cambio

1. **Que el código diga de dónde viene** el material, sin consultar nada.
2. **Que la OT y la OP sean dígitos de verificación.** Un correlativo mal tecleado es
   *otro lote que existe*: el registro se va a la orden equivocada y nada avisa. Con las
   tres partes, un número mal tecleado no cuadra y se rechaza.

## Una sola definición (`app/Models/OpDetRegProd.php`)

**No hay columna nueva ni dato guardado: el código se DERIVA.** Guardarlo sería una segunda
definición del mismo número, que es como empiezan las diferencias.

| Para | Se usa |
|---|---|
| Eloquent | `$lote->codigo` |
| Consultas SQL / DataTables | `OpDetRegProd::sqlCodigo('otd.ot_id','od.op_id','rp.id')` |
| Solo con el id | `codigoDeId($id)`, o `codigosDeIds([...])` para precargar |
| Partir lo escrito o escaneado | `partesDeCodigo($texto)` |
| Validar las tres partes juntas | `porCodigo($ot, $op, $lote)` → `[$lote, $error]` |

- El separador está en **`OpDetRegProd::SEP_LOTE`**, un solo sitio: lo leen el PHP, el SQL,
  las etiquetas, la vista y el js.
- **`armarCodigo()` devuelve el número a secas si falta la OT o la OP** (OP de producción
  para stock, sin OT): mejor eso que un `--14` que no significa nada.
- **`codigosDeIds()` precarga en una consulta**, por lo aprendido en las reservas: una
  pantalla que pregunta lo mismo miles de veces se precarga, no se reescribe. Medido: los
  14 lotes en **1 consulta**, y pedirlos otra vez cuesta **0**.
- **`porCodigo()` nombra la parte que no cuadra pero NO dice cuál sería la correcta.** El
  código tiene que venir de la etiqueta, no de adivinar en pantalla.

Verificado: **0 diferencias** entre la vía PHP y la expresión SQL en los 14 lotes.

## Registro por lote (`regprodlote`)

Tres cajas —OT, OP, Lote— con el separador dibujado entre ellas. El servidor valida el
conjunto en `buscar()`, antes de todas las comprobaciones que ya existían.

**Preparado para lector de código de barras:** un lector entrega el código completo de
corrido en el campo que tenga el foco. Tanto el js como el servidor **reparten** un código
completo que llegue en cualquiera de las tres cajas, y toleran los separadores que un lector
mal configurado puede entregar (` `, `-`, `/`, `.`, `_`). Teclear el separador salta a la
caja siguiente, sin soltar el rollo.

La ficha de confirmación **compara la OT y la OP tecleadas con las reales** y avisa antes de
continuar; `consultar()` devuelve ahora `codigo` y `ot_id` para eso. La comprobación que
manda sigue siendo la del servidor: el cliente solo ahorra el viaje.

Medido con un operario real (usuario 32, lote `2-2-6`), diez casos:

| Lo que llega | Resultado |
|---|---|
| código correcto | acepta |
| OT equivocada / OP equivocada / las dos | rechaza, nombrando la parte |
| solo el número de lote | rechaza: faltan las tres partes |
| lote que no existe / todo vacío | rechaza |
| escaneado en la caja OT, en la de Lote, con barras `/` | acepta las tres |

> El buscador sigue oculto para quien no tiene etapas con una anterior
> (`puedeEntrarPorLote()`): lógica previa, no se tocó. El usuario 46 no tiene ninguna etapa
> asignada, por eso no ve las cajas.

## Etiquetas

`etiqueta-etapa`, `etiqueta-bodega` y las de paquete de Etapa Externa imprimen el código
completo. **El QR también**: es lo que entregará el lector, y con el id suelto no habría
nada que verificar. Comprobado generando las dos etiquetas del lote 14: imprimen `2-2-14`,
el QR lleva `2-2-14` y no quedó ningún número suelto.

## Lo que falta

Las demás pantallas donde se muestra o se consulta el lote: **36 vistas y 24 controladores**
lo tocan. Ninguna de esas vistas muestra el lote en la rama de producción —verificado
archivo por archivo contra `master_20261124-01_...`—, así que el cambio no alcanza a lo que
hoy usa la empresa.

## Lo que encontro la revision (11/12/2026)

Tres cosas que el commit inicial `f1f3572d` dejaba abiertas, las dos primeras en lo que
venia a arreglar:

**El `(int)` truncaba en silencio.** `porCodigo()` convertia las tres partes sin
comprobar que fueran numeros: `(int)"1-2"` es **1** y `(int)"2a"` es **2**. El operario
que quiere el lote 12 y teclea `1-2` en la caja del lote se quedaba con el lote 1; si ese
lote es de la misma OT y OP -lo normal, misma orden-, **los digitos de verificacion
cuadran** y el registro se va al lote equivocado sin un solo aviso. Exactamente el fallo
que todo esto viene a evitar. Ahora cada parte pasa por `/^\s*\d+\s*$/` **antes** del
cast; los espacios alrededor si se aceptan, porque ` 2 ` es inequivocamente 2.

**La planilla de Etapa Externa seguia con el numero suelto, y su QR tambien.** La
planilla y la etiqueta salen en la **misma hoja**, asi que circulaban dos identidades del
mismo lote en papel: `2-2-14` en una y `14` en la otra. Peor: el QR de la planilla es el
que el operario escanea, y `14` cae en una sola caja, no trae las tres partes y la
pantalla lo rechaza. **El camino principal del modulo quedaba roto.**

**El lector solo funcionaba desde la primera caja.** El salto de foco estaba en un
`keydown` que **consumia** el separador. En la ultima caja no hay "siguiente", asi que el
foco se quedaba ahi y el lector dejaba `2214` de una pieza; y como el separador nunca
llegaba al valor, el reparto del servidor tampoco podia rescatarlo. Ahora el reparto va
en el `input` **en cascada**: la caja se queda con la primera parte y pasa el resto a la
siguiente, que vuelve a aplicar la misma regla. Funciona desde cualquiera de las tres.

Y dos cierres mas:

- **El digito de verificacion ya no viaja al navegador.** `consultar()` devolvia la OT
  real para que el js la comparara: el chequeo quedaba en tramite y cualquiera podia
  pedir ids por la ruta y quedarse con el codigo completo, el producto y los kilos de
  lotes ajenos. Ahora **el servidor** compara, con el mismo `porCodigo()` que usa
  `buscar()`, y las tres partes son **obligatorias** tambien en la ficha.
- **`sqlCodigo()` solo acepta nombres de columna** (lista blanca). Interpolaba sus
  argumentos sin escapar; hoy no tiene llamadores, pero el dia que una pantalla le pasara
  un alias venido de un `$request` seria inyeccion en el `selectRaw`. Y cuenta el `0`
  igual que el `NULL`, para no separarse de `armarCodigo()`.

Verificado: las cuatro formas de basura se rechazan y el codigo legitimo `1-1-2` se
acepta; los tres intentos de inyeccion en `sqlCodigo()` se rechazan y la expresion sigue
dando **0 diferencias** con la via PHP en los 15 lotes; la ficha no devuelve `ot_id` en
ninguno de los tres casos; y `buscar()` sigue aceptando el codigo correcto y el escaneado
por las dos cajas, y rechazando la OT equivocada y la basura.

## Las pantallas de planta en el telefono (11/12/2026)

El sistema se usa de pie junto a la maquina, y muchas veces desde un telefono. El camino
del operario sale de los permisos, no de suponer: el rol *Etapas de Produccion* tiene **un
solo menu**, `regprodlote`, y desde ahi el sistema lo lleva a `opdetregprodtemp/crear` y,
si le rechazaron un registro, a `editar` —que **usa el mismo `form.blade.php`**, asi que se
arregla solo—. Dos usuarios tienen hoy ese rol: `gcampos` y `mezclas`.

**`input-group` NUNCA se apila.** El buscador de lote se hizo con un `input-group` de tres
cajas mas el boton: en un telefono quedaban aplastadas hasta no leerse ni el rotulo de cada
una. Va en rejilla (`col-xs-4`) con el rotulo encima —que ademas hace de separador sin
gastar ancho— y el boton debajo a lo ancho.

**`table-responsive` no adapta nada:** solo mete la tabla en un carril con scroll
horizontal. En la tabla de lotes de origen eso dejaba fuera de la vista **las dos columnas
que el operario tiene que llenar**. Hay una sola definicion del formato para todo el
modulo en **`public/assets/pages/css/tabla-ficha-movil.css`**: por debajo de 768px, una
tabla con la clase `.tabla-ficha-movil` se dibuja como fichas apiladas, y cada celda
muestra su rotulo desde `data-rot`. En pantalla normal **no cambia nada**.

- En las tablas de DataTables el `data-rot` se pone en `createdRow`, y hay que **soltar el
  `scrollX`** en pantalla estrecha (`$(window).width() >= 768`): el carril impediria ver
  las fichas. Los anchos que DataTables escribe en el propio elemento se anulan con
  `width:100% !important` —un estilo en linea gana a la hoja—.
- Aplicado a las tres tablas de planta: lotes de origen, *Primera etapa* (9 columnas) y
  *Rechazados* (el motivo del rechazo entero a la vista, que es lo que hay que leer para
  corregir).

**Veintiun campos de solo lectura contra seis editables.** Medido en el formulario de
registro a 375 px: el primer campo que el operario puede escribir estaba a **1.473 px**,
casi dos pantallas de desplazamiento antes de poder trabajar. Los de contexto pasan a
**dos por fila** y compactos; no se ocultan, porque sirven para confirmar que se registra
lo correcto, pero son para mirar. La clase la pone `planta-movil.js`, porque en CSS no se
puede seleccionar un contenedor por lo que lleva dentro sin `:has()`.

| A 375 px | Antes | Despues |
|---|---|---|
| Hasta el primer campo editable | 1.473 px | **712 px** |
| Alto total de la pantalla | 3,2 pantallas | **2,1 pantallas** |
| Desborde horizontal / solapes | — | no / 0 |

**Los campos no bajan de 16px**: por debajo, el navegador del telefono hace zoom solo al
enfocar el campo y descoloca la pantalla. Y las cajas del codigo llevan
`inputmode="numeric"`, para que salga el teclado de numeros.

Verificado renderizando las pantallas reales y abriendolas a 375 px y a 1280 px: en
escritorio los campos conservan sus anchos originales (80 px, 398 px…) y la tabla vuelve a
sus cinco columnas con el pie en una linea.

## El codigo en el resto del sistema, y la etiqueta en el telefono (11/12/2026)

### La etiqueta se cortaba en el telefono

Una etiqueta tiene una medida **fisica**: 10,4 cm, porque sale de una impresora termica. En
un telefono eso son 393 px y el modal mide menos, asi que el QR salia partido y los botones
*Cerrar* e *Imprimir* quedaban tapados.

**La medida no se toca** —imprimir etiquetas de otro tamaño es peor que no verlas—. Lo que se
encoge es la vista: `public/assets/pages/scripts/etiqueta-movil.js` mide el ancho disponible
y, **solo si la etiqueta no cabe**, la escala entera. Al imprimir, una regla `@media print`
quita la escala y el papel sale igual. Dos detalles que hay que respetar al tocarlo:

- Se mide **sin** la escala puesta, o en el segundo pase se mide lo ya encogido y la etiqueta
  se va achicando sola.
- Hace falta una **caja con `overflow`**, porque `transform` no cambia el espacio que el
  elemento ocupa: sin ella quedan scroll horizontal y un hueco en blanco.

El dialogo del modal tenia **440 px fijos**. Con `max-width` se ajusta, y en escritorio sigue
midiendo 440 px exactos. Es `generales/modaletiquetaetapa.blade.php`, **compartido por 17
pantallas**, por eso el cambio se limita a eso y a apilar los botones del pie.

**El titulo lo pone la etiqueta.** Decia `Reg. #15`, y lo escriben **cinco javascript**, uno de
ellos `general.js`, que tambien corre en produccion. En vez de tocar los cinco, la etiqueta
—que trae su codigo del servidor en un `meta`— lo escribe en el modal que la contiene. Si se
abre sola no hay nada que rotular; el `try` cubre el iframe de otro origen.

| Medido | A 356 px (el modal en un telefono) | A 1280 px |
|---|---|---|
| Escala | 0,906 | ninguna |
| La etiqueta | entera, QR completo, sin scroll | 393 px = **10,4 cm** |

### Donde se muestra el codigo, ahora

El numero suelto se cambio por `OT-OP-Lote` en **todo lo que lee el usuario**. Barrido final:
**0** sitios con el formato viejo. El `id` sigue usandose donde es una **clave** —el `onclick`
que pide la etiqueta, los `data-*`, los `name` de los formularios—: lo que cambio es lo que se
lee, no lo que se envia.

Dos vias, segun quien pinta:

- **Lo pinta el servidor** (Blade): `OpDetRegProd::codigoDeId($id)`. Son las 7 vistas de
  `ccregistmuestra`, `despachoord/form` y `formedit`, `despachosol/form` y `formedit`,
  `despachoordrec/form`.
- **Lo pinta el javascript**: el codigo viaja **ya armado** en la respuesta (`lote_codigo` o
  `codigo`), porque el front no conoce la OT ni la OP y armarlo alli seria una segunda
  definicion. En las consultas en crudo lo arma `OpDetRegProd::sqlCodigo()`.

**Los `LEFT JOIN` son LEFT a proposito.** Para llegar a la OT hay que pasar por
`opdet → op → otdet`. Con `INNER`, un lote cuya OP no tenga item de OT detras **desapareceria
del listado** del supervisor. Con `LEFT` aparece, con el numero a secas. Verificado contra la
base: 16 lotes, 16 filas, **el join no pierde ni duplica**.

**Un bucle de lotes se precarga.** `codigoDeId()` guarda lo consultado, pero la *primera* vez
de cada lote es una consulta: en una pantalla de despacho con muchos lotes eso es un N+1. Las
cuatro vistas de despacho llaman antes a **`codigosDeIds()`** —que existia desde el 11/12 sin
un solo llamador—. Medido: **16 lotes en 1 consulta, y el bucle despues en 0**.

Verificado: SQL contra PHP, **0 diferencias** en los 16 lotes; las **21 vistas** tocadas
compilan sin error; y ninguna fila del listado se queda sin codigo.

### Lo que encontro la revision del 14/12/2026

**Mostrar el codigo sin arreglar el buscador es peor que no mostrarlo.** Al pasar las
pantallas al formato nuevo, `etapaexterna` y `prodreasignacion` seguian entrando por
`find($id)` y `(int) $id`. Medido en la base: `WHERE id='2-2-16'` devuelve **el lote 2**, de
otro producto y otro cliente, con un `Warning 1292` que nadie ve. El operario lee "2-2-16" en
la etiqueta —justo porque este cambio lo puso ahi—, lo escribe, y la pantalla responde
`ok:true` con la ficha equivocada: desde ahi se imprimen la planilla y las etiquetas de
paquete de material que no es, y en reasignacion se mueve produccion de un dueño a otro. Sin
un solo mensaje de error.

Se cerro con **`OpDetRegProd::porTexto()`**, una sola puerta para todas las pantallas: un
numero limpio entra por id; con separadores se exigen las tres partes y se validan cruzadas
(`porCodigo`); lo demas se rechaza. **Nunca se castea a secas.** Si se añade otro buscador de
lote, entra por ahi.

| Lo escrito | Antes | Ahora |
|---|---|---|
| `2-2-16` | lote **2** (producto 2510) | lote **16** (producto 4565) |
| `9-9-16` | lote 9 | rechaza: la OT y la OP no son las del lote |
| `2-2-999` | lote 2 | rechaza: no existe |
| `16` | lote 16 | lote 16 |

Tambien se cerro **el cambio a medias**, que dejaba dos identificadores del mismo lote uno al
lado del otro: el badge de `despachosol` con el codigo en el tooltip y `Lote-14` en el texto;
`op/seguimiento` con "Viene de: Lote 2-2-13" y "Alimenta a: Lote-15" en la misma fila (la
consulta de **destinos** no habia recibido `sqlCodigo()`); el arbol de
`trazabilidaddocumento`, que lee `lote_codigo` pero lo arma `TrazabilidadLoteService` y de
ahi no venia; el modal *Ver origen* de `despachoord`; y el aviso de "Aprobado", que es
**justo donde el supervisor anota el numero**.

**Lo que NO lleva codigo, a proposito:** un registro de `opdetregprodtemp` todavia **no es un
lote**. El modal "Rechazar registro #15" y el nodo `es_temp` del arbol siguen con su numero
de registro; ponerles un codigo OT-OP-Lote seria rotularlos con algo que no les corresponde.

**Dos trampas de busqueda que costaron tiempo:**
- `partesDeCodigo()` devuelve **claves con nombre** (`ot`, `op`, `lote`), no posiciones.
- `grep "Lote-{{"` da **cero coincidencias** aunque las haya: `{` es metacaracter en las
  expresiones basicas de grep. Para buscar lo que se imprime, **`grep -F`**.

El `maxlength` de los buscadores era **10**, pensado para un numero suelto: un codigo de OTs
y OPs grandes no cabe y el navegador lo **corta al escribir**, sin avisar. Subido a 30, y los
ejemplos (`placeholder`) ya muestran el formato nuevo.
