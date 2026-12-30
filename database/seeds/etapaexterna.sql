-- Modulo ETAPA EXTERNA — permisos y menu
-- Generado el 18/11/2026
--
-- Planilla y etiquetas del proceso que se ejecuta fuera del sistema entre una
-- etapa de produccion y la siguiente (hoy, entre extrusion/impresion y
-- sellado). Ver la migracion create_etapaextplanilla_table para el contexto.
--
-- No usa ids fijos: inserta por slug / por url solo si falta, y resuelve el
-- menu padre por nombre. Se puede correr mas de una vez sin duplicar.

-- ---------------------------------------------------------------- permisos
INSERT INTO `permiso` (`nombre`,`slug`,`created_at`,`updated_at`)
SELECT 'Listar Proceso Intermedio','listar-proceso-intermedio',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permiso` WHERE `slug` = 'listar-proceso-intermedio')
  -- Tambien por nombre: en una base sembrada antes de la correccion de
  -- slugs este permiso existe con el nombre bueno y el slug viejo. Mirando
  -- solo el slug nuevo se insertaria un SEGUNDO permiso igual, y el
  -- original -el que tiene los roles- se quedaria con el slug que ya nadie
  -- consulta: los usuarios pierden el acceso sin que nada avise.
  AND NOT EXISTS (SELECT 1 FROM (SELECT `nombre` FROM `permiso`) AS pn
                  WHERE pn.`nombre` = 'Listar Proceso Intermedio');

INSERT INTO `permiso` (`nombre`,`slug`,`created_at`,`updated_at`)
SELECT 'Crear Proceso Intermedio','crear-proceso-intermedio',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permiso` WHERE `slug` = 'crear-proceso-intermedio')
  -- Tambien por nombre: en una base sembrada antes de la correccion de
  -- slugs este permiso existe con el nombre bueno y el slug viejo. Mirando
  -- solo el slug nuevo se insertaria un SEGUNDO permiso igual, y el
  -- original -el que tiene los roles- se quedaria con el slug que ya nadie
  -- consulta: los usuarios pierden el acceso sin que nada avise.
  AND NOT EXISTS (SELECT 1 FROM (SELECT `nombre` FROM `permiso`) AS pn
                  WHERE pn.`nombre` = 'Crear Proceso Intermedio');

-- ------------------------------------------------------------------- menus
-- Cuelgan del menu de Produccion, el mismo padre que Registro de Produccion y
-- Aprobar Registro Produccion (se resuelve por el menu_id de esas entradas,
-- para no depender de un id fijo que puede diferir entre bases).
INSERT INTO `menu` (`menu_id`,`nombre`,`url`,`orden`,`icono`,`created_at`,`updated_at`)
SELECT (SELECT `menu_id` FROM (SELECT `menu_id` FROM `menu` WHERE `url` = 'opdetregprodtemp' LIMIT 1) AS t),
       'Proceso Intermedio','etapaexterna',11,'fa fa-print',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'etapaexterna' LIMIT 1) AS x)
  AND EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'opdetregprodtemp' LIMIT 1) AS y);

INSERT INTO `menu` (`menu_id`,`nombre`,`url`,`orden`,`icono`,`created_at`,`updated_at`)
SELECT (SELECT `menu_id` FROM (SELECT `menu_id` FROM `menu` WHERE `url` = 'opdetregprodtemp' LIMIT 1) AS t),
       'Trazabilidad Proceso Intermedio','etapaexterna/listado',12,'fa fa-list',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'etapaexterna/listado' LIMIT 1) AS x)
  AND EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'opdetregprodtemp' LIMIT 1) AS y);

-- -------------------------------------------------- asignacion a los roles
-- Deliberadamente vacio: la asignacion de estos permisos y menus a cada rol se
-- hace desde las pantallas de administracion (admin/permiso-rol y
-- admin/menu-rol), que es donde se decide quien ve que. El rol
-- 'administrador' entra igual, porque can() lo deja pasar por nombre.
