# Entorno de desarrollo — BookManager

> Documento generado en la subtarea **BM-F1-01-A — Preparación del entorno** (2026-12-03).
> Todos los valores indicados como "verificado" fueron comprobados mediante ejecución real en esa fecha.

## 1. Requisitos del entorno

| Componente | Requisito | Uso |
|---|---|---|
| Windows 10/11 | — | Sistema anfitrión |
| PHP | 8.x CLI con la extensión `pdo_mysql` | Ejecución de la aplicación y de las pruebas |
| Docker Desktop | Motor Linux en ejecución | Servidor MySQL aislado |
| Docker Compose | v2 o superior (`docker compose`) | Orquestación del servicio MySQL |
| Git | Cualquier versión reciente | Control de versiones |
| DBeaver (opcional) | Cualquier versión reciente | Cliente gráfico de base de datos |

No hace falta instalar MySQL Server, XAMPP, WAMP ni Laragon en Windows. El cliente `mysql` se usa desde el contenedor.

## 2. Versión de PHP

| Elemento | Valor verificado |
|---|---|
| Versión | PHP 8.3.37 (CLI, ZTS, Visual C++ 2019 x64) |
| Instalación | WinGet (`PHP.PHP.8.3`) en `%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\` |
| php.ini activo | `php.ini` del mismo directorio (ver `php --ini`) |
| extension_dir | `ext` (relativo al directorio de PHP) |
| Drivers PDO | `mysql`, `sqlite` |

## 3. Versión de MySQL

| Elemento | Valor verificado |
|---|---|
| Imagen | `mysql:8.4` (línea LTS) |
| Versión del servidor | 8.4.13 |
| `character_set_server` | `utf8mb4` |
| `collation_server` | `utf8mb4_0900_ai_ci` |
| Charset de `dblibreria` | `utf8mb4` |

## 4. Configuración de Docker Compose

El archivo `compose.yaml` en la raíz del proyecto define **solo** el servicio MySQL. PHP se ejecuta directamente en Windows.

| Elemento | Valor |
|---|---|
| Proyecto Compose | `bookmanager` |
| Servicio | `mysql` |
| Imagen | `mysql:8.4` |
| Política de reinicio | `unless-stopped` |
| Healthcheck | `mysqladmin ping` por TCP a `127.0.0.1` cada 10 s (10 reintentos, 30 s de periodo inicial) |
| Variables | `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, leídas desde `.env` |
| Inicialización SQL | Ninguna. `database/dblibreria.sql` **no** se monta en `docker-entrypoint-initdb.d`. La importación se hace explícitamente en la tarea 1.1. |

Compose rechaza el arranque (`${VAR:?...}`) si faltan las contraseñas o el usuario en `.env`.

Para validar el archivo sin mostrar los valores resueltos, use:

```bash
docker compose config --quiet
```

> No use `docker compose config` sin `--quiet`: imprime las contraseñas resueltas.

## 5. Nombre del contenedor

`bookmanager-mysql`

## 6. Nombre del volumen

`bookmanager_mysql_data`. Es el nombre efectivo, fijado con `name:` para que no dependa del prefijo del proyecto. Está montado en `/var/lib/mysql`.

## 7. Host y puertos

| Elemento | Valor |
|---|---|
| Host | `127.0.0.1` (MySQL **solo** escucha en la interfaz local de Windows) |
| Puerto local | `3307` |
| Puerto interno del contenedor | `3306` |
| Base de datos | `dblibreria` |
| Usuario de aplicación | `bookmanager_app` (privilegios solo sobre `dblibreria.*`) |
| Charset de conexión | `utf8mb4` |

Se usa el puerto 3307 para no chocar con una posible instalación de MySQL en el puerto estándar 3306.

DSN PDO de referencia:

```text
mysql:host=127.0.0.1;port=3307;dbname=dblibreria;charset=utf8mb4
```

## 8. Iniciar MySQL

Desde la raíz de `BookManager/`, con Docker Desktop en ejecución:

```bash
docker compose up -d mysql
```

La primera vez descarga la imagen, crea el volumen e inicializa la base `dblibreria` vacía y el usuario de aplicación.

Si el contenedor ya existe y solo estaba detenido:

```bash
docker compose start mysql
```

## 9. Detener MySQL

```bash
docker compose stop mysql
```

Detener el servicio **no** borra datos: el volumen se conserva.

## 10. Consultar el estado

```bash
docker compose ps
docker compose logs mysql
```

