# BookManager — Plan del proyecto

**Sistema de gestión de librería** · Proyecto académico individual
PHP 8.x (POO) · PDO · MySQL · Bootstrap 5 · Git/GitHub · Alwaysdata

> **Versión 2.0 (2026-12-03): arquitectura simplificada.** Sustituye al plan 1.0, que proponía MVC con servicios, entidades, validadores, excepciones, router propio, Composer y PHPUnit. Esa complejidad no es necesaria para cumplir los requerimientos ni la rúbrica de 20 puntos. El plan 1.0 se conserva fuera del repositorio en `../respaldos/Plan.original-2026-12-03.md`.

---

## 1. Objetivo

Construir una aplicación web con un dashboard y dos CRUD completos, **tiendas** y **títulos**, sobre la base de datos `dblibreria`. El formulario de títulos tiene un selector de editoriales (`publicadores`). La aplicación se publica en Alwaysdata (hasta la fase 4 se preveía InfinityFree).

El objetivo es **cumplir los requerimientos y la rúbrica del profesor** con código claro y seguro, sin sobreingeniería.

## 2. Arquitectura

MVC sencillo en PHP puro, sin frameworks ni Composer.

| Capa | Ubicación | Responsabilidad |
|---|---|---|
| Configuración | `config/` | Conexión PDO y credenciales |
| Modelos | `models/` | Clases con propiedades privadas, constructor y métodos CRUD con consultas preparadas |
| Controladores | `controllers/` | Recibir formularios, validar, llamar a los modelos, gestionar errores y redirecciones |
| Vistas | `views/` | Tablas y formularios con Bootstrap 5 |
| Plantilla | `includes/` | Cabecera, menú lateral y pie comunes |

**Flujo de una petición:**

```text
Navegador → views/<modulo>/<accion>.php → Controller → Modelo → Database (PDO) → MySQL
                         ↑                                                         |
                         └───────────── datos / errores / redirección ─────────────┘
```

Cada vista incluye su controlador con `require_once __DIR__ . '/...'`. No hay router ni autoloader: las clases se cargan con `require_once` y rutas basadas en `__DIR__`.

Fuera del alcance, por decisión del autor: Composer, PHPUnit, capa de servicios, entidades separadas, validadores separados, excepciones personalizadas y router propio.

## 3. Estructura del proyecto

```text
BookManager/
├── assets/
│   ├── css/
│   ├── js/
│   ├── img/
│   └── vendor/            ← plantilla Bootstrap 5 (p. ej. AdminLTE)
├── config/
│   ├── Database.php
│   ├── database.example.php   ← plantilla de credenciales (versionada)
│   └── database.local.php     ← credenciales reales (NO versionada)
├── models/
│   ├── Tienda.php
│   ├── Titulo.php
│   └── Publicador.php
├── controllers/
│   ├── TiendaController.php
│   └── TituloController.php
├── views/
│   ├── tiendas/  index.php · crear.php · editar.php · eliminar.php
│   └── titulos/  index.php · crear.php · editar.php · eliminar.php
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   ├── footer.php
│   └── csrf.php      (generateCsrfToken / validateCsrfToken)
├── database/
│   ├── dblibreria.sql
│   └── README.md
├── docs/
│   ├── Plan.md
│   ├── modelo-datos.md
│   ├── entorno-desarrollo.md
│   ├── despliegue-alwaysdata.md
│   └── evidencias/
├── deploy/
│   └── preparar-despliegue.ps1  ← paquete de despliegue con lista permitida (no se sube)
├── .env / .env.example    ← credenciales de Docker (MySQL local)
├── .gitignore
├── .htaccess
├── .user.ini              ← ajustes de PHP de la aplicación (errores y sesión)
├── compose.yaml           ← MySQL 8.4 local (solo desarrollo)
├── index.php              ← dashboard / página de inicio
└── README.md
```

## 4. Responsabilidades de las clases

| Clase | Responsabilidad |
|---|---|
| `Database` | **Implementada (1.4).** Lee `config/database.local.php` en el constructor y `getConnection()` devuelve un PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, sin emulación de sentencias preparadas, `utf8mb4`), reutilizado dentro de la misma instancia. No captura excepciones: las gestionan los controladores. Uso: `require_once __DIR__ . '/../config/Database.php'; $db = (new Database())->getConnection();` |
| `Tienda` | **Implementada (2.1).** CRUD de la tabla `tiendas` con consultas preparadas y parámetros nombrados. Recibe el PDO por el constructor (`new Tienda($db)`) y no crea su propia conexión. Tiene 8 propiedades privadas, una por columna real (`idTienda`, `nombreTienda`, `direccTienda`, `ciudad`, `estado`, `pais`, `codPostal`, `terminos`), que se asignan con un método privado antes de `create()`/`update()`. Métodos: `getAll()` (ordenado por nombre), `getById()` (o `null`), `create()` (con el `id_tienda` manual), `update()` (no cambia la PK), `delete()` (`false` si no existe o tiene referencias), `exists()` y `hasReferences()` (comprueba `ventas`, `descuento` y `detalle_venta`). Ver la sección 4.1 |
| `Titulo` | **Implementado (3.2).** CRUD de la tabla `titulos` con consultas preparadas y parámetros nombrados. Recibe el PDO por el constructor (`new Titulo($db)`). Tiene 10 propiedades privadas tipadas, una por columna (`precio` y `avance` `?float`, `totalVentas` `?int`, `contrato` `string`). Métodos: `getAll()` (con `LEFT JOIN publicadores` para `nombre_pub`, ordenado por título), `getById()`, `create()`, `update()` (no cambia la PK, sí el publicador), `delete()`, `exists()` y `hasReferences()`. Ver la sección 4.9 |
| `Publicador` | **Implementado (3.1).** Solo consulta la tabla `publicadores` (`id_pub`, `nombre_pub`, `ciudad`, `estado`). Recibe el PDO por el constructor (`new Publicador($db)`). `getAll()` devuelve los publicadores ordenados por `nombre_pub`, para el selector de los formularios de títulos. `getById()` devuelve el publicador o `null`, para comprobar en el servidor que el `id_pub` elegido existe (no hay FK). Ver la sección 4.8 |
| `TiendaController` | **Implementado (2.2).** Recibe un `Tienda` por el constructor (`new TiendaController(new Tienda($db))`), valida y normaliza los datos, coordina el CRUD y devuelve `['success', 'message', 'errors']`. No ejecuta SQL, no genera HTML y no lee `$_POST`/`$_GET`. Ver la sección 4.2 |
| `TituloController` | **Implementado (3.3).** Recibe `Titulo` y `Publicador` por el constructor (`new TituloController(new Titulo($db), new Publicador($db))`). Valida y normaliza los datos, comprueba que el publicador exista, coordina el CRUD y devuelve `['success', 'message', 'errors']`, igual que `TiendaController`. No ejecuta SQL, no genera HTML y no lee `$_POST`/`$_GET`. Ver la sección 4.10 |

Las vistas solo muestran datos. Nunca ejecutan SQL.

### 4.1 Modelo `Tienda`: uso, pruebas y límites

```php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Tienda.php';

$db = (new Database())->getConnection();
$tienda = new Tienda($db);   // la conexión se inyecta por el constructor
$tiendas = $tienda->getAll();
```

- **Pruebas (2026-12-03):** prueba temporal con la clase `Database`, ya eliminada. Dio 21/21 PASS:
  - `getAll()` devuelve 7 tiendas ordenadas por nombre.
  - `getById()` y `exists()` funcionan con IDs existentes e inexistentes.
  - Ciclo completo de crear, leer, editar (también con los mismos datos) y eliminar sobre la tienda de prueba `9999`.
  - `hasReferences()` detecta las 7 tiendas originales.
  - `delete()` rechaza `7066`.
  - Los datos de `tiendas`, `ventas`, `descuento` y `detalle_venta` quedaron idénticos antes y después, y siguen los 313 registros.
- **Límite de `hasReferences()`:** **no equivale a una clave foránea** ni da atomicidad. Entre la comprobación y el `DELETE`, otra conexión podría insertar una referencia (condición de carrera), y MyISAM no permite envolver ambas operaciones en una transacción. Además, el SQL ejecutado fuera de la aplicación no pasa por esta comprobación. Es suficiente para el uso normal de BookManager, pero no garantiza la integridad a nivel de base de datos (`docs/modelo-datos.md`, sección 22.1).
- El modelo **no valida** los datos: campos vacíos, longitudes y duplicados se validarán en `TiendaController` (tarea 2.2). Si los datos no son válidos para MySQL, la `PDOException` se propaga.

### 4.2 `TiendaController`: métodos, validaciones y respuestas

| Método | Comportamiento |
|---|---|
| `index(): array` | Devuelve `getAll()`. Los errores de lectura **se propagan** (no se convierten en un listado vacío) |
| `getById(string $id): ?array` | Devuelve `getById()` del modelo. Los errores también se propagan |
| `create(array $data): array` | Valida, comprueba que el identificador no exista y registra |
| `edit(string $id, array $data): array` | Comprueba que la tienda exista, valida y actualiza. El `id_tienda` de `$data` se descarta: se usa siempre `$id`. Guardar los mismos datos es válido |
| `delete(string $id): array` | Comprueba que exista y que no tenga referencias (`hasReferences()`), elimina y comprueba el valor devuelto por `delete()` |

**Validaciones** (`validate(array $data, bool $isCreate)`, devuelve los errores por campo):

- **Obligatorios:** `id_tienda` (solo al crear) y `nombre_tienda`. Se rechazan los valores vacíos o compuestos solo por espacios.
- **Opcionales:** los otros 6 campos admiten ``. Son `NOT NULL`, pero `` cumple esa restricción y ninguna regla del profesor los exige (`docs/modelo-datos.md`, secciones 16 y 19). Si un campo no llega, se guarda ``.
- **Longitud máxima en caracteres:** 4, 40, 40, 15, 2, 3, 5 y 6. `mbstring` no está habilitado, así que se usa `mb_strlen()` si existe y, si no, `preg_match_all('/./us')`.
- **Tipos y formato:** se rechazan los valores que no son `string` (arrays, números…) y el UTF-8 inválido. Se aplica `trim()`. No se convierte nada a número (`cod_postal` `01776` se conserva) y no se impone un formato a los identificadores (D6).
- **Duplicados:** `exists()` antes de insertar. MySQL compara sin distinguir mayúsculas (`t901` = `T901`). Si aun así llega el error 1062, se traduce al mismo mensaje.
- **Normalización:** al modelo solo llegan los 8 campos permitidos (7 en la edición), recortados. Los campos extra del formulario se descartan.

**Respuesta** de `create()`, `edit()` y `delete()`: `[success => bool, message => string, errors => [campo => mensaje]]`. Las `PDOException` de estas operaciones se capturan y se devuelve un mensaje comprensible, sin SQL, trazas ni credenciales. El detalle técnico va a `error_log()`. Casos traducidos: 1062 (identificador duplicado), 1366 y 3988 (caracteres que no existen en `latin1`, como `✓` o `漢`).

- **Pruebas (2026-12-03):** prueba temporal con `Database` y `Tienda`, ya eliminada. Dio 32/32 PASS:
  - Los 18 casos del enunciado.
  - Comprobaciones adicionales: duplicado en minúsculas y de una tienda original, 40 caracteres con `ñ` aceptados, caracteres fuera de `latin1`, UTF-8 inválido, campos opcionales ausentes y validación en la edición.
  - Se usaron solo los registros de prueba `T901`–`T903`, eliminados al final. Los datos originales quedaron idénticos (7 tiendas, 313 registros).

### 4.3 Listado de tiendas (`views/tiendas/index.php`)

