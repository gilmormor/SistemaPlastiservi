# Módulo Registro por Lote (`regprodlote`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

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

**Permiso de las etiquetas de lote (corregido 2026-11-23):** `etiquetaEtapa()` y `etiquetaBodega()` en `OpDetRegProdTempAprobSupController` exigían el permiso del supervisor y el iframe del modal devolvía "No tienes permisos". Ahora piden **`ver-etiqueta-registro-produccion`**, el mismo que valida `verEtiquetaEtapaConPermiso()` en `general.js`. Esas etiquetas las consultan 7 pantallas ajenas a la aprobación: no pedir dos permisos para mirar una etiqueta.

**OT libre sin NV al aprobar (corregido 2026-11-23):** al aprobar la **última etapa** de una OT libre moría con `Column 'notaventadetalle_id' cannot be null`. `invmovdet_opdetregprod.notaventadetalle_id` admite NULL (se diseñó para esto) pero `invmovdetnvdet.notaventadetalle_id` es **NOT NULL con FK**. Sin NV ya no se inserta en `invmovdetnvdet`; la trazabilidad del lote queda en `invmovdet_opdetregprod`. Con NV, igual que siempre.
