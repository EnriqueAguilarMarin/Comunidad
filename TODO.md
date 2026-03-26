# TODO

## Prioridad: critica

### Titulo: Bootstrapping reproducible de calidad
- Tipo: DX
- Problema: el repo declara pruebas de WordPress pero no trae `composer.json`, lockfile, scripts de ejecucion ni CI. Hoy la suite no es reproducible en una instalacion limpia.
- Impacto: no se puede confiar en regresiones, ni automatizar releases, ni pedir un setup consistente al equipo.
- Archivos afectados: [phpunit.xml.dist](/home/kike/plugin-forum/phpunit.xml.dist), [tests/bootstrap.php](/home/kike/plugin-forum/tests/bootstrap.php), [readme.txt](/home/kike/plugin-forum/readme.txt)
- Criterio de aceptacion: existe `composer.json` con dependencias y scripts de calidad; hay instrucciones para levantar `WP_TESTS_DIR`; CI ejecuta al menos `php -l` y PHPUnit.

### Titulo: Unificar flujo real de creacion de discusiones
- Tipo: producto
- Problema: el home usa `focus=composer` sin consumidor real y la vista de comunidad manda a `wp-admin/post-new.php`, aunque el plugin ya tiene composer frontend.
- Impacto: el flujo principal del producto esta partido y genera una experiencia incoherente.
- Archivos afectados: [templates/forum-home.php](/home/kike/plugin-forum/templates/forum-home.php), [templates/community-view.php](/home/kike/plugin-forum/templates/community-view.php), [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [templates/forms/create-discussion.php](/home/kike/plugin-forum/templates/forms/create-discussion.php)
- Criterio de aceptacion: todos los CTAs de publicar usan el mismo flujo frontend; no queda `focus=composer` muerto; crear una discusion funciona igual desde home y comunidad.

### Titulo: Definir e implementar permisos reales por comunidad
- Tipo: seguridad
- Problema: `mha_community_admin` y la moderacion actual operan de facto de forma global aunque el nombre del modelo sugiere scope local.
- Impacto: hay riesgo de autorizacion excesiva y el producto queda conceptualmente roto si se espera gobierno por comunidad.
- Archivos afectados: [includes/permission-service.php](/home/kike/plugin-forum/includes/permission-service.php), [includes/permissions.php](/home/kike/plugin-forum/includes/permissions.php), [admin/admin.php](/home/kike/plugin-forum/admin/admin.php), [includes/post-types.php](/home/kike/plugin-forum/includes/post-types.php)
- Criterio de aceptacion: existe modelo explicito de asignacion de staff por comunidad; `can_manage_community()` y `can_moderate_discussion()` respetan ese scope; hay pruebas de permisos locales y globales.

## Prioridad: alta

### Titulo: Carga condicional de assets publicos
- Tipo: performance
- Problema: CSS, JS y Google Fonts se encolan siempre, aun fuera de las vistas del foro.
- Impacto: el plugin penaliza paginas donde no aporta nada y aumenta el riesgo de incompatibilidades globales.
- Archivos afectados: [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php)
- Criterio de aceptacion: assets del plugin solo cargan en vistas del foro; la fuente externa puede desactivarse o dejar de ser obligatoria.

### Titulo: Eliminar defaults externos hardcodeados
- Tipo: seguridad
- Problema: el fondo por defecto apunta a un dominio externo y el frontend usa Google Fonts sin opt-in.
- Impacto: instalaciones nuevas hacen requests externas no esperadas y quedan acopladas a terceros.
- Archivos afectados: [includes/settings.php](/home/kike/plugin-forum/includes/settings.php), [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [admin/admin.php](/home/kike/plugin-forum/admin/admin.php)
- Criterio de aceptacion: los defaults de apariencia son locales o vacios; el plugin no depende de recursos externos por defecto.

### Titulo: Endurecer manejo de errores en operaciones criticas
- Tipo: bug
- Problema: varias rutas asumen que `wp_update_post()`, `wp_update_comment()` o las acciones de moderacion siempre salen bien.
- Impacto: se pueden producir estados inconsistentes y fallos dificiles de diagnosticar.
- Archivos afectados: [includes/ajax.php](/home/kike/plugin-forum/includes/ajax.php), [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [includes/discussion-service.php](/home/kike/plugin-forum/includes/discussion-service.php)
- Criterio de aceptacion: las rutas devuelven errores controlados cuando WordPress falla; las respuestas son consistentes y testeables.

### Titulo: Cerrar promesa de edicion frontend
- Tipo: producto
- Problema: la configuracion promete edicion de discusiones y comentarios, pero el flujo frontend claro solo existe para comentarios.
- Impacto: la feature esta aparente pero no cerrada, y el setting induce a error.
- Archivos afectados: [admin/admin.php](/home/kike/plugin-forum/admin/admin.php), [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [includes/permission-service.php](/home/kike/plugin-forum/includes/permission-service.php)
- Criterio de aceptacion: o existe flujo frontend de edicion de discusiones o el setting y el copy reflejan el comportamiento real sin ambiguedad.

### Titulo: Completar uninstall y politica de retencion
- Tipo: deuda tecnica
- Problema: el uninstall solo borra `mha_forum_settings`; quedan tablas, metas, roles y opciones.
- Impacto: reinstalaciones sucias, deuda operativa y soporte mas caro.
- Archivos afectados: [uninstall.php](/home/kike/plugin-forum/uninstall.php), [includes/database.php](/home/kike/plugin-forum/includes/database.php), [includes/permissions.php](/home/kike/plugin-forum/includes/permissions.php)
- Criterio de aceptacion: se documenta una politica de limpieza; el uninstall borra o preserva datos de forma explicita y consistente.

## Prioridad: media

### Titulo: Reducir acoplamiento entre frontend, moderacion y reporting
- Tipo: deuda tecnica
- Problema: la logica de negocio esta repartida entre render, handlers AJAX, admin y templates.
- Impacto: cualquier cambio funcional toca demasiadas capas y sube el costo de mantenimiento.
- Archivos afectados: [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [includes/ajax.php](/home/kike/plugin-forum/includes/ajax.php), [admin/admin.php](/home/kike/plugin-forum/admin/admin.php), [includes/templates.php](/home/kike/plugin-forum/includes/templates.php)
- Criterio de aceptacion: existen servicios o casos de uso para create, moderate, report y feed query; los templates quedan orientados a presentacion.

### Titulo: Corregir envejecimiento del score trending
- Tipo: performance
- Problema: `mha_trending` solo se recalcula cuando hay votos o comentarios, no por decaimiento temporal real.
- Impacto: el feed trending pierde fidelidad y puede quedarse stale.
- Archivos afectados: [includes/votes.php](/home/kike/plugin-forum/includes/votes.php)
- Criterio de aceptacion: el ranking trending se refresca por cron o por recalculo controlado; hay pruebas del comportamiento esperado.

### Titulo: Escalar el render de comentarios
- Tipo: performance
- Problema: se cargan y ordenan todos los comentarios en memoria para construir el arbol.
- Impacto: la vista de discusion escala mal en hilos grandes.
- Archivos afectados: [includes/frontend.php](/home/kike/plugin-forum/includes/frontend.php), [templates/comments.php](/home/kike/plugin-forum/templates/comments.php), [templates/parts/comment.php](/home/kike/plugin-forum/templates/parts/comment.php)
- Criterio de aceptacion: existe paginacion o lazy loading por ramas; el render evita costos no acotados en hilos grandes.

## Prioridad: baja

### Titulo: Actualizar documentacion funcional y tecnica
- Tipo: DX
- Problema: el `readme` no refleja moderacion, reportes, anti-abuse ni setup tecnico.
- Impacto: onboarding confuso, expectativas incorrectas y soporte mas costoso.
- Archivos afectados: [readme.txt](/home/kike/plugin-forum/readme.txt), `/home/kike/plugin-forum/README.md`
- Criterio de aceptacion: la documentacion cubre setup, roles, limites, flujos reales y restricciones conocidas.
