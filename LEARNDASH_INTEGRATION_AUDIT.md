# LearnDash Integration Audit

## Estado actual

Nivel de confianza general: alto para el plugin, medio para la capa LearnDash porque el repo no incluye LearnDash ni su configuracion real.

Hallazgo principal: el plugin **no tiene hoy ninguna integracion explicita con LearnDash**. La busqueda en el repo no devuelve referencias a `learndash`, `sfwd-courses`, `sfwd-lessons`, `sfwd-topic`, `sfwd-quiz` ni `groups`. Eso significa que la integracion se puede disenar limpia, pero tambien que no existe base previa ni contratos ya definidos.

Evidencia:
- No hay referencias a LearnDash en el codigo: `rg -n "learndash|sfwd-|course_id|lesson_id|topic_id|quiz_id|group"` sobre `includes`, `admin`, `templates`, `elementor`, `tests`.
- El plugin organiza su dominio sobre:
  - CPT `mha_discussion` y taxonomias `mha_community` / `mha_tag`: [includes/post-types.php](includes/post-types.php)
  - permisos y trust levels: [includes/permission-service.php](includes/permission-service.php), [includes/permissions.php](includes/permissions.php)
  - rendering y flujo frontend: [includes/frontend.php](includes/frontend.php)
  - AJAX de votos, comentarios, reportes y moderacion: [includes/ajax.php](includes/ajax.php)
  - reportes y logs: [includes/reporting.php](includes/reporting.php), [includes/moderation-logs.php](includes/moderation-logs.php)
  - settings globales: [includes/settings.php](includes/settings.php)

## 1. Mapa de integracion posible

### Modelo A: comunidad global conectada a LearnDash

Como funcionaria:
- el plugin sigue operando como hoy;
- se agregan widgets, shortcodes o bloques para mostrar comunidad dentro de paginas de curso o paneles de alumno;
- el contexto LearnDash solo personaliza UX y visibilidad secundaria.

Ventajas:
- menor complejidad tecnica;
- casi no toca permisos actuales;
- sirve como primer experimento.

Desventajas:
- poca coherencia pedagogica;
- la comunidad no respeta cursos, grupos ni progreso;
- UX mas debil para academias grandes.

Complejidad: baja.

Impacto en UX: medio.

Impacto en arquitectura: bajo.

### Modelo B: una comunidad por curso

Como funcionaria:
- cada curso LearnDash se mapea a un termino `mha_community`;
- las discusiones de esa comunidad representan el espacio social del curso;
- visibilidad y publicacion pueden restringirse a usuarios inscritos;
- la pagina del curso puede incrustar el feed, composer y highlights.

Ventajas:
- el mapping es simple y entendible;
- alinea bien con progreso, enrollment y navegacion;
- reusa muy bien la taxonomia `mha_community`.

Desventajas:
- no resuelve por si solo subcontextos de leccion/topic/quiz;
- en cursos muy activos puede concentrar demasiado ruido.

Complejidad: media.

Impacto en UX: alto y positivo.

Impacto en arquitectura: medio.

### Modelo C: comunidad por leccion o topic

Como funcionaria:
- cada leccion/topic/quiz se mapea a una comunidad o a un hilo raiz;
- la comunidad aparece incrustada en cada step formativo.

Ventajas:
- maxima relevancia contextual;
- conversacion muy cerca del contenido didactico.

Desventajas:
- fragmenta demasiado la conversacion;
- explota el numero de entidades;
- complica moderacion, descubrimiento y mantenimiento.

Complejidad: alta.

Impacto en UX: polarizado; muy bueno en cursos cortos, malo en academias grandes.

Impacto en arquitectura: alto.

### Modelo D: discusiones ligadas a grupos de LearnDash

Como funcionaria:
- cada grupo LearnDash obtiene una comunidad exclusiva o un subconjunto privado;
- group leaders actuan como moderadores locales;
- las discusiones pueden combinar curso + grupo.

Ventajas:
- muy util para cohortes, empresas y academias B2B;
- alinea con permisos y gobernanza local.

Desventajas:
- el plugin hoy no tiene scope real por comunidad en permisos;
- exige modelar staff local y sincronizacion con grupos.

