<?php
/**
 * Build a clean plugin release zip.
 *
 * @package MHAForum
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$dist = $root . '/dist';
$slug = 'mha-forum';

if (!extension_loaded('zip')) {
	fwrite(STDERR, "La extension Zip de PHP no esta disponible.\n");
	exit(1);
}

$main_file = $root . '/mha-forum.php';
if (!file_exists($main_file)) {
	fwrite(STDERR, "No se encontro mha-forum.php\n");
	exit(1);
}

$plugin_data = function_exists('get_file_data')
	? get_file_data(
		$main_file,
		array(
			'Version' => 'Version',
		),
		'plugin'
	)
	: array();

$version = !empty($plugin_data['Version']) ? (string) $plugin_data['Version'] : '0.0.0';

$ignore_file = $root . '/.distignore';
$ignore_patterns = array();

if (file_exists($ignore_file)) {
	$lines = file($ignore_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (is_array($lines)) {
		foreach ($lines as $line) {
			$line = trim($line);
			if ('' === $line || 0 === strpos($line, '#')) {
				continue;
			}

			$normalized = str_replace('\\', '/', $line);
			if (0 === strpos($normalized, './')) {
				$normalized = substr($normalized, 2);
			}

			$ignore_patterns[] = ltrim($normalized, '/');
		}
	}
}

if (!is_dir($dist) && !mkdir($dist, 0777, true) && !is_dir($dist)) {
	fwrite(STDERR, "No se pudo crear el directorio dist/\n");
	exit(1);
}

$zip_path = sprintf('%s/%s-%s.zip', $dist, $slug, $version);
if (file_exists($zip_path) && !unlink($zip_path)) {
	fwrite(STDERR, "No se pudo reemplazar el zip existente: {$zip_path}\n");
	exit(1);
}

$zip = new ZipArchive();
if (true !== $zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
	fwrite(STDERR, "No se pudo crear el zip final.\n");
	exit(1);
}

$should_exclude = static function (string $relative_path) use ($ignore_patterns): bool {
	$relative_path = ltrim(str_replace('\\', '/', $relative_path), '/');

	foreach ($ignore_patterns as $pattern) {
		$normalized = rtrim($pattern, '/');
		if ('' === $normalized) {
			continue;
		}

		if ($relative_path === $normalized) {
			return true;
		}

		if (0 === strpos($relative_path, $normalized . '/')) {
			return true;
		}

		if (fnmatch($normalized, $relative_path, FNM_PATHNAME)) {
			return true;
		}
	}

	return false;
};

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
	RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $item) {
	$absolute_path = str_replace('\\', '/', $item->getPathname());
	$relative_path = ltrim(str_replace('\\', '/', substr($absolute_path, strlen($root))), '/');

	if ('' === $relative_path || $should_exclude($relative_path)) {
		continue;
	}

	$zip_entry = $slug . '/' . $relative_path;

	if ($item->isDir()) {
		$zip->addEmptyDir($zip_entry);
		continue;
	}

	$zip->addFile($absolute_path, $zip_entry);
}

$zip->close();

fwrite(STDOUT, "Build generado: {$zip_path}\n");
