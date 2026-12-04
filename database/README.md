# Base de datos `dblibreria`

> **Fuente de verdad (desde el 2026-12-03):** `dblibreria.sql` es un **volcado de phpMyAdmin de 2008** de la base `dblibreria`. El autor del proyecto lo designó como fuente de verdad del desarrollo. Sustituye a la reconstrucción provisional con datos sintéticos usada en la tarea 1.1. El esquema de ambos es idéntico; solo cambian los datos.

## 1. Descripción

`dblibreria` es la base de datos de una librería: editoriales (`publicadores`), títulos, autores, tiendas, ventas y tablas de soporte. BookManager usa directamente `tiendas`, `titulos` y `publicadores`. Las demás tablas se conservan sin cambios porque guardan referencias lógicas a esas tres.

| Característica | Valor |
|---|---|
| Tablas | 11 |
| Registros | 313 |
| Motor | MyISAM en todas las tablas (no aplica claves foráneas ni transacciones) |
| Charset de las tablas | `latin1` (collation `latin1_swedish_ci`) |
| Claves foráneas declaradas | Ninguna |
| `AUTO_INCREMENT` | Ninguno. Todos los identificadores son `VARCHAR` asignados manualmente |
| Idioma de los datos | Inglés (nombres de tiendas, títulos y notas) |

## 2. Origen del archivo SQL

| Elemento | Valor |
|---|---|
| Archivo | `database/dblibreria.sql` |
| Origen | Volcado generado por phpMyAdmin 2.7.0-pl2, MySQL 5.0.18 y PHP 5.1.2, con fecha 20-05-2008, según su cabecera |
| Designación | Fuente de verdad del desarrollo, decidida por el autor del proyecto el 2026-12-03 |
| Tamaño | 34617 bytes, 544 líneas |
| Codificación | Datos ASCII. Los comentarios de cabecera tienen tildes en ISO-8859-1. Sin BOM y con finales de línea **CRLF** |
| SHA-256 | `39a84ea046b2846799ca372eea39efee88f31bf8c2fcac44654959638342ad37` |

El archivo se conserva **sin modificaciones** y no hizo falta ninguna copia adaptada (ver la sección 8).

### Contenido del script (análisis estático)

| Instrucción | Cantidad | Detalle |
|---|---|---|
| `CREATE DATABASE` / `USE` / `SET` | 0 | Hay que seleccionar la base de destino antes de ejecutar |
| `DROP` | 0 | — |
| `CREATE TABLE` | 11 | Todas `ENGINE=MyISAM DEFAULT CHARSET=latin1` |
| `ALTER TABLE` | 0 | — |
| `INSERT INTO` | 313 | Una fila por sentencia. `fotografias` no tiene filas |
| `FOREIGN KEY` / `AUTO_INCREMENT` / `CHECK` | 0 | — |
| Fechas cero (`0000-00-00`) | 0 | Compatible con `NO_ZERO_DATE` |
| Índices no únicos | 2 | `descuento.id_tienda` y `ventas.id_tienda` |

## 3. Requisitos para importar

- El servidor MySQL del proyecto, `bookmanager-mysql` (MySQL 8.4), en ejecución. Ver `docs/entorno-desarrollo.md`.
- La base `dblibreria` **sin estas tablas**. El script usa `CREATE TABLE` sin `IF NOT EXISTS`: si las tablas ya existen, falla con el error 1050.
- El motor MyISAM disponible. En MySQL 8.4 sí lo está.
- Un usuario con privilegios `CREATE` e `INSERT` sobre `dblibreria`. Se recomienda el usuario de aplicación, no `root`.

## 4. Importación local

Desde la raíz de `BookManager/`:

```bash
# 1. Confirmar que la base no tiene tablas (debe devolver 0)
docker exec bookmanager-mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$MYSQL_USER" -N dblibreria -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE();"'

# 2. Importar mostrando los avisos
docker exec -i bookmanager-mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$MYSQL_USER" --show-warnings dblibreria' < database/dblibreria.sql
```

Las comillas simples hacen que las variables se resuelvan **dentro** del contenedor. La contraseña no aparece en la línea de comandos de Windows.

En producción (Alwaysdata, base `yeilenramos_bookmanager`) siga `docs/despliegue-alwaysdata.md`, secciones 4 a 6: confirme antes que la base es la de BookManager y que no tiene tablas, y no importe nunca sobre una base con datos. En phpMyAdmin: seleccione la base asignada y use *Importar* con el conjunto de caracteres `iso-8859-1`. Con un cliente nativo (`-p` pide la contraseña):

```bash
mysql -h <HOST> -P <PUERTO> -u <USUARIO> -p <BASE_DE_DATOS> < database/dblibreria.sql
```

## 5. Verificación

Resultado esperado después de importar:

