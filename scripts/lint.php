<?php
declare(strict_types=1);

$dirs = ['src', 'tests', 'scripts', 'examples/core'];
if (PHP_VERSION_ID >= 80600) { $dirs[] = 'examples/php86'; }
foreach ($dirs as $dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../' . $dir));
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
        passthru(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()), $code);
        if ($code !== 0) { exit($code); }
    }
}
