-- Rotulos de los campos de etapa que salen en la tarja de pallet.
--
-- Se cambia SOLO la columna `etiqueta`, que es lo que se imprime. La columna
-- `nombre` NO se toca: es la que usan las formulas de los campos calculados
-- (`total_unidades` = cantidad_sacos * unidades_por_saco). Renombrar `nombre`
-- dejaria esa formula apuntando a una variable que ya no existe.
--
-- Idempotente: cada UPDATE solo actua si el rotulo sigue siendo el viejo.

UPDATE `etapaprod_campo` SET `etiqueta` = 'Tara'
 WHERE `nombre` = 'peso_neto_pallet' AND `etiqueta` = 'Peso Neto Pallet' AND `deleted_at` IS NULL;

UPDATE `etapaprod_campo` SET `etiqueta` = 'Unidades por Bulto'
 WHERE `nombre` = 'unidades_por_saco' AND `etiqueta` = 'Unidades por Saco' AND `deleted_at` IS NULL;

UPDATE `etapaprod_campo` SET `etiqueta` = 'Cantidad de Bultos'
 WHERE `nombre` = 'cantidad_sacos' AND `etiqueta` = 'Cantidad Sacos' AND `deleted_at` IS NULL;

-- Se dejan de mostrar en la tarja y en el registro. Es borrado logico: los
-- valores ya guardados en opdetregprod_campoval NO se tocan (habia 5 de cada
-- uno al 30/12/2026), asi que el historico se conserva y se puede revertir
-- poniendo deleted_at en NULL.
UPDATE `etapaprod_campo` SET `deleted_at` = NOW()
 WHERE `nombre` IN ('peso_scrap', 'unidades_teoricas') AND `deleted_at` IS NULL;

-- Comprobacion
SELECT `id`, `nombre`, `etiqueta`, `formula`, `deleted_at`
  FROM `etapaprod_campo`
 ORDER BY `apsucetapaprod_id`, `orden`;
