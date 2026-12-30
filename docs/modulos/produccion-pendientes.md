# Módulo Producción: pendientes e ideas aplazadas

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

### Pendientes / por definir:
- Enlace entre última etapa de producción y entrada a bodegas (bodega de producción → pesaje → producto terminado)
- Productos de planta Los Pinos (tuberías PVC) no tienen acuerdo técnico
- Validación de materia prima descartada por ahora (requiere módulo propio)

#### Idea APLAZADA (02/12/2026) — etapas que no necesitan aprobación

**El usuario decidió NO hacerlo por ahora.** Queda anotado por si lo pide más adelante; el análisis está hecho, no hay que repetirlo.

La idea: puede no haber quien apruebe el registro de producción (falta de personal, o se decide que ese paso sobra). Entonces el operario registra y el sistema **crea el lote definitivo de inmediato y le muestra la etiqueta** para imprimirla, sin pasar por `aprobregprodlote`.

- **Dónde iría el estatus:** tabla **`areaproduccionsucetapaprod`**, una columna más junto a `requiere_kg`, `requiere_cc` y `usa_matprima` (p. ej. `aprueba_auto tinyint(1) NOT NULL DEFAULT 0`). Se marcaría en el modal **"Orden Etapas Produccion"** que abre el botón `bntorden{id}`, donde ya están las columnas *Req Kg / Req CC / Usa MP*.
- **Los tres archivos de ese modal:** `public/assets/pages/scripts/areaproduccionsucetapaprod/buscar.js` (columnas ~65-66, checkboxes ~102-106, envío ~206-207), `AreaProduccionSucEtapaProdController` (el `SELECT` ~60-61 y `guardarordenetapaprod()` ~165-166) y una migración. Se copia el patrón de `requiere_cc` tal cual.
- **No reimplementar la aprobación:** `OpDetRegProdTempAprobSupController@aprob()` crea el `opdetregprod`, copia las reservas a `opdetregprod_origen`, **suma `cantrec`/`kgrec` a la etapa siguiente** y mueve el inventario si la etapa tiene bodegas. El auto-aprobado debe **llamar a ese método**, igual que hacen `regprodlote` y `aprobregprodlote`.
- **El reporte de reimpresión de etiquetas NO existe.** Revisadas las 45 rutas de reportes del menú. Lo más parecido es **`reportcclote` ("Consulta Lote", menú 222)**, que entra **solo por el número de lote**, uno a uno, sin filtros por NV/OT/OP/RUT, y es de Control de Calidad. **La etiqueta sí existe y es reutilizable:** `opdetregprodtempaprobsup/etiqueta-etapa/{opdetregprod_id}`, permiso `ver-etiqueta-registro-produccion`, que hoy consultan 10 pantallas vía `generales/modaletiquetaetapa`.
- **Lo medido en la base local:** de las 9 etapas configuradas, **ninguna tiene más de una bodega**; Extrusión (`apsucetapaprod` 8) y Sellado (10) tienen `requiere_cc = 1`; Rebobinado (16) y Corte (15) **no tienen bodega**, así que no generan movimiento de inventario.
- **Lo que habría que decidir antes:** qué pasa si la etapa tiene además `requiere_cc` (auto-aprobar se salta el control); qué bodega se usa si algún día una etapa tiene varias (hoy `aprob()` pregunta al supervisor); y sobre todo que **no existe forma de anular un `opdetregprod` aprobado** (ver [[pendiente-anular-opdetregprod]]), así que un registro equivocado crearía el lote y movería inventario **sin vuelta atrás**.

---

## Rutas que entran por id y no acotan la sucursal (30/12/2026)

**Cerrado.** El commit `8d6a11fc` cerró las seis de proceso intermedio y el PDF
de la muestra CC; el siguiente cerró los dos frentes que quedaban:

- `ReportCcLoteController`: `index`, `consultar` y `exportPdf`.
- `CcRegistMuestraController`: los diez métodos por id, más `guardar()`, los dos
  índices y los dos listados.
