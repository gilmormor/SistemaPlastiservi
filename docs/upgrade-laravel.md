# Upgrade de Laravel y PHP

Rama: `upgrade_laravel_20261223-01` · Worktree: `C:\laragon\www\plastiservi_upgrade`
Base de datos propia: `plxupgrade_laravel` (copia; la base de trabajo no se toca)

**Destino:** Laravel 11. El hosting ofrece `ea-php83`, así que el camino completo está
disponible (Laravel 11 exige PHP 8.2+). Verificado el 23/12/2026.

| Fase | Salto | Estado |
|---|---|---|
| 1 | Laravel 6.20.16 → **7.30.7** | hecho, pendiente prueba manual |
| 2 | 7 → **8.83.29** | hecho, pendiente prueba manual |
| 3 | 8 → 9 (**aquí entra PHP 8**) | |
| 4 | 9 → 10 | |
| 5 | 10 → 11 | |

---

## Deuda que hay que pagar en una fase posterior

### 1. `audit.block-insecure: false` en `composer.json`

Composer 2.x se niega a instalar paquetes con avisos de seguridad. Bloquea
`dompdf 0.8.x` y `yajra/laravel-datatables-oracle 9.x`.

**Son las versiones que ya corren en producción hoy:** la clave no introduce ninguna
vulnerabilidad nueva, solo permite seguir instalando lo mismo que el sistema real usa.
Comprobado el 23/12/2026: sin la clave, `composer update` ni siquiera resuelve.

**Retirar en la fase que suba `yajra/datatables` a 12 y `dompdf` a 3** (Laravel 9+), y
comprobar que `composer update` pasa sin ella. JSON no admite comentarios, por eso queda
anotado aquí.

### 2. `setasign/fpdf 1.8` revienta en PHP 8 — CRÍTICO para la fase 3

`fpdf 1.8` llama a `get_magic_quotes_runtime()`, **eliminada en PHP 8.0**. Hoy en PHP 7.4 es
solo un aviso de obsolescencia que no molesta porque producción corre con `APP_DEBUG=false`;
en PHP 8 será un error fatal.

Se usa en `DteFacturaController`, `DteGuiaDespController`, `GuiaDespController` y
`Models/Dte.php`: **guías de despacho y facturas**.

Al llegar a la fase 3 hay que subir `setasign/fpdf` a 1.8.6 o superior (ya quitó esa llamada)
y volver a emitir una guía y una factura de prueba. Comprobado el 23/12/2026 que el aviso es
preexistente: ocurre igual en la rama de trabajo con Laravel 6.

### 3. El salto de dompdf va aparte

Subir `barryvdh/laravel-dompdf` a `^0.9` arrastra el core `dompdf` de **0.8.6 a 1.2.2**, una
versión mayor que afecta a ~30 controladores que emiten PDF, documentos legales incluidos.
`^0.8.5` es compatible con Laravel 7, así que en la fase 1 se dejó la versión de producción
para no mezclar riesgos.

Cuando toque subirlo, revisar **visualmente**: guía de despacho, factura DTE, acuerdo técnico
y etiqueta de paquete. Puntos de atención de dompdf 1.x: `enable_remote` (los logos entran por
`asset()`, o sea URL http), `chroot`, y `storage/fonts/`, **directorio que no existe** porque
dompdf 1.x cambió el caché de fuentes a `installed-fonts.json`.

### 4. El trait de fechas vive repetido en 245 modelos

Cada modelo nuevo debe incluir `use \App\Models\Concerns\SerializaFechasLegacy;` o sus fechas
saldrán en ISO-8601 y el JavaScript no las entenderá, sin que nadie lo note.

Un `BaseModel` lo resolvería de una vez, pero tocar la jerarquía de 245 modelos en la misma
fase que el framework complica el diagnóstico si algo falla. Evaluarlo en una fase posterior.

### 5. Los `Pivot` no llevan el trait

