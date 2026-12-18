# Registro de producción (`opdetregprodtemp`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Editar un registro de producción: log de cambios y dueño (2026-11-30)

`OpDetRegProdTempController@actualizar` es **el único punto por donde se edita** un `opdetregprodtemp` — tanto desde el listado de siempre como desde el atajo de `regprodlote`—. Dos cosas viven ahí:

**1. Cada edición queda en `logcambio`** (`guardarLogCambioModelo`, igual que producto, cliente o el acuerdo técnico). El original se fotografía **antes** de la transacción —después del `update()` ya no existe— y la comparación se hace justo antes del `commit`, dentro del `try`.

- **La máquina va como un dato del registro, NO como relación.** La fila de `opdetregprodtempmaq` se borra y se recrea en cada edición, así que comparada como relación salía siempre "eliminada" y "nueva" por el cambio de `id`, aunque fuera la misma máquina. Por valor, solo aparece cuando cambia de verdad. Los **campos adicionales** sí van como relación porque usan `updateOrCreate` y conservan su `id`.
- **Los `origenes` quedan fuera**: esos lotes los reasigna el FIFO solo en cada edición, así que habría un cambio en cada guardado aunque nadie tocara nada, tapando los reales.
- Si no cambia nada, **no se crea log** (la función devuelve `null`).

**2. `usuario_id` es quien REGISTRÓ, y editar ya no lo pisa.** El formulario manda un hidden con el usuario actual —lo necesita al crear, porque crear y editar comparten vista— y, al ser `fillable`, `update($request->all())` lo aplicaba también al editar: **el registro cambiaba de dueño**. En `regprodlote` cada operario ve y corrige solo lo suyo, así que un rechazo corregido por un compañero desaparecía de la lista del operario que lo hizo. Se conserva el valor original; **quién editó queda en el log**, con usuario, IP y fecha — no hace falta campo nuevo.

---

## Columna "Traz" también en `opdetregprodtemp/index01` (2026-12-02)

Misma idea que en `listaropdet`, aplicada a la pantalla de registro: las columnas **`ot`** y **`op/opdet`** se juntaron en una sola, en la segunda posición, como **`NV35500 OT13 OP11`** con enlace al PDF de cada documento. La tabla pasó de 15 a 14 columnas visibles.

- **La nota de venta no venía en la consulta.** Se añadió a `opdetregprodtemppage()` como **subconsulta con `GROUP_CONCAT`**, no como join: un ítem de OT puede atender varias NV y un join multiplicaría las filas (misma trampa que en `aprobregprodlote`). Con dos NV la celda pinta `NV35500 NV35507 OT13 OP11`, cada una con su PDF.
- **Los tres van uno por línea** (`display:block` en cada enlace, celda con `line-height:1.2`). Con los tres seguidos la columna quedaba muy ancha; así ocupa lo que mide `NV35500` (7 caracteres). Un ítem con dos notas de venta pinta 4 lineas y una OT libre, 2.
- **El texto `traz` se compone en PHP**, después del `DB::select`, para no repetir esa subconsulta dentro de un `CONCAT`.
- **La columna expone `traz`, no `ot_id`, y eso arregla el buscador.** Con `serverSide: true` el filtro se aplica sobre el campo que declara la columna: buscar el número de nota de venta **no encontraba nada**. Medido: `35500` → **0 filas** con `ot_id`, **1 fila** con `traz` (control con un texto imposible: 0 filas, así que el filtro sí se estaba aplicando).
- **`index.blade.php` no tenía los modales de PDF.** Se le añadieron `generales.modalpdf` y `generales.verpdf`, los dos mismos que ya usa `listaropdet`; sin ellos `genpdf()` y `genpdfNV()` no tienen dónde pintar el documento.
- **Se reindexaron 9 bloques de `eq()`**: al quitar una columna, todas las de atrás bajan una. Verificado que los 15 `<th>` siguen cuadrando con los 15 `columns`.
- Verificado llamando al **controlador real** (fila 73: `traz = "NV35500 OT13 OP11"`) y renderizando la celda con el **js real** en los tres casos: una NV, dos NV y OT libre sin NV (que empieza directo en `OT7 OP4`).
- **Ojo al probar el buscador de yajra desde un script:** su `Request` es un *singleton*, así que dos búsquedas en el mismo proceso devuelven lo mismo — hasta un texto imposible daba resultados. Hay que lanzar **una llamada por proceso**.

---

## Columna "Traz" de `opdetregprodtemp/listaropdet`: NV, OT y OP rotuladas (2026-12-02)

La celda pintaba **cinco números pelados y seguidos** —NV, OT, ítem de OT, OP e id del registro temp— sin ninguna etiqueta que dijera cuál era cuál: con la OT 10 y la OP 10 salía `35507 10 13 10 72`. Ahora sale **`NV35507 · OT10 · OP10`**, cada uno con su PDF como antes.

- **Los tres van uno por línea** (`display:block` en cada enlace, celda con `line-height:1.2`). Con los tres seguidos la columna quedaba muy ancha; así ocupa lo que mide `NV35500` (7 caracteres). Un ítem con dos notas de venta pinta 4 lineas y una OT libre, 2.
- Los dos **ítems no se pierden**: van en el `title` (`"Orden de Trabajo 10 - item 13"`, `"Orden de Produccion 10 - item 50"`). Los enlaces de detalle abrían **el mismo PDF** que el de al lado, así que no llevaban a ninguna parte distinta.
- El quinto número era `data.id`, que **ya se ve en la primera columna** ("OpDet ID").
- De paso se corrigió una **comilla de más** en el `title` del enlace de la OP, que cerraba el atributo antes de tiempo y dejaba el número de OP fuera, generando un atributo basura `" 10"` en la etiqueta.
- Verificado renderizando la celda con el código real (el de `HEAD` y el nuevo) y una fila real de la base, con NV y sin NV (OT libre, que empieza directo en `OT10`).
- Solo lo usa `opdetregprodtemp/listaropdet.blade.php` y **no existe en la rama de producción**.
