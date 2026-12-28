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
| 4 | 9 → **10.50.5** | hecho, pendiente prueba manual |
| 5 | 10 → **11.57.2** | hecho, pendiente prueba manual |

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

---

## Fase 3b — Laravel 8.83.29 → 9.52.24 (sobre PHP 8.3.30)

### El fallo que tumbaba el sistema entero

**Symfony 6 eliminó `Request::HEADER_X_FORWARDED_ALL`**, que era lo que tenía
`app/Http/Middleware/TrustProxies.php:22`. Con esa constante inexistente **todas las rutas
devolvían error 500**: no arrancaba ni el login.

Se reemplazó por las **mismas cuatro cabeceras** que esa constante agrupaba (`FOR`, `HOST`,
`PORT`, `PROTO`), que es el valor 30, idéntico al de antes.

**Corrección de lo que primero se afirmó aquí:** se escribió que así no cambiaba *"en nada a qué
proxies se les cree"* y que *"no se añadió `HEADER_X_FORWARDED_AWS_ELB`"*. **Las dos cosas eran
falsas.** Laravel 9 **no respeta una máscara combinada**: su `getTrustedHeaderNames()` compara con
un `match()` contra constantes sueltas, y cualquier combinación cae en el `default`, que devuelve
el juego completo. Medido por reflexión sobre la clase del proyecto: **declarado 30, efectivo
62** — o sea que se aplica también `X-Forwarded-Prefix`.

Por qué no tiene efecto hoy: **`$proxies` sigue en `null`** y no existe `config/trustedproxy.php`,
así que **no se confía en ningún proxy** y las cabeceras `X-Forwarded-*` se ignoran por completo.
Ni la IP del cliente ni la detección de https cambian, así que los DTE y los registros no se ven
afectados. **El día que se ponga una IP en `$proxies`, hay que volver a este punto.** Queda
anotado en el propio archivo.

De paso, `fideloper/proxy` (abandonado, y que Laravel 9 sacó del esqueleto) se retiró: el
`Illuminate\Http\Middleware\TrustProxies` del framework lo reemplaza y ya no quedaba ninguna
referencia en el proyecto.

**Lección, por segunda vez en este upgrade:** todas las verificaciones estáticas habían pasado
—768 vistas compiladas, 1.482 rutas resueltas, 478 importaciones comprobadas— y aun así la
aplicación no arrancaba. **Lo que no se ejecuta, no está verificado.** Pedir una página por HTTP
es obligatorio en cada fase.

### Qué más se cambió

- `composer.json`: framework `^9.0`, `ui ^4.0`, `collision ^6.1`, `phpunit ^9.5.10`,
  **`doctrine/dbal` de `^2.13` a `^3.0`** (3.10.7), y `facade/ignition` (abandonado en Laravel 9)
  pasa a **`spatie/laravel-ignition ^1.0`**.
- **`resources/lang` → `lang/`** en la raíz. Laravel 9 todavía acepta la ruta vieja (lo
  comprobé: `langPath()` devolvía `resources\lang` y el español funcionaba), pero Laravel 10 ya
  no lo garantiza. Verificado tras mover: `validation`, `auth` y `passwords` siguen en español.

### Qué se verificó

| | |
|---|---|
| `GET /` y `/seguridad/login` | 302 y **200**, con el título correcto |
| Vistas Blade | **768 compiladas** |
| Rutas | 1.482, **1.467 con el namespace** |
| Importaciones del proyecto contra el vendor nuevo | 478; **las mismas 12 preexistentes** no resuelven, ninguna nueva |
| `db:seed --class=` con dos seeders reales | funcionan sin cambiar el comando |
| Traducciones al español desde `lang/` | correctas |
| Fechas en JSON, DataTables, `PDF::loadView`, FPDI | funcionan |

### Dos falsas alarmas, descartadas con la línea base

