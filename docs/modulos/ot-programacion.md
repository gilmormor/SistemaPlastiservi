# Enviar y programar ítems OT (`otitemenvprogprod`, `otitemprogramacion`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### BUG conocido — `otitemenvprogprod` (envío parcial):
- **Archivo:** `app/Http/Controllers/OtItemEnvProgProdController.php`
- **Problema:** Al enviar parcialmente un ítem (`cantprod < cant`), el sistema marca `sta_envprog = 1` y el ítem desaparece de la lista. Las unidades restantes (`cant - cantprod`) se pierden.
- **Causa raíz:** No hay lógica para dividir el registro ni rastrear cantidad pendiente con `cantprog`/`kgprog`.
- **Estado:** Pendiente de resolver.

---

## Programar ítems OT (`otitemprogramacion`): los filtros no llegaban (corregido 2026-12-02)

Tercer caso del mismo defecto que `otaprobar` y `otitemenvprogprod`: la ruta `otitemprogramacionpage` es **GET** y el controlador fijaba los parámetros con `$request->request->set()`, que en GET no llega porque Laravel lee de `$request->query`. Corregido con `merge()`.

Medido sobre la base local llamando al controlador real: **16 filas pasaron a 6**. Lo que entraba de más:

- Ítems que **nunca se enviaron a programación** (`kgenvprog = 0`), porque no llegaba `sta_envprog`.
- Ítems de OT no aprobadas, porque no llegaba `aux_estado`.
- Y, sobre todo, **un ítem cerrado con el botón "Cerrar programación" seguía apareciendo**: el filtro de `otdetcerr`/`otcerr` se define dentro del mismo `else` de `sta_envprog`, así que sin ese parámetro no existía. Comprobado insertando el cierre en una transacción: con el arreglo el ítem desaparece y vuelve al hacer rollback.
- `modulo_id` ya entrega su valor (un ítem pasó de `NULL` a `35`). Ningún candado cambió de estado: los tres que lo llevan es porque sus desbloqueos no incluyen el módulo 35.

**El ítem NO sale solo del listado cuando ya está todo programado.** La única condición de salida es el cierre, que es **manual**. Un ítem con `kgprog = kgenvprog` sigue a la vista con el campo "Kg a prog" en 0 hasta que alguien pulse ✖. Conviene saberlo antes de concluir que "no se programó".

**Riesgo anotado, no corregido:** en `reportOtItem` el `SELECT` trae `clientedesbloqueadomodulo.modulo_id` y `modulo.stamodapl` **sin `MAX()`** bajo un `GROUP BY otdet.id` — la misma trampa que hubo que arreglar en `reportot`. Hoy no se materializa (haría falta que el mismo cliente tuviera el desbloqueo general y el de esa misma NV, ambos con el módulo 35), pero el día que ocurra MySQL puede devolver la fila NULL y pintar el candado con el desbloqueo puesto.

**`otdet.kgprog` y `cantprog` los acumula un trigger de MySQL**, no el PHP: `vtrg_otdet_op_after_insert` (y sus gemelos de update y delete) suman `op.kgprod`/`op.cantprod` sobre `otdet`. Las líneas que lo harían en `OtItemProgramacionController` están comentadas. **El tope de kilos lo valida solo el JavaScript**; `aprobar()` no comprueba el saldo.

---

## Programación de ítems OT (`otitemprogramacion`): el orden de las columnas (2026-12-02)

La tabla `tabla-data-factura` se usa **fila a fila**: se mira el espesor y la cantidad, se escriben los kg a programar, la observación y la prioridad, y se pulsa guardar. Todo eso estaba al final de 27 columnas y ~1.570 px, así que para cada fila había que desplazarse hasta el extremo derecho. Ahora el bloque de trabajo va **primero**, detrás de la OT, y lo informativo detrás.

Orden definitivo (22 columnas): `detalle | OT | Acción | Espesor/EspProd | Cant ped/env | Kg a prog | Obs | Prioridad | Fecha | RUT(ocu) | Razón Social | OC/NV | Producto | Uni Med | EspProd(ocu) | Kg prod/prog/disp | ObsGen | 5 ocultas`.