Complejidad: alta.

Impacto en UX: alto en entornos cohort-based; innecesario en academias simples.

Impacto en arquitectura: alto.

### Modelo E: acceso a comunidad segun inscripcion

Como funcionaria:
- una comunidad solo es visible/publicable si el usuario esta inscrito en el curso o hereda acceso por grupo;
- al perder acceso al curso, el usuario pierde capacidad de ver o participar segun setting.

Ventajas:
- control de acceso claro;
- integra bien con `Permission_Service`.

Desventajas:
- hay que decidir comportamiento historico cuando un alumno pierde acceso;
- requiere caching o evaluacion eficiente.

Complejidad: media.

Impacto en UX: alto.

Impacto en arquitectura: medio.

### Modelo F: participacion y badges ligados al progreso

Como funcionaria:
- la comunidad usa estado del curso, porcentaje o completitud para mostrar badges, labels o desbloqueos;
- se sincroniza al completar lecciones, topics o cursos.

Ventajas:
- muy buen incentivo de engagement;
- permite contexto de alumno real.

Desventajas:
- es facil sobreacoplar la comunidad a eventos de progreso;
- requiere una capa de integracion mas madura para no recalcular de mas.

Complejidad: media-alta.

Impacto en UX: alto.

Impacto en arquitectura: medio-alto.

## 2. Que ya tenemos aprovechable

### Taxonomia `mha_community` como contenedor de contexto

Esto es lo mas reutilizable del plugin para LearnDash.

Evidencia:
- registro de taxonomia: [includes/post-types.php](includes/post-types.php)
- meta de comunidad ya existente (`mha_community_meta`): [includes/post-types.php](includes/post-types.php)
- vistas de comunidad: [templates/community-view.php](templates/community-view.php), [templates/communities.php](templates/communities.php)
- filtros y feeds por comunidad: [includes/frontend.php](includes/frontend.php), [templates/filter-tabs.php](templates/filter-tabs.php), [includes/shortcodes.php](includes/shortcodes.php)

Adaptacion recomendada:
- extender `mha_community_meta` con contexto LearnDash en vez de inventar una entidad nueva en V1.

### Permission_Service como punto central de restriccion

Evidencia:
- create/comment/vote/report/moderate viven en [includes/permission-service.php](includes/permission-service.php)
- `Frontend` y `Ajax` ya llaman a este servicio antes de actuar: [includes/frontend.php](includes/frontend.php), [includes/ajax.php](includes/ajax.php)

Adaptacion recomendada:
- insertar checks LearnDash aqui, no en templates ni JS.

### Frontend y shortcodes listos para incrustarse en paginas LearnDash

Evidencia:
- shortcodes de home, comunidad, post, comments, search y filters: [includes/shortcodes.php](includes/shortcodes.php)
- render de feed, create form y single discussion: [includes/frontend.php](includes/frontend.php)

Adaptacion recomendada:
- usar shortcodes o wrappers nuevos para `course`, `lesson`, `topic` y `group` en vez de duplicar templates.

### Moderacion, reporting y soft delete ya existen

Evidencia:
- reportes: [includes/reporting.php](includes/reporting.php)
- logs: [includes/moderation-logs.php](includes/moderation-logs.php)
- soft delete: [includes/soft-delete.php](includes/soft-delete.php)
- UI admin: [admin/admin.php](admin/admin.php)

Adaptacion recomendada:
- reutilizar estos modulos tal cual; solo deben incorporar contexto LearnDash en labels, filtros y permisos.

### User meta y karma ya ofrecen base para badges/contexto del alumno

Evidencia:
- trust level y bans: [includes/permission-service.php](includes/permission-service.php)
- karma: [includes/votes.php](includes/votes.php), [templates/user-profile.php](templates/user-profile.php)

Adaptacion recomendada:
- no mezclar de entrada karma comunitario con progreso LearnDash; usarlo solo para labels o vistas enriquecidas en una segunda fase.

## 3. Que falta para una integracion completa

### Critico

