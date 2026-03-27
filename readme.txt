=== MHA Forum ===
Contributors: mha
Tags: forum, discussion, community, elementor, reddit
Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Foro moderno tipo Reddit para WordPress con integración nativa con Elementor.

== Description ==

MHA Forum crea un sistema de discusiones moderno dentro de WordPress:

* Discusiones vía CPT `mha_discussion`
* Comunidades vía taxonomía `mha_community`
* Comentarios anidados usando el sistema nativo de WordPress
* Votos AJAX para posts y comentarios mediante tabla custom
* Shortcodes y widgets de Elementor
* Plantillas overrideables desde el theme

== Installation ==

1. Copia la carpeta `mha-forum` dentro de `wp-content/plugins/`.
2. Activa el plugin desde WordPress.
3. Configura los ajustes en `MHA Forum > Ajustes`.
4. Inserta shortcodes o widgets de Elementor en tus páginas.

== Shortcodes ==

* `[mha_forum_home]`
* `[mha_forum_discussions]`
* `[mha_forum_create]`
* `[mha_forum_community slug="general"]`
* `[mha_forum_post id="123"]`
* `[mha_forum_profile user="username"]`
* `[mha_forum_trending]`