- **URL local:** `http://127.0.0.1:8000/views/tiendas/index.php`, con `php -S 127.0.0.1:8000` desde la raíz (solo escucha en localhost y no aplica `.htaccess`).
- **Flujo:** `Database` → `Tienda` → `TiendaController::index()`. La vista no ejecuta SQL.
- **Errores:** si falla la conexión o la consulta, se captura la excepción, el detalle va a `error_log()` y se muestra una alerta comprensible, sin tabla vacía y sin datos internos.
- **Contenido:** título, total de tiendas y una tabla Bootstrap 5.3.3 (CDN con SRI) con `table-responsive`, `table-striped` y `table-hover`. Tiene las 8 columnas más Acciones.
- **Escape:** todos los valores pasan por `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. En las URLs futuras, el id pasa por `rawurlencode()` y luego por el escape.
- **Botones pendientes:** Nueva tienda (`crear.php`), Editar (`editar.php?id=…`) y Eliminar (`eliminar.php?id=…`) se muestran **deshabilitados** con un aviso, hasta las tareas 2.4–2.6. `eliminar.php` será una página de confirmación: nunca se eliminará por GET.
- **Pruebas (2026-12-03):** 22/22 PASS, con el HTML servido por `php -S` analizado con DOM:
  - 7 filas iguales celda por celda a `getAll()`, ordenadas por nombre.
  - `01776` conservado.
  - `Barnum&#039;s` y `News &amp; Brews` escapados correctamente.
  - Enlaces con el id codificado.
  - El error de conexión, simulado con `php -n` (sin `pdo_mysql`), muestra la alerta sin filtrar información.
  - El checksum es igual antes y después. **Corrección (2.4):** el script de 2.3 nombró dos tablas inexistentes (`empleados` y `trabajos`), que `CHECKSUM TABLE` devuelve como `NULL`. Por eso esa prueba solo cubrió 9 de las 11 tablas, entre ellas `tiendas`. La página solo hace lecturas. Desde la 2.4 la lista de tablas se lee de `information_schema`.
  - No se revisó visualmente en un navegador.

### 4.4 Registro de tiendas (`views/tiendas/crear.php`) y CSRF

- **URL local:** `http://127.0.0.1:8000/views/tiendas/crear.php`. El botón Nueva tienda del listado ya está habilitado. Editar y Eliminar siguen deshabilitados.
- **CSRF (`includes/csrf.php`):**
  - `generateCsrfToken()` crea **un token por sesión**, con `bin2hex(random_bytes(32))` guardado en `$_SESSION`, y lo reutiliza.
  - `validateCsrfToken()` lo compara con `hash_equals()`.
  - Las páginas llaman a `session_start()` (cookie `HttpOnly` y `SameSite=Lax`) antes de cualquier salida.
- **GET:** muestra el formulario vacío con el token oculto.
- **POST:**
  1. Valida el token antes de conectar. Si falta, no es válido o no es `string`, responde 400 con un mensaje y no escribe nada.
  2. Pasa los 8 campos a `TiendaController::create()`, que hace las validaciones de negocio. La vista no las duplica.
  3. Si hay error, muestra el mensaje general y cada error junto a su campo (`is-invalid` e `invalid-feedback`), y conserva los valores escritos. Si un valor no es texto, el input queda vacío.
  4. Si va bien, guarda `success_message` en la sesión y redirige a `index.php` con un **303** (patrón PRG). El listado muestra el mensaje una sola vez.
- **Campos:** `input type="text"` con el nombre de la columna, `maxlength` igual a su longitud, `label for`, y `required` y asterisco solo en `id_tienda` y `nombre_tienda`.
- **Pruebas (2026-12-03):** 33/33 PASS por HTTP contra `php -S`, manteniendo la cookie de sesión:
  - Los 15 casos del enunciado.
  - CSRF: se rechaza el POST sin token, con token incorrecto, con token como array y con un token válido usado desde otra sesión.
  - Un GET con parámetros no crea nada, el token se reutiliza y la cookie lleva `HttpOnly` y `SameSite=Lax`.
  - Un valor enviado como array no aparece como "Array" en el HTML.
  - Tiendas temporales `T801`/`T802`: solo `T801` llegó a crearse, y se eliminó al final.
  - El checksum de las 11 tablas reales es idéntico y siguen los 313 registros.
  - No se revisó visualmente en un navegador.

### 4.5 Edición de tiendas (`views/tiendas/editar.php`)

- **URL de ejemplo:** `http://127.0.0.1:8000/views/tiendas/editar.php?id=7066`. El botón Editar del listado ya está habilitado (`editar.php?id=` + `rawurlencode()`). Eliminar sigue deshabilitado.
- **Identificador de la URL:**
  - Debe ser `string`, no vacío ni solo espacios, y tener de 1 a 4 caracteres UTF-8 válidos (`/^.{1,4}$/us`). Si no, responde **400**.
  - Si la tienda no existe (`getById()` devuelve `null`), responde **404** con un mensaje y un enlace al listado.
  - Si falla la conexión, responde **500** con un mensaje genérico. En los tres casos no se muestra el formulario.
- **GET:** muestra el formulario con los datos actuales y el token CSRF. El identificador aparece en un input `readonly` **sin `name`**, solo informativo.
- **POST:**
  1. Valida el identificador y que la tienda exista.
  2. Comprueba el CSRF: un token ausente, incorrecto o que no sea `string` da 400 sin cambios.
  3. Llama a `edit($id, $data)` con el **id de la URL** y los 7 campos editables. Un `id_tienda` enviado en el formulario se ignora: el `readonly` es solo visual, y el servidor no depende de él.
  4. Si hay errores, conserva los valores escritos y el identificador original.
  5. Si va bien, guarda `success_message` en la sesión y redirige al listado con un 303. Guardar los mismos datos también cuenta como éxito.
- **Pruebas (2026-12-03):** **solo HTTP** contra `php -S`, con la cookie de sesión. Dieron 41/41 PASS:
  - Los 18 casos del enunciado sobre la tienda temporal `T701`, eliminada al final.
  - 6 variantes de id inválido (400), id inexistente en GET y en POST (404), y `id_tienda=ZZZZ` en el POST: la clave no cambió y no se creó `ZZZZ`.
  - CSRF desde otra sesión y como array, valores enviados como array y que un GET con parámetros no modifica nada.
  - El error de conexión con `php -n` devuelve 500 con mensaje genérico.
  - Las tiendas originales y el checksum de las 11 tablas son idénticos, y siguen los 313 registros.
  - La revisión visual en un navegador sigue pendiente.

### 4.6 Eliminación de tiendas (`views/tiendas/eliminar.php`)

- **URL de ejemplo:** `http://127.0.0.1:8000/views/tiendas/eliminar.php?id=7066`. El botón Eliminar del listado ya está habilitado (`eliminar.php?id=` + `rawurlencode()`) y se quitó el aviso de funciones pendientes.
- **Identificador:** mismo criterio que `editar.php`. Si no es válido, responde **400**. Si la tienda no existe, **404**. Si falla la conexión, **500** con un mensaje genérico. En los tres casos se ofrece "Volver al listado".
- **Confirmación (GET):** muestra el identificador, el nombre, la dirección y la ciudad, la advertencia de que la operación es irreversible y un formulario **POST** con el token CSRF, el botón rojo "Eliminar tienda" y Cancelar. Un GET nunca elimina.
- **POST:**
  1. Valida el identificador y que la tienda exista. Si desapareció entre el GET y el POST, responde 404 con un mensaje.
  2. Comprueba el CSRF: un token ausente, incorrecto, de otra sesión o como array da 400 y vuelve a mostrar la confirmación.
  3. Llama a `TiendaController::delete($id)` con el id de la URL. La vista no repite la comprobación de referencias.
  4. Si va bien, guarda `success_message` y redirige al listado con un 303.
  5. Si falla, muestra el mensaje del controlador con el enlace al listado y no redirige.
- **Restricción por referencias:** el controlador rechaza la eliminación si hay registros en `ventas`, `descuento` o `detalle_venta`, y no borra nada de otras tablas. Las **7 tiendas originales tienen referencias**, así que no se pueden eliminar desde la aplicación. Esta comprobación no equivale a una clave foránea (ver la sección 4.1).
- **Pruebas (2026-12-03):** **solo HTTP** contra `php -S`, con la cookie de sesión. Dieron 32/32 PASS:
  - Los 18 casos del enunciado, con las tiendas temporales `T601`/`T602`, eliminadas.
  - 12 combinaciones de id inválido en GET y POST (400), POST a una tienda inexistente (404) y una tienda eliminada entre el GET y el POST (404).
  - Repetir el POST tras eliminar da 404, y la eliminación de `7066` se rechaza sin redirigir.
  - El error de conexión con `php -n` devuelve 500 en GET y POST.
  - Las tiendas originales y el checksum de las 11 tablas son idénticos, y siguen los 313 registros.
  - La revisión visual en un navegador sigue pendiente.

### 4.7 Validación integral del CRUD de tiendas (tarea 2.7)

- **Método:** **Chrome 158 headless** controlado por el protocolo DevTools desde un script de Node 26, que usa el `WebSocket` nativo, sin instalar nada. Se usó un perfil temporal y la aplicación servida con `php -S 127.0.0.1:8000`. Los clics son eventos de ratón reales y el texto se teclea con `Input.insertText`.
- **Recorrido integral:** 17/17 pasos correctos con la tienda temporal `T501`: listado (7) → Nueva tienda → registro → 8 tiendas y mensaje → recarga sin duplicar → Editar → cambio de nombre y dirección → listado actualizado → Eliminar → Cancelar (sigue) → Eliminar → confirmar → mensaje → 7 tiendas.
- **Validaciones desde la interfaz:**
  - **Del navegador:** con el formulario vacío no se envía (`required` en id y nombre), y `maxlength` corta lo que se teclea: `ABCD` queda `AB` y `T5011` queda `T501`.
  - **Del servidor:** se rechazan el nombre solo con espacios (al crear y al editar), el id duplicado `7066` y 8 campos demasiado largos (forzados por JS, como haría una petición manipulada). Los valores se conservan.
  - **Edición:** el id es `readonly` y sin `name`, y no se puede escribir en él.
  - **Eliminación:** se pide confirmación antes de eliminar, y `7066` se rechaza por tener registros asociados.
  - Los tres botones Cancelar y "Volver al listado" funcionan.
- **Revisión visual:**
  - **Escritorio 1366×768:** Bootstrap aplicado, texto de 16 px y sin desbordamiento en las 4 páginas.
  - **Móvil 390×844** (emulación móvil): la página no desborda y la tabla se desplaza dentro de `.table-responsive` (332 px visibles de 797). Los formularios pasan a una columna a ancho completo y los botones quedan dentro de la pantalla.
  - Revisé las capturas una por una.
  - Observación para la fase 4: en móvil, Editar y Eliminar quedan a la derecha de la tabla y hay que desplazarse para verlos.
- **Evidencias internas** en `docs/evidencias/fase-2/`:
  - `01-listado`, `02-crear`, `03-creacion-exitosa`, `04-editar` (formulario tras un error de nombre vacío, ya corregido antes de guardar), `05-edicion-exitosa`, `06-confirmar-eliminacion`, `07-eliminacion-exitosa`, `08-eliminacion-rechazada` y `09-vista-movil`.
  - Extras: `10-validacion-crear` y `11-crear-movil`.
- **Problemas:** ningún defecto funcional, así que no se modificó código. La única entrada en la consola fue un 404 de `/favicon.ico`, que el navegador pide automáticamente; el proyecto todavía no tiene favicon.
- **Datos:** el checksum de las 11 tablas coincide antes y después. Hay 7 tiendas, 18 títulos, 3 publicadores y 313 registros, y no queda ningún registro temporal.
- **Git:** `git diff --check` sin avisos, `.env` y `config/database.local.php` siguen ignorados y ningún archivo pendiente contiene contraseñas.