#### Falta un modelo de relacion entre comunidad y objetos LearnDash
- Hoy no existe mapping `curso -> comunidad`, `grupo -> comunidad` ni `step -> hilo`.
- Recomendacion: guardar en term meta:
  - `ld_context_type`: `global|course|group|step`
  - `ld_context_id`: ID de curso, grupo o step
  - `ld_course_id`: curso canonico si el contexto es lesson/topic/quiz
  - `ld_visibility_mode`: `open|enrolled|group_only`

#### Faltan checks de permisos basados en enrollment/grupos
- Hoy `Permission_Service` solo conoce bans, trust levels, roles y estado del contenido.
- Recomendacion: agregar una capa `LearnDash_Context_Service` o `LearnDash_Integration_Service` para resolver:
  - curso del contexto;
  - si el usuario esta inscrito;
  - si el acceso llega por grupo;
  - si es group leader.

#### Falta estrategia de fallback si LearnDash no esta activo
- Hoy el plugin arrancaria igual aunque la integracion se diseñe.
- Recomendacion:
  - detectar LearnDash por funciones/clases conocidas o `defined( 'LEARNDASH_VERSION' )`;
  - ocultar settings y features LD si no esta activo;
  - no romper comunidades ya creadas.

### Alta

#### Faltan hooks de sincronizacion

Hooks y funciones oficiales recomendados:
- `learndash_get_course_id()` para resolver el curso de lesson/topic/quiz: https://developers.learndash.com/function/learndash_get_course_id/
- `learndash_user_get_enrolled_courses()` para acceso por inscripcion: https://developers.learndash.com/function/learndash_user_get_enrolled_courses/
- `learndash_get_course_groups()` y `learndash_get_course_groups_users_access()` para acceso por grupo: https://developers.learndash.com/function/learndash_get_course_groups/ , https://developers.learndash.com/function/learndash_get_course_groups_users_access/
- `learndash_user_group_enrolled_to_course()` para checar acceso por grupo: https://developers.learndash.com/function/learndash_user_group_enrolled_to_course/
- `learndash_update_course_access` para reaccionar a cambios de acceso: https://developers.learndash.com/hook/learndash_update_course_access/
- `learndash_lesson_completed`, `learndash_topic_completed`, `learndash_course_completed` para engagement/progreso: https://developers.learndash.com/hook/learndash_lesson_completed/ , https://developers.learndash.com/hook/learndash_topic_completed/ , https://developers.learndash.com/hook/learndash_course_completed/
- `learndash_course_status()` y `learndash_user_get_course_progress()` para mostrar contexto del alumno: https://developers.learndash.com/function/learndash_course_status/ , https://developers.learndash.com/function/learndash_user_get_course_progress/

#### Faltan settings de administracion

Necesarios:
- activar/desactivar integracion LearnDash;
- elegir modelo principal: `curso` o `grupo`;
- modo de visibilidad: `solo inscritos`, `hereda grupos`, `solo group leaders moderan`;
- autoprovisionar comunidades para cursos nuevos;
- insertar comunidad automaticamente en curso/leccion/topic o solo por shortcode.

### Media

#### Faltan superficies de UI/UX
- composer contextual dentro del curso;
- feed contextual dentro de curso/leccion/topic;
- badges del alumno segun estado del curso;
- breadcrumbs entre contenido LearnDash y comunidad.

#### Faltan tests de integracion
- mapping curso-comunidad;
- acceso por enrollment;
- acceso por grupo;
- fallback sin LearnDash;
- contexto correcto en shortcodes/templates.

### Riesgos de performance
- no conviene recalcular enrollment/grupos en cada template recursivo de comentarios;
- `Frontend::get_comments_for_post()` ya es costoso para hilos grandes: [includes/frontend.php](includes/frontend.php)
- el gating LearnDash debe cachearse por usuario/curso/comunidad.

## 4. Modelo recomendado

### Recomendacion

**Modelo recomendado para V1: comunidad por curso, con soporte de acceso heredado por grupos LearnDash, y contextualizacion opcional de leccion/topic sin crear comunidades por step.**

Nivel de confianza: alto.

### Por que es la mejor opcion
- encaja con la estructura actual del plugin porque `mha_community` ya es el contenedor natural;
- evita multiplicar entidades como haria un modelo por lesson/topic;
- permite acceso real por inscripcion y por grupos sin reescribir todo;
- deja abierta una V2 donde ciertos hilos se etiqueten por step, sin volver a modelar todo el dominio.