Las relaciones `belongsToMany(...)->withTimestamps()` instancian
`Illuminate\Database\Eloquent\Relations\Pivot`, que no lleva el trait. Si algún AJAX devuelve
la relación cargada y el JS lee `pivot.created_at`, ese campo sí sale en ISO-8601. Riesgo bajo
—normalmente solo se leen los `withPivot` de negocio—, pero es por dónde mirar si una pantalla
de roles, menús o sucursales muestra una fecha rara.

---

## Fase 1 — Laravel 6.20.16 → 7.30.7

### Qué se cambió

- **`composer.json`:** framework `^7.0`, `tinker ^2.0`, `collision ^4.1`, `phpunit ^8.5`,
  nuevo `facade/ignition ^2.0`, nuevo **`laravel/ui ^2.0`** (Laravel 7 sacó del core los traits
  `AuthenticatesUsers` y compañía, que usan los 5 controladores de `app/Http/Controllers/Auth/`:
  sin este paquete el login no carga). Eliminado `tightenco/ziggy`, sin un solo uso en el
  proyecto. **`dompdf` se dejó en la versión de producción** (ver punto 3).
- **`app/Exceptions/Handler.php`:** `report()` y `render()` reciben `Throwable`, no `Exception`.
- **`app/Models/Concerns/SerializaFechasLegacy.php`** (nuevo) aplicado a **245 modelos**:
  Laravel 7 serializa las fechas en ISO-8601 (`2026-12-23T14:30:00.000000Z`) y todo el
  JavaScript del proyecto espera `Y-m-d H:i:s`. El trait conserva el formato anterior.
  `CcTolerancia` y `CcValidacion` quedan fuera: no extienden `Model`.

### Qué se verificó

| | |
|---|---|
| `php -l` en los 248 modelos | sin errores |
| Vistas Blade compiladas | **766, todas sin error** |
| Clases de modelo cargadas | 246, sin conflicto de traits |
| Modelos que heredan `serializeDate` del framework | **0** (el trait manda en todos) |
| Fechas en JSON | `2026-12-04 16:27:20` — formato conservado |
| `GET /` y `/seguridad/login` | 302 y **200** |
| DataTables (yajra 9.21) y PDF (dompdf 0.8.6) | funcionan |

### Lo que NO se probó y hay que probar a mano

Login real, una pantalla con DataTables y fechas, la emisión de un PDF, y los módulos de
despacho y facturación. **Ojo:** el `php` del PATH es 8.3, que Laravel 7 no soporta; en este
worktree hay que usar `C:\laragon\bin\php\php-7.4.33-Win32-VC15-x64\php.exe`.

### Esta fase no se despliega

Es un escalón intermedio. Producción sigue en Laravel 6 hasta que la escalera llegue arriba.

---

## Fase 2 — Laravel 7.30.7 → 8.83.29

### Qué se cambió

- **`composer.json`:** framework `^8.0`, `ui ^3.0`, `tinker ^2.5`, `collision ^5.0`,
  `phpunit ^9.3`, `ignition ^2.5`. `fzaninotto/faker` (abandonado desde 2020) pasa a
  **`fakerphp/faker`**. El `classmap` de seeders y factories pasa a **PSR-4**.
- **`RouteServiceProvider`: se CONSERVA `protected $namespace = 'App\Http\Controllers'`.**
  El esqueleto de Laravel 8 viene sin esa propiedad y registra las rutas sin namespace; las
  **1.474 rutas** de `routes/web.php` (171 KB) usan la sintaxis `'Controlador@metodo'` y sin
  ella el sistema entero deja de resolver. Lleva un comentario de NO BORRAR.
- **Los 26 seeders** se mueven de `database/seeds` a **`database/seeders`** y reciben el
  namespace `Database\Seeders`. En Laravel 8, `db:seed --class=X` busca `Database\Seeders\X`.
  **Los comandos no cambian:** se sigue ejecutando `--class=ModuloProduccionMenuPermisoSeeder`
  igual que antes, porque Laravel antepone el namespace solo. Verificado ejecutando dos
  seeders de verdad.
