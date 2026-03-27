# Release Process

## Objetivo

Evitar releases donde:
- el header del plugin queda viejo;
- `Stable tag` queda desalineado;
- el zip de produccion se publica con version visible incorrecta;
- hay codigo nuevo pero WordPress sigue viendo `1.0` o cualquier version vieja.

## Fuente de verdad

La fuente de verdad visible del release es:
- `Version:` en [mha-forum.php](mha-forum.php)

El resto debe sincronizarse con esa version:
- `Stable tag:` en [readme.txt](readme.txt)
- entrada correspondiente en [CHANGELOG.md](CHANGELOG.md)

## Lo que no debe volver a pasar

- no publicar un zip armado manualmente sin revisar `mha-forum.php`;
- no cambiar solo `readme.txt`;
- no asumir que la version interna persistida arregla por si sola la version visible del release.

## Flujo recomendado de release

1. Elegir la nueva version, por ejemplo `0.1.1`.
2. Editar **solo primero**:
   - `Version:` en `mha-forum.php`
3. Sincronizar:
   - `Stable tag:` en `readme.txt`
   - entrada nueva en `CHANGELOG.md`
4. Ejecutar validaciones:
   - `php tools/check-version.php`
   - `composer lint`
   - `composer test`
5. Solo si todo pasa, empaquetar el plugin.
6. Publicar el zip/tag usando esa misma version.

## Reglas operativas

- nunca empaquetar si `tools/check-version.php` falla;
- nunca hacer un release sin entrada de changelog;
- nunca editar la version visible en mas de dos sitios sin correr la validacion;
- no usar el valor persistido `mha_forum_plugin_version` como fuente de verdad del release: eso sirve para upgrades, no para el zip.

## Empaquetado minimo recomendado

Si el release sigue siendo manual:
1. actualizar version y changelog;
2. correr checks;
3. crear zip desde la raiz del plugin con el arbol correcto;
4. verificar instalando el zip en un WordPress limpio;
5. confirmar en Plugins que WordPress muestra la version esperada.

## Futuro recomendado

Automatizar despues:
- script de bump de version;
- workflow de release con tag;
- artefacto zip generado por CI;
- check que compare tag git vs version visible.
