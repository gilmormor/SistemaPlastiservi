-- ============================================================================
-- Asignar la sucursal a los usuarios de etapa que nacieron sin ella
-- ============================================================================
-- EL CASO: el usuario 'impresion' existia ANTES de que se corriera
-- UsuariosEtapasProduccionSeeder. Ese seeder solo asigna la sucursal a los
-- usuarios que el mismo crea -a proposito, para no pisar las sucursales reales
-- de alguien que ya estaba- y para los que ya existian deja un aviso:
--
--   ! 'impresion' ya existía y NO tiene la sucursal 'Santa Ester'. No se le
--     toca: asignarla a mano si corresponde...
--
-- Este archivo es ese "a mano".
--
-- POR QUE IMPORTA: un usuario sin sucursales no es solo que "no vea nada".
-- Varias pantallas arman el WHERE con `IN (lista de sucursales)` y con la lista
-- vacia queda `IN ()`, que es un error de sintaxis de MySQL: la pantalla se cae
-- con un 500. Medido en op/seguimiento antes de la guarda que se le agrego.
--
-- IDEMPOTENTE: no inserta si el usuario ya tiene esa sucursal.
--
-- Ejecutar en la base del sitio (marcha blanca o produccion) desde HeidiSQL o
-- desde la terminal con el cliente mysql.
-- ============================================================================

INSERT INTO `sucursal_usuario` (`usuario_id`, `sucursal_id`, `created_at`, `updated_at`)
SELECT u.`id`, s.`id`, NOW(), NOW()
FROM   `usuario` u
JOIN   `sucursal` s ON s.`nombre` = 'Santa Ester' AND ISNULL(s.`deleted_at`)
WHERE  u.`usuario` = 'impresion'
  AND  ISNULL(u.`deleted_at`)
  -- La derivada es obligatoria: MySQL no deja consultar en el NOT EXISTS la
  -- misma tabla en la que se esta insertando.
  AND  NOT EXISTS (
         SELECT 1 FROM (SELECT `usuario_id`, `sucursal_id`, `deleted_at`
                        FROM `sucursal_usuario`) su
         WHERE su.`usuario_id` = u.`id`
           AND su.`sucursal_id` = s.`id`
           AND ISNULL(su.`deleted_at`)
       );

-- Comprobacion: los cuatro usuarios de etapa deben quedar con la sucursal 1.
SELECT u.`id`, u.`usuario`, GROUP_CONCAT(su.`sucursal_id`) AS sucursales
FROM   `usuario` u
LEFT   JOIN `sucursal_usuario` su
       ON su.`usuario_id` = u.`id` AND ISNULL(su.`deleted_at`)
WHERE  u.`usuario` IN ('mezclas', 'extrusion', 'sellado', 'impresion')
  AND  ISNULL(u.`deleted_at`)
GROUP  BY u.`id`;

-- ============================================================================
-- Si aparece OTRO usuario sin sucursales, esta consulta los encuentra a todos:
--
--   SELECT u.id, u.usuario
--   FROM usuario u
--   LEFT JOIN sucursal_usuario su
--          ON su.usuario_id = u.id AND ISNULL(su.deleted_at)
--   WHERE ISNULL(u.deleted_at)
--   GROUP BY u.id
--   HAVING COUNT(su.sucursal_id) = 0;
--
-- Antes de asignarle una, confirmar CUAL le corresponde: no todos son de
-- Santa Ester.
-- ============================================================================
