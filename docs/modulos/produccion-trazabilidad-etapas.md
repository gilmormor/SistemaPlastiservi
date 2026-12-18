# Trazabilidad entre etapas de producción

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Trazabilidad entre etapas de producción (implementada 2026-06-11):
- **Tablas:** `opdetregprodtemp_origen` (reserva al registrar) y `opdetregprod_origen` (definitiva al aprobar). Patrón espejo de campoval.
- **Asignación automática FIFO** (`OpDetRegProdTempOrigen::asignarFifo`): al guardar/editar un registro temp, reserva los lotes aprobados de la etapa anterior (más antiguo primero). Nunca bloquea al operario si los lotes no cubren el total (histórico).
- Saldo lote = `kgprod` − consumos definitivos − reservas de temps vigentes (no eliminados, `aprobstatus != 2`).
- Al aprobar (status 2) la reserva se copia a `opdetregprod_origen`; eliminar temp libera la reserva (soft delete + filtro); rechazar (3) la mantiene.
- Primera etapa: sin origen (futuro: módulo MP). Visualización en `op/seguimiento` → "Trazabilidad Etapas" (Viene de / Alimenta a).
- **Pendiente futuro:** selección manual de lotes por el operario (UI); backfill histórico.
