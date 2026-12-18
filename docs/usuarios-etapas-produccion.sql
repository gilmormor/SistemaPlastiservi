-- ============================================================================
-- Usuarios, personas y etapas de produccion — marcha blanca y produccion
-- Generado el 18/12/2026. Un usuario por cada etapa de produccion.
--
-- PENSADO PARA EJECUTARSE VARIAS VECES SIN HACER DANO:
--   * Nada se reemplaza. Si el rol, el usuario, la persona o la asignacion
--     ya existen, esa parte no se toca.
--   * Los usuarios nuevos nacen con LA MISMA CLAVE QUE 'mezclas', copiando su
--     hash. Por eso 'mezclas' debe existir antes (ver paso 2).
--   * Revisar el paso 0 antes de ejecutar: define area y sucursal.
-- ============================================================================

-- ---------------------------------------------------------------------------
-- PASO 0 — Que area y sucursal. AJUSTAR SI NO ES ESTA.
-- Hoy todas las asignaciones existentes son de Santa Ester / area Bolsas.
-- ---------------------------------------------------------------------------
SET @sucursal = 'Santa Ester';
SET @area     = 'Bolsas';

-- ---------------------------------------------------------------------------
-- PASO 1 — El rol "Etapas de Produccion"
-- ---------------------------------------------------------------------------
INSERT INTO rol (nombre, created_at, updated_at)
SELECT 'Etapas de Produccion', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM rol WHERE nombre = 'Etapas de Produccion' AND deleted_at IS NULL);

SET @rol_id = (SELECT id FROM rol WHERE nombre = 'Etapas de Produccion' AND deleted_at IS NULL LIMIT 1);

-- ---------------------------------------------------------------------------
-- PASO 2 — Usuarios, uno por etapa.
-- gcampos, mezclas y ltorricelli ya existen: el INSERT los saltea solo.
-- Los que se creen aqui quedan con la misma clave que 'mezclas'.
-- ---------------------------------------------------------------------------
SET @pw = (SELECT password FROM usuario WHERE usuario = 'mezclas' LIMIT 1);
-- Si @pw queda en NULL, el script se detiene: no hay de donde copiar la clave.
SELECT IF(@pw IS NULL,
          'ERROR: no existe el usuario mezclas. Crearlo primero y volver a ejecutar.',
          'OK: clave tomada de mezclas') AS control_clave;

INSERT INTO usuario (usuario, password, nombre, email, created_at, updated_at)
SELECT 'extrusion', @pw, 'Extrusion', 'extrusion@plastiservi.cl', NOW(), NOW()
WHERE @pw IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM usuario WHERE usuario = 'extrusion' AND deleted_at IS NULL);

INSERT INTO usuario (usuario, password, nombre, email, created_at, updated_at)
SELECT 'impresion', @pw, 'Impresion', 'impresion@plastiservi.cl', NOW(), NOW()
WHERE @pw IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM usuario WHERE usuario = 'impresion' AND deleted_at IS NULL);

INSERT INTO usuario (usuario, password, nombre, email, created_at, updated_at)
SELECT 'sellado', @pw, 'Sellado', 'sellado@plastiservi.cl', NOW(), NOW()
WHERE @pw IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM usuario WHERE usuario = 'sellado' AND deleted_at IS NULL);

-- ---------------------------------------------------------------------------
-- PASO 3 — El rol a cada usuario de etapa (los que ya lo tienen, se saltean)
-- ---------------------------------------------------------------------------
INSERT INTO usuario_rol (usuario_id, rol_id, created_at, updated_at)
SELECT u.id, @rol_id, NOW(), NOW() FROM usuario u
WHERE u.usuario IN ('gcampos','mezclas','extrusion','impresion','sellado','ltorricelli')
  AND u.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM usuario_rol ur WHERE ur.usuario_id = u.id AND ur.rol_id = @rol_id AND ur.deleted_at IS NULL);

-- ---------------------------------------------------------------------------
-- PASO 4 — La persona de cada usuario nuevo.
-- Sin persona, el usuario entra pero el sistema no sabe que etapa es la suya.
-- El RUT lleva un valor de relleno (ET-EXTRUSION, etc.): son usuarios de etapa,
-- no personas reales. La columna admite 14 caracteres.
-- ---------------------------------------------------------------------------
INSERT INTO persona (rut, nombre, apellido, direccion, telefono, ext, email,
                     cargo_id, sta_editarnvcot, usuario_id, activo, created_at, updated_at)
SELECT CONCAT('ET-', UPPER(u.usuario)), p.nombre, p.apellido, '.', '.', '.',
       u.email, 20, 0, u.id, 1, NOW(), NOW()
FROM usuario u
JOIN (
    SELECT 'extrusion' usuario, 'Extrusion' nombre, 'Etapa' apellido UNION ALL
    SELECT 'impresion', 'Impresion', 'Etapa' UNION ALL
    SELECT 'sellado',   'Sellado',   'Etapa'
) p ON p.usuario = u.usuario COLLATE utf8mb4_spanish_ci
WHERE u.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM persona x WHERE x.usuario_id = u.id AND x.deleted_at IS NULL);