- **Las 2 factories** pasan de closures (`$factory->define`) a clases. El helper global
  `factory()` desapareció: `TablaPermisoSeeder` ahora usa `Permiso::factory()`, y el modelo
  `Permiso` recibe el trait `HasFactory`.
  **`PermisoFactory` vive en `database/factories/Admin/`**, no en la raíz:
  `Factory::resolveFactoryName()` quita el prefijo `App\Models\` del modelo y **conserva el
  resto del camino**, así que para `App\Models\Admin\Permiso` busca
  `Database\Factories\Admin\PermisoFactory`. Con la factory en la raíz, `Permiso::factory()`
  moría con *class not found*. Verificado ejecutando `db:seed --class=TablaPermisoSeeder`.
- **`"php"` en `composer.json`** pasa de `^7.2 || ^7.4` a `^7.3 || ^7.4 || ^8.0`: Laravel 8
  exige `^7.3|^8.0` y la restricción vieja permitía un PHP donde esta rama no arranca.
- **Corregido un bug latente:** `TablaPermisoSeeder` importaba `App\Models\admin\Permiso`
  con **`admin` en minúscula**. En Windows funciona porque el sistema de archivos ignora
  mayúsculas; **en el servidor Linux ese `use` no resuelve**. La carpeta real es `Admin`.

### Qué se verificó

| | |
|---|---|
| Rutas registradas | 1.478, de ellas **1.467 con el namespace aplicado** (las otras 5 son del Debugbar) |
| Vistas Blade compiladas | **766, sin error** |
| `GET /` y `/seguridad/login` | 302 y **200** |
| `db:seed --class=...` con los dos seeders reales | funcionan sin cambiar el comando |
| Fechas en JSON | siguen en `Y-m-d H:i:s` |
| DataTables, dompdf 0.8.6, factories, namespace de seeders | funcionan |

### Lo que no afectó a este proyecto

Sin `retryAfter` ni `timeoutAt` en los jobs; sin `Str::plural`; sin clases duplicadas en
migraciones; y el paginador pasa a Tailwind pero ninguna vista usa `->links()`.

### Bug preexistente detectado, NO corregido

`UsuarioAdministradorSeeder` llama a `Usuario::create()` **sin importar la clase**: ya fallaba
en Laravel 6 (comprobado en la rama de trabajo). No se tocó a propósito, porque añadirle el
`use App\Models\Seguridad\Usuario` lo haría pasar de fallar a **crear dos usuarios
administradores**, y un upgrade no debe cambiar lo que el sistema hace. Decidir aparte.

### Ojo con el PHP del hosting a partir de esta fase

El procedimiento de SSH usa `alias php='/opt/cpanel/ea-php72/root/usr/bin/php'`. **Laravel 8 no
corre en PHP 7.2**: desde la Fase 2 ese alias debe apuntar a `ea-php74` como mínimo
(`/opt/cpanel/ea-php74/root/usr/bin/php`), y a `ea-php83` desde la Fase 3. Ambos existen en el
servidor, verificado el 23/12/2026.

### Pendientes detectados en la Fase 2, NO corregidos

- **`App\User` no se puede autocargar.** `app/Models/User.php` declara `namespace App;` pero
  vive en `app/Models/`, así que PSR-4 lo descarta (es uno de los dos avisos de Composer).
  `UserFactory` apunta a esa clase y moriría si alguien la usara; hoy no la usa nadie. Lo mismo
  afecta a ~20 modelos con `belongsTo(User::class)` (`Despacho.php:53`, `Dte.php:115`,
  `Factura.php:67`...), que no rompen porque esas relaciones nunca se acceden. Decidir aparte si
  se borra `UserFactory` o se apunta al modelo real.
- **`php artisan route:list` no funciona** en el proyecto: falla con *Cannot redeclare
  `App\Http\Controllers\editar()`* por dos funciones sueltas fuera de clase en
  `CotizacionController.php:1708` y `CotizacionAprobarController.php:261`. **Es preexistente**
  (pasa igual en `cc3a49ac`) y no afecta al sitio, porque una petición carga un solo
  controlador. Pero `route:list` no sirve como herramienta de verificación en las fases
  siguientes hasta que esas funciones se muevan dentro de su clase.
- **Otro `use` en minúscula**, la misma trampa de Linux que se corrigió en `TablaPermisoSeeder`:
  `app/Http/Controllers/NoConformidadValidarController.php:6` → `use App\Models\admin\UsuarioRol;`.
- Si algún día se pasa de `QUEUE_CONNECTION=sync` a la cola `database`, la tabla `failed_jobs`
  de Laravel 8 necesita una columna `uuid`.

---

## Fase 3a — PHP 7.4 → 8.3.30, manteniendo Laravel 8

La Fase 3 del plan juntaba dos saltos (Laravel 9 **y** PHP 8). Se partió en dos para que, si
algo se rompe, se sepa cuál de los dos lo rompió. Este paso es solo PHP.

### Por qué PHP 8 obligaba a tocar los PDF

| Librería | Antes | Ahora | Motivo |
|---|---|---|---|
| `setasign/fpdf` | 1.8 (2015) | **1.8.6** | llamaba a `get_magic_quotes_runtime()`, **eliminada en PHP 8** → fatal. Afecta guías y facturas DTE |
| `barryvdh/laravel-dompdf` | 0.8.7 | **2.2.0** | 0.8.x exige `php ^7.1`: no instala en PHP 8 |
| `dompdf/dompdf` | 0.8.6 | **2.0.8** | igual que el anterior |
| `setasign/fpdi` | 2.6.12 | sin cambio | ya admitía PHP 8 |

También subió Symfony de 5.4 a 6.4, dentro de lo que Laravel 8.83 admite.

### El riesgo que se midió: los PDF sin logo

dompdf 2 endureció la carga de archivos, y las vistas cargan el logo con `asset()`, o sea **por
URL http**. Se comparó el mismo documento en las dos versiones, en las tres formas de incrustar
una imagen. **Resultado: idéntico**, no hay regresión.

| Forma | dompdf 0.8.6 (antes) | dompdf 2.0.8 (ahora) |
|---|---|---|
| Logo por URL `http` (**el caso real**) | 11.339 B, incrusta | **11.337 B, incrusta** |
| Ruta absoluta de disco | 11.339 B, incrusta | 11.337 B, incrusta |
| `file:///` | no incrusta | no incrusta (igual que antes) |

