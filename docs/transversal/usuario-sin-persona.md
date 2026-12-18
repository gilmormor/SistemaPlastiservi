# Usuario sin Persona asignada (y `->send()` no detiene la ejecución)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Usuario sin Persona asignada: el error 500 del log del 01/12/2026 (corregido 2026-12-03)

El usuario `extrusion` se pasó la mañana del 01/12 chocando con la pantalla de error: 22 entradas en el log, **todas del mismo usuario**, en 6 pantallas (Reporte de Productos 14 veces, Consulta NV 3, Inv. Entrada/Salida 4, y una vez cada uno Reporte Pendiente x Prod, Reporte Stock BP Pend x Prod y Pesaje a Bodega Prod. Terminado).

**Una sola causa: el usuario no tenía fila en `persona`** (la relación es `hasOne`, por `persona.usuario_id`). De ahí salen dos errores distintos, y conviene conocer los dos porque el patrón se repite.

- **`->send()` NO detiene la ejecución.** `Persona::sucursalFisica()` sí detectaba la falta y devolvía `redirect()->route('inicio')->with('mensaje', ...)->send()`. Eso manda la redirección al navegador **y el código sigue corriendo**, así que el `return` entregaba un `RedirectResponse` a un llamador que esperaba un array: `whereIn()` moría con *"cleanBindings() must be of the type array, object given"*. El aviso que el programador quiso dar nunca se veía. Se comprobó en vivo recorriendo los 104 usuarios con el código anterior: en medio de la salida aparece el HTML del redirect **y detrás** el objeto serializado.
- **`sucFisXUsu($persona)` no comprobaba nada** y con `null` moría en *"Trying to get property 'jefaturasucursalareas' of non-object"*.
- **Quedan otros 6 `redirect()->send()` en el proyecto** (`can()` en `biblioteca.php:70`, `OpDetRegProdTempController`, `OpDetRegProdTempAprobSupController`, `AprobRegProdLoteController`). **No tienen este bug**: ahí el `return` sale del propio controlador y Laravel usa el redirect. No se tocaron.

### Por qué se devuelve `[0]` y no un array vacío

Era la trampa de este arreglo. **`[]` no sirve** porque las llamadas consumen el resultado de tres formas distintas:

| Uso | Con `[]` | Con `[0]` |
|---|---|---|
| `whereIn('sucursal_id', ...)` | `0 = 1` → 0 filas, seguro | `IN (0)` → 0 filas |
| `implode(",", ...)` dentro de `IN ($var)` — **12 llamadas** | `IN ()` → **error de sintaxis MySQL** | `IN (0)` → 0 filas |
| `foreach` + `Sucursal::findOrFail($id)` — **2 llamadas** | no itera, correcto | **`ModelNotFound`** |

Esas dos últimas son el comando de correos de cobranza (`RunEnviarEmailFactxVencer`) y `ReportDeudaClienteSisCob@enviarcorreo`, **las dos en producción**. Por eso:

- **Sin Persona** → aviso + `[0]`. Hoy era un error fatal, no hay comportamiento que preservar, y esas dos llamadas nunca reciben `null` (sus personas vienen de `$emailxlote->personas`).
- **Persona sin jefaturas** → en `sucFisXUsu()` solo se **agrega el aviso** y se devuelve el mismo `[]` de siempre, para no romper los correos de cobranza. En `sucursalFisica()` sí va `[0]`, porque sus dos únicos llamadores llevan el resultado a SQL (`AreaProduccion` y `Dte`) y ninguno lo recorre.

Ese segundo caso **no se detectaba**: `isset($user->persona->jefaturasucursalareas)` sobre una relación vacía devuelve **true** (una Collection vacía no es `null`), así que la pantalla salía vacía sin ninguna explicación.

### El aviso

Función nueva `avisoSucFisFaltante()` en `biblioteca.php`, que usa **`session()->now()` y no `flash()`**: el mensaje debe salir en la pantalla que el usuario está abriendo, no en la siguiente. Lo pinta `resources/views/includes/mensaje`, que ya incluyen **441 vistas**, en `alert-warning`. **En consola se omite** (`runningInConsole()`), porque el comando de cobranza corre por cron y ahí no hay sesión de navegador.

Los mensajes distinguen qué falta: *"El Usuario X no tiene una Persona asignada..."* o *"La Persona Y no tiene asignada la Tabla jefaturaSucursalAreas..."*, los dos terminando en *"Se debe asignar en Menu: Archivos Maestros->Personas"*. (De paso se corrigió el *"Se **bede** asignar"* del mensaje original.)

### Alcance y verificación

`Persona.php` y `biblioteca.php` **existen en la rama de producción y las líneas tocadas eran idénticas allá**, así que el cambio llega con el merge. Medido ejecutando las dos funciones **para los 104 usuarios activos**, con el código nuevo y con el de `HEAD`: **95 idénticos y 9 cambiados** — y esos 9 son exactamente los que antes daban error 500 (`pzalazar`, `afuente`, `SRAZMILIC`, `BSILVA`, `afuentes`, `despacho`, `recepcion`, `bmartinez`, `odespacholp`). Verificado además que el aviso se pinta de verdad renderizando `includes.mensaje`.

**Se quitó también una línea muerta** en `InvEntSalController@consultaindex`: `$arraySucPerUsu` se calculaba llamando a `sucFisXUsu()` y **no se usaba** en el SQL de abajo — reventaba la pantalla para nada.

**Dato que conviene saber:** hay usuarios con **más de una fila en `persona`** (el 99 tiene la 97 *Carlos Lorca* y la 103 *Luciano Torricelli*). Como la relación es `hasOne`, el sistema toma una sola y la otra se ignora en silencio.
