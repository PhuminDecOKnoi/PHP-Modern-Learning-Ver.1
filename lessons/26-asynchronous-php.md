# 26 — Asynchronous PHP — Fibers, ReactPHP and AMPHP

> Professional Application Engineering Edition 2027 · PHP 8.5–8.6; external packages optional

## Learning outcomes

เห็นความต่าง concurrency, parallelism และ cooperative scheduling; เลือก ecosystem โดยเข้าใจ ownership และ cancellation

## แนวคิดและการออกแบบ

Fiber เป็น built-in class สำหรับ suspend/resume execution stack; ตัวมันเองไม่สร้าง event loop และไม่เปลี่ยน blocking I/O ให้ async. `start()` เริ่ม, `Fiber::suspend(mixed $value = null): mixed` ส่งค่ากลับ caller, `resume()` ส่งค่ากลับ fiber, `getReturn()` อ่านผลหลัง terminate. อย่าทำ blocking PDO query หรือ sleep ใน event loop แล้วหวังว่าจะ concurrent.

ReactPHP ใช้ event loop, promises และ non-blocking adapters; AMPHP รุ่นใหม่ใช้ fibers และ event-loop ecosystem. ติดตั้งใน lab แยกด้วย `composer require react/event-loop` หรือ `composer require amphp/amp` หลังตรวจ PHP/platform compatibility; ไม่ติดตั้งเป็น core requirement. ศึกษา API ของ version ที่ Composer resolve จริงจาก docs; อย่าผสม promises/futures ของคนละ ecosystem โดยไม่มี adapter. ตัวอย่าง Fiber ใน repo ไม่อ้างว่าได้ทดสอบ ReactPHP/AMPHP integration.

Production pattern: bounded concurrency, cancellation token, per-task deadline, explicit failure aggregation, cleanup ใน finally, metric queue depth. CPU-bound workload ต้องใช้ process/worker pool ที่ควบคุมจำนวน process; async ไม่เท่ากับ parallel.

## Executable examples

### [26-fibers.php](../examples/core/26-fibers.php)

รันจาก root: `php examples/core/26-fibers.php` (ติดตั้ง Composer dependencies ก่อน)

```php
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
```

### ผลลัพธ์ที่คาดหวัง

```text
26: OK
```

## Security, failures and tests

ทดสอบ task ที่ throw, timeout, cancellation และ resume หลัง terminate; บังคับ concurrency limit และทดสอบ graceful shutdown

## Production checklist

- [ ] ระบุ runtime/extension และ dependencies ที่ต้องใช้
- [ ] ตรวจ input, resource bounds และ error handling ที่ boundary
- [ ] ทดสอบ success/failure; ไม่ commit ข้อมูลจริงหรือ secrets
- [ ] รัน `composer check` บน 8.5/8.6 และตรวจเฉพาะ lab 8.6 บน 8.6
- [ ] ตรวจ deployment assumptions และ rollback ก่อน production

## Exercise

เขียน event-loop adapter ใน sandbox แยก โดยใช้ timer/local I/O; เปรียบเทียบ error propagation และ cancellation ตามเอกสาร ReactPHP/AMPHP

## References (ตรวจสอบ baseline 29 ธันวาคม 2026)

- https://www.php.net/manual/en/class.fiber.php
- https://reactphp.org/event-loop/
- https://amphp.org/amp
