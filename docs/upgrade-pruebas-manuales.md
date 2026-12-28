# Pruebas manuales del upgrade de Laravel

Lista de pantallas a probar antes de dar por bueno el upgrade (Laravel 6.20 → 12.78, PHP 8.3).
**Ordenada por riesgo**, no por módulo: lo de arriba es lo que más gente usa y lo que más se tocó.

Las verificaciones automáticas ya hechas están en `upgrade-laravel.md`. Esta lista cubre lo que
esas pruebas **no** pueden ver: datos reales, usuarios con permisos distintos y el navegador.

## Cómo levantarlo

```
cd C:\laragon\www\plastiservi_upgrade
C:\laragon\bin\php\php-8.3.30-nts-Win32-vs16-x64\php.exe artisan serve --port=8099
```

Luego entrar a `http://127.0.0.1:8099`. **Ojo:** no sirve `http://plastiservi_upgrade.test`,
porque Laragon sirve todos los `.test` con un solo PHP y este proyecto ya necesita PHP 8.3.

Base de datos: `plxupgrade_laravel` (copia; la rama de trabajo no se toca).

---

## Bloque 1 — Lo más crítico: la búsqueda de las grillas

**Por qué:** yajra 10 dejó de buscar números en la caja de búsqueda de las grillas. Afectaba a
unas 150 pantallas. Está corregido, pero hay que confirmarlo con datos reales.

**Lo importante: escribir un NÚMERO en la caja de búsqueda de arriba a la derecha, no en los
filtros de cada columna.** Esos nunca estuvieron afectados.

| # | Pantalla | Qué hacer | Falla si… |
|---|---|---|---|
| 1.1 | Cotizaciones (`cotizacion`) | Buscar un **N° de cotización** en la caja de búsqueda | La tabla queda vacía |
| 1.2 | Notas de venta (`notaventa`) | Buscar un **N° de NV** | La tabla queda vacía |
| 1.3 | Productos (`producto`) | Buscar un **código numérico** y luego un texto | Encuentra el texto pero no el número |
| 1.4 | Órdenes de trabajo (`ot`, `otnv`) | Buscar un **N° de OT** | La tabla queda vacía |
| 1.5 | Solicitudes de despacho (`despachosol`) | Buscar un **N° de solicitud** | La tabla queda vacía |
| 1.6 | Dos o tres pantallas más que usted use a diario | Buscar por número | La tabla queda vacía |

Si 1.1 y 1.2 funcionan, el arreglo está bien y el resto es confirmación.

---

## Bloque 2 — Impresión (PDF)

**Por qué:** dompdf cambió **dos veces** (0.8.6 → 2.0.8 → 3.1.6) y la fachada que importan los
59 controladores de impresión cambió de sitio.

> **Aquí ya apareció un fallo real, encontrado probando, no por las verificaciones
> automáticas:** dompdf 3 traía desactivada la descarga de recursos por URL, y como las vistas
> cargan el CSS y el logo con `asset()`, **todos los reportes salían sin estilos ni logo**.
> Está corregido (`config/dompdf.php`, `enable_remote => true`), pero por eso este bloque
> merece atención de verdad: afectaba a 71 de las 77 vistas que se imprimen.

**Qué mirar en cada PDF:** que se abra, que el logo salga, que las columnas no se salgan de la
hoja, que los totales estén alineados a la derecha y que no haya páginas en blanco de más.

| # | Pantalla | Qué imprimir | Prioridad |
|---|---|---|---|
| 2.1 | Nota de venta | El PDF de una NV con **varios ítems** | Alta |
| 2.2 | Cotización | El PDF de una cotización con varios ítems | Alta |
| 2.3 | Solicitud de despacho (`despachosol`) | Es la que más PDF distintos genera (12) | Alta |
| 2.4 | Orden de despacho (`despachoord`) | El PDF de una orden | Alta |
| 2.5 | Guía de despacho / factura (DTE) | **Un documento real con su timbre** | Alta — usa FPDI, otro camino distinto |
| 2.6 | Reporte de stock (`reportinvstock`, `reportinvstockvend`) | Un reporte largo, de **varias páginas** | Media |
| 2.7 | Etiquetas de producción y de paquete | Una etiqueta de cada tipo | Media — tamaños de papel no estándar |
| 2.8 | PDF de la OP | El informe de una orden de producción | Media |

---

## Bloque 3 — Correos

**Por qué:** al pasar a Laravel 9, Swift Mailer fue sustituido por Symfony Mailer y el listener
que valida destinatarios **cancelaba todos los correos**. Está corregido, pero conviene ver salir
uno de verdad.

| # | Pantalla | Qué hacer | Falla si… |
|---|---|---|---|
| 3.1 | La que usted use para mandar una guía o factura al cliente | Enviar **a su propia dirección** | No llega, o el log muestra que se canceló |
| 3.2 | Aprobar registro de producción (`opdetregprodtempaprobsup`) | Aprobar algo que dispare aviso | No llega el aviso |
| 3.3 | Cliente bloqueado | La notificación de bloqueo | No llega |

Si 3.1 llega, lo esencial está bien.

---

## Bloque 4 — Fechas

**Por qué:** dos cambios distintos. Uno, las fechas que viajan en JSON a las grillas (se aplicó un
trait a 245 modelos para que sigan en `Y-m-d H:i:s` y no en formato ISO). Dos, Carbon pasó de la
versión 2 a la 3.

