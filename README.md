# MHA Forum

## Desarrollo local

### Requisitos
- PHP 7.4 o superior
- Composer
- Suite de pruebas de WordPress

### Instalar dependencias

```bash
composer install
```

### Lint

```bash
composer lint
```

### Preparar suite de pruebas de WordPress

El script usa los defaults del instalador clasico de plugins de WordPress:

```bash
WP_TESTS_DIR=/tmp/wordpress-tests-lib bash tools/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest
```

Argumentos:
- `wordpress_test`: nombre de la base de datos
- `root`: usuario
- `root`: password
- `127.0.0.1`: host
- `latest`: version de WordPress

### Tests

```bash
composer test
```

El comando de tests espera:
- `vendor/bin/phpunit`
- `WP_TESTS_DIR` apuntando a una suite valida de WordPress

Si alguno de esos requisitos falta, el runner falla con un mensaje explicito.
