-- APROBAR REGISTRO DE PRODUCCION x LOTE — permiso y menu
-- Generado el 27/11/2026
--
-- Pantalla nueva que muestra TODOS los registros de produccion pendientes de
-- aprobar, de todas las etapas que el usuario tiene asignadas, con filtros por
-- etapa (una o varias), operario, NV, OT, OP, producto, sucursal y fecha.
--
-- La pantalla de siempre (opdetregprodtempaprobsup) obliga a elegir una etapa
-- antes de ver nada, asi que el supervisor no sabe cuantos pendientes tiene
-- hasta que entra etapa por etapa. Esa pantalla NO se toca: sigue existiendo
-- igual, con su menu y su permiso.
--
-- Permiso PROPIO: asi se puede dar esta vista a quien apruebe sin tener que
-- darle tambien la otra, y al reves.
--
-- La aprobacion y el rechazo siguen yendo a opdetregprodtempaprobsup/aprob,
-- por eso aqui no se crea ningun permiso de aprobar: solo el de listar.
--
-- Cuelga del menu Produccion, con el MISMO orden que "Aprobar Registro
-- Produccion" -no un numero fijo, que alla puede ser otro-. El menu se ordena
-- por (menu_id, orden) y, empatados, el de id mayor queda despues: el nuevo
-- siempre lo es, asi que aparece justo DEBAJO sin renumerar ningun menu
-- existente. Si algun dia apareciera encima, basta con subirle el orden.
--
-- No usa ids fijos: inserta por slug / por url solo si falta. Idempotente.

INSERT INTO `permiso` (`nombre`,`slug`,`created_at`,`updated_at`)
SELECT 'Listar Aprobar Reg Prod x Lote','listar-aprobar-reg-prod-x-lote',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permiso` WHERE `slug` = 'listar-aprobar-reg-prod-x-lote')
  -- Tambien por nombre: en una base sembrada antes de la correccion de
  -- slugs este permiso existe con el nombre bueno y el slug viejo. Mirando
  -- solo el slug nuevo se insertaria un SEGUNDO permiso igual, y el
  -- original -el que tiene los roles- se quedaria con el slug que ya nadie
  -- consulta: los usuarios pierden el acceso sin que nada avise.
  AND NOT EXISTS (SELECT 1 FROM (SELECT `nombre` FROM `permiso`) AS pn
                  WHERE pn.`nombre` = 'Listar Aprobar Reg Prod x Lote');

-- Cuelga del mismo menu padre que "Aprobar Registro Produccion" (Produccion),
-- resuelto por su url para no depender de un id fijo entre bases.
INSERT INTO `menu` (`menu_id`,`nombre`,`url`,`orden`,`icono`,`created_at`,`updated_at`)
SELECT (SELECT `menu_id` FROM (SELECT `menu_id` FROM `menu` WHERE `url` = 'opdetregprodtempaprobsup' LIMIT 1) AS t),
       'Aprobar Reg Prod x Lote','aprobregprodlote',
       (SELECT `orden` FROM (SELECT `orden` FROM `menu` WHERE `url` = 'opdetregprodtempaprobsup' LIMIT 1) AS o),
       'fa fa-thumbs-o-up',NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'aprobregprodlote' LIMIT 1) AS x)
  AND EXISTS (SELECT 1 FROM (SELECT 1 FROM `menu` WHERE `url` = 'opdetregprodtempaprobsup' LIMIT 1) AS y);

INSERT INTO `permiso_rol` (`permiso_id`,`rol_id`,`created_at`,`updated_at`)
SELECT p.id, 1, NOW(), NOW() FROM `permiso` p
WHERE p.slug = 'listar-aprobar-reg-prod-x-lote'
  AND NOT EXISTS (SELECT 1 FROM (SELECT permiso_id, rol_id FROM `permiso_rol`) AS pr
                  WHERE pr.permiso_id = p.id AND pr.rol_id = 1);

INSERT INTO `menu_rol` (`menu_id`,`rol_id`,`created_at`,`updated_at`)
SELECT m.id, 1, NOW(), NOW() FROM `menu` m
WHERE m.url = 'aprobregprodlote'
  AND NOT EXISTS (SELECT 1 FROM (SELECT menu_id, rol_id FROM `menu_rol`) AS mr
                  WHERE mr.menu_id = m.id AND mr.rol_id = 1);

-- Los roles que ya aprueban registros de produccion reciben tambien este
-- permiso y este menu: es la misma tarea por otra puerta, y si no, el menu
-- aparece solo para el administrador.
INSERT INTO `permiso_rol` (`permiso_id`,`rol_id`,`created_at`,`updated_at`)
SELECT p.id, pr2.rol_id, NOW(), NOW()
  FROM `permiso` p
  JOIN (SELECT DISTINCT pr.rol_id
          FROM `permiso_rol` pr
          JOIN `permiso` p2 ON p2.id = pr.permiso_id
         WHERE p2.slug = 'listar-registro-produccion-aprobar-supervidor') AS pr2
 WHERE p.slug = 'listar-aprobar-reg-prod-x-lote'
   AND NOT EXISTS (SELECT 1 FROM (SELECT permiso_id, rol_id FROM `permiso_rol`) AS x
                   WHERE x.permiso_id = p.id AND x.rol_id = pr2.rol_id);

INSERT INTO `menu_rol` (`menu_id`,`rol_id`,`created_at`,`updated_at`)
SELECT m.id, mr2.rol_id, NOW(), NOW()
  FROM `menu` m
  JOIN (SELECT DISTINCT mr.rol_id
          FROM `menu_rol` mr
          JOIN `menu` m2 ON m2.id = mr.menu_id
         WHERE m2.url = 'opdetregprodtempaprobsup') AS mr2
 WHERE m.url = 'aprobregprodlote'
   AND NOT EXISTS (SELECT 1 FROM (SELECT menu_id, rol_id FROM `menu_rol`) AS y
                   WHERE y.menu_id = m.id AND y.rol_id = mr2.rol_id);