- **Los `<th>` de `encabezadoTabla()`, el array `columns` y los `eq()` de `createdRow` se corresponden uno a uno.** Basta con que uno se desfase para que la tabla salga corrida, y no da ningún error: simplemente pinta cada cosa en la celda de al lado. Al tocar el orden hay que mover los tres.
- **La columna de kilos muestra CUATRO cifras: `ped / env / prog / falta`.** Se leen como una cadena: de lo pedido se envió tanto, de eso se programó tanto, y falta tanto. Antes eran tres (`kgprod / kgprog / kgenvprog`) y la tercera —que es **lo enviado**— iba rotulada `disp`: `837,00 / 781,20 / 781,20` se leía como si quedaran 781,20 por programar cuando quedaban **0**, y el saldo no aparecía en ninguna columna pese a ser justo lo que la pantalla precarga en el campo "Kg a prog". **Al tocar esta celda, comprobar que la cuarta cifra coincide con el valor del input** — es la verificación que detecta el desfase. **Lo que falta por enviar a programación se mide en UNIDADES, no en kilos** — así lo decide el servidor: `OtItemEnvProgProdController` cierra el envío con `if (cantenvprog >= cant) sta_envprog = 2`. **La resta `kg − kgenvprog` NO es un faltante**: los kg pedidos se calculan con el espesor del acuerdo técnico y los enviados con el **espesor de producción**, que suele ser menor para ahorrar materia prima (ver [[cc-espesor-comprometido-vs-productivo]]). Verificado en 4 ítems: la razón `kgenvprog/kg` coincide dígito a dígito con `espesorprod/at_espesor` (OT 13: 781,20/837,00 = 0,056/0,060 = 0,93333). Poner esa resta como "pendiente" hace creer que falta material cuando no falta nada — se llegó a escribir así en el `title` y hubo que corregirlo.
- **Columnas juntadas** (código+nombre de producto, OC+NV, cant pedida+enviada, los kilos). El dato que pierde columna propia va en el `title`. Como el `data` de la columna es uno solo, llevan `render` que devuelve los dos valores en `type === 'filter'` y el número en `type === 'sort'` — sin eso, buscar por la NV o por el nombre del producto deja de encontrar y los kilos ordenan como texto.
- **Los ids con `valor` pasaron del `<td>` a un `<span>` dentro de la celda compartida**: `kgprodOrig{id}`, `kgprog{id}`, `kgenvprog{id}`. El js los lee por id (`$("#kgprog"+id).attr("valor")` valida cuánto se puede programar y arma lo que se envía), así que **no quitar esos spans ni sus atributos** aunque parezcan decorativos.
- Verificado con el DataTables real del proyecto y datos reales: 22 `<th>` = 22 `columns`, los 11 ids por fila siguen respondiendo, la búsqueda encuentra por NV, producto y razón social, el orden de kilos y cantidades es numérico, y la tabla entra en **1.417 px de un viewport de 1.440 sin scroll horizontal** (el bloque de trabajo cabe en los primeros ~660 px).

---

## Programar más kilos de los enviados: el tope avisa, ya no corta (2026-12-02)

Un ítem con el saldo en 0 (`kgenvprog − kgprog`) no podía programarse más: el JS cortaba con *"Cantidad supera lo disponible"*. Pero el saldo en 0 **no significa que ya no quede nada que programar**, porque los kg enviados se calculan con el **espesor de producción** y los pedidos con el del acuerdo técnico (otdet 16: pedidos 837,00 / enviados 781,20 / programados 781,20). Producción necesita poder programar por encima de lo enviado; el ítem **se cierra a mano**, con el botón de cerrar programación de su fila.

- El tope vivía **solo en el JS** (`otitemprogramacion/index.js`, commit `67bb3330` del 17/04/2026). `OtItemProgramacionController@aprobar` y `OpStoreRequest` **no comprueban el saldo** (`kgprod` solo pide `numeric|min:0`), así que ablandar la pantalla bastó.
- Ahora es un **aviso confirmable** ("Supera los kg enviados a programacion… ¿Continuar?"). **Cancelarlo aborta**: antes el primer modal se cancelaba y el flujo seguía igual al "¿Aprobar?", así que cancelar no servía de nada.
- **Se quitó el modal "¿Cerrar OtDet {id}?"**, que saltaba cuando `kgprog + kgprod >= otdet.kgprod` y, al Aceptar, mandaba `statusCerrar_otDet = 1`: el controlador insertaba `otdetcerr` y **cerraba el ítem solo**. Invitaba a cerrar justo el caso que debe quedar abierto. `statusCerrar_otDet` ya solo lo manda en 1 `cerrarOpDet()`, que es el botón.
- Verificado extrayendo `procesarRegOt()` del archivo real y ejecutándola en Node con stubs, contra la versión nueva y la de `HEAD`:

| Caso | Antes | Ahora |
|---|---|---|
| saldo 0,00, escribe 200, acepta | "Cantidad supera lo disponible" · **no envía** | aviso + "¿Aprobar?" · **envía** `kgprod=200`, `statusCerrar_otDet=0` |
| saldo 0,00, escribe 200, cancela el aviso | no envía | no envía |
| dentro del saldo | "¿Aprobar?" · envía | igual |
| dentro del saldo pero `kgprog+kgprod >= kgprodOriginal` | **"¿Cerrar OtDet 16?"** + "¿Aprobar?" · envía `statusCerrar_otDet=1` (**cerraba el ítem**) | solo "¿Aprobar?" · `statusCerrar_otDet=0` |

- Este archivo **no existe en la rama de producción**. Riesgo cero fuera del módulo.
- Anotado sin tocar: `op.cantprod = round(kgprod * otdet.cant / otdet.kg, 2)` — las unidades de la OP salen de lo **pedido**, así que 200 kg extra dan 286,74 unidades; y si `otdet.kg` fuera 0 (existe al menos un caso, otdet 1) habría división por cero.

---

## `otitemprogramacion`: las celdas de cantidad y de kilos, en varias líneas (2026-12-03)

Las dos celdas juntadas no cabían en su columna. Ahora se parten:

| Celda | Antes | Ahora |
|---|---|---|
| **Cant ped/env** | `100.000 / 100.000` (17 caracteres) | las dos cifras **una por línea** |
| **Kg ped/env/prog/falta** | `586.872,00 / 5.643,00 / 0,00 / 5.643,00` (**39 caracteres**) | **2 líneas de 2**: arriba lo que viene de la OT (pedido y enviado), abajo lo que se decide aquí (programado y falta) |

Los `<th>` se apilan igual (`Cant / ped / env` y `Kg / ped/env / prog/falta`), así que cada rótulo queda sobre su cifra.

**Medido en el navegador real**, con el peor caso de la base (otdet 18, 586.872,00 kg) y renderizando el `createdRow` de `HEAD` junto al nuevo:

| | ANTES | AHORA | ahorro |
|---|---|---|---|
| Cant ped/env | 130 px | **67 px** | 63 px |
| Kg ped/env/prog/falta | 258 px | **153 px** | 105 px |
| **las dos juntas** | 388 px | **220 px** | **168 px** |
| alto de la fila | 34 px | 46 px | +12 px |

- **Los cinco `<span>` con su `id` y su `valor` siguen intactos** (`kgped`, `kgenvprog`, `kgprog`, `kgfalta`, `kgprodOrig`): el js los lee por id para validar cuánto se puede programar y armar lo que se envía. Verificado con las tres filas reales. El `kgprodOrig` sigue con `display:none` y no se ve.
- `white-space:nowrap` se conserva —impide que un número se parta solo— y **no estorba a los `<br>` explícitos**. Se añadió `line-height:1.2` a las dos celdas para que las líneas no queden separadas.
- El alto de la fila sube 12 px en la prueba aislada, pero en la pantalla real la fila ya la marca el `<textarea>` de observación, que es más alto; y la celda de espesor ya iba en dos líneas.
- Este archivo **no existe en la rama de producción**.

### Y las columnas se estrecharon al contenido (mismo día)

Los anchos se declaran **una sola vez, en `columnDefs`** (lo dice el comentario del archivo). Dos bajaron:

| Columna | Antes | Ahora | Qué marcaba el ancho |
|---|---|---|---|
| **3 — Espesor** | 68 px | **52 px** | **el título**: `Espesor/EspProd` pedía 67 px y el contenido solo 52 |
| **5 — Kg** | 160 px | **153 px** | **el contenido**: el título pide 71 px y la cifra más larga 153 |

- El título del espesor pasó a **`Esp / AT / prod`** en tres líneas (43 px). El `title` del `<th>` conserva el nombre completo, así que no se pierde nada.
- **Se quitó la barra del contenido del espesor** (`aux_text + '/<br>' + ...` → `aux_text + '<br>' + ...`): separadas en dos líneas ya no separaba nada y costaba 3 px. Es lo que permite bajar a 52.
- **Medir el ancho de una celda dentro de una tabla no sirve**: el `<td>` se estira al ancho de su columna, que es el máximo entre el `<th>` y el contenido. La primera medición salió mal por esto. Hay que medir cada texto **suelto**, en un `<span>` con la misma fuente, y sumarle el padding (8 px a cada lado).
- La cifra más larga de la base es **586.872,00** (otdet 18) y es un **dato erróneo**: viene del `at_peso` del producto 4503, inflado ×100. El resto no pasa de 9.642,24. Si ese peso se corrige, la columna podría bajar a ~137 px.
- Ahorro total de las tres columnas respecto a antes de los dos cambios: **456 → 272 px (184 px)**. De esta parte son 23 px (16 del espesor + 7 de los kg). Verificado con los CSS reales del proyecto: **ninguna celda se corta**.

