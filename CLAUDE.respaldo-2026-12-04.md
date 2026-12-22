# CLAUDE.md — Plastiservi ERP

Instrucciones y contexto para Claude Code al trabajar en este proyecto.

---

## Idioma

Responder siempre en **español**, sin excepción. Los identificadores de código, nombres de archivos y términos técnicos se mantienen en su idioma original.

---

## Stack Tecnológico

- **Backend:** Laravel 6.2, PHP
- **Frontend:** Bootstrap 3, jQuery, JavaScript vanilla
- **Base de datos:** MySQL (localhost:3306, usuario `root`, sin contraseña)
- **BD activa:** `plxrevisarcierregd` (ver `.env` para confirmar)

> **IMPORTANTE:** No usar sintaxis ni features de versiones más nuevas de Laravel (ej. no usar `->whereRelation()`, no usar arrow functions en Eloquent si no está soportado en L6, etc.).

---

## ⚠️ PENDIENTE CRÍTICO: Merge rama producción ↔ rama Módulo Producción

**Al combinar la rama de producción con la rama de desarrollo del Módulo Producción** (`master_..._Modulo_produccion_...`), hay pasos obligatorios documentados en la memoria [[pendiente-merge-at-peso]]:
- Ejecutar `php artisan notaventa:recalcular-totalkilos` DESPUÉS del merge
- Los eventos `saving` de at_peso en los modelos AcuerdoTecnico/AcuerdoTecnicoTemp conviven con el código inline de la rama dev (limpieza opcional post-merge)
- Procedimiento especial de despliegue en la nube (verificar si at_peso existe, posible fake de migración)

**Si el usuario menciona merge, combinar ramas, o subir el módulo de producción → revisar esa memoria ANTES de actuar.** (Borrar esta sección cuando el merge esté completado.)

---

## Flujo Principal del Negocio

```
Cotización → Nota de Venta (NV) → Solicitud de Despacho → Orden de Despacho
          → Guía de Despacho → Facturación (DTE/SII)
```

También incluye: control de inventario, picking, cobranza, acuerdos técnicos.

---

## Módulo de Producción (en desarrollo, NO en producción)

### Flujo:
```
NV → OTNV (OT desde NV) → Aprobar OT → Enviar ítem OT a Programación
   → Programación → Orden de Producción (OP) → Registro de Producción por Etapa → Bodega
```

### Submódulos implementados:
| Ruta | Descripción |
|------|-------------|
| `etapaprod` | Etapas de Producción (configuración maestra) |
| `areaproduccionsucetapaprod` | Etapas por área de producción |
| `acuerdotecnicoetapaprod` | Etapas por producto (acuerdo técnico) |
| `personaetapaprod` | Etapas por persona (control de acceso) |
| `operario` | Operarios de máquinas |
| `maquinagrupo` | Grupos de máquinas |
| `maquina` | Máquinas (con etapa de producción asignada) |
| `atributo` | Atributos dinámicos de máquinas |
| `ot` | Orden de Trabajo (sin NV, para stock) |
| `otnv` | Orden de Trabajo desde Nota de Venta |
| `otaprobar` | Aprobación/rechazo de OT |
| `otitemenvprogprod` | Enviar ítem OT a Programación (**tiene BUG**) |
| `otitemprogramacion` | Programación de ítems OT |
| `opdetregprodtemp` | Registro de Producción por Etapa (ruta: `opdetregprodtemp/index01`) |
| `etapaexterna` | Planilla y etiquetas de paquete del proceso externo (ver abajo) |
| `regprodlote` | Registro de Producción entrando por el N° de lote (ver abajo) |
| `aprobregprodlote` | Aprobar/rechazar **todos** los pendientes, de todas sus etapas, con filtros (ver abajo) |

### Tabla clave: `otdet`
Campos relevantes: `cant`, `cantprod`, `kgprod`, `cantprog`, `kgprog`, `requiere_fabricacion`, `sta_envprog`, `sta_fabricacion`

### Trazabilidad entre etapas de producción (implementada 2026-06-11):
- **Tablas:** `opdetregprodtemp_origen` (reserva al registrar) y `opdetregprod_origen` (definitiva al aprobar). Patrón espejo de campoval.
- **Asignación automática FIFO** (`OpDetRegProdTempOrigen::asignarFifo`): al guardar/editar un registro temp, reserva los lotes aprobados de la etapa anterior (más antiguo primero). Nunca bloquea al operario si los lotes no cubren el total (histórico).
- Saldo lote = `kgprod` − consumos definitivos − reservas de temps vigentes (no eliminados, `aprobstatus != 2`).
- Al aprobar (status 2) la reserva se copia a `opdetregprod_origen`; eliminar temp libera la reserva (soft delete + filtro); rechazar (3) la mantiene.
- Primera etapa: sin origen (futuro: módulo MP). Visualización en `op/seguimiento` → "Trazabilidad Etapas" (Viene de / Alimenta a).
- **Pendiente futuro:** selección manual de lotes por el operario (UI); backfill histórico.

### Módulo Etapa Externa (`etapaexterna`) — implementado 2026-11-18:

Entre una etapa y la siguiente (hoy, extrusión/impresión → sellado) hay un proceso que se ejecuta **fuera del sistema**: el operario no tiene computador donde registrar. El supervisor imprime una planilla (formato DP REG.06) con la etiqueta del lote de origen incluida, y las etiquetas que se pegan a cada paquete.

