# Versioning Strategy

## Problema actual

Hoy el plugin mezcla dos cosas distintas:
- version comercial/publica del plugin;
- versiones internas de schema y permisos.

Lo que existe:
- [mha-forum.php](mha-forum.php)
  - header `Version: 0.1.0`
  - constante `MHA_FORUM_VERSION`
- [includes/database.php](includes/database.php)
  - `mha_forum_db_version`
- [includes/permissions.php](includes/permissions.php)
  - `mha_forum_permissions_version`

Lo que no existe:
- `mha_forum_plugin_version`
- `mha_forum_settings_schema_version`
- `mha_forum_learndash_version`
- una rutina central de upgrades no SQL

## Modelo recomendado

### 1. Plugin version

Responsabilidad:
- version visible del release.

Fuente de verdad:
- una sola constante en [mha-forum.php](mha-forum.php), por ejemplo `MHA_FORUM_VERSION`.

Persistencia:
- option `mha_forum_plugin_version`.

Uso:
- detectar que la instalacion venia de otra version;
- disparar runner de upgrades idempotentes.

### 2. DB schema version

Responsabilidad:
- tablas custom y alteraciones SQL.

Persistencia:
- option `mha_forum_db_version`.

Uso:
- correr `dbDelta()` o migraciones SQL cuando cambie.

### 3. Permissions version

Responsabilidad:
- roles y capabilities.

Persistencia:
- option `mha_forum_permissions_version`.

Uso:
- reaplicar caps/roles cuando cambie.

### 4. Settings schema version

Responsabilidad:
- defaults nuevos, renombres de keys, migraciones de options.

Persistencia:
- option `mha_forum_settings_schema_version`.

Uso:
- backfills idempotentes sobre `mha_forum_settings`.

### 5. LearnDash integration version

Responsabilidad:
- meta nueva, mapping, backfills y reglas especificas de esa integracion.

Persistencia:
- option `mha_forum_learndash_version`.

Uso:
- upgrades solo si LearnDash esta activo o si existen datos LearnDash del plugin.

## Runner de upgrades recomendado

Crear un modulo tipo:
- `includes/plugin-upgrades.php`

Responsabilidad:
- correr en cada carga del plugin;
- comparar versiones persistidas vs codigo;
- ejecutar rutinas idempotentes en orden;
- actualizar options cuando cada paso termine.

Flujo:
1. leer `mha_forum_plugin_version`;
2. si difiere de `MHA_FORUM_VERSION`, ejecutar `run_plugin_upgrades( $from, $to )`;
3. dentro de ese runner, disparar sub-upgrades:
   - db
   - permissions
   - settings
   - learndash
4. persistir nuevas versiones al final de cada bloque.

## Idempotencia

Cada rutina debe poder correr dos veces sin romper:
- `add_cap` es idempotente;
- `dbDelta` es tolerante;
- migrations de settings deben verificar si la key ya existe;
- migrations de meta deben usar guards.

## Cuándo ejecutar comparaciones

- activation hook:
  - instala lo minimo para nueva instalacion.
- runtime normal:
  - siempre correr `maybe_upgrade()` del runner central al arrancar el plugin.
- no colgar rutinas criticas a `plugins_loaded` desde dentro del propio callback de `plugins_loaded`.

## Validaciones que deberian agregarse

- test que asegure sincronia entre:
  - header `Version`
  - `MHA_FORUM_VERSION`
  - `Stable tag` del `readme.txt`
- test de upgrade de permisos;
- test de upgrade de DB;
- test de upgrade de settings;
- test de upgrade LearnDash cuando exista schema propio.

## Por que esto arregla el problema de "todo queda en 1.0"

Porque hoy el sistema depende de strings hardcodeadas y de un proceso manual.
Con este modelo:
- la version visible sigue siendo manual o automatizada en release, pero solo en un punto de verdad;
- las upgrades dejan de depender de que el header haya cambiado bien;
- WordPress ve una version;
- el plugin ve otra option persistida y sabe si debe migrar.

