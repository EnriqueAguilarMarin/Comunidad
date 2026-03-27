<?php
/**
 * Validate visible release version consistency.
 */

$root = dirname( __DIR__ );

$plugin_file   = $root . '/mha-forum.php';
$readme_file   = $root . '/readme.txt';
$changelog_file = $root . '/CHANGELOG.md';

if ( ! file_exists( $plugin_file ) ) {
	fwrite( STDERR, "No se encontro mha-forum.php\n" );
	exit( 1 );
}

if ( ! file_exists( $readme_file ) ) {
	fwrite( STDERR, "No se encontro readme.txt\n" );
	exit( 1 );
}

if ( ! file_exists( $changelog_file ) ) {
	fwrite( STDERR, "No se encontro CHANGELOG.md\n" );
	exit( 1 );
}

$plugin_contents = file_get_contents( $plugin_file );
$readme_contents = file_get_contents( $readme_file );
$changelog_contents = file_get_contents( $changelog_file );

if ( false === $plugin_contents || false === $readme_contents || false === $changelog_contents ) {
	fwrite( STDERR, "No se pudieron leer los archivos de versionado\n" );
	exit( 1 );
}

if ( ! preg_match( '/^[ \t\/*#@]*Version:\s*(.+)$/mi', $plugin_contents, $plugin_match ) ) {
	fwrite( STDERR, "No se pudo extraer Version del header del plugin\n" );
	exit( 1 );
}

if ( ! preg_match( '/^Stable tag:\s*(.+)$/mi', $readme_contents, $readme_match ) ) {
	fwrite( STDERR, "No se pudo extraer Stable tag del readme\n" );
	exit( 1 );
}

$plugin_version = trim( $plugin_match[1] );
$stable_tag     = trim( $readme_match[1] );

if ( $plugin_version !== $stable_tag ) {
	fwrite( STDERR, "Version del header ({$plugin_version}) no coincide con Stable tag ({$stable_tag})\n" );
	exit( 1 );
}

$escaped_version = preg_quote( $plugin_version, '/' );
$changelog_patterns = array(
	'/^##\s+\[' . $escaped_version . '\]/mi',
	'/^##\s+' . $escaped_version . '\b/mi',
);

$found_changelog_version = false;
foreach ( $changelog_patterns as $pattern ) {
	if ( preg_match( $pattern, $changelog_contents ) ) {
		$found_changelog_version = true;
		break;
	}
}

if ( ! $found_changelog_version ) {
	fwrite( STDERR, "CHANGELOG.md no contiene una entrada para la version {$plugin_version}\n" );
	exit( 1 );
}

fwrite( STDOUT, "Version visible valida: {$plugin_version}\n" );
