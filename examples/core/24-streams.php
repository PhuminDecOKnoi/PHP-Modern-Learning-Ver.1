<?php
declare(strict_types=1);
$stream = fopen('php://temp/maxmemory:1048576', 'w+b');
if ($stream === false) { throw new RuntimeException('Open failed.'); }
try {
    if (fwrite($stream, 'safe') !== 4 || !rewind($stream)) {
        throw new RuntimeException('Write failed.');
    }
    if (stream_get_contents($stream, 4) !== 'safe') {
        throw new RuntimeException('Read failed.');
    }
    echo "24: safe read\n";
} finally {
    fclose($stream);
}
