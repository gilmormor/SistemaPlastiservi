-- ============================================================================
-- Correcciones para una base QUE YA FUE SEMBRADA
-- ============================================================================
-- Los seeders solo insertan cuando el registro no existe, asi que en una base
-- ya sembrada (el marcha blanca del servidor, sembrado el 30/11/2026) el nombre
-- nuevo y los acentos NO llegan solos. Estos UPDATE los aplican.
--
-- En una base limpia NO hace falta ejecutar nada de esto: el seeder ya inserta
-- con los textos correctos.
--
-- Antes de ejecutar, comprobar si la base esta sembrada:
--   SELECT nombre FROM menu    WHERE url  = 'etapaexterna';
--   SELECT nombre FROM permiso WHERE slug = 'listar-etapa-externa';
--   SELECT id, nombre, etiqueta FROM ccparam WHERE id IN (9, 10, 12);
-- Si no devuelven filas, la base no esta sembrada: no ejecutar.
--
-- Todos los UPDATE son idempotentes: volver a correrlos no cambia nada.
-- ============================================================================

-- 1. Renombre visible "Etapa Externa" -> "Proceso Intermedio"
--    Las rutas y los slugs de permiso NO cambian a proposito.
UPDATE `permiso` SET `nombre` = 'Listar Proceso Intermedio' WHERE `slug` = 'listar-etapa-externa';
UPDATE `permiso` SET `nombre` = 'Crear Proceso Intermedio'  WHERE `slug` = 'crear-etapa-externa';

UPDATE `menu` SET `nombre` = 'Proceso Intermedio'              WHERE `url` = 'etapaexterna';
UPDATE `menu` SET `nombre` = 'Trazabilidad Proceso Intermedio' WHERE `url` = 'etapaexterna/listado';

-- 2. Letras acentuadas danadas en los parametros de calidad y en un operario.
--    Se identifican por id porque el nombre viejo trae el caracter danado y no
--    se puede escribir en este archivo.
--    OJO: confirmar que los ids son los correctos en la base destino.
UPDATE `ccparam` SET `nombre` = 'particulas_extranas', `etiqueta` = 'Partículas Extrañas' WHERE `id` = 9;
UPDATE `ccparam` SET                                   `etiqueta` = 'Pigmentación'        WHERE `id` = 10;
UPDATE `ccparam` SET `nombre` = 'aromas_extranos',     `etiqueta` = 'Aromas Extraños'     WHERE `id` = 12;

UPDATE `operario` SET `nombre` = 'Luis Zúñiga', `desc` = 'Luis Zúñiga' WHERE `id` = 2;

-- Comprobacion posterior:
--   SELECT nombre FROM menu WHERE url LIKE 'etapaexterna%';
--   SELECT id, nombre, etiqueta FROM ccparam WHERE id IN (9, 10, 12);
--   SELECT id, nombre FROM operario WHERE id = 2;