### Que NO haria todavia
- no crearia comunidades separadas por lesson/topic/quiz en la primera version;
- no moveria moderacion ni reporting a un modelo totalmente dependiente de LearnDash;
- no ataria karma o trust level al progreso como regla dura de permisos;
- no construiria sincronizacion agresiva bidireccional con grupos hasta corregir antes el scope local de permisos del plugin.

### Que dejaria fuera de una primera version
- badges automáticos por avance;
- cohortes privadas por grupo con moderacion local completa;
- autoinsercion en todas las plantillas LearnDash sin validarla antes por theme/stack;
- analytics cruzados entre actividad social y progreso academico.

## 5. Diseño tecnico propuesto

### Entidades y relaciones

#### Comunidad
- taxonomia existente: `mha_community`
- extender `mha_community_meta` con:
  - `ld_context_type`
  - `ld_context_id`
  - `ld_course_id`
  - `ld_group_ids`
  - `ld_visibility_mode`
  - `ld_auto_embed`

#### Discusion
- CPT existente: `mha_discussion`
- agregar post meta:
  - `mha_ld_context_type`
  - `mha_ld_context_id`
  - `mha_ld_course_id`
  - `mha_ld_group_id`
  - `mha_ld_step_id`

Esto permite snapshot del contexto aunque luego cambie la comunidad.

### Servicios nuevos

#### `includes/learndash-integration.php`
- bootstrap de deteccion de LearnDash;
- registro de hooks solo si LearnDash esta activo.

#### `includes/learndash-context-service.php`
- resolver contexto desde curso, leccion, topic, quiz o grupo;
- obtener curso canonico con `learndash_get_course_id()`;
- encontrar comunidad asociada.

#### `includes/learndash-access-service.php`
- checar acceso a una comunidad/discusion segun:
  - enrollment por curso;
  - acceso por grupo;
  - leader access si aplica.

#### `includes/learndash-sync-service.php`
- autoprovision de comunidades;
- reaccion a `save_post` de cursos/grupos;
- reaccion a `learndash_update_course_access`.

#### `includes/learndash-ui-service.php`
- helpers para shortcodes/contextual widgets;
- labels de progreso y breadcrumbs.

### Hooks WordPress y LearnDash a usar

WordPress:
- `save_post_sfwd-courses`
- `save_post_groups`
- `template_redirect` o rendering via shortcodes
- `body_class`

LearnDash:
- `learndash_update_course_access`
- `learndash_course_completed`
- `learndash_lesson_completed`
- `learndash_topic_completed`

Funciones LearnDash:
- `learndash_get_course_id()`
- `learndash_user_get_enrolled_courses()`
- `learndash_user_group_enrolled_to_course()`
- `learndash_get_course_groups()`
- `learndash_get_course_groups_users_access()`
- `learndash_course_status()`
- `learndash_user_get_course_progress()`
- `learndash_get_course_steps()`
- `learndash_get_setting()`

### Puntos de entrada en frontend

#### Shortcodes nuevos sugeridos
- `[mha_forum_course course_id="123"]`
- `[mha_forum_course_feed course_id="123"]`
- `[mha_forum_course_create course_id="123"]`
- `[mha_forum_ld_context]`

#### Comportamiento
- si estas dentro de un curso LearnDash, el shortcode puede inferir el curso actual;
- si estas dentro de una lesson/topic/quiz, resuelve el curso con `learndash_get_course_id()`;
- el feed muestra solo discusiones de la comunidad del curso;
- el composer preselecciona comunidad y guarda snapshot de contexto en la discusion.

### Validaciones de permisos

Orden recomendado:
1. validar permisos actuales del plugin via `Permission_Service`;
2. si la comunidad tiene contexto LearnDash:
   - validar enrollment al curso;
   - o acceso por grupo;
   - o acceso abierto segun setting;
3. aplicar restricciones a:
   - ver feed;
   - ver single discussion;
   - crear;
   - comentar;
   - reportar si el contexto no es visible.

### Settings de administracion

