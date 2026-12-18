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

### Notas importantes CC:
- Un lote (`opdetregprod` con `aprobstatus=2`) está "cubierto" si tiene al menos 1 muestra CC cuya anulación no existe en `ccregistmuestraanul`.
- La tabla de anulaciones se llama `ccregistmuestraanul` (sin underscore antes de "anul").
- **Pendientes R1–R5:** Ver [[requerimientos-reunion-020726]] en memoria.