### 4.8 Modelo `Publicador` (tarea 3.1)

- **Esquema real**, igual en el SQL original y en la base importada: `publicadores`, MyISAM `latin1`, con `id_pub` VARCHAR(4) como PK, `nombre_pub` VARCHAR(30), `ciudad` VARCHAR(15) y `estado` VARCHAR(2), todos `NOT NULL` y sin valores por defecto. Tiene 3 registros: `0736` New Age Books, `0877` Binnet & Hardley y `1389` Algodata Infosystems.
- **Diseño:** solo tiene la propiedad privada `$db` y los métodos `getAll()` y `getById()`, con `prepare()`/`execute()` y parámetros nombrados. No lleva propiedades por columna porque no escribe, y no tiene `create()`, `update()`, `delete()` ni controlador propio. Las excepciones de PDO se propagan.
- **Uso en el CRUD de títulos:**
  - Las vistas de crear y editar cargarán el `<select>` con `getAll()` (valor `id_pub`, texto `nombre_pub`).
  - `TituloController` validará con `getById()` que el `id_pub` recibido existe antes de guardar.
  - El listado de títulos mostrará el nombre del publicador con un `JOIN`.
- **Pruebas (2026-12-03):** 14/14 PASS con un script temporal, ya eliminado:
  - 3 publicadores ordenados por nombre, con las 4 columnas iguales al SQL original.
  - `getById()` con IDs existentes e inexistentes. `0736` conserva el cero y `736` no lo encuentra.
  - `Binnet & Hardley` se recupera intacto.
  - 5 IDs con inyección SQL devuelven `null`.
  - El checksum de las 11 tablas es idéntico y siguen los 313 registros.

### 4.9 Modelo `Titulo` (tarea 3.2)

- **Esquema real**, igual en el SQL original y en la base importada:
  - `id_titulo` VARCHAR(6), PK manual.
  - `titulo` VARCHAR(60), `tipo` VARCHAR(15) e `id_pub` VARCHAR(4).
  - `precio` y `avance`: DOUBLE NULL.
  - `total_ventas`: INT NULL.
  - `notas` VARCHAR(255), `fecha_pub` DATETIME y `contrato` VARCHAR(1), todos NOT NULL.
  - Solo los tres campos numéricos tienen valor por defecto (`NULL`). La tabla es MyISAM, sin FK.
  - Referencias a `id_titulo`: `detalle_venta`, `titulo_autor` y `derechos`.
- **Relación con publicadores:** `id_pub` es una referencia **lógica**, sin FK. `getAll()` usa `LEFT JOIN`, así que un título con un `id_pub` inexistente seguiría apareciendo, con `nombre_pub = null`. `TituloController` deberá comprobar el `id_pub` con `Publicador::getById()`.
- **Formato de `$data` desde el controlador**, ya validado y normalizado:
  - Texto: `titulo`, `tipo`, `id_pub`, `notas` (admite `''`, D5) y `contrato` (`'0'`/`'1'`, no bool, D4).
  - `fecha_pub`: texto `'Y-m-d H:i:s'`.
  - `precio` y `avance`: `float` o `null`. `total_ventas`: `int` o `null`.
  - `id_titulo` solo se usa en `create()`.
  - El modelo **no convierte tipos**: con `strict_types`, un `''` en `precio` o un `'10'` en `total_ventas` lanzan `TypeError` en lugar de guardarse como 0. Un `int` en `precio` se acepta (int→float).
- **NULL:** `null` se guarda como `NULL` (comprobado con `IS NULL` en SQL) y no equivale a 0. Si faltan los campos numéricos en `$data`, quedan en `NULL`. Al leer, `precio`/`avance` llegan como `float` o `null`, `total_ventas` como `int` o `null`, y `fecha_pub` y `contrato` como `string`.
- **Eliminación:** `delete()` devuelve `false` si el título no existe o si `hasReferences()` encuentra registros en `detalle_venta`, `titulo_autor` o `derechos`. Si no, ejecuta el `DELETE` y exige que se haya eliminado una fila. Nunca borra datos de otras tablas.
  - Hay **17 de 18** títulos originales con referencias. `MC3026` no tiene, pero es un registro original y no se elimina en las pruebas.
  - Igual que en `Tienda`, esta comprobación protege la integridad **a nivel de aplicación**: **no equivale a una clave foránea** ni es atómica frente a escrituras concurrentes (MyISAM no tiene transacciones).
- **Pruebas (2026-12-03):** 37/37 PASS con un script temporal, ya eliminado, y el título temporal `ZZ9001`, eliminado al final:
  - Los 27 casos del enunciado.
  - Los NULL originales de `MC3026` y `PC9999`, y las notas vacías de `MC3026`.
  - Campos numéricos ausentes que quedan en NULL, `TypeError` con tipos incorrectos, caracteres especiales (`Ñandú`, `–`, `&`, `<`) e inyección SQL en el id.
  - El checksum de las 11 tablas es idéntico: 7 tiendas, 18 títulos, 3 publicadores y 313 registros.

### 4.10 `TituloController` (tarea 3.3)

| Método | Comportamiento |
|---|---|
| `index()` / `getById()` / `getPublicadores()` | Delegan en `Titulo::getAll()`, `Titulo::getById()` y `Publicador::getAll()`. Los errores de lectura **se propagan** |
| `create($data)` | Valida (también que el publicador exista), normaliza, comprueba que el id no exista y llama a `create()`. Comprueba el valor devuelto |
| `edit($id, $data)` | Comprueba que el título exista, valida y normaliza **sin** `id_titulo` (se usa siempre `$id`) y llama a `update()`. Guardar los mismos datos es válido |
| `delete($id)` | Comprueba que exista y que no tenga referencias (`detalle_venta`, `titulo_autor`, `derechos`), llama a `delete()` y comprueba el resultado |

**Validación** (`validate()`; todos los campos deben llegar como `string` UTF-8 válido, se aplica `trim()` y las longitudes se miden en caracteres, como en `TiendaController`):

| Campo | Regla |
|---|---|
| `id_titulo` | Obligatorio al crear, ≤ 6 y único (comparación sin distinguir mayúsculas). Sin formato impuesto e inmutable al editar |
| `titulo` | Obligatorio, ≤ 60 |
| `tipo` | ≤ 15. Admite `''` |
| `id_pub` | Obligatorio, ≤ 4 y existente según `Publicador::getById()`. Se conserva como texto: `0736` ≠ `736` |
| `precio` / `avance` | Opcionales. Patrón `^\d+(\.\d*)?$` o `^\.\d+$`, con punto decimal y sin exponentes, `INF` ni comas. Finitos tras convertirlos, **sin signo negativo** (incluido `-0`) y 0 permitido |
| `total_ventas` | Opcional. Entero sin decimales entre 0 y 2147483647; el máximo se compara como texto para evitar desbordamientos |
| `notas` | Opcional, ≤ 255. Vacío se guarda como `''` |
| `fecha_pub` | Obligatoria. Acepta `Y-m-d\TH:i`, `Y-m-d\TH:i:s` (`datetime-local`) o `Y-m-d H:i:s` (SQL). Debe ser una fecha real (`checkdate`), con hora válida y dentro del rango de DATETIME (1000-01-01 a 9999-12-31). Sin restricción de fechas futuras |
| `contrato` | Obligatorio. Solo los textos `'0'` o `'1'`. No se usa `empty()`, para que `'0'` sea válido |

**Normalización** (`normalize()`): solo pasan al modelo los 10 campos permitidos (9 al editar), sin espacios en los extremos.

- `precio` y `avance` → `float`; `total_ventas` → `int`. Si están vacíos → `null`, **nunca 0**.
- `fecha_pub` → `'Y-m-d H:i:s'`, conservando los segundos o añadiendo `:00`.
- `contrato` y los identificadores se mantienen como texto.

**Errores de base de datos** (captura de `PDOException` en las escrituras, mensaje genérico y detalle en `error_log()`): 1062 (id duplicado), 1366 y 3988 (caracteres que no existen en `latin1`).

- **Pruebas (2026-12-03):** 59/59 PASS con un script temporal, ya eliminado, y los títulos temporales `ZT9001`–`ZT9004`, eliminados:
  - Los 40 casos del enunciado.
  - Comprobaciones adicionales: duplicado en minúsculas y de un original, `-0.0`, 11 formatos de precio inválidos y `1e400`, `.5`, `007` → 7, el máximo de INT, 12 fechas inválidas, año bisiesto, los límites del rango DATETIME, una fecha futura, 7 contratos inválidos, numéricos ausentes → NULL, UTF-8 inválido, caracteres cp1252 (`–`, `Ñ`) e inyección SQL en el id.
  - El checksum de las 11 tablas es idéntico (7 tiendas, 18 títulos, 3 publicadores, 313 registros) y `MC3026` sigue existiendo.

### 4.11 Listado de títulos (`views/titulos/index.php`, tarea 3.4)

- **URL local:** `http://127.0.0.1:8000/views/titulos/index.php`, con `php -S 127.0.0.1:8000` desde la raíz.
- **Flujo:** `Database` → `Titulo` y `Publicador`, que comparten el mismo PDO → `TituloController::index()`. La vista no ejecuta SQL. Si la conexión o la consulta fallan, responde **HTTP 500** con una alerta genérica, sin tabla vacía, y el detalle va a `error_log()`.
- **Interfaz:** mismo estilo y la misma Bootstrap 5.3.3 (CDN con SRI) que tiendas. Tiene el total de títulos, una tabla `table-responsive table-striped table-hover` con 10 columnas de datos más Acciones, y los mensajes de vacío y de error.
- **Formato de los datos**, con las funciones de la propia vista. Todo se escapa con `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`:

| Campo | Presentación |
|---|---|
| Publicador | `nombre_pub` del `LEFT JOIN`. Si es `NULL`: "Publicador no disponible (`id_pub`)" |
| Precio | `NULL` → "Sin precio"; si tiene valor, `number_format(…, 2)`: `0` → `0.00`, `2.99` → `2.99`. Sin símbolo de moneda |
| Avance | `NULL` → "—"; si tiene valor, 2 decimales (por ejemplo, `5,000.00`) |
| Total de ventas | `NULL` → "—"; si tiene valor, el entero tal cual |
| Notas | Texto escapado. Si están vacías, "—" |
| Fecha de publicación | `d/m/Y H:i:s`. Si el formato recuperado no es `Y-m-d H:i:s` válido, se muestra el valor original sin reinterpretarlo |
| Contrato | `'1'` → Sí, `'0'` → No. Cualquier otro valor se muestra tal cual, sin convertirlo en No |

- **Botones pendientes:** Nuevo título (`crear.php`, habilitado en la 3.5), Editar (`editar.php?id=…`, habilitado en la 3.6) y Eliminar (`eliminar.php?id=…`) estuvieron deshabilitados hasta las tareas 3.5–3.7; desde la 3.7 los tres están habilitados y el aviso de pendientes se eliminó. El id va codificado con `rawurlencode()`.
- **Clave de sesión:** `titulo_success_message`. El listado la lee y la borra tras mostrarla. Las tareas 3.5, 3.6 y 3.7 deben guardar ahí su mensaje de éxito. Es distinta de `success_message`, la de tiendas, para no mezclar los mensajes de los dos módulos.
- **Pruebas (2026-12-03):** 27/27 PASS con el HTML servido por `php -S` y analizado con DOM, más la revisión en **Chrome 158 headless** (1366×768 y 390×844):
  - 18 filas en el mismo orden alfabético que `getAll()`, con el publicador correcto en cada fila.
  - `MC3026` y `PC9999` muestran "Sin precio" y "—", sin ceros.
  - Un 0 real (avance de `MC2222`) se muestra como `0.00`.
  - Las 18 fechas tienen el formato correcto, y hay 16 Sí y 2 No.
  - `Executive&#039;s` y `Binnet &amp; Hardley` están escapados, y los botones están deshabilitados.
  - El error de conexión con `php -n` devuelve 500 genérico.
  - El formateo aislado funciona: precio 0, fecha imposible y contrato desconocido.
  - El checksum de las 11 tablas es idéntico.
  - En Chrome se aplica Bootstrap, la página no desborda y no hay errores de consola.
  - **Observación:** con 11 columnas, la tabla también se desplaza horizontalmente en 1366 px: Contrato y Acciones quedan a la derecha, dentro de `table-responsive`. Se revisará en la 3.8 y en la fase 4.

