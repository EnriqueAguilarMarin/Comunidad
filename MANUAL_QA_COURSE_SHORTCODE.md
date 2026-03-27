# Manual QA Course Shortcode

## Curso con usuario inscrito

- Abrir una pagina de curso con `[mha_forum_course_community]`.
- Confirmar que aparece una cabecera contextual de comunidad del curso.
- Confirmar que la cabecera muestra:
  - nombre del curso;
  - nombre o badge de la comunidad;
  - texto que indica que se publicara en `r/<slug>`.
- Confirmar que el composer se ve integrado al shell visual del foro.
- Confirmar que titulo, descripcion, labels y helper text son legibles.
- Confirmar que el submit sigue funcionando.

## Curso sin discusiones

- Abrir un curso cuya comunidad no tenga posts.
- Confirmar que el estado vacio explica que aun no hay discusiones para ese curso.
- Confirmar que el CTA natural sigue siendo publicar la primera discusion.

## Curso con discusiones

- Confirmar que feed y composer conviven en el mismo shell visual.
- Confirmar que cards, paddings y contraste son consistentes.
- Confirmar que el bloque no parece un form suelto dentro del contenido del curso.

## Comunidad normal

- Abrir una comunidad normal.
- Confirmar que la vista standalone sigue igual.
- Confirmar que no hubo regresion visual en header, feed o sidebar.

## Single discussion

- Abrir una discusion individual.
- Confirmar que no hubo regresion en header, contenido, comentarios y sidebar.
