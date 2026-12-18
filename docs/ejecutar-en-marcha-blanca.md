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
