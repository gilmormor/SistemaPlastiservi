# Ejecutar en Marcha Blanca: usuarios por etapa

**Forma recomendada: el seeder** `database/seeds/UsuariosEtapasProduccionSeeder.php`.
Queda versionado en el repositorio, toma las credenciales del `.env` del sitio y se puede
repetir sin riesgo. El script `.sql` equivalente queda como alternativa si no se puede usar
artisan.

---

## Antes de empezar

1. **El usuario `mezclas` debe existir en marcha blanca.** El seeder copia su clave para los
   usuarios nuevos. Si no existe, avisa y no crea esos usuarios; hay que crearlo primero
   desde la pantalla de usuarios.
2. **Revisar las constantes del seeder**: hoy `SUCURSAL = 'Santa Ester'` y `AREA = 'Bolsas'`.
3. **No reemplaza nada**: lo que ya exista se respeta e informa.

---

## Procedimiento en la terminal SSH

```bash
cd ~/RUTA_DEL_SITIO_PLZ
alias php='/opt/cpanel/ea-php72/root/usr/bin/php'
grep DB_DATABASE .env
```

> El alias es obligatorio: el php por defecto del servidor es 8.x e incompatible con Laravel 6.

### 1. Traer el seeder

```bash
git pull
composer dump-autoload
```

`composer dump-autoload` es necesario para que artisan encuentre la clase nueva.

### 2. Ejecutar

```bash
php artisan db:seed --class=UsuariosEtapasProduccionSeeder --force
```

La salida dice, línea por línea, qué creó y qué ya existía.

### 3. Comprobar

Entrar a **https://plz.plastiservi.cl** con uno de los usuarios nuevos y confirmar que ve su
etapa en Registro de Producción.

---

## Alternativa sin artisan

Si por alguna razón no se puede usar artisan, el mismo contenido está en
`docs/usuarios-etapas-produccion.sql`, con respaldo y ensayo previo:

```bash
mysql -u USUARIO -p BASE < ~/usuarios-etapas-produccion.sql
```

Conviene respaldar antes las tablas que se tocan:

```bash
mysqldump -u USUARIO -p BASE rol usuario usuario_rol persona personaetapaprod > ~/respaldo_usuarios_$(date +%F).sql
```

---

## Después, en producción

El mismo procedimiento, cambiando la carpeta del sitio. Allá el rol **Etapas de Produccion**
probablemente no exista todavía: el seeder lo crea.

---

# Comprobar si hay que corregir nombres y acentos

El renombre a **Proceso Intermedio** y las letras acentuadas de los parámetros de
calidad viajan en los seeders, pero los seeders **solo insertan lo que falta**: en una
base ya sembrada no corrigen nada. La de marcha blanca del servidor se sembró el
30/11/2026, así que probablemente haga falta corregirla a mano.

## 1. Comprobar (no cambia nada)

En la sesión SSH, dentro de la carpeta del sitio de marcha blanca:

```bash
cd ~/RUTA_DEL_SITIO_PLZ

BD=$(grep '^DB_DATABASE=' .env | cut -d= -f2 | tr -d '"'"'"' ')
US=$(grep '^DB_USERNAME=' .env | cut -d= -f2 | tr -d '"'"'"' ')
echo "Base: $BD   Usuario: $US"

mysql -u "$US" -p "$BD" --default-character-set=utf8mb4 -e "
SELECT 'menu' t, id, nombre FROM menu WHERE url LIKE 'etapaexterna%'
UNION ALL
SELECT 'permiso', id, nombre FROM permiso WHERE slug LIKE '%-etapa-externa' OR slug LIKE '%-proceso-intermedio';
SELECT id, nombre, etiqueta FROM ccparam WHERE id IN (9,10,12);
SELECT id, nombre FROM operario WHERE id = 2;"
```

Cómo leer el resultado:

- **Sin filas de menú ni de permiso** → la base no tiene sembrado este módulo. No hay
  nada que corregir: el seeder insertará con el nombre nuevo.
- **Filas que dicen "Etapa Externa"** → hay que corregir.
- **Filas que ya dicen "Proceso Intermedio"** → ya está corregido, no hacer nada.
- En `ccparam`, si se ve un signo de interrogación o un rombo dentro de
  «Part?culas» o «Pigmentaci?n», el texto está dañado y hay que corregirlo.

## 2. Corregir (solo si el paso 1 mostró los nombres viejos)

Subir `docs/updates-proceso-intermedio.sql` a la carpeta personal del servidor y:

```bash
mysql -u "$US" -p "$BD" --default-character-set=utf8mb4 < ~/updates-proceso-intermedio.sql
```

Después repetir el comando del paso 1: debe mostrar los nombres nuevos y los acentos
correctos. Los UPDATE se pueden repetir sin consecuencias.

**Importante:** usar siempre `--default-character-set=utf8mb4`. Sin eso, los acentos
entran dañados otra vez y el problema se repite.
