# Trazabilidad de documentos (`trazabilidaddocumento`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Trazabilidad de documentos (`trazabilidaddocumento`): traza desde los LOTES hacia arriba

**La cadena se dibuja partiendo de `opdetregprod`, no de la nota de venta.** Mientras no exista un lote aprobado no hay nada que mostrar, aunque NV → OT → OP exista entera: `armarItem()` recibe un `opdetregprod_id`. Comprobado con la NV 35500 — `notaventa` 1, `otnotaventa` 1, `ot` 1, `otdet` 1, `op` 1, `opdet` 6, **`opdetregprod` 0**.

`renderAvisoNv()` cubría tres casos (la NV no existe, no tiene OT, o tiene OT sin OP) y **faltaba el cuarto**: hay OT **y** OP pero todavía no se registró producción. Como `conOp > 0`, el aviso devolvía cadena vacía y solo quedaba *"Sin resultados para los filtros indicados"*, que hace pensar que la NV no tiene trazabilidad cuando la tiene hasta la OP. **Añadido el 2026-12-02**, junto con los avisos equivalentes para las búsquedas por **OT y por OP**, que hasta entonces no tenían ninguno (`nv_info` solo se calculaba con `notaventa_id`).

**Además se dibuja la cadena NV → OT → OP aunque no haya lotes** (2026-12-02): los mismos chips clicables que llevan las tarjetas normales, con el producto, los kg programados y la lista de etapas de la OP con su estado (producida / registrada pendiente de aprobar / sin registrar). Antes este caso no pintaba absolutamente nada, ni siquiera los chips, aunque la OT y la OP existan y se puedan abrir.

- **Los chips viven en `renderFlow()`**, que usan la tarjeta de lote y la tarjeta sin lotes. Son el mismo código a propósito: mismos colores y mismos PDF al hacer clic. **No duplicarlos.** El chip de OP es opcional, para la OT que aún no tiene OP.
- **Las OP sin ningún lote se muestran SIEMPRE, haya tarjetas o no** (corregido el 02/12/2026). `cadenasSinLotes()` solo se armaba cuando la búsqueda no devolvía tarjetas, así que una NV con dos OP —una produciendo y otra sin empezar— mostraba la primera y **escondía la segunda**, que es justo la que hay que ver para saber qué queda pendiente. Caso real: NV 35500 con la OP 11 (1 lote) y la OP 12 (200 kg, sin registro) — solo salía la 11.
- **La OP que ya tiene lote no se repite**: la excluye `cadenasSinLotes()` mirando `etapas_con_lote`, porque sale como tarjeta y la cadena va dentro de ella. Sin ese filtro la cabecera NV/OT/OP aparecería dos veces. Cuando no hay tarjetas el filtro no cambia nada: ninguna OP tiene lotes.
- En el js van **debajo de las tarjetas y con su propio título** ("N órdenes de producción sin producción registrada"), que solo se pinta si hay alguna: sin pendientes no se añade ningún ruido. Medido llamando al controlador real: NV 35500 → 1 tarjeta (OP 11) + 1 cadena (OP 12); OP 11 buscada sola → 1 tarjeta y **0** cadenas; NV 35503 y 35507 → sin cambios.
- Verificado que extraer `renderFlow()` no cambió nada: renderizando la NV 35503 (6 lotes encadenados, despacho con guía y factura, un rechazo) con el js anterior y con el nuevo, el HTML sale **idéntico byte a byte** (8.315 caracteres los dos).
- El avance se nombra **en etapas** (`3 de 6 etapas con producción aprobada`), que es la unidad en la que registra el operario, y cuenta aparte los `opdetregprodtemp` pendientes de aprobar: sin eso, una OP trabajada pero no aprobada parece intacta.
- **Los avisos solo salen cuando la búsqueda no devolvió nada** (`hayItems`): si la cadena ya se ve, el estado está en la propia tarjeta.
- Cuando hay aviso **no se añade el "Sin resultados" genérico**: las dos cajas juntas se contradecían.
- La frase final (`cierreSinLotes`) depende de si hay etapas producidas: con 0 es que la producción no empezó; con alguna, el motivo son los otros filtros. Decir "aún no se ha registrado producción" dos palabras después de "2 de 6 etapas con producción" se contradice solo.
