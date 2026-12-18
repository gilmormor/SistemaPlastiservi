# Nota de venta: `peso` y `totalkilos`

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Poblar `notaventadetalle.peso` y `totalkilos`: hay DOS caminos al `at_peso` (2026-12-03)

El comando `notaventa:recalcular-totalkilos` solo miraba `acuerdotecnico`, y así **se perdía justo el caso del producto nuevo**. Conviene conocer los dos caminos porque el mismo patrón sirve para cualquier pantalla que necesite el peso unitario.

| Caso | Cómo se reconoce | De dónde sale el peso |
|---|---|---|
| **1 — producto que ya existe** | tiene fila en `acuerdotecnico` por `producto_id` | `acuerdotecnico.at_peso` |
| **2 — producto NUEVO, sin aprobar** | **`producto.tipoprod = 1`**: es un código *genérico* que se sustituye por el definitivo al firmar el acuerdo técnico | `acuerdotecnicotemp.at_peso`, por `notaventadetalle.cotizaciondetalle_id` → `at_cotizaciondetalle_id` |

**El caso 1 manda siempre**: los dos `UPDATE` del temporal van **después** y solo escriben donde el campo sigue en 0. No se pisan: de los **11** productos con `tipoprod = 1`, **ninguno** tiene fila en `acuerdotecnico` — el genérico nunca la tiene.

- **El `JOIN` al temporal no multiplica filas:** ningún `cotizaciondetalle` tiene más de un `acuerdotecnicotemp` activo (2.498 comprobados, todos con exactamente uno).
- Si `cotizaciondetalle_id` es **NULL** (nota de venta hecha sin cotización) el `JOIN` no casa y la línea se queda como está, que es lo correcto.
- Medido en la base local: **2** ítems por el caso 1 (la NV 35465) y **59** por el caso 2, en **39** notas de venta. Simulado con el comando real dentro de una transacción con `ROLLBACK`: las líneas con `peso × cant ≠ kilos` siguen siendo **15, las mismas antes y después** — no se crea ninguna incoherencia nueva.

### Lo que NO se toca, y por qué

- **Solo se escribe donde el campo está en 0 o NULL.** Un peso guardado puede venir de una NV antigua, incluso facturada.
- **Si la línea ya tiene kilos, el peso sale de `totalkilos / cant`**, no del `at_peso` de hoy — así peso y kilos no se contradicen. Son 9 de los 59; en 7 la unidad es **Kgs** y coincide exacto con el temporal.
- **Los otros 2 son un dato malo anterior, no un fallo del comando:** los ítems 23609 y 23610 (NV 9538) tienen `totalkilos = cant` con unidad **Unid** —40.000 kg para 40.000 bolsas—, así que el peso deducido es **1** cuando el temporal dice 0,0194 y 0,0305 (razón 51,68 y 32,82). La regla los deja coherentes con los kilos ya guardados en vez de inventar otros; **corregir esas dos notas de venta es una decisión aparte**.
- **No entra el producto ya aprobado (`tipoprod <> 1`) sin AT definitivo pero con temporal:** son 2 ítems (23676 NV 9565 y 58300 NV 25350) con `at_peso = 1,0000000000` exacto, que huele a valor puesto a mano. Si el producto ya está aprobado y quedó sin acuerdo técnico, es otro problema.
- **No se toca `updated_at`** y todo va **en SQL**, sin cargar modelos: el `memory_limit` del CLI en el hosting es de 32 MB.

**El origen del hueco sigue sin corregir** (ver abajo): esto rellena lo histórico, no evita que vuelva a pasar.

### Por qué el peso nace en 0 (origen, NO corregido)

Diagnosticado con la NV **35465** (ítems 79745 y 79747, producto genérico *Bolsa* 2051 → productos 4550/4551):

- **Al crear la NV desde la cotización, la rama de producción no mira el acuerdo técnico temporal.** Copia el detalle con `attributesToArray()`, y el `cotizaciondetalle` del producto genérico trae `peso = 0` y `totalkilos = 0`. La lectura del temporal (`NotaVentaController@guardar`, `$cotizaciondetalle->acuerdotecnicotempunoauno->at_peso`) **existe solo en la rama del Módulo Producción**: verificado con `git show` contra `master_20261105-03`, `-04` y la vigente `master_20261124-01` — en ninguna aparece.
- **Al aprobar la NV (`aprobstatus = 3`) y crear el producto definitivo, solo se actualiza `producto_id`.** Teniendo `$array_acuerdotecnicotemp` en la mano, no copia peso, totalkilos, `producto_nombre`, largo ni espesor. Por eso el ítem 79745 sigue diciendo `producto_nombre = "Bolsa"` con el producto ya renombrado, y `largo`/`espesor` en **NULL** teniendo `at_largo = 24,300` y `at_espesor = 0,052` en el temporal.
- Ese segundo punto está en **`NotaVentaController@procesar`, que SÍ es de producción** y es el flujo con que se aprueban las notas de venta a diario: tocarlo exige su propio análisis de impacto.
