<?php
declare(strict_types=1);

// แยก process เพื่อไม่ให้ class/function ของแต่ละ lab ชนกัน
$groups = ['core'];
if (PHP_VERSION_ID >= 80600) { $groups[] = 'php86'; }
foreach ($groups as $group) {
    foreach (glob(__DIR__ . "/../examples/$group/*.php") ?: [] as $file) {
        passthru(escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 ' . escapeshellarg($file), $code);
        if ($code !== 0) { exit($code); }
    }
}