### Y la columna Producto pasó detrás de Prioridad (mismo día)

La columna **Producto** estaba en la posición 13, detrás de Fecha, RUT, Razón Social y OC/NV. Ahora va en la **9**, justo detrás de Prioridad, con el bloque de trabajo de la fila. Fecha, RUT, Razón Social y OC/NV bajan una posición (10, 11, 12 y 13); de la 14 en adelante no cambia nada.

- **Son CUATRO sitios que se corresponden uno a uno** y hay que mover los cuatro: los `<th>` de `encabezadoTabla()`, el array `columns`, los `eq()` de `createdRow` y los `targets` de `columnDefs`. **Un desfase no da ningún error**: simplemente pinta cada cosa en la celda de al lado.
- Los `eq()` que se movieron: Fecha **9 → 10**, OC/NV **12 → 13**, Producto **13 → 9** (ocho `eq()` seguidos, con `name`, `id`, `file{id}` y los tres `aux_obs*` que lee el modal de observaciones). RUT (11) y Razón Social (12) no tienen `eq()`: los pinta DataTables.
- **El ancho viaja con la columna**, no con el índice: Producto se lleva sus 150 px a la 9 y Fecha, Razón Social y OC/NV bajan con los suyos (70, 140 y 85).
- Verificado: **22 `<th>` = 22 entradas en `columns`**, los `eq()` usados pasaron de `0-9, 12, 13, 14, 15, 21` a `0-10, 13, 14, 15, 21`, y `node --check` da sintaxis válida.
- Este archivo **no existe en la rama de producción**.

## La habilitación de un cliente bloqueado se gasta al enviar el último ítem

**El caso.** Cobranza habilita la NV 36017 en `clientedesbloqueado/crear/1` y le
marca el módulo 34 (*Enviar ítem a Programación*). La NV tiene 3 ítems. Se
envía el primero y los otros dos quedan bloqueados: hay que volver a pedir la
habilitación por cada ítem.

**Por qué.** `OtItemEnvProgProdController@aprobar()` llamaba dos veces a
`clienteBloqueado()`: la primera con `deldesbloqueo = 0` (solo pregunta) y la
segunda con `deldesbloqueo = 1`, que **borra** la fila de
`clientedesbloqueadomodulo` y la registra en `clientedesbloqueadomodulodel`.
Esa segunda llamada corría en cada ítem, sin mirar si quedaban más. La
habilitación es por **nota de venta**, pero se consumía por **ítem**.

**La regla.** La habilitación se gasta solo cuando, con el envío que se acaba
de guardar, ya no queda nada por mandar a programación de esa nota de venta.

Decidido con el usuario el 15/12/2026: un ítem que requiere fabricación y
**todavía no tiene OT aprobada cuenta como pendiente**. La habilitación se
conserva hasta que ese ítem se cree, se apruebe y se envíe. El precio asumido:
si ese ítem nunca se envía, la habilitación queda abierta en este módulo.

### Dos trampas de la implementación

**El orden importa.** El cálculo va **después** del `save()`. Antes de guardar,
el ítem que se acaba de enviar se contaría a sí mismo como pendiente y la
habilitación no se gastaría jamás.

**No comparar contra `notaventadetalle.cant`.** Fue el primer intento y estaba
mal: **la OT no se crea con la cantidad de la NV**, sino con el saldo
(`cant + cantext − lo ya solicitado a despacho`, ver `otnv/form.blade.php`), y
una línea totalmente solicitada ni siquiera entra en la OT. Comparar contra
`cant` dejaba la habilitación viva **para siempre** en cualquier línea que ya
tuviera solicitud de despacho: **69.476 de 80.493 líneas vivas** de la base.
El candado financiero no volvía a cerrarse. Lo detectó el revisor antes del
commit.

`quedaItemPorEnviar()` mira dos cosas, sin reconstruir cantidades:

1. **Ítems ya en una OT** viva y no anulada con `sta_envprog <> 2`. Es la misma
   definición que usa el listado de la pantalla.
2. **Líneas sin OT todavía** que requieren fabricación y conservan saldo por
   fabricar. Lo solicitado se lee de `vista_sumsoldespdet`, que es de donde lo
   lee la propia OT: una sola definición del número.

