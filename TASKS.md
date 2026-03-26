# TASKS

## Fase 0: reproducibilidad

### Quick wins
- [ ] Inventariar dependencias minimas para correr PHPUnit en entorno WordPress.
- [ ] Documentar en borrador el setup esperado de `WP_TESTS_DIR`.
- [ ] Confirmar que `php -l` siga pasando sobre todos los archivos PHP del plugin.

### Cambios estructurales
- [ ] Crear `composer.json` con dependencias de test y scripts estandar.
- [ ] Agregar script para ejecutar PHPUnit usando `phpunit.xml.dist`.
- [ ] Definir pipeline minima para `php -l` y PHPUnit.
- [ ] Actualizar documentacion tecnica para reflejar el flujo de verificacion local.

## Fase 1: estabilizacion

### Quick wins
- [ ] Gatear `Frontend::enqueue_assets()` para que solo cargue assets en vistas del foro.
- [ ] Quitar la URL externa por defecto de `appearance_page_bg_image`.
- [ ] Hacer opcional o removible la carga de Google Fonts.
- [ ] Revisar el copy de settings para que no prometa capacidades no endurecidas.

### Cambios estructurales
- [ ] Revisar `handle_create_discussion()` para devolver errores mas claros y testeables.
- [ ] Revisar `Ajax::discussion_moderate()` para manejar fallos de `wp_update_post()`.
- [ ] Revisar `Ajax::comment_update()` y `Ajax::comment_delete()` para endurecer caminos de error.
- [ ] Agregar pruebas para handlers con fallos de WordPress o transiciones invalidas.

## Fase 2: cierre de producto

### Quick wins
- [ ] Eliminar `focus=composer` de los CTAs si no se va a implementar.
- [ ] Reemplazar el CTA de comunidad que hoy envia a `wp-admin/post-new.php`.

### Cambios estructurales
- [ ] Unificar el destino de publicar desde home y comunidad hacia un flujo frontend consistente.
- [ ] Decidir si la edicion frontend de discusiones va a existir o se recorta del producto.
- [ ] Implementar el flujo de edicion de discusiones o corregir setting, copy y documentacion.
- [ ] Agregar pruebas de flujo para crear discusion desde home y comunidad.

## Fase 3: endurecimiento

### Quick wins
- [ ] Documentar explicitamente si la moderacion objetivo es global o por comunidad.
- [ ] Documentar politica de retencion de datos para uninstall.

### Cambios estructurales
- [ ] Diseñar storage de asignaciones de staff por comunidad.
- [ ] Ajustar `Permission_Service::can_manage_community()` al modelo definido.
- [ ] Ajustar `Permission_Service::can_moderate_discussion()` al modelo definido.
- [ ] Alinear admin, AJAX y REST con el nuevo modelo de permisos.
- [ ] Extraer servicios o casos de uso para create, moderate, report y feed query.
- [ ] Completar `uninstall.php` segun la politica definida.
- [ ] Agregar pruebas de alcance local/global y uninstall.

## Fase 4: escalabilidad

### Quick wins
- [ ] Medir el costo actual de `get_comments_for_post()` sobre hilos medianos y grandes.
- [ ] Documentar la limitacion actual del feed trending.

### Cambios estructurales
- [ ] Diseñar paginacion o lazy loading para comentarios anidados.
- [ ] Implementar estrategia de recalculo de trending por cron o recalculo controlado.
- [ ] Agregar cache donde tenga sentido para comments/feed sin romper permisos.
- [ ] Definir observabilidad minima para errores operativos y acciones criticas.
- [ ] Agregar pruebas para escenarios de volumen y consistencia de ranking.