El estado esperado es `Up ... (healthy)` con el puerto `127.0.0.1:3307->3306/tcp`.

Consola MySQL dentro del contenedor, sin escribir la contraseña en el comando:

```bash
docker exec -it bookmanager-mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$MYSQL_USER" dblibreria'
```

Las comillas simples hacen que `$MYSQL_PASSWORD` se resuelva **dentro** del contenedor. No se expande en la terminal de Windows.

## 11. Conexión desde DBeaver

1. *Database → New Database Connection → MySQL*.
2. Server Host: `127.0.0.1`.
3. Port: `3307`.
4. Database: `dblibreria`.
5. Username: `bookmanager_app`.
6. Password: `<MYSQL_PASSWORD de su archivo .env>`.
7. En *Driver properties*, si DBeaver lo solicita, establezca `allowPublicKeyRetrieval=true`. MySQL 8.4 usa `caching_sha2_password` y la conexión local no usa SSL.
8. *Test Connection* y *Finish*.

Para tareas de administración se puede usar el usuario `root` con `<MYSQL_ROOT_PASSWORD>`. La aplicación nunca debe conectarse como `root`.

## 12. Habilitar pdo_mysql

Procedimiento seguido en este equipo (BM-F1-01-A):

1. Localice el `php.ini` activo con `php --ini`.
2. Confirme que existe `ext/php_pdo_mysql.dll` y que `extension_dir` apunta a `ext`.
3. Cree un respaldo **fuera del repositorio**. En este equipo es `php.ini.bak-bookmanager-20261203`, junto al `php.ini` original.
4. Compruebe que no haya otra línea `extension=pdo_mysql` activa.
5. Quite el `;` de la línea existente, sin agregar duplicados:

   ```ini
   extension=pdo_mysql
   ```

   **No** se habilita `mysqli`: el proyecto usa solo PDO.
6. Verifique:

   ```bash
   php -m
   php --ri pdo_mysql
   php -r "print_r(PDO::getAvailableDrivers());"
   ```

> Edite el archivo con un editor que respete los finales de línea CRLF (VS Code, Notepad++). En este equipo el cambio solo eliminó el carácter `;` de la línea 954: el archivo pasó de 75207 a 75206 bytes y se conservaron los CRLF.

## 13. Gestión de credenciales

| Archivo | Versionado | Contenido |
|---|---|---|
| `.env.example` | Sí | Solo placeholders (`cambiar_password_root`, `cambiar_password_app`) |
| `.env` | **No** | Credenciales reales de Docker: root y usuario de aplicación |
| `compose.yaml` | Sí | Solo referencias `${VARIABLE}`, sin contraseñas |
| `config/database.example.php` | Sí | Plantilla de conexión de la aplicación con `'password' => 'YOUR_PASSWORD'` |
| `config/database.local.php` | **No** | Conexión real de la aplicación (`bookmanager_app`, **nunca root**). La leerá `Database.php` (tarea 1.4) |

- Las contraseñas de `.env` se generaron con `random_bytes()` de PHP (48 caracteres hexadecimales cada una) sin mostrarlas en pantalla. Las contraseñas de `root` y de `bookmanager_app` son distintas.
- **Tarea 1.3 (2026-12-03):** `.gitignore` excluye `/.env`, `/.env.local`, `/config/database.local.php`, respaldos, dependencias generadas, logs, carpetas de editores y archivos del sistema operativo. Comprobado con `git check-ignore --no-index`. Las reglas temporales de `.git/info/exclude` (BM-F1-01-A y BM-F1-02) siguen ahí pero ya son redundantes.
- `config/database.local.php` se generó con un script temporal a partir de `MYSQL_DATABASE`, `MYSQL_USER` y `MYSQL_PASSWORD` de `.env`, sin mostrar la contraseña. Los dos archivos de configuración pasan `php -l` y la conexión PDO con `database.local.php` funciona.
- Para crear un entorno nuevo:
  1. Copie `.env.example` como `.env` y reemplace los placeholders **antes** del primer `docker compose up`.
  2. Copie `config/database.example.php` como `config/database.local.php` y ponga en `password` el mismo valor que `MYSQL_PASSWORD`.
