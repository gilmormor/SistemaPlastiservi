# Módulo Producción: pendientes e ideas aplazadas

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Pendientes / por definir:
- Enlace entre última etapa de producción y entrada a bodegas (bodega de producción → pesaje → producto terminado)
- Productos de planta Los Pinos (tuberías PVC) no tienen acuerdo técnico
- Validación de materia prima descartada por ahora (requiere módulo propio)

#### Idea APLAZADA (02/12/2026) — etapas que no necesitan aprobación

**El usuario decidió NO hacerlo por ahora.** Queda anotado por si lo pide más adelante; el análisis está hecho, no hay que repetirlo.

La idea: puede no haber quien apruebe el registro de producción (falta de personal, o se decide que ese paso sobra). Entonces el operario registra y el sistema **crea el lote definitivo de inmediato y le muestra la etiqueta** para imprimirla, sin pasar por `aprobregprodlote`.

- **Dónde iría el estatus:** tabla **`areaproduccionsucetapaprod`**, una columna más junto a `requiere_kg`, `requiere_cc` y `usa_matprima` (p. ej. `aprueba_auto tinyint(1) NOT NULL DEFAULT 0`). Se marcaría en el modal **"Orden Etapas Produccion"** que abre el botón `bntorden{id}`, donde ya están las columnas *Req Kg / Req CC / Usa MP*.
- **Los tres archivos de ese modal:** `public/assets/pages/scripts/areaproduccionsucetapaprod/buscar.js` (columnas ~65-66, checkboxes ~102-106, envío ~206-207), `AreaProduccionSucEtapaProdController` (el `SELECT` ~60-61 y `guardarordenetapaprod()` ~165-166) y una migración. Se copia el patrón de `requiere_cc` tal cual.
- **No reimplementar la aprobación:** `OpDetRegProdTempAprobSupController@aprob()` crea el `opdetregprod`, copia las reservas a `opdetregprod_origen`, **suma `cantrec`/`kgrec` a la etapa siguiente** y mueve el inventario si la etapa tiene bodegas. El auto-aprobado debe **llamar a ese método**, igual que hacen `regprodlote` y `aprobregprodlote`.
- **El reporte de reimpresión de etiquetas NO existe.** Revisadas las 45 rutas de reportes del menú. Lo más parecido es **`reportcclote` ("Consulta Lote", menú 222)**, que entra **solo por el número de lote**, uno a uno, sin filtros por NV/OT/OP/RUT, y es de Control de Calidad. **La etiqueta sí existe y es reutilizable:** `opdetregprodtempaprobsup/etiqueta-etapa/{opdetregprod_id}`, permiso `ver-etiqueta-registro-produccion`, que hoy consultan 10 pantallas vía `generales/modaletiquetaetapa`.
- **Lo medido en la base local:** de las 9 etapas configuradas, **ninguna tiene más de una bodega**; Extrusión (`apsucetapaprod` 8) y Sellado (10) tienen `requiere_cc = 1`; Rebobinado (16) y Corte (15) **no tienen bodega**, así que no generan movimiento de inventario.
- **Lo que habría que decidir antes:** qué pasa si la etapa tiene además `requiere_cc` (auto-aprobar se salta el control); qué bodega se usa si algún día una etapa tiene varias (hoy `aprob()` pregunta al supervisor); y sobre todo que **no existe forma de anular un `opdetregprod` aprobado** (ver [[pendiente-anular-opdetregprod]]), así que un registro equivocado crearía el lote y movería inventario **sin vuelta atrás**.

---

## Rutas que entran por id y no acotan la sucursal (30/12/2026)

El commit `8d6a11fc` cerró seis: las dos hojas imprimibles de proceso
intermedio, sus dos guardar, el listado de proceso intermedio y el PDF de la
muestra CC. **Quedan dos frentes abiertos**, por prioridad:

**1. `ReportCcLoteController@consultar` — el más urgente.**
No comprueba ningún permiso (el comentario dice "cualquier usuario autenticado
puede consultarlo") ni acota la sucursal. Con `tecleado != 1`, `porTexto()`
acepta un id pelado, así que la respuesta sale con solo cambiar el número.
`exportPdf()` sí pide `reporte-cc-por-lote`, pero tampoco acota: `obtenerDatos()`
lee `odrp.sucursal_id` para buscar las etapas y nunca lo compara con las del
usuario.

**2. `CcRegistMuestraController`, diez métodos por id.**
`crear`, `ver`, `etiquetaCompacta`, `etiquetaCompleta`, `verxopdetregprod`,
`editar`, `actualizar`, `aprobar`, `anular`, `desbloquear`. Los cuatro últimos
**escriben**. Cerrar solo `exportPdf` dejó la puerta de al lado abierta:
`ccregistmuestra/{id}/ver` muestra prácticamente lo mismo que el PDF.

**Cómo se cierran** (el patrón ya está aplicado seis veces): el trait
`App\Http\Controllers\Traits\SucursalesUsuario` —`sucursalesDelUsuario()` o
`condicionSucursal('odrp.sucursal_id')`— y comparar contra
`opdetregprod.sucursal_id`, que es el campo que usan los listados de CC. No
escribir otra copia del cálculo.

**Dos cosas que conviene recordar al hacerlo:**
- `can('x')` sin el segundo parámetro **no interrumpe el método** cuando la
  petición no es ajax: hace `redirect()->...->send()` y la ejecución sigue.
  Comprobado el 30/12/2026 en las hojas de proceso intermedio, que se abren en
  una ventana de impresión. Usar `can('x', false) !== true` con salida propia.
- Distinguir tres mensajes —sin acceso, documento inexistente, otra sucursal—.
  Decirle "no es de su sucursal" a quien sí la tiene lo manda a buscar donde no
  es; para separarlos hace falta leer el registro con `withTrashed()`.

**Por qué hoy no se nota:** todos los lotes, planillas, etiquetas y muestras de
la base son de la sucursal 1, y los usuarios con esos permisos la tienen
asignada. El agujero se abre el día que haya producción en Los Pinos o Puerto
Montt, que es justo cuando nadie estará mirando esto.