| Tabla | Registros |
|---|---:|
| autores | 22 |
| biografias | 6 |
| derechos | 86 |
| descuento | 4 |
| detalle_venta | 112 |
| fotografias | 0 |
| publicadores | 3 |
| tiendas | 7 |
| titulo_autor | 25 |
| titulos | 18 |
| ventas | 30 |
| **Total** | **313** |

```sql
SHOW TABLES;                        -- 11
SELECT COUNT(*) FROM tiendas;       -- 7
SELECT COUNT(*) FROM titulos;       -- 18
SELECT COUNT(*) FROM publicadores;  -- 3
```

## 6. Consideraciones de seguridad

- No escriba contraseñas en los comandos ni en los archivos versionados. Use `.env`, que no se versiona, o la petición interactiva de `-p`.
- Importe con `bookmanager_app`, cuyos privilegios se limitan a `dblibreria.*`.
- Los datos son de ejemplo (empresas y personas ficticias de un conjunto de datos didáctico). No hay datos personales reales.
- Algunos valores tienen `'` o `&` (`Barnum's`, `News & Brews`, `Binnet & Hardley`): sirven para comprobar el escape HTML y las consultas preparadas.

## 7. Advertencias sobre operaciones destructivas

- El script **no** contiene `DROP`. Reimportarlo sobre las tablas existentes falla sin destruir nada.
- Reemplazar los datos exige eliminar antes las 11 tablas **a mano y deliberadamente**. Haga primero un respaldo:

  ```bash
  docker exec bookmanager-mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -h127.0.0.1 -u"$MYSQL_USER" --no-tablespaces --skip-extended-insert dblibreria' > ../respaldos/dblibreria-AAAAMMDD.sql
  ```
- `docker compose down -v` o `docker volume rm bookmanager_mysql_data` **borran la base completa**.
- MyISAM no soporta transacciones: si una importación falla a medias, lo que ya se creó **se queda** y hay que limpiarlo a mano.

## 8. Compatibilidad observada con MySQL 8.4

| Aspecto | Observación |
|---|---|
| Resultado | Compatible **sin adaptaciones**. 0 errores |
| Avisos | 10 avisos `1681: Integer display width is deprecated` (uno por cada `int(11)`). MySQL 8.4 los guarda como `int` |
| Sintaxis de MySQL 5.0 | `PRIMARY KEY  (...)` con doble espacio y `default NULL` en minúsculas: se aceptan sin cambios |
| `sql_mode` estricto | No hay fechas cero, valores fuera de rango ni textos más largos que su columna. La importación pasa en modo estricto |
| MyISAM y `latin1` | Se conservan (decisión D9). Por instrucción expresa no se convirtieron |
| Charset | Los datos son ASCII. Los comentarios con tildes en ISO-8859-1 no afectan a la importación |

## 9. Historial de importaciones

| Fecha | Archivo | Resultado |
|---|---|---|
| 2026-12-03 (tarea 1.1) | Reconstrucción provisional, SHA-256 `0f131066…66df5103`, 54 filas sintéticas | Importado. **Sustituido** el mismo día |
| 2026-12-03 (actualización de la BD) | Volcado de phpMyAdmin de 2008, SHA-256 `39a84ea0…42ad37`, 313 filas | **Importado y vigente** |

Procedimiento seguido en la actualización:

1. Respaldo de la base provisional en `../respaldos/dblibreria-provisional-sintetica-20261203.sql`, fuera del repositorio: 14469 bytes, 11 `CREATE TABLE`, 54 `INSERT` y `Dump completed`. SHA-256 `74730b7f…dcca78a`.
2. `DROP TABLE` de las 11 tablas provisionales, solo en `dblibreria`. La base, el usuario y sus permisos se mantienen.
3. Importación con `bookmanager_app`: código de salida 0, 0 errores y 10 avisos 1681.
4. Verificación: 11 tablas y 313 filas, igual que los `INSERT` del archivo tabla por tabla. Esquema idéntico al anterior en columnas, tipos, nulabilidad, defaults, PK, índices, motor y collation. Conexión PDO correcta desde PHP.

Para volver a la base provisional: eliminar las 11 tablas e importar el respaldo de `../respaldos/`.

## 10. Limitaciones y anomalías de los datos

Los datos originales tienen inconsistencias. **No se corrigieron** (el detalle está en `docs/modelo-datos.md`, sección 20):

1. `ventas` tiene una venta con `id_tienda = '380'`, que no existe. Probablemente es un error de transcripción de `6380` [interpretación].
2. Las 4 líneas de `detalle_venta` de la orden `6380/234518` no tienen cabecera en `ventas`.
3. 3 descuentos tienen `id_tienda = ''`: son descuentos generales, sin tienda.
4. 4 identificadores de `autores` están truncados o mal escritos (`172-32-117`, `267-41-239O`…), lo que deja 7 filas de `titulo_autor` sin autor.
5. No hay integridad referencial declarada (MyISAM, sin claves foráneas).
6. `titulos.precio` es `DOUBLE`, no `DECIMAL`.
