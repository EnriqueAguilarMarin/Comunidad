# Plugin Weight Audit

## Resumen

- El plugin no esta "gigante" por numero de archivos, pero si esta **pesado por concentracion de responsabilidades**.
- Hay `83` archivos totales en el repo y `22` archivos PHP dentro de `includes/`.
- El problema principal no es la cantidad de carpetas; es que varias clases nucleo crecieron demasiado:
  - `admin/admin.php` con `1189` lineas
  - `includes/frontend.php` con `989` lineas
  - `includes/permission-service.php` con `693` lineas
  - `includes/reporting.php` con `589` lineas
  - `includes/ajax.php` con `445` lineas
  - `includes/post-types.php` con `430` lineas
- El bootstrap actual carga todos los modulos en cada request via [includes/plugin.php](includes/plugin.php), incluso piezas de admin, perfil, AJAX y Elementor.

## Peso y complejidad

### Critico: bootstrap global demasiado ancho

Evidencia:
- [includes/plugin.php](includes/plugin.php)

Problema:
- `Plugin::run()` instancia siempre `Database`, `Permissions`, `Post_Types`, `Settings`, `LearnDash_Integration`, `Templates`, `Votes`, `User_Profile`, `Frontend`, `Ajax`, `Shortcodes`, `Admin` y `Elementor`.
- Eso significa que en un request frontend normal tambien se cargan hooks de admin, user profile y endpoints AJAX.

Impacto:
- mas memoria;
- mas hooks vivos en cada request;
- mas superficie de errores laterales;
- mas dificil razonar que corre en frontend, admin, AJAX o CLI.

Recomendacion:
- separar el bootstrap por contexto:
  - core/runtime
  - frontend
  - admin
  - ajax
  - integrations

Esfuerzo:
- medio.

### Alto: archivos nucleo demasiado grandes

Evidencia:
- [admin/admin.php](admin/admin.php)
- [includes/frontend.php](includes/frontend.php)
- [includes/permission-service.php](includes/permission-service.php)
- [includes/reporting.php](includes/reporting.php)
- [includes/ajax.php](includes/ajax.php)
- [includes/post-types.php](includes/post-types.php)

Problema:
- cada uno mezcla varias responsabilidades.

Ejemplos:
- `admin/admin.php`: settings page, reports page, post meta, admin actions y table rendering.
- `includes/frontend.php`: assets, request handlers, comment gating, feed query, composer render, profile render y single discussion render.
- `includes/permission-service.php`: trust, bans, community access, moderation, commenting, voting, reporting.
- `includes/post-types.php`: CPTs, taxonomias, meta registration, admin term fields y save handlers.

Impacto:
- cambios pequeños obligan a tocar archivos enormes;
- testing por unidad se vuelve caro;
- se vuelve mas facil romper flujos no relacionados.

Recomendacion:
- extraer capas explicitas:
  - `Bootstrap/*`
  - `Domain/Permissions/*`
  - `Domain/Reporting/*`
  - `Http/Frontend/*`
  - `Http/Ajax/*`
  - `Admin/*`

Esfuerzo:
- alto.

### Alto: crecimiento accidental del admin

Evidencia:
- [admin/admin.php](admin/admin.php)

Problema:
- el archivo concentra demasiada UI y demasiada logica de negocio.
- la pagina de reportes hace filtrado posterior en PHP apoyandose en [includes/reporting.php](includes/reporting.php), en lugar de un modelo mas claro de query/presenter.

Impacto:
- admin pesado de mantener;
- mayor riesgo en cambios de reportes y settings;
- dificil separar permisos, UI y data access.

Recomendacion:
- dividir en:
  - `Admin/Settings_Page`
  - `Admin/Reports_Page`
  - `Admin/Discussion_Meta_Boxes`
  - `Admin/Actions/*`

Esfuerzo:
- medio-alto.

### Medio: Elementor agrega otra capa de wrappers sobre el mismo frontend

Evidencia:
- [elementor/elementor.php](elementor/elementor.php)
- `11` widgets bajo `elementor/widgets/`