Ubicacion natural: extender [includes/settings.php](includes/settings.php) y [admin/admin.php](admin/admin.php)

Settings nuevos:
- `ld_integration_enabled`
- `ld_primary_mapping` = `course|group`
- `ld_visibility_mode_default`
- `ld_auto_create_communities`
- `ld_auto_embed_course_views`
- `ld_auto_embed_step_views`
- `ld_group_leaders_are_moderators` solo como futuro flag, no en V1

### Fallback si LearnDash no esta activo
- el plugin sigue funcionando como comunidad generica;
- las comunidades con metadatos LD siguen existiendo pero sin aplicar gating especial;
- la UI admin de LearnDash queda oculta;
- los shortcodes LearnDash-specific devuelven mensaje neutro o vacio segun setting.

### Compatibilidad futura
- no guardar estructuras cerradas que dependan de CPTs especificos salvo `ld_context_type/id`;
- evitar escribir a meta interna de LearnDash salvo que sea imprescindible;
- usar funciones publicas y hooks oficiales;
- no asumir que todos los sitios usan grupos.

## 6. Roadmap de implementacion

### Fase 1: integracion minima viable

Objetivo:
- conectar comunidad por curso sin romper el plugin actual.

Entregables:
- deteccion de LearnDash;
- settings minimos de integracion;
- mapeo curso -> comunidad via term meta;
- shortcode de comunidad de curso;
- gating de visibilidad por enrollment al curso.

Archivos probablemente afectados:
- [includes/settings.php](includes/settings.php)
- [admin/admin.php](admin/admin.php)
- [includes/plugin.php](includes/plugin.php)
- [includes/permission-service.php](includes/permission-service.php)
- [includes/shortcodes.php](includes/shortcodes.php)
- nuevos `includes/learndash-*.php`

Dependencias:
- LearnDash activo;
- definicion de modelo primario `curso`.

Riesgos:
- decisiones de UX sobre donde incrustar la comunidad;
- posibles diferencias de version LearnDash.

Criterio de aceptacion:
- un curso puede tener una comunidad asociada;
- un usuario inscrito la ve y participa;
- un usuario no inscrito no puede verla o publicar segun setting;
- sin LearnDash activo el plugin no se rompe.

### Fase 2: integracion funcional completa

Objetivo:
- enriquecer contexto de alumno y subcontexto de contenido.

Entregables:
- soporte para lesson/topic/quiz como contexto secundario;
- snapshot de contexto LearnDash en discusiones;
- UI embebible en paginas de curso y step;
- badges o labels basados en estado del curso.

Archivos probablemente afectados:
- [includes/frontend.php](includes/frontend.php)
- [templates/community-view.php](templates/community-view.php)
- [templates/forms/create-discussion.php](templates/forms/create-discussion.php)
- nuevos templates/parts LearnDash

Dependencias:
- Fase 1 estable.

Riesgos:
- sobrecargar templates existentes;
- consultas extra de progreso si no se cachea.

Criterio de aceptacion:
- desde una lesson/topic se puede abrir una discusion asociada al curso con contexto del step;
- el alumno ve su estado del curso en la experiencia social.

### Fase 3: endurecimiento

Objetivo:
- hacer sostenible la integracion.

Entregables:
- tests de integracion con LearnDash;
- cache de acceso por usuario/curso/comunidad;
- logging de eventos clave;
- upgrade paths y fallback robusto.

Archivos probablemente afectados:
- `tests/*`
- [includes/permission-service.php](includes/permission-service.php)
- nuevos servicios LearnDash

Dependencias:
- Fases 1 y 2 cerradas.

Riesgos:
- el plugin aun tiene deuda propia en permisos por comunidad;
- si eso no se corrige, la integracion con grupos quedara limitada.

Criterio de aceptacion:
- la suite cubre gating, mapping y fallback;
- no se disparan consultas LearnDash redundantes por cada render.

### Fase 4: optimizacion / escalabilidad

Objetivo:
- soportar academias con mucho trafico y cohortes.

Entregables:
- soporte opcional para grupos LearnDash como comunidad privada;
- optimizacion de comentarios/feed;
- agregados de engagement y reporting cruzado.

