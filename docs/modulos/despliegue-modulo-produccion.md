# Desplegar el Módulo Producción

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## Desplegar el Módulo Producción: ensayado en marcha blanca (30/11/2026)

Se copió producción a `plastise_marchablanca` y se corrió el despliegue entero —migraciones, seeders y `.sql` de módulos— **sin un solo fallo**: 95 migraciones, 259 filas de configuración, 8 menús y 15 permisos. El procedimiento completo, con los comandos y lo que hay que reponer a mano, está en [[checklist-migrar-produccion-modulo-produccion]].

Lo que conviene tener presente al tocar seeders o migraciones de este módulo:

- **Las migraciones fijan `engine = 'InnoDB'`** (commit `7143adce`). El motor por defecto del hosting **no** es InnoDB y MyISAM acepta la sintaxis de `FOREIGN KEY` sin crear la constraint y **sin dar error**: las tablas nacen sin integridad referencial. Toda migración `Schema::create` nueva debe fijarlo.
- **El seeder de maestras no se corta si falta algo.** Carga fila a fila, comprueba lo que viene de fuera del módulo (persona, sucursal, `areaproduccionsuc`, `unidadmedida`) y salta con aviso nominal lo que no exista. Antes ejecutaba un volcado de una vez y el primer fallo dejaba la configuración a medias sin avisar.
- **Las bodegas de producción se resuelven por nombre, no por id.** `invbodega` no llega vacía a producción y los ids que tiene desarrollo son otras bodegas allá. En el ensayo se crearon con ids 33-37 en vez de los 26-32 locales, y cada etapa quedó enlazada a la suya.
- **No duplicar un seeder en `.sql` y en PHP.** Ya pasó dos veces: dos archivos que se daban por iguales, divergieron, y se corrigió el que no se ejecuta. Hoy solo quedan `.sql` para los módulos que no tienen versión PHP.

## Las vistas de despacho y la tabla que todavia no existe (medido 14/12/2026)

En la base de produccion **no existe `despachosoldet_opdetregprod`**: es del modulo de
produccion y entra con sus migraciones. Las vistas de despacho de esta rama ya la consultan,
y **no todas se protegen igual**:

| Vista | Comprueba `Schema::hasTable` |
|---|---|
| `despachoord/formedit` | si (4 veces, con `$aux_modProdTablas`) |
| `despachoord/form` | si (2 veces) |
| `despachosol/form` | **no** |
| `despachosol/formedit` | **no** |
| `despachoordrec/form` | **no** |

Mientras las migraciones del modulo se apliquen **antes** de subir estas vistas, da igual. El
dia que no se apliquen —o que alguien lleve solo las vistas— esas tres dan error de tabla
inexistente en pantallas que hoy funcionan. **No es algo que haya traido el codigo de lote**:
viene de antes, y el codigo de lote no lo empeora, porque todas sus llamadas quedan dentro de
bucles sobre lotes (vacios si no hay tabla) o reciben una lista vacia, que no consulta nada.

Lo que hay que respetar al tocar esto: en `despachoord/formedit` la variable de lotes se
inicializa a `[]` **antes** del `if`, y por eso la precarga de codigos puede ir fuera. Si se
quita esa inicializacion, la precarga se queda sin variable.
