#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHPUNIT_BIN="${ROOT_DIR}/vendor/bin/phpunit"
WP_TESTS_DIR_VALUE="${WP_TESTS_DIR:-/tmp/wordpress-tests-lib}"

if [[ ! -x "${PHPUNIT_BIN}" ]]; then
  echo "PHPUnit no esta instalado. Ejecuta: composer install" >&2
  exit 1
fi

if [[ ! -f "${WP_TESTS_DIR_VALUE}/includes/functions.php" ]]; then
  echo "No se encontro la suite de pruebas de WordPress en ${WP_TESTS_DIR_VALUE}." >&2
  echo "Prepara el entorno con: WP_TESTS_DIR=${WP_TESTS_DIR_VALUE} bash tools/install-wp-tests.sh <db_name> <db_user> <db_pass> [db_host] [wp_version]" >&2
  exit 1
fi

"${PHPUNIT_BIN}" -c "${ROOT_DIR}/phpunit.xml.dist"
