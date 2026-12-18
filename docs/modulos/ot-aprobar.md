# Aprobar OT (`otaprobar`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Aprobar OT (`otaprobar`): el candado y el aviso financiero (corregido 2026-12-02)

El candado de condición financiera salía siempre, aunque la nota de venta estuviera habilitada, y al aprobar o rechazar un cliente con deuda **no aparecía ningún mensaje**. Eran cuatro cosas distintas; conviene conocerlas porque el mismo patrón está en otras pantallas.

- **`$request->request->set()` NO llega en una ruta GET.** Laravel lee la entrada de `$request->query` cuando el método es GET, así que los parámetros que `otaprobarpage()` fijaba así se perdían: `reportot()` recibía el módulo en **0** y el join `clientedesbloqueadomodulo.modulo_id = 0` no casaba nunca. Se usa **`$request->merge()`**, que escribe en el bag correcto. **Al revisar una pantalla que no filtra como debería, mirar esto primero** — se ve volcando el SQL con `DB::listen`.
- **El desbloqueo se amarra a la nota de venta, no al cliente.** `modulo.stamodapl = 1` significa que vale para **una** NV (0 = cliente entero, 2 = cotización). `Ot::reportot` unía solo por `cliente_id` y mezclaba los desbloqueos de otras notas de venta del mismo cliente; `NotaVentaController` sí lo amarra, y de ahí se copió la condición. Va como subconsulta a `otnotaventa` porque en ese SQL `otnotaventa` se une más abajo.
- **`GROUP BY` con un campo sin agregar devuelve una fila al azar.** Con dos desbloqueos del cliente, el grupo traía una fila con el módulo y otra en NULL, y MySQL entregaba **NULL** aunque el desbloqueo existiera. Por eso va `MAX(clientedesbloqueadomodulo.modulo_id)`.
- **`redirect()` dentro de un bloque `$request->ajax()` se pierde.** El navegador sigue el redirect, recibe el HTML de la otra pantalla y `ajaxRequestGeneral` no encuentra JSON: no muestra nada. Se responde `response()->json(['id'=>0, 'mensaje'=>..., 'tipo_alert'=>'error'])`, que es lo que esa función pinta. El mismo patrón sigue sin tocar en `OtController@procesar`, `OtItemEnvProgProdController@aprobar` y, **ya en producción**, `CotizacionAtFirmadoController@devolver`.

Quién pinta el candado: **`validarClienteBloqueadoxModulo()`** en `general.js` (también en producción, no se tocó). Solo evalúa la deuda **si `data.modulo_id` llega en `null`** — así que el arreglo siempre consiste en que la consulta entregue bien ese campo, no en cambiar esa función.

**Por lo mismo del primer punto, `aux_estado` y `noanul` tampoco llegaban**, así que el listado mostraba **todas** las OT —aprobadas, rechazadas y anuladas— con sus botones de aprobar y rechazar. Corregido el mismo día en el mismo `merge()`: medido sobre la base local, pasó de **13 filas a 0**, y ninguna de esas 13 estaba pendiente. `aux_estado = 2` es `aprobstatus = 1`; `noanul` añade "y que no esté anulada", y **solo surte efecto si `aux_estado` llega**, porque se define dentro de ese `else`.
