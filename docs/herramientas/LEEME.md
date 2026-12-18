# Herramientas de documentación

## generar-manual.js

Arma el PDF de un manual de usuario a partir de sus archivos HTML.

```
node docs/herramientas/generar-manual.js produccion
node docs/herramientas/generar-manual.js despacho
```

Concatena las partes (`00-cabecera.html`, `01-…`, …) en `manual.html` y lo imprime a
PDF con Chrome en segundo plano, con el encabezado y el pie de página de cada manual.

### Qué hace falta

- **Chrome** instalado. Si no está en `C:/Program Files/Google/Chrome/Application/chrome.exe`,
  cambiar la constante `CHROME` del script.
- **puppeteer-core**, que no está en las dependencias del proyecto:

```
npm install puppeteer-core --no-save
```

El `--no-save` es a proposito: no se toca el `package.json` del proyecto, porque
esta dependencia solo sirve para armar los manuales. Hay que repetirlo si alguien
borra `node_modules`.

El comando se ejecuta **desde la raiz del proyecto**, igual que el script: Node busca
el modulo junto al archivo, no en la carpeta donde uno esta parado.

### Dónde están los manuales

En `docs/manual-produccion/` y `docs/manual-despacho/`, **fuera del control de versiones**
(ver `.gitignore`): sus capturas llevan datos reales de clientes y el repositorio es público.
Por eso este script sí se versiona y los manuales no.

### Para editarlos

Editar el archivo HTML de la parte que corresponda y volver a ejecutar el script. No editar
`manual.html`: se regenera en cada ejecución y los cambios se pierden.