### 4.12 Registro de títulos (`views/titulos/crear.php`, tarea 3.5)

- **URL local:** `http://127.0.0.1:8000/views/titulos/crear.php`. El botón "Nuevo título" del listado ya está habilitado; Editar y Eliminar siguen deshabilitados.
- **Flujo:** `Database` → `Titulo` y `Publicador`, que comparten el mismo PDO → `TituloController`.
  - GET muestra el formulario vacío, sin fecha automática.
  - POST valida el CSRF y llama a `create()`. Si tiene éxito, guarda el mensaje en `$_SESSION['titulo_success_message']` (la misma clave de la 3.4) y redirige con **303** a `index.php`.
  - Con errores, muestra el mensaje general y `errors[campo]` junto a cada campo (`is-invalid`). La vista no duplica validaciones.
- **Selector dinámico de publicadores:** se carga con `getPublicadores()` desde MySQL, ordenado por nombre. Cada opción usa `value` = `id_pub`, como texto y con sus ceros iniciales (`0736`), y muestra `nombre_pub`; ambos se escapan. La primera opción es "Seleccione un publicador".
  - Si la consulta falla: **HTTP 500** con un mensaje genérico, sin formulario ni selector vacío.
  - Si no hay publicadores: un aviso, el botón Guardar deshabilitado y el POST rechazado en el servidor.
- **Campos numéricos:** `precio` y `avance` usan `inputmode="decimal"` y `total_ventas` usa `inputmode="numeric"`. Todos se envían como texto; la vista no convierte vacíos en 0, y el controlador los convierte (vacío → NULL). Hay una indicación de usar punto decimal.
- **Fecha y contrato:** `datetime-local` con `step="1"`, que conserva los segundos.
  - Si la fecha enviada no se puede representar en el input (por ejemplo, `2026-02-30T10:00`), el campo queda vacío y se muestra su error, sin corregirla.
  - Contrato: selector con una opción vacía, `0` No y `1` Sí. `'0'` se conserva seleccionado.
- **Valores conservados ante errores:** solo los que llegaron como texto; los arrays no se convierten en texto.
- **CSRF:** reutiliza `includes/csrf.php`. Un token ausente, incorrecto, de tipo array, vacío o de otra sesión → HTTP 400, sin escribir. GET no registra nada.
- **Pruebas (2026-12-03):** 46/46 PASS por HTTP con sesiones independientes y los títulos temporales `ZT9501`–`ZT9505`, eliminados en `finally`. Cubren:
  - los 28 casos del enunciado;
  - arrays, fecha en formato SQL, GET con datos, POST con error de conexión (500), y que el mensaje de títulos no aparece en tiendas.

  Revisión en **Chrome 158 headless** a 1366×768 y 390×844:
  - formulario en dos columnas en escritorio y en una en móvil, sin desbordamiento;
  - un envío con errores muestra los mensajes por campo y conserva el publicador y el contrato `0`;
  - sin errores de consola.

  El checksum de las 11 tablas es idéntico. No se probó el caso "sin publicadores" porque requeriría modificar datos.

### 4.13 Edición de títulos (`views/titulos/editar.php`, tarea 3.6)

- **URL de ejemplo:** `http://127.0.0.1:8000/views/titulos/editar.php?id=BU1032`. El botón Editar del listado ya está habilitado y lleva el id codificado con `rawurlencode()`; Eliminar sigue deshabilitado.
- **Identificador de la URL:** mismo criterio que en tiendas, con un máximo de 6: string no vacío, con UTF-8 válido y `/^.{1,6}$/us`.
  - Respuestas: inválido → **400**, inexistente → **404**, error de conexión o consulta → **500**. Las tres muestran un mensaje y un enlace al listado, sin formulario.
- **Clave primaria protegida:** el id se muestra en un input `readonly` **sin `name`**. El servidor usa siempre el id de la URL, y un `id_titulo` enviado en el POST se ignora (lo descarta `normalize()`).
- **Flujo:**
  - GET precarga el título con `getById()` y los publicadores con `getPublicadores()`, y no escribe nada.
  - POST valida el CSRF y llama a `edit($id, $data)`. Si tiene éxito, guarda el mensaje en `titulo_success_message` y redirige con **303**.
  - Con errores, conserva los valores introducidos, el id original, el publicador y el contrato `0`.
- **Selector de publicadores:** dinámico, con el publicador actual seleccionado (comparado como texto, `0736`).
  - Si el `id_pub` guardado no existe: una advertencia y ninguna opción seleccionada, para obligar a elegir uno válido.
  - Si no hay publicadores: Guardar deshabilitado y el POST rechazado.
- **NULL y cero:** `NULL` → `''` y `0` → `0`, sin usar `empty()`.
  - Los DOUBLE se convierten con `decimalValue()`: la representación más corta que conserva el valor exacto (`json_encode`, `serialize_precision=-1`), con punto decimal, sin separador de miles y sin notación científica. Así, `1e20` se muestra como `100000000000000000000`.
  - `total_ventas` → el entero como texto.
- **Fechas:** `Y-m-d H:i:s` → `Y-m-d\TH:i:s`, conservando los segundos. Una fecha enviada que no se puede representar deja el input vacío, con su error, sin inventar otra.
- **Pruebas (2026-12-03):** 51/51 PASS por HTTP.
  - Los 34 casos del enunciado. Los originales solo se leyeron (GET de los 18, incluso con parámetros extra, y el checksum no cambió).
  - Temporales `ZT9601`–`ZT9603` y `ZT&#1`, insertados directamente y eliminados en `finally`, para probar: guardar los mismos datos sin cambios, precio NULL ↔ 0, cambio de publicador, publicador original inexistente, un id con `&#` en la URL y un DOUBLE de 17 cifras y `1e20` en el formulario.
  - Revisión en **Chrome 158 headless**, solo GET: `BU1032` en escritorio (1366×768) y `MC3026` en móvil (390×844), con NULL vacíos y contrato No. Sin desbordamiento ni errores de consola.
  - El checksum de las 11 tablas es idéntico (7/18/3/313).
- **Precisión de DOUBLE:** la limitación de `float` detectada aquí se **corrigió en el cierre de la fase 3** (sección 4.16).

### 4.14 Eliminación de títulos (`views/titulos/eliminar.php`, tarea 3.7)

- **URL de ejemplo:** `http://127.0.0.1:8000/views/titulos/eliminar.php?id=BU1032`. El botón Eliminar del listado ya está habilitado, con el id codificado con `rawurlencode()`, y se quitó el aviso de funcionalidades pendientes.
- **Identificador:** mismo criterio que `editar.php` (`/^.{1,6}$/us`, no vacío, sin arrays). Respuestas: inválido → **400**, inexistente → **404**, error de conexión → **500**, con un mensaje y un enlace al listado.
- **Confirmación (GET):** muestra una advertencia irreversible y el identificador, título, tipo, publicador y precio.
  - El nombre del publicador se busca entre los resultados de `getPublicadores()`, sin SQL en la vista. Si no existe: "Publicador no disponible (`id_pub`)".
  - Precio `NULL` → "Sin precio", `0` → `0.00`, sin símbolo de moneda.
  - Formulario **POST** con botón rojo "Eliminar título" y Cancelar a `index.php`. GET nunca elimina.
- **Eliminación (POST):** valida el CSRF (`includes/csrf.php`) antes de llamar a `TituloController::delete($id)`, siempre con el id de la URL.
  - Token ausente, incorrecto, de tipo array, vacío o de otra sesión → **400**, con la confirmación de nuevo y sin borrar.
  - Si tiene éxito: `titulo_success_message` y redirección **303** a `index.php`.
- **Restricciones:** el controlador rechaza la eliminación si hay registros en `detalle_venta`, `titulo_autor` o `derechos` (17 de los 18 originales). Se responde con **HTTP 200** y su mensaje, igual que en tiendas, sin borrar nada en esas tablas.
  - Reenviar el POST de un título ya eliminado da 404.
- **Pruebas (2026-12-03):** 30/30 PASS por HTTP.
  - Los 23 casos del enunciado.
  - Los originales solo se consultaron por GET; con `BU1032` se hizo el POST que el controlador rechaza por referencias.
  - Temporales `ZT9701`, `ZT9702` y `ZT&#1`, insertados directamente y eliminados por la página o en `finally`: precio 0, caracteres especiales, publicador inexistente, precio NULL y un id con `&#` en la URL.
  - Revisión en **Chrome 158 headless**, solo GET: `BU1032` en escritorio (1366×768) y `MC3026` en móvil (390×844). Botón rojo, sin desbordamiento ni errores de consola.
  - El checksum de las 11 tablas es idéntico.
- **Verificación previa:** antes de la 3.7 había 7/18/3 y 313 registros, y ningún temporal de la 3.6. No hay valores absolutos de checksum guardados de fases anteriores: cada tarea comparó el antes y el después de su ejecución.
  - Valores de referencia al cerrar la 3.7 (`CHECKSUM TABLE`): autores 3100231335, biografias 3507524636, derechos 36951869, descuento 1012464046, detalle_venta 3912099159, fotografias 0, publicadores 2550355961, tiendas 3746898137, titulo_autor 3307277953, titulos 3546027783, ventas 3675753626.

### 4.15 Validación integral del CRUD de títulos (tarea 3.8)

- **Verificación previa:**
  - `php -l` sin errores en los 9 archivos: `Database`, los 2 modelos, el controlador, `csrf.php` y las 4 vistas.
  - Checksums de las 11 tablas **idénticos** a los anotados en la 4.14, al empezar y al terminar.
  - 7 tiendas, 18 títulos, 3 publicadores, 313 registros y ningún temporal.
- **Recorrido integral en Chrome 158 headless (CDP, sin dependencias nuevas): 48/48 comprobaciones funcionales PASS.**
  - Cómo se interactuó:
    - Clics con eventos de ratón reales (`Input.dispatchMouseEvent`) sobre el centro de cada botón o enlace.
    - Texto escrito con `Input.insertText`, que respeta `maxlength`.
    - Los `<select>` y el `datetime-local` se asignaron por DOM con evento `change`, porque en headless sus selectores nativos no se pueden abrir con el ratón.
  - Recorrido completo (pasos 1–21) con el temporal `ZT9801`, verificado contra MySQL en cada paso:
    1. Listado con 18 títulos.
    2. Nuevo título y selector con los 3 publicadores de MySQL.
    3. Registro con publicador `0736`, precio `0`, avance y ventas vacíos, y fecha con segundos.
    4. Listado con 19 títulos y el mensaje de éxito, que no se repite al recargar.
    5. Edición con los datos precargados y el id de solo lectura sin `name`.
    6. Guardar sin cambios: la fila queda idéntica, también los numéricos y la fecha.
    7. Cambio de título, precio (24.95) y publicador (`1389`), con los cambios visibles en el listado.
    8. Eliminar → Cancelar (el título sigue) → Eliminar → confirmar → mensaje y 18 títulos.