- `CcRegistMuestraSupervisarController@actuar` y `CcDesbloqueoController@desbloquear`,
  que aprueban, rechazan y desbloquean por id.

### Las dos trampas que costaron dos rondas de revisión

**1. `can('x')` no interrumpe el método cuando la petición no es ajax.** Hace
`redirect()->...->send()` y la ejecución sigue. Medido: devuelve un
`RedirectResponse`, escribe 310 bytes y la línea siguiente corre igual.
`ReportCcLoteController@exportPdf` **entregaba el PDF completo a un rol sin
permiso**, con el redirect por delante.

**2. Y `request()->ajax()` lo decide el cliente**, porque lee el header
`X-Requested-With`. Así que "este método llega por `$.post`, ahí `can()` aborta"
**no es una garantía**: un POST hecho a mano sin ese header vuelve al caso 1.
Esto hacía que la guarda de sucursal fuese la única barrera en los métodos que
aprueban, anulan y desbloquean.

**Conclusión para lo que venga:** usar siempre `can('x', false) !== true` con
salida propia, en el formato que la pantalla entiende (vista, redirect, json o
`datatables([])->with(['error'=>...])`). No mirar si la ruta "es ajax".

### Lo que sigue abierto

`CcParamApsucetapaprodController` ya está cerrado. Lo que queda son los **maestros
de la misma pantalla** (`areaproduccionsucetapaprod/editar`), todos con permiso
pero sin sucursal:

- **`EtapaProdCampoController` — el gemelo literal.** Mismo modal, mismos cuatro
  métodos por `apsucetapaprod_id` (`listar`, `guardar`, `actualizar`, `eliminar`),
  cuatro `can()` y cero menciones de sucursal. Son los campos adicionales por
  etapa, que alimentan el registro de producción. **Se cierra copiando
  `motivoEtapa()` tal cual** desde `CcParamApsucetapaprodController`.
- **`AreaProduccionSucEtapaProdController`**, seis métodos: `editar`/`actualizar`
  (este hace `etapaprods()->sync()`, o sea añade y borra etapas de la sucursal que
  sea), `guardarordenetapaprod()`, y `listarBodegas`/`guardarBodega`/`eliminarBodega`.
  `guardarBodega` **no valida que la `invbodega_id` sea de la sucursal de la etapa**:
  el select la filtra, el POST acepta cualquiera — "un filtro no es un permiso" en
  su forma literal, y esa tabla decide a qué bodega entra la producción.
  `sucetapaprodpage()` no tiene **ni `can()` ni sucursal**, y su condición por
  defecto es `" true "`.
- Por confirmar (barrido rápido, no leídos entero): `PersonaEtapaProdController`
  (`editar`, `actualizar` — y es el maestro del control de acceso por etapa),
  `AreaProduccionSucFaseController`, `AreaProduccionOrdenController`.

**Prioridad baja**, la misma que tenía `ccparam`: es configuración maestra y hoy
esos permisos los tiene solo el rol Administrador.

### Dos cosas que conviene saber antes de tocarlos

- **El grupo `['middleware' => ['auth']]` de `routes/web.php` está comentado**
  (línea 111), así que muchas rutas quedan sin él. Hoy no se cuela nadie porque
  `can()` va primero y sin sesión no hay rol, pero eso depende del orden de las
  líneas: si la guarda de sucursal quedara antes, `sucursalesDelUsuario()` haría
  `Usuario::findOrFail(null)`. `CcParamApsucetapaprodController` ya exige la
  sesión en su constructor; los demás de esta lista, no.
- **El borrado lógico del área deja los parámetros sin salida:** si se borra el
  `areaproduccionsuc`, sus parámetros de CC quedan ilegibles e inborrables para
  todos, administrador incluido ("No se encontro la etapa indicada"). Hoy no hay
  ninguna en ese estado.

**Por qué nada de esto se notaba:** todos los lotes y muestras de la base son de
la sucursal 1, y los usuarios con esos permisos la tienen asignada. Se abre el
día que haya producción en Los Pinos o Puerto Montt.