- **Se ancla solo en el lote** (`opdetregprod_id`). No toca el registro de producción ni sus pantallas. Es **temporal por diseño**: el día que esto sea una etapa real, se quita el menú.
- **La etapa de proceso se deduce** de la OP del lote (la siguiente por `areaproduccionsucetapaprod.orden`). Máquinas y operarios se filtran por esa etapa + sucursales del usuario.
- **Tablas:** `etapaextplanilla` y `etapaextetiqueta` (una fila **por tirada**, con `cantidad` = copias; `kilos`/`unidades` son **por paquete**).
- **Amarre suave:** las etiquetas heredan máquina y operario de la planilla si existe, pero **no la exigen** (si se bloqueara, un día sin impresora frenaría la producción).
- **Trazabilidad hacia el registro de producción: derivada, sin campo destino.** Se obtiene de `opdetregprod_origen` (aprobados) y `opdetregprodtemp_origen` (en curso) — método `destinosLote()`. **No agregar un campo `destino_id`:** un lote alimenta a VARIOS registros (lote 38 → #39 con 10 kg y #41 con 90 kg; lote 2 → 3, 6, 14 y 42), y un campo único no lo representa. Además así funciona para los lotes anteriores al módulo y no hay que tocar el registro de producción.
- Solo acepta lotes con `aprobstatus = 2`. Permisos: `listar-etapa-externa`, `crear-etapa-externa` (`database/seeds/etapaexterna.sql`).

**Fase 2 — forma de embalar en OT y OTNV (implementada 2026-11-19):**
- **OT libre** (`ot/formnew.blade.php`): columna visible "Forma Embalar" entre Observación y Kg. Se guarda **solo en `otdet`**: el cliente de la OT libre es PLASTISERVI SA (producción para stock), así que no corresponde registrarlo como acuerdo en `cliente_producto`.
- **OTNV** (`otnv/form.blade.php`): columna "Emb" con el mismo modal que la observación (`nomcampo="campo_formaembalar"`). Se guarda en `otdet` **y** actualiza `cliente_producto`; se precarga desde ahí al crear/editar (`formasEmbalarCliente()`).
- En `cliente_producto` solo se **actualiza**, nunca se inserta: esa tabla (3.436 filas) la alimentan otros flujos y crear filas cambiaría lo que ven las pantallas que listan productos por cliente.
- Un valor vacío o null **no pisa** lo ya guardado.
- Ojo al tocar `ot/formnew.blade.php`: el `colspan` del pie ("Total Kg") tuvo que pasar de 3 a 4 por la columna nueva.

**Los selects de Maquina y Operario son buscables (2026-12-04):** la etapa puede tener hasta 12 maquinas (hay 55 en total) y 20 operarios, asi que los cuatro `<select>` de los dos modales —`pl_maquina_id`, `pl_operario_id`, `et_maquina_id`, `et_operario_id`— llevan **`selectpicker` + `data-live-search="true"`** (bootstrap-select **1.13.9**, ya cargado por el layout). Escribir `4` deja E04, E14, E24, I04, S04, S14 y S24.

- **Lo que cambia por codigo NO se ve sin `refresh`.** bootstrap-select pinta un boton propio con la lista ya construida: un `.html()` o un `.val()` sobre el `<select>` de abajo no lo tocan. Funcion nueva **`refrescarBuscador()`**, que llaman `cargarSelect()` —el unico sitio que rellena esos cuatro— y `precargarDesdePlanilla()`. Medido: `.val(4)` sin refresh deja el boton en *"Seleccione..."*; con refresh pasa a **E04**, y `$(sel).val()` sigue devolviendo `"4"`, asi que `guardarEtiqueta()` lee lo mismo de siempre.
- **Tambien se refresca en `shown.bs.modal`**: el ancho del boton se calcula al dibujarlo y con el modal oculto el elemento no tiene medidas. Verificado que ocupan los 568 px del modal de planilla y los 269 de cada columna del de etiquetas, no 0.
- `refrescarBuscador()` comprueba `hasClass('selectpicker')` y que el plugin exista, asi que **sirve igual para un select normal** y no se rompe si algun dia se le quita la clase a uno.
- **`et_planilla_id` tambien es buscable** (2026-12-04): la opcion lleva numero, maquina y responsable (`Planilla #24 — E04 / Carlos Marileo`), asi que se filtra por cualquiera de los tres. **No pasa por `cargarSelect()`** —lo rellena `abrirModalEtiqueta()` con un `.html()` propio—, asi que su `refrescarBuscador()` esta escrito aparte, en los tres puntos: tras pintar las opciones, tras preseleccionar la mas reciente y en `shown.bs.modal`.
- **Elegir una planilla sigue precargando su maquina y su responsable:** bootstrap-select dispara el `change` del `<select>` nativo, asi que el handler de siempre no se toco. Verificado: eligiendo la #24 el modal pasa a E04 / Carlos Marileo, con los valores 4 y 3.
- **Caso sin planillas comprobado:** `abrirModalEtiqueta()` no lanza excepcion, el grupo sigue oculto, sale el aviso naranja y los otros dos selects conservan su ancho.
- Probado con un banco que monta los `<select>` **reales de la vista** y las funciones **reales del js** con las 55 maquinas y 20 operarios de la base: filtra por `4`, por `E0` (9 resultados) y por `carlos` (los dos Carlos).
- **El plugin ya esta traducido en `theme/lte/layout.blade.php:139-156`** (`noneSelectedText`, `noneResultsText`, `countSelectedText`, `maxOptionsText`, `selectAllText`), asi que no hay nada que traducir. **Un banco de pruebas que carga el plugin sin el layout sale en ingles**: el fallo es del banco, no de la pantalla — ya paso una vez y se llego a afirmar lo contrario. Por lo mismo, el `title="Seleccione..."` de los cuatro selects es **redundante** con el `noneSelectedText` de ahi.
- El select de planilla (`et_planilla_id`) vive dentro de `#grupoplanilla`, que nace con `display:none`: **solo aparece si el lote ya tiene alguna planilla impresa**. Sin planillas se ve en su lugar el aviso naranja. Conviene saberlo antes de buscarlo en pantalla.

**El listado (`etapaexterna/listado`) abre la etiqueta del lote y la planilla (2026-12-04):** las columnas **Lote**, **Producido en** y **Planilla** pintaban numeros sueltos; el rastro estaba a la vista pero no se podia abrir nada.

- **La etiqueta del lote NO se reimplementa:** cada numero llama a `verEtiquetaEtapaConPermiso()` de `general.js` —permiso `ver-etiqueta-regprod`, modal `generales/modaletiquetaetapa`—, el mismo camino de las otras 10 pantallas. La vista solo **incluye** el modal y el hidden `#venmodant`, y **carga `general.js`, que esta pantalla no cargaba** (sin eso la funcion no existe: comprobado en vivo, `typeof` daba `undefined`).
- **"Producido en" trae VARIOS lotes** (`GROUP_CONCAT` del controlador: el lote 50 alimenta a 9 registros), asi que se corta por la coma y va un enlace por cada uno.
- **La planilla tiene modal propio, no `generales/modalpdf`:** la hoja es **letter landscape** y pide 1.020 px. Se carga con `?modal=1`, que evita que el documento dibuje su propio boton Imprimir —el del pie del modal lo sustituye— y el iframe se suelta al cerrar. Al lado del numero va ademas el boton de impresora que imprime directo, igual que el de la columna Accion (que ahora lleva `title="Imprimir etiquetas Proceso externo"`).
- **Al pintar HTML en una celda, el `render` tiene DOS trampas, no una** (las dos costaron una vuelta cada una):
  - **`type === 'filter'` debe devolver un STRING.** Devolviendo el numero, DataTables **1.10.19** deja el texto de busqueda de esa columna **vacio** y no encuentra nunca. Medido: buscar `50` daba **1 fila de 2**, y el `_aFilterData` de Lote y Planilla salia en blanco.
  - **Hay que atender tambien `type === 'type'`**, que es con lo que DataTables deduce si la columna es numerica. Sin eso ordena como texto y la planilla **10 sale antes que la 9**.
- Verificado en la pantalla real con las 5 tiradas de la base: `#50` abre su etiqueta (MEZCLADO), `#51` de los destinos abre la suya (EXTRUSION, la etapa siguiente), la planilla #10 se ve entera sin scroll horizontal, buscar `50` da 2 y `51` da 3, un texto imposible 0, y el orden de planilla es 1,7,8,9,10 / 10,9,8,7,1. Consola limpia.
- Ni `listado.blade.php` ni `listado.js` ni `generales/modaletiquetaetapa.blade.php` existen en la rama de produccion, y `general.js` solo se llama, no se toca.

**El modal de editar un campo de texto es COMPARTIDO (ojo al tocarlo):** `generales/editarcampotex.blade.php` lo incluyen **cinco** pantallas — `otnv/form` y, **en producción**, `guiadesp/form`, `dteguiadesp/form`, `dtefactura/listarguiadesp` y `despachoord/listardespachosol` —, y en las de guía y factura edita el **nombre del producto y la unidad de medida que van al XML del DTE**. Ese archivo existe en la rama de producción y es idéntico: **lo que se le haga llega allá con el merge.**

- Por eso el `<textarea>` (3 filas) es **opcional**: lo pide la vista con `@include(..., ['auxEditCampoMultilinea' => true])`. Sin esa variable se pinta el `<input>` de siempre, byte a byte. Verificarlo renderizando el modal sin la variable y comparando con la versión anterior.
- **El tope de cada campo se lee de `INFORMATION_SCHEMA`**, no escrito a mano (`otdet.obs` 100, `otdet.formaembalar` 200). Viaja en el atributo `maxlen` del enlace y `otnv/crear.js` lo aplica **al abrir**: el modal es uno solo para los dos campos, así que hay que ponerlo cada vez **y quitarlo** si el enlace no lo trae, o se queda el del campo anterior.
- **Lo que se guarda es una sola línea:** al aceptar, los saltos se convierten en espacio (junto al reemplazo de comillas dobles que ya existía). En 100 y 200 caracteres no caben párrafos y un `\n` en `otdet.obs` descuadra el PDF de la OT.
- El textarea conserva `id`, `name`, `class`, `tipoval`, `required` y placeholder, así que `verificarDato()` lo valida igual (`serializeArray()` y `getElementById().value` no distinguen input de textarea).

**Bugs preexistentes detectados aquí (no corregidos):** `OtController` y `OtNVController` declaran ambos la función global `consultaindex()` — cargar los dos en un mismo proceso PHP es fatal (no afecta a las peticiones normales). Y en `OtNVController@editar` el `compact('sucurArray')` emite un Notice porque esa variable se declara dentro del closure del join. Además `otnv/formedit.blade.php` (778 líneas) es código muerto: no lo incluye nadie.

### Módulo Registro por Lote (`regprodlote`) — implementado 2026-11-23:

Entrada rápida al registro de producción: el operario escribe el **número de lote** de la etiqueta del rollo y el sistema deduce el resto. Evita elegir etapa → buscar el ítem en un listado → entrar.

- **`RegProdLoteController` NO registra producción.** Resuelve el camino (etapa siguiente, ítem de OP, lote de origen), deja todo en sesión y entrega el control a `OpDetRegProdTempController`, que conserva todas sus validaciones: saldo, lotes de origen, margen de exceso por máquina, campos por etapa y edición concurrente. **No duplicar esa lógica aquí.**
- **Etapa destino:** la siguiente de la OP por `areaproduccionsucetapaprod.orden`. Mismo criterio que `etiquetaEtapa()` y Etapa Externa.
- **Control de acceso:** `EtapaProd::etapasProdxPersona()` (tabla `personaetapaprod`, filtra también por sucursal). Se rechaza con mensaje el lote inexistente, no aprobado, muestra física, de última etapa, agotado, o de una etapa sin acceso.
- **Lote fijado:** la sesión `regprodlote_lote_id` hace que `lotesOrigen()` muestre **solo ese lote**. La limpian `regprodlote/index` y `crearini()`.
- **Auto-envío a aprobación:** entrando por aquí, `guardar()` deja `aprobstatus = 1` y vuelve a `regprodlote` con el campo vacío. **El lote lo sigue creando el supervisor al aprobar**; esto solo adelanta el paso intermedio. Respeta la regla de orden de `enviaraprob()`: si quedó un anterior del mismo rollo sin enviar, guarda **sin** enviar y avisa.
- **Rechazos del propio operario** en la misma pantalla, con el motivo (`aprobobs`) a la vista. Filtrado por `usuario_id` + etapas + sucursales. El botón pasa por `regprodlote/corregir/{id}`, que valida propiedad y estado — **no enlazar directo a la edición**.
- Al guardar la corrección vuelve a `aprobstatus = 1` (marca de sesión `regprodlote_edit`, que guarda el **id concreto**). Sin eso el registro se queda en 3 y el supervisor no vuelve a verlo: su pantalla solo lista los que están en 1.
- **El flujo de siempre no cambia:** por `selecetapaprod → index01 → listaropdet` todo se comporta igual. La única condición es que exista el lote fijado en sesión.
- Botón "Registrar por lote": visible en `listaropdet` y **oculto en `opdetregprodtemp/index01` desde el 02/12/2026** a petición del usuario (el `<div>` quedó comentado en la vista, con el motivo al lado; quitar las dos líneas de comentario lo devuelve). La ruta `regprodlote` y su menú (id 241) **no se tocaron**: el atajo sigue funcionando. Menú id 241 bajo Producción, asignado al rol *Etapas de Producción* (51). **No crea permisos:** usa `crear-registro-produccion` y `editar-registro-produccion`.

**La PRIMERA etapa no se puede alcanzar por lote (resuelto 2026-12-03):** el buscador pide el lote de la etapa **anterior** y de ahí deduce la siguiente (`opdetSiguiente()`), así que la primera etapa de la OP —que no tiene anterior— no tenía ninguna puerta aquí. Caso real: la OP 13, recién programada, sin un solo registro. Ahora la pantalla lleva al pie el bloque **"Primera etapa: ordenes de produccion sin lote de origen"**, con un enlace por OP.

- **Se entra por el ítem de la OP (`regprodlote/iniciar/{opdet_id}`), no por el número de OP.** El método **revalida todo** igual que `corregir()`: que el ítem exista, que sea de verdad la primera etapa (`OpDetRegProdTempOrigen::opdetAnterior()` devuelve null), que el usuario tenga esa etapa y que quede saldo. **Un enlace no es un permiso.**
- **El filtro de acceso va por `apsucetapaprod_id`, no por `etapaprod_id`.** Esa fila ya incluye el área y la sucursal, que es exactamente lo que se asigna en `personaetapaprod`. **`buscar()` sigue filtrando por `etapaprod_id`**, que es más laxo; no se tocó, pero conviene saber que las dos puertas no usan el mismo criterio.
- **Al probar esto desde un script, UN PROCESO POR USUARIO.** Recorriendo varios con `auth()->loginUsingId()` en el mismo proceso, `opsPorIniciar()` devolvió **0 OP para `gcampos`** y 6 para `admin` **teniendo los dos el aps 6**. En procesos separados los dos dan las mismas 6. Es la misma trampa que el `Request` singleton de yajra: una conclusión sacada así puede ser del script y no del código.
- **Marca de sesión propia: `regprodlote_op_id`.** No se puede reutilizar `regprodlote_lote_id` porque ese valor es un id de lote real y lo usa el filtro de `lotesOrigen()`. Con la marca nueva **`lotesOrigen()` no se toca**, que era el punto delicado. Los otros tres sitios que preguntan "¿entró por la pantalla rápida?" suman una condición: `biblioteca.php` (menú activo), `guardar()` (auto-envío y vuelta) y los `forget()` de `index01`/`crearini`.
- **El bloque de `biblioteca.php` no existe en la rama de producción** (verificado con `git show`: 0 ocurrencias de `regprodlote`), así que ese cambio no llega allá.
- **La lista incluye las OP que ya tienen lote**, con el botón rotulado *Continuar* en vez de *Iniciar*: la primera etapa también se trabaja en tandas (las OP 4 y 6 tienen 2 lotes cada una en *Materias primas*). Criterio de saldo: `kgrec − kgprod − lo registrado sin aprobar`, y lo en curso se muestra aparte en naranja — si no se dijera, el operario lo registraría dos veces. Con "solo las vírgenes" saldrían 2 OP; con saldo pendiente salen 6.
- La NV va como **subconsulta con `GROUP_CONCAT`**, no como join (un ítem de OT puede atender varias NV). `producto.codigo` **no existe** en esta base —la columna es `codintprod` y suele venir vacía—, así que se pinta el `producto.id`, como el resto del módulo.
- Verificado contra la base real: la lista da **6 OP para `admin` y 0 para `extrusion`** (cuya única etapa tiene anterior); `iniciar()` rechaza los cuatro casos malos con su mensaje y solo el bueno fija la sesión; y **guardando de verdad** en una transacción con `ROLLBACK`, los tres caminos se comportan así —
  | Camino | aprobstatus | Vuelve a |
  |---|---|---|
  | marca nueva (`regprodlote_op_id`) | **1** enviado | `regprodlote` |
  | marca vieja (`regprodlote_lote_id`) | 1 enviado | `regprodlote` |
  | flujo normal (sin marca) | **NULL** | `opdetregprodtemp/index01` |
- Comprobado además que no se rompió nada: `buscar()` con 4 lotes reales da el mismo resultado de siempre (y suelta la marca nueva), y `getMenuActivo()` evaluado **1.421 veces** (203 menús × 7 URLs) sin ninguna marca enciende exactamente lo que encendía antes.

**La primera etapa se consulta con la caja estandar (2026-12-03):** el bloque de OP que se habia hecho el mismo dia era una tabla HTML fija, sin filtros y **consultada al abrir la pantalla**. Ahora es la caja de consulta de siempre, con los filtros de `opdetregprodtemp/listaropdet` **menos el de Lote** —que en la primera etapa no existe— y el DataTable **nace vacio**: lo llena el boton Consultar.

- **Es la PRIMERA pantalla del proyecto que pagina de verdad en MySQL.** La ruta `regprodlote/opspagina` usa **`datatables()->query($builder)`**, no `datatables($array)`. Medido en el navegador: con `length=2` el JSON trae **2 filas**, con `recordsTotal = 6`; el SQL lleva `limit 10 offset 0`. Las otras 184 pantallas siguen como estaban (ver "Las pantallas de consulta NO paginan"): esta se cambio porque nacia hoy, no se migro ninguna.
- **El DataTable arranca vacio con `deferLoading: 0`.** Verificado en el navegador: al cargar `regprodlote` hay **0 peticiones** a `opspagina` entre los 81 recursos.
- **En el builder NO se ordena.** yajra **añade** el orden de DataTables DETRAS del que traiga el builder, asi que un `ORDER BY` fijo en el servidor hace que pulsar una cabecera no cambie nada. El orden de siempre —prioridad y luego OP— se declara en el js (`order: [[2,"desc"],[1,"desc"]]`), y por eso **la prioridad es ahora una columna visible**: si no, no se entiende por que una OP esta arriba.
- **El saldo va como WHERE con subconsulta correlacionada, no como HAVING.** Con `HAVING`, MySQL tiene que resolver todas las filas antes de poder aplicar el `LIMIT`.
- **Una columna que es alias de una expresion del SELECT no se puede poner en el WHERE.** La busqueda global de yajra lo intenta y MySQL responde *Unknown column*. Las buscables llevan **`filterColumn`** en el controlador repitiendo la expresion (`notaventa_ids`, `producto_nombre` —que cubre codigo, nombre y razon social—, `etapa_nombre`, `op_id`, `ot_id`); las demas van **`searchable: false`** en el js. Comprobado en el navegador: `35502` da 2, `GREENVIC` da 1, un texto imposible da 0.
- **`opdet.fechahora` NO EXISTE** (comprobado con `DESCRIBE`): la columna es `created_at`. **`consultaopdet()` filtra por `opdet.fechahora`**, asi que poner las dos fechas en `listaropdet` revienta la consulta. No se toco —es codigo compartido—, pero conviene saberlo. Aqui se usa `created_at`.
- El filtro de **Maquina** es por `opdetmaquina` (la asignada en la programacion), igual que en `listaropdet`. El combo se llena con las maquinas de **todas** las etapas del usuario, no de una sola. Hoy ninguno de los 6 items tiene fila en `opdetmaquina`, asi que filtrar por maquina devuelve 0: es correcto.
- **El `#statusBloqueo` oculto de `listaropdet` no se copio**: alli es un apaño para que su js no mande `undefined`; aqui no hay candado de cliente bloqueado.
- Medido llamando al controlador real: `admin` y `gcampos` ven las **mismas 6 OP** (un proceso por usuario), `irojas` y `extrusion` **0** sin excepcion. Los filtros por NV (35502→2), OT (6→2), RUT, fecha (12/11/2026→3), OP (13→1), producto (4550→1) y una sucursal ajena (→0) dan lo esperado. Y verificado que no se rompio nada: `buscar()` con 4 lotes reales igual que siempre y `getMenuActivo()` evaluado **1.421 veces** sin ningun cambio.
- **El bloque solo se dibuja si el usuario tiene alguna etapa que sea inicio de su area** (`tieneEtapasIniciales()`, el complemento de `puedeEntrarPorLote()`). Decidido por configuracion, no por los datos del dia.

**Y a quien solo tiene etapas iniciales se le oculta el campo del lote** (petición del usuario, 2026-12-03): el caso real es `gcampos`, que solo tiene *Materias primas*. Nunca va a tener un lote que escribir, y dejarle el campo a la vista le hace buscar un número que no existe.

- **Lo decide la CONFIGURACIÓN, no los datos de hoy** (`puedeEntrarPorLote()`): se muestra si alguna de sus `areaproduccionsucetapaprod` tiene otra fila del **mismo `areaproduccionsuc_id`** con `orden` menor. Mirar si existen lotes reales haría aparecer y desaparecer el campo según el día.
- **Es solo cosmético: `buscar()` no se tocó.** Quien llame la ruta a mano sigue chocando con la validación de acceso a la etapa destino, que es la que manda.
- Con el campo oculto se oculta también la **ficha de confirmación** (es parte del buscador) y en su lugar va un texto: *"elija la orden de abajo"* si tiene OP, o *"no tiene ninguna orden pendiente"* si no. Sin ese texto la pantalla quedaría en blanco sin explicar por qué.
- **El js no se tocó y no se rompe:** `regprodlote/index.js` usa solo `$('#lote_id')`, y jQuery sobre un selector vacío no hace nada ni da error.
- Medido: **2 de 18** usuarios con etapas pierden el campo (`gcampos` e `irojas`); los otros 16 lo conservan. Verificado renderizando la vista real de los cuatro casos —

  | usuario | Buscador | Bloque de OP | Texto |
  |---|---|---|---|
  | `admin` | visible | 6 OP | — |
  | `gcampos` | **oculto** | 6 OP | *elija la orden de abajo* |
  | `irojas` | **oculto** | 0 | *no tiene órdenes pendientes* |
  | `extrusion` | visible | 0 | — |

**Quién puede corregir un registro rechazado (verificado 2026-11-30):** depende del camino, y no es lo mismo:

| Camino | Quién puede |
|---|---|
| Atajo `regprodlote/corregir/{id}` | **solo quien lo registró** (`usuario_id`), y lo revalida el propio método |
| Flujo de siempre: `opdetregprodtemp` → buscar el ítem → Editar | **cualquiera** con `editar-registro-produccion` y acceso a esa etapa |

El listado de `opdetregprodtemp` filtra por **etapa y sucursal**, no por usuario, y `editar()` no mira el `usuario_id`. **Así que si el operario no está, su rechazo no queda bloqueado**: otro lo corrige por el camino normal. Comprobado abriendo con un usuario el registro creado por otro.

La consecuencia que hay que tener presente: un supervisor con ese permiso puede **corregir lo que él mismo rechazó y luego aprobarlo**. Por eso el bloque "Rechazados pendientes de corrección" **no lleva botón de corregir** — no es un olvido: que cueste un par de clics más es la única fricción que hoy separa esas dos funciones.

**El buscador del lote no consulta por cada tecla (2026-11-27):** la ficha se consultaba mientras el operario escribía, con una pausa de 400 ms — que no evitaba las consultas, solo las espaciaba: tecleando a ritmo humano (medido con 500 ms por dígito) un número de 3 cifras daba **tres** consultas. Ahora sale al salir del campo (`change`) y con Enter.

- **Enter ya no envía a la primera:** muestra la ficha, y el **segundo** Enter continúa. Antes enviaba siempre y el operario nunca llegaba a ver la ficha, que existe justo para confirmar que es el rollo correcto — equivocarse de rollo es registrar producción contra otra orden. Es la misma tecla repetida: no hay que soltar el rollo.
- **La ficha se retira en cuanto el número deja de coincidir** con el consultado (`RPL_LOTE_VISTO`). Dejarla puesta sería peor que no mostrarla: se estaría viendo un rollo y el campo tendría otro.
- **Con error, el segundo Enter tampoco entra:** el mensaje ya está a la vista y continuar solo serviría para que el servidor repita el rechazo. Para forzarlo queda el botón *Continuar*.

**Permiso de las etiquetas de lote (corregido 2026-11-23):** `etiquetaEtapa()` y `etiquetaBodega()` en `OpDetRegProdTempAprobSupController` exigían el permiso del supervisor y el iframe del modal devolvía "No tienes permisos". Ahora piden **`ver-etiqueta-regprod`**, el mismo que valida `verEtiquetaEtapaConPermiso()` en `general.js`. Esas etiquetas las consultan 7 pantallas ajenas a la aprobación: no pedir dos permisos para mirar una etiqueta.

**OT libre sin NV al aprobar (corregido 2026-11-23):** al aprobar la **última etapa** de una OT libre moría con `Column 'notaventadetalle_id' cannot be null`. `invmovdet_opdetregprod.notaventadetalle_id` admite NULL (se diseñó para esto) pero `invmovdetnvdet.notaventadetalle_id` es **NOT NULL con FK**. Sin NV ya no se inserta en `invmovdetnvdet`; la trazabilidad del lote queda en `invmovdet_opdetregprod`. Con NV, igual que siempre.

### Pantalla Aprobar Reg Prod x Lote (`aprobregprodlote`) — implementada 2026-11-27:

`opdetregprodtempaprobsup` obliga a elegir una etapa antes de ver nada, así que el supervisor no sabe cuántos pendientes tiene hasta entrar etapa por etapa. Esta pantalla los muestra todos juntos y filtra por etapa (una o varias), operario, NV, OT, OP, producto, sucursal y fecha. **La pantalla de siempre no se tocó y sigue funcionando igual.**

- **No reimplementa la aprobación.** Aprobar y rechazar van a `opdetregprodtempaprobsup/aprob/{id}`, donde vive el control de orden dentro del rollo, la bodega destino, el movimiento de inventario y la trazabilidad; también se reutilizan `/{id}/bodegas` y la etiqueta. **No duplicar esa lógica aquí.**
- **Alcance:** solo sus etapas de `personaetapaprod` y sus sucursales. El combo se llena con ellas **y el `WHERE` las vuelve a exigir**: el filtro viaja en la petición y un filtro no es un permiso. Pedir una etapa ajena devuelve vacío; pedir una propia junto a una ajena devuelve solo la propia.
- 👍 aprueba (pide la bodega solo si la etapa tiene varias); 👎 abre un modal con el motivo **obligatorio**. Los botones se deshabilitan según `puede_aprobar`/`puede_rechazar`, que vienen calculados del SQL, con el motivo en el tooltip.
- **La NV sale de `otdetnvdet` con `EXISTS` + `GROUP_CONCAT`**, no con un join: un ítem de OT puede atender varias notas de venta y un join multiplicaría las filas. (El js de la pantalla vieja pinta `data.notaventa_id`, pero su consulta no trae ese campo: ahí nunca se ve.)
- **Bloque "Últimos aprobados"** al pie: el número de lote solo aparecía en el aviso del momento y, al cerrarlo, recuperarlo obligaba a saber la OP. La fecha es `created_at` del lote, **no `aprobfechahora`** (ese campo se arrastra del registro temporal y puede venir de días antes). El nombre de quien aprobó sale de `usuario` y **no de `persona`**: un usuario puede tener más de una persona y el join duplicaba la fila.
- Menú con el **mismo `orden`** que "Aprobar Registro Produccion" (empatados, el id mayor queda después), permiso propio `listar-registro-produccion-aprobar-lote`, seed `database/seeds/aprobregprodlote.sql`.
- **La columna Acción va PRIMERA** y la tabla tiene 14 columnas, no 18: con los botones al final había que desplazarse hasta allá solo para aprobar. Se juntaron en una celda los tres kilos del acumulado de la OP (**"Avance OP"**, con el desglose en el `title`), el código y el nombre del producto, y la máquina con el operario. **No volver a separarlas sin mirar el ancho total.**
- **Bloque "Rechazados pendientes de corrección"**: los `aprobstatus = 3` de **sus etapas y sucursales, sin filtrar por `usuario_id`**. Es la otra cara de `regprodlote`, donde cada operario ve solo lo suyo: así nadie veía el conjunto y un rechazo que el operario no mira se quedaba ahí. Muestra quién lo registró —que es quien puede corregirlo— y el motivo entero; los de 3 días o más van resaltados. **De solo lectura a propósito** (ver abajo).
- **`aprob()` guarda `aprobusu_id` desde 2026-11-30** (commit `c0bc748a`). Antes no lo escribía nunca: la única constancia de quién rechazó era el texto concatenado al motivo, y el `aprobusu_id` de la fila lo había puesto **otro paso** —el envío a aprobación—, así que decía el operario y no el supervisor. Los rechazos anteriores conservan el dato dentro del texto y no se reescribieron.
- **`aprob()` exige permiso desde 2026-11-27** (commit `f035b487`): antes solo comprobaba que la petición fuera ajax, así que cualquier usuario autenticado podía aprobar llamando la ruta a mano. Basta con **uno** de los dos permisos de listar (el de esta pantalla o el de `opdetregprodtempaprobsup`), porque la ruta la usan las dos. Responde con el JSON de siempre (`resp: 0` + mensaje) y no con `abort(403)`, que al JS le llega como "Error de conexión".

### Editar un registro de producción: log de cambios y dueño (2026-11-30)

`OpDetRegProdTempController@actualizar` es **el único punto por donde se edita** un `opdetregprodtemp` — tanto desde el listado de siempre como desde el atajo de `regprodlote`—. Dos cosas viven ahí:

**1. Cada edición queda en `logcambio`** (`guardarLogCambioModelo`, igual que producto, cliente o el acuerdo técnico). El original se fotografía **antes** de la transacción —después del `update()` ya no existe— y la comparación se hace justo antes del `commit`, dentro del `try`.

- **La máquina va como un dato del registro, NO como relación.** La fila de `opdetregprodtempmaq` se borra y se recrea en cada edición, así que comparada como relación salía siempre "eliminada" y "nueva" por el cambio de `id`, aunque fuera la misma máquina. Por valor, solo aparece cuando cambia de verdad. Los **campos adicionales** sí van como relación porque usan `updateOrCreate` y conservan su `id`.
- **Los `origenes` quedan fuera**: esos lotes los reasigna el FIFO solo en cada edición, así que habría un cambio en cada guardado aunque nadie tocara nada, tapando los reales.
- Si no cambia nada, **no se crea log** (la función devuelve `null`).

**2. `usuario_id` es quien REGISTRÓ, y editar ya no lo pisa.** El formulario manda un hidden con el usuario actual —lo necesita al crear, porque crear y editar comparten vista— y, al ser `fillable`, `update($request->all())` lo aplicaba también al editar: **el registro cambiaba de dueño**. En `regprodlote` cada operario ve y corrige solo lo suyo, así que un rechazo corregido por un compañero desaparecía de la lista del operario que lo hizo. Se conserva el valor original; **quién editó queda en el log**, con usuario, IP y fecha — no hace falta campo nuevo.

### Aprobar OT (`otaprobar`): el candado y el aviso financiero (corregido 2026-12-02)

El candado de condición financiera salía siempre, aunque la nota de venta estuviera habilitada, y al aprobar o rechazar un cliente con deuda **no aparecía ningún mensaje**. Eran cuatro cosas distintas; conviene conocerlas porque el mismo patrón está en otras pantallas.

- **`$request->request->set()` NO llega en una ruta GET.** Laravel lee la entrada de `$request->query` cuando el método es GET, así que los parámetros que `otaprobarpage()` fijaba así se perdían: `reportot()` recibía el módulo en **0** y el join `clientedesbloqueadomodulo.modulo_id = 0` no casaba nunca. Se usa **`$request->merge()`**, que escribe en el bag correcto. **Al revisar una pantalla que no filtra como debería, mirar esto primero** — se ve volcando el SQL con `DB::listen`.
- **El desbloqueo se amarra a la nota de venta, no al cliente.** `modulo.stamodapl = 1` significa que vale para **una** NV (0 = cliente entero, 2 = cotización). `Ot::reportot` unía solo por `cliente_id` y mezclaba los desbloqueos de otras notas de venta del mismo cliente; `NotaVentaController` sí lo amarra, y de ahí se copió la condición. Va como subconsulta a `otnotaventa` porque en ese SQL `otnotaventa` se une más abajo.
- **`GROUP BY` con un campo sin agregar devuelve una fila al azar.** Con dos desbloqueos del cliente, el grupo traía una fila con el módulo y otra en NULL, y MySQL entregaba **NULL** aunque el desbloqueo existiera. Por eso va `MAX(clientedesbloqueadomodulo.modulo_id)`.
- **`redirect()` dentro de un bloque `$request->ajax()` se pierde.** El navegador sigue el redirect, recibe el HTML de la otra pantalla y `ajaxRequestGeneral` no encuentra JSON: no muestra nada. Se responde `response()->json(['id'=>0, 'mensaje'=>..., 'tipo_alert'=>'error'])`, que es lo que esa función pinta. El mismo patrón sigue sin tocar en `OtController@procesar`, `OtItemEnvProgProdController@aprobar` y, **ya en producción**, `CotizacionAtFirmadoController@devolver`.

Quién pinta el candado: **`validarClienteBloqueadoxModulo()`** en `general.js` (también en producción, no se tocó). Solo evalúa la deuda **si `data.modulo_id` llega en `null`** — así que el arreglo siempre consiste en que la consulta entregue bien ese campo, no en cambiar esa función.

**Por lo mismo del primer punto, `aux_estado` y `noanul` tampoco llegaban**, así que el listado mostraba **todas** las OT —aprobadas, rechazadas y anuladas— con sus botones de aprobar y rechazar. Corregido el mismo día en el mismo `merge()`: medido sobre la base local, pasó de **13 filas a 0**, y ninguna de esas 13 estaba pendiente. `aux_estado = 2` es `aprobstatus = 1`; `noanul` añade "y que no esté anulada", y **solo surte efecto si `aux_estado` llega**, porque se define dentro de ese `else`.

### BUG conocido — `otitemenvprogprod` (envío parcial):
- **Archivo:** `app/Http/Controllers/OtItemEnvProgProdController.php`
- **Problema:** Al enviar parcialmente un ítem (`cantprod < cant`), el sistema marca `sta_envprog = 1` y el ítem desaparece de la lista. Las unidades restantes (`cant - cantprod`) se pierden.
- **Causa raíz:** No hay lógica para dividir el registro ni rastrear cantidad pendiente con `cantprog`/`kgprog`.
- **Estado:** Pendiente de resolver.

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
- **El reporte de reimpresión de etiquetas NO existe.** Revisadas las 45 rutas de reportes del menú. Lo más parecido es **`reportcclote` ("Consulta Lote", menú 222)**, que entra **solo por el número de lote**, uno a uno, sin filtros por NV/OT/OP/RUT, y es de Control de Calidad. **La etiqueta sí existe y es reutilizable:** `opdetregprodtempaprobsup/etiqueta-etapa/{opdetregprod_id}`, permiso `ver-etiqueta-regprod`, que hoy consultan 10 pantallas vía `generales/modaletiquetaetapa`.
- **Lo medido en la base local:** de las 9 etapas configuradas, **ninguna tiene más de una bodega**; Extrusión (`apsucetapaprod` 8) y Sellado (10) tienen `requiere_cc = 1`; Rebobinado (16) y Corte (15) **no tienen bodega**, así que no generan movimiento de inventario.
- **Lo que habría que decidir antes:** qué pasa si la etapa tiene además `requiere_cc` (auto-aprobar se salta el control); qué bodega se usa si algún día una etapa tiene varias (hoy `aprob()` pregunta al supervisor); y sobre todo que **no existe forma de anular un `opdetregprod` aprobado** (ver [[pendiente-anular-opdetregprod]]), así que un registro equivocado crearía el lote y movería inventario **sin vuelta atrás**.

---

## Reserva de stock, reasignación de producción y despacho mixto (nov. 2026)

Tres piezas que resuelven lo mismo desde ángulos distintos: **el stock de una bodega no es lo que se puede vender**.

| Ruta | Descripción |
|------|-------------|
| `stockreserva` | Apartar stock para un cliente o una NV **sin mover nada** (reserva blanda; el picking es la dura) |
| `prodreasignacion` | Entregar la producción de una NV a otra. Parcial: de 600 se pueden dar 400 |
| `reportsaldoproducir` | Explica el número que ve el vendedor en la NV. Permiso `reporte-saldo-producir` (id 630), menú 244 |

### Tres números distintos, no confundirlos

- **Stock** — lo que hay en la bodega.
- **Libre** (`StockReserva::libreEnBodegaProducto`) — lo que no tiene dueño: stock − reservas − producción entregada y no retirada. Responde *"¿puedo reservar aquí?"*.
- **Puede tomar** (`StockReserva::disponibleParaNvdet`) — lo que **ese ítem** puede sacar: stock − comprometido con **otros**. Lo propio (su reserva, el lote que le asignaron) sí lo puede retirar.

> **Ojo al sumar el libre de varias bodegas:** `libreEnBodegaProducto` descuenta el pendiente de entrega completo en **cada** bodega donde el lote tenga existencia. Para decidir una reserva es prudente, pero sumarlo cuenta el mismo compromiso dos veces. `ReportSaldoProducirController` lo calcula aparte, pesando cada lote una vez.

### Despacho mixto: lote + stock sin lote en el mismo ítem

`despachosoldet_opdetregprod` guarda **de qué bodega** sale cada fila y admite **`opdetregprod_id` NULL** (migración `2026_11_26_120000`). La fila nula es material cargado a mano en el inventario, que no viene de producción: se despacha sin trazabilidad de lote porque no la tiene.

- En `despachosol/form` y `formedit` aparece como una fila más, **"Sin lote"**, dentro de la tabla de lotes. El campo de la bodega sigue siendo la suma de las filas de abajo.
- **Los arrays del formulario se alinean por posición** (`opdetregprod_id[]`, `invbp[]`, `nvdet_id[]`, `cant[]`, `cantkg[]`). Si una fila no emite los cinco, la cantidad tecleada se le asigna a otro lote.
- **Al leer esa tabla hay que filtrar `whereNotNull('opdetregprod_id')`** en todo lo que trate las filas como lotes: mover inventario, copiar a la OD, validar CC. `verificarCadenaDespacho(int)` revienta con NULL.
- **Si un ítem no tiene ningún lote** (pidió solo stock libre), no filtrar las bodegas por lote: `whereIn` sobre una lista vacía no devuelve ninguna y el ítem no se podría despachar.

### Las cuatro vías que ofrecen una bodega a un ítem en fabricación

Un ítem con `requiere_fabricacion = 1` solo muestra bodegas si alguna vía encuentra material suyo; si no, dice *"En proceso de fabricacion"*. Las tres primeras son consultas de `invmovdet` (lo fabricado para su NV, lo que ya pasó por una solicitud, y lo reasignado desde otra NV u OT).

La **cuarta vía** es el **stock reservado a su nombre** (`StockReserva::bodegasReservadasParaNvdet`). Hace falta porque un producto que se fabrica a medida pero cuyo stock entró por inventario —ajustes, entradas manuales— **no tiene ningún lote**, y sin lote no hay nada que reasignarle: quedaba bloqueado aunque hubiera material en bodega apartado para él.

- **Solo entra cuando las otras tres vuelven vacías**, y **solo lo reservado**: el stock libre no se ofrece. Crear la reserva es un acto deliberado y esa es la decisión que habilita despachar algo que se fabrica a medida.
- La fila **"Sin lote"** exigía `count($lotesRow)` —nació como complemento de una bodega con lotes—. Se le añadió la excepción `es_reserva`; **no quitar esa condición a secas**: haría aparecer la fila en cualquier bodega de producción con los lotes agotados.
- En **`formedit`** entran además las **bodegas que la solicitud ya usa**, con tope en lo ya pedido. Sin eso, anular la reserva después de crear la solicitud hacía desaparecer la bodega y al Actualizar se perdía todo: quedaba cantidad sin bodega ni trazabilidad.
- El tope lo aplica **la pantalla, no el servidor**. Validarlo en `guardar()` exigiría saber de qué vía salió cada fila, y una regla adivinada rompe el caso legítimo de pedir solo el stock libre de una bodega que sí tiene lotes.
- Una reserva con el **ítem NV equivocado** (en `stockreserva` se escribe el id del *detalle*, y es fácil poner el de la NV) solo funciona si además lleva `cliente_id`.

### La regla que se repite en todo el circuito

Ocho recorridos movían **solo los lotes y se saltaban el resto** (`continue`). Con un ítem mixto el sobrante salía de la bodega y no entraba en ningún lado: se perdía del inventario. Corregido en los dos sentidos de solicitud, orden de despacho, anulación de guía, anulación de factura y liberación de picking. **Si se añade un recorrido nuevo por lote, aplicar el mismo patrón:** repartir entre los lotes y mover el sobrante al final.

Además, un lote repartido en dos bodegas se movía **dos veces**: cada bodega recorría todos los lotes del ítem.

### Picking

- El campo frena en lo que esa NV **puede tomar** (no en el libre a secas: eso dejaría a un cliente sin poder sacar el lote que se le entregó). Atributo `data-max-tomar` → `sumbod()` en `general.js`; sin el atributo, nada cambia.
- Lo valida también el servidor, **antes de escribir ningún movimiento**: `PickingController@guardar` **no abre transacción**, abortar a mitad deja movimientos hechos.
- **Al liberar:** lo que viene de un lote vuelve a su **bodega de origen**; lo que no, a **Pesaje** (tipo 6), que es la norma de producción. Decidido así el 2026-11-26: el material se tomó de una bodega concreta y volver ahí es deshacer el movimiento tal cual fue.

### Al cerrar una solicitud despachada a medias

`cerrarsoldesp` ajusta `cantsoldesp` **y** el detalle por lote, recortando en el mismo orden en que se despacha (lotes primero, sobrante al final). Sin ese ajuste el lote seguía contando como tomado material ya devuelto, y esas unidades quedaban bloqueadas para siempre.

### Estado derivado, no guardado

Las reasignaciones no marcan "consumida": se deduce de `entregado − tomado`. La solicitud de despacho va y vuelve (se devuelve a edición, se anula, se modifica) y un estado grabado a mano se desincroniza en la primera vuelta. Mismo criterio que `destinosLote()` en Etapa Externa.

### Buscar el producto: nunca por cada tecla

En `stockreserva` el campo `#producto_idPxP` escuchaba `input` y consultaba el servidor **por cada dígito** (escribir `2069` = cuatro consultas, y la respuesta más lenta podía pisar la del código final). Ahora consulta en `change` (al salir del campo) y con **Enter**.

**Al quitar `input` queda al descubierto algo que aplica a las ~50 pantallas con ese campo:** al aceptar en el modal de búsqueda, `general.js` escribe el código con `.val()`, que **no dispara ningún evento**. Si una pantalla depende de un handler para consultar, hay que escuchar también el click de `#aceptarmbp` — agregando el oyente desde el js de esa pantalla, **sin tocar `general.js`**.

---

## Módulo Asistente IA (en desarrollo)

Asistente conversacional que responde preguntas en lenguaje natural consultando la BD del ERP.

### Archivos:
- **Controlador:** `app/Http/Controllers/AsistenteIaController.php`
- **Vista:** `resources/views/asistenteia/index.blade.php`
- **Rutas:** `GET asistente-ia` (nombre: `asistenteia.index`), `POST asistente-ia/consultar` (nombre: `asistenteia.consultar`)

### Funcionamiento:
1. Usuario escribe pregunta en lenguaje natural
2. Se envía a Claude API (`claude-sonnet-4-6`) con el esquema de tablas como contexto
3. Claude devuelve JSON con: `sql`, `respuesta`, `tipo_grafico`, `titulo_grafico`, `eje_x`, `eje_y`
4. El controlador ejecuta el SQL (solo SELECT, validado) y devuelve los datos
5. El frontend renderiza tabla + gráfico (Chart.js) o número grande según el tipo

### Alcance de tablas:
`cotizacion`, `cotizaciondetalle`, `notaventa`, `notaventadetalle`, `despachosol`, `despachosoldetalle`, `despachoord`, `despachoorddetalle`, `dte` (foliocontrol_id: 1=factura, 2=guía, 5=NC, 6=ND), `dtedet`, `cliente`, `vendedor`, `persona`, `producto`, `comuna`, `region`

### Clave API:
Configurada en `.env` como `ANTHROPIC_API_KEY`. Usar `curl` directo (no Guzzle, no disponible en L6).

---

## Módulo CC — Control de Calidad (en desarrollo)

### Submódulos implementados:
| Ruta | Descripción |
|------|-------------|
| `ccregistmuestra` | Registro de muestras CC (crear, supervisar, ver, PDF, anular) |
| `reportccmuestra` | Reporte de muestras CC con filtros, DataTable, PDF y Excel. Permiso `reporte-cc-muestra` (id=519). |
| `reportcoberturacc` | Reporte cobertura: % de lotes aprobados con al menos una muestra CC. Permiso `reporte-cobertura-cc` (id=568). |

### Tablas clave CC:
- `ccregistmuestra` — registro de muestra: `opdetregprod_id`, `status` (1=aprobado, 2=aprobado con obs, 3=rechazado, 5=sin parámetros/auto-aprobado), `sta_env` (0 o Null=Sin enviar, 1=Enviado al siguiente módulo, 2=Aprobado por supervisor, 3=Rechazado por supervisor)
- `ccregistmuestraanul` — anulaciones (sin underscore en el nombre, tabla `ccregistmuestraanul`)
- `ccparam` — catálogo de parámetros CC
- `ccparam_apsucetapaprod` — parámetros asignados por etapa
- `ccregistmuestraparam` — valores de parámetros por muestra

### Notas importantes CC:
- Un lote (`opdetregprod` con `aprobstatus=2`) está "cubierto" si tiene al menos 1 muestra CC cuya anulación no existe en `ccregistmuestraanul`.
- La tabla de anulaciones se llama `ccregistmuestraanul` (sin underscore antes de "anul").
- **Pendientes R1–R5:** Ver [[requerimientos-reunion-020726]] en memoria.

---

## Proyectos Completados

- **Resolución Exenta SII N°154 (Chile):** Implementación de datos del transportista en Guía de Despacho.

---

## Desplegar el Módulo Producción: ensayado en marcha blanca (30/11/2026)

Se copió producción a `plastise_marchablanca` y se corrió el despliegue entero —migraciones, seeders y `.sql` de módulos— **sin un solo fallo**: 95 migraciones, 259 filas de configuración, 8 menús y 15 permisos. El procedimiento completo, con los comandos y lo que hay que reponer a mano, está en [[checklist-migrar-produccion-modulo-produccion]].

Lo que conviene tener presente al tocar seeders o migraciones de este módulo:

- **Las migraciones fijan `engine = 'InnoDB'`** (commit `7143adce`). El motor por defecto del hosting **no** es InnoDB y MyISAM acepta la sintaxis de `FOREIGN KEY` sin crear la constraint y **sin dar error**: las tablas nacen sin integridad referencial. Toda migración `Schema::create` nueva debe fijarlo.
- **El seeder de maestras no se corta si falta algo.** Carga fila a fila, comprueba lo que viene de fuera del módulo (persona, sucursal, `areaproduccionsuc`, `unidadmedida`) y salta con aviso nominal lo que no exista. Antes ejecutaba un volcado de una vez y el primer fallo dejaba la configuración a medias sin avisar.
- **Las bodegas de producción se resuelven por nombre, no por id.** `invbodega` no llega vacía a producción y los ids que tiene desarrollo son otras bodegas allá. En el ensayo se crearon con ids 33-37 en vez de los 26-32 locales, y cada etapa quedó enlazada a la suya.
- **No duplicar un seeder en `.sql` y en PHP.** Ya pasó dos veces: dos archivos que se daban por iguales, divergieron, y se corrigió el que no se ejecuta. Hoy solo quedan `.sql` para los módulos que no tienen versión PHP.

---

## El menú activo se marca por la URL (y qué hacer si eso no basta)

`getMenuActivo($ruta)` en `app/Helpers/biblioteca.php` compara la URL del navegador con la url del menú: `request()->is($ruta) || request()->is($ruta.'/*')`. **Corre para cada ítem del menú en todas las pantallas**, así que cualquier cambio ahí se nota en todo el sistema — verificarlo evaluando los menús (`SELECT url FROM menu`) con el código nuevo y el anterior, y comparando.

El problema aparece cuando **una pantalla se abre desde dos menús distintos**: "Registrar Produccion x Lote" deriva al registro de siempre (`opdetregprodtemp/…`), así que se encendía "Registro de Produccion", el menú por el que el operario **no** entró.

- **Solución aplicada (2026-11-30, commit `72aa0364`)**: `RegProdLoteController` ya deja una marca en sesión al derivar (`regprodlote_lote_id` / `regprodlote_edit`), y además la usa para devolver al operario a su pantalla al guardar. `getMenuActivo()` la consulta: si la URL es de `opdetregprodtemp` y existe la marca, enciende `regprodlote`. **Fuera de ese caso se comporta igual que antes.**
- **`opdetregprodtemp/index01` suelta esas marcas**: entrar ahí es entrar por el camino de siempre. Sin eso el menú se quedaba encendido en el equivocado **y** el selector de lotes de origen seguía fijado en un solo lote.
- **Por qué no se cambió la URL**, que es la otra vía: el flujo toca **cinco** rutas de `opdetregprodtemp` (`crearini`, `crear`, `guardar`, `editar`, `actualizar`) y el `action` del formulario apunta fijo a `actualizar_opdetregprodtemp`. Duplicarlas todas para un tema visual es tocar el núcleo del registro de producción, y si una sola se queda apuntando a la vieja el menú salta igual a mitad del flujo.

---

## Trazabilidad de documentos (`trazabilidaddocumento`): traza desde los LOTES hacia arriba

**La cadena se dibuja partiendo de `opdetregprod`, no de la nota de venta.** Mientras no exista un lote aprobado no hay nada que mostrar, aunque NV → OT → OP exista entera: `armarItem()` recibe un `opdetregprod_id`. Comprobado con la NV 35500 — `notaventa` 1, `otnotaventa` 1, `ot` 1, `otdet` 1, `op` 1, `opdet` 6, **`opdetregprod` 0**.

`renderAvisoNv()` cubría tres casos (la NV no existe, no tiene OT, o tiene OT sin OP) y **faltaba el cuarto**: hay OT **y** OP pero todavía no se registró producción. Como `conOp > 0`, el aviso devolvía cadena vacía y solo quedaba *"Sin resultados para los filtros indicados"*, que hace pensar que la NV no tiene trazabilidad cuando la tiene hasta la OP. **Añadido el 2026-12-02**, junto con los avisos equivalentes para las búsquedas por **OT y por OP**, que hasta entonces no tenían ninguno (`nv_info` solo se calculaba con `notaventa_id`).

**Además se dibuja la cadena NV → OT → OP aunque no haya lotes** (2026-12-02): los mismos chips clicables que llevan las tarjetas normales, con el producto, los kg programados y la lista de etapas de la OP con su estado (producida / registrada pendiente de aprobar / sin registrar). Antes este caso no pintaba absolutamente nada, ni siquiera los chips, aunque la OT y la OP existan y se puedan abrir.

- **Los chips viven en `renderFlow()`**, que usan la tarjeta de lote y la tarjeta sin lotes. Son el mismo código a propósito: mismos colores y mismos PDF al hacer clic. **No duplicarlos.** El chip de OP es opcional, para la OT que aún no tiene OP.
- **Las OP sin ningún lote se muestran SIEMPRE, haya tarjetas o no** (corregido el 02/12/2026). `cadenasSinLotes()` solo se armaba cuando la búsqueda no devolvía tarjetas, así que una NV con dos OP —una produciendo y otra sin empezar— mostraba la primera y **escondía la segunda**, que es justo la que hay que ver para saber qué queda pendiente. Caso real: NV 35500 con la OP 11 (1 lote) y la OP 12 (200 kg, sin registro) — solo salía la 11.
- **La OP que ya tiene lote no se repite**: la excluye `cadenasSinLotes()` mirando `etapas_con_lote`, porque sale como tarjeta y la cadena va dentro de ella. Sin ese filtro la cabecera NV/OT/OP aparecería dos veces. Cuando no hay tarjetas el filtro no cambia nada: ninguna OP tiene lotes.
- En el js van **debajo de las tarjetas y con su propio título** ("N órdenes de producción sin producción registrada"), que solo se pinta si hay alguna: sin pendientes no se añade ningún ruido. Medido llamando al controlador real: NV 35500 → 1 tarjeta (OP 11) + 1 cadena (OP 12); OP 11 buscada sola → 1 tarjeta y **0** cadenas; NV 35503 y 35507 → sin cambios.
- Verificado que extraer `renderFlow()` no cambió nada: renderizando la NV 35503 (6 lotes encadenados, despacho con guía y factura, un rechazo) con el js anterior y con el nuevo, el HTML sale **idéntico byte a byte** (8.315 caracteres los dos).
- El avance se nombra **en etapas** (`3 de 6 etapas con producción aprobada`), que es la unidad en la que registra el operario, y cuenta aparte los `opdetregprodtemp` pendientes de aprobar: sin eso, una OP trabajada pero no aprobada parece intacta.
- **Los avisos solo salen cuando la búsqueda no devolvió nada** (`hayItems`): si la cadena ya se ve, el estado está en la propia tarjeta.
- Cuando hay aviso **no se añade el "Sin resultados" genérico**: las dos cajas juntas se contradecían.
- La frase final (`cierreSinLotes`) depende de si hay etapas producidas: con 0 es que la producción no empezó; con alguna, el motivo son los otros filtros. Decir "aún no se ha registrado producción" dos palabras después de "2 de 6 etapas con producción" se contradice solo.

## Programar ítems OT (`otitemprogramacion`): los filtros no llegaban (corregido 2026-12-02)

Tercer caso del mismo defecto que `otaprobar` y `otitemenvprogprod`: la ruta `otitemprogramacionpage` es **GET** y el controlador fijaba los parámetros con `$request->request->set()`, que en GET no llega porque Laravel lee de `$request->query`. Corregido con `merge()`.

Medido sobre la base local llamando al controlador real: **16 filas pasaron a 6**. Lo que entraba de más:

- Ítems que **nunca se enviaron a programación** (`kgenvprog = 0`), porque no llegaba `sta_envprog`.
- Ítems de OT no aprobadas, porque no llegaba `aux_estado`.
- Y, sobre todo, **un ítem cerrado con el botón "Cerrar programación" seguía apareciendo**: el filtro de `otdetcerr`/`otcerr` se define dentro del mismo `else` de `sta_envprog`, así que sin ese parámetro no existía. Comprobado insertando el cierre en una transacción: con el arreglo el ítem desaparece y vuelve al hacer rollback.
- `modulo_id` ya entrega su valor (un ítem pasó de `NULL` a `35`). Ningún candado cambió de estado: los tres que lo llevan es porque sus desbloqueos no incluyen el módulo 35.

**El ítem NO sale solo del listado cuando ya está todo programado.** La única condición de salida es el cierre, que es **manual**. Un ítem con `kgprog = kgenvprog` sigue a la vista con el campo "Kg a prog" en 0 hasta que alguien pulse ✖. Conviene saberlo antes de concluir que "no se programó".

**Riesgo anotado, no corregido:** en `reportOtItem` el `SELECT` trae `clientedesbloqueadomodulo.modulo_id` y `modulo.stamodapl` **sin `MAX()`** bajo un `GROUP BY otdet.id` — la misma trampa que hubo que arreglar en `reportot`. Hoy no se materializa (haría falta que el mismo cliente tuviera el desbloqueo general y el de esa misma NV, ambos con el módulo 35), pero el día que ocurra MySQL puede devolver la fila NULL y pintar el candado con el desbloqueo puesto.

**`otdet.kgprog` y `cantprog` los acumula un trigger de MySQL**, no el PHP: `vtrg_otdet_op_after_insert` (y sus gemelos de update y delete) suman `op.kgprod`/`op.cantprod` sobre `otdet`. Las líneas que lo harían en `OtItemProgramacionController` están comentadas. **El tope de kilos lo valida solo el JavaScript**; `aprobar()` no comprueba el saldo.

## Programación de ítems OT (`otitemprogramacion`): el orden de las columnas (2026-12-02)

La tabla `tabla-data-factura` se usa **fila a fila**: se mira el espesor y la cantidad, se escriben los kg a programar, la observación y la prioridad, y se pulsa guardar. Todo eso estaba al final de 27 columnas y ~1.570 px, así que para cada fila había que desplazarse hasta el extremo derecho. Ahora el bloque de trabajo va **primero**, detrás de la OT, y lo informativo detrás.

Orden definitivo (22 columnas): `detalle | OT | Acción | Espesor/EspProd | Cant ped/env | Kg a prog | Obs | Prioridad | Fecha | RUT(ocu) | Razón Social | OC/NV | Producto | Uni Med | EspProd(ocu) | Kg prod/prog/disp | ObsGen | 5 ocultas`.

- **Los `<th>` de `encabezadoTabla()`, el array `columns` y los `eq()` de `createdRow` se corresponden uno a uno.** Basta con que uno se desfase para que la tabla salga corrida, y no da ningún error: simplemente pinta cada cosa en la celda de al lado. Al tocar el orden hay que mover los tres.
- **La columna de kilos muestra CUATRO cifras: `ped / env / prog / falta`.** Se leen como una cadena: de lo pedido se envió tanto, de eso se programó tanto, y falta tanto. Antes eran tres (`kgprod / kgprog / kgenvprog`) y la tercera —que es **lo enviado**— iba rotulada `disp`: `837,00 / 781,20 / 781,20` se leía como si quedaran 781,20 por programar cuando quedaban **0**, y el saldo no aparecía en ninguna columna pese a ser justo lo que la pantalla precarga en el campo "Kg a prog". **Al tocar esta celda, comprobar que la cuarta cifra coincide con el valor del input** — es la verificación que detecta el desfase. **Lo que falta por enviar a programación se mide en UNIDADES, no en kilos** — así lo decide el servidor: `OtItemEnvProgProdController` cierra el envío con `if (cantenvprog >= cant) sta_envprog = 2`. **La resta `kg − kgenvprog` NO es un faltante**: los kg pedidos se calculan con el espesor del acuerdo técnico y los enviados con el **espesor de producción**, que suele ser menor para ahorrar materia prima (ver [[cc-espesor-comprometido-vs-productivo]]). Verificado en 4 ítems: la razón `kgenvprog/kg` coincide dígito a dígito con `espesorprod/at_espesor` (OT 13: 781,20/837,00 = 0,056/0,060 = 0,93333). Poner esa resta como "pendiente" hace creer que falta material cuando no falta nada — se llegó a escribir así en el `title` y hubo que corregirlo.
- **Columnas juntadas** (código+nombre de producto, OC+NV, cant pedida+enviada, los kilos). El dato que pierde columna propia va en el `title`. Como el `data` de la columna es uno solo, llevan `render` que devuelve los dos valores en `type === 'filter'` y el número en `type === 'sort'` — sin eso, buscar por la NV o por el nombre del producto deja de encontrar y los kilos ordenan como texto.
- **Los ids con `valor` pasaron del `<td>` a un `<span>` dentro de la celda compartida**: `kgprodOrig{id}`, `kgprog{id}`, `kgenvprog{id}`. El js los lee por id (`$("#kgprog"+id).attr("valor")` valida cuánto se puede programar y arma lo que se envía), así que **no quitar esos spans ni sus atributos** aunque parezcan decorativos.
- Verificado con el DataTables real del proyecto y datos reales: 22 `<th>` = 22 `columns`, los 11 ids por fila siguen respondiendo, la búsqueda encuentra por NV, producto y razón social, el orden de kilos y cantidades es numérico, y la tabla entra en **1.417 px de un viewport de 1.440 sin scroll horizontal** (el bloque de trabajo cabe en los primeros ~660 px).

## Columna "Trazabilidad" de `aprobregprodlote`: mismo formato (2026-12-02)

Tercera pantalla con el mismo arreglo que `opdetregprodtemp/index01` y `listaropdet`: pintaba **cinco números pelados** (`35500 13 16 11 73`) y ahora muestra **`NV35500` / `OT13` / `OP11`**, uno por línea, con su PDF. Los números de ítem van en el `title`; el quinto era `data.id`, que ya se ve en la columna ID.

- **El modal de rechazo lleva contador** (2026-12-02): el motivo ya era un `<textarea>`, pero el tope estaba escrito a mano y no se veía cuánto quedaba. Ahora el `maxlength` sale de **`INFORMATION_SCHEMA`** (`opdetregprodtemp.aprobobs`, 300) y el contador avisa **al acercarse** —naranja a 10 caracteres, rojo al llegar—, con el mismo criterio que `createCustomContent()` de `general.js`. El js lee el tope del propio `maxlength`, así que el número no está repetido. Se repinta **al abrir** el modal, no solo al escribir: el textarea se vacía ahí y si no se quedaba la cuenta del rechazo anterior. Al enviar se recorta con `substring()` por si el valor llega por código (`maxlength` no frena eso y MySQL en modo estricto aborta el guardado).
- **La columna no era buscable.** Era `{defaultContent: ''}` — sin `data`, DataTables no tenía ningún valor con el que filtrar, así que escribir el número de NV, de OT o de OP **no devolvía nada**. Ahora lleva `data: 'ot_id'` con `render`: en `filter` devuelve NV + OT + OP y en `sort` el número de OT. Esta pantalla es `serverSide: false`, así que el filtro lo resuelve el navegador con ese `render`.
- Verificado renderizando la celda con el js real (3 líneas con una NV, 4 con dos, 2 en OT libre) y ejecutando el `render`: `filter` da `"35500,35507 13 11"`, `sort` da `13` como número, y un texto imposible no encuentra.

## Columna "Traz" también en `opdetregprodtemp/index01` (2026-12-02)

Misma idea que en `listaropdet`, aplicada a la pantalla de registro: las columnas **`ot`** y **`op/opdet`** se juntaron en una sola, en la segunda posición, como **`NV35500 OT13 OP11`** con enlace al PDF de cada documento. La tabla pasó de 15 a 14 columnas visibles.

- **La nota de venta no venía en la consulta.** Se añadió a `opdetregprodtemppage()` como **subconsulta con `GROUP_CONCAT`**, no como join: un ítem de OT puede atender varias NV y un join multiplicaría las filas (misma trampa que en `aprobregprodlote`). Con dos NV la celda pinta `NV35500 NV35507 OT13 OP11`, cada una con su PDF.
- **Los tres van uno por línea** (`display:block` en cada enlace, celda con `line-height:1.2`). Con los tres seguidos la columna quedaba muy ancha; así ocupa lo que mide `NV35500` (7 caracteres). Un ítem con dos notas de venta pinta 4 lineas y una OT libre, 2.
- **El texto `traz` se compone en PHP**, después del `DB::select`, para no repetir esa subconsulta dentro de un `CONCAT`.
- **La columna expone `traz`, no `ot_id`, y eso arregla el buscador.** Con `serverSide: true` el filtro se aplica sobre el campo que declara la columna: buscar el número de nota de venta **no encontraba nada**. Medido: `35500` → **0 filas** con `ot_id`, **1 fila** con `traz` (control con un texto imposible: 0 filas, así que el filtro sí se estaba aplicando).
- **`index.blade.php` no tenía los modales de PDF.** Se le añadieron `generales.modalpdf` y `generales.verpdf`, los dos mismos que ya usa `listaropdet`; sin ellos `genpdf()` y `genpdfNV()` no tienen dónde pintar el documento.
- **Se reindexaron 9 bloques de `eq()`**: al quitar una columna, todas las de atrás bajan una. Verificado que los 15 `<th>` siguen cuadrando con los 15 `columns`.
- Verificado llamando al **controlador real** (fila 73: `traz = "NV35500 OT13 OP11"`) y renderizando la celda con el **js real** en los tres casos: una NV, dos NV y OT libre sin NV (que empieza directo en `OT7 OP4`).
- **Ojo al probar el buscador de yajra desde un script:** su `Request` es un *singleton*, así que dos búsquedas en el mismo proceso devuelven lo mismo — hasta un texto imposible daba resultados. Hay que lanzar **una llamada por proceso**.

## Columna "Traz" de `opdetregprodtemp/listaropdet`: NV, OT y OP rotuladas (2026-12-02)

La celda pintaba **cinco números pelados y seguidos** —NV, OT, ítem de OT, OP e id del registro temp— sin ninguna etiqueta que dijera cuál era cuál: con la OT 10 y la OP 10 salía `35507 10 13 10 72`. Ahora sale **`NV35507 · OT10 · OP10`**, cada uno con su PDF como antes.

- **Los tres van uno por línea** (`display:block` en cada enlace, celda con `line-height:1.2`). Con los tres seguidos la columna quedaba muy ancha; así ocupa lo que mide `NV35500` (7 caracteres). Un ítem con dos notas de venta pinta 4 lineas y una OT libre, 2.
- Los dos **ítems no se pierden**: van en el `title` (`"Orden de Trabajo 10 - item 13"`, `"Orden de Produccion 10 - item 50"`). Los enlaces de detalle abrían **el mismo PDF** que el de al lado, así que no llevaban a ninguna parte distinta.
- El quinto número era `data.id`, que **ya se ve en la primera columna** ("OpDet ID").
- De paso se corrigió una **comilla de más** en el `title` del enlace de la OP, que cerraba el atributo antes de tiempo y dejaba el número de OP fuera, generando un atributo basura `" 10"` en la etiqueta.
- Verificado renderizando la celda con el código real (el de `HEAD` y el nuevo) y una fila real de la base, con NV y sin NV (OT libre, que empieza directo en `OT10`).
- Solo lo usa `opdetregprodtemp/listaropdet.blade.php` y **no existe en la rama de producción**.

## Programar más kilos de los enviados: el tope avisa, ya no corta (2026-12-02)

Un ítem con el saldo en 0 (`kgenvprog − kgprog`) no podía programarse más: el JS cortaba con *"Cantidad supera lo disponible"*. Pero el saldo en 0 **no significa que ya no quede nada que programar**, porque los kg enviados se calculan con el **espesor de producción** y los pedidos con el del acuerdo técnico (otdet 16: pedidos 837,00 / enviados 781,20 / programados 781,20). Producción necesita poder programar por encima de lo enviado; el ítem **se cierra a mano**, con el botón de cerrar programación de su fila.

- El tope vivía **solo en el JS** (`otitemprogramacion/index.js`, commit `67bb3330` del 17/04/2026). `OtItemProgramacionController@aprobar` y `OpStoreRequest` **no comprueban el saldo** (`kgprod` solo pide `numeric|min:0`), así que ablandar la pantalla bastó.
- Ahora es un **aviso confirmable** ("Supera los kg enviados a programacion… ¿Continuar?"). **Cancelarlo aborta**: antes el primer modal se cancelaba y el flujo seguía igual al "¿Aprobar?", así que cancelar no servía de nada.
- **Se quitó el modal "¿Cerrar OtDet {id}?"**, que saltaba cuando `kgprog + kgprod >= otdet.kgprod` y, al Aceptar, mandaba `statusCerrar_otDet = 1`: el controlador insertaba `otdetcerr` y **cerraba el ítem solo**. Invitaba a cerrar justo el caso que debe quedar abierto. `statusCerrar_otDet` ya solo lo manda en 1 `cerrarOpDet()`, que es el botón.
- Verificado extrayendo `procesarRegOt()` del archivo real y ejecutándola en Node con stubs, contra la versión nueva y la de `HEAD`:

| Caso | Antes | Ahora |
|---|---|---|
| saldo 0,00, escribe 200, acepta | "Cantidad supera lo disponible" · **no envía** | aviso + "¿Aprobar?" · **envía** `kgprod=200`, `statusCerrar_otDet=0` |
| saldo 0,00, escribe 200, cancela el aviso | no envía | no envía |
| dentro del saldo | "¿Aprobar?" · envía | igual |
| dentro del saldo pero `kgprog+kgprod >= kgprodOriginal` | **"¿Cerrar OtDet 16?"** + "¿Aprobar?" · envía `statusCerrar_otDet=1` (**cerraba el ítem**) | solo "¿Aprobar?" · `statusCerrar_otDet=0` |

- Este archivo **no existe en la rama de producción**. Riesgo cero fuera del módulo.
- Anotado sin tocar: `op.cantprod = round(kgprod * otdet.cant / otdet.kg, 2)` — las unidades de la OP salen de lo **pedido**, así que 200 kg extra dan 286,74 unidades; y si `otdet.kg` fuera 0 (existe al menos un caso, otdet 1) habría división por cero.

## Reporte PDF de la OP (`op/exportPdf`): los kilos van con 2 decimales (2026-12-02)

`resources/views/op/reporte.blade.php` imprimía los cinco campos de kilos con `number_format(..., 0, ...)`: la OP 11, programada con **781,20 kg**, salía en el papel como **781**. Ahora los cinco (`kg`, `kgrec`, `kgprod`, `kgscrap`, `saldokg`) llevan **2 decimales**; `cant` se queda en 0 porque son **unidades**.

- Esta vista **no existe en la rama de producción** y solo la usa `OpController.php:99` — el cambio no llega a ninguna pantalla en uso.
- Verificado generando el PDF real de la OP 11 con la vista nueva y mirándolo: las 6 etapas entran en una línea cada una y `781,20` **no parte la celda**, aunque las columnas de kg midan 30 px (el `width` de `<th>` es una sugerencia, no un tope). Si algún día un valor se parte en dos líneas, lo que hay que recortar es la columna **Obs** (150 px), no las de kilos.

## Las pantallas de consulta NO paginan en la base de datos

Conviene saberlo antes de dar por hecho lo contrario: **184** controladores hacen `datatables($datas)->toJson()` y 6 `datatables()->collection(...)`, siempre sobre un array ya traído con `DB::select()`. **Ninguno** usa `->query()` ni `->eloquent()`, que son las formas que sí paginan dentro de MySQL.

Consecuencia: **el `LIMIT` nunca llega a la base.** El SQL se ejecuta entero, las filas se traen todas y DataTables las recorta en PHP. Y como 177 pantallas tienen además `serverSide: true`, **cada clic de página, orden o búsqueda vuelve a ejecutar la consulta completa**.

- Medido en `aprobregprodlote` antes de cambiarla: una petición de la tabla ejecutaba el SQL grande 1 vez sin `LIMIT` (21 consultas en total, porque `Producto::atributosProducto()` dispara ~8 por producto), y pasar de página lo repetía entero.
- Esa pantalla pasó a `serverSide: false` (se trae una vez, el resto es en el navegador) y devuelve los totales en la **misma** respuesta. **Es la única que se cambió**: el patrón está en 183 pantallas, 150 ya en producción y repartidas en 123 controladores. Se arreglan **de a una, con una razón concreta y midiendo antes y después** — nunca de golpe.
- **Con el paginado en el navegador no se puede borrar un `<tr>` a mano:** DataTables guarda sus propios datos y la fila reaparece al cambiar de página. Hay que usar `row('#filaN').remove().draw(false)`; el `false` mantiene la página actual.
- Si una pantalla llega a tener miles de filas, lo que corresponde es paginar de verdad en MySQL con `datatables()->query()`, no volver a `serverSide: true` sobre un array.
- **Al juntar dos valores en una misma celda** (código + nombre, máquina + operario…), el `data` de la columna sigue siendo **uno solo**, así que buscar por el otro deja de encontrar. Hay que darle a esa columna un `render` que devuelva los dos valores cuando `type` es `'filter'` o `'sort'`, y el HTML el resto del tiempo. Pasa igual con el orden: una celda de texto ordena como texto aunque muestre números.

---

## Usuario sin Persona asignada: el error 500 del log del 01/12/2026 (corregido 2026-12-03)

El usuario `extrusion` se pasó la mañana del 01/12 chocando con la pantalla de error: 22 entradas en el log, **todas del mismo usuario**, en 6 pantallas (Reporte de Productos 14 veces, Consulta NV 3, Inv. Entrada/Salida 4, y una vez cada uno Reporte Pendiente x Prod, Reporte Stock BP Pend x Prod y Pesaje a Bodega Prod. Terminado).

**Una sola causa: el usuario no tenía fila en `persona`** (la relación es `hasOne`, por `persona.usuario_id`). De ahí salen dos errores distintos, y conviene conocer los dos porque el patrón se repite.

- **`->send()` NO detiene la ejecución.** `Persona::sucursalFisica()` sí detectaba la falta y devolvía `redirect()->route('inicio')->with('mensaje', ...)->send()`. Eso manda la redirección al navegador **y el código sigue corriendo**, así que el `return` entregaba un `RedirectResponse` a un llamador que esperaba un array: `whereIn()` moría con *"cleanBindings() must be of the type array, object given"*. El aviso que el programador quiso dar nunca se veía. Se comprobó en vivo recorriendo los 104 usuarios con el código anterior: en medio de la salida aparece el HTML del redirect **y detrás** el objeto serializado.
- **`sucFisXUsu($persona)` no comprobaba nada** y con `null` moría en *"Trying to get property 'jefaturasucursalareas' of non-object"*.
- **Quedan otros 6 `redirect()->send()` en el proyecto** (`can()` en `biblioteca.php:70`, `OpDetRegProdTempController`, `OpDetRegProdTempAprobSupController`, `AprobRegProdLoteController`). **No tienen este bug**: ahí el `return` sale del propio controlador y Laravel usa el redirect. No se tocaron.

### Por qué se devuelve `[0]` y no un array vacío

Era la trampa de este arreglo. **`[]` no sirve** porque las llamadas consumen el resultado de tres formas distintas:

| Uso | Con `[]` | Con `[0]` |
|---|---|---|
| `whereIn('sucursal_id', ...)` | `0 = 1` → 0 filas, seguro | `IN (0)` → 0 filas |
| `implode(",", ...)` dentro de `IN ($var)` — **12 llamadas** | `IN ()` → **error de sintaxis MySQL** | `IN (0)` → 0 filas |
| `foreach` + `Sucursal::findOrFail($id)` — **2 llamadas** | no itera, correcto | **`ModelNotFound`** |

Esas dos últimas son el comando de correos de cobranza (`RunEnviarEmailFactxVencer`) y `ReportDeudaClienteSisCob@enviarcorreo`, **las dos en producción**. Por eso:

- **Sin Persona** → aviso + `[0]`. Hoy era un error fatal, no hay comportamiento que preservar, y esas dos llamadas nunca reciben `null` (sus personas vienen de `$emailxlote->personas`).
- **Persona sin jefaturas** → en `sucFisXUsu()` solo se **agrega el aviso** y se devuelve el mismo `[]` de siempre, para no romper los correos de cobranza. En `sucursalFisica()` sí va `[0]`, porque sus dos únicos llamadores llevan el resultado a SQL (`AreaProduccion` y `Dte`) y ninguno lo recorre.

Ese segundo caso **no se detectaba**: `isset($user->persona->jefaturasucursalareas)` sobre una relación vacía devuelve **true** (una Collection vacía no es `null`), así que la pantalla salía vacía sin ninguna explicación.

### El aviso

Función nueva `avisoSucFisFaltante()` en `biblioteca.php`, que usa **`session()->now()` y no `flash()`**: el mensaje debe salir en la pantalla que el usuario está abriendo, no en la siguiente. Lo pinta `resources/views/includes/mensaje`, que ya incluyen **441 vistas**, en `alert-warning`. **En consola se omite** (`runningInConsole()`), porque el comando de cobranza corre por cron y ahí no hay sesión de navegador.

Los mensajes distinguen qué falta: *"El Usuario X no tiene una Persona asignada..."* o *"La Persona Y no tiene asignada la Tabla jefaturaSucursalAreas..."*, los dos terminando en *"Se debe asignar en Menu: Archivos Maestros->Personas"*. (De paso se corrigió el *"Se **bede** asignar"* del mensaje original.)

### Alcance y verificación

`Persona.php` y `biblioteca.php` **existen en la rama de producción y las líneas tocadas eran idénticas allá**, así que el cambio llega con el merge. Medido ejecutando las dos funciones **para los 104 usuarios activos**, con el código nuevo y con el de `HEAD`: **95 idénticos y 9 cambiados** — y esos 9 son exactamente los que antes daban error 500 (`pzalazar`, `afuente`, `SRAZMILIC`, `BSILVA`, `afuentes`, `despacho`, `recepcion`, `bmartinez`, `odespacholp`). Verificado además que el aviso se pinta de verdad renderizando `includes.mensaje`.

**Se quitó también una línea muerta** en `InvEntSalController@consultaindex`: `$arraySucPerUsu` se calculaba llamando a `sucFisXUsu()` y **no se usaba** en el SQL de abajo — reventaba la pantalla para nada.

**Dato que conviene saber:** hay usuarios con **más de una fila en `persona`** (el 99 tiene la 97 *Carlos Lorca* y la 103 *Luciano Torricelli*). Como la relación es `hasOne`, el sistema toma una sola y la otra se ignora en silencio.

---

## Poblar `notaventadetalle.peso` y `totalkilos`: hay DOS caminos al `at_peso` (2026-12-03)

El comando `notaventa:recalcular-totalkilos` solo miraba `acuerdotecnico`, y así **se perdía justo el caso del producto nuevo**. Conviene conocer los dos caminos porque el mismo patrón sirve para cualquier pantalla que necesite el peso unitario.

| Caso | Cómo se reconoce | De dónde sale el peso |
|---|---|---|
| **1 — producto que ya existe** | tiene fila en `acuerdotecnico` por `producto_id` | `acuerdotecnico.at_peso` |
| **2 — producto NUEVO, sin aprobar** | **`producto.tipoprod = 1`**: es un código *genérico* que se sustituye por el definitivo al firmar el acuerdo técnico | `acuerdotecnicotemp.at_peso`, por `notaventadetalle.cotizaciondetalle_id` → `at_cotizaciondetalle_id` |

**El caso 1 manda siempre**: los dos `UPDATE` del temporal van **después** y solo escriben donde el campo sigue en 0. No se pisan: de los **11** productos con `tipoprod = 1`, **ninguno** tiene fila en `acuerdotecnico` — el genérico nunca la tiene.

- **El `JOIN` al temporal no multiplica filas:** ningún `cotizaciondetalle` tiene más de un `acuerdotecnicotemp` activo (2.498 comprobados, todos con exactamente uno).
- Si `cotizaciondetalle_id` es **NULL** (nota de venta hecha sin cotización) el `JOIN` no casa y la línea se queda como está, que es lo correcto.
- Medido en la base local: **2** ítems por el caso 1 (la NV 35465) y **59** por el caso 2, en **39** notas de venta. Simulado con el comando real dentro de una transacción con `ROLLBACK`: las líneas con `peso × cant ≠ kilos` siguen siendo **15, las mismas antes y después** — no se crea ninguna incoherencia nueva.

### Lo que NO se toca, y por qué

- **Solo se escribe donde el campo está en 0 o NULL.** Un peso guardado puede venir de una NV antigua, incluso facturada.
- **Si la línea ya tiene kilos, el peso sale de `totalkilos / cant`**, no del `at_peso` de hoy — así peso y kilos no se contradicen. Son 9 de los 59; en 7 la unidad es **Kgs** y coincide exacto con el temporal.
- **Los otros 2 son un dato malo anterior, no un fallo del comando:** los ítems 23609 y 23610 (NV 9538) tienen `totalkilos = cant` con unidad **Unid** —40.000 kg para 40.000 bolsas—, así que el peso deducido es **1** cuando el temporal dice 0,0194 y 0,0305 (razón 51,68 y 32,82). La regla los deja coherentes con los kilos ya guardados en vez de inventar otros; **corregir esas dos notas de venta es una decisión aparte**.
- **No entra el producto ya aprobado (`tipoprod <> 1`) sin AT definitivo pero con temporal:** son 2 ítems (23676 NV 9565 y 58300 NV 25350) con `at_peso = 1,0000000000` exacto, que huele a valor puesto a mano. Si el producto ya está aprobado y quedó sin acuerdo técnico, es otro problema.
- **No se toca `updated_at`** y todo va **en SQL**, sin cargar modelos: el `memory_limit` del CLI en el hosting es de 32 MB.

**El origen del hueco sigue sin corregir** (ver abajo): esto rellena lo histórico, no evita que vuelva a pasar.

### Por qué el peso nace en 0 (origen, NO corregido)

Diagnosticado con la NV **35465** (ítems 79745 y 79747, producto genérico *Bolsa* 2051 → productos 4550/4551):

- **Al crear la NV desde la cotización, la rama de producción no mira el acuerdo técnico temporal.** Copia el detalle con `attributesToArray()`, y el `cotizaciondetalle` del producto genérico trae `peso = 0` y `totalkilos = 0`. La lectura del temporal (`NotaVentaController@guardar`, `$cotizaciondetalle->acuerdotecnicotempunoauno->at_peso`) **existe solo en la rama del Módulo Producción**: verificado con `git show` contra `master_20261105-03`, `-04` y la vigente `master_20261124-01` — en ninguna aparece.
- **Al aprobar la NV (`aprobstatus = 3`) y crear el producto definitivo, solo se actualiza `producto_id`.** Teniendo `$array_acuerdotecnicotemp` en la mano, no copia peso, totalkilos, `producto_nombre`, largo ni espesor. Por eso el ítem 79745 sigue diciendo `producto_nombre = "Bolsa"` con el producto ya renombrado, y `largo`/`espesor` en **NULL** teniendo `at_largo = 24,300` y `at_espesor = 0,052` en el temporal.
- Ese segundo punto está en **`NotaVentaController@procesar`, que SÍ es de producción** y es el flujo con que se aprueban las notas de venta a diario: tocarlo exige su propio análisis de impacto.

---

## `otitemprogramacion`: las celdas de cantidad y de kilos, en varias líneas (2026-12-03)

Las dos celdas juntadas no cabían en su columna. Ahora se parten:

| Celda | Antes | Ahora |
|---|---|---|
| **Cant ped/env** | `100.000 / 100.000` (17 caracteres) | las dos cifras **una por línea** |
| **Kg ped/env/prog/falta** | `586.872,00 / 5.643,00 / 0,00 / 5.643,00` (**39 caracteres**) | **2 líneas de 2**: arriba lo que viene de la OT (pedido y enviado), abajo lo que se decide aquí (programado y falta) |

Los `<th>` se apilan igual (`Cant / ped / env` y `Kg / ped/env / prog/falta`), así que cada rótulo queda sobre su cifra.

**Medido en el navegador real**, con el peor caso de la base (otdet 18, 586.872,00 kg) y renderizando el `createdRow` de `HEAD` junto al nuevo:

| | ANTES | AHORA | ahorro |
|---|---|---|---|
| Cant ped/env | 130 px | **67 px** | 63 px |
| Kg ped/env/prog/falta | 258 px | **153 px** | 105 px |
| **las dos juntas** | 388 px | **220 px** | **168 px** |
| alto de la fila | 34 px | 46 px | +12 px |

- **Los cinco `<span>` con su `id` y su `valor` siguen intactos** (`kgped`, `kgenvprog`, `kgprog`, `kgfalta`, `kgprodOrig`): el js los lee por id para validar cuánto se puede programar y armar lo que se envía. Verificado con las tres filas reales. El `kgprodOrig` sigue con `display:none` y no se ve.
- `white-space:nowrap` se conserva —impide que un número se parta solo— y **no estorba a los `<br>` explícitos**. Se añadió `line-height:1.2` a las dos celdas para que las líneas no queden separadas.
- El alto de la fila sube 12 px en la prueba aislada, pero en la pantalla real la fila ya la marca el `<textarea>` de observación, que es más alto; y la celda de espesor ya iba en dos líneas.
- Este archivo **no existe en la rama de producción**.

### Y las columnas se estrecharon al contenido (mismo día)

Los anchos se declaran **una sola vez, en `columnDefs`** (lo dice el comentario del archivo). Dos bajaron:

| Columna | Antes | Ahora | Qué marcaba el ancho |
|---|---|---|---|
| **3 — Espesor** | 68 px | **52 px** | **el título**: `Espesor/EspProd` pedía 67 px y el contenido solo 52 |
| **5 — Kg** | 160 px | **153 px** | **el contenido**: el título pide 71 px y la cifra más larga 153 |

- El título del espesor pasó a **`Esp / AT / prod`** en tres líneas (43 px). El `title` del `<th>` conserva el nombre completo, así que no se pierde nada.
- **Se quitó la barra del contenido del espesor** (`aux_text + '/<br>' + ...` → `aux_text + '<br>' + ...`): separadas en dos líneas ya no separaba nada y costaba 3 px. Es lo que permite bajar a 52.
- **Medir el ancho de una celda dentro de una tabla no sirve**: el `<td>` se estira al ancho de su columna, que es el máximo entre el `<th>` y el contenido. La primera medición salió mal por esto. Hay que medir cada texto **suelto**, en un `<span>` con la misma fuente, y sumarle el padding (8 px a cada lado).
- La cifra más larga de la base es **586.872,00** (otdet 18) y es un **dato erróneo**: viene del `at_peso` del producto 4503, inflado ×100. El resto no pasa de 9.642,24. Si ese peso se corrige, la columna podría bajar a ~137 px.
- Ahorro total de las tres columnas respecto a antes de los dos cambios: **456 → 272 px (184 px)**. De esta parte son 23 px (16 del espesor + 7 de los kg). Verificado con los CSS reales del proyecto: **ninguna celda se corta**.

### Y la columna Producto pasó detrás de Prioridad (mismo día)

La columna **Producto** estaba en la posición 13, detrás de Fecha, RUT, Razón Social y OC/NV. Ahora va en la **9**, justo detrás de Prioridad, con el bloque de trabajo de la fila. Fecha, RUT, Razón Social y OC/NV bajan una posición (10, 11, 12 y 13); de la 14 en adelante no cambia nada.

- **Son CUATRO sitios que se corresponden uno a uno** y hay que mover los cuatro: los `<th>` de `encabezadoTabla()`, el array `columns`, los `eq()` de `createdRow` y los `targets` de `columnDefs`. **Un desfase no da ningún error**: simplemente pinta cada cosa en la celda de al lado.
- Los `eq()` que se movieron: Fecha **9 → 10**, OC/NV **12 → 13**, Producto **13 → 9** (ocho `eq()` seguidos, con `name`, `id`, `file{id}` y los tres `aux_obs*` que lee el modal de observaciones). RUT (11) y Razón Social (12) no tienen `eq()`: los pinta DataTables.
- **El ancho viaja con la columna**, no con el índice: Producto se lleva sus 150 px a la 9 y Fecha, Razón Social y OC/NV bajan con los suyos (70, 140 y 85).
- Verificado: **22 `<th>` = 22 entradas en `columns`**, los `eq()` usados pasaron de `0-9, 12, 13, 14, 15, 21` a `0-10, 13, 14, 15, 21`, y `node --check` da sintaxis válida.
- Este archivo **no existe en la rama de producción**.

---

## Convenciones del Código

- Controladores en `app/Http/Controllers/`
- Modelos en `app/Models/`
- Vistas en `resources/views/` (organizadas por módulo)
- Rutas en `routes/web.php`
- Autenticación por middleware `auth` y roles personalizados

---

## Notas de Desarrollo

- El proyecto corre en **Laragon** en entorno local Windows.
- La rama activa de producción se documenta en los nombres de rama git (ej. `master_YYYYMMDD-NN`).
- No hay tests automatizados; las pruebas son manuales en el navegador.
