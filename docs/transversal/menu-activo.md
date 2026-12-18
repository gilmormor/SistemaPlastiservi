# El menú activo (`getMenuActivo`)

> Extraído de CLAUDE.md el 04/12/2026. Historial y detalle del módulo; las reglas generales siguen en CLAUDE.md.

## El menú activo se marca por la URL (y qué hacer si eso no basta)

`getMenuActivo($ruta)` en `app/Helpers/biblioteca.php` compara la URL del navegador con la url del menú: `request()->is($ruta) || request()->is($ruta.'/*')`. **Corre para cada ítem del menú en todas las pantallas**, así que cualquier cambio ahí se nota en todo el sistema — verificarlo evaluando los menús (`SELECT url FROM menu`) con el código nuevo y el anterior, y comparando.

El problema aparece cuando **una pantalla se abre desde dos menús distintos**: "Registrar Produccion x Lote" deriva al registro de siempre (`opdetregprodtemp/…`), así que se encendía "Registro de Produccion", el menú por el que el operario **no** entró.

- **Solución aplicada (2026-11-30, commit `72aa0364`)**: `RegProdLoteController` ya deja una marca en sesión al derivar (`regprodlote_lote_id` / `regprodlote_edit`), y además la usa para devolver al operario a su pantalla al guardar. `getMenuActivo()` la consulta: si la URL es de `opdetregprodtemp` y existe la marca, enciende `regprodlote`. **Fuera de ese caso se comporta igual que antes.**
- **`opdetregprodtemp/index01` suelta esas marcas**: entrar ahí es entrar por el camino de siempre. Sin eso el menú se quedaba encendido en el equivocado **y** el selector de lotes de origen seguía fijado en un solo lote.
- **Por qué no se cambió la URL**, que es la otra vía: el flujo toca **cinco** rutas de `opdetregprodtemp` (`crearini`, `crear`, `guardar`, `editar`, `actualizar`) y el `action` del formulario apunta fijo a `actualizar_opdetregprodtemp`. Duplicarlas todas para un tema visual es tocar el núcleo del registro de producción, y si una sola se queda apuntando a la vieja el menú salta igual a mitad del flujo.