- **Validaciones desde la interfaz:**
  - `required` HTML5 en los 5 campos obligatorios, y el servidor también los exige (con la validación del navegador desactivada).
  - El navegador limita id y título a 6 y 60 caracteres, y el servidor rechaza 7 y 61.
  - Se rechazan: id duplicado (`BU1032`), precio negativo (al crear y al editar), avance `abc` y ventas `1.5`.
  - Precio 0 → `0.00`, frente a NULL → "Sin precio".
  - Contrato No y Sí. Los valores se conservan ante errores.
  - `BU1032` no se puede eliminar por referencias. Los botones Cancelar de crear, editar y eliminar funcionan.
- **Revisión visual** a 1366×768 y 390×844 en las 4 páginas:
  - Bootstrap aplicado y texto de 16 px.
  - Formularios en dos columnas en escritorio y en una en móvil.
  - Mensajes de validación, éxito y error visibles, y botones de al menos 30 px de alto.
  - **Sin desbordamiento de página**. La tabla de 11 columnas se desplaza dentro de `table-responsive` en las dos resoluciones, lo que se considera aceptable; el diseño definitivo llegará en la fase 4.
  - Sin excepciones de JavaScript. La única entrada de la consola fue el 400 provocado a propósito por la prueba CSRF de tiendas, no un error de la aplicación. El favicon está excluido.
- **Regresión de tiendas:**
  - El listado muestra 7 tiendas, y crear, editar (`7066`, readonly) y la confirmación de eliminar cargan (sin confirmar).
  - Es el mismo token CSRF de sesión en los dos módulos. Un token incorrecto en `tiendas/crear.php` → 400, sin escritura.
  - El mensaje pendiente de títulos (temporal `ZT9802`, registrado sin seguir la redirección y eliminado después desde la interfaz) no aparece en tiendas y sí en títulos.
- **Evidencias:** `docs/evidencias/fase-3/`, 12 PNG de 01 a 12.
  - Capturas: listado, crear, selector, creación exitosa, editar, edición exitosa, confirmar eliminación, eliminación exitosa, eliminación rechazada, validación de precio, listado móvil y formulario móvil.
  - En `03` el selector se muestra desplegado poniendo `size=4` solo para la captura, porque el desplegable nativo no se dibuja en headless.
  - En `04` y `06` se ven el mensaje y el total; la fila del temporal queda más abajo por el orden alfabético y se verificó en el DOM.
- **Problemas:**
  - No se encontraron defectos funcionales en la aplicación y no se modificó ningún archivo de la aplicación.
  - Hubo un bloqueo en el script de prueba: `scroll-behavior: smooth` de Bootstrap hacía que el clic se calculara antes de terminar el desplazamiento. Se corrigió en el script (`behavior: 'instant'`) y se repitió el recorrido completo; el bloqueo no dejó registros temporales.
  - La limitación de precisión de `float` en el modelo se corrigió después, en el cierre de la fase 3 (sección 4.16).
- **Datos:**
  - Checksums finales iguales a los de la 3.7, con 7/18/3 y 313 registros.
  - `ZT9801` y `ZT9802` se eliminaron desde la interfaz, y la limpieza final confirmó que no quedaba ninguno.
  - `MC3026` y `PC9999` conservan precio, avance y ventas en NULL.
- **Git:** `git diff --check` sin problemas. `.env` y `config/database.local.php` siguen ignorados y sin versionar. Ningún secreto de `.env` ni dato personal en los 19 archivos modificados o nuevos.

### 4.16 Cierre de la fase 3: precisión de DOUBLE en `Titulo`

- **Causa exacta:** `Titulo::toParams()` pasaba `precio` y `avance` como `float`. Con prepares nativos, PDO convierte un `float` a texto con el ajuste `precision` de PHP (14 cifras significativas) antes de enviarlo a MySQL.
  - **No es una limitación de DOUBLE:** MySQL guarda `0.30000000000000004` exacto si lo recibe como texto completo, o si lo calcula con `0.1e0 + 0.2e0`.
  - **Tampoco del formulario ni del controlador:** `(float) '0.30000000000000004'` es exacto en PHP, y `editar.php` muestra el valor sin pérdida con `decimalValue()`.
- **Ejemplo reproducible** (temporal `ZT9901`, eliminado):
  - Antes:
    - `create()` con precio `0.30000000000000004` y avance `123456.78901234567` guardaba `0.3` y `123456.78901235`.
    - Guardar sin cambios un valor de 17 cifras lo alteraba.
    - `0.12345678901234567890123` se guardaba como `0.12345678901235`, en lugar del double más cercano, `0.12345678901234568`.
  - Después: los tres casos se guardan exactos o con el double más cercano.
- **Corrección mínima:** nuevo método privado `Titulo::doubleParam(?float): ?string`, que devuelve `sprintf('%.17g', $valor)` o `null`, y se usa para `:precio` y `:avance` en `toParams()`.
  - 17 cifras significativas bastan para que cualquier DOUBLE llegue idéntico a MySQL. Se verificaron 15 valores con `CAST`, incluidos `1e20`, `1.7976931348623157e308` y `5e-324`.
  - No depende de `precision` ni de `serialize_precision` del `php.ini` del hosting.
  - `NULL` sigue siendo `NULL`. Sin cambios en el esquema (DOUBLE se mantiene), en el controlador ni en las vistas.
- **Límite propio de DOUBLE (documentado, sin corrección posible):** valores con más de 17 cifras significativas se guardan como el double más cercano, por ejemplo `0.12345678901234567890123` → `0.12345678901234568`. Los datos originales (máximo 4 cifras) no se ven afectados.
- **Pruebas (2026-12-03): 21/21 PASS.**
  - Controlador: valores habituales, 9 decimales en edición (`2.99`, `21.6`, `0.30000000000000004`, `123456.78901234567`, `1500.75`, `0.00001`, `1e20`, `.5`, `12.`) guardados exactamente como `(float)` del texto, 0 → 0.0, vacío y ausente → NULL, validaciones y `delete()` intactos.
  - Formularios HTTP: crear con 17 cifras (exacto), listado (`0.30`, `123,456.79`), editar con los valores exactos, **guardar sin cambios → fila idéntica**, nuevos decimales, 0 y NULL, eliminar el temporal, y `BU1032` sigue protegido.
  - Los 18 originales, solo por GET, muestran precio y avance que equivalen exactamente al valor guardado.
  - Checksums iniciales y finales iguales a la 4.14, con 7/18/3 y 313 registros. `MC3026` y `PC9999` conservan sus NULL.
  - Temporales `ZT9901`–`ZT9904` eliminados.

### 4.17 Plantilla Bootstrap del dashboard (tarea 4.1)