Un primer intento de medición dio un falso positivo: se probó solo con `file:///`, que **no
funciona en ninguna de las dos versiones**. Sin la línea base contra la rama de trabajo habría
parecido una regresión de dompdf 2.

### Qué se verificó

| | |
|---|---|
| Análisis de PHP 8.3 sobre `app/`, `config/`, `database/`, `routes/` (1.146 archivos; 1.906 contando todo) | **0 errores de sintaxis** |
| Vistas Blade compiladas con PHP 8.3 | **766, sin error** |
| Arranque, rutas | Laravel 8.83.29 sobre PHP 8.3.30, 1.478 rutas |
| Login por HTTP (`artisan serve` con PHP 8.3) | 200, y autenticado el **dashboard renderiza 200** |
| Fechas en JSON, DataTables, dompdf, FPDI | funcionan |
| Alertas de seguridad de Composer | bajaron de 59 a **48** |

### Lo que NO se pudo verificar

Al abrir pantallas internas por `127.0.0.1:8099` todas respondieron **302** y ninguna 200, pese a
que el usuario de prueba tiene persona, 31 roles, 3 sucursales y los permisos de esas pantallas.
**No hubo ni un error 500**, así que no es un fallo de PHP 8, sino lógica de la aplicación
(probablemente por entrar con una URL distinta de `APP_URL`). **Queda pendiente abrir las
pantallas a mano** en el navegador.

Tampoco cubre esto los cambios de PHP 8 que solo se ven en ejecución: las comparaciones entre
texto y número, y las propiedades dinámicas que PHP 8.2 desaprobó. El analizador ve sintaxis,
no comportamiento.

### Nota sobre el entorno local

