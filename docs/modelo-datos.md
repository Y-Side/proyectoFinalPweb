# Modelo de datos — BookManager

> Tarea **BM-F1-01 (1.1)**, **actualizada el 2026-12-03** tras importar la nueva fuente de verdad. Análisis contra MySQL 8.4.13 (`bookmanager-mysql`).
>
> **Procedencia vigente:** `database/dblibreria.sql` es un **volcado de phpMyAdmin de 2008** de `dblibreria`, con 313 registros, designado como fuente de verdad por el autor del proyecto. Sustituye a la reconstrucción provisional con datos sintéticos. **El esquema es idéntico al de la reconstrucción**: lo comprobé en `information_schema` antes y después del reemplazo. Solo cambiaron los datos (ver sección 3).

**Convención de este documento:**

- **[Confirmado]**: hecho verificado con consultas a MySQL (`DESCRIBE`, `SHOW CREATE TABLE`, `information_schema`, `COUNT(*)`).
- **[Interpretación]**: deducción sobre el propósito funcional o sobre relaciones que **no** están declaradas en el esquema.
- **[Recomendación]**: propuesta para la implementación. No existe en MySQL.

---

## 1. Introducción

Este documento describe el esquema real de `dblibreria` tal como quedó en MySQL después de importarlo. Es la referencia para implementar, en fases posteriores, los modelos, los controladores y los formularios de BookManager (arquitectura MVC simplificada, ver `docs/Plan.md`), sin hacer suposiciones sobre la persistencia.

## 2. Alcance del modelo de datos

- **Tablas que usa BookManager directamente:** `tiendas` (CRUD), `titulos` (CRUD) y `publicadores` (solo consulta: selector de editoriales y listado).
- **Tablas auxiliares:** las otras 8. Se conservan **sin cambios** y se documentan porque guardan referencias lógicas a las tablas principales que afectan a las eliminaciones.
- Fuera de alcance: modificar el esquema, convertir el motor, crear claves foráneas y corregir datos.

## 3. Fuente de verdad del esquema

| Elemento | Valor |
|---|---|
| Archivo | `database/dblibreria.sql` (34617 bytes, SHA-256 `39a84ea046b2846799ca372eea39efee88f31bf8c2fcac44654959638342ad37`) |
| Origen | Volcado de phpMyAdmin 2.7.0-pl2 (MySQL 5.0.18) del 20-05-2008, según su cabecera |
| Designación | Fuente de verdad del desarrollo, decidida por el autor del proyecto el 2026-12-03 |
| Datos | 313 registros de un conjunto didáctico (tiendas, editoriales y autores ficticios), en inglés |
| Estado verificado | La información de este documento se obtuvo de **MySQL después de la importación**, no solo del análisis estático |

