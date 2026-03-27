# LearnDash Architecture Proposal

## Principio rector

Integrar LearnDash sin meter logica LMS directamente en `Frontend`, `Ajax` o templates. La capa LearnDash debe vivir en servicios propios y exponer solo decisiones de contexto y acceso al dominio actual del plugin.

## Modelo recomendado

Modelo primario: **una comunidad por curso LearnDash**.

Modelo secundario futuro: **contexto de lesson/topic/quiz sobre la misma comunidad del curso**, no comunidades separadas por step.

Extensiones futuras:
- acceso por grupos LearnDash;
- group leaders como moderadores locales;
- nudges de engagement segun progreso.

## Entidades

### Entidad actual: Comunidad

Taxonomia: `mha_community`

Meta actual:
- `mha_community_meta[icon|banner|rules]`

Meta propuesta:
- `mha_community_meta[ld_context_type]`
- `mha_community_meta[ld_context_id]`
- `mha_community_meta[ld_course_id]`
- `mha_community_meta[ld_group_ids]`
- `mha_community_meta[ld_visibility_mode]`
- `mha_community_meta[ld_auto_embed]`

Uso:
- representar la comunidad oficial de un curso;
- opcionalmente, representar una comunidad de grupo en fases futuras.

### Entidad actual: Discusion

CPT: `mha_discussion`

Meta propuesta:
- `mha_ld_context_type`
- `mha_ld_context_id`
- `mha_ld_course_id`
- `mha_ld_group_id`
- `mha_ld_step_id`

Uso:
- snapshot del contexto LearnDash en el momento de publicacion;
- reporting, permisos y navegacion contextual.

## Relaciones

### Curso -> Comunidad
- relacion 1 a 1 en V1
- almacenada en term meta de la comunidad

### Lesson / Topic / Quiz -> Curso
- no se persiste como entidad propia del plugin en V1
- se resuelve en runtime con `learndash_get_course_id()`

### Grupo -> Curso
- se resuelve via funciones LearnDash (`learndash_get_course_groups()`, `learndash_group_enrolled_courses()`)
- no se usa como contenedor principal en V1

## Servicios propuestos

### `LearnDash_Integration`

Responsabilidad:
- detectar si LearnDash esta activo;
- registrar hooks y settings solo cuando aplique.

API sugerida:
- `is_active(): bool`
- `hooks(): void`

## `LearnDash_Context_Service`

Responsabilidad:
- resolver contexto actual desde request, shortcode o post de LearnDash.

API sugerida:
- `resolve_from_post( $post ): array`
- `resolve_from_request(): array`
- `get_course_id_for_context( $context ): int`
- `get_community_for_course( int $course_id ): ?WP_Term`

Implementacion esperada:
- usar `learndash_get_course_id()` para lesson/topic/quiz;
- soportar curso actual directo si el post es curso.

## `LearnDash_Access_Service`

Responsabilidad:
- decidir si un usuario puede ver o participar dentro de una comunidad/discusion con contexto LearnDash.

API sugerida:
- `user_can_view_community( int $user_id, WP_Term $community ): bool`
- `user_can_post_in_community( int $user_id, WP_Term $community ): bool`
- `user_has_course_access( int $user_id, int $course_id ): bool`
- `user_has_group_derived_access( int $user_id, int $course_id ): bool`

Implementacion esperada:
- `learndash_user_get_enrolled_courses()`
- `learndash_user_group_enrolled_to_course()`
- `learndash_get_course_groups_users_access()`

## `LearnDash_Sync_Service`

Responsabilidad:
- provisionar comunidades al guardar cursos o al activar setting de autoprovision;
- reaccionar a cambios de acceso LearnDash para invalidar cache.

Hooks sugeridos:
- `save_post_sfwd-courses`
- `save_post_groups`
- `learndash_update_course_access`

## `LearnDash_UI_Service`

Responsabilidad:
- exponer labels de contexto y progreso para templates;
- preparar view models para shortcodes/contextual embeds.

API sugerida:
- `get_course_context_label( int $course_id ): string`
- `get_user_course_status( int $user_id, int $course_id ): array`
- `build_course_forum_view_model( int $user_id, int $course_id ): array`

## Hooks y funciones LearnDash a usar

Funciones:
- `learndash_get_course_id()`
- `learndash_get_setting()`
- `learndash_user_get_enrolled_courses()`
- `learndash_course_status()`
- `learndash_user_get_course_progress()`
- `learndash_get_course_steps()`
- `learndash_get_course_groups()`
- `learndash_get_course_groups_users_access()`
- `learndash_user_group_enrolled_to_course()`

Hooks:
- `learndash_update_course_access`
- `learndash_lesson_completed`
- `learndash_topic_completed`
- `learndash_course_completed`

Fuentes oficiales:
- https://developers.learndash.com/function/learndash_get_course_id/
- https://developers.learndash.com/function/learndash_user_get_enrolled_courses/
- https://developers.learndash.com/function/learndash_course_status/
- https://developers.learndash.com/function/learndash_user_get_course_progress/
- https://developers.learndash.com/function/learndash_get_course_groups/
- https://developers.learndash.com/function/learndash_get_course_groups_users_access/
- https://developers.learndash.com/function/learndash_user_group_enrolled_to_course/
- https://developers.learndash.com/hook/learndash_update_course_access/

## Flujo de permisos

### Lectura
1. resolver comunidad;
2. si no tiene contexto LearnDash, usar permisos actuales;
3. si tiene contexto LearnDash:
   - validar visibilidad por setting;
   - validar acceso al curso;
   - validar acceso heredado por grupo si esta habilitado.

### Publicacion
1. `Permission_Service::can_create_discussion()` sigue siendo el guard base;
2. `LearnDash_Access_Service` agrega restriccion de contexto;
3. `Discussion_Service` guarda snapshot LearnDash.

### Comentarios
1. `Permission_Service::can_comment()` sigue siendo el guard base;
2. antes de comentar, validar visibilidad del curso del hilo;
3. si el usuario pierde acceso, decidir si puede leer historico o no segun setting.

## Frontend flow

### Curso
- shortcode o widget contextual resuelve curso actual;
- encuentra comunidad asociada;
- muestra feed y composer del curso.

### Lesson / Topic / Quiz
- no crea comunidad nueva;
- resuelve `course_id` con `learndash_get_course_id()`;
- composer puede etiquetar la discusion con `step_id` para mejorar relevancia.

### Fallback
- si LearnDash no esta activo:
  - shortcodes LearnDash-specific no rompen;
  - settings LearnDash se esconden;
  - comunidades genericas siguen funcionando.

## Settings propuestos

Agregar en settings/admin:
- `ld_integration_enabled`
- `ld_primary_mapping`
- `ld_visibility_mode_default`
- `ld_auto_create_communities`
- `ld_auto_embed_course_views`
- `ld_auto_embed_step_views`
- `ld_hide_historical_content_when_access_lost`

## Estrategia de testing

### Unit/integration tests del plugin
- mapping curso-comunidad;
- gating por enrollment;
- gating por acceso derivado de grupo;
- fallback sin LearnDash;
- snapshot de contexto en discusion.

### Estrategia tecnica
- no depender de LearnDash real en todas las pruebas;
- encapsular llamadas a LearnDash para poder stubearlas;
- reservar pruebas de integracion real para entorno con LearnDash activo.

## Estrategia de compatibilidad futura

- no escribir directamente a meta interna de progreso LearnDash;
- usar APIs y hooks publicos;
- no asumir que todos los sitios usan grupos o leadership;
- mantener la integracion como modulo opcional, no como requisito del plugin.
