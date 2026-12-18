# Módulo Asistente IA (en desarrollo)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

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
