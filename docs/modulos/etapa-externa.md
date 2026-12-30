# Módulo Etapa Externa (`etapaexterna`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Módulo Etapa Externa (`etapaexterna`) — implementado 2026-11-18:

Entre una etapa y la siguiente (hoy, extrusión/impresión → sellado) hay un proceso que se ejecuta **fuera del sistema**: el operario no tiene computador donde registrar. El supervisor imprime una planilla (formato DP REG.06) con la etiqueta del lote de origen incluida, y las etiquetas que se pegan a cada paquete.

- **Se ancla solo en el lote** (`opdetregprod_id`). No toca el registro de producción ni sus pantallas. Es **temporal por diseño**: el día que esto sea una etapa real, se quita el menú.
- **La etapa de proceso se deduce** de la OP del lote (la siguiente por `areaproduccionsucetapaprod.orden`). Máquinas y operarios se filtran por esa etapa + sucursales del usuario.
- **Tablas:** `etapaextplanilla` y `etapaextetiqueta` (una fila **por tirada**, con `cantidad` = copias; `kilos`/`unidades` son **por paquete**).
- **Amarre suave:** las etiquetas heredan máquina y operario de la planilla si existe, pero **no la exigen** (si se bloqueara, un día sin impresora frenaría la producción).
- **Trazabilidad hacia el registro de producción: derivada, sin campo destino.** Se obtiene de `opdetregprod_origen` (aprobados) y `opdetregprodtemp_origen` (en curso) — método `destinosLote()`. **No agregar un campo `destino_id`:** un lote alimenta a VARIOS registros (lote 38 → #39 con 10 kg y #41 con 90 kg; lote 2 → 3, 6, 14 y 42), y un campo único no lo representa. Además así funciona para los lotes anteriores al módulo y no hay que tocar el registro de producción.
- Solo acepta lotes con `aprobstatus = 2`. Permisos: `listar-proceso-intermedio`, `crear-proceso-intermedio` (`database/seeds/etapaexterna.sql`).

**Fase 2 — forma de embalar en OT y OTNV (implementada 2026-11-19):**
- **OT libre** (`ot/formnew.blade.php`): columna visible "Forma Embalar" entre Observación y Kg. Se guarda **solo en `otdet`**: el cliente de la OT libre es PLASTISERVI SA (producción para stock), así que no corresponde registrarlo como acuerdo en `cliente_producto`.
- **OTNV** (`otnv/form.blade.php`): columna "Emb" con el mismo modal que la observación (`nomcampo="campo_formaembalar"`). Se guarda en `otdet` **y** actualiza `cliente_producto`; se precarga desde ahí al crear/editar (`formasEmbalarCliente()`).
- En `cliente_producto` solo se **actualiza**, nunca se inserta: esa tabla (3.436 filas) la alimentan otros flujos y crear filas cambiaría lo que ven las pantallas que listan productos por cliente.
- Un valor vacío o null **no pisa** lo ya guardado.
- Ojo al tocar `ot/formnew.blade.php`: el `colspan` del pie ("Total Kg") tuvo que pasar de 3 a 4 por la columna nueva.

**Los selects de Maquina y Operario son buscables (2026-12-04):** la etapa puede tener hasta 12 maquinas (hay 55 en total) y 20 operarios, asi que los cuatro `<select>` de los dos modales —`pl_maquina_id`, `pl_operario_id`, `et_maquina_id`, `et_operario_id`— llevan **`selectpicker` + `data-live-search="true"`** (bootstrap-select **1.13.9**, ya cargado por el layout). Escribir `4` deja E04, E14, E24, I04, S04, S14 y S24.

- **Lo que cambia por codigo NO se ve sin `refresh`.** bootstrap-select pinta un boton propio con la lista ya construida: un `.html()` o un `.val()` sobre el `<select>` de abajo no lo tocan. Funcion nueva **`refrescarBuscador()`**, que llaman `cargarSelect()` —el unico sitio que rellena esos cuatro— y `precargarDesdePlanilla()`. Medido: `.val(4)` sin refresh deja el boton en *"Seleccione..."*; con refresh pasa a **E04**, y `$(sel).val()` sigue devolviendo `"4"`, asi que `guardarEtiqueta()` lee lo mismo de siempre.
- **Tambien se refresca en `shown.bs.modal`**: el ancho del boton se calcula al dibujarlo y con el modal oculto el elemento no tiene medidas. Verificado que ocupan los 568 px del modal de planilla y los 269 de cada columna del de etiquetas, no 0.
- `refrescarBuscador()` comprueba `hasClass('selectpicker')` y que el plugin exista, asi que **sirve igual para un select normal** y no se rompe si algun dia se le quita la clase a uno.
- **`et_planilla_id` tambien es buscable** (2026-12-04): la opcion lleva numero, maquina y responsable (`Planilla #24 — E04 / Carlos Marileo`), asi que se filtra por cualquiera de los tres. **No pasa por `cargarSelect()`** —lo rellena `abrirModalEtiqueta()` con un `.html()` propio—, asi que su `refrescarBuscador()` esta escrito aparte, en los tres puntos: tras pintar las opciones, tras preseleccionar la mas reciente y en `shown.bs.modal`.
- **Elegir una planilla sigue precargando su maquina y su responsable:** bootstrap-select dispara el `change` del `<select>` nativo, asi que el handler de siempre no se toco. Verificado: eligiendo la #24 el modal pasa a E04 / Carlos Marileo, con los valores 4 y 3.
- **Caso sin planillas comprobado:** `abrirModalEtiqueta()` no lanza excepcion, el grupo sigue oculto, sale el aviso naranja y los otros dos selects conservan su ancho.
- Probado con un banco que monta los `<select>` **reales de la vista** y las funciones **reales del js** con las 55 maquinas y 20 operarios de la base: filtra por `4`, por `E0` (9 resultados) y por `carlos` (los dos Carlos).
- **El plugin ya esta traducido en `theme/lte/layout.blade.php:139-156`** (`noneSelectedText`, `noneResultsText`, `countSelectedText`, `maxOptionsText`, `selectAllText`), asi que no hay nada que traducir. **Un banco de pruebas que carga el plugin sin el layout sale en ingles**: el fallo es del banco, no de la pantalla — ya paso una vez y se llego a afirmar lo contrario. Por lo mismo, el `title="Seleccione..."` de los cuatro selects es **redundante** con el `noneSelectedText` de ahi.
- El select de planilla (`et_planilla_id`) vive dentro de `#grupoplanilla`, que nace con `display:none`: **solo aparece si el lote ya tiene alguna planilla impresa**. Sin planillas se ve en su lugar el aviso naranja. Conviene saberlo antes de buscarlo en pantalla.

**El listado (`etapaexterna/listado`) abre la etiqueta del lote y la planilla (2026-12-04):** las columnas **Lote**, **Producido en** y **Planilla** pintaban numeros sueltos; el rastro estaba a la vista pero no se podia abrir nada.

- **La etiqueta del lote NO se reimplementa:** cada numero llama a `verEtiquetaEtapaConPermiso()` de `general.js` —permiso `ver-etiqueta-registro-produccion`, modal `generales/modaletiquetaetapa`—, el mismo camino de las otras 10 pantallas. La vista solo **incluye** el modal y el hidden `#venmodant`, y **carga `general.js`, que esta pantalla no cargaba** (sin eso la funcion no existe: comprobado en vivo, `typeof` daba `undefined`).
- **"Producido en" trae VARIOS lotes** (`GROUP_CONCAT` del controlador: el lote 50 alimenta a 9 registros), asi que se corta por la coma y va un enlace por cada uno.
- **La planilla tiene modal propio, no `generales/modalpdf`:** la hoja es **letter landscape** y pide 1.020 px. Se carga con `?modal=1`, que evita que el documento dibuje su propio boton Imprimir —el del pie del modal lo sustituye— y el iframe se suelta al cerrar. Al lado del numero va ademas el boton de impresora que imprime directo, igual que el de la columna Accion (que ahora lleva `title="Imprimir etiquetas Proceso externo"`).
- **Al pintar HTML en una celda, el `render` tiene DOS trampas, no una** (las dos costaron una vuelta cada una):
  - **`type === 'filter'` debe devolver un STRING.** Devolviendo el numero, DataTables **1.10.19** deja el texto de busqueda de esa columna **vacio** y no encuentra nunca. Medido: buscar `50` daba **1 fila de 2**, y el `_aFilterData` de Lote y Planilla salia en blanco.
  - **Hay que atender tambien `type === 'type'`**, que es con lo que DataTables deduce si la columna es numerica. Sin eso ordena como texto y la planilla **10 sale antes que la 9**.
- Verificado en la pantalla real con las 5 tiradas de la base: `#50` abre su etiqueta (MEZCLADO), `#51` de los destinos abre la suya (EXTRUSION, la etapa siguiente), la planilla #10 se ve entera sin scroll horizontal, buscar `50` da 2 y `51` da 3, un texto imposible 0, y el orden de planilla es 1,7,8,9,10 / 10,9,8,7,1. Consola limpia.
- Ni `listado.blade.php` ni `listado.js` ni `generales/modaletiquetaetapa.blade.php` existen en la rama de produccion, y `general.js` solo se llama, no se toca.

**El modal de editar un campo de texto es COMPARTIDO (ojo al tocarlo):** `generales/editarcampotex.blade.php` lo incluyen **cinco** pantallas — `otnv/form` y, **en producción**, `guiadesp/form`, `dteguiadesp/form`, `dtefactura/listarguiadesp` y `despachoord/listardespachosol` —, y en las de guía y factura edita el **nombre del producto y la unidad de medida que van al XML del DTE**. Ese archivo existe en la rama de producción y es idéntico: **lo que se le haga llega allá con el merge.**

- Por eso el `<textarea>` (3 filas) es **opcional**: lo pide la vista con `@include(..., ['auxEditCampoMultilinea' => true])`. Sin esa variable se pinta el `<input>` de siempre, byte a byte. Verificarlo renderizando el modal sin la variable y comparando con la versión anterior.
- **El tope de cada campo se lee de `INFORMATION_SCHEMA`**, no escrito a mano (`otdet.obs` 100, `otdet.formaembalar` 200). Viaja en el atributo `maxlen` del enlace y `otnv/crear.js` lo aplica **al abrir**: el modal es uno solo para los dos campos, así que hay que ponerlo cada vez **y quitarlo** si el enlace no lo trae, o se queda el del campo anterior.
- **Lo que se guarda es una sola línea:** al aceptar, los saltos se convierten en espacio (junto al reemplazo de comillas dobles que ya existía). En 100 y 200 caracteres no caben párrafos y un `\n` en `otdet.obs` descuadra el PDF de la OT.
- El textarea conserva `id`, `name`, `class`, `tipoval`, `required` y placeholder, así que `verificarDato()` lo valida igual (`serializeArray()` y `getElementById().value` no distinguen input de textarea).

**Bugs preexistentes detectados aquí (no corregidos):** `OtController` y `OtNVController` declaran ambos la función global `consultaindex()` — cargar los dos en un mismo proceso PHP es fatal (no afecta a las peticiones normales). Y en `OtNVController@editar` el `compact('sucurArray')` emite un Notice porque esa variable se declara dentro del closure del join. Además `otnv/formedit.blade.php` (778 líneas) es código muerto: no lo incluye nadie.