Archivos probablemente afectados:
- [includes/reporting.php](includes/reporting.php)
- [admin/admin.php](admin/admin.php)
- [includes/frontend.php](includes/frontend.php)
- nuevos modulos de cache/reporting

Dependencias:
- permisos locales del plugin mejor definidos;
- Fase 3 estable.

Riesgos:
- la parte de grupos se vuelve costosa si no se redefine antes el modelo de moderacion local.

Criterio de aceptacion:
- una academia con cursos y cohortes puede operar comunidades por curso y, opcionalmente, por grupo sin degradacion notable.

## 7. Riesgos y decisiones

### Riesgos tecnicos
- el plugin no esta desacoplado de forma ideal; integrar LearnDash directo en `Frontend` o `Ajax` aumentaria el acoplamiento;
- el modelo actual de permisos por comunidad no soporta bien staff local;
- comments y feed ya tienen costos no triviales; sumar progreso/enrollment sin cache empeora eso.

### Riesgos de producto
- comunidad por lesson/topic en V1 puede fragmentar demasiado;
- comunidad por grupo en V1 puede prometer aislamiento que el plugin todavia no soporta bien;
- mezclar progreso con permisos sociales puede generar friccion para alumnos rezagados.

### Decisiones irreversibles o costosas
- elegir `curso` vs `grupo` como contenedor primario;
- decidir si una discusion pertenece a una comunidad o a un step concreto;
- decidir si la perdida de enrollment oculta historico o solo bloquea nueva participacion.

### Supuestos a validar
- que LearnDash realmente esta activo en la instalacion objetivo;
- que el negocio quiere comunidad por curso y no por cohorte;
- que la experiencia social se quiere dentro del recorrido del alumno, no solo en un hub general.

## 8. Preguntas abiertas

- Que version exacta de LearnDash usan hoy.
- Si usan `groups` en serio o solo cursos directos.
- Si existen group leaders con responsabilidades de moderacion.
- Si hay multiples instructores por curso.
- Si usan membresias u otros plugins de restriccion ademas de LearnDash.
- Si el acceso a comunidad debe desaparecer al perder enrollment.
- Si quieren incrustar comunidad dentro de paginas LearnDash o mantenerla en rutas separadas.
- Si la UX prioriza comunidad por curso o por cohorte.

## 9. Recomendacion brutalmente honesta

Hoy este plugin **si es integrable con LearnDash**, pero **no esta ya integrado ni medio preparado de forma nativa**. La buena noticia es que la base de `mha_community` + `Permission_Service` + shortcodes hace viable construir una integracion seria **sin tirar el plugin**.

No recomiendo una “integracion total ideal” de entrada. Si intentas construir desde ya:
- comunidades por curso,
- subforos por lesson/topic,
- gating por grupos,
- badges por progreso,
- moderacion por group leader,
- reporting cruzado,
vas a sobreacoplar un plugin que todavia tiene deuda propia en permisos locales y frontend.

Recomendacion: **integrar sobre la base actual, pero con una capa LearnDash separada y un modelo primario simple: comunidad por curso**.

Refactor previo obligatorio: no uno grande. Pero si pondria una capa de integracion propia en nuevos servicios antes de tocar `Frontend` y `Ajax` directamente.

## Plan de ataque recomendado

1. Que implementaria primero:
- deteccion de LearnDash;
- term meta para mapear `curso -> comunidad`;
- shortcode/feed contextual por curso;
- gating de visibilidad por enrollment.

2. Que archivo tocaria primero:
- [includes/plugin.php](includes/plugin.php), para registrar un bootstrap de integracion LearnDash aislado del resto.

3. Que integracion minima entregaria en la primera version:
- una comunidad por curso LearnDash;
- feed y composer embebibles en pagina de curso;
- solo usuarios inscritos pueden ver y publicar;
- fallback limpio si LearnDash no esta activo.

4. Que dejaria fuera para no sobrecomplicar el plugin:
- comunidades por lesson/topic/quiz;
- aislamiento por grupos LearnDash;
- group leaders como moderadores locales;
- badges y reglas duras ligadas al progreso;
- reporting cruzado con analitica academica.
