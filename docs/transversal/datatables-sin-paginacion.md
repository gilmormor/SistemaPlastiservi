# Las pantallas de consulta NO paginan en la base de datos

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Las pantallas de consulta NO paginan en la base de datos

Conviene saberlo antes de dar por hecho lo contrario: **184** controladores hacen `datatables($datas)->toJson()` y 6 `datatables()->collection(...)`, siempre sobre un array ya traído con `DB::select()`. **Ninguno** usa `->query()` ni `->eloquent()`, que son las formas que sí paginan dentro de MySQL.

Consecuencia: **el `LIMIT` nunca llega a la base.** El SQL se ejecuta entero, las filas se traen todas y DataTables las recorta en PHP. Y como 177 pantallas tienen además `serverSide: true`, **cada clic de página, orden o búsqueda vuelve a ejecutar la consulta completa**.

- Medido en `aprobregprodlote` antes de cambiarla: una petición de la tabla ejecutaba el SQL grande 1 vez sin `LIMIT` (21 consultas en total, porque `Producto::atributosProducto()` dispara ~8 por producto), y pasar de página lo repetía entero.
- Esa pantalla pasó a `serverSide: false` (se trae una vez, el resto es en el navegador) y devuelve los totales en la **misma** respuesta. **Es la única que se cambió**: el patrón está en 183 pantallas, 150 ya en producción y repartidas en 123 controladores. Se arreglan **de a una, con una razón concreta y midiendo antes y después** — nunca de golpe.
- **Con el paginado en el navegador no se puede borrar un `<tr>` a mano:** DataTables guarda sus propios datos y la fila reaparece al cambiar de página. Hay que usar `row('#filaN').remove().draw(false)`; el `false` mantiene la página actual.
- Si una pantalla llega a tener miles de filas, lo que corresponde es paginar de verdad en MySQL con `datatables()->query()`, no volver a `serverSide: true` sobre un array.
- **Al juntar dos valores en una misma celda** (código + nombre, máquina + operario…), el `data` de la columna sigue siendo **uno solo**, así que buscar por el otro deja de encontrar. Hay que darle a esa columna un `render` que devuelva los dos valores cuando `type` es `'filter'` o `'sort'`, y el HTML el resto del tiempo. Pasa igual con el orden: una celda de texto ordena como texto aunque muestre números.
