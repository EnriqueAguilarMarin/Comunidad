# Shortcode Course Audit

## Diagnostico funcional

- El shortcode `[mha_forum_course_community]` resolvia bien la comunidad del curso, pero la UX era pobre.
- El bloque no explicaba con claridad que el usuario estaba dentro de la comunidad del curso.
- El composer embebido no dejaba suficientemente claro:
  - que la publicacion quedaba ligada a la comunidad del curso;
  - en que comunidad se iba a publicar;
  - que tipo de contenido se esperaba.
- El estado vacio del feed usaba copy generico del foro y no del contexto academico.

## Diagnostico visual

- El shortcode embebido ya estaba dentro de un wrapper de comunidad, pero el composer seguia usando una variante pensada como pagina de creacion.
- La tematizacion fuerte del foro estaba aplicada sobre selectores de comunidad/single y no alcanzaba bien al composer embebido.
- Resultado:
  - headings y copy del composer quedaban con poco contraste;
  - el bloque se sentia como un formulario suelto dentro del curso;
  - faltaba una cabecera contextual que uniera curso, comunidad y accion.

## Causa raiz

- Mezcla de problema estructural y de UX:
  - el shortcode no tenia header contextual propio;
  - el composer reutilizado no heredaba todas las reglas visuales de la vista de comunidad;
  - el copy era demasiado generico para contexto LearnDash.

## Fix aplicado

- Se agrego una cabecera contextual en [templates/course-community.php](/home/kike/plugin-forum/templates/course-community.php).
- Se hizo explicito en el composer:
  - que es una discusion del curso;
  - en que comunidad se publicara;
  - que tipo de contenido se espera.
- Se agrego `empty_text` contextual al feed desde [includes/shortcodes.php](/home/kike/plugin-forum/includes/shortcodes.php).
- Se ampliaran los selectores tematicos de comunidad para cubrir el composer embebido.
