# BookManager — Despliegue en Alwaysdata

Guía de la tarea 5.1 para desplegar BookManager en Alwaysdata (Apache 2.4 + PHP en FastCGI + MariaDB). **Nada de esta guía se ha ejecutado todavía en el servidor**: la importación de la base de datos corresponde a la tarea 5.3, la subida a la 5.4 y la verificación de la URL pública a la 5.5.

Convenciones:

- **[Confirmado]**: dato facilitado por el titular de la cuenta.
- **[Documentación]**: dato de la documentación pública de Alwaysdata, pendiente de comprobar en la cuenta.
- **[Pendiente]**: se comprobará durante el despliegue.
- `<ENTRE_ÁNGULOS>`: valor que hay que sustituir. Las contraseñas **nunca** se escriben en los comandos ni en archivos versionados: los comandos de esta guía las piden de forma interactiva.

## 1. Datos del despliegue

| Dato | Valor | Estado |
|---|---|---|
| URL pública | `https://yeilenramos.alwaysdata.net/bookmanager/` | [Confirmado] |
| Directorio de la aplicación | `/home/yeilenramos/www/bookmanager/` | [Confirmado] |
| Configuración privada | `/home/yeilenramos/private/bookmanager/database.php` (fuera de `www/`) | Decisión de la 5.1 |
| Host MySQL/MariaDB | `mysql-yeilenramos.alwaysdata.net` | [Confirmado] |
| Puerto | `3306` | [Confirmado] |
| Base de datos | `yeilenramos_bookmanager` (ya creada) | [Confirmado] |
| Usuario de la base | `yeilenramos_bookmanager` (ya creado) | [Confirmado] |
| Contraseña de la base | La define el titular en el panel. No se solicita ni se versiona | — |
| Charset de conexión | `utf8mb4` | [Confirmado] |
| Host SSH | `ssh-yeilenramos.alwaysdata.net`, puerto 22 | [Documentación] |
| Usuario SSH | `<USUARIO_SSH>` (el que figure en *Remote access > SSH*) | [Pendiente] |
| phpMyAdmin | `https://phpmyadmin.alwaysdata.com/` | [Documentación] |
| Versión de MariaDB | Se consulta con `SELECT VERSION();` (ver 4) | [Pendiente] |
| Versión de PHP | Objetivo: 8.3 (el proyecto requiere PHP 8 y se probó con 8.3.37) | [Pendiente] |

En desarrollo la base sigue siendo `dblibreria` (Docker, `127.0.0.1:3307`). El nombre de la base **no está escrito en ninguna consulta**: sale siempre de la clave `dbname` del archivo de configuración. `database/dblibreria.sql` no contiene `CREATE DATABASE` ni `USE`, así que se importa en la base que se seleccione. Las tablas conservan sus nombres.

## 2. Resumen del procedimiento

**Importación inicial (una sola vez, tarea 5.3):** pasos 3 a 6.
**Primera subida del código (tarea 5.4):** pasos 7 a 12.
**Verificación pública (tarea 5.5):** paso 13.
**Actualizaciones posteriores del código:** paso 14. **No** vuelven a importar la base de datos.

## 3. Panel de Alwaysdata

Secciones del panel que intervienen [Documentación]:

| Sección | Uso |
|---|---|
| *Databases > MySQL* | Base `yeilenramos_bookmanager`, su usuario, host y acceso a phpMyAdmin |
| *Environment > PHP* | Versión de PHP de la cuenta y `php.ini` de la cuenta |
| *Web > Sites* | Sitio que sirve `yeilenramos.alwaysdata.net`; permite gestionar `php.ini` **a nivel de sitio** |
| *Web > Configuration > Apache* | Directivas globales de Apache (no se usan en BookManager) |
| *Remote access > SSH* | Usuario SSH y activación del acceso por contraseña |

## 4. Confirmar la base de datos de destino (antes de importar)

La importación **solo** se hace si la base es la de BookManager y está **vacía**. No se usa `DROP DATABASE`, `DROP TABLE` ni `TRUNCATE`, y nunca se importa sobre una base con tablas.

1. Abra phpMyAdmin desde *Databases > MySQL* e inicie sesión con `yeilenramos_bookmanager` (la contraseña se escribe en el formulario).
2. Seleccione la base `yeilenramos_bookmanager` en el panel izquierdo y, en la pestaña *SQL*, ejecute:

```sql
SELECT DATABASE() AS base, CURRENT_USER() AS usuario, VERSION() AS version, @@version_comment AS servidor;
SELECT COUNT(*) AS tablas FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE();
SELECT ENGINE, SUPPORT FROM information_schema.ENGINES WHERE ENGINE IN ('MyISAM', 'InnoDB');
SHOW VARIABLES LIKE 'sql_mode';
```

| Comprobación | Resultado necesario para continuar |
|---|---|
| `base` | `yeilenramos_bookmanager` |
| `tablas` | `0`. **Si no es 0, deténgase**: no importe ni borre nada y revise qué contiene la base |
| `version` / `servidor` | Anótelos (MariaDB 10.11, 11.4 u 11.8 según la documentación) para el informe |
| `MyISAM` | `SUPPORT` = `YES` o `DEFAULT`. Si fuera `NO` o no apareciera, deténgase: el volcado usa `ENGINE=MyISAM` y, por decisión del proyecto, no se convierte |

### 4.1 Compatibilidad con MariaDB

**Revisión estática, sin prueba real en MariaDB** (no hay una instancia local). La compatibilidad se confirmará en la 5.3 con la importación y en la 5.5 con la aplicación.

- `database/dblibreria.sql` (SHA-256 `39a84ea046b2846799ca372eea39efee88f31bf8c2fcac44654959638342ad37`, sin modificar): 11 `CREATE TABLE … ENGINE=MyISAM DEFAULT CHARSET=latin1` y 313 `INSERT` de una fila. Tipos `varchar`, `int(n)`, `double` y `datetime`, `PRIMARY KEY` y `default NULL`. Sin `CREATE DATABASE`, `USE`, `SET`, `DROP`, `ALTER`, fechas `0000-00-00`, `AUTO_INCREMENT`, `UNSIGNED`, índices adicionales ni sintaxis exclusiva de MySQL 8.
- El archivo está en ISO-8859-1 con finales CRLF. Los datos son ASCII; solo 3 líneas de comentarios de cabecera tienen tildes.
- Las consultas de los modelos son `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `COUNT(*)`, `JOIN` y subconsultas `EXISTS` con parámetros nombrados, sin funciones exclusivas de MySQL.
- La collation por defecto de `latin1` es `latin1_swedish_ci` en MySQL y en MariaDB, así que las comparaciones de identificadores siguen sin distinguir mayúsculas.
- Se mantienen MyISAM, `latin1`, `DOUBLE` y la ausencia de claves foráneas (decisión del proyecto).

## 5. Importar `dblibreria.sql` (solo la primera vez)

Opción A, phpMyAdmin (recomendada):

1. Con `yeilenramos_bookmanager` seleccionada y las comprobaciones de 4 superadas, abra *Importar*.
2. Archivo: `database/dblibreria.sql` desde su copia local del repositorio.
3. *Conjunto de caracteres del archivo*: `iso-8859-1` (el archivo no es UTF-8; los datos son ASCII y no cambian).
4. Formato SQL, sin otras opciones. Pulse *Importar* y espere el mensaje de éxito (el archivo contiene 11 `CREATE TABLE` y 313 `INSERT`).
5. Si aparece un error, **no repita** la importación sobre la base a medio importar: anote el mensaje y revise el estado con las consultas de 6.

Opción B, cliente `mysql` por SSH (sin dejar el volcado dentro de `www/`):

```powershell
# En su equipo (PowerShell), desde la raíz del repositorio. scp pide la contraseña SSH.
ssh <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net "mkdir -p ~/private/bookmanager/importacion && chmod 700 ~/private ~/private/bookmanager ~/private/bookmanager/importacion"
scp .\database\dblibreria.sql <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net:private/bookmanager/importacion/
```

```bash
# En el servidor, por SSH, después de comprobar el paso 4. -p pide la contraseña de la base.
mysql -h mysql-yeilenramos.alwaysdata.net -P 3306 -u yeilenramos_bookmanager -p \
      --default-character-set=latin1 --show-warnings \
      yeilenramos_bookmanager < ~/private/bookmanager/importacion/dblibreria.sql
rm ~/private/bookmanager/importacion/dblibreria.sql
```

## 6. Verificar la importación (11 tablas y 313 registros)

```sql
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME;      -- 11 filas, MyISAM, latin1_swedish_ci