El enlace línea a línea existe y es `otdetnvdet`, la tabla puente que escribe
`OtNvController` al crear la OT. Se excluyen las OT anuladas (`otanul`), que no
borran ni la `ot` ni el `otdet`.

### Lo que NO se tocó

`clienteBloqueado()` de `app/Helpers/biblioteca.php` queda igual: lo usan
cotización, nota de venta, despacho y facturación, todos en producción. El
cambio vive entero en el controlador.

### Medido (BD plxprod_modprod_nube_07-12-2026)

| NV | líneas a fabricar | pedido | enviado | la habilitación |
|---|---|---|---|---|
| 36046 | 1 | 255.000 | 255.000 | se gasta |
| 36017 | 2 | 23.000 | 8.000 | se conserva |
| 36001 | 3 | 932 | 0 | se conserva |

Caso reproducido en transacción revertida sobre la NV 36001: con la OT
cubriendo solo el saldo (la mitad ya despachada) y todo enviado, la
habilitación **se gasta**; al dejar un ítem pendiente, **se conserva**.

Sin nota de venta, `quedaItemPorEnviar()` devuelve `true`: no se gasta lo que no
se puede verificar.

### Dos cosas más que entraron con el cambio

- **`aprobar()` ahora comprueba permiso** (`listar-envia-item-ot-prog`), no solo
  `$request->ajax()`. La ruta modifica `otdet` y puede consumir una habilitación
  financiera. Verificado que no deja fuera a nadie: los roles con acceso hoy son
  Administrador y Val AT.
- **El consumo va en `try/catch`.** Si fallara, el envío ya está guardado: se
  registra en el log y la habilitación se conserva, en vez de devolver un error
  que llevaría al usuario a reintentar un envío ya hecho.

## Lo mismo en Programación (módulo 35) — 15/12/2026

El usuario lo vio venir al probar en marcha blanca: `otitemprogramacion` tenía
el mismo patrón, y **en dos métodos**: `aprobar()` (crea la OP) y
`cerraropdet()` (cierra el ítem). Ambos consumían la habilitación por ítem.

**Decisión del usuario:** la habilitación se conserva hasta que se programe y se
cierre **todo** lo de la nota de venta, incluidos los ítems que todavía no se
han enviado a programación. Cobranza habilita una vez y no vuelve a intervenir.

### Una sola definición, en `app/Services/HabilitacionNvService.php`

Para no tener el mismo cálculo escrito en dos controladores:

- `quedaPorEnviar($nv)` — módulo 34. Pendiente = ítem en OT viva con
  `sta_envprog <> 2`.
- `quedaPorProgramar($nv)` — módulo 35. Pendiente = ítem en OT viva **no
  cerrado** (`otdetcerr`), que es cuando deja de aparecer en esa pantalla.
- Ambos terminan en `hayLineaSinOt()`: líneas que requieren fabricación, sin OT
  todavía y con saldo por fabricar.

Las dos excluyen OT anuladas (`otanul`) y cerradas (`otcerr`).

### Un fallo que apareció de paso

**`cerraropdet()` nunca enviaba `notaventa_id`.** El módulo 35 tiene
`stamodapl = 1`, así que `clienteBloqueado()` busca la habilitación **por nota
de venta**; con el dato nulo no la encontraba nunca. Resultado: un cliente al
que cobranza **sí** había habilitado no podía cerrar la programación. Es
anterior a este cambio. Corregido con el mismo patrón de `aprobar()`.

### Medido (transacción revertida, NV 36001 con 3 ítems)

| Paso | La habilitación |
|---|---|
| cerrado 1 de 3 | se conserva |
| cerrado 2 de 3 | se conserva |
| cerrado 3 de 3 | **se gasta** |
| se reabre uno | se conserva |

Coste: 1 consulta, 0,5 ms.

### El módulo 33 (Aprobar OT) NO tiene este problema

Aclarado por el usuario el 15/12/2026 y verificado en el código: **Aprobar OT
aprueba la OT entera con todo su detalle, no ítem por ítem**. `aprobar()` y
`rechazar()` de `OtAprobarController` se llaman una sola vez por OT, así que la
habilitación se consume una vez, que es lo correcto. No hay nada que cambiar.

Dos observaciones, por si alguna vez importan:

- Si una nota de venta llegara a tener **más de una OT**, aprobar la primera
  gastaría la habilitación. Hoy no ocurre: medido en la base, 0 notas de venta
  con más de una OT y 0 OT que cubran más de una nota de venta.
- `rechazar()` también consume la habilitación, aunque no se procese nada. Es el
  comportamiento actual; no se ha tocado.
