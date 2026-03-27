# LearnDash Backlog

## Estado actual

- Fase 1 minima implementada en codigo:
  - bootstrap opcional LearnDash
  - mapping curso -> comunidad via `mha_community_meta`
  - gating por inscripcion para ver/publicar/comentar
  - shortcode contextual `[mha_forum_course_community]`
- Pendiente para siguientes fases:
  - snapshot LearnDash en discusiones
  - groups/group leaders
  - progreso y UI academica
  - tests automatizados especificos de LearnDash

## Prioridad critica

### Titulo: Crear bootstrap de integracion LearnDash
- Prioridad: critica
- Tipo: integracion
- Descripcion: agregar una capa de bootstrap separada que detecte LearnDash y registre hooks solo cuando el LMS este activo.
- Archivos afectados: [includes/plugin.php](includes/plugin.php), nuevo `includes/learndash-integration.php`
- Criterio de aceptacion: el plugin funciona igual sin LearnDash; con LearnDash activo se cargan solo los hooks de integracion.
- Estado: completado en Fase 1.

### Titulo: Definir mapping curso-comunidad
- Prioridad: critica
- Tipo: arquitectura
- Descripcion: extender `mha_community_meta` para representar contexto LearnDash de tipo `course`.
- Archivos afectados: [includes/post-types.php](includes/post-types.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: una comunidad puede quedar asociada a un curso LearnDash con meta persistente y editable.
- Estado: completado en Fase 1 via taxonomy term fields.

### Titulo: Implementar gating por enrollment
- Prioridad: critica
- Tipo: seguridad
- Descripcion: restringir visibilidad y publicacion en comunidades de curso a usuarios con acceso al curso.
- Archivos afectados: [includes/permission-service.php](includes/permission-service.php), nuevo `includes/learndash-access-service.php`
- Criterio de aceptacion: usuario inscrito puede ver/publicar; usuario no inscrito no puede ver o participar segun setting.
- Estado: completado en Fase 1 para view/create/comment. Groups quedan fuera.

### Titulo: Crear shortcode contextual de curso
- Prioridad: critica
- Tipo: producto
- Descripcion: agregar shortcode para renderizar feed/composer de la comunidad del curso actual o indicado.
- Archivos afectados: [includes/shortcodes.php](includes/shortcodes.php), [includes/frontend.php](includes/frontend.php), nuevos templates si aplica
- Criterio de aceptacion: el shortcode resuelve el curso, encuentra la comunidad y muestra el feed correcto.
- Estado: completado en Fase 1 con `[mha_forum_course_community]`.

## Prioridad alta

### Titulo: Crear servicio de contexto LearnDash
- Prioridad: alta
- Tipo: arquitectura
- Descripcion: encapsular resolucion de curso desde curso, lesson, topic, quiz o grupo.
- Archivos afectados: nuevo `includes/learndash-context-service.php`
- Criterio de aceptacion: el servicio devuelve `context_type`, `context_id`, `course_id` y comunidad asociada.

### Titulo: Guardar snapshot LearnDash en discusiones
- Prioridad: alta
- Tipo: integracion
- Descripcion: al crear discusion desde un contexto LearnDash, persistir meta de curso/step/grupo para reporting y trazabilidad.
- Archivos afectados: [includes/discussion-service.php](includes/discussion-service.php), [includes/post-types.php](includes/post-types.php)
- Criterio de aceptacion: una discusion creada desde contexto LD guarda su `course_id` y `context_type/id`.

### Titulo: Settings de integracion LearnDash
- Prioridad: alta
- Tipo: producto
- Descripcion: agregar flags de administracion para activar integracion, modo de visibilidad y autoprovision.
- Archivos afectados: [includes/settings.php](includes/settings.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: admin puede activar/desactivar integracion y definir defaults de visibilidad.

### Titulo: UI admin para relacionar curso y comunidad
- Prioridad: alta
- Tipo: integracion
- Descripcion: permitir asignar comunidad desde la edicion de terminos o desde un panel de herramientas.
- Archivos afectados: [includes/post-types.php](includes/post-types.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: la relacion se puede crear y editar sin tocar base de datos manualmente.

## Prioridad media

### Titulo: Integracion con progreso del curso
- Prioridad: media
- Tipo: producto
- Descripcion: mostrar estado del curso o porcentaje de avance dentro del feed/composer del curso.
- Archivos afectados: nuevo `includes/learndash-ui-service.php`, [includes/frontend.php](includes/frontend.php), templates del feed/single
- Criterio de aceptacion: el alumno ve su estado LearnDash dentro de la experiencia comunitaria del curso.

### Titulo: Soporte contextual para lesson/topic/quiz
- Prioridad: media
- Tipo: integracion
- Descripcion: permitir que un step use la comunidad del curso y etiquete el hilo con contexto del step.
- Archivos afectados: `includes/learndash-context-service.php`, [includes/discussion-service.php](includes/discussion-service.php), [includes/shortcodes.php](includes/shortcodes.php)
- Criterio de aceptacion: desde lesson/topic se resuelve el curso correcto y las discusiones pueden etiquetarse con el step origen.

### Titulo: Reaccion a cambios de acceso LearnDash
- Prioridad: media
- Tipo: integracion
- Descripcion: escuchar `learndash_update_course_access` para limpiar caches o actualizar estados derivados.
- Archivos afectados: nuevo `includes/learndash-sync-service.php`
- Criterio de aceptacion: cambios de acceso al curso invalidan caches o estados relevantes del plugin.

### Titulo: Pruebas de fallback sin LearnDash
- Prioridad: media
- Tipo: DX
- Descripcion: cubrir que el plugin siga funcionando cuando LearnDash no esta activo.
- Archivos afectados: `tests/*`
- Criterio de aceptacion: la suite valida que la capa LearnDash se degrada de forma segura.

## Prioridad baja

### Titulo: Integracion con grupos LearnDash
- Prioridad: baja
- Tipo: arquitectura
- Descripcion: soportar comunidades privadas por grupo o acceso heredado por cohortes.
- Archivos afectados: `includes/learndash-access-service.php`, [includes/permission-service.php](includes/permission-service.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: una comunidad puede restringirse por grupo y group leader puede operar segun reglas definidas.

### Titulo: Engagement social ligado a completitud
- Prioridad: baja
- Tipo: producto
- Descripcion: usar eventos de completitud para badges, prompts o nudges dentro de comunidad.
- Archivos afectados: `includes/learndash-sync-service.php`, `includes/learndash-ui-service.php`
- Criterio de aceptacion: al completar lesson/topic/course se actualizan labels o prompts sociales sin afectar permisos base.

### Titulo: Reporting cruzado LearnDash + comunidad
- Prioridad: baja
- Tipo: performance
- Descripcion: enriquecer reportes con contexto de curso, avance y cohortes.
- Archivos afectados: [includes/reporting.php](includes/reporting.php), [admin/admin.php](admin/admin.php)
- Criterio de aceptacion: el admin puede filtrar actividad/reportes por curso y comunidad de forma eficiente.