- **`php artisan migrate` desde cero falla** en la décima migración
  (`2019_09_21_054610_modificar_tabla_usuario`: *Duplicate column name 'email'*, porque
  `crear_tabla_usuario` ya la crea). **Pasa idéntico en la rama de trabajo con Laravel 6**, tras
  las mismas 9 migraciones: es un problema del proyecto desde 2019, no del upgrade. Por eso los
  despliegues se hacen siempre sobre bases existentes, nunca desde cero.
- **`dbal` 3 convierte `float(15,10)` en `double` sin precisión** al usar `->change()`… y
  **`dbal` 2.13.9 hace exactamente lo mismo** (comparado en la rama de trabajo, con los cinco
  tipos que usan las 6 migraciones del proyecto). No es un cambio de versión.

### Las 12 importaciones preexistentes que no resuelven

Ninguna es de este upgrade; están idénticas en la rama de trabajo y no se usan (si se usaran, esas
pantallas ya fallarían hoy). `SoapClient` y `SoapFault` no resuelven sólo porque la extensión
`soap` no está cargada en el PHP de consola local — **en el servidor sí está, y el PHP 8 del
cPanel la necesita** para el envío de DTE al SII.

### El segundo fallo que solo se veía ejecutando: **todos los correos cancelados**

`app/Listeners/ValidarEmailAntesDeSendListener.php` validaba los destinatarios así:

```php
$destinatarios = array_keys($event->message->getTo() ?? []);
```

En Laravel 9, **`MessageSending::$message` dejó de ser `Swift_Message` y pasó a ser
`Symfony\Component\Mime\Email`**. SwiftMailer devolvía `['correo@x.cl' => 'Nombre']`, por eso
bastaba `array_keys()`; Symfony devuelve una **lista de objetos `Address`**, así que
`array_keys()` daba `[0, 1, 2…]`, `filter_var(0, FILTER_VALIDATE_EMAIL)` daba `false` y el
listener **cancelaba el envío de TODO correo con destinatario**: guías, facturas, NC/ND, errores
al crear DTE, XML a DocManager, avisos de AT/NV, cliente bloqueado, no conformidad, facturas por
vencer. Y **en silencio**: el listener está hecho para no interrumpir el flujo, así que solo
dejaba un `Log::warning`.

Medido con el vendor instalado: `getTo()` → `Symfony\…\Address`, `array_keys()` → `[0]`,
`filter_var` → `false`.

Corregido extrayendo la dirección de cada destinatario, **contemplando las dos formas** (objeto
`Address` o clave del array), para que el archivo siga valiendo si se combina con una rama
anterior a Laravel 9. Verificado ejecutando: con destinatario válido deja pasar, y con un dominio
inexistente sigue cancelando, que es su propósito.

### Corregido: el `TypeError` de Symfony Mailer con un destinatario sin correo

**Dónde está de verdad el problema.** La primera medición se hizo con cadenas de texto y dio que
no había nada que arreglar; eso era insuficiente, porque **el proyecto pasa objetos y colecciones
de personas**, no cadenas. Medido por el camino real (`Mail::to($x)->send($mailable)`) en las dos
versiones:

| Destinatario | Laravel 6 (antes) | Laravel 9 (ahora) |
|---|---|---|
| cadena `null`, `''` o mal formada | excepción atrapable | excepción atrapable |
| array con `null`, o `'Nombre' => null` | `ErrorException` (atrapable) | `ErrorException` (atrapable) |
| **objeto con `email = null`** | `Swift_RfcComplianceException` (**atrapable**) | **`TypeError` (NO atrapable con `catch (\Exception)`)** |
| **colección con nulos** | `Swift_RfcComplianceException` (**atrapable**) | **`TypeError` (NO atrapable)** |

