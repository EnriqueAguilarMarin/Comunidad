<?php
/**
 * Simple recursive PHP linter for the plugin repository.
 */

declare(strict_types=1);

$root = dirname(__DIR__);

$directory = new RecursiveDirectoryIterator(
    $root,
    FilesystemIterator::SKIP_DOTS
);

$iterator = new RecursiveIteratorIterator($directory);

$excluded = array(
    DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR,
);

$phpFiles = array();

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile() || 'php' !== strtolower((string) $fileInfo->getExtension())) {
        continue;
    }

    $path = $fileInfo->getPathname();
    $skip = false;

    foreach ($excluded as $segment) {
        if (false !== strpos($path, $segment)) {
            $skip = true;
            break;
        }
    }

    if ($skip) {
        continue;
    }

    $phpFiles[] = $path;
}

sort($phpFiles);

$failures = array();

foreach ($phpFiles as $path) {
    $command = sprintf('php -l %s 2>&1', escapeshellarg($path));
    exec($command, $output, $exitCode);

    foreach ($output as $line) {
        fwrite(STDOUT, $line . PHP_EOL);
    }

    if (0 !== $exitCode) {
        $failures[] = $path;
    }

    $output = array();
}

if (!empty($failures)) {
    fwrite(STDERR, PHP_EOL . 'Lint failures:' . PHP_EOL);
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . PHP_EOL);
    }
    exit(1);
}

fwrite(STDOUT, PHP_EOL . sprintf('Lint completed for %d PHP files.', count($phpFiles)) . PHP_EOL);