SELECT 'autores' t, COUNT(*) n FROM autores UNION ALL SELECT 'biografias', COUNT(*) FROM biografias
UNION ALL SELECT 'derechos', COUNT(*) FROM derechos UNION ALL SELECT 'descuento', COUNT(*) FROM descuento
UNION ALL SELECT 'detalle_venta', COUNT(*) FROM detalle_venta UNION ALL SELECT 'fotografias', COUNT(*) FROM fotografias
UNION ALL SELECT 'publicadores', COUNT(*) FROM publicadores UNION ALL SELECT 'tiendas', COUNT(*) FROM tiendas
UNION ALL SELECT 'titulo_autor', COUNT(*) FROM titulo_autor UNION ALL SELECT 'titulos', COUNT(*) FROM titulos
UNION ALL SELECT 'ventas', COUNT(*) FROM ventas;

SELECT COUNT(*) total, COUNT(precio) con_precio, ROUND(SUM(precio), 2) suma_precio,
       ROUND(SUM(avance), 2) suma_avance, SUM(total_ventas) suma_ventas FROM titulos;
SELECT MD5(GROUP_CONCAT(id_tienda ORDER BY id_tienda)) FROM tiendas;
SELECT MD5(GROUP_CONCAT(id_titulo ORDER BY id_titulo)) FROM titulos;
```

Valores de referencia, obtenidos en local (MySQL 8.4, base `dblibreria`, 2026-12-03):

| Comprobación | Esperado |
|---|---|
| Registros | autores 22, biografias 6, derechos 86, descuento 4, detalle_venta 112, fotografias 0, publicadores 3, tiendas 7, titulo_autor 25, titulos 18, ventas 30. **Total 313** |
| `titulos` | total 18, con_precio 16, suma_precio 236.57, suma_avance 95400, suma_ventas 97446 |
| MD5 de los identificadores de `tiendas` | `b1654380e1f017efd35ee00a5044ad87` |
| MD5 de los identificadores de `titulos` | `9f60ed90efc865623bf674b7d59aa89d` |

Los valores de `CHECKSUM TABLE` de `docs/Plan.md` se calcularon en MySQL 8.4. En MariaDB pueden diferir aunque los datos sean idénticos, así que **no** se usan como criterio de aceptación en producción.

## 7. Configuración privada de la base de datos

`config/Database.php` busca el archivo de configuración así (cambio de la 5.1):

1. Si `php.ini` define la directiva **`bookmanager.config_file`**, usa **exclusivamente** ese archivo. Si falta, no se puede leer, no devuelve un array o le falta una clave (`host`, `port` entero, `dbname`, `username`, `password`, `charset`), lanza una `RuntimeException` controlada: la página responde 500 con un mensaje genérico y el detalle va al log, **sin** recurrir a `config/database.local.php`.
2. Si la directiva no existe (desarrollo), usa `config/database.local.php`, como hasta ahora.

La directiva se lee con `get_cfg_var()`, que solo consulta `php.ini`: no depende de `HTTP_HOST`, de parámetros GET ni de nada que envíe el visitante, y un `.user.ini` no la puede cambiar.

**Por qué una directiva de `php.ini` y no una variable de entorno.** La documentación de Alwaysdata consultada no describe variables de entorno para las peticiones web de PHP ni el uso de `SetEnv`, y en FastCGI no hay garantía de que lleguen a `getenv()`. En cambio, sí documenta un `php.ini` editable por cuenta (*Environment > PHP*) y por sitio (*Web > Sites*). `BOOKMANAGER_CONFIG_FILE` como variable de entorno se descartó por esa falta de soporte documentado.

Crear el archivo privado, por SSH (la contraseña se escribe **dentro del editor**, nunca en la línea de comandos):

```bash
mkdir -p ~/private/bookmanager
chmod 700 ~/private ~/private/bookmanager
nano ~/private/bookmanager/database.php
chmod 600 ~/private/bookmanager/database.php
```

Contenido (sustituya solo `<CONTRASEÑA_DE_LA_BASE>`):

```php
<?php