**Qué se corrigió y por qué solo eso.** De los 29 envíos del proyecto, **26 no tienen `try`
ninguno**: ahí antes abortaba y ahora también aborta, así que el comportamiento no cambia y
envolverlos sería una mejora aparte, no parte del upgrade (y cambiaría lo que hoy hace
producción). **La regresión estaba exactamente en los 3 sitios que sí tenían
`catch (\Exception $e)`**: con SwiftMailer atrapaban y el flujo seguía; con Symfony Mailer
dejaban de atrapar y el guardado se abortaba — incluido el de una guía **que ya consumió folio
BES**.

Corregidos esos 3 a `catch (\Throwable $e)`:
`NotifyMailGuardarGuiaDespacho.php:294`, `NotifyMailGuardarFacturaDespacho.php:63` y
`ValidarEmailAntesDeSendListener.php:59`. Verificado con el caso real (un objeto con
`email = null`): el `catch` atrapa el `TypeError` y el flujo continúa, como antes.

**Dato de la base:** `persona` (103 filas) y `usuario` (105 filas) no tienen hoy ningún correo
nulo, vacío ni mal formado, así que esto no se estaba disparando.

### Otros avisos recogidos en esta revisión

- **`config/mail.php` sigue en formato Laravel 6** (plano, con `'driver'`, sin `'default'` ni
  `'mailers'`). Laravel 9 lo acepta por compatibilidad —verificado: el transporte resuelve a
  `EsmtpTransport`— pero conviene modernizarlo antes de la Fase 4.
- **`app/Http/Middleware/CheckForMaintenanceMode.php`** extiende una clase que en 9.52 es un alias
  deprecado y **Laravel 10 elimina**: habrá que pasarlo a `PreventRequestsDuringMaintenance`.
- **`route:list` ahora carga los controladores** y muere con *Cannot redeclare
  `App\Http\Controllers\editar()`* (`CotizacionController.php:1708` y
  `CotizacionAprobarController.php:261`). Preexistente, pero en Laravel 6 ese comando no los
  cargaba y ahora sí: **cualquier comando que cargue ambos archivos en un proceso se cae.**
- Si el despliegue copia carpetas enumeradas en vez del árbol entero, **`lang/` es una carpeta
  nueva en la raíz** que hay que incluir.

### Lo que queda por probar a mano (no se ve analizando)

1. **Enviar un correo de verdad** desde un flujo real (guardar una guía), con `MAIL_MAILER=log`.
2. **Una pantalla autenticada completa**: DataTables, modales y un PDF.
3. **Subir y borrar un adjunto** en Nota de Venta (Flysystem 3).

---

## Fase 4 — Laravel 9.52.24 → 10.50.5

### Lo que obligó a tocar: DataTables

**`yajra/laravel-datatables-oracle` 9.x no es compatible con Laravel 10** y no hay forma de
evitarlo: Composer rechaza la combinación. Hubo que subir a **10.11.6**, un salto de versión mayor
en el paquete que mueve **268 llamadas repartidas en 154 controladores** — prácticamente todas las
pantallas de consulta del sistema.

Atenuante medido: el uso está concentrado en la parte estable de su API (190 de las 268 son
`datatables($datos)` a secas) y solo hay 3 importaciones directas de clases del paquete.

### El fallo grave de esta fase: la búsqueda por números dejaba de funcionar

yajra 10 cambió la búsqueda global del motor de colección
(`CollectionDataTable::globalSearch`). Antes convertía los números a texto para buscarlos:

```php
if (! $value || is_array($value)) {
    if (! is_numeric($value)) { continue; }
    $value = (string) $value;            // yajra 9
}
```

Ahora los descarta sin más:

```php
if (! is_string($value)) { continue; }   // yajra 10
```

Como **`DB::select()` devuelve enteros de verdad**, la caja de búsqueda de las grillas dejaba de
encontrar **cualquier columna numérica**: N° de cotización, de nota de venta, de OT, folios,
cantidades y precios. En un ERP donde se busca por número todo el día, eso es inaceptable.

