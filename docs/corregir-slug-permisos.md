# Corregir los slug de permiso fuera del estándar

## El estándar

El `slug` de un permiso **se deriva del nombre, no se inventa**. Lo genera el mantenedor
de permisos, en `public/assets/pages/scripts/admin/permiso/crear.js`:

```js
$('#slug').val($(this).val().toLowerCase().replace(/ /g, '-'))
```

Minúsculas, y los espacios cambiados por guiones. **Nada más**: no quita acentos ni
signos. De ahí que los nombres de permiso **se escriban sin tilde** — si el nombre lleva
tilde, el slug sale acentuado, y en toda la tabla `permiso` no hay un solo slug así.

| Nombre | Slug |
|---|---|
| `Ver Tarja de Pallet` | `ver-tarja-de-pallet` |
| `Listar Parametros CC` | `listar-parametros-cc` |
| `Ver Etiqueta Registro Produccion` | `ver-etiqueta-registro-produccion` |

## Qué pasó

26 permisos del Módulo Producción / Control de Calidad se crearon con un slug escrito a
mano que no salía del nombre: `Ver Tarja de Pallet` tenía slug `ver-tarja-regprod`,
`Listar Reserva de Stock` tenía `listar-stock-reserva`, etc. Quedaron dos criterios
conviviendo en la misma tabla y el permiso no se encontraba por su nombre.

## Qué NO se toca, y por qué

Los cinco permisos de **`Usu Aprob Modulo`** (ids 508-512: `listar-usuaprobmodulo` y sus
hermanos) también se salen del estándar, pero **ya están en producción** y hay roles
colgando de ellos. `can()` busca por slug: cambiarlos allí dejaría sin acceso a quien lo
tenga. Se quedan como están; el estándar aplica de ahí en adelante.

Por eso el seeder, al terminar, los lista como "siguen fuera del estándar". **Es lo
esperado**, no un fallo.

## Cómo se evita que vuelva a pasar

`ModuloProduccionMenuPermisoSeeder::insertarSiNoExistePermiso()` **lanza una excepción**
si el par nombre/slug no cumple la regla. Corta el seeder en vez de avisar: si no cortara,
el par malo se insertaría igual y el problema viajaría a producción.

## El orden importa: PRIMERO el corrector

Dos reglas, y las dos se aprendieron midiendo:

**1. El código y el seeder suben juntos, en la misma sesión.** Con el código nuevo y la
base sin corregir, nadie abre la etiqueta, la tarja ni ninguna de las 12 pantallas
tocadas: el código pide `ver-tarja-de-pallet` y en esa base solo existe
`ver-tarja-regprod`.

**2. `CorregirSlugPermisoSeeder` va ANTES que los `.sql` de módulo y que
`ModuloProduccionMenuPermisoSeeder`.** Si se siembra primero sobre una base con los
slugs viejos, el `INSERT` no encuentra el slug nuevo y crea un **segundo** permiso con
el mismo nombre. Después el corrector ve el slug nuevo ocupado y no toca el original
—que es el que tiene los roles—, así que ese se queda con un slug que ya nadie
consulta: **los usuarios pierden el acceso sin que nada avise**, y en la pantalla de
roles aparecen dos permisos idénticos.

Medido sobre la base local, con el slug viejo puesto a mano y el `.sql` de reserva de
stock: sin la guarda, 2 filas `Listar Reserva de Stock`; con ella, 1.

Por eso, aunque el orden correcto sea ese, **ni los `.sql` ni el seeder dependen ya de
que se respete**: los dos comprueban también **por nombre** antes de insertar, y si lo
encuentran con otro slug avisan en vez de duplicar. El orden es la buena práctica; la
comprobación por nombre es la red.

## Ejecutar la corrección en una base ya poblada

```bash
cd ~/RUTA_DEL_SITIO
alias php='/opt/cpanel/ea-php72/root/usr/bin/php'
git pull
composer dump-autoload
php artisan db:seed --class=CorregirSlugPermisoSeeder --force
```

> El alias es obligatorio: el php por defecto del servidor es 8.x e incompatible con
> Laravel 6. `composer dump-autoload` hace falta para que artisan encuentre la clase nueva.
> **No ejecutar `config:cache` ni `optimize`**: dejan en null las `env()` fuera de
> `config/` y BES deja de funcionar.

### Qué se espera ver

```
Slugs de permiso corregidos: 26
  ya estaban bien: 0
  no existen en esta base: 0
  siguen fuera del estandar (5):
    id 508  Listar Usu Aprob Modulo  ->  listar-usuaprobmodulo
    ...
```

Correrlo otra vez da `corregidos: 0` / `ya estaban bien: 26`. Es idempotente: cada par se
aplica solo si el slug viejo existe todavía y el nuevo no.

### Lo que el seeder avisa y hay que mirar

- **"ya lo usa el permiso id N"**: el slug nuevo está ocupado por otro permiso. No lo pisa.
  Hay que decidir a mano cuál de los dos se queda y mover sus roles.
- **"se llama 'X' y no 'Y'"**: en esa base el permiso tiene otro nombre. Lo corrige igual,
  pero conviene revisar si el nombre bueno es el otro, porque el nombre manda sobre el slug.

## Lo que no se pierde

`permiso_rol` apunta al **id** del permiso, no al slug. Un `UPDATE` del slug conserva los
roles que ya lo tenían asignado. Comprobado en la base local tras la corrección: los 26
permisos conservaron sus vínculos (p. ej. `reporte-cc-por-lote` siguió con sus 4 roles).

## Dónde más había que cambiarlo

Los slugs no viven solo en la base. Se corrigieron en:

- 12 controladores (`can('...')`)
- 11 archivos JS y 1 vista Blade
- `ModuloProduccionMenuPermisoSeeder.php`
- 5 `.sql` de `database/seeds/` (`stockreserva`, `etapaexterna`, `prodreasignacion`,
  `reportsaldoproducir`, `aprobregprodlote`) — estos son los que crearon los 9 permisos
  que no estaban en ningún seeder PHP
- los `.md` de `docs/` que los citaban

**Verificación que conviene repetir tras cualquier cambio de slug:** comparar los slugs
que el código pide contra los que existen en la base, y que no quede ninguno del listado
viejo.
