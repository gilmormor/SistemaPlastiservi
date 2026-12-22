# Módulo CC — Control de Calidad (en desarrollo)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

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

### Reglas de bloqueo del despacho (22/12/2026)

El punto unico de la validacion CC en despacho es `CcValidacion::verificarCadenaDespacho($loteId)`.
La usan 5 pantallas: `despachosol/form`, `despachosol/formedit`, `despachoord/form`,
`despachoord/formedit` y `ReportCcLoteController`.

- **Un rechazo desbloqueado cubre la etapa.** Si una muestra en `status = 3` tiene fila en
  `ccregistmuestra_desbloqueo`, esa etapa deja de bloquear. El desbloqueo se evalua **antes**
  que la falta de muestra valida: una muestra rechazada nunca cuenta como valida, asi que si se
  mirara la validez primero el lote caia en "falta muestra" y el desbloqueo **no servia de nada**
  (medido con el lote 2-2-8 el 22/12/2026: `bloqueado=true`, `sin_muestra=true`, con su
  `ids_desbloqueados` ya poblado). Mismo orden en `ReportCcLoteController::buildLoteRow()`.
- **Una muestra solo vale si la aprobo el supervisor** (`sta_env = 2`). Por eso cambiar el status
  a mano al editar no habilita nada por si solo: el camino sigue pasando por el supervisor.

### El check "Aprobado con observaciones"

- `CcRegistMuestraDet::evaluar()` devuelve **solo 1 o 3**. El status 2 no sale nunca del calculo:
  es una decision de quien registra, con observacion obligatoria.
- **El check manda sobre el calculo**, tambien cuando hay parametros fuera de rango (decidido el
  22/12/2026): ese es justamente su caso de uso, porque si todo cumple no hay nada que observar.
- Al editar, el check se deduce de `status == 2`. Si el servidor no guardara el 2, el check
  aparece desmarcado al reabrir y se pierde la intencion.
- **El `step` del input numerico se arma con los decimales que el rango NECESITA**, no con los
  configurados en `ccparam.decimales`. El espesor viene del AT con 3 decimales y el parametro
  esta configurado en 2: con `step="0.01"` el navegador tomaba el valor guardado como base y
  rechazaba la edicion ("los dos valores validos mas cercanos son 0,045 y 0,055"). El valor ya
  guardado entra en la cuenta de `CcTolerancia::decimalesNecesarios()`.

### Notas importantes CC:
- Un lote (`opdetregprod` con `aprobstatus=2`) está "cubierto" si tiene al menos 1 muestra CC cuya anulación no existe en `ccregistmuestraanul`.
- La tabla de anulaciones se llama `ccregistmuestraanul` (sin underscore antes de "anul").
- **Pendientes R1–R5:** Ver [[requerimientos-reunion-020726]] en memoria.