Medido contra la rama de trabajo, con el mismo dato:

| Búsqueda | Laravel 6 + yajra 9 | Laravel 10 + yajra 10 | Ya corregido |
|---|---|---|---|
| un **número** | 14 filas | **0 filas** | **14 filas** |
| texto | 50 filas | 50 filas | 50 filas |

**Arreglado en un solo punto, no en 150 controladores.** `DataTables::make()` resuelve el motor
desde `config('datatables.engines.collection')`, así que basta una subclase propia
(`app/DataTables/CollectionDataTableConNumeros.php`) que restaure el casteo, registrada en
`AppServiceProvider::register()`. Los motores `eloquent` y `query` se dejan intactos.

### Las seis formas de uso, verificadas generando respuestas reales

| Forma | Usos | Resultado |
|---|---|---|
| `datatables($array)` | 190 | OK (y es la afectada por lo anterior) |
| **`datatables()->eloquent(...)`** | **54** | OK, 346 filas. Filtra en SQL, no le afectaba |
| `datatables()` suelto | 58 | OK |
| `datatables()->collection(...)` | 6 | OK |
| `datatables()->query(...)` | 3 | OK |
| `->rawColumns(...)` | 1 (`CotizacionController.php:198`) | OK |

**Corrección de lo que primero se escribió aquí:** se dijo que `->addColumn(...)` era *"el patrón
de las pantallas"* y se dio por verificada `Facades\DataTables::of(...)`. Comprobado: **`addColumn`
tiene 0 usos** en `app/` y `resources/`, y **`DataTables::of` 0 llamadas** (solo hay dos `use` sin
usar). Lo que sí faltaba contar eran las **54 llamadas a `->eloquent()`**. El resto del API
avanzado (`editColumn`, `setRowId`, `escapeColumns`, `blacklist`, `smart`, `Html\Builder`…) no se
usa en el proyecto, y el escapado por defecto es idéntico entre las dos versiones.

### Los otros tres cambios

- **`$dates` desaparece en Laravel 10.** Los 4 modelos que lo usaban
  (`EtapaExtEtiqueta`, `EtapaExtPlanilla`, `ProdReasignacion`, `StockReserva`) pasan a `$casts`
  con `'datetime'`. Verificado contra datos reales: las fechas siguen siendo `Illuminate\Support\Carbon`
  y se serializan igual (`2026-12-22 00:00:00`).
- **`CheckForMaintenanceMode`**: renombrado a
  `PreventRequestsDuringMaintenance`, conservando el mismo `$except`, y actualizado su registro en
  `app/Http/Kernel.php:18`. **Corrección:** primero se escribió que Laravel 10 lo elimina; no es
  cierto, en 10.50.5 **sigue existiendo** como subclase vacía. **Desaparece en Laravel 11**, así
  que el cambio hace falta igual, pero para la Fase 5, no para esta.
- **`predis` sube a `^2.0`**, que Laravel 10 exige. Aquí no se usa Redis: `CACHE_DRIVER=file`,
  `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`, `BROADCAST_DRIVER=log`.

También suben `collision` a ^7.0, `phpunit` a ^10.0 y `spatie/laravel-ignition` a ^2.0.

### Qué se verificó

| | |
|---|---|
| `GET /` y `/seguridad/login` | 302 y **200**, con su título y el campo de usuario |
| Vistas Blade | **768 compiladas** |
| Rutas | 1.482, **1.467 con el namespace** |
| Importaciones contra el vendor nuevo | 478; **las mismas 12 preexistentes**, ninguna nueva |
| DataTables, en sus cinco formas | funcionan |
| `PDF::loadView` con una vista real | OK |
| El listener de correo | deja pasar lo válido y cancela el dominio inexistente |
| `db:seed --class=` | funciona |
| Fechas en JSON y traducciones al español | correctas |
| Alertas de seguridad de Composer | bajan de 48 a **45** |