- En producción (Alwaysdata) **no** se usa `database.local.php`: la configuración está en un archivo privado fuera de `www/` (`/home/yeilenramos/private/bookmanager/database.php`), indicado por la directiva `bookmanager.config_file` del `php.ini` del sitio (ver la sección 18 y `docs/despliegue-alwaysdata.md`). Hasta la fase 4 se preveía crear `database.local.php` en el servidor de InfinityFree.
- MySQL solo lee las variables `MYSQL_*` al inicializar un volumen vacío. Si cambia las contraseñas en `.env` con el volumen ya creado, el cambio no surte efecto: hay que cambiarlas también dentro de MySQL con `ALTER USER`.
- No ejecute comandos que impriman las variables resueltas, como `docker compose config` sin `--quiet`, `docker inspect` sobre `Config.Env` o `env` dentro del contenedor.

### 13.1 Protección HTTP (`.htaccess`)

| Archivo | Regla | Efecto previsto en Apache 2.4 |
|---|---|---|
| `config/.htaccess` | `Require all denied` | Deniega cualquier petición HTTP a `config/` |
| `.htaccess` (raíz) | `<FilesMatch "^\.">` | Deniega los archivos ocultos: `.env`, `.env.example`, `.gitignore`, `.htaccess` |
| `.htaccess` (raíz) | `<FilesMatch>` para `compose.yaml`, `docker-compose.yml`, `Dockerfile` y `.dockerignore` | Deniega los archivos de Docker |
| `.htaccess` (raíz) | `RedirectMatch 404 /\.git(/\|$)` | Responde 404 para `.git/` y su contenido |
| `.htaccess` (raíz) | `Options -Indexes` | Sin listado de directorios (requiere `AllowOverride Options`; ver `docs/despliegue-alwaysdata.md`, sección 13) |
| `.htaccess` (raíz) | `<FilesMatch>` por extensión y nombre | Deniega `.sql`, `.md`, respaldos (`.bak`, `.old`, `.orig`, `.save`, `.swp`, `~`), logs, scripts, `.ini`, YAML, comprimidos y `database.local.php`/`database.example.php` |
| `models/`, `controllers/`, `includes/`, `database/`, `docs/` | `Require all denied` | Deniega el acceso HTTP a las carpetas internas (tarea 5.1) |
| `views/.htaccess` | Solo un comentario | Las ocho vistas CRUD son puntos de entrada públicos |

- El `.htaccess` raíz **no tiene reglas de enrutamiento** y no afecta a `assets/`, `views/` ni `index.php`.
- **Limitación:** `.htaccess` **solo lo interpreta Apache**. El servidor integrado de PHP (`php -S`) lo ignora, así que en local con `php -S` estas rutas **sí** son accesibles. Su efectividad se comprobará en Apache/Alwaysdata durante el despliegue (tarea 5.5). Por ejemplo, `/config/database.local.php`, `/.env` y `/.git/HEAD` deben responder 403 o 404.
- Los `.htaccess` de `models/`, `controllers/` e `includes/`, vacíos hasta la fase 4, tienen desde la tarea 5.1 `Require all denied`. `.user.ini` (raíz) fija los ajustes de errores y de sesión de la aplicación en PHP FastCGI; `php -S` tampoco lo lee.

## 14. Resultado de la prueba preliminar de conexión

Prueba hecha con un script PHP temporal fuera del repositorio, que se eliminó al terminar. Leyó las credenciales de `.env` sin imprimirlas y usó `PDO::ERRMODE_EXCEPTION`.

| Consulta | Resultado | Después del reinicio |
|---|---|---|
| `SELECT 1` | `1` | `1` |
| `SELECT VERSION()` | `8.4.13` | `8.4.13` |
| `SELECT DATABASE()` | `dblibreria` | `dblibreria` |
| `SELECT CURRENT_USER()` | `bookmanager_app@%` | `bookmanager_app@%` |
| `@@character_set_connection` | `utf8mb4` | `utf8mb4` |
| `SHOW TABLES` | 0 tablas (esperado: el SQL original aún no se ha importado) | 0 tablas |

Persistencia: después de `docker compose restart mysql`, el contenedor era el mismo, no recreado. El healthcheck volvió a `healthy`, el volumen `bookmanager_mysql_data` seguía montado y la base y el usuario seguían existiendo.

Esta prueba verifica el entorno. **No** reemplaza la clase `Database.php` ni la tarea 1.7.

## 15. Advertencias sobre la eliminación de volúmenes

> **Los datos de MySQL viven en el volumen `bookmanager_mysql_data`. Si lo elimina, pierde la base de datos completa.**

Comandos que **destruyen datos**. No los use salvo que quiera empezar de cero a propósito:

```bash
docker compose down -v                       # elimina contenedor Y volumen
docker volume rm bookmanager_mysql_data      # elimina el volumen
docker volume prune / docker system prune --volumes
```

Comandos seguros, que conservan los datos:

```bash
docker compose stop mysql
docker compose start mysql
docker compose restart mysql
docker compose down        # elimina contenedor y red, conserva el volumen
```

Antes de cualquier operación destructiva, haga un respaldo:

```bash
docker exec bookmanager-mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --databases dblibreria' > respaldo-dblibreria.sql
```

El archivo de respaldo no debe versionarse si contiene datos sensibles.

## 16. Bloqueos pendientes

| Bloqueo | Estado | Acción requerida |
|---|---|---|
| Archivo SQL `dblibreria.sql` | **Resuelto de forma provisional** (2026-12-03). El autor entregó una reconstrucción del esquema de referencia (Scribd) con datos sintéticos y autorizó su uso. El archivo original del profesor sigue sin estar disponible | Comparar con el original cuando llegue (`docs/modelo-datos.md`, decisión D1) |
| Importación y análisis del esquema | Completado en BM-F1-01 sobre la reconstrucción | Ver `database/README.md` y `docs/modelo-datos.md` |
| Servidor MySQL | Resuelto | — |
| `pdo_mysql` | Resuelto | — |
| Repositorio Git | Resuelto (rama `feature/project-setup`, sin commits) | — |
| `.gitignore` definitivo | Resuelto en la tarea 1.3 | — |
| Composer (BM-F1-02) | **Descartado.** La arquitectura simplificada no usa Composer (`docs/Plan.md`) | — |
| Verificación de `.htaccess` | Pendiente: requiere Apache | Tarea 5.5 (Alwaysdata) |

## 17. Composer y autoloading PSR-4

> **Sección obsoleta (histórico).** La tarea 1.2 simplificó la arquitectura y descartó Composer: las clases se cargan con `require_once` y `__DIR__`. Se conserva solo como registro de la tarea BM-F1-02.

> Sección añadida en la tarea **BM-F1-02** (2026-12-03). `composer.json` está creado y validado de forma estática, pero **las verificaciones funcionales siguen pendientes** porque Composer no está disponible en el equipo (17.13).

### 17.1 Versión observada de Composer

**No disponible.** `composer --version` falla con "command not found" en Git Bash y en PowerShell. No hay `composer.phar` en el perfil del usuario ni instalaciones en `C:\ProgramData\ComposerSetup`, Chocolatey, Scoop o WinGet.

### 17.2 Requisito mínimo de PHP

`"php": "^8.3"`, es decir, ≥ 8.3.0 y < 9.0.0. El entorno local (PHP 8.3.37) lo cumple. La versión de PHP de InfinityFree se comprobará en la fase de despliegue: si no fuera compatible con `^8.3`, el requisito se revisará con una decisión explícita.

### 17.3 Extensiones necesarias

| Extensión | Para qué | Declarada en `composer.json` | Estado local |
|---|---|---|---|
| `pdo` | Capa de acceso a datos | `ext-pdo: *` | Cargada |
| `pdo_mysql` | Driver MySQL de PDO | `ext-pdo_mysql: *` | Cargada (habilitada en BM-F1-01-A) |
| `mysqli` | No se usa: el proyecto usa solo PDO | No declarada | Deshabilitada |
| `openssl` | La necesita **la herramienta Composer** (instalador y descargas HTTPS), no la aplicación | No se declara: no es requisito de la aplicación | **Deshabilitada** (`;extension=openssl`, línea 952 de `php.ini`) |

### 17.4 Autoloading PSR-4