Problema:
- gran parte de los widgets son wrappers del mismo rendering del foro.
- hay doble registro moderno y legacy en [elementor/elementor.php](elementor/elementor.php#L33).

Impacto:
- mas superficie de mantenimiento;
- mayor coste de compatibilidad;
- cada cambio del frontend afecta widgets indirectamente.

Recomendacion:
- mantener Elementor como modulo separado y condicional, sin mezclarlo con bootstrap base.
- revisar si `widgets_legacy()` sigue siendo necesario.

Esfuerzo:
- medio.

### Medio: LearnDash esta razonablemente aislado, pero toca core en puntos sensibles

Evidencia:
- [includes/learndash-integration.php](includes/learndash-integration.php)
- [includes/learndash-context-service.php](includes/learndash-context-service.php)
- [includes/learndash-access-service.php](includes/learndash-access-service.php)
- [includes/post-types.php](includes/post-types.php)
- [includes/permission-service.php](includes/permission-service.php)

Problema:
- la integracion no esta esparcida por templates, lo cual esta bien.
- pero ya empezo a cruzar `Post_Types` y `Permission_Service`, que son dos hotspots del core.

Impacto:
- si LearnDash sigue creciendo sin modulo propio de bootstrap y settings, va a contaminar el core rapido.

Recomendacion:
- mantener LearnDash como integracion opcional en namespace/carpeta propia.
- no seguir metiendo UX/admin de LearnDash dentro de `Post_Types` indefinidamente.

Esfuerzo:
- medio.

## Carga y performance

### Critico: upgrades de base de datos modelados en hook riesgoso

Evidencia:
- [mha-forum.php](mha-forum.php)
- [includes/plugin.php](includes/plugin.php)
- [includes/database.php](includes/database.php)

Problema:
- el plugin se arranca desde `plugins_loaded`.
- dentro de `Plugin::run()` se llama `Database()->hooks()`.
- `Database::hooks()` registra `add_action( 'plugins_loaded', ... maybe_upgrade )`.
- eso deja `maybe_upgrade()` demasiado tarde y con riesgo real de no ejecutarse cuando deberia.

Impacto:
- upgrades de schema que pueden no correr en instalaciones existentes;
- cambios "solo en codigo" sin aplicarse a tablas reales.

Recomendacion:
- ejecutar `Database::maybe_upgrade()` directamente en el bootstrap del plugin o en `hooks()`, igual que ya se corrigio con permisos.

Esfuerzo:
- bajo.

### Alto: hooks frontend activos siempre

Evidencia:
- [includes/frontend.php](includes/frontend.php)

Problema:
- aunque los assets ya se encolan solo en paginas del foro, el modulo registra siempre:
  - `wp_head`
  - `wp_footer`
  - `init` para crear y editar
  - `preprocess_comment`
  - `comment_form_defaults`
  - `pre_comment_approved`
  - `comment_post`

Impacto:
- overhead en requests donde no hay foro;
- mas complejidad del request lifecycle;
- filtros de comentarios activos globalmente.

Recomendacion:
- partir `Frontend` en:
  - assets/render
  - submission handlers
  - comment guards
- registrar la parte de comments solo cuando el `comment_post_ID` corresponda al CPT o en rutas del plugin.

Esfuerzo:
- medio.

### Alto: consultas de comentarios y ordenamiento en memoria

Evidencia:
- [includes/frontend.php](includes/frontend.php#L446)

Problema:
- `get_comments_for_post()` trae todos los comentarios aprobados de un hilo y luego:
  - arma mapas completos en PHP;
  - llama `update_meta_cache`;
  - ordena ramas con `usort`.

Impacto:
- escala mal en hilos grandes;
- pega memoria y CPU;
- hace mas caro cada render de single discussion.

Recomendacion:
- paginar top-level comments;
- lazy-load replies;
- cachear dataset derivado por `post_id + order`.

Esfuerzo:
- medio-alto.

### Alto: feed LearnDash oculta comunidades con un barrido global

Evidencia:
- [includes/frontend.php](includes/frontend.php#L611)
- [includes/learndash-access-service.php](includes/learndash-access-service.php#L89)

Problema:
- cada query del feed calcula comunidades ocultas haciendo `get_terms()` de todas las comunidades y filtrando en PHP.

Impacto:
- coste innecesario cuando crecen comunidades;
- penaliza TTFB del feed.

Recomendacion:
- resolver esto con cache por usuario o con query de term meta mas dirigida.

Esfuerzo:
- medio.

### Medio: reporting filtra en PHP despues de traer filas

Evidencia:
- [includes/reporting.php](includes/reporting.php#L220)

Problema:
- `query_reports()` trae filas SQL y luego filtra por comunidad y search en PHP.

Impacto:
- escala mal en volumen de reportes;
- admin lento;
- mas memoria.

Recomendacion:
- empujar mas filtros al SQL o persistir contexto consultable.

Esfuerzo:
- medio.

### Medio: templates disparan queries repetidas

Evidencia:
- [templates/parts/discussion-card.php](templates/parts/discussion-card.php)
- [templates/single-discussion-content.php](templates/single-discussion-content.php)
- [templates/filter-tabs.php](templates/filter-tabs.php)
- [templates/forum-home.php](templates/forum-home.php)

Problema:
- varios templates hacen `wp_get_post_terms()` o `get_terms()` en render.

Impacto:
- coste distribuido y menos visible;
- mas acoplamiento entre vista y datos.

Recomendacion:
- pasar view models o precargar datos desde `Frontend`.

Esfuerzo:
- medio.

## Versionado y upgrades

### Estado actual

Fuente visible de version:
- header del plugin en [mha-forum.php](mha-forum.php): `Version: 0.1.0`
- constante interna `MHA_FORUM_VERSION` en [mha-forum.php](mha-forum.php): `0.1.0`
- `Stable tag` en [readme.txt](readme.txt): `0.1.0`

Versiones internas separadas:
- base de datos: [includes/database.php](includes/database.php) `const VERSION = '3'`
- permisos: [includes/permissions.php](includes/permissions.php) `const VERSION = '2'`

Lo que falta:
- `plugin_version` persistida en options;
- `settings_schema_version`;
- `learndash_integration_version`;
- rutina central de upgrades por version del plugin.

### Problema principal

El plugin no tiene una estrategia de upgrade guiada por version del plugin instalada. Solo tiene versiones parciales:
- DB version
- permissions version

Eso deja fuera:
- cambios de opciones;
- cambios de meta;
- cambios de integracion LearnDash;
- backfills y migraciones no SQL.

### Por que "todo termina siendo 1.0" en produccion

Confianza: media, porque el repo no incluye el proceso de build/deploy de produccion.

Lo que si muestra el repo:
- la version visible esta hardcodeada manualmente en mas de un lugar;
- no existe una sola fuente de verdad;
- no hay script de release que sincronice header, constante y `readme`;
- no hay `plugin_version` persistida para comparar instalada vs codigo actual;
- no hay validacion en CI de que header, constante y stable tag coincidan.

Diagnostico probable:
- el build o empaquetado de produccion esta publicando siempre un archivo principal con version estatica;
- como el plugin no persiste `plugin_version`, no hay forma fiable de saber que version venia antes ni que upgrades deberian correr.

## Recomendaciones

### Quick wins

- crear `Includes\\Versioning` o `Includes\\Plugin_Upgrades`;
- guardar `mha_forum_plugin_version` en option;
- comparar esa option contra `MHA_FORUM_VERSION` en cada carga;
- ejecutar upgrades idempotentes cuando cambie;
- mover `Database::maybe_upgrade()` fuera de `plugins_loaded`.

### Refactors medianos

- separar bootstrap por contexto;
- dividir `admin/admin.php`, `frontend.php`, `permission-service.php`, `reporting.php`;
- sacar queries/VMs de templates.

### Cambios estructurales

- crear pipeline de upgrade con steps nombrados;
- separar:
  - plugin version
  - db schema version
  - permissions version
  - settings schema version
  - learndash integration version

