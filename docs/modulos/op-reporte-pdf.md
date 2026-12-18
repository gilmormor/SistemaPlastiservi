# Reporte PDF de la OP (`op/exportPdf`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Reporte PDF de la OP (`op/exportPdf`): los kilos van con 2 decimales (2026-12-02)

`resources/views/op/reporte.blade.php` imprimía los cinco campos de kilos con `number_format(..., 0, ...)`: la OP 11, programada con **781,20 kg**, salía en el papel como **781**. Ahora los cinco (`kg`, `kgrec`, `kgprod`, `kgscrap`, `saldokg`) llevan **2 decimales**; `cant` se queda en 0 porque son **unidades**.

- Esta vista **no existe en la rama de producción** y solo la usa `OpController.php:99` — el cambio no llega a ninguna pantalla en uso.
- Verificado generando el PDF real de la OP 11 con la vista nueva y mirándolo: las 6 etapas entran en una línea cada una y `781,20` **no parte la celda**, aunque las columnas de kg midan 30 px (el `width` de `<th>` es una sugerencia, no un tope). Si algún día un valor se parte en dos líneas, lo que hay que recortar es la columna **Obs** (150 px), no las de kilos.