Los Mailables siguen con `build()`, que Laravel 10 todavía acepta (`Envelope`/`Content` es
obligatorio recién más adelante); no hubo que tocarlos. `dispatchNow`: 0 usos.

---

## Fase 5 — Laravel 10.50.5 → 11.57.2 (el destino del plan)

### La estructura antigua se conserva

Laravel 11 trae un esqueleto nuevo (sin `app/Http/Kernel.php` ni `app/Console/Kernel.php`, con
todo en `bootstrap/app.php`), pero **no obliga a migrar a él**: una aplicación que viene de
Laravel 10 sigue funcionando con su estructura. Aquí se conserva a propósito — migrarla tocaría
el registro de los middleware y el arranque entero, sin ninguna ganancia funcional.

### El riesgo medido: Carbon 2 → 3

Laravel 11 arrastra **Carbon 3.16.1**, que es un salto de versión mayor. Su cambio más sonado es
que los `diffIn*` pasan de devolver enteros a devolver decimales, lo que descuadra cualquier
cuenta de días u horas.

**Medido antes de instalar: el proyecto no usa ni uno.** De las 86 referencias a Carbon, los
métodos empleados son `now()` (51), `format()` (39), `createFromFormat()` (8), `startOfDay()` (3)
y `endOfDay()` (3) — ninguno cambia en Carbon 3. Y de los 8 `createFromFormat`, **solo 2 son de
Carbon** (`CcDesbloqueoController.php:80` y `:87`); los otros 6 usan `DateTime` nativo de PHP, que
Carbon no toca. Verificado ejecutando esos dos usos reales:

```
Carbon::createFromFormat('d/m/Y','01/12/2026')->startOfDay()  ->  2026-12-01 00:00:00
Carbon::createFromFormat('d/m/Y','24/12/2026')->endOfDay()    ->  2026-12-24 23:59:59
```

### Qué más cambió

- `yajra/laravel-datatables-oracle` a **11.1.8**. **El arreglo de la búsqueda por números de la
  Fase 4 sobrevive**: verificado, sigue devolviendo 14 filas al buscar un número.
- `collision` a ^8.1 y `phpunit` a ^11.0.
- **`doctrine/dbal` ya no lo usa el framework**: Laravel 11 implementa `->change()` con su propio
  schema. Se deja declarado (nada del proyecto lo usa directamente) y queda como posible limpieza.
- `CheckForMaintenanceMode`, que Laravel 11 **sí elimina de verdad**, ya se había renombrado en la
  Fase 4.

### Qué se verificó

| | |
|---|---|
| `GET /` y `/seguridad/login` | 302 y **200**, con su título y el campo de usuario |
| Vistas Blade | **793 compiladas** |
| Rutas | 1.482, **1.467 con el namespace** |
| Importaciones contra el vendor nuevo | 480; **las mismas 12 preexistentes** |
| **Búsqueda por números en las grillas** | **14 filas, igual que en Laravel 6** |
| DataTables en todas sus formas, `->eloquent()` incluido | funcionan (346 filas) |
| `PDF::loadView`, FPDI, dompdf 2.0.8, fpdf 1.8.6 | funcionan |
| El listener de correo | deja pasar lo válido y cancela el dominio inexistente |
| `db:seed --class=` con dos seeders reales | funcionan |
| Fechas en JSON y traducciones al español | correctas |
| Alertas de seguridad de Composer | **42**, frente a las 59 del inicio |

### El fallo grave de la Fase 5: las migraciones perdían dinero en una instalación nueva

Laravel 11 cambió la firma de `float()`:

```php
public function float($column, $precision = 53)      // Laravel 11
public function float($column, $total = 8, $places = 2)   // Laravel 6
```

El segundo argumento ya no es el total de dígitos sino la precisión, y el tercero **se ignora en
silencio** (PHP no protesta por argumentos de más). MySQL mapea `FLOAT(p)` con p ≤ 23 a un
**float de 4 bytes**, mientras que antes salía un `DOUBLE`.

