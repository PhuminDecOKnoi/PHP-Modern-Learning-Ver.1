<?php
declare(strict_types=1);
// Linux/macOS local socket pair ไม่มี external listener
$pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
if ($pair === false) { throw new RuntimeException('Socket pair failed.'); }
[$reader, $writer] = $pair;
try {
    stream_set_blocking($reader, false);
    if (fwrite($writer, 'x') !== 1) { throw new RuntimeException('Write failed.'); }
    $read = [$reader]; $write = null; $except = null;
    if (stream_select($read, $write, $except, 1) !== 1 || fread($reader, 1) !== 'x') {
        throw new RuntimeException('Readiness mismatch.');
    }
    echo "23: ready\n";
} finally {
    fclose($reader); fclose($writer);
}