- **Referencia:** ejemplo oficial [Dashboard de Bootstrap 5.3](https://getbootstrap.com/docs/5.3/examples/dashboard/), disponible al consultarlo (2026-12-03). Se tomó su estructura:
  - barra superior oscura `navbar sticky-top bg-dark` con `data-bs-theme="dark"`;
  - menú lateral `bg-body-tertiary` dentro de `offcanvas-md`;
  - columnas `col-md-3 col-lg-2` / `col-md-9 col-lg-10`.

  Se descartaron el gráfico (Chart.js), la búsqueda, los reportes, el selector de tema, los usuarios y los botones de exportar. Aviso de licencia (MIT, The Bootstrap Authors) y procedencia en la cabecera de `dashboard.css`.
- **Decisiones de diseño:**
  - Menú lateral con solo **Inicio, Tiendas y Títulos** (`nav nav-pills flex-column`). El enlace activo lleva `active` y `aria-current="page"`, en azul sobre `--bs-primary-bg-subtle`.
  - Fondo `bg-light`, tipografía y colores de Bootstrap, y tarjetas `card shadow-sm`. El pie de página va dentro del área principal.
  - El CSS propio solo usa variables de Bootstrap.
  - Se añade `bootstrap.bundle.min.js` 5.3.3 (CDN con SRI `sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz`, verificado) porque el offcanvas lo necesita.
  - No hace falta `dashboard.js`: el menú se abre y cierra con los atributos `data-bs-*` de Bootstrap.
- **Recursos creados:**
  - `assets/css/dashboard.css`: barra superior, menú lateral, enlace activo, menú fijo desde `md`, ancho del offcanvas en móvil y `min-width: 0` en el área principal para que las tablas anchas no ensanchen la página.
  - `assets/img/favicon.svg`: libro abierto con el azul de Bootstrap.
  - Los marcadores vacíos existentes (`styles.css`, `app.js`, `validation.js`, `logo.png`) no se tocaron.
- **Responsive:** en escritorio (≥ 768 px) el menú es visible, fijo bajo la barra superior y con la altura de la ventana. En móvil se oculta y se abre desde la izquierda con el botón de la barra superior, como un offcanvas de 280 px con fondo oscurecido; se cierra con su botón ×.
- **Rutas:** todos los recursos y enlaces son relativos, sin `localhost`, rutas del sistema ni barra inicial. Se probaron con un prefijo `''` desde la raíz y `'../../'` desde `views/tiendas/`. La solución definitiva de rutas compartidas corresponde a la 4.2.
- **Pruebas (2026-12-03): 22/22 PASS** en Chrome 158 headless con una página temporal de demostración, ya eliminada, con cifras ilustrativas (7/18/3) sin conexión a MySQL:
  - Bootstrap se carga; barra superior oscura; menú visible en escritorio; menú móvil que se abre y se cierra con clics reales.
  - Área principal adaptada y tarjetas en fila en escritorio y apiladas en móvil.
  - Enlaces con cambio de color al pasar el ratón y navegación activa distinguible.
  - Sin desbordamiento horizontal (también con el menú abierto); favicon SVG 200 `image/svg+xml`.
  - Navegación real: desde la raíz a Tiendas, desde `views/tiendas/` a Títulos e Inicio, y desde el menú móvil.
  - Sin errores funcionales en la consola. El único error registrado fue el `favicon.ico` 404 de una vista CRUD, que todavía no enlaza el SVG (se resolverá en la 4.2/4.4).
  - Defecto encontrado y corregido durante la prueba: `navbar-expand` ocultaba el botón del menú en móvil. Se quitó esa clase, que la plantilla oficial tampoco usa.
- **Regresión:** los listados de tiendas (7) y títulos (18) funcionan sin cambios. Checksums de las 11 tablas iguales a la 4.14, con 7/18/3 y 313 registros (sin escrituras).
- **Evidencias** (plantilla preliminar, no el dashboard definitivo): `docs/evidencias/fase-4/01-plantilla-escritorio.png` y `02-plantilla-movil.png`.
- **Verificación previa:**
  - `models/Titulo.php` usa `sprintf('%.17g', …)`, el formato correcto (no `%.17h`).
  - La fase 3 está integrada en `origin/main` (merge del PR #1, `cd53f21`); el `main` local no está actualizado. `feature/dashboard` parte de `e227beb`, con el mismo contenido que `origin/main`.
- **Preparación para la 4.2:** dividir la estructura en `includes/header.php` (hasta la apertura de `<main>`, con el favicon, el CSS y la barra superior), `includes/sidebar.php` (menú con el enlace activo) e `includes/footer.php` (pie y `bootstrap.bundle`).
  - Recibirán el título de la página, la opción activa y el prefijo de ruta, calculado una sola vez según la profundidad de la vista.

### 4.18 Componentes header, sidebar y footer (tarea 4.2)

- **Componentes** (en `includes/`, sin clases ni sistema de rutas):
  - `header.php`: `DOCTYPE`, `<html lang="es">`, `<head>` (UTF-8, viewport, título, favicon, Bootstrap CSS 5.3.3 con SRI y `dashboard.css`), barra superior con el botón del menú móvil, apertura de la distribución, `require_once __DIR__ . '/sidebar.php'` y apertura de `<main>`. No ejecuta SQL ni inicia sesiones.
  - `sidebar.php`: menú con solo Inicio, Tiendas y Títulos, dentro del offcanvas de la 4.1. Elimina sus variables auxiliares al terminar.
  - `footer.php`: pie "BookManager — Sistema de gestión de librerías", cierre de `<main>` y de los contenedores, Bootstrap Bundle JS 5.3.3 con SRI (única carga) y cierre de `body` y `html`.
- **Variables** que define cada página en su código, nunca a partir de datos del usuario:
  - `$pageTitle`: se muestra como "título | BookManager" y se escapa con `htmlspecialchars()`.
  - `$activePage`: `inicio`, `tiendas` o `titulos`; un valor desconocido no marca ninguna opción.
  - `$basePath`: `./` en la raíz y `../../` en `views/<módulo>/`.

  Si una variable falta se usan `BookManager`, ninguna opción activa y `./`. Un `$basePath` que no sea `./` o una serie de `../` (absoluto, dominio, unidad de disco) lanza `LogicException` antes de enviar HTML.
- **Uso** (por ejemplo, en `views/titulos/editar.php`):

  ```php
  // Antes: sesión, CSRF, consultas, redirecciones y códigos HTTP.
  $pageTitle = 'Editar título';
  $activePage = 'titulos';
  $basePath = '../../';
  require_once __DIR__ . '/../../includes/header.php';
  // Contenido de la página (dentro de <main>).
  require_once __DIR__ . '/../../includes/footer.php';
  ```

- **Rutas:** `require_once` usa rutas del sistema de archivos con `__DIR__`; las URLs del navegador se forman con `$basePath` y son relativas. Así funcionan en la raíz del dominio o en cualquier subdirectorio, sin `localhost`, dominios ni rutas absolutas.
- **Navegación activa:** el enlace de `$activePage` lleva `active` y `aria-current="page"`. Las páginas de crear, editar y eliminar usan la clave de su módulo.
- **Responsive:** el mismo de la 4.1. El menú es fijo en escritorio; en móvil es un offcanvas desde la izquierda de 280 px con fondo oscurecido y botón de cierre. `dashboard.css` no cambió y no hay JavaScript propio.
- **Pruebas (2026-12-03): 57/57 PASS**, con tres páginas temporales (ya eliminadas) en la raíz, `views/tiendas/` y `views/titulos/`. Se ejecutaron tres veces seguidas sin fallos.
  - **28 pruebas HTTP y de estructura:**
    - `php -l` de los tres componentes;
    - una sola etiqueta `html`, `head`, `body`, `main`, `header`, `footer` y `nav`, con `<div>` equilibrados;
    - el pie dentro de `<main>`;
    - Bootstrap una sola vez con SRI;
    - sin rutas absolutas;
    - título escapado;
    - sesión, cabeceras, redirección 303 y código 404 fijados antes del header sin avisos de "headers already sent";
    - valores por defecto, `$basePath` inválidos rechazados y sin variables filtradas.
  - **29 pruebas en Chrome 158 headless** (1366×768 y 390×844):
    - título dinámico;
    - CSS, `dashboard.css`, favicon y Bundle JS cargados;
    - menú en escritorio, y apertura y cierre del menú móvil con clics reales;
    - rutas y navegación real desde la raíz, `views/tiendas/` y `views/titulos/`;
    - funcionamiento bajo un subdirectorio simulado (`/cursos/BookManager/`, sin peticiones fuera de él);
    - Inicio, Tiendas y Títulos activos (Títulos en una página secundaria);
    - el pie al fondo;
    - sin desbordamiento, también con una tabla ancha;
    - sin errores funcionales en la consola;
    - el `<script>` del título no se ejecuta.
  - En el primer intento un clic de navegación agotó la espera de 10 s. No se reprodujo en las tres ejecuciones completas posteriores; el clic se comprobó aislado.
- **Regresión:** los listados de tiendas (7) y títulos (18) funcionan. Checksums de las 11 tablas iguales a la 4.14, con 7/18/3 y 313 registros (sin escrituras). `index.php` y las vistas CRUD no se modificaron; siguen con su HTML propio hasta la 4.4.
- **Evidencias:** `docs/evidencias/fase-4/03-componentes-escritorio.png` y `04-menu-movil.png`.
- **Preparación para la 4.3:** `index.php` definirá `$pageTitle = 'Inicio'`, `$activePage = 'inicio'` y `$basePath = './'`, incluirá los componentes y mostrará los totales reales de MySQL.

### 4.19 Página de inicio (tarea 4.3)

- **Implementación:** `index.php` es el dashboard definitivo. Contiene:
  - el título "Dashboard" y el subtítulo "Sistema de gestión de librerías";
  - tres tarjetas: Tiendas registradas y Títulos registrados, con enlace a su listado, y Publicadores registrados, sin enlace porque no existe un CRUD de publicadores;
  - un texto de bienvenida;
  - accesos rápidos: Ver tiendas, Ver títulos, Registrar tienda y Registrar título.
- **Componentes:** sigue el contrato de la 4.2 (`$pageTitle = 'Inicio'`, `$activePage = 'inicio'`, `$basePath = './'`). Las consultas y el código HTTP se resuelven antes de `includes/header.php`. No repite el `DOCTYPE`, la barra, el menú, Bootstrap ni el favicon.
- **Conteos dinámicos:** una sola conexión PDO (`Database`) compartida por `Tienda`, `Titulo` y `Publicador`, y los métodos existentes de los controladores:
  - `count($tiendaController->index())`;
  - `count($tituloController->index())`;
  - `count($tituloController->getPublicadores())`.

  No hay SQL en `index.php` ni métodos nuevos, y los valores no están escritos en el código.
- **Accesos rápidos:** URLs relativas con `$basePath` (`./views/...`), válidas en la raíz o en un subdirectorio del dominio.
- **Errores:** si falla la conexión o una consulta:
  - responde HTTP 500 con un mensaje genérico `alert-danger` dentro del dashboard;
  - las tarjetas muestran "No disponible", nunca un número ni un 0;
  - se conservan el menú, los accesos rápidos y el pie;
  - el detalle técnico va a `error_log()`.

  Los totales se guardan como `null` hasta obtenerse, para distinguir una consulta fallida de una que devuelve cero registros.
- **Pruebas (2026-12-03): 40/40 PASS.**
  - **18 pruebas HTTP:**
    - `php -l`; HTTP 200;
    - componentes sin duplicados; Bootstrap una vez con SRI;
    - totales 7/18/3;
    - conteo dinámico: el título temporal `ZZ4301`, inexistente antes de la prueba, se creó con `crear.php` (18 → 19) y se eliminó con `eliminar.php` (19 → 18). La baja se ejecuta en un `finally`, con una limpieza directa del identificador temporal como respaldo, que no hizo falta;
    - conexión fallida con `php -n` (sin `pdo_mysql`): HTTP 500, tres "No disponible", mensaje genérico, navegación conservada y sin detalles técnicos. El log registró `index.php: could not find driver`.
  - **22 pruebas en Chrome 158 headless** (1366×768 y 390×844):
    - componentes, CSS, `dashboard.css`, JS y favicon cargados una sola vez;
    - Inicio activo; menú en escritorio, y menú móvil que se abre y se cierra;
    - totales 7/18/3 en pantalla;
    - tarjetas en fila en escritorio y apiladas en móvil, sin desbordamiento y con el pie al fondo;
    - los cuatro accesos rápidos y el enlace de la tarjeta navegan a su vista;
    - funcionamiento bajo `/cursos/BookManager/` sin peticiones fuera del subdirectorio;
    - sin errores funcionales en la consola. Solo el `favicon.ico` 404 de las vistas CRUD, que se integran en la 4.4.
- **Regresión e integridad:** los listados de tiendas y títulos funcionan. Checksums de las 11 tablas iguales a la 4.14 antes y después, con 7/18/3, 313 registros y ningún registro temporal.
- **Evidencias:** `docs/evidencias/fase-4/05-dashboard-escritorio.png` y `06-dashboard-movil.png`.

### 4.20 Vistas y navegación unificadas (tarea 4.4)

- **Integración:** las ocho vistas CRUD (`views/tiendas/*.php` y `views/titulos/*.php`) usan ahora `includes/header.php` y `includes/footer.php`.
  - Se quitó de cada vista solo la estructura que ahora aportan los componentes: `DOCTYPE`, `html`, `head` con viewport, título y Bootstrap CSS, y `body`.
  - El contenedor `container-fluid py-4` pasó a ser `<div class="py-3">`, para no duplicar el relleno lateral de `<main>`.
  - Cada vista define `$pageTitle` (el mismo título que antes), `$activePage` (`tiendas` o `titulos`, también en crear, editar y eliminar) y `$basePath = '../../'`.

  Las variables se definen después de toda la lógica: sesión, CSRF, validación del id, consultas, códigos HTTP y redirecciones. Se conservan las funciones locales (`e()`, `formatDecimal()`, `datetimeLocalValue()`…).
- **Funcionalidad conservada:**
  - El HTML propio de las vistas en 12 estados GET se comparó antes y después de la integración: listados, formularios, editar y eliminar, y respuestas 400 y 404. Es **idéntico byte a byte** (normalizando el token CSRF), con los mismos códigos HTTP.
  - `dashboard.css` no cambió y no se añadió JavaScript.
- **Corrección mínima (defecto previo de la fase 2):** ante un error de conexión, `views/tiendas/index.php` y el POST de `views/tiendas/crear.php` mostraban el mensaje genérico pero respondían 200. Se añadió `http_response_code(500)` en sus dos `catch`, igual que en las vistas de títulos. El caso de `tiendas/crear.php` se comprobó mediante POST, porque su GET no consulta MySQL. Ni los modelos ni los controladores cambiaron.
- **Navegación:**
  - Las nueve páginas tienen la misma barra, el mismo menú (Inicio, Tiendas, Títulos) con el módulo activo y el mismo pie.
  - Los formularios, los botones Cancelar y las redirecciones siguen con sus rutas relativas (`index.php`, `editar.php?id=…`).
- **Favicon:** las nueve páginas enlazan `assets/img/favicon.svg`. En todo el recorrido no hubo **ninguna** petición a `favicon.ico`: el 404 de las fases anteriores desapareció.
- **Pruebas (2026-12-03): 57/57 PASS.**
  - **Recorrido en Chrome 158 headless (30 pruebas):**
    - **Dashboard:** conteos 7/18/3; los cuatro accesos rápidos.
    - **Tiendas:** 7 filas; alta del temporal `Z944` con mensaje de éxito; edición (id de solo lectura); cancelar y confirmar la eliminación; vuelven a ser 7.
    - **Títulos:** 18 filas; alta del temporal `ZZ4401`, con el publicador de un selector dinámico de 3 opciones; edición con cambio de publicador; guardar sin cambios conserva `19.99`, `0.30000000000000004`, el 0 y los segundos de la fecha; cancelar y confirmar la eliminación; vuelven a ser 18.
    - **Revisión de las nueve páginas** a 1366×768 y 390×844: estructura única, Bootstrap una vez con SRI, `dashboard.css`, `favicon.svg`, módulo activo, pie al fondo, sin desbordamiento, botones utilizables, y menú móvil que se abre y se cierra en cada página.
    - **Tablas:** se desplazan dentro de `.table-responsive`.
    - **Subdirectorio:** navegación completa bajo `/cursos/BookManager/`, con un POST de validación incluido, sin salir del prefijo.
    - **Consola:** sin errores.
  - **Seguridad y validación por HTTP (27 pruebas):**
    - campos obligatorios con los valores conservados; ids duplicados (6380, BU1032);
    - precio negativo rechazado, precio 0 aceptado y NULL conservado al editar sin cambios;
    - publicador inexistente rechazado;
    - ids inválidos 400 e inexistentes 404, conservando el dashboard;
    - CSRF ausente, vacío o inválido → 400;
    - un GET de `eliminar.php` no escribe nada;
    - eliminación con referencias rechazada (6380, BU1032);
    - redirecciones 303;
    - el mensaje de éxito de títulos no aparece en tiendas y se muestra una sola vez;
    - error de conexión (`php -n`) en las nueve páginas (en `tiendas/crear.php`, mediante POST): HTTP 500, con el dashboard y un mensaje genérico, sin detalles internos;
    - sin avisos "headers already sent" en los logs.
  - **Temporales:** `Z944`, `Z945`, `ZZ4401`, `ZZ4402` y `ZZ4403`, inexistentes antes de las pruebas. Se eliminaron mediante el CRUD, con una limpieza garantizada en un `finally` que no tuvo que borrar nada. `MC3026` no se tocó.
  - **Fallos de las pruebas, corregidos en los scripts:**
    - se esperaba que `tipo` fuera obligatorio, pero es opcional desde la fase 3;
    - el GET de `tiendas/crear.php` no usa MySQL, así que el error de conexión se comprobó con un POST;
    - los `required` de HTML5 impedían enviar el formulario vacío, y se usó `noValidate` solo para comprobar la validación del servidor.
- **Revisión visual:** se revisaron las 11 capturas. El diseño es coherente con la plantilla aprobada, con espaciados uniformes, formularios en dos columnas en escritorio y en una en móvil, y mensajes visibles. No hizo falta ningún cambio visual.
- **Evidencias** (en `docs/evidencias/fase-4/`; se conservan la 01 a la 06):
  - `07-tiendas-listado.png`, `08-tiendas-crear.png`, `09-tiendas-editar.png` y `10-tiendas-eliminar.png`;
  - `11-titulos-listado.png`, `12-titulos-crear.png`, `13-titulos-editar.png` y `14-titulos-eliminar.png`;
  - `15-tiendas-movil.png`, `16-titulos-movil.png` y `17-menu-movil.png`.
- **Checksums:** iguales a la 4.14 antes y después de todas las pruebas, con 7 tiendas, 18 títulos, 3 publicadores, 11 tablas, 313 registros y ningún temporal.

### 4.21 Seguridad y preparación para Alwaysdata (tarea 5.1)

- **Estado de Git al empezar:** rama `feature/dashboard` (`9c1d13f`, igual que `origin/feature/dashboard`, árbol limpio). La fase 4 **no** está en `main` (`2cd8e1d`) ni en `origin/main` (`cd53f21`, merge del PR #1 de la fase 3), y la rama `feature/deployment` no existe. No se cambió de rama ni se hizo merge: los cambios de la 5.1 quedan sin commit sobre `feature/dashboard`.
- **Configuración de la base de datos** (`config/Database.php`):
  - Si `php.ini` define `bookmanager.config_file`, se usa **solo** ese archivo, con la ruta absoluta de la configuración privada. Si falta, no se puede leer, no devuelve un array o le falta una clave obligatoria (`host`, `port` entero, `dbname`, `username`, `password`, `charset`), se lanza una `RuntimeException` sin rutas ni valores, y **nunca** se recurre a `database.local.php`.
  - Sin la directiva (desarrollo), se usa `config/database.local.php` como antes.
  - Se lee con `get_cfg_var()`, que solo consulta `php.ini`: no depende de `HTTP_HOST`, de GET ni de un `.user.ini`.
  - Se eligió una directiva de `php.ini` en lugar de la variable de entorno `BOOKMANAGER_CONFIG_FILE` porque la documentación de Alwaysdata no describe variables de entorno ni `SetEnv` para PHP web, y sí un `php.ini` por sitio. La alternativa (un `database.local.php` en el servidor) y sus riesgos están en `docs/despliegue-alwaysdata.md`, sección 7.
- **Precisión de DOUBLE:** `Titulo::doubleParam()` usa ahora `sprintf('%.17h')` (corrección mínima autorizada). `%g` depende de `LC_NUMERIC`: con una configuración regional de coma decimal enviaba `19,989999999999998`, y MySQL rechazaba el `INSERT` (`1265 Data truncated`). `%h` usa siempre el punto. En la configuración regional `C` ambos dan el mismo texto en 15 valores de prueba.
- **Apache** (`.htaccess`):
  - `Require all denied` en `models/`, `controllers/` e `includes/` (antes vacíos) y en `database/` y `docs/` (nuevos).
  - El `.htaccess` raíz añade `Options -Indexes` y bloquea `.sql`, `.md`, respaldos (`.bak`, `.old`, `.orig`, `.save`, `.swp`, `~`), logs, scripts (`.ps1`, `.sh`, `.bat`), `.ini`, YAML, archivos comprimidos y `database.local.php`/`database.example.php`. Conserva las reglas anteriores para archivos ocultos, Docker y `.git/`.
  - `views/.htaccess` solo tiene un comentario: las ocho vistas son puntos de entrada públicos. `index.php`, `dashboard.css` y `favicon.svg` no se bloquean.
- **PHP** (`.user.ini`, nuevo): `display_errors=Off`, `log_errors=On`, `zend.exception_ignore_args=On`, sesión `BOOKMANAGERSID` con `use_strict_mode`, `HttpOnly` y `SameSite=Lax`. `session.cookie_secure` y `session.cookie_path=/bookmanager/` quedan comentados hasta verificar HTTPS y el sitio. `display_startup_errors` y `expose_php` van en el `php.ini` del sitio.
- **Errores:** las 12 llamadas a `error_log()` registran solo la página o el controlador y el mensaje de la excepción. No se muestran SQL, trazas, rutas ni credenciales.
- **Paquete de despliegue:** `deploy/preparar-despliegue.ps1` copia 28 archivos de una lista permitida a una carpeta temporal fuera del repositorio. Comprueba que no haya archivos prohibidos ni contraseñas locales (sin mostrarlas) y genera un manifiesto SHA-256. No se conecta al servidor.
- **Documentación:** nueva `docs/despliegue-alwaysdata.md` con los datos confirmados de la cuenta (21 secciones: base de destino vacía, MariaDB, importación, verificación, configuración privada, PHP, paquete, SCP, actualizaciones, archivos privados en el servidor, logs, errores 500, respaldo y vuelta atrás). Se actualizaron a Alwaysdata las referencias de este plan, de `docs/entorno-desarrollo.md` y de `database/README.md` que describen el plan vigente. Las de la sección 17 de `entorno-desarrollo.md` (Composer, descartado) se conservan como historia.
- **MariaDB:** solo revisión estática, sin una instancia de prueba. `dblibreria.sql` no tiene `CREATE DATABASE`, `USE`, `SET`, `DROP` ni sintaxis exclusiva de MySQL 8, y las consultas de los modelos son SQL estándar sin el nombre de la base. Pendiente de confirmar en la 5.3 y la 5.5. El archivo no se modificó (SHA-256 igual).
- **Pruebas (2026-12-03), en local (PHP 8.3.37, MySQL 8.4): 62/62 PASS, más las comprobaciones del paquete.**
  - **`Database` (12):**
    - archivo local;
    - archivo privado alternativo mediante la directiva, comprobado también con una contraseña errónea que da 1045 sin recurrir al local;
    - directiva con un archivo inexistente, vacía o que apunta a una carpeta;
    - configuración incompleta o con tipos inválidos (`dbname`, `port` como texto, `host` en blanco, `username` nulo);
    - un archivo que no devuelve un array;
    - ausencia de `database.local.php` sin directiva.
  - **Precisión con configuración regional `es-ES` (8):** `19.99`, `0.30000000000000004`, 17 cifras, `0.000001`, `123456789012345.67`, valores grandes y pequeños, 0 y vacío → NULL, y guardar sin cambios, todo exacto. La misma prueba con `%.17g` falló 5 de 8.
  - **HTTP bajo `/bookmanager/` (26):**
    - router que simula el subdirectorio, con los ajustes de `.user.ini` pasados por `-d`;
    - las seis páginas de entrada, conteos 7/18/3, cookie de sesión;
    - enlaces sin dominio ni rutas desde la raíz;
    - CSS y favicon, Bootstrap con SRI;
    - CSRF ausente o inválido → 400;
    - CRUD completo del temporal `Z951` con redirecciones 303 relativas;
    - precio negativo, XSS escapado, `BU1032` protegido, 404 controlado;
    - nada fuera del prefijo.
  - **Errores (16, 8 por escenario):** seis páginas por GET, el POST de `tiendas/crear.php` y los avisos "No disponible" del dashboard, con PHP sin `pdo_mysql` y con la directiva apuntando a un archivo inexistente: HTTP 500, mensaje genérico, sin detalles internos. El log muestra el mensaje controlado sin la ruta.
  - **Paquete:** 28 archivos exactos sin archivos privados; manifiesto verificado con `sha256sum -c` e idéntico con Windows PowerShell 5.1 y PowerShell 7; rechaza un destino dentro del repositorio o ya existente. Durante la prueba se corrigió el script: `Get-FileHash` no se cargaba en PowerShell 5.1 lanzado desde Git Bash, y el manifiesto tenía finales CRLF.
  - **Credenciales:** las tres contraseñas locales no aparecen en ningún archivo versionable ni en los 26 commits de todas las ramas, y `.env` y `config/database.local.php` nunca se versionaron.
  - **No probado en local:** `.htaccess` y `.user.ini` (`php -S` no los interpreta; no hay Apache local) y MariaDB. Quedan pendientes en la 5.3 y la 5.5.
- **Datos:** temporales `Z951` y `ZZ9001`–`ZZ9006`, eliminados mediante el CRUD o en un `finally`, más los de la prueba de control con `%.17g` (dos registros, borrados en el `finally`). Checksums iguales a la 3.7 antes y después, con 7/18/3, 11 tablas, 313 registros y `MC3026` intacto.

## 5. Reglas generales del proyecto

1. Usar POO con **propiedades privadas**.
2. Usar **PDO con sentencias preparadas** en todas las consultas (`prepare()` + `execute()`).
3. Cargar las clases con `require_once` y `__DIR__`.
4. **Validar los formularios en PHP**, en el controlador.
5. No permitir **precios negativos**.
6. No permitir **nombres de tienda vacíos**.
7. **Cargar las editoriales desde la base de datos** y comprobar en el servidor que la elegida existe.
8. **Mantener los identificadores originales al editar** (no se pueden modificar).
9. **Impedir eliminaciones que dejen referencias huérfanas.**
10. **Escapar los datos al renderizar HTML** con `htmlspecialchars()`.
11. Proteger los formularios de escritura con un **token CSRF**.
12. **No versionar credenciales.**
13. **Impedir el acceso HTTP directo** a `config/` y a otros archivos internos (`.htaccess`).
14. Usar exclusivamente **datos de demostración**.
15. **No modificar el esquema SQL** sin autorización.
16. **No agregar funcionalidades** que el profesor no solicite.

## 6. Alcance funcional

| Módulo | Contenido |
|---|---|
| Dashboard | Página de inicio con un resumen (totales de tiendas, títulos y editoriales) y navegación |
| Tiendas | Listar, crear, editar y eliminar |
| Títulos | Listar (con el nombre de la editorial), crear y editar con selector de editoriales, y eliminar |
| Publicadores | Solo lectura: alimentan el selector de títulos |

**Fuera del alcance:** usuarios y roles, CRUD de editoriales y autores, ventas, inventario, pagos, API REST, reportes PDF desde el sistema, búsqueda y paginación.

### Requerimientos

| ID | Requerimiento |
|---|---|
| RF-01 | Dashboard con navegación entre Inicio, Tiendas y Títulos |
| RF-02 | Mensajes de éxito y de error, y errores de validación junto a cada campo |
| RF-03 | Confirmación antes de eliminar (vista `eliminar.php`) |
| RF-04 | CRUD de tiendas, con campos obligatorios, sin identificadores duplicados, con aviso si la tienda no existe y bloqueo de eliminaciones con referencias |
| RF-05 | CRUD de títulos, con precio ≥ 0 o vacío, campos obligatorios, sin identificadores duplicados y bloqueo de eliminaciones con referencias |
| RF-06 | Selector de editoriales cargado desde `publicadores`, con la editorial actual preseleccionada al editar |
| RNF | PHP 8.x, POO, PDO preparado, Bootstrap 5 adaptable, sin credenciales expuestas, protección contra SQL injection, XSS y CSRF, GitHub y Alwaysdata |

## 7. Base de datos

Ver los detalles en `docs/modelo-datos.md` y `database/README.md`.

- **Fuente de verdad:** `database/dblibreria.sql`, un volcado de phpMyAdmin de 2008 con 313 registros de ejemplo (7 tiendas, 18 títulos y 3 editoriales), importado el 2026-12-03. El esquema es idéntico al de la reconstrucción provisional anterior, así que **el plan no cambia**.
- 11 tablas MyISAM `latin1`, **sin claves foráneas** ni `AUTO_INCREMENT`.
- Los datos originales tienen inconsistencias en tablas auxiliares (ventas huérfanas, autores mal escritos). **No se corrigen** porque BookManager no modifica esas tablas.
- Identificadores `VARCHAR` asignados manualmente: `id_tienda` (4), `id_titulo` (6), `id_pub` (4).
- `titulos.precio` es `DOUBLE NULL`, y `notas`, `fecha_pub` y `contrato` son obligatorias.

### Decisiones vigentes (D1–D9)

| ID | Decisión |
|---|---|
| D1 | **Cerrada:** se usa el volcado de phpMyAdmin como fuente de verdad (esquema idéntico al reconstruido) |
| D2 | `precio` admite `NULL` ("sin precio"). Si tiene valor, debe ser ≥ 0 |
| D3 | `precio` y `avance` como `?float`. Formatear a 2 decimales al mostrar (los `DOUBLE` tienen límites de precisión) |
| D4 | `contrato` como `string` (`VARCHAR(1)`), sin convertirlo a booleano |
| D5 | `notas` admite `''`, nunca `NULL` |
| D6 | Identificadores: obligatorios y con longitud máxima real, sin patrones inventados |
| D7 | Rechazar la eliminación si hay referencias. **Tiendas:** `ventas`, `descuento`, `detalle_venta`. **Títulos:** `detalle_venta`, `titulo_autor`, `derechos` |
| D8 | Identificadores inmutables al editar |
| D9 | Conservar MyISAM, sin claves foráneas |

En la arquitectura simplificada, **las validaciones de D2, D5 y D6 se hacen en los controladores** y **las comprobaciones de D7 son métodos de los modelos**. Estas comprobaciones en PHP no equivalen a claves foráneas ni a transacciones (ver `docs/modelo-datos.md`, sección 22.1).

## 8. Seguridad

| Riesgo | Medida |
|---|---|
| SQL injection | Solo `prepare()` + `execute()` con parámetros. Nunca concatenar datos del usuario en SQL |
| XSS | `htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')` en toda salida |
| CSRF | Token en `$_SESSION`, campo oculto en cada formulario POST, comparado con `hash_equals()` |
| Escritura por GET | Crear, editar y eliminar solo por `POST` |
| Credenciales | `config/database.local.php` (usuario `bookmanager_app`) y `.env` excluidos en `.gitignore`. `database.example.php` y `.env.example` solo tienen placeholders (ver `docs/entorno-desarrollo.md`, sección 13). En producción, archivo privado fuera de `www/` indicado por la directiva `bookmanager.config_file` de `php.ini` (sección 4.21) |
| Archivos internos | `Require all denied` en `config/`, `models/`, `controllers/`, `includes/`, `database/` y `docs/`. El `.htaccess` raíz desactiva el listado de directorios y bloquea archivos ocultos (`.env`, `.user.ini`), `.git/`, Docker, SQL, Markdown, respaldos, logs y scripts. `views/`, `index.php` y `assets/` siguen públicos. **Solo funciona en Apache**: pendiente de verificar en Alwaysdata (5.5) |
| Errores | En producción no se muestran mensajes internos de PDO al usuario. Respuesta 500 con mensaje genérico y detalle en el log; `display_errors`, `display_startup_errors` y `expose_php` desactivados en el `php.ini` del sitio |
| Acceso | **Sin autenticación ni control de acceso** (fuera del alcance). CSRF no es autenticación: cualquiera con la URL puede usar los CRUD |

## 9. Plan de implementación

### Fase 1 — Configuración

- [x] 1.1 Preparar MySQL e importar la base de datos.
- [x] 1.2 Simplificar la estructura del proyecto.
- [x] 1.3 Configurar `.gitignore` y credenciales.
- [x] 1.4 Implementar `Database.php` y probar PDO.

### Fase 2 — CRUD de tiendas

- [x] 2.1 Implementar el modelo `Tienda`.
- [x] 2.2 Implementar `TiendaController`.
- [x] 2.3 Implementar el listado.
- [x] 2.4 Implementar la creación.
- [x] 2.5 Implementar la edición.
- [x] 2.6 Implementar la eliminación.
- [x] 2.7 Probar el CRUD completo.

**Fase 2 completada (2026-12-03):** CRUD de tiendas implementado y validado en navegador (sección 4.7). Integrada en `main`.

### Fase 3 — CRUD de títulos

- [x] 3.1 Implementar el modelo `Publicador`.
- [x] 3.2 Implementar el modelo `Titulo`.
- [x] 3.3 Implementar `TituloController`.
- [x] 3.4 Implementar el listado.
- [x] 3.5 Implementar la creación con selector de editoriales.
- [x] 3.6 Implementar la edición.
- [x] 3.7 Implementar la eliminación.
- [x] 3.8 Probar el CRUD completo.

**Fase 3 completada (2026-12-03):** CRUD de títulos implementado y validado en navegador (sección 4.15). Integrada en `main`.

### Fase 4 — Dashboard

- [x] 4.1 Integrar una plantilla Bootstrap 5.
- [x] 4.2 Implementar header, sidebar y footer.
- [x] 4.3 Implementar la página de inicio.
- [x] 4.4 Unificar las vistas y la navegación.

**Fase 4 completada (2026-12-03):** dashboard, componentes compartidos e integración de las ocho vistas CRUD, validados en navegador (secciones 4.17–4.20). Commits en la rama `feature/dashboard` (`be901e4`…`9c1d13f`), publicada en `origin`. **Pendiente de integrar en `main`** (comprobado en la 5.1).

### Fase 5 — Entrega

- [x] 5.1 Realizar las pruebas finales y la revisión de seguridad (en local; lo que requiere Apache, MariaDB o el hosting queda para la 5.3–5.5, sección 4.21).
- [ ] 5.2 Subir el proyecto a GitHub.
- [ ] 5.3 Importar la base de datos en Alwaysdata.
- [ ] 5.4 Desplegar la aplicación.
- [ ] 5.5 Verificar la URL pública.
- [ ] 5.6 Preparar el PDF de entrega (2-3 páginas).

## 10. Pruebas

Pruebas manuales documentadas con capturas en `docs/evidencias/`. Casos mínimos por módulo:

- Listar, crear, editar y eliminar un registro válido. **Las 7 tiendas y 17 de los 18 títulos originales tienen referencias**: para probar una eliminación correcta, crear primero un registro de prueba y eliminarlo.
- Intentar eliminar un registro original con referencias (por ejemplo, la tienda `7066` o el título `BU1032`) → bloqueado con un mensaje.
- Mostrar los títulos sin precio (`MC3026`, `PC9999`) como "Sin precio", y editar `MC3026`, que tiene `notas` vacías.
- Comprobar que nombres con `'` o `&` (`Barnum's`, `News & Brews`) se muestran y guardan correctamente.
- Crear con el nombre de tienda vacío → error.
- Crear un título con precio negativo → error. Precio vacío → se guarda `NULL`.
- Crear con un identificador duplicado (también en minúsculas) → error.
- Elegir una editorial inexistente manipulando el formulario → error.
- Enviar un formulario sin token CSRF o con uno inválido → rechazado.
- Escribir `<script>` en un campo de texto → se muestra escapado.

## 11. Despliegue en Alwaysdata

Procedimiento completo en `docs/despliegue-alwaysdata.md` (tarea 5.1). Sustituye al despliegue en InfinityFree previsto hasta la fase 4.

- **Destino:** `https://yeilenramos.alwaysdata.net/bookmanager/`, en `/home/yeilenramos/www/bookmanager/`.
- **Base de datos:** MariaDB, base y usuario `yeilenramos_bookmanager` en `mysql-yeilenramos.alwaysdata.net:3306`, charset `utf8mb4`. Ya existen. El nombre de la base sale de la configuración privada. En desarrollo sigue siendo `dblibreria`.
- **Configuración:** `/home/yeilenramos/private/bookmanager/database.php`, fuera de `www/`, indicada por la directiva `bookmanager.config_file` del `php.ini` del sitio. No se sube `config/database.local.php`.
- **Se suben** solo los 28 archivos de la lista permitida de `deploy/preparar-despliegue.ps1`: `index.php`, `.htaccess`, `.user.ini`, `config/` (`Database.php` y `.htaccess`), `models/`, `controllers/`, `includes/`, `views/`, `assets/css/dashboard.css` y `assets/img/favicon.svg`.
- **No se suben:** `.git/`, `.env*`, `.gitignore`, `.gitattributes`, `config/database.local.php`, `config/database.example.php`, `database/`, `docs/`, `deploy/`, `compose.yaml`, `README.md` ni los marcadores vacíos de `assets/`.

Pasos:

1. Confirmar que la base de destino es `yeilenramos_bookmanager` y que está **vacía**, anotar la versión de MariaDB y comprobar MyISAM (5.3).
2. Importar `dblibreria.sql` una sola vez y verificar 11 tablas y 313 registros (5.3).
3. Crear la configuración privada y el `php.ini` del sitio, con PHP 8.3 y `pdo_mysql` (5.4).
4. Preparar el paquete con el script y subirlo por SCP (5.4).
5. Comprobar los archivos del servidor, las protecciones `.htaccess`, los dos CRUD y la URL pública (5.5).
6. Hacer capturas sin credenciales y publicar la URL en el `README.md`.

Las actualizaciones posteriores reemplazan solo el código y **no** reimportan la base de datos.

## 12. Entrega y rúbrica (20 puntos)

| Criterio | Puntos | Evidencia |
|---|---:|---|
| Arquitectura POO | 5 | Clases `Database`, `Tienda`, `Titulo`, `Publicador` y controladores, con propiedades privadas, constructores y separación MVC |
| Seguridad PDO | 3 | Todas las consultas con `prepare()` y `execute()` |
| Funcionalidad CRUD | 5 | Crear, leer, actualizar y eliminar tiendas y títulos, con el selector de editoriales |
| Interfaz UI/UX | 2 | Dashboard Bootstrap 5, menú lateral, tablas y formularios |
| Despliegue y entrega | 5 | URL pública, MySQL remoto, repositorio en GitHub y PDF |

**PDF (2-3 páginas):**

1. Descripción, tecnologías y arquitectura POO.
2. Capturas del dashboard y de los CRUD.
3. Capturas de Alwaysdata, la base de datos, el repositorio y la URL pública.

No incluir contraseñas ni credenciales en las capturas.
