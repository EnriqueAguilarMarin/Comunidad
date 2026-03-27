# Version Bump Checklist

- [ ] Elegi la nueva version semantica o comercial.
- [ ] Actualice `Version:` en [mha-forum.php](mha-forum.php).
- [ ] Actualice `Stable tag:` en [readme.txt](readme.txt).
- [ ] Agregue entrada nueva en [CHANGELOG.md](CHANGELOG.md).
- [ ] Corri `php tools/check-version.php`.
- [ ] Corri `composer lint`.
- [ ] Corri `composer test`.
- [ ] Verifique que el zip a publicar contiene el `mha-forum.php` actualizado.
- [ ] Instale el zip en un WordPress limpio y confirme la version visible en Plugins.
- [ ] Verifique upgrade sobre una instalacion existente sin reactivar manualmente.

## Regla dura

Si `tools/check-version.php` falla, no se publica.