**Medido ejecutando la misma Blueprint contra MySQL**, en bases desechables ya eliminadas:

| declarado en la migración | Laravel 6 | Laravel 11 |
|---|---|---|
| `float('total', 18, 2)` | `double(18,2)` | **`float`** |
| `float('cant', 10, 2)` | `double(10,2)` | **`float`** |

Y lo que eso le hace a un importe, guardando y releyendo:

```
guardado 12345678.91  ->  Laravel 6: 12345678.91     Laravel 11: 12345700
```

**179 columnas en 64 archivos de migración**, entre ellas `total`, `neto`, `iva`, `subtotal`,
`preciounit`, `precioxkilo`, `valorcosto`, `descuento`, `cant`, `kg`, `kgprod`. Un total de
factura de doce millones se habría guardado como 12.345.700.

**Las bases que ya existen no están afectadas** (`notaventadetalle.peso` sigue siendo `double`,
`otdet.kgprod` sigue siendo `double(18,2)`): el daño aparece **solo al correr las migraciones
sobre una base nueva**, que es justamente el procedimiento del checklist de migración del Módulo
Producción.

**Corregido:** las 179 columnas pasan de `float($col,$t,$p)` a `double($col,$t,$p)`.

### Y las migraciones con `->change()`

Laravel 11 implementa `change()` sin doctrine/dbal y **exige repetir todos los atributos**: lo que
no se vuelva a declarar se pierde. Medido sobre columnas idénticas a las reales:

| columna | Laravel 6 (con dbal) | Laravel 11, antes de corregir |
|---|---|---|
| `notaventadetalle.peso` | `double`, **null sí**, comment `'Peso Producto'` | `float`, **NOT NULL**, sin comentario |
| `cotizaciondetalle.peso` | igual | igual (misma pérdida) |
| `areaproduccionsucetapaprod.orden` | `double`, **default 0**, con comentario | `float`, **sin default**, sin comentario |

Las dos de `peso` son las graves: con MySQL en modo estricto, guardar un detalle sin peso
reventaría, y sin modo estricto escribiría 0 en silencio — y el peso es lo que alimenta
`totalkilos`.

**Y aquí apareció una trampa propia:** la corrección evidente, `double(...)->change()`, **rompe la
migración en Laravel 6**, porque doctrine/dbal no conoce ese tipo (`unknownColumnType("double")`).
Habría roto esas migraciones en la rama de producción. La solución es `DB::statement` con
`ALTER TABLE`, que se comporta igual en las dos versiones — **el mismo patrón que ya usaba**
`2026_10_28_100000_dtetrans_chofer_patente_nullable.php`.

Verificado ejecutando el `up()` de las tres migraciones corregidas con los dos vendor, el de
Laravel 11 y el de la rama de producción, sobre columnas idénticas a las reales: **resultado
idéntico** (`double`, null sí, comentario puesto; `orden` con su default 0), y `1234.5678901` se
relee igual.

### La única diferencia que queda, y por qué es inofensiva

En una instalación nueva, Laravel 11 declara `double` donde Laravel 6 declaraba `double(18,2)`.
Comparadas las 32 columnas de una migración real, coinciden en todo menos en eso. Medido:

```
double(18,2)        double
12345678.91         12345678.91      <- el dinero, igual
999999999999.99     999999999999.99  <- igual
1234.567            1234.567         <- double(18,2) lo redondeaba a 1234.57
```

Mismo tamaño (8 bytes), más rango, **ninguna pérdida**: lo único que desaparece es el redondeo
automático de MySQL a N decimales. No se usó `decimal`, que sería lo canónico para dinero, porque
cambiaría el tipo respecto a las bases que ya existen.

---

## Fase 6 — Laravel 11.57.2 → 12.78.0 (por seguridad)

