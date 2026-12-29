<?php
declare(strict_types=1);
// Fiber หยุด/resume แบบ cooperative ไม่ได้ทำ CPU parallel
$fiber = new Fiber(static function (): string {
    $input = Fiber::suspend('waiting');
    if (!is_string($input)) { throw new InvalidArgumentException('Expected string.'); }
    return strtoupper($input);
});
if ($fiber->start() !== 'waiting') { throw new RuntimeException('Unexpected suspension.'); }
$fiber->resume('ok');
if (!$fiber->isTerminated() || $fiber->getReturn() !== 'OK') {
    throw new RuntimeException('Unexpected completion.');
}
echo "26: OK\n";
