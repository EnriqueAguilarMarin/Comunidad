# Manual QA LearnDash - Fase 1

## Precondiciones

- WordPress local funcionando.
- LearnDash activo.
- Este plugin activo.
- Al menos:
  - 1 curso LearnDash publicado.
  - 1 lesson o topic dentro del curso.
  - 1 comunidad del plugin creada.
  - 2 usuarios de prueba:
    - usuario A inscrito en el curso
    - usuario B no inscrito

## Configuracion inicial

1. Ir a `WP Admin > Comunidades` y editar una comunidad.
2. En el termino, asignar `Curso LearnDash`.
3. Dejar `Visibilidad LearnDash = Solo inscritos`.
4. Guardar.

## Caso 1: fallback sin LearnDash

1. Desactivar LearnDash.
2. Navegar a una pagina que use shortcodes regulares del plugin.
3. Confirmar que:
   - el plugin carga;
   - feeds y comunidades no LearnDash siguen visibles;
   - no hay fatal errors.
4. Reactivar LearnDash.

Resultado esperado:
- el plugin sigue funcionando sin romperse cuando LearnDash no esta activo.

## Caso 2: shortcode contextual en pagina de curso

1. Insertar `[mha_forum_course_community]` en una pagina de curso LearnDash o en el contenido del curso.
2. Abrir el curso como usuario A.

Resultado esperado:
- se muestra el feed de la comunidad vinculada;
- el composer queda bloqueado a esa comunidad;
- no se crean comunidades nuevas.

## Caso 3: resolucion desde lesson/topic

1. Insertar `[mha_forum_course_community]` en una lesson o topic del mismo curso.
2. Abrir la lesson/topic como usuario A.

Resultado esperado:
- el shortcode resuelve el curso padre;
- se muestra la misma comunidad del curso;
- no existe comunidad separada por lesson/topic.

## Caso 4: gating de lectura

1. Como usuario A inscrito, abrir:
   - la pagina del curso con shortcode;
   - una discusion dentro de la comunidad del curso.
2. Como usuario B no inscrito, repetir.

Resultado esperado:
- usuario A puede ver feed y discusion;
- usuario B no puede ver la comunidad/discusion restringida;
- si usuario B no ha iniciado sesion, ve mensaje de login;
- si usuario B ya inicio sesion pero no esta inscrito, ve mensaje de acceso restringido.

## Caso 5: gating de creacion

1. Como usuario A inscrito, crear una discusion desde el shortcode contextual.
2. Como usuario B no inscrito, intentar crear una discusion en la misma comunidad.

Resultado esperado:
- usuario A puede publicar o dejar pendiente segun reglas actuales del plugin;
- usuario B no puede crear.

## Caso 6: gating de comentarios

1. Como usuario A inscrito, comentar en una discusion de la comunidad del curso.
2. Como usuario B no inscrito, intentar comentar.

Resultado esperado:
- usuario A puede comentar segun reglas actuales;
- usuario B recibe restriccion y no se guarda comentario.

## Caso 7: compatibilidad hacia atras

1. Crear o usar una comunidad no vinculada a LearnDash.
2. Probar feed, creacion y comentarios con usuario normal.

Resultado esperado:
- la comunidad no LearnDash sigue funcionando como antes;
- no se exige inscripcion a curso.

## Caso 8: visibilidad abierta

1. Editar la comunidad y cambiar `Visibilidad LearnDash` a `Abierta`.
2. Probar acceso como usuario anonimo o no inscrito.

Resultado esperado:
- la comunidad y sus discusiones se pueden ver;
- crear/comentar sigue sujeto a login/caps del plugin.

## Observaciones a registrar

- si el shortcode se usa fuera de curso/lesson/topic y sin `course_id`, debe renderizar vacio;
- si el curso no tiene comunidad vinculada, debe mostrarse aviso simple;
- si se edita una comunidad con LearnDash desactivado, el mapping previo no debe perderse.