**Historial:** la tarea 1.1 se hizo primero sobre una reconstrucción provisional (SHA-256 `0f131066…66df5103`, 54 registros sintéticos, basada en el esquema publicado en <https://es.scribd.com/document/704756292/Base-Datos-Libreria-sql>). Al reemplazarla, el esquema de `information_schema` (columnas, tipos, nulabilidad, defaults, PK, índices, motor y collation) resultó **idéntico**. Las secciones 6 a 12, 14, 15, 18 y 19 siguen siendo válidas sin cambios de fondo. La base provisional quedó respaldada en `../respaldos/dblibreria-provisional-sintetica-20261203.sql`.

## 4. Inventario completo de tablas

[Confirmado]: `SHOW TABLES`, `information_schema.TABLES`, `COUNT(*)` y `information_schema.COLUMNS`.

| Tabla | Columnas | Registros | Motor | Collation | Clave primaria | Propósito aparente [Interpretación] |
|---|---:|---:|---|---|---|---|
| `autores` | 9 | 22 | MyISAM | latin1_swedish_ci | `id_autor` | Autores de libros |
| `biografias` | 2 | 6 | MyISAM | latin1_swedish_ci | `id_autor` | Biografía de cada autor (1:0..1) |
| `derechos` | 4 | 86 | MyISAM | latin1_swedish_ci | (`id_titulo`, `rango_bajo`, `rango_alto`) | Tramos de regalías por título |
| `descuento` | 5 | 4 | MyISAM | latin1_swedish_ci | **Ninguna** | Descuentos generales o por tienda |
| `detalle_venta` | 5 | 112 | MyISAM | latin1_swedish_ci | (`id_tienda`, `num_orden`, `id_titulo`) | Líneas de cada orden de venta |
| `fotografias` | 2 | 0 | MyISAM | latin1_swedish_ci | `id_autor` | Foto de cada autor (1:0..1) |
| `publicadores` | 4 | 3 | MyISAM | latin1_swedish_ci | `id_pub` | Editoriales |
| `tiendas` | 8 | 7 | MyISAM | latin1_swedish_ci | `id_tienda` | Tiendas o librerías |
| `titulo_autor` | 4 | 25 | MyISAM | latin1_swedish_ci | (`id_autor`, `id_titulo`) | Relación N:M entre títulos y autores |
| `titulos` | 10 | 18 | MyISAM | latin1_swedish_ci | `id_titulo` | Libros |
| `ventas` | 3 | 30 | MyISAM | latin1_swedish_ci | **Ninguna** | Cabecera de órdenes de venta |

Total: **11 tablas, 56 columnas, 313 registros.**

## 5. Clasificación de tablas principales y auxiliares

| Clasificación | Tablas | Participación en BookManager |
|---|---|---|
| **Principal (CRUD)** | `tiendas`, `titulos` | Crear, listar, editar y eliminar |
| **Principal (consulta)** | `publicadores` | Selector de editorial en el formulario de títulos y listado de solo lectura |
| **Auxiliar que referencia a `tiendas`** | `ventas`, `descuento`, `detalle_venta` | Indirecta: bloquean o condicionan la eliminación y el cambio de identificador de tiendas |
| **Auxiliar que referencia a `titulos`** | `detalle_venta`, `titulo_autor`, `derechos` | Indirecta: bloquean o condicionan la eliminación y el cambio de identificador de títulos |
| **Auxiliar sin relación con el alcance** | `autores`, `biografias`, `fotografias` | Ninguna. Se conservan sin cambios |

## 6. Diccionario de la tabla `tiendas`

[Confirmado]: `DESCRIBE`, `SHOW CREATE TABLE`, `SHOW INDEX` y `information_schema`.

```sql
CREATE TABLE `tiendas` (
  `id_tienda` varchar(4) NOT NULL,
  `nombre_tienda` varchar(40) NOT NULL,
  `direcc_tienda` varchar(40) NOT NULL,
  `ciudad` varchar(15) NOT NULL,
  `estado` varchar(2) NOT NULL,
  `pais` varchar(3) NOT NULL,
  `cod_postal` varchar(5) NOT NULL,
  `terminos` varchar(6) NOT NULL,
  PRIMARY KEY (`id_tienda`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1
```

| # | Columna | Tipo SQL | Longitud máx. | Nulo | Default | PK | FK | UNIQUE | AUTO_INC | CHECK | Generada |
|---|---|---|---:|---|---|---|---|---|---|---|---|
| 1 | `id_tienda` | VARCHAR | 4 | NO | — | **Sí** | No | Sí (por PK) | No | No | No |
| 2 | `nombre_tienda` | VARCHAR | 40 | NO | — | No | No | No | No | No | No |
| 3 | `direcc_tienda` | VARCHAR | 40 | NO | — | No | No | No | No | No | No |
| 4 | `ciudad` | VARCHAR | 15 | NO | — | No | No | No | No | No | No |
| 5 | `estado` | VARCHAR | 2 | NO | — | No | No | No | No | No | No |
| 6 | `pais` | VARCHAR | 3 | NO | — | No | No | No | No | No | No |
| 7 | `cod_postal` | VARCHAR | 5 | NO | — | No | No | No | No | No | No |
| 8 | `terminos` | VARCHAR | 6 | NO | — | No | No | No | No | No | No |

- **Identificador:** código alfanumérico `VARCHAR(4)` **asignado manualmente**. No es entero ni autogenerado. En los datos actuales todos tienen 4 dígitos (`5023`, `6380`, `7066`, `7067`, `7131`, `7896`, `8042`), pero ese patrón **no** es una restricción del esquema. Una venta referencia `'380'` (sección 20).
- Ninguna columna tiene valor por defecto ni admite `NULL`: **las 8 son obligatorias** al insertar.
- Valores observados en los datos actuales: `terminos` ∈ {`Net 30` ×3, `Net 60` ×4}, `pais` = `USA`, `estado` ∈ {CA, MA, OR, WA}. Algunos nombres tienen `'` o `&` (`Barnum's`, `News & Brews`). El nombre más largo tiene 36 caracteres de un máximo de 40.

## 7. Diccionario de la tabla `titulos`

[Confirmado]

```sql
CREATE TABLE `titulos` (
  `id_titulo` varchar(6) NOT NULL,
  `titulo` varchar(60) NOT NULL,
  `tipo` varchar(15) NOT NULL,
  `id_pub` varchar(4) NOT NULL,
  `precio` double DEFAULT NULL,
  `avance` double DEFAULT NULL,
  `total_ventas` int DEFAULT NULL,
  `notas` varchar(255) NOT NULL,
  `fecha_pub` datetime NOT NULL,
  `contrato` varchar(1) NOT NULL,
  PRIMARY KEY (`id_titulo`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1
```

| # | Columna | Tipo SQL | Longitud / precisión | Nulo | Default | PK | FK | UNIQUE | AUTO_INC | CHECK | Generada |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `id_titulo` | VARCHAR | 6 | NO | — | **Sí** | No | Sí (por PK) | No | No | No |
| 2 | `titulo` | VARCHAR | 60 | NO | — | No | No | No | No | No | No |
| 3 | `tipo` | VARCHAR | 15 | NO | — | No | No | No | No | No | No |
| 4 | `id_pub` | VARCHAR | 4 | NO | — | No | **No declarada** | No | No | No | No |
| 5 | `precio` | DOUBLE | Coma flotante de doble precisión (8 bytes). **Sin escala fija** | SÍ | `NULL` | No | No | No | No | No | No |
| 6 | `avance` | DOUBLE | Ídem | SÍ | `NULL` | No | No | No | No | No | No |
| 7 | `total_ventas` | INT | Entero con signo de 32 bits. El script decía `INT(11)` y MySQL 8.4 descartó el ancho | SÍ | `NULL` | No | No | No | No | No | No |
| 8 | `notas` | VARCHAR | 255 | NO | — | No | No | No | No | No | No |
| 9 | `fecha_pub` | DATETIME | Precisión de segundos (fsp 0) | NO | — | No | No | No | No | No | No |
| 10 | `contrato` | VARCHAR | 1 | NO | — | No | No | No | No | No | No |

- **Identificador:** código alfanumérico `VARCHAR(6)` **asignado manualmente**. En los datos actuales el patrón es 2 letras y 4 dígitos (`BU1032`, `PS3333`), pero **no** es una restricción del esquema. Hay un título que ocupa los 60 caracteres de `titulo`.
- **`precio` es `DOUBLE`, no `DECIMAL`**: no hay precisión ni escala declaradas. Ver el hallazgo H2.
- **`id_pub`** guarda el código de la editorial, pero **no** tiene clave foránea ni índice.
- **`contrato`** es `VARCHAR(1)`, **no** `TINYINT`. Valores observados: `'1'` (16) y `'0'` (2). No hay restricción sobre los valores permitidos.
- **`tipo`** es texto libre `VARCHAR(15)`, sin `ENUM` ni catálogo. Valores observados (en inglés): `business` ×4, `mod_cook` ×2, `popular_comp` ×3, `psychology` ×5, `trad_cook` ×3 y `UNDECIDED` ×1.

## 8. Diccionario de la tabla `publicadores`

[Confirmado]

```sql
CREATE TABLE `publicadores` (
  `id_pub` varchar(4) NOT NULL,
  `nombre_pub` varchar(30) NOT NULL,
  `ciudad` varchar(15) NOT NULL,
  `estado` varchar(2) NOT NULL,
  PRIMARY KEY (`id_pub`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1
```

| # | Columna | Tipo SQL | Longitud | Nulo | Default | PK | FK | UNIQUE | AUTO_INC | CHECK | Generada |
|---|---|---|---:|---|---|---|---|---|---|---|---|
| 1 | `id_pub` | VARCHAR | 4 | NO | — | **Sí** | No | Sí (por PK) | No | No | No |
| 2 | `nombre_pub` | VARCHAR | 30 | NO | — | No | No | **No** | No | No | No |
| 3 | `ciudad` | VARCHAR | 15 | NO | — | No | No | No | No | No | No |
| 4 | `estado` | VARCHAR | 2 | NO | — | No | No | No | No | No | No |

- **Identificador:** código `VARCHAR(4)` asignado manualmente. En los datos actuales hay 3 editoriales: `0736` New Age Books (Boston, MA), `0877` Binnet & Hardley (Washington, DC) y `1389` Algodata Infosystems (Berkeley, CA).
- **Columna con el nombre de la editorial:** `nombre_pub`. No tiene restricción `UNIQUE`: el esquema permite nombres repetidos.
- La tabla **no tiene columna de país**, a diferencia de `tiendas` y `autores`.

## 9. Claves primarias

[Confirmado]: `information_schema.TABLE_CONSTRAINTS` y `STATISTICS`.

| Tabla | Clave primaria | Tipo | Simple o compuesta |
|---|---|---|---|
| `autores` | `id_autor` | VARCHAR(11) | Simple |
| `biografias` | `id_autor` | VARCHAR(11) | Simple |
| `derechos` | `id_titulo`, `rango_bajo`, `rango_alto` | VARCHAR(6), INT, INT | Compuesta (3) |
| `detalle_venta` | `id_tienda`, `num_orden`, `id_titulo` | VARCHAR(4), VARCHAR(18), VARCHAR(6) | Compuesta (3) |
| `fotografias` | `id_autor` | VARCHAR(11) | Simple |
| `publicadores` | `id_pub` | VARCHAR(4) | Simple |
| `tiendas` | `id_tienda` | VARCHAR(4) | Simple |
| `titulo_autor` | `id_autor`, `id_titulo` | VARCHAR(11), VARCHAR(6) | Compuesta (2) |
| `titulos` | `id_titulo` | VARCHAR(6) | Simple |
| `descuento` | — | — | **Sin clave primaria** |
| `ventas` | — | — | **Sin clave primaria** |

**Ninguna clave primaria es autoincremental ni entera.** Todas las de las tablas principales son códigos de texto asignados por quien inserta el registro.

> **Comparación de claves [Confirmado por la collation]:** con `latin1_swedish_ci` las comparaciones **no distinguen mayúsculas de minúsculas** y, por ser `PAD SPACE`, **ignoran los espacios finales**. Para la clave primaria, `bu1032` y `BU1032` son el mismo valor, y `'7066 '` es igual a `'7066'`. Insertar uno cuando existe el otro produce el error 1062 (duplicado).

## 10. Claves foráneas

[Confirmado]: las tres consultas devuelven 0.

```sql
SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'dblibreria';  -- 0
SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA = 'dblibreria' AND REFERENCED_TABLE_NAME IS NOT NULL;                              -- 0
SELECT CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = 'dblibreria';     -- solo PRIMARY KEY
```

**No existe ninguna clave foránea declarada.** Además, el motor MyISAM **ignora** las cláusulas `FOREIGN KEY` aunque se escriban. Por instrucción expresa no se agregaron claves foráneas ni se cambió el motor.

### Relaciones lógicas inferidas [Interpretación]

Se deducen porque las columnas tienen el **mismo nombre y tipo** que una clave primaria de otra tabla, y porque la gran mayoría de los datos cumplen la relación. Hay algunas excepciones en R2, R6 y R8 (sección 20). **No son restricciones existentes.**

| # | Tabla origen | Columna(s) origen | Tabla referenciada | Columna(s) referenciada(s) | Nulabilidad origen | Cardinalidad deducida |
|---|---|---|---|---|---|---|
| R1 | `titulos` | `id_pub` | `publicadores` | `id_pub` | NOT NULL | Cada título tiene 1 editorial; cada editorial tiene 0..N títulos |
| R2 | `ventas` | `id_tienda` | `tiendas` | `id_tienda` | NOT NULL | 1 tienda : 0..N ventas |
| R3 | `descuento` | `id_tienda` | `tiendas` | `id_tienda` | NOT NULL | 1 tienda : 0..N descuentos |
| R4 | `detalle_venta` | `id_tienda` | `tiendas` | `id_tienda` | NOT NULL | 1 tienda : 0..N líneas |
| R5 | `detalle_venta` | `id_titulo` | `titulos` | `id_titulo` | NOT NULL | 1 título : 0..N líneas |
| R6 | `detalle_venta` | `id_tienda`, `num_orden` | `ventas` | `id_tienda`, `num_orden` | NOT NULL | 1 orden : 0..N líneas. **`ventas` no tiene PK ni UNIQUE sobre ese par**, así que el esquema no garantiza el lado "1" |
| R7 | `titulo_autor` | `id_titulo` | `titulos` | `id_titulo` | NOT NULL | N:M títulos-autores (tabla puente) |
| R8 | `titulo_autor` | `id_autor` | `autores` | `id_autor` | NOT NULL | N:M |
| R9 | `derechos` | `id_titulo` | `titulos` | `id_titulo` | NOT NULL | 1 título : 0..N tramos |
| R10 | `biografias` | `id_autor` | `autores` | `id_autor` | NOT NULL (PK) | 1 autor : 0..1 biografía |
| R11 | `fotografias` | `id_autor` | `autores` | `id_autor` | NOT NULL (PK) | 1 autor : 0..1 fotografía |

La cardinalidad "0..N" del lado referenciado sale de que la columna de origen no es única. El "0..1" de R10 y R11 sale de que la columna de origen es la clave primaria.

## 11. Índices y restricciones

[Confirmado]: `information_schema.STATISTICS`, `CHECK_CONSTRAINTS` y `COLUMNS`.

| Tabla | Índice | Único | Columnas |
|---|---|---|---|
| `autores` | PRIMARY | Sí | `id_autor` |
| `biografias` | PRIMARY | Sí | `id_autor` |
| `derechos` | PRIMARY | Sí | `id_titulo`, `rango_bajo`, `rango_alto` |
| `descuento` | `id_tienda` | **No** | `id_tienda` |
| `detalle_venta` | PRIMARY | Sí | `id_tienda`, `num_orden`, `id_titulo` |
| `fotografias` | PRIMARY | Sí | `id_autor` |
| `publicadores` | PRIMARY | Sí | `id_pub` |
| `tiendas` | PRIMARY | Sí | `id_tienda` |
| `titulo_autor` | PRIMARY | Sí | `id_autor`, `id_titulo` |
| `titulos` | PRIMARY | Sí | `id_titulo` |
| `ventas` | `id_tienda` | **No** | `id_tienda` |

- Restricciones `CHECK`: **0**.
- Restricciones `UNIQUE` aparte de las PK: **0**.
- Columnas `AUTO_INCREMENT` o generadas: **0**.
- `titulos.id_pub` **no tiene índice**. Con pocos registros no afecta, pero las consultas `JOIN publicadores` o `WHERE id_pub = ?` recorren la tabla completa.
- Las únicas restricciones de dominio que aplica MySQL son el tipo, la longitud y `NOT NULL`, que se aplican estrictamente porque `sql_mode` incluye `STRICT_TRANS_TABLES`.

## 12. Diagrama entidad-relación

Representa el esquema real. **Todas las líneas son discontinuas** (`..`) porque **ninguna relación está declarada como clave foránea**: son relaciones lógicas inferidas (sección 10).

```mermaid
erDiagram
    publicadores ||..o{ titulos : "id_pub (logica, sin FK)"
    tiendas ||..o{ ventas : "id_tienda (logica)"
    tiendas ||..o{ descuento : "id_tienda (logica)"
    tiendas ||..o{ detalle_venta : "id_tienda (logica)"
    ventas |o..o{ detalle_venta : "id_tienda+num_orden (logica, ventas sin PK)"
    titulos ||..o{ detalle_venta : "id_titulo (logica)"
    titulos ||..o{ titulo_autor : "id_titulo (logica)"
    autores ||..o{ titulo_autor : "id_autor (logica)"
    titulos ||..o{ derechos : "id_titulo (logica)"
    autores ||..o| biografias : "id_autor (logica)"
    autores ||..o| fotografias : "id_autor (logica)"

    publicadores {
        varchar id_pub PK "varchar(4)"
        varchar nombre_pub "varchar(30)"
        varchar ciudad "varchar(15)"
        varchar estado "varchar(2)"
    }
    tiendas {
        varchar id_tienda PK "varchar(4)"
        varchar nombre_tienda "varchar(40)"
        varchar direcc_tienda "varchar(40)"
        varchar ciudad "varchar(15)"
        varchar estado "varchar(2)"
        varchar pais "varchar(3)"
        varchar cod_postal "varchar(5)"
        varchar terminos "varchar(6)"
    }
    titulos {
        varchar id_titulo PK "varchar(6)"
        varchar titulo "varchar(60)"
        varchar tipo "varchar(15)"
        varchar id_pub "varchar(4), sin FK"
        double precio "NULL"
        double avance "NULL"
        int total_ventas "NULL"
        varchar notas "varchar(255)"
        datetime fecha_pub
        varchar contrato "varchar(1)"
    }
    ventas {
        varchar id_tienda "varchar(4), indice"
        varchar num_orden "varchar(18)"
        datetime fecha
    }
    detalle_venta {
        varchar id_tienda PK "varchar(4)"
        varchar num_orden PK "varchar(18)"
        varchar id_titulo PK "varchar(6)"
        int cantidad
        int descuento
    }
    descuento {
        varchar id_tienda "varchar(4), indice"
        varchar tipo_descuento "varchar(20)"
        int cant_min
        int cant_max
        double descuento
    }
    autores {
        varchar id_autor PK "varchar(11)"
        varchar apellido "varchar(15)"
        varchar nombre "varchar(15)"
        varchar telefono "varchar(12)"
        varchar direccion "varchar(20)"
        varchar ciudad "varchar(15)"
        varchar estado "varchar(2)"
        varchar pais "varchar(3)"
        int cod_postal
    }
    titulo_autor {
        varchar id_autor PK "varchar(11)"
        varchar id_titulo PK "varchar(6)"
        varchar ord_au "varchar(1)"
        int derechos
    }
    derechos {
        varchar id_titulo PK "varchar(6)"
        int rango_bajo PK
        int rango_alto PK
        int derechos
    }
    biografias {
        varchar id_autor PK "varchar(11)"
        varchar biografia "varchar(255)"
    }
    fotografias {
        varchar id_autor PK "varchar(11)"
        varchar fotografia "varchar(15)"
    }
```

## 13. Relaciones directas e indirectas relevantes

**Directas sobre las tablas principales [Interpretación, sin FK]:**

- `publicadores` → `titulos` (R1): es la relación que usa el formulario de títulos.
- `tiendas` ← `ventas`, `descuento`, `detalle_venta` (R2, R3, R4).
- `titulos` ← `detalle_venta`, `titulo_autor`, `derechos` (R5, R7, R9).

**Indirectas:**

- `publicadores` → `titulos` → `detalle_venta` / `titulo_autor` / `derechos`: al eliminar una editorial, sus títulos quedarían huérfanos (aunque BookManager no elimina editoriales).
- `tiendas` → `ventas` → `detalle_venta` (R6): una orden pertenece a una tienda y sus líneas repiten `id_tienda`.
- `titulos` ↔ `autores` a través de `titulo_autor` (N:M).

**Uso en los datos actuales [Confirmado]:**

| Indicador | Valor |
|---|---|
| Tiendas referenciadas por al menos una tabla auxiliar | **7 de 7** (todas) |
| Títulos referenciados por al menos una tabla auxiliar | **17 de 18**. Solo `MC3026` no tiene referencias |
| Editoriales sin títulos | 0 de 3 (`0736`: 5 títulos, `0877`: 7, `1389`: 6) |

## 14. Comportamiento referencial ante eliminación y actualización

[Confirmado]: no hay claves foráneas, así que **no existe `ON DELETE` ni `ON UPDATE`** (ni `RESTRICT`, ni `CASCADE`, ni `SET NULL`).

Consecuencias:

| Operación | Qué hace MySQL | Riesgo |
|---|---|---|
| `DELETE FROM tiendas WHERE id_tienda = ?` con ventas asociadas | **Lo permite** | Deja huérfanos en `ventas`, `descuento` y `detalle_venta` |
| `DELETE FROM titulos WHERE id_titulo = ?` con referencias | **Lo permite** | Deja huérfanos en `detalle_venta`, `titulo_autor` y `derechos` |
| `UPDATE tiendas SET id_tienda = ?` | **Lo permite** | Las referencias de las tablas auxiliares siguen apuntando al código anterior |
| `UPDATE titulos SET id_titulo = ?` | **Lo permite** | Igual que el caso anterior |
| `INSERT INTO titulos` con un `id_pub` que no existe | **Lo permite** | Título con editorial inexistente |

Además, MyISAM **no soporta transacciones**: `BEGIN` / `ROLLBACK` no deshacen cambios en estas tablas. Una secuencia de varias sentencias que falla a mitad deja aplicados los cambios previos.

**[Recomendación]** La integridad referencial tiene que comprobarla BookManager: los **modelos** ofrecen la comprobación de referencias y los **controladores** la usan antes de eliminar (ver las secciones 16 y 17). El usuario autorizó no cambiar el motor ni agregar claves foráneas.

## 15. Mapeo preliminar de columnas SQL a propiedades PHP

Solo documentación: **las clases no se crean en esta tarea.**

Tipos que devuelve PDO, verificados con PHP 8.3 y mysqlnd, con `ATTR_EMULATE_PREPARES` en `true` y en `false`:

- `DOUBLE` → `float`
- `INT` → `int`
- `DATETIME` → `string` `'Y-m-d H:i:s'`
- `VARCHAR` → `string`

> En la arquitectura simplificada (`docs/Plan.md`) **no hay clases de entidad separadas**: estas propiedades son las propiedades privadas de los modelos `Tienda`, `Titulo` y `Publicador`.

### Modelo `Tienda` ← `tiendas`

| Columna SQL | Propiedad PHP | Tipo SQL | Tipo PHP | Nulable | Justificación |
|---|---|---|---|---|---|
| `id_tienda` | `idTienda` | VARCHAR(4) | `string` | No | Código asignado manualmente. Conservar los posibles ceros a la izquierda |
| `nombre_tienda` | `nombreTienda` | VARCHAR(40) | `string` | No | — |
| `direcc_tienda` | `direccTienda` | VARCHAR(40) | `string` | No | El nombre de la propiedad refleja la columna real (`direcc`) |
| `ciudad` | `ciudad` | VARCHAR(15) | `string` | No | — |
| `estado` | `estado` | VARCHAR(2) | `string` | No | Código de estado o provincia de 2 caracteres |
| `pais` | `pais` | VARCHAR(3) | `string` | No | Código de país de 3 caracteres |
| `cod_postal` | `codPostal` | VARCHAR(5) | `string` | No | **No convertir a int**: perdería ceros iniciales (`02108`) |
| `terminos` | `terminos` | VARCHAR(6) | `string` | No | Condiciones de pago (`Net 30`) |

### Modelo `Titulo` ← `titulos`

| Columna SQL | Propiedad PHP | Tipo SQL | Tipo PHP | Nulable | Justificación |
|---|---|---|---|---|---|
| `id_titulo` | `idTitulo` | VARCHAR(6) | `string` | No | Código alfanumérico manual |
| `titulo` | `titulo` | VARCHAR(60) | `string` | No | — |
| `tipo` | `tipo` | VARCHAR(15) | `string` | No | Texto libre, sin catálogo |
| `id_pub` | `idPub` | VARCHAR(4) | `string` | No | Código de la editorial. Conservar ceros iniciales |
| `precio` | `precio` | DOUBLE NULL | `?float` | **Sí** | La columna es binaria de coma flotante: guardarla como `string` en PHP **no** recupera una precisión que MySQL no conserva. Ver H2 y D3 |
| `avance` | `avance` | DOUBLE NULL | `?float` | **Sí** | Mismo criterio que `precio` |
| `total_ventas` | `totalVentas` | INT NULL | `?int` | **Sí** | — |
| `notas` | `notas` | VARCHAR(255) | `string` | No | Obligatoria en la base (sin default). Ver D5 |
| `fecha_pub` | `fechaPub` | DATETIME | `DateTimeImmutable` | No | Convertir desde y hacia el formato `'Y-m-d H:i:s'` |
| `contrato` | `contrato` | VARCHAR(1) | `string` | No | **No es TINYINT** y no hay restricción de valores. Se observan `'0'` y `'1'`. Tratarlo como `bool` es una decisión pendiente (D4) |

### Modelo `Publicador` ← `publicadores`

| Columna SQL | Propiedad PHP | Tipo SQL | Tipo PHP | Nulable | Justificación |
|---|---|---|---|---|---|
| `id_pub` | `idPub` | VARCHAR(4) | `string` | No | Valor de cada `<option>` del selector |
| `nombre_pub` | `nombrePub` | VARCHAR(30) | `string` | No | Texto visible de cada `<option>` |
| `ciudad` | `ciudad` | VARCHAR(15) | `string` | No | — |
| `estado` | `estado` | VARCHAR(2) | `string` | No | — |

## 16. Implicaciones para el CRUD de tiendas

| Aspecto | Implicación |
|---|---|
| Campos obligatorios al crear | **Los 8**, incluido `id_tienda`: no hay defaults ni nulos. Con `STRICT_TRANS_TABLES`, omitir uno produce el error 1364 |
| Campos opcionales | Ninguno |
| Campos con valor por defecto | Ninguno |
| Identificador | Lo escribe el usuario en el formulario de alta. MySQL no lo genera. Hay que comprobar antes que no exista, teniendo en cuenta que la comparación no distingue mayúsculas ni espacios finales (sección 9) |
| Campos actualizables | Los 7 que no son clave. **[Recomendación]** `id_tienda` debería ser inmutable en la edición, porque cambiarlo deja huérfanas las referencias (sección 14) |
| Conflictos de eliminación | MySQL **no** los impide. Antes de eliminar hay que comprobar `ventas`, `descuento` y `detalle_venta`. Si hay referencias, el controlador rechaza la operación con un mensaje. En los datos actuales **las 7 tiendas tienen referencias**: para probar una eliminación correcta hay que crear antes una tienda de prueba |
| Validaciones | Ver la sección 19 |

## 17. Implicaciones para el CRUD de títulos

| Aspecto | Implicación |
|---|---|
| Campos obligatorios al crear | `id_titulo`, `titulo`, `tipo`, `id_pub`, `notas`, `fecha_pub`, `contrato` |
| Campos opcionales | `precio`, `avance`, `total_ventas` (todos `DEFAULT NULL`) |
| Campos con valor por defecto | Solo los tres anteriores, con default `NULL` |
| Precio | `DOUBLE NULL`. No hay escala ni restricción de signo: MySQL **acepta precios negativos**. `NULL` significa "sin precio asignado" (es el caso de `MC3026` y `PC9999`) y no equivale a `0`. Precios actuales: de 2.99 a 23, sin ceros ni negativos |
| Editorial | `id_pub VARCHAR(4) NOT NULL`, **sin FK**. MySQL acepta códigos inexistentes, así que el controlador debe comprobar que existe en `publicadores` |
| Fechas | `fecha_pub DATETIME NOT NULL`, sin restricción de rango. El modo `NO_ZERO_DATE` / `NO_ZERO_IN_DATE` rechaza `0000-00-00`. El rango válido de DATETIME es 1000-01-01 a 9999-12-31. No hay ninguna regla que prohíba fechas futuras |
| Campos actualizables | Los 9 que no son clave. **[Recomendación]** `id_titulo` debería ser inmutable en la edición |
| Conflictos de eliminación | MySQL **no** los impide. Antes de eliminar hay que comprobar `detalle_venta`, `titulo_autor` y `derechos`. En los datos actuales, **17 de 18** títulos tienen referencias. El único que se puede eliminar sin conflicto es `MC3026` |
| Validaciones | Ver la sección 19 |

## 18. Consulta de publicadores

| Aspecto | Valor |
|---|---|
| Identificador real | `id_pub` VARCHAR(4) |
| Nombre de la editorial | `nombre_pub` VARCHAR(30) |
| Campos mínimos para el selector | `id_pub` (valor) y `nombre_pub` (texto). Consulta sugerida: `SELECT id_pub, nombre_pub FROM publicadores ORDER BY nombre_pub` |
| Relación con títulos | Lógica: `titulos.id_pub` → `publicadores.id_pub`, sin FK. Cada editorial tiene 0..N títulos. Hoy las 3 editoriales tienen títulos (5, 7 y 6) |
| Nombres repetidos | El esquema los permite (no hay UNIQUE). En los datos actuales no hay ninguno. Si apareciera uno, el selector tendría opciones con el mismo texto |

## 19. Validaciones requeridas

### 19.1 Restricciones que impone MySQL [Confirmado]

| Regla | Columnas | Efecto con el `sql_mode` actual |
|---|---|---|
| `NOT NULL` | Todas, excepto `titulos.precio`, `avance` y `total_ventas` | Error 1048 o 1364 |
| Longitud máxima de `VARCHAR(n)` en caracteres | Todas las `VARCHAR` | Error 1406 "Data too long" (modo estricto, sin truncar) |
| Unicidad de la PK, sin distinguir mayúsculas ni espacios finales | `id_tienda`, `id_titulo`, `id_pub` | Error 1062 |
| Tipo numérico | `precio`, `avance` (DOUBLE) y `total_ventas` (INT) | Error 1366 si el valor no es numérico |
| Fecha válida y distinta de cero | `fecha_pub` | Error 1292 |
| Charset `latin1` | Columnas de texto | Error 1366 con caracteres que no existen en `latin1`. Las tildes y la ñ sí existen |

**MySQL no impone:** existencia de la editorial, precio no negativo, nombre no vacío (`''` cumple `NOT NULL`), formato de los códigos, valores permitidos de `contrato` ni ausencia de referencias al eliminar.

### 19.2 Reglas exigidas expresamente por el profesor

| Regla | Columna | ¿La garantiza MySQL? | Implementación |
|---|---|---|---|
| El nombre de la tienda no puede estar vacío | `tiendas.nombre_tienda` | **No**: `NOT NULL` acepta `''` | Validar `trim($nombre) !== ''` |
| El precio no puede ser negativo | `titulos.precio` | **No** | Si tiene valor, validar `>= 0`. `NULL` está permitido por el esquema (ver D2) |
| La editorial se elige entre los `publicadores` existentes | `titulos.id_pub` | **No** (sin FK) | Selector cargado desde `publicadores` **y** comprobación en el servidor de que el `id_pub` recibido existe |

### 19.3 Recomendaciones adicionales [Recomendación, no existen en MySQL]

- **Identificadores:** obligatorios, sin espacios al inicio ni al final, con longitud máxima (4 para tienda y editorial, 6 para título) y sin duplicados antes de insertar, comparando sin distinguir mayúsculas. No se impone un formato concreto (decisión D6).
- **Longitudes:** validar `mb_strlen()` contra la longitud de cada columna, para dar un mensaje claro en lugar del error 1406.
- **`cod_postal`:** tratarlo como texto. Validar longitud ≤ 5 y, si se decide, el formato numérico.
- **`estado`** (2 caracteres) y **`pais`** (3 caracteres): longitud máxima y, opcionalmente, mayúsculas.
- **Precio:** numérico, finito, ≥ 0, con un máximo de 2 decimales en el formulario. El campo vacío se convierte en `NULL`.
- **`avance` ≥ 0** y **`total_ventas` entero ≥ 0** cuando tengan valor.
- **`fecha_pub`:** fecha válida en el rango de DATETIME.
- **`contrato`:** limitarlo a `'0'` o `'1'` (ver D4).
- **Caracteres:** rechazar o avisar de caracteres que no existen en `latin1`.
- **Eliminación:** comprobar las referencias de las tablas auxiliares antes de cualquier `DELETE` (secciones 16 y 17).

## 20. Análisis de los datos existentes

Solo consultas de lectura sobre los 313 registros actuales. **No se corrigió ningún dato.**

### 20.1 Tablas principales

| Comprobación | Resultado |
|---|---|
| `titulos.id_pub` sin editorial (R1) | 0 |
| `titulos.precio` / `avance` / `total_ventas` en `NULL` | 2 / 2 / 2 (`MC3026` y `PC9999`, ambos con `contrato = '0'`) |
| Precios negativos / iguales a 0 | 0 / 0 |
| Rango de precios | 2.99 a 23 |
| `notas` vacías (`''`) | 1 (`MC3026`, además con `tipo = 'UNDECIDED'`). Es compatible con D5 |
| Nombres vacíos (`tiendas`, `titulos`, `publicadores`), tras `TRIM` | 0 |
| Nombres duplicados en tiendas o editoriales | 0 |
| Identificadores con patrón distinto del observado | 0 (`id_tienda` y `id_pub` con 4 dígitos, `id_titulo` con 2 letras y 4 dígitos) |
| `tiendas.cod_postal` sin 5 dígitos | 0 |
| Longitud máxima observada: `nombre_tienda` / `titulo` / `nombre_pub` / `notas` | 36/40, **60/60**, 20/30, 198/255 |
| Rango de `fecha_pub` | 1985-06-12 a 2000-01-10 |
| `contrato` | `'1'` ×16, `'0'` ×2 |
| Caracteres especiales para HTML | Sí: `'` y `&` (`Barnum's`, `News & Brews`, `Binnet & Hardley`, `The Busy Executive's Database Guide`) |
| Caracteres fuera de ASCII | 0 |

### 20.2 Integridad de las relaciones lógicas (anomalías del volcado original)

| Relación | Anomalía | Detalle |
|---|---|---|
| R2 `ventas` → `tiendas` | 1 venta huérfana | `id_tienda = '380'`, orden `234518`, del 1987-09-30. No existe la tienda `380` |
| R6 `detalle_venta` → `ventas` | 4 líneas sin cabecera | Orden `6380/234518` (títulos `BU1032`, `BU2075`, `MC3021`, `TC4203`). **[Interpretación]** La cabecera parece ser la venta `380/234518`, con el `id_tienda` truncado |
| R3 `descuento` → `tiendas` | 3 descuentos con `id_tienda = ''` | `Initial Customer`, `Volume Discount` y `Huge Volume Discount`: son descuentos generales, sin tienda. La columna es `NOT NULL`, por eso se guarda `''` |
| R8 `titulo_autor` → `autores` | 7 filas con un autor inexistente (5 autores distintos) | **[Interpretación]** Cuatro identificadores de `autores` están truncados o mal escritos (`172-32-117`, `213-46-891`, `238-95-776`, `267-41-239O`, este último con la letra O) y no coinciden con `172-32-1176`, `213-46-8915`, `238-95-7766` y `267-41-2394` de `titulo_autor`. `427-17-2319` no existe en `autores` |
| R4, R5, R7, R9, R10 | Sin anomalías | 0 huérfanos |

**Efecto en BookManager:**

- Las anomalías están en tablas auxiliares que BookManager **no modifica**. No afectan al CRUD salvo en un punto: `MC3021` y otros títulos tienen referencias en `detalle_venta` y no se pueden eliminar (D7).
- La tienda `6380` tiene referencias por `detalle_venta` y por su propia venta, así que tampoco se puede eliminar.
- La venta `380` no impide eliminar ninguna tienda existente.

### 20.3 Consecuencias para las pruebas

- **Todas las tiendas (7 de 7)** y **17 de 18 títulos** tienen referencias. Para probar una eliminación correcta hay que **crear antes un registro de prueba** y eliminarlo. `MC3026` es el único título original que se puede eliminar.
- Los títulos `MC3026` y `PC9999` sirven para comprobar cómo se muestra un precio `NULL` ("Sin precio").
- `MC3026` tiene `notas = ''`: el formulario de edición debe aceptarlo (D5).
- Un título ocupa los 60 caracteres de `titulo`, así que el formulario debe permitir esa longitud exacta.

## 21. Hallazgos y discrepancias

| ID | Hallazgo | Tipo |
|---|---|---|
| H1 | **No hay claves foráneas, todas las tablas son MyISAM y no hay transacciones.** La integridad referencial y la atomicidad tiene que darlas la aplicación | Confirmado |
| H2 | **`titulos.precio` es `DOUBLE` y no `DECIMAL`.** No se puede representar con exactitud monetaria (2.99 o 19.99 se guardan como aproximación binaria). La guía de mapeo del enunciado presuponía `DECIMAL` → `string` | Discrepancia con el enunciado |
| H3 | Todos los identificadores son `VARCHAR` asignados manualmente. **Ninguno es `AUTO_INCREMENT`** | Confirmado |
| H4 | La collation `latin1_swedish_ci` hace que las claves no distingan mayúsculas ni espacios finales | Confirmado |
| H5 | `ventas` y `descuento` **no tienen clave primaria**. El par (`id_tienda`, `num_orden`) de `ventas` no es único | Confirmado |
| H6 | `titulos.id_pub` no tiene índice | Confirmado |
| H7 | `titulos.notas` es `NOT NULL` y no tiene default: es obligatoria en la base aunque funcionalmente parezca opcional | Confirmado |
| H8 | `contrato` es `VARCHAR(1)`, no booleano. `tipo` es texto libre | Confirmado |
| H9 | `autores.cod_postal` es `INT` (pierde ceros), a diferencia de `tiendas.cod_postal` `VARCHAR(5)` | Confirmado, fuera de alcance |
| H10 | Las tablas son `latin1` y la conexión es `utf8mb4`. MySQL convierte de forma transparente, pero los caracteres fuera de `latin1` fallan | Confirmado |
| H11 | MySQL 8.4 descarta el ancho de los enteros (`INT(11)` → `int`) y emite el aviso 1681 | Confirmado |
| H12 | Los nombres de tablas y columnas coinciden con los del enunciado (`tiendas`, `titulos`, `publicadores`). No hay discrepancias de nombre | Confirmado |
| H13 | ~~El esquema no procede del archivo original y los datos son sintéticos~~ **Resuelto el 2026-12-03:** la fuente de verdad es ahora el volcado de phpMyAdmin de 2008, con un esquema idéntico al de la reconstrucción | Procedencia |
| H14 | Los datos originales tienen **inconsistencias referenciales** en tablas auxiliares: 1 venta huérfana, 4 líneas sin cabecera, 3 descuentos sin tienda y 7 filas de `titulo_autor` sin autor. **No se corrigieron** (sección 20.2) | Confirmado |
| H15 | Todas las tiendas y 17 de 18 títulos tienen referencias: con los datos originales casi nada se puede eliminar (D7) | Confirmado |

## 22. Decisiones pendientes

### 22.1 Decisiones adoptadas (BM-F1-02, 2026-12-03)

El autor del proyecto resolvió las decisiones D1 a D9 al iniciar la tarea BM-F1-02. **Son decisiones de diseño para fases futuras y todavía no están implementadas en PHP ni en SQL.** Prevalecen sobre las recomendaciones de las secciones 15 a 19 si alguna las contradice.

| ID | Tema | Decisión adoptada | Estado |
|---|---|---|---|
| D1 | Procedencia del esquema | Seguir de forma provisional con el esquema reconstruido (Scribd, datos sintéticos) y compararlo con el archivo original del profesor cuando esté disponible | **Cerrada (2026-12-03).** Comparé el volcado de phpMyAdmin de 2008 con la reconstrucción: el esquema es idéntico. Se importó y es la fuente de verdad |
| D2 | Títulos sin precio | Permitir `NULL` en `titulos.precio`, respetando el esquema. La regla "precio no negativo" solo se aplica cuando hay un valor | Adoptada |
| D3 | Campos monetarios | Mapear los campos `DOUBLE` (`precio`, `avance`) a `?float` en PHP. **Limitación:** un `DOUBLE` es binario de coma flotante y no representa con exactitud la mayoría de los decimales (24.95 se guarda como una aproximación). Las sumas y comparaciones pueden acumular errores de redondeo. Hay que redondear o formatear a 2 decimales al mostrar y comparar con tolerancia o tras redondear. Convertir a `string` en PHP no recupera una precisión que la columna no guarda | Adoptada |
| D4 | Campo `contrato` | Representarlo como `string`, respetando `VARCHAR(1)`. **No** convertirlo automáticamente a `bool` | Adoptada |
| D5 | Campo `notas` | Permitir la cadena vacía `''`, pero nunca `NULL` (la columna es `NOT NULL` sin default). Si el formulario llega sin notas, se guarda `''` | Adoptada |
| D6 | Identificadores | Validar solo la obligatoriedad y la longitud real: `id_tienda` ≤ 4, `id_titulo` ≤ 6 e `id_pub` ≤ 4 caracteres. **No** se imponen patrones adicionales (como `^\d{4}$`). Se conservan como `string` alfanuméricos | Adoptada |
| D7 | Eliminaciones | Rechazar la eliminación si hay referencias lógicas. **Tiendas:** comprobar `ventas`, `descuento` y `detalle_venta`. **Títulos:** comprobar `detalle_venta`, `titulo_autor` y `derechos` | Adoptada |
| D8 | Cambio de identificadores | Los identificadores son **inmutables** al editar | Adoptada |
| D9 | Motor de almacenamiento | Conservar **MyISAM** y no agregar claves foráneas sin una autorización posterior | Adoptada |

> **Advertencia sobre integridad (D7 y D9).** Las comprobaciones de referencias que haga BookManager en PHP **no equivalen** a las garantías de las claves foráneas y las transacciones de InnoDB:
>
> - Hay una **condición de carrera** entre el `SELECT` que comprueba las referencias y el `DELETE`: otra conexión puede insertar una referencia entre las dos sentencias.
> - Solo protegen los cambios que pasan por la aplicación. Una sentencia SQL directa (DBeaver, phpMyAdmin, scripts) puede dejar huérfanos sin que nada lo impida.
> - MyISAM no tiene transacciones: una operación de varias sentencias que falla a mitad **no se revierte**.
> - MySQL no rechaza un `id_pub` inexistente: solo lo impide la validación del controlador.
>
> Las comprobaciones en PHP reducen el riesgo en el uso normal de la aplicación, pero no garantizan la integridad referencial a nivel de base de datos.

### 22.2 Registro original de decisiones (BM-F1-01)

Tabla tal como se redactó en BM-F1-01. Se conserva como historial. El estado vigente es el de la sección 22.1.

| ID | Decisión | Opciones / recomendación | Quién decide |
|---|---|---|---|
| D1 | Comparar con el archivo original del profesor cuando esté disponible | Calcular el diff del esquema y actualizar este documento si difiere | Autor del proyecto |
| D2 | ¿Se permite crear títulos sin precio (`NULL`)? | El esquema lo permite. La regla "precio no negativo" no lo prohíbe. Recomendación: permitirlo y mostrarlo como "Sin precio" | Autor / profesor |
| D3 | Cómo tratar `precio` y `avance` (DOUBLE) en PHP | Recomendación: `?float`, validar un máximo de 2 decimales y formatear al mostrar. Cambiar a `DECIMAL(10,2)` requeriría modificar el esquema y **no está autorizado** | Autor |
| D4 | ¿`contrato` se trata como booleano (`'0'`/`'1'`)? | Recomendación: control de dos estados que guarde `'0'`/`'1'` como `string` | Autor |
| D5 | ¿`notas` es obligatoria en el formulario? | La base la exige (NOT NULL, sin default). Opciones: campo obligatorio, o enviar `''` cuando el usuario la deje vacía | Autor |
| D6 | Formato obligatorio de los identificadores | Hoy solo hay límite de longitud. ¿Se impone `^\d{4}$` para tiendas y `^[A-Z]{2}\d{4}$` para títulos? | Autor / profesor |
| D7 | Política de eliminación con referencias | Recomendación: bloquear (conflicto). La alternativa de borrar en cascada desde la aplicación no es atómica con MyISAM | Autor |
| D8 | ¿Se permite cambiar `id_tienda` / `id_titulo` al editar? | Recomendación: no (inmutables) | Autor |
| D9 | Conversión a InnoDB y claves foráneas | **No autorizada.** Queda registrada como posible mejora futura | Autor / profesor |

## 23. Evidencias de verificación

Todas las consultas se ejecutaron el 2026-12-03 contra `bookmanager-mysql` (MySQL 8.4.13) con el usuario `bookmanager_app`, a través del cliente del contenedor. No se muestran credenciales.

### 23.1 Reemplazo por la fuente de verdad (vigente)

| # | Consulta o comando | Resultado resumido |
|---|---|---|
| R1 | `sha256sum database/dblibreria.sql` | `39a84ea0…42ad37`, archivo sin modificar |
| R2 | `grep` estático: fechas cero, `TYPE=`, `SET`/`LOCK`, escapes `\`, `DROP`, `CREATE DATABASE`, `USE`, `FOREIGN KEY`, `AUTO_INCREMENT` | 0 en todos los casos. Datos 100 % ASCII |
| R3 | `mysqldump --no-tablespaces --skip-extended-insert dblibreria` → `../respaldos/dblibreria-provisional-sintetica-20261203.sql` | Código 0, 14469 bytes, 11 `CREATE TABLE`, 54 `INSERT`, `Dump completed` |
| R4 | `DROP TABLE` de las 11 tablas provisionales (solo en `dblibreria`) | 0 tablas restantes. La base, el usuario y sus permisos se mantienen |
| R5 | `mysql --show-warnings dblibreria < dblibreria.sql` | Código 0, 0 errores, 10 avisos 1681. **Sin adaptaciones** |
| R6 | `diff` de `information_schema` (COLUMNS, STATISTICS, TABLES) antes y después | **Idéntico** |
| R7 | `COUNT(*)` por tabla frente a los `INSERT` del archivo | 22, 6, 86, 4, 112, 0, 3, 7, 25, 18, 30 = **313**, igual tabla por tabla |
| R8 | `REFERENTIAL_CONSTRAINTS` | 0 |
| R9 | `SHOW DATABASES` (root, solo lectura) | `dblibreria` y las bases de sistema. No se tocó ninguna otra |
| R10 | PDO desde PHP 8.3 con `bookmanager_app`: `SELECT 1`, `VERSION()`, `DATABASE()` y una consulta preparada con `JOIN` | `1`, `8.4.13`, `dblibreria`; `BU1032` → `Algodata Infosystems` |
| R11 | 30 comprobaciones de calidad de datos más el detalle de las anomalías | Sección 20 |

### 23.2 Análisis original sobre la reconstrucción provisional (historial)

| # | Consulta o comando | Resultado resumido |
|---|---|---|
| E1 | `sha256sum database/dblibreria.sql`, antes y después | `0f131066…66df5103`, sin cambios |
| E2 | `grep` de DROP, CREATE DATABASE, USE, ALTER, FOREIGN KEY, AUTO_INCREMENT y DELETE/UPDATE/TRUNCATE fuera de comentarios | 0 en todos los casos |
| E3 | `SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='dblibreria'`, antes de importar | 0 |
| E4 | `mysql --show-warnings dblibreria < dblibreria.sql` | Código de salida 0, 0 errores, 10 avisos 1681 |
| E5 | `SELECT VERSION(), DATABASE(); SHOW TABLES;` | 8.4.13, `dblibreria`, 11 tablas |
| E6 | `information_schema.TABLES` (motor, collation) | 11 × MyISAM / `latin1_swedish_ci` |
| E7 | `COUNT(*)` por tabla | 4, 4, 4, 2, 4, 0, 5, 8, 8, 12, 3 (54 en total) |
| E8 | `DESCRIBE`, `SHOW CREATE TABLE` y `SHOW INDEX` de `tiendas`, `titulos` y `publicadores` | Reproducidos en las secciones 6 a 8 |
| E9 | `TABLE_CONSTRAINTS` | 9 PRIMARY KEY. Sin FK, UNIQUE ni CHECK |
| E10 | `REFERENTIAL_CONSTRAINTS` y `KEY_COLUMN_USAGE` con `REFERENCED_TABLE_NAME` | 0 y 0 |
| E11 | `CHECK_CONSTRAINTS` | 0 |
| E12 | `STATISTICS` | 11 índices (sección 11) |
| E13 | `COLUMNS` con EXTRA o GENERATION_EXPRESSION | 0 |
| E14 | 38 comprobaciones de calidad de datos (huérfanos, NULL, negativos, vacíos, patrones, duplicados) | Sección 20 |
| E15 | Script PHP temporal con PDO: tipos devueltos para `TE0001` | `precio` float, `total_ventas` int, `fecha_pub` string, `contrato` string |
| E16 | `@@sql_mode` | `ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES, NO_ZERO_IN_DATE, NO_ZERO_DATE, ERROR_FOR_DIVISION_BY_ZERO, NO_ENGINE_SUBSTITUTION` |