return [
    'host' => 'mysql-yeilenramos.alwaysdata.net',
    'port' => 3306,
    'dbname' => 'yeilenramos_bookmanager',
    'username' => 'yeilenramos_bookmanager',
    'password' => '<CONTRASEÑA_DE_LA_BASE>',
    'charset' => 'utf8mb4',
];
```

- `port` debe ser un **entero** (sin comillas).
- Los permisos 600 suponen que PHP se ejecuta con el usuario de la cuenta [Pendiente]. Si la aplicación responde 500 y el log indica que el archivo no se puede leer, revise permisos y propietario antes de abrirlos más.
- **No** suba `config/database.local.php` al servidor ni cree uno dentro de `www/`.

**Alternativa si la directiva no se pudiera definir** (solo si la comprobación de 8 falla): crear `config/database.local.php` directamente en el servidor, dentro de `www/bookmanager/config/`. Riesgos: las credenciales quedan dentro del directorio público y su protección depende por completo de `config/.htaccess` (si Apache dejara de aplicarlo, el archivo PHP se ejecutaría y no mostraría su contenido, pero cualquier copia de respaldo con otra extensión, como `.bak`, sí se descargaría); además, una actualización que reemplace el directorio (paso 14) lo borraría. Por eso es solo un plan B.

## 8. Configuración de PHP

En *Web > Sites*, edite el sitio que sirve `yeilenramos.alwaysdata.net` y, en su campo `php.ini` **del sitio** (no en el de la cuenta), añada:

```ini
display_errors = Off
display_startup_errors = Off
log_errors = On
expose_php = Off
bookmanager.config_file = "/home/yeilenramos/private/bookmanager/database.php"
```

- [Pendiente] Comprobar en el formulario del sitio el nombre exacto del campo y si el sitio de la raíz comparte configuración con `/bookmanager/`.
- `expose_php` y `display_startup_errors` solo se pueden cambiar en `php.ini`; por eso no están en `.user.ini`.
- El repositorio incluye `.user.ini` (se sube con la aplicación), que repite `display_errors = Off` y `log_errors = On`, activa `zend.exception_ignore_args`, y da a la sesión el nombre propio `BOOKMANAGERSID` con `use_strict_mode`, `HttpOnly` y `SameSite=Lax`. PHP-FPM/FastCGI relee `.user.ini` cada 5 minutos como máximo.
- **Versión de PHP.** En *Environment > PHP* seleccione PHP 8.3 si está disponible. Esto afecta a toda la cuenta. La documentación desaconseja gestionar versiones por sitio porque consume más memoria.
- **CLI y web son distintos.** `php -v` por SSH muestra la versión de la línea de comandos, que puede no coincidir con la de la web. La versión web es la seleccionada en el panel. **No** cree `phpinfo.php` ni ningún script de diagnóstico en `www/`.

## 9. Extensión `pdo_mysql`

- [Documentación] El `php.ini` de ejemplo de Alwaysdata la tiene activada.
- Por SSH (solo CLI): `php -m | grep -i pdo_mysql`.
- En la web se comprueba con la propia aplicación: si el dashboard muestra 7 / 18 / 3, `pdo_mysql` funciona. Si responde 500 y el log de PHP dice `could not find driver`, la extensión no está cargada en la versión web.

## 10. Preparar el paquete de despliegue

No se sube el repositorio completo ni se usa `scp -r ./*`. Se sube **solo** la lista permitida, preparada con `deploy/preparar-despliegue.ps1`:

```powershell
# Desde la raíz del repositorio, en su equipo.
powershell -ExecutionPolicy Bypass -File .\deploy\preparar-despliegue.ps1
```

El script:

- copia 28 archivos a una carpeta nueva en el directorio temporal, fuera del repositorio;
- se detiene si falta un archivo de la lista, si el destino ya existe o está dentro del repositorio, si aparece un archivo prohibido o si algún archivo contiene una contraseña de `.env` o de `config/database.local.php` (las compara sin mostrarlas);
- genera un manifiesto SHA-256 junto a la carpeta (formato de `sha256sum`, finales LF), avisa si el repositorio tiene cambios sin commit, y no se conecta al servidor.

Lista permitida:

| Se sube | No se sube |
|---|---|
| `index.php`, `.htaccess`, `.user.ini` | `.git/`, `.env`, `.env.example`, `.gitignore`, `.gitattributes` |
| `config/.htaccess`, `config/Database.php` | `config/database.local.php`, `config/database.example.php` |
| `models/` (3 clases + `.htaccess`) | `database/` (el volcado se importa aparte), `docs/`, `deploy/` |
| `controllers/` (2 clases + `.htaccess`) | `compose.yaml`, `README.md` |
| `includes/` (`csrf.php`, `header.php`, `sidebar.php`, `footer.php`, `.htaccess`) | Marcadores vacíos sin uso: `assets/css/styles.css`, `assets/js/app.js`, `assets/js/validation.js`, `assets/img/logo.png` |
| `views/` (8 vistas + `.htaccess`) | Respaldos, logs, evidencias y scripts de prueba |
| `assets/css/dashboard.css`, `assets/img/favicon.svg` | |

Prepare el paquete desde un estado con commit (rama aprobada), para que el manifiesto corresponda a una versión identificable.

## 11. Primera subida (SCP desde PowerShell)

Requisito: `/home/yeilenramos/www/bookmanager/` **no existe** todavía o está vacío (compruébelo con el paso 12 antes de subir). `ssh` y `scp` piden la contraseña de forma interactiva.

```powershell
$paquete = '<RUTA_DEL_PAQUETE_QUE_INDICA_EL_SCRIPT>'
ssh <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net "ls -la ~/www/bookmanager 2>/dev/null || echo 'no existe'"
# Copia la carpeta del paquete como ~/www/bookmanager (incluye .htaccess y .user.ini) y el manifiesto fuera de www/.
scp -r "$paquete" <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net:www/bookmanager
scp "$paquete.sha256.txt" <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net:private/bookmanager/manifiesto.sha256.txt
```

Después, en el servidor:

```bash
cd ~/www/bookmanager && find . -type f | wc -l      # 28: nada fuera de la lista
sha256sum -c ~/private/bookmanager/manifiesto.sha256.txt   # 28 líneas "OK"
```

Si `scp -r` crea `www/bookmanager/<nombre-del-paquete>/` (porque `bookmanager` ya existía), mueva el contenido o, mejor, borre esa subcarpeta recién subida y repita con el destino inexistente.

## 12. Archivos privados que ya pudieran estar en el servidor

Antes de la primera subida y después de cada actualización, por SSH (solo lista, no borra):

```bash
find ~/www \( -name '.env*' -o -name 'database.local.php' -o -name 'database.example.php' -o -name '*.sql' \
  -o -name '*.md' -o -name '.git' -o -name 'compose.yaml' -o -name 'docker-compose.yml' -o -name 'phpinfo.php' \
  -o -name '*.bak' -o -name '*.old' -o -name '*.zip' -o -name '*.tar*' -o -name '*.log' -o -name '*.ps1' \) -print
find ~/www/bookmanager -type f | sort
```

Revise el resultado. Cada archivo que sobre se elimina **uno a uno**, después de confirmar qué es, con `rm -i <ruta>` (y `rm -ri` para un directorio como `.git`). Si alguno contenía credenciales, cámbielas también en el panel.

## 13. Verificación pública (tarea 5.5)

Desde PowerShell, sin credenciales (`-SkipHttpErrorCheck` requiere PowerShell 7):

```powershell
$base = 'https://yeilenramos.alwaysdata.net/bookmanager/'
$rutas = 'index.php', 'views/tiendas/index.php', 'views/titulos/index.php', 'views/tiendas/crear.php', 'views/titulos/crear.php',
         'assets/css/dashboard.css', 'assets/img/favicon.svg',                               # esperado 200
         'config/Database.php', 'config/database.local.php', '.env', '.htaccess', '.user.ini', '.git/HEAD',
         'models/Titulo.php', 'controllers/TituloController.php', 'includes/header.php',
         'database/dblibreria.sql', 'docs/Plan.md', 'compose.yaml', 'assets/', 'views/'       # esperado 403 o 404
foreach ($r in $rutas) {
    $resp = Invoke-WebRequest -Uri ($base + $r) -Method Head -SkipHttpErrorCheck -MaximumRedirection 0
    '{0}  {1}' -f $resp.StatusCode, $r
}
```

Además, en el navegador: dashboard con 7 / 18 / 3, estilos y favicon, los dos CRUD con un registro **temporal** (crear, editar, eliminar), el selector de editoriales, el mensaje tras cada redirección 303, el rechazo de un precio negativo y la ausencia de `X-Powered-By` en las cabeceras.

Las reglas de `.htaccess` **no se han probado en Apache** (en local se usó `php -S`, que no lo interpreta). `Options -Indexes` requiere que el hosting permita `Options` en `.htaccess`. Si todo el sitio responde 500 y el log de Apache dice `Options not allowed here`, quite esa línea del `.htaccess` raíz y compruebe el listado de `assets/` y `views/` de otra forma.

## 14. Actualizaciones del código (sin tocar la base de datos)

1. Prepare un paquete nuevo con el script (paso 10).
2. Súbalo a una carpeta de preparación fuera de `www/`:

```powershell
scp -r "$paquete" <USUARIO_SSH>@ssh-yeilenramos.alwaysdata.net:private/bookmanager/nueva
```

3. En el servidor, guarde la versión actual y cambie de carpeta. Así se eliminan también los archivos que ya no forman parte de la aplicación:

```bash
fecha=$(date +%Y%m%d-%H%M%S)
mkdir -p ~/private/bookmanager/versiones
mv ~/www/bookmanager ~/private/bookmanager/versiones/bookmanager-$fecha
mv ~/private/bookmanager/nueva ~/www/bookmanager
```

4. Suba el manifiesto nuevo a `~/private/bookmanager/manifiesto.sha256.txt` y repita las comprobaciones de 11 (número de archivos y `sha256sum -c`), 12 y 13.

La configuración privada (`~/private/bookmanager/database.php`) y la directiva de `php.ini` **no cambian** en una actualización. La base de datos no se reimporta: contiene los datos introducidos desde la aplicación.

## 15. Conservación de credenciales

- La contraseña de la base solo vive en el panel de Alwaysdata y en `~/private/bookmanager/database.php` (permisos 600).
- No la escriba en comandos, capturas, el PDF, `README.md`, issues ni commits. Las contraseñas de desarrollo (`.env`, `config/database.local.php`) son distintas y no se suben.
- Revisión del historial de Git (5.1): ninguna contraseña local aparece en los 26 commits revisados, y `.env` y `config/database.local.php` nunca se han versionado.
- Si sospecha una exposición, cambie la contraseña en *Databases > MySQL* y actualice el archivo privado.

## 16. Logs

| Log | Ruta [Documentación] |
|---|---|
| PHP | `/home/yeilenramos/admin/logs/php/php.log` (la ruta efectiva es la de `error_log` en el `php.ini` de la cuenta, de solo lectura en `/home/yeilenramos/admin/config/php/php.ini`) |
| Apache | `/home/yeilenramos/admin/logs/apache/apache.log` |

```bash
tail -n 50 ~/admin/logs/php/php.log
tail -n 50 ~/admin/logs/apache/apache.log
```

BookManager registra con `error_log()` el mensaje de la excepción y la página que falló (por ejemplo `views/titulos/index.php: …`). Los mensajes de `Database` no incluyen rutas ni valores. Los de PDO pueden incluir el usuario y el host (por ejemplo, `Access denied for user …`), **nunca** la contraseña. El log no es público.

## 17. Diagnóstico de errores 500

| Mensaje en el log | Causa probable | Acción |
|---|---|---|
| `could not find driver` | `pdo_mysql` no cargado en la versión web | Revisar la versión y las extensiones en *Environment > PHP* |
| `No se encontró el archivo de configuración config/database.local.php` | La directiva `bookmanager.config_file` no llega a PHP | Revisar el `php.ini` del sitio (paso 8) |
| `No se encontró o no se puede leer el archivo … bookmanager.config_file` | Ruta incorrecta o permisos | Revisar la ruta y los permisos (paso 7) |
| `La configuración … no es válida: revise la clave "…"` | Falta una clave o el tipo es incorrecto (por ejemplo, `port` entre comillas) | Corregir el archivo privado |
| `SQLSTATE[HY000] [1045]` | Usuario o contraseña incorrectos | Revisar el archivo privado y el panel |
| `SQLSTATE[HY000] [2002]` | Host o puerto incorrectos | `mysql-yeilenramos.alwaysdata.net:3306` |
| `SQLSTATE[HY000] [1049]` | Base inexistente | `yeilenramos_bookmanager` |
| `SQLSTATE[42S02]` | Tabla inexistente: la base no está importada | Paso 4 a 6 |
| 500 sin mensaje de PHP; el log de Apache dice `… not allowed here` | Directiva de `.htaccess` no permitida | Ver la nota de `Options -Indexes` en 13 |

El visitante solo ve un mensaje genérico ("No se pudieron cargar los datos…") y el código 500. Se comprobó en local que no se muestran SQL, trazas, rutas ni credenciales.

## 18. Copia de seguridad

Antes de cualquier operación delicada, por SSH (`-p` pide la contraseña; la copia queda fuera de `www/`):

```bash
mkdir -p ~/private/bookmanager/respaldos && chmod 700 ~/private/bookmanager/respaldos
mysqldump -h mysql-yeilenramos.alwaysdata.net -P 3306 -u yeilenramos_bookmanager -p \
          yeilenramos_bookmanager > ~/private/bookmanager/respaldos/bookmanager-$(date +%Y%m%d-%H%M%S).sql
chmod 600 ~/private/bookmanager/respaldos/*.sql
```

Para guardar una copia en su equipo, descárguela con `scp` a una carpeta **fuera del repositorio** (por ejemplo `../respaldos/`). [Pendiente] Revisar en el panel si la cuenta tiene copias automáticas y cómo se restauran.

## 19. Vuelta atrás

- **Código:** intercambie las carpetas del paso 14:

```bash
mv ~/www/bookmanager ~/private/bookmanager/versiones/bookmanager-fallida-$(date +%Y%m%d-%H%M%S)
mv ~/private/bookmanager/versiones/bookmanager-<FECHA_ANTERIOR> ~/www/bookmanager
```

- **Base de datos:** no se borran tablas en la base en uso. Si hiciera falta restaurar una copia, se crea una base **nueva y vacía** en *Databases > MySQL*, se importa allí la copia (pasos 4 a 6) y se cambia `dbname` en el archivo privado. La base anterior se conserva hasta confirmar que todo funciona.

## 20. Seguridad: lo que BookManager protege y lo que no

- **No hay autenticación ni control de acceso.** Cualquier persona con la URL puede ver, crear, editar y eliminar tiendas y títulos (las eliminaciones con referencias siguen bloqueadas).
- **CSRF no es autenticación.** El token impide que otra web envíe formularios en nombre de un visitante, pero no impide que un visitante use los formularios directamente.
- Protecciones activas: consultas preparadas (inyección SQL), `htmlspecialchars` en toda salida (XSS), escrituras solo por POST con token CSRF y `hash_equals`, validación en el servidor, errores sin detalles internos.
- **Autenticación HTTP del hosting (evaluada, no activada).** Apache admite `AuthType Basic` en `.htaccess` con un archivo `.htpasswd` fuera de `www/`. Protegería todo el sitio con un usuario y una contraseña, pero también impediría que el evaluador abra la URL sin credenciales, y solo es segura sobre HTTPS. Se deja como opción para después de la evaluación. [Pendiente] Comprobar si el panel ofrece una restricción de acceso propia.
- **Cookie de sesión.** `BOOKMANAGERSID`, `HttpOnly`, `SameSite=Lax`, modo estricto. Dos ajustes quedan comentados en `.user.ini` hasta verificarlos en producción:
  - `session.cookie_secure = 1`: solo cuando el sitio fuerce HTTPS. Con HTTP la cookie no se enviaría y todos los formularios fallarían por CSRF.
  - `session.cookie_path = /bookmanager/`: limita la cookie a la aplicación. El nombre propio de la sesión ya evita compartirla con otras aplicaciones del dominio.

## 21. Estado de la 5.1

| Elemento | Estado |
|---|---|
| `Database.php` con `bookmanager.config_file` y validación estricta | Implementado y verificado en local |
| `.htaccess` (raíz, `config/`, `models/`, `controllers/`, `includes/`, `database/`, `docs/`) y `.user.ini` | Implementado. **No verificado en Apache** (pendiente en la 5.5) |
| `sprintf('%.17h')` en `Titulo::doubleParam` | Implementado y verificado en local, también con coma decimal |
| Paquete de despliegue con lista permitida | Implementado y verificado en local |
| Compatibilidad con MariaDB | Solo revisión estática (pendiente en la 5.3 y la 5.5) |
| Importación, subida, `php.ini` del sitio y URL pública | Pendiente en producción (5.3 a 5.5) |