Laragon sirve los sitios `.test` con un solo PHP, y `plastiservi.test` (la rama de trabajo,
Laravel 6) **no corre en PHP 8**. Por eso esta fase se probó con `php artisan serve` apuntando
al binario de PHP 8.3, sin tocar la configuración de Laragon.

### El fallo que casi se escapa: la fachada de dompdf

**`Barryvdh\DomPDF\Facade` dejó de ser una clase en dompdf 2 y pasó a ser un namespace**; la
fachada es ahora `Barryvdh\DomPDF\Facade\Pdf`. **59 controladores** traían
`use Barryvdh\DomPDF\Facade as PDF;`, y un `use` dentro del archivo gana sobre el alias global
que registra el paquete. Con esa importación muerta, **las 107 llamadas `PDF::loadView` de 58
controladores daban error 500**: cotización, nota de venta, guía, factura, OT, OP, acuerdo
técnico, etiquetas de CC y los informes. Es decir, **toda impresión del sistema**.

Corregido en los 59 archivos y en el alias de `config/app.php:236`, que apuntaba a la misma clase
muerta. Ese alias no fallaba porque el manifiesto de paquetes lo pisa, pero
`bootstrap/cache/` está en `.gitignore`: en un despliegue con `composer install --no-scripts` el
manifiesto no se genera y quedaría solo el alias roto.

**Por qué no lo detectó la primera verificación:** se probó `\PDF::loadHTML` (el alias global),
que sí funciona, en vez del `use` que usan los controladores. La comprobación válida replica la
importación del controlador; hecha así, `loadHTML` y `loadView` con una vista real dan OK.

### Otras correcciones del mismo repaso

- **`"php"` pasa de `^8.0` a `^8.2`**, que es la verdad: el lock se resolvió contra PHP 8.3 y
  arrastró `brick/math 1.0`, `symfony/css-selector 7.4`, `nette/utils 4.1` y
  `dragonmantank/cron-expression 3.6`, que **exigen 8.2**. Con `^8.0` un `composer install` en un
  host con PHP 8.0 u 8.1 falla.

### Lo que hay que mirar a ojo tras desplegar

- **dompdf 2 reparte distinto el ancho de las columnas en tablas sin ancho explícito** (hasta
  30 pt de corrimiento). La maquetación compartida (`position:fixed` de cabecera y pie,
  `position:absolute`, `inline-block`) se comporta **igual**, y la paginación no cambia. Los
  informes con `table-layout:fixed` + `width:% !important` no se ven afectados. Revisar los
  documentos con tabla de detalle sin anchos: cotización, nota de venta, guía, OT/OP.
- **`enable_html5_parser` cambió de `false` a `true`** en los valores por defecto del paquete (no
  hay `config/dompdf.php`). Medido: no cambia nada en estos documentos. Si algún PDF sale
  descuadrado, **esta es la primera perilla**: publicar la config y ponerlo en `false`.
- **Extensiones nuevas de PHP:** fpdf 1.8.6 exige `ext-gd` y `ext-zlib`, y dompdf 2 añade
  `ext-dom` y `ext-iconv`. **Verificar que el PHP 8 del cPanel las trae antes de desplegar**, o
  `composer install` no arranca.
- Los fallos de dompdf son silenciosos (`show_warnings => false`) y los 108 views cargan el CSS
  **por HTTP** con `asset()`. Si esa descarga falla en producción, el PDF sale sin estilos y no
  queda rastro: revisar los primeros PDF a la vista, no solo que respondan 200.

### Minas preexistentes encontradas de paso (no son de esta fase)

- `app/Listeners/NotifyMailGuardarDteNC.php:40` y `NotifyMailGuardarDteND.php:40` declaran **la
  misma función** `enviarcorreo()` en el namespace `App\Listeners`: si ambos se cargan en un
  mismo proceso, *Cannot redeclare*. Idéntico en la rama de producción.
- Dos importaciones a clases que no existen, sin uso: `app/Models/Dte.php:20`
  (`Illuminate\Support\SimpleXMLElement`) y `ClienteBloqueadoController.php:17`
  (`Yajra\DataTables\Facades\DataTables\Editor`).