### Por qué hubo una Fase 6

El plan terminaba en Laravel 11, pero al medir la seguridad apareció que **la rama 11 ya no recibe
los parches**. Quedaban tres avisos de severidad alta cuyo arreglo solo existe desde Laravel 12.74:

```
CVE-2026-48019    CRLF injection in default email rule      afecta >=11.0.0,<12.0.0
CVE-2026-142610   Numeric validation: agotamiento de CPU    afecta <12.74.0
CVE-2026-142612   Denegación de servicio por JSON           afecta <12.74.0
```

Como el motivo declarado del upgrade era la seguridad, parar en 11 habría dejado el objetivo a
medias. Decidido seguir a Laravel 12.

**Resultado: de 42 avisos a 1.** El único que queda es de severidad **baja**, en `predis/predis`,
un paquete que este proyecto ni siquiera usa (los drivers son `file`, `log` y `sync`).

### El salto de dompdf 2 a 3

Laravel 12 obliga a subir `barryvdh/laravel-dompdf` a `^3.0`, que trae **dompdf 3.1.6**. Como de
ahí salen todos los PDF del sistema (107 llamadas a `PDF::loadView`), se tomó una **línea base con
dompdf 2 antes de instalar** y se comparó después:

| | dompdf 2.0.8 | dompdf 3.1.6 |
|---|---|---|
| tamaño del archivo | 4.849 bytes | 4.722 bytes |
| **texto visible** (streams descomprimidos) | 1.426 caracteres | **1.426, idénticos** |
| maquetación | — | **igual**: mismos anchos de columna, bordes y alineaciones |

La diferencia de bytes es solo compresión. Comprobado además abriendo los dos PDF: **se ven
iguales**. El aviso que se había anotado sobre el reparto de anchos de dompdf 3 no se materializó
con los estilos que usa este proyecto.

### Qué se verificó

| | |
|---|---|
| `GET /` y `/seguridad/login` | 302 y **200**, con su título |
| Vistas Blade | **818 compiladas** |
| Rutas | 1.482, **1.467 con el namespace** |
| Importaciones | 480; **las mismas 12 preexistentes** |
| **Búsqueda por números** (el arreglo de la Fase 4, ahora contra **yajra 12.7.3**) | **14 filas, sigue bien** |
| DataTables en todas sus formas, `->eloquent()` incluido | funcionan |
| PDF, FPDI, correos, seeders, fechas, traducciones, Carbon 3 | funcionan |
| **Avisos de seguridad** | **1 (bajo)**, frente a los 59 del inicio |

### El fallo que destapó la prueba del usuario: los PDF salían sin estilos

Lo encontró el usuario imprimiendo una nota de venta real, **no lo detectó ninguna de las
verificaciones automáticas**. El PDF salía con todo el texto pero sin hoja de estilos, sin logo,
sin colores y sin bordes: 4,1 KB frente a los 48,6 KB del mismo documento en producción.

**Causa:** el valor por defecto de una opción de dompdf cambió.

| | laravel-dompdf | `enable_remote` |
|---|---|---|
| Producción hoy | 0.8.7 | **`true`** |
| dompdf 3 | 3.1.2 | **`false`** |

El proyecto **no tenía `config/dompdf.php` publicado**, así que heredaba el valor del paquete. Las
vistas de los reportes cargan el CSS y el logo con `asset()`, o sea **por URL**:

```blade
<link rel="stylesheet" href="{{asset("assets/css/factura.css")}}">
<img src="{{asset("assets/$theme/dist/img/LOGO-PLASTISERVI.png")}}">
```

Con `enable_remote` en `false`, dompdf descarta esas descargas **sin avisar ni dejar nada en el
log**. Alcance: **71 de las 77 vistas que se imprimen** usan `asset()`, es decir casi todos los
reportes del sistema.

**Corregido** publicando `config/dompdf.php` con `'enable_remote' => true`, que es exactamente lo
que hay hoy en producción. Medido, cambiando el valor en el archivo:

| `enable_remote` | tamaño | logo |
|---|---|---|
| `false` | 1.717 bytes | **no** |
| `true` | 11.446 bytes | **sí** |

Y comprobado visualmente con una regla real de `factura.css` (`#factura_detalle thead th`, fondo
azul): el encabezado **vuelve a salir azul con texto blanco**, y el logo aparece.

**Por qué no lo detecté:** probé la generación de PDF con el CSS escrito dentro del propio HTML,
en una etiqueta `<style>`. Eso funciona con o sin `enable_remote`. Las vistas reales lo cargan por
URL, que es justo el camino que dompdf 3 cerró. Es el mismo error de método que en la Fase 3a
(probar `\PDF::loadHTML` en vez del `use` que importan los controladores): **la prueba no recorría
el camino del código real**.

**Nota de seguridad:** `enable_remote => true` permite a dompdf descargar de cualquier URL que
aparezca en el HTML. Es lo mismo que hay hoy en producción, así que no empeora nada, pero dompdf 3
añadió `allowed_remote_hosts` para limitar a qué hosts puede ir. Queda como mejora posible; no se
aplicó para no romper los PDF si cambian los dominios.

### Otro fallo que destapó la prueba: ternario anidado, error fatal en PHP 8

Lo encontró el usuario entrando a `dteguiadesp/{id}/{fecha}/crear`. La vista
`resources/views/dteguiadesp/form.blade.php` tenía, en 5 sitios:

```php
{{isset($dteguiadesp) ? $detalle->itemkg : $aux_kilos > 0 ? $aux_kilos : ''}}
```

PHP 7.4 lo aceptaba con un aviso de obsolescencia; **PHP 8 lo convirtió en error fatal**:
*Unparenthesized `a ? b : c ? d : e` is not supported*. La pantalla de crear guía de despacho
no abría.

**Cuál de las dos agrupaciones usar no era obvio**, porque cambian el resultado. PHP 7.4 agrupaba
**por la izquierda**, así que lo que hace producción hoy es `(a ? b : c) ? d : e`, no lo que
parece la intención del programador. Medido con los dos agrupamientos:

| `itemkg` al editar | producción hoy | izquierda | derecha |
|---|---|---|---|
| 25,5 | 25,5 | **25,5** | 25,5 |
| 0 | `''` (vacío) | **`''`** | `0` |
| 0,001 | 0,001 | **0,001** | 0,001 |

Se agrupó **por la izquierda**, que reproduce producción en todos los casos. Además tiene sentido
funcional: ese campo es `required`, y dejarlo vacío cuando los kilos son 0 es lo que obliga al
despachador a escribirlos en los productos con `stakgguiadesp = 1`; un `0` podría colarse tal cual.

(La línea 355 de esa vista hace `$aux_kilos = $detalle->itemkg` al editar, por eso ambas
agrupaciones coinciden salvo en el caso del 0.)

### La verificación que faltaba: `php -l` sobre las vistas COMPILADAS

`artisan view:cache` solo traduce Blade a PHP; **no comprueba que el PHP resultante sea válido**.
Por eso las "768 vistas compilan" de las fases anteriores no detectaron esto.

La comprobación correcta es compilar y después pasar `php -l` a cada archivo de
`storage/framework/views/`. Hecho sobre las **818 vistas**: solo fallaban dos.

| Vista | Problema | ¿Del upgrade? |
|---|---|---|
| `dteguiadesp/form.blade.php` | ternario anidado | **Sí**, corregido |
| `cotizacionAprobarCliente/listado.blade.php` | `number_format(...)))` con un paréntesis de más | **No**: está igual en producción y falla también en PHP 7.4 |

La segunda es **código muerto** — ningún controlador ni vista la referencia—, por eso el error
nunca llega a dispararse. Se deja como está, documentada.