-- ---------------------------------------------------------------------------
-- PASO 5 — La etapa de cada persona (personaetapaprod)
-- Aqui se define quien puede registrar produccion en que etapa.
-- ---------------------------------------------------------------------------
INSERT INTO personaetapaprod (persona_id, areaproduccionsucetapaprod_id, created_at, updated_at)
SELECT per.id, a.id, NOW(), NOW()
FROM (
    SELECT 'gcampos'     usuario, 'Materias primas' etapa UNION ALL
    SELECT 'mezclas',    'Mezclado'                       UNION ALL
    SELECT 'extrusion',  'Extrusion'                      UNION ALL
    SELECT 'impresion',  'Impresion'                      UNION ALL
    SELECT 'sellado',    'Sellado'                        UNION ALL
    SELECT 'ltorricelli','Distribucion de inventario Producion'
) m
JOIN usuario u  ON u.usuario = m.usuario COLLATE utf8mb4_spanish_ci AND u.deleted_at IS NULL
JOIN persona per ON per.usuario_id = u.id AND per.deleted_at IS NULL
JOIN etapaprod e ON e.nombre = m.etapa COLLATE utf8mb4_spanish_ci
JOIN areaproduccionsuc asuc ON 1=1
JOIN areaproduccion ap ON ap.id = asuc.areaproduccion_id AND ap.nombre = @area COLLATE utf8mb4_spanish_ci
JOIN sucursal s ON s.id = asuc.sucursal_id AND s.nombre = @sucursal COLLATE utf8mb4_spanish_ci
JOIN areaproduccionsucetapaprod a
     ON a.areaproduccionsuc_id = asuc.id AND a.etapaprod_id = e.id
WHERE NOT EXISTS (
    SELECT 1 FROM personaetapaprod pe
    WHERE pe.persona_id = per.id AND pe.areaproduccionsucetapaprod_id = a.id
);

-- ---------------------------------------------------------------------------
-- PASO 6 — Comprobacion. Debe mostrar una linea por etapa.
-- ---------------------------------------------------------------------------
SELECT u.usuario, per.id persona_id, CONCAT(per.nombre,' ',per.apellido) persona,
       e.nombre etapa, s.nombre sucursal, ap.nombre area,
       IF(ur.rol_id IS NULL,'SIN ROL','con rol') rol
FROM usuario u
LEFT JOIN persona per ON per.usuario_id = u.id AND per.deleted_at IS NULL
LEFT JOIN usuario_rol ur ON ur.usuario_id = u.id AND ur.rol_id = @rol_id AND ur.deleted_at IS NULL
LEFT JOIN personaetapaprod pe ON pe.persona_id = per.id
LEFT JOIN areaproduccionsucetapaprod a ON a.id = pe.areaproduccionsucetapaprod_id
LEFT JOIN etapaprod e ON e.id = a.etapaprod_id
LEFT JOIN areaproduccionsuc asuc ON asuc.id = a.areaproduccionsuc_id
LEFT JOIN areaproduccion ap ON ap.id = asuc.areaproduccion_id
LEFT JOIN sucursal s ON s.id = asuc.sucursal_id
WHERE u.usuario IN ('gcampos','mezclas','extrusion','impresion','sellado','ltorricelli')
  AND u.deleted_at IS NULL
ORDER BY e.id, u.usuario;

-- ---------------------------------------------------------------------------
-- PASO 7 — Usuarios con MAS DE UNA persona (revisar a mano)
-- Un usuario con dos personas multiplica filas en las consultas del sistema.
-- Este paso solo INFORMA: no borra nada.
-- ---------------------------------------------------------------------------
SELECT u.id usuario_id, u.usuario, COUNT(*) personas,
       GROUP_CONCAT(CONCAT(p.id,':',p.nombre,' ',p.apellido) SEPARATOR ' | ') detalle
FROM usuario u
JOIN persona p ON p.usuario_id = u.id AND p.deleted_at IS NULL
WHERE u.deleted_at IS NULL
GROUP BY u.id, u.usuario
HAVING COUNT(*) > 1;

-- Para dejar una sola, elegir el id de la persona que se descarta y ejecutar
-- estas dos lineas reemplazando <ID>. Primero sus etapas, despues la persona:
--
--   DELETE FROM personaetapaprod WHERE persona_id = <ID>;
--   UPDATE persona SET deleted_at = NOW() WHERE id = <ID>;
--
-- Antes de borrar, comprobar que esa persona no se use en otro lado:
--
--   SELECT 'jefatura' origen, COUNT(*) FROM jefatura_sucursal_area_persona WHERE persona_id = <ID>
--   UNION ALL SELECT 'vendedor', COUNT(*) FROM vendedor WHERE persona_id = <ID>
--   UNION ALL SELECT 'emailxlote', COUNT(*) FROM emailxlote_persona WHERE persona_id = <ID>;
