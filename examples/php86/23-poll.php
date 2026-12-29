<?php
declare(strict_types=1);

use Io\Poll\Context;
use Io\Poll\Event;
use Time\Duration;

// Poll context เก็บ watcher ระหว่าง wait; local pair เพื่อทดสอบอย่างปลอดภัย
$pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
if ($pair === false) { throw new RuntimeException('Socket pair failed.'); }
[$reader, $writer] = $pair;
try {
    stream_set_blocking($reader, false);
    $context = new Context();
    $context->add(new StreamPollHandle($reader), [Event::Read], 'report');
    if ($context->wait(Duration::fromMilliseconds(0)) !== []) {
        throw new RuntimeException('Expected empty readiness.');
    }
    if (fwrite($writer, 'x') !== 1) { throw new RuntimeException('Write failed.'); }
    $ready = $context->wait(Duration::fromSeconds(1));
    if (count($ready) !== 1 || fread($reader, 1) !== 'x') {
        throw new RuntimeException('Polling mismatch.');
    }
    echo "23: poll ready\n";
} finally {
    unset($context);
    fclose($reader); fclose($writer);
}