PSR-4 es el estándar que relaciona un namespace con un directorio. Composer genera `vendor/autoload.php`, que registra un cargador. Cuando el código usa una clase como `BookManager\Models\Tienda`, el cargador quita el prefijo registrado (`BookManager\Models\`), convierte el resto en una ruta y hace `require` de `models/Tienda.php`. Así no hacen falta `require` manuales por cada clase.

Requisitos para que funcione:

- Una clase por archivo.
- El nombre del archivo igual al de la clase, distinguiendo mayúsculas: `Tienda.php` para `class Tienda`. En Windows el sistema de archivos no distingue mayúsculas, pero el hosting Linux sí.
- La declaración `namespace` igual al prefijo de su carpeta.

### 17.5 Mapa de namespaces

| Namespace | Directorio | Sección de `composer.json` |
|---|---|---|
| `BookManager\Config\` | `config/` | `autoload` |
| `BookManager\Core\` | `core/` | `autoload` |
| `BookManager\Entities\` | `entities/` | `autoload` |
| `BookManager\Models\` | `models/` | `autoload` |
| `BookManager\Services\` | `services/` | `autoload` |
| `BookManager\Controllers\` | `controllers/` | `autoload` |
| `BookManager\Validators\` | `validators/` | `autoload` |
| `BookManager\Exceptions\` | `exceptions/` | `autoload` |
| `BookManager\Tests\` | `tests/` | `autoload-dev` (solo desarrollo) |

`views/`, `includes/`, `routes/`, `assets/`, `database/` y `docs/` no tienen namespace: contienen plantillas, recursos o documentación, no clases.

`bootstrap.php` cargará `vendor/autoload.php` en una tarea posterior. Todavía no está implementado.

### 17.6 Comandos de instalación

```bash
composer install --no-interaction
```

Instala las dependencias de `composer.lock` (o resuelve `composer.json` si no hay lock) y genera `vendor/autoload.php`. Hoy el proyecto no tiene paquetes externos: solo requisitos de plataforma.

### 17.7 Regenerar el autoloader

```bash
composer dump-autoload            # desarrollo
composer dump-autoload --optimize # genera un classmap con todas las clases encontradas
```

Con `--optimize`, las clases nuevas o eliminadas no se reflejan hasta que se vuelva a ejecutar.

### 17.8 Validación

```bash
composer validate --strict
composer validate
```

Resultado esperado [Interpretación, sin ejecutar]: `--strict` trata los avisos como errores. Como `composer.json` **no declara licencia** (por instrucción, no se inventa una), es previsible el aviso "No license specified" y un código de salida distinto de 0 en modo estricto. `composer validate` sin `--strict` comprueba la validez estructural.

### 17.9 Requisitos de plataforma

```bash
composer check-platform-reqs
```

Comprueba `php`, `ext-pdo` y `ext-pdo_mysql` contra el PHP activo. **No** use `--ignore-platform-reqs` ni `--ignore-platform-req`.

### 17.10 Tratamiento de `vendor/`

- Composer lo genera. **No se edita a mano.**
- Está excluido temporalmente de Git con `/vendor/` en `.git/info/exclude`. La exclusión definitiva irá en `.gitignore` (tarea 1.3).
- Para el despliegue en InfinityFree **sí** se subirá `vendor/` (ver 17.12).

### 17.11 Tratamiento de `composer.lock`

- Lo genera Composer en el primer `composer install`. **No se crea a mano.**
- **Se versiona** (no está excluido de Git) para fijar versiones reproducibles.
- Hoy todavía no existe, por el bloqueo de 17.13.

### 17.12 Estrategia para producción

InfinityFree no ofrece terminal, así que Composer no se puede ejecutar allí. Las dependencias de producción se generarán **localmente**, en una copia o carpeta de preparación del despliegue, y se subirá `vendor/` junto con la aplicación:

```bash
composer install --no-dev --optimize-autoloader
```

`--no-dev` excluye `autoload-dev` (`BookManager\Tests\`) y los paquetes de desarrollo, como PHPUnit en el futuro. **No** ejecute este comando sobre el entorno de desarrollo, porque elimina las dependencias de desarrollo. Esto no se ha preparado ni ejecutado todavía.

### 17.13 Resultado real de las verificaciones (2026-12-03)

| Verificación | Resultado |
|---|---|
| `composer.json` es JSON válido (`json_decode` con `JSON_THROW_ON_ERROR`) | **Correcto** |
| Nombre del paquete válido y en minúsculas | **Correcto** |
| PHP 8.3.37 cumple `^8.3` (`version_compare`) | **Correcto** |
| `ext-pdo` y `ext-pdo_mysql` declaradas y cargadas | **Correcto** |
| `ext-mysqli` no declarada / 0 paquetes externos | **Correcto** |
| 8 namespaces de producción con su directorio existente | **8/8 correctos** |
| `BookManager\Tests\` solo en `autoload-dev` | **Correcto** |
| `git check-ignore`: `.env`, `config/database.local.php`, `vendor/` | **Ignorados** |
| `git check-ignore`: `composer.json`, `composer.lock` | **No ignorados** (correcto) |
| `composer validate --strict` / `composer validate` | **Pendiente**: Composer no disponible |
| `composer install` / `composer.lock` / `vendor/autoload.php` | **Pendiente** |
| `composer dump-autoload --optimize` | **Pendiente** |
| `composer check-platform-reqs` | **Pendiente** |
| Carga de `ClassLoader`, `getPrefixesPsr4()` y resolución de una clase temporal | **Pendiente** |

**Para desbloquear hace falta autorización explícita para:**

1. Instalar Composer: con el instalador oficial para Windows (`Composer-Setup.exe`, de getcomposer.org) o descargando `composer.phar` y comprobando su checksum SHA-256 publicado.
2. Habilitar `extension=openssl` en el `php.ini` activo, con respaldo previo y el mismo procedimiento usado para `pdo_mysql` (sección 12). El instalador y las descargas de Composer la necesitan.

## 18. Clase `Database` (tarea 1.4)

### 18.1 Responsabilidad

`config/Database.php` administra la conexión PDO de la aplicación. Es la única clase que lee la configuración de la base de datos (`config/database.local.php` en desarrollo o el archivo privado de producción).

| Elemento | Detalle |
|---|---|
| Propiedades privadas | `host` (string), `port` (int), `dbname`, `username`, `password`, `charset` (string), `connection` (`?PDO`, inicialmente `null`) |
| `__construct()` | Carga la configuración con `loadConfig()` (tarea 5.1): el archivo de la directiva `bookmanager.config_file` de `php.ini` si está definida (producción, sin respaldo local si falla), o `__DIR__ . '/database.local.php'` (desarrollo). Valida las seis claves y sus tipos. Ante cualquier fallo lanza `RuntimeException` con un mensaje que no expone rutas ni credenciales |
| `getConnection(): PDO` | Construye `mysql:host=…;port=…;dbname=…;charset=…` y crea el PDO con `ERRMODE_EXCEPTION`, `FETCH_ASSOC` por defecto y `EMULATE_PREPARES = false`. Si ya hay conexión en la instancia, devuelve la misma |
| Errores | No usa `die()`, `exit()` ni `echo`. Las excepciones (`RuntimeException` y `PDOException`) se propagan a las páginas o los controladores |
| Convenciones | `declare(strict_types=1)`, sin namespaces, sin Composer y sin Singleton |

### 18.2 Uso

```php
require_once __DIR__ . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare('SELECT nombre_tienda FROM tiendas WHERE id_tienda = ?');
$stmt->execute([$idTienda]);
$tienda = $stmt->fetch(); // array asociativo o false
```

Ajuste la ruta del `require_once` según la ubicación del archivo. Desde `models/` o `controllers/` sería `__DIR__ . '/../config/Database.php'`. Cada `new Database()` abre su propia conexión al llamar a `getConnection()`. Para reutilizarla, comparta la misma instancia o el mismo objeto PDO.

### 18.3 Resultado de las pruebas (2026-12-03)

Prueba temporal fuera del repositorio (ya eliminada), que usó solo la clase `Database` y consultas con `prepare()` + `execute()`. No se escribió ningún dato.

| Verificación | Resultado |
|---|---|
| `php -l config/Database.php` | Sin errores de sintaxis |
| Instanciación; propiedades privadas y tipadas; métodos públicos `__construct` y `getConnection` | Correcto |
| `getConnection()` devuelve `PDO` (driver `mysql`) | Correcto |
| `ATTR_ERRMODE` / `ATTR_DEFAULT_FETCH_MODE` | `ERRMODE_EXCEPTION` / `FETCH_ASSOC` |
| `ATTR_EMULATE_PREPARES` | `0` (desactivado; con `true` devuelve `1`). Las sentencias preparadas son nativas: los contadores `Com_stmt_prepare` y `Com_stmt_execute` del servidor aumentan con cada consulta |
| `CURRENT_USER()` / `SELECT 1` / `DATABASE()` / charset | `bookmanager_app@%` / `1` / `dblibreria` / `utf8mb4` |
| Tablas en `information_schema` | 11 |
| `tiendas` / `titulos` / `publicadores` | 7 / 18 / 3 |
| Total de registros | 313 (intactos) |
| Consulta preparada con parámetro y `JOIN` (`BU1032`) | Array asociativo: `Algodata Infosystems` |
| Dos llamadas a `getConnection()` en la misma instancia | Mismo objeto PDO |
| Instancias distintas | Conexiones distintas (no es Singleton) |
| Sin `database.local.php`, en una copia aislada | `RuntimeException` con un mensaje claro |
| Fallo de conexión con datos ficticios, en una copia aislada | `PDOException` propagada. El mensaje y la traza **no** contienen la contraseña |
