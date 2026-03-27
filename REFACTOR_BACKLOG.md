# Refactor Backlog

## Prioridad critica

### Titulo: Corregir runner de upgrades de base de datos
- Prioridad: critica
- Tipo: versionado
- Descripcion: mover `Database::maybe_upgrade()` fuera del hook tardio sobre `plugins_loaded` y ejecutarlo desde bootstrap real.
- Archivos afectados: [includes/database.php](includes/database.php), [includes/plugin.php](includes/plugin.php)
- Criterio de aceptacion: instalaciones existentes ejecutan upgrades de schema automaticamente sin depender de reactivacion manual.

### Titulo: Introducir version del plugin persistida
- Prioridad: critica
- Tipo: release
- Descripcion: guardar `mha_forum_plugin_version` y compararla con `MHA_FORUM_VERSION` para gobernar upgrades no SQL.
- Archivos afectados: [mha-forum.php](mha-forum.php), nuevo `includes/plugin-upgrades.php`
- Criterio de aceptacion: el plugin detecta upgrade entre releases y ejecuta rutinas idempotentes.

### Titulo: Separar bootstrap por contexto
- Prioridad: critica
- Tipo: arquitectura
- Descripcion: no instanciar siempre admin, profile, ajax y elementor en todo request.
- Archivos afectados: [includes/plugin.php](includes/plugin.php)
- Criterio de aceptacion: frontend, admin, ajax y integraciones registran solo los hooks de su contexto.

## Prioridad alta

### Titulo: Partir frontend.php
- Prioridad: alta
- Tipo: arquitectura
- Descripcion: dividir rendering, comment guards y form handlers en clases separadas.
- Archivos afectados: [includes/frontend.php](includes/frontend.php)
- Criterio de aceptacion: no hay una sola clase haciendo assets, rendering y submit handling.

### Titulo: Partir admin/admin.php
- Prioridad: alta
- Tipo: arquitectura
- Descripcion: separar settings, reports, metaboxes y acciones admin.
- Archivos afectados: [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: el admin queda distribuido en componentes pequeños y testeables.

### Titulo: Extraer queries de templates
- Prioridad: alta
- Tipo: performance
- Descripcion: reducir `get_terms` y `wp_get_post_terms` disparados desde templates.
- Archivos afectados: [templates/forum-home.php](templates/forum-home.php), [templates/filter-tabs.php](templates/filter-tabs.php), [templates/parts/discussion-card.php](templates/parts/discussion-card.php), [templates/single-discussion-content.php](templates/single-discussion-content.php)
- Criterio de aceptacion: los templates reciben view models precargados.

### Titulo: Optimizar gating LearnDash en feed
- Prioridad: alta
- Tipo: performance
- Descripcion: evitar barrido completo de comunidades en cada feed request.
- Archivos afectados: [includes/frontend.php](includes/frontend.php), [includes/learndash-access-service.php](includes/learndash-access-service.php)
- Criterio de aceptacion: la ocultacion de comunidades restringidas no depende de `get_terms()` global por request.

## Prioridad media

### Titulo: Introducir schema version de settings
- Prioridad: media
- Tipo: versionado
- Descripcion: versionar cambios de `mha_forum_settings` y sus migraciones.
- Archivos afectados: [includes/settings.php](includes/settings.php), nuevo `includes/plugin-upgrades.php`
- Criterio de aceptacion: defaults y keys nuevas se backfill-ean sin reactivar plugin.

### Titulo: Introducir version propia de LearnDash integration
- Prioridad: media
- Tipo: versionado
- Descripcion: separar el ciclo de upgrade de LearnDash del core del plugin.
- Archivos afectados: [includes/learndash-integration.php](includes/learndash-integration.php), nuevo `includes/plugin-upgrades.php`
- Criterio de aceptacion: mapping/meta LearnDash puede migrarse de forma independiente.

### Titulo: Replantear reporting query model
- Prioridad: media
- Tipo: performance
- Descripcion: empujar filtros al SQL y reducir filtrado posterior en PHP.
- Archivos afectados: [includes/reporting.php](includes/reporting.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: reportes grandes no requieren cargar todo en memoria para filtrar.

### Titulo: Replantear comentarios para hilos grandes
- Prioridad: media
- Tipo: performance
- Descripcion: paginar top-level y lazy-load replies.
- Archivos afectados: [includes/frontend.php](includes/frontend.php), [templates/comments.php](templates/comments.php)
- Criterio de aceptacion: single discussion escala mejor en hilos grandes.

## Prioridad baja

### Titulo: Revisar compatibilidad legacy de Elementor
- Prioridad: baja
- Tipo: limpieza tecnica
- Descripcion: validar si `widgets_legacy()` sigue siendo necesario.
- Archivos afectados: [elementor/elementor.php](elementor/elementor.php)
- Criterio de aceptacion: se mantiene solo el path de compatibilidad realmente requerido.

### Titulo: Completar uninstall y cleanup de versiones
- Prioridad: baja
- Tipo: limpieza tecnica
- Descripcion: borrar o preservar explicitamente settings, versions, tables y metas.
- Archivos afectados: [uninstall.php](uninstall.php)
- Criterio de aceptacion: uninstall deja un estado consistente y documentado.