| # | Pantalla | Qué mirar | Falla si… |
|---|---|---|---|
| 4.1 | Cualquier grilla con columna de fecha | Que la fecha se vea como siempre | Sale como `2026-12-24T14:31:33.000000Z` |
| 4.2 | **Desbloqueo CC** (`ccdesbloqueo`) | Filtrar por **rango de fechas** (desde / hasta) | No filtra, o deja fuera el último día |
| 4.3 | Cualquier filtro por fechas que use a diario | Que el rango incluya los extremos | Faltan registros del primer o último día |

El 4.2 es el único sitio del sistema donde Carbon construye fechas desde texto `d/m/Y`.

---

## Bloque 5 — Stock, reservas y despacho

**Por qué:** cuatro modelos cambiaron cómo declaran sus campos de fecha, y dos de ellos
(`StockReserva` y `ProdReasignacion`) están en la zona de inventario, que según el `CLAUDE.md` de
este proyecto es la más delicada. Las comprobaciones automáticas dicen que es equivalente, pero
aquí un error se traduce en stock mal contado.

| # | Pantalla | Qué mirar | Falla si… |
|---|---|---|---|
| 5.1 | Reporte de stock (`reportinvstock`) | Que las cantidades **cuadren con lo que ve hoy en producción** | Los números no coinciden |
| 5.2 | Solicitud de despacho | Que el **disponible** descuente lo reservado | Ofrece material ya comprometido |
| 5.3 | Picking | Tomar y liberar material | El stock no vuelve donde debe |
| 5.4 | Reasignación de producción | Que una reasignación anulada no cuente | Cuenta material anulado |

**Sugerencia:** abrir la misma pantalla en producción y en el upgrade, y comparar los totales.
Es la forma más rápida de detectar una diferencia.

---

## Bloque 6 — Entrada y permisos

| # | Qué | Falla si… |
|---|---|---|
| 6.1 | Entrar con **un usuario que no sea administrador** | Ve menús que no le tocan, o no ve los suyos |
| 6.2 | Que el menú marque la opción activa | Ninguna opción queda resaltada |
| 6.3 | Subir y borrar un adjunto en una NV | No sube, o no borra |
| 6.4 | Que la interfaz se vea bien en el móvil | Se descuadra |

---

## Si sale «'uri' option is required in nonWSDL mode» al guardar una guía o factura

**No es del upgrade: es la config cacheada.** Si existe `bootstrap/cache/config.php`, todas las
`env()` que están fuera de `config/` devuelven null, incluida `APP_URLSII`, y entonces el
`SoapClient` recibe null como dirección y falla con ese mensaje. Pasó durante estas pruebas: el
archivo apareció el 24/12 y dejó sin URL al servicio de BES.

Se arregla borrándolo:

```
del C:\laragon\www\plastiservi_upgrade\bootstrap\cache\config.php
```

**Nunca ejecutar `php artisan config:cache` ni `php artisan optimize`** en este proyecto, ni en
local ni en el servidor. Es la misma trampa que ya está en la memoria del proyecto. Comprobado que
`bootstrap/cache` está bien ignorado por git, así que ese archivo no puede viajar a producción en
un commit.

Para comprobar que quedó bien, el servicio debe responder:

```
php artisan tinker --execute="var_dump(env('APP_URLSII'));"
```

## Otra cosa vista al probar: la extensión soap

`SoapClient` necesita la extensión `soap`, que Laragon trae desactivada **en todas sus versiones de
PHP**, también en la 7.4. Por eso las guías y facturas nunca han funcionado en local, con upgrade o
sin él. Ya está habilitada en el PHP 8.3 (`extension=soap` en su `php.ini`); hay que reiniciar
Laragon tras tocarlo.

## Si algo falla

Anotar **la pantalla, qué hizo y qué salió**, y mirar `storage/logs/laravel.log` del worktree.
Con eso se puede localizar en qué fase se introdujo, porque cada una está en un commit aparte:

| Fase | Commit | Qué tocó |
|---|---|---|
| 1 | `1db87519` | Laravel 7 — fechas en JSON de 245 modelos |
| 2 | `42cfaba7` | Laravel 8 — seeders, factories, rutas |
| 3a | `f928fa81` | PHP 8.3 y dompdf 2 — los 59 controladores de PDF |
| 3b | `86364450` | Laravel 9 — correos y cabeceras de proxy |
| 4 | `f431509e` | Laravel 10 — **la búsqueda por números** y 4 modelos |
| 5 | `3f792cb7` | Laravel 11 — **las migraciones** y Carbon 3 |
| 6 | `7127cceb` | Laravel 12 — dompdf 3 |

## Antes de desplegar, aparte de estas pruebas

- El PHP del cPanel necesita **`ext-gd`, `ext-zlib`, `ext-dom`, `ext-iconv`** (los PDF) y
  **`ext-soap`** (el envío de DTE al SII).
- El alias de SSH debe apuntar a **ea-php83**, ya no a ea-php72.
- **`lang/` es una carpeta nueva en la raíz**: incluirla si el despliegue copia carpetas una a una.
- **Nunca `config:cache` ni `optimize`** (sigue valiendo: deja `APP_URLSII` en null y BES falla).
- `route:cache` **no se puede usar**, por un problema que ya existía antes del upgrade (hay
  funciones declaradas fuera de la clase en varios controladores).
- Fijar **`BCRYPT_ROUNDS=10`** explícito en el `.env`: Laravel 12 reescribe la contraseña del
  usuario en cada login si el valor no coincide con el de los hashes guardados.
- **Las migraciones sobre una base nueva** ya están corregidas, pero conviene repetir el ensayo
  sobre una copia de producción, como el del 30/11/2026, antes de darlo por bueno.
