#!/usr/bin/env bash
#
# Adapted from the standard WordPress plugin test installer script.
#
set -euo pipefail

if [[ $# -lt 3 ]]; then
  echo "Uso: bash tools/install-wp-tests.sh <db_name> <db_user> <db_pass> [db_host] [wp_version]" >&2
  exit 1
fi

DB_NAME=$1
DB_USER=$2
DB_PASS=$3
DB_HOST=${4:-localhost}
WP_VERSION=${5:-latest}
WP_TESTS_DIR=${WP_TESTS_DIR:-/tmp/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR:-/tmp/wordpress/}
DOWNLOADS_DIR=${DOWNLOADS_DIR:-/tmp/wordpress-downloads}

mkdir -p "${WP_TESTS_DIR}" "${WP_CORE_DIR}" "${DOWNLOADS_DIR}"

download() {
  local url="$1"
  local target="$2"

  if command -v curl >/dev/null 2>&1; then
    curl -fsSL "$url" -o "$target"
    return
  fi

  if command -v wget >/dev/null 2>&1; then
    wget -q "$url" -O "$target"
    return
  fi

  echo "Se requiere curl o wget para descargar WordPress." >&2
  exit 1
}

if [[ ! -f "${WP_CORE_DIR}/wp-load.php" ]]; then
  WORDPRESS_ARCHIVE="${DOWNLOADS_DIR}/wordpress-${WP_VERSION}.tar.gz"
  if [[ "${WP_VERSION}" == "latest" ]]; then
    download "https://wordpress.org/latest.tar.gz" "${WORDPRESS_ARCHIVE}"
  else
    download "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" "${WORDPRESS_ARCHIVE}"
  fi

  rm -rf "${WP_CORE_DIR}"
  mkdir -p "${WP_CORE_DIR}"
  tar --strip-components=1 -zxf "${WORDPRESS_ARCHIVE}" -C "${WP_CORE_DIR}"
fi

if [[ ! -f "${WP_TESTS_DIR}/includes/functions.php" ]]; then
  TESTS_ARCHIVE="${DOWNLOADS_DIR}/wordpress-tests-lib.tar.gz"
  download "https://github.com/WordPress/wordpress-develop/archive/refs/heads/trunk.tar.gz" "${TESTS_ARCHIVE}"

  EXTRACT_DIR="${DOWNLOADS_DIR}/wordpress-develop-trunk"
  rm -rf "${EXTRACT_DIR}"
  mkdir -p "${EXTRACT_DIR}"
  tar -zxf "${TESTS_ARCHIVE}" -C "${EXTRACT_DIR}" --strip-components=2 "wordpress-develop-trunk/tests/phpunit"

  rm -rf "${WP_TESTS_DIR}"
  mkdir -p "${WP_TESTS_DIR}"
  cp -R "${EXTRACT_DIR}/"/* "${WP_TESTS_DIR}/"
fi

CONFIG_FILE="${WP_TESTS_DIR}/wp-tests-config.php"

if [[ ! -f "${CONFIG_FILE}" ]]; then
  cat > "${CONFIG_FILE}" <<PHP
<?php
define( 'DB_NAME', '${DB_NAME}' );
define( 'DB_USER', '${DB_USER}' );
define( 'DB_PASSWORD', '${DB_PASS}' );
define( 'DB_HOST', '${DB_HOST}' );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );

define( 'ABSPATH', '${WP_CORE_DIR}' );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'MHA Forum Test Suite' );

define( 'WP_PHP_BINARY', 'php' );
PHP
fi

echo "WordPress core: ${WP_CORE_DIR}"
echo "WordPress tests: ${WP_TESTS_DIR}"
echo "Config file: ${CONFIG_FILE}"
