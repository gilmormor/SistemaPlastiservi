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

-- Orden en que salen en "Datos del pallet", igual que el formato en papel:
-- Unidades por Bulto, Cantidad de Bultos, Tara y Total Unidades. Los kilos
-- totales no estan aqui porque salen del registro, no de la configuracion: la
-- vista los imprime en la misma fila que la Tara.
UPDATE `etapaprod_campo` SET `orden` = 1 WHERE `nombre` = 'unidades_por_saco' AND `deleted_at` IS NULL;
UPDATE `etapaprod_campo` SET `orden` = 2 WHERE `nombre` = 'cantidad_sacos'    AND `deleted_at` IS NULL;
UPDATE `etapaprod_campo` SET `orden` = 3 WHERE `nombre` = 'peso_neto_pallet'  AND `deleted_at` IS NULL;
UPDATE `etapaprod_campo` SET `orden` = 4 WHERE `nombre` = 'total_unidades'    AND `deleted_at` IS NULL;

-- Comprobacion
SELECT `id`, `nombre`, `etiqueta`, `orden`, `formula`, `deleted_at`
  FROM `etapaprod_campo`
 ORDER BY `apsucetapaprod_id`, `orden`;
