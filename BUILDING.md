# Building The Plugin

## Runtime que debe entrar al zip

Estos paths forman el plugin instalable:

- `mha-forum.php`
- `readme.txt`
- `uninstall.php`
- `admin/`
- `assets/`
- `elementor/`
- `includes/`
- `templates/`
- `languages/` si contiene traducciones

## Qué no debe entrar al zip

Estos paths son de desarrollo, testing, CI o documentación interna:

- `.git/`
- `.github/`
- `tests/`
- `tools/`
- `vendor/`
- `phpunit.xml.dist`
- `composer.json`
- `composer.lock`
- `.gitignore`
- `README.md`
- `CHANGELOG.md`
- `ROADMAP.md`
- `TASKS.md`
- `TODO.md`
- `PLUGIN_WEIGHT_AUDIT.md`
- `VERSIONING_STRATEGY.md`
- `REFACTOR_BACKLOG.md`
- `RELEASE_PROCESS.md`
- `VERSION_BUMP_CHECKLIST.md`
- `LEARNDASH_INTEGRATION_AUDIT.md`
- `LEARNDASH_BACKLOG.md`
- `LEARNDASH_ARCHITECTURE.md`
- `MANUAL_QA_LEARNDASH.md`

## Notas sobre `vendor/`

`vendor/` no debe viajar al build final.

Razón:

- el plugin no usa Composer autoload en runtime;
- [composer.json](/home/kike/plugin-forum/composer.json) solo declara `require-dev`;
- el contenido actual de `vendor/` es PHPUnit y dependencias de testing.

## Cómo generar el zip limpio

Usa:

```bash
bash tools/build-release.sh
```

Eso genera:

- `dist/mha-forum-<version>.zip`

La versión se toma del header `Version:` en [mha-forum.php](/home/kike/plugin-forum/mha-forum.php).
El script respeta [/.distignore](/home/kike/plugin-forum/.distignore).

## Flujo recomendado

1. Corre `php tools/check-version.php`
2. Corre `php tools/lint.php`
3. Corre tus tests
4. Genera el build con `bash tools/build-release.sh`
5. Instala el zip de `dist/`, no la carpeta completa del repo

## Regla práctica

No instales nunca el repo completo en WordPress. Instala siempre el zip generado desde `dist/`.
